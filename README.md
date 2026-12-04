# Campus Marketplace & Classified Listing System

বিশ্ববিদ্যালয়ের ছাত্রছাত্রীদের জন্য কেনাবেচার ওয়েবসাইট — বই, ইলেকট্রনিক্স,
ফ্যাশন, ফার্নিচার, খেলার সামগ্রীসহ সবকিছু ক্যাম্পাসের ভেতরেই কেনাবেচা করা যাবে।

**টেকনোলজি:** PHP 8 + MySQL/MariaDB (PDO), XAMPP, Bootstrap 5

## যা যা আছে (ফিচারের তালিকা)

### অথেন্টিকেশন (Phase 2)
- ছাত্র রেজিস্ট্রেশন (`register.php`) — সব অ্যাকাউন্ট `student` রোলে তৈরি হয়,
  ফর্মে কোনো role-select নেই; পাসওয়ার্ড `password_hash()` দিয়ে সংরক্ষণ
- লগইন (`login.php`) — ছাত্র ও অ্যাডমিন একই পেজে; রোল অনুযায়ী আলাদা
  ড্যাশবোর্ডে redirect (student → `student/dashboard.php`,
  admin → `admin/dashboard.php`)
- লগআউট (`logout.php`) — শুধু POST + CSRF (GET-এ 405)
- নিরাপদ সেশন (HttpOnly, SameSite=Lax, HTTPS-এ Secure), লগইনে session ID
  regenerate, সব ফর্মে CSRF টোকেন, সার্ভার-সাইড ভ্যালিডেশন

### হোমপেজ ও ব্রাউজিং (Phase 3)
- হোমপেজ (`index.php`) — hero, সার্চ বার, ক্যাটাগরি টাইলস (সংখ্যাসহ),
  Latest Listings (অনুমোদিত + উপলব্ধ, নতুন আগে, ৮টা)
- ব্রাউজিং (`listings.php`) — সার্চ (শিরোনাম/বিবরণ), ক্যাটাগরি ফিল্টার,
  প্রাইস ফিল্টার (min/max), সর্ট (নতুন / কম দাম / বেশি দাম), পেজিনেশন (১২টা/পেজ)
- ডিটেইলস (`listing.php`) — পুরো বিবরণ, সেলারের তথ্য, Contact Seller,
  ফেভারিট, recently viewed, সম্পর্কিত বিজ্ঞাপন; অনুমোদিত হয়নি এমন বিজ্ঞাপন
  সাধারণ দর্শক দেখতে পায় না (শুধু সেলার/অ্যাডমিন)

### লিস্টিং তৈরি/এডিট/ডিলিট (Phase 3)
- তৈরি (`student/create_listing.php`) — শিরোনাম, বিবরণ, দাম, ক্যাটাগরি,
  পণ্যের অবস্থা (`new` / `like_new` / `good` / `fair`), ছবি আপলোড
  (শুধু JPG/PNG/WebP, সর্বোচ্চ 2 MB, MIME + `getimagesize()` যাচাই,
  random নামে সংরক্ষণ); নতুন লিস্টিং `pending` হয় — অ্যাডমিন অনুমোদনের
  পরেই সবার কাছে দেখা যায়
- এডিট (`student/edit_listing.php`) — শুধু নিজের লিস্টিং; এডিট করলে আবার
  `pending` হয়; ছবি বদলালে পুরনো ফাইল মুছে যায়
- ডিলিট (`student/delete_listing.php`) — শুধু POST + CSRF, শুধু নিজেরটা,
  ছবির ফাইলসহ মুছে যায়
- স্ট্যাটাস (`student/status_listing.php`) — সেলার নিজের অনুমোদিত লিস্টিংয়ের
  অবস্থা বদলাতে পারে: available / reserved / sold

### ছাত্রদের ড্যাশবোর্ড ও অন্যান্য (Phase 3)
- নিজের ড্যাশবোর্ড (`student/dashboard.php`) — নিজের লিস্টিংগুলো স্ট্যাটাসসহ
  (available/reserved/sold + pending/approved/rejected, বাতিলের কারণসহ)
- ফেভারিট (`student/favourites.php` + `favourite_toggle.php`) — পছন্দের
  বিজ্ঞাপন সংরক্ষণ (একজন একটি বিজ্ঞাপন একবারই পছন্দ করতে পারবে)
- সম্প্রতি দেখা (`student/recently_viewed.php`) — আবার দেখলে সময় আপডেট হয়,
  ইতিহাস মুছে ফেলা যায়
- মেসেজ/ইনবক্স (`student/messages.php`) — বিজ্ঞাপন-ভিত্তিক ক্রেতা-বিক্রেতার
  বার্তা, থ্রেড, উত্তর, পঠিত/অপঠিত চিহ্ন, ন্যাভবারে অপঠিত ব্যাজ

### অ্যাডমিন (Phase 3)
- ড্যাশবোর্ড (`admin/dashboard.php`) — পরিসংখ্যান (ব্যবহারকারী, বিজ্ঞাপন,
  pending, খোলা রিপোর্ট), অনুমোদনের অপেক্ষায় থাকা বিজ্ঞাপন, খোলা রিপোর্ট,
  সম্প্রতি বাতিল হওয়া বিজ্ঞাপন
- মডারেশন (`admin/moderate.php`, শুধু POST + CSRF) — pending বিজ্ঞাপন
  approve/reject (বাতিলে কারণ লেখা বাধ্যতামূলক, সেলার নিজের ড্যাশবোর্ডে
  কারণ দেখতে পায়), রিপোর্ট resolve/dismiss
- রিপোর্ট (`listing.php` থেকে) — একজন একটি বিজ্ঞাপনে একটি খোলা রিপোর্টই
  করতে পারবে; নিজের বিজ্ঞাপন রিপোর্ট করা যাবে না

## ফোল্ডার কাঠামো

```
campus_marketplace/
├── admin/
│   ├── dashboard.php       # অ্যাডমিন ড্যাশবোর্ড (পরিসংখ্যান, pending, রিপোর্ট)
│   └── moderate.php        # মডারেশন অ্যাকশন (শুধু POST + CSRF)
├── assets/
│   ├── css/style.css       # navy-blue/white থিম, responsive
│   └── js/script.js        # পাসওয়ার্ড দেখান/লুকান ইত্যাদি
├── config/
│   ├── config.php          # অ্যাপ কনফিগ (.env থেকে ক্রেডেনশিয়াল নেয়)
│   └── database.php        # PDO ডেটাবেস কানেকশন
├── database/
│   ├── schema.sql          # ৭টি টেবিলের সম্পূর্ণ SQL + নমুনা ক্যাটাগরি
│   ├── check_schema.php    # আসল Phase 1 স্কিমার সাথে মেলানো (নিচে দেখুন)
│   └── migrations/
│       ├── 002_add_item_condition_to_listings.sql  # পুরোনো DB-র জন্য (idempotent)
│       └── 003_add_moderation_note_to_listings.sql # পুরোনো DB-র জন্য (idempotent)
├── includes/
│   ├── auth.php            # সেশন, লগইন/লগআউট, require_login/require_role
│   ├── functions.php       # হেল্পার (এস্কেপ, ফ্ল্যাশ, CSRF, ফরম্যাট)
│   ├── header.php          # কমন হেডার
│   ├── navbar.php          # ন্যাভবার (লগইন/ড্যাশবোর্ড/লগআউট)
│   ├── footer.php          # কমন ফুটার
│   ├── listing_card.php    # শেয়ার্ড প্রোডাক্ট কার্ড
│   └── upload.php          # নিরাপদ ছবি আপলোড হেল্পার
├── student/
│   ├── dashboard.php       # নিজের লিস্টিংসহ ছাত্র ড্যাশবোর্ড
│   ├── create_listing.php  # লিস্টিং তৈরি + ছবি আপলোড
│   ├── edit_listing.php    # নিজের লিস্টিং এডিট
│   ├── delete_listing.php  # নিজের লিস্টিং ডিলিট (POST + CSRF)
│   ├── status_listing.php  # স্ট্যাটাস বদলানো (available/reserved/sold)
│   ├── favourites.php      # পছন্দের তালিকা
│   ├── recently_viewed.php # সম্প্রতি দেখা তালিকা
│   └── messages.php        # মেসেজ/ইনবক্স (থ্রেড, উত্তর, পঠিত চিহ্ন)
├── uploads/                # আপলোড করা ছবি (গিটে যাবে না; .htaccess দিয়ে PHP বন্ধ)
├── .env.example            # পরিবেশ ভেরিয়েবলের নমুনা
├── .gitignore
├── favourite_toggle.php    # ফেভারিট টগল (শুধু POST + CSRF, GET-এ 405)
├── index.php               # হোমপেজ
├── listing.php             # প্রোডাক্ট ডিটেইলস (+ Contact Seller + রিপোর্ট)
├── listings.php            # ব্রাউজিং (সার্চ/ফিল্টার/সর্ট/পেজিনেশন)
├── login.php               # লগইন
├── logout.php              # লগআউট (শুধু POST + CSRF, GET-এ 405)
├── register.php            # রেজিস্ট্রেশন
└── test_db.php             # ডেটাবেস কানেকশন টেস্ট (শুধু APP_ENV=local-এ চলে)
```

## ডেটাবেসের ৭টি টেবিল

| টেবিল | উদ্দেশ্য |
|---|---|
| `users` | সদস্য — ছাত্র (`student`) ও অ্যাডমিন (`admin`); পাসওয়ার্ড হ্যাশ করে সংরক্ষণ |
| `categories` | পণ্যের ক্যাটাগরি (Electronics, Books, Fashion, Furniture, Sports, Others) |
| `listings` | বিক্রির বিজ্ঞাপন; `status` (available/reserved/sold), `moderation_status` (pending/approved/rejected), `item_condition` (new/like_new/good/fair), `moderation_note` |
| `favourites` | পছন্দের বিজ্ঞাপন সংরক্ষণ — একজন ব্যবহারকারী একটি বিজ্ঞাপন একবারই পছন্দ করতে পারবে (UNIQUE জোড়া) |
| `reports` | বিজ্ঞাপনের বিরুদ্ধে অভিযোগ (ভুয়া বিজ্ঞাপন, প্রতারণা ইত্যাদি); অ্যাডমিন পর্যালোচনা করে |
| `recently_viewed` | সম্প্রতি দেখা বিজ্ঞাপন — আবার দেখলে `viewed_at` আপডেট হয় |
| `messages` | বিজ্ঞাপন-ভিত্তিক ক্রেতা-বিক্রেতার বার্তা (পঠিত/অপঠিত চিহ্নসহ) |

> **নোট:** শেয়ার করা চ্যাটে শুধু `users`, `categories`, `listings` টেবিলের নাম
> ছিল। বাকি ৪টি (`favourites`, `reports`, `recently_viewed`, `messages`)
> এই প্রজেক্টের প্রয়োজনে যুক্তিসম্মতভাবে বানানো হয়েছে। ব্যবহারকারীর আসল
> Phase 1 স্কিমা পেলে মিলিয়ে নিতে হবে (বিশেষ করে `users` কলামের নাম:
> `name` vs `full_name`, `password` vs `password_hash`)।

## XAMPP-এ চালানোর ধাপ (উইন্ডোজ)

> **যাচাই করা হয়েছে (২০২৬-১২-০৪):** উইন্ডোজ XAMPP নেই এমন Linux VM-এ
> XAMPP-এর সমতুল্য পরিবেশ বানিয়ে পরীক্ষা করা হয়েছে — Apache 2.4.58 +
> PHP 8.3 (mod_php) + MariaDB 10.11, ডকুমেন্ট রুট
> `/var/www/html/campus_marketplace/` (XAMPP-এর `htdocs`-এর মতো),
> `BASE_URL=/campus_marketplace`। নিচের ধাপগুলো একটা একটা করে
> অনুসরণ করে ফুল এন্ড-টু-এন্ড ফ্লো চালানো হয়েছে — **৩৪/৩৪ পাস**
> (রেজিস্টার → লগইন → লিস্টিং তৈরি → অ্যাডমিন approve → হোমপেজ →
> সার্চ/ফিল্টার → ফেভারিট → মেসেজ → রিপোর্ট → sold)।
> উইন্ডোজ XAMPP-এ সরাসরি চালানো এখনো হয়নি — সেখানে ধাপগুলো একই,
> শুধু নিচের "লিনাক্সে 1698" নোটটি প্রযোজ্য নয়।

### ১. XAMPP চালু করুন
1. XAMPP Control Panel খুলুন।
2. **Apache** ও **MySQL** — দুটোই **Start** করুন।

### ২. প্রজেক্ট ফোল্ডার বসান
প্রজেক্ট ফোল্ডারটি `htdocs`-এ রাখুন, যেমন:
```
C:\xampp\htdocs\campus_marketplace\
```

### ৩. ডেটাবেস তৈরি ও স্কিমা ইমপোর্ট (নতুন ইনস্টল)
1. ব্রাউজারে যান: http://localhost/phpmyadmin
2. **Import** ট্যাবে গিয়ে `database/schema.sql` ফাইলটি নির্বাচন করে **Go** চাপুন।
   (schema.sql নিজেই `campus_marketplace` ডেটাবেস তৈরি করে নেবে, তাই আলাদা করে
   ডেটাবেস বানাতে হবে না। নতুন ইনস্টলে শুধু schema.sql-ই যথেষ্ট — এতে
   `item_condition` ও `moderation_note` কলাম দুটোও আছে।)
3. সফল হলে ৭টি টেবিল ও ৬টি নমুনা ক্যাটাগরি তৈরি হবে।

**পুরোনো ডেটাবেস আপগ্রেড করতে হলে** (Phase 1/2 সময়ের ডেটাবেস, যেখানে
schema.sql-এর পুরনো সংস্করণ চালানো হয়েছিল) — phpMyAdmin-এর SQL ট্যাবে
অথবা কমান্ড লাইনে মাইগ্রেশন দুটো চালান (দুবার চালালেও নিরাপদ):
```bash
mysql -u root campus_marketplace < database/migrations/002_add_item_condition_to_listings.sql
mysql -u root campus_marketplace < database/migrations/003_add_moderation_note_to_listings.sql
```

### ৪. (ঐচ্ছিক) `.env` সেট করুন
ডিফল্টভাবে `config/config.php` XAMPP-এর মানই ব্যবহার করে
(`localhost`, `root`, খালি পাসওয়ার্ড, `BASE_URL=/campus_marketplace`),
তাই লোকালে `.env` না বানালেও চলবে। পাসওয়ার্ড আলাদা হলে:
```bash
cp .env.example .env
```
তারপর `.env` ফাইলে নিজের `DB_USER` / `DB_PASS` বসান। ফোল্ডারের নাম
`campus_marketplace` ছাড়া অন্য কিছু হলে `.env`-এ `BASE_URL` বদলে নিন।

> **লিনাক্সে "Access denied (1698)" এলে:** উইন্ডোজ XAMPP-এ `root` /
> খালি পাসওয়ার্ড সরাসরি চলে, কিন্তু লিনাক্স MariaDB-তে Apache
> (`www-data` ইউজার) চালালে `root@localhost` সকেট-অথেনটিকেশন
> ব্যর্থ হয় — `SQLSTATE[HY000] [1698] Access denied for user
> 'root'@'localhost'`। এটা কোডের বাগ নয়, ডেটাবেস ইউজারের
> সমস্যা। সমাধান: ডেডিকেটেড ইউজার বানান (MySQL-এ, রুট হিসেবে):
> ```sql
> CREATE USER 'campus_user'@'localhost' IDENTIFIED BY 'একটি-শক্ত-পাসওয়ার্ড';
> GRANT ALL PRIVILEGES ON campus_marketplace.* TO 'campus_user'@'localhost';
> FLUSH PRIVILEGES;
> ```
> তারপর `.env`-এ `DB_USER=campus_user` ও `DB_PASS=একটি-শক্ত-পাসওয়ার্ড`
> বসান। এই VM-এ Apache দিয়ে যাচাই করার সময় ঠিক এভাবেই করা
> হয়েছে, তারপর `test_db.php` ৭/৭ টেবিল দেখিয়েছে।

### ৫. কানেকশন পরীক্ষা করুন
ব্রাউজারে যান:
```
http://localhost/campus_marketplace/test_db.php
```
সব টেবিলের পাশে সবুজ ✓ দেখালে ডেটাবেস প্রস্তুত।
> কাজ শেষ হলে `test_db.php` মুছে ফেলুন — প্রোডাকশনে (`APP_ENV=production`)
> এটি 404 দেখায়, তবু ডেপ্লয়ের আগে মুছে ফেলাই নিরাপদ।

### ৬. সাইট খুলুন
```
http://localhost/campus_marketplace/register.php   # রেজিস্ট্রেশন
http://localhost/campus_marketplace/login.php      # লগইন
http://localhost/campus_marketplace/               # হোমপেজ
```

### লোকালে PHP বিল্ট-ইন সার্ভার দিয়ে চালানো (এই VM-এ যেভাবে পরীক্ষা হয়েছে)
```bash
php -S 127.0.0.1:8765 -t /path/to/parent/of/campus_marketplace
# তারপর: http://127.0.0.1:8765/campus_marketplace/
```
ডকুমেন্ট রুট প্রজেক্টের **প্যারেন্ট** ফোল্ডার হতে হবে, কারণ `BASE_URL`
`/campus_marketplace` — সরাসরি প্রজেক্ট ফোল্ডারকে রুট করলে রিডাইরেক্ট
ভুল পথে যাবে।

## প্রথম অ্যাডমিন বানানোর ধাপ

1. প্রথমে সাধারণভাবে রেজিস্টার করুন (`register.php` দিয়ে)।
2. phpMyAdmin-এ গিয়ে `campus_marketplace` ডেটাবেসের `users` টেবিল খুলুন।
3. আপনার অ্যাকাউন্টের `role` কলামটি `student` থেকে **`admin`** করে দিন।
4. অথবা SQL ট্যাবে এই কোয়েরি চালান (নিজের ইমেইল বসিয়ে):
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'আপনার-ইমেইল@example.com';
   ```

## আসল Phase 1 স্কিমার সাথে মেলানো

ব্যবহারকারীর আসল Phase 1 ডেটাবেসের (যেখানে শুধু `users`,
`categories`, `listings` টেবিলের নাম জানা ছিল) সাথে এই প্রজেক্টের
স্কিমা মেলাতে `database/check_schema.php` স্ক্রিপ্টটি বানানো হয়েছে।
এটি কিছু বদলায় না — শুধু রিপোর্ট দেয়।

```bash
php database/check_schema.php
# অথবা ব্রাউজারে (শুধু APP_ENV=local-এ চলে):
# http://localhost/campus_marketplace/database/check_schema.php
```

এটি প্রতিটা টেবিল/কলাম যাচাই করে বলে দেয়:
- **মিলছে ✓** — টাইপ ও NULL/NOT NULL একদম মিলছে
- **নেই ✗** — টেবিল/কলাম নেই (schema.sql চালালে তৈরি হবে)
- **আলাদা ⚠️** — টাইপ বা NULL/NOT NULL আলাদা
- **বিকল্প নাম 💡** — যেমন `users.full_name` (কোড চায় `name`),
  `users.password_hash` (কোড চায় `password`),
  `listings.condition` (কোড চায় `item_condition`),
  `listings.image_url` (কোড চায় `image`) — তখন কলামের নাম বদলাতে
  হবে, নয়তো কোডে সেই নাম ব্যবহার করতে হবে
- **অতিরিক্ত** — প্রজেক্টের কোড ব্যবহার করে না এমন টেবিল/কলাম

যাচাই করা হয়েছে: এই প্রজেক্টের ফ্রেশ ডেটাবেসে **৪৪/৪৪ মিলছে**;
আসল Phase 1-এর মতো করে বানানো একটি পরীক্ষামূলক ডেটাবেসে
(`full_name`, `password_hash`, `condition`, `image_url` সহ)
স্ক্রিপ্টটি ৪টি বিকল্প নাম, ৪টি নেই-টেবিল ও `users.email`-এ
UNIQUE না-থাকা ঠিকভাবে ধরিয়ে দিয়েছে।

## টেস্ট চেকলিস্ট

### Apache (XAMPP-সমতুল্য) এন্ড-টু-এন্ড ফ্লো (২০২৬-১২-০৪, ৩৪/৩৪ পাস)
1. ফ্রেশ ডেটাবেস `schema.sql` থেকে তৈরি → ৭ টেবিল, `item_condition` +
   `moderation_note` আছে; মাইগ্রেশন 002/003 দুবার চালালেও নিরাপদ
2. `test_db.php` → ৭/৭ টেবিল ✓; হোমপেজ ও ব্রাউজিং পেজ ২০০
3. রেজিস্টার → লগইন পেজে redirect (ইচ্ছাকৃত); লগইন → নিজের ড্যাশবোর্ডে redirect
4. ডুপ্লিকেট ইমেইলে রেজিস্ট্রেশন ব্লক; ভুল পাসওয়ার্ডে লগইন ব্যর্থ
5. সেলার লিস্টিং তৈরি → ডেটাবেসে `pending`; হোমপেজে দেখা যায় না
6. অ্যাডমিন ড্যাশবোর্ডে pending দেখা যায় → approve → হোমপেজে দেখা যায়
7. সার্চ / ক্যাটাগরি ফিল্টার / প্রাইস ফিল্টার / সর্ট — সব কাজ করে
8. ক্রেতা: ডিটেইলসে সেলারের নাম, ফেভারিট টগল, ফেভারিট তালিকা,
   recently viewed, Contact Seller → সেলারের ইনবক্সে বার্তা
9. রিপোর্ট: ক্রেতা রিপোর্ট করে → অ্যাডমিন দেখে → reject (কারণসহ) →
   সেলারের ড্যাশবোর্ডে বাতিলের কারণ দেখা যায়
10. সেলার স্ট্যাটাস sold করে → ডেটাবেসে `sold`
11. ছবি আপলোড: আসল PNG আপলোড হয় (random নামে); PHP-ছদ্মবেশী ফাইল বাতিল
12. নেগেটিভ: ছাত্র অ্যাডমিন ড্যাশবোর্ডে ঢুকতে পারে না; GET logout → 405;
    ভুল CSRF টোকেনে এডিট ব্লক; অন্যের লিস্টিং এডিট ব্লক; ভুল id-তে redirect

### Phase 2 চেকলিস্ট (আগের ধাপে যাচাই করা)
রেজিস্ট্রেশন সফল; ডুপ্লিকেট ইমেইল ব্লক; ভুল ইমেইল এরর; ডেটাবেসে
`$2y$10$` হ্যাশ (প্লেইন টেক্সট নেই); ভুল পাসওয়ার্ডে লগইন ব্যর্থ;
ছাত্র/অ্যাডমিন redirect; লগআউটে সেশন destroy; GET logout-এ 405;
CSRF ছাড়া ফর্ম ব্লক; ছাত্র অ্যাডমিন ড্যাশবোর্ডে ঢুকতে পারে না;
লগইনে session ID regenerate হয়। (মোবাইল রেসপন্সিভ শুধু কোড দিয়ে
যাচাই — viewport meta, Bootstrap 5, navbar-toggler, মিডিয়া কোয়েরি আছে;
আসল মোবাইল ডিভাইসে রেন্ডার করে দেখা হয়নি।)

## Git

GitHub রিপো: https://github.com/rusad206/campus_marketplace
(ব্রাঞ্চ `main`; কাজ ছোট ছোট ধাপে কমিট করে push করা হয়েছে।)

```bash
# ক্লোন:
git clone https://github.com/rusad206/campus_marketplace.git
cd campus_marketplace

# পরিবর্তনের পর:
git add -A
git commit -m "বর্ণনা"
git push
```

## Phase পরিকল্পনা

- **Phase 1 ✅:** প্রজেক্ট সেটআপ, ডেটাবেস স্কিমা (৭ টেবিল), PDO কনফিগ, হেল্পার, কানেকশন টেস্ট
- **Phase 2 ✅:** রেজিস্ট্রেশন ও লগইন সিস্টেম (auth, CSRF, রোল-ভিত্তিক redirect)
- **Phase 3 ✅:** হোমপেজ ও ব্রাউজিং; লিস্টিং তৈরি/এডিট/ডিলিট + ছবি আপলোড;
  অ্যাডমিন মডারেশন (approve/reject + কারণ); রিপোর্ট পর্যালোচনা;
  সেলারের স্ট্যাটাস বদলানো; ফেভারিট তালিকা; recently viewed; মেসেজ/ইনবক্স
- **চূড়ান্ত যাচাই ✅:** README গোছানো, সিকিউরিটি রিভিউ, ফুল এন্ড-টু-এন্ড টেস্ট (`php -S`-এ ৫৩/৫৩; Apache/XAMPP-সমতুল্য পরিবেশে ৩৪/৩৪)

## নিরাপত্তা নোট

- পাসওয়ার্ড কখনো প্লেইন টেক্সটে সংরক্ষণ করা হয় না — `password_hash()` /
  `password_verify()` ব্যবহার করা হয়।
- সব ডেটাবেস কোয়েরি prepared statement দিয়ে চলে (PDO, emulated prepares
  বন্ধ); সর্ট/ফিল্টার মান হোয়াইটলিস্ট দিয়ে যাচাই করা হয়।
- সব ফর্মে CSRF টোকেন; সব আউটপুটে `e()` এস্কেপ।
- মালিকানা দুই স্তরে যাচাই: কোডে `seller_id` চেক + SQL-এর WHERE-এ
  `seller_id` শর্ত — অন্যের লিস্টিং এডিট/ডিলিট/স্ট্যাটাস বদলানো যায় না।
- GET রিকোয়েস্টে কোনো state বদলায় না (লগআউট, ফেভারিট টগল, মডারেশন,
  ডিলিট, স্ট্যাটাস — সব শুধু POST + CSRF)।
- ছবি আপলোড: extension + MIME (finfo) + `getimagesize()` — তিনটিই যাচাই,
  random নাম, `uploads/.htaccess` দিয়ে PHP execution বন্ধ।
- সেশন: HttpOnly, SameSite=Lax, HTTPS-এ Secure, লগইনে ID regenerate।
- `.env` ফাইল ও `uploads/` ফোল্ডার গিটে কমিট হয় না (`.gitignore` দেখুন)।
- `test_db.php` শুধু `APP_ENV=local`-এ চলে; কাজ শেষ হলে মুছে ফেলুন।

## বাকি / জানা সীমাবদ্ধতা

- ব্যবহারকারীর আসল Phase 1 ফাইল/স্কিমা এখনো পাওয়া যায়নি — এই প্রজেক্টের
  স্কিমা নতুন করে বানানো হয়েছে; আসল স্কিমা পেলে মেলাতে হবে।
  মেলানোর জন্য `database/check_schema.php` ব্যবহার করুন (উপরে দেখুন)।
- উইন্ডোজ XAMPP-এ সরাসরি চালানো এখনো হয়নি — তবে Linux-এ Apache 2.4.58 +
  PHP 8.3 + MariaDB 10.11 দিয়ে XAMPP-সমতুল্য পরিবেশে ৩৪/৩৪ পাস করেছে।
- মোবাইল রেসপন্সিভ শুধু কোড দিয়ে যাচাই করা হয়েছে, আসল ফোনে দেখা হয়নি।
- Bootstrap 5 CDN থেকে লোড হয় — ইন্টারনেট ছাড়া স্টাইল ভাঙবে।
- লিনাক্স Apache-তে `root` ডেটাবেস ইউজার সকেট-অথেনটিকেশনে (1698)
  ব্যর্থ হয় — ডেডিকেটেড ইউজার লাগে (উপরে ধাপ ৪ দেখুন); উইন্ডোজ
  XAMPP-এ `root`/খালি পাসওয়ার্ড এমনিতেই চলে।
