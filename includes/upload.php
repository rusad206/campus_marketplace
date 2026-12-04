<?php
/**
 * Campus Marketplace — নিরাপদ ছবি আপলোড হেল্পার (Phase 3)
 *
 * লিস্টিংয়ের ছবি আপলোডের নিয়ম:
 *   - শুধু jpg / jpeg / png / webp
 *   - সর্বোচ্চ 2 MB
 *   - extension + MIME (finfo) + getimagesize() — তিনটিই যাচাই
 *   - আসল ফাইলের নাম কখনোই ব্যবহার হয় না — random নামে সংরক্ষণ
 *   - ফাইল যায় UPLOAD_DIR (uploads/) ফোল্ডারে; সেখানে .htaccess
 *     দিয়ে PHP execution বন্ধ করা আছে।
 *
 * ব্যবহার:
 *   $result = upload_listing_image($_FILES['image'] ?? []);
 *   // $result = ['filename' => 'a1b2....jpg'] অথবা ['error' => 'বার্তা']
 *   delete_listing_image($listing['image']);
 */

declare(strict_types=1);

const LISTING_IMAGE_MAX_SIZE = 2 * 1024 * 1024; // 2 MB

const LISTING_IMAGE_EXTENSIONS = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
];

/**
 * upload_listing_image() — একটি আপলোড করা ছবি যাচাই করে সংরক্ষণ করে।
 *
 * @param array $file $_FILES-এর একটি এন্ট্রি
 * @return array{filename: string|null, error: string|null}
 *         ছবি না দেওয়া হলে (ঐচ্ছিক ফিল্ড) filename=null, error=null।
 */
function upload_listing_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['filename' => null, 'error' => null]; // ছবি ঐচ্ছিক
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['filename' => null, 'error' => 'ছবি আপলোড করা যায়নি। আবার চেষ্টা করুন।'];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if (!is_string($tmpPath) || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['filename' => null, 'error' => 'ছবি আপলোড করা যায়নি। আবার চেষ্টা করুন।'];
    }

    if (($file['size'] ?? 0) > LISTING_IMAGE_MAX_SIZE) {
        return ['filename' => null, 'error' => 'ছবির আকার সর্বোচ্চ 2 MB হতে পারবে।'];
    }

    // 1) extension যাচাই (আসল ফাইলের নাম থেকে নয় — শুধু অনুমোদিত তালিকায় আছে কি না)
    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!isset(LISTING_IMAGE_EXTENSIONS[$extension])) {
        return ['filename' => null, 'error' => 'শুধু JPG, PNG বা WebP ছবি আপলোড করা যাবে।'];
    }

    // 2) MIME যাচাই — ফাইলের ভেতরের সিগনেচার দেখে (extension ভুয়া হতে পারে)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    if ($mime !== LISTING_IMAGE_EXTENSIONS[$extension]) {
        return ['filename' => null, 'error' => 'ফাইলটি আসল ছবি নয় — শুধু JPG, PNG বা WebP আপলোড করা যাবে।'];
    }

    // 3) আসল ছবি কি না — getimagesize() ভুয়া ছবি ধরে ফেলে
    if (getimagesize($tmpPath) === false) {
        return ['filename' => null, 'error' => 'ফাইলটি আসল ছবি নয় — শুধু JPG, PNG বা WebP আপলোড করা যাবে।'];
    }

    // Random নাম — আসল নামে পথ/এক্সটেনশন লুকানো বা ওভাররাইটের সুযোগ নেই
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = rtrim(UPLOAD_DIR, '/') . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        error_log('Listing image move failed: ' . $filename);
        return ['filename' => null, 'error' => 'ছবি সংরক্ষণ করা যায়নি। আবার চেষ্টা করুন।'];
    }
    chmod($destination, 0644);

    return ['filename' => $filename, 'error' => null];
}

/**
 * delete_listing_image() — uploads/ থেকে একটি ছবির ফাইল মুছে ফেলে।
 * ডেটাবেসে শুধু ফাইলের নাম থাকে; basename() দিয়ে পথ বাইরে যাওয়া ঠেকানো হয়।
 */
function delete_listing_image(?string $filename): void
{
    if ($filename === null || $filename === '') {
        return;
    }
    $path = rtrim(UPLOAD_DIR, '/') . '/' . basename($filename);
    if (is_file($path)) {
        unlink($path);
    }
}

/** listing_image_url() — সংরক্ষিত ছবির ওয়েব URL (ফাইল না থাকলে '') */
function listing_image_url(?string $filename): string
{
    if ($filename === null || $filename === '') {
        return '';
    }
    $path = rtrim(UPLOAD_DIR, '/') . '/' . basename($filename);
    return is_file($path) ? BASE_URL . '/uploads/' . basename($filename) : '';
}
