<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'announcements']) ?>

<?php
$sourceCatalog = $sourceCatalog ?? ['class' => [], 'event' => [], 'regulation' => [], 'news' => [], 'media' => []];
$sourceTabs = [
    'class'      => ['label' => 'Kelas Pelatihan',         'icon' => 'fas fa-graduation-cap', 'color' => 'primary'],
    'event'      => ['label' => 'Event & Agenda',          'icon' => 'fas fa-calendar-alt',   'color' => 'success'],
    'regulation' => ['label' => 'Regulasi PBJ',            'icon' => 'fas fa-balance-scale',  'color' => 'info'],
    'news'       => ['label' => 'Berita PBJ',              'icon' => 'fas fa-newspaper',      'color' => 'warning'],
    'media'      => ['label' => 'Bunga Rampai (Grafis)',   'icon' => 'fas fa-images',         'color' => 'danger'],
];
$sourceJson = json_encode($sourceCatalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>

<!-- Pengaturan Global Popup -->
<div class="wsh-panel p-3 mb-3">
    <form action="<?= route_to('workspace.admin.landing.announcements.settings') ?>" method="post" class="row g-3 align-items-end">
        <?= csrf_field() ?>
        <div class="col-md-5">
            <label class="form-label small fw-bold text-navy">Teks Badge Global Popup</label>
            <input type="text" name="popup_badge" class="form-control form-control-sm" value="<?= esc($popupBadge) ?>">
        </div>
        <div class="col-md-4">
            <div class="form-check form-switch mb-1">
                <input class="form-check-input" type="checkbox" name="popup_enabled" value="1" id="annPopupEnabled" <?= $popupEnabled ? 'checked' : '' ?>>
                <label class="form-check-label small fw-bold text-navy" for="annPopupEnabled">Aktifkan Popup Pengumuman Otomatis di Beranda</label>
            </div>
        </div>
        <div class="col-md-3 text-md-end">
            <button type="submit" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold"
                    data-confirm="Simpan konfigurasi global popup pengumuman beranda?" data-title="Simpan Pengaturan Popup" data-type="info" data-btn-text="Simpan">
                <i class="fas fa-save me-1"></i> Simpan Konfigurasi
            </button>
        </div>
    </form>
</div>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title">
                <iconify-icon icon="solar:bell-bing-bold-duotone" style="color:#d97706;"></iconify-icon>
                <span>Slide Pengumuman Popup (<?= count($items) ?>)</span>
            </h2>
            <span class="wsh-panel__sub">Buat pengumuman secara manual atau impor cepat dari Kelas, Event, Regulasi, Berita, dan Media Grafis Bunga Rampai.</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenAnnouncementModal(null, 'source')">
                <i class="fas fa-magic me-1"></i> Pilih dari Konten Ada
            </button>
            <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenAnnouncementModal(null, 'manual')">
                <i class="fas fa-plus me-1"></i> Buat Manual
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="65">Urut</th>
                    <th width="90">Visual</th>
                    <th>Judul &amp; Deskripsi</th>
                    <th>CTA &amp; Jadwal Tayang</th>
                    <th>Status</th>
                    <th class="text-end" width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada slide pengumuman.</td></tr>
                <?php else: foreach ($items as $it):
                    $rawImg = trim((string) ($it['image_url'] ?? ''));
                    if ($rawImg === '') {
                        $imgUrl = base_url('assets/main/images/event/event-details-top-img-1.jpg');
                    } elseif (str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://')) {
                        $imgUrl = $rawImg;
                    } elseif (preg_match('#^(?:index\.php/)?file/(\d+)$#', ltrim($rawImg, '/'), $m)) {
                        $imgUrl = site_url('file/' . $m[1]);
                    } else {
                        $imgUrl = base_url(ltrim($rawImg, '/'));
                    }
                    $payload = json_encode($it, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) ($it['sort_order'] ?? 1) ?></td>
                        <td><img src="<?= esc($imgUrl, 'attr') ?>" alt="Promo" class="rounded-3 border" style="width:74px; height:48px; object-fit:cover;"></td>
                        <td>
                            <span class="badge bg-info-subtle text-info mb-1"><?= esc($it['badge_label'] ?? 'PENGUMUMAN') ?></span>
                            <div class="fw-bold text-navy"><?= esc($it['title'] ?? '-') ?></div>
                            <div class="small text-muted text-truncate" style="max-width:340px;"><?= esc($it['description'] ?? '') ?></div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold text-primary mb-1"><?= esc($it['cta_label'] ?? 'Lihat Detail') ?> &rarr; <code class="text-muted"><?= esc($it['cta_url'] ?? '/') ?></code></div>
                            <div class="text-muted">
                                <?= ! empty($it['start_date']) ? date('d M Y', strtotime((string) $it['start_date'])) : 'Sekarang' ?>
                                &ndash;
                                <?= ! empty($it['end_date']) ? date('d M Y', strtotime((string) $it['end_date'])) : 'Tanpa Batas' ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?= ! empty($it['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= ! empty($it['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenAnnouncementModal(<?= $payload ?>, "manual")' title="Ubah">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.landing.announcements.toggle', $it['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2"
                                        data-confirm="Ubah status tayang pengumuman ini?" data-title="Ubah Status" data-type="warning" data-btn-text="Ya, Ubah">
                                    <i class="fas <?= ! empty($it['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.landing.announcements.delete', $it['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                        data-confirm="Hapus slide pengumuman &quot;<?= esc($it['title'] ?? '', 'attr') ?>&quot;?" data-title="Hapus Pengumuman" data-type="danger" data-btn-text="Ya, Hapus">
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

<!-- Modal Tambah / Ubah Pengumuman (Manual + Pemilih Konten Tersedia) -->
<div class="modal fade" id="wsAnnouncementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= route_to('workspace.admin.landing.announcements.save') ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ann_id" value="0">
            <div class="ws-cmodal__bar ws-cmodal__bar--warning flex-shrink-0"></div>
            <div class="modal-header border-bottom px-4 py-3 flex-shrink-0">
                <div>
                    <h5 class="modal-title fw-bold text-navy mb-0" id="wsAnnModalTitle">Tambah Slide Pengumuman</h5>
                    <div class="small text-muted">Pilih menulis manual atau mengambil konten Kelas, Event, Regulasi, Berita, dan Media Grafis.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4" style="-webkit-overflow-scrolling: touch;">

                    <!-- Mode Switcher (Manual vs Dari Konten Terdaftar) -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom" id="annModeSwitcherBar">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Metode Pembuatan Pengumuman">
                            <button type="button" class="btn btn-outline-primary fw-semibold" id="annModeBtnManual" onclick="wsSetAnnMode('manual')">
                                <i class="fas fa-pen me-1"></i> Tulis Manual
                            </button>
                            <button type="button" class="btn btn-primary fw-semibold" id="annModeBtnSource" onclick="wsSetAnnMode('source')">
                                <i class="fas fa-layer-group me-1"></i> Ambil dari Konten Tersedia
                            </button>
                        </div>
                        <span class="small text-muted" id="annPickedNotice"></span>
                    </div>

                    <!-- Panel Pemilih Konten Tersedia (5 Kategori) -->
                    <div id="annSourcePickerBox" class="mb-4 p-3 rounded-4 bg-light border d-none">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div class="d-flex flex-wrap gap-1" id="annSourceCatTabs">
                                <?php foreach ($sourceTabs as $sKey => $sMeta):
                                    $cnt = count($sourceCatalog[$sKey] ?? []);
                                ?>
                                    <button type="button"
                                            class="btn btn-sm rounded-pill px-3 fw-semibold ann-src-tab <?= $sKey === 'class' ? 'btn-primary' : 'btn-white border text-dark' ?>"
                                            data-source-key="<?= esc($sKey, 'attr') ?>"
                                            onclick="wsSelectAnnSourceCat('<?= esc($sKey, 'js') ?>')">
                                        <i class="<?= esc($sMeta['icon'], 'attr') ?> me-1"></i><?= esc($sMeta['label']) ?>
                                        <span class="badge bg-dark-subtle text-dark ms-1"><?= $cnt ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <div style="min-width: 220px;">
                                <input type="text" id="annSourceSearch" class="form-control form-control-sm" placeholder="Cari judul item..." oninput="wsRenderAnnSourceList()">
                            </div>
                        </div>

                        <div id="annSourceList" class="row g-2 mt-1" style="max-height: 230px; overflow-y: auto;"></div>

                        <div id="annSourceLoadMoreBar" class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 mt-2 border-top d-none">
                            <span class="small text-muted" id="annSourceCountInfo"></span>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="annSourceLoadMoreBtn" onclick="wsToggleAnnPastItems()"></button>
                        </div>
                    </div>

                    <!-- Form Fields Pengumuman -->
                    <div class="row g-3">
                        <div class="col-lg-8">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-navy">Badge Label</label>
                                    <input type="text" name="badge_label" id="ann_badge" class="form-control" value="PENGUMUMAN RESMI">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small fw-bold text-navy">Judul Pengumuman *</label>
                                    <input type="text" name="title" id="ann_title" class="form-control" required maxlength="255">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold text-navy">Deskripsi / Informasi Singkat</label>
                                    <textarea name="description" id="ann_desc" rows="3" class="form-control"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-navy">Label Tombol CTA</label>
                                    <input type="text" name="cta_label" id="ann_cta_lbl" class="form-control" value="Lihat Detail">
                                    <div id="annCtaPresets" class="d-flex flex-wrap gap-1 mt-1"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-navy">URL Tujuan CTA</label>
                                    <input type="text" name="cta_url" id="ann_cta_url" class="form-control" value="event">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-navy">Tanggal Mulai Tayang</label>
                                    <input type="date" name="start_date" id="ann_start" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-navy">Tanggal Berakhir Tayang</label>
                                    <input type="date" name="end_date" id="ann_end" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-navy">Urutan</label>
                                    <input type="number" name="sort_order" id="ann_sort" class="form-control" min="1" value="1">
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="p-3 rounded-4 border bg-light h-100 d-flex flex-column justify-content-between gap-2">
                                <div>
                                    <label class="form-label small fw-bold text-navy mb-2">Pratinjau Gambar Popup</label>
                                    <div class="rounded-3 overflow-hidden border bg-white mb-2" style="height: 150px;">
                                        <img id="ann_img_preview"
                                             src="<?= esc(base_url('assets/main/images/event/event-details-top-img-1.jpg'), 'attr') ?>"
                                             alt="Pratinjau Pengumuman"
                                             class="w-100 h-100"
                                             style="object-fit: cover;">
                                    </div>
                                    <label class="form-label small fw-bold text-navy">URL / Path Gambar</label>
                                    <input type="text" name="image_url" id="ann_img_url" class="form-control form-control-sm mb-2"
                                           value="assets/main/images/event/event-details-top-img-1.jpg"
                                           oninput="wsUpdateAnnPreview(this.value)">
                                    <label class="form-label small fw-bold text-navy">Atau Unggah Gambar Pengganti</label>
                                    <input type="file" name="image_file" id="ann_img_file" class="form-control form-control-sm" accept="image/*" onchange="wsPreviewUploadedAnnImg(this)">
                                </div>

                                <div class="form-check form-switch pt-2 border-top mb-0">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="ann_active" checked>
                                    <label class="form-check-label small fw-semibold text-navy" for="ann_active">Aktifkan Slide Pengumuman Ini</label>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            <div class="modal-footer border-top px-4 py-3 flex-shrink-0">
                <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"><i class="fas fa-save me-1"></i> Simpan Pengumuman</button>
            </div>
        </form>
    </div>
</div>

<script>
window.__annSourceCatalog = <?= $sourceJson ?>;
window.__annActiveSourceCat = 'class';
window.__annShowPastByCat = {};
window.__annBaseUrl     = <?= json_encode(rtrim(base_url('/'), '/') . '/', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.__annFileBaseUrl = <?= json_encode(rtrim(site_url('file'), '/') . '/', JSON_HEX_TAG | JSON_HEX_AMP) ?>;

function wsUpdateAnnPreview(val, fullPreview) {
    var img = document.getElementById('ann_img_preview');
    img.onerror = function () {
        this.onerror = null;
        this.src = window.__annBaseUrl + 'assets/main/images/event/event-details-top-img-1.jpg';
    };
    if (fullPreview) {
        img.src = fullPreview;
        return;
    }
    val = (val || '').trim();
    var m = val.replace(/^\/+/, '').match(/^(?:index\.php\/)?file\/(\d+)$/);
    if (!val) {
        img.src = window.__annBaseUrl + 'assets/main/images/event/event-details-top-img-1.jpg';
    } else if (/^https?:\/\//i.test(val)) {
        img.src = val;
    } else if (m) {
        img.src = window.__annFileBaseUrl + m[1];
    } else {
        img.src = window.__annBaseUrl + val.replace(/^\/+/, '');
    }
}

function wsPreviewUploadedAnnImg(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('ann_img_preview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function wsSetAnnMode(mode) {
    var picker = document.getElementById('annSourcePickerBox');
    var btnM   = document.getElementById('annModeBtnManual');
    var btnS   = document.getElementById('annModeBtnSource');
    if (mode === 'source') {
        picker.classList.remove('d-none');
        btnS.className = 'btn btn-primary fw-semibold';
        btnM.className = 'btn btn-outline-primary fw-semibold';
        wsRenderAnnSourceList();
    } else {
        picker.classList.add('d-none');
        btnM.className = 'btn btn-primary fw-semibold';
        btnS.className = 'btn btn-outline-primary fw-semibold';
    }
}

function wsSelectAnnSourceCat(catKey) {
    window.__annActiveSourceCat = catKey;
    document.querySelectorAll('#annSourceCatTabs .ann-src-tab').forEach(function (btn) {
        var active = btn.getAttribute('data-source-key') === catKey;
        btn.className = 'btn btn-sm rounded-pill px-3 fw-semibold ann-src-tab ' + (active ? 'btn-primary' : 'btn-white border text-dark');
    });
    wsRenderAnnSourceList();
}

function wsRenderCtaPresets(presets) {
    var wrap = document.getElementById('annCtaPresets');
    wrap.innerHTML = '';
    if (!Array.isArray(presets) || presets.length === 0) return;
    presets.forEach(function (lbl) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-xs btn-outline-secondary rounded-pill px-2 py-0';
        b.style.fontSize = '0.72rem';
        b.textContent = lbl;
        b.onclick = function () {
            document.getElementById('ann_cta_lbl').value = lbl;
        };
        wrap.appendChild(b);
    });
}

function wsToggleAnnPastItems() {
    var cat = window.__annActiveSourceCat || 'class';
    window.__annShowPastByCat[cat] = !window.__annShowPastByCat[cat];
    wsRenderAnnSourceList();
}

function wsRenderAnnSourceList() {
    var listEl      = document.getElementById('annSourceList');
    var barEl       = document.getElementById('annSourceLoadMoreBar');
    var countInfoEl = document.getElementById('annSourceCountInfo');
    var loadBtn     = document.getElementById('annSourceLoadMoreBtn');
    var cat         = window.__annActiveSourceCat || 'class';
    var q           = (document.getElementById('annSourceSearch').value || '').toLowerCase().trim();
    var allItems    = ((window.__annSourceCatalog && window.__annSourceCatalog[cat]) || []).slice(0, 25);
    var showPast    = !!window.__annShowPastByCat[cat];

    var pool     = q ? allItems : (showPast ? allItems : allItems.slice(0, 10));
    var filtered = q ? pool.filter(function (it) {
        return (it.title || '').toLowerCase().indexOf(q) !== -1 || (it.meta || '').toLowerCase().indexOf(q) !== -1;
    }) : pool;

    listEl.innerHTML = '';
    if (filtered.length === 0) {
        listEl.innerHTML = '<div class="col-12 text-center text-muted small py-3">Tidak ada item publik pada kategori ini atau kata kunci tidak cocok.</div>';
    } else {
        filtered.forEach(function (it) {
            var col = document.createElement('div');
            col.className = 'col-md-6';

            var card = document.createElement('button');
            card.type = 'button';
            card.className = 'w-100 text-start p-2 rounded-3 bg-white border d-flex align-items-center gap-2 shadow-sm';
            card.style.transition = 'border-color 0.15s';
            card.onclick = function () { wsApplyAnnSourceItem(it); };

            var thumb = document.createElement('img');
            thumb.src = it.preview_src || (window.__annBaseUrl + 'assets/main/images/event/event-details-top-img-1.jpg');
            thumb.alt = it.title || '';
            thumb.className = 'rounded-2 border flex-shrink-0';
            thumb.style.cssText = 'width:56px;height:42px;object-fit:cover;';

            var body = document.createElement('div');
            body.className = 'min-w-0 flex-grow-1';
            var tEl = document.createElement('div');
            tEl.className = 'fw-bold text-navy small text-truncate';
            tEl.textContent = it.title || '';
            var mEl = document.createElement('div');
            mEl.className = 'text-muted text-truncate';
            mEl.style.fontSize = '0.73rem';
            mEl.textContent = it.meta || '';
            body.appendChild(tEl);
            body.appendChild(mEl);

            var pick = document.createElement('span');
            pick.className = 'badge bg-primary-subtle text-primary flex-shrink-0';
            pick.textContent = 'Pilih';

            card.appendChild(thumb);
            card.appendChild(body);
            card.appendChild(pick);
            col.appendChild(card);
            listEl.appendChild(col);
        });
    }

    if (q) {
        barEl.classList.remove('d-none');
        countInfoEl.textContent = 'Menampilkan ' + filtered.length + ' hasil dari ' + allItems.length + ' item terbaru.';
        loadBtn.classList.add('d-none');
    } else if (allItems.length > 10) {
        barEl.classList.remove('d-none');
        loadBtn.classList.remove('d-none');
        if (showPast) {
            countInfoEl.textContent = 'Menampilkan semua ' + allItems.length + ' item terbaru (maks. 25 item).';
            loadBtn.innerHTML = '<i class="fas fa-compress-alt me-1"></i> Tampilkan 10 Terbaru Saja';
        } else {
            var extra = allItems.length - 10;
            countInfoEl.textContent = 'Menampilkan 10 item terbaru dari ' + allItems.length + ' item (maks. 25 item).';
            loadBtn.innerHTML = '<i class="fas fa-history me-1"></i> Muat Item Lampau (+' + extra + ' lagi)';
        }
    } else if (allItems.length > 0) {
        barEl.classList.remove('d-none');
        countInfoEl.textContent = 'Menampilkan semua ' + allItems.length + ' item tersedia.';
        loadBtn.classList.add('d-none');
    } else {
        barEl.classList.add('d-none');
    }
}

function wsApplyAnnSourceItem(it) {
    document.getElementById('ann_badge').value   = it.badge_label || 'PENGUMUMAN RESMI';
    document.getElementById('ann_title').value   = it.title || '';
    document.getElementById('ann_desc').value    = it.description || '';
    document.getElementById('ann_cta_lbl').value = it.cta_label || 'Lihat Detail';
    document.getElementById('ann_cta_url').value = it.cta_url || '/';
    document.getElementById('ann_img_url').value = it.image_url || 'assets/main/images/event/event-details-top-img-1.jpg';
    document.getElementById('ann_img_file').value = '';
    if (it.start_date !== undefined) document.getElementById('ann_start').value = it.start_date || '';
    if (it.end_date !== undefined)   document.getElementById('ann_end').value   = it.end_date || '';
    wsUpdateAnnPreview(it.image_url, it.preview_src);
    wsRenderCtaPresets(it.cta_presets || []);
    document.getElementById('annPickedNotice').innerHTML = '<i class="fas fa-check-circle text-success me-1"></i>Konten diterapkan! Silakan sesuaikan bila perlu lalu klik Simpan.';
}

function wsOpenAnnouncementModal(data, initialMode) {
    document.getElementById('wsAnnModalTitle').textContent = data ? 'Ubah Slide Pengumuman' : 'Tambah Slide Pengumuman';
    document.getElementById('ann_id').value       = data ? data.id : 0;
    document.getElementById('ann_badge').value    = data ? (data.badge_label || 'PENGUMUMAN RESMI') : 'PENGUMUMAN RESMI';
    document.getElementById('ann_title').value    = data ? (data.title || '') : '';
    document.getElementById('ann_desc').value     = data ? (data.description || '') : '';
    document.getElementById('ann_cta_lbl').value  = data ? (data.cta_label || 'Lihat Detail') : 'Lihat Detail';
    document.getElementById('ann_cta_url').value  = data ? (data.cta_url || 'event') : 'event';
    document.getElementById('ann_start').value    = data ? (data.start_date || '') : '';
    document.getElementById('ann_end').value      = data ? (data.end_date || '') : '';
    document.getElementById('ann_img_url').value  = data ? (data.image_url || '') : 'assets/main/images/event/event-details-top-img-1.jpg';
    document.getElementById('ann_img_file').value = '';
    document.getElementById('ann_sort').value     = data ? (data.sort_order || 1) : 1;
    document.getElementById('ann_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    document.getElementById('annPickedNotice').textContent = '';
    document.getElementById('annSourceSearch').value = '';
    window.__annShowPastByCat = {};
    wsRenderCtaPresets([]);
    wsUpdateAnnPreview(document.getElementById('ann_img_url').value);
    wsSetAnnMode(initialMode === 'source' ? 'source' : 'manual');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsAnnouncementModal')).show();
}
</script>

<?= $this->endSection() ?>
