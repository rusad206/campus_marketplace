<?php
/**
 * Campus Marketplace — ন্যাভবার (Phase 2)
 *
 * লগইন অবস্থা অনুযায়ী মেনু বদলায়:
 *   অতিথি    → Home, Categories, Login, Register
 *   লগইনকৃত → Home, Categories, Dashboard, (নাম), Logout (POST ফর্ম)
 *
 * header.php থেকে ইনক্লুড হয়; current_user() auth.php থেকে আসে।
 */

declare(strict_types=1);

$user = current_user();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

// লগইন করা থাকলে অপঠিত বার্তার সংখ্যা (ন্যাভবারের ব্যাজের জন্য)
$unreadMessageCount = 0;
if ($user !== null) {
    try {
        global $pdo;
        $unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
        $unreadStmt->execute([(int) $user['id']]);
        $unreadMessageCount = (int) $unreadStmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Navbar unread count failed: ' . $e->getMessage());
        $unreadMessageCount = 0;
    }
}

function nav_active(string $path, string $currentPath): string
{
    return rtrim($path, '/') === rtrim($currentPath, '/') ? ' active' : '';
}
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-navy sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/index.php">🎓 <?= e(APP_NAME) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="মেনু খুলুন">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?= nav_active(BASE_URL . '/index.php', $currentPath) ?>" href="<?= e(BASE_URL) ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= nav_active(BASE_URL . '/listings.php', $currentPath) ?>" href="<?= e(BASE_URL) ?>/listings.php">Listings</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e(BASE_URL) ?>/index.php#categories">Categories</a>
                </li>
                <?php if ($user !== null): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= nav_active(dashboard_url_for_role($user['role']), $currentPath) ?>" href="<?= e(dashboard_url_for_role($user['role'])) ?>">Dashboard</a>
                    </li>
                    <?php if ($user['role'] === 'student'): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= nav_active(BASE_URL . '/student/messages.php', $currentPath) ?>" href="<?= e(BASE_URL) ?>/student/messages.php">বার্তা
                                <?php if ($unreadMessageCount > 0): ?>
                                    <span class="badge bg-danger rounded-pill"><?= e(to_bengali_digits((string) $unreadMessageCount)) ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <?php if ($user === null): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= nav_active(BASE_URL . '/login.php', $currentPath) ?>" href="<?= e(BASE_URL) ?>/login.php">Login</a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-light btn-sm" href="<?= e(BASE_URL) ?>/register.php">Register</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <span class="nav-link text-white-50">👋 <?= e($user['name']) ?>
                            <span class="badge bg-light text-navy ms-1"><?= e($user['role'] === 'admin' ? 'অ্যাডমিন' : 'ছাত্র') ?></span>
                        </span>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <?php /* Logout শুধু POST-এ হবে — GET লিংক নয় (CSRF/দুর্ঘটনাবশত লগআউট প্রতিরোধ) */ ?>
                        <form action="<?= e(BASE_URL) ?>/logout.php" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-light btn-sm">Logout</button>
                        </form>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
