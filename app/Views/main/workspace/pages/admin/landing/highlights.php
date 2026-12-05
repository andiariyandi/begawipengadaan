<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'highlights']) ?>

<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($sections as $sKey => $meta): ?>
            <a href="<?= route_to('workspace.admin.landing.highlights') . '?section=' . urlencode($sKey) ?>"
               class="btn btn-sm <?= $currentSection === $sKey ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?> rounded-3">
                <?= esc($meta['name']) ?>
                <span class="badge <?= $currentSection === $sKey ? 'bg-white text-primary' : 'bg-light text-dark' ?> ms-1"><?= (int) ($counts[$sKey] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title">
                <iconify-icon icon="<?= esc($sections[$currentSection]['icon']) ?>" style="color:<?= esc($sections[$currentSection]['color']) ?>;"></iconify-icon>
                <span><?= esc($sections[$currentSection]['name']) ?> (<?= count($items) ?>)</span>
            </h2>
            <span class="wsh-panel__sub">Terhubung dinamis ke Beranda, Tentang Kami, Regulasi, Arena Belajar &amp; Verifikasi Sertifikat.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenHighlightModal(null)">
            <i class="fas fa-plus me-1"></i> Tambah Item
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="65">Urut</th>
                    <th width="90">Kode</th>
                    <th>Judul &amp; Deskripsi</th>
                    <th>Badge / Subjudul</th>
                    <th>Status</th>
                    <th class="text-end" width="150">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada item untuk section ini.</td></tr>
                <?php else: foreach ($items as $it):
                    $payload = json_encode($it, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) ($it['sort_order'] ?? 1) ?></td>
                        <td><span class="badge bg-light text-dark border font-monospace"><?= esc($it['code'] ?: '-') ?></span></td>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($it['title'] ?? '-') ?></div>
                            <div class="small text-muted text-truncate" style="max-width:340px;"><?= esc($it['description'] ?? '') ?></div>
                        </td>
                        <td class="small">
                            <?php if (! empty($it['badge_text'])): ?>
                                <span class="badge bg-primary-subtle text-primary"><?= esc($it['badge_text']) ?></span>
                            <?php endif; ?>
                            <div class="text-muted"><?= esc($it['subtitle'] ?? '') ?></div>
                        </td>
                        <td>
                            <span class="badge <?= ! empty($it['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= ! empty($it['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenHighlightModal(<?= $payload ?>)'><i class="fas fa-edit"></i></button>
                            <form action="<?= route_to('workspace.admin.landing.highlights.toggle', $it['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2"
                                        data-confirm="Ubah status aktif item ini?" data-title="Ubah Status Item" data-type="warning" data-btn-text="Ya, Ubah">
                                    <i class="fas <?= ! empty($it['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.landing.highlights.delete', $it['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                        data-confirm="Hapus item &quot;<?= esc($it['title'] ?? '', 'attr') ?>&quot;?" data-title="Hapus Item" data-type="danger" data-btn-text="Ya, Hapus">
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

<!-- Modal Tambah/Ubah Highlight -->
<div class="modal fade" id="wsHighlightModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--primary"></div>
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-navy mb-0" id="wsHlModalTitle">Tambah Item Highlight</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= route_to('workspace.admin.landing.highlights.save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="hl_id" value="0">
                <input type="hidden" name="section_key" value="<?= esc($currentSection, 'attr') ?>">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-3"><label class="form-label small fw-bold text-navy">Kode Singkat</label><input type="text" name="code" id="hl_code" class="form-control"></div>
                        <div class="col-md-5"><label class="form-label small fw-bold text-navy">Judul Item *</label><input type="text" name="title" id="hl_title" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Badge Tag</label><input type="text" name="badge_text" id="hl_badge" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Subjudul</label><input type="text" name="subtitle" id="hl_sub" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Link URL Tujuan (Opsional)</label><input type="text" name="link_url" id="hl_link" class="form-control"></div>
                        <div class="col-12"><label class="form-label small fw-bold text-navy">Deskripsi</label><textarea name="description" id="hl_desc" rows="2" class="form-control"></textarea></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Icon Iconify</label><input type="text" name="icon_class" id="hl_ico" class="form-control" value="<?= esc($sections[$currentSection]['icon']) ?>"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Warna Aksen Hex</label><input type="color" name="color_hex" id="hl_color" class="form-control form-control-color w-100" value="<?= esc($sections[$currentSection]['color']) ?>"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Urutan</label><input type="number" name="sort_order" id="hl_sort" class="form-control" min="1" value="<?= count($items) + 1 ?>"></div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="hl_active" checked>
                                <label class="form-check-label small fw-semibold text-navy" for="hl_active">Aktif &amp; Tampilkan di Landing Page</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"><i class="fas fa-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenHighlightModal(data) {
    document.getElementById('wsHlModalTitle').textContent = data ? 'Ubah Item Highlight' : 'Tambah Item Highlight';
    document.getElementById('hl_id').value       = data ? data.id : 0;
    document.getElementById('hl_code').value     = data ? (data.code || '') : '';
    document.getElementById('hl_title').value    = data ? (data.title || '') : '';
    document.getElementById('hl_badge').value    = data ? (data.badge_text || '') : '';
    document.getElementById('hl_sub').value      = data ? (data.subtitle || '') : '';
    document.getElementById('hl_link').value     = data ? (data.link_url || '') : '';
    document.getElementById('hl_desc').value     = data ? (data.description || '') : '';
    document.getElementById('hl_ico').value      = data ? (data.icon_class || '<?= esc($sections[$currentSection]['icon'], 'js') ?>') : '<?= esc($sections[$currentSection]['icon'], 'js') ?>';
    document.getElementById('hl_color').value    = data ? (data.color_hex || '<?= esc($sections[$currentSection]['color'], 'js') ?>') : '<?= esc($sections[$currentSection]['color'], 'js') ?>';
    document.getElementById('hl_sort').value     = data ? (data.sort_order || 1) : <?= count($items) + 1 ?>;
    document.getElementById('hl_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsHighlightModal')).show();
}
</script>

<?= $this->endSection() ?>
