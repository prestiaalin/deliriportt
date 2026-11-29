/* Deliriport - interaksi antarmuka (tanpa framework tambahan) */
(function () {
    'use strict';

    // Sidebar responsif (mobile)
    const sidebar = document.getElementById('dpSidebar');
    const backdrop = document.getElementById('dpBackdrop');
    document.querySelectorAll('[data-dp-toggle="sidebar"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            sidebar && sidebar.classList.toggle('show');
            backdrop && backdrop.classList.toggle('show');
        });
    });
    backdrop && backdrop.addEventListener('click', function () {
        sidebar.classList.remove('show');
        backdrop.classList.remove('show');
    });

    // Konfirmasi sebelum submit (hapus, nonaktifkan, dll.)
    document.addEventListener('submit', function (e) {
        const msg = e.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
        }
    });

    // Cegah submit ganda
    document.querySelectorAll('form[data-once]').forEach(function (form) {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('[type="submit"]');
            if (btn) {
                setTimeout(function () {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
                }, 0);
            }
        });
    });

    // Tampil / sembunyikan password
    document.querySelectorAll('[data-dp-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.getAttribute('data-dp-password'));
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    // Preview gambar pada modal (lightbox)
    const modalEl = document.getElementById('photoModal');
    if (modalEl) {
        modalEl.addEventListener('show.bs.modal', function (e) {
            const trigger = e.relatedTarget;
            if (!trigger) return;
            modalEl.querySelector('img').src = trigger.getAttribute('data-src');
            modalEl.querySelector('.modal-title').textContent = trigger.getAttribute('data-title') || 'Dokumentasi';
            const dl = modalEl.querySelector('[data-download]');
            if (dl) dl.href = trigger.getAttribute('data-src');
        });
    }

    // Preview file sebelum unggah + drag & drop
    document.querySelectorAll('[data-dp-preview]').forEach(function (input) {
        const target = document.getElementById(input.getAttribute('data-dp-preview'));
        const zone = input.closest('.drop-zone');
        const maxMb = parseFloat(input.getAttribute('data-max-mb') || '5');

        function render() {
            if (!target) return;
            target.innerHTML = '';
            Array.from(input.files).forEach(function (file) {
                const box = document.createElement('div');
                box.className = 'pv';
                const tooBig = file.size > maxMb * 1024 * 1024;
                const okType = /^image\/(jpeg|png|webp)$/.test(file.type);
                if (okType && !tooBig) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.onload = function () { URL.revokeObjectURL(img.src); };
                    box.appendChild(img);
                } else {
                    box.innerHTML = '<div class="d-flex h-100 align-items-center justify-content-center text-danger small p-2 text-center">' +
                        (tooBig ? 'Lebih dari ' + maxMb + ' MB' : 'Format tidak didukung') + '</div>';
                }
                const name = document.createElement('div');
                name.className = 'pv-name';
                name.textContent = file.name;
                box.appendChild(name);
                target.appendChild(box);
            });
        }

        input.addEventListener('change', render);
        if (zone) {
            ['dragenter', 'dragover'].forEach(function (ev) {
                zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('dragover'); });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('dragover'); });
            });
            zone.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    render();
                }
            });
        }
    });

    // Tutup alert otomatis
    document.querySelectorAll('.alert[data-autohide]').forEach(function (el) {
        setTimeout(function () {
            if (window.bootstrap) bootstrap.Alert.getOrCreateInstance(el).close();
        }, 6000);
    });

    // Tooltip Bootstrap
    if (window.bootstrap) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            new bootstrap.Tooltip(el);
        });
    }
})();
