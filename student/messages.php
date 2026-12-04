<?php
/**
 * Campus Marketplace — বার্তা / ইনবক্স (Phase 3)
 *
 * শুধু লগইন করা student ঢুকতে পারবে (require_role)।
 * একটি "থ্রেড" = একটি বিজ্ঞাপন + অপর পক্ষ (listing_id + counterpart)।
 * - তালিকা (?filter=all|inbox|sent): নিজের সব থ্রেড — শেষ বার্তা,
 *   অপঠিত সংখ্যা, সময়সহ। inbox = আমার কাছে বার্তা এসেছে এমন থ্রেড,
 *   sent = আমি বার্তা পাঠিয়েছি এমন থ্রেড (একটি থ্রেড দুটোতেই থাকতে পারে)।
 * - থ্রেড (?listing=<id>&with=<user_id>): পুরো কথোপকথন, থ্রেড খুললেই
 *   নিজের পাওয়া বার্তা পড়া (is_read=1) হয়ে যায়, উত্তর দেওয়া যায়।
 * শুধু থ্রেডের দুই পক্ষই থ্রেড দেখতে/উত্তর দিতে পারবে — অন্য কেউ নয়।
 * POST (action=reply): উত্তর পাঠানো (CSRF যাচাইসহ, ১–১০০০ অক্ষর)।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$user = current_user();
$userId = (int) $user['id'];

/**
 * thread_exists() — এই ব্যবহারকারী এই বিজ্ঞাপনে এই অপর পক্ষের সাথে
 * আদৌ কোনো বার্তা আদান-প্রদান করেছে কি না।
 */
function thread_exists(PDO $pdo, int $listingId, int $me, int $other): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM messages WHERE listing_id = ? ' .
        'AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) LIMIT 1'
    );
    $stmt->execute([$listingId, $me, $other, $other, $me]);
    return $stmt->fetch() !== false;
}

// -----------------------------------------------------------------
// POST: উত্তর পাঠানো
// -----------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if ((string) (filter_input(INPUT_POST, 'action') ?? '') !== 'reply') {
        set_flash('error', 'অজানা অনুরোধ।');
        redirect(BASE_URL . '/student/messages.php');
    }
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
        redirect(BASE_URL . '/student/messages.php');
    }

    $listingId = (int) ($_POST['listing_id'] ?? 0);
    $otherId = (int) ($_POST['with'] ?? 0);
    $threadUrl = BASE_URL . '/student/messages.php?listing=' . $listingId . '&with=' . $otherId;
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($listingId < 1 || $otherId < 1 || $otherId === $userId) {
        set_flash('error', 'অবৈধ কথোপকথন।');
        redirect(BASE_URL . '/student/messages.php');
    }
    if ($message === '' || mb_strlen($message) > 1000) {
        set_flash('error', 'বার্তাটি ১ থেকে ১০০০ অক্ষরের মধ্যে লিখুন।');
        redirect($threadUrl);
    }
    if (!thread_exists($pdo, $listingId, $userId, $otherId)) {
        set_flash('error', 'এই কথোপকথনে উত্তর দেওয়ার অনুমতি আপনার নেই।');
        redirect(BASE_URL . '/student/messages.php');
    }

    try {
        $ins = $pdo->prepare(
            'INSERT INTO messages (listing_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)'
        );
        $ins->execute([$listingId, $userId, $otherId, $message]);
        set_flash('success', 'উত্তর পাঠানো হয়েছে।');
    } catch (PDOException $e) {
        error_log('Message reply failed: ' . $e->getMessage());
        set_flash('error', 'দুঃখিত, উত্তর পাঠানো যায়নি। পরে আবার চেষ্টা করুন।');
    }
    redirect($threadUrl);
}

// -----------------------------------------------------------------
// GET: থ্রেড ভিউ (?listing=<id>&with=<user_id>)
// -----------------------------------------------------------------
$threadListingId = (int) (filter_input(INPUT_GET, 'listing') ?? 0);
$threadWithId = (int) (filter_input(INPUT_GET, 'with') ?? 0);
$thread = null;
$threadMessages = [];
$threadListing = null;
$threadOther = null;

if ($threadListingId > 0 && $threadWithId > 0) {
    if ($threadWithId === $userId || !thread_exists($pdo, $threadListingId, $userId, $threadWithId)) {
        set_flash('error', 'এই কথোপকথনটি পাওয়া যায়নি।');
        redirect(BASE_URL . '/student/messages.php');
    }

    try {
        // থ্রেড খুললেই নিজের পাওয়া বার্তাগুলো পড়া হয়ে যাবে
        $read = $pdo->prepare(
            'UPDATE messages SET is_read = 1 ' .
            'WHERE listing_id = ? AND receiver_id = ? AND sender_id = ? AND is_read = 0'
        );
        $read->execute([$threadListingId, $userId, $threadWithId]);

        $ls = $pdo->prepare(
            'SELECT l.id, l.title, l.price, l.image, u.name AS seller_name ' .
            'FROM listings l JOIN users u ON u.id = l.seller_id WHERE l.id = ? LIMIT 1'
        );
        $ls->execute([$threadListingId]);
        $threadListing = $ls->fetch();

        $os = $pdo->prepare('SELECT id, name, email FROM users WHERE id = ? LIMIT 1');
        $os->execute([$threadWithId]);
        $threadOther = $os->fetch();

        $ms = $pdo->prepare(
            'SELECT m.*, u.name AS sender_name FROM messages m ' .
            'JOIN users u ON u.id = m.sender_id ' .
            'WHERE m.listing_id = ? AND ((m.sender_id = ? AND m.receiver_id = ?) ' .
            'OR (m.sender_id = ? AND m.receiver_id = ?)) ' .
            'ORDER BY m.created_at ASC, m.id ASC'
        );
        $ms->execute([$threadListingId, $userId, $threadWithId, $threadWithId, $userId]);
        $threadMessages = $ms->fetchAll();
        $thread = true;
    } catch (PDOException $e) {
        error_log('Message thread failed: ' . $e->getMessage());
        set_flash('error', 'দুঃখিত, কথোপকথনটি খোলা যায়নি।');
        redirect(BASE_URL . '/student/messages.php');
    }
}

// -----------------------------------------------------------------
// GET: থ্রেডের তালিকা (ইনবক্স) — PHP-তে গ্রুপ করা
// -----------------------------------------------------------------
$filter = (string) (filter_input(INPUT_GET, 'filter') ?? 'all');
if (!in_array($filter, ['all', 'inbox', 'sent'], true)) {
    $filter = 'all';
}

$threads = [];
try {
    $all = $pdo->prepare(
        'SELECT m.id, m.listing_id, m.sender_id, m.receiver_id, m.message, ' .
        'm.is_read, m.created_at, l.title AS listing_title, ' .
        'su.name AS sender_name, ru.name AS receiver_name ' .
        'FROM messages m ' .
        'JOIN listings l ON l.id = m.listing_id ' .
        'JOIN users su ON su.id = m.sender_id ' .
        'JOIN users ru ON ru.id = m.receiver_id ' .
        'WHERE m.sender_id = ? OR m.receiver_id = ? ' .
        'ORDER BY m.created_at DESC, m.id DESC'
    );
    $all->execute([$userId, $userId]);
    foreach ($all->fetchAll() as $row) {
        $otherId = (int) $row['sender_id'] === $userId ? (int) $row['receiver_id'] : (int) $row['sender_id'];
        $key = (int) $row['listing_id'] . ':' . $otherId;
        if (!isset($threads[$key])) {
            $threads[$key] = [
                'listing_id'    => (int) $row['listing_id'],
                'listing_title' => $row['listing_title'],
                'other_id'      => $otherId,
                'other_name'    => (int) $row['sender_id'] === $userId ? $row['receiver_name'] : $row['sender_name'],
                'last_message'  => $row['message'],
                'last_at'       => $row['created_at'],
                'unread'        => 0,
                'has_received'  => false,
                'has_sent'      => false,
            ];
        }
        if ((int) $row['receiver_id'] === $userId) {
            $threads[$key]['has_received'] = true;
            if ((int) $row['is_read'] === 0) {
                $threads[$key]['unread']++;
            }
        }
        if ((int) $row['sender_id'] === $userId) {
            $threads[$key]['has_sent'] = true;
        }
    }

    // ফিল্টার: inbox = আমার কাছে বার্তা এসেছে, sent = আমি পাঠিয়েছি
    if ($filter === 'inbox') {
        $threads = array_filter($threads, fn (array $t): bool => $t['has_received']);
    } elseif ($filter === 'sent') {
        $threads = array_filter($threads, fn (array $t): bool => $t['has_sent']);
    }
} catch (PDOException $e) {
    error_log('Message inbox failed: ' . $e->getMessage());
    $threads = [];
}

$pageTitle = 'বার্তা';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($thread === true): ?>
    <?php /* ---------------- থ্রেড ভিউ ---------------- */ ?>
    <a href="<?= e(BASE_URL) ?>/student/messages.php" class="btn btn-outline-navy btn-sm mb-3">← ইনবক্সে ফিরুন</a>
    <div class="card">
        <div class="card-header">
            <div class="fw-bold"><?= e($threadListing['title'] ?? 'বিজ্ঞাপন') ?></div>
            <div class="small text-muted">
                কথোপকথন: <?= e($threadOther['name'] ?? '') ?>
                &middot; সেলার: <?= e($threadListing['seller_name'] ?? '') ?>
                <?php if (!empty($threadListing['price'])): ?>
                    &middot; <?= e(format_price($threadListing['price'])) ?>
                <?php endif; ?>
                &middot; <a href="<?= e(BASE_URL) ?>/listing.php?id=<?= (int) $threadListingId ?>">বিজ্ঞাপনটি দেখুন</a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($threadMessages)): ?>
                <p class="text-muted mb-0">এই কথোপকথনে এখনো কোনো বার্তা নেই।</p>
            <?php else: ?>
                <?php foreach ($threadMessages as $msg): ?>
                    <?php $mine = (int) $msg['sender_id'] === $userId; ?>
                    <div class="d-flex mb-3 <?= $mine ? 'justify-content-end' : 'justify-content-start' ?>">
                        <div class="p-2 px-3 rounded-3 <?= $mine ? 'bg-navy text-white' : 'bg-light' ?>"
                             style="max-width: 75%;">
                            <div class="small fw-semibold"><?= e($msg['sender_name']) ?></div>
                            <div style="white-space: pre-line;"><?= e($msg['message']) ?></div>
                            <div class="small <?= $mine ? 'text-white-50' : 'text-muted' ?>">
                                <?= e(time_ago($msg['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="card-footer">
            <form action="<?= e(BASE_URL) ?>/student/messages.php" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reply">
                <input type="hidden" name="listing_id" value="<?= (int) $threadListingId ?>">
                <input type="hidden" name="with" value="<?= (int) $threadWithId ?>">
                <label class="form-label" for="replyMessage">উত্তর লিখুন</label>
                <textarea id="replyMessage" name="message" class="form-control mb-2" rows="3" maxlength="1000"
                          placeholder="উত্তর লিখুন…" required></textarea>
                <button type="submit" class="btn btn-navy">উত্তর পাঠান</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <?php /* ---------------- ইনবক্স তালিকা ---------------- */ ?>
    <h1 class="h3 mb-3">✉️ বার্তা</h1>

    <ul class="nav nav-pills mb-3">
        <li class="nav-item">
            <a class="nav-link<?= $filter === 'all' ? ' active' : '' ?>"
               href="<?= e(BASE_URL) ?>/student/messages.php?filter=all">সব বার্তা</a>
        </li>
        <li class="nav-item">
            <a class="nav-link<?= $filter === 'inbox' ? ' active' : '' ?>"
               href="<?= e(BASE_URL) ?>/student/messages.php?filter=inbox">আমার কাছে এসেছে</a>
        </li>
        <li class="nav-item">
            <a class="nav-link<?= $filter === 'sent' ? ' active' : '' ?>"
               href="<?= e(BASE_URL) ?>/student/messages.php?filter=sent">আমি পাঠিয়েছি</a>
        </li>
    </ul>

    <?php if (empty($threads)): ?>
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <p class="mb-3">এখনো কোনো বার্তা নেই।</p>
                <a href="<?= e(BASE_URL) ?>/listings.php" class="btn btn-navy">বিজ্ঞাপন দেখুন</a>
            </div>
        </div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($threads as $t): ?>
                <a href="<?= e(BASE_URL) ?>/student/messages.php?listing=<?= (int) $t['listing_id'] ?>&with=<?= (int) $t['other_id'] ?>"
                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-start gap-2">
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="fw-semibold"><?= e($t['listing_title']) ?></span>
                            <small class="text-muted text-nowrap"><?= e(time_ago($t['last_at'])) ?></small>
                        </div>
                        <div class="small text-muted">সাথে: <?= e($t['other_name']) ?></div>
                        <div class="<?= $t['unread'] > 0 ? 'fw-semibold' : 'text-muted' ?>">
                            <?= e(mb_strimwidth((string) $t['last_message'], 0, 120, '…')) ?>
                        </div>
                    </div>
                    <?php if ($t['unread'] > 0): ?>
                        <span class="badge bg-danger rounded-pill flex-shrink-0">
                            <?= e(to_bengali_digits((string) $t['unread'])) ?>টি নতুন
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
