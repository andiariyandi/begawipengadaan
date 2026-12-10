<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'relations']) ?>

<?php
$relations     = $relations ?? [];
$regOptions    = $regOptions ?? [];
$relationTypes = $relationTypes ?? [];
$filterRegId   = (int) ($filterRegId ?? 0);
?>

<div class="wsh-panel p-3 mb-3">
    <form method="get" action="<?= route_to('workspace.admin.regulations.relations') ?>" class="row g-2 align-items-end">
        <div class="col-12 col-sm-8 col-md-6">
            <label class="form-label small fw-bold text-navy mb-1">Filter Berdasarkan Regulasi Tertentu</label>
            <select name="regulation_id" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Relasi Regulasi (<?= count($relations) ?>)</option>
                <?php foreach ($regOptions as $ro): ?>
                    <option value="<?= (int) $ro['id'] ?>" <?= $filterRegId === (int) $ro['id'] ? 'selected' : '' ?>>
                        <?= esc($ro['document_number']) ?> — <?= esc(mb_strimwidth((string) $ro['title'], 0, 65, '...')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-4 col-md-6 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold ws-ev-touch-input">Filter</button>
            <?php if ($filterRegId > 0): ?>
                <a href="<?= route_to('workspace.admin.regulations.relations') ?>" class="btn btn-sm btn-outline-secondary rounded-3 px-3 ws-ev-touch-input d-inline-flex align-items-center">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Relasi Silsilah Hukum Regulasi (<?= count($relations) ?>)</h1>
            <p class="small text-muted mb-0">Petakan hubungan hukum mencabut, mengubah, menggantikan, atau melaksanakan antar dokumen regulasi.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenRegRelModal(null)">
            <i class="fas fa-plus me-1"></i>Tambah Relasi Baru
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="15" data-ws-title="Relasi Silsilah Regulasi">
            <thead>
                <tr>
                    <th>Regulasi Sumber</th>
                    <th>Jenis Relasi</th>
                    <th>Regulasi Target</th>
                    <th>Catatan Hukum</th>
                    <th class="text-end no-export" width="120" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($relations)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada relasi regulasi tercatat.</td></tr>
                <?php else: foreach ($relations as $rel):
                    $payload = json_encode($rel, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td data-label="Sumber">
                            <a href="<?= route_to('workspace.admin.regulations.detail', $rel['source_regulation_id']) ?>" class="fw-bold text-navy text-decoration-none d-block">
                                <?= esc($rel['source_number']) ?>
                            </a>
                            <div class="small text-muted"><?= esc(mb_strimwidth((string) $rel['source_title'], 0, 60, '...')) ?></div>
                        </td>
                        <td data-label="Relasi">
                            <span class="badge bg-info-subtle text-info-emphasis"><?= esc($relationTypes[$rel['relation_type']] ?? $rel['relation_type']) ?></span>
                        </td>
                        <td data-label="Target">
                            <a href="<?= route_to('workspace.admin.regulations.detail', $rel['target_regulation_id']) ?>" class="fw-bold text-navy text-decoration-none d-block">
                                <?= esc($rel['target_number']) ?>
                            </a>
                            <div class="small text-muted"><?= esc(mb_strimwidth((string) $rel['target_title'], 0, 60, '...')) ?></div>
                        </td>
                        <td data-label="Catatan" class="small text-muted"><?= esc((string) ($rel['notes'] ?: '-')) ?></td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenRegRelModal(<?= $payload ?>)' title="Ubah Relasi">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.regulations.relations.delete', $rel['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus relasi hukum ini?" data-title="Hapus Relasi" data-type="danger" data-btn-text="Hapus">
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

<!-- Modal Tambah & Ubah Relasi -->
<div class="modal fade" id="wsRegRelationModal" tabindex="-1" aria-labelledby="rrModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.relations.save') ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="rrId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="rrModalTitle">Tambah Relasi Silsilah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-bold">Cari Cepat Regulasi Sumber / Target</label>
                    <input type="text" id="rrQuickSearch" class="form-control form-control-sm ws-ev-touch-input" placeholder="Ketik nomor atau kata kunci regulasi untuk menyaring daftar...">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Regulasi Sumber <span class="text-danger">*</span></label>
                    <select name="source_regulation_id" id="rrSource" class="form-select ws-ev-touch-input" required>
                        <option value="">— Pilih Regulasi Sumber —</option>
                        <?php foreach ($regOptions as $ro): ?>
                            <option value="<?= (int) $ro['id'] ?>" <?= $filterRegId === (int) $ro['id'] ? 'selected' : '' ?>>
                                <?= esc($ro['document_number']) ?> — <?= esc(mb_strimwidth((string) $ro['title'], 0, 80, '...')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Jenis Hubungan Hukum <span class="text-danger">*</span></label>
                    <select name="relation_type" id="rrType" class="form-select ws-ev-touch-input" required>
                        <?php foreach ($relationTypes as $rk => $rl): ?>
                            <option value="<?= esc($rk, 'attr') ?>"><?= esc($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Regulasi Target <span class="text-danger">*</span></label>
                    <select name="target_regulation_id" id="rrTarget" class="form-select ws-ev-touch-input" required>
                        <option value="">— Pilih Regulasi Target —</option>
                        <?php foreach ($regOptions as $ro): ?>
                            <option value="<?= (int) $ro['id'] ?>">
                                <?= esc($ro['document_number']) ?> — <?= esc(mb_strimwidth((string) $ro['title'], 0, 80, '...')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-check p-2 px-3 rounded-3 border bg-warning-subtle mb-3 d-none" id="rrSyncTargetWrap">
                    <input class="form-check-input ms-0 me-2" type="checkbox" name="sync_target_status" id="rrSyncTarget" value="1">
                    <label class="form-check-label small fw-semibold text-dark" for="rrSyncTarget">
                        Otomatis perbarui status hukum regulasi target (Dicabut/Diganti &rarr; Kategori 09 Arsip)
                    </label>
                </div>
                <div>
                    <label class="form-label small fw-bold">Catatan Penjelasan</label>
                    <textarea name="notes" id="rrNotes" rows="3" class="form-control ws-ev-touch-input" placeholder="Jelaskan pasal atau konteks keterkaitan antar kedua peraturan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Relasi</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var qsInp  = document.getElementById('rrQuickSearch');
    var srcSel = document.getElementById('rrSource');
    var tgtSel = document.getElementById('rrTarget');
    var typSel = document.getElementById('rrType');
    var syncW  = document.getElementById('rrSyncTargetWrap');
    var syncCk = document.getElementById('rrSyncTarget');

    function snapshotOptions(sel) {
        if (!sel) return [];
        return Array.prototype.slice.call(sel.options).map(function (o) {
            return { value: o.value, text: o.textContent };
        });
    }
    var srcCache = snapshotOptions(srcSel);
    var tgtCache = snapshotOptions(tgtSel);

    function rebuildOptions(sel, cache, query, selectedVal) {
        if (!sel) return;
        sel.innerHTML = '';
        cache.forEach(function (item, idx) {
            if (idx === 0 || item.value === String(selectedVal || '') || !query || item.text.toLowerCase().indexOf(query) !== -1) {
                var opt = document.createElement('option');
                opt.value = item.value;
                opt.textContent = item.text;
                if (item.value === String(selectedVal || '')) opt.selected = true;
                sel.appendChild(opt);
            }
        });
    }

    function filterOpts() {
        var q = (qsInp && qsInp.value ? qsInp.value : '').trim().toLowerCase();
        rebuildOptions(srcSel, srcCache, q, srcSel ? srcSel.value : '');
        rebuildOptions(tgtSel, tgtCache, q, tgtSel ? tgtSel.value : '');
    }
    qsInp && qsInp.addEventListener('input', filterOpts);

    function syncTypeWrap() {
        if (!typSel || !syncW) return;
        var allow = ['revokes', 'replaces', 'amends', 'revoked_by', 'replaced_by', 'superseded_by', 'amended_by'].indexOf(typSel.value) !== -1;
        syncW.classList.toggle('d-none', !allow);
        if (!allow && syncCk) syncCk.checked = false;
    }
    typSel && typSel.addEventListener('change', syncTypeWrap);
    syncTypeWrap();

    window.wsOpenRegRelModal = function (rel) {
        if (qsInp) qsInp.value = '';
        var srcVal = rel ? (rel.source_regulation_id || '') : '<?= $filterRegId > 0 ? $filterRegId : '' ?>';
        var tgtVal = rel ? (rel.target_regulation_id || '') : '';
        rebuildOptions(srcSel, srcCache, '', srcVal);
        rebuildOptions(tgtSel, tgtCache, '', tgtVal);

        document.getElementById('rrModalTitle').textContent = rel ? 'Ubah Relasi Silsilah Regulasi' : 'Tambah Relasi Silsilah Baru';
        document.getElementById('rrId').value = rel ? rel.id : '';
        if (srcSel) srcSel.value = srcVal;
        if (typSel) typSel.value = rel ? (rel.relation_type || 'implements') : 'implements';
        if (tgtSel) tgtSel.value = tgtVal;
        if (syncCk) syncCk.checked = false;
        document.getElementById('rrNotes').value = rel ? (rel.notes || '') : '';
        syncTypeWrap();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('wsRegRelationModal')).show();
    };
})();
</script>

<?= $this->endSection() ?>
