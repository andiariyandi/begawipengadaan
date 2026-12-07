<?php
/**
 * Unified 6-Slot Mobile App Bottom Navigation Bar & Belajar Hub Popup (< 992px Only)
 * Consistent icon scale, typography, and theme with Workspace mobile navigation.
 * Reads optional dynamic Slot-5 action from $GLOBALS['bp_mob_slot5'] on detail pages.
 */
$mobConfig = $GLOBALS['lp_mob_nav_config'] ?? [];
if (! empty($mobConfig['disabled'])) {
    return;
}

$rawPath     = (string) service('uri')->getPath();
$currentPath = ltrim(preg_replace('#^index\.php/?#', '', trim($rawPath, '/')) ?? '', '/');

$chrome      = \App\Services\Landing\LandingChromeService::resolveUserChrome();
$isLoggedIn  = $chrome['isLoggedIn'];
$roles       = $chrome['roles'];
$userId      = $chrome['userId'];
$wsHomeUrl   = $chrome['workspaceHome'];
$unreadCount = $chrome['unreadCount'];

$isHome        = ($currentPath === '');
$isArena       = ($currentPath === 'arena-belajar' || str_starts_with($currentPath, 'arena-belajar/'));
$isBungaRampai = ($currentPath === 'bunga-rampai' || str_starts_with($currentPath, 'bunga-rampai/'));
$isRegulasi    = ($currentPath === 'regulasi' || str_starts_with($currentPath, 'regulasi/'));
$isEvent       = ($currentPath === 'event' || str_starts_with($currentPath, 'event/'));
$isBerita      = ($currentPath === 'berita' || str_starts_with($currentPath, 'berita/'));
$isLearnGroup  = ($isArena || $isBungaRampai || $isRegulasi);

$slot5Override = $GLOBALS['bp_mob_slot5'] ?? null;

$renderSlot = static function (array $item): string {
    $label   = (string) ($item['label'] ?? '');
    $icon    = (string) ($item['icon'] ?? 'fas fa-circle');
    $active  = ! empty($item['active']);
    $type    = $item['type'] ?? 'link';
    $variant = (string) ($item['variant'] ?? '');
    $badge   = (int) ($item['badge'] ?? 0);

    $cls = 'bp-mob-navitem';
    if ($active) {
        $cls .= ' is-active';
    }
    if ($variant === 'cta') {
        $cls .= ' is-cta';
    } elseif ($variant === 'success') {
        $cls .= ' is-cta-success';
    } elseif ($variant === 'amber') {
        $cls .= ' is-cta-amber';
    }
    if (! empty($item['extraClass'])) {
        $cls .= ' ' . $item['extraClass'];
    }

    $iconHtml = '<span class="bp-mob-ico-wrap"><i class="' . esc($icon, 'attr') . '" aria-hidden="true"></i>';
    if ($badge > 0) {
        $iconHtml .= '<span class="bp-mob-badge">' . ($badge > 99 ? '99+' : $badge) . '</span>';
    }
    $iconHtml .= '</span>';
    $lblHtml = '<span class="bp-mob-lbl">' . esc($label) . '</span>';

    if ($type === 'form') {
        $action  = (string) ($item['action'] ?? '#');
        $hidden  = (array) ($item['hidden'] ?? []);
        $confirm = trim((string) ($item['confirm'] ?? ''));
        $csrf    = function_exists('csrf_field') ? csrf_field() : '';
        $hHtml   = '';
        foreach ($hidden as $hk => $hv) {
            $hHtml .= '<input type="hidden" name="' . esc((string) $hk, 'attr') . '" value="' . esc((string) $hv, 'attr') . '">';
        }
        $cAttr = $confirm !== '' ? ' data-lp-confirm="' . esc($confirm, 'attr') . '"' : '';
        return '<form action="' . esc($action, 'attr') . '" method="post" class="bp-mob-slotform"' . $cAttr . '>'
            . $csrf . $hHtml
            . '<button type="submit" class="' . esc($cls, 'attr') . '" aria-label="' . esc($label, 'attr') . '">'
            . $iconHtml . $lblHtml
            . '</button></form>';
    }

    if ($type === 'menu') {
        return '<button type="button" class="' . esc($cls, 'attr') . '" data-bp-drawer-open="1" aria-expanded="false" aria-controls="bpUnifiedSideDrawer" aria-label="' . esc($label, 'attr') . '">'
            . $iconHtml . $lblHtml . '</button>';
    }

    if ($type === 'learn_hub') {
        return '<button type="button" class="' . esc($cls, 'attr') . '" data-bp-learnhub-toggle="1" aria-expanded="false" aria-controls="bpLearnHubSheet" aria-label="Pilih Pusat Belajar">'
            . $iconHtml . $lblHtml . '</button>';
    }

    if ($type === 'popup') {
        $pMsg   = (string) ($item['popup_message'] ?? '');
        $pType  = (string) ($item['popup_type'] ?? 'info');
        $pTitle = (string) ($item['popup_title'] ?? 'Informasi Kelas');
        $pBadge = (string) ($item['popup_badge'] ?? 'Informasi');
        return '<button type="button" class="' . esc($cls . ' is-locked', 'attr') . '"'
            . ' aria-disabled="true"'
            . ' data-lp-status-popup="' . esc($pMsg, 'attr') . '"'
            . ' data-lp-status-type="' . esc($pType, 'attr') . '"'
            . ' data-lp-status-title="' . esc($pTitle, 'attr') . '"'
            . ' data-lp-status-badge="' . esc($pBadge, 'attr') . '"'
            . ' aria-label="' . esc($label, 'attr') . '">'
            . $iconHtml . $lblHtml . '</button>';
    }

    $url    = (string) ($item['url'] ?? '#');
    $target = ! empty($item['target']) ? ' target="' . esc((string) $item['target'], 'attr') . '" rel="noopener noreferrer"' : '';
    return '<a href="' . esc($url, 'attr') . '"' . $target . ' class="' . esc($cls, 'attr') . '">'
        . $iconHtml . $lblHtml . '</a>';
};

$menuSlot = ['label' => 'Menu', 'icon' => 'fas fa-bars', 'type' => 'menu', 'badge' => $unreadCount];

if ($isLearnGroup) {
    // Galeri & Detail Arena Belajar / Bunga Rampai / Regulasi (all 3 buttons exposed directly)
    $defaultSlot5 = $isLoggedIn
        ? ['label' => 'Kelas Saya', 'icon' => 'fas fa-user-graduate', 'url' => site_url('workspace/peserta/kelas-saya')]
        : ['label' => 'Login',      'icon' => 'fas fa-sign-in-alt',   'url' => route_to('dashboard.auth.login'), 'variant' => 'cta'];

    $slots = [
        ['label' => 'Beranda',   'icon' => 'fas fa-home',           'url' => site_url('/'),              'active' => false],
        ['label' => 'Belajar',   'icon' => 'fas fa-graduation-cap', 'url' => site_url('arena-belajar'), 'active' => $isArena],
        ['label' => 'B. Rampai', 'icon' => 'fas fa-book-reader',    'url' => site_url('bunga-rampai'),  'active' => $isBungaRampai],
        ['label' => 'Regulasi',  'icon' => 'fas fa-balance-scale',  'url' => site_url('regulasi'),      'active' => $isRegulasi],
        is_array($slot5Override) ? $slot5Override : $defaultSlot5,
        $menuSlot,
    ];
} elseif ($isEvent) {
    // Galeri Event & Detail Event (Belajar uses 3-choice popup hub)
    $defaultSlot5 = $isLoggedIn
        ? ['label' => 'Event Saya', 'icon' => 'fas fa-folder-open', 'url' => site_url('workspace/peserta/event-saya')]
        : ['label' => 'Login',      'icon' => 'fas fa-sign-in-alt', 'url' => route_to('dashboard.auth.login'), 'variant' => 'cta'];

    $slots = [
        ['label' => 'Beranda', 'icon' => 'fas fa-home',           'url' => site_url('/'),      'active' => false],
        ['label' => 'Belajar', 'icon' => 'fas fa-graduation-cap', 'type' => 'learn_hub',       'active' => false],
        ['label' => 'Event',   'icon' => 'far fa-calendar-alt',   'url' => site_url('event'),  'active' => true],
        ['label' => 'Berita',  'icon' => 'far fa-newspaper',      'url' => site_url('berita'), 'active' => false],
        is_array($slot5Override) ? $slot5Override : $defaultSlot5,
        $menuSlot,
    ];
} else {
    // Home, Berita (galeri & detail), Tentang, Kontak, Statistik, Verifikasi Sertifikat
    $defaultSlot5 = $isLoggedIn
        ? ['label' => 'Workspace', 'icon' => 'fas fa-th-large',    'url' => $wsHomeUrl]
        : ['label' => 'Login',     'icon' => 'fas fa-sign-in-alt', 'url' => route_to('dashboard.auth.login'), 'variant' => 'cta'];

    $slots = [
        ['label' => 'Beranda', 'icon' => 'fas fa-home',           'url' => site_url('/'),      'active' => $isHome],
        ['label' => 'Belajar', 'icon' => 'fas fa-graduation-cap', 'type' => 'learn_hub',       'active' => false],
        ['label' => 'Event',   'icon' => 'far fa-calendar-alt',   'url' => site_url('event'),  'active' => false],
        ['label' => 'Berita',  'icon' => 'far fa-newspaper',      'url' => site_url('berita'), 'active' => $isBerita],
        is_array($slot5Override) ? $slot5Override : $defaultSlot5,
        $menuSlot,
    ];
}
?>

<?php if (! $isLearnGroup): ?>
    <!-- Popup Menu Belajar: Pilih Arena Belajar / Bunga Rampai / Regulasi -->
    <div class="bp-learnhub-backdrop d-lg-none" id="bpLearnHubBackdrop" aria-hidden="true"></div>
    <div class="bp-learnhub-sheet d-lg-none" id="bpLearnHubSheet" role="dialog" aria-modal="true" aria-labelledby="bpLearnHubTitle">
        <div class="bp-learnhub-head">
            <strong id="bpLearnHubTitle"><i class="fas fa-compass text-primary me-1"></i> Pusat Belajar &amp; Referensi PBJ</strong>
            <button type="button" class="bp-learnhub-close" id="bpLearnHubClose" aria-label="Tutup Pilihan Belajar">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="bp-learnhub-list">
            <a href="<?= site_url('arena-belajar') ?>" class="bp-learnhub-item">
                <span class="bp-learnhub-item__ico bp-learnhub-item__ico--blue"><i class="fas fa-graduation-cap"></i></span>
                <div class="min-w-0">
                    <span class="bp-learnhub-item__title">Arena Belajar</span>
                    <span class="bp-learnhub-item__desc">Kurikulum, course mandiri &amp; kelas pelatihan PBJ</span>
                </div>
                <i class="fas fa-chevron-right bp-learnhub-item__arrow"></i>
            </a>
            <a href="<?= site_url('bunga-rampai') ?>" class="bp-learnhub-item">
                <span class="bp-learnhub-item__ico bp-learnhub-item__ico--green"><i class="fas fa-book-reader"></i></span>
                <div class="min-w-0">
                    <span class="bp-learnhub-item__title">Bunga Rampai</span>
                    <span class="bp-learnhub-item__desc">Artikel teknis, studi kasus, template KAK/HPS &amp; FAQ</span>
                </div>
                <i class="fas fa-chevron-right bp-learnhub-item__arrow"></i>
            </a>
            <a href="<?= site_url('regulasi') ?>" class="bp-learnhub-item">
                <span class="bp-learnhub-item__ico bp-learnhub-item__ico--amber"><i class="fas fa-balance-scale"></i></span>
                <div class="min-w-0">
                    <span class="bp-learnhub-item__title">Regulasi PBJ</span>
                    <span class="bp-learnhub-item__desc">Perpres 46/2025, PerLKPP, Pergub &amp; dokumen resmi</span>
                </div>
                <i class="fas fa-chevron-right bp-learnhub-item__arrow"></i>
            </a>
        </div>
    </div>
<?php endif; ?>

<nav class="bp-mob-bottombar d-lg-none" aria-label="Navigasi Aplikasi Mobile">
    <?php foreach ($slots as $slot): ?>
        <?= $renderSlot($slot) ?>
    <?php endforeach; ?>
</nav>

<script>
(function () {
    document.body.classList.add('has-bp-bottombar', 'has-evt-bottombar', 'has-lp-bottombar');

    var hubSheet = document.getElementById('bpLearnHubSheet');
    var hubBackdrop = document.getElementById('bpLearnHubBackdrop');
    var hubClose = document.getElementById('bpLearnHubClose');

    function setLearnHub(open) {
        if (!hubSheet) return;
        document.body.classList.toggle('is-bp-learnhub-open', !!open);
        document.querySelectorAll('[data-bp-learnhub-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    window.__setBpLearnHub = setLearnHub;

    document.addEventListener('click', function (ev) {
        var hubBtn = ev.target.closest('[data-bp-learnhub-toggle]');
        if (hubBtn) {
            if (window.__setBpSideDrawer) window.__setBpSideDrawer(false);
            setLearnHub(!document.body.classList.contains('is-bp-learnhub-open'));
            return;
        }
    });

    if (hubBackdrop) {
        hubBackdrop.addEventListener('click', function () { setLearnHub(false); });
    }
    if (hubClose) {
        hubClose.addEventListener('click', function () { setLearnHub(false); });
    }

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            setLearnHub(false);
        }
    });
})();
</script>
