/* Pengalih tema Terang / Gelap — pilihan disimpan PER AKUN di browser (localStorage "dp-theme:<id akun>"). */
(function () {
    'use strict';
    var root = document.documentElement;
    // Tiap akun punya pilihan tema sendiri: mengubah tema di satu akun tidak memengaruhi akun lain.
    var KEY = 'dp-theme:' + (root.getAttribute('data-dp-user') || 'tamu');
    try { localStorage.removeItem('dp-theme'); } catch (e) { /* pengaturan global lama dibersihkan */ }

    function current() {
        return root.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
    }

    function sync() {
        var gelap = current() === 'dark';
        document.querySelectorAll('[data-dp-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', gelap ? 'true' : 'false');
            btn.title = gelap ? 'Beralih ke mode terang' : 'Beralih ke mode gelap';
        });
    }

    function apply(tema) {
        root.classList.add('dp-theme-anim');
        if (tema === 'dark') root.setAttribute('data-bs-theme', 'dark');
        else root.removeAttribute('data-bs-theme');

        try { localStorage.setItem(KEY, tema); } catch (e) { /* penyimpanan dinonaktifkan */ }

        sync();
        document.dispatchEvent(new CustomEvent('dp:theme', { detail: { theme: tema } }));
        window.setTimeout(function () { root.classList.remove('dp-theme-anim'); }, 400);
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-dp-theme-toggle]');
        if (!btn) return;
        apply(current() === 'dark' ? 'light' : 'dark');
    });

    sync();
})();
