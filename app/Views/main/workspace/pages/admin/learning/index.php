<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'index']) ?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div class="wsh-hero__grid">
        <div>
            <h1 class="wsh-hero__title">Pusat Kelola Arena Belajar PBJ</h1>
            <p class="wsh-hero__desc mb-0">
                Manajemen terpadu tingkat Administrator &amp; Super Administrator untuk Program Pembelajaran, Mata Diklat (Course), Kelas/Batch, Kurikulum Modul &amp; Materi, Pre-Test/Quiz/Post-Test, Tugas, Penugasan Trainer, serta Peserta Terdaftar.
            </p>
        </div>
        <div>
            <div class="wsh-spotlight">
                <div class="wsh-spotlight__top">
                    <span class="wsh-spotlight__eyebrow">
                        <iconify-icon icon="solar:shield-check-bold-duotone"></iconify-icon>
                        <span>Kurikulum &amp; Integritas DB</span>
                    </span>
                    <span class="badge bg-success text-white rounded-pill px-2">Tersinkron</span>
                </div>
                <h3 class="wsh-spotlight__title">
                    <?= (int) ($summary['classes_active'] ?? 0) ?> Kelas Aktif &middot; <?= (int) ($summary['enrollments_total'] ?? 0) ?> Peserta
                </h3>
                <p class="wsh-spotlight__sub">
                    <?= (int) ($summary['programs_published'] ?? 0) ?> Program &middot; <?= (int) ($summary['courses_published'] ?? 0) ?> Course Terbit
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= route_to('workspace.admin.learning.classes.create') ?>" class="wsh-spotlight__cta">
                        <iconify-icon icon="solar:add-circle-bold"></iconify-icon>
                        <span>Buat Kelas / Batch Baru</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
$anomalyTotal = (int) ($anomalies['missing_reg_window'] ?? 0)
    + (int) ($anomalies['classes_no_trainer'] ?? 0)
    + (int) ($anomalies['quizzes_no_q'] ?? 0);
?>
<div class="wsh-panel p-3 mb-4 border-start border-4 <?= $anomalyTotal > 0 ? 'border-warning' : 'border-success' ?>">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-1">
                <i class="fas <?= $anomalyTotal > 0 ? 'fa-exclamation-triangle text-warning' : 'fa-check-circle text-success' ?> me-2"></i>
                Audit Kesehatan Data Arena Belajar
            </h2>
            <div class="d-flex flex-wrap gap-2 small">
                <span class="badge <?= ($anomalies['missing_reg_window'] ?? 0) > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Jendela Daftar Belum Lengkap: <?= (int) ($anomalies['missing_reg_window'] ?? 0) ?> kelas
                </span>
                <span class="badge <?= ($anomalies['classes_no_trainer'] ?? 0) > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Kelas Tanpa Trainer Aktif: <?= (int) ($anomalies['classes_no_trainer'] ?? 0) ?> kelas
                </span>
                <span class="badge <?= ($anomalies['quizzes_no_q'] ?? 0) > 0 ? 'bg-info-subtle text-info' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Quiz Belum Memiliki Soal: <?= (int) ($anomalies['quizzes_no_q'] ?? 0) ?> kuis
                </span>
            </div>
        </div>
        <form action="<?= route_to('workspace.admin.learning.reconcile') ?>" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold"
                    data-confirm="Jalankan rekonsiliasi aman untuk melengkapi tanggal buka/tutup pendaftaran kelas dan URL sampul yang kosong dari file_assets?"
                    data-title="Rekonsiliasi Arena Belajar" data-type="info" data-btn-text="Ya, Sinkronkan">
                <i class="fas fa-sync-alt me-1"></i>Rekonsiliasi Jendela &amp; Cover
            </button>
        </form>
    </div>
</div>

<?php
$kpis = [
    ['title' => 'Program Pembelajaran', 'val' => ($summary['programs_published'] ?? 0) . ' / ' . ($summary['programs_total'] ?? 0), 'sub' => 'Program aktif / total', 'url' => route_to('workspace.admin.learning.programs'), 'ico' => 'solar:folder-with-files-bold-duotone', 'tone' => ''],
    ['title' => 'Course / Mata Diklat', 'val' => ($summary['courses_published'] ?? 0) . ' / ' . ($summary['courses_total'] ?? 0), 'sub' => 'Course terbit / total', 'url' => route_to('workspace.admin.learning.courses'), 'ico' => 'solar:book-2-bold-duotone', 'tone' => 'is-sky'],
    ['title' => 'Kelas & Batch Diklat', 'val' => ($summary['classes_active'] ?? 0) . ' / ' . ($summary['classes_total'] ?? 0), 'sub' => ($summary['trainers_active'] ?? 0) . ' penugasan trainer aktif', 'url' => route_to('workspace.admin.learning.classes'), 'ico' => 'solar:users-group-rounded-bold-duotone', 'tone' => 'is-emerald'],
    ['title' => 'Kurikulum & Asesmen', 'val' => ($summary['modules_total'] ?? 0) . ' Modul', 'sub' => ($summary['lessons_total'] ?? 0) . ' Materi · ' . ($summary['quizzes_total'] ?? 0) . ' Quiz · ' . ($summary['assignments_total'] ?? 0) . ' Tugas', 'url' => route_to('workspace.admin.learning.classes'), 'ico' => 'solar:checklist-minimalistic-bold-duotone', 'tone' => 'is-amber'],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($kpis as $k): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="<?= esc($k['url'], 'attr') ?>" class="wsh-panel p-3 h-100 d-flex align-items-center gap-3 text-decoration-none">
                <div class="wsh-kpi-card__ico <?= esc($k['tone']) ?>" style="flex-shrink:0;">
                    <iconify-icon icon="<?= esc($k['ico']) ?>"></iconify-icon>
                </div>
                <div class="min-w-0">
                    <div class="small text-muted fw-medium"><?= esc($k['title']) ?></div>
                    <div class="h5 fw-bold text-navy mb-0"><?= esc($k['val']) ?></div>
                    <div class="small text-muted text-truncate"><?= esc($k['sub']) ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Kelas &amp; Batch Terbaru</h2>
            <p class="small text-muted mb-0">Buka Studio Kelas untuk mengelola Modul, Materi PDF/Video, Pre-Test/Quiz/Post-Test, Tugas, Trainer &amp; Peserta.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= route_to('workspace.admin.learning.classes') ?>" class="btn btn-sm btn-outline-primary rounded-3">Semua Kelas</a>
            <a href="<?= route_to('workspace.admin.learning.classes.create') ?>" class="btn btn-sm btn-primary rounded-3"><i class="fas fa-plus me-1"></i>Tambah Kelas</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kelas &amp; Course</th>
                    <th>Jadwal Kelas</th>
                    <th>Peserta / Trainer</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentClasses)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kelas pembelajaran.</td></tr>
                <?php else: foreach ($recentClasses as $cls): ?>
                    <tr>
                        <td><span class="badge bg-primary-subtle text-primary fw-semibold"><?= esc($cls['code']) ?></span></td>
                        <td>
                            <div class="fw-bold text-navy">
                                <?= esc($cls['name']) ?>
                                <?php if (! empty($cls['featured'])): ?>
                                    <span class="badge bg-warning text-dark ms-1"><i class="fas fa-star"></i> Unggulan</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted"><?= esc($cls['course_title'] ?? '-') ?> &middot; <?= esc(strtoupper((string) ($cls['learning_method'] ?? 'online'))) ?></div>
                        </td>
                        <td class="small text-muted">
                            <?= ! empty($cls['start_at']) ? date('d M Y', strtotime((string) $cls['start_at'])) : 'Fleksibel' ?>
                            &ndash;
                            <?= ! empty($cls['end_at']) ? date('d M Y', strtotime((string) $cls['end_at'])) : 'Terbuka' ?>
                        </td>
                        <td class="small">
                            <span class="badge bg-light text-dark border"><?= (int) ($cls['student_count'] ?? 0) ?> peserta</span>
                            <span class="badge <?= (int) ($cls['trainer_count'] ?? 0) > 0 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>">
                                <?= (int) ($cls['trainer_count'] ?? 0) ?> trainer
                            </span>
                        </td>
                        <td>
                            <?php $st = (string) ($cls['status'] ?? 'draft'); ?>
                            <span class="badge <?= in_array($st, ['active', 'scheduled'], true) ? 'bg-success-subtle text-success' : ($st === 'completed' ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary') ?>">
                                <?= esc(ucfirst($st)) ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= route_to('workspace.admin.learning.classes.detail', $cls['id']) ?>" class="btn btn-sm btn-primary rounded-2">
                                <i class="fas fa-sliders-h me-1"></i>Studio Kelas
                            </a>
                            <a href="<?= route_to('workspace.admin.learning.classes.edit', $cls['id']) ?>" class="btn btn-sm btn-outline-secondary rounded-2" title="Ubah Info Kelas">
                                <i class="fas fa-edit"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
