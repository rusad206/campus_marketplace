<?php
/**
 * Campus Marketplace — PDO ডেটাবেস কানেকশন
 *
 * ব্যবহার:
 *   require_once __DIR__ . '/database.php';
 *   $stmt = $pdo->prepare('SELECT * FROM categories');
 *   $stmt->execute();
 *
 * কানেকশনটি config/config.php থেকে ক্রেডেনশিয়াল নেয়
 * (.env থাকলে সেটি অগ্রাধিকার পায়)।
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // ভুল হলে exception
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // অ্যারে হিসেবে ফলাফল
        PDO::ATTR_EMULATE_PREPARES   => false,                 // আসল prepared statement
    ]);
} catch (PDOException $e) {
    // প্রোডাকশনে আসল এরর ব্যবহারকারীকে দেখাবেন না — লগে রাখুন।
    error_log('Database connection failed: ' . $e->getMessage());

    if (APP_ENV === 'local') {
        die('ডেটাবেস কানেকশন ব্যর্থ হয়েছে: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }

    die('দুঃখিত, ডেটাবেসের সাথে সংযোগ করা যাচ্ছে না। পরে আবার চেষ্টা করুন।');
}
