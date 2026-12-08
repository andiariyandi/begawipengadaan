<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-learning.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-learning.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-learning.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
helper(['text', 'url']);
$catalogType = (string) ($catalogType ?? 'classes');
$item        = $item ?? [];
$itemTitle   = (string) ($itemTitle ?? ($item['title'] ?? ($item['name'] ?? 'Detail Arena Belajar')));
$isLoggedIn   = session()->get('isLoggedIn') === true;
$enrollStatus = $item['enrollment_status'] ?? null;

$resolveMediaUrl = static function (?string $raw, ?string $fallback = null): ?string {
    $raw = trim((string) $raw);
    if ($raw === '') {
        return $fallback;
    }
    if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
        return $raw;
    }
    $rel = ltrim($raw, '/');
    if (preg_match('#^(?:index\.php/)?file/(\d+)$#', $rel, $m)) {
        return site_url('file/' . $m[1]);
    }
    return base_url($rel);
};

$renderPagerFromCi = static function ($pager, string $group, string $zoneId, string $unitLabel): void {
    if (! $pager) {
        return;
    }
    if ($pager->getPageCount($group) <= 1 && $pager->getPageCount('default') > 1) {
        $group = 'default';
    }
    $currentPage = max(1, (int) $pager->getCurrentPage($group));
    $totalPages  = max(1, (int) $pager->getPageCount($group));
    $totalItems  = (int) $pager->getTotal($group);
    if ($totalPages <= 1) {
        return;
    }
    ?>
    <div class="berita-pagination mt-3">
        <div class="berita-pagination__info">
            Halaman <strong><?= $currentPage ?></strong> dari <strong><?= $totalPages ?></strong> &middot; <strong><?= number_format($totalItems) ?></strong> <?= esc($unitLabel) ?>
        </div>
        <nav class="berita-pagination__list" aria-label="Navigasi <?= esc($unitLabel) ?>">
            <a href="<?= esc($pager->getPageURI(max(1, $currentPage - 1), $group) . '#' . $zoneId, 'attr') ?>"
               class="berita-pgbtn <?= $currentPage <= 1 ? 'is-disabled' : '' ?>"
               <?= $currentPage <= 1 ? 'aria-disabled="true"' : '' ?>>
                <i class="fas fa-chevron-left"></i>
            </a>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === 1 || $p === $totalPages || ($p >= $currentPage - 1 && $p <= $currentPage + 1)): ?>
                    <a href="<?= esc($pager->getPageURI($p, $group) . '#' . $zoneId, 'attr') ?>"
                       class="berita-pgbtn <?= $p === $currentPage ? 'is-active' : '' ?>">
                        <?= $p ?>
                    </a>
                <?php elseif ($p === 2 && $currentPage > 3): ?>
                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                <?php elseif ($p === $totalPages - 1 && $currentPage < $totalPages - 2): ?>
                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                <?php endif; ?>
            <?php endfor; ?>
            <a href="<?= esc($pager->getPageURI(min($totalPages, $currentPage + 1), $group) . '#' . $zoneId, 'attr') ?>"
               class="berita-pgbtn <?= $currentPage >= $totalPages ? 'is-disabled' : '' ?>"
               <?= $currentPage >= $totalPages ? 'aria-disabled="true"' : '' ?>>
                <i class="fas fa-chevron-right"></i>
            </a>
        </nav>
    </div>
    <?php
};

$shareUrl = current_url();

// ============================================================================
// CONTEXTUAL DATA SETUP PER ENTITY TYPE
// ============================================================================
if ($catalogType === 'classes') {
    $classesTitle    = (string) ($item['name'] ?? $itemTitle);
    $courseTitle     = (string) ($item['course_title'] ?? 'Course PBJ');
    $programTitle    = (string) ($item['program_title'] ?? 'Kurikulum PBJ');
    $trainers        = $item['trainers'] ?? [];
    $modules         = $modules ?? [];
    $otherClasses    = $otherClasses ?? [];
    $capacity         = (int) ($item['capacity'] ?? 0);
    $enrolledCount    = (int) ($item['enrolled_count'] ?? 0);
    $remainingQuota   = isset($item['remaining_quota']) ? (int) $item['remaining_quota'] : max(0, $capacity - $enrolledCount);
    $quotaPct         = $capacity > 0 ? min(100, (int) round(($enrolledCount / $capacity) * 100)) : 0;
    $classWin         = \App\Services\LearningService::evaluateClassWindow($item, $enrolledCount);
    $enrollable       = (bool) $classWin['can_enroll'];
    $isOngoing        = ($classWin['period_state'] === 'ongoing');
    $stageTone        = $enrollable ? ($isOngoing ? 'lrn-stage--active' : 'lrn-stage--upcoming') : 'lrn-stage--closed';
    $statusPill       = match ($classWin['reg_state']) {
        'open'     => $isOngoing ? 'evt-d-pill--green' : 'evt-d-pill--blue',
        'upcoming' => 'evt-d-pill--blue',
        'full'     => 'evt-d-pill--amber',
        default    => 'evt-d-pill--slate',
    };
    $statusLabel      = match ($classWin['reg_state']) {
        'open'     => 'Pendaftaran Dibuka',
        'upcoming' => 'Segera Dibuka',
        'full'     => 'Kuota Penuh',
        default    => 'Pendaftaran Ditutup',
    };
    $startDate        = ! empty($item['start_at']) ? date('d M Y', strtotime((string) $item['start_at'])) : 'Fleksibel';
    $endDate          = ! empty($item['end_at']) ? date('d M Y', strtotime((string) $item['end_at'])) : '-';
    $regOpen          = $classWin['reg_open_human'];
    $regClose         = $classWin['reg_close_human'];
    $passingGrade    = (float) ($item['passing_grade'] ?? 70);
    $quizWeight      = (float) ($item['quiz_weight'] ?? 40);
    $assignmentWeight = (float) ($item['assignment_weight'] ?? 0);
    $postTestWeight  = (float) ($item['post_test_weight'] ?? 60);
    $methodStr       = match ($item['delivery_mode'] ?? ($item['learning_method'] ?? 'online')) {
        'offline' => 'Tatap Muka',
        'hybrid'  => 'Hybrid LMS',
        default   => 'Online LMS',
    };
    $coverImg        = $resolveMediaUrl(! empty($item['cover_url']) ? $item['cover_url'] : ($item['course_cover_url'] ?? ''), base_url('assets/main/images/resources/course-details-img-1.jpg'));
    $durationText    = format_learning_jp($item['duration_minutes'] ?? 180);
    $crumbParentUrl  = site_url('arena-belajar/kelas');
    $crumbParentLbl  = 'Kelas & Batch';
    $entityHeading   = $classesTitle;
    $entitySub       = $courseTitle . ' — ' . $programTitle;
    $sealTitle       = $capacity > 0 ? number_format($remainingQuota) . ' / ' . number_format($capacity) . ' Kursi' : 'Kuota Terbuka';
    $sealMeta        = $startDate . ($endDate !== '-' ? ' s/d ' . $endDate : '');
} elseif ($catalogType === 'courses') {
    $classes         = $classes ?? [];
    $modules         = $modules ?? [];
    $trainers        = $trainers ?? [];
    $relatedCourses  = $relatedCourses ?? [];
    $levelVal        = strtolower((string) ($item['level'] ?? 'basic'));
    $lvlMap          = ['basic' => 'Tingkat Dasar', 'intermediate' => 'Tingkat Menengah', 'advanced' => 'Tingkat Lanjutan'];
    $levelLabel      = $lvlMap[$levelVal] ?? ucfirst($levelVal);
    $durationText    = format_learning_jp($item['duration_minutes'] ?? null);
    $stageTone       = 'lrn-stage--active';
    $statusPill      = 'evt-d-pill--blue';
    $statusLabel     = $levelLabel;
    $coverImg        = $resolveMediaUrl($item['cover_url'] ?? '', base_url('assets/main/images/resources/course-details-img-1.jpg'));
    $crumbParentUrl  = site_url('arena-belajar/course');
    $crumbParentLbl  = 'Course PBJ';
    $entityHeading   = (string) ($item['title'] ?? $itemTitle);
    $entitySub       = (string) ($item['summary'] ?? 'Pelajari modul terstruktur Pengadaan Barang/Jasa Pemerintah.');
    $sealTitle       = (int) ($totalClasses ?? count($classes)) . ' Batch Tersedia';
    $sealMeta        = $durationText . ' · Hybrid / Daring';
} elseif ($catalogType === 'programs') {
    $courses         = $courses ?? [];
    $classes         = $classes ?? [];
    $trainers        = $trainers ?? [];
    $stageTone       = 'lrn-stage--active';
    $statusPill      = 'evt-d-pill--green';
    $statusLabel     = 'Kurikulum Berjenjang';
    $coverImg        = $resolveMediaUrl($item['cover_url'] ?? '', base_url('assets/main/images/resources/course-details-img-1.jpg'));
    $crumbParentUrl  = site_url('arena-belajar/program');
    $crumbParentLbl  = 'Program PBJ';
    $entityHeading   = (string) ($item['title'] ?? $itemTitle);
    $entitySub       = (string) ($item['summary'] ?? 'Rumpun kurikulum pengembangan kompetensi pengadaan barang/jasa terpadu.');
    $sealTitle       = (int) ($totalCourses ?? count($courses)) . ' Course Terhubung';
    $sealMeta        = count($classes) . ' Batch Kelas · ' . number_format((int) ($enrolled_count ?? 0)) . ' Peserta';
} elseif ($catalogType === 'trainers') {
    $classes         = $classes ?? $item['detailedClasses'] ?? [];
    $coursesTaught   = $coursesTaught ?? $item['coursesTaught'] ?? [];
    $totalStudents   = (int) ($totalStudents ?? $item['total_students'] ?? 0);
    $otherTrainers   = $otherTrainers ?? [];
    $trainerName     = (string) ($item['name'] ?? $item['title'] ?? $itemTitle);
    $profType        = strtolower((string) ($item['profile_type'] ?? 'public'));
    $profLabel       = $profType === 'asn' ? 'ASN Pemerintah / UKPBJ' : 'Praktisi & Fasilitator PBJ';
    $avatarIdx       = (((int) ($item['id'] ?? 1)) % 5) + 1;
    $coverImg        = base_url("assets/main/images/resources/course-list-client-img-{$avatarIdx}.jpg");
    $stageTone       = 'lrn-stage--active';
    $statusPill      = 'evt-d-pill--green';
    $statusLabel     = 'Fasilitator Aktif';
    $crumbParentUrl  = site_url('arena-belajar/pengajar');
    $crumbParentLbl  = 'Instruktur & Pengajar';
    $entityHeading   = $trainerName;
    $entitySub       = $profLabel . (! empty($item['username']) ? ' (@' . $item['username'] . ')' : '');
    $sealTitle       = count($classes) . ' Batch Diampu';
    $sealMeta        = count($coursesTaught) . ' Course · ' . number_format($totalStudents) . ' Peserta';
} else {
    $crumbParentUrl = site_url('arena-belajar');
    $crumbParentLbl = 'Arena Belajar';
    $stageTone      = 'lrn-stage--upcoming';
    $statusPill     = 'evt-d-pill--blue';
    $statusLabel    = 'Arena Belajar';
    $coverImg       = base_url('assets/main/images/resources/course-details-img-1.jpg');
    $entityHeading  = $itemTitle;
    $entitySub      = 'Pusat Pembelajaran PBJ Pemerintah Provinsi Lampung.';
    $sealTitle      = 'BegawiPengadaan';
    $sealMeta       = 'Pembelajaran Terverifikasi';
}
?>

<section class="evt-detail-section evt-d-section evt-d-section--compact lrn-detail-section">
    <div class="container">

        <!-- Breadcrumb (Hidden on Mobile < 768px via Event Benchmark) -->
        <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <a href="<?= site_url('arena-belajar') ?>">Arena Belajar</a>
            <span class="sep">/</span>
            <a href="<?= esc($crumbParentUrl, 'attr') ?>"><?= esc($crumbParentLbl) ?></a>
            <span class="sep">/</span>
            <span class="current text-truncate"><?= esc(mb_strimwidth($entityHeading, 0, 48, '...')) ?></span>
        </nav>

        <!-- ================================================================
             UNIFIED PRECISION HEADER DETAIL CARD + ACTION BOX
             ================================================================ -->
        <?php
        $stageMetrics = [];
        $stageSummary = '';

        if ($catalogType === 'classes') {
            $regScheduleText = (! empty($regOpen) || ! empty($regClose))
                ? ($regOpen ?? 'Sekarang') . ' – ' . ($regClose ?? 'Terbuka')
                : 'Terbuka Selama Kuota Ada';
            $regWindowSub = match ($classWin['reg_state']) {
                'upcoming' => ! empty($regOpen) ? 'Dibuka ' . $regOpen : 'Segera dibuka',
                'closed', 'status_closed' => ! empty($regClose) ? 'Ditutup ' . $regClose : 'Pendaftaran berakhir',
                'full' => 'Kuota ' . number_format($capacity) . ' kursi penuh',
                default => ! empty($regClose) ? 'Batas akhir ' . $regClose : 'Pendaftaran aktif saat ini',
            };
            $periodValue = $startDate . ($endDate !== '-' ? ' – ' . $endDate : '');
            $locSub = ! empty($item['location_or_link'])
                ? mb_strimwidth((string) $item['location_or_link'], 0, 38, '...')
                : ($methodStr === 'Tatap Muka' ? 'Lokasi terjadwal' : 'Akses melalui Workspace');

            $stageMetrics = [
                ['ico' => 'far fa-clock', 'tone' => 'amber', 'label' => 'Jadwal Pendaftaran', 'value' => $regScheduleText, 'sub' => $regWindowSub],
                ['ico' => 'far fa-calendar-alt', 'tone' => 'blue', 'label' => 'Periode Kelas', 'value' => $periodValue, 'sub' => $classWin['period_label']],
                ['ico' => 'fas fa-chalkboard', 'tone' => 'green', 'label' => 'Metode Belajar', 'value' => $methodStr, 'sub' => $locSub],
                ['ico' => 'fas fa-award', 'tone' => 'indigo', 'label' => 'Durasi & Kelulusan', 'value' => $durationText, 'sub' => 'Passing Grade ≥ ' . (int) $passingGrade . ' · E-Sertifikat'],
            ];

            $weightBits = [];
            if ($quizWeight > 0) {
                $weightBits[] = 'Kuis ' . (int) $quizWeight . '%';
            }
            if ($assignmentWeight > 0) {
                $weightBits[] = 'Tugas ' . (int) $assignmentWeight . '%';
            }
            if ($postTestWeight > 0) {
                $weightBits[] = 'Post-Test ' . (int) $postTestWeight . '%';
            }
            $weightLine = ! empty($weightBits) ? 'Bobot Evaluasi: ' . implode(' · ', $weightBits) . '.' : '';
            $rawSummary = trim(strip_tags((string) ($item['summary'] ?? ($item['description'] ?? ''))));
            $stageSummary = $rawSummary !== ''
                ? mb_strimwidth($rawSummary, 0, 155, '...')
                : ($weightLine !== '' ? $weightLine . ' Materi & ujian diakses melalui Workspace peserta.' : 'Pembelajaran terstruktur dan sertifikat resmi terverifikasi QR-Code.');
        } elseif ($catalogType === 'courses') {
            $stageMetrics = [
                ['ico' => 'fas fa-signal', 'tone' => 'blue', 'label' => 'Tingkat Kompetensi', 'value' => $levelLabel, 'sub' => 'Standar Kurikulum PBJ'],
                ['ico' => 'far fa-clock', 'tone' => 'amber', 'label' => 'Estimasi Durasi', 'value' => $durationText, 'sub' => count($modules) . ' modul terstruktur'],
                ['ico' => 'fas fa-chalkboard-teacher', 'tone' => 'green', 'label' => 'Batch Tersedia', 'value' => (int) ($totalClasses ?? count($classes)) . ' Kelas', 'sub' => 'Pilih batch sesuai jadwal'],
                ['ico' => 'fas fa-certificate', 'tone' => 'indigo', 'label' => 'Luaran & Sertifikat', 'value' => 'E-Sertifikat Resmi', 'sub' => 'Verifikasi QR-Code Publik'],
            ];
            $rawSummary = trim(strip_tags((string) ($item['description'] ?? ($item['summary'] ?? ''))));
            $stageSummary = $rawSummary !== '' ? mb_strimwidth($rawSummary, 0, 165, '...') : 'Pelajari modul dan evaluasi berbasis studi kasus pengadaan barang/jasa pemerintah.';
        } elseif ($catalogType === 'programs') {
            $stageMetrics = [
                ['ico' => 'fas fa-book-open', 'tone' => 'blue', 'label' => 'Rumpun Kurikulum', 'value' => (int) ($totalCourses ?? count($courses)) . ' Course', 'sub' => 'Materi berjenjang & terpadu'],
                ['ico' => 'fas fa-chalkboard-teacher', 'tone' => 'green', 'label' => 'Batch Pelaksanaan', 'value' => count($classes) . ' Kelas Aktif', 'sub' => 'Daring / Hybrid LMS'],
                ['ico' => 'fas fa-users', 'tone' => 'amber', 'label' => 'Partisipasi Peserta', 'value' => number_format((int) ($enrolled_count ?? 0)) . ' Peserta', 'sub' => 'ASN & Praktisi PBJ'],
                ['ico' => 'fas fa-qrcode', 'tone' => 'indigo', 'label' => 'Sertifikasi Resmi', 'value' => 'Terverifikasi QR', 'sub' => 'Standar kompetensi LKPP'],
            ];
            $rawSummary = trim(strip_tags((string) ($item['description'] ?? ($item['summary'] ?? ''))));
            $stageSummary = $rawSummary !== '' ? mb_strimwidth($rawSummary, 0, 165, '...') : 'Kurikulum terpadu pengadaan barang/jasa Pemerintah Provinsi Lampung.';
        } else {
            $stageMetrics = [
                ['ico' => 'fas fa-user-tie', 'tone' => 'blue', 'label' => 'Keahlian & Peran', 'value' => $profLabel, 'sub' => 'Fasilitator Terverifikasi'],
                ['ico' => 'fas fa-chalkboard-teacher', 'tone' => 'green', 'label' => 'Kelas Diampu', 'value' => count($classes) . ' Batch Kelas', 'sub' => 'Aktif & terjadwal'],
                ['ico' => 'fas fa-book-reader', 'tone' => 'amber', 'label' => 'Course Difasilitasi', 'value' => count($coursesTaught) . ' Course', 'sub' => 'Kurikulum Arena Belajar'],
                ['ico' => 'fas fa-users', 'tone' => 'indigo', 'label' => 'Alumni & Peserta', 'value' => number_format($totalStudents) . ' Peserta', 'sub' => 'Peserta didampingi'],
            ];
            $stageSummary = 'Praktisi dan fasilitator pengadaan barang/jasa yang mendampingi ASN, Pokja Pemilihan, dan pelaku usaha pada platform BegawiPengadaan.';
        }
        ?>

        <div class="evt-stage lrn-stage <?= $stageTone ?> mb-3">
            <div class="row g-0 align-items-stretch">

                <!-- Left Unified Stage Column (Thumb + Folio Header + Rich Schedule Grid) -->
                <div class="col-lg-8 lrn-stage__left">
                    <div class="lrn-stage__headrow">
                        <div class="lrn-stage__thumb">
                            <img src="<?= esc((string) $coverImg) ?>" alt="<?= esc($entityHeading) ?>" loading="eager">
                            <?php if ($catalogType === 'classes'): ?>
                                <span class="lrn-stage__thumbtag">
                                    <i class="fas <?= ($item['delivery_mode'] ?? 'online') === 'offline' ? 'fa-map-marker-alt' : 'fa-laptop-house' ?>"></i>
                                    <?= esc($methodStr) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="lrn-stage__titlecol">
                            <?php
                            $lrnDotCls = str_contains($statusPill, 'green')
                                ? 'is-green'
                                : (str_contains($statusPill, 'blue') ? 'is-blue' : 'is-slate');
                            $lrnEyebrowTone = str_contains($statusPill, 'green')
                                ? 'lp-eyebrow--emerald'
                                : (str_contains($statusPill, 'slate') ? 'lp-eyebrow--slate' : '');
                            ?>
                            <div class="lp-eyebrow <?= $lrnEyebrowTone ?>">
                                <span class="evt-dot <?= $lrnDotCls ?>"></span>
                                <span><?= esc($statusLabel) ?></span>
                                <?php if ($catalogType === 'classes' && ! empty($item['code'])): ?>
                                    <span class="sep">&middot;</span>
                                    <span class="lp-eyebrow__meta font-monospace"><?= esc($item['code']) ?></span>
                                <?php elseif ($catalogType === 'courses' && ! empty($item['program_slug'])): ?>
                                    <span class="sep">&middot;</span>
                                    <a href="<?= route_to('public.learning.program.detail', $item['program_slug']) ?>" class="lp-eyebrow__link">
                                        <i class="fas fa-layer-group me-1"></i><?= esc(mb_strimwidth((string) ($item['program_title'] ?? 'Program'), 0, 28, '...')) ?>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <h1 class="lrn-folio__title"><?= esc($entityHeading) ?></h1>
                            <p class="lrn-folio__sub"><?= esc($entitySub) ?></p>

                            <?php if ($catalogType === 'classes' && (! empty($item['course_slug']) || ! empty($item['program_slug']) || ! empty($trainers))): ?>
                                <div class="lrn-stage__contextpills">
                                    <?php if (! empty($item['course_slug'])): ?>
                                        <a href="<?= route_to('public.learning.course.detail', $item['course_slug']) ?>" class="lrn-contextpill">
                                            <i class="fas fa-book-open"></i> <?= esc(mb_strimwidth($courseTitle, 0, 26, '...')) ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (! empty($item['program_slug'])): ?>
                                        <a href="<?= route_to('public.learning.program.detail', $item['program_slug']) ?>" class="lrn-contextpill">
                                            <i class="fas fa-layer-group"></i> <?= esc(mb_strimwidth($programTitle, 0, 26, '...')) ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (! empty($trainers[0]['name'])): ?>
                                        <span class="lrn-contextpill lrn-contextpill--muted">
                                            <i class="fas fa-user-tie"></i> <?= esc(mb_strimwidth((string) $trainers[0]['name'], 0, 24, '...')) ?>
                                            <?= count($trainers) > 1 ? '+' . (count($trainers) - 1) : '' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="lrn-stage__infoband">
                        <div class="lrn-stage__kpis">
                            <?php foreach ($stageMetrics as $met): ?>
                                <div class="lrn-stage__kpi">
                                    <span class="lrn-stage__kpiico lrn-stage__kpiico--<?= esc($met['tone'], 'attr') ?>">
                                        <i class="<?= esc($met['ico'], 'attr') ?>" aria-hidden="true"></i>
                                    </span>
                                    <div class="lrn-stage__kpibody">
                                        <span class="lrn-stage__kpilbl"><?= esc($met['label']) ?></span>
                                        <strong class="lrn-stage__kpival"><?= esc($met['value']) ?></strong>
                                        <span class="lrn-stage__kpisub"><?= esc($met['sub']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($stageSummary !== ''): ?>
                            <div class="lrn-stage__summary">
                                <i class="fas fa-sparkles"></i>
                                <span><?= esc($stageSummary) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right / Mobile Bottom Action Box Column -->
                <div class="col-lg-4 lrn-folio__aside" id="status-pendaftaran">
                    <div class="lrn-seal-card">
                        <div class="lrn-seal-box">
                            <span class="lrn-seal-box__ico">
                                <i class="fas <?= $catalogType === 'classes' ? 'fa-user-check' : ($catalogType === 'trainers' ? 'fa-award' : 'fa-graduation-cap') ?>"></i>
                            </span>
                            <div class="min-w-0">
                                <span class="lrn-seal-box__title"><?= esc($sealTitle) ?></span>
                                <span class="lrn-seal-box__meta"><?= esc($sealMeta) ?></span>
                            </div>
                        </div>
                        <?php if ($catalogType === 'classes' && $capacity > 0): ?>
                            <div class="lrn-quota-meter">
                                <div class="lrn-quota-meter__row">
                                    <span class="text-muted"><strong class="text-dark"><?= number_format($enrolledCount) ?></strong> / <?= number_format($capacity) ?> terisi</span>
                                    <strong class="<?= $remainingQuota > 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= $remainingQuota > 0 ? 'Sisa ' . number_format($remainingQuota) . ' kursi' : 'Penuh' ?>
                                    </strong>
                                </div>
                                <div class="lrn-quota-meter__bar" aria-hidden="true">
                                    <div class="lrn-quota-meter__fill <?= $quotaPct >= 90 ? 'is-full' : '' ?>" style="width: <?= $quotaPct ?>%;"></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="lrn-aside-stack">
                        <?php if ($catalogType === 'classes'): ?>
                            <?php if (! empty($classWin['countdown_target']) && in_array($classWin['reg_state'], ['open', 'upcoming'], true)): ?>
                                <div class="lrn-reg-countdown <?= $classWin['countdown_mode'] === 'open' ? 'lrn-reg-countdown--upcoming' : '' ?>"
                                     id="lrnCountdownTimer"
                                     data-target="<?= (int) $classWin['countdown_target'] ?>"
                                     data-mode="<?= esc($classWin['countdown_mode'], 'attr') ?>">
                                    <div class="lrn-reg-countdown__head">
                                        <span><i class="far fa-hourglass me-1"></i> <?= esc($classWin['countdown_label']) ?></span>
                                        <span class="font-monospace" style="font-size:10px; opacity:.85;">WIB</span>
                                    </div>
                                    <div class="lrn-reg-countdown__units">
                                        <div class="lrn-reg-countdown__cell"><b id="lrnCdDays">00</b><small>Hari</small></div>
                                        <div class="lrn-reg-countdown__cell"><b id="lrnCdHours">00</b><small>Jam</small></div>
                                        <div class="lrn-reg-countdown__cell"><b id="lrnCdMinutes">00</b><small>Menit</small></div>
                                        <div class="lrn-reg-countdown__cell"><b id="lrnCdSeconds">00</b><small>Detik</small></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="lrn-period-banner lrn-period-banner--<?= esc($classWin['period_tone']) ?>">
                                <i class="fas <?= $classWin['period_state'] === 'ended' ? 'fa-flag-checkered' : ($classWin['period_state'] === 'upcoming' ? 'fa-hourglass-start' : 'fa-broadcast-tower') ?>"></i>
                                <div>
                                    <strong><?= esc($classWin['period_label']) ?></strong>
                                    <span><?= esc($classWin['period_sub']) ?></span>
                                </div>
                            </div>

                            <?php if ($enrollStatus === 'pending'): ?>
                                <div class="lrn-btn lrn-btn--amber lrn-btn--full" role="status">
                                    <i class="fas fa-clock"></i> Menunggu Persetujuan
                                </div>
                                <?php $GLOBALS['bp_mob_slot5'] = ['label' => 'Menunggu', 'icon' => 'fas fa-clock', 'url' => '#status-pendaftaran', 'variant' => 'amber']; ?>
                            <?php elseif ($enrollStatus === 'active'): ?>
                                <a href="<?= route_to('workspace.participant.class.detail', $item['id']) ?>" class="lrn-btn lrn-btn--emerald lrn-btn--full">
                                    <i class="fas fa-play-circle"></i> Masuk Workspace Belajar
                                </a>
                                <?php $GLOBALS['bp_mob_slot5'] = ['label' => 'Masuk Kelas', 'icon' => 'fas fa-play-circle', 'url' => route_to('workspace.participant.class.detail', $item['id']), 'variant' => 'success']; ?>
                            <?php elseif ($enrollStatus === 'completed'): ?>
                                <a href="<?= route_to('workspace.participant.class.detail', $item['id']) ?>" class="lrn-btn lrn-btn--emerald lrn-btn--full">
                                    <i class="fas fa-check-circle"></i> Kelas Selesai &middot; Lihat Hasil
                                </a>
                                <?php $GLOBALS['bp_mob_slot5'] = ['label' => 'Selesai', 'icon' => 'fas fa-check-circle', 'url' => route_to('workspace.participant.class.detail', $item['id']), 'variant' => 'success']; ?>
                            <?php elseif ($enrollStatus !== null): ?>
                                <div class="lrn-btn lrn-btn--danger lrn-btn--full">
                                    <i class="fas fa-times-circle"></i> Pendaftaran Ditolak
                                </div>
                                <?php $GLOBALS['bp_mob_slot5'] = ['label' => 'Ditolak', 'icon' => 'fas fa-times-circle', 'url' => '#status-pendaftaran']; ?>
                            <?php elseif (! $enrollable):
                                $disabledIcon = match ($classWin['reg_state']) {
                                    'upcoming' => 'fa-calendar-alt',
                                    'full'     => 'fa-users-slash',
                                    default    => 'fa-ban',
                                };
                            ?>
                                <button type="button"
                                        id="lrnEnrollActionBtn"
                                        class="lrn-btn lrn-btn--disabled lrn-btn--full"
                                        aria-disabled="true"
                                        data-lp-status-popup="<?= esc($classWin['popup_message'], 'attr') ?>"
                                        data-lp-status-type="<?= esc($classWin['popup_type'], 'attr') ?>"
                                        data-lp-status-title="<?= esc($classWin['popup_title'], 'attr') ?>"
                                        data-lp-status-badge="<?= esc($classWin['popup_badge'], 'attr') ?>">
                                    <i class="fas <?= $disabledIcon ?>"></i> <?= esc($classWin['button_label']) ?>
                                </button>
                                <?php
                                $GLOBALS['bp_mob_slot5'] = [
                                    'type'          => 'popup',
                                    'label'         => $classWin['short_badge'],
                                    'icon'          => 'fas ' . $disabledIcon,
                                    'popup_message' => $classWin['popup_message'],
                                    'popup_type'    => $classWin['popup_type'],
                                    'popup_title'   => $classWin['popup_title'],
                                    'popup_badge'   => $classWin['popup_badge'],
                                ];
                                ?>
                            <?php elseif (! $isLoggedIn): ?>
                                <a href="<?= route_to('dashboard.auth.login') ?>" class="lrn-btn lrn-btn--primary lrn-btn--full" id="lrnEnrollActionBtn">
                                    <i class="fas fa-sign-in-alt"></i> Masuk untuk Mendaftar
                                </a>
                                <?php $GLOBALS['bp_mob_slot5'] = ['label' => 'Login', 'icon' => 'fas fa-sign-in-alt', 'url' => route_to('dashboard.auth.login'), 'variant' => 'cta']; ?>
                            <?php else: ?>
                                <form action="<?= site_url('arena-belajar/kelas/' . ($item['code'] ?? '') . '/daftar') ?>" method="post" class="m-0"
                                      id="lrnEnrollForm"
                                      data-lp-confirm="Anda akan mendaftarkan diri pada kelas &quot;<?= esc($classesTitle) ?>&quot;. Lanjutkan pendaftaran?"
                                      data-lp-confirm-title="Konfirmasi Pendaftaran Kelas"
                                      data-lp-confirm-btn="Ya, Daftar Kelas">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="lrn-btn lrn-btn--primary lrn-btn--full" id="lrnEnrollActionBtn">
                                        <i class="fas fa-paper-plane"></i> Daftar Kelas Ini
                                    </button>
                                </form>
                                <?php
                                $GLOBALS['bp_mob_slot5'] = [
                                    'type'    => 'form',
                                    'action'  => site_url('arena-belajar/kelas/' . ($item['code'] ?? '') . '/daftar'),
                                    'label'   => 'Daftar Kelas',
                                    'icon'    => 'fas fa-paper-plane',
                                    'variant' => 'cta',
                                    'confirm' => 'Anda akan mendaftarkan diri pada kelas "' . $classesTitle . '". Lanjutkan pendaftaran?',
                                ];
                                ?>
                            <?php endif; ?>

                        <?php elseif ($catalogType === 'courses'): ?>
                            <a href="#daftar-kelas" class="lrn-btn lrn-btn--primary lrn-btn--full">
                                <i class="fas fa-calendar-check"></i> Pilih Batch &amp; Daftar (<?= (int) ($totalClasses ?? count($classes)) ?>)
                            </a>
                            <?php
                            $GLOBALS['bp_mob_slot5'] = $isLoggedIn
                                ? ['label' => 'Pilih Kelas', 'icon' => 'fas fa-calendar-check', 'url' => '#daftar-kelas', 'variant' => 'cta']
                                : ['label' => 'Login', 'icon' => 'fas fa-sign-in-alt', 'url' => route_to('dashboard.auth.login'), 'variant' => 'cta'];
                            ?>

                        <?php elseif ($catalogType === 'programs'): ?>
                            <a href="#daftar-course" class="lrn-btn lrn-btn--primary lrn-btn--full">
                                <i class="fas fa-book-open"></i> Jelajahi Course Kurikulum (<?= (int) ($totalCourses ?? count($courses)) ?>)
                            </a>
                            <?php
                            $GLOBALS['bp_mob_slot5'] = $isLoggedIn
                                ? ['label' => 'Pilih Course', 'icon' => 'fas fa-play-circle', 'url' => '#daftar-course', 'variant' => 'cta']
                                : ['label' => 'Login', 'icon' => 'fas fa-sign-in-alt', 'url' => route_to('dashboard.auth.login'), 'variant' => 'cta'];
                            ?>

                        <?php elseif ($catalogType === 'trainers'): ?>
                            <a href="#kelas-diampu" class="lrn-btn lrn-btn--primary lrn-btn--full">
                                <i class="fas fa-chalkboard-teacher"></i> Lihat Kelas Diampu (<?= count($classes) ?>)
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top lrn-aside-foot">
                        <?php if (in_array($catalogType, ['classes', 'courses', 'programs'], true)):
                            $bmType = $catalogType === 'classes' ? 'learning_class' : ($catalogType === 'programs' ? 'program' : 'course');
                        ?>
                            <?= view('landing/components/bookmark_button', [
                                'type'  => $bmType,
                                'id'    => (int) ($item['id'] ?? 0),
                                'title' => $entityHeading,
                                'size'  => 'sm',
                            ]) ?>
                        <?php else: ?>
                            <a href="<?= site_url('arena-belajar/pengajar') ?>" class="lrn-btn lrn-btn--sm lrn-btn--neutral">
                                <i class="fas fa-arrow-left"></i> Semua Pengajar
                            </a>
                        <?php endif; ?>

                        <div class="d-inline-flex align-items-center gap-1">
                            <button type="button" class="lrn-btn lrn-btn--sm lrn-btn--neutral lrn-btn--icon" onclick="lrnCopyShareUrl('<?= esc($shareUrl, 'js') ?>', this)" title="Salin tautan" aria-label="Salin tautan">
                                <i class="fas fa-link"></i>
                            </button>
                            <a href="https://wa.me/?text=<?= urlencode($entityHeading . ' — ' . $shareUrl) ?>" target="_blank" rel="noopener" class="lrn-btn lrn-btn--sm lrn-btn--soft lrn-btn--icon" title="Bagikan WhatsApp" aria-label="Bagikan WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- ================================================================
             2-COLUMN CONTENT GRID (MAIN + STICKY SIDEBAR)
             ================================================================ -->
        <div class="row g-3 g-lg-4">
            <div class="col-lg-8">

                <!-- 1. SEGMENTED MOBILE APP TABS CARD (RINGKASAN / SILABUS / KETENTUAN) -->
                <div class="evt-d-card evt-d-card--compact mb-3">
                    <div class="lrn-app-tabs" role="tablist" aria-label="Navigasi Detail">
                        <button type="button" class="lrn-app-tab is-active" data-lrn-tab="overview" role="tab" aria-selected="true">
                            <i class="fas fa-info-circle"></i> Ringkasan
                        </button>
                        <button type="button" class="lrn-app-tab" data-lrn-tab="curriculum" role="tab" aria-selected="false">
                            <i class="fas fa-list-ul"></i>
                            <?= $catalogType === 'classes' ? 'Tahapan & Modul' : ($catalogType === 'courses' ? 'Silabus Course' : ($catalogType === 'programs' ? 'Jaminan Mutu' : '4 Pilar & Metode')) ?>
                        </button>
                        <?php if ($catalogType === 'classes'): ?>
                            <button type="button" class="lrn-app-tab" data-lrn-tab="grading" role="tab" aria-selected="false">
                                <i class="fas fa-balance-scale"></i> Kelulusan
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- TAB PANEL 1: OVERVIEW -->
                    <div class="lrn-tab-panel" data-lrn-panel="overview">
                        <div class="evt-d-prose">
                            <?php if ($catalogType === 'trainers'): ?>
                                <p>
                                    <strong><?= esc($trainerName) ?></strong> merupakan praktisi dan fasilitator terverifikasi dalam ekosistem pembelajaran Pengadaan Barang/Jasa Pemerintah (PBJ). Berpengalaman mendampingi aparatur sipil negara, pokja pemilihan, pejabat pengadaan, dan pelaku usaha dalam tata kelola pengadaan yang tertib dan akuntabel.
                                </p>
                            <?php else: ?>
                                <p><?= nl2br(esc($item['description'] ?? ($item['summary'] ?? 'Materi pembelajaran Pengadaan Barang/Jasa Pemerintah Provinsi Lampung yang dirancang terstruktur, aplikatif, dan selaras regulasi terkini.'))) ?></p>
                            <?php endif; ?>
                        </div>

                        <?php
                        $objectives = [];
                        if (! empty($item['learning_objectives'])) {
                            $objectives = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $item['learning_objectives'])));
                        }
                        if (! empty($objectives)): ?>
                            <div class="mt-3 pt-3 border-top">
                                <h2 class="evt-d-section-title mb-2">
                                    <span class="ico"><i class="fas fa-bullseye"></i></span>
                                    <span>Capaian Pembelajaran</span>
                                </h2>
                                <div class="row g-2">
                                    <?php foreach ($objectives as $obj): ?>
                                        <div class="col-md-6">
                                            <div class="evt-d-checkitem">
                                                <i class="fas fa-check-circle text-success"></i>
                                                <div><span><?= esc($obj) ?></span></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (! empty($item['target_audience']) || ! empty($item['prerequisites'])): ?>
                            <div class="row g-2 mt-3 pt-3 border-top">
                                <?php if (! empty($item['target_audience'])): ?>
                                    <div class="col-md-<?= ! empty($item['prerequisites']) ? '6' : '12' ?>">
                                        <div class="evt-d-checkitem">
                                            <i class="fas fa-user-tag text-primary"></i>
                                            <div>
                                                <strong>Sasaran Peserta</strong>
                                                <span><?= nl2br(esc($item['target_audience'])) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if (! empty($item['prerequisites'])): ?>
                                    <div class="col-md-<?= ! empty($item['target_audience']) ? '6' : '12' ?>">
                                        <div class="evt-d-checkitem">
                                            <i class="fas fa-clipboard-check text-warning"></i>
                                            <div>
                                                <strong>Prasyarat</strong>
                                                <span><?= nl2br(esc($item['prerequisites'])) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- TAB PANEL 2: CURRICULUM / SYLLABUS / STAGES / METODE -->
                    <div class="lrn-tab-panel d-none" data-lrn-panel="curriculum">
                        <?php if ($catalogType === 'classes'):
                            $renderStages = ! empty($batchStages) ? $batchStages : (! empty($item['batch_stages']) ? $item['batch_stages'] : (function_exists('default_batch_stages') ? default_batch_stages() : []));
                        ?>
                            <?php if (! empty($renderStages)): ?>
                                <h2 class="evt-d-section-title mb-2">
                                    <span class="ico"><i class="fas fa-route"></i></span>
                                    <span>Tahapan Pembelajaran Batch</span>
                                </h2>
                                <div class="row g-2 mb-3">
                                    <?php foreach ($renderStages as $stgIdx => $stg): ?>
                                        <div class="col-md-6">
                                            <div class="evt-d-checkitem">
                                                <i class="fas fa-check-double text-primary"></i>
                                                <div>
                                                    <strong><?= (int) ($stg['number'] ?? ($stgIdx + 1)) ?>. <?= esc($stg['title'] ?? '') ?></strong>
                                                    <span><?= esc($stg['description'] ?? '') ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <h2 class="evt-d-section-title mb-2 pt-2 border-top">
                                <span class="ico"><i class="fas fa-stream"></i></span>
                                <span>Kurikulum &amp; Silabus Modul (<?= count($modules) ?>)</span>
                            </h2>
                            <?php if (empty($modules)): ?>
                                <div class="evt-d-checkitem">
                                    <i class="fas fa-book-reader text-info"></i>
                                    <div>
                                        <strong>Silabus Sedang Disinkronkan</strong>
                                        <span>Modul, bacaan, dan kuis interaktif akan aktif secara otomatis di Workspace peserta saat batch dimulai.</span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($modules as $mIdx => $mod): ?>
                                    <div class="lrn-syllabus-card">
                                        <div class="lrn-syllabus-card__head">
                                            <h3 class="lrn-syllabus-card__title"><?= $mIdx + 1 ?>. <?= esc($mod['title']) ?></h3>
                                            <div class="d-flex gap-1 flex-shrink-0">
                                                <?php if (! empty($mod['lesson_count'])): ?>
                                                    <span class="evt-d-pill evt-d-pill--blue"><?= (int) $mod['lesson_count'] ?> Materi</span>
                                                <?php endif; ?>
                                                <?php if (! empty($mod['quiz_count'])): ?>
                                                    <span class="evt-d-pill evt-d-pill--amber"><?= (int) $mod['quiz_count'] ?> Kuis</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if (! empty($mod['description'])): ?>
                                            <p class="small text-muted mb-0 mt-1"><?= esc($mod['description']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                        <?php elseif ($catalogType === 'courses'): ?>
                            <h2 class="evt-d-section-title mb-2">
                                <span class="ico"><i class="fas fa-list-ul"></i></span>
                                <span>Silabus &amp; Modul Course</span>
                            </h2>
                            <?php if (! empty($modules)): ?>
                                <?php foreach ($modules as $mIdx => $mod): ?>
                                    <div class="lrn-syllabus-card">
                                        <div class="lrn-syllabus-card__head">
                                            <h3 class="lrn-syllabus-card__title">Modul <?= $mIdx + 1 ?>: <?= esc($mod['title']) ?></h3>
                                            <span class="evt-d-pill evt-d-pill--blue">Modul &amp; Kuis</span>
                                        </div>
                                        <?php if (! empty($mod['summary'])): ?>
                                            <p class="small text-muted mb-0 mt-1"><?= esc($mod['summary']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="row g-2">
                                    <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-book text-primary"></i><div><strong>Modul 1: Regulasi &amp; Prinsip PBJ</strong><span>Kerangka hukum Perpres, peran pelaku, &amp; etika pengadaan.</span></div></div></div>
                                    <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-calculator text-success"></i><div><strong>Modul 2: Perencanaan &amp; HPS</strong><span>Penyusunan RUP, KAK/spesifikasi, &amp; kalkulasi HPS.</span></div></div></div>
                                    <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-shopping-cart text-warning"></i><div><strong>Modul 3: Pemilihan &amp; E-Katalog</strong><span>Tender, seleksi, negosiasi teknis, &amp; e-purchasing.</span></div></div></div>
                                    <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-file-signature text-info"></i><div><strong>Modul 4: Kontrak &amp; BAST</strong><span>Pengendalian pekerjaan, adendum, &amp; serah terima.</span></div></div></div>
                                </div>
                            <?php endif; ?>

                        <?php elseif ($catalogType === 'programs'): ?>
                            <h2 class="evt-d-section-title mb-2">
                                <span class="ico"><i class="fas fa-certificate"></i></span>
                                <span>Standar Mutu &amp; Kelulusan Program</span>
                            </h2>
                            <div class="evt-d-prose mb-2">
                                <p>Peserta pada setiap course dalam kurikulum ini akan melalui rangkaian pembelajaran terstruktur, tugas studi kasus pengadaan riil, serta post-test untuk memperoleh e-sertifikat resmi terverifikasi QR-Code.</p>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-balance-scale text-primary"></i><div><strong>Kepatuhan Regulasi</strong><span>Selaras Perpres No. 16/2018 jo. No. 12/2021 &amp; aturan LKPP.</span></div></div></div>
                                <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-qrcode text-success"></i><div><strong>E-Sertifikat QR-Code</strong><span>Diterbitkan resmi dan dapat diverifikasi publik secara daring.</span></div></div></div>
                            </div>

                        <?php elseif ($catalogType === 'trainers'): ?>
                            <h2 class="evt-d-section-title mb-2">
                                <span class="ico"><i class="fas fa-medal"></i></span>
                                <span>4 Pilar Keahlian &amp; Metode Pengajaran</span>
                            </h2>
                            <div class="row g-2">
                                <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-balance-scale text-primary"></i><div><strong>Regulasi &amp; Kebijakan PBJ</strong><span>Mitigasi risiko sengketa dan kesiapan pengawasan APIP/BPKP.</span></div></div></div>
                                <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-calculator text-warning"></i><div><strong>Perencanaan &amp; Penyusunan HPS</strong><span>Riset harga pasar wajar, perumusan KAK, &amp; kalkulasi HPS akuntabel.</span></div></div></div>
                                <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-laptop-code text-success"></i><div><strong>Pemilihan &amp; E-Purchasing</strong><span>Evaluasi tender, seleksi, mini kompetisi, &amp; negosiasi katalog.</span></div></div></div>
                                <div class="col-md-6"><div class="evt-d-checkitem"><i class="fas fa-file-contract text-info"></i><div><strong>Kontrak &amp; BAST</strong><span>Pengendalian SPK, adendum, &amp; berita acara serah terima.</span></div></div></div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- TAB PANEL 3: GRADING (FOR CLASSES) -->
                    <?php if ($catalogType === 'classes'): ?>
                        <div class="lrn-tab-panel d-none" data-lrn-panel="grading">
                            <h2 class="evt-d-section-title mb-2">
                                <span class="ico"><i class="fas fa-medal"></i></span>
                                <span>Standar Kelulusan (Passing Grade <?= (int) $passingGrade ?>/100)</span>
                            </h2>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="lrn-syllabus-card text-center mb-0">
                                        <span class="d-block small text-muted fw-semibold">Kuis Modul</span>
                                        <strong class="fs-5 text-primary"><?= (int) $quizWeight ?>%</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="lrn-syllabus-card text-center mb-0">
                                        <span class="d-block small text-muted fw-semibold">Tugas Praktik</span>
                                        <strong class="fs-5 text-warning-emphasis"><?= (int) $assignmentWeight ?>%</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="lrn-syllabus-card text-center mb-0">
                                        <span class="d-block small text-muted fw-semibold">Post-Test</span>
                                        <strong class="fs-5 text-success"><?= (int) $postTestWeight ?>%</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 2. CONTEXTUAL CHILDREN LIST + AJAX PAGINATION (ZERO SCROLL JUMP) -->
                <?php if ($catalogType === 'courses'): ?>
                    <div class="evt-d-card evt-d-card--compact lrn-ajax-zone mb-3" id="daftar-kelas" data-lrn-ajax-zone="daftar-kelas">
                        <div class="lrn-sec-head">
                            <div>
                                <h2 class="evt-d-section-title mb-1">
                                    <span class="ico"><i class="fas fa-chalkboard-teacher"></i></span>
                                    <span>Jadwal Kelas &amp; Batch Course Ini</span>
                                </h2>
                                <p class="lrn-sec-head__sub">Pilih jadwal batch kelas aktif yang tersedia untuk langsung mendaftar.</p>
                            </div>
                            <span class="lrn-sec-head__count"><?= (int) ($totalClasses ?? count($classes)) ?> Batch</span>
                        </div>

                        <form action="<?= current_url() ?>#daftar-kelas" method="get" class="evt-inline-search mb-3" style="max-width: 100%;">
                            <i class="fas fa-search evt-inline-search__icon"></i>
                            <input type="text" name="q_class" value="<?= esc($classSearch ?? '') ?>" placeholder="Cari nama atau kode batch kelas...">
                            <?php if (! empty($classSearch)): ?>
                                <a href="<?= current_url() ?>#daftar-kelas" class="evt-inline-search__clear" title="Reset"><i class="fas fa-times"></i></a>
                            <?php endif; ?>
                            <button type="submit" class="evt-inline-search__btn">Cari</button>
                        </form>

                        <?php if (empty($classes)): ?>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-calendar-times text-muted"></i>
                                <div>
                                    <strong>Belum Ada Batch Aktif</strong>
                                    <span>Silakan simpan (bookmark) course ini untuk memantau pembaruan jadwal pelatihan berikutnya.</span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="row g-2">
                                <?php foreach ($classes as $cls):
                                    $clsUrl = route_to('public.learning.class.detail', $cls['code']);
                                    $rem    = (int) ($cls['remaining_quota'] ?? ($cls['capacity'] ?? 0));
                                    $cWin   = \App\Services\LearningService::evaluateClassWindow($cls, (int) ($cls['enrolled_count'] ?? 0));
                                    $cBadgeCls = $cWin['can_enroll'] ? 'evt-d-pill--green' : ($cWin['reg_state'] === 'upcoming' ? 'evt-d-pill--blue' : ($cWin['reg_state'] === 'full' ? 'evt-d-pill--amber' : 'evt-d-pill--slate'));
                                    $cBadgeTxt = $cWin['can_enroll'] ? (((int) ($cls['capacity'] ?? 0) > 0) ? 'Sisa ' . $rem . ' Kursi' : 'Dibuka') : $cWin['short_badge'];
                                ?>
                                    <div class="col-md-6">
                                        <div class="lrn-syllabus-card h-100 d-flex flex-column justify-content-between mb-0">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                    <span class="evt-d-pill evt-d-pill--blue font-monospace"><?= esc($cls['code'] ?? '-') ?></span>
                                                    <span class="evt-d-pill <?= $cBadgeCls ?>"><?= esc($cBadgeTxt) ?></span>
                                                </div>
                                                <h3 class="lrn-syllabus-card__title mb-1">
                                                    <a href="<?= esc($clsUrl, 'attr') ?>" class="text-decoration-none text-dark"><?= esc($cls['name'] ?? '-') ?></a>
                                                </h3>
                                                <p class="small text-muted mb-1">
                                                    <i class="far fa-calendar-alt text-primary me-1"></i>
                                                    Periode: <?= ! empty($cls['start_at']) ? date('d M Y', strtotime((string) $cls['start_at'])) : 'Fleksibel' ?><?= ! empty($cls['end_at']) ? ' s/d ' . date('d M Y', strtotime((string) $cls['end_at'])) : '' ?>
                                                </p>
                                                <p class="small text-muted mb-2">
                                                    <i class="far fa-clock text-danger me-1"></i>
                                                    <?= esc($cWin['period_label']) ?>
                                                </p>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                                                <?= view('landing/components/bookmark_button', [
                                                    'type'     => 'learning_class',
                                                    'id'       => (int) ($cls['id'] ?? 0),
                                                    'title'    => $cls['name'] ?? null,
                                                    'size'     => 'sm',
                                                    'iconOnly' => true,
                                                ]) ?>
                                                <a href="<?= esc($clsUrl, 'attr') ?>" class="lrn-btn lrn-btn--sm <?= $cWin['can_enroll'] ? 'lrn-btn--primary' : 'lrn-btn--soft' ?> flex-grow-1">
                                                    <?= $cWin['can_enroll'] ? 'Detail &amp; Daftar' : 'Lihat Detail' ?> <i class="fas fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php $renderPagerFromCi($classPager ?? null, 'classes', 'daftar-kelas', 'batch kelas'); ?>
                        <?php endif; ?>
                    </div>

                    <?php if (! empty($relatedCourses)): ?>
                        <div class="evt-d-card evt-d-card--compact mb-3">
                            <h2 class="evt-d-section-title mb-3">
                                <span class="ico"><i class="fas fa-layer-group"></i></span>
                                <span>Course Terkait dalam Program Ini</span>
                            </h2>
                            <div class="row g-2">
                                <?php foreach (array_slice($relatedCourses, 0, 4) as $rc): ?>
                                    <div class="col-md-6">
                                        <div class="lrn-syllabus-card mb-0 h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <span class="evt-d-pill evt-d-pill--blue mb-1"><?= esc(ucfirst((string) ($rc['level'] ?? 'Dasar'))) ?></span>
                                                <h3 class="lrn-syllabus-card__title mb-1"><?= esc($rc['title'] ?? '-') ?></h3>
                                            </div>
                                            <a href="<?= route_to('public.learning.course.detail', $rc['slug']) ?>" class="lrn-btn lrn-btn--sm lrn-btn--soft lrn-btn--full mt-2">
                                                Buka Course <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php elseif ($catalogType === 'programs'): ?>
                    <div class="evt-d-card evt-d-card--compact lrn-ajax-zone mb-3" id="daftar-course" data-lrn-ajax-zone="daftar-course">
                        <div class="lrn-sec-head">
                            <div>
                                <h2 class="evt-d-section-title mb-1">
                                    <span class="ico"><i class="fas fa-book-open"></i></span>
                                    <span>Daftar Course Kurikulum Ini</span>
                                </h2>
                                <p class="lrn-sec-head__sub">Menampilkan <?= count($courses) ?> dari <?= (int) ($totalCourses ?? count($courses)) ?> course terhubung.</p>
                            </div>
                        </div>

                        <form action="<?= current_url() ?>#daftar-course" method="get" class="evt-inline-search mb-3" style="max-width: 100%;">
                            <i class="fas fa-search evt-inline-search__icon"></i>
                            <input type="text" name="q_course" value="<?= esc($courseSearch ?? '') ?>" placeholder="Cari judul course dalam program ini...">
                            <?php if (! empty($courseSearch)): ?>
                                <a href="<?= current_url() ?>#daftar-course" class="evt-inline-search__clear" title="Reset"><i class="fas fa-times"></i></a>
                            <?php endif; ?>
                            <button type="submit" class="evt-inline-search__btn">Cari</button>
                        </form>

                        <?php if (empty($courses)): ?>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-book-open text-muted"></i>
                                <div>
                                    <strong>Belum Ada Course</strong>
                                    <span>Course yang sesuai kata kunci atau kurikulum ini belum tersedia.</span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="row g-2">
                                <?php foreach ($courses as $crs):
                                    $crsUrl = route_to('public.learning.course.detail', $crs['slug']);
                                ?>
                                    <div class="col-md-6">
                                        <div class="lrn-syllabus-card h-100 d-flex flex-column justify-content-between mb-0">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                    <span class="evt-d-pill evt-d-pill--blue"><?= esc(ucfirst((string) ($crs['level'] ?? 'Dasar'))) ?></span>
                                                    <span class="small text-muted"><?= esc(format_learning_jp($crs['duration_minutes'] ?? 0)) ?></span>
                                                </div>
                                                <h3 class="lrn-syllabus-card__title mb-1">
                                                    <a href="<?= esc($crsUrl, 'attr') ?>" class="text-decoration-none text-dark"><?= esc($crs['title'] ?? '-') ?></a>
                                                </h3>
                                                <?php if (! empty($crs['summary'])): ?>
                                                    <p class="small text-muted mb-2"><?= esc(mb_strimwidth((string) $crs['summary'], 0, 90, '...')) ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                                                <?= view('landing/components/bookmark_button', [
                                                    'type'     => 'course',
                                                    'id'       => (int) ($crs['id'] ?? 0),
                                                    'title'    => $crs['title'] ?? null,
                                                    'size'     => 'sm',
                                                    'iconOnly' => true,
                                                ]) ?>
                                                <a href="<?= esc($crsUrl, 'attr') ?>" class="lrn-btn lrn-btn--sm lrn-btn--primary flex-grow-1">
                                                    Buka Course <i class="fas fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php $renderPagerFromCi($coursePager ?? null, 'courses', 'daftar-course', 'course'); ?>
                        <?php endif; ?>
                    </div>

                    <?php if (! empty($classes)): ?>
                        <div class="evt-d-card evt-d-card--compact mb-3" id="jadwal-kelas">
                            <h2 class="evt-d-section-title mb-3">
                                <span class="ico"><i class="fas fa-chalkboard-teacher"></i></span>
                                <span>Batch Kelas Siap Daftar (<?= count($classes) ?>)</span>
                            </h2>
                            <div class="row g-2">
                                <?php foreach (array_slice($classes, 0, 4) as $cl): ?>
                                    <div class="col-md-6">
                                        <div class="lrn-syllabus-card mb-0 h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <span class="evt-d-pill evt-d-pill--blue font-monospace mb-1"><?= esc($cl['code']) ?></span>
                                                <h3 class="lrn-syllabus-card__title mb-1"><?= esc($cl['name']) ?></h3>
                                                <p class="small text-muted mb-2"><?= esc($cl['course_title'] ?? '-') ?></p>
                                            </div>
                                            <a href="<?= route_to('public.learning.class.detail', $cl['code']) ?>" class="lrn-btn lrn-btn--sm lrn-btn--primary lrn-btn--full">
                                                Detail &amp; Daftar <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php elseif ($catalogType === 'classes' && ! empty($otherClasses)): ?>
                    <div class="evt-d-card evt-d-card--compact mb-3" id="batch-lainnya">
                        <h2 class="evt-d-section-title mb-3">
                            <span class="ico"><i class="fas fa-calendar-alt"></i></span>
                            <span>Jadwal Batch Lainnya (<?= count($otherClasses) ?>)</span>
                        </h2>
                        <div class="row g-2">
                            <?php foreach ($otherClasses as $oCls):
                                $oStart = ! empty($oCls['start_at']) ? date('d M Y', strtotime((string) $oCls['start_at'])) : '-';
                            ?>
                                <div class="col-md-6">
                                    <div class="lrn-syllabus-card mb-0 h-100 d-flex flex-column justify-content-between">
                                        <div>
                                            <span class="evt-d-pill evt-d-pill--blue font-monospace mb-1"><?= esc($oCls['code']) ?></span>
                                            <h3 class="lrn-syllabus-card__title mb-1"><?= esc($oCls['name']) ?></h3>
                                            <p class="small text-muted mb-2"><i class="far fa-calendar-alt me-1"></i> <?= esc($oStart) ?></p>
                                        </div>
                                        <a href="<?= route_to('public.learning.class.detail', $oCls['code']) ?>" class="lrn-btn lrn-btn--sm lrn-btn--soft lrn-btn--full">
                                            Lihat Detail Batch <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($catalogType === 'trainers'): ?>
                    <div class="evt-d-card evt-d-card--compact mb-3" id="kelas-diampu">
                        <h2 class="evt-d-section-title mb-3">
                            <span class="ico"><i class="fas fa-chalkboard-teacher"></i></span>
                            <span>Kelas &amp; Batch yang Diampu (<?= count($classes) ?>)</span>
                        </h2>
                        <?php if (empty($classes)): ?>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-calendar-times text-muted"></i>
                                <div><strong>Belum Ada Batch Aktif</strong><span>Belum ada batch terjadwal untuk pengajar ini.</span></div>
                            </div>
                        <?php else: ?>
                            <div class="row g-2">
                                <?php foreach ($classes as $cls): ?>
                                    <div class="col-md-6">
                                        <div class="lrn-syllabus-card mb-0 h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <span class="evt-d-pill evt-d-pill--blue font-monospace mb-1"><?= esc($cls['code']) ?></span>
                                                <h3 class="lrn-syllabus-card__title mb-1"><?= esc($cls['name']) ?></h3>
                                                <p class="small text-muted mb-2"><?= esc($cls['course_title'] ?? 'Course PBJ') ?></p>
                                            </div>
                                            <a href="<?= route_to('public.learning.class.detail', $cls['code']) ?>" class="lrn-btn lrn-btn--sm lrn-btn--primary lrn-btn--full">
                                                Lihat Kelas <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (! empty($coursesTaught)): ?>
                        <div class="evt-d-card evt-d-card--compact mb-3" id="course-terkait">
                            <h2 class="evt-d-section-title mb-3">
                                <span class="ico"><i class="fas fa-book-open"></i></span>
                                <span>Materi Course Difasilitasi (<?= count($coursesTaught) ?>)</span>
                            </h2>
                            <div class="row g-2">
                                <?php foreach ($coursesTaught as $ct): ?>
                                    <div class="col-md-6">
                                        <div class="lrn-syllabus-card mb-0 h-100 d-flex flex-column justify-content-between">
                                            <h3 class="lrn-syllabus-card__title mb-2"><?= esc($ct['title'] ?? 'Course PBJ') ?></h3>
                                            <a href="<?= route_to('public.learning.course.detail', $ct['slug']) ?>" class="lrn-btn lrn-btn--sm lrn-btn--soft lrn-btn--full">
                                                Buka Course <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

            </div>

            <!-- RIGHT STICKY SIDEBAR -->
            <div class="col-lg-4">
                <aside class="evt-d-side">
                    <div class="evt-sideblock">
                        <h3 class="evt-sideblock__title">
                            <i class="fas fa-info-circle text-primary"></i>
                            <span>Informasi Ringkas</span>
                        </h3>
                        <div class="lrn-meta-list">
                            <?php if ($catalogType === 'classes'): ?>
                                <div class="lrn-meta-row"><span>Kode Batch</span><strong class="font-monospace"><?= esc($item['code'] ?? '-') ?></strong></div>
                                <div class="lrn-meta-row"><span>Pendaftaran</span><strong><?= esc($statusLabel) ?></strong></div>
                                <?php if (! empty($regOpen) || ! empty($regClose)): ?>
                                    <div class="lrn-meta-row"><span>Batas Daftar</span><strong><?= esc(($regOpen ?? '-') . ' s/d ' . ($regClose ?? '-')) ?></strong></div>
                                <?php endif; ?>
                                <div class="lrn-meta-row"><span>Periode Kelas</span><strong><?= esc($startDate . ($endDate !== '-' ? ' - ' . $endDate : '')) ?></strong></div>
                                <div class="lrn-meta-row"><span>Status Periode</span><strong><?= esc($classWin['period_label']) ?></strong></div>
                                <div class="lrn-meta-row"><span>Durasi</span><strong><?= esc($durationText) ?></strong></div>
                                <div class="lrn-meta-row"><span>Metode</span><strong><?= esc($methodStr) ?></strong></div>
                                <?php if (! empty($item['location_or_link'])): ?>
                                    <div class="lrn-meta-row"><span>Lokasi / Link</span><strong><?= esc(mb_strimwidth((string) $item['location_or_link'], 0, 32, '...')) ?></strong></div>
                                <?php endif; ?>
                                <div class="lrn-meta-row"><span>Passing Grade</span><strong><?= (int) $passingGrade ?> / 100</strong></div>
                                <div class="lrn-meta-row"><span>Course Induk</span><strong><?= esc($courseTitle) ?></strong></div>
                                <div class="lrn-meta-row"><span>Program</span><strong><?= esc($programTitle) ?></strong></div>
                            <?php elseif ($catalogType === 'courses'): ?>
                                <div class="lrn-meta-row"><span>Tingkat</span><strong><?= esc($levelLabel) ?></strong></div>
                                <div class="lrn-meta-row"><span>Durasi</span><strong><?= esc($durationText) ?></strong></div>
                                <div class="lrn-meta-row"><span>Batch Aktif</span><strong><?= (int) ($totalClasses ?? count($classes)) ?> Kelas</strong></div>
                                <div class="lrn-meta-row"><span>Program</span><strong><?= esc($item['program_title'] ?? 'Program PBJ') ?></strong></div>
                            <?php elseif ($catalogType === 'programs'): ?>
                                <div class="lrn-meta-row"><span>Total Course</span><strong><?= (int) ($totalCourses ?? count($courses)) ?> Course</strong></div>
                                <div class="lrn-meta-row"><span>Batch Terbuka</span><strong><?= count($classes) ?> Kelas</strong></div>
                                <div class="lrn-meta-row"><span>Total Peserta</span><strong><?= number_format((int) ($enrolled_count ?? 0)) ?> Peserta</strong></div>
                            <?php elseif ($catalogType === 'trainers'): ?>
                                <div class="lrn-meta-row"><span>Profesi</span><strong><?= esc($profLabel) ?></strong></div>
                                <div class="lrn-meta-row"><span>Batch Diampu</span><strong><?= count($classes) ?> Kelas</strong></div>
                                <div class="lrn-meta-row"><span>Course</span><strong><?= count($coursesTaught) ?> Course</strong></div>
                                <div class="lrn-meta-row"><span>Peserta Terlatih</span><strong><?= number_format($totalStudents) ?> Orang</strong></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (! empty($trainers) && $catalogType !== 'trainers'): ?>
                        <div class="evt-sideblock">
                            <h3 class="evt-sideblock__title">
                                <i class="fas fa-user-tie text-primary"></i>
                                <span>Instruktur &amp; Fasilitator</span>
                            </h3>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($trainers as $trn):
                                    $tName = (string) ($trn['name'] ?? $trn['username'] ?? 'Instruktur PBJ');
                                    $tSlug = ! empty($trn['username']) ? (string) $trn['username'] : (string) ($trn['id'] ?? '1');
                                    $init  = strtoupper(mb_substr($tName, 0, 1));
                                ?>
                                    <a href="<?= route_to('public.learning.trainer.detail', $tSlug) ?>" class="lrn-trainer-card">
                                        <div class="lrn-trainer-card__avatar"><?= esc($init) ?></div>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="lrn-trainer-card__name"><?= esc($tName) ?></div>
                                            <div class="lrn-trainer-card__meta"><?= esc($trn['profile_type'] ?? 'Fasilitator PBJ') ?></div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="evt-sideblock">
                        <h3 class="evt-sideblock__title">
                            <i class="fas fa-headset text-info"></i>
                            <span>Bantuan &amp; Layanan</span>
                        </h3>
                        <p class="small text-muted mb-3">Butuh bantuan pendaftaran batch kelas atau akses materi Workspace?</p>
                        <div class="d-grid gap-2">
                            <a href="<?= site_url('kontak') ?>" class="lrn-btn lrn-btn--sm lrn-btn--soft lrn-btn--full">
                                <i class="fas fa-comments"></i> Hubungi Helpdesk
                            </a>
                            <a href="<?= esc($crumbParentUrl, 'attr') ?>" class="lrn-btn lrn-btn--sm lrn-btn--neutral lrn-btn--full">
                                <i class="fas fa-arrow-left"></i> Kembali ke Katalog
                            </a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

    </div>
</section>

<script>
(function () {
    // Live Registration Countdown Ticker (Hari · Jam · Menit · Detik)
    var cdWrap = document.getElementById('lrnCountdownTimer');
    if (cdWrap) {
        var targetMs = parseInt(cdWrap.getAttribute('data-target') || '0', 10) * 1000;
        var mode     = cdWrap.getAttribute('data-mode') || 'close';
        var elD = document.getElementById('lrnCdDays');
        var elH = document.getElementById('lrnCdHours');
        var elM = document.getElementById('lrnCdMinutes');
        var elS = document.getElementById('lrnCdSeconds');
        var pad2 = function (n) { return String(Math.max(0, n)).padStart(2, '0'); };
        var cdTicker = null;

        var syncCountdown = function () {
            var diff = targetMs - Date.now();
            if (diff <= 0) {
                if (elD) elD.textContent = '00';
                if (elH) elH.textContent = '00';
                if (elM) elM.textContent = '00';
                if (elS) elS.textContent = '00';
                if (cdTicker) {
                    clearInterval(cdTicker);
                    cdTicker = null;
                }
                if (mode === 'close') {
                    var actionBtn = document.getElementById('lrnEnrollActionBtn');
                    if (actionBtn && actionBtn.tagName === 'BUTTON') {
                        var formEl = actionBtn.closest('form');
                        var lockedBtn = document.createElement('button');
                        lockedBtn.type = 'button';
                        lockedBtn.className = 'lrn-btn lrn-btn--disabled lrn-btn--full';
                        lockedBtn.setAttribute('aria-disabled', 'true');
                        lockedBtn.setAttribute('data-lp-status-popup', 'Pendaftaran kelas telah ditutup karena baru saja melewati batas waktu pendaftaran.');
                        lockedBtn.setAttribute('data-lp-status-type', 'error');
                        lockedBtn.setAttribute('data-lp-status-title', 'Pendaftaran Kelas Telah Ditutup');
                        lockedBtn.setAttribute('data-lp-status-badge', 'Batas Pendaftaran Berakhir');
                        lockedBtn.innerHTML = '<i class="fas fa-ban"></i> Pendaftaran Ditutup';
                        if (formEl && formEl.parentNode) {
                            formEl.parentNode.replaceChild(lockedBtn, formEl);
                        }
                    }
                    var headEl = cdWrap.querySelector('.lrn-reg-countdown__head span');
                    if (headEl) headEl.innerHTML = '<i class="fas fa-ban me-1"></i> Pendaftaran Telah Ditutup';
                }
                return;
            }
            var totalSec = Math.floor(diff / 1000);
            var days  = Math.floor(totalSec / 86400);
            var hours = Math.floor((totalSec % 86400) / 3600);
            var mins  = Math.floor((totalSec % 3600) / 60);
            var secs  = totalSec % 60;
            if (elD) elD.textContent = pad2(days);
            if (elH) elH.textContent = pad2(hours);
            if (elM) elM.textContent = pad2(mins);
            if (elS) elS.textContent = pad2(secs);
        };
        if (targetMs > 0) {
            syncCountdown();
            cdTicker = setInterval(syncCountdown, 1000);
        }
    }

    // Segmented Tab Switcher
    document.querySelectorAll('[data-lrn-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var card = btn.closest('.evt-d-card');
            if (!card) return;
            var target = btn.getAttribute('data-lrn-tab');
            card.querySelectorAll('[data-lrn-tab]').forEach(function (t) {
                var active = t === btn;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            card.querySelectorAll('[data-lrn-panel]').forEach(function (p) {
                p.classList.toggle('d-none', p.getAttribute('data-lrn-panel') !== target);
            });
        });
    });

    // Share URL Copy
    window.lrnCopyShareUrl = function (url, btn) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(url).then(function () {
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check text-success"></i>';
            setTimeout(function () { btn.innerHTML = orig; }, 1600);
        });
    };

    // Scroll-Preserving AJAX Pagination
    if (!window.__lrnAjaxPagerBound) {
        window.__lrnAjaxPagerBound = true;
        document.addEventListener('click', async function (e) {
            var link = e.target.closest('[data-lrn-ajax-zone] .berita-pagination a.berita-pgbtn');
            if (!link) return;
            if (link.classList.contains('is-disabled') || link.classList.contains('is-active') || link.getAttribute('aria-disabled') === 'true') {
                e.preventDefault();
                return;
            }
            var zone = link.closest('[data-lrn-ajax-zone]');
            var href = link.getAttribute('href');
            if (!zone || !href) return;
            e.preventDefault();

            var zoneId = zone.getAttribute('data-lrn-ajax-zone');
            var savedScrollY = window.scrollY || window.pageYOffset || 0;
            zone.classList.add('is-loading');
            try {
                var fetchUrl = href.split('#')[0];
                var res = await fetch(fetchUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                var doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                var incoming = doc.getElementById(zoneId);
                if (!incoming) { window.location.href = href; return; }
                zone.innerHTML = incoming.innerHTML;
                window.history.pushState({ lrnZone: zoneId }, '', fetchUrl);
                window.scrollTo({ top: savedScrollY, behavior: 'auto' });
            } catch (err) {
                window.location.href = href;
            } finally {
                zone.classList.remove('is-loading');
            }
        });
    }
})();
</script>

<?= $this->endSection() ?>
