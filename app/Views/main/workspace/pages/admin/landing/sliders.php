<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'sliders']) ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title">
                <iconify-icon icon="solar:gallery-wide-bold-duotone" style="color:#0c5aa6;"></iconify-icon>
                <span>Slider &amp; Hero Beranda (<?= count($sliders) ?>)</span>
            </h2>
            <span class="wsh-panel__sub">Kelola slide gambar, headline, badge, dan tombol CTA pada Hero Banner utama Beranda.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenSliderModal(null)">
            <i class="fas fa-plus me-1"></i> Tambah Slide
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="65">Urut</th>
                    <th width="110">Pratinjau</th>
                    <th>Judul &amp; Subjudul</th>
                    <th>Tombol CTA</th>
                    <th>Status</th>
                    <th class="text-end" width="190">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($sliders)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada slide hero tersimpan.</td></tr>
                <?php else: foreach ($sliders as $s):
                    $imgUrl = str_starts_with((string) ($s['image_url'] ?? ''), 'http') ? $s['image_url'] : base_url(ltrim((string) ($s['image_url'] ?? 'assets/main/images/backgrounds/slider-1-1.png'), '/'));
                    $payload = json_encode($s, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) ($s['sort_order'] ?? 1) ?></td>
                        <td>
                            <img src="<?= esc($imgUrl, 'attr') ?>" alt="Slide" class="rounded-3 border" style="width:92px; height:52px; object-fit:cover;">
                        </td>
                        <td>
                            <?php if (! empty($s['badge_text'])): ?>
                                <span class="badge bg-info-subtle text-info mb-1"><?= esc($s['badge_text']) ?></span>
                            <?php endif; ?>
                            <div class="fw-bold text-navy"><?= esc(strip_tags((string) ($s['title'] ?? '-'))) ?></div>
                            <div class="small text-muted text-truncate" style="max-width: 340px;"><?= esc($s['subtitle'] ?? '') ?></div>
                        </td>
                        <td class="small">
                            <?php if (! empty($s['button_text'])): ?>
                                <div><span class="badge bg-primary-subtle text-primary"><?= esc($s['button_text']) ?></span> &rarr; <code><?= esc($s['button_url']) ?></code></div>
                            <?php endif; ?>
                            <?php if (! empty($s['secondary_button_text'])): ?>
                                <div class="mt-1"><span class="badge bg-light text-dark border"><?= esc($s['secondary_button_text']) ?></span> &rarr; <code><?= esc($s['secondary_button_url']) ?></code></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (! empty($s['is_active'])): ?>
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenSliderModal(<?= $payload ?>)' title="Ubah Slide">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.landing.sliders.toggle', $s['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2"
                                        data-confirm="<?= ! empty($s['is_active']) ? 'Nonaktifkan slide ini dari Beranda?' : 'Aktifkan slide ini ke Beranda?' ?>"
                                        data-title="Ubah Status Slide" data-type="warning" data-btn-text="Ya, Ubah" title="Toggle Aktif/Nonaktif">
                                    <i class="fas <?= ! empty($s['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.landing.sliders.duplicate', $s['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-info rounded-2"
                                        data-confirm="Duplikat slide ini sebagai draf nonaktif?"
                                        data-title="Duplikat Slide" data-type="info" data-btn-text="Ya, Duplikat" title="Duplikat">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.landing.sliders.delete', $s['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                        data-confirm="Hapus permanen slide hero &quot;<?= esc(strip_tags((string) $s['title']), 'attr') ?>&quot;?"
                                        data-title="Hapus Slide Hero" data-type="danger" data-btn-text="Ya, Hapus" title="Hapus">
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

<!-- Modal Tambah / Ubah Slider -->
<div class="modal fade" id="wsSliderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--primary"></div>
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-navy mb-0" id="wsSliderModalTitle">Tambah Slide Hero Beranda</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= route_to('workspace.admin.landing.sliders.save') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="sl_id" value="0">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-bold text-navy">Judul Utama Slide * <span class="text-muted fw-normal">(mendukung tag &lt;span&gt; untuk sorotan emas)</span></label>
                            <input type="text" name="title" id="sl_title" class="form-control" required maxlength="255">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-navy">Eyebrow / Badge Teks</label>
                            <input type="text" name="badge_text" id="sl_badge" class="form-control" placeholder="Pemerintah Provinsi Lampung">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-navy">Subjudul / Deskripsi Singkat</label>
                            <textarea name="subtitle" id="sl_subtitle" rows="2" class="form-control"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-navy">Teks Tombol Utama</label>
                            <input type="text" name="button_text" id="sl_btn_text" class="form-control" placeholder="Pusat Regulasi PBJ">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-navy">URL Tombol Utama</label>
                            <input type="text" name="button_url" id="sl_btn_url" class="form-control" placeholder="regulasi">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-navy">Teks Tombol Sekunder</label>
                            <input type="text" name="secondary_button_text" id="sl_sec_text" class="form-control" placeholder="Arena Belajar">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-navy">URL Tombol Sekunder</label>
                            <input type="text" name="secondary_button_url" id="sl_sec_url" class="form-control" placeholder="arena-belajar">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-navy">Unggah Gambar Baru (Opsional)</label>
                            <input type="file" name="image_file" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-navy">Path / URL Gambar Saat Ini</label>
                            <input type="text" name="image_url" id="sl_image_url" class="form-control" placeholder="assets/main/images/backgrounds/slider-1-1.png">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-navy">Urutan Tampil</label>
                            <input type="number" name="sort_order" id="sl_sort" class="form-control" min="1" value="<?= (int) $nextOrder ?>">
                        </div>
                        <div class="col-md-8 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="sl_active" checked>
                                <label class="form-check-label fw-semibold small text-navy" for="sl_active">Tampilkan slide ini secara aktif di Beranda</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                        <i class="fas fa-save me-1"></i> Simpan Slide
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenSliderModal(data) {
    document.getElementById('wsSliderModalTitle').textContent = data ? 'Ubah Slide Hero Beranda' : 'Tambah Slide Hero Beranda';
    document.getElementById('sl_id').value       = data ? data.id : 0;
    document.getElementById('sl_title').value    = data ? (data.title || '') : '';
    document.getElementById('sl_badge').value    = data ? (data.badge_text || '') : '';
    document.getElementById('sl_subtitle').value = data ? (data.subtitle || '') : '';
    document.getElementById('sl_btn_text').value = data ? (data.button_text || '') : '';
    document.getElementById('sl_btn_url').value  = data ? (data.button_url || '') : '';
    document.getElementById('sl_sec_text').value = data ? (data.secondary_button_text || '') : '';
    document.getElementById('sl_sec_url').value  = data ? (data.secondary_button_url || '') : '';
    document.getElementById('sl_image_url').value= data ? (data.image_url || '') : 'assets/main/images/backgrounds/slider-1-1.png';
    document.getElementById('sl_sort').value     = data ? (data.sort_order || 1) : <?= (int) $nextOrder ?>;
    document.getElementById('sl_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsSliderModal')).show();
}
</script>

<?= $this->endSection() ?>
