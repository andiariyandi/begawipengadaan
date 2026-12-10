<?php
/**
 * Shared Floating Chrome (Single Source of Truth for Landing & Workspace):
 * - Floating WhatsApp Helpdesk Chat
 * - Floating Info & Pengumuman Trigger + Swipeable Card Modal
 * - Circular Progress Scroll-to-Top (#bpBackToTop)
 * - Global Scroll Sync, Modal Polyfill/Accessibility & Top Nav Progress Script
 */
?>
<?= $this->include('landing/components/whatsapp_chat') ?>
<?= $this->include('landing/components/home_promo_popup') ?>

<?php
$lpSession   = session();
$lpFlashList = [];
$lpTicketNum = trim((string) ($lpSession->getFlashdata('ticket_number') ?: ''));
$flashSpec   = [
    'success'            => ['mode' => 'modal', 'type' => 'success', 'title' => 'Berhasil Diproses', 'badge' => 'Berhasil'],
    'message'            => ['mode' => 'modal', 'type' => 'success', 'title' => 'Pendaftaran Berhasil', 'badge' => 'Berhasil'],
    'contact_success'    => ['mode' => 'modal', 'type' => 'success', 'title' => 'Permohonan Terkirim', 'badge' => 'Tiket Dibuat'],
    'survey_success'     => ['mode' => 'modal', 'type' => 'success', 'title' => 'Survei IKM Tercatat', 'badge' => 'Terima Kasih'],
    'newsletter_success' => ['mode' => 'modal', 'type' => 'success', 'title' => 'Langganan Newsletter Aktif', 'badge' => 'Berhasil'],
    'error'              => ['mode' => 'modal', 'type' => 'error',   'title' => 'Terjadi Kesalahan', 'badge' => 'Gagal'],
    'contact_error'      => ['mode' => 'modal', 'type' => 'error',   'title' => 'Pengiriman Gagal', 'badge' => 'Gagal'],
    'survey_error'       => ['mode' => 'modal', 'type' => 'error',   'title' => 'Validasi Survei', 'badge' => 'Gagal'],
    'newsletter_error'   => ['mode' => 'modal', 'type' => 'error',   'title' => 'Gagal Berlangganan', 'badge' => 'Gagal'],
    'warning'            => ['mode' => 'toast', 'type' => 'warning', 'title' => 'Perhatian', 'badge' => 'Peringatan'],
    'info'               => ['mode' => 'toast', 'type' => 'info',    'title' => 'Informasi', 'badge' => 'Info'],
];
if (! isset($GLOBALS['__begawi_workspace_flash_rendered']) && ! isset($GLOBALS['__begawi_dashboard_flash_rendered'])) {
    foreach ($flashSpec as $fKey => $cfg) {
        $rawVal = $lpSession->getFlashdata($fKey);
        if (! is_string($rawVal) || trim($rawVal) === '') {
            continue;
        }
        $msgText = trim($rawVal);
        $mode    = $cfg['mode'];
        if ($fKey === 'success' && (str_starts_with($msgText, 'Ditambahkan ke bookmark:') || (($_GET['mode'] ?? '') === 'interaktif'))) {
            $mode = 'toast';
        }
        $detail = '';
        if ($fKey === 'survey_success' && $lpTicketNum !== '' && ! str_contains($msgText, $lpTicketNum)) {
            $detail = 'Nomor Tiket Survei: ' . $lpTicketNum;
        }
        $lpFlashList[] = [
            'key'     => $fKey,
            'mode'    => $mode,
            'type'    => $cfg['type'],
            'title'   => $cfg['title'],
            'badge'   => $cfg['badge'],
            'message' => $msgText,
            'detail'  => $detail,
        ];
    }
}
if (! empty($GLOBALS['lp_pending_feedback']) && is_array($GLOBALS['lp_pending_feedback'])) {
    foreach ($GLOBALS['lp_pending_feedback'] as $pf) {
        if (! is_array($pf) || empty($pf['message'])) {
            continue;
        }
        $lpFlashList[] = [
            'key'     => 'page_feedback',
            'mode'    => ($pf['mode'] ?? 'modal') === 'toast' ? 'toast' : 'modal',
            'type'    => (string) ($pf['type'] ?? 'info'),
            'title'   => (string) ($pf['title'] ?? 'Informasi'),
            'badge'   => (string) ($pf['badge'] ?? 'Informasi'),
            'message' => trim((string) $pf['message']),
            'detail'  => trim((string) ($pf['detail'] ?? '')),
        ];
    }
}
?>
<!-- Unified Landing Global Floating Toast Stack -->
<div class="lp-float-toast-stack" id="lpFloatToastStack" aria-live="polite" aria-atomic="true"></div>

<!-- 1. Unified Landing Action Confirmation Modal -->
<div class="modal fade lp-confirm-modal" id="lpConfirmModal" tabindex="-1" aria-labelledby="lpConfirmTitle" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered lp-cmodal-dialog" style="max-width: 430px;">
        <div class="modal-content lp-cmodal__content">
            <div id="lpCmodalBar" class="lp-cmodal__bar lp-cmodal__bar--primary"></div>
            <div class="modal-body p-4 text-center">
                <div id="lpConfirmIcon" class="lp-cmodal__icon lp-cmodal__icon--primary">
                    <i class="fas fa-check-circle" aria-hidden="true"></i>
                </div>
                <div>
                    <span id="lpCmodalBadge" class="lp-cmodal__badge lp-cmodal__badge--primary">Konfirmasi Tindakan</span>
                </div>
                <h5 class="lp-cmodal__title" id="lpConfirmTitle">Konfirmasi Tindakan</h5>
                <p class="lp-cmodal__message" id="lpConfirmMessage">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
                <div class="lp-cmodal__detail d-none" id="lpCmodalDetail"></div>
                <div class="lp-cmodal__actions">
                    <button type="button" class="btn btn-outline-secondary" id="lpConfirmCancelBtn" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="lpConfirmOkBtn">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. Unified Landing Status Feedback Modal (Sukses, Gagal, Peringatan, Info) -->
<div class="modal fade lp-status-modal" id="lpStatusFeedbackModal" tabindex="-1" aria-labelledby="lpStatusTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered lp-cmodal-dialog" style="max-width: 420px;">
        <div class="modal-content lp-cmodal__content">
            <div id="lpSmodalBar" class="lp-cmodal__bar lp-cmodal__bar--success"></div>
            <div class="modal-body p-4 text-center">
                <div id="lpSmodalIconWrap" class="lp-cmodal__icon lp-cmodal__icon--success">
                    <i id="lpSmodalIcon" class="fas fa-check-circle" aria-hidden="true"></i>
                </div>
                <div>
                    <span id="lpSmodalBadge" class="lp-cmodal__badge lp-cmodal__badge--success">Berhasil</span>
                </div>
                <h5 class="lp-cmodal__title" id="lpStatusTitle">Berhasil Diproses</h5>
                <p class="lp-cmodal__message" id="lpStatusMessage"></p>
                <div class="lp-cmodal__detail d-none" id="lpStatusDetail"></div>
                <div class="lp-cmodal__actions">
                    <button type="button" class="btn btn-success" id="lpStatusCloseBtn" data-bs-dismiss="modal">Mengerti</button>
                </div>
            </div>
        </div>
    </div>
</div>

<a href="#" data-target="html" class="scroll-to-target scroll-to-top bp-btt" id="bpBackToTop" aria-label="Kembali ke Atas" title="Kembali ke Atas">
    <svg class="bp-btt__svg" viewBox="0 0 48 48" aria-hidden="true">
        <circle class="bp-btt__track" cx="24" cy="24" r="20"></circle>
        <circle class="bp-btt__ring" id="bpBttRing" cx="24" cy="24" r="20"></circle>
    </svg>
    <span class="bp-btt__core" aria-hidden="true">
        <iconify-icon icon="solar:arrow-up-linear"></iconify-icon>
    </span>
    <span class="scroll-to-top__wrapper d-none" aria-hidden="true"><span class="scroll-to-top__inner"></span></span>
    <span class="scroll-to-top__text visually-hidden">Kembali ke Atas</span>
</a>

<script>
(function() {
    var header = document.querySelector('.main-header');
    var bttBtn = document.getElementById('bpBackToTop');
    var bttRing = document.getElementById('bpBttRing');
    var bttCircumference = 125.66;
    var scrollRafPending = false;

    var syncScrollUi = function() {
        scrollRafPending = false;
        var y = window.scrollY || window.pageYOffset || 0;
        if (header) {
            header.classList.toggle('is-scrolled', y > 30);
        }
        if (bttBtn) {
            var docH = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            var ratio = Math.min(1, Math.max(0, y / docH));
            bttBtn.classList.toggle('show', y > 280);
            if (bttRing) {
                bttRing.style.strokeDashoffset = (bttCircumference * (1 - ratio)).toFixed(2);
            }
        }
    };

    window.addEventListener('scroll', function() {
        if (!scrollRafPending) {
            scrollRafPending = true;
            requestAnimationFrame(syncScrollUi);
        }
    }, { passive: true });
    syncScrollUi();

    if (bttBtn) {
        bttBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    var mobileSurveyBtn = document.querySelector('.mobile-survey-btn');
    if (mobileSurveyBtn) {
        mobileSurveyBtn.addEventListener('click', function() {
            var wrapper = document.querySelector('.mobile-nav__wrapper');
            if (wrapper) wrapper.classList.remove('expanded');
            document.body.classList.remove('locked');
        });
    }

    // Polyfill bootstrap.Modal.getOrCreateInstance for Bootstrap 5.0 bundles
    function applyBootstrapModalPolyfill() {
        if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal && typeof window.bootstrap.Modal.getOrCreateInstance !== 'function') {
            window.bootstrap.Modal.getOrCreateInstance = function(element, config) {
                var inst = typeof window.bootstrap.Modal.getInstance === 'function'
                    ? window.bootstrap.Modal.getInstance(element)
                    : null;
                return inst || new window.bootstrap.Modal(element, config);
            };
        }
    }
    applyBootstrapModalPolyfill();
    document.addEventListener('DOMContentLoaded', applyBootstrapModalPolyfill);

    // Prevent Bootstrap aria-hidden focus warning when dismissing modals
    document.addEventListener('show.bs.modal', function(evt) {
        if (evt.target) {
            evt.target._bpLastTrigger = evt.relatedTarget || document.activeElement;
        }
    });
    document.addEventListener('hide.bs.modal', function(evt) {
        var modalEl = evt.target;
        if (modalEl && document.activeElement && modalEl.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    });
    document.addEventListener('hidden.bs.modal', function(evt) {
        var modalEl = evt.target;
        if (modalEl && document.activeElement && modalEl.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
        var triggerEl = modalEl && modalEl._bpLastTrigger;
        if (triggerEl && typeof triggerEl.focus === 'function' && document.body.contains(triggerEl)) {
            triggerEl.focus({ preventScroll: true });
        }
    });

    // Global Landing Toast Renderer (reusable & XSS-safe via textContent)
    window.lpShowToast = function(message, variant) {
        var stack = document.getElementById('lpFloatToastStack');
        if (!stack || !message) return;
        var tone = ['success', 'error', 'warning', 'info'].indexOf(variant) !== -1 ? variant : 'info';
        var iconMap = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-triangle',
            warning: 'fas fa-exclamation-circle',
            info: 'fas fa-info-circle'
        };
        var item = document.createElement('div');
        item.className = 'lp-float-toast lp-float-toast--' + tone;
        item.setAttribute('role', tone === 'error' ? 'alert' : 'status');

        var icoWrap = document.createElement('span');
        icoWrap.className = 'lp-float-toast__ico';
        icoWrap.innerHTML = '<i class="' + iconMap[tone] + '" aria-hidden="true"></i>';

        var msgEl = document.createElement('div');
        msgEl.className = 'lp-float-toast__msg';
        msgEl.textContent = String(message);

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'lp-float-toast__close';
        closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
        closeBtn.innerHTML = '&times;';

        var dismiss = function() {
            item.classList.add('is-hiding');
            setTimeout(function() { if (item.parentNode) item.parentNode.removeChild(item); }, 240);
        };
        closeBtn.addEventListener('click', dismiss);

        item.appendChild(icoWrap);
        item.appendChild(msgEl);
        item.appendChild(closeBtn);
        stack.appendChild(item);

        requestAnimationFrame(function() { item.classList.add('is-visible'); });
        setTimeout(dismiss, 5200);
    };

    // Unified Status Feedback Pop-up Modal (Sukses, Gagal, Peringatan, Info)
    window.lpShowStatusModal = function(opts) {
        opts = opts || {};
        var modalEl = document.getElementById('lpStatusFeedbackModal');
        if (!modalEl || typeof window.bootstrap === 'undefined' || !window.bootstrap.Modal) {
            if (opts.message && typeof window.lpShowToast === 'function') {
                window.lpShowToast(opts.message, opts.type === 'danger' ? 'error' : (opts.type || 'info'));
            }
            return Promise.resolve();
        }

        var tone = String(opts.type || 'info').toLowerCase();
        if (tone === 'danger') tone = 'error';
        var toneMap = {
            success: { mod: 'success', icon: 'fas fa-check-circle',        badge: 'Berhasil',        title: 'Berhasil Diproses', btn: 'btn-success',          btnText: 'Selesai' },
            error:   { mod: 'danger',  icon: 'fas fa-times-circle',        badge: 'Gagal',           title: 'Terjadi Kesalahan', btn: 'btn-danger',           btnText: 'Tutup' },
            warning: { mod: 'warning', icon: 'fas fa-exclamation-triangle', badge: 'Peringatan',     title: 'Perhatian',         btn: 'btn-warning text-dark', btnText: 'Mengerti' },
            info:    { mod: 'info',    icon: 'fas fa-info-circle',         badge: 'Informasi',       title: 'Informasi Portal',  btn: 'btn-primary',          btnText: 'Mengerti' }
        };
        var cfg = toneMap[tone] || toneMap.info;

        var barEl      = document.getElementById('lpSmodalBar');
        var iconWrapEl = document.getElementById('lpSmodalIconWrap');
        var iconEl     = document.getElementById('lpSmodalIcon');
        var badgeEl    = document.getElementById('lpSmodalBadge');
        var titleEl    = document.getElementById('lpStatusTitle');
        var msgEl      = document.getElementById('lpStatusMessage');
        var detailEl   = document.getElementById('lpStatusDetail');
        var closeBtn   = document.getElementById('lpStatusCloseBtn');

        if (barEl)      barEl.className      = 'lp-cmodal__bar lp-cmodal__bar--' + cfg.mod;
        if (iconWrapEl) iconWrapEl.className = 'lp-cmodal__icon lp-cmodal__icon--' + cfg.mod;
        if (iconEl)     iconEl.className     = opts.icon || cfg.icon;
        if (badgeEl) {
            badgeEl.className   = 'lp-cmodal__badge lp-cmodal__badge--' + cfg.mod;
            badgeEl.textContent = opts.badge || cfg.badge;
        }
        if (titleEl) titleEl.textContent = opts.title || cfg.title;
        if (msgEl)   msgEl.textContent   = opts.message || '';
        if (detailEl) {
            if (opts.detail) {
                detailEl.textContent = opts.detail;
                detailEl.classList.remove('d-none');
            } else {
                detailEl.textContent = '';
                detailEl.classList.add('d-none');
            }
        }
        if (closeBtn) {
            closeBtn.className   = 'btn ' + cfg.btn;
            closeBtn.textContent = opts.btnText || cfg.btnText;
        }

        return new Promise(function(resolve) {
            var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            modalEl.addEventListener('hidden.bs.modal', function() { resolve(); }, { once: true });
            modal.show();
        });
    };
    window.lpShowSuccessModal = function(message, opts) {
        return window.lpShowStatusModal(Object.assign({}, opts || {}, { type: 'success', message: message }));
    };
    window.lpShowErrorModal = function(message, opts) {
        return window.lpShowStatusModal(Object.assign({}, opts || {}, { type: 'error', message: message }));
    };

    var initialFlashes = <?= json_encode($lpFlashList, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    if (Array.isArray(initialFlashes) && initialFlashes.length > 0) {
        var dispatchInitialFlashes = function() {
            var modalItem = null;
            initialFlashes.forEach(function(fl) {
                if (fl.mode === 'modal' && !modalItem) {
                    modalItem = fl;
                } else {
                    window.lpShowToast(fl.message, fl.type === 'error' ? 'error' : (fl.type || 'info'));
                }
            });
            if (modalItem) {
                window.lpShowStatusModal({
                    type: modalItem.type,
                    badge: modalItem.badge,
                    title: modalItem.title,
                    message: modalItem.message,
                    detail: modalItem.detail || ''
                });
            }
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', dispatchInitialFlashes, { once: true });
        } else {
            dispatchInitialFlashes();
        }
    }

    // Unified Landing Confirmation Modal & [data-lp-confirm] Interceptor
    window.lpConfirm = function(opts) {
        opts = opts || {};
        var modalEl = document.getElementById('lpConfirmModal');
        if (!modalEl || typeof window.bootstrap === 'undefined' || !window.bootstrap.Modal) {
            return Promise.resolve(true);
        }
        var tone = String(opts.variant || 'primary').toLowerCase();
        var toneMap = {
            danger:  { mod: 'danger',  icon: 'fas fa-exclamation-triangle', badge: 'Konfirmasi Hapus / Tolak', btn: 'btn-danger' },
            warning: { mod: 'warning', icon: 'fas fa-clock',                badge: 'Konfirmasi Perubahan',    btn: 'btn-warning text-dark' },
            success: { mod: 'success', icon: 'fas fa-check-circle',         badge: 'Konfirmasi Persetujuan',  btn: 'btn-success' },
            primary: { mod: 'primary', icon: 'fas fa-check-circle',         badge: 'Konfirmasi Tindakan',     btn: 'btn-primary' }
        };
        var cfg = toneMap[tone] || toneMap.primary;

        var barEl    = document.getElementById('lpCmodalBar');
        var icoEl    = document.getElementById('lpConfirmIcon');
        var badgeEl  = document.getElementById('lpCmodalBadge');
        var titleEl  = document.getElementById('lpConfirmTitle');
        var msgEl    = document.getElementById('lpConfirmMessage');
        var detailEl = document.getElementById('lpCmodalDetail');
        var okBtn    = document.getElementById('lpConfirmOkBtn');

        if (barEl) barEl.className = 'lp-cmodal__bar lp-cmodal__bar--' + cfg.mod;
        if (icoEl) {
            icoEl.className = 'lp-cmodal__icon lp-cmodal__icon--' + cfg.mod;
            icoEl.innerHTML = '<i class="' + cfg.icon + '" aria-hidden="true"></i>';
        }
        if (badgeEl) {
            badgeEl.className = 'lp-cmodal__badge lp-cmodal__badge--' + cfg.mod;
            badgeEl.textContent = opts.badge || cfg.badge;
        }
        if (titleEl) titleEl.textContent = opts.title || 'Konfirmasi Tindakan';
        if (msgEl)   msgEl.textContent   = opts.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
        if (detailEl) {
            if (opts.detail) {
                detailEl.textContent = opts.detail;
                detailEl.classList.remove('d-none');
            } else {
                detailEl.textContent = '';
                detailEl.classList.add('d-none');
            }
        }
        if (okBtn) {
            okBtn.textContent = opts.confirmText || 'Ya, Lanjutkan';
            okBtn.className = 'btn ' + cfg.btn;
        }

        return new Promise(function(resolve) {
            var settled = false;
            var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);

            var onConfirm = function() {
                settled = true;
                cleanup();
                modal.hide();
                resolve(true);
            };
            var onHidden = function() {
                cleanup();
                if (!settled) resolve(false);
            };
            var cleanup = function() {
                if (okBtn) okBtn.removeEventListener('click', onConfirm);
                modalEl.removeEventListener('hidden.bs.modal', onHidden);
            };

            if (okBtn) okBtn.addEventListener('click', onConfirm, { once: true });
            modalEl.addEventListener('hidden.bs.modal', onHidden, { once: true });
            modal.show();
        });
    };

    document.addEventListener('submit', function(ev) {
        var form = ev.target;
        if (!form || !form.getAttribute) return;
        var msg = form.getAttribute('data-lp-confirm');
        if (!msg || form.dataset.lpConfirmed === '1') return;

        ev.preventDefault();
        window.lpConfirm({
            title: form.getAttribute('data-lp-confirm-title') || 'Konfirmasi Pendaftaran',
            message: msg,
            confirmText: form.getAttribute('data-lp-confirm-btn') || 'Ya, Daftar Sekarang',
            variant: form.getAttribute('data-lp-confirm-variant') || 'primary'
        }).then(function(confirmed) {
            if (confirmed) {
                form.dataset.lpConfirmed = '1';
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
        });
    }, true);

    // Clickable disabled/informational status buttons -> Unified Status Feedback Pop-up Modal
    document.addEventListener('click', function(ev) {
        var btn = ev.target && ev.target.closest ? ev.target.closest('[data-lp-status-popup]') : null;
        if (!btn) return;
        ev.preventDefault();
        var msg = btn.getAttribute('data-lp-status-popup');
        if (!msg) return;
        if (typeof window.lpShowStatusModal === 'function') {
            window.lpShowStatusModal({
                type: btn.getAttribute('data-lp-status-type') || 'info',
                title: btn.getAttribute('data-lp-status-title') || 'Informasi Pendaftaran',
                badge: btn.getAttribute('data-lp-status-badge') || 'Informasi',
                message: msg
            });
        } else if (typeof window.lpShowToast === 'function') {
            window.lpShowToast(msg, btn.getAttribute('data-lp-status-type') || 'info');
        }
    });

    // Lightweight global focus trap helper for custom non-Bootstrap modals (Lightbox / Promo Deck)
    window.lpTrapModalTab = function(ev, container) {
        if (ev.key !== 'Tab' || !container) return;
        var focusables = Array.prototype.slice.call(
            container.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
        ).filter(function(el) { return el.offsetParent !== null; });
        if (!focusables.length) return;
        var first = focusables[0];
        var last  = focusables[focusables.length - 1];
        if (ev.shiftKey && (document.activeElement === first || !container.contains(document.activeElement))) {
            ev.preventDefault();
            last.focus();
        } else if (!ev.shiftKey && document.activeElement === last) {
            ev.preventDefault();
            first.focus();
        }
    };

    // Minimalist seamless top progress bar (0ms blocking delay)
    var navProgress = document.getElementById('lpNavProgress');
    if (navProgress) {
        var finishProgress = function() {
            navProgress.classList.remove('is-loading');
            navProgress.classList.add('is-done');
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                requestAnimationFrame(finishProgress);
            }, { once: true });
        } else {
            requestAnimationFrame(finishProgress);
        }

        window.addEventListener('pageshow', function(evt) {
            if (evt.persisted) {
                navProgress.classList.remove('is-loading');
                navProgress.classList.add('is-done');
            }
        });

        document.addEventListener('click', function(evt) {
            if (window.__bpSuppressNavProgressUntil && Date.now() < window.__bpSuppressNavProgressUntil) return;
            var link = evt.target && evt.target.closest ? evt.target.closest('a[href]') : null;
            if (!link) return;
            if (evt.defaultPrevented || evt.metaKey || evt.ctrlKey || evt.shiftKey || evt.altKey) return;
            if (link.target && link.target !== '_self') return;
            if (link.hasAttribute('download') || link.getAttribute('data-bs-toggle')) return;

            var href = link.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) return;

            try {
                var url = new URL(link.href, window.location.href);
                if (url.origin !== window.location.origin) return;
                if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
            } catch (e) {
                return;
            }

            navProgress.classList.remove('is-done');
            navProgress.classList.add('is-loading');
        }, true);
    }
})();
</script>
