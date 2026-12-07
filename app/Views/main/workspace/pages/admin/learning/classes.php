<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'classes']) ?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Kelola Kelas &amp; Batch Pembelajaran</h1>
            <p class="small text-muted mb-0">Kelola jadwal batch, kuota, bobot nilai (20/20/60 atau 40/0/60), duplikasi batch, serta Studio Kurikulum &amp; Trainer.</p>
        </div>
        <a href="<?= route_to('workspace.admin.learning.classes.create') ?>" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold">
            <i class="fas fa-plus me-1"></i>Buat Kelas / Batch Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kelas &amp; Course</th>
                    <th>Pendaftaran &amp; Pelaksanaan</th>
                    <th>Kurikulum &amp; Peserta</th>
                    <th>Trainer</th>
                    <th>Status</th>
                    <th class="text-end" width="220">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($classes)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada kelas/batch pembelajaran.</td></tr>
                <?php else: foreach ($classes as $cls):
                    $st = (string) ($cls['status'] ?? 'draft');
                ?>
                    <tr>
                        <td>
                            <span class="badge bg-primary-subtle text-primary fw-semibold"><?= esc($cls['code']) ?></span>
                            <div class="small text-muted mt-1"><?= esc(strtoupper((string) ($cls['learning_method'] ?? 'online'))) ?></div>
                        </td>
                        <td>
                            <div class="fw-bold text-navy">
                                <?= esc($cls['name']) ?>
                                <?php if (! empty($cls['featured'])): ?>
                                    <span class="badge bg-warning text-dark ms-1"><i class="fas fa-star"></i> Unggulan</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted"><?= esc($cls['course_title'] ?? '-') ?></div>
                        </td>
                        <td class="small text-muted">
                            <div><strong>Daftar:</strong>
                                <?= ! empty($cls['registration_open_at']) ? date('d M y', strtotime((string) $cls['registration_open_at'])) : 'Belum diset' ?>
                                &ndash;
                                <?= ! empty($cls['registration_close_at']) ? date('d M y', strtotime((string) $cls['registration_close_at'])) : 'Belum diset' ?>
                            </div>
                            <div><strong>Kelas:</strong>
                                <?= ! empty($cls['start_at']) ? date('d M y', strtotime((string) $cls['start_at'])) : 'Fleksibel' ?>
                                &ndash;
                                <?= ! empty($cls['end_at']) ? date('d M y', strtotime((string) $cls['end_at'])) : 'Terbuka' ?>
                            </div>
                        </td>
                        <td class="small">
                            <div class="d-flex flex-wrap gap-1 mb-1">
                                <span class="badge bg-light text-dark border"><?= (int) ($cls['module_count'] ?? 0) ?> modul</span>
                                <span class="badge bg-info-subtle text-info"><?= (int) ($cls['quiz_count'] ?? 0) ?> kuis</span>
                                <span class="badge bg-secondary-subtle text-secondary"><?= (int) ($cls['assignment_count'] ?? 0) ?> tugas</span>
                            </div>
                            <span class="badge bg-primary-subtle text-primary">
                                <?= (int) ($cls['student_count'] ?? 0) ?><?= ! empty($cls['capacity']) ? ' / ' . (int) $cls['capacity'] : '' ?> peserta
                            </span>
                        </td>
                        <td class="small">
                            <?php if (! empty($cls['trainer_names'])): ?>
                                <span class="badge bg-success-subtle text-success text-wrap text-start"><?= esc($cls['trainer_names']) ?></span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning">Belum ada trainer</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= in_array($st, ['active', 'scheduled'], true) ? 'bg-success-subtle text-success' : ($st === 'completed' ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary') ?>">
                                <?= esc(ucfirst($st)) ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= route_to('workspace.admin.learning.classes.detail', $cls['id']) ?>" class="btn btn-sm btn-primary rounded-2" title="Buka Studio Kelas">
                                <i class="fas fa-sliders-h me-1"></i>Studio
                            </a>
                            <a href="<?= route_to('workspace.admin.learning.classes.edit', $cls['id']) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Ubah Info Kelas">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.learning.classes.duplicate', $cls['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-info rounded-2" title="Duplikasi Batch Beserta Kurikulum"
                                        data-confirm="Duplikasi kelas &quot;<?= esc($cls['name'], 'attr') ?>&quot; beserta seluruh Modul, Materi, Quiz, Soal, dan Tugas ke Batch baru (Draft)?"
                                        data-title="Duplikasi Batch Kelas" data-type="info" data-btn-text="Ya, Duplikasi">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.learning.classes.delete', $cls['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus Kelas &quot;<?= esc($cls['name'], 'attr') ?>&quot;?"
                                        data-title="Hapus Kelas" data-type="danger" data-btn-text="Ya, Hapus">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
