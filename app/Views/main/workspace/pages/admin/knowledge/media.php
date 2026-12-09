<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/knowledge/_nav', ['activeKnwTab' => 'media']) ?>

<?php
$items          = $items ?? [];
$scope          = $scope ?? 'all';
$mediaTypes     = $mediaTypes ?? [];
$workflowLabels = $workflowLabels ?? [];
?>

<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap gap-1">
            <?php foreach (['all' => 'Semua Media', 'infographic' => 'Infografik & Poster', 'video' => 'Video / YouTube', 'gallery' => 'Galeri Kegiatan'] as $sk => $sl): ?>
                <a href="<?= route_to('workspace.admin.knowledge.media') . ($sk !== 'all' ? '?scope=' . $sk : '') ?>"
                   class="btn btn-sm <?= $scope === $sk ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?> rounded-3">
                    <?= esc($sl) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenKnwMediaModal(null)">
            <i class="fas fa-plus me-1"></i>Tambah Media / Galeri
        </button>
    </div>
</div>

<div class="wsh-panel p-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="12" data-ws-title="Media & Galeri Bunga Rampai">
            <thead>
                <tr>
                    <th width="86" data-nosort="1" class="no-sort no-export">Pratinjau</th>
                    <th>Judul &amp; Format Media</th>
                    <th>Tagar &amp; Lokasi</th>
                    <th>Status</th>
                    <th data-nosort="1" class="no-export">Unggulan Galeri</th>
                    <th class="text-end no-export" width="140" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada media pada kategori ini.</td></tr>
                <?php else: foreach ($items as $m):
                    $mid    = (int) $m['id'];
                    $mType  = (string) ($m['type'] ?? 'image');
                    $thumb  = '';
                    if (! empty($m['thumbnail_file_id'])) {
                        $thumb = site_url('file/' . (int) $m['thumbnail_file_id']);
                    } elseif (! empty($m['file_id']) && $mType !== 'video_file') {
                        $thumb = site_url('file/' . (int) $m['file_id']);
                    } elseif (! empty($m['cover_url'])) {
                        $thumb = str_starts_with((string) $m['cover_url'], 'http') ? (string) $m['cover_url'] : base_url(ltrim((string) $m['cover_url'], '/'));
                    }
                    $slides = ! empty($m['slides_data']) ? (json_decode((string) $m['slides_data'], true) ?: []) : [];
                    $payloadData = array_merge($m, ['resolved_thumb' => $thumb, 'parsed_slides' => $slides]);
                    $payload = json_encode($payloadData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td data-label="Pratinjau">
                            <div class="rounded-3 overflow-hidden border bg-light d-flex align-items-center justify-content-center" style="width: 72px; height: 48px;">
                                <?php if ($thumb !== ''): ?>
                                    <img src="<?= esc($thumb, 'attr') ?>" alt="Thumb" class="w-100 h-100 object-fit-cover" loading="lazy">
                                <?php else: ?>
                                    <i class="fas <?= str_contains($mType, 'video') || $mType === 'youtube' ? 'fa-play-circle text-danger' : 'fa-images text-primary' ?> fs-5"></i>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Judul">
                            <div class="fw-bold text-navy"><?= esc($m['title'] ?: 'Media PBJ') ?></div>
                            <div class="small text-muted">
                                <span class="badge bg-info-subtle text-info-emphasis"><?= esc($mediaTypes[$mType] ?? $mType) ?></span>
                                <?php if (count($slides) > 1): ?>
                                    <span class="badge bg-light text-dark border ms-1"><?= count($slides) ?> Slide</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Info" class="small text-muted">
                            <?php if (! empty($m['location'])): ?><div><i class="fas fa-map-marker-alt text-danger me-1"></i><?= esc($m['location']) ?></div><?php endif; ?>
                            <?php if (! empty($m['hashtags'])): ?><div class="text-primary"><?= esc(mb_strimwidth((string) $m['hashtags'], 0, 50, '...')) ?></div><?php endif; ?>
                        </td>
                        <td data-label="Status">
                            <span class="badge <?= ($m['workflow_status'] ?? 'draft') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= esc($workflowLabels[$m['workflow_status'] ?? 'draft'] ?? ($m['workflow_status'] ?? 'draft')) ?>
                            </span>
                        </td>
                        <td data-label="Unggulan">
                            <form action="<?= route_to('workspace.admin.knowledge.media.toggle-featured', $mid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm rounded-pill px-3 <?= ! empty($m['featured']) ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary' ?>">
                                    <i class="fas fa-star me-1"></i><?= ! empty($m['featured']) ? 'Unggulan' : 'Reguler' ?>
                                </button>
                            </form>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenKnwMediaModal(<?= $payload ?>)' title="Ubah Media">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.knowledge.media.delete', $mid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus item media &quot;<?= esc($m['title'], 'attr') ?>&quot;?" data-title="Hapus Media" data-type="danger" data-btn-text="Hapus">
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

<!-- Modal Tambah / Ubah Media & Galeri -->
<div class="modal fade" id="wsKnwMediaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.knowledge.media.save') ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="kmId" value="">
            <input type="hidden" name="existing_slides" id="kmExistingSlides" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="kmModalTitle">Tambah Media &amp; Galeri</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-7">
                        <label class="form-label small fw-bold">Judul Media / Dokumentasi <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="kmTitle" class="form-control ws-ev-touch-input" required maxlength="255">
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-bold">Format Media <span class="text-danger">*</span></label>
                        <select name="type" id="kmType" class="form-select ws-ev-touch-input" required>
                            <?php foreach ($mediaTypes as $mk => $ml): ?>
                                <option value="<?= esc($mk, 'attr') ?>"><?= esc($ml) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">URL YouTube / Tautan Eksternal</label>
                        <input type="url" name="external_url" id="kmExtUrl" class="form-control ws-ev-touch-input" placeholder="https://www.youtube.com/watch?v=...">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Keterangan / Caption</label>
                        <textarea name="caption" id="kmCaption" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold">Berkas Utama (Gambar / MP4)</label>
                        <input type="file" name="file" id="kmFile" class="form-control ws-ev-touch-input" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold">Thumbnail Kustom (Opsional)</label>
                        <input type="file" name="thumbnail" id="kmThumb" class="form-control ws-ev-touch-input" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Multi-Slide Foto Galeri (Opsional)</label>
                        <input type="file" name="slide_files[]" id="kmSlideFiles" multiple class="form-control ws-ev-touch-input" accept="image/jpeg,image/png,image/webp">
                        <div id="kmSlidesPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold">Lokasi Kegiatan</label>
                        <input type="text" name="location" id="kmLoc" class="form-control ws-ev-touch-input">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-bold">Tanggal Kegiatan</label>
                        <input type="date" name="event_date" id="kmDate" class="form-control ws-ev-touch-input">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-bold">Tagar</label>
                        <input type="text" name="hashtags" id="kmHashtags" class="form-control ws-ev-touch-input" placeholder="#PBJLampung">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-bold">Status Publikasi</label>
                        <select name="workflow_status" id="kmStatus" class="form-select ws-ev-touch-input">
                            <?php foreach ($workflowLabels as $wk => $wl): ?>
                                <option value="<?= esc($wk, 'attr') ?>"><?= esc($wl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-bold">Urutan Galeri</label>
                        <input type="number" name="sort_order" id="kmSort" min="0" class="form-control ws-ev-touch-input" value="0">
                    </div>
                    <div class="col-12 col-md-4 d-flex align-items-end pb-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="featured" id="kmFeatured" value="1">
                            <label class="form-check-label small fw-bold" for="kmFeatured">Unggulan Galeri</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Media</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var currentSlides = [];
    function renderSlides() {
        var box = document.getElementById('kmSlidesPreview');
        var inp = document.getElementById('kmExistingSlides');
        if (inp) inp.value = JSON.stringify(currentSlides);
        if (!box) return;
        box.innerHTML = '';
        currentSlides.forEach(function (sl, idx) {
            var wrap = document.createElement('div');
            wrap.className = 'position-relative border rounded-3 overflow-hidden';
            wrap.style.cssText = 'width:76px;height:56px;';
            wrap.innerHTML = '<img src="' + (sl.url || '') + '" class="w-100 h-100 object-fit-cover">' +
                '<button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 lh-1" style="width:18px;height:18px;font-size:10px;" title="Hapus slide">&times;</button>';
            wrap.querySelector('button').addEventListener('click', function () {
                currentSlides.splice(idx, 1);
                renderSlides();
            });
            box.appendChild(wrap);
        });
    }

    window.wsOpenKnwMediaModal = function (m) {
        document.getElementById('kmModalTitle').textContent = m ? 'Ubah Media & Galeri' : 'Tambah Media & Galeri Baru';
        document.getElementById('kmId').value = m ? m.id : '';
        document.getElementById('kmTitle').value = m ? (m.title || '') : '';
        document.getElementById('kmType').value = m ? (m.type || 'infographic') : 'infographic';
        document.getElementById('kmExtUrl').value = m ? (m.external_url || '') : '';
        document.getElementById('kmCaption').value = m ? (m.caption || '') : '';
        document.getElementById('kmLoc').value = m ? (m.location || '') : '';
        document.getElementById('kmDate').value = m ? (m.event_date || '') : '';
        document.getElementById('kmHashtags').value = m ? (m.hashtags || '') : '#PBJLampung';
        document.getElementById('kmStatus').value = m ? (m.workflow_status || 'published') : 'published';
        document.getElementById('kmSort').value = m ? (m.sort_order ?? 0) : 0;
        document.getElementById('kmFeatured').checked = m ? !!Number(m.featured) : false;
        document.getElementById('kmFile').value = '';
        document.getElementById('kmThumb').value = '';
        document.getElementById('kmSlideFiles').value = '';
        currentSlides = (m && Array.isArray(m.parsed_slides)) ? m.parsed_slides.slice() : [];
        renderSlides();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('wsKnwMediaModal')).show();
    };
})();
</script>

<?= $this->endSection() ?>
