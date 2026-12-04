<?php
/**
 * Campus Marketplace — প্রোডাক্ট ডিটেইলস (Phase 3)
 *
 * GET  ?id= — একটি বিজ্ঞাপনের পুরো বিবরণ, সেলারের তথ্য,
 *              ফেভারিট বোতাম, Contact Seller ফর্ম, সম্পর্কিত বিজ্ঞাপন।
 * POST (action=contact) — লগইন করা ক্রেতা সেলারকে বার্তা পাঠায়
 *              (messages টেবিলে, CSRF যাচাইসহ)।
 * অনুমোদিত হয়নি এমন বিজ্ঞাপন সাধারণ দর্শক দেখতে পাবে না —
 * শুধু সেলার নিজে বা অ্যাডমিন দেখতে পারবে।
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
$listingId = (int) (filter_input(INPUT_GET, 'id') ?? 0);
if ($listingId < 1) {
    set_flash('error', 'এমন কোনো বিজ্ঞাপন নেই।');
    redirect(BASE_URL . '/listings.php');
}

// -----------------------------------------------------------------
// বিজ্ঞাপন পড়া (ক্যাটাগরি + সেলারসহ)
// -----------------------------------------------------------------
try {
    $stmt = $pdo->prepare(
        'SELECT l.*, c.name AS category_name, c.slug AS category_slug, ' .
        'u.name AS seller_name, u.email AS seller_email, u.created_at AS seller_since ' .
        'FROM listings l ' .
        'JOIN categories c ON c.id = l.category_id ' .
        'JOIN users u ON u.id = l.seller_id ' .
        'WHERE l.id = ? LIMIT 1'
    );
    $stmt->execute([$listingId]);
    $listing = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Listing details failed: ' . $e->getMessage());
    $listing = false;
}

if ($listing === false) {
    set_flash('error', 'এই বিজ্ঞাপনটি পাওয়া যায়নি।');
    redirect(BASE_URL . '/listings.php');
}

$isOwner = $user !== null && (int) $user['id'] === (int) $listing['seller_id'];
$isAdmin = $user !== null && $user['role'] === 'admin';

// অনুমোদিত নয় এমন বিজ্ঞাপন: শুধু সেলার/অ্যাডমিন দেখতে পারবে
if ($listing['moderation_status'] !== 'approved' && !$isOwner && !$isAdmin) {
    set_flash('error', 'এই বিজ্ঞাপনটি এখনো অনুমোদিত হয়নি।');
    redirect(BASE_URL . '/listings.php');
}

// -----------------------------------------------------------------
// POST: Report — লগইন করা ব্যবহারকারী বিজ্ঞাপনটি রিপোর্ট করে
// (reports টেবিলে; একজন একই বিজ্ঞাপনে একটিই খোলা রিপোর্ট রাখতে পারবে)
// -----------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && (string) (filter_input(INPUT_POST, 'action') ?? '') === 'report') {
    require_login();
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
        redirect(BASE_URL . '/listing.php?id=' . $listingId);
    }
    if ($isOwner) {
        set_flash('error', 'নিজের বিজ্ঞাপন রিপোর্ট করা যাবে না।');
        redirect(BASE_URL . '/listing.php?id=' . $listingId);
    }

    $reportReasons = ['fake', 'scam', 'offensive', 'wrong_price', 'other'];
    $reason = clean_input($_POST['reason'] ?? '');
    if (!in_array($reason, $reportReasons, true)) {
        set_flash('error', 'সঠিক কারণ বেছে নিন।');
        redirect(BASE_URL . '/listing.php?id=' . $listingId);
    }

    try {
        $dup = $pdo->prepare(
            "SELECT 1 FROM reports WHERE listing_id = ? AND reporter_id = ? AND status = 'open' LIMIT 1"
        );
        $dup->execute([$listingId, (int) $user['id']]);
        if ($dup->fetch() !== false) {
            set_flash('error', 'আপনি এই বিজ্ঞাপনটি ইতিমধ্যে রিপোর্ট করেছেন — অ্যাডমিন পর্যালোচনা করছে।');
            redirect(BASE_URL . '/listing.php?id=' . $listingId);
        }

        $ins = $pdo->prepare('INSERT INTO reports (listing_id, reporter_id, reason) VALUES (?, ?, ?)');
        $ins->execute([$listingId, (int) $user['id'], $reason]);
        set_flash('success', 'রিপোর্টটি অ্যাডমিনের কাছে পাঠানো হয়েছে। ধন্যবাদ।');
    } catch (PDOException $e) {
        error_log('Report listing failed: ' . $e->getMessage());
        set_flash('error', 'দুঃখিত, রিপোর্ট পাঠানো যায়নি। পরে আবার চেষ্টা করুন।');
    }
    redirect(BASE_URL . '/listing.php?id=' . $listingId);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_login();

    if ((string) (filter_input(INPUT_POST, 'action') ?? '') !== 'contact') {
        set_flash('error', 'অজানা অনুরোধ।');
        redirect(BASE_URL . '/listing.php?id=' . $listingId);
    }
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
        redirect(BASE_URL . '/listing.php?id=' . $listingId);
    }
    if ($isOwner) {
        set_flash('error', 'নিজের বিজ্ঞাপনে বার্তা পাঠানো যাবে না।');
        redirect(BASE_URL . '/listing.php?id=' . $listingId);
    }

    $message = trim((string) ($_POST['message'] ?? ''));
    if ($message === '' || mb_strlen($message) > 1000) {
        set_flash('error', 'বার্তাটি ১ থেকে ১০০০ অক্ষরের মধ্যে লিখুন।');
        redirect(BASE_URL . '/listing.php?id=' . $listingId);
    }

    try {
        $ins = $pdo->prepare(
            'INSERT INTO messages (listing_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)'
        );
        $ins->execute([$listingId, (int) $user['id'], (int) $listing['seller_id'], $message]);
        set_flash('success', 'আপনার বার্তা সেলারের কাছে পাঠানো হয়েছে।');
    } catch (PDOException $e) {
        error_log('Contact seller failed: ' . $e->getMessage());
        set_flash('error', 'দুঃখিত, বার্তা পাঠানো যায়নি। পরে আবার চেষ্টা করুন।');
    }
    redirect(BASE_URL . '/listing.php?id=' . $listingId);
}

// -----------------------------------------------------------------
// ফেভারিট অবস্থা + recently_viewed + সম্পর্কিত বিজ্ঞাপন
// -----------------------------------------------------------------
$isFavourite = false;
$hasOpenReport = false;
$related = [];
try {
    if ($user !== null) {
        $fav = $pdo->prepare('SELECT 1 FROM favourites WHERE user_id = ? AND listing_id = ? LIMIT 1');
        $fav->execute([(int) $user['id'], $listingId]);
        $isFavourite = $fav->fetch() !== false;

        // এই ব্যবহারকারীর এই বিজ্ঞাপনে খোলা রিপোর্ট আছে কি না
        $rep = $pdo->prepare(
            "SELECT 1 FROM reports WHERE listing_id = ? AND reporter_id = ? AND status = 'open' LIMIT 1"
        );
        $rep->execute([$listingId, (int) $user['id']]);
        $hasOpenReport = $rep->fetch() !== false;

        // recently_viewed — একই বিজ্ঞাপন আবার দেখলে viewed_at আপডেট হবে
        $rv = $pdo->prepare(
            'INSERT INTO recently_viewed (user_id, listing_id) VALUES (?, ?) ' .
            'ON DUPLICATE KEY UPDATE viewed_at = NOW()'
        );
        $rv->execute([(int) $user['id'], $listingId]);
    }

    $rel = $pdo->prepare(
        'SELECT l.id, l.title, l.price, l.image, l.status, l.created_at, ' .
        'c.name AS category_name, u.name AS seller_name ' .
        'FROM listings l ' .
        'JOIN categories c ON c.id = l.category_id ' .
        'JOIN users u ON u.id = l.seller_id ' .
        "WHERE l.category_id = ? AND l.id <> ? " .
        "AND l.moderation_status = 'approved' AND l.status = 'available' " .
        'ORDER BY l.created_at DESC, l.id DESC LIMIT 4'
    );
    $rel->execute([(int) $listing['category_id'], $listingId]);
    $related = $rel->fetchAll();
} catch (PDOException $e) {
    error_log('Listing extras failed: ' . $e->getMessage());
}

$statusLabels = [
    'available' => ['উপলব্ধ', 'success'],
    'reserved'  => ['সংরক্ষিত', 'warning'],
    'sold'      => ['বিক্রি হয়েছে', 'secondary'],
];
[$statusText, $statusClass] = $statusLabels[$listing['status']] ?? ['—', 'secondary'];
$imagePath = !empty($listing['image']) ? UPLOAD_DIR . '/' . basename((string) $listing['image']) : '';
$imageUrl = ($imagePath !== '' && is_file($imagePath))
    ? BASE_URL . '/uploads/' . basename((string) $listing['image'])
    : '';

$pageTitle = $listing['title'];
require_once __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(BASE_URL) ?>/index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= e(BASE_URL) ?>/listings.php?category=<?= e($listing['category_slug']) ?>"><?= e($listing['category_name']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($listing['title']) ?></li>
    </ol>
</nav>

<?php if ($listing['moderation_status'] !== 'approved'): ?>
    <div class="alert alert-warning">⚠️ এই বিজ্ঞাপনটি এখনো অনুমোদনের অপেক্ষায় আছে — শুধু আপনি (সেলার) বা অ্যাডমিন দেখতে পাচ্ছেন।</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <?php if ($imageUrl !== ''): ?>
            <img src="<?= e($imageUrl) ?>" class="img-fluid w-100 listing-detail-img" alt="<?= e($listing['title']) ?>">
        <?php else: ?>
            <div class="listing-detail-img d-flex flex-column align-items-center justify-content-center text-muted bg-light">
                <span class="display-4">📦</span>
                <span><?= e($listing['category_name']) ?></span>
            </div>
        <?php endif; ?>

        <h1 class="h3 mt-3"><?= e($listing['title']) ?></h1>
        <p class="text-muted small">
            <?= e($listing['category_name']) ?> &middot; অবস্থা: <?= e(condition_label($listing['item_condition'] ?? null)) ?>
            &middot; পোস্ট করা হয়েছে <?= e(time_ago($listing['created_at'])) ?>
        </p>
        <h2 class="h5">বিবরণ</h2>
        <p style="white-space: pre-line;"><?= e($listing['description']) ?></p>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-navy fs-3"><?= e(format_price($listing['price'])) ?></span>
                    <span class="badge bg-<?= e($statusClass) ?>"><?= e($statusText) ?></span>
                </div>

                <?php if (is_logged_in()): ?>
                    <form action="<?= e(BASE_URL) ?>/favourite_toggle.php" method="post" class="d-grid mb-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/listing.php?id=' . $listingId) ?>">
                        <button type="submit" class="btn <?= $isFavourite ? 'btn-danger' : 'btn-outline-danger' ?>">
                            <?= $isFavourite ? '♥ পছন্দে আছে' : '♡ পছন্দে যোগ করুন' ?>
                        </button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-outline-danger d-grid mb-2">♡ পছন্দ করতে লগইন করুন</a>
                <?php endif; ?>

                <div class="border-top pt-3">
                    <h2 class="h6">সেলার</h2>
                    <p class="mb-1">👤 <strong><?= e($listing['seller_name']) ?></strong></p>
                    <p class="small text-muted mb-0">সদস্য হয়েছে: <?= e(date('d M Y', strtotime((string) $listing['seller_since']))) ?></p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h6">Contact Seller</h2>
                <?php if ($isOwner): ?>
                    <p class="small text-muted mb-0">এটি আপনার নিজের বিজ্ঞাপন।</p>
                <?php elseif (!is_logged_in()): ?>
                    <p class="small text-muted">সেলারের সাথে যোগাযোগ করতে লগইন করুন।</p>
                    <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-navy btn-sm">লগইন করুন</a>
                <?php else: ?>
                    <form action="<?= e(BASE_URL) ?>/listing.php?id=<?= (int) $listing['id'] ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="contact">
                        <label class="form-label" for="contactMessage">বার্তা লিখুন (সেলার: <?= e($listing['seller_name']) ?>)</label>
                        <textarea id="contactMessage" name="message" class="form-control mb-2" rows="3" maxlength="1000"
                                  placeholder="যেমন: এই পণ্যটি কি এখনো পাওয়া যাবে?" required></textarea>
                        <button type="submit" class="btn btn-navy btn-sm">বার্তা পাঠান</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (is_logged_in() && !$isOwner): ?>
            <div class="card mt-3">
                <div class="card-body">
                    <h2 class="h6">⚠️ এই বিজ্ঞাপনটি রিপোর্ট করুন</h2>
                    <?php if ($hasOpenReport): ?>
                        <p class="small text-muted mb-0">আপনি এই বিজ্ঞাপনটি ইতিমধ্যে রিপোর্ট করেছেন — অ্যাডমিন পর্যালোচনা করছে।</p>
                    <?php else: ?>
                        <form action="<?= e(BASE_URL) ?>/listing.php?id=<?= (int) $listing['id'] ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="report">
                            <label class="form-label small" for="reportReason">কারণ বেছে নিন</label>
                            <select id="reportReason" name="reason" required class="form-select form-select-sm mb-2">
                                <option value="">— বেছে নিন —</option>
                                <option value="fake">ভুয়া বিজ্ঞাপন</option>
                                <option value="scam">প্রতারণা</option>
                                <option value="offensive">অশোভন ভাষা / ছবি</option>
                                <option value="wrong_price">ভুল দাম</option>
                                <option value="other">অন্যান্য</option>
                            </select>
                            <button type="submit" class="btn btn-outline-danger btn-sm">রিপোর্ট পাঠান</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($related)): ?>
    <section class="mt-5">
        <h2 class="h4 mb-3">সম্পর্কিত বিজ্ঞাপন</h2>
        <div class="row g-3">
            <?php foreach ($related as $listing): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <?php require __DIR__ . '/includes/listing_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
