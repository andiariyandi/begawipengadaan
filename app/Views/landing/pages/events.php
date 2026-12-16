<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$dashboardTypes = [
    'webinar'     => 'Webinar',
    'bimtek'      => 'Bimtek',
    'workshop'    => 'Workshop',
    'sosialisasi' => 'Sosialisasi',
    'seminar'     => 'Seminar',
    'pelatihan'   => 'Pelatihan',
    'rakor'       => 'Rapat Koordinasi',
    'klinik'      => 'Klinik PBJ',
];
if (! empty($meetingTypes) && is_array($meetingTypes)) {
    $dashboardTypes = array_merge($dashboardTypes, $meetingTypes);
}
$viewMode          = $viewMode ?? 'all';
$selectedCategory  = $selectedCategory ?? '';
$selectedType      = $selectedType ?? '';
$selectedMode      = $selectedMode ?? '';
$keyword           = $keyword ?? '';
$selectedTimeline  = $selectedTimeline ?? '';
$baseTabPath       = $viewMode === 'upcoming' ? 'event/agenda' : ($viewMode === 'calendar' ? 'event/kalender' : 'event');

$buildPublicEventUrl = static function (array $overrides = [], ?string $targetPath = null) use ($baseTabPath, $selectedCategory, $selectedType, $selectedMode, $keyword, $selectedTimeline): string {
    $path = $targetPath ?? $baseTabPath;
    $params = [
        'q'        => $keyword,
        'kategori' => $selectedCategory,
        'tipe'     => $selectedType,
        'mode'     => $selectedMode,
        'timeline' => ($path === 'event/agenda') ? '' : $selectedTimeline,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $clean = array_filter($params, static fn ($v) => $v !== null && $v !== '');
    return site_url($path) . (! empty($clean) ? '?' . http_build_query($clean) : '');
};

$pageModeTitle = match ($viewMode) {
    'upcoming' => 'Agenda Mendatang <span>PBJ Lampung</span>',
    'calendar' => 'Kalender Kegiatan <span>PBJ Lampung</span>',
    default    => 'Galeri Event &amp; Agenda <span>PBJ Lampung</span>',
};

$hasExplicitTimelineFilter = ($viewMode !== 'upcoming' && $selectedTimeline !== '');
$hasAnyActiveFilter = ($keyword !== '' || $selectedCategory !== '' || $selectedType !== '' || $selectedMode !== '' || $hasExplicitTimelineFilter);
?>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact" id="event-gallery-section">
    <div class="container">

        <!-- Compact Mobile Context Bar (< 768px) -->
        <div class="evt-mob-appbar d-md-none">
            <a href="<?= site_url('/') ?>" class="evt-mob-appbar__back" aria-label="Beranda">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <span class="d-block text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">Portal Kegiatan PBJ</span>
                <p class="evt-mob-appbar__title text-truncate">
                    <?= $viewMode === 'upcoming' ? 'Agenda Mendatang' : ($viewMode === 'calendar' ? 'Kalender Event' : 'Galeri Event PBJ') ?>
                </p>
            </div>
            <a href="<?= site_url('event?timeline=open') ?>" class="evt-mob-appbar__pill">
                <span class="evt-dot is-green"></span> <?= number_format((int) ($stats['open_registration'] ?? 0)) ?> dibuka
            </a>
        </div>

        <!-- Clean Editorial Header (Zero Box & Zero Badge Clutter) -->
        <div class="evt-gal-head evt-gal-head--compact">
            <nav class="news-detail-breadcrumb-clean mb-1" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <?php if ($viewMode !== 'all' || $selectedType !== ''): ?>
                    <a href="<?= site_url('event') ?>">Event &amp; Agenda</a>
                <?php else: ?>
                    <span class="current">Event &amp; Agenda</span>
                <?php endif; ?>
                <?php if ($viewMode === 'upcoming'): ?>
                    <span class="sep">/</span>
                    <span class="current">Mendatang</span>
                <?php elseif ($viewMode === 'calendar'): ?>
                    <span class="sep">/</span>
                    <span class="current">Kalender</span>
                <?php endif; ?>
                <?php if ($selectedType !== ''): ?>
                    <span class="sep">/</span>
                    <span class="current"><?= esc($dashboardTypes[$selectedType] ?? ucfirst($selectedType)) ?></span>
                <?php endif; ?>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-7">
                    <?php
                    $evtBanner = \App\Services\Landing\LandingChromeService::getPageBanner('events');
                    $displayEvtTitle = ($viewMode === 'all' && $selectedType === '' && ! empty($evtBanner['hero_title']))
                        ? strip_tags((string) $evtBanner['hero_title'], '<span><br><strong><em>')
                        : $pageModeTitle;
                    ?>
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <h1 class="evt-gal-head__title"><?= $displayEvtTitle ?></h1>
                        <span class="evt-gal-head__count">
                            <?= number_format((int) ($stats['total_events'] ?? 0)) ?> agenda &middot;
                            <a href="<?= site_url('event?timeline=open') ?>" class="evt-gal-openlink">
                                <span class="evt-dot is-green"></span> <?= number_format((int) ($stats['open_registration'] ?? 0)) ?> dibuka
                            </a>
                            <?php if ((int) ($stats['self_paced_count'] ?? 0) > 0): ?>
                                &middot;
                                <a href="<?= site_url('event?timeline=self_paced') ?>" class="evt-gal-openlink text-primary">
                                    <span class="evt-dot is-blue"></span> <?= number_format((int) $stats['self_paced_count']) ?> mandiri terbuka
                                </a>
                            <?php endif; ?>
                        </span>
                    </div>
                    <p class="evt-gal-head__lead mb-0">
                        <?= esc(! empty($evtBanner['hero_subtitle']) ? $evtBanner['hero_subtitle'] : 'Jadwal webinar, bimbingan teknis, workshop, dan pembinaan kompetensi pengadaan Pemerintah Provinsi Lampung.') ?>
                    </p>
                </div>
                <div class="col-lg-5">
                    <form action="<?= site_url($baseTabPath) ?>" method="get" class="evt-inline-search ms-lg-auto" role="search" aria-label="Cari agenda event">
                        <i class="fas fa-search evt-inline-search__icon" aria-hidden="true"></i>
                        <input type="text" name="q" value="<?= esc($keyword) ?>" placeholder="<?= esc(! empty($evtBanner['search_placeholder']) ? $evtBanner['search_placeholder'] : 'Cari agenda, rapat kedinasan, bimtek, lokasi...') ?>" aria-label="Kata kunci pencarian event">
                        <?php if ($selectedCategory !== ''): ?>
                            <input type="hidden" name="kategori" value="<?= esc($selectedCategory) ?>">
                        <?php endif; ?>
                        <?php if ($selectedType !== ''): ?>
                            <input type="hidden" name="tipe" value="<?= esc($selectedType) ?>">
                        <?php endif; ?>
                        <?php if ($selectedMode !== ''): ?>
                            <input type="hidden" name="mode" value="<?= esc($selectedMode) ?>">
                        <?php endif; ?>
                        <?php if ($hasExplicitTimelineFilter): ?>
                            <input type="hidden" name="timeline" value="<?= esc($selectedTimeline) ?>">
                        <?php endif; ?>
                        <?php if ($keyword !== ''): ?>
                            <a href="<?= esc($buildPublicEventUrl(['q' => '']), 'attr') ?>" class="evt-inline-search__clear" title="Hapus pencarian" aria-label="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="evt-inline-search__btn">Cari</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Clean Single-Line Navigation & Theme Dropdown Strip -->
        <div class="evt-gal-controls">
            <div class="evt-view-tabs">
                <a href="<?= esc($buildPublicEventUrl(['timeline' => $viewMode === 'upcoming' ? '' : $selectedTimeline], 'event'), 'attr') ?>" class="evt-view-tab <?= $viewMode === 'all' ? 'active' : '' ?>">
                    <i class="fas fa-th-large"></i>
                    <span>Galeri</span>
                </a>
                <a href="<?= esc($buildPublicEventUrl([], 'event/agenda'), 'attr') ?>" class="evt-view-tab <?= $viewMode === 'upcoming' ? 'active' : '' ?>">
                    <i class="far fa-clock"></i>
                    <span>Mendatang</span>
                </a>
                <a href="<?= esc($buildPublicEventUrl([], 'event/kalender'), 'attr') ?>" class="evt-view-tab <?= $viewMode === 'calendar' ? 'active' : '' ?>">
                    <i class="far fa-calendar-alt"></i>
                    <span>Kalender</span>
                </a>
            </div>

            <div class="evt-dd-bar">
                <?php
                $categoryMap = ['' => 'Semua Kategori', 'event' => 'Event Umum', 'rapat' => 'Rapat Kedinasan'];
                $activeCategoryLabel = $categoryMap[$selectedCategory] ?? 'Semua Kategori';
                ?>
                <div class="dropdown evt-dd">
                    <button type="button"
                        class="evt-dd-btn <?= $selectedCategory !== '' ? 'is-filtered' : '' ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fas fa-layer-group text-primary evt-dd-btn__ico"></i>
                        <span><?= esc($activeCategoryLabel) ?></span>
                        <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                        <?php foreach ($categoryMap as $cKey => $cLabel): ?>
                            <li>
                                <a class="evt-dd-item <?= $selectedCategory === $cKey ? 'is-active' : '' ?>" href="<?= esc($buildPublicEventUrl(['kategori' => $cKey]), 'attr') ?>">
                                    <span><?= esc($cLabel) ?></span>
                                    <?php if ($selectedCategory === $cKey): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php $activeTypeLabel = $selectedType !== '' ? ($dashboardTypes[$selectedType] ?? ucfirst($selectedType)) : 'Semua Tipe'; ?>
                <div class="dropdown evt-dd">
                    <button type="button"
                        class="evt-dd-btn <?= $selectedType !== '' ? 'is-filtered' : '' ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fas fa-tags text-warning evt-dd-btn__ico"></i>
                        <span><?= esc($activeTypeLabel) ?></span>
                        <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                        <li>
                            <a class="evt-dd-item <?= $selectedType === '' ? 'is-active' : '' ?>" href="<?= esc($buildPublicEventUrl(['tipe' => '']), 'attr') ?>">
                                <span>Semua Tipe</span>
                                <span class="evt-dd-num"><?= (int) ($stats['total_events'] ?? 0) ?></span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <?php foreach ($dashboardTypes as $tKey => $tLabel): ?>
                            <li>
                                <a class="evt-dd-item <?= $selectedType === $tKey ? 'is-active' : '' ?>" href="<?= esc($buildPublicEventUrl(['tipe' => $tKey]), 'attr') ?>">
                                    <span><?= esc($tLabel) ?></span>
                                    <span class="evt-dd-num"><?= (int) ($typeCounts[$tKey] ?? 0) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php
                $modeMap = ['online' => 'Online', 'offline' => 'Offline', 'hybrid' => 'Hybrid'];
                $activeModeLabel = $selectedMode !== '' ? ($modeMap[$selectedMode] ?? ucfirst($selectedMode)) : 'Semua Moda';
                ?>
                <div class="dropdown evt-dd">
                    <button type="button"
                        class="evt-dd-btn <?= $selectedMode !== '' ? 'is-filtered' : '' ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fas fa-broadcast-tower text-info evt-dd-btn__ico"></i>
                        <span><?= esc($activeModeLabel) ?></span>
                        <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                        <li>
                            <a class="evt-dd-item <?= $selectedMode === '' ? 'is-active' : '' ?>" href="<?= esc($buildPublicEventUrl(['mode' => '']), 'attr') ?>">
                                <span>Semua Moda</span>
                                <?php if ($selectedMode === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                            </a>
                        </li>
                        <?php foreach ($modeMap as $mKey => $mLabel): ?>
                            <li>
                                <a class="evt-dd-item <?= $selectedMode === $mKey ? 'is-active' : '' ?>" href="<?= esc($buildPublicEventUrl(['mode' => $mKey]), 'attr') ?>">
                                    <span><?= esc($mLabel) ?></span>
                                    <?php if ($selectedMode === $mKey): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php if ($viewMode !== 'upcoming'):
                    $timelineMap = [
                        'open'       => 'Pendaftaran Buka',
                        'self_paced' => 'Mandiri Terbuka',
                        'upcoming'   => 'Akan Datang',
                        'past'       => 'Sudah Selesai',
                    ];
                    $activeTimelineLabel = $selectedTimeline !== '' ? ($timelineMap[$selectedTimeline] ?? ucfirst($selectedTimeline)) : 'Semua Status';
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button"
                            class="evt-dd-btn <?= $selectedTimeline !== '' ? 'is-filtered' : '' ?>"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="far fa-check-circle text-success evt-dd-btn__ico"></i>
                            <span><?= esc($activeTimelineLabel) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li>
                                <a class="evt-dd-item <?= $selectedTimeline === '' ? 'is-active' : '' ?>" href="<?= esc($buildPublicEventUrl(['timeline' => '']), 'attr') ?>">
                                    <span>Semua Status</span>
                                    <?php if ($selectedTimeline === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                </a>
                            </li>
                            <?php foreach ($timelineMap as $tlKey => $tlLabel): ?>
                                <li>
                                    <a class="evt-dd-item <?= $selectedTimeline === $tlKey ? 'is-active' : '' ?>" href="<?= esc($buildPublicEventUrl(['timeline' => $tlKey]), 'attr') ?>">
                                        <span><?= esc($tlLabel) ?></span>
                                        <?php if ($selectedTimeline === $tlKey): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($hasAnyActiveFilter): ?>
                    <a href="<?= site_url($baseTabPath) ?>" class="evt-gal-reset" title="Reset semua filter">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($viewMode === 'calendar'): ?>
            <?php
            $calArchive = $calendarArchiveGrouped ?? [];
            $renderCalGroup = static function (array $groupedMonths, string $anchorPrefix = 'cal-'): void {
                foreach ($groupedMonths as $monthName => $cEvents):
                    $monthAnchorId = $anchorPrefix . preg_replace('/[^a-z0-9]+/', '-', strtolower($monthName));
            ?>
                    <div class="evt-calendar-month-header" id="<?= esc($monthAnchorId, 'attr') ?>">
                        <div>
                            <i class="fas fa-calendar-check text-primary me-2"></i>
                            <span><?= esc($monthName) ?></span>
                        </div>
                        <span class="text-xs fw-bold text-slate-500">
                            <?= count($cEvents) ?> Kegiatan
                        </span>
                    </div>
                    <div class="d-grid gap-2 mb-4">
                        <?php foreach ($cEvents as $ce):
                            $ceStart      = ! empty($ce['start_at']) ? strtotime($ce['start_at']) : time();
                            $cePast       = ! empty($ce['is_past']);
                            $ceRegOpen    = ! empty($ce['is_reg_open']);
                            $ceSelfPaced  = ! empty($ce['is_self_paced']);
                            $ceStateClass = $ceRegOpen ? 'is-open' : ($cePast ? 'is-past' : 'is-soon');
                            $ceDotClass   = $ceSelfPaced ? 'is-blue' : ($ceRegOpen ? 'is-green' : ($cePast ? 'is-slate' : 'is-amber'));
                        ?>
                            <div class="evt-timeline-item evt-timeline-item--<?= $ceStateClass ?>">
                                <div class="d-flex align-items-center gap-3" style="min-width: 145px;">
                                    <div class="evt-timeline-datebox">
                                        <strong class="day"><?= date('d', $ceStart) ?></strong>
                                        <small class="month"><?= esc($ce['month_short'] ?? date('M', $ceStart)) ?></small>
                                    </div>
                                    <div class="text-xs text-muted">
                                        <span class="d-block fw-bold text-dark"><?= date('H:i', $ceStart) ?> WIB</span>
                                        <span class="text-slate-500 fw-semibold"><?= esc(ucfirst((string) $ce['mode'])) ?></span>
                                    </div>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="evt-status-inline mb-1">
                                        <span class="evt-dot <?= $ceDotClass ?>"></span>
                                        <span class="st-text"><?= esc($ce['status_label'] ?? ($cePast ? 'Selesai' : 'Terjadwal')) ?></span>
                                        <span class="sep">&middot;</span>
                                        <span class="type-text"><?= esc($ce['type_label'] ?? $ce['type']) ?></span>
                                        <?php if (($ce['event_category'] ?? 'event') === 'rapat'): ?>
                                            <span class="sep">&middot;</span>
                                            <?php if (($ce['meeting_access_type'] ?? 'open') === 'closed'): ?>
                                                <span class="text-warning-emphasis fw-bold"><i class="fas fa-lock me-1"></i>Rapat Tertutup · Butuh Kode</span>
                                            <?php else: ?>
                                                <span class="text-primary fw-bold"><i class="fas fa-handshake me-1"></i>Rapat Terbuka</span>
                                            <?php endif; ?>
                                        <?php elseif (! empty($ce['certificate_enabled'])): ?>
                                            <span class="sep">&middot;</span>
                                            <span class="cert-text"><i class="fas fa-certificate"></i> E-Sertifikat</span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="h6 fw-bold mb-1">
                                        <a href="<?= site_url('event/' . $ce['slug']) ?>" class="text-dark text-decoration-none">
                                            <?= esc($ce['title']) ?>
                                        </a>
                                    </h3>
                                    <div class="text-xs text-muted text-truncate">
                                        <i class="fas fa-map-marker-alt text-danger me-1"></i> <?= esc($ce['location_display'] ?? ($ce['location'] ?: 'Daring / Platform Online')) ?>
                                    </div>
                                </div>
                                <div class="flex-shrink-0 d-flex align-items-center gap-1">
                                    <a href="<?= route_to('public.events.ics', $ce['slug']) ?>" class="btn btn-sm btn-outline-secondary radius-8 px-2 evt-cal-ics-btn" title="Simpan ke Kalender (.ics)" aria-label="Simpan ke Kalender (.ics)">
                                        <i class="far fa-calendar-plus"></i>
                                    </a>
                                    <?php
                                    $isCalMeeting    = ($ce['event_category'] ?? 'event') === 'rapat';
                                    $isCalFinished   = strtolower((string) ($ce['status'] ?? '')) === 'finished';
                                    $ceCanDaftar     = $ceRegOpen && (empty($ce['capacity']) || (int) $ce['capacity'] <= 0 || ($ce['status'] ?? '') !== 'full' || ! empty($ce['waitlist_enabled']));
                                    $ceMtgCanEnter   = $isCalMeeting && (! $isCalFinished || $ceRegOpen);
                                    $ceCtaLabel      = $isCalMeeting
                                        ? ($ceMtgCanEnter ? (($ce['meeting_access_type'] ?? 'open') === 'closed' ? 'Kode Rapat' : 'Masuk Rapat') : 'Arsip Rapat')
                                        : ($ceCanDaftar ? 'Daftar' : 'Detail');
                                    ?>
                                    <a href="<?= site_url('event/' . $ce['slug']) ?>" class="btn btn-sm <?= ($ceCanDaftar || $ceMtgCanEnter) ? 'btn-primary' : 'btn-outline-primary' ?> radius-8 px-3 fw-bold">
                                        <?= $ceCtaLabel ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
            <?php
                endforeach;
            };
            ?>
            <!-- CLEAN CALENDAR TIMELINE (CURRENT & UPCOMING MONTHS FIRST) -->
            <?php if (empty($calendarGrouped) && empty($calArchive)): ?>
                <div class="berita-empty mt-4">
                    <div class="berita-empty__icon"><i class="fas fa-calendar-times"></i></div>
                    <h2 class="berita-empty__title">Belum Ada Agenda di Kalender</h2>
                    <p class="berita-empty__desc">
                        Tidak ditemukan kegiatan untuk filter yang dipilih pada kalender agenda PBJ Lampung.
                    </p>
                    <a href="<?= site_url('event/kalender') ?>" class="berita-cta__btn" style="background: var(--berita-blue-500); color: #ffffff;">
                        <i class="fas fa-rotate-left"></i>
                        <span>Tampilkan Semua Bulan</span>
                    </a>
                </div>
            <?php else: ?>
                <?php if (! empty($calendarGrouped)): ?>
                    <div class="evt-calendar-anchors mb-3">
                        <span class="evt-filter-group__label"><i class="far fa-calendar text-primary"></i> Bulan Aktif &amp; Mendatang:</span>
                        <?php foreach ($calendarGrouped as $mName => $mEvents):
                            $mSlug = 'cal-' . preg_replace('/[^a-z0-9]+/', '-', strtolower($mName));
                        ?>
                            <a href="#<?= esc($mSlug, 'attr') ?>" class="evt-cal-jumplink">
                                <?= esc($mName) ?> (<?= count($mEvents) ?>)
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php $renderCalGroup($calendarGrouped); ?>
                <?php else: ?>
                    <div class="alert alert-light border rounded-3 small text-muted mb-3">
                        <i class="far fa-calendar-check text-primary me-1"></i>Belum ada jadwal bulan mendatang yang sesuai filter. Lihat arsip kegiatan di bawah ini.
                    </div>
                <?php endif; ?>

                <?php if (! empty($calArchive)): ?>
                    <details class="mt-3 p-3 rounded-3 border bg-light" <?= empty($calendarGrouped) ? 'open' : '' ?>>
                        <summary class="fw-bold text-dark small cursor-pointer d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-history text-secondary me-2"></i>Arsip Kegiatan Lampau (<?= count($calArchive) ?> Bulan)</span>
                            <span class="text-muted fw-normal">Klik untuk lihat / sembunyikan</span>
                        </summary>
                        <div class="mt-3">
                            <?php $renderCalGroup($calArchive, 'cal-arch-'); ?>
                        </div>
                    </details>
                <?php endif; ?>
            <?php endif; ?>

        <?php else: ?>
            <!-- CLEAN 4-COLUMN GALLERY GRID (TYPOGRAPHY-FIRST, ZERO BADGE CLUTTER) -->
            <?php if (empty($items)): ?>
                <div class="berita-empty mt-4">
                    <div class="berita-empty__icon"><i class="fas fa-calendar-times"></i></div>
                    <h2 class="berita-empty__title">Tidak Ada Kegiatan yang Sesuai</h2>
                    <p class="berita-empty__desc">
                        Coba ubah filter atau kata kunci pencarian untuk melihat agenda kegiatan PBJ Provinsi Lampung lainnya.
                    </p>
                    <a href="<?= site_url($baseTabPath) ?>" class="berita-cta__btn" style="background: var(--berita-blue-500); color: #ffffff;">
                        <i class="fas fa-arrow-left"></i>
                        <span>Lihat Semua Agenda</span>
                    </a>
                </div>
            <?php else: ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($items as $item):
                        $cap = (int) ($item['capacity'] ?? 0);
                        $reg = (int) ($item['registered'] ?? 0);
                        $quotaPct = ($cap > 0) ? min(100, (int) round(($reg / $cap) * 100)) : 0;

                        if (! empty($item['is_self_paced'])) {
                            $dotClass   = 'is-blue';
                            $cardTone   = 'evt-gal-card--info';
                            $statusWord = 'Mandiri Buka';
                        } elseif (! empty($item['is_reg_open'])) {
                            if ($cap > 0 && $item['remaining'] <= 0) {
                                $dotClass   = ! empty($item['waitlist_enabled']) ? 'is-amber' : 'is-slate';
                                $cardTone   = ! empty($item['waitlist_enabled']) ? 'evt-gal-card--amber' : 'evt-gal-card--closed';
                                $statusWord = ! empty($item['waitlist_enabled']) ? 'Waitlist' : 'Penuh';
                            } else {
                                $dotClass   = 'is-green';
                                $cardTone   = 'evt-gal-card--open';
                                $statusWord = ! empty($item['is_past']) ? 'Susulan Buka' : 'Dibuka';
                            }
                        } elseif (($item['status'] ?? '') === 'coming_soon' || (! empty($item['registration_open_at']) && strtotime($item['registration_open_at']) > time())) {
                            $dotClass   = 'is-amber';
                            $cardTone   = 'evt-gal-card--amber';
                            $statusWord = 'Segera';
                        } elseif (empty($item['is_past']) && ! empty($item['registration_close_at']) && strtotime((string) $item['registration_close_at']) < time()) {
                            $dotClass   = 'is-slate';
                            $cardTone   = 'evt-gal-card--closed';
                            $statusWord = 'Daftar Tutup';
                        } else {
                            $dotClass   = 'is-slate';
                            $cardTone   = 'evt-gal-card--closed';
                            $statusWord = ! empty($item['is_past']) ? 'Selesai' : 'Daftar Tutup';
                        }

                        if (! empty($item['is_self_paced'])) {
                            $quotaLabel = 'Belajar Mandiri';
                        } elseif (! empty($item['is_reg_open'])) {
                            if ($item['is_unlimited']) {
                                $quotaLabel = 'Kuota Terbuka';
                            } elseif ($item['remaining'] > 0) {
                                $quotaLabel = 'Sisa ' . number_format((int) $item['remaining']) . ' Kursi';
                            } else {
                                $quotaLabel = ! empty($item['waitlist_enabled']) ? 'Waitlist' : 'Kuota Penuh';
                            }
                        } elseif ($item['is_past']) {
                            $quotaLabel = number_format($reg) . ' Peserta';
                        } else {
                            $quotaLabel = 'Terjadwal';
                        }
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                                <a href="<?= site_url('event/' . $item['slug']) ?>" class="evt-gal-card__media">
                                    <?php if (! empty($item['cover_url'])): ?>
                                        <img src="<?= esc($item['cover_url']) ?>"
                                            alt="<?= esc($item['title']) ?>"
                                            loading="lazy"
                                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern" style="display: none;">
                                            <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                            <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                            <div class="evt-gal-date" aria-hidden="true">
                                                <span class="day"><?= esc($item['start_day']) ?></span>
                                                <span class="mon"><?= esc($item['start_month']) ?></span>
                                            </div>
                                            <div class="evt-card-placeholder__icon"><i class="far fa-calendar-check"></i></div>
                                            <strong class="evt-card-placeholder__brand"><?= esc($item['type_label']) ?></strong>
                                            <small class="evt-card-placeholder__sub">BegawiPengadaan</small>
                                        </div>
                                    <?php else: ?>
                                        <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern">
                                            <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                            <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                            <div class="evt-gal-date" aria-hidden="true">
                                                <span class="day"><?= esc($item['start_day']) ?></span>
                                                <span class="mon"><?= esc($item['start_month']) ?></span>
                                            </div>
                                            <div class="evt-card-placeholder__icon"><i class="far fa-calendar-check"></i></div>
                                            <strong class="evt-card-placeholder__brand"><?= esc($item['type_label']) ?></strong>
                                            <small class="evt-card-placeholder__sub">BegawiPengadaan</small>
                                        </div>
                                    <?php endif; ?>
                                </a>

                                <div class="evt-gal-card__body">
                                    <div class="evt-gal-card__meta">
                                        <span class="evt-status-inline">
                                            <span class="evt-dot <?= $dotClass ?>"></span>
                                            <span class="st-text"><?= esc($statusWord) ?></span>
                                            <span class="sep">&middot;</span>
                                            <span class="type-text"><?= esc($item['type_label']) ?></span>
                                        </span>
                                        <div class="d-inline-flex align-items-center gap-1 flex-shrink-0">
                                            <?php if (($item['event_category'] ?? 'event') === 'rapat'): ?>
                                                <?php if (($item['meeting_access_type'] ?? 'open') === 'closed'): ?>
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0" style="font-size:10px;" title="Rapat Tertutup — Butuh Kode Rapat / QR Rapat">
                                                        <i class="fas fa-lock me-1"></i>Butuh Kode
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0" style="font-size:10px;" title="Rapat Kedinasan Terbuka">
                                                        <i class="fas fa-handshake me-1"></i>Rapat
                                                    </span>
                                                <?php endif; ?>
                                            <?php elseif (! empty($item['certificate_enabled'])): ?>
                                                <span class="evt-gal-card__cert" title="E-Sertifikat Digital Resmi">
                                                    <i class="fas fa-certificate"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <h2 class="evt-gal-card__title" title="<?= esc($item['title']) ?>">
                                        <a href="<?= site_url('event/' . $item['slug']) ?>">
                                            <?= esc($item['title']) ?>
                                        </a>
                                    </h2>

                                    <div class="evt-gal-card__facts">
                                        <div class="evt-gal-card__fact">
                                            <i class="far fa-clock text-primary"></i>
                                            <span class="text-truncate"><?= esc($item['start_date']) ?> &middot; <?= esc(substr((string) $item['time_range'], 0, 5)) ?> WIB</span>
                                        </div>
                                        <div class="evt-gal-card__fact" title="<?= esc($item['location']) ?>">
                                            <i class="fas fa-map-marker-alt text-danger"></i>
                                            <?php
                                            $rawLocCard = trim((string) ($item['location_raw'] ?? ''));
                                            if ($item['mode'] === 'online') {
                                                if ($rawLocCard !== '') {
                                                    $cardModeText = stripos($rawLocCard, 'daring') === 0 || stripos($rawLocCard, 'online') === 0
                                                        ? $rawLocCard
                                                        : 'Online · ' . $rawLocCard;
                                                } else {
                                                    $cardModeText = 'Online · ' . ($item['platform_label'] ?? 'Platform Online');
                                                }
                                            } else {
                                                $cardModeText = ucfirst((string) $item['mode']) . ' · ' . $item['location'];
                                            }
                                            ?>
                                            <span class="text-truncate"><?= esc($cardModeText) ?></span>
                                        </div>
                                        <?php if (! empty($item['summary'])): ?>
                                            <p class="evt-gal-card__mobsummary d-md-none mb-0">
                                                <?= esc($item['summary']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (! $item['is_unlimited'] && $cap > 0 && (! $item['is_past'] || ! empty($item['is_reg_open']))): ?>
                                        <div class="evt-gal-microbar" aria-hidden="true">
                                            <div class="evt-gal-microbar__fill <?= $quotaPct >= 90 ? 'is-full' : '' ?>" style="width: <?= $quotaPct ?>%;"></div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="evt-gal-card__footer">
                                        <span class="evt-gal-card__quota"><?= esc($quotaLabel) ?></span>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <?= view('landing/components/bookmark_button', [
                                                'type'     => 'event',
                                                'id'       => (int) ($item['id'] ?? 0),
                                                'title'    => $item['title'] ?? null,
                                                'size'     => 'sm',
                                                'iconOnly' => true,
                                            ]) ?>
                                            <?php
                                            $isCardMeeting    = ($item['event_category'] ?? 'event') === 'rapat';
                                            $isCardFinished   = strtolower((string) ($item['status'] ?? '')) === 'finished';
                                            $cardCanDaftar    = ! empty($item['is_reg_open']) && ($item['is_unlimited'] || ((int) ($item['remaining'] ?? 0)) > 0 || ! empty($item['waitlist_enabled']));
                                            $cardMtgCanEnter  = $isCardMeeting && (! $isCardFinished || ! empty($item['is_reg_open']));
                                            $cardCtaLabel     = $isCardMeeting
                                                ? ($cardMtgCanEnter ? (($item['meeting_access_type'] ?? 'open') === 'closed' ? 'Kode Rapat' : 'Masuk Rapat') : 'Arsip Rapat')
                                                : ($cardCanDaftar ? 'Daftar' : 'Detail');
                                            ?>
                                            <a href="<?= site_url('event/' . $item['slug']) ?>" class="evt-gal-cta <?= ($cardCanDaftar || $cardMtgCanEnter) ? 'is-primary' : '' ?>">
                                                <span><?= $cardCtaLabel ?></span>
                                                <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Clean Centered Pagination -->
                <?php if ($totalPages > 1): ?>
                    <?php
                    $queryParams = [];
                    if ($keyword !== '') $queryParams['q'] = $keyword;
                    if ($selectedCategory !== '') $queryParams['kategori'] = $selectedCategory;
                    if ($selectedType !== '') $queryParams['tipe'] = $selectedType;
                    if ($selectedMode !== '') $queryParams['mode'] = $selectedMode;
                    if ($hasExplicitTimelineFilter) $queryParams['timeline'] = $selectedTimeline;
                    $buildEvtUrl = static function (int $p) use ($queryParams) {
                        $params = array_merge($queryParams, ['page' => $p]);
                        return current_url() . '?' . http_build_query($params);
                    };
                    ?>
                    <div class="berita-pagination mt-4">
                        <div class="berita-pagination__info">
                            Halaman <strong><?= (int) $currentPage ?></strong> dari <strong><?= (int) $totalPages ?></strong> &middot; <strong><?= number_format((int) ($totalItems ?? 0)) ?></strong> agenda
                        </div>
                        <nav class="berita-pagination__list" aria-label="Navigasi Halaman Event">
                            <a href="<?= $currentPage <= 1 ? '#' : esc($buildEvtUrl(max(1, $currentPage - 1)), 'attr') ?>"
                                class="berita-pgbtn <?= $currentPage <= 1 ? 'is-disabled' : '' ?>"
                                <?= $currentPage <= 1 ? 'aria-disabled="true" tabindex="-1" onclick="return false;"' : '' ?>
                                aria-label="Sebelumnya">
                                <i class="fas fa-chevron-left"></i>
                                <span class="d-none d-sm-inline">Sebelumnya</span>
                            </a>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $currentPage - 1 && $p <= $currentPage + 1)): ?>
                                    <a href="<?= esc($buildEvtUrl($p), 'attr') ?>"
                                        class="berita-pgbtn <?= $p === $currentPage ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === 2 && $currentPage > 3): ?>
                                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                                <?php elseif ($p === $totalPages - 1 && $currentPage < $totalPages - 2): ?>
                                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <a href="<?= $currentPage >= $totalPages ? '#' : esc($buildEvtUrl(min($totalPages, $currentPage + 1)), 'attr') ?>"
                                class="berita-pgbtn <?= $currentPage >= $totalPages ? 'is-disabled' : '' ?>"
                                <?= $currentPage >= $totalPages ? 'aria-disabled="true" tabindex="-1" onclick="return false;"' : '' ?>
                                aria-label="Berikutnya">
                                <span class="d-none d-sm-inline">Berikutnya</span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</section>

<?= $this->endSection() ?>
