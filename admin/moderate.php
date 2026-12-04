<?php
/**
 * Campus Marketplace — অ্যাডমিন মডারেশন অ্যাকশন (Phase 3)
 *
 * শুধু POST-এ কাজ করে (GET-এ 405, logout.php / favourite_toggle.php-এর মতো)।
 * শুধু অ্যাডমিন (require_role('admin')) + CSRF যাচাই।
 *
 * action=approve  — pending বিজ্ঞাপন অনুমোদন
 * action=reject   — pending বিজ্ঞাপন বাতিল (কারণ লেখা বাধ্যতামূলক)
 * action=resolve_report  — খোলা রিপোর্ট "সমাধান হয়েছে" হিসেবে চিহ্নিত
 * action=dismiss_report  — খোলা রিপোর্ট বাতিল/অগ্রাহ্য হিসেবে চিহ্নিত
 *
 * সবশেষে অ্যাডমিন ড্যাশবোর্ডে ফেরত যায় (ফ্ল্যাশ মেসেজসহ)।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed — মডারেশন করতে POST অনুরোধ লাগবে।');
}

require_role('admin');

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
    redirect(BASE_URL . '/admin/dashboard.php');
}

$action = (string) ($_POST['action'] ?? '');

try {
    if ($action === 'approve' || $action === 'reject') {
        $listingId = (int) ($_POST['listing_id'] ?? 0);
        if ($listingId < 1) {
            set_flash('error', 'এমন কোনো বিজ্ঞাপন নেই।');
            redirect(BASE_URL . '/admin/dashboard.php');
        }

        if ($action === 'approve') {
            // শুধু pending বিজ্ঞাপনই অনুমোদন করা যায়; পুরনো নোট মুছে ফেলা হয়
            $stmt = $pdo->prepare(
                "UPDATE listings SET moderation_status = 'approved', moderation_note = NULL " .
                "WHERE id = ? AND moderation_status = 'pending'"
            );
            $stmt->execute([$listingId]);
            if ($stmt->rowCount() === 0) {
                set_flash('error', 'এই বিজ্ঞাপনটি আর অনুমোদনের অপেক্ষায় নেই।');
            } else {
                set_flash('success', 'বিজ্ঞাপনটি অনুমোদিত হয়েছে — এখন সবাই দেখতে পাবে।');
            }
        } else {
            // বাতিল করতে কারণ লেখা বাধ্যতামূলক — সেলার কারণটি দেখতে পাবে
            $note = clean_input($_POST['moderation_note'] ?? '');
            if ($note === '' || mb_strlen($note) > 500) {
                set_flash('error', 'বাতিলের কারণ ১ থেকে ৫০০ অক্ষরের মধ্যে লিখুন।');
                redirect(BASE_URL . '/admin/dashboard.php');
            }
            $stmt = $pdo->prepare(
                "UPDATE listings SET moderation_status = 'rejected', moderation_note = ? " .
                "WHERE id = ? AND moderation_status = 'pending'"
            );
            $stmt->execute([$note, $listingId]);
            if ($stmt->rowCount() === 0) {
                set_flash('error', 'এই বিজ্ঞাপনটি আর অনুমোদনের অপেক্ষায় নেই।');
            } else {
                set_flash('success', 'বিজ্ঞাপনটি বাতিল করা হয়েছে — সেলার কারণটি দেখতে পাবে।');
            }
        }
    } elseif ($action === 'resolve_report' || $action === 'dismiss_report') {
        $reportId = (int) ($_POST['report_id'] ?? 0);
        if ($reportId < 1) {
            set_flash('error', 'এমন কোনো রিপোর্ট নেই।');
            redirect(BASE_URL . '/admin/dashboard.php');
        }

        $newStatus = $action === 'resolve_report' ? 'resolved' : 'dismissed';
        $stmt = $pdo->prepare(
            'UPDATE reports SET status = ? WHERE id = ? AND status = ?'
        );
        $stmt->execute([$newStatus, $reportId, 'open']);
        if ($stmt->rowCount() === 0) {
            set_flash('error', 'এই রিপোর্টটি আর খোলা নেই।');
        } else {
            set_flash(
                'success',
                $action === 'resolve_report'
                    ? 'রিপোর্টটি সমাধান হয়েছে বলে চিহ্নিত করা হয়েছে।'
                    : 'রিপোর্টটি বাতিল করা হয়েছে।'
            );
        }
    } else {
        set_flash('error', 'অজানা অনুরোধ।');
    }
} catch (PDOException $e) {
    error_log('Admin moderation failed: ' . $e->getMessage());
    set_flash('error', 'দুঃখিত, কাজটি করা যায়নি। পরে আবার চেষ্টা করুন।');
}

redirect(BASE_URL . '/admin/dashboard.php');
