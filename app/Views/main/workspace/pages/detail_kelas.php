<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$state       = $state ?? [];
$ctx         = $state['class'] ?? $classContext ?? [];
$trainers    = $state['trainers'] ?? [];
$enrollment  = $state['enrollment'] ?? [];
$modules     = $state['modules'] ?? [];
$cta         = $state['cta'] ?? [];
$stateCode   = $state['stateCode'] ?? 'in_learning';
$preTest     = $state['pre_test'] ?? [];
$postTest    = $state['post_test'] ?? [];
$pct         = (float) ($state['overall_percent'] ?? 0);
$finalScore  = $enrollment['final_score'] ?? null;

$fmtCover = static function ($row): string {
    $candidates = [
        $row['class_cover_url'] ?? null,
        $row['class_cover_path'] ?? null,
        $row['cover_url'] ?? null,
        $row['course_cover_url'] ?? null,
        $row['cover_path'] ?? null,
    ];
    foreach ($candidates as $cand) {
        if (! empty($cand) && is_string($cand)) {
            $cand = trim($cand);
            if ($cand === '') {
                continue;
            }
            if (str_starts_with($cand, 'http://') || str_starts_with($cand, 'https://')) {
                return $cand;
            }
            $rel = ltrim($cand, '/');
            if (preg_match('#^(?:index\.php/)?file/(\d+)$#', $rel, $m)) {
                return site_url('file/' . $m[1]);
            }
            return base_url($rel);
        }
    }
    return base_url('assets/main/images/resources/course-details-img-1.jpg');
};

$methodBadge = static function (?string $method): array {
    return match (strtolower((string) $method)) {
        'offline', 'tatap_muka' => [
            'label' => 'Tatap Muka',
            'class' => 'bg-success text-white',
            'icon'  => 'solar:users-group-rounded-bold-duotone',
        ],
        'hybrid' => [
            'label' => 'Hybrid',
            'class' => 'bg-purple text-white',
            'icon'  => 'solar:shuffle-bold-duotone',
        ],
        default => [
            'label' => 'Online LMS',
            'class' => 'bg-primary text-white',
            'icon'  => 'solar:laptop-bold-duotone',
        ],
    };
};

$trainerRoleLabel = static function (?string $role): string {
    return match (strtolower((string) $role)) {
        'co_trainer' => 'Co-Trainer',
        'guest'      => 'Narasumber Tamu',
        default      => 'Pengajar Utama',
    };
};

$mBadge = $methodBadge($ctx['learning_method'] ?? 'online');

$bannerTone = match ($stateCode) {
    'certificate_issued', 'completed_passed'                           => 'success',
    'pre_test_required', 'module_quiz_required', 'waiting_certificate' => 'warning',
    'completed_failed'                                                 => 'danger',
    'assignment_required'                                              => 'info',
    default                                                            => 'primary',
};

$bannerIcon = match ($stateCode) {
    'certificate_issued', 'completed_passed'    => 'solar:patch-check-bold-duotone',
    'completed_failed'                          => 'solar:danger-triangle-bold-duotone',
    'waiting_certificate'                       => 'solar:hourglass-bold-duotone',
    'pre_test_required', 'module_quiz_required' => 'solar:clipboard-check-bold-duotone',
    'assignment_required'                       => 'solar:document-add-bold-duotone',
    'post_test_required'                        => 'solar:cup-star-bold-duotone',
    default                                     => 'solar:play-circle-bold-duotone',
};
?>

<div class="wsp-shell">
    <!-- 1. Hero Context Card with Framed Cover -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner align-items-start">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($ctx['name'] ?? 'Detail Kelas') ?></h1>
                <p class="wsp-hero__desc">
                    Course: <strong class="text-white"><?= esc($ctx['course_title'] ?? '-') ?></strong>
                    &middot; Periode:
                    <strong class="text-white"><?= esc(! empty($ctx['start_at']) ? date('d M Y', strtotime($ctx['start_at'])) : 'Fleksibel') ?></strong>
                    &ndash;
                    <strong class="text-white"><?= esc(! empty($ctx['end_at']) ? date('d M Y', strtotime($ctx['end_at'])) : 'Selesai') ?></strong>
                    <?php if (! empty($ctx['duration_minutes'])): ?>
                        &middot; <strong class="text-white"><?= format_learning_jp($ctx['duration_minutes']) ?></strong>
                    <?php endif; ?>
                </p>

                <?php if (! empty($ctx['location_or_link']) || ! empty($ctx['target_audience'])): ?>
                    <div class="d-flex flex-wrap gap-3 mt-2 small text-white text-opacity-85">
                        <?php if (! empty($ctx['location_or_link'])): ?>
                            <span class="d-inline-flex align-items-center gap-1">
                                <iconify-icon icon="solar:map-point-bold-duotone" class="text-warning"></iconify-icon>
                                <span><?= esc($ctx['location_or_link']) ?></span>
                            </span>
                        <?php endif; ?>
                        <?php if (! empty($ctx['target_audience'])): ?>
                            <span class="d-inline-flex align-items-center gap-1">
                                <iconify-icon icon="solar:users-group-two-rounded-bold-duotone" class="text-info"></iconify-icon>
                                <span><?= esc($ctx['target_audience']) ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="wsp-detail-hero-cover">
                <img src="<?= $fmtCover($ctx) ?>"
                     alt="<?= esc($ctx['course_title'] ?? 'Cover') ?>"
                     onerror="this.onerror=null;this.src='<?= base_url('assets/main/images/resources/course-details-img-1.jpg') ?>';">
            </div>
        </div>

        <!-- Assessment Weights Strip -->
        <div class="wsp-weights-grid">
            <div class="wsp-weight-tile">
                <span class="wsp-weight-tile__val"><?= (float) ($ctx['passing_grade'] ?? 70.0) ?>%</span>
                <span class="wsp-weight-tile__lbl">Passing Grade</span>
            </div>
            <div class="wsp-weight-tile">
                <span class="wsp-weight-tile__val"><?= (float) ($ctx['quiz_weight'] ?? 40.0) ?>%</span>
                <span class="wsp-weight-tile__lbl">Bobot Quiz</span>
            </div>
            <div class="wsp-weight-tile">
                <span class="wsp-weight-tile__val"><?= (float) ($ctx['assignment_weight'] ?? 0.0) ?>%</span>
                <span class="wsp-weight-tile__lbl">Bobot Tugas</span>
            </div>
            <div class="wsp-weight-tile">
                <span class="wsp-weight-tile__val"><?= (float) ($ctx['post_test_weight'] ?? 60.0) ?>%</span>
                <span class="wsp-weight-tile__lbl">Post-Test</span>
            </div>
        </div>
    </section>

    <!-- 2. State-Driven Status & Primary CTA Banner -->
    <section id="secStatus" class="wsp-state-banner wsp-state-banner--<?= $bannerTone ?>">
        <div class="wsp-state-banner__lead">
            <div class="wsp-state-banner__icon wsp-kpi-card__icon--<?= $bannerTone === 'success' ? 'green' : ($bannerTone === 'warning' ? 'amber' : ($bannerTone === 'danger' ? 'amber' : 'blue')) ?>">
                <iconify-icon icon="<?= $bannerIcon ?>"></iconify-icon>
            </div>
            <div class="min-w-0 flex-grow-1">
                <?php if ($stateCode === 'not_enrolled'): ?>
                    <span class="small fw-bold text-primary text-uppercase">Pendaftaran Tersedia</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Mulai Kelas Pembelajaran Ini</h2>
                    <p class="mb-0 text-muted small">Daftarkan diri Anda untuk mengakses seluruh modul pembelajaran, materi interaktif, kuis, dan ujian akhir.</p>
                <?php elseif ($stateCode === 'enrollment_pending'): ?>
                    <span class="small fw-bold text-secondary text-uppercase">Verifikasi Pendaftaran</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Pendaftaran Menunggu Persetujuan</h2>
                    <p class="mb-0 text-muted small">Permintaan pendaftaran Anda telah tersimpan dan sedang menunggu konfirmasi dari Administrator.</p>
                <?php elseif ($stateCode === 'pre_test_required'): ?>
                    <span class="small fw-bold text-warning-emphasis text-uppercase">Tahap Wajib</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Selesaikan Pre-Test Terlebih Dahulu</h2>
                    <p class="mb-0 text-muted small">Kelas ini menerapkan Pre-Test. Selesaikan Pre-Test untuk membuka akses ke modul pembelajaran pertama.</p>
                <?php elseif ($stateCode === 'in_learning'): ?>
                    <span class="small fw-bold text-primary text-uppercase">Sedang Belajar &middot; <?= (int) ($state['completed_lessons_count'] ?? 0) ?> dari <?= (int) ($state['all_lessons_count'] ?? 0) ?> materi</span>
                    <h2 class="h5 fw-bold mb-2" style="color: #082f5c;">Lanjutkan Progres Belajar Anda (<?= $pct ?>%)</h2>
                    <div class="wsp-progress-track" style="max-width: 460px;">
                        <div class="wsp-progress-fill" style="width: <?= min(100, max(0, $pct)) ?>%;"></div>
                    </div>
                <?php elseif ($stateCode === 'module_quiz_required'): ?>
                    <span class="small fw-bold text-warning-emphasis text-uppercase">Evaluasi Modul</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Kerjakan Quiz Modul</h2>
                    <p class="mb-0 text-muted small">Materi modul telah selesai. Kerjakan quiz modul untuk membuka materi pada modul berikutnya.</p>
                <?php elseif ($stateCode === 'assignment_required'): ?>
                    <span class="small fw-bold text-info-emphasis text-uppercase">Penugasan</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Kumpulkan Tugas Mandiri</h2>
                    <p class="mb-0 text-muted small">Terdapat tugas wajib yang perlu Anda kumpulkan untuk dinilai oleh instruktur.</p>
                <?php elseif ($stateCode === 'post_test_required'): ?>
                    <span class="small fw-bold text-primary text-uppercase">Tahap Akhir</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Semua Modul Selesai! Kerjakan Post-Test</h2>
                    <p class="mb-0 text-muted small">Selamat! Anda telah menuntaskan seluruh modul. Kerjakan Post-Test sebagai penentu kelulusan kelas.</p>
                <?php elseif ($stateCode === 'waiting_certificate'): ?>
                    <span class="small fw-bold text-warning-emphasis text-uppercase">Antrean Approval</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Selamat, Anda Dinyatakan Lulus!</h2>
                    <p class="mb-0 text-muted small">Nilai Akhir: <strong><?= (float) ($finalScore ?? 0) ?></strong> (Passing Grade: <?= (float) ($ctx['passing_grade'] ?? 70) ?>). Menunggu penerbitan sertifikat oleh Administrator.</p>
                <?php elseif ($stateCode === 'certificate_issued'): ?>
                    <span class="small fw-bold text-success text-uppercase">Sertifikat Terbit</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Selamat! Sertifikat Resmi Anda Telah Terbit</h2>
                    <p class="mb-0 text-muted small">No. Sertifikat: <code class="text-dark fw-bold"><?= esc($state['certificate']['certificate_number'] ?? '-') ?></code> &middot; Nilai Akhir: <strong><?= (float) ($finalScore ?? 0) ?></strong>.</p>
                <?php elseif ($stateCode === 'completed_passed'): ?>
                    <span class="small fw-bold text-success text-uppercase">Lulus</span>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Selamat, Anda Telah Lulus Pembelajaran!</h2>
                    <p class="mb-0 text-muted small">Seluruh kurikulum selesai dengan Nilai Akhir: <strong><?= (float) ($finalScore ?? 0) ?></strong>.</p>
                <?php elseif ($stateCode === 'completed_failed'): ?>
                    <span class="small fw-bold text-danger text-uppercase">Belum Lulus</span>
                    <h2 class="h5 fw-bold mb-1 text-danger">Belum Memenuhi Passing Grade</h2>
                    <p class="mb-0 text-muted small">Nilai akhir Anda <strong><?= (float) ($finalScore ?? 0) ?></strong> belum mencapai passing grade <strong><?= (float) ($ctx['passing_grade'] ?? 70) ?></strong>.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="wsp-state-banner__cta d-flex flex-column align-items-stretch align-items-md-end gap-2">
            <?php if ($stateCode === 'not_enrolled'): ?>
                <form method="post" action="<?= esc($cta['url'] ?? '#') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 shadow-sm fw-bold d-inline-flex align-items-center justify-content-center gap-1">
                        <iconify-icon icon="solar:add-circle-bold-duotone"></iconify-icon>
                        <span><?= esc($cta['label'] ?? 'Daftar Kelas Ini') ?></span>
                    </button>
                </form>
            <?php elseif (! empty($cta['disabled'])): ?>
                <button class="<?= esc($cta['class'] ?? 'btn btn-secondary') ?> rounded-pill px-4 py-2 fw-semibold" disabled>
                    <?= esc($cta['label'] ?? 'Status') ?>
                </button>
            <?php else: ?>
                <a href="<?= esc($cta['url'] ?? '#') ?>" class="<?= esc($cta['class'] ?? 'btn btn-primary') ?> rounded-pill px-4 py-2 shadow-sm fw-bold d-inline-flex align-items-center justify-content-center gap-1">
                    <iconify-icon icon="solar:play-bold-duotone"></iconify-icon>
                    <span><?= esc($cta['label'] ?? 'Mulai Belajar') ?> &raquo;</span>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- 4. Profil Instruktur -->
    <section id="secTrainers" class="wsp-panel">
        <div class="wsp-panel__head">
            <h2 class="wsp-panel__title">
                <iconify-icon icon="solar:user-speak-bold-duotone" class="text-primary fs-5"></iconify-icon>
                <span>Instruktur &amp; Tim Pengajar</span>
            </h2>
            <span class="small text-muted fw-semibold"><?= count($trainers) ?> Pengajar</span>
        </div>
        <?php if (empty($trainers)): ?>
            <p class="text-muted mb-0 small">Belum ada instruktur/trainer yang ditugaskan secara aktif pada kelas ini.</p>
        <?php else: ?>
            <div class="wsp-info-split">
                <?php foreach ($trainers as $t): ?>
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 border bg-light bg-opacity-75">
                        <div class="avatar-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width: 42px; height: 42px; font-size: 15px;">
                            <?= strtoupper(substr($t['name'] ?? 'T', 0, 2)) ?>
                        </div>
                        <div class="min-w-0">
                            <h3 class="h6 mb-0 text-dark fw-bold text-truncate"><?= esc($t['name'] ?? 'Trainer') ?></h3>
                            <span class="small text-primary fw-semibold d-block"><?= $trainerRoleLabel($t['trainer_role'] ?? 'primary') ?></span>
                            <?php if (! empty($t['email'])): ?>
                                <p class="text-muted small mb-0 text-truncate"><?= esc($t['email']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 5. Deskripsi, Tujuan & Prasyarat Kursus -->
    <section id="secOverview" class="wsp-panel">
        <div class="wsp-panel__head">
            <h2 class="wsp-panel__title">
                <iconify-icon icon="solar:document-bold-duotone" class="text-primary fs-5"></iconify-icon>
                <span>Deskripsi &amp; Ruang Lingkup Pembelajaran</span>
            </h2>
        </div>

        <?php $parsedCtxDesc = parse_class_batch_data($ctx['description'] ?? ''); ?>
        <?php if (! empty($parsedCtxDesc['description'])): ?>
            <div class="p-3 bg-light rounded-3 border mb-3">
                <strong class="d-block small text-primary fw-bold text-uppercase mb-1">Tentang Batch Kelas Ini</strong>
                <div class="text-dark small lh-base"><?= nl2br(esc($parsedCtxDesc['description'])) ?></div>
            </div>
        <?php endif; ?>

        <?php if (! empty($ctx['course_description'])): ?>
            <div class="text-muted lh-base small mb-3"><?= nl2br(esc($ctx['course_description'])) ?></div>
        <?php elseif (! empty($ctx['course_summary'])): ?>
            <div class="text-muted lh-base small mb-3"><?= nl2br(esc($ctx['course_summary'])) ?></div>
        <?php else: ?>
            <p class="text-muted mb-3 small">Deskripsi materi kursus belum tersedia.</p>
        <?php endif; ?>

        <?php if (! empty($ctx['course_learning_objectives']) || ! empty($ctx['course_prerequisites'])): ?>
            <div class="wsp-info-split">
                <?php if (! empty($ctx['course_learning_objectives'])): ?>
                    <div class="p-3 bg-light rounded-3 border">
                        <h3 class="small text-uppercase fw-bold text-dark mb-2 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:check-circle-bold-duotone" class="text-success fs-5"></iconify-icon>
                            <span>Tujuan Pembelajaran</span>
                        </h3>
                        <div class="text-muted small lh-base"><?= nl2br(esc($ctx['course_learning_objectives'])) ?></div>
                    </div>
                <?php endif; ?>

                <?php if (! empty($ctx['course_prerequisites'])): ?>
                    <div class="p-3 bg-light rounded-3 border">
                        <h3 class="small text-uppercase fw-bold text-dark mb-2 d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:shield-warning-bold-duotone" class="text-warning fs-5"></iconify-icon>
                            <span>Prasyarat Peserta</span>
                        </h3>
                        <div class="text-muted small lh-base"><?= nl2br(esc($ctx['course_prerequisites'])) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 6. Silabus Timeline & Peta Perjalanan Modul -->
    <section id="secSyllabus" class="wsp-panel">
        <div class="wsp-panel__head">
            <h2 class="wsp-panel__title">
                <iconify-icon icon="solar:map-arrow-right-bold-duotone" class="text-primary fs-5"></iconify-icon>
                <span>Silabus &amp; Alur Pembelajaran</span>
            </h2>
            <span class="small text-muted fw-semibold"><?= count($modules) ?> Modul</span>
        </div>

        <div class="wsp-timeline">
            <!-- Step 1: Pre-Test -->
            <?php if ($preTest['exists']): ?>
                <div class="wsp-timeline__node <?= $preTest['completed'] ? 'wsp-timeline__node--done' : ($stateCode === 'pre_test_required' ? 'wsp-timeline__node--active' : '') ?>">
                    <div class="wsp-syllabus-step <?= $preTest['completed'] ? 'wsp-syllabus-step--done' : ($stateCode === 'pre_test_required' ? 'wsp-syllabus-step--active' : '') ?>">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <iconify-icon icon="<?= $preTest['completed'] ? 'solar:check-circle-bold-duotone' : 'solar:pen-new-square-bold-duotone' ?>"
                                          class="<?= $preTest['completed'] ? 'text-success' : 'text-warning' ?> fs-3 flex-shrink-0"></iconify-icon>
                            <div class="min-w-0">
                                <span class="d-block text-uppercase fw-bold text-muted" style="font-size: 10.5px;">Tahap Awal &middot; Pre-Test</span>
                                <?php if ($preTest['completed'] || ($state['enrollmentStatus'] ?? '') === 'active'): ?>
                                    <a href="<?= route_to('workspace.participant.quiz.take', (string) $preTest['quiz']['id']) ?>" class="fw-bold text-dark text-decoration-none d-block text-truncate">
                                        <?= esc($preTest['quiz']['title'] ?? 'Pre-Test') ?>
                                    </a>
                                <?php else: ?>
                                    <strong class="text-dark d-block text-truncate"><?= esc($preTest['quiz']['title'] ?? 'Pre-Test') ?></strong>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <?php if ($preTest['completed']): ?>
                                <a href="<?= route_to('workspace.participant.quiz.take', (string) $preTest['quiz']['id']) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold">
                                    Tinjau (Skor <?= (float) ($preTest['attempt']['score'] ?? 0) ?>)
                                </a>
                            <?php elseif (($state['enrollmentStatus'] ?? '') === 'active'): ?>
                                <a href="<?= route_to('workspace.participant.quiz.take', (string) $preTest['quiz']['id']) ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                                    Mulai Pre-Test
                                </a>
                            <?php else: ?>
                                <span class="small text-muted fw-semibold">Terkunci</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Step 2: Modules List -->
            <?php if (empty($modules)): ?>
                <div class="alert alert-light border text-muted text-center py-4 rounded-4 small mb-3">
                    Belum ada modul pembelajaran yang dipublikasikan pada kursus ini.
                </div>
            <?php else: ?>
                <div class="modules-accordion ws-paginated-container" data-page-size="5">
                    <?php foreach ($modules as $mIndex => $mod): ?>
                        <?php
                        $firstLessonId = ! empty($mod['lessons']) ? (int) $mod['lessons'][0]['id'] : 0;
                        $isExpanded    = ($mod['is_unlocked'] && ! $mod['is_completed']) || ($mIndex === 0 && empty($modules[0]['is_completed']));
                        $collapseId    = 'wspModCollapse' . (int) $mIndex;
                        $modDone       = 0;
                        $modTotal      = ! empty($mod['lessons']) ? count($mod['lessons']) : 0;
                        foreach ($mod['lessons'] ?? [] as $lc) {
                            if (! empty($lc['is_completed'])) {
                                $modDone++;
                            }
                        }
                        ?>
                        <div class="wsp-timeline__node ws-paginated-item <?= $mod['is_completed'] ? 'wsp-timeline__node--done' : ($mod['is_unlocked'] ? 'wsp-timeline__node--active' : '') ?>">
                            <div class="wsp-mod-card <?= $mod['is_completed'] ? 'wsp-mod-card--done' : ($mod['is_unlocked'] ? 'wsp-mod-card--unlocked' : '') ?>">
                                <div class="wsp-mod-card__head" role="button" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>" aria-expanded="<?= $isExpanded ? 'true' : 'false' ?>" aria-controls="<?= $collapseId ?>">
                                    <div class="min-w-0 flex-grow-1">
                                        <span class="d-block text-muted fw-bold text-uppercase" style="font-size: 10.5px;">
                                            Modul <?= $mIndex + 1 ?> &middot; <?= $modDone ?>/<?= $modTotal ?> Materi
                                        </span>
                                        <span class="fw-bold text-dark text-truncate d-block" style="font-size: 14px;"><?= esc($mod['title']) ?></span>
                                    </div>

                                    <div class="d-flex align-items-center gap-2 flex-shrink-0" onclick="event.stopPropagation();">
                                        <?php if ($mod['is_completed'] && $firstLessonId > 0): ?>
                                            <a href="<?= route_to('workspace.participant.lesson.detail', (string) $firstLessonId) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 py-1 fw-semibold">
                                                Buka Ulang
                                            </a>
                                        <?php elseif ($mod['is_unlocked'] && $firstLessonId > 0): ?>
                                            <a href="<?= route_to('workspace.participant.lesson.detail', (string) $firstLessonId) ?>" class="btn btn-primary btn-sm rounded-pill px-3 py-1 fw-semibold">
                                                Buka Modul
                                            </a>
                                        <?php elseif (! $mod['is_unlocked']): ?>
                                            <span class="small text-muted fw-semibold">Terkunci</span>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-light border rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>" aria-label="Toggle modul">
                                            <iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon>
                                        </button>
                                    </div>
                                </div>

                                <div id="<?= $collapseId ?>" class="collapse <?= $isExpanded ? 'show' : '' ?>">
                                    <?php if (! empty($mod['lessons'])): ?>
                                        <?php foreach ($mod['lessons'] as $les): ?>
                                            <?php $canOpenLesson = ! empty($les['is_unlocked']) || ! empty($les['is_completed']); ?>
                                            <div class="wsp-mod-row">
                                                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                                    <?php if ($les['is_completed']): ?>
                                                        <iconify-icon icon="solar:check-circle-bold-duotone" class="text-success fs-5 flex-shrink-0"></iconify-icon>
                                                    <?php elseif ($canOpenLesson): ?>
                                                        <iconify-icon icon="solar:play-circle-bold-duotone" class="text-primary fs-5 flex-shrink-0"></iconify-icon>
                                                    <?php else: ?>
                                                        <iconify-icon icon="solar:lock-keyhole-linear" class="text-muted fs-5 flex-shrink-0"></iconify-icon>
                                                    <?php endif; ?>

                                                    <?php if ($canOpenLesson): ?>
                                                        <a href="<?= route_to('workspace.participant.lesson.detail', (string) $les['id']) ?>" class="text-decoration-none fw-semibold text-dark text-truncate small">
                                                            <?= esc($les['title']) ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted text-truncate small"><?= esc($les['title']) ?></span>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="d-flex align-items-center gap-2 flex-shrink-0 small text-muted">
                                                    <span class="text-uppercase" style="font-size: 10.5px;"><?= esc($les['content_type']) ?></span>
                                                    <?php if ($les['is_completed']): ?>
                                                        <span class="text-success fw-semibold">&middot; Selesai</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>

                                    <?php if (! empty($mod['quiz'])): ?>
                                        <?php $canOpenQuiz = ! empty($mod['quiz']['is_unlocked']) || ! empty($mod['quiz']['is_completed']); ?>
                                        <div class="wsp-mod-row bg-light bg-opacity-75">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <iconify-icon icon="solar:question-circle-bold-duotone" class="text-warning fs-5 flex-shrink-0"></iconify-icon>
                                                <div class="min-w-0">
                                                    <span class="d-block text-muted" style="font-size: 10px;">Quiz Evaluasi Modul</span>
                                                    <?php if ($canOpenQuiz): ?>
                                                        <a href="<?= route_to('workspace.participant.quiz.take', (string) $mod['quiz']['id']) ?>" class="small fw-bold text-dark text-truncate text-decoration-none d-block">
                                                            <?= esc($mod['quiz']['title']) ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <strong class="small text-dark text-truncate d-block"><?= esc($mod['quiz']['title']) ?></strong>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div>
                                                <?php if ($mod['quiz']['is_completed']): ?>
                                                    <a href="<?= route_to('workspace.participant.quiz.take', (string) $mod['quiz']['id']) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 py-1 fw-semibold">
                                                        Tinjau (Skor <?= (float) ($mod['quiz']['score'] ?? 0) ?>)
                                                    </a>
                                                <?php elseif ($mod['quiz']['is_unlocked']): ?>
                                                    <a href="<?= route_to('workspace.participant.quiz.take', (string) $mod['quiz']['id']) ?>" class="btn btn-warning btn-sm text-dark fw-bold rounded-pill px-3">
                                                        Kerjakan Quiz
                                                    </a>
                                                <?php else: ?>
                                                    <span class="small text-muted fw-semibold">Terkunci</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (! empty($mod['assignment'])): ?>
                                        <div class="wsp-mod-row bg-light bg-opacity-75">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <iconify-icon icon="solar:document-add-bold-duotone" class="text-info fs-5 flex-shrink-0"></iconify-icon>
                                                <div class="min-w-0">
                                                    <span class="d-block text-muted" style="font-size: 10px;">Tugas Praktik Modul</span>
                                                    <strong class="small text-dark text-truncate d-block"><?= esc($mod['assignment']['title']) ?></strong>
                                                </div>
                                            </div>
                                            <div>
                                                <?php if ($mod['assignment']['is_submitted']): ?>
                                                    <span class="small text-info-emphasis fw-bold">Terkumpul</span>
                                                <?php elseif ($mod['assignment']['is_unlocked']): ?>
                                                    <a href="<?= route_to('workspace.participant.assignment.submission', (string) $ctx['id']) ?>?assignment_id=<?= (int) $mod['assignment']['id'] ?>" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">
                                                        Submit Tugas
                                                    </a>
                                                <?php else: ?>
                                                    <span class="small text-muted fw-semibold">Terkunci</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Step N-1: Post-Test -->
            <?php if ($postTest['exists']): ?>
                <?php $canOpenPostTest = ! empty($postTest['is_unlocked']) || ! empty($postTest['completed']); ?>
                <div class="wsp-timeline__node <?= $postTest['completed'] ? 'wsp-timeline__node--done' : ($postTest['is_unlocked'] ? 'wsp-timeline__node--active' : '') ?>">
                    <div class="wsp-syllabus-step <?= $postTest['completed'] ? 'wsp-syllabus-step--done' : ($postTest['is_unlocked'] ? 'wsp-syllabus-step--active' : '') ?>">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <iconify-icon icon="solar:cup-star-bold-duotone" class="<?= $postTest['completed'] ? 'text-success' : 'text-primary' ?> fs-3 flex-shrink-0"></iconify-icon>
                            <div class="min-w-0">
                                <span class="d-block text-uppercase fw-bold text-muted" style="font-size: 10.5px;">Ujian Akhir &middot; Post-Test</span>
                                <?php if ($canOpenPostTest): ?>
                                    <a href="<?= route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']) ?>" class="fw-bold text-dark text-decoration-none d-block text-truncate">
                                        <?= esc($postTest['quiz']['title'] ?? 'Post-Test') ?>
                                    </a>
                                <?php else: ?>
                                    <strong class="text-dark d-block text-truncate"><?= esc($postTest['quiz']['title'] ?? 'Post-Test') ?></strong>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($postTest['completed']): ?>
                                <a href="<?= route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 py-1 fw-semibold">
                                    Tinjau (Skor <?= (float) ($postTest['attempt']['score'] ?? 0) ?>)
                                </a>
                                <?php if (! empty($postTest['remaining_attempts']) && (int) $postTest['remaining_attempts'] > 0 && empty($postTest['is_passed'])): ?>
                                    <a href="<?= route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']) ?>" class="btn btn-warning btn-sm text-dark rounded-pill px-3 py-1 fw-bold">
                                        Coba Ulang (<?= (int) $postTest['remaining_attempts'] ?>x)
                                    </a>
                                <?php endif; ?>
                            <?php elseif ($postTest['is_unlocked']): ?>
                                <a href="<?= route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']) ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                                    Mulai Post-Test
                                </a>
                            <?php else: ?>
                                <span class="small text-muted fw-semibold">Terkunci</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Step N: Sertifikat Kelulusan -->
            <div class="wsp-timeline__node <?= $stateCode === 'certificate_issued' ? 'wsp-timeline__node--done' : '' ?>">
                <div class="wsp-syllabus-step <?= $stateCode === 'certificate_issued' ? 'wsp-syllabus-step--done' : '' ?> mb-0">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <iconify-icon icon="solar:medal-ribbons-star-bold-duotone" class="<?= $stateCode === 'certificate_issued' ? 'text-success' : 'text-muted' ?> fs-3 flex-shrink-0"></iconify-icon>
                        <div class="min-w-0">
                            <span class="d-block text-uppercase fw-bold text-muted" style="font-size: 10.5px;">Kelulusan &amp; Sertifikat Resmi</span>
                            <strong class="text-dark d-block text-truncate">
                                <?= $stateCode === 'certificate_issued' ? 'Sertifikat Telah Diterbitkan' : ($stateCode === 'waiting_certificate' ? 'Menunggu Penerbitan Administrator' : 'Terbuka Setelah Memenuhi Syarat Kelulusan') ?>
                            </strong>
                        </div>
                    </div>
                    <div>
                        <?php if ($stateCode === 'certificate_issued'): ?>
                            <a href="<?= route_to('workspace.participant.certificate.download', (string) $state['certificate']['id']) ?>" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1">
                                <iconify-icon icon="solar:download-minimalistic-bold-duotone"></iconify-icon>
                                <span>Unduh Sertifikat</span>
                            </a>
                        <?php elseif ($stateCode === 'waiting_certificate'): ?>
                            <span class="small text-warning-emphasis fw-bold">Antrean Approval</span>
                        <?php else: ?>
                            <span class="small text-muted fw-semibold">Belum Terbuka</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
