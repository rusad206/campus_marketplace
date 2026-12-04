/**
 * Campus Marketplace — ছোট ফ্রন্টএন্ড কাজ (Phase 2)
 *  - পাসওয়ার্ড দেখানো/লুকানো (show/hide password)
 *  - Bootstrap ফর্ম ভ্যালিডেশন (was-validated)
 *  - রেজিস্টার ফর্মে পাসওয়ার্ড মিল যাচাই (client-side)
 */
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // --- পাসওয়ার্ড দেখানো/লুকানো ---
    document.querySelectorAll('.toggle-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.dataset.target);
            if (!target) return;
            var show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            btn.textContent = show ? '🙈' : '👁️';
            btn.setAttribute('aria-label', show ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখুন');
            target.focus();
        });
    });

    // --- Bootstrap client-side validation ---
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            // রেজিস্টার ফর্মে দুটি পাসওয়ার্ড মিলছে কি না
            var pw = form.querySelector('#password');
            var pw2 = form.querySelector('#password_confirm');
            if (pw && pw2 && pw.value !== '' && pw2.value !== '' && pw.value !== pw2.value) {
                pw2.setCustomValidity('দুটি পাসওয়ার্ড মিলছে না।');
            } else if (pw2) {
                pw2.setCustomValidity('');
            }

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });

        // টাইপ করলে কাস্টম এরর মুছে যাবে
        var pw2 = form.querySelector('#password_confirm');
        if (pw2) {
            pw2.addEventListener('input', function () {
                pw2.setCustomValidity('');
            });
        }
    });

    // --- সফলতার অ্যালার্ট কিছুক্ষণ পর নিজে থেকে বন্ধ ---
    document.querySelectorAll('.alert-success').forEach(function (alertEl) {
        setTimeout(function () {
            var alert = bootstrap.Alert.getOrCreateInstance(alertEl);
            if (alert) alert.close();
        }, 6000);
    });
});
