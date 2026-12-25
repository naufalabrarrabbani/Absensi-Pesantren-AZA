/*
 * Sidebar collapse/expand (desktop) + drawer (mobile) untuk halaman admin.
 * Dimuat di <head> (tanpa defer) agar state collapse diterapkan sebelum render.
 */
(function () {
    var KEY = 'aza_sidebar_collapsed';
    var DESKTOP = window.matchMedia('(min-width: 1200px)');
    var root = document.documentElement;

    try {
        if (localStorage.getItem(KEY) === '1') root.classList.add('sb-collapsed');
    } catch (e) { /* localStorage tidak tersedia */ }

    function isDesktop() { return DESKTOP.matches; }

    function openDrawer() { root.classList.add('sb-open'); }
    function closeDrawer() { root.classList.remove('sb-open'); }
    function toggleDrawer() { root.classList.toggle('sb-open'); }

    function setCollapsed(v) {
        root.classList.toggle('sb-collapsed', v);
        try { localStorage.setItem(KEY, v ? '1' : '0'); } catch (e) {}
        var btn = document.querySelector('.sb-collapse-btn');
        if (btn) {
            var label = v ? 'Perluas sidebar' : 'Ciutkan sidebar';
            btn.title = label;
            btn.setAttribute('aria-label', label);
            btn.setAttribute('aria-expanded', v ? 'false' : 'true');
        }
    }

    function init() {
        var sidebar = document.querySelector('aside.sidebar, div.sidebar');
        if (!sidebar) return;

        // Tooltip saat rail: ambil dari teks label
        sidebar.querySelectorAll('.sidebar-item').forEach(function (a) {
            var s = a.querySelector('span');
            if (s && !a.title) a.title = s.textContent.trim();
        });

        // Tombol collapse desktop
        if (!sidebar.querySelector('.sb-collapse-btn')) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sb-collapse-btn';
            btn.innerHTML = '<i class="fas fa-angles-left fa-angle-double-left"></i>';
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                setCollapsed(!root.classList.contains('sb-collapsed'));
            });
            sidebar.insertBefore(btn, sidebar.firstChild);
        }
        setCollapsed(root.classList.contains('sb-collapsed'));

        // Overlay drawer
        var overlay = document.createElement('div');
        overlay.className = 'sb-overlay';
        overlay.addEventListener('click', closeDrawer);
        document.body.appendChild(overlay);

        // Layout B: topbar dengan hamburger di atas konten
        var main = document.querySelector('.main-content');
        if (main && !document.querySelector('.col-navbar') && !main.querySelector('.sb-topbar')) {
            var bar = document.createElement('div');
            bar.className = 'sb-topbar';
            var logoText = sidebar.querySelector('.sidebar-logo span');
            var active = sidebar.querySelector('.sidebar-item.active span');
            var title = (active && active.textContent.trim()) || (logoText && logoText.textContent.trim()) || 'Menu';
            bar.innerHTML = '<button type="button" class="sb-hamburger" aria-label="Buka menu"><i class="fas fa-bars"></i></button>' +
                '<span class="sb-topbar-title"></span>';
            bar.querySelector('.sb-topbar-title').textContent = title;
            bar.querySelector('.sb-hamburger').addEventListener('click', toggleDrawer);
            main.insertBefore(bar, main.firstChild);
        }

        // Layout A: hamburger/tombol X lama memanggil toggleNavbar()
        window.toggleNavbar = function () {
            if (isDesktop()) {
                setCollapsed(!root.classList.contains('sb-collapsed'));
            } else {
                toggleDrawer();
            }
        };

        // Logo sidebar berupa href="#": jangan lompat ke atas
        var logo = sidebar.querySelector('.sidebar-logo[href="#"]');
        if (logo) logo.addEventListener('click', function (e) { e.preventDefault(); });

        // Tutup drawer saat klik menu (mobile)
        sidebar.addEventListener('click', function (e) {
            if (!isDesktop() && e.target.closest('.sidebar-item')) closeDrawer();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDrawer();
        });

        var onChange = function () { if (isDesktop()) closeDrawer(); };
        if (DESKTOP.addEventListener) DESKTOP.addEventListener('change', onChange);
        else if (DESKTOP.addListener) DESKTOP.addListener(onChange);

        // Tabel tanpa wrapper scroll: bungkus agar tidak melebar di HP
        document.querySelectorAll('table').forEach(function (t) {
            if (t.closest('.table-responsive, .sb-table-scroll, .dataTables_wrapper, .modal')) return;
            var p = t.parentElement;
            if (!p) return;
            var cs = window.getComputedStyle(p);
            if (cs.overflowX === 'auto' || cs.overflowX === 'scroll') return;
            var w = document.createElement('div');
            w.className = 'sb-table-scroll';
            p.insertBefore(w, t);
            w.appendChild(t);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
