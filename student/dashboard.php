<?php
/**
 * Campus Marketplace — ছাত্র ড্যাশবোর্ড (Phase 2 placeholder)
 * শুধু লগইন করা student ঢুকতে পারবে (require_role)।
 * Phase 3-তে এখানে আসবে: নিজের বিজ্ঞাপন, পছন্দ, বার্তা।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$user = current_user();

$pageTitle = 'ছাত্র ড্যাশবোর্ড';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1">স্বাগতম, <?= e($user['name']) ?> 👋</h1>
        <p class="text-muted mb-0">ছাত্র ড্যাশবোর্ড — <?= e($user['email']) ?></p>
    </div>
    <span class="badge bg-primary fs-6">ছাত্র</span>
</div>

<div class="alert alert-info" role="alert">
    🚧 <strong>Phase 3-তে আসছে:</strong> এখানে আপনার বিজ্ঞাপন, পছন্দের তালিকা,
    সম্প্রতি দেখা বিজ্ঞাপন ও বার্তা দেখা যাবে। এখনো শুধু ড্যাশবোর্ডের কাঠামো তৈরি।
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card dashboard-card h-100">
            <div class="card-body text-center">
                <div class="stat-number">০</div>
                <p class="text-muted mb-0">আমার বিজ্ঞাপন</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card dashboard-card h-100">
            <div class="card-body text-center">
                <div class="stat-number">০</div>
                <p class="text-muted mb-0">পছন্দের বিজ্ঞাপন</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card dashboard-card h-100">
            <div class="card-body text-center">
                <div class="stat-number">০</div>
                <p class="text-muted mb-0">অপঠিত বার্তা</p>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header fw-bold">দ্রুত লিংক</div>
    <div class="card-body">
        <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-outline-navy me-2 mb-2">বিজ্ঞাপন দেখুন</a>
        <a href="<?= e(BASE_URL) ?>/index.php#categories" class="btn btn-outline-navy me-2 mb-2">ক্যাটাগরি দেখুন</a>
        <form action="<?= e(BASE_URL) ?>/logout.php" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-navy mb-2">লগআউট</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
