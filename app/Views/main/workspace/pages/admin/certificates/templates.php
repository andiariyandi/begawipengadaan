<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/certificates/_nav', ['activeCertTab' => 'templates']) ?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Desain Template &amp; Placeholder Sertifikat</h1>
            <p class="small text-muted mb-0">Kelola template desain (PDF / PNG / JPG / HTML), peta koordinat <code>{{placeholder}}</code> otomatis, cakupan hierarki Kelas/Event, dan TTE.</p>
        </div>
        <a href="<?= route_to('workspace.admin.certificates.templates.create') ?>" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold">
            <i class="fas fa-plus me-1"></i>Buat Template Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama Template &amp; Sumber</th>
                    <th>Cakupan Target</th>
                    <th>Mode &amp; Placeholder</th>
                    <th>Status</th>
                    <th class="text-end" width="210">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada template sertifikat terdaftar.</td></tr>
                <?php else: foreach ($items as $tpl):
                    $isEv = ($tpl['source_type'] ?? '') === 'event';
                    $act  = ! empty($tpl['is_active']);
                ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($tpl['name']) ?></div>
                            <span class="badge <?= $isEv ? 'bg-info-subtle text-info' : 'bg-primary-subtle text-primary' ?>">
                                <?= $isEv ? 'Event &amp; Agenda PBJ' : 'Arena Belajar (LMS)' ?>
                            </span>
                        </td>
                        <td class="small">
                            <span class="badge bg-light text-dark border text-uppercase me-1"><?= esc($tpl['target_scope'] ?? 'global') ?></span>
                            <div class="text-muted mt-1 text-truncate" style="max-width: 280px;"><?= esc($tpl['target_title'] ?? '-') ?></div>
                        </td>
                        <td class="small">
                            <span class="badge bg-secondary-subtle text-secondary"><?= esc($tpl['layout_mode'] ?? 'pdf_placeholders') ?></span>
                            <div class="text-muted mt-1"><?= (int) ($tpl['placeholder_count'] ?? 0) ?> placeholder terkonfigurasi</div>
                        </td>
                        <td>
                            <span class="badge <?= $act ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= $act ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= route_to('workspace.admin.certificates.templates.preview-pdf', $tpl['id']) ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-outline-danger rounded-2" title="Preview PDF dengan Data Sampel">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.certificates.templates.edit', $tpl['id']) ?>" class="btn btn-sm btn-primary rounded-2" title="Buka Desainer Visual">
                                <i class="fas fa-paint-brush me-1"></i>Desainer
                            </a>
                            <form action="<?= $act ? route_to('workspace.admin.certificates.templates.deactivate', $tpl['id']) : route_to('workspace.admin.certificates.templates.activate', $tpl['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2"
                                        title="<?= $act ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                        data-confirm="<?= $act ? 'Nonaktifkan template ini?' : 'Aktifkan template ini?' ?>"
                                        data-title="Status Template" data-type="warning" data-btn-text="Ya, Ubah">
                                    <i class="fas <?= $act ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.certificates.templates.delete', $tpl['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus template &quot;<?= esc($tpl['name'], 'attr') ?>&quot;?"
                                        data-title="Hapus Template" data-type="danger" data-btn-text="Ya, Hapus">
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
