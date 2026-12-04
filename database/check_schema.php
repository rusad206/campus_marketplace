<?php
/**
 * Campus Marketplace — Phase 1 স্কিমা মেলানো (reconciliation)
 *
 * ব্যবহারকারীর আসল Phase 1 ডেটাবেসের সাথে এই প্রজেক্টের স্কিমা
 * (database/schema.sql) মেলানোর জন্য।
 *
 * চালানো:
 *   কমান্ড লাইনে:  php database/check_schema.php
 *   ব্রাউজারে:      http://localhost/campus_marketplace/database/check_schema.php
 *                   (শুধু APP_ENV=local-এ চলে — test_db.php-র মতো;
 *                   প্রোডাকশনে 404 দেখাবে)
 *
 * যা যাচাই করে:
 *   - ৭টি টেবিল আছে কি না; অতিরিক্ত টেবিল থাকলে সেগুলোর নামও দেখায়
 *   - প্রতিটা প্রত্যাশিত কলাম আছে কি না, টাইপ ও NULL/NOT NULL মিলছে কি না
 *   - পরিচিত বিকল্প নাম থাকলে ধরিয়ে দেয় (যেমন users.full_name,
 *     users.password_hash, listings.condition) — কোডে কোন নামটি
 *     ব্যবহার করতে হবে, সেটা নিচের "কী করতে হবে" অংশে লেখা থাকে
 *   - users.email-এ UNIQUE আছে কি না
 *
 * এই স্ক্রিপ্ট কিছু বদলায় না — শুধু রিপোর্ট দেয়। ঠিক করার জন্য
 * database/schema.sql অথবা migrations/002 ও 003 ব্যবহার করুন।
 */

declare(strict_types=1);

$isCli = php_sapi_name() === 'cli';

require_once __DIR__ . '/../config/database.php'; // $pdo, APP_ENV, DB_NAME

// নিরাপত্তা: ওয়েবে শুধু লোকাল পরিবেশে চলবে (test_db.php-র মতো)।
if (!$isCli && defined('APP_ENV') && APP_ENV !== 'local') {
    http_response_code(404);
    exit('404 — পেজটি পাওয়া যায়নি।');
}

// -----------------------------------------------------------------
// প্রত্যাশিত স্কিমা (database/schema.sql থেকে)
// type: INFORMATION_SCHEMA.COLUMNS-এর COLUMN_TYPE-এর সাথে মেলানো হয়
// nullable: true = NULL চলবে, false = NOT NULL হতে হবে
// -----------------------------------------------------------------
$expected = [
    'users' => [
        'id' => ['type' => 'int unsigned', 'nullable' => false],
        'name' => ['type' => 'varchar(100)', 'nullable' => false],
        'email' => ['type' => 'varchar(255)', 'nullable' => false],
        'password' => ['type' => 'varchar(255)', 'nullable' => false],
        'role' => ['type' => "enum('student','admin')", 'nullable' => false],
        'created_at' => ['type' => 'timestamp', 'nullable' => false],
    ],
    'categories' => [
        'id' => ['type' => 'int unsigned', 'nullable' => false],
        'name' => ['type' => 'varchar(100)', 'nullable' => false],
        'slug' => ['type' => 'varchar(120)', 'nullable' => false],
        'description' => ['type' => 'varchar(255)', 'nullable' => true],
        'created_at' => ['type' => 'timestamp', 'nullable' => false],
    ],
    'listings' => [
        'id' => ['type' => 'int unsigned', 'nullable' => false],
        'title' => ['type' => 'varchar(200)', 'nullable' => false],
        'description' => ['type' => 'text', 'nullable' => false],
        'price' => ['type' => 'decimal(10,2)', 'nullable' => false],
        'item_condition' => ['type' => "enum('new','like_new','good','fair')", 'nullable' => false],
        'category_id' => ['type' => 'int unsigned', 'nullable' => false],
        'seller_id' => ['type' => 'int unsigned', 'nullable' => false],
        'image' => ['type' => 'varchar(255)', 'nullable' => true],
        'status' => ['type' => "enum('available','reserved','sold')", 'nullable' => false],
        'moderation_status' => ['type' => "enum('pending','approved','rejected')", 'nullable' => false],
        'moderation_note' => ['type' => 'text', 'nullable' => true],
        'created_at' => ['type' => 'timestamp', 'nullable' => false],
        'updated_at' => ['type' => 'timestamp', 'nullable' => false],
    ],
    'favourites' => [
        'user_id' => ['type' => 'int unsigned', 'nullable' => false],
        'listing_id' => ['type' => 'int unsigned', 'nullable' => false],
        'created_at' => ['type' => 'timestamp', 'nullable' => false],
    ],
    'reports' => [
        'id' => ['type' => 'int unsigned', 'nullable' => false],
        'listing_id' => ['type' => 'int unsigned', 'nullable' => false],
        'reporter_id' => ['type' => 'int unsigned', 'nullable' => false],
        'reason' => ['type' => 'varchar(255)', 'nullable' => false],
        'status' => ['type' => "enum('open','reviewed','resolved','dismissed')", 'nullable' => false],
        'created_at' => ['type' => 'timestamp', 'nullable' => false],
    ],
    'recently_viewed' => [
        'user_id' => ['type' => 'int unsigned', 'nullable' => false],
        'listing_id' => ['type' => 'int unsigned', 'nullable' => false],
        'viewed_at' => ['type' => 'timestamp', 'nullable' => false],
    ],
    'messages' => [
        'id' => ['type' => 'int unsigned', 'nullable' => false],
        'listing_id' => ['type' => 'int unsigned', 'nullable' => false],
        'sender_id' => ['type' => 'int unsigned', 'nullable' => false],
        'receiver_id' => ['type' => 'int unsigned', 'nullable' => false],
        'message' => ['type' => 'text', 'nullable' => false],
        'is_read' => ['type' => 'tinyint(1)', 'nullable' => false],
        'created_at' => ['type' => 'timestamp', 'nullable' => false],
    ],
];

// পরিচিত বিকল্প নাম — আসল স্কিমায় এগুলো থাকলে ধরিয়ে দেবে।
$aliases = [
    'users' => ['name' => ['full_name', 'user_name', 'username'],
                'password' => ['password_hash', 'pass', 'passwd']],
    'categories' => ['name' => ['category_name']],
    'listings' => ['item_condition' => ['condition', 'product_condition'],
                   'image' => ['image_url', 'photo', 'image_path'],
                   'title' => ['product_title', 'name']],
];

// -----------------------------------------------------------------
// যাচাই
// -----------------------------------------------------------------
function normType(string $t): string
{
    // MariaDB INT UNSIGNED-কে `int(10) unsigned` হিসেবে দেখায় —
    // ডিসপ্লে প্রস্থ (10) অর্থ বদলায় না, তাই তুলনার আগে সরিয়ে নিই।
    // tinyint(1) আলাদা রাখা হয় — ওটা boolean-এর চিহ্ন।
    $t = strtolower(str_replace(' ', '', $t));
    $t = preg_replace('/\bint\(\d+\)/', 'int', $t) ?? $t;
    return $t;
}

$rows = [];          // ['table','column','expected','actual','status','note']
$summary = ['ok' => 0, 'missing' => 0, 'diff' => 0, 'alias' => 0, 'extra' => 0];
$actions = [];       // করতে হবে — এমন নির্দেশনা

try {
    $pdo->query('SELECT 1');

    $stmt = $pdo->query('SHOW TABLES');
    $existingTables = array_column($stmt->fetchAll(PDO::FETCH_NUM), 0);

    foreach ($expected as $table => $cols) {
        if (!in_array($table, $existingTables, true)) {
            $rows[] = [$table, '— (পুরো টেবিল)', 'টেবিল থাকতে হবে', 'নেই', 'missing',
                "database/schema.sql চালান — টেবিলটি তৈরি হবে।"];
            $summary['missing']++;
            $actions[] = "টেবিল `{$table}` নেই — database/schema.sql ইমপোর্ট করুন।";
            continue;
        }

        $stmt = $pdo->prepare(
            "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?"
        );
        $stmt->execute([DB_NAME, $table]);
        $actual = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $actual[$c['COLUMN_NAME']] = $c;
        }

        foreach ($cols as $col => $exp) {
            if (!isset($actual[$col])) {
                // বিকল্প নাম আছে কি?
                $foundAlias = null;
                foreach ($aliases[$table][$col] ?? [] as $alt) {
                    if (isset($actual[$alt])) {
                        $foundAlias = $alt;
                        break;
                    }
                }
                if ($foundAlias !== null) {
                    $rows[] = [$table, $col, $exp['type'], "বিকল্প নাম: `{$foundAlias}` ({$actual[$foundAlias]['COLUMN_TYPE']})", 'alias',
                        "কোড `{$col}` নামটি ব্যবহার করে — হয় কলামটির নাম বদলে `{$col}` করুন, নয়তো কোডে `{$foundAlias}` ব্যবহার করুন।"];
                    $summary['alias']++;
                    $actions[] = "`{$table}`-এ `{$col}` নেই, তবে `{$foundAlias}` আছে — নাম মেলাতে হবে (কলাম রিনেম করুন অথবা কোড বদলান)।";
                } else {
                    $rows[] = [$table, $col, $exp['type'], 'নেই', 'missing',
                        "কলামটি যোগ করুন (schema.sql অথবা সংশ্লিষ্ট মাইগ্রেশন দেখুন)।"];
                    $summary['missing']++;
                    $actions[] = "`{$table}`-এ কলাম `{$col}` নেই — যোগ করতে হবে।";
                }
                continue;
            }

            $a = $actual[$col];
            $typeOk = normType($a['COLUMN_TYPE']) === normType($exp['type']);
            $nullOk = ($a['IS_NULLABLE'] === 'YES') === $exp['nullable'];
            if ($typeOk && $nullOk) {
                $rows[] = [$table, $col, $exp['type'], $a['COLUMN_TYPE'], 'ok', ''];
                $summary['ok']++;
            } else {
                $diff = [];
                if (!$typeOk) {
                    $diff[] = "টাইপ আলাদা (আছে: {$a['COLUMN_TYPE']}, চাই: {$exp['type']})";
                }
                if (!$nullOk) {
                    $diff[] = $exp['nullable'] ? 'NULL চলার কথা, কিন্তু NOT NULL আছে' : 'NOT NULL চাই, কিন্তু NULL চলছে';
                }
                $rows[] = [$table, $col, $exp['type'], $a['COLUMN_TYPE'], 'diff', implode('; ', $diff)];
                $summary['diff']++;
                $actions[] = "`{$table}`.`{$col}`: " . implode('; ', $diff) . " — টাইপ মেলান, নয়তো কোড সেই অনুযায়ী বদলান।";
            }
        }

        // অতিরিক্ত কলাম
        foreach (array_keys($actual) as $colName) {
            if (!isset($cols[$colName])) {
                $rows[] = [$table, $colName, '—', $actual[$colName]['COLUMN_TYPE'], 'extra',
                    'প্রজেক্টের কোড এই কলাম ব্যবহার করে না — রাখা যাবে, ক্ষতি নেই।'];
                $summary['extra']++;
            }
        }
    }

    // অতিরিক্ত টেবিল
    $extraTables = array_diff($existingTables, array_keys($expected));
    foreach ($extraTables as $t) {
        $rows[] = [$t, '— (পুরো টেবিল)', '—', 'অতিরিক্ত টেবিল', 'extra',
            'প্রজেক্টের কোড ব্যবহার করে না — রাখা যাবে।'];
        $summary['extra']++;
    }

    // users.email-এ UNIQUE আছে কি না
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users'
         AND COLUMN_NAME = 'email' AND NON_UNIQUE = 0"
    );
    $stmt->execute([DB_NAME]);
    $emailUnique = (int) $stmt->fetchColumn() > 0;
    $rows[] = ['users', 'email (UNIQUE)', 'UNIQUE থাকতে হবে', $emailUnique ? 'UNIQUE আছে' : 'UNIQUE নেই', $emailUnique ? 'ok' : 'diff',
        $emailUnique ? '' : 'ডুপ্লিকেট ইমেইলে রেজিস্ট্রেশন ঠেকাতে UNIQUE লাগবে: ALTER TABLE users ADD UNIQUE (email);'];
    if ($emailUnique) {
        $summary['ok']++;
    } else {
        $summary['diff']++;
        $actions[] = "users.email-এ UNIQUE নেই — ডুপ্লিকেট রেজিস্ট্রেশন ঠেকাতে যোগ করুন।";
    }
} catch (PDOException $e) {
    error_log('check_schema failed: ' . $e->getMessage());
    if ($isCli) {
        fwrite(STDERR, "ডেটাবেস কানেকশন ব্যর্থ: " . $e->getMessage() . "\n");
        exit(1);
    }
    http_response_code(500);
    exit('ডেটাবেস কানেকশন ব্যর্থ হয়েছে।');
}

// -----------------------------------------------------------------
// আউটপুট
// -----------------------------------------------------------------
$statusLabel = [
    'ok' => 'মিলছে ✓',
    'missing' => 'নেই ✗',
    'diff' => 'আলাদা ⚠️',
    'alias' => 'বিকল্প নাম 💡',
    'extra' => 'অতিরিক্ত',
];

if ($isCli) {
    echo "Campus Marketplace — স্কিমা মেলানো (ডেটাবেস: " . DB_NAME . ")\n";
    echo str_repeat('=', 72) . "\n";
    printf("%-16s %-18s %-28s %-28s %s\n", 'টেবিল', 'কলাম', 'প্রত্যাশিত', 'আসলে আছে', 'অবস্থা');
    foreach ($rows as [$t, $c, $exp, $act, $st, $note]) {
        printf("%-16s %-18s %-28s %-28s %s\n", $t, $c, $exp, $act, $statusLabel[$st]);
        if ($note !== '') {
            echo "    → {$note}\n";
        }
    }
    echo str_repeat('=', 72) . "\n";
    echo "মিলছে: {$summary['ok']} | নেই: {$summary['missing']} | আলাদা: {$summary['diff']} | বিকল্প নাম: {$summary['alias']} | অতিরিক্ত: {$summary['extra']}\n";
    if ($actions) {
        echo "\nকী করতে হবে:\n";
        foreach (array_unique($actions) as $i => $a) {
            echo '  ' . ($i + 1) . ". {$a}\n";
        }
    } else {
        echo "\n🎉 স্কিমা পুরোপুরি মিলছে — কিছু করতে হবে না।\n";
    }
    exit(0);
}
?>
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>স্কিমা মেলানো — Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <h1 class="h3 mb-1">Campus Marketplace</h1>
    <p class="text-muted">Phase 1 স্কিমা মেলানো — ডেটাবেস <code><?= htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') ?></code></p>
    <p>
        <span class="badge bg-success">মিলছে: <?= $summary['ok'] ?></span>
        <span class="badge bg-danger">নেই: <?= $summary['missing'] ?></span>
        <span class="badge bg-warning text-dark">আলাদা: <?= $summary['diff'] ?></span>
        <span class="badge bg-info text-dark">বিকল্প নাম: <?= $summary['alias'] ?></span>
        <span class="badge bg-secondary">অতিরিক্ত: <?= $summary['extra'] ?></span>
    </p>
    <div class="card">
        <table class="table table-striped mb-0">
            <thead><tr><th>টেবিল</th><th>কলাম</th><th>প্রত্যাশিত</th><th>আসলে আছে</th><th>অবস্থা</th><th>মন্তব্য</th></tr></thead>
            <tbody>
            <?php foreach ($rows as [$t, $c, $exp, $act, $st, $note]): ?>
                <tr>
                    <td><code><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></code></td>
                    <td><code><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?></code></td>
                    <td><code><?= htmlspecialchars($exp, ENT_QUOTES, 'UTF-8') ?></code></td>
                    <td><code><?= htmlspecialchars($act, ENT_QUOTES, 'UTF-8') ?></code></td>
                    <td><?= htmlspecialchars($statusLabel[$st], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="small"><?= htmlspecialchars($note, ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($actions): ?>
        <div class="card mt-3"><div class="card-header">কী করতে হবে</div>
            <ol class="list-group list-group-flush">
            <?php foreach (array_unique($actions) as $a): ?>
                <li class="list-group-item"><?= htmlspecialchars($a, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
            </ol>
        </div>
    <?php else: ?>
        <div class="alert alert-success mt-3">🎉 স্কিমা পুরোপুরি মিলছে — কিছু করতে হবে না।</div>
    <?php endif; ?>
    <p class="text-muted small mt-3">নোট: এই স্ক্রিপ্ট কিছু বদলায় না, শুধু রিপোর্ট দেয়। কাজ শেষ হলে test_db.php-র মতো এটিও মুছে ফেলুন।</p>
</div>
</body>
</html>
