<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'courses']) ?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Kelola Course / Mata Diklat</h1>
            <p class="small text-muted mb-0">Setiap Course terhubung ke Program Pembelajaran dan membawahi satu atau lebih Kelas/Batch pelatihan.</p>
        </div>
        <a href="<?= route_to('workspace.admin.learning.courses.create') ?>" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold">
            <i class="fas fa-plus me-1"></i>Tambah Course Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="80">Sampul</th>
                    <th>Judul Course &amp; Program</th>
                    <th>Level &amp; JP</th>
                    <th>Batch / Peserta</th>
                    <th>Status</th>
                    <th class="text-end" width="180">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($courses)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data course.</td></tr>
                <?php else: foreach ($courses as $c):
                    $rawCover = (string) ($c['cover_url'] ?? '');
                    $coverSrc = $rawCover !== ''
                        ? (str_starts_with($rawCover, 'http') ? $rawCover : base_url(ltrim($rawCover, '/')))
                        : base_url('assets/main/images/resources/course-1-1.jpg');
                    $durMin = (int) ($c['duration_minutes'] ?? 0);
                    $jpEst  = $durMin > 0 ? round($durMin / 45, 1) : 0;
                ?>
                    <tr>
                        <td>
                            <img src="<?= esc($coverSrc, 'attr') ?>" alt="<?= esc($c['title'], 'attr') ?>"
                                 class="rounded-3 border" style="width:68px; height:46px; object-fit:cover;">
                        </td>
                        <td>
                            <div class="fw-bold text-navy">
                                <?= esc($c['title']) ?>
                                <?php if (! empty($c['featured'])): ?>
                                    <span class="badge bg-warning text-dark ms-1"><i class="fas fa-star"></i> Unggulan #1</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted">
                                <span class="badge bg-light text-dark border me-1"><?= esc($c['program_title'] ?? 'Tanpa Program') ?></span>
                                <code><?= esc($c['slug']) ?></code>
                            </div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold text-navy text-capitalize"><?= esc($c['level'] ?? 'dasar') ?></div>
                            <div class="text-muted"><?= $jpEst ?> JP (<?= $durMin ?> mnt)</div>
                        </td>
                        <td class="small">
                            <span class="badge bg-primary-subtle text-primary"><?= (int) ($c['class_count'] ?? 0) ?> batch</span>
                            <span class="badge bg-info-subtle text-info"><?= (int) ($c['student_count'] ?? 0) ?> peserta</span>
                        </td>
                        <td>
                            <?php $st = (string) ($c['status'] ?? 'draft'); ?>
                            <span class="badge <?= $st === 'published' ? 'bg-success-subtle text-success' : ($st === 'archived' ? 'bg-dark-subtle text-dark' : 'bg-secondary-subtle text-secondary') ?>">
                                <?= esc(ucfirst($st)) ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('arena-belajar/course/' . ($c['slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-outline-info rounded-2" title="Lihat di Landing">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.learning.courses.edit', $c['id']) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Ubah">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.learning.courses.toggle', $c['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" title="Toggle Status"
                                        data-confirm="Ubah status tayang Course &quot;<?= esc($c['title'], 'attr') ?>&quot;?"
                                        data-title="Ubah Status Course" data-type="warning" data-btn-text="Ya, Ubah">
                                    <i class="fas <?= $st === 'published' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.learning.courses.delete', $c['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus Course &quot;<?= esc($c['title'], 'attr') ?>&quot;?"
                                        data-title="Hapus Course" data-type="danger" data-btn-text="Ya, Hapus">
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
