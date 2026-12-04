<?php
/**
 * Campus Marketplace — নিজের বিজ্ঞাপন ডিলিট (Phase 3)
 *
 * শুধু POST-এ কাজ করে (GET-এ 405), CSRF যাচাই করে,
 * শুধু নিজের বিজ্ঞাপন মুছতে পারে। ডেটাবেসের রেকর্ডের সাথে
 * আপলোড করা ছবির ফাইলটিও মুছে ফেলা হয়।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed — বিজ্ঞাপন মুছতে POST অনুরোধ লাগবে।');
}

require_role('student');

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
    redirect(BASE_URL . '/student/dashboard.php');
}

$listingId = (int) ($_POST['listing_id'] ?? 0);
$user = current_user();

if ($listingId < 1) {
    set_flash('error', 'এমন কোনো বিজ্ঞাপন নেই।');
    redirect(BASE_URL . '/student/dashboard.php');
}

try {
    $stmt = $pdo->prepare('SELECT id, seller_id, image FROM listings WHERE id = ? LIMIT 1');
    $stmt->execute([$listingId]);
    $listing = $stmt->fetch();

    if ($listing === false) {
        set_flash('error', 'এই বিজ্ঞাপনটি পাওয়া যায়নি।');
        redirect(BASE_URL . '/student/dashboard.php');
    }

    if ((int) $listing['seller_id'] !== (int) $user['id']) {
        set_flash('error', 'এই বিজ্ঞাপনটি আপনার নয় — মুছতে পারবেন না।');
        redirect(BASE_URL . '/student/dashboard.php');
    }

    // WHERE-এ seller_id-ও আছে — মালিকানা দ্বিতীয়বার যাচাই
    $del = $pdo->prepare('DELETE FROM listings WHERE id = ? AND seller_id = ?');
    $del->execute([$listingId, (int) $user['id']]);

    if ($del->rowCount() === 0) {
        set_flash('error', 'বিজ্ঞাপনটি মোছা যায়নি।');
        redirect(BASE_URL . '/student/dashboard.php');
    }

    // ছবির ফাইলটিও মুছে ফেলি (ডেটাবেসের রেকর্ড আর নেই)
    delete_listing_image($listing['image']);

    set_flash('success', 'বিজ্ঞাপনটি মুছে ফেলা হয়েছে।');
} catch (PDOException $e) {
    error_log('Delete listing failed: ' . $e->getMessage());
    set_flash('error', 'দুঃখিত, বিজ্ঞাপনটি মোছা যায়নি। পরে আবার চেষ্টা করুন।');
}

redirect(BASE_URL . '/student/dashboard.php');
