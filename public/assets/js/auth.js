/* =====================================================================
   Deliriport — animasi halaman autentikasi
   - Lenis      : smooth scroll
   - GSAP + ScrollTrigger : judul muncul per kata (ScrollTrigger), tetap terlihat setelahnya
   - Motion     : animasi masuk kartu (in-view) + hover
   Semua efek otomatis dimatikan bila pengguna memilih "reduce motion",
   dan halaman tetap tampil normal bila salah satu library gagal dimuat.
   ===================================================================== */
(function () {
    'use strict';

    var root = document.documentElement;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var hasGsap = !!(window.gsap && window.ScrollTrigger);
    var hasMotion = !!(window.Motion && window.Motion.animate);
    var hasLenis = typeof window.Lenis === 'function';

    /** Tampilkan semua elemen apa adanya (tanpa animasi). */
    function showAll() {
        root.classList.remove('js');
        document.querySelectorAll('[data-m], .lg-subtitle').forEach(function (el) {
            el.style.opacity = '';
            el.style.transform = '';
        });
    }

    if (reduce) { showAll(); return; }
    if (!hasGsap && !hasMotion) { showAll(); return; }

    // Jaring pengaman: bila ada kegagalan tak terduga, konten tetap terlihat.
    var safety = setTimeout(showAll, 4000);
    function armed() { clearTimeout(safety); }

    /* ------------------------------------------------------------------
       1. LENIS — smooth scroll (terhubung ke ticker GSAP)
       ------------------------------------------------------------------ */
    var lenis = null;
    if (hasLenis) {
        lenis = new Lenis({
            duration: 1.1,
            easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
            smoothWheel: true,
            wheelMultiplier: 0.95,
            touchMultiplier: 1.4
        });

        if (hasGsap) {
            lenis.on('scroll', ScrollTrigger.update);
            gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
            gsap.ticker.lagSmoothing(0);
        } else {
            (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(0);
        }

        // Hentikan smooth scroll saat modal Bootstrap terbuka
        document.addEventListener('show.bs.modal', function () { lenis.stop(); });
        document.addEventListener('hidden.bs.modal', function () { lenis.start(); });
    }

    /* ------------------------------------------------------------------
       2. GSAP + ScrollTrigger — judul muncul per kata
       ------------------------------------------------------------------ */
    function splitWords(el) {
        var label = el.textContent.replace(/\s+/g, ' ').trim();
        var frag = document.createDocumentFragment();

        function addWords(text, cls) {
            text.split(/\s+/).filter(Boolean).forEach(function (word) {
                var outer = document.createElement('span');
                outer.className = 'lg-w';
                outer.setAttribute('aria-hidden', 'true');
                var inner = document.createElement('span');
                inner.className = 'lg-wi' + (cls ? ' ' + cls : '');
                inner.textContent = word;
                outer.appendChild(inner);
                frag.appendChild(outer);
                frag.appendChild(document.createTextNode(' '));
            });
        }

        Array.prototype.slice.call(el.childNodes).forEach(function (node) {
            if (node.nodeType === 3) addWords(node.textContent, '');
            else if (node.nodeType === 1) addWords(node.textContent, node.className);
        });

        el.setAttribute('aria-label', label);
        el.textContent = '';
        el.appendChild(frag);
        return el.querySelectorAll('.lg-wi');
    }

    function initTitle() {
        var title = document.querySelector('[data-split-title]');
        if (!title) return;

        if (!hasGsap) { title.style.opacity = 1; return; }
        gsap.registerPlugin(ScrollTrigger);

        var words = splitWords(title);
        gsap.set(title, { opacity: 1 });
        gsap.set(words, { yPercent: 110, opacity: 0 });

        // Muncul per kata sekali saja (dipicu ScrollTrigger saat judul masuk
        // area pandang), lalu TETAP terlihat — tidak memudar saat discroll.
        var tl = gsap.timeline({ paused: true })
            .to(words, { yPercent: 0, opacity: 1, duration: .8, ease: 'power3.out', stagger: .08 });

        ScrollTrigger.create({
            trigger: title,
            start: 'top 95%',
            once: true,
            onEnter: function () { tl.play(); }
        });
    }

    /* ------------------------------------------------------------------
       3. MOTION — kartu masuk (in-view) + hover
       ------------------------------------------------------------------ */
    function initCards() {
        var cards = Array.prototype.slice.call(document.querySelectorAll('[data-m="card"]'));
        if (!cards.length) return;

        if (!hasMotion) {
            cards.forEach(function (c) { c.style.opacity = 1; });
            return;
        }

        var M = window.Motion;
        var ease = [0.22, 1, 0.36, 1];
        var isTouch = window.matchMedia && window.matchMedia('(hover: none)').matches;

        function reveal(el, delay) {
            M.animate(el, { opacity: [0, 1], y: [28, 0] }, { duration: .7, delay: delay || 0, ease: ease });
        }

        // Kartu utama (form) + kartu statistik langsung tampil berurutan saat dibuka
        var above = cards.filter(function (c) { return c.getBoundingClientRect().top < window.innerHeight; });
        above.forEach(function (c, i) { reveal(c, .15 + i * .09); });

        // Sisanya (informasi akses) muncul saat masuk area pandang
        var below = cards.filter(function (c) { return above.indexOf(c) === -1; });
        if (M.inView) {
            below.forEach(function (c) {
                M.inView(c, function () { reveal(c, 0); }, { margin: '0px 0px -12% 0px', amount: .2 });
            });
        } else {
            below.forEach(function (c) { c.style.opacity = 1; });
        }

        // Hover: hanya untuk kartu yang bukan form utama & perangkat dengan pointer
        if (isTouch) return;
        var hoverables = cards.filter(function (c) {
            return c.classList.contains('lg-role') || c.classList.contains('lg-stat');
        });
        hoverables.forEach(function (c) {
            var isStat = c.classList.contains('lg-stat');
            var enter = isStat
                ? { y: -4, backgroundColor: 'rgba(255,255,255,0.11)' }
                : { y: -4, boxShadow: '0 14px 28px -12px rgba(15,47,87,0.28)', borderColor: '#b9c8dc' };
            var leave = isStat
                ? { y: 0, backgroundColor: 'rgba(255,255,255,0.06)' }
                : { y: 0, boxShadow: '0 1px 2px rgba(15,47,87,0.04)', borderColor: '#e3e9f1' };

            if (typeof M.hover === 'function') {
                M.hover(c, function (el) {
                    M.animate(el, enter, { duration: .25, ease: 'easeOut' });
                    return function () { M.animate(el, leave, { duration: .3, ease: 'easeOut' }); };
                });
            } else {
                c.addEventListener('mouseenter', function () { M.animate(c, enter, { duration: .25 }); });
                c.addEventListener('mouseleave', function () { M.animate(c, leave, { duration: .3 }); });
            }
        });
    }

    function start() {
        armed();
        initTitle();
        initCards();
        if (hasGsap) {
            // hitung ulang posisi setelah font & gambar selesai dimuat
            window.addEventListener('load', function () { ScrollTrigger.refresh(); });
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
