<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow" />
    <title><?= esc($pageTitle ?? $title ?? 'Workspace | BegawiPengadaan') ?></title>

    <!-- Favicons -->
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('assets/main/images/favicons/apple-touch-icon.png') ?>" />
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('assets/main/images/favicons/favicon-32x32.png') ?>" />
    <link rel="icon" type="image/png" sizes="16x16" href="<?= base_url('assets/main/images/favicons/favicon-16x16.png') ?>" />
    <link rel="manifest" href="<?= base_url('assets/main/images/favicons/site.webmanifest') ?>" />
    <meta name="description" content="<?= esc($metaDescription ?? 'Ruang Kerja Pembelajaran dan Operasional Pengadaan Barang/Jasa Pemerintah Provinsi Lampung.') ?>" />

    <!-- Google Fonts (FiStudy Ecosystem Typography) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Serif:ital,opsz,wght@0,8..144,100..900;1,8..144,100..900&display=swap" rel="stylesheet">

    <!-- FiStudy Core Stylesheets -->
    <link rel="stylesheet" href="<?= base_url('assets/main/css/bootstrap.min.css') ?>" />
    <?php if (! empty($useLandingEffects)): ?>
    <link rel="stylesheet" href="<?= base_url('assets/main/css/animate.min.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/custom-animate.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/swiper.min.css') ?>" />
    <?php endif; ?>
    <link rel="stylesheet" href="<?= base_url('assets/main/css/font-awesome-all.css') ?>" />
    <script src="<?= base_url('assets/main/js/lib/iconify-icon.min.js') ?>"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/module-css/footer.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/module-css/page-header.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/module-css/courses.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/module-css/event.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/style.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/responsive.css') ?>" />

    <!-- BegawiPengadaan Landing Design System & Core Styles -->
    <link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-core.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-core.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-core.css') : '2.0' ?>" />

    <!-- Dedicated Workspace Customization Stylesheet -->
    <link rel="stylesheet" href="<?= base_url('assets/main/css/workspace.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/workspace.css') ? filemtime(FCPATH . 'assets/main/css/workspace.css') : '2.0' ?>" />

    <!-- Unified Shared Chrome Stylesheet (Header, Footer, Floating WA, Pengumuman, Scroll-to-Top) -->
    <link rel="stylesheet" href="<?= base_url('assets/main/css/shared-chrome.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/shared-chrome.css') ? filemtime(FCPATH . 'assets/main/css/shared-chrome.css') : '1.0' ?>" />

    <?= $this->renderSection('pageStyles') ?>
</head>

<body class="landing-internal workspace-body">
    <div class="lp-nav-progress is-loading" id="lpNavProgress" aria-hidden="true"><span></span></div>
    <script>
        (function () {
            try {
                if (localStorage.getItem('begawi_ws_sidebar_collapsed') === '1') {
                    document.body.classList.add('is-sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    <div class="page-wrapper">
        <!-- Unified BegawiPengadaan Navbar (Identical to Landing) -->
        <?= $this->include('landing/components/header') ?>

        <?php $hideSidebar = ! empty($hideSidebar); ?>

        <?php if (! $hideSidebar): ?>
        <!-- Compact 1-Line Breadcrumb & Quickbar -->
        <section class="workspace-breadcrumb" aria-label="Navigasi Breadcrumb Workspace">
            <div class="container workspace-container">
                <div class="ws-navinfo">
                    <div class="ws-navinfo__left">
                        <button type="button"
                                id="wsDesktopSidebarToggle"
                                class="btn btn-sm d-none d-lg-inline-flex align-items-center justify-content-center ws-sidebar-toggle-btn"
                                title="Sembunyikan / Tampilkan Navigasi Samping (Ctrl + B)"
                                aria-label="Toggle Sidebar">
                            <iconify-icon icon="solar:sidebar-minimalistic-bold-duotone" class="fs-6"></iconify-icon>
                        </button>
                        <div class="ws-navinfo__text">
                            <ul class="thm-breadcrumb">
                                <li>
                                    <a href="<?= route_to('public.home') ?>">
                                        <iconify-icon icon="solar:home-2-linear" class="me-1"></iconify-icon>Beranda
                                    </a>
                                </li>
                                <li><span class="sep"><iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon></span></li>
                                <li class="<?= empty($breadcrumbTail) && (empty($breadcrumbTitle) || $breadcrumbTitle === 'Workspace') ? 'current' : '' ?>">
                                    <a href="<?= route_to('workspace.home') ?>">Workspace</a>
                                </li>
                                <?php if (! empty($breadcrumbTail) && is_array($breadcrumbTail)): ?>
                                    <?php foreach ($breadcrumbTail as $tail): ?>
                                        <li><span class="sep"><iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon></span></li>
                                        <li class="<?= empty($tail['url']) ? 'current' : '' ?>">
                                            <?php if (! empty($tail['url'])): ?>
                                                <a href="<?= esc($tail['url']) ?>"><?= esc($tail['label']) ?></a>
                                            <?php else: ?>
                                                <?= esc($tail['label']) ?>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php elseif (! empty($breadcrumbTitle) && $breadcrumbTitle !== 'Workspace'): ?>
                                    <li><span class="sep"><iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon></span></li>
                                    <li class="current"><?= esc($breadcrumbTitle) ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="ws-navinfo__right">
                        <!-- Spotlight Search Trigger (Ctrl + K) -->
                        <button type="button"
                                class="ws-spotlight-btn"
                                data-bs-toggle="modal"
                                data-bs-target="#wsSpotlightModal"
                                title="Pencarian Cepat Spotlight (Ctrl + K)">
                            <iconify-icon icon="solar:magnifer-linear" class="ws-spotlight-btn__icon"></iconify-icon>
                            <span class="ws-spotlight-btn__label">Cari cepat...</span>
                            <kbd class="ws-spotlight-btn__kbd">Ctrl+K</kbd>
                        </button>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Main Workspace Shell: Left Sidebar + Wide Content Area -->
        <section class="workspace-shell<?= $hideSidebar ? ' workspace-shell--learning-room' : '' ?>" id="wsMainShell">
            <div class="container workspace-container">
                <div class="row g-4 workspace-layout-row">
                    <?php if (! $hideSidebar): ?>
                        <!-- Workspace Left Sidebar -->
                        <?= $this->include('main/workspace/components/sidebar', [
                            'userName'  => $userName ?? 'Pengguna',
                            'roleLabel' => $roleLabel ?? 'Pengguna',
                        ]) ?>
                    <?php endif; ?>

                    <!-- Workspace Main Content -->
                    <main class="<?= $hideSidebar ? 'col-12' : 'col-lg-9 col-xl-9' ?> workspace-content">
                        <?php
                        $wsToasts = [];
                        if (! isset($GLOBALS['__begawi_workspace_flash_rendered']) && ! isset($GLOBALS['__begawi_dashboard_flash_rendered'])) {
                            $flashSuccess = session()->getFlashdata('message') ?: session()->getFlashdata('success');
                            $flashError   = session()->getFlashdata('error') ?: session()->getFlashdata('danger');
                            $flashWarning = session()->getFlashdata('warning');
                            $flashInfo    = session()->getFlashdata('info');
                            $flashErrors  = session()->getFlashdata('errors');

                            if (! empty($flashSuccess)) {
                                $wsToasts[] = ['tone' => 'success', 'icon' => 'solar:check-circle-bold-duotone', 'text' => (string) $flashSuccess, 'delay' => 5500];
                            }
                            if (! empty($flashInfo)) {
                                $wsToasts[] = ['tone' => 'info', 'icon' => 'solar:info-circle-bold-duotone', 'text' => (string) $flashInfo, 'delay' => 6000];
                            }
                            if (! empty($flashWarning)) {
                                $wsToasts[] = ['tone' => 'warning', 'icon' => 'solar:bell-bing-bold-duotone', 'text' => (string) $flashWarning, 'delay' => 7500];
                            }
                            if (! empty($flashError)) {
                                $wsToasts[] = ['tone' => 'danger', 'icon' => 'solar:danger-triangle-bold-duotone', 'text' => (string) $flashError, 'delay' => 8500];
                            }
                            if (! empty($flashErrors) && is_array($flashErrors)) {
                                $wsToasts[] = ['tone' => 'danger', 'icon' => 'solar:danger-triangle-bold-duotone', 'text' => implode(' ', array_map('strval', $flashErrors)), 'delay' => 9000];
                            }
                            $GLOBALS['__begawi_workspace_flash_rendered'] = true;
                        }
                        ?>
                        <?php if ($wsToasts !== []): ?>
                            <div class="ws-float-toast-stack<?= $hideSidebar ? ' ws-float-toast-stack--classroom' : '' ?>" id="wsFloatToastStack" role="status" aria-live="polite">
                                <?php foreach ($wsToasts as $toast): ?>
                                    <div class="ws-float-toast ws-float-toast--<?= esc($toast['tone']) ?>" data-auto-dismiss="<?= (int) $toast['delay'] ?>">
                                        <span class="ws-float-toast__icon">
                                            <iconify-icon icon="<?= esc($toast['icon']) ?>"></iconify-icon>
                                        </span>
                                        <div class="ws-float-toast__body"><?= esc($toast['text']) ?></div>
                                        <button type="button" class="ws-float-toast__close" aria-label="Tutup notifikasi">
                                            <iconify-icon icon="solar:close-circle-linear"></iconify-icon>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                const stack = document.getElementById('wsFloatToastStack');
                                if (!stack) return;
                                stack.querySelectorAll('.ws-float-toast').forEach(function (toast) {
                                    let timer = null;
                                    const delay = parseInt(toast.getAttribute('data-auto-dismiss') || '6000', 10);
                                    function dismiss() {
                                        if (toast.classList.contains('is-hiding')) return;
                                        toast.classList.add('is-hiding');
                                        setTimeout(function () { toast.remove(); }, 220);
                                    }
                                    function startTimer() {
                                        if (delay > 0) timer = setTimeout(dismiss, delay);
                                    }
                                    toast.addEventListener('mouseenter', function () {
                                        if (timer) clearTimeout(timer);
                                    });
                                    toast.addEventListener('mouseleave', startTimer);
                                    const btn = toast.querySelector('.ws-float-toast__close');
                                    if (btn) btn.addEventListener('click', dismiss);
                                    startTimer();
                                });
                            });
                            </script>
                        <?php endif; ?>
                        <?php
                        $wsStatusModalFlash = session()->getFlashdata('ws_status_modal');
                        if (is_array($wsStatusModalFlash) && ! empty($wsStatusModalFlash['message'])):
                        ?>
                            <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                if (window.BegawiModal && typeof window.BegawiModal.status === 'function') {
                                    window.BegawiModal.status(<?= json_encode($wsStatusModalFlash, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                                }
                            });
                            </script>
                        <?php endif; ?>
                        <?= $this->renderSection('content') ?>
                    </main>
                </div>
            </div>
        </section>

        <!-- Shared FiStudy Footer -->
        <?= $this->include('landing/components/footer') ?>
    </div>

    <!-- Unified Mobile Side Drawer, Bottom Nav & Modals -->
    <?= $this->include('landing/components/mobile_menu', ['drawerContext' => 'workspace']) ?>
    <?= $this->include('main/workspace/components/mobile_bottom_nav', ['hideSidebar' => $hideSidebar]) ?>
    <?= $this->include('landing/components/search_popup') ?>
    <?= $this->include('landing/components/satisfaction_survey_modal') ?>
    <?= $this->include('main/workspace/components/spotlight_modal') ?>
    <?= $this->include('main/workspace/components/user_profile_modal') ?>
    <?= $this->include('main/workspace/components/workspace_modals') ?>

    <!-- FiStudy Runtime Core Scripts -->
    <script src="<?= base_url('assets/main/js/jquery-3.6.0.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/bootstrap.bundle.min.js') ?>"></script>
    <?php if (! empty($useLandingEffects)): ?>
    <script src="<?= base_url('assets/main/js/jquery.appear.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/swiper.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/jquery.magnific-popup.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/wow.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/jquery.nice-select.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/gsap/gsap.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/gsap/ScrollTrigger.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/gsap/SplitText.js') ?>"></script>
    <?php endif; ?>
    <script src="<?= base_url('assets/main/js/script.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/workspace-pagination.js') ?>?v=<?= file_exists(FCPATH . 'assets/main/js/workspace-pagination.js') ? filemtime(FCPATH . 'assets/main/js/workspace-pagination.js') : '2.0' ?>"></script>

    <?= $this->include('landing/components/floating_chrome') ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var toggleBtn = document.getElementById('wsDesktopSidebarToggle');
            function toggleWorkspaceSidebar() {
                var isCollapsed = document.body.classList.toggle('is-sidebar-collapsed');
                try {
                    localStorage.setItem('begawi_ws_sidebar_collapsed', isCollapsed ? '1' : '0');
                } catch (e) {}
            }
            if (toggleBtn) {
                toggleBtn.addEventListener('click', toggleWorkspaceSidebar);
            }
            document.addEventListener('keydown', function (ev) {
                if ((ev.ctrlKey || ev.metaKey) && (ev.key === 'b' || ev.key === 'B')) {
                    if (toggleBtn) {
                        ev.preventDefault();
                        toggleWorkspaceSidebar();
                    }
                }
            });

            // Progressive Enhancement: annotate Workspace data tables for Mobile App Card Stack (< 768px)
            document.querySelectorAll('.workspace-shell .table-responsive:not(.ws-table-keep) > table:not(.transcript-table):not(.table-roster):not(.table-sm)').forEach(function (tbl) {
                if (tbl.closest('.modal')) return;
                var thead = tbl.querySelector('thead');
                var tbody = tbl.querySelector('tbody');
                if (!thead || !tbody) return;

                var headers = Array.prototype.map.call(thead.querySelectorAll('th'), function (th) {
                    return (th.textContent || '').replace(/\s+/g, ' ').trim();
                });
                if (!headers.length) return;

                tbl.classList.add('ws-mob-card-table');
                tbody.querySelectorAll('tr').forEach(function (tr) {
                    var cells = tr.querySelectorAll('td');
                    if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
                    cells.forEach(function (td, idx) {
                        var lbl = headers[idx] || '';
                        var normLbl = lbl.toLowerCase();
                        if (normLbl === 'aksi' || normLbl === 'action' || normLbl === 'opsi' || (td.classList.contains('text-end') && td.querySelector('a, button'))) {
                            td.classList.add('ws-mob-cell-actions');
                        } else if (lbl && lbl !== '#') {
                            td.setAttribute('data-label', lbl);
                        }
                    });
                });
            });
        });
    </script>

    <?= $this->renderSection('pageScripts') ?>
</body>

</html>
