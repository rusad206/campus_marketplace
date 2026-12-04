<?php
/**
 * Campus Marketplace — পছন্দের বিজ্ঞাপনের তালিকা (Phase 3)
 *
 * শুধু লগইন করা student ঢুকতে পারবে (require_role)।
 * দেখায়: নিজের favourites টেবিলের বিজ্ঞাপনগুলো, নতুন পছন্দ করা
 * আগে (favourites.created_at DESC)। কার্ডের হার্ট বোতাম দিয়েই
 * পছন্দ থেকে সরানো যায় (favourite_toggle.php, POST + CSRF) —
 * তাই এখানে আলাদা সরানোর ফর্ম লাগে না।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$user = current_user();
$userId = (int) $user['id'];

try {
    $stmt = $pdo->prepare(
        'SELECT l.id, l.title, l.price, l.image, l.status, l.created_at, ' .
        'c.name AS category_name, u.name AS seller_name, f.created_at AS favourited_at ' .
        'FROM favourites f ' .
        'JOIN listings l ON l.id = f.listing_id ' .
        'JOIN categories c ON c.id = l.category_id ' .
        'JOIN users u ON u.id = l.seller_id ' .
        'WHERE f.user_id = ? ' .
        'ORDER BY f.created_at DESC, f.listing_id DESC LIMIT 48'
    );
    $stmt->execute([$userId]);
    $favourites = $stmt->fetchAll();
    // listing_card.php is_favourite দেখে হার্ট ভরা দেখায়
    foreach ($favourites as &$listing) {
        $listing['is_favourite'] = 1;
    }
    unset($listing);
} catch (PDOException $e) {
    error_log('Favourites list failed: ' . $e->getMessage());
    $favourites = [];
}

$pageTitle = 'পছন্দের বিজ্ঞাপন';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1">♥ পছন্দের বিজ্ঞাপন</h1>
        <p class="text-muted mb-0">মোট <?= e(to_bengali_digits((string) count($favourites))) ?>টি বিজ্ঞাপন পছন্দ করেছেন</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/listings.php" class="btn btn-navy">আরও বিজ্ঞাপন দেখুন</a>
</div>

<?php if (empty($favourites)): ?>
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            <p class="mb-3">আপনি এখনো কোনো বিজ্ঞাপন পছন্দ করেননি।</p>
            <a href="<?= e(BASE_URL) ?>/listings.php" class="btn btn-navy">বিজ্ঞাপন দেখুন</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($favourites as $listing): ?>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <p class="small text-muted mb-1">পছন্দ করেছেন: <?= e(time_ago($listing['favourited_at'])) ?></p>
                <?php require __DIR__ . '/../includes/listing_card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="text-muted small mt-3">কার্ডের ♥ বোতামে চাপ দিলে বিজ্ঞাপনটি পছন্দের তালিকা থেকে সরে যাবে।</p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
