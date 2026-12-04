<?php
/**
 * Campus Marketplace — কমন ফুটার (Phase 2)
 * header.php-তে খোলা <main> এখানে বন্ধ হয়।
 */
declare(strict_types=1);
?>
</main>

<footer class="footer-navy text-white mt-5">
    <div class="container py-4">
        <div class="row align-items-center">
            <div class="col-md-6">
                <strong>🎓 <?= e(APP_NAME) ?></strong>
                <p class="mb-0 small text-white-50">ক্যাম্পাসের ভেতরেই নিরাপদে কেনাবেচা — বই, ইলেকট্রনিক্স, ফ্যাশন ও আরও অনেক কিছু।</p>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <a class="text-white-50 small me-3" href="<?= e(BASE_URL) ?>/index.php">Home</a>
                <a class="text-white-50 small me-3" href="<?= e(BASE_URL) ?>/index.php#categories">Categories</a>
                <a class="text-white-50 small" href="<?= e(BASE_URL) ?>/login.php">Login</a>
                <p class="mb-0 small text-white-50 mt-2">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — Phase 2</p>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/script.js"></script>
</body>
</html>
