<?php
/**
 * Campus Marketplace — সম্প্রতি দেখা বিজ্ঞাপন (Phase 3)
 *
 * শুধু লগইন করা student ঢুকতে পারবে (require_role)।
 * দেখায়: নিজের recently_viewed টেবিলের বিজ্ঞাপনগুলো, নতুন দেখা
 * আগে (viewed_at DESC)। listing.php দেখলেই এই তালিকায় জমা হয়
 * (ON DUPLICATE KEY UPDATE-এ viewed_at আপডেট হয়)।
 * POST (action=clear) — নিজের দেখার ইতিহাস পুরো মুছে ফেলা।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$user = current_user();
$userId = (int) $user['id'];

// -----------------------------------------------------------------
// POST: ইতিহাস মুছুন (শুধু নিজের সারি, CSRF যাচাইসহ)
// -----------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if ((string) (filter_input(INPUT_POST, 'action') ?? '') !== 'clear') {
        set_flash('error', 'অজানা অনুরোধ।');
        redirect(BASE_URL . '/student/recently_viewed.php');
    }
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
        redirect(BASE_URL . '/student/recently_viewed.php');
    }

    try {
        $del = $pdo->prepare('DELETE FROM recently_viewed WHERE user_id = ?');
        $del->execute([$userId]);
        set_flash('success', 'দেখার ইতিহাস মুছে ফেলা হয়েছে।');
    } catch (PDOException $e) {
        error_log('Clear recently viewed failed: ' . $e->getMessage());
        set_flash('error', 'দুঃখিত, ইতিহাস মোছা যায়নি। পরে আবার চেষ্টা করুন।');
    }
    redirect(BASE_URL . '/student/recently_viewed.php');
}

try {
    $stmt = $pdo->prepare(
        'SELECT l.id, l.title, l.price, l.image, l.status, l.created_at, ' .
        'c.name AS category_name, u.name AS seller_name, rv.viewed_at, ' .
        'CASE WHEN f.listing_id IS NULL THEN 0 ELSE 1 END AS is_favourite ' .
        'FROM recently_viewed rv ' .
        'JOIN listings l ON l.id = rv.listing_id ' .
        'JOIN categories c ON c.id = l.category_id ' .
        'JOIN users u ON u.id = l.seller_id ' .
        'LEFT JOIN favourites f ON f.user_id = rv.user_id AND f.listing_id = rv.listing_id ' .
        'WHERE rv.user_id = ? ' .
        'ORDER BY rv.viewed_at DESC, rv.listing_id DESC LIMIT 48'
    );
    $stmt->execute([$userId]);
    $viewed = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Recently viewed list failed: ' . $e->getMessage());
    $viewed = [];
}

$pageTitle = 'সম্প্রতি দেখা বিজ্ঞাপন';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1">👁️ সম্প্রতি দেখা বিজ্ঞাপন</h1>
        <p class="text-muted mb-0">মোট <?= e(to_bengali_digits((string) count($viewed))) ?>টি বিজ্ঞাপন দেখেছেন</p>
    </div>
    <?php if (!empty($viewed)): ?>
        <form action="<?= e(BASE_URL) ?>/student/recently_viewed.php" method="post"
              onsubmit="return confirm('দেখার পুরো ইতিহাস কি মুছে ফেলতে চান?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn btn-outline-danger btn-sm">ইতিহাস মুছুন</button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($viewed)): ?>
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            <p class="mb-3">আপনি এখনো কোনো বিজ্ঞাপন দেখেননি।</p>
            <a href="<?= e(BASE_URL) ?>/listings.php" class="btn btn-navy">বিজ্ঞাপন দেখুন</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($viewed as $listing): ?>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <p class="small text-muted mb-1">দেখেছেন: <?= e(time_ago($listing['viewed_at'])) ?></p>
                <?php require __DIR__ . '/../includes/listing_card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
