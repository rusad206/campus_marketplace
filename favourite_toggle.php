<?php
/**
 * Campus Marketplace — ফেভারিট টগল (Phase 3)
 *
 * শুধু POST-এ কাজ করে (GET-এ 405, logout.php-এর মতো)।
 * CSRF টোকেন যাচাই করে, favourites টেবিলে যোগ/বাদ দেয়,
 * তারপর return_to ঠিকানায় ফেরত যায় (শুধু নিজের সাইটের পথ)।
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed — ফেভারিট বদলাতে POST অনুরোধ লাগবে।');
}

require_login();

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
    redirect(BASE_URL . '/listings.php');
}

$listingId = (int) ($_POST['listing_id'] ?? 0);
$user = current_user();

$returnTo = (string) ($_POST['return_to'] ?? BASE_URL . '/listings.php');
// শুধু নিজের সাইটের আপেক্ষিক পথ গ্রহণযোগ্য (open redirect প্রতিরোধ)
$returnPath = parse_url($returnTo, PHP_URL_PATH);
if (!is_string($returnPath) || $returnPath === '' || str_starts_with($returnPath, '//')) {
    $returnTo = BASE_URL . '/listings.php';
} else {
    $query = parse_url($returnTo, PHP_URL_QUERY);
    $returnTo = $returnPath . ($query !== null && $query !== '' ? '?' . $query : '');
}

try {
    $stmt = $pdo->prepare('SELECT id FROM listings WHERE id = ? AND moderation_status = ? LIMIT 1');
    $stmt->execute([$listingId, 'approved']);
    if ($stmt->fetch() === false) {
        set_flash('error', 'এই বিজ্ঞাপনটি পাওয়া যায়নি।');
        redirect($returnTo);
    }

    $check = $pdo->prepare('SELECT 1 FROM favourites WHERE user_id = ? AND listing_id = ? LIMIT 1');
    $check->execute([(int) $user['id'], $listingId]);
    if ($check->fetch() !== false) {
        $del = $pdo->prepare('DELETE FROM favourites WHERE user_id = ? AND listing_id = ?');
        $del->execute([(int) $user['id'], $listingId]);
        set_flash('success', 'পছন্দের তালিকা থেকে সরানো হয়েছে।');
    } else {
        $add = $pdo->prepare('INSERT INTO favourites (user_id, listing_id) VALUES (?, ?)');
        $add->execute([(int) $user['id'], $listingId]);
        set_flash('success', 'পছন্দের তালিকায় যোগ করা হয়েছে।');
    }
} catch (PDOException $e) {
    error_log('Favourite toggle failed: ' . $e->getMessage());
    set_flash('error', 'দুঃখিত, ফেভারিট বদলানো যায়নি। পরে আবার চেষ্টা করুন।');
}

redirect($returnTo);
