<?php
/**
 * Campus Marketplace — অথেন্টিকেশন সিস্টেম (Phase 2)
 *
 * এই ফাইলটি সব পেজের শুরুতে লোড হবে (সাধারণত includes/header.php
 * দিয়ে)। এটি:
 *   1. config/database.php অটো-ইনক্লুড করে ($pdo + BASE_URL পাওয়া যায়)
 *   2. নিরাপদভাবে সেশন চালু করে (HttpOnly, SameSite=Lax, HTTPS-এ Secure)
 *   3. লগইন/লগআউট, বর্তমান ব্যবহারকারী ও রোল-ভিত্তিক সুরক্ষা দেয়
 *
 * ব্যবহার:
 *   require_once __DIR__ . '/auth.php';
 *   require_login();            // লগইন না থাকলে login.php-তে পাঠাবে
 *   require_role('admin');      // শুধু অ্যাডমিন
 *   $user = current_user();     // লগইন করা ব্যবহারকারী (array) বা null
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php'; // $pdo, BASE_URL, APP_NAME
require_once __DIR__ . '/functions.php';          // e(), redirect(), CSRF ...

// -----------------------------------------------------------------
// নিরাপদ সেশন চালু
// -----------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    // Session fixation / hijacking প্রতিরোধের বেসিক সেটিং
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    session_set_cookie_params([
        'lifetime' => 0,          // ব্রাউজার বন্ধ হলে সেশন কুকি মুছে যাবে
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,  // HTTPS-এ শুধু সুরক্ষিত সংযোগে কুকি যাবে
        'httponly' => true,      // JavaScript কুকি পড়তে পারবে না (XSS প্রতিরোধ)
        'samesite' => 'Lax',     // CSRF প্রতিরোধে সহায়ক
    ]);

    session_start();
}

// -----------------------------------------------------------------
// বর্তমান ব্যবহারকারী
// -----------------------------------------------------------------

/**
 * current_user() — লগইন করা ব্যবহারকারীর রেকর্ড (id, name, email, role,
 * created_at) ফেরত দেয়; লগইন না থাকলে null।
 * এক রিকোয়েস্টে একবারই ডেটাবেসে যাবে (static ক্যাশ)।
 */
function current_user(): ?array
{
    static $cached = null;
    static $fetched = false;

    if ($fetched) {
        return $cached;
    }
    $fetched = true;

    $userId = $_SESSION['user_id'] ?? null;
    if ($userId === null || !is_numeric($userId)) {
        return $cached = null;
    }

    global $pdo;
    $stmt = $pdo->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $userId]);
    $user = $stmt->fetch();

    if ($user === false) {
        // সেশনে থাকা id-র ব্যবহারকারী ডেটাবেসে নেই — সেশন পরিষ্কার করি
        unset($_SESSION['user_id']);
        return $cached = null;
    }

    return $cached = $user;
}

/** is_logged_in() — কেউ লগইন করে আছে কি না */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/** dashboard_url_for_role() — রোল অনুযায়ী ড্যাশবোর্ডের ঠিকানা */
function dashboard_url_for_role(string $role): string
{
    return $role === 'admin'
        ? BASE_URL . '/admin/dashboard.php'
        : BASE_URL . '/student/dashboard.php';
}

// -----------------------------------------------------------------
// অ্যাক্সেস নিয়ন্ত্রণ (guard)
// -----------------------------------------------------------------

/** require_login() — লগইন না থাকলে login.php-তে পাঠিয়ে দেয় */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'এই পেজটি দেখতে প্রথমে লগইন করুন।');
        redirect(BASE_URL . '/login.php');
    }
}

/**
 * require_role('admin') — নির্দিষ্ট রোল ছাড়া ঢুকতে দেবে না।
 * লগইন না থাকলে require_login()-এর মতো login.php-তে যাবে;
 * ভিন্ন রোলের ব্যবহারকারী হলে নিজের ড্যাশবোর্ডে ফেরত যাবে।
 */
function require_role(string $role): void
{
    require_login();

    $user = current_user();
    if ($user === null || $user['role'] !== $role) {
        set_flash('error', 'এই পেজটি দেখার অনুমতি আপনার নেই।');
        $own = $user !== null ? dashboard_url_for_role($user['role']) : BASE_URL . '/login.php';
        redirect($own);
    }
}

/** guest_only() — লগইন করা ব্যবহারকারীকে (register/login পেজ থেকে) ড্যাশবোর্ডে পাঠায় */
function guest_only(): void
{
    $user = current_user();
    if ($user !== null) {
        redirect(dashboard_url_for_role($user['role']));
    }
}

// -----------------------------------------------------------------
// লগইন / লগআউট
// -----------------------------------------------------------------

/**
 * login_user() — সফল যাচাইয়ের পর সেশন বসানো।
 * Session fixation প্রতিরোধে session ID regenerate করা হয়।
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    // CSRF টোকেন নতুন সেশনের জন্য আবার বানানো হবে (functions.php-তে lazy)
    unset($_SESSION['csrf_token']);
}

/**
 * logout_user() — সেশন পুরোপুরি ধ্বংস + সেশন কুকি মুছে ফেলা।
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
