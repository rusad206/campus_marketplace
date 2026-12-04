<?php
/**
 * Campus Marketplace — ছাত্র ড্যাশবোর্ড (Phase 3)
 *
 * শুধু লগইন করা student ঢুকতে পারবে (require_role)।
 * দেখায়: নিজের বিজ্ঞাপনের সংখ্যা, পছন্দের বিজ্ঞাপন, অপঠিত বার্তা,
 * এবং নিজের সব বিজ্ঞাপনের তালিকা — বিক্রির অবস্থা (available /
 * reserved / sold) + মডারেশন অবস্থা (pending / approved / rejected),
 * এডিট ও ডিলিট বোতামসহ।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

require_role('student');

$user = current_user();
$userId = (int) $user['id'];

// -----------------------------------------------------------------
// পরিসংখ্যান + নিজের বিজ্ঞাপন
// -----------------------------------------------------------------
try {
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM listings WHERE seller_id = ?');
    $countStmt->execute([$userId]);
    $myListingCount = (int) $countStmt->fetchColumn();

    $favStmt = $pdo->prepare('SELECT COUNT(*) FROM favourites WHERE user_id = ?');
    $favStmt->execute([$userId]);
    $favouriteCount = (int) $favStmt->fetchColumn();

    $msgStmt = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
    $msgStmt->execute([$userId]);
    $unreadCount = (int) $msgStmt->fetchColumn();

    $rvStmt = $pdo->prepare('SELECT COUNT(*) FROM recently_viewed WHERE user_id = ?');
    $rvStmt->execute([$userId]);
    $recentlyViewedCount = (int) $rvStmt->fetchColumn();

    $listStmt = $pdo->prepare(
        'SELECT l.*, c.name AS category_name ' .
        'FROM listings l JOIN categories c ON c.id = l.category_id ' .
        'WHERE l.seller_id = ? ORDER BY l.created_at DESC, l.id DESC'
    );
    $listStmt->execute([$userId]);
    $myListings = $listStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Student dashboard failed: ' . $e->getMessage());
    $myListingCount = $favouriteCount = $unreadCount = $recentlyViewedCount = 0;
    $myListings = [];
}

$statusLabels = [
    'available' => ['উপলব্ধ', 'success'],
    'reserved'  => ['সংরক্ষিত', 'warning'],
    'sold'      => ['বিক্রি হয়েছে', 'secondary'],
];
$moderationLabels = [
    'pending'  => ['অনুমোদনের অপেক্ষায়', 'warning'],
    'approved' => ['অনুমোদিত', 'success'],
    'rejected' => ['বাতিল', 'danger'],
];

$pageTitle = 'ছাত্র ড্যাশবোর্ড';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1">স্বাগতম, <?= e($user['name']) ?> 👋</h1>
        <p class="text-muted mb-0">ছাত্র ড্যাশবোর্ড — <?= e($user['email']) ?></p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <span class="badge bg-primary fs-6">ছাত্র</span>
        <a href="<?= e(BASE_URL) ?>/student/create_listing.php" class="btn btn-navy">＋ নতুন বিজ্ঞাপন দিন</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-3">
        <div class="card dashboard-card h-100">
            <div class="card-body text-center">
                <div class="stat-number"><?= e(to_bengali_digits((string) $myListingCount)) ?></div>
                <p class="text-muted mb-0">আমার বিজ্ঞাপন</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <a href="<?= e(BASE_URL) ?>/student/favourites.php" class="text-decoration-none text-dark">
            <div class="card dashboard-card h-100">
                <div class="card-body text-center">
                    <div class="stat-number"><?= e(to_bengali_digits((string) $favouriteCount)) ?></div>
                    <p class="text-muted mb-0">পছন্দের বিজ্ঞাপন</p>
                    <span class="small text-navy">তালিকা দেখুন →</span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="<?= e(BASE_URL) ?>/student/messages.php" class="text-decoration-none text-dark">
            <div class="card dashboard-card h-100">
                <div class="card-body text-center">
                    <div class="stat-number"><?= e(to_bengali_digits((string) $unreadCount)) ?></div>
                    <p class="text-muted mb-0">অপঠিত বার্তা</p>
                    <span class="small text-navy">ইনবক্স দেখুন →</span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="<?= e(BASE_URL) ?>/student/recently_viewed.php" class="text-decoration-none text-dark">
            <div class="card dashboard-card h-100">
                <div class="card-body text-center">
                    <div class="stat-number"><?= e(to_bengali_digits((string) $recentlyViewedCount)) ?></div>
                    <p class="text-muted mb-0">সম্প্রতি দেখা</p>
                    <span class="small text-navy">তালিকা দেখুন →</span>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-bold">আমার বিজ্ঞাপন</span>
        <a href="<?= e(BASE_URL) ?>/student/create_listing.php" class="btn btn-navy btn-sm">＋ নতুন বিজ্ঞাপন দিন</a>
    </div>

    <?php if (empty($myListings)): ?>
        <div class="card-body text-center text-muted py-5">
            <p class="mb-3">আপনি এখনো কোনো বিজ্ঞাপন দেননি।</p>
            <a href="<?= e(BASE_URL) ?>/student/create_listing.php" class="btn btn-navy">প্রথম বিজ্ঞাপন দিন</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">বিজ্ঞাপন</th>
                        <th scope="col">দাম</th>
                        <th scope="col">অবস্থা</th>
                        <th scope="col">অনুমোদন</th>
                        <th scope="col">পোস্ট করা</th>
                        <th scope="col" class="text-end">কাজ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myListings as $listing): ?>
                        <?php
                        [$statusText, $statusClass] = $statusLabels[$listing['status']] ?? ['—', 'secondary'];
                        [$modText, $modClass] = $moderationLabels[$listing['moderation_status']] ?? ['—', 'secondary'];
                        $imageUrl = listing_image_url($listing['image']);
                        $canEdit = $listing['status'] !== 'sold';
                        ?>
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
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap"><?= e(format_price($listing['price'])) ?></td>
                            <td>
                                <span class="badge bg-<?= e($statusClass) ?>"><?= e($statusText) ?></span>
                                <?php if ($listing['moderation_status'] === 'approved'): ?>
                                    <form action="<?= e(BASE_URL) ?>/student/status_listing.php" method="post"
                                          class="mt-1 d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                        <select name="status" aria-label="বিক্রির অবস্থা বদলান"
                                                class="form-select form-select-sm" style="width: auto;">
                                            <?php foreach ($statusLabels as $value => [$label, $class]): ?>
                                                <option value="<?= e($value) ?>" <?= $listing['status'] === $value ? 'selected' : '' ?>>
                                                    <?= e($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline-navy btn-sm">বদলান</button>
                                    </form>
                                <?php else: ?>
                                    <div class="small text-muted mt-1">অনুমোদনের পর বদলানো যাবে</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= e($modClass) ?>"><?= e($modText) ?></span>
                                <?php if ($listing['moderation_status'] === 'rejected' && !empty($listing['moderation_note'])): ?>
                                    <div class="small text-danger mt-1">কারণ: <?= e($listing['moderation_note']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap small text-muted"><?= e(time_ago($listing['created_at'])) ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($canEdit): ?>
                                    <a href="<?= e(BASE_URL) ?>/student/edit_listing.php?id=<?= (int) $listing['id'] ?>"
                                       class="btn btn-outline-primary btn-sm">এডিট</a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled
                                            title="বিক্রি হয়ে যাওয়া বিজ্ঞাপন এডিট করা যায় না">এডিট</button>
                                <?php endif; ?>
                                <form action="<?= e(BASE_URL) ?>/student/delete_listing.php" method="post" class="d-inline"
                                      onsubmit="return confirm('এই বিজ্ঞাপনটি কি সত্যিই মুছে ফেলতে চান?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">ডিলিট</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card mt-4">
    <div class="card-header fw-bold">দ্রুত লিংক</div>
    <div class="card-body">
        <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-outline-navy me-2 mb-2">বিজ্ঞাপন দেখুন</a>
        <a href="<?= e(BASE_URL) ?>/index.php#categories" class="btn btn-outline-navy me-2 mb-2">ক্যাটাগরি দেখুন</a>
        <a href="<?= e(BASE_URL) ?>/student/favourites.php" class="btn btn-outline-navy me-2 mb-2">পছন্দের বিজ্ঞাপন</a>
        <a href="<?= e(BASE_URL) ?>/student/recently_viewed.php" class="btn btn-outline-navy me-2 mb-2">সম্প্রতি দেখা</a>
        <a href="<?= e(BASE_URL) ?>/student/messages.php" class="btn btn-outline-navy me-2 mb-2">বার্তা<?= $unreadCount > 0 ? ' (' . e(to_bengali_digits((string) $unreadCount)) . 'টি নতুন)' : '' ?></a>
        <form action="<?= e(BASE_URL) ?>/logout.php" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-navy mb-2">লগআউট</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
