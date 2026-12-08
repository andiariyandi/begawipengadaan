<!-- Unified Workspace Action Confirmation & Status Feedback Modals -->

<!-- 1. Universal Action / CRUD Confirmation Modal -->
<div class="modal fade" id="wsActionConfirmModal" tabindex="-1" aria-labelledby="wsActionConfirmTitle" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content">
            <div id="wsCmodalBar" class="ws-cmodal__bar ws-cmodal__bar--danger"></div>
            <div class="modal-body p-4 text-center">
                <div id="wsCmodalIconWrap" class="ws-cmodal__icon ws-cmodal__icon--danger">
                    <iconify-icon id="wsCmodalIcon" icon="solar:danger-triangle-bold-duotone"></iconify-icon>
                </div>

                <div>
                    <span id="wsCmodalBadge" class="ws-cmodal__badge ws-cmodal__badge--danger">Konfirmasi</span>
                </div>

                <h5 class="ws-cmodal__title" id="wsActionConfirmTitle">Konfirmasi Tindakan</h5>
                <p class="ws-cmodal__message" id="wsCmodalMessage">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
                <div class="ws-cmodal__detail d-none" id="wsCmodalDetail"></div>

                <form id="wsCmodalForm" method="post" action="#" class="mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" id="wsCmodalMethod" value="POST">

                    <div id="wsCmodalInputWrap" class="text-start d-none mt-3">
                        <label for="wsCmodalInputText" id="wsCmodalInputLabel" class="form-label small fw-bold text-navy mb-1">Alasan / Catatan</label>
                        <textarea id="wsCmodalInputText" name="reason" rows="3" class="form-control rounded-3" placeholder="Tuliskan alasan atau catatan..."></textarea>
                    </div>

                    <div class="ws-cmodal__actions">
                        <button type="button" id="wsCmodalCancelBtn" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" id="wsCmodalConfirmBtn" class="btn btn-danger">
                            Ya, Lanjutkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- 2. Unified Status / CRUD Result Feedback Modal (Sukses, Gagal, Peringatan, Info) -->
<div class="modal fade" id="wsStatusFeedbackModal" tabindex="-1" aria-labelledby="wsStatusFeedbackTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content">
            <div id="wsSmodalBar" class="ws-cmodal__bar ws-cmodal__bar--success"></div>
            <div class="modal-body p-4 text-center">
                <div id="wsSmodalIconWrap" class="ws-cmodal__icon ws-cmodal__icon--success">
                    <iconify-icon id="wsSmodalIcon" icon="solar:check-circle-bold-duotone"></iconify-icon>
                </div>

                <div>
                    <span id="wsSmodalBadge" class="ws-cmodal__badge ws-cmodal__badge--success">Berhasil</span>
                </div>

                <h5 class="ws-cmodal__title" id="wsStatusFeedbackTitle">Proses Selesai</h5>
                <p class="ws-cmodal__message" id="wsSmodalMessage"></p>
                <div class="ws-cmodal__detail d-none" id="wsSmodalDetail"></div>

                <div class="ws-cmodal__actions">
                    <button type="button" id="wsSmodalCloseBtn" class="btn btn-primary" data-bs-dismiss="modal">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var typeConfigs = {
        danger: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--danger',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--danger',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--danger',
            badgeText: 'Konfirmasi Hapus / Tolak',
            btnClass: 'btn btn-danger',
            icon: 'solar:trash-bin-trash-bold-duotone',
            btnText: 'Ya, Lanjutkan',
            title: 'Konfirmasi Tindakan'
        },
        warning: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--warning',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--warning',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--warning',
            badgeText: 'Perhatian / Perubahan',
            btnClass: 'btn btn-warning text-dark',
            icon: 'solar:danger-triangle-bold-duotone',
            btnText: 'Ya, Lanjutkan',
            title: 'Konfirmasi Perubahan'
        },
        success: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--success',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--success',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--success',
            badgeText: 'Persetujuan / Aktivasi',
            btnClass: 'btn btn-success',
            icon: 'solar:check-circle-bold-duotone',
            btnText: 'Ya, Setujui',
            title: 'Konfirmasi Persetujuan'
        },
        primary: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--primary',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--primary',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--primary',
            badgeText: 'Konfirmasi Aksi',
            btnClass: 'btn btn-primary',
            icon: 'solar:refresh-circle-bold-duotone',
            btnText: 'Ya, Proses',
            title: 'Konfirmasi Eksekusi'
        },
        info: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--info',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--info',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--info',
            badgeText: 'Informasi',
            btnClass: 'btn btn-info text-white',
            icon: 'solar:info-circle-bold-duotone',
            btnText: 'Lanjutkan',
            title: 'Konfirmasi Informasi'
        }
    };

    var statusConfigs = {
        success: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--success',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--success',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--success',
            badgeText: 'Berhasil',
            btnClass: 'btn btn-success',
            icon: 'solar:check-circle-bold-duotone',
            title: 'Berhasil Diproses',
            btnText: 'Selesai'
        },
        error: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--danger',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--danger',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--danger',
            badgeText: 'Gagal / Kesalahan',
            btnClass: 'btn btn-danger',
            icon: 'solar:close-circle-bold-duotone',
            title: 'Terjadi Kesalahan',
            btnText: 'Tutup'
        },
        danger: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--danger',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--danger',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--danger',
            badgeText: 'Gagal',
            btnClass: 'btn btn-danger',
            icon: 'solar:close-circle-bold-duotone',
            title: 'Operasi Gagal',
            btnText: 'Tutup'
        },
        warning: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--warning',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--warning',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--warning',
            badgeText: 'Peringatan',
            btnClass: 'btn btn-warning text-dark',
            icon: 'solar:danger-triangle-bold-duotone',
            title: 'Perhatian',
            btnText: 'Mengerti'
        },
        info: {
            barClass: 'ws-cmodal__bar ws-cmodal__bar--info',
            iconWrap: 'ws-cmodal__icon ws-cmodal__icon--info',
            badgeClass: 'ws-cmodal__badge ws-cmodal__badge--info',
            badgeText: 'Informasi',
            btnClass: 'btn btn-primary',
            icon: 'solar:info-circle-bold-duotone',
            title: 'Informasi Sistem',
            btnText: 'Mengerti'
        }
    };

    function detectActionType(str) {
        var s = (str || '').toLowerCase();
        if (/danger|hapus|delete|destroy|cabut|tolak|reject|keluarkan|kick|revoke|batalkan|batal/.test(s)) return 'danger';
        if (/warning|revisi|reset|suspend|nonaktif|timpa|override|tutup tiket/.test(s)) return 'warning';
        if (/success|setuju|approve|aktif|reactivate|terbit|issue|publish|verifikasi|kirim|selesai|simpan/.test(s)) return 'success';
        if (/info/.test(s)) return 'info';
        return 'primary';
    }

    function initWorkspaceModals() {
        var confirmModalEl = document.getElementById('wsActionConfirmModal');
        var statusModalEl  = document.getElementById('wsStatusFeedbackModal');
        if (!confirmModalEl || !statusModalEl) return;

        var pendingTriggerForm = null;
        var pendingTriggerBtn  = null;
        var pendingTriggerLink = null;
        var pendingResolve     = null;
        var statusResolve      = null;

        function applyConfirmConfig(opts) {
            var type = (opts.type || 'primary').toLowerCase();
            var conf = typeConfigs[type] || typeConfigs.primary;

            document.getElementById('wsCmodalBar').className = conf.barClass;
            document.getElementById('wsCmodalIconWrap').className = conf.iconWrap;
            document.getElementById('wsCmodalIcon').setAttribute('icon', opts.icon || conf.icon);

            var badgeEl = document.getElementById('wsCmodalBadge');
            badgeEl.className = conf.badgeClass;
            badgeEl.textContent = opts.badgeText || conf.badgeText;

            document.getElementById('wsActionConfirmTitle').textContent = opts.title || conf.title;
            document.getElementById('wsCmodalMessage').textContent = opts.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';

            var detailEl = document.getElementById('wsCmodalDetail');
            if (opts.detail) {
                detailEl.textContent = opts.detail;
                detailEl.classList.remove('d-none');
            } else {
                detailEl.textContent = '';
                detailEl.classList.add('d-none');
            }

            var confirmBtn = document.getElementById('wsCmodalConfirmBtn');
            confirmBtn.disabled = false;
            confirmBtn.className = opts.btnClass || conf.btnClass;
            confirmBtn.innerHTML = '<span>' + (opts.btnText || conf.btnText) + '</span>';

            document.getElementById('wsCmodalCancelBtn').textContent = opts.cancelText || 'Batal';

            var form = document.getElementById('wsCmodalForm');
            form.action = opts.action || '#';
            document.getElementById('wsCmodalMethod').value = opts.method || 'POST';

            var inputWrap = document.getElementById('wsCmodalInputWrap');
            var inputText = document.getElementById('wsCmodalInputText');
            var inputLbl  = document.getElementById('wsCmodalInputLabel');
            if (opts.requireInput) {
                inputWrap.classList.remove('d-none');
                inputLbl.textContent = opts.inputLabel || 'Alasan / Catatan';
                inputText.name = opts.inputName || 'reason';
                inputText.placeholder = opts.inputPlaceholder || 'Masukkan catatan...';
                inputText.required = true;
                inputText.value = '';
            } else {
                inputWrap.classList.add('d-none');
                inputText.required = false;
                inputText.value = '';
            }
        }

        confirmModalEl.addEventListener('hidden.bs.modal', function () {
            if (pendingResolve) {
                var r = pendingResolve;
                pendingResolve = null;
                r(false);
            }
            pendingTriggerForm = null;
            pendingTriggerBtn  = null;
            pendingTriggerLink = null;
        });

        var cForm = document.getElementById('wsCmodalForm');
        if (cForm) {
            cForm.addEventListener('submit', function (e) {
                var btn = document.getElementById('wsCmodalConfirmBtn');

                if (pendingResolve) {
                    e.preventDefault();
                    var res = pendingResolve;
                    pendingResolve = null;
                    var inst = bootstrap.Modal.getInstance(confirmModalEl);
                    if (inst) inst.hide();
                    res(true);
                    return;
                }

                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> <span>Memproses...</span>';
                }

                if (pendingTriggerForm) {
                    e.preventDefault();
                    var targetForm = pendingTriggerForm;
                    var targetBtn  = pendingTriggerBtn;
                    pendingTriggerForm = null;
                    pendingTriggerBtn  = null;

                    var inputText = document.getElementById('wsCmodalInputText');
                    var inputWrap = document.getElementById('wsCmodalInputWrap');
                    if (inputText && inputText.value && !inputWrap.classList.contains('d-none')) {
                        var hidden = targetForm.querySelector('input[name="' + inputText.name + '"]');
                        if (!hidden) {
                            hidden = document.createElement('input');
                            hidden.type = 'hidden';
                            hidden.name = inputText.name;
                            targetForm.appendChild(hidden);
                        }
                        hidden.value = inputText.value;
                    }

                    // Preserve clicked submit button's name/value if any
                    if (targetBtn && targetBtn.name && !targetForm.querySelector('input[type="hidden"][name="' + targetBtn.name + '"]')) {
                        var hSub = document.createElement('input');
                        hSub.type = 'hidden';
                        hSub.name = targetBtn.name;
                        hSub.value = targetBtn.value || '1';
                        targetForm.appendChild(hSub);
                    }

                    var inst2 = bootstrap.Modal.getInstance(confirmModalEl);
                    if (inst2) inst2.hide();
                    targetForm.__begawiConfirmed = true;
                    var submitEv = new Event('submit', { bubbles: true, cancelable: true });
                    var shouldSubmit = targetForm.dispatchEvent(submitEv);
                    delete targetForm.__begawiConfirmed;
                    if (shouldSubmit) {
                        targetForm.submit();
                    }
                    return;
                }

                if (pendingTriggerLink) {
                    e.preventDefault();
                    var href = pendingTriggerLink;
                    pendingTriggerLink = null;
                    var inst3 = bootstrap.Modal.getInstance(confirmModalEl);
                    if (inst3) inst3.hide();
                    window.location.href = href;
                }
            });
        }

        // Global capture click handler for [data-confirm], .btn-confirm-action, [data-confirm-modal]
        document.addEventListener('click', function (e) {
            var trigger = e.target && e.target.closest ? e.target.closest('[data-confirm], .btn-confirm-action, [data-confirm-modal]') : null;
            if (!trigger) return;
            if (trigger.getAttribute('data-bs-toggle') === 'modal') return;

            var parentForm = trigger.closest('form');
            if (parentForm && parentForm.__begawiConfirmed) return;

            var isSubmitTrigger = (trigger.tagName === 'BUTTON' && (trigger.type || 'submit').toLowerCase() === 'submit') ||
                (trigger.tagName === 'INPUT' && (trigger.type || '').toLowerCase() === 'submit');
            if (parentForm && isSubmitTrigger && typeof parentForm.reportValidity === 'function' && !parentForm.reportValidity()) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            var msg = trigger.getAttribute('data-confirm') || trigger.getAttribute('data-message') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            var type = trigger.getAttribute('data-type') || detectActionType((trigger.className || '') + ' ' + (trigger.getAttribute('href') || '') + ' ' + (parentForm ? parentForm.action : '') + ' ' + msg);
            var title = trigger.getAttribute('data-title');
            var action = trigger.getAttribute('data-action') || trigger.getAttribute('href') || (parentForm ? parentForm.action : '');
            var method = trigger.getAttribute('data-method') || (parentForm ? parentForm.method : 'POST') || 'POST';

            pendingTriggerForm = parentForm;
            pendingTriggerBtn  = (trigger.tagName === 'BUTTON' || trigger.tagName === 'INPUT') ? trigger : null;
            pendingTriggerLink = (trigger.tagName === 'A' && action && !action.startsWith('#')) ? action : null;
            pendingResolve = null;

            applyConfirmConfig({
                type: type,
                action: action || '#',
                method: method,
                title: title,
                message: msg,
                detail: trigger.getAttribute('data-detail'),
                badgeText: trigger.getAttribute('data-badge'),
                btnText: trigger.getAttribute('data-btn-text'),
                btnClass: trigger.getAttribute('data-btn-class'),
                cancelText: trigger.getAttribute('data-cancel-text'),
                icon: trigger.getAttribute('data-icon'),
                requireInput: trigger.getAttribute('data-require-input') === 'true',
                inputLabel: trigger.getAttribute('data-input-label'),
                inputName: trigger.getAttribute('data-input-name'),
                inputPlaceholder: trigger.getAttribute('data-input-placeholder')
            });

            bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
        }, true);

        // DOM Auto-upgrade for any remaining onsubmit/onclick native confirm()
        function autoUpgradeConfirmElements(root) {
            var scope = root || document;

            scope.querySelectorAll('form').forEach(function (form) {
                var onsubmitStr = form.getAttribute('onsubmit') || '';
                if (onsubmitStr.indexOf('confirm(') === -1) return;

                var msg = 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                var match = onsubmitStr.match(/confirm\s*\(\s*(['"`])([\s\S]*?)\1\s*\)/);
                if (match && match[2]) msg = match[2];

                form.removeAttribute('onsubmit');
                form.onsubmit = null;

                var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
                var type = detectActionType((form.action || '') + ' ' + onsubmitStr + ' ' + (submitBtn ? submitBtn.className : '') + ' ' + msg);

                form.addEventListener('submit', function (ev) {
                    if (form.__begawiConfirmed) {
                        delete form.__begawiConfirmed;
                        return;
                    }
                    ev.preventDefault();
                    pendingTriggerForm = form;
                    pendingTriggerBtn  = submitBtn || null;
                    pendingTriggerLink = null;
                    pendingResolve     = null;

                    applyConfirmConfig({
                        type: type,
                        action: form.action,
                        method: form.method || 'POST',
                        message: msg
                    });

                    bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
                });
            });

            scope.querySelectorAll('[onclick]').forEach(function (el) {
                var onclickStr = el.getAttribute('onclick') || '';
                if (onclickStr.indexOf('confirm(') === -1) return;

                var msg = 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                var match = onclickStr.match(/confirm\s*\(\s*(['"`])([\s\S]*?)\1\s*\)/);
                if (match && match[2]) msg = match[2];

                el.removeAttribute('onclick');
                el.onclick = null;

                var type = el.getAttribute('data-type') || detectActionType((el.className || '') + ' ' + (el.getAttribute('href') || '') + ' ' + onclickStr + ' ' + msg);
                el.setAttribute('data-confirm', msg);
                el.setAttribute('data-type', type);
            });
        }

        statusModalEl.addEventListener('hidden.bs.modal', function () {
            if (statusResolve) {
                var r = statusResolve;
                statusResolve = null;
                r();
            }
        });

        function showStatusModal(opts) {
            return new Promise(function (resolve) {
                var o = typeof opts === 'string' ? { message: opts } : (opts || {});
                var type = (o.type || 'info').toLowerCase();
                var conf = statusConfigs[type] || statusConfigs.info;

                document.getElementById('wsSmodalBar').className = conf.barClass;
                document.getElementById('wsSmodalIconWrap').className = conf.iconWrap;
                document.getElementById('wsSmodalIcon').setAttribute('icon', o.icon || conf.icon);

                var badgeEl = document.getElementById('wsSmodalBadge');
                badgeEl.className = conf.badgeClass;
                badgeEl.textContent = o.badge || conf.badgeText;

                document.getElementById('wsStatusFeedbackTitle').textContent = o.title || conf.title;
                document.getElementById('wsSmodalMessage').textContent = o.message || '';

                var detailEl = document.getElementById('wsSmodalDetail');
                if (o.detail) {
                    detailEl.textContent = o.detail;
                    detailEl.classList.remove('d-none');
                } else {
                    detailEl.textContent = '';
                    detailEl.classList.add('d-none');
                }

                var closeBtn = document.getElementById('wsSmodalCloseBtn');
                closeBtn.className = o.btnClass || conf.btnClass;
                closeBtn.textContent = o.btnText || conf.btnText;

                statusResolve = function () {
                    if (o.reload) {
                        window.location.reload();
                    } else if (o.redirectUrl) {
                        window.location.href = o.redirectUrl;
                    }
                    resolve();
                };

                bootstrap.Modal.getOrCreateInstance(statusModalEl).show();
            });
        }

        // Initial pass & expose public API
        autoUpgradeConfirmElements(document);

        var api = {
            confirm: function (options) {
                return new Promise(function (resolve) {
                    pendingTriggerForm = null;
                    pendingTriggerBtn  = null;
                    pendingTriggerLink = null;
                    pendingResolve     = resolve;

                    var opts = typeof options === 'string' ? { message: options } : (options || {});
                    if (!opts.type) {
                        opts.type = detectActionType((opts.message || '') + ' ' + (opts.title || ''));
                    }
                    applyConfirmConfig(opts);
                    bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
                });
            },
            crud: function (opts) {
                var o = opts || {};
                var actMap = {
                    create: { title: 'Simpan Data Baru', badge: 'Tambah Data', type: 'primary', btnText: 'Simpan Data', icon: 'solar:add-circle-bold-duotone' },
                    update: { title: 'Konfirmasi Perubahan Data', badge: 'Modifikasi Data', type: 'warning', btnText: 'Simpan Perubahan', icon: 'solar:pen-new-square-bold-duotone' },
                    delete: { title: 'Konfirmasi Hapus Data', badge: 'Hapus Permanen', type: 'danger', btnText: 'Ya, Hapus Data', icon: 'solar:trash-bin-trash-bold-duotone' },
                    status: { title: 'Ubah Status Data', badge: 'Perubahan Status', type: 'primary', btnText: 'Terapkan Status', icon: 'solar:shield-check-bold-duotone' }
                };
                var preset = actMap[o.action || 'update'] || actMap.update;
                return api.confirm({
                    type: o.type || preset.type,
                    title: o.title || preset.title,
                    badgeText: o.badge || preset.badge,
                    message: o.message || ('Apakah Anda yakin ingin memproses ' + (o.entity || 'data ini') + '?'),
                    detail: o.detail,
                    btnText: o.btnText || preset.btnText,
                    icon: o.icon || preset.icon,
                    requireInput: !!o.requireInput,
                    inputLabel: o.inputLabel,
                    inputName: o.inputName,
                    inputPlaceholder: o.inputPlaceholder
                });
            },
            status: showStatusModal,
            success: function (message, title, extra) {
                return showStatusModal(Object.assign({ type: 'success', title: title || 'Berhasil', message: message }, extra || {}));
            },
            error: function (message, title, extra) {
                return showStatusModal(Object.assign({ type: 'error', title: title || 'Gagal Memproses', message: message }, extra || {}));
            },
            warning: function (message, title, extra) {
                return showStatusModal(Object.assign({ type: 'warning', title: title || 'Peringatan', message: message }, extra || {}));
            },
            info: function (message, title, extra) {
                return showStatusModal(Object.assign({ type: 'info', title: title || 'Informasi', message: message }, extra || {}));
            },
            upgrade: autoUpgradeConfirmElements
        };

        window.BegawiModal = api;
        window.confirmModal = api.confirm;
        window.showStatusModal = showStatusModal;
        window.upgradeBegawiConfirmElements = autoUpgradeConfirmElements;
        window.showConfirmationModal = function (options) {
            pendingTriggerForm = null;
            pendingTriggerBtn  = null;
            pendingTriggerLink = null;
            pendingResolve     = null;
            applyConfirmConfig(options || {});
            bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
        };
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWorkspaceModals);
    } else {
        initWorkspaceModals();
    }
})();
</script>
