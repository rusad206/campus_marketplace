<?php
/**
 * Campus Marketplace — ছাত্র রেজিস্ট্রেশন (Phase 2)
 *
 * নতুন অ্যাকাউন্ট সবসময় student রোলে তৈরি হয় — ফর্মে কোনো
 * role-select নেই (অ্যাডমিন বানানো হয় ডেটাবেস থেকে, README দেখুন)।
 * সফল হলে login.php-তে redirect + ফ্ল্যাশ মেসেজ।
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php'; // সেশন + $pdo + হেল্পার

guest_only();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- CSRF যাচাই (টোকেন ছাড়া/ভুল টোকেনে ফর্ম ব্লক) ---
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করুন।');
        redirect(BASE_URL . '/register.php');
    }

    $name            = clean_input($_POST['name'] ?? '');
    $email           = clean_input($_POST['email'] ?? '');
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    // পুরনো মান সংরক্ষণ (পাসওয়ার্ড কখনো নয়)
    keep_old_input(['name' => $name, 'email' => $email]);

    // --- Server-side validation ---
    if ($name === '' || mb_strlen($name) < 2) {
        $errors['name'] = 'নাম কমপক্ষে ২ অক্ষরের হতে হবে।';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'নাম ১০০ অক্ষরের বেশি হতে পারবে না।';
    }

    if ($email === '') {
        $errors['email'] = 'ইমেইল ঠিকানা দিন।';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'সঠিক ইমেইল ঠিকানা দিন (যেমন: name@example.com)।';
    } elseif (mb_strlen($email) > 255) {
        $errors['email'] = 'ইমেইল ঠিকানা অনেক বড়।';
    }

    if ($password === '') {
        $errors['password'] = 'পাসওয়ার্ড দিন।';
    } elseif (mb_strlen($password) < 6) {
        $errors['password'] = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।';
    }

    if ($passwordConfirm === '') {
        $errors['password_confirm'] = 'পাসওয়ার্ড আবার লিখুন।';
    } elseif ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'দুটি পাসওয়ার্ড মিলছে না।';
    }

    // --- Duplicate email ব্লক (prepared statement) ---
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch() !== false) {
            $errors['email'] = 'এই ইমেইল দিয়ে ইতিমধ্যে একটি অ্যাকাউন্ট আছে। লগইন করুন।';
        }
    }

    // --- সংরক্ষণ: password_hash() — প্লেইন টেক্সট কখনো নয় ---
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $hash, 'student']); // সবাই student

        clear_old_input();
        set_flash('success', 'রেজিস্ট্রেশন সফল হয়েছে! এখন আপনার ইমেইল ও পাসওয়ার্ড দিয়ে লগইন করুন।');
        redirect(BASE_URL . '/login.php');
    }
}

$pageTitle = 'রেজিস্ট্রেশন';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card auth-card shadow-sm">
            <div class="card-header text-center">
                <h1 class="h4 mb-0">নতুন অ্যাকাউন্ট খুলুন</h1>
                <p class="mb-0 small opacity-75">ছাত্র হিসেবে Campus Marketplace-এ যোগ দিন</p>
            </div>
            <div class="card-body p-4">
                <form action="<?= e(BASE_URL) ?>/register.php" method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="name" class="form-label">নাম</label>
                        <input type="text" id="name" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                               value="<?= old('name') ?>" maxlength="100" required autofocus placeholder="আপনার পুরো নাম">
                        <?php if (isset($errors['name'])): ?><div class="invalid-feedback d-block"><?= e($errors['name']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">ইমেইল ঠিকানা</label>
                        <input type="email" id="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                               value="<?= old('email') ?>" maxlength="255" required placeholder="name@example.com">
                        <?php if (isset($errors['email'])): ?><div class="invalid-feedback d-block"><?= e($errors['email']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">পাসওয়ার্ড <small class="text-muted">(কমপক্ষে ৬ অক্ষর)</small></label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                                   minlength="6" required placeholder="পাসওয়ার্ড দিন">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password" aria-label="পাসওয়ার্ড দেখুন/লুকান">👁️</button>
                        </div>
                        <?php if (isset($errors['password'])): ?><div class="invalid-feedback d-block"><?= e($errors['password']) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirm" class="form-label">পাসওয়ার্ড নিশ্চিত করুন</label>
                        <div class="input-group">
                            <input type="password" id="password_confirm" name="password_confirm" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                                   minlength="6" required placeholder="পাসওয়ার্ড আবার লিখুন">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password_confirm" aria-label="পাসওয়ার্ড দেখুন/লুকান">👁️</button>
                        </div>
                        <?php if (isset($errors['password_confirm'])): ?><div class="invalid-feedback d-block"><?= e($errors['password_confirm']) ?></div><?php endif; ?>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-navy btn-lg">রেজিস্টার করুন</button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <span class="text-muted">ইতিমধ্যে অ্যাকাউন্ট আছে?</span>
                <a href="<?= e(BASE_URL) ?>/login.php">লগইন করুন</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
