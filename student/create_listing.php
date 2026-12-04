<?php
/**
 * Campus Marketplace — নতুন বিজ্ঞাপন তৈরি (Phase 3)
 *
 * শুধু লগইন করা student ঢুকতে পারবে (require_role)।
 * ফিল্ড: শিরোনাম, বিবরণ, দাম, ক্যাটাগরি (ডেটাবেস থেকে),
 * পণ্যের অবস্থা, ছবি (ঐচ্ছিক, সর্বোচ্চ 2 MB)।
 *
 * নতুন বিজ্ঞাপন moderation_status = 'pending' হয় — অ্যাডমিন
 * অনুমোদন না করা পর্যন্ত সাধারণ দর্শক দেখতে পাবে না।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

require_role('student');

$user = current_user();

// -----------------------------------------------------------------
// ক্যাটাগরি তালিকা (ফর্মের select-এর জন্য)
// -----------------------------------------------------------------
try {
    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
} catch (PDOException $e) {
    error_log('Create listing categories failed: ' . $e->getMessage());
    $categories = [];
}

$errors = [];
$old = [
    'title'          => '',
    'description'    => '',
    'price'          => '',
    'category_id'    => '',
    'item_condition' => 'good',
];

// -----------------------------------------------------------------
// POST: বিজ্ঞাপন জমা
// -----------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
        redirect(BASE_URL . '/student/create_listing.php');
    }

    $old['title']          = clean_input($_POST['title'] ?? '');
    $old['description']    = clean_input($_POST['description'] ?? '');
    $old['price']          = clean_input($_POST['price'] ?? '');
    $old['category_id']    = clean_input($_POST['category_id'] ?? '');
    $old['item_condition'] = clean_input($_POST['item_condition'] ?? 'good');

    // --- যাচাই ---
    if ($old['title'] === '' || mb_strlen($old['title']) > 200) {
        $errors['title'] = 'শিরোনাম ১ থেকে ২০০ অক্ষরের মধ্যে লিখুন।';
    }
    if ($old['description'] === '' || mb_strlen($old['description']) > 5000) {
        $errors['description'] = 'বিবরণ ১ থেকে ৫০০০ অক্ষরের মধ্যে লিখুন।';
    }
    if (!is_numeric($old['price']) || (float) $old['price'] < 0 || (float) $old['price'] > 99999999.99) {
        $errors['price'] = 'সঠিক দাম দিন (০ থেকে ৯৯,৯৯৯,৯৯৯.৯৯)।';
    }
    $categoryIds = array_column($categories, 'id');
    if (!in_array((int) $old['category_id'], array_map('intval', $categoryIds), true)) {
        $errors['category_id'] = 'সঠিক ক্যাটাগরি বেছে নিন।';
    }
    if (!array_key_exists($old['item_condition'], condition_labels())) {
        $errors['item_condition'] = 'সঠিক অবস্থা বেছে নিন।';
    }

    // --- ছবি (ঐচ্ছিক, কিন্তু দিলে নিরাপদ যাচাই বাধ্যতামূলক) ---
    $imageFilename = null;
    if (empty($errors)) {
        $upload = upload_listing_image($_FILES['image'] ?? []);
        if ($upload['error'] !== null) {
            $errors['image'] = $upload['error'];
        } else {
            $imageFilename = $upload['filename'];
        }
    }

    // --- সংরক্ষণ ---
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO listings ' .
                '(title, description, price, category_id, seller_id, image, item_condition, status, moderation_status) ' .
                "VALUES (?, ?, ?, ?, ?, ?, ?, 'available', 'pending')"
            );
            $stmt->execute([
                $old['title'],
                $old['description'],
                (float) $old['price'],
                (int) $old['category_id'],
                (int) $user['id'],
                $imageFilename,
                $old['item_condition'],
            ]);

            $listingId = (int) $pdo->lastInsertId();
            set_flash('success', 'আপনার বিজ্ঞাপনটি জমা হয়েছে — অ্যাডমিন অনুমোদনের পর সবাই দেখতে পাবে।');
            redirect(BASE_URL . '/listing.php?id=' . $listingId);
        } catch (PDOException $e) {
            error_log('Create listing failed: ' . $e->getMessage());
            // ছবি আপলোড হয়ে গেলেও ডেটাবেসে বসেনি — ফাইল মুছে ফেলি
            delete_listing_image($imageFilename);
            $errors['general'] = 'দুঃখিত, বিজ্ঞাপনটি জমা দেওয়া যায়নি। পরে আবার চেষ্টা করুন।';
        }
    }
}

$pageTitle = 'নতুন বিজ্ঞাপন দিন';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <h1 class="h3 mb-1">নতুন বিজ্ঞাপন দিন</h1>
        <p class="text-muted">জমা দেওয়ার পর অ্যাডমিন অনুমোদন করলে আপনার বিজ্ঞাপনটি সবাই দেখতে পাবে।</p>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form action="<?= e(BASE_URL) ?>/student/create_listing.php" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="title">শিরোনাম *</label>
                        <input type="text" id="title" name="title" maxlength="200" required
                               class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['title']) ?>" placeholder="যেমন: iPhone 12 — ভালো অবস্থায়">
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?= e($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">বিবরণ *</label>
                        <textarea id="description" name="description" rows="5" maxlength="5000" required
                                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                  placeholder="পণ্যের অবস্থা, কেনার সময়, কোনো সমস্যা থাকলে লিখুন…"><?= e($old['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <div class="invalid-feedback"><?= e($errors['description']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="price">দাম (৳) *</label>
                            <input type="number" id="price" name="price" min="0" max="99999999.99" step="0.01" required
                                   class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($old['price']) ?>" placeholder="0.00">
                            <?php if (isset($errors['price'])): ?>
                                <div class="invalid-feedback"><?= e($errors['price']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="category_id">ক্যাটাগরি *</label>
                            <select id="category_id" name="category_id" required
                                    class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>">
                                <option value="">— বেছে নিন —</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>"
                                        <?= (int) $old['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                                        <?= e($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category_id'])): ?>
                                <div class="invalid-feedback"><?= e($errors['category_id']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="item_condition">পণ্যের অবস্থা *</label>
                            <select id="item_condition" name="item_condition" required
                                    class="form-select <?= isset($errors['item_condition']) ? 'is-invalid' : '' ?>">
                                <?php foreach (condition_labels() as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $old['item_condition'] === $value ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['item_condition'])): ?>
                                <div class="invalid-feedback"><?= e($errors['item_condition']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="image">ছবি (ঐচ্ছিক)</label>
                            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp"
                                   class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>">
                            <div class="form-text">শুধু JPG, PNG বা WebP — সর্বোচ্চ 2 MB।</div>
                            <?php if (isset($errors['image'])): ?>
                                <div class="invalid-feedback"><?= e($errors['image']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-navy">বিজ্ঞাপন জমা দিন</button>
                        <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-outline-secondary">বাতিল</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
