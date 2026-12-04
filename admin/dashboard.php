<?php
/**
 * Campus Marketplace — অ্যাডমিন ড্যাশবোর্ড (Phase 2 placeholder)
 * শুধু লগইন করা admin ঢুকতে পারবে (require_role)।
 * ছাত্র এখানে ঢুকতে চাইলে নিজের ড্যাশবোর্ডে ফেরত যাবে।
 * Phase 3-তে এখানে আসবে: বিজ্ঞাপন অনুমোদন, রিপোর্ট, ব্যবহারকারী ব্যবস্থাপনা।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$user = current_user();

// ছোট পরিসংখ্যান (Phase 2-তে শুধু দেখানোর জন্য)
$stats = ['users' => 0, 'listings' => 0, 'pending' => 0, 'reports' => 0];
try {
    $stats['users']    = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['listings'] = (int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
    $stats['pending']  = (int) $pdo->query("SELECT COUNT(*) FROM listings WHERE moderation_status = 'pending'")->fetchColumn();
    $stats['reports']  = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn();
} catch (PDOException $e) {
    error_log('Admin dashboard stats failed: ' . $e->getMessage());
}

$pageTitle = 'অ্যাডমিন ড্যাশবোর্ড';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1">অ্যাডমিন প্যানেল — স্বাগতম, <?= e($user['name']) ?> 🛡️</h1>
        <p class="text-muted mb-0"><?= e($user['email']) ?></p>
    </div>
    <span class="badge bg-danger fs-6">অ্যাডমিন</span>
</div>

<div class="alert alert-warning" role="alert">
    🚧 <strong>Phase 3-তে আসছে:</strong> এখানে বিজ্ঞাপন অনুমোদন/বাতিল,
    রিপোর্ট পর্যালোচনা ও ব্যবহারকারী ব্যবস্থাপনা থাকবে। এখনো শুধু ড্যাশবোর্ডের কাঠামো তৈরি।
</div>

<div class="row g-3">
    <div class="col-6 col-md-3">
        <div class="card dashboard-card h-100">
            <div class="card-body text-center">
                <div class="stat-number"><?= (int) $stats['users'] ?></div>
                <p class="text-muted mb-0">মোট ব্যবহারকারী</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card dashboard-card h-100">
            <div class="card-body text-center">
                <div class="stat-number"><?= (int) $stats['listings'] ?></div>
                <p class="text-muted mb-0">মোট বিজ্ঞাপন</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card dashboard-card h-100">
            <div class="card-body text-center">
                <div class="stat-number"><?= (int) $stats['pending'] ?></div>
                <p class="text-muted mb-0">অনুমোদনের অপেক্ষায়</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card dashboard-card h-100">
            <div class="card-body text-center">
                <div class="stat-number"><?= (int) $stats['reports'] ?></div>
                <p class="text-muted mb-0">খোলা রিপোর্ট</p>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header fw-bold">দ্রুত লিংক</div>
    <div class="card-body">
        <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-outline-navy me-2 mb-2">সাইট দেখুন</a>
        <form action="<?= e(BASE_URL) ?>/logout.php" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-navy mb-2">লগআউট</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
