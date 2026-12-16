<?php
/**
 * Shared Auto Caption Generator & Copy Pop-up Modal for Event Detail Views.
 *
 * Expected vars:
 * - event (array<string, mixed>)
 * - shareUrl (string, optional)
 * - meetingPlatform (array<string, mixed>, optional)
 * - modalId (string, optional)
 */
$modalId         = (string) ($modalId ?? 'evtShareCaptionModal');
$event           = is_array($event ?? null) ? $event : [];
$meetingPlatform = is_array($meetingPlatform ?? null)
    ? $meetingPlatform
    : \App\Services\EventAssessmentService::resolveMeetingPlatformMeta([], $event['meeting_url'] ?? null);

$idDays   = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
$idMonths = ['January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'];

$fmtDateLong = static function (?int $ts) use ($idDays, $idMonths): string {
    if (! $ts) {
        return '-';
    }
    $dayName   = $idDays[date('l', $ts)] ?? date('l', $ts);
    $monthName = $idMonths[date('F', $ts)] ?? date('F', $ts);
    return $dayName . ', ' . date('d', $ts) . ' ' . $monthName . ' ' . date('Y', $ts);
};

$fmtDtLong = static function (?int $ts) use ($idMonths): string {
    if (! $ts) {
        return '';
    }
    $monthName = $idMonths[date('F', $ts)] ?? date('F', $ts);
    return date('d', $ts) . ' ' . $monthName . ' ' . date('Y, H:i', $ts) . ' WIB';
};

$evTitle   = trim((string) ($event['title'] ?? 'Agenda PBJ BegawiPengadaan'));
$evSlug    = trim((string) ($event['slug'] ?? ''));
$resolvedUrl = trim((string) ($shareUrl ?? ($evSlug !== '' ? site_url('event/' . $evSlug) : current_url())));

$startTs = ! empty($event['start_at']) ? strtotime((string) $event['start_at']) : time();
$endTs   = ! empty($event['end_at']) ? strtotime((string) $event['end_at']) : $startTs;

$tanggalAgenda = date('Y-m-d', $startTs) === date('Y-m-d', $endTs)
    ? $fmtDateLong($startTs)
    : ($fmtDateLong($startTs) . ' s.d. ' . $fmtDateLong($endTs));
$waktuAgenda = date('H:i', $startTs) . ' – ' . date('H:i', $endTs) . ' WIB';

$modeRaw = strtolower(trim((string) ($event['mode'] ?? 'online')));
$modeBase = match ($modeRaw) {
    'offline' => 'Luring',
    'hybrid'  => 'Hybrid',
    default   => 'Daring',
};

$rawLoc   = trim((string) ($event['location'] ?? ''));
$platLbl  = trim((string) ($meetingPlatform['label'] ?? 'Platform Online'));
$detailSuffix = '';
if ($modeRaw === 'online') {
    $detailSuffix = $rawLoc !== '' ? $rawLoc : $platLbl;
} elseif ($rawLoc !== '') {
    $detailSuffix = $rawLoc;
}
$modeDetailed = $detailSuffix !== '' ? ($modeBase . ' (' . $detailSuffix . ')') : $modeBase;

$regOpenTs  = ! empty($event['registration_open_at']) && $event['registration_open_at'] !== '0000-00-00 00:00:00'
    ? strtotime((string) $event['registration_open_at']) : null;
$regCloseTs = ! empty($event['registration_close_at']) && $event['registration_close_at'] !== '0000-00-00 00:00:00'
    ? strtotime((string) $event['registration_close_at']) : null;

$isPastEv = $endTs < time();
$evStatusCap = strtolower(trim((string) ($event['status'] ?? 'open_registration')));
$isSelfPacedActive = ! empty($selfPacedProgress['is_self_paced_enabled'])
    || ($isPastEv && \App\Services\EventAssessmentService::isSelfPacedCurrentlyActive($event, (new \App\Services\EventAssessmentService())->getAssessmentConfig((int) ($event['id'] ?? 0))));

if ($isSelfPacedActive && ($regCloseTs === null || $regCloseTs < time())) {
    $regPeriodeText = 'Pembelajaran Mandiri Terbuka (Pasca-Acara)';
} elseif ($evStatusCap === 'coming_soon' && $regOpenTs === null) {
    $regPeriodeText = 'Segera Dibuka (Menunggu Jadwal Panitia)';
} elseif ($evStatusCap === 'finished' && $regCloseTs === null) {
    $regPeriodeText = ($regOpenTs ? $fmtDtLong($regOpenTs) . ' – ' : '') . 'Ditutup (' . $fmtDtLong($endTs) . ')';
} else {
    $tanggalBuka    = $regOpenTs ? $fmtDtLong($regOpenTs) : 'Sekarang';
    $tanggalTutup   = $regCloseTs ? $fmtDtLong($regCloseTs) : 'Selama Kuota Tersedia';
    $regPeriodeText = "{$tanggalBuka} – {$tanggalTutup}";
}

$allowIncludeCode = ! empty($allowIncludeMeetingCode);
$isRapatCap       = strtolower(trim((string) ($event['event_category'] ?? 'event'))) === 'rapat';
$hasAdminMtgCode  = $allowIncludeCode && $isRapatCap && strtolower(trim((string) ($event['meeting_access_type'] ?? 'open'))) === 'closed' && trim((string) ($event['meeting_code'] ?? '')) !== '';
$adminMtgCodeVal  = $hasAdminMtgCode ? trim((string) $event['meeting_code']) : '';
$organizerCap     = trim((string) ($event['organizer_name'] ?? 'Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung'));
$accessCap        = strtolower(trim((string) ($event['meeting_access_type'] ?? 'open'))) === 'closed'
    ? 'Tertutup (Masukkan Kode Rapat / Scan QR Undangan)'
    : 'Terbuka (Konfirmasi Kehadiran via Tautan/QR)';

$buildCaption = static function (string $pelaksanaanText, bool $withCode = false) use ($isRapatCap, $adminMtgCodeVal, $organizerCap, $accessCap, $evTitle, $tanggalAgenda, $waktuAgenda, $regPeriodeText, $resolvedUrl): string {
    if ($isRapatCap) {
        $codeLine = ($withCode && $adminMtgCodeVal !== '') ? "\n🔑 *Kode Rapat:* `{$adminMtgCodeVal}`" : '';
        return "📢 *[UNDANGAN / INFO RAPAT KEDINASAN] {$evTitle}*\n\n"
            . "Yth. Bapak/Ibu Pimpinan/Peserta Undangan,\n"
            . "Dengan hormat, kami mengundang Bapak/Ibu untuk menghadiri agenda rapat *{$evTitle}* yang diselenggarakan oleh *{$organizerCap}* pada:\n\n"
            . "🗓 *Tanggal:* {$tanggalAgenda}\n"
            . "🕙 *Waktu:* {$waktuAgenda}\n"
            . "📍 *Pelaksanaan:* {$pelaksanaanText}\n"
            . "🔐 *Sifat Akses:* {$accessCap}{$codeLine}\n\n"
            . "🔗 *Masuk Ruang & Konfirmasi Kehadiran:*\n"
            . "{$resolvedUrl}\n\n"
            . "Mohon melakukan konfirmasi/check-in kehadiran tepat waktu melalui aplikasi *BEGAWI Pengadaan*.\n\n"
            . "Salam BEGAWI Pengadaan. Terima kasih 🙏";
    }

    return "📢 *[INFO EVENT] {$evTitle}*\n\n"
        . "Halo Bapak/Ibu Insan Pengadaan!\n"
        . "Jangan lewatkan agenda *{$evTitle}* yang akan dilaksanakan pada:\n\n"
        . "🗓 *Tanggal:* {$tanggalAgenda}\n"
        . "🕙 *Waktu:* {$waktuAgenda}\n"
        . "📍 *Pelaksanaan:* {$pelaksanaanText}\n\n"
        . "⏳ *Periode Registrasi:*\n"
        . "{$regPeriodeText}\n\n"
        . "🔗 *Info & Registrasi:*\n"
        . "{$resolvedUrl}\n\n"
        . "Segera lakukan registrasi kegiatan melalui aplikasi *BEGAWI Pengadaan* sebelum periode pendaftaran ditutup.\n\n"
        . "Salam BEGAWI Pengadaan. Terima kasih 🙏";
};

$defaultCaption         = $buildCaption($modeBase, false);
$detailedCaption        = $buildCaption($modeDetailed, false);
$defaultCaptionWithCode = $hasAdminMtgCode ? $buildCaption($modeBase, true) : $defaultCaption;
$detailCaptionWithCode  = $hasAdminMtgCode ? $buildCaption($modeDetailed, true) : $detailedCaption;
?>

<div class="modal fade evt-share-caption-modal" id="<?= esc($modalId, 'attr') ?>" tabindex="-1" aria-labelledby="<?= esc($modalId . 'Title', 'attr') ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-bottom bg-light px-3 px-md-4 py-3">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary flex-shrink-0" style="width:36px;height:36px;">
                        <i class="fas fa-bullhorn"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="modal-title fw-bold text-dark mb-0 fs-6" id="<?= esc($modalId . 'Title', 'attr') ?>">Auto Caption Share Agenda</h5>
                        <div class="small text-muted text-truncate">Siap disalin &amp; dibagikan ke WhatsApp, Telegram, atau grup dinas</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-3 p-md-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex flex-wrap gap-3">
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input evt-cap-detail-toggle" type="checkbox" id="<?= esc($modalId . 'DetailToggle', 'attr') ?>">
                            <label class="form-check-label small fw-semibold text-dark" for="<?= esc($modalId . 'DetailToggle', 'attr') ?>">
                                Sertakan detail lokasi/platform
                            </label>
                        </div>
                        <?php if ($hasAdminMtgCode): ?>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input evt-cap-code-toggle" type="checkbox" id="<?= esc($modalId . 'CodeToggle', 'attr') ?>">
                                <label class="form-check-label small fw-semibold text-warning-emphasis" for="<?= esc($modalId . 'CodeToggle', 'attr') ?>">
                                    Sertakan Kode Rapat (Internal Undangan)
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-2 py-1 evt-cap-regen-btn" title="Kembalikan teks sesuai format otomatis">
                        <i class="fas fa-sync-alt me-1"></i>Generate Ulang
                    </button>
                </div>

                <textarea class="form-control font-monospace small bg-light border evt-cap-textarea"
                          id="<?= esc($modalId . 'Textarea', 'attr') ?>"
                          rows="12"
                          style="line-height: 1.5; resize: vertical;"
                          aria-label="Teks Caption Share Event"><?= esc($defaultCaption) ?></textarea>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                    <span class="small text-muted">Anda dapat menyunting langsung teks caption di atas sebelum menyalin atau membagikan.</span>
                    <span class="badge bg-success-subtle text-success d-none evt-cap-copied-badge">
                        <i class="fas fa-check me-1"></i>Caption Tersalin!
                    </span>
                </div>
            </div>

            <div class="modal-footer border-top bg-light px-3 px-md-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap gap-2">
                    <a href="https://api.whatsapp.com/send?text=<?= rawurlencode($defaultCaption) ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-sm btn-success rounded-3 px-3 fw-semibold evt-cap-wa-link">
                        <i class="fab fa-whatsapp me-1"></i>Kirim WhatsApp
                    </a>
                    <a href="https://telegram.me/share/url?url=<?= rawurlencode($resolvedUrl) ?>&text=<?= rawurlencode(trim(str_replace($resolvedUrl, '', $defaultCaption))) ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-sm rounded-3 px-3 fw-semibold evt-cap-tg-link"
                       style="background-color: #0284c7; border-color: #0284c7; color: #ffffff;">
                        <i class="fab fa-telegram-plane me-1"></i>Kirim Telegram
                    </a>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-light border rounded-3 px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold evt-cap-copy-btn">
                        <i class="fas fa-copy me-1"></i>Copy Caption
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modalEl = document.getElementById(<?= json_encode($modalId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    if (!modalEl || modalEl.dataset.capInitialized === '1') return;
    modalEl.dataset.capInitialized = '1';

    var baseCaption = <?= json_encode($defaultCaption, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var detailedCaption = <?= json_encode($detailedCaption, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var baseCaptionCode = <?= json_encode($defaultCaptionWithCode, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var detailedCaptionCode = <?= json_encode($detailCaptionWithCode, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var shareUrl = <?= json_encode($resolvedUrl, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    var textarea = modalEl.querySelector('.evt-cap-textarea');
    var toggleEl = modalEl.querySelector('.evt-cap-detail-toggle');
    var codeToggleEl = modalEl.querySelector('.evt-cap-code-toggle');
    var regenBtn = modalEl.querySelector('.evt-cap-regen-btn');
    var copyBtn  = modalEl.querySelector('.evt-cap-copy-btn');
    var badgeEl  = modalEl.querySelector('.evt-cap-copied-badge');
    var waLink   = modalEl.querySelector('.evt-cap-wa-link');
    var tgLink   = modalEl.querySelector('.evt-cap-tg-link');

    modalEl.addEventListener('show.bs.modal', function () {
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
    });

    function syncShareHrefs() {
        if (!textarea) return;
        var val = textarea.value || '';
        var tgText = val.split(shareUrl).join('').trim();
        if (waLink) waLink.href = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(val);
        if (tgLink) tgLink.href = 'https://telegram.me/share/url?url=' + encodeURIComponent(shareUrl) + '&text=' + encodeURIComponent(tgText);
    }

    function applyGeneratedCaption() {
        if (!textarea) return;
        var withDet  = !!(toggleEl && toggleEl.checked);
        var withCode = !!(codeToggleEl && codeToggleEl.checked);
        if (withCode) {
            textarea.value = withDet ? detailedCaptionCode : baseCaptionCode;
        } else {
            textarea.value = withDet ? detailedCaption : baseCaption;
        }
        syncShareHrefs();
    }

    function markCopied() {
        if (badgeEl) {
            badgeEl.classList.remove('d-none');
            setTimeout(function () { badgeEl.classList.add('d-none'); }, 2200);
        }
        if (copyBtn) {
            copyBtn.innerHTML = '<i class="fas fa-check me-1"></i>Tersalin!';
            setTimeout(function () { copyBtn.innerHTML = '<i class="fas fa-copy me-1"></i>Copy Caption'; }, 2200);
        }
        if (typeof window.lpShowToast === 'function') {
            window.lpShowToast('Caption share agenda berhasil disalin!', 'success');
        } else if (typeof window.wsShowToast === 'function') {
            window.wsShowToast('Caption share agenda berhasil disalin!', 'success');
        }
    }

    if (toggleEl) toggleEl.addEventListener('change', applyGeneratedCaption);
    if (codeToggleEl) codeToggleEl.addEventListener('change', applyGeneratedCaption);
    if (regenBtn) regenBtn.addEventListener('click', applyGeneratedCaption);
    if (textarea) textarea.addEventListener('input', syncShareHrefs);

    if (copyBtn && textarea) {
        copyBtn.addEventListener('click', function () {
            var txt = textarea.value || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(txt).then(markCopied).catch(function () {
                    textarea.select();
                    try { document.execCommand('copy'); markCopied(); } catch (e) {}
                });
            } else {
                textarea.select();
                try { document.execCommand('copy'); markCopied(); } catch (e) {}
            }
        });
    }
})();
</script>
