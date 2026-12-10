<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'stages']) ?>

<?php
$stages        = $stages ?? [];
$coreStageKeys = $coreStageKeys ?? [];
?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Tahapan Siklus Pengadaan Barang/Jasa (<?= count($stages) ?>)</h1>
            <p class="small text-muted mb-0">Tahapan yang aktif muncul di filter katalog publik, beranda portal, dan form pemetaan regulasi.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenRegStageModal(null)">
            <i class="fas fa-plus me-1"></i>Tambah Tahapan PBJ
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="15" data-ws-title="Tahapan Siklus PBJ">
            <thead>
                <tr>
                    <th width="70">Urutan</th>
                    <th>Kode &amp; Nama Tahapan</th>
                    <th>Deskripsi</th>
                    <th>Regulasi Terkait</th>
                    <th>Status</th>
                    <th class="text-end no-export" width="160" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stages)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada tahapan PBJ.</td></tr>
                <?php else: foreach ($stages as $stg):
                    $isCoreStg = in_array((string) ($stg['key'] ?? ''), $coreStageKeys, true);
                    $payload   = json_encode(array_merge($stg, ['is_core' => $isCoreStg ? 1 : 0]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td data-label="Urutan"><span class="badge bg-light text-dark border">#<?= (int) ($stg['sort_order'] ?? 0) ?></span></td>
                        <td data-label="Tahapan">
                            <div class="fw-bold text-navy"><?= esc($stg['name']) ?></div>
                            <code class="small text-muted"><?= esc($stg['key']) ?></code>
                        </td>
                        <td data-label="Deskripsi" class="small text-muted"><?= esc((string) ($stg['description'] ?: '-')) ?></td>
                        <td data-label="Regulasi">
                            <a href="<?= route_to('workspace.admin.regulations') . '?stage_id=' . (int) $stg['id'] ?>" class="badge bg-primary-subtle text-primary text-decoration-none">
                                <?= (int) ($stg['regulation_count'] ?? 0) ?> regulasi
                            </a>
                        </td>
                        <td data-label="Status">
                            <span class="badge <?= ! empty($stg['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= ! empty($stg['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenRegStageModal(<?= $payload ?>)' title="Ubah Tahapan">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.regulations.stages.toggle', $stg['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2"
                                        title="<?= $isCoreStg ? '12 Siklus inti PBJ wajib tetap aktif' : 'Toggle Aktif' ?>"
                                        <?= $isCoreStg ? 'disabled' : '' ?>>
                                    <i class="fas <?= ! empty($stg['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.regulations.stages.delete', $stg['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="<?= $isCoreStg ? '12 Siklus inti PBJ tidak dapat dihapus' : 'Hapus' ?>"
                                        <?= $isCoreStg ? 'disabled' : '' ?>
                                        data-confirm="Hapus tahapan &quot;<?= esc($stg['name'], 'attr') ?>&quot;?" data-title="Hapus Tahapan" data-type="danger" data-btn-text="Hapus">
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

<!-- Modal Tambah / Ubah Tahapan PBJ -->
<div class="modal fade" id="wsRegStageModal" tabindex="-1" aria-labelledby="rsModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.stages.save') ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="rsId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="rsModalTitle">Tambah Tahapan PBJ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-bold">Kode Tahapan (KEY) <span class="text-danger">*</span></label>
                        <input type="text" name="key" id="rsKey" class="form-control ws-ev-touch-input text-uppercase" required maxlength="64" placeholder="PLAN / PREP / SELECT">
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-bold">Urutan Tampil</label>
                        <input type="number" name="sort_order" id="rsOrder" min="0" class="form-control ws-ev-touch-input" value="1">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nama Tahapan PBJ <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="rsName" class="form-control ws-ev-touch-input" required maxlength="255" placeholder="Contoh: Perencanaan Pengadaan">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Deskripsi</label>
                    <textarea name="description" id="rsDesc" rows="3" class="form-control ws-ev-touch-input" placeholder="Ruang lingkup kegiatan pada tahapan ini..."></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="rsActive" value="1" checked>
                    <label class="form-check-label small fw-bold" for="rsActive">Aktif di Form &amp; Portal Publik</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Tahapan</button>
            </div>
        </form>
    </div>
</div>

<script>
window.wsOpenRegStageModal = function (stg) {
    var isCore = !!(stg && Number(stg.is_core));
    document.getElementById('rsModalTitle').textContent = stg ? 'Ubah Tahapan Siklus PBJ' : 'Tambah Tahapan PBJ Baru';
    document.getElementById('rsId').value = stg ? stg.id : '';
    var keyInp = document.getElementById('rsKey');
    keyInp.value = stg ? (stg.key || '') : '';
    keyInp.readOnly = isCore;
    document.getElementById('rsOrder').value = stg ? (stg.sort_order ?? 0) : 1;
    document.getElementById('rsName').value = stg ? (stg.name || '') : '';
    document.getElementById('rsDesc').value = stg ? (stg.description || '') : '';
    document.getElementById('rsActive').checked = stg ? !!Number(stg.is_active) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsRegStageModal')).show();
};
</script>

<?= $this->endSection() ?>
