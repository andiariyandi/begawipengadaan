<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/event/_nav', ['activeEventTab' => ! empty($event) ? 'edit' : 'create', 'event' => $event ?? null]) ?>

<?php
$isEdit = ! empty($event);
$val    = static fn(string $field, $default = '') => old($field, $event[$field] ?? $default);
$fmtDt  = static function (?string $dt): string {
    if (empty($dt)) {
        return '';
    }
    $ts = strtotime((string) $dt);
    return $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
};
$rundownInit    = ! empty($rundownItems) && is_array($rundownItems) ? $rundownItems : [];
$existingCovers = $existingCovers ?? [];
$currentCoverUrl = '';
if (! empty($event['cover_path'])) {
    $rel = ltrim((string) $event['cover_path'], '/');
    $currentCoverUrl = is_file(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))
        ? base_url($rel)
        : (! empty($event['cover_file_id']) ? site_url('file/' . (int) $event['cover_file_id']) : base_url($rel));
} elseif (! empty($event['cover_file_id'])) {
    $currentCoverUrl = site_url('file/' . (int) $event['cover_file_id']);
}
?>

<form id="wsEventMainForm" action="<?= route_to('workspace.admin.events.save') ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
    <?php endif; ?>
    <input type="hidden" name="rundown_data" id="wsEventRundownDataInput" value="">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= $isEdit ? 'Ubah Event: ' . esc($event['title']) : 'Buat Event PBJ Baru' ?></h1>
            <p class="small text-muted mb-0">Lengkapi profil acara, jadwal pelaksanaan &amp; pendaftaran, kuota, fitur E-Sertifikat, serta susunan acara (rundown).</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($isEdit): ?>
                <a href="<?= route_to('workspace.admin.events.detail', $event['id']) ?>" class="btn btn-sm btn-outline-primary rounded-3">
                    <i class="fas fa-sliders-h me-1"></i>Ke Studio Event
                </a>
            <?php endif; ?>
            <a href="<?= route_to('workspace.admin.events') ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Judul Event / Agenda <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required maxlength="255"
                   value="<?= esc((string) $val('title'), 'attr') ?>"
                   placeholder="Contoh: Bimtek Perpres 46 Tahun 2025 Bagi PPK & Pokja">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Jenis Kegiatan</label>
            <?php $tp = (string) $val('type', 'webinar'); ?>
            <select name="type" class="form-select">
                <option value="webinar" <?= in_array($tp, ['webinar', 'online'], true) ? 'selected' : '' ?>>Webinar</option>
                <option value="workshop" <?= $tp === 'workshop' ? 'selected' : '' ?>>Workshop</option>
                <option value="seminar" <?= $tp === 'seminar' ? 'selected' : '' ?>>Seminar</option>
                <option value="bimtek" <?= $tp === 'bimtek' ? 'selected' : '' ?>>Bimbingan Teknis (Bimtek)</option>
                <option value="sosialisasi" <?= $tp === 'sosialisasi' ? 'selected' : '' ?>>Sosialisasi</option>
                <option value="pelatihan" <?= $tp === 'pelatihan' ? 'selected' : '' ?>>Pelatihan</option>
                <option value="rakor" <?= $tp === 'rakor' ? 'selected' : '' ?>>Rapat Koordinasi (Rakor)</option>
                <option value="klinik" <?= $tp === 'klinik' ? 'selected' : '' ?>>Klinik Pengadaan</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Mode Pelaksanaan</label>
            <?php $md = (string) $val('mode', 'online'); ?>
            <select name="mode" class="form-select">
                <option value="online" <?= in_array($md, ['online', 'open'], true) ? 'selected' : '' ?>>Online (Daring)</option>
                <option value="offline" <?= $md === 'offline' ? 'selected' : '' ?>>Offline (Tatap Muka)</option>
                <option value="hybrid" <?= $md === 'hybrid' ? 'selected' : '' ?>>Hybrid (Daring &amp; Luring)</option>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Status Acara</label>
            <?php $st = (string) $val('status', 'open_registration'); ?>
            <select name="status" class="form-select" id="wsEvStatusSelect">
                <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="coming_soon" <?= $st === 'coming_soon' ? 'selected' : '' ?>>Coming Soon (Segera Hadir)</option>
                <option value="open_registration" <?= in_array($st, ['open_registration', 'published'], true) ? 'selected' : '' ?>>Pendaftaran Dibuka</option>
                <option value="full" <?= $st === 'full' ? 'selected' : '' ?>>Kuota Penuh</option>
                <option value="finished" <?= $st === 'finished' ? 'selected' : '' ?>>Selesai</option>
                <option value="cancelled" <?= $st === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Visibilitas Akses</label>
            <?php $vis = (string) $val('visibility', 'public'); ?>
            <select name="visibility" class="form-select">
                <option value="public" <?= $vis === 'public' ? 'selected' : '' ?>>Publik (Terbuka)</option>
                <option value="internal" <?= $vis === 'internal' ? 'selected' : '' ?>>Internal ASN / OPD</option>
                <option value="restricted" <?= $vis === 'restricted' ? 'selected' : '' ?>>Terbatas (Undangan)</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold">Kuota Peserta</label>
            <?php $capVal = old('capacity', $isEdit ? ($event['capacity'] ?? '') : (string) ($defaultCapacity ?? 100)); ?>
            <input type="number" name="capacity" id="wsEvCapacityInp" min="0" inputmode="numeric" class="form-control ws-ev-touch-input"
                   value="<?= esc((string) $capVal, 'attr') ?>" placeholder="Tanpa batas">
            <small class="text-muted d-block mt-1" style="font-size: 11px;">Kosongkan atau isi 0 untuk Tanpa Batas.</small>
            <?php if ($isEdit && ($activeRegistrantsCount ?? 0) > 0): ?>
                <div class="form-text small text-muted">
                    Terisi <strong><?= (int) $activeRegistrantsCount ?></strong> peserta aktif.
                </div>
                <div id="wsEvCapWarn" class="text-danger small fw-semibold d-none mt-1">
                    <i class="fas fa-exclamation-triangle me-1"></i>Kuota di bawah peserta aktif terisi (<?= (int) $activeRegistrantsCount ?>)!
                </div>
            <?php endif; ?>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold">Beban Jam (JP)</label>
            <input type="number" name="jp" min="1" max="120" inputmode="numeric" class="form-control ws-ev-touch-input"
                   value="<?= esc((string) old('jp', $assessmentConfig['jp'] ?? 4), 'attr') ?>">
        </div>
        <div class="col-12 col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2" title="Event unggulan diprioritaskan pada urutan awal galeri event publik">
                <input class="form-check-input" type="checkbox" id="evFeatured" name="is_featured" value="1"
                       <?= ! empty($val('is_featured', 0)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="evFeatured"><i class="fas fa-star text-warning me-1"></i>Event Unggulan</label>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label small fw-semibold">Waktu Mulai Event <span class="text-danger">*</span></label>
            <input type="datetime-local" name="start_at" class="form-control ws-ev-touch-input" required
                   value="<?= esc(old('start_at', $fmtDt($event['start_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label small fw-semibold">Waktu Selesai Event <span class="text-danger">*</span></label>
            <input type="datetime-local" name="end_at" id="wsEvEndAtInp" class="form-control ws-ev-touch-input" required
                   value="<?= esc(old('end_at', $fmtDt($event['end_at'] ?? null)), 'attr') ?>">
            <div id="wsEvTimeWarn" class="text-danger small fw-semibold d-none mt-1">
                <i class="fas fa-exclamation-circle me-1"></i>Waktu selesai harus setelah waktu mulai!
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label small fw-semibold">Buka Pendaftaran</label>
            <input type="datetime-local" name="registration_open_at" id="wsEvRegOpenInp" class="form-control ws-ev-touch-input"
                   value="<?= esc(old('registration_open_at', $fmtDt($event['registration_open_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label small fw-semibold">Tutup Pendaftaran</label>
            <input type="datetime-local" name="registration_close_at" id="wsEvRegCloseInp" class="form-control ws-ev-touch-input"
                   value="<?= esc(old('registration_close_at', $fmtDt($event['registration_close_at'] ?? null)), 'attr') ?>">
            <small class="text-muted d-block mt-1" style="font-size: 11px;">Boleh melewati selesai acara untuk daftar &amp; presensi susulan.</small>
            <div id="wsEvRegTimeWarn" class="text-danger small fw-semibold d-none mt-1">
                <i class="fas fa-exclamation-circle me-1"></i>Tutup pendaftaran tidak boleh lebih awal dari buka pendaftaran!
            </div>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Lokasi Pelaksanaan (Jika Offline / Hybrid)</label>
            <input type="text" name="location" class="form-control"
                   value="<?= esc((string) $val('location'), 'attr') ?>"
                   placeholder="Ruang Rapat Utama Biro PBJ / Ballroom Hotel...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Platform Ruang Meeting</label>
            <?php
            $mpSel = (string) old('meeting_platform', $assessmentConfig['meeting_platform'] ?? 'auto');
            $mpCustom = (string) old('meeting_platform_label', $assessmentConfig['meeting_platform_label'] ?? '');
            ?>
            <select name="meeting_platform" id="wsEvPlatformSelect" class="form-select">
                <option value="auto" <?= $mpSel === 'auto' ? 'selected' : '' ?>>Deteksi Otomatis dari Tautan</option>
                <option value="zoom" <?= $mpSel === 'zoom' ? 'selected' : '' ?>>Zoom Meeting</option>
                <option value="gmeet" <?= $mpSel === 'gmeet' ? 'selected' : '' ?>>Google Meet</option>
                <option value="msteams" <?= $mpSel === 'msteams' ? 'selected' : '' ?>>Microsoft Teams</option>
                <option value="youtube" <?= $mpSel === 'youtube' ? 'selected' : '' ?>>YouTube Live</option>
                <option value="other" <?= $mpSel === 'other' ? 'selected' : '' ?>>Platform Kustom Lainnya</option>
            </select>
            <input type="text" name="meeting_platform_label" id="wsEvPlatformLabelWrap"
                   class="form-control form-control-sm mt-1 <?= $mpSel === 'other' ? '' : 'd-none' ?>"
                   value="<?= esc($mpCustom, 'attr') ?>" placeholder="Misal: Webex / Jitsi Meet">
        </div>
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Tautan Meeting Online</label>
            <input type="url" name="meeting_url" class="form-control"
                   value="<?= esc((string) $val('meeting_url'), 'attr') ?>"
                   placeholder="https://zoom.us/j/... atau https://meet.google.com/...">
        </div>

        <div class="col-12">
            <div class="d-flex flex-wrap gap-4 align-items-center mb-1">
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" id="evWaitlist" name="waitlist_enabled" value="1"
                           <?= ! empty($val('waitlist_enabled', $defaultWaitlist ?? 1)) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="evWaitlist">Aktifkan Antrean Waitlist</label>
                </div>
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" id="evCert" name="certificate_enabled" value="1"
                           <?= ! empty($val('certificate_enabled', 1)) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="evCert">E-Sertifikat Otomatis</label>
                </div>
                <span class="small text-muted">
                    <i class="fas fa-info-circle text-primary me-1"></i>Opsi <strong>Event Unggulan</strong> hanya berpengaruh untuk memprioritaskan posisi event pada urutan awal galeri publik.
                </span>
            </div>
        </div>

        <div class="col-12">
            <div class="p-3 rounded-3 border bg-light">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <label class="form-label small fw-semibold mb-0">
                        <i class="fas fa-image text-primary me-1"></i>Poster / Sampul Event (Opsional, JPG/PNG/WEBP Maks 5MB)
                    </label>
                    <?php if ($currentCoverUrl !== ''): ?>
                        <div class="form-check m-0">
                            <input class="form-check-input" type="checkbox" id="evRemoveCover" name="remove_cover" value="1">
                            <label class="form-check-label small text-danger fw-semibold" for="evRemoveCover">Hapus sampul saat ini</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="row g-3 align-items-center">
                    <div class="col-md-3">
                        <div class="border rounded-3 bg-white overflow-hidden d-flex align-items-center justify-content-center" style="height: 112px;">
                            <img id="wsEvCoverPreviewImg"
                                 src="<?= $currentCoverUrl !== '' ? esc($currentCoverUrl) : esc(base_url('assets/main/images/event/event-details-top-img-1.jpg')) ?>"
                                 alt="Pratinjau Poster" class="w-100 h-100 object-fit-cover <?= $currentCoverUrl === '' ? 'opacity-50' : '' ?>">
                        </div>
                    </div>
                    <div class="col-md-9">
                        <?php $oldExistingCoverPath = trim((string) old('existing_cover_path', '')); ?>
                        <input type="file" name="cover_image" id="wsEvCoverFile" class="form-control form-control-sm mb-2" accept="image/png,image/jpeg,image/webp">
                        <input type="hidden" name="existing_cover_path" id="wsEvExistingCoverPath" value="<?= esc($oldExistingCoverPath, 'attr') ?>">
                        <?php if ($existingCovers !== []): ?>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                <span class="small text-muted">Atau pilih dari arsip poster server:</span>
                                <button type="button" id="wsEvClearCoverPick" class="btn btn-xs btn-link text-danger text-decoration-none p-0 <?= $oldExistingCoverPath !== '' ? '' : 'd-none' ?>">
                                    <i class="fas fa-times me-1"></i>Batalkan Pilihan Arsip
                                </button>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($existingCovers as $ec):
                                    $isSelEc = ($oldExistingCoverPath !== '' && $oldExistingCoverPath === (string) $ec['rel_path']);
                                ?>
                                    <button type="button"
                                            class="btn p-0 border rounded-2 overflow-hidden ws-ev-cover-pick <?= $isSelEc ? 'border-primary border-2' : '' ?>"
                                            data-rel="<?= esc($ec['rel_path'], 'attr') ?>"
                                            data-url="<?= esc($ec['url'], 'attr') ?>"
                                            title="Gunakan <?= esc($ec['filename'], 'attr') ?>"
                                            style="width: 72px; height: 48px;">
                                        <img src="<?= esc($ec['url']) ?>" alt="<?= esc($ec['filename']) ?>" class="w-100 h-100 object-fit-cover">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12" id="wsEvCancelWrap" style="<?= $st === 'cancelled' ? '' : 'display:none;' ?>">
            <label class="form-label small fw-semibold text-danger">Alasan Pembatalan Event</label>
            <input type="text" name="cancellation_reason" class="form-control border-danger"
                   value="<?= esc((string) $val('cancellation_reason'), 'attr') ?>" placeholder="Jelaskan alasan pembatalan jadwal...">
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Ringkasan Acara (Summary)</label>
            <textarea name="summary" rows="2" class="form-control" placeholder="Ringkasan singkat yang tampil di kartu portal Event PBJ..."><?= esc((string) $val('summary')) ?></textarea>
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Deskripsi &amp; Informasi Teknis Lengkap</label>
            <textarea name="description" rows="4" class="form-control" placeholder="Agenda, narasumber, dan ketentuan peserta..."><?= esc((string) $val('description')) ?></textarea>
        </div>

        <div class="col-12 mt-3">
            <div class="p-3 rounded-3 border bg-light">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div>
                        <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-clock me-2 text-primary"></i>Susunan Acara / Rundown (Fleksibel)</h2>
                        <div class="small text-muted">Template awal: <strong>15 menit sebelum mulai</strong> (agenda dibuka/registrasi), inti agenda di tengah, &amp; <strong>15 menit terakhir</strong> (penutup &amp; presensi).</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-success rounded-3" onclick="wsApplyFormRundownTemplate()">
                            <i class="fas fa-magic me-1"></i>Template 15m Awal &amp; Akhir
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3" onclick="wsAddFormRundownRow()">
                            <i class="fas fa-plus me-1"></i>Tambah Sesi Rundown
                        </button>
                    </div>
                </div>
                <div id="wsFormRundownList" class="d-flex flex-column gap-2"></div>
            </div>
        </div>
    </div>

    <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-end gap-2">
        <a href="<?= route_to('workspace.admin.events') ?>" class="btn btn-light border rounded-3 px-4" style="min-height: 44px; display: inline-flex; align-items: center;">Batal</a>
        <button type="submit" id="wsEvFormPrimarySubmit" class="btn btn-primary rounded-3 px-4 fw-semibold" style="min-height: 44px;"
                data-confirm="Simpan konfigurasi Event PBJ ini?" data-title="Simpan Event" data-type="info" data-btn-text="Ya, Simpan">
            <i class="fas fa-save me-1"></i>Simpan &amp; Kelola Studio Event
        </button>
    </div>
</form>

<!-- Mobile Sticky Save Dock (< 992px) -->
<div class="ws-mob-sticky-bar d-lg-none" id="wsEvFormStickySaveBar">
    <div class="d-flex align-items-center justify-content-between gap-2">
        <a href="<?= route_to('workspace.admin.events') ?>" class="btn btn-light border rounded-pill px-3 fw-semibold" style="min-height: 44px; display: inline-flex; align-items: center;">Batal</a>
        <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold flex-grow-1" style="min-height: 44px;" onclick="document.getElementById('wsEvFormPrimarySubmit')?.click();">
            <i class="fas fa-save me-1"></i>Simpan Event
        </button>
    </div>
</div>

<script>
(function () {
    var statusSel = document.getElementById('wsEvStatusSelect');
    var cancelWrap = document.getElementById('wsEvCancelWrap');
    if (statusSel && cancelWrap) {
        statusSel.addEventListener('change', function () {
            cancelWrap.style.display = statusSel.value === 'cancelled' ? '' : 'none';
        });
    }

    var platformSel = document.getElementById('wsEvPlatformSelect');
    var platformCustomInp = document.getElementById('wsEvPlatformLabelWrap');
    if (platformSel && platformCustomInp) {
        platformSel.addEventListener('change', function () {
            platformCustomInp.classList.toggle('d-none', platformSel.value !== 'other');
        });
    }

    var capInp = document.getElementById('wsEvCapacityInp');
    var capWarn = document.getElementById('wsEvCapWarn');
    var activeRegCnt = <?= (int) ($activeRegistrantsCount ?? 0) ?>;
    if (capInp && capWarn && activeRegCnt > 0) {
        function checkCap() {
            var v = parseInt(capInp.value || '0', 10);
            capWarn.classList.toggle('d-none', !(v > 0 && v < activeRegCnt));
        }
        capInp.addEventListener('input', checkCap);
        checkCap();
    }

    var startAtInp = document.querySelector('input[name="start_at"]');
    var endAtInp = document.getElementById('wsEvEndAtInp');
    var timeWarn = document.getElementById('wsEvTimeWarn');
    function checkTimeRange() {
        if (!startAtInp || !endAtInp || !timeWarn) return true;
        var sD = startAtInp.value ? new Date(startAtInp.value) : null;
        var eD = endAtInp.value ? new Date(endAtInp.value) : null;
        var invalid = !!(sD && eD && !isNaN(sD.getTime()) && !isNaN(eD.getTime()) && eD.getTime() < sD.getTime());
        timeWarn.classList.toggle('d-none', !invalid);
        if (endAtInp.setCustomValidity) {
            endAtInp.setCustomValidity(invalid ? 'Waktu selesai acara tidak boleh lebih awal dari waktu mulai.' : '');
        }
        return !invalid;
    }
    if (startAtInp && endAtInp) {
        startAtInp.addEventListener('change', checkTimeRange);
        endAtInp.addEventListener('change', checkTimeRange);
        checkTimeRange();
    }

    var regOpenInp = document.getElementById('wsEvRegOpenInp');
    var regCloseInp = document.getElementById('wsEvRegCloseInp');
    var regTimeWarn = document.getElementById('wsEvRegTimeWarn');
    function checkRegWindowRange() {
        if (!regOpenInp || !regCloseInp || !regTimeWarn) return true;
        var oD = regOpenInp.value ? new Date(regOpenInp.value) : null;
        var cD = regCloseInp.value ? new Date(regCloseInp.value) : null;
        var invalid = !!(oD && cD && !isNaN(oD.getTime()) && !isNaN(cD.getTime()) && cD.getTime() < oD.getTime());
        regTimeWarn.classList.toggle('d-none', !invalid);
        if (regCloseInp.setCustomValidity) {
            regCloseInp.setCustomValidity(invalid ? 'Tanggal penutupan pendaftaran tidak boleh lebih awal dari tanggal pembukaan.' : '');
        }
        return !invalid;
    }
    if (regOpenInp && regCloseInp) {
        regOpenInp.addEventListener('change', checkRegWindowRange);
        regCloseInp.addEventListener('change', checkRegWindowRange);
        checkRegWindowRange();
    }

    if (document.getElementById('wsEvFormStickySaveBar')) {
        document.body.classList.add('has-ws-sticky-dock');
    }

    var rundownBox = document.getElementById('wsFormRundownList');
    var initRows = <?= json_encode($rundownInit, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var rundownModified = false;

    function syncFormRundownHidden() {
        var inp = document.getElementById('wsEventRundownDataInput');
        if (!inp) return;
        var out = [];
        document.querySelectorAll('#wsFormRundownList .ws-rd-row').forEach(function (r) {
            var title = (r.querySelector('.rd-title')?.value || '').trim();
            if (!title) return;
            out.push({
                start_time: (r.querySelector('.rd-start')?.value || '').trim(),
                end_time: (r.querySelector('.rd-end')?.value || '').trim(),
                title: title,
                speaker: (r.querySelector('.rd-speaker')?.value || '').trim(),
                description: (r.querySelector('.rd-desc')?.value || '').trim()
            });
        });
        var isEditMode = <?= $isEdit ? 'true' : 'false' ?>;
        inp.value = out.length ? JSON.stringify(out) : ((isEditMode && rundownModified) ? '[]' : (rundownModified ? '[]' : ''));
    }

    function createRow(item) {
        item = item || {};
        var row = document.createElement('div');
        row.className = 'row g-2 align-items-center ws-rd-row p-2 bg-white rounded-3 border';
        row.innerHTML =
            '<div class="col-6 col-md-2"><input type="text" inputmode="numeric" class="form-control form-control-sm rd-start font-monospace ws-ev-touch-input" maxlength="5" placeholder="09:45" value="' + (item.start_time || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-6 col-md-2"><input type="text" inputmode="numeric" class="form-control form-control-sm rd-end font-monospace ws-ev-touch-input" maxlength="5" placeholder="10:00" value="' + (item.end_time || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-12 col-md-3"><input type="text" class="form-control form-control-sm rd-title ws-ev-touch-input" placeholder="Judul Sesi / Materi" value="' + (item.title || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-12 col-md-3"><input type="text" class="form-control form-control-sm rd-speaker ws-ev-touch-input" placeholder="Narasumber / Pemandu" value="' + (item.speaker || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-12 col-md-2 d-flex justify-content-end gap-1">' +
            '  <button type="button" class="btn btn-xs btn-outline-secondary rounded-2 ws-rd-up" title="Geser Naik"><i class="fas fa-arrow-up"></i></button>' +
            '  <button type="button" class="btn btn-xs btn-outline-secondary rounded-2 ws-rd-dn" title="Geser Turun"><i class="fas fa-arrow-down"></i></button>' +
            '  <button type="button" class="btn btn-xs btn-outline-primary rounded-2 ws-rd-ins" title="Sisipkan di Bawah"><i class="fas fa-plus"></i></button>' +
            '  <button type="button" class="btn btn-xs btn-outline-danger rounded-2 ws-rd-del-btn" title="Hapus Baris"><i class="fas fa-times"></i></button>' +
            '</div>' +
            '<div class="col-12"><input type="text" class="form-control form-control-sm rd-desc ws-ev-touch-input" placeholder="Catatan sesi (opsional)" value="' + (item.description || '').replace(/"/g, '&quot;') + '"></div>';
        row.querySelector('.ws-rd-del-btn')?.addEventListener('click', function () {
            rundownModified = true;
            row.remove();
            syncFormRundownHidden();
        });
        row.querySelector('.ws-rd-up')?.addEventListener('click', function () {
            if (row.previousElementSibling) {
                rundownBox.insertBefore(row, row.previousElementSibling);
                rundownModified = true;
                syncFormRundownHidden();
            }
        });
        row.querySelector('.ws-rd-dn')?.addEventListener('click', function () {
            if (row.nextElementSibling) {
                rundownBox.insertBefore(row.nextElementSibling, row);
                rundownModified = true;
                syncFormRundownHidden();
            }
        });
        row.querySelector('.ws-rd-ins')?.addEventListener('click', function () {
            var newR = createRow({ start_time: row.querySelector('.rd-end')?.value || '', end_time: '', title: '', speaker: '', description: '' });
            row.after(newR);
            rundownModified = true;
            syncFormRundownHidden();
        });
        row.addEventListener('input', function () {
            rundownModified = true;
            syncFormRundownHidden();
        });
        return row;
    }

    function fmtHm(d) {
        return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    }

    function parseLocalDt(str) {
        if (!str) return null;
        var m = String(str).trim().match(/^(\d{4})-(\d{2})-(\d{2})[T\s](\d{2}):(\d{2})/);
        if (!m) {
            var dFallback = new Date(str);
            return isNaN(dFallback.getTime()) ? null : dFallback;
        }
        return new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1, parseInt(m[3], 10), parseInt(m[4], 10), parseInt(m[5], 10), 0);
    }

    window.wsApplyFormRundownTemplate = function () {
        if (!rundownBox) return;
        var sVal = document.querySelector('input[name="start_at"]')?.value || '';
        var eVal = document.querySelector('input[name="end_at"]')?.value || '';
        var sDate = parseLocalDt(sVal) || new Date();
        var eDate = parseLocalDt(eVal) || new Date(sDate.getTime() + 7200000);
        if (eDate.getTime() <= sDate.getTime()) eDate = new Date(sDate.getTime() + 7200000);

        var preDate = new Date(sDate.getTime() - 15 * 60000);
        var diffMs = eDate.getTime() - sDate.getTime();
        var closeDate = diffMs >= 30 * 60000 ? new Date(eDate.getTime() - 15 * 60000) : new Date(sDate.getTime() + Math.floor(diffMs * 0.75));
        var bodyMs = closeDate.getTime() - sDate.getTime();

        var tpl = [
            { start_time: fmtHm(preDate), end_time: fmtHm(sDate), title: 'Pembukaan Ruang, Registrasi & Persiapan Peserta', speaker: 'Panitia Biro PBJ Setda Lampung', description: 'Peserta masuk ruangan lebih awal, registrasi ulang & uji teknis.' }
        ];
        if (bodyMs >= 60 * 60000) {
            var midDate = new Date(sDate.getTime() + Math.floor(bodyMs / 2));
            tpl.push({ start_time: fmtHm(sDate), end_time: fmtHm(midDate), title: 'Pemaparan Materi Pokok & Agenda Utama', speaker: 'Narasumber & Tim Fasilitator Ahli PBJ', description: 'Pemaparan materi utama sesuai topik kegiatan.' });
            tpl.push({ start_time: fmtHm(midDate), end_time: fmtHm(closeDate), title: 'Sesi Tanya Jawab, Diskusi & Pembahasan Teknis', speaker: 'Moderator & Seluruh Peserta', description: 'Konsultasi interaktif dan pendalaman materi bersama narasumber.' });
        } else {
            tpl.push({ start_time: fmtHm(sDate), end_time: fmtHm(closeDate), title: 'Pemaparan Materi Pokok & Diskusi Interaktif', speaker: 'Narasumber & Moderator PBJ', description: 'Pemaparan materi pokok serta sesi tanya jawab interaktif.' });
        }
        tpl.push({ start_time: fmtHm(closeDate), end_time: fmtHm(eDate), title: 'Penutupan & Pengisian Presensi Evaluasi', speaker: 'Moderator & Panitia Penyelenggara', description: 'Kesimpulan kegiatan, pengisian presensi dan penutupan resmi.' });

        rundownBox.innerHTML = '';
        tpl.forEach(function (it) { rundownBox.appendChild(createRow(it)); });
        rundownModified = true;
        syncFormRundownHidden();
    };

    window.wsAddFormRundownRow = function (item, markDirty) {
        if (!rundownBox) return;
        if (markDirty !== false) rundownModified = true;
        rundownBox.appendChild(createRow(item));
        syncFormRundownHidden();
    };

    if (Array.isArray(initRows) && initRows.length) {
        initRows.forEach(function (it) { wsAddFormRundownRow(it, false); });
    }
    syncFormRundownHidden();

    var coverFileInp = document.getElementById('wsEvCoverFile');
    var existingCoverInp = document.getElementById('wsEvExistingCoverPath');
    var coverPreviewImg = document.getElementById('wsEvCoverPreviewImg');
    var removeCoverChk = document.getElementById('evRemoveCover');
    var clearCoverPickBtn = document.getElementById('wsEvClearCoverPick');
    var initialCoverPreviewSrc = coverPreviewImg ? coverPreviewImg.src : '';
    var initialCoverOpacity = coverPreviewImg ? coverPreviewImg.classList.contains('opacity-50') : false;

    if (existingCoverInp && existingCoverInp.value) {
        var preBtn = Array.from(document.querySelectorAll('.ws-ev-cover-pick')).find(function (b) { return b.dataset.rel === existingCoverInp.value; });
        if (preBtn && coverPreviewImg && preBtn.dataset.url) {
            coverPreviewImg.src = preBtn.dataset.url;
            coverPreviewImg.classList.remove('opacity-50');
        }
    }

    if (coverFileInp) {
        coverFileInp.addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file) return;
            if (existingCoverInp) existingCoverInp.value = '';
            if (removeCoverChk) removeCoverChk.checked = false;
            if (clearCoverPickBtn) clearCoverPickBtn.classList.add('d-none');
            document.querySelectorAll('.ws-ev-cover-pick').forEach(function (b) { b.classList.remove('border-primary', 'border-2'); });
            var reader = new FileReader();
            reader.onload = function (ev) {
                if (coverPreviewImg && ev.target?.result) {
                    coverPreviewImg.src = ev.target.result;
                    coverPreviewImg.classList.remove('opacity-50');
                }
            };
            reader.readAsDataURL(file);
        });
    }

    document.querySelectorAll('.ws-ev-cover-pick').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.ws-ev-cover-pick').forEach(function (b) { b.classList.remove('border-primary', 'border-2'); });
            btn.classList.add('border-primary', 'border-2');
            if (existingCoverInp) existingCoverInp.value = btn.dataset.rel || '';
            if (coverFileInp) coverFileInp.value = '';
            if (removeCoverChk) removeCoverChk.checked = false;
            if (clearCoverPickBtn) clearCoverPickBtn.classList.remove('d-none');
            if (coverPreviewImg && btn.dataset.url) {
                coverPreviewImg.src = btn.dataset.url;
                coverPreviewImg.classList.remove('opacity-50');
            }
        });
    });

    if (clearCoverPickBtn) {
        clearCoverPickBtn.addEventListener('click', function () {
            if (existingCoverInp) existingCoverInp.value = '';
            document.querySelectorAll('.ws-ev-cover-pick').forEach(function (b) { b.classList.remove('border-primary', 'border-2'); });
            clearCoverPickBtn.classList.add('d-none');
            if (coverPreviewImg && initialCoverPreviewSrc) {
                coverPreviewImg.src = initialCoverPreviewSrc;
                coverPreviewImg.classList.toggle('opacity-50', initialCoverOpacity);
            }
        });
    }

    var form = document.getElementById('wsEventMainForm');
    if (form) {
        form.addEventListener('submit', syncFormRundownHidden);
    }
})();
</script>

<?= $this->endSection() ?>
