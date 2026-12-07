<?php
/**
 * Desktop Left Sticky Sidebar for Workspace (>= 992px Only).
 * Uses role-aware modular groups from `menu_data.php` (shared with Mobile Drawer).
 * Features: viewport-contained sticky scroll, role-badged identity header,
 * live quick menu filter, and persistent collapsible accordion groups.
 */
echo view('main/workspace/components/menu_data');
$wsMenu     = $GLOBALS['__bp_ws_menu_data'];
$menuGroups = $wsMenu['menuGroups'] ?? [];
$roleTone   = $wsMenu['roleTone'] ?? 'is-default';
$unreadCnt  = (int) ($wsMenu['wsUnreadCount'] ?? 0);
$totalLinks = 0;
foreach ($menuGroups as $g) {
    $totalLinks += count($g['items'] ?? []);
}
?>
<aside class="col-lg-3 col-xl-3 workspace-sidebar-wrap d-none d-lg-block">
    <div class="workspace-sidebar" id="wsDesktopSidebar">
        <!-- Identity Header Card -->
        <div class="workspace-sidebar__identity-card">
            <a href="<?= esc(route_to('workspace.profile.index')) ?>" class="workspace-sidebar__identity text-decoration-none" title="Kelola Profil & Keamanan Akun">
                <span class="avatar"><?= esc($wsMenu['initials'] ?: 'U') ?></span>
                <div class="min-w-0 flex-grow-1">
                    <strong><?= esc($wsMenu['displayName']) ?></strong>
                    <span class="ws-role-pill <?= esc($roleTone) ?>"><?= esc($wsMenu['roleLabel']) ?></span>
                </div>
            </a>
            <div class="ws-sidebar-quickbar" aria-label="Pintasan Akun">
                <a href="<?= esc(route_to('workspace.notifications')) ?>" class="ws-sidebar-qpill" title="Pusat Notifikasi">
                    <i class="fas fa-bell"></i>
                    <span>Notifikasi</span>
                    <?php if ($unreadCnt > 0): ?>
                        <b class="ws-sidebar-qpill__dot"><?= $unreadCnt > 99 ? '99+' : $unreadCnt ?></b>
                    <?php endif; ?>
                </a>
                <a href="<?= esc(route_to('workspace.profile.index')) ?>" class="ws-sidebar-qpill" title="Profil & Keamanan">
                    <i class="fas fa-user-cog"></i>
                    <span>Profil</span>
                </a>
                <button type="button" class="ws-sidebar-qpill" data-bs-toggle="modal" data-bs-target="#wsSpotlightModal" title="Pencarian Cepat (Ctrl+K)">
                    <i class="fas fa-search"></i>
                    <span>Cari</span>
                </button>
            </div>
        </div>

        <!-- Quick Menu Filter (shown automatically when sidebar has multiple groups / >= 9 items) -->
        <?php if ($totalLinks >= 9): ?>
            <div class="ws-sidebar-filter">
                <i class="fas fa-filter ws-sidebar-filter__ico" aria-hidden="true"></i>
                <input type="search"
                       id="wsSidebarFilterInput"
                       class="ws-sidebar-filter__input"
                       placeholder="Saring menu sidebar..."
                       autocomplete="off"
                       aria-label="Saring menu sidebar">
                <button type="button" id="wsSidebarFilterClear" class="ws-sidebar-filter__clear d-none" title="Bersihkan filter" aria-label="Bersihkan filter">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <!-- Grouped Accordion Navigation -->
        <nav class="ws-sidebar-nav" aria-label="Menu Workspace" id="wsSidebarNav">
            <?php foreach ($menuGroups as $group): ?>
                <?php
                $gKey       = (string) ($group['key'] ?? 'group');
                $gOpen      = ! empty($group['defaultOpen']) || ! empty($group['hasActive']);
                $gActive    = ! empty($group['hasActive']);
                $gBadge     = (int) ($group['badgeTotal'] ?? 0);
                $gIcon      = (string) ($group['icon'] ?? 'fas fa-folder');
                $bodyId     = 'wsSideGrp_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $gKey);
                ?>
                <section class="workspace-sidebar__group ws-nav-group<?= $gOpen ? ' is-open' : '' ?><?= $gActive ? ' has-active' : '' ?>"
                         data-ws-group-key="<?= esc($gKey) ?>"
                         data-ws-has-active="<?= $gActive ? '1' : '0' ?>">
                    <button type="button"
                            class="ws-nav-group__head"
                            aria-expanded="<?= $gOpen ? 'true' : 'false' ?>"
                            aria-controls="<?= esc($bodyId) ?>">
                        <span class="ws-nav-group__titlewrap">
                            <i class="<?= esc($gIcon) ?> ws-nav-group__ico" aria-hidden="true"></i>
                            <span class="ws-nav-group__title"><?= esc($group['title']) ?></span>
                        </span>
                        <span class="ws-nav-group__meta">
                            <?php if ($gBadge > 0): ?>
                                <span class="ws-nav-group__badge"><?= $gBadge > 99 ? '99+' : $gBadge ?></span>
                            <?php endif; ?>
                            <i class="fas fa-chevron-down ws-nav-group__chev" aria-hidden="true"></i>
                        </span>
                    </button>
                    <div class="ws-nav-group__body" id="<?= esc($bodyId) ?>">
                        <?php foreach ($group['items'] as [$label, $url, $icon, $badgeCount, $badgeColor]): ?>
                            <?= ($wsMenu['renderLink'])($label, $url, $icon, ($wsMenu['isCurrent'])($url), $badgeCount, $badgeColor) ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <div id="wsSidebarFilterEmpty" class="ws-sidebar-empty d-none">
                <i class="fas fa-search mb-1 d-block"></i>
                Tidak ada menu yang cocok.
            </div>
        </nav>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var nav = document.getElementById('wsSidebarNav');
    if (!nav) return;

    var STORAGE_KEY = 'begawi_ws_sidebar_acc_v1';
    var savedState = {};
    try {
        savedState = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}') || {};
    } catch (e) {
        savedState = {};
    }

    var groups = nav.querySelectorAll('.ws-nav-group');
    groups.forEach(function (grp) {
        var key = grp.getAttribute('data-ws-group-key');
        var hasActive = grp.getAttribute('data-ws-has-active') === '1';
        var btn = grp.querySelector('.ws-nav-group__head');

        if (!hasActive && key && Object.prototype.hasOwnProperty.call(savedState, key)) {
            var shouldOpen = !!savedState[key];
            grp.classList.toggle('is-open', shouldOpen);
            if (btn) btn.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        }

        if (btn) {
            btn.addEventListener('click', function () {
                var isOpen = grp.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                if (key) {
                    savedState[key] = isOpen;
                    try {
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(savedState));
                    } catch (e) {}
                }
            });
        }
    });

    // Quick Filter Menu Sidebar
    var filterInput = document.getElementById('wsSidebarFilterInput');
    var clearBtn    = document.getElementById('wsSidebarFilterClear');
    var emptyEl     = document.getElementById('wsSidebarFilterEmpty');

    if (filterInput) {
        function applySidebarFilter() {
            var q = (filterInput.value || '').trim().toLowerCase();
            if (clearBtn) {
                clearBtn.classList.toggle('d-none', q === '');
            }

            var visibleGroups = 0;
            groups.forEach(function (grp) {
                var links = grp.querySelectorAll('.workspace-sidebar__link');
                var grpTitle = (grp.querySelector('.ws-nav-group__title')?.textContent || '').toLowerCase();
                var matchesGroupTitle = (q !== '' && grpTitle.indexOf(q) !== -1);
                var grpVisibleLinks = 0;

                links.forEach(function (lnk) {
                    var txt = (lnk.textContent || '').toLowerCase();
                    var show = (q === '' || matchesGroupTitle || txt.indexOf(q) !== -1);
                    lnk.classList.toggle('ws-sidebar-hidden', !show);
                    if (show) grpVisibleLinks++;
                });

                var showGrp = (q === '' || grpVisibleLinks > 0);
                grp.classList.toggle('ws-sidebar-hidden', !showGrp);
                if (showGrp) {
                    visibleGroups++;
                    if (q !== '') {
                        grp.classList.add('is-open');
                    } else {
                        var key = grp.getAttribute('data-ws-group-key');
                        var hasActive = grp.getAttribute('data-ws-has-active') === '1';
                        var restoreOpen = hasActive
                            ? true
                            : (key && Object.prototype.hasOwnProperty.call(savedState, key)
                                ? !!savedState[key]
                                : grp.classList.contains('is-open'));
                        grp.classList.toggle('is-open', restoreOpen);
                    }
                }
            });

            if (emptyEl) {
                emptyEl.classList.toggle('d-none', !(q !== '' && visibleGroups === 0));
            }
        }

        filterInput.addEventListener('input', applySidebarFilter);
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                filterInput.value = '';
                applySidebarFilter();
                filterInput.focus();
            });
        }
    }
});
</script>
