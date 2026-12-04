<?php
/**
 * Campus Marketplace — প্রোডাক্ট কার্ড (shared partial)
 *
 * index.php ও listings.php থেকে লুপের ভেতরে ইনক্লুড করা হয়।
 * প্রত্যাশিত ভেরিয়েবল: $listing (array) —
 *   id, title, price, image, status, category_name, seller_name,
 *   created_at, এবং লগইন করা থাকলে is_favourite (0/1)।
 * ছবি না থাকলে CSS placeholder দেখায় (বাইরের কোনো ছবির লিংক নয়)।
 */

declare(strict_types=1);

$statusLabels = [
    'available' => ['উপলব্ধ', 'success'],
    'reserved'  => ['সংরক্ষিত', 'warning'],
    'sold'      => ['বিক্রি হয়েছে', 'secondary'],
];
[$statusText, $statusClass] = $statusLabels[$listing['status']] ?? ['—', 'secondary'];
$isFavourite = !empty($listing['is_favourite']);
$imagePath = !empty($listing['image']) ? UPLOAD_DIR . '/' . basename((string) $listing['image']) : '';
$imageUrl = ($imagePath !== '' && is_file($imagePath))
    ? e(BASE_URL) . '/uploads/' . e(basename((string) $listing['image']))
    : '';
?>
<div class="card listing-card h-100 shadow-sm">
    <?php if ($imageUrl !== ''): ?>
        <img src="<?= $imageUrl ?>" class="card-img-top listing-img" alt="<?= e($listing['title']) ?>">
    <?php else: ?>
        <div class="listing-img-placeholder d-flex flex-column align-items-center justify-content-center text-muted">
            <span class="display-6">📦</span>
            <small><?= e($listing['category_name'] ?? '') ?></small>
        </div>
    <?php endif; ?>
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <h3 class="h6 card-title mb-1">
                <a href="<?= e(BASE_URL) ?>/listing.php?id=<?= (int) $listing['id'] ?>" class="text-decoration-none text-dark">
                    <?= e($listing['title']) ?>
                </a>
            </h3>
            <span class="badge bg-<?= e($statusClass) ?> flex-shrink-0"><?= e($statusText) ?></span>
        </div>
        <p class="text-muted small mb-1"><?= e($listing['category_name'] ?? '') ?></p>
        <p class="fw-bold text-navy fs-5 mb-2"><?= e(format_price($listing['price'])) ?></p>
        <p class="small text-muted mb-3">
            👤 <?= e($listing['seller_name'] ?? '') ?>
            &middot; <?= e(time_ago($listing['created_at'])) ?>
        </p>
        <div class="mt-auto d-flex gap-2">
            <a href="<?= e(BASE_URL) ?>/listing.php?id=<?= (int) $listing['id'] ?>" class="btn btn-navy btn-sm flex-grow-1">View Details</a>
            <?php if (is_logged_in()): ?>
                <form action="<?= e(BASE_URL) ?>/favourite_toggle.php" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                    <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/index.php') ?>">
                    <button type="submit" class="btn btn-sm <?= $isFavourite ? 'btn-danger' : 'btn-outline-danger' ?>"
                            title="<?= $isFavourite ? 'পছন্দ থেকে সরান' : 'পছন্দে যোগ করুন' ?>" aria-label="ফেভারিট">
                        <?= $isFavourite ? '♥' : '♡' ?>
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-outline-danger btn-sm" title="পছন্দ করতে লগইন করুন" aria-label="ফেভারিট">♡</a>
            <?php endif; ?>
        </div>
    </div>
</div>
