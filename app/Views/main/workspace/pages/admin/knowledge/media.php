<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/knowledge/_nav', ['activeKnwTab' => 'media']) ?>

<?php
$items          = $items ?? [];
$scope          = $scope ?? 'all';
$mediaTypes     = $mediaTypes ?? [];
$aspectRatios   = $aspectRatios ?? ['3:4' => '3:4 (Poster / Feed Potret)', '9:16' => '9:16 (Story / Infografik Vertikal)'];
$workflowLabels = $workflowLabels ?? [];
?>

<style>
.ws-km-ratio-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
.ws-km-ratio-card {
    position: relative;
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 10px 12px;
    border-radius: 12px;
    border: 1.5px solid #cbd5e1;
    background: #f8fafc;
    cursor: pointer;
    transition: all 0.16s ease;
    margin: 0;
}
.ws-km-ratio-card input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.ws-km-ratio-card:hover {
    border-color: #60a5fa;
    background: #eff6ff;
}
.ws-km-ratio-card.is-selected {
    border-color: #0c5aa6;
    background: #eff6ff;
    box-shadow: 0 0 0 3px rgba(12, 90, 166, 0.14);
}
.ws-km-ratio-glyph {
    width: 34px;
    height: 44px;
    border-radius: 6px;
    border: 2px dashed #64748b;
    background: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 9px;
    font-weight: 800;
    color: #0c5aa6;
    flex-shrink: 0;
}
.ws-km-ratio-glyph--3x4 {
    width: 33px;
    height: 44px;
}
.ws-km-ratio-glyph--9x16 {
    width: 26px;
    height: 46px;
}
.ws-km-ratio-card.is-selected .ws-km-ratio-glyph {
    border-style: solid;
    border-color: #0c5aa6;
    background: #0c5aa6;
    color: #ffffff;
}
.ws-km-dropzone {
    border: 2px dashed #93c5fd;
    border-radius: 14px;
    background: #f8fbff;
    padding: 16px;
    text-align: center;
    cursor: pointer;
    transition: all 0.16s ease;
}
.ws-km-dropzone:hover,
.ws-km-dropzone.is-dragover {
    border-color: #0c5aa6;
    background: #eff6ff;
}
.ws-km-preview-wrap {
    background: #0b172a;
    border-radius: 16px;
    padding: 14px;
    border: 1px solid #1e293b;
}
.ws-km-preview-stage {
    position: relative;
    width: 100%;
    max-width: 100%;
    margin: 0 auto;
    border-radius: 12px;
    overflow: hidden;
    background: #030712;
    border: 1px solid rgba(255, 255, 255, 0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: aspect-ratio 0.2s ease, max-width 0.2s ease;
}
.ws-km-preview-stage.is-3x4 {
    aspect-ratio: 3 / 4;
    max-width: 320px;
}
.ws-km-preview-stage.is-9x16 {
    aspect-ratio: 9 / 16;
    max-width: 245px;
}
.ws-km-preview-stage img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}
.ws-km-stage-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, 0.3);
    background: rgba(15, 23, 42, 0.78);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 4;
}
.ws-km-stage-nav:hover {
    background: #0c5aa6;
}
.ws-km-stage-prev { left: 8px; }
.ws-km-stage-next { right: 8px; }
.ws-km-stage-dots {
    position: absolute;
    bottom: 8px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 5px;
    padding: 4px 8px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.72);
    z-index: 4;
}
.ws-km-stage-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.45);
    border: 0;
    padding: 0;
    cursor: pointer;
}
.ws-km-stage-dot.is-active {
    width: 16px;
    border-radius: 999px;
    background: #fbbf24;
}
.ws-km-strip {
    display: flex;
    gap: 8px;
    overflow-x: auto;
    padding: 8px 2px 2px;
}
.ws-km-thumb-card {
    position: relative;
    flex: 0 0 auto;
    width: 74px;
    border-radius: 10px;
    border: 2px solid rgba(255, 255, 255, 0.16);
    background: #0f172a;
    overflow: hidden;
    cursor: pointer;
}
.ws-km-thumb-card.is-active {
    border-color: #fbbf24;
    box-shadow: 0 0 0 2px rgba(251, 191, 36, 0.25);
}
.ws-km-thumb-card img {
    width: 100%;
    height: 66px;
    object-fit: contain;
    background: #030712;
    display: block;
}
.ws-km-thumb-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 2px 4px;
    background: rgba(15, 23, 42, 0.92);
    color: #e2e8f0;
    font-size: 10px;
}
.ws-km-thumb-bar button {
    background: transparent;
    border: 0;
    color: #cbd5e1;
    padding: 0 3px;
    font-size: 10px;
    line-height: 1.2;
    cursor: pointer;
}
.ws-km-thumb-bar button:hover {
    color: #ffffff;
}
</style>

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
                    <th>Judul, Rasio &amp; Format</th>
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
                    $mRatio = \App\Services\ContentMediaService::normalizeKnowledgeMediaRatio($m['aspect_ratio'] ?? '3:4');
                    $slides = ! empty($m['slides_data']) ? (json_decode((string) $m['slides_data'], true) ?: []) : [];
                    $thumb  = '';
                    if (! empty($m['thumbnail_file_id'])) {
                        $thumb = site_url('file/' . (int) $m['thumbnail_file_id']);
                    } elseif (! empty($slides[0]['url'])) {
                        $thumb = (string) $slides[0]['url'];
                    } elseif (! empty($m['file_id']) && $mType !== 'video_file') {
                        $thumb = site_url('file/' . (int) $m['file_id']);
                    } elseif (! empty($m['cover_url'])) {
                        $thumb = str_starts_with((string) $m['cover_url'], 'http') ? (string) $m['cover_url'] : base_url(ltrim((string) $m['cover_url'], '/'));
                    }
                    $payloadData = array_merge($m, [
                        'aspect_ratio'   => $mRatio,
                        'resolved_thumb' => $thumb,
                        'parsed_slides'  => $slides,
                    ]);
                    $payload = json_encode($payloadData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td data-label="Pratinjau">
                            <div class="rounded-3 overflow-hidden border bg-dark d-flex align-items-center justify-content-center"
                                 style="width: <?= $mRatio === '9:16' ? '44px' : '54px' ?>; height: <?= $mRatio === '9:16' ? '74px' : '72px' ?>;">
                                <?php if ($thumb !== ''): ?>
                                    <img src="<?= esc($thumb, 'attr') ?>" alt="Thumb" class="w-100 h-100" style="object-fit: contain;" loading="lazy">
                                <?php else: ?>
                                    <i class="fas <?= str_contains($mType, 'video') || $mType === 'youtube' ? 'fa-play-circle text-warning' : 'fa-images text-info' ?> fs-5"></i>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Judul">
                            <div class="fw-bold text-navy"><?= esc($m['title'] ?: 'Media PBJ') ?></div>
                            <div class="small text-muted d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="badge bg-info-subtle text-info-emphasis"><?= esc($mediaTypes[$mType] ?? $mType) ?></span>
                                <span class="badge <?= $mRatio === '9:16' ? 'bg-primary text-white' : 'bg-dark text-white' ?>">
                                    <i class="fas fa-crop-alt me-1"></i><?= esc($mRatio) ?>
                                </span>
                                <?php if (count($slides) > 1): ?>
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                                        <i class="fas fa-clone me-1"></i><?= count($slides) ?> Slide
                                    </span>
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

<!-- Modal Tambah / Ubah Media & Galeri (Dukungan 3:4, 9:16, Multi-Gambar & Preview Slider) -->
<div class="modal fade" id="wsKnwMediaModal" tabindex="-1" aria-labelledby="kmModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.knowledge.media.save') ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow" id="wsKnwMediaForm">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="kmId" value="">
            <input type="hidden" name="existing_slides" id="kmExistingSlides" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="kmModalTitle">Tambah Media &amp; Galeri</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <!-- Kolom Form Input -->
                    <div class="col-12 col-lg-7">
                        <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <label for="kmTitle" class="form-label small fw-bold text-navy">Judul Media / Grafis <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="kmTitle" class="form-control ws-ev-touch-input" required maxlength="255" placeholder="Contoh: Infografik Alur E-Katalog V6">
                            </div>
                            <div class="col-12 col-md-5">
                                <label for="kmType" class="form-label small fw-bold text-navy">Format Media <span class="text-danger">*</span></label>
                                <select name="type" id="kmType" class="form-select ws-ev-touch-input" required>
                                    <?php foreach ($mediaTypes as $mk => $ml): ?>
                                        <option value="<?= esc($mk, 'attr') ?>"><?= esc($ml) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Pilihan Rasio Gambar 3:4 vs 9:16 -->
                            <div class="col-12">
                                <label class="form-label small fw-bold text-navy mb-2">
                                    Format Ukuran Tampilan Galeri <span class="text-danger">*</span>
                                </label>
                                <div class="ws-km-ratio-grid" id="kmRatioGrid">
                                    <label class="ws-km-ratio-card is-selected" data-ratio-opt="3:4">
                                        <input type="radio" name="aspect_ratio" value="3:4" id="kmRatio3x4" checked>
                                        <span class="ws-km-ratio-glyph ws-km-ratio-glyph--3x4">3:4</span>
                                        <span class="min-w-0">
                                            <strong class="d-block small text-navy">Poster / Feed (3 : 4)</strong>
                                            <small class="d-block text-muted" style="font-size: 11px;">Potret standar, kartu proporsional tanpa terpotong</small>
                                        </span>
                                    </label>
                                    <label class="ws-km-ratio-card" data-ratio-opt="9:16">
                                        <input type="radio" name="aspect_ratio" value="9:16" id="kmRatio9x16">
                                        <span class="ws-km-ratio-glyph ws-km-ratio-glyph--9x16">9:16</span>
                                        <span class="min-w-0">
                                            <strong class="d-block small text-navy">Story / Vertikal (9 : 16)</strong>
                                            <small class="d-block text-muted" style="font-size: 11px;">Infografik tinggi, Reels/Poster vertikal penuh</small>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <!-- Input Multi Gambar Utama + Tambah Kumulatif -->
                            <div class="col-12">
                                <label class="form-label small fw-bold text-navy mb-1">
                                    Unggah Gambar / Multi-Slide Galeri
                                    <span class="text-muted fw-normal">(JPG, PNG, WEBP &middot; Bisa pilih lebih dari 1 gambar untuk mengaktifkan Slider)</span>
                                </label>
                                <div class="ws-km-dropzone" id="kmDropzone" tabindex="0" role="button" aria-label="Pilih satu atau banyak gambar">
                                    <i class="fas fa-images text-primary fs-3 mb-2"></i>
                                    <div class="small fw-bold text-navy">Klik untuk Memilih Gambar atau Tarik &amp; Lepas di Sini</div>
                                    <div class="text-muted mt-1" style="font-size: 11.5px;">
                                        Anda dapat memilih banyak gambar sekaligus atau menambahkannya bertahap. Gambar pertama otomatis menjadi sampul utama.
                                    </div>
                                    <div class="mt-2 d-flex flex-wrap justify-content-center gap-2">
                                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">
                                            <i class="fas fa-plus me-1"></i>Pilih / Tambah Gambar
                                        </span>
                                        <button type="button" id="kmResetNewFilesBtn" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-0 d-none" onclick="event.stopPropagation(); wsClearQueuedMediaFiles();">
                                            Bersihkan File Baru
                                        </button>
                                    </div>
                                </div>
                                <input type="file" name="slide_files[]" id="kmSlideFiles" multiple class="d-none" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>

                            <!-- Opsi Video / URL Eksternal / Thumbnail Kustom -->
                            <div class="col-12" id="kmVideoExtraWrap">
                                <div class="p-3 rounded-3 border bg-light-subtle">
                                    <div class="small fw-bold text-navy mb-2"><i class="fas fa-video text-danger me-1"></i>Tautan YouTube / Video MP4 &amp; Thumbnail (Opsional)</div>
                                    <div class="row g-2">
                                        <div class="col-12">
                                            <label for="kmExtUrl" class="form-label small fw-semibold mb-1">URL YouTube / Tautan Eksternal</label>
                                            <input type="url" name="external_url" id="kmExtUrl" class="form-control form-control-sm ws-ev-touch-input" placeholder="https://www.youtube.com/watch?v=... atau https://youtube.com/shorts/...">
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label for="kmFile" class="form-label small fw-semibold mb-1">Berkas Video MP4/WebM (Opsional)</label>
                                            <input type="file" name="file" id="kmFile" class="form-control form-control-sm ws-ev-touch-input" accept="video/mp4,video/webm,image/jpeg,image/png,image/webp">
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label for="kmThumb" class="form-label small fw-semibold mb-1">Thumbnail Video Kustom</label>
                                            <input type="file" name="thumbnail" id="kmThumb" class="form-control form-control-sm ws-ev-touch-input" accept="image/jpeg,image/png,image/webp">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="kmCaption" class="form-label small fw-bold text-navy">Keterangan / Caption</label>
                                <textarea name="caption" id="kmCaption" rows="2" class="form-control" placeholder="Penjelasan singkat isi infografik atau dokumentasi kegiatan..."></textarea>
                            </div>
                            <div class="col-12 col-sm-4">
                                <label for="kmLoc" class="form-label small fw-bold text-navy">Lokasi</label>
                                <input type="text" name="location" id="kmLoc" class="form-control ws-ev-touch-input" placeholder="Bandar Lampung">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label for="kmDate" class="form-label small fw-bold text-navy">Tanggal</label>
                                <input type="date" name="event_date" id="kmDate" class="form-control ws-ev-touch-input">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label for="kmHashtags" class="form-label small fw-bold text-navy">Tagar</label>
                                <input type="text" name="hashtags" id="kmHashtags" class="form-control ws-ev-touch-input" placeholder="#PBJLampung">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label for="kmStatus" class="form-label small fw-bold text-navy">Status Publikasi</label>
                                <select name="workflow_status" id="kmStatus" class="form-select ws-ev-touch-input">
                                    <?php foreach ($workflowLabels as $wk => $wl): ?>
                                        <option value="<?= esc($wk, 'attr') ?>"><?= esc($wl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-sm-4">
                                <label for="kmSort" class="form-label small fw-bold text-navy">Urutan Galeri</label>
                                <input type="number" name="sort_order" id="kmSort" min="0" class="form-control ws-ev-touch-input" value="0">
                            </div>
                            <div class="col-12 col-sm-4 d-flex align-items-end pb-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="featured" id="kmFeatured" value="1">
                                    <label class="form-check-label small fw-bold" for="kmFeatured">Unggulan Galeri</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Preview Slider Real-Time Sesuai Rasio Terpilih -->
                    <div class="col-12 col-lg-5">
                        <div class="ws-km-preview-wrap position-sticky" style="top: 0;">
                            <div class="d-flex align-items-center justify-content-between text-white mb-2">
                                <div class="small fw-bold"><i class="fas fa-eye text-warning me-1"></i>Preview Galeri &amp; Slider</div>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="badge bg-primary" id="kmPreviewRatioBadge">3:4</span>
                                    <span class="badge bg-dark border border-secondary d-none" id="kmPreviewCounterBadge">1 / 1</span>
                                </div>
                            </div>

                            <div class="ws-km-preview-stage is-3x4" id="kmPreviewStage">
                                <button type="button" class="ws-km-stage-nav ws-km-stage-prev d-none" id="kmPreviewPrev" aria-label="Slide Sebelumnya">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button type="button" class="ws-km-stage-nav ws-km-stage-next d-none" id="kmPreviewNext" aria-label="Slide Berikutnya">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                                <img id="kmPreviewMainImg" src="" alt="Preview Slide" class="d-none">
                                <div id="kmPreviewEmpty" class="text-center text-white-50 p-3">
                                    <i class="fas fa-photo-video fa-2x mb-2 text-warning"></i>
                                    <div class="small fw-semibold text-white">Pratinjau Media Galeri</div>
                                    <div style="font-size: 11px;">Pilih 1 atau banyak gambar di sebelah kiri; bingkai ini menyesuaikan rasio 3:4 atau 9:16 secara utuh tanpa terpotong.</div>
                                </div>
                                <div class="ws-km-stage-dots d-none" id="kmPreviewDots"></div>
                            </div>

                            <div class="mt-2">
                                <div class="d-flex align-items-center justify-content-between text-white-50" style="font-size: 11px;">
                                    <span id="kmSlideSummaryText">0 gambar dipilih</span>
                                    <span>Urutan &amp; hapus slide di bawah</span>
                                </div>
                                <div class="ws-km-strip" id="kmSlidesPreview"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold px-4">
                    <i class="fas fa-save me-1"></i>Simpan Media Galeri
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var savedSlides = [];   // [{file_id, url, title, is_video}]
    var queuedFiles = [];   // [{file: File, previewUrl: string}]
    var activeRatio = '3:4';
    var activeIdx   = 0;

    var stageEl       = document.getElementById('kmPreviewStage');
    var mainImg       = document.getElementById('kmPreviewMainImg');
    var emptyEl       = document.getElementById('kmPreviewEmpty');
    var prevBtn       = document.getElementById('kmPreviewPrev');
    var nextBtn       = document.getElementById('kmPreviewNext');
    var dotsEl        = document.getElementById('kmPreviewDots');
    var ratioBadge    = document.getElementById('kmPreviewRatioBadge');
    var counterBadge  = document.getElementById('kmPreviewCounterBadge');
    var stripEl       = document.getElementById('kmSlidesPreview');
    var summaryEl     = document.getElementById('kmSlideSummaryText');
    var existingInp   = document.getElementById('kmExistingSlides');
    var slideFileInp  = document.getElementById('kmSlideFiles');
    var resetFilesBtn = document.getElementById('kmResetNewFilesBtn');
    var dropzone      = document.getElementById('kmDropzone');

    function syncRatioUi(ratio) {
        activeRatio = (ratio === '9:16') ? '9:16' : '3:4';
        document.querySelectorAll('.ws-km-ratio-card').forEach(function (card) {
            var r = card.getAttribute('data-ratio-opt');
            var inp = card.querySelector('input[type="radio"]');
            var match = (r === activeRatio);
            card.classList.toggle('is-selected', match);
            if (inp) inp.checked = match;
        });
        if (stageEl) {
            stageEl.classList.toggle('is-3x4', activeRatio === '3:4');
            stageEl.classList.toggle('is-9x16', activeRatio === '9:16');
        }
        if (ratioBadge) {
            ratioBadge.textContent = activeRatio;
        }
    }

    document.querySelectorAll('input[name="aspect_ratio"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (this.checked) syncRatioUi(this.value);
        });
    });

    function syncQueuedFilesToInput() {
        if (!slideFileInp || typeof DataTransfer === 'undefined') return;
        var dt = new DataTransfer();
        queuedFiles.forEach(function (q) { dt.items.add(q.file); });
        slideFileInp.files = dt.files;
        if (resetFilesBtn) {
            resetFilesBtn.classList.toggle('d-none', queuedFiles.length === 0);
        }
    }

    function clearQueuedUrls() {
        queuedFiles.forEach(function (q) {
            if (q.previewUrl) {
                try { URL.revokeObjectURL(q.previewUrl); } catch (e) {}
            }
        });
        queuedFiles = [];
        syncQueuedFilesToInput();
    }

    window.wsClearQueuedMediaFiles = function () {
        clearQueuedUrls();
        renderAllSlides();
    };

    function allCombinedSlides() {
        var list = [];
        savedSlides.forEach(function (sl, i) {
            list.push({ kind: 'saved', idx: i, url: sl.url || '', title: sl.title || ('Slide ' + (i + 1)) });
        });
        queuedFiles.forEach(function (q, i) {
            list.push({ kind: 'queued', idx: i, url: q.previewUrl, title: q.file.name || ('Gambar Baru ' + (i + 1)) });
        });
        return list;
    }

    function renderAllSlides() {
        if (existingInp) {
            existingInp.value = JSON.stringify(savedSlides);
        }

        var combined = allCombinedSlides();
        var total = combined.length;
        if (total === 0) {
            activeIdx = 0;
            mainImg.classList.add('d-none');
            mainImg.src = '';
            emptyEl.classList.remove('d-none');
            counterBadge.classList.add('d-none');
            prevBtn.classList.add('d-none');
            nextBtn.classList.add('d-none');
            dotsEl.classList.add('d-none');
            dotsEl.innerHTML = '';
            stripEl.innerHTML = '';
            summaryEl.textContent = 'Belum ada gambar dipilih';
            return;
        }

        if (activeIdx >= total) activeIdx = total - 1;
        if (activeIdx < 0) activeIdx = 0;

        var cur = combined[activeIdx];
        mainImg.src = cur.url;
        mainImg.classList.remove('d-none');
        emptyEl.classList.add('d-none');

        summaryEl.textContent = total + ' gambar (' + (total > 1 ? 'Slider Aktif' : 'Gambar Tunggal') + ')';
        if (total > 1) {
            counterBadge.textContent = (activeIdx + 1) + ' / ' + total;
            counterBadge.classList.remove('d-none');
            prevBtn.classList.toggle('d-none', activeIdx <= 0);
            nextBtn.classList.toggle('d-none', activeIdx >= total - 1);
            dotsEl.classList.remove('d-none');
            dotsEl.innerHTML = '';
            for (var d = 0; d < total; d++) {
                (function (dotIdx) {
                    var dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'ws-km-stage-dot' + (dotIdx === activeIdx ? ' is-active' : '');
                    dot.setAttribute('aria-label', 'Slide ' + (dotIdx + 1));
                    dot.addEventListener('click', function () { activeIdx = dotIdx; renderAllSlides(); });
                    dotsEl.appendChild(dot);
                })(d);
            }
        } else {
            counterBadge.classList.add('d-none');
            prevBtn.classList.add('d-none');
            nextBtn.classList.add('d-none');
            dotsEl.classList.add('d-none');
            dotsEl.innerHTML = '';
        }

        stripEl.innerHTML = '';
        combined.forEach(function (item, gIdx) {
            var card = document.createElement('div');
            card.className = 'ws-km-thumb-card' + (gIdx === activeIdx ? ' is-active' : '');
            card.innerHTML =
                '<img src="' + item.url + '" alt="Slide ' + (gIdx + 1) + '">' +
                '<span class="badge position-absolute top-0 start-0 m-1 ' + (item.kind === 'queued' ? 'bg-success' : 'bg-dark') + '" style="font-size:9px;padding:2px 4px;">' + (gIdx + 1) + '</span>' +
                '<div class="ws-km-thumb-bar">' +
                    '<button type="button" data-act="left" title="Geser kiri">&lsaquo;</button>' +
                    '<button type="button" data-act="right" title="Geser kanan">&rsaquo;</button>' +
                    '<button type="button" data-act="del" class="text-danger fw-bold" title="Hapus slide">&times;</button>' +
                '</div>';

            card.addEventListener('click', function (ev) {
                var actBtn = ev.target.closest('button[data-act]');
                if (!actBtn) {
                    activeIdx = gIdx;
                    renderAllSlides();
                    return;
                }
                ev.stopPropagation();
                var act = actBtn.getAttribute('data-act');
                if (item.kind === 'saved') {
                    if (act === 'del') {
                        savedSlides.splice(item.idx, 1);
                    } else if (act === 'left' && item.idx > 0) {
                        var tmpL = savedSlides[item.idx - 1];
                        savedSlides[item.idx - 1] = savedSlides[item.idx];
                        savedSlides[item.idx] = tmpL;
                        activeIdx = item.idx - 1;
                    } else if (act === 'right' && item.idx < savedSlides.length - 1) {
                        var tmpR = savedSlides[item.idx + 1];
                        savedSlides[item.idx + 1] = savedSlides[item.idx];
                        savedSlides[item.idx] = tmpR;
                        activeIdx = item.idx + 1;
                    }
                } else {
                    if (act === 'del') {
                        var rem = queuedFiles.splice(item.idx, 1)[0];
                        if (rem && rem.previewUrl) { try { URL.revokeObjectURL(rem.previewUrl); } catch (e) {} }
                    } else if (act === 'left' && item.idx > 0) {
                        var qTmpL = queuedFiles[item.idx - 1];
                        queuedFiles[item.idx - 1] = queuedFiles[item.idx];
                        queuedFiles[item.idx] = qTmpL;
                        activeIdx = savedSlides.length + item.idx - 1;
                    } else if (act === 'right' && item.idx < queuedFiles.length - 1) {
                        var qTmpR = queuedFiles[item.idx + 1];
                        queuedFiles[item.idx + 1] = queuedFiles[item.idx];
                        queuedFiles[item.idx] = qTmpR;
                        activeIdx = savedSlides.length + item.idx + 1;
                    }
                    syncQueuedFilesToInput();
                }
                renderAllSlides();
            });

            stripEl.appendChild(card);
        });
    }

    function appendFilesFromList(fileList) {
        if (!fileList || fileList.length === 0) return;
        var added = 0;
        Array.prototype.forEach.call(fileList, function (f) {
            if (!f || !/^image\/(jpeg|png|webp|gif)$/i.test(f.type || '')) return;
            queuedFiles.push({ file: f, previewUrl: URL.createObjectURL(f) });
            added++;
        });
        if (added > 0) {
            syncQueuedFilesToInput();
            activeIdx = savedSlides.length + queuedFiles.length - 1;
            renderAllSlides();
        }
    }

    if (prevBtn) prevBtn.addEventListener('click', function () { activeIdx = Math.max(0, activeIdx - 1); renderAllSlides(); });
    if (nextBtn) nextBtn.addEventListener('click', function () { activeIdx++; renderAllSlides(); });

    if (dropzone && slideFileInp) {
        dropzone.addEventListener('click', function () { slideFileInp.click(); });
        dropzone.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); slideFileInp.click(); }
        });
        dropzone.addEventListener('dragover', function (e) { e.preventDefault(); dropzone.classList.add('is-dragover'); });
        dropzone.addEventListener('dragleave', function () { dropzone.classList.remove('is-dragover'); });
        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
            appendFilesFromList(e.dataTransfer ? e.dataTransfer.files : null);
        });
        slideFileInp.addEventListener('change', function () {
            appendFilesFromList(this.files);
        });
    }

    // Pastikan jika submit dengan file baru via DataTransfer, fileInput tetap sinkron
    var formEl = document.getElementById('wsKnwMediaForm');
    if (formEl) {
        formEl.addEventListener('submit', function () {
            syncQueuedFilesToInput();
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
        clearQueuedUrls();

        syncRatioUi(m ? (m.aspect_ratio || '3:4') : '3:4');

        savedSlides = (m && Array.isArray(m.parsed_slides)) ? m.parsed_slides.slice() : [];
        if (savedSlides.length === 0 && m && m.file_id && m.resolved_thumb && !['youtube', 'video_file'].includes(m.type || '')) {
            savedSlides = [{ file_id: Number(m.file_id), url: m.resolved_thumb, title: m.title || 'Slide 1', is_video: false }];
        }
        activeIdx = 0;
        renderAllSlides();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('wsKnwMediaModal')).show();
    };
})();
</script>

<?= $this->endSection() ?>
