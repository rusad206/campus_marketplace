<?php
/**
 * Campus Marketplace — প্রোডাক্ট ব্রাউজিং (Phase 3)
 *
 * সব অনুমোদিত বিজ্ঞাপন: সার্চ (title/description), ক্যাটাগরি
 * ফিল্টার, প্রাইস ফিল্টার (min/max), সর্ট (নতুন / কম দাম /
 * বেশি দাম), পেজিনেশন (প্রতি পেজে ১২টি)।
 * সব ফিল্টার GET-এ, সব মান prepared statement-এ বাঁধা।
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
$userId = $user !== null ? (int) $user['id'] : null;

// -----------------------------------------------------------------
// ফিল্টার ইনপুট
// -----------------------------------------------------------------
$q = trim((string) (filter_input(INPUT_GET, 'q') ?? ''));
$categorySlug = trim((string) (filter_input(INPUT_GET, 'category') ?? ''));
$minPriceRaw = filter_input(INPUT_GET, 'min_price');
$maxPriceRaw = filter_input(INPUT_GET, 'max_price');
$minPrice = ($minPriceRaw !== null && $minPriceRaw !== '' && is_numeric($minPriceRaw)) ? (float) $minPriceRaw : null;
$maxPrice = ($maxPriceRaw !== null && $maxPriceRaw !== '' && is_numeric($maxPriceRaw)) ? (float) $maxPriceRaw : null;
if ($minPrice !== null && $minPrice < 0) {
    $minPrice = 0.0;
}
if ($maxPrice !== null && $maxPrice < 0) {
    $maxPrice = 0.0;
}
if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
    [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
}

$sort = (string) (filter_input(INPUT_GET, 'sort') ?? 'newest');
$sortOptions = [
    'newest'    => 'l.created_at DESC, l.id DESC',
    'price_asc' => 'l.price ASC, l.created_at DESC',
    'price_desc' => 'l.price DESC, l.created_at DESC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}

$page = (int) (filter_input(INPUT_GET, 'page') ?? 1);
if ($page < 1) {
    $page = 1;
}
$perPage = 12;

// -----------------------------------------------------------------
// ক্যাটাগরি তালিকা + বেছে নেওয়া ক্যাটাগরি যাচাই
// -----------------------------------------------------------------
$categories = [];
$categoryId = null;
$categoryName = null;
try {
    $categories = $pdo->query('SELECT id, name, slug FROM categories ORDER BY name')->fetchAll();
    if ($categorySlug !== '') {
        foreach ($categories as $cat) {
            if ($cat['slug'] === $categorySlug) {
                $categoryId = (int) $cat['id'];
                $categoryName = $cat['name'];
                break;
            }
        }
        if ($categoryId === null) {
            set_flash('error', 'এমন কোনো ক্যাটাগরি নেই।');
            redirect(BASE_URL . '/listings.php');
        }
    }
} catch (PDOException $e) {
    error_log('Listings categories failed: ' . $e->getMessage());
}

// -----------------------------------------------------------------
// WHERE শর্ত তৈরি (prepared statement-এর জন্য)
// -----------------------------------------------------------------
$where = ["l.moderation_status = 'approved'"];
$params = [];

if ($q !== '') {
    $where[] = '(l.title LIKE ? OR l.description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($categoryId !== null) {
    $where[] = 'l.category_id = ?';
    $params[] = $categoryId;
}
if ($minPrice !== null) {
    $where[] = 'l.price >= ?';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'l.price <= ?';
    $params[] = $maxPrice;
}
$whereSql = implode(' AND ', $where);

// -----------------------------------------------------------------
// মোট সংখ্যা + পেজিনেশন
// -----------------------------------------------------------------
$total = 0;
$listings = [];
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM listings l WHERE {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $favSelect = $userId !== null
        ? 'EXISTS (SELECT 1 FROM favourites f WHERE f.user_id = ? AND f.listing_id = l.id) AS is_favourite, '
        : '0 AS is_favourite, ';
    $listParams = $userId !== null ? array_merge([$userId], $params) : $params;
    $stmt = $pdo->prepare(
        'SELECT ' . $favSelect .
        'l.id, l.title, l.price, l.image, l.status, l.created_at, ' .
        'c.name AS category_name, u.name AS seller_name ' .
        'FROM listings l ' .
        'JOIN categories c ON c.id = l.category_id ' .
        'JOIN users u ON u.id = l.seller_id ' .
        "WHERE {$whereSql} " .
        'ORDER BY ' . $sortOptions[$sort] . ' LIMIT ? OFFSET ?'
    );
    foreach ($listParams as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(count($listParams) + 1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(count($listParams) + 2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $listings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Listings query failed: ' . $e->getMessage());
    $totalPages = 1;
}

/** পেজিনেশন লিংকের জন্য বর্তমান ফিল্টার ধরে রাখা */
function listings_url(array $overrides = []): string
{
    $query = array_filter([
        'q'         => trim((string) (filter_input(INPUT_GET, 'q') ?? '')),
        'category'  => trim((string) (filter_input(INPUT_GET, 'category') ?? '')),
        'min_price' => (string) (filter_input(INPUT_GET, 'min_price') ?? ''),
        'max_price' => (string) (filter_input(INPUT_GET, 'max_price') ?? ''),
        'sort'      => (string) (filter_input(INPUT_GET, 'sort') ?? 'newest'),
    ], static fn ($v) => $v !== '');
    $query = array_merge($query, $overrides);
    $qs = http_build_query($query);
    return BASE_URL . '/listings.php' . ($qs !== '' ? '?' . $qs : '');
}

$pageTitle = 'সব বিজ্ঞাপন';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-1">সব বিজ্ঞাপন</h1>
<p class="text-muted">
    <?= e(to_bengali_digits((string) $total)) ?>টি বিজ্ঞাপন পাওয়া গেছে
    <?php if ($categoryName !== null): ?>— ক্যাটাগরি: <?= e($categoryName) ?><?php endif; ?>
    <?php if ($q !== ''): ?>— খোঁজা হয়েছে: “<?= e($q) ?>”<?php endif; ?>
</p>

<form action="<?= e(BASE_URL) ?>/listings.php" method="get" class="card p-3 mb-4">
    <div class="row g-2">
        <div class="col-12 col-md-4">
            <label class="form-label" for="fQ">খুঁজুন</label>
            <input type="search" id="fQ" name="q" class="form-control" placeholder="টাইটেল বা বিবরণ…" value="<?= e($q) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="fCategory">ক্যাটাগরি</label>
            <select id="fCategory" name="category" class="form-select">
                <option value="">সব ক্যাটাগরি</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= $cat['slug'] === $categorySlug ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-3 col-md-2">
            <label class="form-label" for="fMin">সর্বনিম্ন দাম (৳)</label>
            <input type="number" id="fMin" name="min_price" class="form-control" min="0" step="1"
                   value="<?= $minPrice !== null ? e((string) $minPrice) : '' ?>">
        </div>
        <div class="col-3 col-md-2">
            <label class="form-label" for="fMax">সর্বোচ্চ দাম (৳)</label>
            <input type="number" id="fMax" name="max_price" class="form-control" min="0" step="1"
                   value="<?= $maxPrice !== null ? e((string) $maxPrice) : '' ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="fSort">সাজান</label>
            <select id="fSort" name="sort" class="form-select">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>নতুন আগে</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>কম দাম আগে</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>বেশি দাম আগে</option>
            </select>
        </div>
    </div>
    <div class="mt-3">
        <button type="submit" class="btn btn-navy">🔍 খুঁজুন</button>
        <a href="<?= e(BASE_URL) ?>/listings.php" class="btn btn-outline-secondary">ফিল্টার মুছুন</a>
    </div>
</form>

<?php if (empty($listings)): ?>
    <div class="alert alert-info">এই ফিল্টারে কোনো বিজ্ঞাপন পাওয়া যায়নি। ফিল্টার বদলে আবার চেষ্টা করুন।</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($listings as $listing): ?>
            <div class="col-12 col-sm-6 col-lg-3">
                <?php require __DIR__ . '/includes/listing_card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="পেজ নেভিগেশন" class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e(listings_url(['page' => $page - 1])) ?>">← আগের</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e(listings_url(['page' => $p])) ?>"><?= e(to_bengali_digits((string) $p)) ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e(listings_url(['page' => $page + 1])) ?>">পরের →</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
