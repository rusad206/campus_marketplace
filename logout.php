<?php
/**
 * Campus Marketplace — লগআউট (Phase 2)
 *
 * শুধু POST রিকোয়েস্টে লগআউট হবে (CSRF টোকেনসহ)।
 * GET রিকোয়েস্টে 405 Method Not Allowed দেওয়া হয় — লিংকে ক্লিক
 * করে বা ছবি/প্রিফেচ দিয়ে কেউ দুর্ঘটনাবশত লগআউট করাতে পারবে না।
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php'; // সেশন + হেল্পার (কোনো আউটপুট নয়)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    ?>
    <!doctype html>
    <html lang="bn">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>405 Method Not Allowed — <?= e(APP_NAME) ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container py-5 text-center" style="max-width: 560px;">
            <h1 class="display-6">405 — Method Not Allowed</h1>
            <p class="text-muted">লগআউট শুধু POST ফর্ম দিয়ে করা যায়। অনুগ্রহ করে ন্যাভবারের <strong>Logout</strong> বোতামটি ব্যবহার করুন।</p>
            <a class="btn btn-navy btn-primary" href="<?= e(BASE_URL) ?>/index.php">হোমপেজে ফিরুন</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// POST: CSRF যাচাই না হলে লগআউট হবে না
if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    set_flash('error', 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে — লগআউট হয়নি। আবার চেষ্টা করুন।');
    redirect(BASE_URL . '/index.php');
}

logout_user(); // সেশন destroy + কুকি মুছে ফেলা

// নতুন (খালি) সেশনে ফ্ল্যাশ মেসেজ বসানো যায় — logout_user()-এর পর
set_flash('success', 'আপনি সফলভাবে লগআউট হয়েছেন। আবার আসবেন!');
redirect(BASE_URL . '/index.php');
