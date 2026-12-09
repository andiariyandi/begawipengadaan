<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/knowledge/_nav', ['activeKnwTab' => 'tags']) ?>

<?php $tags = $tags ?? []; ?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Tagar &amp; Topik Bunga Rampai (<?= count($tags) ?>)</h1>
            <p class="small text-muted mb-0">Kelola daftar tagar penelusuran topik untuk seluruh artikel dan materi pengetahuan PBJ.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenKnwTagModal(null)">
            <i class="fas fa-plus me-1"></i>Tambah Tagar
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="15" data-ws-title="Tagar Bunga Rampai">
            <thead>
                <tr>
                    <th>Nama Tagar</th>
                    <th>Slug</th>
                    <th>Penggunaan Konten</th>
                    <th class="text-end no-export" width="120" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tags)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada tagar terdaftar.</td></tr>
                <?php else: foreach ($tags as $tg):
                    $payload = json_encode($tg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td data-label="Tagar" class="fw-bold text-navy">#<?= esc($tg['name']) ?></td>
                        <td data-label="Slug"><code class="small text-muted"><?= esc($tg['slug']) ?></code></td>
                        <td data-label="Konten"><span class="badge bg-primary-subtle text-primary"><?= (int) ($tg['usage_count'] ?? 0) ?> konten</span></td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenKnwTagModal(<?= $payload ?>)' title="Ubah Tagar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.knowledge.tags.delete', $tg['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus tagar &quot;#<?= esc($tg['name'], 'attr') ?>&quot;?" data-title="Hapus Tagar" data-type="danger" data-btn-text="Hapus">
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

<!-- Modal Tambah / Ubah Tagar -->
<div class="modal fade" id="wsKnwTagModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.knowledge.tags.save') ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ktId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="ktModalTitle">Tambah Tagar Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-bold">Nama Tagar / Topik <span class="text-danger">*</span></label>
                <input type="text" name="name" id="ktName" class="form-control ws-ev-touch-input" required maxlength="255" placeholder="Contoh: E-Katalog V6">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Tagar</button>
            </div>
        </form>
    </div>
</div>

<script>
window.wsOpenKnwTagModal = function (tg) {
    document.getElementById('ktModalTitle').textContent = tg ? 'Ubah Tagar Bunga Rampai' : 'Tambah Tagar Baru';
    document.getElementById('ktId').value = tg ? tg.id : '';
    document.getElementById('ktName').value = tg ? (tg.name || '') : '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsKnwTagModal')).show();
};
</script>

<?= $this->endSection() ?>
