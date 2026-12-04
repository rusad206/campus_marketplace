<?php
/**
 * Campus Marketplace — মূল কনফিগারেশন
 *
 * ডেটাবেস ক্রেডেনশিয়াল এখানে হার্ডকোড না করে পরিবেশ (environment)
 * থেকে নেওয়া হয় — প্রথমে .env ফাইল (যদি থাকে), তারপর এই ফাইলের
 * ডিফল্ট মান। প্রোডাকশনে .env ব্যবহার করবেন, এই ফাইলে আসল
 * পাসওয়ার্ড লিখবেন না।
 *
 * XAMPP লোকাল সেটআপে সাধারণত: host=localhost, user=root, pass=''।
 */

declare(strict_types=1);

// -----------------------------------------------------------------
// ছোট .env লোডার (কোনো লাইব্রেরি ছাড়াই)
// .env ফাইলে KEY=VALUE লাইন থাকবে; ইতিমধ্যে সেট করা env ভেরিয়েবল
// অগ্রাধিকার পাবে।
// -----------------------------------------------------------------
$envFile = dirname(__DIR__) . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key   = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

/** env() — পরিবেশ ভেরিয়েবল পড়ার সহজ হেল্পার */
function env(string $key, mixed $default = null): mixed
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

// -----------------------------------------------------------------
// ডেটাবেস
// -----------------------------------------------------------------
define('DB_HOST', (string) env('DB_HOST', 'localhost'));
define('DB_PORT', (string) env('DB_PORT', '3306'));
define('DB_NAME', (string) env('DB_NAME', 'campus_marketplace'));
define('DB_USER', (string) env('DB_USER', 'root'));
define('DB_PASS', (string) env('DB_PASS', ''));
define('DB_CHARSET', (string) env('DB_CHARSET', 'utf8mb4'));

// -----------------------------------------------------------------
// অ্যাপ
// -----------------------------------------------------------------
define('BASE_URL', (string) env('BASE_URL', '/campus_marketplace'));
define('APP_NAME', 'Campus Marketplace');
define('APP_ENV', (string) env('APP_ENV', 'local')); // local | production
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
