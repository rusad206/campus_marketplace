-- ============================================================
-- Migration 002 — listings টেবিলে পণ্যের অবস্থা (condition)
-- Phase 3 (create/edit listing): ফর্মে condition ফিল্ড লাগবে,
-- কিন্তু Phase 1-এর schema.sql-এ এই কলাম ছিল না।
--
-- কলামের নাম `item_condition` (শুধু `condition` নয়) — কারণ
-- `condition` MySQL/MariaDB-তে reserved word, প্রতিটি
-- কুয়েরিতে backtick লাগত। মান: new / like_new / good / fair।
--
-- চালানো: mysql -u root campus_marketplace < 002_add_item_condition_to_listings.sql
-- ============================================================

ALTER TABLE listings
    ADD COLUMN item_condition ENUM('new', 'like_new', 'good', 'fair')
        NOT NULL DEFAULT 'good' AFTER price;
