<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<div class="admin-workspace-home">

    <!-- 1. EXECUTIVE COMMAND HERO & ECOSYSTEM SPOTLIGHT -->
    <section class="wsh-hero wsh-hero--admin">
        <div class="wsh-hero__grid">
            <div>
                <h1 class="wsh-hero__title">Halo, <?= esc($userName ?? 'Admin') ?>!</h1>
                <p class="wsh-hero__desc">
                    Ringkasan eksekutif &amp; pengawasan menyeluruh aktivitas pembelajaran, operasional pengguna, penugasan instruktur, pelaksanaan event, hingga integritas penerbitan sertifikat resmi.
                </p>
            </div>

            <div>
                <div class="wsh-spotlight">
                    <div class="wsh-spotlight__top">
                        <span class="wsh-spotlight__eyebrow">
                            <iconify-icon icon="solar:graph-up-bold"></iconify-icon>
                            <span>Status Ekosistem PBJ</span>
                        </span>
                        <span class="badge bg-success text-white rounded-pill px-2 py-0.5" style="font-size: 11px;">
                            <?= number_format((int) ($stats['activeUsers'] ?? 0)) ?> Aktif
                        </span>
                    </div>
                    <h3 class="wsh-spotlight__title">Tata Kelola &amp; Pengawasan Terpadu</h3>
                    <p class="wsh-spotlight__sub">
                        <?= (int) ($stats['activeClasses'] ?? 0) ?> Kelas &middot; <?= number_format((int) ($stats['totalCerts'] ?? 0)) ?> Sertifikat &middot; <?= (int) ($stats['activeEvents'] ?? 0) ?> Event
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= route_to('workspace.admin.access.users') ?>" class="wsh-spotlight__cta flex-grow-1">
                            <iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon>
                            <span>Kelola User &amp; Akses</span>
                        </a>
                        <a href="<?= route_to('workspace.admin.landing') ?>" class="btn btn-outline-light btn-sm rounded-3 px-3 fw-semibold d-inline-flex align-items-center" style="white-space: nowrap;">
                            Kelola Landing
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. 6 EXECUTIVE KPI MICRO-BLOCKS -->
    <?php $execPending = (int) (($stats['pendingVerif'] ?? 0) + ($stats['pendingApprov'] ?? 0)); ?>
    <div class="wsh-kpi-grid wsh-kpi-grid--compact">
        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico">
                <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Total Pengguna</span>
                <div class="wsh-kpi-card__val"><?= number_format((int) ($stats['totalUsers'] ?? 0)) ?></div>
                <span class="wsh-kpi-card__sub text-success"><?= (int) ($stats['activeUsers'] ?? 0) ?> aktif</span>
            </div>
        </div>

        <div class="wsh-kpi-card <?= $execPending > 0 ? 'is-alert' : '' ?>">
            <div class="wsh-kpi-card__ico is-amber">
                <iconify-icon icon="solar:stamp-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Pending Approval</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', $execPending) ?></div>
                <span class="wsh-kpi-card__sub"><?= (int) ($stats['pendingVerif'] ?? 0) ?> verif user</span>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-sky">
                <iconify-icon icon="solar:layers-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Kelas Aktif</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', (int) ($stats['activeClasses'] ?? 0)) ?></div>
                <span class="wsh-kpi-card__sub"><?= (int) ($stats['totalEnroll'] ?? 0) ?> peserta</span>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-emerald">
                <iconify-icon icon="solar:presentation-graph-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Trainer Bertugas</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', (int) ($stats['activeTrainers'] ?? 0)) ?></div>
                <span class="wsh-kpi-card__sub">instruktur aktif</span>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-rose">
                <iconify-icon icon="solar:calendar-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Event Aktif</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', (int) ($stats['activeEvents'] ?? 0)) ?></div>
                <span class="wsh-kpi-card__sub"><?= (int) ($stats['totalEventReg'] ?? 0) ?> pendaftar</span>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-amber">
                <iconify-icon icon="solar:medal-ribbon-star-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Sertifikat Terbit</span>
                <div class="wsh-kpi-card__val"><?= number_format((int) ($stats['totalCerts'] ?? 0)) ?></div>
                <span class="wsh-kpi-card__sub"><?= (int) ($stats['pendingCerts'] ?? 0) ?> antrean</span>
            </div>
        </div>
    </div>

    <!-- 3. EXECUTIVE HEALTH RADAR (4 DOMAIN PBJ) -->
    <div class="wsh-panel mb-4">
        <div class="wsh-panel__head">
            <div>
                <h2 class="wsh-panel__title">
                    <iconify-icon icon="solar:heart-pulse-bold-duotone" style="color: #0c5aa6;"></iconify-icon>
                    <span>Executive Health Radar (4 Domain PBJ)</span>
                </h2>
                <span class="wsh-panel__sub">Diagnostik kelulusan peserta, evaluasi trainer, penerbitan sertifikat, dan presensi agenda</span>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill small fw-semibold">
                <i class="fas fa-check-circle me-1"></i> Sistem Berjalan Sehat
            </span>
        </div>

        <div class="row g-3 wsh-swipe-row">
            <!-- Radar 1: Kelulusan Akademik -->
            <div class="col-12 col-md-6 col-xl-3">
                <div class="ws-radar-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="ws-radar-avatar" style="background: #eff6ff; color: #2563eb;">
                                <iconify-icon icon="solar:square-academic-cap-bold-duotone"></iconify-icon>
                            </div>
                            <span class="badge <?= esc($healthRadar['completion']['badge'] ?? 'bg-primary text-white') ?> rounded-pill small px-2 py-1">
                                <i class="<?= esc($healthRadar['completion']['icon'] ?? 'fas fa-info-circle') ?> me-1"></i><?= esc($healthRadar['completion']['status'] ?? 'Normal') ?>
                            </span>
                        </div>
                        <span class="text-muted small fw-semibold d-block" style="font-size: 0.78rem;">Kelulusan Akademik</span>
                        <div class="h3 fw-bold text-navy mb-0"><?= number_format((float) ($healthRadar['completion']['rate'] ?? 0), 1) ?><span class="fs-6 fw-normal text-muted ms-1">%</span></div>
                        <div class="ws-radar-meter">
                            <div class="ws-radar-meter-fill bg-primary" style="width: <?= min(100, max(5, (float) ($healthRadar['completion']['rate'] ?? 0))) ?>%;"></div>
                        </div>
                    </div>
                    <div>
                        <p class="small text-muted mb-1" style="font-size: 0.72rem; line-height: 1.3; min-height: 28px;">
                            <?= esc($healthRadar['completion']['note'] ?? '') ?>
                        </p>
                        <div class="pt-2 border-top d-flex justify-content-between text-muted small" style="font-size: 0.7rem;">
                            <span>Peserta Lulus:</span>
                            <strong class="text-navy"><?= number_format((int) ($healthRadar['completion']['completed'] ?? 0)) ?> / <?= number_format((int) ($healthRadar['completion']['total'] ?? 0)) ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Radar 2: Evaluasi Tugas Trainer -->
            <div class="col-12 col-md-6 col-xl-3">
                <div class="ws-radar-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="ws-radar-avatar" style="background: #fefce8; color: #ca8a04;">
                                <iconify-icon icon="solar:bolt-bold-duotone"></iconify-icon>
                            </div>
                            <span class="badge <?= esc($healthRadar['turnaround']['badge'] ?? 'bg-warning text-dark') ?> rounded-pill small px-2 py-1">
                                <i class="<?= esc($healthRadar['turnaround']['icon'] ?? 'fas fa-info-circle') ?> me-1"></i><?= esc($healthRadar['turnaround']['status'] ?? 'Moderat') ?>
                            </span>
                        </div>
                        <span class="text-muted small fw-semibold d-block" style="font-size: 0.78rem;">Evaluasi Tugas Trainer</span>
                        <div class="h3 fw-bold text-navy mb-0"><?= number_format((float) ($healthRadar['turnaround']['rate'] ?? 0), 1) ?><span class="fs-6 fw-normal text-muted ms-1">%</span></div>
                        <div class="ws-radar-meter">
                            <div class="ws-radar-meter-fill bg-warning" style="width: <?= min(100, max(5, (float) ($healthRadar['turnaround']['rate'] ?? 0))) ?>%;"></div>
                        </div>
                    </div>
                    <div>
                        <p class="small text-muted mb-1" style="font-size: 0.72rem; line-height: 1.3; min-height: 28px;">
                            <?= esc($healthRadar['turnaround']['note'] ?? '') ?>
                        </p>
                        <div class="pt-2 border-top d-flex justify-content-between text-muted small" style="font-size: 0.7rem;">
                            <span>Tugas Dinilai:</span>
                            <strong class="text-navy"><?= number_format((int) ($healthRadar['turnaround']['graded'] ?? 0)) ?> (<?= number_format((int) ($healthRadar['turnaround']['pending'] ?? 0)) ?> antrean)</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Radar 3: Penerbitan Sertifikat -->
            <div class="col-12 col-md-6 col-xl-3">
                <div class="ws-radar-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="ws-radar-avatar" style="background: #f0fdf4; color: #16a34a;">
                                <iconify-icon icon="solar:medal-ribbon-bold-duotone"></iconify-icon>
                            </div>
                            <span class="badge <?= esc($healthRadar['certVelocity']['badge'] ?? 'bg-success text-white') ?> rounded-pill small px-2 py-1">
                                <i class="<?= esc($healthRadar['certVelocity']['icon'] ?? 'fas fa-check-circle') ?> me-1"></i><?= esc($healthRadar['certVelocity']['status'] ?? 'Terkendali') ?>
                            </span>
                        </div>
                        <span class="text-muted small fw-semibold d-block" style="font-size: 0.78rem;">Penerbitan Sertifikat</span>
                        <div class="h3 fw-bold text-navy mb-0"><?= number_format((float) ($healthRadar['certVelocity']['rate'] ?? 0), 1) ?><span class="fs-6 fw-normal text-muted ms-1">%</span></div>
                        <div class="ws-radar-meter">
                            <div class="ws-radar-meter-fill bg-success" style="width: <?= min(100, max(5, (float) ($healthRadar['certVelocity']['rate'] ?? 0))) ?>%;"></div>
                        </div>
                    </div>
                    <div>
                        <p class="small text-muted mb-1" style="font-size: 0.72rem; line-height: 1.3; min-height: 28px;">
                            <?= esc($healthRadar['certVelocity']['note'] ?? '') ?>
                        </p>
                        <div class="pt-2 border-top d-flex justify-content-between text-muted small" style="font-size: 0.7rem;">
                            <span>Bulan Ini:</span>
                            <strong class="text-success">+<?= number_format((int) ($healthRadar['certVelocity']['thisMonth'] ?? 0)) ?> terbit</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Radar 4: Presensi Kegiatan Event -->
            <div class="col-12 col-md-6 col-xl-3">
                <div class="ws-radar-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="ws-radar-avatar" style="background: #fef2f2; color: #dc2626;">
                                <iconify-icon icon="solar:user-check-rounded-bold-duotone"></iconify-icon>
                            </div>
                            <span class="badge <?= esc($healthRadar['attendance']['badge'] ?? 'bg-danger text-white') ?> rounded-pill small px-2 py-1">
                                <i class="<?= esc($healthRadar['attendance']['icon'] ?? 'fas fa-info-circle') ?> me-1"></i><?= esc($healthRadar['attendance']['status'] ?? 'Sedang') ?>
                            </span>
                        </div>
                        <span class="text-muted small fw-semibold d-block" style="font-size: 0.78rem;">Presensi Kegiatan Event</span>
                        <div class="h3 fw-bold text-navy mb-0"><?= number_format((float) ($healthRadar['attendance']['rate'] ?? 0), 1) ?><span class="fs-6 fw-normal text-muted ms-1">%</span></div>
                        <div class="ws-radar-meter">
                            <div class="ws-radar-meter-fill bg-danger" style="width: <?= min(100, max(5, (float) ($healthRadar['attendance']['rate'] ?? 0))) ?>%;"></div>
                        </div>
                    </div>
                    <div>
                        <p class="small text-muted mb-1" style="font-size: 0.72rem; line-height: 1.3; min-height: 28px;">
                            <?= esc($healthRadar['attendance']['note'] ?? '') ?>
                        </p>
                        <div class="pt-2 border-top d-flex justify-content-between text-muted small" style="font-size: 0.7rem;">
                            <span>Kehadiran Sah:</span>
                            <strong class="text-navy"><?= number_format((int) ($healthRadar['attendance']['attended'] ?? 0)) ?> / <?= number_format((int) ($healthRadar['attendance']['total'] ?? 0)) ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. MONITORING UTILISASI ASET & ROLE SIMULATOR -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="wsh-panel h-100">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:database-bold-duotone"></iconify-icon>
                            <span>Utilisasi Berkas &amp; Aset Pembelajaran</span>
                        </h2>
                        <span class="wsh-panel__sub">Kapasitas penyimpanan dokumen materi, kuis, dan file sertifikat resmi</span>
                    </div>
                    <span class="badge bg-light text-navy border px-3 py-1.5 rounded-pill small fw-bold">
                        <i class="fas fa-hdd me-1 text-primary"></i> <?= esc($assetStats['storageFormatted'] ?? '0 MB') ?> Terpakai
                    </span>
                </div>
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 text-center border h-100">
                            <iconify-icon icon="solar:document-text-bold-duotone" style="font-size: 28px; color: #0c5aa6;"></iconify-icon>
                            <span class="text-muted small d-block mt-1" style="font-size: 0.75rem;">Berkas Terkelola</span>
                            <h4 class="h5 fw-bold text-navy mb-0"><?= number_format((int) ($assetStats['totalFiles'] ?? 0)) ?></h4>
                            <small class="text-muted" style="font-size: 0.68rem;">dokumen diunggah</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 text-center border h-100">
                            <iconify-icon icon="solar:book-2-bold-duotone" style="font-size: 28px; color: #059669;"></iconify-icon>
                            <span class="text-muted small d-block mt-1" style="font-size: 0.75rem;">Materi &amp; Lesson</span>
                            <h4 class="h5 fw-bold text-navy mb-0"><?= number_format((int) ($assetStats['totalLessons'] ?? 0)) ?></h4>
                            <small class="text-muted" style="font-size: 0.68rem;">materi kurikulum</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 text-center border h-100">
                            <iconify-icon icon="solar:question-circle-bold-duotone" style="font-size: 28px; color: #d97706;"></iconify-icon>
                            <span class="text-muted small d-block mt-1" style="font-size: 0.75rem;">Instrumen Kuis</span>
                            <h4 class="h5 fw-bold text-navy mb-0"><?= number_format((int) ($assetStats['totalQuizzes'] ?? 0)) ?></h4>
                            <small class="text-muted" style="font-size: 0.68rem;">evaluasi asesmen</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 text-center border h-100">
                            <iconify-icon icon="solar:diploma-verified-bold-duotone" style="font-size: 28px; color: #e11d48;"></iconify-icon>
                            <span class="text-muted small d-block mt-1" style="font-size: 0.75rem;">PDF Sertifikat</span>
                            <h4 class="h5 fw-bold text-navy mb-0"><?= number_format((int) ($stats['totalCerts'] ?? 0)) ?></h4>
                            <small class="text-muted" style="font-size: 0.68rem;">arsip digital</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="wsh-panel h-100">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:eye-scan-bold-duotone" style="color: #d97706;"></iconify-icon>
                            <span>Role Simulator</span>
                        </h2>
                        <span class="wsh-panel__sub">Pratinjau sudut pandang peran lain</span>
                    </div>
                </div>
                <div class="d-flex flex-column gap-2">
                    <a href="<?= route_to('workspace.participant.classes') ?>" class="wsh-role-switch">
                        <span class="d-inline-flex align-items-center gap-2">
                            <iconify-icon icon="solar:square-academic-cap-bold-duotone" style="font-size: 19px; color: #0c5aa6;"></iconify-icon>
                            <span>Sudut Pandang Peserta</span>
                        </span>
                        <iconify-icon icon="solar:arrow-right-linear" style="color: #64748b;"></iconify-icon>
                    </a>
                    <a href="<?= route_to('workspace.trainer.home') ?>" class="wsh-role-switch">
                        <span class="d-inline-flex align-items-center gap-2">
                            <iconify-icon icon="solar:presentation-graph-bold-duotone" style="font-size: 19px; color: #059669;"></iconify-icon>
                            <span>Sudut Pandang Pengajar</span>
                        </span>
                        <iconify-icon icon="solar:arrow-right-linear" style="color: #64748b;"></iconify-icon>
                    </a>
                    <a href="<?= route_to('workspace.operator.home') ?>" class="wsh-role-switch">
                        <span class="d-inline-flex align-items-center gap-2">
                            <iconify-icon icon="solar:settings-bold-duotone" style="font-size: 19px; color: #d97706;"></iconify-icon>
                            <span>Sudut Pandang Operator</span>
                        </span>
                        <iconify-icon icon="solar:arrow-right-linear" style="color: #64748b;"></iconify-icon>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. PINTASAN AKSES CEPAT EKSEKUTIF -->
    <div class="wsh-panel mb-4">
        <div class="wsh-panel__head">
            <div>
                <h2 class="wsh-panel__title">
                    <iconify-icon icon="solar:compass-bold-duotone"></iconify-icon>
                    <span>Pintasan Akses Cepat Eksekutif</span>
                </h2>
                <span class="wsh-panel__sub">Akses kilat monitoring, verifikasi, evaluasi, dan pengelolaan sistem</span>
            </div>
        </div>
        <div class="wsh-actions-grid">
            <a href="<?= route_to('workspace.admin.learning') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-navy"><iconify-icon icon="solar:diploma-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Kelola Arena Belajar</span>
                    <span class="wsh-action-tile__sub">Program, Course &amp; Studio Kelas</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.admin.events') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-sky"><iconify-icon icon="solar:calendar-mark-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Kelola Event PBJ</span>
                    <span class="wsh-action-tile__sub">Agenda, Rundown, Presensi &amp; Sertifikat</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.operator.approvals') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-amber"><iconify-icon icon="solar:stamp-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Pusat Approval</span>
                    <span class="wsh-action-tile__sub">Setujui akun &amp; peran</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.operator.learning-monitoring') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-sky"><iconify-icon icon="solar:pie-chart-2-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Monitoring Belajar</span>
                    <span class="wsh-action-tile__sub">Pengawasan seluruh kelas</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.operator.class-trainers') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-emerald"><iconify-icon icon="solar:presentation-graph-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Penugasan Trainer</span>
                    <span class="wsh-action-tile__sub">Atur pengajar kelas</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.admin.certificates') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-navy"><iconify-icon icon="solar:medal-ribbon-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Kelola Sertifikat</span>
                    <span class="wsh-action-tile__sub">Batch Progress, Template &amp; Arsip</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.admin.news') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-gold"><iconify-icon icon="solar:document-text-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Kelola Berita PBJ</span>
                    <span class="wsh-action-tile__sub">Artikel, Headline &amp; Kategori</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.admin.regulations') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-navy"><iconify-icon icon="solar:scale-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Kelola Regulasi PBJ</span>
                    <span class="wsh-action-tile__sub">Dokumen, Kategori, Relasi &amp; Tahapan</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.admin.knowledge') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-emerald"><iconify-icon icon="solar:book-2-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Kelola Bunga Rampai</span>
                    <span class="wsh-action-tile__sub">Artikel, Kasus, FAQ, Template &amp; Media</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
        </div>
    </div>

    <!-- 6. 2 KOLOM: TOP CLASSES vs SYSTEM AUDIT LOG -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="wsh-panel h-100">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:chalkboard-bold-duotone"></iconify-icon>
                            <span>Kelas Pembelajaran Teraktif</span>
                        </h2>
                        <span class="wsh-panel__sub">Kelas dengan jumlah partisipasi peserta tertinggi</span>
                    </div>
                    <a href="<?= route_to('workspace.operator.learning-monitoring') ?>" class="wsh-panel__link">Semua Kelas</a>
                </div>

                <?php if (empty($topClasses)): ?>
                    <div class="wsh-empty">
                        <p class="mb-0 small">Belum ada kelas aktif terdata.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3 ws-paginated-container wsh-swipe-row" data-page-size="4">
                        <?php foreach ($topClasses as $tc): ?>
                            <div class="col-12 col-md-6 ws-paginated-item">
                                <div class="ws-class-card p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-secondary-subtle text-secondary font-monospace small px-2 py-1 rounded-pill"><?= esc($tc['code']) ?></span>
                                            <span class="badge bg-primary-subtle text-primary small rounded-pill px-2 py-1 fw-bold">
                                                <i class="fas fa-users me-1"></i><?= (int) ($tc['total_students'] ?? 0) ?> Peserta
                                            </span>
                                        </div>
                                        <h3 class="h6 fw-bold text-navy mb-1" style="line-height: 1.3;"><?= esc($tc['name']) ?></h3>
                                        <p class="small text-muted mb-3 text-truncate"><?= esc($tc['course_title'] ?? 'Course PBJ') ?></p>
                                    </div>
                                    <a href="<?= route_to('workspace.trainer.class.detail', (string) $tc['id']) ?>" class="btn btn-sm btn-outline-primary w-100 rounded-pill fw-semibold">
                                        <i class="fas fa-eye me-1"></i> Ruang Kendali Kelas
                                    </a>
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
                            <iconify-icon icon="solar:shield-check-bold-duotone" style="color: #059669;"></iconify-icon>
                            <span>Audit Log Sistem</span>
                        </h2>
                        <span class="wsh-panel__sub">Jejak aktivitas operasional eksekutif terakhir</span>
                    </div>
                    <a href="<?= route_to('workspace.operator.activity-monitoring') ?>" class="wsh-panel__link">Semua Log</a>
                </div>

                <?php if (empty($recentAuditLogs)): ?>
                    <div class="wsh-empty">
                        <p class="mb-0 small">Belum ada catatan log aktivitas.</p>
                    </div>
                <?php else: ?>
                    <div class="ws-paginated-container" data-page-size="5">
                        <?php foreach ($recentAuditLogs as $log): ?>
                            <div class="wsh-feed-row flex-column align-items-stretch ws-paginated-item">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <strong class="text-navy small text-truncate"><?= esc(ucwords(str_replace('_', ' ', (string) ($log['action'] ?? 'Aktivitas')))) ?></strong>
                                    <small class="text-muted text-nowrap" style="font-size: 11px;">
                                        <?= ! empty($log['created_at']) ? date('d/m H:i', strtotime($log['created_at'])) : '-' ?>
                                    </small>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <small class="text-muted text-truncate" style="font-size: 11.5px;">
                                        Oleh: <strong><?= esc($log['actor_name'] ?? 'Sistem') ?></strong> (<?= esc($log['resource_type'] ?? '-') ?> #<?= (int) ($log['resource_id'] ?? 0) ?>)
                                    </small>
                                    <span class="badge bg-success-subtle text-success small rounded-pill flex-shrink-0" style="font-size: 10.5px;">Sukses</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
