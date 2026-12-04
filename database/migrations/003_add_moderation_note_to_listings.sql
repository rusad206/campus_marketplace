-- ============================================================
-- Migration 003 — listings টেবিলে বাতিলের কারণ (moderation_note)
-- Phase 3 (অ্যাডমিন মডারেশন): অ্যাডমিন কোনো বিজ্ঞাপন বাতিল
-- করলে কারণ লিখে রাখবে, সেলার নিজের ড্যাশবোর্ডে সেই কারণ
-- দেখতে পাবে।
--
-- চালানো: mysql -u root campus_marketplace < 003_add_moderation_note_to_listings.sql
-- ============================================================

ALTER TABLE listings
    ADD COLUMN moderation_note TEXT NULL
        COMMENT 'অ্যাডমিন বাতিলের কারণ লিখে রাখবে'
        AFTER moderation_status;
