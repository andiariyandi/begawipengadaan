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
$rundownInit = ! empty($rundownItems) && is_array($rundownItems) ? $rundownItems : [];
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
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Kuota Peserta</label>
            <input type="number" name="capacity" min="0" class="form-control"
                   value="<?= esc((string) $val('capacity', '200'), 'attr') ?>" placeholder="Tanpa batas">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Beban Jam (JP)</label>
            <input type="number" name="jp" min="1" max="120" class="form-control"
                   value="<?= esc((string) old('jp', $assessmentConfig['jp'] ?? 4), 'attr') ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="evFeatured" name="is_featured" value="1"
                       <?= ! empty($val('is_featured', 0)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="evFeatured"><i class="fas fa-star text-warning me-1"></i>Unggulan #1</label>
            </div>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Waktu Mulai Event <span class="text-danger">*</span></label>
            <input type="datetime-local" name="start_at" class="form-control" required
                   value="<?= esc(old('start_at', $fmtDt($event['start_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Waktu Selesai Event <span class="text-danger">*</span></label>
            <input type="datetime-local" name="end_at" class="form-control" required
                   value="<?= esc(old('end_at', $fmtDt($event['end_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Buka Pendaftaran</label>
            <input type="datetime-local" name="registration_open_at" class="form-control"
                   value="<?= esc(old('registration_open_at', $fmtDt($event['registration_open_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tutup Pendaftaran (&le; Selesai Acara)</label>
            <input type="datetime-local" name="registration_close_at" class="form-control"
                   value="<?= esc(old('registration_close_at', $fmtDt($event['registration_close_at'] ?? null)), 'attr') ?>">
        </div>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">Lokasi Pelaksanaan (Jika Offline / Hybrid)</label>
            <input type="text" name="location" class="form-control"
                   value="<?= esc((string) $val('location'), 'attr') ?>"
                   placeholder="Ruang Rapat Utama Biro PBJ / Ballroom Hotel...">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Tautan Meeting Online (Zoom / Teams / YouTube Live)</label>
            <input type="url" name="meeting_url" class="form-control"
                   value="<?= esc((string) $val('meeting_url'), 'attr') ?>"
                   placeholder="https://zoom.us/j/...">
        </div>

        <div class="col-md-4 d-flex gap-4 align-items-center">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="evWaitlist" name="waitlist_enabled" value="1"
                       <?= ! empty($val('waitlist_enabled', 1)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="evWaitlist">Aktifkan Antrean Waitlist</label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="evCert" name="certificate_enabled" value="1"
                       <?= ! empty($val('certificate_enabled', 1)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="evCert">E-Sertifikat Otomatis</label>
            </div>
        </div>
        <div class="col-md-8">
            <label class="form-label small fw-semibold">Unggah Poster / Cover Event (Opsional, JPG/PNG/WEBP)</label>
            <input type="file" name="cover_image" class="form-control" accept="image/png,image/jpeg,image/webp">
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
                    <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-clock me-2 text-primary"></i>Susunan Acara / Rundown (Opsional)</h2>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3" onclick="wsAddFormRundownRow()">
                        <i class="fas fa-plus me-1"></i>Tambah Sesi Rundown
                    </button>
                </div>
                <div id="wsFormRundownList" class="d-flex flex-column gap-2"></div>
            </div>
        </div>
    </div>

    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= route_to('workspace.admin.events') ?>" class="btn btn-light border rounded-3 px-4">Batal</a>
        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"
                data-confirm="Simpan konfigurasi Event PBJ ini?" data-title="Simpan Event" data-type="info" data-btn-text="Ya, Simpan">
            <i class="fas fa-save me-1"></i>Simpan &amp; Kelola Studio Event
        </button>
    </div>
</form>

<script>
(function () {
    var statusSel = document.getElementById('wsEvStatusSelect');
    var cancelWrap = document.getElementById('wsEvCancelWrap');
    if (statusSel && cancelWrap) {
        statusSel.addEventListener('change', function () {
            cancelWrap.style.display = statusSel.value === 'cancelled' ? '' : 'none';
        });
    }

    var rundownBox = document.getElementById('wsFormRundownList');
    var initRows = <?= json_encode($rundownInit, JSON_UNESCAPED_UNICODE) ?>;

    function createRow(item) {
        item = item || {};
        var row = document.createElement('div');
        row.className = 'row g-2 align-items-center ws-rd-row p-2 bg-white rounded-3 border';
        row.innerHTML =
            '<div class="col-md-2"><input type="text" class="form-control form-control-sm rd-start" placeholder="08:30" value="' + (item.start_time || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-md-2"><input type="text" class="form-control form-control-sm rd-end" placeholder="10:00" value="' + (item.end_time || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-md-4"><input type="text" class="form-control form-control-sm rd-title" placeholder="Judul Sesi / Materi" value="' + (item.title || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-md-3"><input type="text" class="form-control form-control-sm rd-speaker" placeholder="Narasumber / Pemandu" value="' + (item.speaker || '').replace(/"/g, '&quot;') + '"></div>' +
            '<div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger rounded-2" onclick="this.closest(\'.ws-rd-row\').remove()"><i class="fas fa-times"></i></button></div>' +
            '<div class="col-12"><input type="text" class="form-control form-control-sm rd-desc" placeholder="Catatan sesi (opsional)" value="' + (item.description || '').replace(/"/g, '&quot;') + '"></div>';
        return row;
    }

    window.wsAddFormRundownRow = function (item) {
        if (!rundownBox) return;
        rundownBox.appendChild(createRow(item));
    };

    if (Array.isArray(initRows) && initRows.length) {
        initRows.forEach(function (it) { wsAddFormRundownRow(it); });
    }

    var form = document.getElementById('wsEventMainForm');
    if (form) {
        form.addEventListener('submit', function () {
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
            document.getElementById('wsEventRundownDataInput').value = out.length ? JSON.stringify(out) : '';
        });
    }
})();
</script>

<?= $this->endSection() ?>
