<?php
/**
 * Campus Marketplace — অ্যাডমিন ড্যাশবোর্ড (Phase 3)
 *
 * শুধু লগইন করা admin ঢুকতে পারবে (require_role)।
 * ছাত্র এখানে ঢুকতে চাইলে নিজের ড্যাশবোর্ডে ফেরত যাবে।
 *
 * দেখায়: পরিসংখ্যান, অনুমোদনের অপেক্ষায় থাকা বিজ্ঞাপন
 * (approve / reject — reject-এ কারণ লেখা বাধ্যতামূলক),
 * খোলা রিপোর্ট (resolve / dismiss), আর সম্প্রতি বাতিল
 * হওয়া বিজ্ঞাপন (কারণসহ)।
 * আসল অ্যাকশনগুলো admin/moderate.php-তে হয় (শুধু POST + CSRF)।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php'; // listing_image_url()

require_role('admin');

$user = current_user();

// -----------------------------------------------------------------
// পরিসংখ্যান + তালিকা
// -----------------------------------------------------------------
$stats = ['users' => 0, 'listings' => 0, 'pending' => 0, 'reports' => 0];
$pendingListings = [];
$openReports = [];
$recentRejected = [];
try {
    $stats['users']    = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['listings'] = (int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
    $stats['pending']  = (int) $pdo->query("SELECT COUNT(*) FROM listings WHERE moderation_status = 'pending'")->fetchColumn();
    $stats['reports']  = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn();

    $pendingStmt = $pdo->query(
        'SELECT l.*, c.name AS category_name, u.name AS seller_name, u.email AS seller_email ' .
        'FROM listings l ' .
        'JOIN categories c ON c.id = l.category_id ' .
        'JOIN users u ON u.id = l.seller_id ' .
        "WHERE l.moderation_status = 'pending' " .
        'ORDER BY l.created_at ASC, l.id ASC'
    );
    $pendingListings = $pendingStmt->fetchAll();

    $reportStmt = $pdo->query(
        'SELECT r.*, l.title AS listing_title, u.name AS reporter_name ' .
        'FROM reports r ' .
        'JOIN listings l ON l.id = r.listing_id ' .
        'JOIN users u ON u.id = r.reporter_id ' .
        "WHERE r.status = 'open' " .
        'ORDER BY r.created_at ASC, r.id ASC'
    );
    $openReports = $reportStmt->fetchAll();

    $rejectedStmt = $pdo->query(
        'SELECT l.*, u.name AS seller_name ' .
        'FROM listings l JOIN users u ON u.id = l.seller_id ' .
        "WHERE l.moderation_status = 'rejected' " .
        'ORDER BY l.updated_at DESC, l.id DESC LIMIT 5'
    );
    $recentRejected = $rejectedStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Admin dashboard failed: ' . $e->getMessage());
}

$reportReasons = [
    'fake'        => 'ভুয়া বিজ্ঞাপন',
    'scam'        => 'প্রতারণা',
    'offensive'   => 'অশোভন ভাষা / ছবি',
    'wrong_price' => 'ভুল দাম',
    'other'       => 'অন্যান্য',
];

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

<!-- ============================================================ -->
<!-- অনুমোদনের অপেক্ষায় থাকা বিজ্ঞাপন -->
<!-- ============================================================ -->
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold">অনুমোদনের অপেক্ষায় (<?= e(to_bengali_digits((string) count($pendingListings))) ?>)</span>
    </div>

    <?php if (empty($pendingListings)): ?>
        <div class="card-body text-center text-muted py-4">
            কোনো বিজ্ঞাপন অনুমোদনের অপেক্ষায় নেই। 🎉
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">বিজ্ঞাপন</th>
                        <th scope="col">দাম</th>
                        <th scope="col">সেলার</th>
                        <th scope="col">জমা দেওয়া</th>
                        <th scope="col" class="text-end">সিদ্ধান্ত</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingListings as $listing): ?>
                        <?php $imageUrl = listing_image_url($listing['image']); ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($imageUrl !== ''): ?>
                                        <img src="<?= e($imageUrl) ?>" alt="" class="rounded"
                                             style="width: 56px; height: 56px; object-fit: cover;">
                                    <?php else: ?>
                                        <span class="d-flex align-items-center justify-content-center bg-light rounded text-muted"
                                              style="width: 56px; height: 56px;">📦</span>
                                    <?php endif; ?>
                                    <div>
                                        <a href="<?= e(BASE_URL) ?>/listing.php?id=<?= (int) $listing['id'] ?>"
                                           class="fw-semibold text-decoration-none text-dark">
                                            <?= e($listing['title']) ?>
                                        </a>
                                        <div class="small text-muted">
                                            <?= e($listing['category_name']) ?> &middot; <?= e(condition_label($listing['item_condition'] ?? null)) ?>
                                        </div>
                                        <div class="small text-muted" style="max-width: 320px;">
                                            <?= e(mb_strimwidth((string) $listing['description'], 0, 120, '…')) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap"><?= e(format_price($listing['price'])) ?></td>
                            <td>
                                <?= e($listing['seller_name']) ?>
                                <div class="small text-muted"><?= e($listing['seller_email']) ?></div>
                            </td>
                            <td class="text-nowrap small text-muted"><?= e(time_ago($listing['created_at'])) ?></td>
                            <td class="text-end">
                                <form action="<?= e(BASE_URL) ?>/admin/moderate.php" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm">✓ অনুমোদন</button>
                                </form>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#reject-<?= (int) $listing['id'] ?>"
                                        aria-expanded="false">
                                    ✕ বাতিল
                                </button>
                                <div class="collapse mt-2" id="reject-<?= (int) $listing['id'] ?>">
                                    <form action="<?= e(BASE_URL) ?>/admin/moderate.php" method="post" class="text-start">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                        <label class="form-label small" for="note-<?= (int) $listing['id'] ?>">বাতিলের কারণ * (সেলার দেখতে পাবে)</label>
                                        <textarea id="note-<?= (int) $listing['id'] ?>" name="moderation_note" rows="2"
                                                  maxlength="500" required class="form-control form-control-sm mb-2"
                                                  placeholder="যেমন: ছবি স্পষ্ট নয় / দাম অবাস্তব"></textarea>
                                        <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="return confirm('এই বিজ্ঞাপনটি কি সত্যিই বাতিল করতে চান?');">
                                            বাতিল করুন
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ============================================================ -->
<!-- খোলা রিপোর্ট -->
<!-- ============================================================ -->
<div class="card mt-4">
    <div class="card-header fw-bold">খোলা রিপোর্ট (<?= e(to_bengali_digits((string) count($openReports))) ?>)</div>

    <?php if (empty($openReports)): ?>
        <div class="card-body text-center text-muted py-4">
            কোনো খোলা রিপোর্ট নেই। 🎉
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">বিজ্ঞাপন</th>
                        <th scope="col">কারণ</th>
                        <th scope="col">রিপোর্টকারী</th>
                        <th scope="col">তারিখ</th>
                        <th scope="col" class="text-end">সিদ্ধান্ত</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($openReports as $report): ?>
                        <tr>
                            <td>
                                <a href="<?= e(BASE_URL) ?>/listing.php?id=<?= (int) $report['listing_id'] ?>"
                                   class="fw-semibold text-decoration-none text-dark">
                                    <?= e($report['listing_title']) ?>
                                </a>
                            </td>
                            <td><?= e($reportReasons[$report['reason']] ?? $report['reason']) ?></td>
                            <td><?= e($report['reporter_name']) ?></td>
                            <td class="text-nowrap small text-muted"><?= e(time_ago($report['created_at'])) ?></td>
                            <td class="text-end text-nowrap">
                                <form action="<?= e(BASE_URL) ?>/admin/moderate.php" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="resolve_report">
                                    <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">
                                    <button type="submit" class="btn btn-success btn-sm">✓ সমাধান হয়েছে</button>
                                </form>
                                <form action="<?= e(BASE_URL) ?>/admin/moderate.php" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="dismiss_report">
                                    <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">বাতিল</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ============================================================ -->
<!-- সম্প্রতি বাতিল হওয়া বিজ্ঞাপন -->
<!-- ============================================================ -->
<?php if (!empty($recentRejected)): ?>
    <div class="card mt-4">
        <div class="card-header fw-bold">সম্প্রতি বাতিল হওয়া বিজ্ঞাপন</div>
        <ul class="list-group list-group-flush">
            <?php foreach ($recentRejected as $listing): ?>
                <li class="list-group-item">
                    <a href="<?= e(BASE_URL) ?>/listing.php?id=<?= (int) $listing['id'] ?>"
                       class="fw-semibold text-decoration-none text-dark"><?= e($listing['title']) ?></a>
                    <span class="text-muted small"> — <?= e($listing['seller_name']) ?></span>
                    <div class="small text-muted">কারণ: <?= e($listing['moderation_note'] ?? '—') ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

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
