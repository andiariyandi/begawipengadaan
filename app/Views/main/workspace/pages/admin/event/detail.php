<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/event/_nav', ['activeEventTab' => 'detail', 'event' => $event]) ?>

<?php
$eventId     = (int) $event['id'];
$isMeeting   = ! empty($isMeeting);
$isFullAdmin = (new \App\Services\Identity\AuthorizationService())->isFullAdmin();
$preCfg      = $assessmentConfig['pre_test'] ?? [];
$postCfg     = $assessmentConfig['post_test'] ?? [];
$spCfg       = $assessmentConfig['self_paced'] ?? [];

$fmtEvStudioDt = static function (?string $dt): string {
    if (empty($dt)) {
        return '-';
    }
    $ts = strtotime((string) $dt);
    if (! $ts) {
        return '-';
    }
    $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    return date('d', $ts) . ' ' . ($months[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y H:i', $ts);
};

$tabs = $isMeeting
    ? [
        ['key' => 'overview',     'label' => 'Ringkasan & 3 Fase (' . (int) ($meetingChecklist['done_count'] ?? 0) . '/12)', 'icon' => 'fas fa-clipboard-check'],
        ['key' => 'undangan',     'label' => 'Daftar Undangan (' . count($meetingInvitations ?? []) . ')', 'icon' => 'fas fa-envelope-open-text'],
        ['key' => 'rundown',      'label' => 'Agenda Acara (' . count($rundownItems) . ')', 'icon' => 'fas fa-clock'],
        ['key' => 'materi',       'label' => 'Bahan Rapat (' . count($materials) . ')', 'icon' => 'fas fa-folder-open'],
        ['key' => 'daftar_hadir', 'label' => 'Live & Daftar Hadir (' . (int) ($meetingLiveSummary['total_present'] ?? 0) . ')', 'icon' => 'fas fa-users'],
        ['key' => 'polling',      'label' => 'Polling (' . count($meetingPolls ?? []) . ')', 'icon' => 'fas fa-poll'],
        ['key' => 'dokumentasi',  'label' => 'Dokumentasi (' . count($meetingDocs ?? []) . ')', 'icon' => 'fas fa-camera'],
        ['key' => 'notulen',      'label' => 'Notulen, BA & RTL (' . count($meetingRtlItems ?? []) . ')', 'icon' => 'fas fa-file-signature'],
    ]
    : [
        ['key' => 'overview',   'label' => 'Ringkasan',                     'icon' => 'fas fa-info-circle'],
        ['key' => 'rundown',    'label' => 'Rundown (' . count($rundownItems) . ')', 'icon' => 'fas fa-clock'],
        ['key' => 'materi',     'label' => 'Materi Tayang (' . count($materials) . ')', 'icon' => 'fas fa-file-powerpoint'],
        ['key' => 'assessment', 'label' => 'Pre/Post-Test & Self-Paced',    'icon' => 'fas fa-tasks'],
        ['key' => 'presensi',   'label' => 'Kontrol Presensi',              'icon' => 'fas fa-qrcode'],
        ['key' => 'peserta',    'label' => 'Peserta & Sertifikat (' . count($registrations) . ')', 'icon' => 'fas fa-users'],
    ];
?>

<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <?php if ($isMeeting): ?>
                    <span class="badge bg-primary text-white"><i class="fas fa-handshake me-1"></i>Rapat Kedinasan</span>
                    <span class="badge <?= ($event['meeting_access_type'] ?? 'open') === 'closed' ? 'bg-warning text-dark' : 'bg-success-subtle text-success' ?>">
                        <?= ($event['meeting_access_type'] ?? 'open') === 'closed' ? 'Tertutup · Kode: ' . esc((string) ($event['meeting_code'] ?? '-')) : 'Terbuka' ?>
                    </span>
                <?php endif; ?>
                <span class="badge bg-primary-subtle text-primary text-uppercase"><?= esc(\App\Services\Communication\MeetingService::formatTypeLabel((string) ($event['type'] ?? 'webinar'))) ?></span>
                <span class="badge bg-info-subtle text-info text-uppercase"><?= esc($event['mode'] ?? 'online') ?></span>
                <?php if (! $isMeeting): ?>
                    <span class="badge bg-light text-dark border"><?= (int) ($assessmentConfig['jp'] ?? 4) ?> JP</span>
                <?php elseif (! empty($event['organizer_name'])): ?>
                    <span class="badge bg-light text-dark border"><i class="fas fa-building me-1"></i><?= esc($event['organizer_name']) ?></span>
                <?php endif; ?>
                <?php if (! empty($event['is_featured'])): ?>
                    <span class="badge bg-warning text-dark"><i class="fas fa-star"></i> Unggulan</span>
                <?php endif; ?>
            </div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= esc($event['title']) ?></h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= route_to('workspace.admin.events.edit', $eventId) ?>" class="btn btn-sm btn-outline-primary rounded-3">
                <i class="fas fa-edit me-1"></i><?= $isMeeting ? 'Ubah Pengaturan Rapat' : 'Ubah Pengaturan Event' ?>
            </a>
            <a href="<?= site_url('event/' . ($event['slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info rounded-3">
                <i class="fas fa-external-link-alt me-1"></i>Lihat di Portal
            </a>
            <a href="<?= route_to('workspace.admin.events') ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Semua Event
            </a>
        </div>
    </div>

    <div class="ws-cms-tabbar">
        <button type="button" class="btn btn-light border btn-sm ws-cms-tabbar__navbtn d-none d-md-inline-flex" onclick="document.getElementById('wsStudioTabScroll')?.scrollBy({left:-180,behavior:'smooth'})" title="Geser Kiri"><i class="fas fa-chevron-left"></i></button>
        <nav class="ws-cms-tabbar__scroll" id="wsStudioTabScroll" aria-label="Tab Studio Event">
            <?php foreach ($tabs as $tb): ?>
                <a href="<?= route_to('workspace.admin.events.detail', $eventId) . '?tab=' . $tb['key'] ?>"
                   class="btn btn-sm ws-cms-tabbar__item <?= $activeTab === $tb['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                    <i class="<?= esc($tb['icon'], 'attr') ?> me-1"></i><?= esc($tb['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <button type="button" class="btn btn-light border btn-sm ws-cms-tabbar__navbtn d-none d-md-inline-flex" onclick="document.getElementById('wsStudioTabScroll')?.scrollBy({left:180,behavior:'smooth'})" title="Geser Kanan"><i class="fas fa-chevron-right"></i></button>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var studioTabNav = document.getElementById('wsStudioTabScroll');
    if (studioTabNav) {
        var actStudioTab = studioTabNav.querySelector('.btn-primary');
        if (actStudioTab && typeof actStudioTab.scrollIntoView === 'function') {
            actStudioTab.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
        }
    }
});
</script>

<?php if ($isMeeting && in_array($activeTab, ['overview', 'undangan', 'daftar_hadir', 'polling', 'dokumentasi', 'notulen'], true)): ?>
    <?= view('main/workspace/pages/admin/event/_meeting_studio_tabs', get_defined_vars()) ?>

<?php elseif ($activeTab === 'overview'): ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="wsh-panel p-4 h-100">
                <h2 class="h6 fw-bold text-navy mb-2">Ringkasan &amp; Deskripsi Event</h2>
                <p class="fw-semibold text-dark small mb-2"><?= esc($event['summary'] ?? '-') ?></p>
                <div class="small text-muted mb-4"><?= nl2br(esc((string) ($event['description'] ?? 'Belum ada deskripsi lengkap.'))) ?></div>

                <h3 class="h6 fw-bold text-navy mb-2">Checklist Kesiapan Event</h3>
                <?php
                $hasCover      = ! empty($event['cover_file_id']);
                $hasCustRd     = ! empty($hasCustomRundown);
                $hasAttCodeOv  = ! empty($event['attendance_code']);
                $hasAnyQuiz    = (! empty($preCfg['enabled']) && ! empty($preCfg['questions'])) || (! empty($postCfg['enabled']) && ! empty($postCfg['questions']));
                $hasCertTpl    = ! empty($certTemplate['id']);
                $readinessList = [
                    ['ok' => $hasCover,     'label' => 'Poster / Sampul Event',     'url' => route_to('workspace.admin.events.edit', $eventId)],
                    ['ok' => $hasCustRd,    'label' => 'Rundown Acara Khusus',      'url' => route_to('workspace.admin.events.detail', $eventId) . '?tab=rundown'],
                    ['ok' => ! empty($materials), 'label' => 'Materi Tayang (' . count($materials) . ' file)', 'url' => route_to('workspace.admin.events.detail', $eventId) . '?tab=materi'],
                    ['ok' => $hasAttCodeOv, 'label' => 'Kode & QR Presensi',        'url' => route_to('workspace.admin.events.detail', $eventId) . '?tab=presensi'],
                    ['ok' => $hasAnyQuiz,   'label' => 'Pre-Test / Post-Test',      'url' => route_to('workspace.admin.events.detail', $eventId) . '?tab=assessment'],
                    ['ok' => $hasCertTpl,   'label' => 'Template E-Sertifikat Khusus', 'url' => $isFullAdmin ? ($hasCertTpl ? route_to('workspace.admin.certificates.templates.edit', (int) $certTemplate['id']) : route_to('workspace.admin.certificates.templates.create') . '?source_type=event&event_id=' . $eventId) : (route_to('workspace.admin.events.detail', $eventId) . '?tab=peserta')],
                ];
                ?>
                <div class="row g-2 mb-4">
                    <?php foreach ($readinessList as $rItem): ?>
                        <div class="col-sm-6 col-md-4">
                            <a href="<?= esc($rItem['url'], 'attr') ?>" class="d-flex align-items-center justify-content-between gap-2 p-2 px-3 rounded-3 border bg-light text-decoration-none">
                                <span class="small fw-semibold text-navy text-truncate"><?= esc($rItem['label']) ?></span>
                                <span class="badge <?= $rItem['ok'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> flex-shrink-0">
                                    <?= $rItem['ok'] ? 'Siap' : 'Opsional' ?>
                                </span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h3 class="h6 fw-bold text-navy mb-2">Ubah Cepat Status Event</h3>
                <form action="<?= route_to('workspace.admin.events.status', $eventId) ?>" method="post" class="row g-2 align-items-end p-3 rounded-3 bg-light border">
                    <?= csrf_field() ?>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Status Operasional</label>
                        <select name="status" class="form-select form-select-sm">
                            <?php $curSt = (string) ($event['status'] ?? 'draft'); ?>
                            <?php foreach ([
                                'draft'             => 'Draft',
                                'coming_soon'       => 'Coming Soon',
                                'open_registration' => 'Pendaftaran Dibuka',
                                'full'              => 'Kuota Penuh',
                                'finished'          => 'Selesai',
                                'cancelled'         => 'Dibatalkan',
                            ] as $k => $lbl): ?>
                                <option value="<?= $k ?>" <?= $curSt === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Catatan / Alasan (Jika Dibatalkan)</label>
                        <input type="text" name="cancellation_reason" class="form-control form-control-sm"
                               value="<?= esc((string) ($event['cancellation_reason'] ?? ''), 'attr') ?>" placeholder="Opsional...">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold"
                                data-confirm="Ubah status operasional event ini?" data-title="Ubah Status Event" data-type="warning" data-btn-text="Ya, Ubah">
                            Perbarui Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="wsh-panel p-4 h-100 d-flex flex-column justify-content-between gap-3">
                <div>
                    <h2 class="h6 fw-bold text-navy mb-3">Detail Pelaksanaan &amp; Kuota</h2>
                    <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                        <li class="d-flex justify-content-between"><span>Mulai</span><strong><?= $fmtEvStudioDt($event['start_at'] ?? null) ?></strong></li>
                        <li class="d-flex justify-content-between"><span>Selesai</span><strong><?= $fmtEvStudioDt($event['end_at'] ?? null) ?></strong></li>
                        <li class="d-flex justify-content-between"><span>Buka Daftar</span><strong><?= $fmtEvStudioDt($event['registration_open_at'] ?? null) ?></strong></li>
                        <li class="d-flex justify-content-between"><span>Tutup Daftar</span><strong><?= $fmtEvStudioDt($event['registration_close_at'] ?? null) ?></strong></li>
                        <li class="d-flex justify-content-between"><span>Lokasi</span><strong><?= esc($event['location'] ?: '-') ?></strong></li>
                        <?php if (strtolower((string) ($event['mode'] ?? 'online')) !== 'offline'): ?>
                            <li class="d-flex justify-content-between"><span>Platform Ruang</span><strong><?= esc($meetingPlatform['label'] ?? 'Platform Online') ?></strong></li>
                        <?php endif; ?>
                        <?php
                        $ovAttLbl = match ($attendanceState ?? 'not_open') {
                            'open'   => '<span class="badge bg-success-subtle text-success">Presensi Buka</span>',
                            'closed' => '<span class="badge bg-secondary-subtle text-secondary">Ditutup</span>',
                            default  => '<span class="badge bg-light text-muted border">Belum Dibuka</span>',
                        };
                        $ovVbgCnt = count(array_filter($materials ?? [], static fn($m): bool => ($m['category'] ?? '') === 'virtual_background'));
                        ?>
                        <li class="d-flex justify-content-between align-items-center"><span>Sesi Presensi</span><?= $ovAttLbl ?></li>
                        <li class="d-flex justify-content-between"><span>Virtual Background</span><strong><?= $ovVbgCnt ?> gambar</strong></li>
                        <li class="d-flex justify-content-between"><span>Kuota</span><strong><?= ! empty($event['capacity']) ? (int) $event['capacity'] . ' peserta' : 'Tanpa Batas' ?></strong></li>
                        <li class="d-flex justify-content-between"><span>Peserta Disetujui</span><strong><?= (int) ($regStats['confirmed'] ?? 0) ?></strong></li>
                        <li class="d-flex justify-content-between"><span>Waitlist</span><strong><?= (int) ($regStats['waitlist'] ?? 0) ?></strong></li>
                        <li class="d-flex justify-content-between"><span>Hadir</span><strong><?= (int) ($regStats['attended'] ?? 0) ?></strong></li>
                        <li class="d-flex justify-content-between"><span>Sertifikat Terbit</span><strong><?= (int) ($regStats['certified'] ?? 0) ?></strong></li>
                    </ul>
                    <?php if (! empty($event['slug'])): ?>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-xs btn-outline-secondary flex-grow-1 rounded-2 py-1 fw-semibold"
                                    onclick="wsCopyStudioLink(this, <?= json_encode(site_url('event/' . $event['slug']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)">
                                <i class="fas fa-link me-1"></i>Salin Tautan
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-primary flex-grow-1 rounded-2 py-1 fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#wsAdminShareCaptionModal">
                                <i class="fas fa-bullhorn me-1"></i>Auto Caption
                            </button>
                        </div>
                        <script>
                        function wsCopyStudioLink(btn, urlText) {
                            function onOk() {
                                btn.innerHTML = '<i class="fas fa-check text-success me-1"></i>Tautan Disalin!';
                                setTimeout(function () { btn.innerHTML = '<i class="fas fa-link me-1"></i>Salin Tautan'; }, 2000);
                            }
                            if (navigator.clipboard && navigator.clipboard.writeText) {
                                navigator.clipboard.writeText(urlText).then(onOk).catch(function () {
                                    var ta = document.createElement('textarea');
                                    ta.value = urlText; document.body.appendChild(ta); ta.select();
                                    try { document.execCommand('copy'); onOk(); } catch (e) {}
                                    document.body.removeChild(ta);
                                });
                            } else {
                                var ta = document.createElement('textarea');
                                ta.value = urlText; document.body.appendChild(ta); ta.select();
                                try { document.execCommand('copy'); onOk(); } catch (e) {}
                                document.body.removeChild(ta);
                            }
                        }
                        </script>
                    <?php endif; ?>
                    <?php
                    $pendingCertCnt = max(0, (int) ($regStats['attended_account'] ?? $regStats['attended'] ?? 0) - (int) ($regStats['certified'] ?? 0));
                    if (! empty($event['certificate_enabled']) && $pendingCertCnt > 0 && $isFullAdmin):
                    ?>
                        <a href="<?= route_to('workspace.admin.certificates.batch') ?>?tab=event&amp;event_id=<?= $eventId ?>" class="btn btn-xs btn-warning text-dark w-100 rounded-2 mt-2 py-1 fw-semibold">
                            <i class="fas fa-award me-1"></i>Terbitkan <?= $pendingCertCnt ?> E-Sertifikat Siap Terbit &rarr;
                        </a>
                    <?php elseif (! empty($event['certificate_enabled']) && $pendingCertCnt > 0): ?>
                        <div class="alert alert-warning py-1 px-2 mt-2 mb-0 small fw-semibold">
                            <i class="fas fa-award me-1"></i><?= $pendingCertCnt ?> peserta hadir menunggu penerbitan oleh Admin Sertifikat.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="p-3 rounded-3 bg-light border small">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="text-navy"><i class="fas fa-award text-warning me-1"></i>Template E-Sertifikat</strong>
                        <?php if (! empty($certTemplate['id'])): ?>
                            <span class="badge bg-success-subtle text-success">Template Khusus</span>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary">Default Global</span>
                        <?php endif; ?>
                    </div>
                    <?php if (! empty($certTemplate['id'])): ?>
                        <div class="text-muted mb-2 text-truncate"><?= esc($certTemplate['name'] ?? 'Template Event') ?></div>
                        <?php if ($isFullAdmin): ?>
                            <a href="<?= route_to('workspace.admin.certificates.templates.edit', (int) $certTemplate['id']) ?>" class="btn btn-xs btn-outline-primary rounded-2 w-100 py-1 fw-semibold">
                                <i class="fas fa-paint-brush me-1"></i>Desain Template Khusus
                            </a>
                        <?php else: ?>
                            <span class="text-muted" style="font-size:11px;">Pengaturan template dikelola Administrator Sertifikat.</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-muted mb-2">Menggunakan template default sistem saat terbit batch.</div>
                        <?php if ($isFullAdmin): ?>
                            <a href="<?= route_to('workspace.admin.certificates.templates.create') ?>?source_type=event&amp;event_id=<?= $eventId ?>" class="btn btn-xs btn-outline-primary rounded-2 w-100 py-1 fw-semibold">
                                <i class="fas fa-plus me-1"></i>Buat Template Khusus Event Ini
                            </a>
                        <?php else: ?>
                            <span class="text-muted" style="font-size:11px;">Pembuatan template khusus dikelola Administrator Sertifikat.</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php if (! empty($event['slug'])): ?>
        <?= view('landing/components/_event_share_caption_modal', [
            'modalId'         => 'wsAdminShareCaptionModal',
            'event'           => $event,
            'shareUrl'        => site_url('event/' . $event['slug']),
            'meetingPlatform' => $meetingPlatform ?? null,
        ]) ?>
    <?php endif; ?>

<?php elseif ($activeTab === 'rundown'): ?>
    <form id="wsRundownTabForm" action="<?= route_to('workspace.admin.events.rundown', $eventId) ?>" method="post" class="wsh-panel p-4">
        <?= csrf_field() ?>
        <input type="hidden" name="rundown_data" id="wsStudioRundownInput" value="">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0"><?= $isMeeting ? 'Susunan Acara / Agenda Rapat (Fleksibel)' : 'Susunan Acara / Rundown Event (Fleksibel)' ?></h2>
                <p class="small text-muted mb-0">Template awal: <strong>15 menit sebelum mulai</strong> (registrasi &amp; persiapan), sesi inti agenda di tengah, &amp; <strong>15 menit terakhir</strong> (penutup &amp; presensi). Urutan &amp; waktu dapat diubah bebas.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($isMeeting): ?>
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'agenda') ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3">
                        <i class="fas fa-print me-1"></i>Cetak Agenda Rapat
                    </a>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-outline-success rounded-3" onclick="wsApplyStudioRundownTemplate()">
                    <i class="fas fa-magic me-1"></i>Template 15m Awal &amp; Akhir
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-3" onclick="wsAddStudioRundown()">
                    <i class="fas fa-plus me-1"></i>Tambah Sesi Acara
                </button>
            </div>
        </div>

        <div id="wsStudioRundownSummaryBar" class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-2 rounded-3 bg-light border small d-none">
            <span id="wsStudioRundownDurTotal" class="fw-semibold text-navy"></span>
            <span id="wsStudioRundownOverlapWarn" class="text-danger fw-semibold d-none">
                <i class="fas fa-exclamation-triangle me-1"></i>Perhatian: Terdapat jam sesi yang tumpang tindih atau jam selesai lebih awal dari jam mulai!
            </span>
        </div>

        <div id="wsStudioRundownList" class="d-flex flex-column gap-2 mb-3"></div>

        <div class="pt-3 border-top text-end">
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-4 fw-semibold"
                    data-confirm="Simpan susunan acara / rundown event ini?" data-title="Simpan Rundown" data-type="info" data-btn-text="Ya, Simpan">
                <i class="fas fa-save me-1"></i><?= $isMeeting ? 'Simpan Agenda Rapat' : 'Simpan Rundown Event' ?>
            </button>
        </div>
    </form>

    <script>
    (function () {
        var box = document.getElementById('wsStudioRundownList');
        var init = <?= json_encode($rundownItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var evStartStr = <?= json_encode((string) ($event['start_at'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var evEndStr = <?= json_encode((string) ($event['end_at'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function syncStudioRundownHidden() {
            var hid = document.getElementById('wsStudioRundownInput');
            if (!hid) return;
            var arr = [];
            var totalMins = 0;
            var hasConflict = false;
            var prevEndMin = null;
            var toMin = function (hm) {
                var m = String(hm || '').trim().match(/^(\d{1,2}):(\d{2})$/);
                if (!m) return null;
                var h = parseInt(m[1], 10), mn = parseInt(m[2], 10);
                return (h >= 0 && h <= 23 && mn >= 0 && mn <= 59) ? (h * 60 + mn) : null;
            };
            document.querySelectorAll('#wsStudioRundownList .ws-srd-row').forEach(function (r) {
                var t = (r.querySelector('.rd-t')?.value || '').trim();
                var sStr = (r.querySelector('.rd-s')?.value || '').trim();
                var eStr = (r.querySelector('.rd-e')?.value || '').trim();
                var sMin = toMin(sStr);
                var eMin = toMin(eStr);
                var rowBad = false;
                if (sMin !== null && eMin !== null) {
                    if (eMin < sMin) rowBad = true;
                    else totalMins += (eMin - sMin);
                }
                if (prevEndMin !== null && sMin !== null && sMin < prevEndMin) {
                    rowBad = true;
                }
                if (rowBad) hasConflict = true;
                r.classList.toggle('border-danger', rowBad);
                if (eMin !== null) prevEndMin = eMin;
                if (!t) return;
                arr.push({
                    start_time: sStr,
                    end_time: eStr,
                    title: t,
                    speaker: (r.querySelector('.rd-sp')?.value || '').trim(),
                    description: (r.querySelector('.rd-d')?.value || '').trim()
                });
            });
            var sumBar = document.getElementById('wsStudioRundownSummaryBar');
            var durEl = document.getElementById('wsStudioRundownDurTotal');
            var warnEl = document.getElementById('wsStudioRundownOverlapWarn');
            if (sumBar && durEl) {
                sumBar.classList.toggle('d-none', arr.length === 0 && totalMins === 0 && !hasConflict);
                var hrs = Math.floor(totalMins / 60), remM = totalMins % 60;
                var durTxt = totalMins > 0 ? ((hrs > 0 ? hrs + ' jam ' : '') + (remM > 0 ? remM + ' mnt' : '')) : '0 mnt';
                durEl.innerHTML = '<i class="far fa-clock text-primary me-1"></i>Total Sesi Aktif: <strong>' + arr.length + ' sesi</strong> &middot; Estimasi Durasi: <strong>' + durTxt.trim() + '</strong>';
            }
            if (warnEl) warnEl.classList.toggle('d-none', !hasConflict);
            hid.value = JSON.stringify(arr);
        }

        function updateRowDuration(row) {
            var badge = row.querySelector('.rd-dur-badge');
            if (!badge) return;
            var s = (row.querySelector('.rd-s')?.value || '').trim();
            var e = (row.querySelector('.rd-e')?.value || '').trim();
            var ms = s.match(/^(\d{1,2}):(\d{2})$/);
            var me = e.match(/^(\d{1,2}):(\d{2})$/);
            if (ms && me) {
                var mins = (parseInt(me[1], 10) * 60 + parseInt(me[2], 10)) - (parseInt(ms[1], 10) * 60 + parseInt(ms[2], 10));
                if (mins > 0) {
                    badge.textContent = mins + ' mnt';
                    badge.classList.remove('d-none');
                    return;
                }
            }
            badge.classList.add('d-none');
        }

        function addRow(it, insertAfterEl) {
            it = it || {};
            var row = document.createElement('div');
            row.className = 'row g-2 align-items-center ws-srd-row p-2 bg-light rounded-3 border';
            row.innerHTML =
                '<div class="col-6 col-md-2"><input type="text" inputmode="numeric" class="form-control form-control-sm rd-s font-monospace ws-ev-touch-input" maxlength="5" placeholder="09:45" value="' + (it.start_time || '').replace(/"/g, '&quot;') + '"></div>' +
                '<div class="col-6 col-md-2"><div class="d-flex align-items-center gap-1"><input type="text" inputmode="numeric" class="form-control form-control-sm rd-e font-monospace ws-ev-touch-input" maxlength="5" placeholder="10:00" value="' + (it.end_time || '').replace(/"/g, '&quot;') + '"><span class="badge bg-info-subtle text-info d-none rd-dur-badge text-nowrap" style="font-size:10px;"></span></div></div>' +
                '<div class="col-12 col-md-3"><input type="text" class="form-control form-control-sm rd-t ws-ev-touch-input" placeholder="Judul Sesi / Paparan (kosong = diabaikan)" value="' + (it.title || '').replace(/"/g, '&quot;') + '"></div>' +
                '<div class="col-12 col-md-3"><input type="text" class="form-control form-control-sm rd-sp ws-ev-touch-input" placeholder="Narasumber / Moderator" value="' + (it.speaker || '').replace(/"/g, '&quot;') + '"></div>' +
                '<div class="col-12 col-md-2 text-end text-nowrap">' +
                '  <button type="button" class="btn btn-xs btn-outline-secondary rounded-2 ws-srd-up" title="Geser Naik"><i class="fas fa-arrow-up"></i></button> ' +
                '  <button type="button" class="btn btn-xs btn-outline-secondary rounded-2 ws-srd-dn" title="Geser Turun"><i class="fas fa-arrow-down"></i></button> ' +
                '  <button type="button" class="btn btn-xs btn-outline-primary rounded-2 ws-srd-ins" title="Sisipkan di Bawah"><i class="fas fa-plus"></i></button> ' +
                '  <button type="button" class="btn btn-xs btn-outline-danger rounded-2 ws-srd-del" title="Hapus"><i class="fas fa-times"></i></button>' +
                '</div>' +
                '<div class="col-12"><input type="text" class="form-control form-control-sm rd-d ws-ev-touch-input" placeholder="Deskripsi singkat sesi..." value="' + (it.description || '').replace(/"/g, '&quot;') + '"></div>';
            row.querySelector('.ws-srd-del')?.addEventListener('click', function () { row.remove(); syncStudioRundownHidden(); });
            row.querySelector('.ws-srd-up')?.addEventListener('click', function () {
                if (row.previousElementSibling) { box.insertBefore(row, row.previousElementSibling); syncStudioRundownHidden(); }
            });
            row.querySelector('.ws-srd-dn')?.addEventListener('click', function () {
                if (row.nextElementSibling) { box.insertBefore(row.nextElementSibling, row); syncStudioRundownHidden(); }
            });
            row.querySelector('.ws-srd-ins')?.addEventListener('click', function () {
                addRow({ start_time: row.querySelector('.rd-e')?.value || '' }, row);
            });
            row.addEventListener('input', function () { updateRowDuration(row); syncStudioRundownHidden(); });
            updateRowDuration(row);
            if (insertAfterEl) insertAfterEl.after(row);
            else box.appendChild(row);
            syncStudioRundownHidden();
        }
        window.wsAddStudioRundown = function () { addRow({}); };
        function parseLocalDt(str) {
            if (!str) return null;
            var m = String(str).trim().match(/^(\d{4})-(\d{2})-(\d{2})[T\s](\d{2}):(\d{2})/);
            if (!m) {
                var d = new Date(str);
                return isNaN(d.getTime()) ? null : d;
            }
            return new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1, parseInt(m[3], 10), parseInt(m[4], 10), parseInt(m[5], 10), 0);
        }
        window.wsApplyStudioRundownTemplate = function () {
            var sDate = parseLocalDt(evStartStr) || new Date();
            var eDate = parseLocalDt(evEndStr) || new Date(sDate.getTime() + 7200000);
            if (eDate.getTime() <= sDate.getTime()) eDate = new Date(sDate.getTime() + 7200000);
            var pre = new Date(sDate.getTime() - 15 * 60000);
            var diffMs = eDate.getTime() - sDate.getTime();
            var closeStart = diffMs >= 30 * 60000 ? new Date(eDate.getTime() - 15 * 60000) : new Date(sDate.getTime() + Math.floor(diffMs * 0.75));
            var bodyMs = closeStart.getTime() - sDate.getTime();
            var fmt = function (d) { return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); };
            box.innerHTML = '';
            addRow({ start_time: fmt(pre), end_time: fmt(sDate), title: 'Pembukaan Ruang, Registrasi & Persiapan Peserta', speaker: 'Panitia Biro PBJ Setda Lampung', description: 'Peserta masuk ruangan lebih awal, registrasi ulang & uji teknis.' });
            if (bodyMs >= 60 * 60000) {
                var midDate = new Date(sDate.getTime() + Math.floor(bodyMs / 2));
                addRow({ start_time: fmt(sDate), end_time: fmt(midDate), title: 'Pemaparan Materi Pokok & Agenda Utama', speaker: 'Narasumber & Tim Fasilitator Ahli PBJ', description: 'Pemaparan materi utama sesuai topik kegiatan.' });
                addRow({ start_time: fmt(midDate), end_time: fmt(closeStart), title: 'Sesi Tanya Jawab, Diskusi & Pembahasan Teknis', speaker: 'Moderator & Seluruh Peserta', description: 'Konsultasi interaktif dan pendalaman materi bersama narasumber.' });
            } else {
                addRow({ start_time: fmt(sDate), end_time: fmt(closeStart), title: 'Pemaparan Materi Pokok & Diskusi Interaktif', speaker: 'Narasumber & Moderator PBJ', description: 'Pemaparan materi pokok serta sesi tanya jawab interaktif.' });
            }
            addRow({ start_time: fmt(closeStart), end_time: fmt(eDate), title: 'Penutupan & Pengisian Presensi Evaluasi', speaker: 'Moderator & Panitia Penyelenggara', description: 'Kesimpulan kegiatan, pengisian presensi dan penutupan resmi.' });
        };

        if (Array.isArray(init) && init.length) init.forEach(function (r) { addRow(r); });
        else addRow({});

        document.getElementById('wsRundownTabForm')?.addEventListener('submit', syncStudioRundownHidden);
    })();
    </script>

<?php elseif ($activeTab === 'materi'): ?>
    <div class="row g-3">
        <div class="col-lg-5">
            <form action="<?= route_to('workspace.admin.events.material.upload', $eventId) ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-4">
                <?= csrf_field() ?>
                <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-upload me-2 text-primary"></i><?= $isMeeting ? 'Unggah Bahan Rapat / Dokumen Pendukung' : 'Unggah Materi Tayang / Bahan Paparan' ?></h2>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Judul Bahan Tayang</label>
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Contoh: Slide Strategi Pengadaan E-Katalog v6">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Narasumber</label>
                    <input type="text" name="speaker" class="form-control form-control-sm" placeholder="Opsional...">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category" id="wsMatUploadCategory" class="form-select form-select-sm">
                        <?php if ($isMeeting): ?>
                            <option value="surat_undangan">Surat Undangan Rapat</option>
                            <option value="agenda_susunan">Agenda / Susunan Acara</option>
                            <option value="materi_paparan">Materi / Bahan Paparan</option>
                            <option value="dokumen_pendukung">Dokumen Pendukung / Draf</option>
                            <option value="virtual_background">Virtual Background (Zoom / Meet)</option>
                        <?php else: ?>
                            <option value="materi_tayang">Materi Tayang (Slide)</option>
                            <option value="modul_bimtek">Modul / Handout</option>
                            <option value="regulasi_pendukung">Regulasi Pendukung</option>
                            <option value="virtual_background">Virtual Background (Zoom / Meet)</option>
                        <?php endif; ?>
                    </select>
                    <div id="wsMatVbgHint" class="small text-info mt-1 d-none">
                        <i class="fas fa-image me-1"></i>Rekomendasi Virtual Background: rasio <strong>16:9 (1920&times;1080 px)</strong> format JPG/PNG/WEBP.
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">File Bahan Agenda (PDF, PPTX, DOCX, XLSX, atau Gambar PNG/JPG/WEBP) <span class="text-danger">*</span></label>
                    <input type="file" name="material_file" id="wsMatUploadFileInp" class="form-control form-control-sm" required accept=".pdf,.ppt,.pptx,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp">
                    <div id="wsMatImgPreviewWrap" class="mt-2 d-none">
                        <img id="wsMatImgPreview" src="" alt="Pratinjau Gambar" class="img-fluid rounded-2 border" style="max-height: 120px; object-fit: cover;">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Singkat</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Keterangan tambahan...">
                </div>
                <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-cloud-upload-alt me-1"></i><?= $isMeeting ? 'Unggah Bahan Rapat' : 'Unggah Materi' ?>
                </button>
            </form>
        </div>
        <div class="col-lg-7">
            <div class="wsh-panel p-3 h-100">
                <h2 class="h6 fw-bold text-navy mb-3"><?= $isMeeting ? 'Daftar Bahan &amp; Dokumen Rapat' : 'Daftar Materi Tersedia' ?> (<?= count($materials) ?>)</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 ws-mob-card-table" data-ws-title="Daftar Materi <?= esc($event['title'] ?? '', 'attr') ?>">
                        <thead>
                            <tr>
                                <th>Judul &amp; File</th>
                                <th>Kategori</th>
                                <th>Ukuran</th>
                                <th class="text-end" width="140">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($materials)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada bahan materi diunggah.</td></tr>
                            <?php else:
                                $catMetaMap = [
                                    'surat_undangan'     => ['label' => 'Surat Undangan Rapat', 'cls' => 'bg-danger-subtle text-danger'],
                                    'agenda_susunan'     => ['label' => 'Agenda / Susunan', 'cls' => 'bg-info-subtle text-info-emphasis'],
                                    'materi_paparan'     => ['label' => 'Materi / Paparan', 'cls' => 'bg-primary-subtle text-primary'],
                                    'dokumen_pendukung'  => ['label' => 'Dokumen Pendukung', 'cls' => 'bg-warning-subtle text-warning-emphasis'],
                                    'materi_tayang'      => ['label' => 'Materi Tayang', 'cls' => 'bg-primary-subtle text-primary'],
                                    'modul_bimtek'       => ['label' => 'Modul / Handout', 'cls' => 'bg-success-subtle text-success'],
                                    'regulasi_pendukung' => ['label' => 'Regulasi', 'cls' => 'bg-warning-subtle text-warning-emphasis'],
                                    'virtual_background' => ['label' => 'Virtual Background', 'cls' => 'bg-info-subtle text-info-emphasis'],
                                ];
                                foreach ($materials as $mt):
                                $mtExt    = strtolower((string) ($mt['extension'] ?? ''));
                                $mtCat    = (string) ($mt['category'] ?? 'materi_tayang');
                                $mtCatInf = $catMetaMap[$mtCat] ?? ['label' => ucfirst($mtCat), 'cls' => 'bg-light text-dark border'];
                                $isImgMat = in_array($mtExt, ['png', 'jpg', 'jpeg', 'webp'], true);
                            ?>
                                <tr>
                                    <td data-label="Judul &amp; File">
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($isImgMat && ! empty($mt['url'])): ?>
                                                <a href="<?= esc($mt['url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="rounded-2 overflow-hidden border flex-shrink-0" style="width:44px; height:32px; display:block;" title="Pratinjau Gambar">
                                                    <img src="<?= esc($mt['url'], 'attr') ?>" alt="<?= esc($mt['title'] ?? '', 'attr') ?>" class="w-100 h-100 object-fit-cover">
                                                </a>
                                            <?php endif; ?>
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-navy"><i class="<?= esc($mt['icon'] ?? 'fas fa-file', 'attr') ?> me-1"></i> <?= esc($mt['title'] ?? $mt['original_name']) ?></div>
                                                <div class="small text-muted">
                                                    <?= esc($mt['speaker'] ?: ($mt['original_name'] ?? '')) ?>
                                                    <?php if (! empty($mt['notes'])): ?>
                                                        &middot; <span class="fst-italic"><?= esc($mt['notes']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Kategori">
                                        <span class="badge <?= esc($mtCatInf['cls'], 'attr') ?> rounded-pill px-2 py-1 small"><?= esc($mtCatInf['label']) ?></span>
                                    </td>
                                    <td data-label="Ukuran" class="small text-muted"><?= esc($mt['size_human'] ?? '-') ?></td>
                                    <td data-label="Aksi" class="text-end text-nowrap">
                                        <?php if (($mtExt === 'pdf' || $isImgMat) && ! empty($mt['url'])): ?>
                                            <a href="<?= esc($mt['url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info rounded-2" title="<?= $isImgMat ? 'Lihat Gambar' : 'Preview PDF' ?>"><i class="fas fa-eye"></i></a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 ws-edit-mat-btn"
                                                title="Edit Info Materi"
                                                data-id="<?= (int) $mt['id'] ?>"
                                                data-title="<?= esc((string) ($mt['title'] ?? ''), 'attr') ?>"
                                                data-speaker="<?= esc((string) ($mt['speaker'] ?? ''), 'attr') ?>"
                                                data-category="<?= esc((string) ($mt['category'] ?? 'materi_tayang'), 'attr') ?>"
                                                data-notes="<?= esc((string) ($mt['notes'] ?? ''), 'attr') ?>">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <a href="<?= esc($mt['download_url'] ?? '#', 'attr') ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Unduh"><i class="fas fa-download"></i></a>
                                        <form action="<?= route_to('workspace.admin.events.material.delete', $eventId, $mt['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                                    data-confirm="Hapus file materi &quot;<?= esc($mt['title'] ?? $mt['original_name'], 'attr') ?>&quot;?"
                                                    data-title="Hapus Materi" data-type="danger" data-btn-text="Ya, Hapus">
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
        </div>
    </div>

    <div class="modal fade" id="wsEditMaterialModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="wsEditMaterialForm" action="" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header ws-modal-head--navy py-3 px-4">
                        <h5 class="modal-title h6 fw-bold mb-0"><i class="fas fa-pen me-2 text-warning"></i>Edit Informasi Materi</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Judul Bahan Tayang <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="wsEditMatTitle" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nama Narasumber</label>
                            <input type="text" name="speaker" id="wsEditMatSpeaker" class="form-control form-control-sm">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Kategori</label>
                            <select name="category" id="wsEditMatCategory" class="form-select form-select-sm">
                                <?php if (! empty($isMeeting)): ?>
                                    <option value="surat_undangan">Surat Undangan Rapat</option>
                                    <option value="agenda_susunan">Agenda / Susunan Acara</option>
                                    <option value="materi_paparan">Materi / Bahan Paparan</option>
                                    <option value="dokumen_pendukung">Dokumen Pendukung / Draf</option>
                                    <option value="virtual_background">Virtual Background (Zoom / Meet)</option>
                                <?php else: ?>
                                    <option value="materi_tayang">Materi Tayang (Slide)</option>
                                    <option value="modul_bimtek">Modul / Handout</option>
                                    <option value="regulasi_pendukung">Regulasi Pendukung</option>
                                    <option value="virtual_background">Virtual Background (Zoom / Meet)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Catatan Singkat</label>
                            <input type="text" name="notes" id="wsEditMatNotes" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2 px-4">
                        <button type="button" class="btn btn-sm btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var baseMatUrl = <?= json_encode(site_url('workspace/admin/event/' . $eventId . '/materi')) ?>;
        var modalEl = document.getElementById('wsEditMaterialModal');
        var modalForm = document.getElementById('wsEditMaterialForm');
        document.querySelectorAll('.ws-edit-mat-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (modalForm) modalForm.action = baseMatUrl + '/' + btn.dataset.id + '/ubah';
                document.getElementById('wsEditMatTitle').value = btn.dataset.title || '';
                document.getElementById('wsEditMatSpeaker').value = btn.dataset.speaker || '';
                document.getElementById('wsEditMatCategory').value = btn.dataset.category || 'materi_tayang';
                document.getElementById('wsEditMatNotes').value = btn.dataset.notes || '';
                if (modalEl && window.bootstrap) bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });
        });
        var upCat = document.getElementById('wsMatUploadCategory');
        var upHint = document.getElementById('wsMatVbgHint');
        var upFile = document.getElementById('wsMatUploadFileInp');
        var upPrevWrap = document.getElementById('wsMatImgPreviewWrap');
        var upPrevImg = document.getElementById('wsMatImgPreview');
        if (upCat && upHint) {
            var syncVbgHint = function () { upHint.classList.toggle('d-none', upCat.value !== 'virtual_background'); };
            upCat.addEventListener('change', syncVbgHint);
            syncVbgHint();
        }
        if (upFile && upPrevWrap && upPrevImg) {
            upFile.addEventListener('change', function (ev) {
                var f = ev.target.files && ev.target.files[0];
                if (!f || !/^image\//i.test(f.type || '')) {
                    upPrevWrap.classList.add('d-none');
                    upPrevImg.src = '';
                    return;
                }
                var r = new FileReader();
                r.onload = function (e) {
                    if (e.target && e.target.result) {
                        upPrevImg.src = e.target.result;
                        upPrevWrap.classList.remove('d-none');
                    }
                };
                r.readAsDataURL(f);
            });
        }
    });
    </script>

<?php elseif ($activeTab === 'assessment'): ?>
    <form id="wsEventAssessmentForm" action="<?= route_to('workspace.admin.events.assessment', $eventId) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="pre_test_data" id="wsPreTestJson" value="">
        <input type="hidden" name="post_test_data" id="wsPostTestJson" value="">
        <input type="hidden" name="self_paced_data" id="wsSelfPacedJson" value="">

        <div class="wsh-panel p-3 mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Jam Pelajaran (JP) pada E-Sertifikat</label>
                    <input type="number" name="jp" min="1" max="120" class="form-control form-control-sm" value="<?= (int) ($assessmentConfig['jp'] ?? 4) ?>">
                </div>
                <div class="col-md-9">
                    <div class="d-flex flex-wrap gap-2 small">
                        <span class="badge bg-info-subtle text-info px-3 py-2 text-wrap text-start">Pre-Test: <?= (int) ($assessmentStats['pre_test_count'] ?? 0) ?> peserta &middot; Rata-rata <?= $assessmentStats['pre_test_avg'] ?? 0 ?></span>
                        <span class="badge bg-primary-subtle text-primary px-3 py-2 text-wrap text-start">Post-Test: <?= (int) ($assessmentStats['post_test_count'] ?? 0) ?> peserta &middot; Lulus <?= (int) ($assessmentStats['post_test_passed'] ?? 0) ?> &middot; Rata-rata <?= $assessmentStats['post_test_avg'] ?? 0 ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <?php foreach (['pre_test' => ['label' => 'Pre-Test Diagnostik', 'cfg' => $preCfg], 'post_test' => ['label' => 'Post-Test Evaluasi Akhir', 'cfg' => $postCfg]] as $qKey => $qMeta): ?>
                <div class="col-lg-6">
                    <div class="wsh-panel p-3 h-100" data-quiz-box="<?= $qKey ?>">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                            <h2 class="h6 fw-bold text-navy mb-0"><?= esc($qMeta['label']) ?></h2>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input qz-enabled" type="checkbox" id="<?= $qKey ?>Enabled" <?= ! empty($qMeta['cfg']['enabled']) ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="<?= $qKey ?>Enabled">Aktif</label>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Judul</label>
                                <input type="text" class="form-control form-control-sm qz-title" value="<?= esc((string) ($qMeta['cfg']['title'] ?? $qMeta['label']), 'attr') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">Durasi (mnt)</label>
                                <input type="number" min="1" class="form-control form-control-sm qz-dur" value="<?= (int) ($qMeta['cfg']['duration_minutes'] ?? 15) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">Lulus (&ge;)</label>
                                <input type="number" min="1" max="100" class="form-control form-control-sm qz-pass" value="<?= (int) ($qMeta['cfg']['passing_score'] ?? 70) ?>">
                            </div>
                            <div class="col-12">
                                <input type="text" class="form-control form-control-sm qz-inst" placeholder="Instruksi pengerjaan..." value="<?= esc((string) ($qMeta['cfg']['instructions'] ?? ''), 'attr') ?>">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold text-navy">Daftar Soal Pilihan Ganda</span>
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-2 py-1 px-2 small" onclick="wsAddEventQuizQ('<?= $qKey ?>')">
                                <i class="fas fa-plus me-1"></i>Tambah Soal
                            </button>
                        </div>
                        <div class="qz-questions-list d-flex flex-column gap-2" id="<?= $qKey ?>QuestionsBox"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="wsh-panel p-3 p-md-4 mb-3" id="wsSelfPacedBox">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                <div>
                    <h2 class="h6 fw-bold text-navy mb-0">Mode Pembelajaran Mandiri (Self-Paced Pasca Event)</h2>
                    <p class="small text-muted mb-0">Izinkan peserta menonton rekaman paparan dan lulus Post-Test secara mandiri untuk mengklaim E-Sertifikat setelah event selesai.</p>
                </div>
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" id="spEnabled" <?= ! empty($spCfg['enabled']) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="spEnabled">Aktifkan Self-Paced</label>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Judul Rekaman</label>
                    <input type="text" id="spRecTitle" class="form-control form-control-sm" value="<?= esc((string) ($spCfg['recording_title'] ?? 'Rekaman Sesi Paparan Narasumber'), 'attr') ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">URL Rekaman (YouTube / Google Drive / Vimeo)</label>
                    <input type="url" id="spRecUrl" class="form-control form-control-sm" value="<?= esc((string) ($spCfg['recording_url'] ?? ''), 'attr') ?>" placeholder="https://youtube.com/watch?v=...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Skor Minimal Post-Test</label>
                    <input type="number" id="spMinScore" min="1" max="100" class="form-control form-control-sm" value="<?= (int) ($spCfg['min_post_test_score'] ?? 70) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Batas Waktu Klaim (Opsional)</label>
                    <input type="datetime-local" id="spExtUntil" class="form-control form-control-sm" value="<?= ! empty($spCfg['extended_until']) ? esc(date('Y-m-d\TH:i', strtotime((string) $spCfg['extended_until'])), 'attr') : '' ?>">
                </div>
                <div class="col-md-8 d-flex flex-wrap gap-4 align-items-end pb-1">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="spReqPre" <?= ! isset($spCfg['require_pre_test']) || ! empty($spCfg['require_pre_test']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="spReqPre">Wajib Pre-Test</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="spReqMat" <?= ! isset($spCfg['require_materials']) || ! empty($spCfg['require_materials']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="spReqMat">Wajib Materi</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="spReqPost" <?= ! isset($spCfg['require_post_test']) || ! empty($spCfg['require_post_test']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="spReqPost">Wajib Lulus Post-Test</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Instruksi Pembelajaran Mandiri</label>
                    <textarea id="spInstructions" rows="2" class="form-control form-control-sm"><?= esc((string) ($spCfg['instructions'] ?? '')) ?></textarea>
                </div>
                <div class="col-12 d-none" id="wsSelfPacedPostWarn">
                    <div class="alert alert-warning border-0 py-2 px-3 small mb-0 rounded-3">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <strong>Perhatian:</strong> Mode Self-Paced mewajibkan <strong>Lulus Post-Test</strong>, namun daftar soal Post-Test masih kosong atau belum diaktifkan. Tambahkan minimal 1 soal Post-Test agar peserta dapat mengklaim sertifikat mandiri.
                    </div>
                </div>
            </div>
        </div>

        <div class="text-end mb-4">
            <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"
                    data-confirm="Simpan seluruh konfigurasi JP, Pre-Test, Post-Test, dan Pembelajaran Mandiri (Self-Paced)?"
                    data-title="Simpan Pengaturan Evaluasi" data-type="info" data-btn-text="Ya, Simpan">
                <i class="fas fa-save me-1"></i>Simpan Semua Pengaturan Evaluasi
            </button>
        </div>
    </form>

    <?php $assessmentSubmissions = $assessmentSubmissions ?? []; ?>
    <div class="wsh-panel p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-chart-bar text-primary me-1"></i>Rekap Skor Individu Peserta (<?= count($assessmentSubmissions) ?>)</h2>
                <p class="small text-muted mb-0">Daftar nilai Pre-Test &amp; Post-Test terbaru dari seluruh peserta yang telah mengerjakan evaluasi.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table" data-ws-title="Rekap Skor Evaluasi <?= esc($event['title'] ?? '', 'attr') ?>">
                <thead>
                    <tr>
                        <th>Nama Peserta</th>
                        <th class="text-center">Pre-Test</th>
                        <th class="text-center">Post-Test</th>
                        <th class="text-center">Selisih</th>
                        <th class="text-end">Terakhir Dikirim</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assessmentSubmissions)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3 small">Belum ada peserta yang mengirimkan jawaban Pre-Test atau Post-Test.</td></tr>
                    <?php else: foreach ($assessmentSubmissions as $sub): ?>
                        <tr>
                            <td data-label="Nama Peserta">
                                <?php $subUid = (int) ($sub['user_id'] ?? 0); ?>
                                <?php if ($subUid > 0): ?>
                                    <button type="button" class="ws-user-trigger small text-start d-block" data-ws-user-id="<?= $subUid ?>" title="Lihat Detail Profil">
                                        <?= esc($sub['user_name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                    </button>
                                <?php else: ?>
                                    <div class="fw-semibold text-navy small"><?= esc($sub['user_name']) ?></div>
                                <?php endif; ?>
                                <div class="text-muted" style="font-size: 11px;"><?= esc($sub['user_email']) ?></div>
                            </td>
                            <td data-label="Pre-Test" class="text-center">
                                <?php if ($sub['pre_score'] !== null): ?>
                                    <span class="badge <?= $sub['pre_passed'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= (int) $sub['pre_score'] ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Post-Test" class="text-center">
                                <?php if ($sub['post_score'] !== null): ?>
                                    <span class="badge <?= $sub['post_passed'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>"><?= (int) $sub['post_score'] ?> <?= $sub['post_passed'] ? 'Lulus' : 'Belum' ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Selisih" class="text-center small fw-semibold">
                                <?php if ($sub['pre_score'] !== null && $sub['post_score'] !== null):
                                    $delta = (int) $sub['post_score'] - (int) $sub['pre_score'];
                                ?>
                                    <span class="<?= $delta >= 0 ? 'text-success' : 'text-danger' ?>"><?= ($delta >= 0 ? '+' : '') . $delta ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Terakhir Dikirim" class="text-end small text-muted">
                                <?= ! empty($sub['last_submitted_at']) ? date('d M Y H:i', strtotime((string) $sub['last_submitted_at'])) : '-' ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function () {
        var initPre  = <?= json_encode($preCfg['questions'] ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var initPost = <?= json_encode($postCfg['questions'] ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var qUid = 1;

        function buildQuestionCard(qType, item) {
            item = item || {};
            var opts = Array.isArray(item.options) ? item.options : ['', '', '', ''];
            while (opts.length < 4) opts.push('');
            var ans = Number(item.answer || 0);
            var gid = 'evq_' + (qUid++);
            var div = document.createElement('div');
            div.className = 'p-2 rounded-3 bg-light border ws-ev-qitem';
            var html =
                '<div class="d-flex gap-2 mb-2">' +
                '<input type="text" class="form-control form-control-sm q-text ws-ev-touch-input" placeholder="Tuliskan pertanyaan..." value="' + (item.question || '').replace(/"/g, '&quot;') + '">' +
                '<button type="button" class="btn btn-sm btn-outline-danger rounded-2 flex-shrink-0" style="min-width:40px;" onclick="this.closest(\'.ws-ev-qitem\').remove()"><i class="fas fa-trash"></i></button>' +
                '</div><div class="row g-2">';
            ['A', 'B', 'C', 'D'].forEach(function (ltr, idx) {
                html += '<div class="col-12 col-sm-6"><div class="input-group input-group-sm">' +
                    '<span class="input-group-text"><input type="radio" class="form-check-input mt-0 me-1 q-ans" name="' + gid + '" value="' + idx + '" ' + (ans === idx ? 'checked' : '') + '>' + ltr + '</span>' +
                    '<input type="text" class="form-control q-opt ws-ev-touch-input" placeholder="Opsi ' + ltr + '" value="' + (opts[idx] || '').replace(/"/g, '&quot;') + '">' +
                    '</div></div>';
            });
            html += '</div><div class="mt-2"><input type="text" class="form-control form-control-sm q-exp ws-ev-touch-input" placeholder="Pembahasan jawaban benar (opsional, tampil di review peserta)..." value="' + (item.explanation || '').replace(/"/g, '&quot;') + '"></div>';
            div.innerHTML = html;
            return div;
        }

        window.wsAddEventQuizQ = function (qType, item) {
            var box = document.getElementById(qType + 'QuestionsBox');
            if (box) box.appendChild(buildQuestionCard(qType, item));
        };

        initPre.forEach(function (q) { wsAddEventQuizQ('pre_test', q); });
        initPost.forEach(function (q) { wsAddEventQuizQ('post_test', q); });

        function syncSelfPacedWarning() {
            var warnEl = document.getElementById('wsSelfPacedPostWarn');
            if (!warnEl) return;
            var spOn = !!document.getElementById('spEnabled')?.checked;
            var reqPost = !!document.getElementById('spReqPost')?.checked;
            var postOn = !!document.getElementById('post_testEnabled')?.checked;
            var postQCount = document.querySelectorAll('#post_testQuestionsBox .ws-ev-qitem').length;
            warnEl.classList.toggle('d-none', !(spOn && reqPost && (!postOn || postQCount === 0)));
        }
        document.getElementById('wsEventAssessmentForm')?.addEventListener('change', syncSelfPacedWarning);
        document.getElementById('wsEventAssessmentForm')?.addEventListener('click', function () { setTimeout(syncSelfPacedWarning, 30); });
        syncSelfPacedWarning();

        function collectQuiz(qType) {
            var wrap = document.querySelector('[data-quiz-box="' + qType + '"]');
            if (!wrap) return {};
            var qs = [];
            wrap.querySelectorAll('.ws-ev-qitem').forEach(function (card) {
                var qt = (card.querySelector('.q-text')?.value || '').trim();
                if (!qt) return;
                var opts = [];
                var rawToCleanIdx = {};
                card.querySelectorAll('.q-opt').forEach(function (inp, rawIdx) {
                    var v = inp.value.trim();
                    if (v) {
                        rawToCleanIdx[rawIdx] = opts.length;
                        opts.push(v);
                    }
                });
                if (opts.length < 2) return;
                var checked = card.querySelector('.q-ans:checked');
                var rawAns = checked ? Number(checked.value) : 0;
                var ans = Object.prototype.hasOwnProperty.call(rawToCleanIdx, rawAns) ? rawToCleanIdx[rawAns] : 0;
                qs.push({ question: qt, options: opts, answer: ans, explanation: (card.querySelector('.q-exp')?.value || '').trim() });
            });
            return {
                enabled: !!wrap.querySelector('.qz-enabled')?.checked,
                title: (wrap.querySelector('.qz-title')?.value || '').trim(),
                duration_minutes: Number(wrap.querySelector('.qz-dur')?.value || 15),
                passing_score: Number(wrap.querySelector('.qz-pass')?.value || 70),
                instructions: (wrap.querySelector('.qz-inst')?.value || '').trim(),
                questions: qs
            };
        }

        document.getElementById('wsEventAssessmentForm')?.addEventListener('submit', function () {
            document.getElementById('wsPreTestJson').value  = JSON.stringify(collectQuiz('pre_test'));
            document.getElementById('wsPostTestJson').value = JSON.stringify(collectQuiz('post_test'));
            document.getElementById('wsSelfPacedJson').value = JSON.stringify({
                enabled: !!document.getElementById('spEnabled')?.checked,
                recording_title: (document.getElementById('spRecTitle')?.value || '').trim(),
                recording_url: (document.getElementById('spRecUrl')?.value || '').trim(),
                min_post_test_score: Number(document.getElementById('spMinScore')?.value || 70),
                extended_until: (document.getElementById('spExtUntil')?.value || '').trim() || null,
                require_pre_test: !!document.getElementById('spReqPre')?.checked,
                require_materials: !!document.getElementById('spReqMat')?.checked,
                require_post_test: !!document.getElementById('spReqPost')?.checked,
                instructions: (document.getElementById('spInstructions')?.value || '').trim()
            });
        });
    })();
    </script>

<?php elseif ($activeTab === 'presensi'): ?>
    <?php
    $attCode      = trim((string) ($event['attendance_code'] ?? ''));
    $attState     = (string) ($attendanceState ?? 'not_open');
    $stateBadge   = match ($attState) {
        'open'   => ['cls' => 'bg-success text-white', 'label' => 'STATUS: PRESENSI DIBUKA'],
        'closed' => ['cls' => 'bg-danger text-white', 'label' => 'STATUS: PRESENSI DITUTUP'],
        default  => ['cls' => 'bg-secondary text-white', 'label' => 'STATUS: BELUM DIBUKA'],
    };
    ?>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="wsh-panel p-4 h-100">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                    <div>
                        <h2 class="h6 fw-bold text-navy mb-1">Kontrol Kode Kehadiran &amp; Check-In Peserta</h2>
                        <p class="small text-muted mb-0">Scan QR Code atau bagikan tautan check-in langsung ke peserta untuk presensi otomatis.</p>
                    </div>
                </div>

                <div class="p-4 rounded-4 bg-light border text-center mb-3 mt-3">
                    <div class="small text-muted text-uppercase fw-semibold mb-1">Kode Presensi Event</div>
                    <div class="display-6 fw-bold font-monospace text-primary mb-2" id="wsAttendanceCodeDisplay"><?= esc($attCode !== '' ? $attCode : 'BELUM ADA') ?></div>
                    <div class="mb-2">
                        <span class="badge <?= esc($stateBadge['cls'], 'attr') ?> rounded-pill px-3 py-1">
                            <?= esc($stateBadge['label']) ?>
                        </span>
                    </div>
                    <?php if (! empty($checkinDirectUrl)): ?>
                        <div class="mt-2 pt-2 border-top small">
                            <span class="text-muted d-block mb-1">Tautan Auto Check-In QR:</span>
                            <code class="d-inline-block bg-white px-2 py-1 rounded border text-break user-select-all" id="wsCheckinUrlInline"><?= esc($checkinDirectUrl) ?></code>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($event['attendance_open_at']) || ! empty($event['attendance_close_at'])): ?>
                        <div class="mt-2 pt-2 border-top small text-muted">
                            <?php if (! empty($event['attendance_open_at'])): ?>
                                <span class="d-inline-block me-2"><i class="far fa-clock me-1 text-success"></i>Buka: <strong><?= esc(date('d M Y, H:i', strtotime((string) $event['attendance_open_at']))) ?> WIB</strong></span>
                            <?php endif; ?>
                            <?php if (! empty($event['attendance_close_at'])): ?>
                                <span class="d-inline-block"><i class="far fa-clock me-1 text-danger"></i>Tutup: <strong><?= esc(date('d M Y, H:i', strtotime((string) $event['attendance_close_at']))) ?> WIB</strong></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <?php if ($attCode !== ''): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsEventPresenterModal">
                            <i class="fas fa-desktop me-1"></i>Tampilkan Presenter Pop-Up
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" onclick="wsCopyPresensiLink(this)">
                            <i class="fas fa-copy me-1"></i>Salin Tautan
                        </button>
                    <?php endif; ?>
                    <form action="<?= route_to('workspace.admin.events.attendance.open', $eventId) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-success rounded-3 fw-semibold"
                                data-confirm="Buka sesi presensi sekarang agar peserta dapat melakukan check-in?"
                                data-title="Buka Presensi" data-type="success" data-btn-text="Ya, Buka Presensi">
                            <i class="fas fa-door-open me-1"></i>Buka Presensi
                        </button>
                    </form>
                    <form action="<?= route_to('workspace.admin.events.attendance.close', $eventId) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-warning rounded-3 fw-semibold"
                                data-confirm="Tutup sesi presensi? Peserta tidak akan bisa check-in lagi menggunakan kode."
                                data-title="Tutup Presensi" data-type="warning" data-btn-text="Ya, Tutup">
                            <i class="fas fa-lock me-1"></i>Tutup Presensi
                        </button>
                    </form>
                    <form action="<?= route_to('workspace.admin.events.attendance.generate', $eventId) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold"
                                data-confirm="Generate kode acak baru untuk presensi event ini? Kode lama tidak berlaku lagi."
                                data-title="Generate Ulang Kode" data-type="warning" data-btn-text="Ya, Generate">
                            <i class="fas fa-sync-alt me-1"></i><?= $attCode !== '' ? 'Generate Kode Baru' : 'Buat Kode Presensi' ?>
                        </button>
                    </form>
                    <?php if ($attState === 'open'): ?>
                        <form action="<?= route_to('workspace.admin.events.attendance.remind', $eventId) ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-success rounded-3 fw-semibold"
                                    data-confirm="Kirim notifikasi pengingat presensi kepada seluruh peserta terdaftar yang belum check-in?"
                                    data-title="Kirim Pengingat Presensi" data-type="info" data-btn-text="Ya, Kirim Pengingat">
                                <i class="fas fa-bell me-1"></i>Ingatkan Peserta
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <hr class="my-3">
                <form action="<?= route_to('workspace.admin.events.attendance.schedule', $eventId) ?>" method="post" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <div class="col-12">
                        <span class="small fw-bold text-navy"><i class="fas fa-calendar-check me-1 text-primary"></i>Atur Jadwal Presensi Terjadwal &amp; Kode Custom</span>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small text-muted mb-1">Buka Presensi</label>
                        <input type="datetime-local" name="attendance_open_at" class="form-control form-control-sm"
                               value="<?= ! empty($event['attendance_open_at']) ? esc(date('Y-m-d\TH:i', strtotime((string) $event['attendance_open_at'])), 'attr') : '' ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small text-muted mb-1">Tutup Presensi</label>
                        <input type="datetime-local" name="attendance_close_at" id="wsAttCloseAtInp" class="form-control form-control-sm"
                               value="<?= ! empty($event['attendance_close_at']) ? esc(date('Y-m-d\TH:i', strtotime((string) $event['attendance_close_at'])), 'attr') : '' ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small text-muted mb-1">Kode Custom (Opsional)</label>
                        <input type="text" name="custom_attendance_code" class="form-control form-control-sm text-uppercase font-monospace"
                               maxlength="32" pattern="[A-Za-z0-9\-]{4,32}" placeholder="<?= esc($attCode ?: 'Misal: PBJ-2026-01', 'attr') ?>">
                    </div>
                    <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                        <span class="small text-muted" style="font-size: 11px;">Kosongkan <em>Tutup Presensi</em> lalu simpan agar sesi tetap buka hingga ditutup manual.</span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-2"
                                    onclick="var el=document.getElementById('wsAttCloseAtInp'); if(el){ el.value=''; }" title="Kosongkan batas tutup presensi">
                                <i class="fas fa-eraser me-1"></i>Kosongkan Tutup
                            </button>
                            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold">
                                <i class="fas fa-save me-1"></i>Simpan Jadwal Presensi
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="wsh-panel p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="h6 fw-bold text-navy mb-0">Ringkasan Kehadiran &amp; Alur Auto-Direct QR</h2>
                </div>
                <div class="row g-2 mt-1 mb-3">
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-primary-subtle text-primary text-center">
                            <div class="h4 fw-bold mb-0"><?= (int) ($regStats['confirmed'] ?? 0) ?></div>
                            <div class="small">Terdaftar Disetujui</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-success-subtle text-success text-center">
                            <div class="h4 fw-bold mb-0"><?= (int) ($regStats['attended'] ?? 0) ?></div>
                            <div class="small">Tercatat Hadir</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-warning-subtle text-warning text-center">
                            <div class="h4 fw-bold mb-0"><?= (int) ($regStats['waitlist'] ?? 0) ?></div>
                            <div class="small">Antrean Waitlist</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-info-subtle text-info text-center">
                            <div class="h4 fw-bold mb-0"><?= (int) ($regStats['certified'] ?? 0) ?></div>
                            <div class="small">Sertifikat Terbit</div>
                        </div>
                    </div>
                </div>
                <div class="p-3 rounded-3 bg-light border small">
                    <div class="fw-bold text-navy mb-1"><i class="fas fa-route text-primary me-1"></i>Alur Check-In Otomatis via QR / Tautan</div>
                    <ol class="mb-0 ps-3 text-muted">
                        <li><strong>Belum Login:</strong> Diarahkan ke Login, lalu otomatis kembali ke rute check-in event ini.</li>
                        <li><strong>Sudah Terdaftar:</strong> Check-in otomatis tercatat (<em>Hadir</em>) dan masuk ke <em>Status Peserta Event</em>.</li>
                        <li><strong>Belum Terdaftar:</strong> Otomatis diarahkan ke halaman <em>Detail Event Landing Page</em> untuk daftar, lalu lanjut check-in.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <?php
    $liveStatsUrl = route_to('workspace.admin.events.attendance.live', $eventId);
    echo view('main/workspace/pages/admin/event/_presenter_modal', [
        'event'              => $event,
        'attCode'            => $attCode,
        'attendanceState'    => $attState,
        'stateBadge'         => $stateBadge,
        'attendanceSnapshot' => $attendanceSnapshot ?? [],
        'checkinDirectUrl'   => $checkinDirectUrl ?? '',
        'presenterQrDataUri' => $presenterQrDataUri ?? '',
        'liveStatsUrl'       => $liveStatsUrl,
        'jpValue'            => (int) ($assessmentConfig['jp'] ?? 4),
        'meetingPlatform'    => $meetingPlatform ?? null,
    ]);
    ?>

<?php elseif ($activeTab === 'peserta'): ?>
    <div class="wsh-panel p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Peserta Terdaftar &amp; Status Registrasi (<span id="wsEvRegVisCount"><?= count($registrations) ?></span>)</h2>
            <p class="small text-muted mb-0">Promosikan antrean waitlist, tandai kehadiran manual (Hadir/Izin/Absen), cetak roster, dan terbitkan E-Sertifikat batch.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsAddParticipantModal">
                <i class="fas fa-user-plus me-1"></i>Tambah Peserta
            </button>
            <?php if ((int) ($regStats['waitlist'] ?? 0) > 0): ?>
                <form action="<?= route_to('workspace.admin.events.peserta.bulk-approve', $eventId) ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-warning rounded-3 px-3 fw-semibold"
                            data-confirm="Setujui seluruh <?= (int) $regStats['waitlist'] ?> peserta dalam antrean waitlist?"
                            data-title="Setujui Semua Waitlist" data-type="success" data-btn-text="Ya, Setujui Semua">
                        <i class="fas fa-user-check me-1"></i>Approve Waitlist (<?= (int) $regStats['waitlist'] ?>)
                    </button>
                </form>
            <?php endif; ?>
            <a href="<?= route_to('workspace.admin.events.peserta.export-csv', $eventId) ?>" class="btn btn-sm btn-outline-success rounded-3 px-3 fw-semibold">
                <i class="fas fa-file-csv me-1"></i>Ekspor CSV
            </a>
            <a href="<?= route_to('workspace.admin.events.roster.print', $eventId) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold">
                <i class="fas fa-print me-1"></i>Cetak Daftar Hadir
            </a>
            <?php if ($isFullAdmin): ?>
                <a href="<?= route_to('workspace.admin.certificates.batch') ?>?tab=event&amp;event_id=<?= $eventId ?>" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                    <i class="fas fa-layer-group me-1"></i>Terbitkan via Kelola Sertifikat (Progress)
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="wsh-panel p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom small text-muted">
            <div>
                Ringkasan: <strong class="text-success"><?= (int) ($regStats['attended'] ?? 0) ?></strong> Hadir &middot;
                <strong><?= (int) ($regStats['confirmed'] ?? 0) ?></strong> Terdaftar &middot;
                <strong><?= (int) ($regStats['waitlist'] ?? 0) ?></strong> Waitlist
            </div>
            <form id="wsBulkAttForm" action="<?= route_to('workspace.admin.events.peserta.bulk-attendance', $eventId) ?>" method="post" class="d-inline-flex flex-wrap align-items-center gap-2 d-none ws-mob-sticky-bar ws-ev-bulk-dock">
                <?= csrf_field() ?>
                <div id="wsBulkAttInputs"></div>
                <select name="bulk_attendance_status" class="form-select form-select-sm ws-ev-touch-input" style="width: auto; min-width: 120px;">
                    <option value="present" selected>Tandai Hadir</option>
                    <option value="excused">Tandai Izin</option>
                    <option value="absent">Tandai Tidak Hadir</option>
                </select>
                <button type="submit" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold" style="min-height: 38px;"
                        data-confirm="Terapkan status presensi terpilih untuk seluruh peserta yang dicentang?"
                        data-title="Presensi Massal" data-type="success" data-btn-text="Ya, Terapkan">
                    <i class="fas fa-check-double me-1"></i>Terapkan (<span id="wsBulkSelCount">0</span>)
                </button>
            </form>
        </div>

        <div class="d-flex flex-wrap gap-1 mb-2 pb-2 border-bottom" id="wsEvRegFilterPills">
            <button type="button" class="btn btn-xs btn-primary rounded-pill px-3 fw-semibold ws-ev-reg-pill" data-filter="all">Semua (<?= count($registrations) ?>)</button>
            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3 fw-semibold ws-ev-reg-pill" data-filter="present">Hadir (<?= (int) ($regStats['attended'] ?? 0) ?>)</button>
            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3 fw-semibold ws-ev-reg-pill" data-filter="unattended">Belum Hadir</button>
            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3 fw-semibold ws-ev-reg-pill" data-filter="waitlist">Waitlist (<?= (int) ($regStats['waitlist'] ?? 0) ?>)</button>
            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-3 fw-semibold ws-ev-reg-pill" data-filter="guest">Manual Non-Akun</button>
        </div>
        <div class="d-md-none d-flex align-items-center justify-content-between gap-2 mb-2 px-2 py-2 bg-light rounded-3 border">
            <label class="d-inline-flex align-items-center gap-2 small fw-semibold text-navy m-0">
                <input type="checkbox" id="wsEvRegSelectAllMob" class="form-check-input m-0">
                <span>Pilih Semua Terlihat</span>
            </label>
            <span class="small text-muted">Presensi Massal</span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table" id="wsEvRegTable" data-page-size="25" data-ws-title="Daftar Peserta <?= esc($event['title'] ?? '', 'attr') ?>">
                <thead>
                    <tr>
                        <th width="34"><input type="checkbox" id="wsEvRegSelectAll" class="form-check-input" title="Pilih Semua Terlihat"></th>
                        <th>Nama Peserta</th>
                        <th>Status Kanonik</th>
                        <th>Pre / Post</th>
                        <th>Presensi Manual</th>
                        <th>Sertifikat</th>
                        <th class="text-end" width="210">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registrations)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada peserta mendaftar pada event ini.</td></tr>
                    <?php else:
                        $submissionByUserId = $submissionByUserId ?? [];
                        foreach ($registrations as $r):
                            $cKey      = (string) ($r['canonical_status'] ?? 'waitlist');
                            $attSt     = strtolower((string) ($r['attendance_status'] ?? ''));
                            $rUid      = (int) ($r['user_id'] ?? 0);
                            $uSub      = $rUid > 0 ? ($submissionByUserId[$rUid] ?? null) : null;
                            $isUnatt   = in_array($cKey, ['confirmed', 'promoted'], true);
                            $isReadyCt = ($rUid > 0 && $attSt === 'present' && empty($r['certificate_number']));
                            $searchVal = strtolower(($r['user_name'] ?? '') . ' ' . ($r['guest_name'] ?? '') . ' ' . ($r['user_email'] ?? '') . ' ' . ($r['guest_email'] ?? '') . ' ' . ($r['username'] ?? '') . ' ' . ($r['certificate_number'] ?? ''));
                    ?>
                        <tr class="ws-ev-reg-row"
                            data-att="<?= esc($attSt ?: 'none', 'attr') ?>"
                            data-canon="<?= esc($cKey, 'attr') ?>"
                            data-guest="<?= $rUid <= 0 ? '1' : '0' ?>">
                            <td class="no-export" data-label="Pilih">
                                <input type="checkbox" class="form-check-input ws-ev-reg-chk" value="<?= (int) $r['id'] ?>" aria-label="Pilih peserta">
                            </td>
                            <td data-label="Nama Peserta">
                                <?php $rUid = (int) ($r['user_id'] ?? 0); $rName = $r['user_name'] ?: ($r['guest_name'] ?? 'Peserta'); ?>
                                <?php if ($rUid > 0): ?>
                                    <button type="button" class="ws-user-trigger text-start" data-ws-user-id="<?= $rUid ?>" title="Lihat Detail Profil">
                                        <?= esc($rName) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                    </button>
                                <?php else: ?>
                                    <div class="fw-bold text-navy">
                                        <?= esc($rName) ?>
                                        <span class="badge bg-secondary-subtle text-dark border ms-1" style="font-size:10px;">Manual (Non-Akun)</span>
                                    </div>
                                <?php endif; ?>
                                <div class="small text-muted"><?= esc($r['user_email'] ?: ($r['guest_email'] ?? '-')) ?></div>
                            </td>
                            <td data-label="Status Kanonik">
                                <span class="badge <?= esc(\App\Services\Communication\EventRegistrationStatus::badgeClass($cKey), 'attr') ?>">
                                    <?= esc(\App\Services\Communication\EventRegistrationStatus::shortLabel($cKey)) ?>
                                </span>
                                <?php if ($attSt === 'excused'): ?>
                                    <span class="badge bg-info-subtle text-info ms-1">Izin</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Pre / Post" class="small text-nowrap" data-order="<?= $uSub ? (int) ($uSub['post_score'] ?? $uSub['pre_score'] ?? -1) : -1 ?>">
                                <?php if ($uSub): ?>
                                    <span class="badge bg-light text-dark border">Pre: <?= $uSub['pre_score'] !== null ? (int) $uSub['pre_score'] : '-' ?></span>
                                    <span class="badge <?= ! empty($uSub['post_passed']) ? 'bg-success-subtle text-success' : 'bg-light text-dark border' ?>">Post: <?= $uSub['post_score'] !== null ? (int) $uSub['post_score'] : '-' ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Presensi Manual">
                                <div class="d-inline-flex gap-1 ws-mob-att-segments">
                                    <form action="<?= route_to('workspace.admin.events.registration.attendance', $eventId, $r['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="attendance_status" value="present">
                                        <button type="submit" class="btn btn-xs <?= $attSt === 'present' ? 'btn-success' : 'btn-outline-success' ?> rounded-2 py-1 px-2 small" title="Tandai Hadir">
                                            <i class="fas fa-check"></i> Hadir
                                        </button>
                                    </form>
                                    <form action="<?= route_to('workspace.admin.events.registration.attendance', $eventId, $r['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="attendance_status" value="excused">
                                        <button type="submit" class="btn btn-xs <?= $attSt === 'excused' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?> rounded-2 py-1 px-2 small" title="Tandai Izin">
                                            Izin
                                        </button>
                                    </form>
                                    <form action="<?= route_to('workspace.admin.events.registration.attendance', $eventId, $r['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="attendance_status" value="absent">
                                        <button type="submit" class="btn btn-xs <?= $attSt === 'absent' ? 'btn-danger' : 'btn-outline-secondary' ?> rounded-2 py-1 px-2 small" title="Tandai Tidak Hadir">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td data-label="Sertifikat" class="small">
                                <?php if (! empty($r['certificate_number'])): ?>
                                    <span class="badge bg-success-subtle text-success"><?= esc($r['certificate_number']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">Belum terbit</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Aksi" class="text-end">
                                <div class="d-inline-flex flex-wrap align-items-center justify-content-end gap-1">
                                    <?php if ($rUid <= 0): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-2 ws-mtg-edit-guest-btn"
                                                data-action="<?= esc(route_to('workspace.admin.events.peserta.update-manual', $eventId, (int) $r['id']), 'attr') ?>"
                                                data-guest-name="<?= esc((string) ($r['guest_name'] ?? $rName), 'attr') ?>"
                                                data-guest-identifier="<?= esc((string) ($r['guest_identifier'] ?? ''), 'attr') ?>"
                                                data-guest-email="<?= esc((string) ($r['guest_email'] ?? ''), 'attr') ?>"
                                                data-guest-phone="<?= esc((string) ($r['guest_phone'] ?? ''), 'attr') ?>"
                                                data-institution="<?= esc((string) ($r['attendance_institution'] ?? ''), 'attr') ?>"
                                                data-position="<?= esc((string) ($r['attendance_position'] ?? ''), 'attr') ?>"
                                                data-invitation-status="<?= esc((string) ($r['invitation_status'] ?? 'general'), 'attr') ?>"
                                                data-reason="<?= esc((string) ($r['participation_reason'] ?? ''), 'attr') ?>"
                                                title="Edit Data Peserta Non-Akun">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    <?php endif; ?>
                                    <form action="<?= route_to('workspace.admin.events.registration.status', $eventId, $r['id']) ?>" method="post" class="d-inline-flex gap-1">
                                        <?= csrf_field() ?>
                                        <select name="status" class="form-select form-select-sm ws-ev-touch-input" style="width:130px;">
                                            <?php foreach (\App\Services\Communication\EventRegistrationStatus::options() as $optVal => $optLbl): ?>
                                                <option value="<?= esc($optVal, 'attr') ?>" <?= $cKey === $optVal ? 'selected' : '' ?>><?= esc($optLbl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary rounded-2"
                                                data-confirm="Ubah status registrasi peserta ini?" data-title="Ubah Status Peserta" data-type="warning" data-btn-text="Simpan">
                                            Simpan
                                        </button>
                                    </form>
                                    <form action="<?= route_to('workspace.admin.events.peserta.delete', $eventId, (int) $r['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                                data-confirm="Hapus entri peserta &quot;<?= esc($rName, 'attr') ?>&quot; dari event ini?" data-title="Hapus Peserta" data-type="danger" data-btn-text="Hapus" title="Hapus Peserta">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

<?php if ($activeTab === 'peserta' || ($isMeeting && $activeTab === 'daftar_hadir')): ?>
    <div class="modal fade" id="wsAddParticipantModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content rounded-4 border-0 shadow">
                <form action="<?= route_to('workspace.admin.events.peserta.add', $eventId) ?>" method="post" id="wsAddParticipantForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="entry_mode" id="wsAddEntryMode" value="user">
                    <div class="modal-header ws-modal-head--navy py-3 px-4">
                        <h5 class="modal-title h6 fw-bold mb-0"><i class="fas fa-user-plus me-2 text-warning"></i><?= $isMeeting ? 'Tambah Peserta Kehadiran Rapat' : 'Tambah Peserta ke Event' ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-3 gap-1" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button type="button" class="nav-link active small fw-semibold py-2 ws-add-mode-btn" data-mode="user">
                                    <i class="fas fa-user-check me-1"></i>Akun Terdaftar Begawi
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button type="button" class="nav-link small fw-semibold py-2 ws-add-mode-btn" data-mode="guest">
                                    <i class="fas fa-user-edit me-1"></i>Manual (Non-Akun Begawi)
                                </button>
                            </li>
                        </ul>

                        <div id="wsAddPaneUser">
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Cari Pengguna Terdaftar</label>
                                <input type="search" id="wsAddUserSearch" class="form-control form-control-sm ws-ev-touch-input mb-1" placeholder="Ketik nama / email / username (cari di seluruh akun)...">
                                <div id="wsAddUserHint" class="text-muted mb-2" style="font-size: 11px;">Ketik kata kunci untuk mencari seluruh pengguna aktif di server.</div>
                                <select name="user_id" id="wsAddUserSelect" class="form-select form-select-sm ws-ev-touch-input" size="6" required>
                                    <?php foreach (($availableUsers ?? []) as $au): ?>
                                        <option value="<?= (int) $au['id'] ?>" data-search="<?= esc(strtolower(($au['name'] ?? '') . ' ' . ($au['email'] ?? '') . ' ' . ($au['username'] ?? '')), 'attr') ?>">
                                            <?= esc($au['name'] ?: $au['username']) ?> (<?= esc($au['email'] ?? '-') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-check form-switch mt-3">
                                <input class="form-check-input" type="checkbox" name="mark_present" value="1" id="wsAddMarkPresent" <?= $isMeeting ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="wsAddMarkPresent">Sekaligus Tandai Hadir (Presensi Present)</label>
                            </div>
                        </div>

                        <div id="wsAddPaneGuest" class="d-none">
                            <div class="alert alert-info py-2 px-3 small mb-3">
                                <i class="fas fa-info-circle me-1"></i>Gunakan tab ini untuk mencatat peserta tamu, narasumber eksternal, atau perwakilan OPD yang <strong>belum memiliki akun BEGAWI</strong> langsung ke daftar hadir.
                            </div>
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-1">Nama Lengkap Peserta <span class="text-danger">*</span></label>
                                    <input type="text" name="guest_name" id="wsGuestNameInput" class="form-control form-control-sm ws-ev-touch-input" placeholder="Misal: Ir. Ahmad Wijaya, MT">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Instansi / OPD / Lembaga</label>
                                    <input type="text" name="attendance_institution" class="form-control form-control-sm ws-ev-touch-input" placeholder="Misal: Inspektorat Prov. Lampung">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Jabatan / Peran</label>
                                    <input type="text" name="attendance_position" class="form-control form-control-sm ws-ev-touch-input" placeholder="Misal: Inspektur Pembantu / Tamu">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">NIP / Identitas</label>
                                    <input type="text" name="guest_identifier" class="form-control form-control-sm ws-ev-touch-input" placeholder="Opsional">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Email</label>
                                    <input type="email" name="guest_email" class="form-control form-control-sm ws-ev-touch-input" placeholder="Opsional">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">No. HP / WA</label>
                                    <input type="text" name="guest_phone" class="form-control form-control-sm ws-ev-touch-input" placeholder="Opsional">
                                </div>
                                <div class="col-md-<?= $isMeeting ? '6' : '12' ?>">
                                    <label class="form-label small fw-semibold mb-1">Status Kehadiran</label>
                                    <select name="attendance_status" class="form-select form-select-sm ws-ev-touch-input">
                                        <option value="present" selected>Hadir (Tercatat Presensi)</option>
                                        <option value="registered">Terdaftar Saja (Belum Hadir)</option>
                                    </select>
                                </div>
                                <?php if ($isMeeting): ?>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Kategori Undangan</label>
                                        <select name="invitation_status" class="form-select form-select-sm ws-ev-touch-input">
                                            <option value="auto">Otomatis (Cocokkan Undangan Manual)</option>
                                            <option value="invited_manual">Undangan Manual Resmi</option>
                                            <option value="uninvited">Di Luar Undangan (Tambahan)</option>
                                            <option value="general">Peserta Umum Rapat</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold mb-1">Keterangan / Alasan Keikutsertaan</label>
                                        <input type="text" name="participation_reason" class="form-control form-control-sm ws-ev-touch-input" placeholder="Opsional: Mewakili Kepala Dinas / Undangan Lisan">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2 px-4">
                        <button type="button" class="btn btn-sm btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold" id="wsAddParticipantSubmitBtn">Daftarkan Peserta</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="wsMtgEditGuestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content rounded-4 border-0 shadow">
                <form action="" method="post" id="wsMtgEditGuestForm">
                    <?= csrf_field() ?>
                    <div class="modal-header ws-modal-head--navy py-3 px-4">
                        <h5 class="modal-title h6 fw-bold mb-0"><i class="fas fa-user-edit me-2 text-warning"></i>Edit Data Peserta Manual (Non-Akun)</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1">Nama Lengkap Peserta <span class="text-danger">*</span></label>
                                <input type="text" name="guest_name" id="wsEditGuestName" class="form-control form-control-sm ws-ev-touch-input" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Instansi / OPD / Lembaga</label>
                                <input type="text" name="attendance_institution" id="wsEditGuestInst" class="form-control form-control-sm ws-ev-touch-input">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Jabatan / Peran</label>
                                <input type="text" name="attendance_position" id="wsEditGuestPos" class="form-control form-control-sm ws-ev-touch-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold mb-1">NIP / Identitas</label>
                                <input type="text" name="guest_identifier" id="wsEditGuestId" class="form-control form-control-sm ws-ev-touch-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold mb-1">Email</label>
                                <input type="email" name="guest_email" id="wsEditGuestEmail" class="form-control form-control-sm ws-ev-touch-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold mb-1">No. HP / WA</label>
                                <input type="text" name="guest_phone" id="wsEditGuestPhone" class="form-control form-control-sm ws-ev-touch-input">
                            </div>
                            <?php if ($isMeeting): ?>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-1">Kategori Undangan</label>
                                    <select name="invitation_status" id="wsEditGuestInvStat" class="form-select form-select-sm ws-ev-touch-input">
                                        <option value="invited_manual">Undangan Manual Resmi</option>
                                        <option value="uninvited">Di Luar Undangan (Tambahan)</option>
                                        <option value="general">Peserta Umum Rapat</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-1">Keterangan / Alasan</label>
                                    <input type="text" name="participation_reason" id="wsEditGuestReason" class="form-control form-control-sm ws-ev-touch-input">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2 px-4">
                        <button type="button" class="btn btn-sm btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var addModalEl = document.getElementById('wsAddParticipantModal');
        var addFormEl  = document.getElementById('wsAddParticipantForm');
        var modeBtns   = Array.from(document.querySelectorAll('.ws-add-mode-btn'));
        var modeHidden = document.getElementById('wsAddEntryMode');
        var paneUser   = document.getElementById('wsAddPaneUser');
        var paneGuest  = document.getElementById('wsAddPaneGuest');
        var uSel       = document.getElementById('wsAddUserSelect');
        var gName      = document.getElementById('wsGuestNameInput');
        var submitBtn  = document.getElementById('wsAddParticipantSubmitBtn');
        function togglePaneControls(pane, enabled) {
            if (!pane) return;
            pane.querySelectorAll('input, select, textarea').forEach(function (el) {
                el.disabled = !enabled;
            });
        }
        function setAddMode(mode) {
            if (modeHidden) modeHidden.value = mode;
            modeBtns.forEach(function (b) {
                b.classList.toggle('active', b.getAttribute('data-mode') === mode);
            });
            if (paneUser) paneUser.classList.toggle('d-none', mode !== 'user');
            if (paneGuest) paneGuest.classList.toggle('d-none', mode !== 'guest');
            togglePaneControls(paneUser, mode === 'user');
            togglePaneControls(paneGuest, mode === 'guest');
            if (uSel) uSel.required = (mode === 'user');
            if (gName) gName.required = (mode === 'guest');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = mode === 'guest' ? 'Simpan Peserta Manual' : 'Daftarkan Peserta';
            }
        }
        setAddMode('user');
        modeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setAddMode(btn.getAttribute('data-mode') || 'user');
            });
        });
        if (addModalEl) {
            addModalEl.addEventListener('show.bs.modal', function (ev) {
                var defMode = ev.relatedTarget && ev.relatedTarget.getAttribute ? (ev.relatedTarget.getAttribute('data-default-mode') || 'user') : 'user';
                setAddMode(defMode);
            });
            addModalEl.addEventListener('hidden.bs.modal', function () {
                if (addFormEl) addFormEl.reset();
                setAddMode('user');
            });
        }
        if (addFormEl) {
            addFormEl.addEventListener('submit', function () {
                if (submitBtn && !submitBtn.disabled) {
                    setTimeout(function () { submitBtn.disabled = true; }, 10);
                }
            });
        }

        document.addEventListener('click', function (ev) {
            var eBtn = ev.target && ev.target.closest ? ev.target.closest('.ws-mtg-edit-guest-btn') : null;
            if (!eBtn) return;
            var frm = document.getElementById('wsMtgEditGuestForm');
            if (frm) frm.action = eBtn.getAttribute('data-action') || '';
            var setVal = function (id, val) { var el = document.getElementById(id); if (el) el.value = val || ''; };
            setVal('wsEditGuestName', eBtn.getAttribute('data-guest-name'));
            setVal('wsEditGuestInst', eBtn.getAttribute('data-institution'));
            setVal('wsEditGuestPos', eBtn.getAttribute('data-position'));
            setVal('wsEditGuestId', eBtn.getAttribute('data-guest-identifier'));
            setVal('wsEditGuestEmail', eBtn.getAttribute('data-guest-email'));
            setVal('wsEditGuestPhone', eBtn.getAttribute('data-guest-phone'));
            setVal('wsEditGuestInvStat', eBtn.getAttribute('data-invitation-status') || 'general');
            setVal('wsEditGuestReason', eBtn.getAttribute('data-reason'));
            var eMdl = document.getElementById('wsMtgEditGuestModal');
            if (eMdl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(eMdl).show();
            }
        });

        var filterPills = Array.from(document.querySelectorAll('.ws-ev-reg-pill'));
        var selAllMob = document.getElementById('wsEvRegSelectAllMob');
        filterPills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                var fk = pill.getAttribute('data-filter') || 'all';
                filterPills.forEach(function (p) {
                    var on = p === pill;
                    p.classList.toggle('btn-primary', on);
                    p.classList.toggle('btn-outline-secondary', !on);
                });
                rows.forEach(function (r) {
                    var att = r.getAttribute('data-att') || 'none';
                    var can = r.getAttribute('data-canon') || '';
                    var gst = r.getAttribute('data-guest') === '1';
                    var show = true;
                    if (fk === 'present') show = (att === 'present');
                    else if (fk === 'unattended') show = (att !== 'present' && can !== 'cancelled' && can !== 'waitlist');
                    else if (fk === 'waitlist') show = (can === 'waitlist');
                    else if (fk === 'guest') show = gst;
                    r.style.display = show ? '' : 'none';
                });
                if (typeof syncSelectAllCheckboxState === 'function') syncSelectAllCheckboxState();
            });
        });
        if (selAllMob) {
            selAllMob.addEventListener('change', function () {
                rows.forEach(function (r) {
                    if (r.style.display === 'none') return;
                    var cb = r.querySelector('.ws-ev-reg-chk');
                    if (cb) cb.checked = selAllMob.checked;
                });
                if (typeof syncBulkBar === 'function') syncBulkBar();
                if (typeof syncSelectAllCheckboxState === 'function') syncSelectAllCheckboxState();
            });
        }

        var uSearch = document.getElementById('wsAddUserSearch');
        var uHint = document.getElementById('wsAddUserHint');
        var searchUsersUrl = <?= json_encode(route_to('workspace.admin.events.peserta.search-users', $eventId)) ?>;
        var initialUserOptions = uSel ? uSel.innerHTML : '';
        var userSearchTimer = null;
        if (uSearch && uSel) {
            uSearch.addEventListener('input', function () {
                var q = (uSearch.value || '').trim();
                clearTimeout(userSearchTimer);
                if (q === '') {
                    uSel.innerHTML = initialUserOptions;
                    if (uHint) uHint.textContent = 'Ketik kata kunci untuk mencari seluruh pengguna aktif di server.';
                    return;
                }
                userSearchTimer = setTimeout(function () {
                    if (uHint) uHint.textContent = 'Mencari pengguna "' + q + '"...';
                    fetch(searchUsersUrl + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function (r) {
                            if (!r.ok) throw new Error('HTTP ' + r.status);
                            return r.json();
                        })
                        .then(function (res) {
                            var list = (res && Array.isArray(res.users)) ? res.users : [];
                            uSel.innerHTML = '';
                            if (!list.length) {
                                var emptyOpt = document.createElement('option');
                                emptyOpt.disabled = true;
                                emptyOpt.textContent = 'Tidak ada pengguna yang cocok';
                                uSel.appendChild(emptyOpt);
                            } else {
                                list.forEach(function (u) {
                                    var opt = document.createElement('option');
                                    opt.value = String(u.id);
                                    opt.textContent = (u.name || u.username || 'User') + ' (' + (u.email || '-') + ')';
                                    uSel.appendChild(opt);
                                });
                            }
                            if (uHint) uHint.textContent = 'Ditemukan ' + list.length + ' akun untuk "' + q + '".';
                        })
                        .catch(function () {
                            if (uHint) uHint.textContent = 'Gagal memuat hasil pencarian pengguna.';
                        });
                }, 260);
            });
        }

        var rows = Array.from(document.querySelectorAll('.ws-ev-reg-row'));
        var selAll = document.getElementById('wsEvRegSelectAll');
        var bulkForm = document.getElementById('wsBulkAttForm');
        var bulkInputs = document.getElementById('wsBulkAttInputs');
        var bulkCnt = document.getElementById('wsBulkSelCount');
        function syncBulkBar() {
            var chks = Array.from(document.querySelectorAll('.ws-ev-reg-chk:checked'));
            if (!bulkForm || !bulkInputs || !bulkCnt) return;
            bulkInputs.innerHTML = '';
            chks.forEach(function (c) {
                var hi = document.createElement('input');
                hi.type = 'hidden';
                hi.name = 'registration_ids[]';
                hi.value = c.value;
                bulkInputs.appendChild(hi);
            });
            bulkCnt.textContent = chks.length;
            bulkForm.classList.toggle('d-none', chks.length === 0);
            document.body.classList.toggle('has-ws-sticky-dock', chks.length > 0);
        }
        if (selAll) {
            selAll.addEventListener('change', function () {
                rows.forEach(function (r) {
                    if (r.style.display === 'none') return;
                    var cb = r.querySelector('.ws-ev-reg-chk');
                    if (cb) cb.checked = selAll.checked;
                });
                syncBulkBar();
            });
        }
        function syncSelectAllCheckboxState() {
            if (!selAll) return;
            var visChks = [];
            rows.forEach(function (r) {
                if (r.style.display === 'none') return;
                var cb = r.querySelector('.ws-ev-reg-chk');
                if (cb) visChks.push(cb);
            });
            selAll.checked = visChks.length > 0 && visChks.every(function (c) { return c.checked; });
        }
        var regTableEl = document.getElementById('wsEvRegTable');
        var regPanelEl = regTableEl ? regTableEl.closest('.wsh-panel') : null;
        if (regPanelEl) {
            regPanelEl.addEventListener('click', function (e) {
                if (e.target && e.target.closest && e.target.closest('.ws-dt-footer .ws-page-btn, .ws-sortable-th')) {
                    setTimeout(syncSelectAllCheckboxState, 10);
                }
            });
            regPanelEl.addEventListener('input', function (e) {
                if (e.target && e.target.closest && e.target.closest('.ws-dt-toolbar')) {
                    setTimeout(syncSelectAllCheckboxState, 10);
                }
            });
            regPanelEl.addEventListener('change', function (e) {
                if (e.target && e.target.closest && e.target.closest('.ws-dt-toolbar')) {
                    setTimeout(syncSelectAllCheckboxState, 10);
                }
            });
        }
        if (regTableEl) {
            regTableEl.addEventListener('ws:refresh', function () {
                syncSelectAllCheckboxState();
                syncBulkBar();
            });
        }
        document.addEventListener('change', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('ws-ev-reg-chk')) {
                syncBulkBar();
                syncSelectAllCheckboxState();
            }
        });
    })();
    </script>
<?php endif; ?>

<?= $this->endSection() ?>
