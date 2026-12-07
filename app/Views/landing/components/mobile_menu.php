<?php
/**
 * Unified Single-Source Mobile Side Drawer (< 992px Only)
 * Serves both Landing Page (`drawerContext = 'landing'`) and Workspace (`drawerContext = 'workspace'`)
 * with uniform icons/typography, single-line Portal & Layanan list for guests, and
 * collapsible sub-menus (Menu Workspace + Menu Portal & Layanan) when logged in.
 */
$rawPath = ltrim(preg_replace('#^index\.php/?#', '', trim((string) service('uri')->getPath(), '/')) ?? '', '/');
$drawerContext = $drawerContext ?? (str_starts_with($rawPath, 'workspace') ? 'workspace' : 'landing');
$isWorkspaceDrawer = ($drawerContext === 'workspace');

$chrome = \App\Services\Landing\LandingChromeService::resolveUserChrome();
$isLoggedIn             = $chrome['isLoggedIn'];
$roles                  = $chrome['roles'];
$userName               = $chrome['userName'];
$accountInitial         = $chrome['accountInitial'];
$roleLabel              = $chrome['roleLabel'];
$workspaceHome          = $chrome['workspaceHome'];
$hasDashboardAccess     = $chrome['hasDashboardAccess'];
$mobileUserId           = $chrome['userId'];
$mobileUnreadNotifCount = $chrome['unreadCount'];

$wsMenuData = null;
if ($isLoggedIn) {
    try {
        echo view('main/workspace/components/menu_data');
        $wsMenuData = $GLOBALS['__bp_ws_menu_data'] ?? null;
        if (is_array($wsMenuData)) {
            $userName               = $wsMenuData['displayName'] ?? $userName;
            $accountInitial         = $wsMenuData['initials'] ?? $accountInitial;
            $roleLabel              = $wsMenuData['roleLabel'] ?? $roleLabel;
            $mobileUnreadNotifCount = $wsMenuData['wsUnreadCount'] ?? $mobileUnreadNotifCount;
        }
    } catch (\Throwable) {
        $wsMenuData = null;
    }
}

$isPortalPrefix = static fn(string $prefix): bool => $rawPath === trim($prefix, '/')
    || str_starts_with($rawPath, trim($prefix, '/') . '/');

$portalMenuItems = [
    ['Beranda', site_url('/'), 'fas fa-home', $rawPath === ''],
    ['Tentang', site_url('tentang'), 'fas fa-info-circle', $isPortalPrefix('tentang')],
    ['Arena Belajar', site_url('arena-belajar'), 'fas fa-graduation-cap', $isPortalPrefix('arena-belajar')],
    ['Bunga Rampai', site_url('bunga-rampai'), 'fas fa-book-reader', $isPortalPrefix('bunga-rampai')],
    ['Regulasi', site_url('regulasi'), 'fas fa-balance-scale', $isPortalPrefix('regulasi')],
    ['Berita', site_url('berita'), 'far fa-newspaper', $isPortalPrefix('berita')],
    ['Event & Agenda', site_url('event'), 'far fa-calendar-alt', $isPortalPrefix('event')],
    ['Statistik Publik', site_url('statistik'), 'fas fa-chart-bar', $rawPath === 'statistik' || ($isPortalPrefix('statistik') && ! $isPortalPrefix('statistik/survei-kepuasan'))],
    ['Hasil Survei Kepuasan Publik (SKP)', site_url('statistik/survei-kepuasan'), 'fas fa-chart-pie', $isPortalPrefix('statistik/survei-kepuasan') || $isPortalPrefix('survei-kepuasan/hasil')],
    ['Verifikasi Sertifikat', site_url('verifikasi-sertifikat'), 'fas fa-award', $isPortalPrefix('verifikasi-sertifikat')],
    ['Hubungi Kami', site_url('kontak'), 'fas fa-headset', $isPortalPrefix('kontak')],
];

$customLogo = setting('organization.logo_url');
$logoSrc = ! empty($customLogo)
    ? (str_starts_with($customLogo, 'http') ? $customLogo : base_url($customLogo))
    : base_url('assets/main/images/resources/logo-4.png');
?>
<div class="bp-sidedrawer d-lg-none" id="bpUnifiedSideDrawer" data-bp-drawer-context="<?= esc($drawerContext) ?>" aria-hidden="true" inert aria-label="Menu Tambahan">
    <div class="bp-sidedrawer__backdrop" data-bp-drawer-close="1"></div>
    <div class="bp-sidedrawer__panel" role="dialog" aria-modal="true" aria-label="Navigasi Samping">
        <!-- Unified Drawer Header -->
        <div class="bp-sidedrawer__header">
            <a href="<?= site_url('/') ?>" class="bp-sidedrawer__logo" aria-label="BegawiPengadaan">
                <img src="<?= esc($logoSrc) ?>" alt="BegawiPengadaan">
            </a>
            <button type="button" class="bp-sidedrawer__close" data-bp-drawer-close="1" aria-label="Tutup Menu">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <div class="bp-sidedrawer__body">
            <!-- Account / Profile Card -->
            <?php if (! $isLoggedIn): ?>
                <div class="bp-sidedrawer__card">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="bp-sidedrawer__guestico"><i class="fas fa-user-shield" aria-hidden="true"></i></span>
                        <div>
                            <strong class="d-block text-navy" style="font-size: 13.5px;">Portal BegawiPengadaan</strong>
                            <small class="text-muted" style="font-size: 11.5px;">Masuk untuk akses kelas, event &amp; sertifikat</small>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= route_to('dashboard.auth.login') ?>" class="btn btn-primary btn-sm w-50 py-2 fw-bold rounded-3 text-center">
                            <i class="fas fa-sign-in-alt me-1" aria-hidden="true"></i> Masuk
                        </a>
                        <a href="<?= route_to('dashboard.auth.register') ?>" class="btn btn-outline-primary btn-sm w-50 py-2 fw-bold rounded-3 text-center">
                            <i class="fas fa-user-plus me-1" aria-hidden="true"></i> Daftar
                        </a>
                    </div>
                </div>

                <!-- Flat Single-Line Menu Portal & Layanan (Guest Mode) -->
                <div class="bp-sidedrawer__sectionlabel">Menu Portal &amp; Layanan</div>
                <div class="bp-sidedrawer__card bp-sidedrawer__navcard">
                    <nav class="bp-drawer-flatlist" aria-label="Menu Portal dan Layanan">
                        <?php foreach ($portalMenuItems as [$pLabel, $pUrl, $pIcon, $pActive]): ?>
                            <a href="<?= esc($pUrl) ?>" class="bp-drawer-link d-flex align-items-center justify-content-between<?= $pActive ? ' is-active' : '' ?>">
                                <span class="d-flex align-items-center gap-2 bp-drawer-link__label">
                                    <i class="<?= esc($pIcon) ?>" aria-hidden="true"></i>
                                    <span class="bp-drawer-link__text"><?= esc($pLabel) ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            <?php else: ?>
                <div class="bp-sidedrawer__card">
                    <div class="d-flex align-items-center gap-2 mb-2 pb-2 border-bottom">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold text-white flex-shrink-0" style="width: 38px; height: 38px; background: #0c5aa6; font-size: 14px;">
                            <?= esc($accountInitial ?: 'U') ?>
                        </span>
                        <div class="overflow-hidden flex-grow-1">
                            <strong class="d-block text-navy text-truncate" style="font-size: 13.5px;"><?= esc($userName) ?></strong>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold px-2 py-0.5 rounded-pill" style="font-size: 10px;"><?= esc($roleLabel) ?></span>
                        </div>
                    </div>
                    <div class="bp-sidedrawer__quickgrid">
                        <a href="<?= esc($workspaceHome) ?>" class="bp-sidedrawer__qbtn is-primary">
                            <i class="fas fa-th-large" aria-hidden="true"></i>
                            <span>Workspace</span>
                        </a>
                        <a href="<?= route_to('workspace.notifications') ?>" class="bp-sidedrawer__qbtn">
                            <i class="fas fa-bell" aria-hidden="true"></i>
                            <span>Notifikasi</span>
                            <?php if ($mobileUnreadNotifCount > 0): ?>
                                <span class="badge bg-danger rounded-pill px-1.5 py-0.5" style="font-size: 9px; line-height: 1;"><?= $mobileUnreadNotifCount > 99 ? '99+' : $mobileUnreadNotifCount ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= route_to('workspace.participant.classes') ?>" class="bp-sidedrawer__qbtn">
                            <i class="fas fa-graduation-cap" aria-hidden="true"></i>
                            <span>Kelas Saya</span>
                        </a>
                        <a href="<?= route_to('workspace.profile.index') ?>" class="bp-sidedrawer__qbtn">
                            <i class="fas fa-user-circle" aria-hidden="true"></i>
                            <span>Profil</span>
                        </a>
                        <?php if ($hasDashboardAccess): ?>
                            <a href="<?= route_to('dashboard.home') ?>" class="bp-sidedrawer__qbtn is-info">
                                <i class="fas fa-tachometer-alt" aria-hidden="true"></i>
                                <span>Dashboard</span>
                            </a>
                        <?php endif; ?>
                        <form action="<?= route_to('dashboard.auth.logout') ?>" method="post" class="m-0 p-0 <?= $hasDashboardAccess ? '' : 'bp-sidedrawer__qbtn-full' ?>">
                            <?php if (! is_cli()): ?>
                                <?= csrf_field() ?>
                            <?php else: ?>
                                <input type="hidden" name="csrf_test_name" value="cli-test-token">
                            <?php endif; ?>
                            <button type="submit" class="bp-sidedrawer__qbtn is-danger w-100">
                                <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Sub Menu 1: Menu Workspace (Full Desktop Sidebar Menu Groups from menu_data.php) -->
                <?php if (is_array($wsMenuData) && ! empty($wsMenuData['menuGroups'])): ?>
                    <div class="bp-drawer-acc<?= $isWorkspaceDrawer ? ' is-open' : '' ?>" id="bpAccWorkspace">
                        <button type="button" class="bp-drawer-acc__trigger" data-bp-acc-toggle="bpAccWorkspace" aria-expanded="<?= $isWorkspaceDrawer ? 'true' : 'false' ?>" aria-controls="bpAccWorkspaceBody">
                            <span class="bp-drawer-acc__titlewrap">
                                <span class="bp-drawer-acc__ico is-ws"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
                                <span class="bp-drawer-acc__label">Menu Workspace</span>
                            </span>
                            <i class="fas fa-chevron-down bp-drawer-acc__chev" aria-hidden="true"></i>
                        </button>
                        <div class="bp-drawer-acc__body" id="bpAccWorkspaceBody">
                            <?php foreach ($wsMenuData['menuGroups'] as $group): ?>
                                <div class="bp-sidedrawer__wsgroup">
                                    <div class="bp-sidedrawer__sectionlabel"><?= esc($group['title']) ?></div>
                                    <nav aria-label="<?= esc($group['title']) ?>">
                                        <?php foreach ($group['items'] as [$label, $url, $icon, $badgeCount, $badgeColor]): ?>
                                            <?= ($wsMenuData['renderLink'])($label, $url, $icon, ($wsMenuData['isCurrent'])($url), $badgeCount, $badgeColor) ?>
                                        <?php endforeach; ?>
                                    </nav>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Sub Menu 2: Menu Portal dan Layanan -->
                <div class="bp-drawer-acc<?= ! $isWorkspaceDrawer ? ' is-open' : '' ?>" id="bpAccPortal">
                    <button type="button" class="bp-drawer-acc__trigger" data-bp-acc-toggle="bpAccPortal" aria-expanded="<?= ! $isWorkspaceDrawer ? 'true' : 'false' ?>" aria-controls="bpAccPortalBody">
                        <span class="bp-drawer-acc__titlewrap">
                            <span class="bp-drawer-acc__ico is-portal"><i class="fas fa-globe" aria-hidden="true"></i></span>
                            <span class="bp-drawer-acc__label">Menu Portal dan Layanan</span>
                        </span>
                        <i class="fas fa-chevron-down bp-drawer-acc__chev" aria-hidden="true"></i>
                    </button>
                    <div class="bp-drawer-acc__body" id="bpAccPortalBody">
                        <nav class="bp-drawer-flatlist" aria-label="Menu Portal dan Layanan">
                            <?php foreach ($portalMenuItems as [$pLabel, $pUrl, $pIcon, $pActive]): ?>
                                <a href="<?= esc($pUrl) ?>" class="bp-drawer-link d-flex align-items-center justify-content-between<?= $pActive ? ' is-active' : '' ?>">
                                    <span class="d-flex align-items-center gap-2 bp-drawer-link__label">
                                        <i class="<?= esc($pIcon) ?>" aria-hidden="true"></i>
                                        <span class="bp-drawer-link__text"><?= esc($pLabel) ?></span>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Survey & Helpdesk Card -->
            <div class="bp-sidedrawer__card">
                <button type="button" class="btn btn-warning w-100 py-2 fw-bold text-dark rounded-3 shadow-2xs mobile-survey-btn mb-3" data-bs-toggle="modal" data-bs-target="#modalSurveyKepuasan" style="font-size: 13px;">
                    <i class="fas fa-star me-1" aria-hidden="true"></i> Isi Survei Kepuasan (IKM)
                </button>

                <ul class="mobile-nav__contact bp-sidedrawer__contact list-unstyled mb-2">
                    <li>
                        <i class="fa fa-envelope" aria-hidden="true"></i>
                        <a href="mailto:<?= esc(setting('organization.email', 'biropbj@lampungprov.go.id')) ?>" class="text-truncate"><?= esc(setting('organization.email', 'biropbj@lampungprov.go.id')) ?></a>
                    </li>
                    <li>
                        <i class="fas fa-phone" aria-hidden="true"></i>
                        <a href="tel:<?= preg_replace('/[^0-9+]/', '', setting('organization.phone', '+6285117779783')) ?>"><?= esc(setting('organization.phone', '+62 851-1777-9783')) ?></a>
                    </li>
                </ul>

                <div class="bp-sidedrawer__social">
                    <a href="<?= esc(setting('social.linkedin_url', '#')) ?>" aria-label="LinkedIn" target="_blank" rel="noopener noreferrer"><i class="fab fa-linkedin-in"></i></a>
                    <a href="<?= esc(setting('social.facebook_url', '#')) ?>" aria-label="Facebook" target="_blank" rel="noopener noreferrer"><i class="fab fa-facebook-square"></i></a>
                    <a href="<?= esc(setting('social.instagram_url', '#')) ?>" aria-label="Instagram" target="_blank" rel="noopener noreferrer"><i class="fab fa-instagram"></i></a>
                    <a href="<?= esc(setting('social.youtube_url', '#')) ?>" aria-label="Youtube" target="_blank" rel="noopener noreferrer"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__bpUnifiedDrawerBound) return;
    window.__bpUnifiedDrawerBound = true;

    function setBpDrawer(open) {
        var drawer = document.getElementById('bpUnifiedSideDrawer');
        if (!drawer) return;
        if (!open) {
            if (document.activeElement && drawer.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
                document.activeElement.blur();
            }
            drawer.setAttribute('inert', '');
        } else {
            drawer.removeAttribute('inert');
        }
        drawer.classList.toggle('is-open', !!open);
        drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        document.body.classList.toggle('is-bp-drawer-open', !!open);
        document.querySelectorAll('[data-bp-drawer-open], .mobile-nav__toggler').forEach(function (btn) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    window.__setBpSideDrawer = setBpDrawer;

    document.addEventListener('click', function (ev) {
        var openBtn = ev.target.closest('[data-bp-drawer-open], .mobile-nav__toggler');
        if (openBtn) {
            ev.preventDefault();
            ev.stopPropagation();
            if (window.__setBpLearnHub) window.__setBpLearnHub(false);
            var drawer = document.getElementById('bpUnifiedSideDrawer');
            setBpDrawer(!(drawer && drawer.classList.contains('is-open')));
            return;
        }

        if (ev.target.closest('[data-bp-drawer-close]')) {
            ev.preventDefault();
            setBpDrawer(false);
            return;
        }

        var accTrigger = ev.target.closest('[data-bp-acc-toggle]');
        if (accTrigger) {
            ev.preventDefault();
            var accId = accTrigger.getAttribute('data-bp-acc-toggle');
            var accEl = accId ? document.getElementById(accId) : null;
            if (accEl) {
                var isNowOpen = accEl.classList.toggle('is-open');
                accTrigger.setAttribute('aria-expanded', isNowOpen ? 'true' : 'false');
            }
            return;
        }

        var drawer = document.getElementById('bpUnifiedSideDrawer');
        if (drawer && drawer.classList.contains('is-open')) {
            var panel = drawer.querySelector('.bp-sidedrawer__panel');
            if (panel && !panel.contains(ev.target)) {
                setBpDrawer(false);
                return;
            }
            // Close drawer when selecting a navigation link or modal trigger
            var navAction = ev.target.closest('.bp-sidedrawer__panel a[href], .bp-sidedrawer__panel [data-bs-toggle="modal"]');
            if (navAction) {
                setBpDrawer(false);
            }
        }
    }, true);

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            setBpDrawer(false);
        }
    });
})();
</script>
