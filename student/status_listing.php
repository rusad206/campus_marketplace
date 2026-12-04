<?php
/**
 * Campus Marketplace — নিজের বিজ্ঞাপনের বিক্রির অবস্থা বদলানো (Phase 3)
 *
 * শুধু POST-এ কাজ করে (GET-এ 405)। শুধু লগইন করা student,
 * শুধু নিজের বিজ্ঞাপন, শুধু অনুমোদিত (approved) বিজ্ঞাপনের
 * অবস্থা বদলানো যাবে: available ↔ reserved ↔ sold।
 * অনুমোদনের অপেক্ষায় / বাতিল বিজ্ঞাপনের অবস্থা বদলানো যাবে না।
 * বিক্রি হয়ে যাওয়া (sold) বিজ্ঞাপন এডিট করা যায় না, তবে
 * অবস্থা আবার available করা যায় (আবার বিক্রি করতে চাইলে)।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed — অবস্থা বদলাতে POST অনুরোধ লাগবে।');
}

require_role('student');

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
    redirect(BASE_URL . '/student/dashboard.php');
}

$user = current_user();
$listingId = (int) ($_POST['listing_id'] ?? 0);
$newStatus = clean_input($_POST['status'] ?? '');

$allowedStatuses = ['available', 'reserved', 'sold'];
$statusLabels = [
    'available' => 'উপলব্ধ',
    'reserved'  => 'সংরক্ষিত',
    'sold'      => 'বিক্রি হয়েছে',
];

if ($listingId < 1 || !in_array($newStatus, $allowedStatuses, true)) {
    set_flash('error', 'সঠিক অবস্থা বেছে নিন।');
    redirect(BASE_URL . '/student/dashboard.php');
}

try {
    $stmt = $pdo->prepare('SELECT id, seller_id, moderation_status, status FROM listings WHERE id = ? LIMIT 1');
    $stmt->execute([$listingId]);
    $listing = $stmt->fetch();

    if ($listing === false) {
        set_flash('error', 'এই বিজ্ঞাপনটি পাওয়া যায়নি।');
        redirect(BASE_URL . '/student/dashboard.php');
    }
    if ((int) $listing['seller_id'] !== (int) $user['id']) {
        set_flash('error', 'এই বিজ্ঞাপনটি আপনার নয় — অবস্থা বদলানো যাবে না।');
        redirect(BASE_URL . '/student/dashboard.php');
    }
    if ($listing['moderation_status'] !== 'approved') {
        set_flash('error', 'অনুমোদিত হয়নি এমন বিজ্ঞাপনের অবস্থা বদলানো যাবে না।');
        redirect(BASE_URL . '/student/dashboard.php');
    }

    if ($listing['status'] === $newStatus) {
        set_flash('info', 'বিজ্ঞাপনটি ইতিমধ্যে এই অবস্থাতেই আছে।');
        redirect(BASE_URL . '/student/dashboard.php');
    }

    // WHERE-এ seller_id + approved — মালিকানা ও অনুমোদন দ্বিতীয়বার যাচাই
    $upd = $pdo->prepare(
        "UPDATE listings SET status = ? WHERE id = ? AND seller_id = ? AND moderation_status = 'approved'"
    );
    $upd->execute([$newStatus, $listingId, (int) $user['id']]);

    if ($upd->rowCount() === 0) {
        set_flash('error', 'অবস্থা বদলানো যায়নি। পরে আবার চেষ্টা করুন।');
    } else {
        set_flash('success', 'বিজ্ঞাপনের অবস্থা এখন: ' . $statusLabels[$newStatus] . '।');
    }
} catch (PDOException $e) {
    error_log('Listing status change failed: ' . $e->getMessage());
    set_flash('error', 'দুঃখিত, অবস্থা বদলানো যায়নি। পরে আবার চেষ্টা করুন।');
}

redirect(BASE_URL . '/student/dashboard.php');
