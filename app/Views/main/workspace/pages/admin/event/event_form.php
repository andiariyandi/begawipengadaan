<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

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
$oldRundownRaw = old('rundown_data');
if (is_string($oldRundownRaw) && trim($oldRundownRaw) !== '') {
    $oldRundownDec = json_decode($oldRundownRaw, true);
    if (is_array($oldRundownDec)) {
        $rundownInit = $oldRundownDec;
    }
}
$existingCovers = $existingCovers ?? [];
$curCategory    = strtolower(trim((string) old('event_category', $event['event_category'] ?? ($selectedCategory ?? 'event'))));
if (! in_array($curCategory, ['event', 'rapat'], true)) {
    $curCategory = 'event';
}
$curMeetingAccess = strtolower(trim((string) old('meeting_access_type', $event['meeting_access_type'] ?? 'open')));
if (! in_array($curMeetingAccess, ['open', 'closed'], true)) {
    $curMeetingAccess = 'open';
}
$allowExtGuestDefault = \App\Services\Communication\MeetingService::allowsExternalGuestSelfCheckIn(
    ['event_category' => 'rapat', 'meeting_access_type' => $curMeetingAccess],
    $assessmentConfig ?? []
);
$curAllowExtGuest = old('allow_external_guest') !== null
    ? (old('allow_external_guest') === '1')
    : $allowExtGuestDefault;
?>
<?= view('main/workspace/pages/admin/event/_nav', ['activeEventTab' => $isEdit ? 'edit' : ($curCategory === 'rapat' ? 'create_rapat' : 'create'), 'event' => $event ?? null]) ?>
<?php
$meetingTypesList = $meetingTypes ?? \App\Services\Communication\MeetingService::meetingTypes();
$eventTypesList   = [
    'webinar'     => 'Webinar',
    'workshop'    => 'Workshop',
    'seminar'     => 'Seminar',
    'bimtek'      => 'Bimbingan Teknis (Bimtek)',
    'sosialisasi' => 'Sosialisasi',
    'pelatihan'   => 'Pelatihan',
    'rakor'       => 'Rapat Koordinasi (Rakor)',
    'klinik'      => 'Klinik Pengadaan',
];
$invitedUserIdsSet = [];
$invitedOpdIdsSet  = [];
$oldInvUsers = old('invite_user_ids');
$oldInvOpds  = old('invite_opd_ids');
if (is_array($oldInvUsers) || is_array($oldInvOpds)) {
    foreach ((array) $oldInvUsers as $ouId) {
        if ((int) $ouId > 0) {
            $invitedUserIdsSet[(int) $ouId] = true;
        }
    }
    foreach ((array) $oldInvOpds as $ooId) {
        if ((int) $ooId > 0) {
            $invitedOpdIdsSet[(int) $ooId] = true;
        }
    }
} else {
    foreach (($meetingInvitations ?? []) as $mInv) {
        if (($mInv['target_type'] ?? '') === 'user' && ! empty($mInv['user_id'])) {
            $invitedUserIdsSet[(int) $mInv['user_id']] = true;
        } elseif (($mInv['target_type'] ?? '') === 'opd' && ! empty($mInv['organization_unit_id'])) {
            $invitedOpdIdsSet[(int) $mInv['organization_unit_id']] = true;
        }
    }
}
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
    <input type="hidden" name="sync_meeting_invitations" id="wsSyncMeetingInvFlag" value="<?= $curCategory === 'rapat' ? '1' : '0' ?>">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0" id="wsFormHeadingTitle">
                <?= $isEdit ? (($curCategory === 'rapat' ? 'Ubah Rapat Kedinasan: ' : 'Ubah Event: ') . esc($event['title'])) : ($curCategory === 'rapat' ? 'Buat Rapat Kedinasan Baru' : 'Buat Event PBJ Baru') ?>
            </h1>
            <p class="small text-muted mb-0">Lengkapi kategori kegiatan, jadwal pelaksanaan, pengaturan akses, undangan/kuota, serta susunan acara (rundown).</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($isEdit): ?>
                <a href="<?= route_to('workspace.admin.events.detail', $event['id']) ?>" class="btn btn-sm btn-outline-primary rounded-3">
                    <i class="fas fa-sliders-h me-1"></i>Ke Studio
                </a>
            <?php endif; ?>
            <a href="<?= route_to('workspace.admin.events') ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>

    <!-- Switcher Kategori Kegiatan: Event Umum vs Rapat Kedinasan -->
    <div class="p-3 rounded-3 border bg-light mb-3">
        <label class="form-label small fw-bold text-navy d-block mb-2">
            <i class="fas fa-layer-group me-1 text-primary"></i>Kategori Kegiatan
        </label>
        <div class="row g-2">
            <div class="col-md-6">
                <label class="d-flex align-items-start gap-2 p-2 px-3 rounded-3 border bg-white cursor-pointer h-100">
                    <input type="radio" name="event_category" value="event" class="form-check-input mt-1 ws-ev-category-radio" <?= $curCategory === 'event' ? 'checked' : '' ?>>
                    <div>
                        <strong class="d-block small text-navy"><i class="fas fa-certificate text-warning me-1"></i>Event Umum / Pelatihan</strong>
                        <span class="text-muted" style="font-size: 11px;">Webinar, Bimtek, Workshop, Seminar &amp; E-Sertifikat QR TTE + Pre/Post-Test.</span>
                    </div>
                </label>
            </div>
            <div class="col-md-6">
                <label class="d-flex align-items-start gap-2 p-2 px-3 rounded-3 border bg-white cursor-pointer h-100">
                    <input type="radio" name="event_category" value="rapat" class="form-check-input mt-1 ws-ev-category-radio" <?= $curCategory === 'rapat' ? 'checked' : '' ?>>
                    <div>
                        <strong class="d-block small text-navy"><i class="fas fa-handshake text-primary me-1"></i>Rapat Kedinasan Terintegrasi</strong>
                        <span class="text-muted" style="font-size: 11px;">Rakor, Rapat Internal/Pimpinan/Evaluasi (Terbuka/Tertutup), Undangan User &amp; OPD, Polling, Notulen, &amp; RTL tanpa sertifikat.</span>
                    </div>
                </label>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Judul Kegiatan / Nama Rapat <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required maxlength="255"
                   value="<?= esc((string) $val('title'), 'attr') ?>"
                   placeholder="Contoh: Rapat Koordinasi Evaluasi Pengadaan Triwulan IV...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Jenis Kegiatan / Jenis Rapat</label>
            <?php $tp = (string) $val('type', $curCategory === 'rapat' ? 'rapat_koordinasi' : 'webinar'); ?>
            <select name="type" id="wsEvTypeSelect" class="form-select">
                <optgroup label="Jenis Rapat Kedinasan" id="wsOptGroupRapat">
                    <?php foreach ($meetingTypesList as $mKey => $mLbl): ?>
                        <option value="<?= esc($mKey, 'attr') ?>" data-cat="rapat" <?= $tp === $mKey ? 'selected' : '' ?>><?= esc($mLbl) ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <optgroup label="Jenis Event Umum" id="wsOptGroupEvent">
                    <?php foreach ($eventTypesList as $eKey => $eLbl): ?>
                        <option value="<?= esc($eKey, 'attr') ?>" data-cat="event" <?= $tp === $eKey ? 'selected' : '' ?>><?= esc($eLbl) ?></option>
                    <?php endforeach; ?>
                </optgroup>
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
        <div class="col-6 col-md-2 ws-ev-only-field <?= $curCategory === 'rapat' ? 'd-none' : '' ?>">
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

        <!-- PENGATURAN KHUSUS RAPAT KEDINASAN -->
        <div class="col-12 ws-rapat-only-field <?= $curCategory === 'rapat' ? '' : 'd-none' ?>" id="wsRapatConfigPanel">
            <div class="p-3 rounded-3 border border-primary-subtle bg-primary-subtle bg-opacity-10">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="h6 fw-bold text-navy mb-0">
                        <i class="fas fa-handshake text-primary me-2"></i>Pengaturan Khusus Rapat Kedinasan &amp; Daftar Undangan
                    </h2>
                    <span class="badge bg-primary text-white rounded-pill">Tanpa Sertifikat · QR &amp; Kode Akses Terintegrasi</span>
                </div>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Penyelenggara Rapat</label>
                        <input type="text" name="organizer_name" class="form-control"
                               value="<?= esc((string) $val('organizer_name', 'Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung'), 'attr') ?>"
                               placeholder="Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Pengaturan Akses Rapat</label>
                        <select name="meeting_access_type" id="wsMeetingAccessSel" class="form-select">
                            <option value="open" <?= $curMeetingAccess === 'open' ? 'selected' : '' ?>>Rapat Terbuka</option>
                            <option value="closed" <?= $curMeetingAccess === 'closed' ? 'selected' : '' ?>>Rapat Tertutup (Butuh Kode Rapat / QR)</option>
                        </select>
                    </div>
                    <div class="col-md-4 <?= $curMeetingAccess === 'closed' ? '' : 'd-none' ?>" id="wsMeetingCodeWrap">
                        <label class="form-label small fw-semibold">Kode Rapat Tertutup</label>
                        <input type="text" name="meeting_code" class="form-control text-uppercase fw-bold"
                               value="<?= esc((string) $val('meeting_code', ''), 'attr') ?>"
                               placeholder="Kosongkan untuk auto-generate (cth: RPT-XXXXXX)">
                        <small class="text-muted" style="font-size:11px;">Peserta via QR Rapat otomatis lolos tanpa mengetik kode ini.</small>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Pimpinan Rapat</label>
                        <input type="text" name="meeting_leader_name" class="form-control"
                               value="<?= esc((string) $val('meeting_leader_name', ''), 'attr') ?>"
                               placeholder="Nama Pimpinan Rapat">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Jabatan Pimpinan</label>
                        <input type="text" name="meeting_leader_title" class="form-control"
                               value="<?= esc((string) $val('meeting_leader_title', ''), 'attr') ?>"
                               placeholder="Kepala Biro PBJ / Kabag...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Notulis / Sekretaris Rapat</label>
                        <input type="text" name="meeting_secretary_name" class="form-control"
                               value="<?= esc((string) $val('meeting_secretary_name', ''), 'attr') ?>"
                               placeholder="Nama Notulis Rapat">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Jabatan Notulis</label>
                        <input type="text" name="meeting_secretary_title" class="form-control"
                               value="<?= esc((string) $val('meeting_secretary_title', ''), 'attr') ?>"
                               placeholder="Analis Kebijakan / JF PPBJ...">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tujuan &amp; Fokus Pembahasan Rapat</label>
                        <textarea name="meeting_purpose" rows="2" class="form-control" placeholder="Tuliskan tujuan pelaksanaan rapat dan target keputusan..."><?= esc((string) $val('meeting_purpose', '')) ?></textarea>
                    </div>

                    <!-- Pemilih Undangan By User & By OPD -->
                    <div class="col-md-6">
                        <div class="p-2 px-3 rounded-3 bg-white border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="small text-navy"><i class="fas fa-building text-primary me-1"></i>Daftar Undangan Perangkat Daerah (By OPD)</strong>
                                <span class="badge bg-primary-subtle text-primary" id="wsFormOpdInvCount"><?= count($invitedOpdIdsSet) ?> OPD</span>
                            </div>
                            <input type="search" id="wsFormOpdSearch" class="form-control form-control-sm mb-2" placeholder="Cari nama Dinas / Biro / Badan...">
                            <div class="border rounded-2 p-2 overflow-auto" style="max-height: 190px;" id="wsFormOpdList">
                                <?php foreach (($meetingOpds ?? []) as $opd):
                                    $oid = (int) $opd['id'];
                                ?>
                                    <label class="d-flex align-items-center justify-content-between gap-2 py-1 px-1 small border-bottom ws-form-opd-row cursor-pointer" data-search="<?= esc(strtolower($opd['name'] . ' ' . ($opd['code'] ?? '')), 'attr') ?>">
                                        <span class="d-flex align-items-center gap-2 min-w-0">
                                            <input type="checkbox" name="invite_opd_ids[]" value="<?= $oid ?>" class="form-check-input ws-form-opd-chk" <?= isset($invitedOpdIdsSet[$oid]) ? 'checked' : '' ?>>
                                            <span class="text-truncate"><?= esc($opd['name']) ?></span>
                                        </span>
                                        <span class="badge bg-light text-dark border flex-shrink-0"><?= (int) ($opd['active_user_count'] ?? 0) ?> akun</span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-2 px-3 rounded-3 bg-white border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="small text-navy"><i class="fas fa-user-check text-success me-1"></i>Daftar Undangan Individu (By User)</strong>
                                <span class="badge bg-success-subtle text-success" id="wsFormUserInvCount"><?= count($invitedUserIdsSet) ?> User</span>
                            </div>
                            <input type="search" id="wsFormUserSearch" class="form-control form-control-sm mb-2" placeholder="Cari nama, NIP, email, atau OPD...">
                            <div class="border rounded-2 p-2 overflow-auto" style="max-height: 190px;" id="wsFormUserList">
                                <?php foreach (($meetingUsers ?? []) as $mu):
                                    $uid = (int) $mu['id'];
                                    $uSearch = strtolower(($mu['name'] ?? '') . ' ' . ($mu['nip'] ?? '') . ' ' . ($mu['email'] ?? '') . ' ' . ($mu['opd_name'] ?? ''));
                                ?>
                                    <label class="d-flex align-items-center justify-content-between gap-2 py-1 px-1 small border-bottom ws-form-user-row cursor-pointer" data-search="<?= esc($uSearch, 'attr') ?>">
                                        <span class="d-flex align-items-center gap-2 min-w-0">
                                            <input type="checkbox" name="invite_user_ids[]" value="<?= $uid ?>" class="form-check-input ws-form-user-chk" <?= isset($invitedUserIdsSet[$uid]) ? 'checked' : '' ?>>
                                            <span class="text-truncate">
                                                <strong><?= esc($mu['name'] ?: $mu['username']) ?></strong>
                                                <?php if (! empty($mu['opd_name'])): ?><span class="text-muted"> &middot; <?= esc($mu['opd_name']) ?></span><?php endif; ?>
                                            </span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <?php
                    $oldManualInput = old('invite_manual');
                    if (is_array($oldManualInput)) {
                        $invitedManualList = array_values(array_map(static fn ($row): array => [
                            'manual_name'        => trim((string) ($row['name'] ?? '')),
                            'manual_institution' => trim((string) ($row['institution'] ?? '')),
                            'role_label'         => trim((string) ($row['role_label'] ?? '')),
                            'manual_contact'     => trim((string) ($row['contact'] ?? '')),
                        ], $oldManualInput));
                    } else {
                        $invitedManualList = array_values(array_filter($meetingInvitations ?? [], static fn($inv) => ($inv['target_type'] ?? '') === 'manual'));
                    }
                    ?>
                    <div class="col-12">
                        <div class="p-2 px-3 rounded-3 bg-white border">
                            <input type="hidden" name="invite_manual_submitted" value="1">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <strong class="small text-navy"><i class="fas fa-user-tag text-info me-1"></i>Daftar Undangan Manual (Non-Akun Begawi)</strong>
                                    <div class="text-muted" style="font-size:11px;">Tambahkan narasumber, tamu eksternal, atau pejabat tanpa akun BEGAWI ke dalam daftar undangan rapat.</div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-secondary-subtle text-dark border" id="wsFormManualInvCount"><?= count($invitedManualList) ?> Manual</span>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-2 fw-semibold" style="min-height:38px;" id="wsFormAddManualInvBtn">
                                        <i class="fas fa-plus me-1"></i>Tambah Undangan Manual
                                    </button>
                                </div>
                            </div>
                            <div id="wsFormManualInvRows" class="d-flex flex-column gap-2">
                                <?php foreach ($invitedManualList as $mIdx => $mInv): ?>
                                    <div class="row g-2 align-items-center border rounded-2 p-2 bg-light ws-form-manual-inv-row">
                                        <div class="col-md-3 col-sm-6">
                                            <input type="text" name="invite_manual[<?= $mIdx ?>][name]" value="<?= esc((string) ($mInv['manual_name'] ?? ''), 'attr') ?>" class="form-control form-control-sm ws-ev-touch-input" required placeholder="Nama Lengkap *">
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <input type="text" name="invite_manual[<?= $mIdx ?>][institution]" value="<?= esc((string) ($mInv['manual_institution'] ?? ''), 'attr') ?>" class="form-control form-control-sm ws-ev-touch-input" placeholder="Instansi / Lembaga">
                                        </div>
                                        <div class="col-md-3 col-sm-6">
                                            <input type="text" name="invite_manual[<?= $mIdx ?>][role_label]" value="<?= esc((string) ($mInv['role_label'] ?? ''), 'attr') ?>" class="form-control form-control-sm ws-ev-touch-input" placeholder="Jabatan / Peran">
                                        </div>
                                        <div class="col-md-3 col-sm-6 d-flex gap-1 align-items-center">
                                            <input type="text" name="invite_manual[<?= $mIdx ?>][contact]" value="<?= esc((string) ($mInv['manual_contact'] ?? ''), 'attr') ?>" class="form-control form-control-sm ws-ev-touch-input" placeholder="Email / No. WA">
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 flex-shrink-0 ws-form-rm-manual-inv" style="min-height:44px;min-width:44px;" title="Hapus Baris"><i class="fas fa-times"></i></button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="p-2 px-3 rounded-3 bg-white border d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="form-check form-switch m-0">
                                <input type="hidden" name="allow_external_guest" value="0">
                                <input class="form-check-input" type="checkbox" id="wsAllowExtGuestChk" name="allow_external_guest" value="1" <?= $curAllowExtGuest ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold text-navy" for="wsAllowExtGuestChk">
                                    Izinkan Self-Check-In Tamu Eksternal (Non-Akun BEGAWI) di Landing QR / Kode Rapat
                                </label>
                            </div>
                            <span class="text-muted" style="font-size:11px;">Peserta tanpa akun dapat langsung mengisi daftar hadir mandiri setelah verifikasi QR/Kode.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="d-flex flex-wrap gap-4 align-items-center mb-1">
                <div class="form-check form-switch m-0 ws-ev-only-field <?= $curCategory === 'rapat' ? 'd-none' : '' ?>">
                    <input class="form-check-input" type="checkbox" id="evWaitlist" name="waitlist_enabled" value="1"
                           <?= ! empty($val('waitlist_enabled', $defaultWaitlist ?? 1)) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="evWaitlist">Aktifkan Antrean Waitlist</label>
                </div>
                <div class="form-check form-switch m-0 ws-ev-only-field <?= $curCategory === 'rapat' ? 'd-none' : '' ?>">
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
        <button type="button" id="wsEvMobStickySubmit" class="btn btn-primary rounded-pill px-4 fw-bold flex-grow-1" style="min-height: 44px;" onclick="document.getElementById('wsEvFormPrimarySubmit')?.click();">
            <i class="fas fa-save me-1"></i><?= $curCategory === 'rapat' ? 'Simpan Rapat' : 'Simpan Event' ?>
        </button>
    </div>
</div>

<script>
(function () {
    // Switcher Event Umum vs Rapat Kedinasan
    var catRadios = document.querySelectorAll('.ws-ev-category-radio');
    var syncInvFlag = document.getElementById('wsSyncMeetingInvFlag');
    var typeSel = document.getElementById('wsEvTypeSelect');
    var rapatPanel = document.getElementById('wsRapatConfigPanel');
    var accessSel = document.getElementById('wsMeetingAccessSel');
    var codeWrap = document.getElementById('wsMeetingCodeWrap');
    var evCertChk = document.getElementById('evCert');

    function applyCategoryMode(cat) {
        var isRapat = cat === 'rapat';
        if (syncInvFlag) syncInvFlag.value = isRapat ? '1' : '0';
        if (rapatPanel) rapatPanel.classList.toggle('d-none', !isRapat);
        document.querySelectorAll('.ws-ev-only-field').forEach(function (el) {
            el.classList.toggle('d-none', isRapat);
        });
        if (isRapat && evCertChk) {
            evCertChk.checked = false;
        }
        var primarySubmitBtn = document.getElementById('wsEvFormPrimarySubmit');
        if (primarySubmitBtn) {
            primarySubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i>' + (isRapat ? 'Simpan &amp; Kelola Studio Rapat' : 'Simpan &amp; Kelola Studio Event');
            primarySubmitBtn.setAttribute('data-confirm', isRapat ? 'Simpan konfigurasi Rapat Kedinasan ini?' : 'Simpan konfigurasi Event PBJ ini?');
            primarySubmitBtn.setAttribute('data-title', isRapat ? 'Simpan Rapat Kedinasan' : 'Simpan Event');
        }
        var mobStickyBtn = document.getElementById('wsEvMobStickySubmit');
        if (mobStickyBtn) {
            mobStickyBtn.innerHTML = '<i class="fas fa-save me-1"></i>' + (isRapat ? 'Simpan Rapat' : 'Simpan Event');
        }
        var optGrpRapat = document.getElementById('wsOptGroupRapat');
        var optGrpEvent = document.getElementById('wsOptGroupEvent');
        if (optGrpRapat) {
            optGrpRapat.hidden = !isRapat;
            optGrpRapat.disabled = !isRapat;
        }
        if (optGrpEvent) {
            optGrpEvent.hidden = isRapat;
            optGrpEvent.disabled = isRapat;
        }
        if (typeSel) {
            Array.from(typeSel.options).forEach(function (o) {
                var matchCat = (o.dataset.cat === cat);
                o.hidden = !matchCat;
                o.disabled = !matchCat;
            });
            var curOpt = typeSel.options[typeSel.selectedIndex];
            if (curOpt && curOpt.dataset.cat !== cat) {
                var matchOpt = Array.from(typeSel.options).find(function (o) { return o.dataset.cat === cat; });
                if (matchOpt) typeSel.value = matchOpt.value;
            }
        }
    }
    applyCategoryMode(<?= json_encode($curCategory) ?>);

    catRadios.forEach(function (r) {
        r.addEventListener('change', function () {
            if (this.checked) applyCategoryMode(this.value);
        });
    });

    if (accessSel && codeWrap) {
        accessSel.addEventListener('change', function () {
            codeWrap.classList.toggle('d-none', accessSel.value !== 'closed');
        });
    }

    function wireLiveChecklistSearch(searchId, rowSelector, chkSelector, countId, suffix) {
        var inp = document.getElementById(searchId);
        var badge = document.getElementById(countId);
        function refreshCount() {
            if (!badge) return;
            var cnt = document.querySelectorAll(chkSelector + ':checked').length;
            badge.textContent = cnt + ' ' + suffix;
        }
        if (inp) {
            inp.addEventListener('input', function () {
                var q = (inp.value || '').trim().toLowerCase();
                document.querySelectorAll(rowSelector).forEach(function (row) {
                    var hay = (row.dataset.search || '').toLowerCase();
                    row.style.display = (q === '' || hay.indexOf(q) !== -1) ? '' : 'none';
                });
            });
        }
        document.querySelectorAll(chkSelector).forEach(function (chk) {
            chk.addEventListener('change', refreshCount);
        });
    }
    wireLiveChecklistSearch('wsFormOpdSearch', '.ws-form-opd-row', '.ws-form-opd-chk', 'wsFormOpdInvCount', 'OPD');
    wireLiveChecklistSearch('wsFormUserSearch', '.ws-form-user-row', '.ws-form-user-chk', 'wsFormUserInvCount', 'User');

    var formUsrSearch = document.getElementById('wsFormUserSearch');
    var formUsrBox    = document.getElementById('wsFormUserList');
    var formUsrUrl    = <?= json_encode(route_to('workspace.admin.events.meeting.search-users'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var formUsrBadge  = document.getElementById('wsFormUserInvCount');
    var formUsrTimer  = null;
    var formUsrAbort  = null;
    if (formUsrSearch && formUsrBox && formUsrUrl) {
        formUsrSearch.addEventListener('input', function () {
            var qRaw = (formUsrSearch.value || '').trim();
            clearTimeout(formUsrTimer);
            if (qRaw.length < 2) return;
            formUsrTimer = setTimeout(function () {
                if (formUsrAbort) formUsrAbort.abort();
                formUsrAbort = new AbortController();
                fetch(formUsrUrl + '?q=' + encodeURIComponent(qRaw), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: formUsrAbort.signal
                })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (res) {
                        if (!res || !Array.isArray(res.users)) return;
                        res.users.forEach(function (mu) {
                            var uid = String(mu.id || '');
                            if (!uid || formUsrBox.querySelector('input.ws-form-user-chk[value="' + uid + '"]')) return;
                            var lbl = document.createElement('label');
                            lbl.className = 'd-flex align-items-center justify-content-between gap-2 py-1 px-1 small border-bottom ws-form-user-row cursor-pointer';
                            lbl.dataset.search = ((mu.name || '') + ' ' + (mu.nip || '') + ' ' + (mu.email || '') + ' ' + (mu.opd_name || '')).toLowerCase();
                            var left = document.createElement('span');
                            left.className = 'd-flex align-items-center gap-2 min-w-0';
                            var chk = document.createElement('input');
                            chk.type = 'checkbox';
                            chk.name = 'invite_user_ids[]';
                            chk.value = uid;
                            chk.className = 'form-check-input ws-form-user-chk';
                            chk.addEventListener('change', function () {
                                if (formUsrBadge) {
                                    formUsrBadge.textContent = document.querySelectorAll('.ws-form-user-chk:checked').length + ' User';
                                }
                            });
                            var txtWrap = document.createElement('span');
                            txtWrap.className = 'text-truncate';
                            var st = document.createElement('strong');
                            st.textContent = mu.name || mu.username || 'User';
                            txtWrap.appendChild(st);
                            if (mu.opd_name) {
                                var opdSpan = document.createElement('span');
                                opdSpan.className = 'text-muted';
                                opdSpan.textContent = ' · ' + mu.opd_name;
                                txtWrap.appendChild(opdSpan);
                            }
                            left.appendChild(chk);
                            left.appendChild(txtWrap);
                            lbl.appendChild(left);
                            formUsrBox.appendChild(lbl);
                        });
                    }).catch(function () {});
            }, 280);
        });
    }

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

    var manBox = document.getElementById('wsFormManualInvRows');
    var manAddBtn = document.getElementById('wsFormAddManualInvBtn');
    var manCnt = document.getElementById('wsFormManualInvCount');
    function syncManualInvCount() {
        if (!manBox || !manCnt) return;
        manCnt.textContent = manBox.querySelectorAll('.ws-form-manual-inv-row').length + ' Manual';
    }
    if (manBox && manAddBtn) {
        var manIdxSeq = manBox.querySelectorAll('.ws-form-manual-inv-row').length;
        manAddBtn.addEventListener('click', function () {
            var idx = manIdxSeq++;
            var row = document.createElement('div');
            row.className = 'row g-2 align-items-center border rounded-2 p-2 bg-light ws-form-manual-inv-row';
            row.innerHTML =
                '<div class="col-md-3 col-sm-6"><input type="text" name="invite_manual[' + idx + '][name]" class="form-control form-control-sm ws-ev-touch-input" required placeholder="Nama Lengkap *"></div>' +
                '<div class="col-md-3 col-sm-6"><input type="text" name="invite_manual[' + idx + '][institution]" class="form-control form-control-sm ws-ev-touch-input" placeholder="Instansi / Lembaga"></div>' +
                '<div class="col-md-3 col-sm-6"><input type="text" name="invite_manual[' + idx + '][role_label]" class="form-control form-control-sm ws-ev-touch-input" placeholder="Jabatan / Peran"></div>' +
                '<div class="col-md-3 col-sm-6 d-flex gap-1 align-items-center"><input type="text" name="invite_manual[' + idx + '][contact]" class="form-control form-control-sm ws-ev-touch-input" placeholder="Email / No. WA"><button type="button" class="btn btn-sm btn-outline-danger rounded-2 flex-shrink-0 ws-form-rm-manual-inv" style="min-height:44px;min-width:44px;" title="Hapus Baris"><i class="fas fa-times"></i></button></div>';
            manBox.appendChild(row);
            syncManualInvCount();
            var inp = row.querySelector('input');
            if (inp) inp.focus();
        });
        manBox.addEventListener('click', function (ev) {
            var rm = ev.target && ev.target.closest ? ev.target.closest('.ws-form-rm-manual-inv') : null;
            if (!rm) return;
            var r = rm.closest('.ws-form-manual-inv-row');
            if (r) r.remove();
            syncManualInvCount();
        });
    }
})();
</script>

<?= $this->endSection() ?>
