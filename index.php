<?php
/**
 * Campus Marketplace — হোমপেজ (Phase 3)
 *
 * hero + সার্চ বার, ক্যাটাগরি টাইলস (ডেটাবেস থেকে, প্রতিটায়
 * উপলব্ধ বিজ্ঞাপনের সংখ্যাসহ), Latest Listings (অনুমোদিত ও
 * উপলব্ধ, নতুনগুলো আগে, ৮টা)।
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
$userId = $user !== null ? (int) $user['id'] : null;

$categories = [];
$latestListings = [];
$totalAvailable = 0;

try {
    // ক্যাটাগরি + প্রতিটায় উপলব্ধ বিজ্ঞাপনের সংখ্যা
    $categories = $pdo->query(
        'SELECT c.id, c.name, c.slug, c.description, ' .
        'COUNT(l.id) AS listing_count ' .
        'FROM categories c ' .
        'LEFT JOIN listings l ON l.category_id = c.id ' .
        "  AND l.moderation_status = 'approved' AND l.status = 'available' " .
        'GROUP BY c.id, c.name, c.slug, c.description ' .
        'ORDER BY c.name'
    )->fetchAll();

    $totalAvailable = (int) $pdo->query(
        "SELECT COUNT(*) FROM listings " .
        "WHERE moderation_status = 'approved' AND status = 'available'"
    )->fetchColumn();

    // Latest Listings — অনুমোদিত + উপলব্ধ, নতুন আগে, ৮টা
    $favSelect = $userId !== null
        ? 'EXISTS (SELECT 1 FROM favourites f WHERE f.user_id = ? AND f.listing_id = l.id) AS is_favourite, '
        : '0 AS is_favourite, ';
    $stmt = $pdo->prepare(
        'SELECT ' . $favSelect .
        'l.id, l.title, l.price, l.image, l.status, l.created_at, ' .
        'c.name AS category_name, u.name AS seller_name ' .
        'FROM listings l ' .
        'JOIN categories c ON c.id = l.category_id ' .
        'JOIN users u ON u.id = l.seller_id ' .
        "WHERE l.moderation_status = 'approved' AND l.status = 'available' " .
        'ORDER BY l.created_at DESC, l.id DESC LIMIT 8'
    );
    $stmt->execute($userId !== null ? [$userId] : []);
    $latestListings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Homepage failed: ' . $e->getMessage());
}

$pageTitle = 'হোম';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero mb-5">
    <h1 class="display-6">ক্যাম্পাসের ভেতরেই কেনাবেচা 🎓</h1>
    <p class="lead mb-4">বই, ইলেকট্রনিক্স, ফ্যাশন, ফার্নিচার — সহপাঠীদের কাছ থেকে নিরাপদে কিনুন ও বিক্রি করুন।</p>
    <form action="<?= e(BASE_URL) ?>/listings.php" method="get" class="row g-2 mb-4" role="search">
        <div class="col-12 col-md-9">
            <label class="visually-hidden" for="heroSearch">পণ্য খুঁজুন</label>
            <input type="search" id="heroSearch" name="q" class="form-control form-control-lg"
                   placeholder="পণ্য খুঁজুন… যেমন: ল্যাপটপ, বই" value="">
        </div>
        <div class="col-12 col-md-3 d-grid">
            <button type="submit" class="btn btn-light btn-lg">🔍 Search</button>
        </div>
    </form>
    <?php if (!is_logged_in()): ?>
        <a href="<?= e(BASE_URL) ?>/register.php" class="btn btn-light btn-lg me-2">রেজিস্টার করুন</a>
        <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-outline-light btn-lg">লগইন</a>
    <?php else: ?>
        <a href="<?= e(dashboard_url_for_role($user['role'])) ?>" class="btn btn-light btn-lg">আমার ড্যাশবোর্ডে যান</a>
    <?php endif; ?>
    <p class="small mt-3 mb-0 text-white-50">এখন উপলব্ধ: <?= e(to_bengali_digits((string) $totalAvailable)) ?>টি বিজ্ঞাপন</p>
</section>

<section id="categories" class="mb-5">
    <h2 class="h4 mb-3">ক্যাটাগরি</h2>
    <?php if (empty($categories)): ?>
        <div class="alert alert-warning">এখনো কোনো ক্যাটাগরি নেই।</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="<?= e(BASE_URL) ?>/listings.php?category=<?= e($cat['slug']) ?>" class="text-decoration-none">
                        <div class="card category-card h-100">
                            <div class="card-body text-center">
                                <h3 class="h6 mb-1"><?= e($cat['name']) ?></h3>
                                <p class="small text-muted mb-1"><?= e($cat['description'] ?? '') ?></p>
                                <span class="badge bg-navy"><?= e(to_bengali_digits((string) $cat['listing_count'])) ?>টি বিজ্ঞাপন</span>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0">Latest Listings</h2>
        <a href="<?= e(BASE_URL) ?>/listings.php" class="btn btn-outline-navy btn-sm">সব দেখুন →</a>
    </div>
    <?php if (empty($latestListings)): ?>
        <div class="alert alert-info mb-0">এখনো কোনো উপলব্ধ বিজ্ঞাপন নেই। লগইন করে প্রথম বিজ্ঞাপনটি আপনিই দিন!</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($latestListings as $listing): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <?php require __DIR__ . '/includes/listing_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
