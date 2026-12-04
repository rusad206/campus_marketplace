<?php
/**
 * Campus Marketplace — নিজের বিজ্ঞাপন এডিট (Phase 3)
 *
 * শুধু লগইন করা student, শুধু নিজের বিজ্ঞাপন, শুধু
 * available / reserved অবস্থায় এডিট করা যাবে।
 * বিক্রি হয়ে গেলে (sold) আর এডিট করা যাবে না।
 * এডিট করলে বিজ্ঞাপনটি আবার moderation_status = 'pending' হয় —
 * অ্যাডমিনকে আবার অনুমোদন করতে হবে।
 * নতুন ছবি দিলে পুরনো ছবির ফাইল মুছে ফেলা হয়।
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

require_role('student');

$user = current_user();
$listingId = (int) (filter_input(INPUT_GET, 'id') ?? 0);

if ($listingId < 1) {
    set_flash('error', 'এমন কোনো বিজ্ঞাপন নেই।');
    redirect(BASE_URL . '/student/dashboard.php');
}

// -----------------------------------------------------------------
// বিজ্ঞাপন পড়া + মালিকানা যাচাই
// -----------------------------------------------------------------
try {
    $stmt = $pdo->prepare('SELECT * FROM listings WHERE id = ? LIMIT 1');
    $stmt->execute([$listingId]);
    $listing = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Edit listing load failed: ' . $e->getMessage());
    $listing = false;
}

if ($listing === false) {
    set_flash('error', 'এই বিজ্ঞাপনটি পাওয়া যায়নি।');
    redirect(BASE_URL . '/student/dashboard.php');
}

if ((int) $listing['seller_id'] !== (int) $user['id']) {
    set_flash('error', 'এই বিজ্ঞাপনটি আপনার নয় — এডিট করা যাবে না।');
    redirect(BASE_URL . '/student/dashboard.php');
}

if ($listing['status'] === 'sold') {
    set_flash('error', 'বিক্রি হয়ে যাওয়া বিজ্ঞাপন আর এডিট করা যাবে না।');
    redirect(BASE_URL . '/student/dashboard.php');
}

try {
    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
} catch (PDOException $e) {
    error_log('Edit listing categories failed: ' . $e->getMessage());
    $categories = [];
}

$errors = [];
$old = [
    'title'          => $listing['title'],
    'description'    => $listing['description'],
    'price'          => (string) $listing['price'],
    'category_id'    => (string) $listing['category_id'],
    'item_condition' => $listing['item_condition'] ?? 'good',
    'remove_image'   => false,
];

// -----------------------------------------------------------------
// POST: এডিট জমা
// -----------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'নিরাপত্তা টোকেন মেলেনি। আবার চেষ্টা করুন।');
        redirect(BASE_URL . '/student/edit_listing.php?id=' . $listingId);
    }

    $old['title']          = clean_input($_POST['title'] ?? '');
    $old['description']    = clean_input($_POST['description'] ?? '');
    $old['price']          = clean_input($_POST['price'] ?? '');
    $old['category_id']    = clean_input($_POST['category_id'] ?? '');
    $old['item_condition'] = clean_input($_POST['item_condition'] ?? 'good');
    $old['remove_image']   = isset($_POST['remove_image']);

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

    // নতুন ছবি দিলে আগে যাচাই + আপলোড; পুরনো ছবি মুছব ডেটাবেস আপডেটের পর
    $newImage = null;
    if (empty($errors)) {
        $upload = upload_listing_image($_FILES['image'] ?? []);
        if ($upload['error'] !== null) {
            $errors['image'] = $upload['error'];
        } else {
            $newImage = $upload['filename'];
        }
    }

    if (empty($errors)) {
        $finalImage = $listing['image'];
        if ($newImage !== null) {
            $finalImage = $newImage;
        } elseif ($old['remove_image']) {
            $finalImage = null;
        }

        try {
            // WHERE-এ seller_id-ও আছে — মালিকানা দ্বিতীয়বার যাচাই
            $upd = $pdo->prepare(
                'UPDATE listings SET title = ?, description = ?, price = ?, ' .
                "category_id = ?, item_condition = ?, image = ?, moderation_status = 'pending' " .
                'WHERE id = ? AND seller_id = ?'
            );
            $upd->execute([
                $old['title'],
                $old['description'],
                (float) $old['price'],
                (int) $old['category_id'],
                $old['item_condition'],
                $finalImage,
                $listingId,
                (int) $user['id'],
            ]);

            if ($upd->rowCount() === 0) {
                throw new RuntimeException('Listing update affected 0 rows.');
            }

            // সফল আপডেটের পরেই পুরনো ছবি মুছি (নতুন ছবি বা remove চেক থাকলে)
            if ($finalImage !== $listing['image']) {
                delete_listing_image($listing['image']);
            }

            set_flash('success', 'বিজ্ঞাপনটি আপডেট হয়েছে — অ্যাডমিন আবার অনুমোদন করলে সবাই দেখতে পাবে।');
            redirect(BASE_URL . '/listing.php?id=' . $listingId);
        } catch (Exception $e) {
            error_log('Edit listing failed: ' . $e->getMessage());
            // নতুন ছবি আপলোড হয়ে গেলেও ডেটাবেসে বসেনি — ফাইল মুছে ফেলি
            delete_listing_image($newImage);
            $errors['general'] = 'দুঃখিত, বিজ্ঞাপনটি আপডেট করা যায়নি। পরে আবার চেষ্টা করুন।';
        }
    }
}

$pageTitle = 'বিজ্ঞাপন এডিট করুন';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <h1 class="h3 mb-1">বিজ্ঞাপন এডিট করুন</h1>
        <p class="text-muted">এডিট করলে বিজ্ঞাপনটি আবার অ্যাডমিন অনুমোদনের অপেক্ষায় যাবে।</p>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form action="<?= e(BASE_URL) ?>/student/edit_listing.php?id=<?= (int) $listingId ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="title">শিরোনাম *</label>
                        <input type="text" id="title" name="title" maxlength="200" required
                               class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['title']) ?>">
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?= e($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">বিবরণ *</label>
                        <textarea id="description" name="description" rows="5" maxlength="5000" required
                                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= e($old['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <div class="invalid-feedback"><?= e($errors['description']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="price">দাম (৳) *</label>
                            <input type="number" id="price" name="price" min="0" max="99999999.99" step="0.01" required
                                   class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($old['price']) ?>">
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
                            <label class="form-label" for="image">ছবি বদলান (ঐচ্ছিক)</label>
                            <?php if (!empty($listing['image']) && listing_image_url($listing['image']) !== ''): ?>
                                <div class="mb-2">
                                    <img src="<?= e(listing_image_url($listing['image'])) ?>" alt="বর্তমান ছবি"
                                         class="img-thumbnail" style="max-height: 120px;">
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image"
                                           <?= $old['remove_image'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="remove_image">বর্তমান ছবিটি মুছে ফেলুন</label>
                                </div>
                            <?php endif; ?>
                            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp"
                                   class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>">
                            <div class="form-text">শুধু JPG, PNG বা WebP — সর্বোচ্চ 2 MB। নতুন ছবি দিলে পুরনোটি মুছে যাবে।</div>
                            <?php if (isset($errors['image'])): ?>
                                <div class="invalid-feedback"><?= e($errors['image']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-navy">পরিবর্তন সংরক্ষণ করুন</button>
                        <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-outline-secondary">বাতিল</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
