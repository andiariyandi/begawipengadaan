<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'banners']) ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title">
                <iconify-icon icon="solar:flag-bold-duotone" style="color:#059669;"></iconify-icon>
                <span>Banner Tipografi &amp; CTA 10 Halaman Publik (<?= count($banners) ?>)</span>
            </h2>
            <span class="wsh-panel__sub">Seluruh halaman internal memakai banner tipografi bersih (tanpa gambar). Kolom edit otomatis menyesuaikan komponen yang benar-benar tampil pada masing-masing halaman di Landing Page.</span>
        </div>
    </div>

            <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Halaman</th>
                    <th>Komponen Tampil di Portal</th>
                    <th>Teks Hero &amp; Search Tampil</th>
                    <th>Blok CTA Bawah</th>
                    <th class="text-end" width="110">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($banners as $b):
                    $pKey   = (string) ($b['page_key'] ?? '');
                    $pLabel = $pageLabels[$pKey] ?? ucfirst($pKey);
                    $caps   = $pageCapabilities[$pKey] ?? ['badge' => false, 'search' => false, 'cta_box' => false, 'cta_btns' => false, 'note' => ''];
                    $payload = json_encode($b, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                    $capsJson = json_encode($caps, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($pLabel) ?></div>
                            <code class="small text-primary"><?= esc($pKey) ?></code>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <span class="badge bg-primary-subtle text-primary">Judul &amp; Subjudul</span>
                                <?php if (! empty($caps['badge'])): ?>
                                    <span class="badge bg-info-subtle text-info">Badge</span>
                                <?php endif; ?>
                                <?php if (! empty($caps['search'])): ?>
                                    <span class="badge bg-secondary-subtle text-secondary">Cari</span>
                                <?php endif; ?>
                                <?php if (! empty($caps['cta_box'])): ?>
                                    <span class="badge bg-success-subtle text-success">CTA Bawah</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if (! empty($caps['badge']) && ! empty($b['hero_badge'])): ?>
                                <div class="text-info fw-semibold" style="font-size: 0.72rem;"><?= esc($b['hero_badge']) ?></div>
                            <?php endif; ?>
                            <div class="fw-semibold text-navy small"><?= esc(strip_tags((string) ($b['hero_title'] ?? ''))) ?></div>
                            <div class="text-muted text-truncate" style="font-size: 0.76rem; max-width: 340px;"><?= esc($b['hero_subtitle'] ?? '') ?></div>
                            <?php if (! empty($caps['search']) && ! empty($b['search_placeholder'])): ?>
                                <div class="text-muted text-truncate mt-1" style="font-size: 0.72rem; max-width: 300px;"><i class="fas fa-search me-1"></i><?= esc($b['search_placeholder']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="small">
                            <?php if (! empty($caps['cta_box'])): ?>
                                <div class="text-navy fw-semibold text-truncate" style="max-width: 220px;"><i class="fas fa-bullhorn text-warning me-1"></i><?= esc($b['cta_title'] ?? '-') ?></div>
                                <?php if (! empty($caps['cta_btns']) && ! empty($b['cta_primary_btn_text'])): ?>
                                    <div class="text-muted text-truncate" style="font-size: 0.72rem; max-width: 220px;"><?= esc($b['cta_primary_btn_text']) ?> &rarr; <code><?= esc($b['cta_primary_btn_url'] ?? '') ?></code></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted fst-italic" style="font-size: 0.76rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-primary rounded-3 px-3" onclick='wsOpenBannerModal(<?= $payload ?>, "<?= esc($pLabel, 'js') ?>", <?= $capsJson ?>)'>
                                <i class="fas fa-edit me-1"></i>Ubah
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Editor Banner Halaman (Tanpa Gambar — Sinkron 100% dengan Real Landing Page) -->
<div class="modal fade" id="wsBannerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--info"></div>
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-navy mb-0" id="wsBannerModalTitle">Ubah Banner Halaman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= route_to('workspace.admin.landing.banners.save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="bn_id" value="0">
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 bg-info-subtle text-dark py-2 px-3 small mb-3 rounded-3">
                        <i class="fas fa-eye text-info me-1"></i>
                        <span id="bn_caps_note">Mengatur konten teks header halaman publik.</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-5" id="bn_wrap_badge">
                            <label class="form-label small fw-bold text-navy">Eyebrow / Seal Badge</label>
                            <input type="text" name="hero_badge" id="bn_hero_badge" class="form-control">
                        </div>
                        <div class="col-md-7" id="bn_wrap_search">
                            <label class="form-label small fw-bold text-navy">Placeholder Kotak Cari</label>
                            <input type="text" name="search_placeholder" id="bn_search_ph" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-navy">Judul Hero * <span class="text-muted fw-normal">(mendukung tag &lt;span&gt; untuk warna aksen)</span></label>
                            <input type="text" name="hero_title" id="bn_hero_title" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-navy">Subjudul Hero</label>
                            <textarea name="hero_subtitle" id="bn_hero_sub" rows="2" class="form-control"></textarea>
                        </div>

                        <div class="col-12 border-top pt-3 mt-2" id="bn_wrap_cta_box">
                            <div class="row g-3">
                                <div class="col-12"><strong class="small text-primary"><i class="fas fa-bullhorn me-1"></i>Blok Call-To-Action (CTA) Bawah</strong></div>
                                <div class="col-md-4"><label class="form-label small fw-bold text-navy">Badge CTA</label><input type="text" name="cta_badge" id="bn_cta_badge" class="form-control"></div>
                                <div class="col-md-8"><label class="form-label small fw-bold text-navy">Judul CTA</label><input type="text" name="cta_title" id="bn_cta_title" class="form-control"></div>
                                <div class="col-12"><label class="form-label small fw-bold text-navy">Deskripsi CTA</label><textarea name="cta_lead" id="bn_cta_lead" rows="2" class="form-control"></textarea></div>

                                <div class="col-12" id="bn_wrap_cta_btns">
                                    <div class="row g-3">
                                        <div class="col-md-3"><label class="form-label small fw-bold text-navy">Tombol Utama</label><input type="text" name="cta_primary_btn_text" id="bn_p_txt" class="form-control"></div>
                                        <div class="col-md-3"><label class="form-label small fw-bold text-navy">URL Utama</label><input type="text" name="cta_primary_btn_url" id="bn_p_url" class="form-control"></div>
                                        <div class="col-md-3"><label class="form-label small fw-bold text-navy">Tombol Sekunder</label><input type="text" name="cta_secondary_btn_text" id="bn_s_txt" class="form-control"></div>
                                        <div class="col-md-3"><label class="form-label small fw-bold text-navy">URL Sekunder</label><input type="text" name="cta_secondary_btn_url" id="bn_s_url" class="form-control"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"><i class="fas fa-save me-1"></i> Simpan Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenBannerModal(b, label, caps) {
    caps = caps || {};
    document.getElementById('wsBannerModalTitle').textContent = 'Ubah Banner: ' + label;
    document.getElementById('bn_caps_note').textContent       = caps.note || 'Mengatur konten teks header halaman publik.';
    document.getElementById('bn_id').value                    = b.id || 0;
    document.getElementById('bn_hero_badge').value            = b.hero_badge || '';
    document.getElementById('bn_search_ph').value             = b.search_placeholder || '';
    document.getElementById('bn_hero_title').value            = b.hero_title || '';
    document.getElementById('bn_hero_sub').value              = b.hero_subtitle || '';
    document.getElementById('bn_cta_badge').value             = b.cta_badge || '';
    document.getElementById('bn_cta_title').value             = b.cta_title || '';
    document.getElementById('bn_cta_lead').value              = b.cta_lead || '';
    document.getElementById('bn_p_txt').value                 = b.cta_primary_btn_text || '';
    document.getElementById('bn_p_url').value                 = b.cta_primary_btn_url || '';
    document.getElementById('bn_s_txt').value                 = b.cta_secondary_btn_text || '';
    document.getElementById('bn_s_url').value                 = b.cta_secondary_btn_url || '';

    var wrapBadge   = document.getElementById('bn_wrap_badge');
    var wrapSearch  = document.getElementById('bn_wrap_search');
    var wrapCtaBox  = document.getElementById('bn_wrap_cta_box');
    var wrapCtaBtns = document.getElementById('bn_wrap_cta_btns');

    var toggleSection = function (el, show) {
        el.classList.toggle('d-none', !show);
        el.querySelectorAll('input, textarea, select').forEach(function (inp) {
            inp.disabled = !show;
        });
    };

    toggleSection(wrapBadge, !!caps.badge);
    toggleSection(wrapSearch, !!caps.search);
    wrapSearch.className = (!caps.badge && caps.search) ? 'col-12' : 'col-md-7';
    if (!caps.search) {
        wrapSearch.classList.add('d-none');
    }
    toggleSection(wrapCtaBox, !!caps.cta_box);
    if (caps.cta_box) {
        toggleSection(wrapCtaBtns, !!caps.cta_btns);
    } else {
        toggleSection(wrapCtaBtns, false);
    }

    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsBannerModal')).show();
}
</script>

<?= $this->endSection() ?>
