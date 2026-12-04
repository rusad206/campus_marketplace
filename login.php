<?php
/**
 * Campus Marketplace — লগইন (Phase 2)
 *
 * ছাত্র ও অ্যাডমিন একই পেজে লগইন করে; সফল হলে রোল অনুযায়ী redirect:
 *   student → student/dashboard.php
 *   admin   → admin/dashboard.php
 * ভুল পাসওয়ার্ডে লগইন হবে না (password_verify)।
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php'; // সেশন + $pdo + হেল্পার

guest_only();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- CSRF যাচাই ---
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করুন।');
        redirect(BASE_URL . '/login.php');
    }

    $email    = clean_input($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    keep_old_input(['email' => $email]);

    if ($email === '' || $password === '') {
        $error = 'ইমেইল ও পাসওয়ার্ড দুটোই দিন।';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'সঠিক ইমেইল ঠিকানা দিন।';
    } else {
        // Prepared statement দিয়ে ব্যবহারকারী খোঁজা
        $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // password_verify() — ভুল পাসওয়ার্ডে লগইন হবে না
        if ($user === false || !password_verify($password, $user['password'])) {
            $error = 'ইমেইল বা পাসওয়ার্ড ভুল। আবার চেষ্টা করুন।';
        } else {
            clear_old_input();
            login_user($user); // session regenerate + user_id বসানো
            set_flash('success', 'স্বাগতম, ' . $user['name'] . '! সফলভাবে লগইন হয়েছে।');
            redirect(dashboard_url_for_role($user['role']));
        }
    }
}

$pageTitle = 'লগইন';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card auth-card shadow-sm">
            <div class="card-header text-center">
                <h1 class="h4 mb-0">লগইন করুন</h1>
                <p class="mb-0 small opacity-75">ছাত্র ও অ্যাডমিন — একই পেজে লগইন</p>
            </div>
            <div class="card-body p-4">
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form action="<?= e(BASE_URL) ?>/login.php" method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">ইমেইল ঠিকানা</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?= old('email') ?>" maxlength="255" required autofocus placeholder="name@example.com">
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">পাসওয়ার্ড</label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" class="form-control" required placeholder="পাসওয়ার্ড দিন">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password" aria-label="পাসওয়ার্ড দেখুন/লুকান">👁️</button>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-navy btn-lg">লগইন</button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <span class="text-muted">অ্যাকাউন্ট নেই?</span>
                <a href="<?= e(BASE_URL) ?>/register.php">রেজিস্টার করুন</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
