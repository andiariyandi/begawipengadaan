<?php
/**
 * Trainer Home - Teaching Studio Workspace
 */
$hasClasses         = $hasClasses ?? false;
$stats              = $stats ?? ['totalClasses' => 0, 'activeParticipants' => 0, 'avgProgress' => 0.0, 'pendingReviews' => 0, 'totalQuizzes' => 0];
$classes            = $assignedClasses ?? [];
$pendingSubmissions = $pendingSubmissionsList ?? [];
$activities         = $recentActivities ?? [];
$firstClass         = ! empty($classes) ? $classes[0] : null;
$firstPending       = ! empty($pendingSubmissions) ? $pendingSubmissions[0] : null;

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
            'class' => 'bg-success-subtle text-success border border-success-subtle',
            'icon'  => 'fas fa-chalkboard-teacher',
        ],
        'hybrid' => [
            'label' => 'Hybrid',
            'class' => 'bg-purple-subtle text-purple border border-purple-subtle',
            'icon'  => 'fas fa-shuffle',
        ],
        default => [
            'label' => 'Online LMS',
            'class' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'icon'  => 'fas fa-laptop',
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
?>

<div class="trainer-workspace-home">

    <!-- 1. TEACHING STUDIO HERO & URGENT REVIEW SPOTLIGHT -->
    <section class="wsh-hero wsh-hero--trainer">
        <div class="wsh-hero__grid">
            <div>
                <h1 class="wsh-hero__title">Halo, <?= esc($userName ?? 'Pengajar') ?>!</h1>
                <p class="wsh-hero__desc">
                    Kelola kurikulum modul pembelajaran, susun evaluasi kuis, berikan penilaian &amp; feedback atas submisi peserta, dan pantau progres ketuntasan tiap kelas secara real-time.
                </p>
            </div>

            <div>
                <?php if (! empty($firstPending)): ?>
                    <div class="wsh-spotlight">
                        <div class="wsh-spotlight__top">
                            <span class="wsh-spotlight__eyebrow">
                                <iconify-icon icon="solar:inbox-in-bold"></iconify-icon>
                                <span>Antrean Penilaian Mendesak</span>
                            </span>
                            <span class="badge bg-danger text-white rounded-pill px-2 py-0.5" style="font-size: 11px;">
                                <?= (int) ($stats['pendingReviews'] ?? 0) ?> Menunggu
                            </span>
                        </div>
                        <h3 class="wsh-spotlight__title"><?= esc($firstPending['assignment_title'] ?? 'Submisi Tugas Peserta') ?></h3>
                        <p class="wsh-spotlight__sub">
                            Peserta: <strong><?= esc($firstPending['student_name'] ?? 'Peserta') ?></strong> &middot; <?= esc($firstPending['class_name'] ?? '-') ?>
                        </p>
                        <a href="<?= route_to('workspace.trainer.submission.review', $firstPending['submission_id']) ?>" class="wsh-spotlight__cta">
                            <iconify-icon icon="solar:pen-new-square-bold"></iconify-icon>
                            <span>Tinjau &amp; Beri Nilai Sekarang</span>
                        </a>
                    </div>
                <?php elseif (! empty($firstClass)): ?>
                    <div class="wsh-spotlight">
                        <div class="wsh-spotlight__top">
                            <span class="wsh-spotlight__eyebrow">
                                <iconify-icon icon="solar:layers-bold"></iconify-icon>
                                <span>Kelas Utama Anda</span>
                            </span>
                            <span class="badge bg-success text-white rounded-pill px-2 py-0.5" style="font-size: 11px;">
                                <?= esc($firstClass['avg_progress'] ?? 0.0) ?>% Progres
                            </span>
                        </div>
                        <h3 class="wsh-spotlight__title"><?= esc($firstClass['name'] ?? 'Kelas Pembelajaran') ?></h3>
                        <p class="wsh-spotlight__sub"><?= esc($firstClass['course_title'] ?? '') ?></p>
                        <div class="progress rounded-pill mb-3" style="height: 6px; background: rgba(255, 255, 255, 0.2);">
                            <div class="progress-bar bg-warning rounded-pill" role="progressbar" style="width: <?= esc($firstClass['avg_progress'] ?? 0.0) ?>%"></div>
                        </div>
                        <a href="<?= route_to('workspace.trainer.class.detail', $firstClass['class_id']) ?>" class="wsh-spotlight__cta">
                            <span>Buka Ruang Kendali Kelas</span>
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="wsh-spotlight text-center">
                        <iconify-icon icon="solar:chalkboard-bold-duotone" style="font-size: 32px; color: #34d399;"></iconify-icon>
                        <h3 class="wsh-spotlight__title mt-1">Siap Memulai Pengajaran?</h3>
                        <p class="wsh-spotlight__sub">Lihat katalog kelas atau koordinasikan penugasan kelas dengan administrator.</p>
                        <a href="<?= route_to('workspace.trainer.classes') ?>" class="wsh-spotlight__cta">
                            <span>Lihat Daftar Kelas</span>
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 2. 4 TRAINER KPI MICRO-BLOCKS -->
    <div class="wsh-kpi-grid">
        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico">
                <iconify-icon icon="solar:layers-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Kelas Diampu</span>
                <div class="wsh-kpi-card__val"><?= number_format((int) ($stats['totalClasses'] ?? 0)) ?></div>
                <span class="wsh-kpi-card__sub">penugasan aktif</span>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-sky">
                <iconify-icon icon="solar:users-group-two-rounded-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Peserta Aktif</span>
                <div class="wsh-kpi-card__val"><?= number_format((int) ($stats['activeParticipants'] ?? 0)) ?></div>
                <span class="wsh-kpi-card__sub">peserta dalam kelas</span>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-emerald">
                <iconify-icon icon="solar:graph-up-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Rata-rata Ketuntasan</span>
                <div class="wsh-kpi-card__val"><?= esc($stats['avgProgress'] ?? 0.0) ?>%</div>
                <span class="wsh-kpi-card__sub text-success">progres seluruh kelas</span>
            </div>
        </div>

        <div class="wsh-kpi-card <?= ((int) ($stats['pendingReviews'] ?? 0) > 0) ? 'is-alert' : '' ?>">
            <div class="wsh-kpi-card__ico is-amber">
                <iconify-icon icon="solar:checklist-minimalistic-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Tugas Perlu Review</span>
                <div class="wsh-kpi-card__val"><?= (int) ($stats['pendingReviews'] ?? 0) ?></div>
                <span class="wsh-kpi-card__sub"><?= (int) ($stats['totalQuizzes'] ?? 0) ?> assessment aktif</span>
            </div>
        </div>
    </div>

    <!-- 3. PUSAT AKSI CEPAT PENGAJAR -->
    <div class="wsh-panel mb-4">
        <div class="wsh-panel__head">
            <div>
                <h2 class="wsh-panel__title">
                    <iconify-icon icon="solar:bolt-circle-bold-duotone" style="color: #f59e0b;"></iconify-icon>
                    <span>Pusat Aksi Pengajar</span>
                </h2>
                <span class="wsh-panel__sub">Akses kilat pengelolaan konten materi, ujian, evaluasi, dan peserta</span>
            </div>
        </div>
        <div class="wsh-actions-grid">
            <a href="<?= route_to('workspace.trainer.all-materials') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico"><iconify-icon icon="solar:book-2-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Kelola Materi</span>
                    <span class="wsh-action-tile__sub">Modul, PDF &amp; video</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.trainer.all-quizzes') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-emerald"><iconify-icon icon="solar:check-square-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Assessment &amp; Kuis</span>
                    <span class="wsh-action-tile__sub">Pre-test &amp; post-test</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.trainer.all-progress') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-amber"><iconify-icon icon="solar:pen-new-square-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Review Submission</span>
                    <span class="wsh-action-tile__sub">Evaluasi &amp; feedback</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.trainer.all-participants') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-sky"><iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Peserta &amp; Progres</span>
                    <span class="wsh-action-tile__sub">Pantau kemajuan siswa</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.trainer.events') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-blue"><iconify-icon icon="solar:calendar-mark-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Event &amp; Rapat Saya</span>
                    <span class="wsh-action-tile__sub">Agenda, QR &amp; Notulen</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.regulations') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-navy"><iconify-icon icon="solar:scale-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Portal Regulasi PBJ</span>
                    <span class="wsh-action-tile__sub">DIREL PBJ &amp; SOP internal</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
        </div>
    </div>

    <!-- 4. ANTREAN TUGAS MENUNGGU EVALUASI -->
    <?php if (! empty($pendingSubmissions)): ?>
        <div class="wsh-panel wsh-panel--urgent mb-4">
            <div class="wsh-panel__head">
                <div>
                    <h2 class="wsh-panel__title">
                        <iconify-icon icon="solar:inbox-in-bold-duotone" style="color: #d97706;"></iconify-icon>
                        <span>Antrean Tugas Menunggu Evaluasi</span>
                    </h2>
                    <span class="wsh-panel__sub">Submisi tugas peserta yang siap dinilai dan diberi catatan masukan</span>
                </div>
                <a href="<?= route_to('workspace.trainer.all-progress') ?>" class="wsh-panel__link">
                    Semua Submisi (<?= count($pendingSubmissions) ?>)
                </a>
            </div>
            <div class="table-responsive ws-paginated-container" data-page-size="5">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">Peserta</th>
                            <th class="small text-uppercase text-muted">Tugas &amp; Kelas</th>
                            <th class="small text-uppercase text-muted">Waktu Kumpul</th>
                            <th class="small text-uppercase text-muted text-end">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingSubmissions as $sub): ?>
                            <tr class="ws-paginated-item">
                                <td>
                                    <?php $stUid = (int) ($sub['student_user_id'] ?? 0); ?>
                                    <?php if ($stUid > 0): ?>
                                        <button type="button" class="ws-user-trigger d-block mb-1" data-ws-user-id="<?= $stUid ?>" title="Lihat Detail Profil Peserta">
                                            <?= esc($sub['student_name'] ?? 'Peserta') ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                        </button>
                                    <?php else: ?>
                                        <div class="fw-semibold text-navy"><?= esc($sub['student_name'] ?? 'Peserta') ?></div>
                                    <?php endif; ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis small rounded-pill">Menunggu Review</span>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark"><?= esc($sub['assignment_title'] ?? 'Tugas') ?></div>
                                    <small class="text-muted"><?= esc($sub['class_name'] ?? '-') ?></small>
                                </td>
                                <td class="text-muted small">
                                    <i class="far fa-clock me-1"></i>
                                    <?= esc(! empty($sub['submitted_at']) ? date('d/m/Y H:i', strtotime($sub['submitted_at'])) : '-') ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= route_to('workspace.trainer.submission.review', $sub['submission_id']) ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                                        <i class="fas fa-edit me-1"></i> Review &amp; Nilai
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- 5. 2 KOLOM: KELAS AKTIF SAYA vs AKTIVITAS PEMBELAJARAN TERKINI -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="wsh-panel h-100">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:layers-minimalistic-bold-duotone"></iconify-icon>
                            <span>Kelas Aktif Saya</span>
                        </h2>
                        <span class="wsh-panel__sub">Kelas yang ditugaskan kepada Anda sebagai pengajar</span>
                    </div>
                    <a href="<?= route_to('workspace.trainer.classes') ?>" class="wsh-panel__link">
                        Semua Kelas (<?= count($classes) ?>)
                    </a>
                </div>

                <?php if (empty($classes)): ?>
                    <div class="wsh-empty">
                        <iconify-icon icon="solar:chalkboard-bold-duotone"></iconify-icon>
                        <p class="mb-0 small">Belum ada kelas yang ditugaskan kepada Anda saat ini.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3 ws-paginated-container wsh-swipe-row" data-page-size="4">
                        <?php foreach ($classes as $c): ?>
                            <?php $mb = $methodBadge($c['learning_method'] ?? null); ?>
                            <?php
                            $hcStat = strtolower((string) ($c['class_status'] ?? 'active'));
                            $hcBadge = match ($hcStat) {
                                'active', 'ongoing', 'berlangsung', 'aktif' => ['class' => 'bg-success-subtle text-success', 'label' => 'Aktif'],
                                'scheduled', 'open', 'published', 'terbuka' => ['class' => 'bg-primary-subtle text-primary', 'label' => 'Terbuka'],
                                'completed', 'closed', 'selesai'            => ['class' => 'bg-secondary-subtle text-secondary', 'label' => 'Selesai'],
                                default                                     => ['class' => 'bg-warning-subtle text-warning', 'label' => 'Draft'],
                            };
                            ?>
                            <div class="ws-class-card p-3 ws-paginated-item rounded-4 border bg-white">
                                <div class="row g-3 align-items-center">
                                    <div class="col-12 col-sm-4 col-md-3">
                                        <div class="rounded-3 overflow-hidden border bg-light position-relative" style="aspect-ratio: 16/10;">
                                            <img src="<?= $fmtCover($c) ?>" alt="<?= esc($c['name'] ?? 'Cover') ?>" class="w-100 h-100 object-fit-cover" onerror="this.onerror=null;this.src='<?= base_url('assets/main/images/resources/course-details-img-1.jpg') ?>';">
                                            <span class="badge position-absolute top-0 start-0 m-1 rounded-pill px-2 py-0 <?= $mb['class'] ?>" style="font-size: 0.65rem;">
                                                <?= $mb['label'] ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-8 col-md-9">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="d-flex flex-wrap align-items-center gap-1">
                                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-0.5 small fw-bold"><?= esc($c['code'] ?? 'KELAS') ?></span>
                                                <span class="badge <?= $hcBadge['class'] ?> rounded-pill px-2 py-0.5 small"><?= esc($hcBadge['label']) ?></span>
                                                <?php if (! empty($c['trainer_role'])): ?>
                                                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-0.5 small">
                                                        <?= $trainerRoleLabel($c['trainer_role']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted text-nowrap fw-semibold">
                                                <i class="fas fa-users me-1 text-primary"></i><?= (int) ($c['participant_count'] ?? 0) ?> Peserta
                                            </small>
                                        </div>
                                        <h3 class="h6 fw-bold text-navy mb-0"><?= esc($c['name'] ?? '-') ?></h3>
                                        <p class="small text-muted mb-2 text-truncate"><?= esc($c['course_title'] ?? '-') ?></p>

                                        <div class="d-flex justify-content-between align-items-center small text-muted mb-1" style="font-size: 11.5px;">
                                            <span>Rata-rata Progres</span>
                                            <span class="fw-bold text-navy"><?= esc($c['avg_progress'] ?? 0.0) ?>%</span>
                                        </div>
                                        <div class="progress rounded-pill mb-2" style="height: 5px; background: #eef2f7;">
                                            <div class="progress-bar bg-success rounded-pill" role="progressbar" style="width: <?= esc($c['avg_progress'] ?? 0.0) ?>%"></div>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-1">
                                            <small class="text-muted" style="font-size: 11.5px;">
                                                <?= (int) ($c['module_count'] ?? 0) ?> Modul &middot;
                                                <?= (int) ($c['assignment_count'] ?? 0) ?> Tugas &middot;
                                                <?= (int) ($c['quiz_count'] ?? 0) ?> Kuis
                                            </small>
                                            <a href="<?= route_to('workspace.trainer.class.detail', $c['class_id']) ?>" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                                                Ruang Kendali <i class="fas fa-arrow-right ms-1"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="wsh-panel h-100">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:history-bold-duotone" style="color: #059669;"></iconify-icon>
                            <span>Aktivitas Pembelajaran Terkini</span>
                        </h2>
                        <span class="wsh-panel__sub">Pembaruan real-time dari siswa kelas Anda</span>
                    </div>
                </div>

                <?php if (empty($activities)): ?>
                    <div class="wsh-empty">
                        <iconify-icon icon="solar:history-bold-duotone"></iconify-icon>
                        <p class="mb-0 small">Belum ada aktivitas tercatat baru-baru ini.</p>
                    </div>
                <?php else: ?>
                    <div class="timeline position-relative ps-3 ws-paginated-container" style="border-left: 2px solid #e2e8f0;" data-page-size="5">
                        <?php foreach ($activities as $act): ?>
                            <div class="timeline-item mb-3 position-relative ws-paginated-item">
                                <div class="position-absolute rounded-circle bg-white border border-2 border-primary" style="width: 12px; height: 12px; left: -23px; top: 4px;"></div>
                                <div>
                                    <?php if ($act['type'] === 'enrollment'): ?>
                                        <p class="mb-0 small"><strong class="text-navy"><?= esc($act['user_name'] ?? 'Peserta') ?></strong> bergabung ke kelas <span class="text-primary fw-medium"><?= esc($act['class_name'] ?? '-') ?></span>.</p>
                                    <?php elseif ($act['type'] === 'lesson_completed'): ?>
                                        <p class="mb-0 small"><strong class="text-navy"><?= esc($act['user_name'] ?? 'Peserta') ?></strong> menyelesaikan materi <em><?= esc($act['lesson_title'] ?? 'Materi') ?></em>.</p>
                                    <?php elseif ($act['type'] === 'submission'): ?>
                                        <p class="mb-0 small"><strong class="text-navy"><?= esc($act['user_name'] ?? 'Peserta') ?></strong> mengumpulkan tugas <em><?= esc($act['assignment_title'] ?? 'Tugas') ?></em>.</p>
                                    <?php elseif ($act['type'] === 'quiz_completed'): ?>
                                        <p class="mb-0 small"><strong class="text-navy"><?= esc($act['user_name'] ?? 'Peserta') ?></strong> menyelesaikan ujian/kuis <span class="text-success fw-medium"><?= esc($act['quiz_title'] ?? 'Kuis') ?></span>.</p>
                                    <?php endif; ?>
                                    <small class="text-muted" style="font-size: 11px;">
                                        <i class="far fa-clock me-1"></i><?= esc(! empty($act['time']) ? date('d M Y, H:i', strtotime($act['time'])) : '-') ?> WIB
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>
