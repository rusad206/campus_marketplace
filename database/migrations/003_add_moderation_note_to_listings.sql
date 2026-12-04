-- ============================================================
-- Migration 003 — listings টেবিলে বাতিলের কারণ (moderation_note)
-- Phase 3 (অ্যাডমিন মডারেশন): অ্যাডমিন কোনো বিজ্ঞাপন বাতিল
-- করলে কারণ লিখে রাখবে, সেলার নিজের ড্যাশবোর্ডে সেই কারণ
-- দেখতে পাবে।
--
-- কখন চালাবেন:
--   * নতুন ইনস্টল: চালাতে হবে না — schema.sql-এ এই কলাম
--     ইতিমধ্যে আছে। (এই মাইগ্রেশন শুধু পুরোনো ডেটাবেসের জন্য।)
--   * পুরোনো ডেটাবেস (Phase 1/2 সময়ের): চালান —
--     mysql -u root campus_marketplace < 003_add_moderation_note_to_listings.sql
--   * কলাম থাকলে এই স্ক্রিপ্ট কিছুই বদলাবে না (idempotent) —
--     দুবার চালালেও নিরাপদ।
-- ============================================================

SET @col_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'listings'
      AND COLUMN_NAME = 'moderation_note'
);
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE listings ADD COLUMN moderation_note TEXT NULL COMMENT ''অ্যাডমিন বাতিলের কারণ লিখে রাখবে'' AFTER moderation_status',
    'SELECT 1'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
