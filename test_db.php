<?php
/**
 * Campus Marketplace — ডেটাবেস কানেকশন টেস্ট পেজ
 *
 * ব্রাউজারে খুলুন: http://localhost/campus_marketplace/test_db.php
 * কাজ শেষ হলে এই ফাইলটি মুছে ফেলাই নিরাপদ (এটি এরর বিবরণ দেখায়)।
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php'; // $pdo পাওয়া যাবে

// নিরাপত্তা: এই পেজ শুধু লোকাল পরিবেশে (APP_ENV=local) চলবে —
// প্রোডাকশনে খুললে 404 দেখাবে, যাতে ডেটাবেসের তথ্য/এরর বাইরে না যায়।
// APP_ENV না সেট করা থাকলে ডিফল্ট local (config.php দেখুন)।
if (defined('APP_ENV') && APP_ENV !== 'local') {
    http_response_code(404);
    exit('404 — পেজটি পাওয়া যায়নি।');
}

$expectedTables = ['users', 'categories', 'listings', 'favourites', 'reports', 'recently_viewed', 'messages'];
$results = [];
$connected = false;
$connectionError = null;

try {
    $pdo->query('SELECT 1');
    $connected = true;

    $stmt = $pdo->query('SHOW TABLES');
    $existing = array_column($stmt->fetchAll(PDO::FETCH_NUM), 0);

    foreach ($expectedTables as $table) {
        $count = null;
        if (in_array($table, $existing, true)) {
            $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        }
        $results[$table] = ['exists' => in_array($table, $existing, true), 'rows' => $count];
    }
} catch (PDOException $e) {
    $connectionError = $e->getMessage();
    error_log('test_db failed: ' . $e->getMessage());
}

$allOk = $connected && count(array_filter($results, fn ($r) => $r['exists'])) === count($expectedTables);
?>
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ডেটাবেস টেস্ট — Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 720px;">
    <h1 class="h3 mb-1">Campus Marketplace</h1>
    <p class="text-muted">ডেটাবেস কানেকশন টেস্ট (test_db.php)</p>

    <?php if ($connected): ?>
        <div class="alert alert-success">
            ✅ <strong>সফল!</strong> MySQL ডেটাবেস <code><?= htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') ?></code>-এর
            সাথে সংযোগ হয়েছে (হোস্ট: <code><?= htmlspecialchars(DB_HOST, ENT_QUOTES, 'UTF-8') ?></code>)।
        </div>
    <?php else: ?>
        <div class="alert alert-danger">
            ❌ <strong>ব্যর্থ!</strong> ডেটাবেসের সাথে সংযোগ করা যায়নি।<br>
            <small>কারণ: <?= htmlspecialchars((string) $connectionError, ENT_QUOTES, 'UTF-8') ?></small><br>
            <small>পরীক্ষা করুন: XAMPP-এ MySQL চালু আছে কি না, ডেটাবেস
            <code>campus_marketplace</code> তৈরি হয়েছে কি না, আর
            <code>config/config.php</code> বা <code>.env</code>-এর মান ঠিক আছে কি না।</small>
        </div>
    <?php endif; ?>

    <?php if ($connected): ?>
        <div class="card">
            <div class="card-header">টেবিলসমূহ (<?= count(array_filter($results, fn ($r) => $r['exists'])) ?>/<?= count($expectedTables) ?>)</div>
            <table class="table table-striped mb-0">
                <thead>
                    <tr><th>টেবিল</th><th>অবস্থা</th><th>রেকর্ড</th></tr>
                </thead>
                <tbody>
                <?php foreach ($results as $table => $info): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($table, ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><?= $info['exists']
                            ? '<span class="badge bg-success">আছে ✓</span>'
                            : '<span class="badge bg-danger">নেই ✗</span>' ?></td>
                        <td><?= $info['rows'] === null ? '—' : (int) $info['rows'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="alert <?= $allOk ? 'alert-success' : 'alert-warning' ?> mt-3">
            <?php if ($allOk): ?>
                🎉 সব টেবিল ঠিক আছে — Phase 1 ডেটাবেস প্রস্তুত। এবার Phase 2 (রেজিস্ট্রেশন ও লগইন) শুরু করা যাবে।
            <?php else: ?>
                ⚠️ কিছু টেবিল পাওয়া যায়নি। <code>database/schema.sql</code> ফাইলটি phpMyAdmin-এ
                ইমপোর্ট করুন, তারপর এই পেজটি রিফ্রেশ করুন।
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <p class="text-muted small mt-3">নোট: কাজ শেষ হলে নিরাপত্তার জন্য এই ফাইলটি (test_db.php) মুছে ফেলুন।</p>
</div>
</body>
</html>
