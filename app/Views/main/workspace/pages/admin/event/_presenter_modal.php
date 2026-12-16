<?php
/**
 * Shared Presenter QR Modal & Live Attendance Tracker
 * Dipakai bersama oleh Studio Event Admin dan Kelola Peserta Event Operator.
 */
$isPresenterMeeting = ($event['event_category'] ?? 'event') === 'rapat';
$rawMeetingCode     = trim((string) ($event['meeting_code'] ?? ''));
$hasRealMtgCode     = ($event['meeting_access_type'] ?? 'open') === 'closed' && $rawMeetingCode !== '';
$attCode            = $isPresenterMeeting
    ? ($hasRealMtgCode ? $rawMeetingCode : 'RAPAT-TERBUKA')
    : trim((string) ($event['attendance_code'] ?? ''));
$attState           = (string) ($attendanceState ?? 'not_open');
if ($isPresenterMeeting) {
    $evStLower = strtolower(trim((string) ($event['status'] ?? 'open_registration')));
    $stateBadge = match ($evStLower) {
        'draft'     => ['cls' => 'bg-secondary text-white', 'label' => 'STATUS: DRAFT RAPAT'],
        'finished'  => ['cls' => 'bg-info text-dark', 'label' => 'STATUS: RAPAT SELESAI'],
        'cancelled' => ['cls' => 'bg-danger text-white', 'label' => 'STATUS: RAPAT DIBATALKAN'],
        'archived'  => ['cls' => 'bg-secondary text-white', 'label' => 'STATUS: DIARSIPKAN'],
        default     => ['cls' => 'bg-success text-white', 'label' => ($event['meeting_access_type'] ?? 'open') === 'closed' ? 'RAPAT TERTUTUP AKTIF (QR / KODE)' : 'RAPAT TERBUKA AKTIF'],
    };
} else {
    $stateBadge = $stateBadge ?? match ($attState) {
        'open'   => ['cls' => 'bg-success text-white', 'label' => 'STATUS: PRESENSI DIBUKA'],
        'closed' => ['cls' => 'bg-danger text-white', 'label' => 'STATUS: PRESENSI DITUTUP'],
        default  => ['cls' => 'bg-secondary text-white', 'label' => 'STATUS: BELUM DIBUKA'],
    };
}
$snap               = array_merge([
    'is_open'          => ($attState === 'open'),
    'confirmed_total'  => 0,
    'attended_total'   => 0,
    'unattended_total' => 0,
    'percent'          => 0,
    'attended_list'    => [],
    'unattended_list'  => [],
], is_array($attendanceSnapshot ?? null) ? $attendanceSnapshot : []);
$checkinDirectUrl   = (string) ($checkinDirectUrl ?? '');
$presenterQrDataUri = (string) ($presenterQrDataUri ?? '');
$liveStatsUrl       = (string) ($liveStatsUrl ?? '');
$jpValue            = (int) ($jpValue ?? ($assessmentConfig['jp'] ?? 4));
$meetingPlatform    = $meetingPlatform ?? \App\Services\EventAssessmentService::resolveMeetingPlatformMeta($assessmentConfig ?? [], $event['meeting_url'] ?? null);
$eventSlugSafe      = preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) ($event['slug'] ?? ('event-' . ($event['id'] ?? 'qr')))) ?: 'qr';
?>

<?php if ($attCode !== ''): ?>
    <style>
        #wsEventPresenterModal .modal-dialog {
            max-width: 580px;
        }
        #wsPresenterModalCard:fullscreen {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            background: #f8fafc;
            overflow-y: auto !important;
            max-height: 100vh;
        }
        #wsPresenterModalCard:fullscreen .ws-presenter-qr-img {
            width: min(300px, 38vh) !important;
            height: min(300px, 38vh) !important;
        }
        #wsEventPresenterModalLabel {
            color: #ffffff !important;
            font-size: 1rem;
            line-height: 1.35;
        }
        .ws-presenter-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.32rem;
            font-size: 0.74rem;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            padding: 0.25rem 0.68rem;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ws-presenter-codepill {
            display: inline-flex;
            align-items: center;
            gap: 0.85rem;
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
            border-radius: 999px;
            padding: 0.5rem 0.7rem 0.5rem 1.4rem;
        }
        .ws-presenter-livebar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
            padding: 0.6rem 0.8rem;
            text-align: left;
        }
        .ws-presenter-scroll {
            max-height: 124px;
            overflow-y: auto;
            scrollbar-width: thin;
            contain: content;
        }
        .ws-presenter-namerow {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.35rem;
            font-size: 0.71rem;
            padding: 0.22rem 0.45rem;
            border-radius: 0.4rem;
            background: #ffffff;
            border: 1px solid #eef2f6;
        }
        @keyframes wsAttendPopIn {
            0% { opacity: 0; transform: translateY(-6px) scale(0.98); background-color: #a7f3d0; border-color: #10b981; }
            45% { opacity: 1; transform: translateY(0) scale(1.01); background-color: #d1fae5; border-color: #34d399; }
            100% { opacity: 1; transform: translateY(0) scale(1); background-color: #ffffff; border-color: #eef2f6; }
        }
        .ws-presenter-namerow.is-new-checkin { animation: wsAttendPopIn 1.4s ease-out forwards; }
        @keyframes wsCounterBump {
            0% { transform: scale(1); color: #0f172a; }
            40% { transform: scale(1.07); color: #059669; }
            100% { transform: scale(1); color: #0f172a; }
        }
        .ws-counter-bump { display: inline-block; animation: wsCounterBump 0.55s ease-out; }
        @keyframes wsLivePulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(1.25); }
        }
        .ws-live-dot {
            width: 7px; height: 7px; border-radius: 50%; display: inline-block;
            background: #10b981; animation: wsLivePulse 1.5s infinite ease-in-out;
        }
    </style>

    <div class="modal fade" id="wsEventPresenterModal" tabindex="-1" aria-labelledby="wsEventPresenterModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden" id="wsPresenterModalCard">
                <div class="modal-header border-0 py-3 px-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); color: #ffffff !important;">
                    <div class="min-w-0 pe-2">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge <?= esc($stateBadge['cls'], 'attr') ?> rounded-pill" style="font-size: 0.68rem; padding: 0.24rem 0.6rem;">
                                <?= $isPresenterMeeting ? esc($stateBadge['label']) : ($attState === 'open' ? 'Presensi Aktif' : ($attState === 'closed' ? 'Presensi Ditutup' : 'Belum Dibuka')) ?>
                            </span>
                            <span style="font-size: 0.72rem; color: rgba(255, 255, 255, 0.82) !important;"><?= $isPresenterMeeting ? 'QR Code Rapat &amp; Live Attendance' : 'Mode Presenter QR' ?></span>
                        </div>
                        <h5 class="modal-title fw-bold mb-0" id="wsEventPresenterModalLabel">
                            <?= esc($event['title'] ?? 'Event PBJ') ?>
                        </h5>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-sm p-1" style="color: rgba(255, 255, 255, 0.85) !important;" onclick="wsTogglePresenterFullscreen()" title="Layar Penuh">
                            <i class="fas fa-expand-arrows-alt"></i>
                        </button>
                        <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                </div>

                <div class="modal-body px-3 px-sm-4 pt-3 pt-sm-4 pb-3 text-center bg-white">
                    <div class="p-2 p-sm-3 bg-white rounded-4 border shadow-sm d-inline-block mb-3">
                        <?php if ($presenterQrDataUri !== ''): ?>
                            <img src="<?= esc($presenterQrDataUri) ?>" id="wsPresenterQrImage" alt="QR Presensi <?= esc($attCode, 'attr') ?>" class="img-fluid ws-presenter-qr-img rounded-2" style="width: min(240px, 68vw); height: auto; aspect-ratio: 1 / 1;">
                        <?php else: ?>
                            <div class="p-4 text-muted small">QR tidak tersedia.</div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <div class="text-uppercase fw-semibold text-muted mb-1" style="font-size: 0.7rem; letter-spacing: 0.12em;">
                            <?= $isPresenterMeeting ? ($hasRealMtgCode ? 'Kode Masuk Rapat Tertutup (Opsional jika Scan QR)' : 'Akses Masuk Rapat Terbuka (QR / Tautan Langsung)') : 'Kode Sandi Kehadiran' ?>
                        </div>
                        <?php if ($isPresenterMeeting && ! $hasRealMtgCode): ?>
                            <div class="ws-presenter-codepill justify-content-center" style="max-width: 100%; padding: 0.45rem 1rem;">
                                <span class="badge bg-success-subtle text-success fw-bold px-3 py-2" style="font-size: 0.85rem;">
                                    <i class="fas fa-unlock me-1"></i>Akses Terbuka &mdash; Pindai QR di Atas untuk Masuk &amp; Presensi Otomatis
                                </span>
                            </div>
                        <?php else: ?>
                            <div class="ws-presenter-codepill flex-wrap justify-content-center" style="max-width: 100%; padding: 0.5rem 0.9rem;">
                                <span class="fw-bold font-monospace text-navy user-select-all" style="font-size: clamp(1.25rem, 6vw, 2rem); line-height: 1.1; letter-spacing: clamp(0.08em, 0.35vw, 0.2em);"><?= esc($attCode) ?></span>
                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.76rem; min-height: 36px;" onclick="wsCopyPresensiCode(this)" title="Salin Kode">
                                    <i class="fas fa-copy me-1"></i>Salin
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php
                    $pModeRaw = strtolower(trim((string) ($event['mode'] ?? 'online')));
                    $pModeLabel = match ($pModeRaw) {
                        'offline' => 'Tatap Muka',
                        'hybrid'  => 'Hybrid',
                        default   => 'Daring',
                    };
                    $pMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
                    $pStartTs = ! empty($event['start_at']) ? strtotime((string) $event['start_at']) : false;
                    $pStartId = $pStartTs ? (date('d', $pStartTs) . ' ' . ($pMonths[(int) date('n', $pStartTs)] ?? date('M', $pStartTs)) . ' ' . date('Y, H:i', $pStartTs)) : '-';
                    ?>
                    <div class="d-flex flex-wrap justify-content-center gap-1 mb-2">
                        <span class="ws-presenter-chip">
                            <i class="fas fa-tag text-primary"></i>
                            <?= esc(\App\Services\Communication\MeetingService::formatTypeLabel((string) ($event['type'] ?? 'webinar'))) ?> &middot; <?= esc($pModeLabel) ?><?= $isPresenterMeeting ? '' : ' &middot; ' . $jpValue . ' JP' ?>
                        </span>
                        <span class="ws-presenter-chip">
                            <i class="fas fa-clock text-primary"></i>
                            <?= esc($pStartId) ?> WIB
                        </span>
                        <span class="ws-presenter-chip" style="max-width: 240px;">
                            <i class="fas fa-map-marker-alt text-primary"></i>
                            <?= esc($event['location'] ?: (! empty($event['meeting_url']) ? ($meetingPlatform['label'] ?? 'Daring / Online') : 'Portal BegawiPengadaan')) ?>
                        </span>
                    </div>

                    <div class="ws-presenter-livebar mb-2">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div class="d-flex align-items-center gap-1">
                                <span class="ws-live-dot" id="wsPresenterLiveDot" style="<?= empty($snap['is_open']) ? 'background:#94a3b8; animation:none;' : '' ?>"></span>
                                <span class="fw-bold text-navy" style="font-size: 0.74rem;" id="wsLiveCounterText">
                                    Hadir: <?= (int) $snap['attended_total'] ?> / <?= (int) $snap['confirmed_total'] ?> Peserta (<?= (int) $snap['percent'] ?>%)
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-1" style="font-size: 0.68rem;">
                                <span class="badge bg-success-subtle text-success rounded-pill px-2" id="wsLiveAttBadge">Sudah: <?= (int) $snap['attended_total'] ?></span>
                                <span class="badge bg-warning-subtle text-warning rounded-pill px-2" id="wsLiveWaitBadge">Belum: <?= (int) $snap['unattended_total'] ?></span>
                            </div>
                        </div>
                        <div class="progress mb-2" style="height: 5px; background: #e2e8f0;">
                            <div class="progress-bar bg-success" id="wsLiveProgressBar" role="progressbar" style="width: <?= (int) $snap['percent'] ?>%; transition: width .4s ease;"></div>
                        </div>
                        <div id="wsLiveArrivalBanner" class="d-none mb-2 px-2 py-1 rounded-pill bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.69rem;"></div>
                        <div class="mb-2">
                            <input type="search" id="wsLiveSearchInput" class="form-control form-control-sm rounded-pill bg-white ws-ev-touch-input" style="min-height: 36px; font-size: 0.8rem; padding: 0.25rem 0.85rem;" placeholder="Cari nama peserta (mendukung 100+ peserta)..." autocomplete="off">
                        </div>
                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <div class="fw-semibold text-success mb-1" style="font-size: 0.67rem;">
                                    <i class="fas fa-check-circle me-1"></i><?= $isPresenterMeeting ? 'Sudah Hadir' : 'Sudah Presensi' ?> (<span id="wsLiveAttCount"><?= (int) $snap['attended_total'] ?></span>)
                                </div>
                                <div class="ws-presenter-scroll d-flex flex-column gap-1" id="wsLiveAttendedList">
                                    <?php if (empty($snap['attended_list'])): ?>
                                        <div class="text-muted fst-italic" style="font-size: 0.68rem;">Belum ada yang check-in.</div>
                                    <?php else: foreach (array_slice($snap['attended_list'], 0, 80) as $it): ?>
                                        <div class="ws-presenter-namerow">
                                            <span class="text-truncate text-navy fw-medium"><?= esc($it['name']) ?></span>
                                            <span class="text-success flex-shrink-0 font-monospace" style="font-size: 0.65rem;"><?= esc($it['time']) ?></span>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                            <div class="col-12 col-sm-6">
                                <div class="fw-semibold text-muted mb-1" style="font-size: 0.67rem;">
                                    <i class="far fa-clock me-1"></i><?= $isPresenterMeeting ? 'Belum Hadir / Undangan' : 'Belum Presensi' ?> (<span id="wsLiveUnattCount"><?= (int) $snap['unattended_total'] ?></span>)
                                </div>
                                <div class="ws-presenter-scroll d-flex flex-column gap-1" id="wsLiveUnattendedList">
                                    <?php if (empty($snap['unattended_list'])): ?>
                                        <div class="text-success fst-italic" style="font-size: 0.68rem;"><?= $isPresenterMeeting ? 'Semua peserta / undangan tercatat hadir.' : 'Semua peserta terdaftar sudah hadir.' ?></div>
                                    <?php else: foreach (array_slice($snap['unattended_list'], 0, 80) as $it): ?>
                                        <div class="ws-presenter-namerow">
                                            <span class="text-truncate text-muted"><?= esc($it['name']) ?></span>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" onclick="wsCopyPresensiLink(this)" class="btn btn-light border rounded-pill w-100 py-2 px-3 d-flex align-items-center justify-content-between gap-2 text-start" style="font-size: 0.74rem; min-height: 40px;" title="Klik untuk menyalin tautan auto check-in">
                        <span class="text-truncate text-muted font-monospace"><?= esc($checkinDirectUrl) ?></span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill flex-shrink-0"><i class="fas fa-link me-1"></i>Salin Link</span>
                    </button>
                    <div class="text-muted mt-2" style="font-size: 0.68rem;">
                        <?= $isPresenterMeeting ? 'Scan QR Rapat &rarr; Auto-Direct Login &rarr; Masuk Ruang &amp; Catat Kehadiran Otomatis' : 'Scan QR &rarr; Auto-Direct Login &rarr; Check-In Otomatis / Daftar Event' ?>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light py-2 px-3 d-flex justify-content-between flex-wrap gap-2">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" style="font-size: 0.74rem;" onclick="wsCopyPresensiLink(this)">
                            <i class="fas fa-share-alt me-1"></i>Bagikan Tautan
                        </button>
                        <?php if ($presenterQrDataUri !== ''): ?>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" style="font-size: 0.74rem;" onclick="wsDownloadPresenterQr()">
                                <i class="fas fa-download me-1"></i>Unduh QR (PNG)
                            </button>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" style="font-size: 0.74rem;" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
window.wsFlashCopyMsg = function (msg) {
    if (typeof window.showWorkspaceToast === 'function' && !document.fullscreenElement) {
        window.showWorkspaceToast(msg, 'success');
        return;
    }
    var host = document.fullscreenElement || document.body;
    var toast = document.createElement('div');
    toast.className = 'position-fixed bottom-0 end-0 m-3 px-3 py-2 rounded-3 bg-success text-white shadow fw-semibold small';
    toast.style.zIndex = '2090';
    toast.textContent = msg;
    host.appendChild(toast);
    setTimeout(function () { if (toast.parentNode) toast.parentNode.removeChild(toast); }, 2500);
};

window.wsCopyWithFallback = function (text, successMsg, triggerBtn) {
    if (!text) return;
    function markCopied() {
        wsFlashCopyMsg(successMsg);
        if (triggerBtn) {
            var target = triggerBtn.querySelector('.badge') || triggerBtn;
            if (!target.dataset.origHtml) target.dataset.origHtml = target.innerHTML;
            target.innerHTML = '<i class="fas fa-check me-1"></i>Tersalin';
            clearTimeout(target._copyTimer);
            target._copyTimer = setTimeout(function () {
                if (target.dataset.origHtml) target.innerHTML = target.dataset.origHtml;
            }, 1800);
        }
    }
    function legacyCopy() {
        var container = (triggerBtn && triggerBtn.closest('.modal-content')) || document.body;
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.top = '0'; ta.style.left = '0'; ta.style.opacity = '0'; ta.style.pointerEvents = 'none';
        container.appendChild(ta);
        ta.focus(); ta.select(); ta.setSelectionRange(0, text.length);
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        container.removeChild(ta);
        if (ok) markCopied(); else window.prompt('Salin teks di bawah ini secara manual (Ctrl+C):', text);
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(markCopied).catch(legacyCopy);
    } else {
        legacyCopy();
    }
};

window.wsCopyPresensiCode = function (btn) {
    var txt = '<?= esc($attCode, 'js') ?>';
    wsCopyWithFallback(txt, '<?= $isPresenterMeeting ? 'Kode rapat ' : 'Kode presensi ' ?>' + txt + ' disalin ke clipboard.', btn);
};
window.wsCopyPresensiLink = function (btn) {
    var url = '<?= esc($checkinDirectUrl, 'js') ?>';
    wsCopyWithFallback(url, '<?= $isPresenterMeeting ? 'Tautan QR masuk rapat berhasil disalin ke clipboard.' : 'Tautan auto check-in berhasil disalin ke clipboard.' ?>', btn);
};
window.wsTogglePresenterFullscreen = function () {
    var el = document.getElementById('wsPresenterModalCard');
    if (!el) return;
    if (!document.fullscreenElement) {
        el.requestFullscreen && el.requestFullscreen();
    } else {
        document.exitFullscreen && document.exitFullscreen();
    }
};
window.wsDownloadPresenterQr = function () {
    var img = document.getElementById('wsPresenterQrImage');
    if (!img || !img.src) return;
    var canvas = document.createElement('canvas');
    var pad = 28;
    var w = img.naturalWidth || 260;
    var h = img.naturalHeight || 260;
    canvas.width = w + pad * 2;
    canvas.height = h + pad * 2;
    var ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, pad, pad, w, h);
    }
    var a = document.createElement('a');
    a.href = ctx ? canvas.toDataURL('image/png') : img.src;
    a.download = '<?= $isPresenterMeeting ? 'qr-rapat-' : 'qr-presensi-' ?><?= esc($eventSlugSafe, 'js') ?>.png';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
};

(function () {
    var modalEl = document.getElementById('wsEventPresenterModal');
    var liveUrl = '<?= esc($liveStatsUrl, 'js') ?>';
    if (!modalEl || !liveUrl) return;

    var RENDER_LIMIT = 80;
    var pollTimer = null;
    var inFlight = false;
    var lastSignature = null;
    var seededKnown = false;
    var knownAttendedIds = new Set();
    var latestData = <?= json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var showAllAtt = false;
    var showAllUnatt = false;
    var bannerTimer = null;

    if (latestData && Array.isArray(latestData.attended_list)) {
        latestData.attended_list.forEach(function (it) {
            if (it && typeof it.id !== 'undefined') knownAttendedIds.add(Number(it.id));
        });
        seededKnown = true;
        lastSignature = latestData.signature || null;
    }

    function renderColumn(container, items, isAttended, newIdSet, expandAll) {
        if (!container) return;
        var q = (document.getElementById('wsLiveSearchInput')?.value || '').trim().toLowerCase();
        var filtered = q === '' ? items : items.filter(function (it) {
            return String(it.name || '').toLowerCase().indexOf(q) !== -1;
        });

        var frag = document.createDocumentFragment();
        if (!Array.isArray(filtered) || filtered.length === 0) {
            var empty = document.createElement('div');
            empty.className = (isAttended ? 'text-muted' : 'text-success') + ' fst-italic';
            empty.style.fontSize = '0.68rem';
            empty.textContent = q !== ''
                ? 'Tidak cocok pencarian.'
                : (isAttended ? 'Belum ada yang check-in.' : <?= json_encode($isPresenterMeeting ? 'Semua peserta / undangan tercatat hadir.' : 'Semua peserta terdaftar sudah hadir.') ?>);
            frag.appendChild(empty);
            container.innerHTML = '';
            container.appendChild(frag);
            return;
        }

        var cap = expandAll ? filtered.length : Math.min(RENDER_LIMIT, filtered.length);
        for (var i = 0; i < cap; i++) {
            var it = filtered[i];
            var row = document.createElement('div');
            var isNew = isAttended && newIdSet && newIdSet.has(Number(it.id));
            row.className = 'ws-presenter-namerow' + (isNew ? ' is-new-checkin' : '');

            var nameSpan = document.createElement('span');
            nameSpan.className = isAttended ? 'text-truncate text-navy fw-medium' : 'text-truncate text-muted';
            nameSpan.textContent = it.name || '-';
            row.appendChild(nameSpan);

            if (isAttended && it.time) {
                var timeSpan = document.createElement('span');
                timeSpan.className = 'text-success flex-shrink-0 font-monospace';
                timeSpan.style.fontSize = '0.65rem';
                timeSpan.textContent = it.time;
                row.appendChild(timeSpan);
            }
            frag.appendChild(row);
        }

        if (filtered.length > cap) {
            var moreBtn = document.createElement('button');
            moreBtn.type = 'button';
            moreBtn.className = 'btn btn-link btn-sm p-0 text-decoration-none text-primary text-start';
            moreBtn.style.fontSize = '0.66rem';
            moreBtn.textContent = '+ Tampilkan semua (' + (filtered.length - cap) + ' lainnya)';
            moreBtn.addEventListener('click', function () {
                if (isAttended) showAllAtt = true; else showAllUnatt = true;
                renderColumn(container, items, isAttended, null, true);
            });
            frag.appendChild(moreBtn);
        }

        container.innerHTML = '';
        container.appendChild(frag);
    }

    function showArrivalTicker(newNames) {
        var banner = document.getElementById('wsLiveArrivalBanner');
        if (!banner || !newNames.length) return;
        var label = newNames.slice(0, 2).join(', ') + (newNames.length > 2 ? ' +' + (newNames.length - 2) + ' lainnya' : '');
        banner.innerHTML = '<i class="fas fa-user-check me-1"></i>Baru check-in: ' + label.replace(/[<>&"]/g, '');
        banner.classList.remove('d-none');
        clearTimeout(bannerTimer);
        bannerTimer = setTimeout(function () { banner.classList.add('d-none'); }, 3800);
    }

    function applySnapshot(data, allowAnimate) {
        if (!data || typeof data.confirmed_total === 'undefined') return;
        latestData = data;

        var newIds = new Set();
        var newNames = [];
        var attItems = Array.isArray(data.attended_list) ? data.attended_list : [];

        if (seededKnown && allowAnimate) {
            attItems.forEach(function (it) {
                var uid = Number(it.id);
                if (uid && !knownAttendedIds.has(uid)) {
                    newIds.add(uid);
                    if (it.name) newNames.push(it.name);
                }
            });
        }
        knownAttendedIds = new Set(attItems.map(function (it) { return Number(it.id); }));
        seededKnown = true;

        var dot = document.getElementById('wsPresenterLiveDot');
        if (dot) {
            dot.style.background = data.is_open ? '#10b981' : '#94a3b8';
            dot.style.animation = data.is_open ? '' : 'none';
        }
        var ct = document.getElementById('wsLiveCounterText');
        if (ct) {
            ct.textContent = 'Hadir: ' + data.attended_total + ' / ' + data.confirmed_total + ' Peserta (' + data.percent + '%)';
            if (newIds.size > 0) {
                ct.classList.remove('ws-counter-bump');
                void ct.offsetWidth;
                ct.classList.add('ws-counter-bump');
            }
        }
        var ab = document.getElementById('wsLiveAttBadge');
        if (ab) ab.textContent = 'Sudah: ' + data.attended_total;
        var wb = document.getElementById('wsLiveWaitBadge');
        if (wb) wb.textContent = 'Belum: ' + data.unattended_total;
        var pb = document.getElementById('wsLiveProgressBar');
        if (pb) pb.style.width = data.percent + '%';
        var ac = document.getElementById('wsLiveAttCount');
        if (ac) ac.textContent = data.attended_total;
        var uc = document.getElementById('wsLiveUnattCount');
        if (uc) uc.textContent = data.unattended_total;

        if (newNames.length > 0) showArrivalTicker(newNames);

        renderColumn(document.getElementById('wsLiveAttendedList'), attItems, true, newIds, showAllAtt);
        renderColumn(document.getElementById('wsLiveUnattendedList'), data.unattended_list || [], false, null, showAllUnatt);
    }

    function refreshLiveStats() {
        if (inFlight) return;
        inFlight = true;
        fetch(liveUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (data) {
                var dot = document.getElementById('wsPresenterLiveDot');
                if (dot) dot.title = 'Tersinkronisasi otomatis';
                if (!data || typeof data.confirmed_total === 'undefined') return;
                if (data.signature && data.signature === lastSignature) return;
                lastSignature = data.signature || null;
                applySnapshot(data, true);
            })
            .catch(function () {
                var dot = document.getElementById('wsPresenterLiveDot');
                if (dot) dot.title = 'Koneksi pembaruan live terganggu — mencoba ulang...';
            })
            .finally(function () { inFlight = false; });
    }

    var searchInp = document.getElementById('wsLiveSearchInput');
    if (searchInp) {
        searchInp.addEventListener('input', function () {
            renderColumn(document.getElementById('wsLiveAttendedList'), (latestData && latestData.attended_list) || [], true, null, showAllAtt);
            renderColumn(document.getElementById('wsLiveUnattendedList'), (latestData && latestData.unattended_list) || [], false, null, showAllUnatt);
        });
    }

    modalEl.addEventListener('shown.bs.modal', function () {
        refreshLiveStats();
        clearInterval(pollTimer);
        pollTimer = setInterval(refreshLiveStats, 4000);
    });
    modalEl.addEventListener('hidden.bs.modal', function () {
        clearInterval(pollTimer);
        pollTimer = null;
        inFlight = false;
    });
})();
</script>
