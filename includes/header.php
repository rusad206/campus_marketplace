<?php
/**
 * Campus Marketplace — কমন হেডার (Phase 2)
 *
 * সব পেজের শুরুতে ইনক্লুড করবেন:
 *   $pageTitle = 'রেজিস্ট্রেশন';
 *   require_once __DIR__ . '/includes/header.php';
 *
 * এটি auth.php (সেশন + $pdo + হেল্পার) লোড করে, <head> ও ন্যাভবার
 * দেখিয়ে <main> খুলে দেয়। পেজের শেষে includes/footer.php বসবে।
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'Campus Marketplace';
$flash = get_flash();
?>
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Campus Marketplace — ক্যাম্পাসের ভেতরেই কেনাবেচা।">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>

<main class="container py-4">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="বন্ধ করুন"></button>
        </div>
    <?php endif; ?>
