<?php
/**
 * Context-Aware Flexible Mobile Bottom Navigation Bar (< 992px Only)
 * Adapts navigation slots automatically based on current Landing route,
 * user session state, or detail-page CTA config ($GLOBALS['lp_mob_nav_config']).
 */
$mobConfig = $GLOBALS['lp_mob_nav_config'] ?? [];
if (! empty($mobConfig['disabled'])) {
    return;
}

$rawPath = (string) service('uri')->getPath();
$currentPath = ltrim(preg_replace('#^index\.php/?#', '', trim($rawPath, '/')) ?? '', '/');

$isLoggedIn = session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0;
$roles      = (array) session()->get('roles');
$wsHomeUrl  = match (true) {
    in_array('super_administrator', $roles, true) || in_array('administrator', $roles, true) => site_url('workspace/admin'),
    in_array('operator', $roles, true) || in_array('admin_arenabelajar', $roles, true) || in_array('admin_event', $roles, true) => site_url('workspace/operator'),
    in_array('trainer', $roles, true) => site_url('workspace/trainer'),
    default => site_url('workspace'),
};

$mode = $mobConfig['mode'] ?? 'nav';

// Helper to build anchor / action button
$renderMobItem = static function (array $item): string {
    $label    = (string) ($item['label'] ?? '');
    $icon     = (string) ($item['icon'] ?? 'fas fa-circle');
    $active   = ! empty($item['active']);
    $url      = $item['url'] ?? null;
    $type     = $item['type'] ?? 'link';
    $cls      = 'evt-mob-navitem lp-mob-navitem' . ($active ? ' is-active' : '');
    if (! empty($item['extraClass'])) {
        $cls .= ' ' . $item['extraClass'];
    }

    if ($type === 'menu') {
        return '<button type="button" class="' . esc($cls, 'attr') . ' mobile-nav__toggler" aria-label="' . esc($label, 'attr') . '">'
            . '<i class="' . esc($icon, 'attr') . '"></i><span>' . esc($label) . '</span></button>';
    }

    if ($type === 'scroll_focus') {
        $target = (string) ($item['target'] ?? '');
        return '<button type="button" class="' . esc($cls, 'attr') . '" data-lp-mob-focus="' . esc($target, 'attr') . '">'
            . '<i class="' . esc($icon, 'attr') . '"></i><span>' . esc($label) . '</span></button>';
    }

    if ($type === 'scroll_to') {
        $target = (string) ($item['target'] ?? '');
        return '<button type="button" class="' . esc($cls, 'attr') . '" data-lp-mob-scroll="' . esc($target, 'attr') . '">'
            . '<i class="' . esc($icon, 'attr') . '"></i><span>' . esc($label) . '</span></button>';
    }

    if ($type === 'share') {
        $shareTitle = (string) ($item['shareTitle'] ?? 'BegawiPengadaan Provinsi Lampung');
        $shareUrl   = (string) ($item['shareUrl'] ?? current_url());
        return '<button type="button" class="' . esc($cls, 'attr') . '" data-lp-mob-share="1" data-share-title="' . esc($shareTitle, 'attr') . '" data-share-url="' . esc($shareUrl, 'attr') . '">'
            . '<i class="' . esc($icon, 'attr') . '"></i><span>' . esc($label) . '</span></button>';
    }

    return '<a href="' . esc((string) $url, 'attr') . '" class="' . esc($cls, 'attr') . '">'
        . '<i class="' . esc($icon, 'attr') . '"></i><span>' . esc($label) . '</span></a>';
};

$items = [];
if ($mode === 'nav') {
    $isHome         = ($currentPath === '');
    $isArena        = ($currentPath === 'arena-belajar' || str_starts_with($currentPath, 'arena-belajar/'));
    $isEvent        = ($currentPath === 'event' || str_starts_with($currentPath, 'event/'));
    $isBerita       = ($currentPath === 'berita' || str_starts_with($currentPath, 'berita/'));
    $isBungaRampai  = ($currentPath === 'bunga-rampai' || str_starts_with($currentPath, 'bunga-rampai/'));
    $isRegulasi     = ($currentPath === 'regulasi' || str_starts_with($currentPath, 'regulasi/'));

    if (! empty($mobConfig['items']) && is_array($mobConfig['items'])) {
        $items = $mobConfig['items'];
    } elseif ($isHome) {
        $items = [
            ['label' => 'Beranda',   'icon' => 'fas fa-home',            'url' => site_url('/'),               'active' => true],
            ['label' => 'Belajar',   'icon' => 'fas fa-graduation-cap',  'url' => site_url('arena-belajar'),   'active' => false],
            ['label' => 'Event',     'icon' => 'far fa-calendar-alt',    'url' => site_url('event'),           'active' => false],
            ['label' => 'Berita',    'icon' => 'far fa-newspaper',       'url' => site_url('berita'),          'active' => false],
            $isLoggedIn
                ? ['label' => 'Workspace', 'icon' => 'fas fa-th-large',  'url' => $wsHomeUrl,                  'active' => false]
                : ['label' => 'Menu',      'icon' => 'fas fa-bars',      'type' => 'menu',                     'active' => false],
        ];
    } elseif ($isArena) {
        $isCourse = str_starts_with($currentPath, 'arena-belajar/course');
        $isClass  = str_starts_with($currentPath, 'arena-belajar/kelas');
        $items = [
            ['label' => 'Beranda', 'icon' => 'fas fa-home',           'url' => site_url('/'),                    'active' => false],
            ['label' => 'Arena',   'icon' => 'fas fa-compass',        'url' => site_url('arena-belajar'),        'active' => $currentPath === 'arena-belajar'],
            ['label' => 'Kursus',  'icon' => 'fas fa-book-open',      'url' => site_url('arena-belajar/course'), 'active' => $isCourse],
            ['label' => 'Kelas',   'icon' => 'fas fa-chalkboard',     'url' => site_url('arena-belajar/kelas'),  'active' => $isClass],
            $isLoggedIn
                ? ['label' => 'Kelas Saya', 'icon' => 'fas fa-user-graduate', 'url' => site_url('workspace/peserta/kelas-saya'), 'active' => false]
                : ['label' => 'Masuk',      'icon' => 'fas fa-sign-in-alt',   'url' => route_to('dashboard.auth.login'),           'active' => false],
        ];
    } elseif ($isEvent) {
        $isAgenda   = str_starts_with($currentPath, 'event/agenda');
        $isCalendar = str_starts_with($currentPath, 'event/kalender');
        $isOpenTab  = ((string) service('request')->getGet('timeline') === 'open');
        $items = [
            ['label' => 'Beranda',   'icon' => 'fas fa-home',          'url' => site_url('/'),               'active' => false],
            ['label' => 'Galeri',    'icon' => 'fas fa-th-large',      'url' => site_url('event'),           'active' => $currentPath === 'event' && ! $isOpenTab],
            ['label' => 'Mendatang', 'icon' => 'far fa-clock',         'url' => site_url('event/agenda'),    'active' => $isAgenda],
            ['label' => 'Kalender',  'icon' => 'far fa-calendar-alt',  'url' => site_url('event/kalender'),  'active' => $isCalendar],
            $isLoggedIn
                ? ['label' => 'Event Saya', 'icon' => 'fas fa-folder-open', 'url' => site_url('workspace/peserta/event-saya'), 'active' => false]
                : ['label' => 'Dibuka',     'icon' => 'fas fa-ticket-alt',  'url' => site_url('event?timeline=open'),            'active' => $isOpenTab],
        ];
    } elseif ($isBerita) {
        $isBeritaList = ($currentPath === 'berita' || str_starts_with($currentPath, 'berita/kategori'));
        if ($isBeritaList) {
            $items = [
                ['label' => 'Beranda',  'icon' => 'fas fa-home',        'url' => site_url('/'),      'active' => false],
                ['label' => 'Semua',    'icon' => 'far fa-newspaper',   'url' => site_url('berita'), 'active' => $currentPath === 'berita'],
                ['label' => 'Kategori', 'icon' => 'fas fa-sliders-h',   'type' => 'scroll_to',       'target' => '.news-ed-controls',          'active' => str_starts_with($currentPath, 'berita/kategori')],
                ['label' => 'Cari',     'icon' => 'fas fa-search',      'type' => 'scroll_focus',    'target' => '#beritaSidebarSearchInput',   'active' => false],
                ['label' => 'Menu',     'icon' => 'fas fa-bars',        'type' => 'menu',            'active' => false],
            ];
        } else {
            // News Detail
            $items = [
                ['label' => 'Berita',     'icon' => 'fas fa-arrow-left', 'url' => site_url('berita'), 'active' => false],
                ['label' => 'Daftar Isi', 'icon' => 'fas fa-list-ul',    'type' => 'scroll_to',       'target' => '#detailTocWidget', 'active' => false],
                ['label' => 'Bagikan',    'icon' => 'fas fa-share-alt',  'type' => 'share',           'active' => false],
                ['label' => 'Event',      'icon' => 'far fa-calendar-alt', 'url' => site_url('event'), 'active' => false],
                ['label' => 'Beranda',    'icon' => 'fas fa-home',       'url' => site_url('/'),      'active' => false],
            ];
        }
    } elseif ($isBungaRampai) {
        $isArtikel  = str_starts_with($currentPath, 'bunga-rampai/artikel');
        $isTemplate = str_starts_with($currentPath, 'bunga-rampai/template-dokumen');
        $items = [
            ['label' => 'Beranda',  'icon' => 'fas fa-home',        'url' => site_url('/'),                               'active' => false],
            ['label' => 'Hub',      'icon' => 'fas fa-book-reader', 'url' => site_url('bunga-rampai'),                    'active' => $currentPath === 'bunga-rampai'],
            ['label' => 'Artikel',  'icon' => 'far fa-file-alt',    'url' => site_url('bunga-rampai/artikel'),            'active' => $isArtikel],
            ['label' => 'Template', 'icon' => 'fas fa-file-download', 'url' => site_url('bunga-rampai/template-dokumen'), 'active' => $isTemplate],
            $isLoggedIn
                ? ['label' => 'Bookmark', 'icon' => 'fas fa-bookmark', 'url' => site_url('workspace/bookmark'), 'active' => false]
                : ['label' => 'Menu',     'icon' => 'fas fa-bars',     'type' => 'menu',                        'active' => false],
        ];
    } elseif ($isRegulasi) {
        $isRegList = ($currentPath === 'regulasi' || str_starts_with($currentPath, 'regulasi/kategori'));
        if ($isRegList) {
            $items = [
                ['label' => 'Beranda',  'icon' => 'fas fa-home',          'url' => site_url('/'),             'active' => false],
                ['label' => 'Regulasi', 'icon' => 'fas fa-balance-scale', 'url' => site_url('regulasi'),      'active' => true],
                ['label' => 'Cari',     'icon' => 'fas fa-search',        'type' => 'scroll_focus',           'target' => '#regulationHeroSearch', 'active' => false],
                ['label' => 'Belajar',  'icon' => 'fas fa-graduation-cap', 'url' => site_url('arena-belajar'), 'active' => false],
                ['label' => 'Menu',     'icon' => 'fas fa-bars',          'type' => 'menu',                   'active' => false],
            ];
        } else {
            // Regulation Detail
            $items = [
                ['label' => 'Regulasi', 'icon' => 'fas fa-arrow-left',    'url' => site_url('regulasi'),      'active' => false],
                ['label' => 'Bagikan',  'icon' => 'fas fa-share-alt',     'type' => 'share',                  'active' => false],
                ['label' => 'Belajar',  'icon' => 'fas fa-graduation-cap', 'url' => site_url('arena-belajar'), 'active' => false],
                ['label' => 'Beranda',  'icon' => 'fas fa-home',          'url' => site_url('/'),             'active' => false],
                ['label' => 'Menu',     'icon' => 'fas fa-bars',          'type' => 'menu',                   'active' => false],
            ];
        }
    } else {
        // Fallback pages: tentang, kontak, statistik, verifikasi-sertifikat, survei
        $items = [
            ['label' => 'Beranda',    'icon' => 'fas fa-home',           'url' => site_url('/'),                      'active' => false],
            ['label' => 'Belajar',    'icon' => 'fas fa-graduation-cap', 'url' => site_url('arena-belajar'),          'active' => false],
            ['label' => 'Sertifikat', 'icon' => 'fas fa-award',          'url' => site_url('verifikasi-sertifikat'),  'active' => $currentPath === 'verifikasi-sertifikat'],
            ['label' => 'Kontak',     'icon' => 'fas fa-headset',        'url' => site_url('kontak'),                 'active' => $currentPath === 'kontak'],
            ['label' => 'Menu',       'icon' => 'fas fa-bars',           'type' => 'menu',                            'active' => false],
        ];
    }
}
?>

<?php if ($mode === 'detail' && ! empty($mobConfig['html'])): ?>
    <?= $mobConfig['html'] ?>
<?php else: ?>
    <nav class="evt-mob-bottombar lp-mob-bottombar d-lg-none" aria-label="Navigasi Cepat Mobile">
        <?php foreach ($items as $item): ?>
            <?= $renderMobItem($item) ?>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<script>
(function () {
    document.body.classList.add('has-evt-bottombar', 'has-lp-bottombar');

    document.addEventListener('click', function (ev) {
        var focusBtn = ev.target.closest('[data-lp-mob-focus]');
        if (focusBtn) {
            var targetSel = focusBtn.getAttribute('data-lp-mob-focus');
            var el = targetSel ? document.querySelector(targetSel) : null;
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(function () { el.focus({ preventScroll: true }); }, 280);
            }
            return;
        }

        var scrollBtn = ev.target.closest('[data-lp-mob-scroll]');
        if (scrollBtn) {
            var scrollSel = scrollBtn.getAttribute('data-lp-mob-scroll');
            var targetEl = scrollSel ? document.querySelector(scrollSel) : null;
            if (targetEl) {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            return;
        }

        var shareBtn = ev.target.closest('[data-lp-mob-share]');
        if (shareBtn) {
            var title = shareBtn.getAttribute('data-share-title') || document.title;
            var url = shareBtn.getAttribute('data-share-url') || window.location.href;
            if (navigator.share) {
                navigator.share({ title: title, url: url }).catch(function () {});
            } else if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).catch(function () {});
            }
        }
    });
})();
</script>
