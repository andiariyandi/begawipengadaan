<?php
/**
 * Workspace 7-Slot Symmetrical App Bottom Navigation Bar (< 992px Only)
 * Order: Beranda (Landing Popup Hub) | Kelas | Event | [Presensi Center QR Circle] | Sertifikat | Workspace | Menu
 * Shares identical icon sizing, sheet UI, and `#bpUnifiedSideDrawer` with Landing Page.
 */
if (! empty($hideMobBottomBar) || ! empty($GLOBALS['ws_hide_mob_bottombar'])) {
    return;
}

$rawPath     = (string) service('uri')->getPath();
$currentPath = ltrim(preg_replace('#^index\.php/?#', '', trim($rawPath, '/')) ?? '', '/');

// Preserve distraction-free focus inside interactive exam/quiz rooms
if (str_contains($currentPath, 'kerjakan') || str_contains($currentPath, '/quiz')) {
    return;
}

$roles    = (array) session()->get('roles');
$wsUserId = (int) (session()->get('user_id') ?: 0);
$authSvc  = new \App\Services\Identity\AuthorizationService();
$wsAdminHomePath = $authSvc->getFirstAllowedWorkspaceAdminRoute($roles);

$wsRoleHomeUrl = match (true) {
    $wsAdminHomePath !== null && str_starts_with($currentPath, 'workspace/admin') => site_url($wsAdminHomePath),
    (in_array('trainer', $roles, true) || in_array('instructor', $roles, true)) && str_starts_with($currentPath, 'workspace/trainer') => route_to('workspace.trainer.home'),
    default => route_to('workspace.home'),
};

$unreadCount = 0;
if ($wsUserId > 0) {
    try {
        $notifService = new \App\Services\NotificationService();
        $unreadCount  = (int) $notifService->unreadCount($wsUserId, $roles);
    } catch (\Throwable) {
        $unreadCount = 0;
    }
}

$isMatch = static function (string $prefix) use ($currentPath): bool {
    $prefix = trim($prefix, '/');
    return $currentPath === $prefix || str_starts_with($currentPath, $prefix . '/');
};

$isTrainerNavCtx    = $isMatch('workspace/trainer');
$isKelasActive      = $isMatch('workspace/peserta/kelas-saya') || $isMatch('workspace/peserta/pembelajaran') || $isMatch('workspace/peserta/tugas') || $isMatch('workspace/trainer/kelas');
$isEventActive      = $isMatch('workspace/peserta/event-saya') || $isMatch('workspace/peserta/presensi-saya') || $isMatch('workspace/trainer/event-saya') || $isMatch('workspace/trainer/presensi-saya');
$isSertifikatActive = $isMatch('workspace/peserta/sertifikat') || $isMatch('workspace/peserta/transkrip');
$isWorkspaceActive  = in_array($currentPath, ['workspace', 'workspace/admin', 'workspace/trainer'], true);
$qrHistoryRouteName = $isTrainerNavCtx ? 'workspace.trainer.attendance' : 'workspace.participant.attendance';
?>

<!-- Popup Menu Beranda (Portal Landing Hub): Landing, Arena Belajar, Bunga Rampai, Regulasi, Event, Berita -->
<div class="bp-learnhub-backdrop d-lg-none" id="wsLandingHubBackdrop" aria-hidden="true"></div>
<div class="bp-learnhub-sheet d-lg-none" id="wsLandingHubSheet" role="dialog" aria-modal="true" aria-labelledby="wsLandingHubTitle">
    <div class="bp-learnhub-head">
        <strong id="wsLandingHubTitle"><i class="fas fa-compass text-primary me-1"></i> Pintasan Portal BegawiPengadaan</strong>
        <button type="button" class="bp-learnhub-close" id="wsLandingHubClose" aria-label="Tutup Menu Portal">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </div>
    <div class="bp-learnhub-grid2">
        <a href="<?= site_url('/') ?>" class="bp-learnhub-item bp-learnhub-item--compact">
            <span class="bp-learnhub-item__ico bp-learnhub-item__ico--blue"><i class="fas fa-home" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <span class="bp-learnhub-item__title">Landing Page</span>
                <span class="bp-learnhub-item__desc">Beranda Utama</span>
            </div>
        </a>
        <a href="<?= site_url('arena-belajar') ?>" class="bp-learnhub-item bp-learnhub-item--compact">
            <span class="bp-learnhub-item__ico bp-learnhub-item__ico--blue"><i class="fas fa-graduation-cap" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <span class="bp-learnhub-item__title">Arena Belajar</span>
                <span class="bp-learnhub-item__desc">Kelas &amp; Kursus</span>
            </div>
        </a>
        <a href="<?= site_url('bunga-rampai') ?>" class="bp-learnhub-item bp-learnhub-item--compact">
            <span class="bp-learnhub-item__ico bp-learnhub-item__ico--green"><i class="fas fa-book-reader" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <span class="bp-learnhub-item__title">Bunga Rampai</span>
                <span class="bp-learnhub-item__desc">Artikel &amp; Template</span>
            </div>
        </a>
        <a href="<?= route_to('workspace.regulations') ?>" class="bp-learnhub-item bp-learnhub-item--compact">
            <span class="bp-learnhub-item__ico bp-learnhub-item__ico--amber"><i class="fas fa-balance-scale" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <span class="bp-learnhub-item__title">Regulasi PBJ</span>
                <span class="bp-learnhub-item__desc">Portal Internal</span>
            </div>
        </a>
        <a href="<?= site_url('event') ?>" class="bp-learnhub-item bp-learnhub-item--compact">
            <span class="bp-learnhub-item__ico bp-learnhub-item__ico--green"><i class="far fa-calendar-alt" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <span class="bp-learnhub-item__title">Event</span>
                <span class="bp-learnhub-item__desc">Galeri Kegiatan</span>
            </div>
        </a>
        <a href="<?= site_url('berita') ?>" class="bp-learnhub-item bp-learnhub-item--compact">
            <span class="bp-learnhub-item__ico bp-learnhub-item__ico--amber"><i class="far fa-newspaper" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <span class="bp-learnhub-item__title">Berita</span>
                <span class="bp-learnhub-item__desc">Galeri Publikasi</span>
            </div>
        </a>
    </div>
</div>

<nav class="bp-mob-bottombar bp-mob-bottombar--ws d-lg-none" aria-label="Navigasi Workspace Mobile">
    <!-- 1. Beranda (Landing Popup Hub) -->
    <button type="button" class="bp-mob-navitem" data-ws-landinghub-toggle="1" aria-expanded="false" aria-controls="wsLandingHubSheet" aria-label="Portal Beranda">
        <span class="bp-mob-ico-wrap"><i class="fas fa-home" aria-hidden="true"></i></span>
        <span class="bp-mob-lbl">Beranda</span>
    </button>

    <!-- 2. Kelas (Kelas Saya / Kelola Pengajar) -->
    <a href="<?= esc(route_to($isTrainerNavCtx ? 'workspace.trainer.home' : 'workspace.participant.classes'), 'attr') ?>" class="bp-mob-navitem <?= $isKelasActive ? 'is-active' : '' ?>">
        <span class="bp-mob-ico-wrap"><i class="fas fa-graduation-cap" aria-hidden="true"></i></span>
        <span class="bp-mob-lbl">Kelas</span>
    </a>

    <!-- 3. Event (Event Saya) -->
    <a href="<?= esc(route_to($isTrainerNavCtx ? 'workspace.trainer.events' : 'workspace.participant.events'), 'attr') ?>" class="bp-mob-navitem <?= $isEventActive ? 'is-active' : '' ?>">
        <span class="bp-mob-ico-wrap"><i class="far fa-calendar-alt" aria-hidden="true"></i></span>
        <span class="bp-mob-lbl">Event</span>
    </a>

    <!-- 4. Presensi (Dead Center Larger Raised Circle QR Scanner) -->
    <button type="button" class="bp-mob-navitem bp-mob-navitem--fab" id="wsQrPresensiFab" aria-label="Scan QR Code Presensi">
        <span class="bp-mob-fab-circle"><i class="fas fa-qrcode" aria-hidden="true"></i></span>
        <span class="bp-mob-lbl">Presensi</span>
    </button>

    <!-- 5. Sertifikat (Sertifikat Saya) -->
    <a href="<?= esc(route_to('workspace.participant.certificates'), 'attr') ?>" class="bp-mob-navitem <?= $isSertifikatActive ? 'is-active' : '' ?>">
        <span class="bp-mob-ico-wrap"><i class="fas fa-award" aria-hidden="true"></i></span>
        <span class="bp-mob-lbl">Sertifikat</span>
    </a>

    <!-- 6. Workspace -->
    <a href="<?= esc($wsRoleHomeUrl, 'attr') ?>" class="bp-mob-navitem <?= $isWorkspaceActive ? 'is-active' : '' ?>">
        <span class="bp-mob-ico-wrap"><i class="fas fa-th-large" aria-hidden="true"></i></span>
        <span class="bp-mob-lbl">Workspace</span>
    </a>

    <!-- 7. Menu (Single Unified Side Drawer) -->
    <button type="button" class="bp-mob-navitem" data-bp-drawer-open="1" aria-expanded="false" aria-controls="bpUnifiedSideDrawer" aria-label="Menu Lengkap">
        <span class="bp-mob-ico-wrap">
            <i class="fas fa-bars" aria-hidden="true"></i>
            <?php if ($unreadCount > 0): ?>
                <span class="bp-mob-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
            <?php endif; ?>
        </span>
        <span class="bp-mob-lbl">Menu</span>
    </button>
</nav>

<!-- Live Camera QR Code Presensi Modal -->
<div class="modal fade" id="wsQrScannerModal" tabindex="-1" aria-labelledby="wsQrScannerLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow-lg">
            <div class="modal-header ws-modal-head--navy py-3 px-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px; background: rgba(255,255,255,0.16); color: #fde68a;">
                        <i class="fas fa-qrcode"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="wsQrScannerLabel" style="font-size: 15px;">Scan QR Presensi</h5>
                        <small class="text-white-50 d-block" style="font-size: 11px;">Arahkan kamera ke QR Code kegiatan atau masukkan kode</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3 bg-light">
                <div id="wsQrReader" class="mb-2 position-relative">
                    <div class="text-center text-white p-4" id="wsQrCameraPlaceholder">
                        <i class="fas fa-camera fa-2x mb-2 opacity-75"></i>
                        <div class="small fw-semibold" id="wsQrStatusText">Menyiapkan kamera...</div>
                    </div>
                </div>

                <div id="wsQrAlertBox" class="alert py-2 px-3 small fw-semibold d-none mb-2 rounded-3" role="status"></div>

                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <label for="wsQrFileInput" class="btn btn-white bg-white border btn-sm rounded-3 fw-semibold flex-grow-1 mb-0 py-2" style="font-size: 13px; color: #082f5c; cursor: pointer; min-height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-image me-1 text-primary"></i> Pilih Gambar QR
                    </label>
                    <input type="file" id="wsQrFileInput" accept="image/*" class="d-none">
                    <a href="<?= esc(route_to($qrHistoryRouteName), 'attr') ?>" class="btn btn-outline-secondary btn-sm rounded-3 fw-semibold py-2" style="font-size: 13px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-history me-1"></i> Riwayat
                    </a>
                </div>

                <div class="card border shadow-2xs rounded-3 p-3 bg-white">
                    <form id="wsQrCheckinForm" action="<?= route_to($isTrainerNavCtx ? 'workspace.trainer.attendance.checkin' : 'workspace.participant.attendance.checkin') ?>" method="post" class="d-flex flex-column gap-2">
                        <?= csrf_field() ?>
                        <label for="wsQrManualInput" class="form-label mb-0 fw-bold small text-navy" style="font-size: 12.5px;">
                            Atau Masukkan Kode Presensi Secara Manual
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-key text-muted"></i></span>
                            <input type="text" id="wsQrManualInput" name="attendance_code" class="form-control text-uppercase font-monospace fw-semibold" placeholder="BGW-EVT-XXXXX" required autocomplete="off" style="min-height: 44px; font-size: 16px;">
                            <button type="submit" class="btn btn-primary fw-bold px-3" style="min-height: 44px;">
                                <i class="fas fa-check me-1"></i> Hadir
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    document.body.classList.add('has-bp-bottombar', 'has-ws-bottombar');

    // =========================================================
    // 1. PORTAL BERANDA POPUP CONTROLLER
    // =========================================================
    var hubSheet    = document.getElementById('wsLandingHubSheet');
    var hubBackdrop = document.getElementById('wsLandingHubBackdrop');
    var hubClose    = document.getElementById('wsLandingHubClose');

    function setWsLandingHub(open) {
        if (!hubSheet) return;
        document.body.classList.toggle('is-bp-learnhub-open', !!open);
        document.querySelectorAll('[data-ws-landinghub-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    window.__setBpLearnHub = setWsLandingHub;

    document.addEventListener('click', function (ev) {
        var toggleBtn = ev.target.closest('[data-ws-landinghub-toggle]');
        if (toggleBtn) {
            ev.preventDefault();
            if (window.__setBpSideDrawer) window.__setBpSideDrawer(false);
            setWsLandingHub(!document.body.classList.contains('is-bp-learnhub-open'));
        }
    });

    if (hubBackdrop) hubBackdrop.addEventListener('click', function () { setWsLandingHub(false); });
    if (hubClose) hubClose.addEventListener('click', function () { setWsLandingHub(false); });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') setWsLandingHub(false);
    });

    // =========================================================
    // 2. CAMERA QR PRESENSI SCANNER ENGINE
    // =========================================================
    var qrFab       = document.getElementById('wsQrPresensiFab');
    var qrModalEl   = document.getElementById('wsQrScannerModal');
    var qrReaderEl  = document.getElementById('wsQrReader');
    var qrStatusEl  = document.getElementById('wsQrStatusText');
    var qrAlertEl   = document.getElementById('wsQrAlertBox');
    var qrForm      = document.getElementById('wsQrCheckinForm');
    var qrInput     = document.getElementById('wsQrManualInput');
    var qrFileInput = document.getElementById('wsQrFileInput');

    var html5QrInstance = null;
    var nativeStream    = null;
    var nativeScanTimer = null;
    var isHandlingScan  = false;

    function showQrAlert(msg, type) {
        if (!qrAlertEl) return;
        qrAlertEl.className = 'alert py-2 px-3 small fw-semibold mb-2 rounded-3 ' + (type === 'success' ? 'alert-success' : (type === 'danger' ? 'alert-danger' : 'alert-info'));
        qrAlertEl.textContent = msg;
        qrAlertEl.classList.remove('d-none');
    }

    function resetQrPlaceholder() {
        if (!qrReaderEl) return;
        qrReaderEl.innerHTML = '<div class="text-center text-white p-4" id="wsQrCameraPlaceholder"><i class="fas fa-camera fa-2x mb-2 opacity-75"></i><div class="small fw-semibold" id="wsQrStatusText">Menyiapkan kamera...</div></div>';
        qrStatusEl = document.getElementById('wsQrStatusText');
    }

    function stopScanner() {
        if (nativeScanTimer) { clearInterval(nativeScanTimer); nativeScanTimer = null; }
        if (nativeStream) {
            try { nativeStream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
            nativeStream = null;
        }
        if (html5QrInstance) {
            try {
                var p = html5QrInstance.stop();
                if (p && typeof p.then === 'function') {
                    p.then(function () { html5QrInstance.clear(); }).catch(function () {});
                }
            } catch (e) {}
            html5QrInstance = null;
        }
        resetQrPlaceholder();
    }

    function handleQrDecoded(rawText) {
        if (isHandlingScan || !rawText) return;
        isHandlingScan = true;
        var text = String(rawText).trim();
        stopScanner();
        if (navigator.vibrate) { try { navigator.vibrate(70); } catch (e) {} }

        if (/^https?:\/\//i.test(text)) {
            try {
                var parsed = new URL(text);
                if (parsed.origin === window.location.origin && /\/event\/[^/]+\/(presensi|masuk)/i.test(parsed.pathname)) {
                    showQrAlert('QR Kegiatan valid terdeteksi. Membuka konfirmasi kehadiran...', 'success');
                    window.location.href = parsed.href;
                    return;
                }
                var urlCode = parsed.searchParams.get('code') || parsed.searchParams.get('kode') || parsed.searchParams.get('attendance_code');
                if (urlCode && qrInput && qrForm) {
                    qrInput.value = urlCode.trim().toUpperCase();
                    showQrAlert('Kode ditemukan: ' + qrInput.value + '. Mengirim presensi...', 'success');
                    qrForm.submit();
                    return;
                }
            } catch (e) {}
        }

        if (qrInput && qrForm) {
            qrInput.value = text.toUpperCase();
            showQrAlert('QR Terbaca: ' + qrInput.value + '. Mencatat kehadiran...', 'success');
            qrForm.submit();
        }
    }

    function loadHtml5QrcodeLib(cb) {
        if (window.Html5Qrcode) { cb(true); return; }
        var script = document.createElement('script');
        script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
        script.async = true;
        script.onload = function () { cb(!!window.Html5Qrcode); };
        script.onerror = function () { cb(false); };
        document.head.appendChild(script);
    }

    function startNativeBarcodeFallback() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showQrAlert('Kamera tidak tersedia pada peramban ini. Silakan masukkan kode presensi di bawah.', 'danger');
            return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } }).then(function (stream) {
            nativeStream = stream;
            qrReaderEl.innerHTML = '';
            var video = document.createElement('video');
            video.setAttribute('playsinline', 'true');
            video.muted = true;
            video.srcObject = stream;
            qrReaderEl.appendChild(video);
            video.play();

            if ('BarcodeDetector' in window) {
                var detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                nativeScanTimer = setInterval(function () {
                    if (video.readyState === 4) {
                        detector.detect(video).then(function (codes) {
                            if (codes && codes.length > 0 && codes[0].rawValue) {
                                handleQrDecoded(codes[0].rawValue);
                            }
                        }).catch(function () {});
                    }
                }, 260);
            } else {
                showQrAlert('Kamera aktif. Gunakan "Pilih Gambar QR" atau ketik kode di bawah.', 'info');
            }
        }).catch(function () {
            if (qrStatusEl) qrStatusEl.textContent = 'Izin kamera tidak diberikan / perangkat tanpa kamera.';
            showQrAlert('Kamera tidak dapat diakses. Anda tetap dapat memasukkan kode presensi secara manual di bawah.', 'danger');
        });
    }

    function startCameraScanner() {
        isHandlingScan = false;
        if (qrAlertEl) qrAlertEl.classList.add('d-none');
        if (qrStatusEl) qrStatusEl.textContent = 'Mengaktifkan kamera...';

        loadHtml5QrcodeLib(function (loaded) {
            if (loaded && qrReaderEl) {
                try {
                    qrReaderEl.innerHTML = '';
                    html5QrInstance = new window.Html5Qrcode('wsQrReader');
                    html5QrInstance.start(
                        { facingMode: 'environment' },
                        { fps: 12, qrbox: { width: 220, height: 220 } },
                        handleQrDecoded,
                        function () {}
                    ).catch(function () {
                        html5QrInstance = null;
                        startNativeBarcodeFallback();
                    });
                } catch (e) {
                    startNativeBarcodeFallback();
                }
            } else {
                startNativeBarcodeFallback();
            }
        });
    }

    if (qrModalEl) {
        qrModalEl.addEventListener('show.bs.modal', function () {
            if (qrModalEl.parentElement !== document.body) {
                document.body.appendChild(qrModalEl);
            }
            setWsLandingHub(false);
            if (window.__setBpSideDrawer) window.__setBpSideDrawer(false);
        });

        qrModalEl.addEventListener('shown.bs.modal', function () {
            startCameraScanner();
        });

        qrModalEl.addEventListener('hidden.bs.modal', function () {
            stopScanner();
        });
    }

    if (qrFab && qrModalEl) {
        qrFab.addEventListener('click', function () {
            setWsLandingHub(false);
            if (window.__setBpSideDrawer) window.__setBpSideDrawer(false);
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(qrModalEl).show();
            }
        });
    }

    if (qrFileInput) {
        qrFileInput.addEventListener('change', function (ev) {
            var file = ev.target.files && ev.target.files[0];
            if (!file) return;
            loadHtml5QrcodeLib(function (loaded) {
                if (!loaded) {
                    showQrAlert('Gagal memuat pembaca gambar QR. Silakan input kode manual.', 'danger');
                    return;
                }
                stopScanner();
                var tempScanner = new window.Html5Qrcode('wsQrReader');
                tempScanner.scanFile(file, true).then(function (decodedText) {
                    qrFileInput.value = '';
                    handleQrDecoded(decodedText);
                }).catch(function () {
                    qrFileInput.value = '';
                    showQrAlert('QR Code tidak terdeteksi dalam gambar yang dipilih.', 'danger');
                    Promise.resolve(tempScanner.clear()).catch(function () {}).finally(function () {
                        startCameraScanner();
                    });
                });
            });
        });
    }
})();
</script>
