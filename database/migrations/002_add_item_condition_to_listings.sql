-- ============================================================
-- Migration 002 — listings টেবিলে পণ্যের অবস্থা (item_condition)
-- Phase 3 (create/edit listing): ফর্মে condition ফিল্ড লাগবে।
--
-- কলামের নাম `item_condition` (শুধু `condition` নয়) — কারণ
-- `condition` MySQL/MariaDB-তে reserved word, প্রতিটি
-- কুয়েরিতে backtick লাগত। মান: new / like_new / good / fair।
--
-- কখন চালাবেন:
--   * নতুন ইনস্টল: চালাতে হবে না — schema.sql-এ এই কলাম
--     ইতিমধ্যে আছে। (এই মাইগ্রেশন শুধু পুরোনো ডেটাবেসের জন্য।)
--   * পুরোনো ডেটাবেস (Phase 1/2 সময়ের): চালান —
--     mysql -u root campus_marketplace < 002_add_item_condition_to_listings.sql
--   * কলাম থাকলে এই স্ক্রিপ্ট কিছুই বদলাবে না (idempotent) —
--     দুবার চালালেও নিরাপদ।
-- ============================================================

SET @col_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'listings'
      AND COLUMN_NAME = 'item_condition'
);
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE listings ADD COLUMN item_condition ENUM(''new'', ''like_new'', ''good'', ''fair'') NOT NULL DEFAULT ''good'' AFTER price',
    'SELECT 1'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
