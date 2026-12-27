document.addEventListener('DOMContentLoaded', function () {
    // Toggle sidebar di layar kecil
    var toggle = document.getElementById('menuToggle');
    var overlay = document.getElementById('sidebarOverlay');

    if (toggle) {
        toggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }
    if (overlay) {
        overlay.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }

    // Konfirmasi sebelum menghapus (form dengan data-confirm)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Sembunyikan pesan flash otomatis setelah 6 detik
    document.querySelectorAll('.alert[data-auto-hide]').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .4s, transform .4s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';
            setTimeout(function () {
                alert.remove();
            }, 400);
        }, 6000);
    });

    // Tombol cepat isi kredensial demo di halaman login
    document.querySelectorAll('[data-fill-email]').forEach(function (button) {
        button.addEventListener('click', function () {
            var email = button.getAttribute('data-fill-email');
            var emailInput = document.getElementById('email');
            var passwordInput = document.getElementById('password');
            if (emailInput) emailInput.value = email;
            if (passwordInput) passwordInput.value = 'password';
        });
    });

    // Gantt Chart di layar kecil: sembunyikan kolom nama agar grafik terlihat,
    // dengan tombol untuk menampilkan/menyembunyikan kembali.
    var ganttInner = document.querySelector('.gantt-inner');
    var ganttToggle = document.getElementById('ganttToggleLabels');

    if (ganttInner && ganttToggle) {
        var labelWidth = parseInt(ganttInner.getAttribute('data-label-width') || '300', 10);
        var baseWidth = parseInt(ganttInner.getAttribute('data-base-width') || '0', 10);

        var setCompact = function (compact) {
            ganttInner.querySelectorAll('.gantt-label').forEach(function (el) {
                el.style.display = compact ? 'none' : '';
            });

            var shift = compact ? 0 : labelWidth;
            ['.gantt-grid', '.gantt-today-line', '.gantt-arrows'].forEach(function (selector) {
                var el = ganttInner.querySelector(selector);
                if (el) el.style.left = shift + 'px';
            });

            ganttInner.style.width = (baseWidth - (compact ? labelWidth : 0)) + 'px';
            ganttToggle.textContent = compact ? 'Tampilkan daftar aktivitas' : 'Sembunyikan daftar aktivitas';
            ganttInner.setAttribute('data-compact', compact ? '1' : '0');
        };

        if (window.innerWidth <= 640) {
            setCompact(true);
        }

        ganttToggle.addEventListener('click', function () {
            var isCompact = ganttInner.getAttribute('data-compact') === '1';
            setCompact(!isCompact);
        });
    }
});
