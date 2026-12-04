-- ============================================================
-- Campus Marketplace & Classified Listing System
-- Database schema (Phase 1)
-- Database: campus_marketplace
-- MySQL / MariaDB (XAMPP) — charset utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS campus_marketplace
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE campus_marketplace;

-- ------------------------------------------------------------
-- 1. users — সদস্য (ছাত্র / অ্যাডমিন)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'password_hash() দিয়ে হ্যাশ করা পাসওয়ার্ড',
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. categories — পণ্যের ক্যাটাগরি
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE COMMENT 'URL-বান্ধব নাম, যেমন: electronics',
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. listings — বিক্রির বিজ্ঞাপন
--    status: বিজ্ঞাপনটির বিক্রির অবস্থা
--    moderation_status: অ্যাডমিন অনুমোদনের অবস্থা
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS listings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    item_condition ENUM('new', 'like_new', 'good', 'fair') NOT NULL DEFAULT 'good' COMMENT 'পণ্যের অবস্থা (migration 002-এর কলাম — নতুন ইনস্টলে এখানেই আছে)',
    category_id INT UNSIGNED NOT NULL,
    seller_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NULL COMMENT 'uploads/ ফোল্ডারের ফাইলের নাম',
    status ENUM('available', 'reserved', 'sold') NOT NULL DEFAULT 'available',
    moderation_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    moderation_note TEXT NULL COMMENT 'অ্যাডমিন বাতিলের কারণ লিখে রাখবে',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_listings_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_listings_seller
        FOREIGN KEY (seller_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_listings_category (category_id),
    INDEX idx_listings_seller (seller_id),
    INDEX idx_listings_status (status),
    INDEX idx_listings_moderation (moderation_status),
    INDEX idx_listings_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. favourites — পছন্দের বিজ্ঞাপন সংরক্ষণ
--    একজন ব্যবহারকারী একটি বিজ্ঞাপন একবারই পছন্দ করতে পারবে
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS favourites (
    user_id INT UNSIGNED NOT NULL,
    listing_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, listing_id),
    CONSTRAINT fk_favourites_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_favourites_listing
        FOREIGN KEY (listing_id) REFERENCES listings (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_favourites_listing (listing_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. reports — বিজ্ঞাপনের বিরুদ্ধে অভিযোগ
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED NOT NULL,
    reporter_id INT UNSIGNED NOT NULL,
    reason VARCHAR(255) NOT NULL COMMENT 'যেমন: ভুয়া বিজ্ঞাপন, অশোভন ভাষা, প্রতারণা',
    status ENUM('open', 'reviewed', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_listing
        FOREIGN KEY (listing_id) REFERENCES listings (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reports_reporter
        FOREIGN KEY (reporter_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_reports_listing (listing_id),
    INDEX idx_reports_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. recently_viewed — সম্প্রতি দেখা বিজ্ঞাপন
--    একজন ব্যবহারকারী একটি বিজ্ঞাপনের জন্য একটি রেকর্ডই রাখবে
--    (আবার দেখলে viewed_at আপডেট হবে — ON DUPLICATE KEY UPDATE)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS recently_viewed (
    user_id INT UNSIGNED NOT NULL,
    listing_id INT UNSIGNED NOT NULL,
    viewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, listing_id),
    CONSTRAINT fk_recently_viewed_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_recently_viewed_listing
        FOREIGN KEY (listing_id) REFERENCES listings (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_recently_viewed_listing (listing_id),
    INDEX idx_recently_viewed_at (viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. messages — ক্রেতা-বিক্রেতার বার্তা (বিজ্ঞাপন-ভিত্তিক)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_messages_listing
        FOREIGN KEY (listing_id) REFERENCES listings (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender
        FOREIGN KEY (sender_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_messages_receiver
        FOREIGN KEY (receiver_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_messages_listing (listing_id),
    INDEX idx_messages_sender (sender_id),
    INDEX idx_messages_receiver (receiver_id),
    INDEX idx_messages_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- নমুনা ক্যাটাগরি
-- ------------------------------------------------------------
INSERT INTO categories (name, slug, description) VALUES
    ('Electronics', 'electronics', 'মোবাইল, ল্যাপটপ, গ্যাজেট ও ইলেকট্রনিক্স'),
    ('Books', 'books', 'পাঠ্যবই, নোট, উপন্যাস ও অন্যান্য বই'),
    ('Fashion', 'fashion', 'পোশাক, জুতা ও ফ্যাশন সামগ্রী'),
    ('Furniture', 'furniture', 'টেবিল, চেয়ার, বিছানা ও আসবাবপত্র'),
    ('Sports', 'sports', 'খেলার সামগ্রী ও সরঞ্জাম'),
    ('Others', 'others', 'অন্যান্য সবকিছু')
ON DUPLICATE KEY UPDATE name = VALUES(name);
