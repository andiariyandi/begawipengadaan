<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'programs']) ?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Kelola Program Pembelajaran</h1>
            <p class="small text-muted mb-0">Program mengelompokkan mata diklat (Course) di halaman publik Arena Belajar. Item Unggulan otomatis menempati urutan #1.</p>
        </div>
        <a href="<?= route_to('workspace.admin.learning.programs.create') ?>" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold">
            <i class="fas fa-plus me-1"></i>Tambah Program Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="80">Sampul</th>
                    <th>Nama Program &amp; Ringkasan</th>
                    <th>Visibilitas</th>
                    <th>Struktur</th>
                    <th>Status</th>
                    <th class="text-end" width="180">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($programs)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada program pembelajaran.</td></tr>
                <?php else: foreach ($programs as $p):
                    $rawCover = (string) ($p['cover_url'] ?? '');
                    $coverSrc = $rawCover !== ''
                        ? (str_starts_with($rawCover, 'http') ? $rawCover : base_url(ltrim($rawCover, '/')))
                        : base_url('assets/main/images/resources/course-1-1.jpg');
                ?>
                    <tr>
                        <td>
                            <img src="<?= esc($coverSrc, 'attr') ?>" alt="<?= esc($p['title'], 'attr') ?>"
                                 class="rounded-3 border" style="width:68px; height:46px; object-fit:cover;">
                        </td>
                        <td>
                            <div class="fw-bold text-navy">
                                <?= esc($p['title']) ?>
                                <?php if (! empty($p['featured'])): ?>
                                    <span class="badge bg-warning text-dark ms-1"><i class="fas fa-star"></i> Unggulan #1</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted">
                                <code><?= esc($p['slug']) ?></code>
                                <?php if (! empty($p['summary'])): ?>
                                    &middot; <?= esc(mb_strimwidth((string) $p['summary'], 0, 90, '...')) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border"><?= esc(strtoupper((string) ($p['visibility'] ?? 'public'))) ?></span>
                        </td>
                        <td class="small">
                            <span class="badge bg-primary-subtle text-primary"><?= (int) ($p['course_count'] ?? 0) ?> course</span>
                            <span class="badge bg-info-subtle text-info"><?= (int) ($p['class_count'] ?? 0) ?> kelas</span>
                        </td>
                        <td>
                            <?php $st = (string) ($p['status'] ?? 'draft'); ?>
                            <span class="badge <?= $st === 'published' ? 'bg-success-subtle text-success' : ($st === 'archived' ? 'bg-dark-subtle text-dark' : 'bg-secondary-subtle text-secondary') ?>">
                                <?= esc(ucfirst($st)) ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('arena-belajar/program/' . ($p['slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-outline-info rounded-2" title="Lihat di Landing">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.learning.programs.edit', $p['id']) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Ubah">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.learning.programs.toggle', $p['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" title="Toggle Status"
                                        data-confirm="Ubah status tayang Program &quot;<?= esc($p['title'], 'attr') ?>&quot;?"
                                        data-title="Ubah Status Program" data-type="warning" data-btn-text="Ya, Ubah">
                                    <i class="fas <?= $st === 'published' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.learning.programs.delete', $p['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus permanen (soft-delete) Program &quot;<?= esc($p['title'], 'attr') ?>&quot;?"
                                        data-title="Hapus Program" data-type="danger" data-btn-text="Ya, Hapus">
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
