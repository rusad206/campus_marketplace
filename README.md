# Campus Marketplace & Classified Listing System

বিশ্ববিদ্যালয়ের ছাত্রছাত্রীদের জন্য কেনাবেচার ওয়েবসাইট — বই, ইলেকট্রনিক্স,
ফ্যাশন, ফার্নিচার, খেলার সামগ্রীসহ সবকিছু ক্যাম্পাসের ভেতরেই কেনাবেচা করা যাবে।

**টেকনোলজি:** PHP 8 + MySQL (PDO), XAMPP, Bootstrap 5

## ফোল্ডার কাঠামো

```
campus_marketplace/
├── config/
│   ├── config.php      # অ্যাপ কনফিগ (.env থেকে ক্রেডেনশিয়াল নেয়)
│   └── database.php    # PDO ডেটাবেস কানেকশন
├── database/
│   └── schema.sql      # ৭টি টেবিলের সম্পূর্ণ SQL + নমুনা ক্যাটাগরি
├── includes/
│   └── functions.php   # হেল্পার (এস্কেপ, ফ্ল্যাশ মেসেজ, CSRF, ফরম্যাট)
├── uploads/            # ব্যবহারকারীদের আপলোড করা ছবি (গিটে যাবে না)
├── .env.example        # পরিবেশ ভেরিয়েবলের নমুনা
├── .gitignore
└── test_db.php         # ডেটাবেস কানেকশন টেস্ট পেজ
```

## ডেটাবেসের ৭টি টেবিল

| টেবিল | উদ্দেশ্য |
|---|---|
| `users` | সদস্য — ছাত্র (`student`) ও অ্যাডমিন (`admin`); পাসওয়ার্ড হ্যাশ করে সংরক্ষণ |
| `categories` | পণ্যের ক্যাটাগরি (Electronics, Books, Fashion, Furniture, Sports, Others) |
| `listings` | বিক্রির বিজ্ঞাপন; `status` (available/reserved/sold) ও `moderation_status` (pending/approved/rejected) |
| `favourites` | পছন্দের বিজ্ঞাপন সংরক্ষণ — একজন ব্যবহারকারী একটি বিজ্ঞাপন একবারই পছন্দ করতে পারবে (UNIQUE জোড়া) |
| `reports` | বিজ্ঞাপনের বিরুদ্ধে অভিযোগ (ভুয়া বিজ্ঞাপন, প্রতারণা ইত্যাদি); অ্যাডমিন পর্যালোচনা করে |
| `recently_viewed` | সম্প্রতি দেখা বিজ্ঞাপন — আবার দেখলে `viewed_at` আপডেট হয় |
| `messages` | বিজ্ঞাপন-ভিত্তিক ক্রেতা-বিক্রেতার বার্তা (পঠিত/অপঠিত চিহ্নসহ) |

> **নোট:** শেয়ার করা চ্যাটে শুধু `users`, `categories`, `listings` টেবিলের নাম
> ছিল। বাকি ৪টি (`favourites`, `reports`, `recently_viewed`, `messages`)
> এই প্রজেক্টের প্রয়োজনে যুক্তিসম্মতভাবে বানানো হয়েছে — Phase 2/3-তে এগুলো
> কাজে লাগবে (পছন্দ, অভিযোগ, সম্প্রতি দেখা, বার্তা)।

## XAMPP-এ চালানোর ধাপ

### ১. XAMPP চালু করুন
1. XAMPP Control Panel খুলুন।
2. **Apache** ও **MySQL** — দুটোই **Start** করুন।

### ২. প্রজেক্ট ফোল্ডার বসান
প্রজেক্ট ফোল্ডারটি `htdocs`-এ রাখুন, যেমন:
```
C:\xampp\htdocs\campus_marketplace\
```

### ৩. ডেটাবেস তৈরি ও স্কিমা ইমপোর্ট
1. ব্রাউজারে যান: http://localhost/phpmyadmin
2. **Import** ট্যাবে গিয়ে `database/schema.sql` ফাইলটি নির্বাচন করে **Go** চাপুন।
   (schema.sql নিজেই `campus_marketplace` ডেটাবেস তৈরি করে নেবে, তাই আলাদা করে
   ডেটাবেস বানাতে হবে না।)
3. সফল হলে ৭টি টেবিল ও ৬টি নমুনা ক্যাটাগরি তৈরি হবে।

### ৪. (ঐচ্ছিক) `.env` সেট করুন
ডিফল্টভাবে `config/config.php` XAMPP-এর মানই ব্যবহার করে
(`localhost`, `root`, খালি পাসওয়ার্ড), তাই লোকালে `.env` না বানালেও চলবে।
পাসওয়ার্ড আলাদা হলে:
```bash
cp .env.example .env
```
তারপর `.env` ফাইলে নিজের `DB_USER` / `DB_PASS` বসান।

### ৫. কানেকশন পরীক্ষা করুন
ব্রাউজারে যান:
```
http://localhost/campus_marketplace/test_db.php
```
সব টেবিলের পাশে সবুজ ✓ দেখালে Phase 1 প্রস্তুত।
> কাজ শেষ হলে `test_db.php` মুছে ফেলুন — এতে এররের বিবরণ দেখা যায়।

### ৬. সাইট খুলুন
Phase 2-এর পর রেজিস্ট্রেশন পেজ:
```
http://localhost/campus_marketplace/register.php
```

## প্রথম অ্যাডমিন বানানোর ধাপ

1. প্রথমে সাধারণভাবে রেজিস্টার করুন (Phase 2-এর `register.php` দিয়ে)।
2. phpMyAdmin-এ গিয়ে `campus_marketplace` ডেটাবেসের `users` টেবিল খুলুন।
3. আপনার অ্যাকাউন্টের `role` কলামটি `student` থেকে **`admin`** করে দিন।
4. অথবা SQL ট্যাবে এই কোয়েরি চালান (নিজের ইমেইল বসিয়ে):
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'আপনার-ইমেইল@example.com';
   ```

## Git-এ push করার নির্দেশ

> **এই রিপোতে এখনো কোনো remote সেট করা হয়নি — GitHub রিপো সিলেক্ট হলে
> নিচের ধাপগুলো অনুসরণ করুন।**

```bash
# ১. GitHub-এ নতুন (খালি) repository তৈরি করুন
# ২. remote যোগ করুন (নিজের username ও repo নাম বসান):
git remote add origin https://github.com/<username>/<repo-name>.git

# ৩. প্রথম push:
git branch -M main
git push -u origin main

# পরের বার থেকে শুধু:
git push
```

## Phase পরিকল্পনা

- **Phase 1 ✅:** প্রজেক্ট সেটআপ, ডেটাবেস স্কিমা (৭ টেবিল), PDO কনফিগ, হেল্পার, কানেকশন টেস্ট
- **Phase 2 ✅:** রেজিস্ট্রেশন ও লগইন সিস্টেম (`register.php`, `login.php`, `logout.php`, `includes/auth.php`)
- **Phase 3 ✅ (চলমান):** হোমপেজ ও ব্রাউজিং, লিস্টিং তৈরি/এডিট/ডিলিট + ছবি আপলোড,
  অ্যাডমিন মডারেশন (approve/reject + কারণ), রিপোর্ট পর্যালোচনা,
  সেলারের স্ট্যাটাস বদলানো (available/reserved/sold)
- **পরের ছোট ধাপ:** ফেভারিট তালিকা, recently viewed ও মেসেজ/ইনবক্স দেখানো

## নিরাপত্তা নোট

- পাসওয়ার্ড কখনো প্লেইন টেক্সটে সংরক্ষণ করা হয় না — `password_hash()` ব্যবহার করা হবে (Phase 2)।
- সব ডেটাবেস কোয়েরি prepared statement দিয়ে চলবে (PDO, emulated prepares বন্ধ)।
- ফর্মে CSRF টোকেন ও আউটপুটে `e()` এস্কেপ ব্যবহার করা বাধ্যতামূলক।
- `.env` ফাইল ও `uploads/` ফোল্ডার গিটে কমিট হয় না (`.gitignore` দেখুন)।
