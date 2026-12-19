<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('pageStyles') ?>
<style>
    /* Maksimalkan area kerja In-App Browser dengan tetap mempertahankan sidebar & topbar workspace */
    @media (min-width: 992px) {
        body.workspace-body .workspace-container,
        body.workspace-body .workspace-breadcrumb > .container,
        body.workspace-body .workspace-shell > .container {
            max-width: 100% !important;
            padding-left: 14px !important;
            padding-right: 14px !important;
        }
    }

    body.workspace-body .workspace-shell {
        padding-top: 6px !important;
        padding-bottom: 10px !important;
    }

    /* Kunci scroll & sembunyikan chrome luar saat Mode Layar Penuh Website (dalam tab browser) */
    html.ws-iab-fs-lock,
    body.ws-iab-fs-lock {
        overflow: hidden !important;
        height: 100dvh !important;
        overscroll-behavior: none !important;
    }

    body.ws-iab-fs-lock .bp-topbar,
    body.ws-iab-fs-lock .workspace-breadcrumb,
    body.ws-iab-fs-lock aside.workspace-sidebar-wrap,
    body.ws-iab-fs-lock footer,
    body.ws-iab-fs-lock .ws-mob-bottom-nav,
    body.ws-iab-fs-lock .bp-mobile-bottombar,
    body.ws-iab-fs-lock .bp-floating-chrome,
    body.ws-iab-fs-lock .scroll-to-top {
        display: none !important;
    }

    body.ws-iab-fs-lock .page-wrapper,
    body.ws-iab-fs-lock .workspace-shell,
    body.ws-iab-fs-lock .workspace-container,
    body.ws-iab-fs-lock .workspace-layout-row,
    body.ws-iab-fs-lock main.workspace-content {
        position: static !important;
        transform: none !important;
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        height: 100dvh !important;
        min-height: 100dvh !important;
        overflow: hidden !important;
    }

    .ws-iab-shell {
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border: 1px solid #dbe4f0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        height: calc(100vh - 142px);
        min-height: 580px;
    }

    /* Mode Layar Penuh Halaman Website (edge-to-edge dalam viewport tab, bukan OS fullscreen) */
    .ws-iab-shell.is-expanded {
        position: fixed !important;
        inset: 0 !important;
        top: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100dvh !important;
        max-width: 100vw !important;
        max-height: 100dvh !important;
        min-height: 100dvh !important;
        margin: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        z-index: 2147483000 !important;
    }

    .ws-iab-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 10px;
        min-height: 34px;
        background: linear-gradient(90deg, #0b2545 0%, #133c72 100%);
        color: #ffffff;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        flex-shrink: 0;
    }

    .ws-iab-bar__identity {
        display: flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
    }

    .ws-iab-bar__chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(16, 185, 129, 0.18);
        border: 1px solid rgba(16, 185, 129, 0.4);
        color: #a7f3d0;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.02em;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .ws-iab-bar__title {
        margin: 0;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.2;
        color: #ffffff;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ws-iab-bar__actions {
        display: flex;
        align-items: center;
        gap: 5px;
        flex-shrink: 0;
    }

    .ws-iab-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, 0.24);
        background: rgba(255, 255, 255, 0.1);
        color: #ffffff;
        font-size: 11px;
        font-weight: 600;
        line-height: 1.3;
        cursor: pointer;
        transition: background 0.16s ease, border-color 0.16s ease;
    }

    .ws-iab-btn:hover {
        background: rgba(255, 255, 255, 0.2);
        border-color: rgba(255, 255, 255, 0.42);
        color: #ffffff;
    }

    .ws-iab-viewport {
        position: relative;
        flex: 1 1 auto;
        width: 100%;
        height: 100%;
        min-height: 0;
        background: #f8fafc;
        overflow: hidden;
        overscroll-behavior: contain;
    }

    .ws-iab-frame {
        display: block;
        width: 100%;
        height: 100%;
        border: 0;
        background: #ffffff;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }

    .ws-iab-loader {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
        background: #f8fafc;
        color: #334155;
        z-index: 2;
        transition: opacity 0.25s ease;
    }

    .ws-iab-loader.is-hidden {
        opacity: 0;
        pointer-events: none;
    }

    .ws-iab-notice {
        padding: 5px 10px;
        background: #eff6ff;
        border-bottom: 1px solid #bfdbfe;
        color: #1e3a8a;
        font-size: 11.5px;
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-shrink: 0;
    }

    .ws-iab-notice.is-open {
        display: flex;
    }

    @media (max-width: 991.98px) {
        .ws-iab-shell {
            height: calc(100dvh - 150px);
            min-height: 480px;
            border-radius: 10px;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$launchUrl = route_to('workspace.monitoring-rup.launch', $launchToken ?? '')
    ?: site_url('workspace/monitoring-rup/launch/' . urlencode((string) ($launchToken ?? '')));
?>
<div class="ws-iab-shell" id="wsMonitoringRupShell">
    <div class="ws-iab-bar">
        <div class="ws-iab-bar__identity">
            <span class="ws-iab-bar__chip">
                <i class="fas fa-lock"></i> Biro PBJ
            </span>
            <h1 class="ws-iab-bar__title">Monitoring RUP</h1>
        </div>
        <div class="ws-iab-bar__actions">
            <button type="button" class="ws-iab-btn" id="btnIabInfo" title="Informasi Akses">
                <i class="fas fa-info-circle"></i>
                <span class="d-none d-sm-inline">Info</span>
            </button>
            <button type="button" class="ws-iab-btn" id="btnIabRefresh" title="Muat Ulang Monitoring RUP">
                <i class="fas fa-sync-alt"></i>
                <span class="d-none d-sm-inline">Muat Ulang</span>
            </button>
            <button type="button" class="ws-iab-btn" id="btnIabExpand" title="Mode Layar Penuh">
                <i class="fas fa-expand"></i>
                <span class="d-none d-sm-inline" id="btnIabExpandLabel">Layar Penuh</span>
            </button>
        </div>
    </div>

    <div class="ws-iab-notice" id="wsIabNotice">
        <span>
            <i class="fas fa-shield-alt me-1"></i>
            Tampilan berjalan lewat gateway terproteksi Biro PBJ tanpa menampilkan URL sumber.
        </span>
        <button type="button" class="btn-close btn-close-sm flex-shrink-0" id="btnIabNoticeClose" aria-label="Tutup"></button>
    </div>

    <div class="ws-iab-viewport">
        <div class="ws-iab-loader" id="wsIabLoader">
            <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
            <div class="small fw-semibold text-secondary">Memuat Monitoring RUP...</div>
        </div>
        <iframe
            id="wsMonitoringRupFrame"
            class="ws-iab-frame"
            src="<?= esc($launchUrl) ?>"
            title="Monitoring RUP Biro PBJ Provinsi Lampung"
            referrerpolicy="no-referrer"
            allowfullscreen
            loading="eager"></iframe>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const shell       = document.getElementById('wsMonitoringRupShell');
    const frame       = document.getElementById('wsMonitoringRupFrame');
    const loader      = document.getElementById('wsIabLoader');
    const btnRefresh  = document.getElementById('btnIabRefresh');
    const btnExpand   = document.getElementById('btnIabExpand');
    const expandLabel = document.getElementById('btnIabExpandLabel');
    const btnInfo     = document.getElementById('btnIabInfo');
    const notice      = document.getElementById('wsIabNotice');
    const noticeClose = document.getElementById('btnIabNoticeClose');

    const refreshEndpoint = <?= json_encode(route_to('workspace.monitoring-rup.refresh-token') ?: site_url('workspace/monitoring-rup/refresh-token')) ?>;
    const csrfName        = <?= json_encode(csrf_token()) ?>;
    let csrfHash          = <?= json_encode(csrf_hash()) ?>;
    let savedScrollY      = 0;

    function hideLoader() {
        if (loader) loader.classList.add('is-hidden');
    }

    if (frame) {
        frame.addEventListener('load', hideLoader);
        setTimeout(hideLoader, 4500);
    }

    if (btnInfo && notice) {
        btnInfo.addEventListener('click', function () {
            notice.classList.toggle('is-open');
        });
    }
    if (noticeClose && notice) {
        noticeClose.addEventListener('click', function () {
            notice.classList.remove('is-open');
        });
    }

    if (btnRefresh && frame) {
        btnRefresh.addEventListener('click', async function () {
            if (loader) loader.classList.remove('is-hidden');
            btnRefresh.disabled = true;
            try {
                const body = new URLSearchParams();
                body.append(csrfName, csrfHash);
                const resp = await fetch(refreshEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body.toString(),
                    credentials: 'same-origin'
                });
                const data = await resp.json();
                if (data && data.csrf_hash) {
                    csrfHash = data.csrf_hash;
                }
                if (resp.ok && data && data.success && data.frame_url) {
                    frame.src = data.frame_url;
                } else {
                    window.location.reload();
                }
            } catch (e) {
                window.location.reload();
            } finally {
                btnRefresh.disabled = false;
            }
        });
    }

    function applyFullscreenState(active) {
        if (!shell) return;
        shell.classList.toggle('is-expanded', active);
        if (active) {
            savedScrollY = window.scrollY || window.pageYOffset || 0;
            document.documentElement.classList.add('ws-iab-fs-lock');
            document.body.classList.add('ws-iab-fs-lock');
        } else {
            document.documentElement.classList.remove('ws-iab-fs-lock');
            document.body.classList.remove('ws-iab-fs-lock');
            window.scrollTo(0, savedScrollY);
        }
        const icon = btnExpand ? btnExpand.querySelector('i') : null;
        if (icon) {
            icon.className = active ? 'fas fa-compress' : 'fas fa-expand';
        }
        if (expandLabel) {
            expandLabel.textContent = active ? 'Keluar' : 'Layar Penuh';
        }
    }

    if (btnExpand && shell) {
        btnExpand.addEventListener('click', function () {
            const nextState = !shell.classList.contains('is-expanded');
            applyFullscreenState(nextState);
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && shell.classList.contains('is-expanded')) {
                applyFullscreenState(false);
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
