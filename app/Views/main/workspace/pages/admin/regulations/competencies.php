<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'competencies']) ?>

<?php $competencies = $competencies ?? []; ?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Kompetensi PBJ Terkait Regulasi (<?= count($competencies) ?>)</h1>
            <p class="small text-muted mb-0">Referensi standar kompetensi pejabat pengadaan/PPK/Pokja yang dapat ditautkan ke dokumen regulasi.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenRegCompModal(null)">
            <i class="fas fa-plus me-1"></i>Tambah Kompetensi
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="15" data-ws-title="Kompetensi Regulasi PBJ">
            <thead>
                <tr>
                    <th>Kode &amp; Nama Kompetensi</th>
                    <th>Deskripsi</th>
                    <th>Regulasi Tertaut</th>
                    <th>Status</th>
                    <th class="text-end no-export" width="160" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($competencies)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kompetensi tercatat.</td></tr>
                <?php else: foreach ($competencies as $cmp):
                    $payload = json_encode($cmp, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td data-label="Kompetensi">
                            <div class="fw-bold text-navy"><?= esc($cmp['name']) ?></div>
                            <code class="small text-muted"><?= esc($cmp['key']) ?></code>
                        </td>
                        <td data-label="Deskripsi" class="small text-muted"><?= esc((string) ($cmp['description'] ?: '-')) ?></td>
                        <td data-label="Tertaut"><span class="badge bg-primary-subtle text-primary"><?= (int) ($cmp['regulation_count'] ?? 0) ?> regulasi</span></td>
                        <td data-label="Status">
                            <span class="badge <?= ! empty($cmp['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= ! empty($cmp['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenRegCompModal(<?= $payload ?>)' title="Ubah Kompetensi">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.regulations.competencies.toggle', $cmp['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" title="Toggle Aktif">
                                    <i class="fas <?= ! empty($cmp['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.regulations.competencies.delete', $cmp['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus kompetensi &quot;<?= esc($cmp['name'], 'attr') ?>&quot;?" data-title="Hapus Kompetensi" data-type="danger" data-btn-text="Hapus">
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

<!-- Modal Tambah / Ubah Kompetensi -->
<div class="modal fade" id="wsRegCompModal" tabindex="-1" aria-labelledby="rcmpModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.competencies.save') ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="rcmpId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="rcmpModalTitle">Tambah Kompetensi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Kode Kompetensi (KEY) <span class="text-danger">*</span></label>
                    <input type="text" name="key" id="rcmpKey" class="form-control ws-ev-touch-input text-uppercase" required maxlength="64" placeholder="Contoh: MKM_HPS">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nama Kompetensi <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="rcmpName" class="form-control ws-ev-touch-input" required maxlength="255" placeholder="Contoh: Penyusunan HPS & Spesifikasi">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Deskripsi</label>
                    <textarea name="description" id="rcmpDesc" rows="3" class="form-control ws-ev-touch-input" placeholder="Penjelasan singkat kompetensi PBJ..."></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="rcmpActive" value="1" checked>
                    <label class="form-check-label small fw-bold" for="rcmpActive">Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Kompetensi</button>
            </div>
        </form>
    </div>
</div>

<script>
window.wsOpenRegCompModal = function (cmp) {
    document.getElementById('rcmpModalTitle').textContent = cmp ? 'Ubah Kompetensi PBJ' : 'Tambah Kompetensi Baru';
    document.getElementById('rcmpId').value = cmp ? cmp.id : '';
    document.getElementById('rcmpKey').value = cmp ? (cmp.key || '') : '';
    document.getElementById('rcmpName').value = cmp ? (cmp.name || '') : '';
    document.getElementById('rcmpDesc').value = cmp ? (cmp.description || '') : '';
    document.getElementById('rcmpActive').checked = cmp ? !!Number(cmp.is_active) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsRegCompModal')).show();
};
</script>

<?= $this->endSection() ?>
