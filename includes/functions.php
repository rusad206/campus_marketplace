<?php
/**
 * Campus Marketplace — সাধারণ হেল্পার ফাংশন
 *
 * এই ফাইলটি database.php ছাড়াও একা চলবে — কোনো ডেটাবেস
 * কানেকশনের প্রয়োজন নেই। শুধু include করলেই হবে:
 *   require_once __DIR__ . '/functions.php';
 *
 * নোট: session_start() এখানে করা হয় না — সেটি includes/auth.php
 * (Phase 2) করবে, যাতে সেশন নিয়ন্ত্রণ এক জায়গায় থাকে।
 */

declare(strict_types=1);

// -----------------------------------------------------------------
// আউটপুট এস্কেপ / ইনপুট পরিষ্কার
// -----------------------------------------------------------------

/**
 * e() — HTML আউটপুট এস্কেপ (XSS প্রতিরোধ)
 * ব্যবহার: <?= e($listing['title']) ?>
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * clean_input() — ফর্ম ইনপুট পরিষ্কার করা
 * (অপ্রয়োজনীয় স্পেস বাদ, ব্যাকস্ল্যাশ বাদ, HTML এস্কেপ নয় —
 *  ডেটাবেসে ঢোকানোর আগে prepared statement-ই যথেষ্ট।)
 */
function clean_input(?string $value): string
{
    $value = trim((string) $value);
    $value = stripslashes($value);
    return $value;
}

/**
 * input() — $_POST / $_GET থেকে নিরাপদে মান নেওয়া
 * ব্যবহার: $title = input('title');           // POST, ডিফল্ট ''
 *         $page  = (int) input('page', 1, INPUT_GET);
 */
function input(string $key, mixed $default = '', int $source = INPUT_POST): mixed
{
    $value = filter_input($source, $key);
    return $value === null || $value === false ? $default : $value;
}

// -----------------------------------------------------------------
// ফ্ল্যাশ মেসেজ (একবার দেখিয়ে মুছে যাবে)
// -----------------------------------------------------------------

/**
 * set_flash('success', 'রেজিস্ট্রেশন সফল হয়েছে!')
 * type: success | error | warning | info
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * get_flash() — মেসেজটি নিয়ে সেশন থেকে মুছে ফেলে।
 * ভিউতে: <?php if ($flash = get_flash()): ?> ... <?php endif; ?>
 */
function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// -----------------------------------------------------------------
// রিডাইরেক্ট
// -----------------------------------------------------------------

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// -----------------------------------------------------------------
// CSRF সুরক্ষা
// -----------------------------------------------------------------

/** csrf_token() — সেশনে একটি টোকেন বানিয়ে/রেখে ফেরত দেয় */
function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** csrf_field() — ফর্মের ভেতরে বসানোর hidden input */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** verify_csrf_token() — জমা দেওয়া টোকেন যাচাই করে */
function verify_csrf_token(?string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $expected = $_SESSION['csrf_token'] ?? '';
    return $token !== null && $expected !== '' && hash_equals($expected, $token);
}

// -----------------------------------------------------------------
// ফর্মের পুরনো মান (validation ব্যর্থ হলে আবার দেখানো)
// -----------------------------------------------------------------

function old(string $key, string $default = ''): string
{
    return e((string) ($_SESSION['old_input'][$key] ?? $default));
}

/** ফর্ম জমার আগে পুরনো ইনপুট সংরক্ষণ (redirect-এর আগে ডাকবেন) */
function keep_old_input(array $data): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['old_input'] = $data;
}

/** পুরনো ইনপুট মুছে ফেলা (সফল জমার পর) */
function clear_old_input(): void
{
    unset($_SESSION['old_input']);
}

// -----------------------------------------------------------------
// ফরম্যাটিং
// -----------------------------------------------------------------

/** format_price(1250) → "৳ ১,২৫০.০০" (বাংলা সংখ্যায়) */
function format_price(float|int|string $price): string
{
    $formatted = number_format((float) $price, 2);
    return '৳ ' . to_bengali_digits($formatted);
}

/** to_bengali_digits('123') → '১২৩' */
function to_bengali_digits(string $value): string
{
    $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', ','];
    $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯', '.', ','];
    return str_replace($en, $bn, $value);
}

/**
 * time_ago() — "৫ মিনিট আগে", "২ ঘণ্টা আগে", "৩ দিন আগে"
 * $datetime: 'Y-m-d H:i:s' ফরম্যাটের স্ট্রিং বা DateTime
 */
function time_ago(string|DateTimeInterface $datetime): string
{
    $time = $datetime instanceof DateTimeInterface
        ? $datetime->getTimestamp()
        : strtotime((string) $datetime);

    if ($time === false) {
        return '';
    }

    $diff = time() - $time;
    if ($diff < 0) {
        $diff = 0;
    }

    $units = [
        31536000 => 'বছর',
        2592000  => 'মাস',
        86400    => 'দিন',
        3600     => 'ঘণ্টা',
        60       => 'মিনিট',
        1        => 'সেকেন্ড',
    ];

    foreach ($units as $seconds => $label) {
        if ($diff >= $seconds) {
            $value = (int) floor($diff / $seconds);
            return to_bengali_digits((string) $value) . ' ' . $label . ' আগে';
        }
    }

    return 'এইমাত্র';
}

/** slugify() — "Mobile Phone" → "mobile-phone" (ক্যাটাগরির slug-এর জন্য) */
function slugify(string $text): string
{
    $text = function_exists('mb_strtolower')
        ? mb_strtolower(trim($text), 'UTF-8')
        : strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';
    return trim($text, '-');
}

// -----------------------------------------------------------------
// লিস্টিংয়ের অবস্থা (condition)
// -----------------------------------------------------------------

/** condition_labels() — item_condition মান → বাংলা লেবেল */
function condition_labels(): array
{
    return [
        'new'      => 'নতুন',
        'like_new' => 'প্রায় নতুন',
        'good'     => 'ভালো',
        'fair'     => 'মোটামুটি',
    ];
}

/** condition_label('good') → 'ভালো' (অজানা মান হলে '—') */
function condition_label(?string $value): string
{
    return condition_labels()[$value ?? ''] ?? '—';
}
