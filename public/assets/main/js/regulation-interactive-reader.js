(function () {
    'use strict';

    var rootEl = document.getElementById('regInteractiveReader');
    if (!rootEl) return;

    var cfg = {};
    try {
        cfg = JSON.parse(rootEl.getAttribute('data-reader-config') || '{}');
    } catch (e) {
        cfg = {};
    }

    var csrfName = (cfg.csrf && cfg.csrf.name) || 'csrf_test_name';
    var csrfHash = (cfg.csrf && cfg.csrf.hash) || '';
    var MAX_REG_TABS = 10;
    var baseCfg = {};
    try {
        baseCfg = JSON.parse(JSON.stringify(cfg));
    } catch (e) {
        baseCfg = Object.assign({}, cfg);
    }

    var state = {
        opened: false,
        pdfLibLoaded: false,
        pdfDoc: null,
        loadingTask: null,
        pdfUrlLoaded: '',
        loadGen: 0,
        scanGen: 0,
        searchGen: 0,
        source: cfg.default_source || 'main',
        page: 1,
        numPages: 0,
        scaleMode: 'fitWidth',
        scale: 1.0,
        rotation: 0,
        theme: 'paper',
        viewMode: 'single',
        zen: false,
        sidebarCollapsed: false,
        filterMode: 'all',
        typeFilter: 'all',
        colorFilter: 'all',
        sortMode: 'page',
        filterQuery: '',
        tocFilter: '',
        activeTab: 'notes',
        canManagePublic: !!cfg.can_manage_public,
        isBookmarked: !!cfg.is_bookmarked,
        publicItems: [],
        privateItems: [],
        tocItems: [],
        pdfTextCache: {},
        searchMatches: [],
        searchIdx: -1,
        searchQuery: '',
        searchDebounce: null,
        searchPendingScroll: false,
        progressTimer: null,
        prefetchTimer: null,
        sessionTimer: null,
        sessionSeconds: 0,
        thumbObserver: null,
        scrollObserver: null,
        scrollBuiltKey: '',
        scrollLockUntil: 0,
        wheelCooldownUntil: 0,
        rulerActive: false,
        lastActiveTabIdx: -1,
        pinnedRef: null,
        activeRenderTasks: [],
        editingId: 0,
        lastTurnDir: 0,
        lastFocusedTrigger: null,
        hiddenBackgroundEls: [],
        quickBmSaving: false,
        filterDrawerOpen: false,
        pageHistory: [],
        tabs: [],
        activeTabIdx: -1,
        pickerCatalog: [],
        pickerLoaded: false,
        pickerLoading: false,
        pickerFilter: '',
        pickerDebounce: null
    };

    var qs = function (id) { return document.getElementById(id); };
    var els = {
        backdrop: qs('rrMobBackdrop'),
        stage: rootEl.querySelector('.rr-stage'),
        viewport: qs('rrViewport'),
        spread: qs('rrSpread'),
        loader: qs('rrLoader'),
        loaderSpinner: qs('rrLoaderSpinner'),
        loaderError: qs('rrLoaderError'),
        loaderErrorMsg: qs('rrLoaderErrorMsg'),
        retryPdfBtn: qs('rrRetryPdfBtn'),
        fallbackDlBtn: qs('rrFallbackDlBtn'),
        progressTrack: qs('rrProgressTrack'),
        progressFill: qs('rrProgressFill'),
        pageBadge: qs('rrTopPageBadge'),
        readPctBadge: qs('rrReadPctBadge'),
        sessionTimerEl: qs('rrSessionTimer'),
        sideActivePill: qs('rrSideActivePill'),
        quickBookmarkBtn: qs('rrQuickBookmarkBtn'),
        quickNoteBtn: qs('rrQuickNoteBtn'),
        syncBookmarkBtn: qs('rrSyncDocBookmarkBtn'),
        sidebarToggleBtn: qs('rrSidebarToggleBtn'),
        zenToggleBtn: qs('rrZenToggleBtn'),
        fullscreenBtn: qs('rrFullscreenBtn'),
        topDownloadBtn: qs('rrTopDownloadBtn'),
        composer: qs('rrComposer'),
        compForm: qs('rrComposerForm'),
        compId: qs('rrCompId'),
        compTitle: qs('rrCompTitle'),
        compNote: qs('rrCompNote'),
        compPage: qs('rrCompPage'),
        compSource: qs('rrCompSource'),
        compType: qs('rrCompType'),
        compColor: qs('rrCompColor'),
        compLinkUrl: qs('rrCompLinkUrl'),
        compLinkLabel: qs('rrCompLinkLabel'),
        compScopeWrap: qs('rrCompScopeWrap'),
        compScopePub: qs('rrCompScopePublic'),
        compOrder: qs('rrCompOrder'),
        compError: qs('rrCompError'),
        compHeading: qs('rrCompHeading'),
        compSubmitBtn: qs('rrCompSubmitBtn'),
        toastContainer: qs('rrToastContainer'),
        sideScroll: qs('rrSideScroll'),
        notesList: qs('rrAnnotationsList'),
        tocList: qs('rrTocList'),
        tocFilterInput: qs('rrTocFilterInput'),
        tocAddBtn: qs('rrTocAddBtn'),
        thumbGrid: qs('rrThumbGrid'),
        pageInput: qs('rrPageJumpInput'),
        pageTotal: qs('rrPageTotalLabel'),
        zoomLabel: qs('rrZoomLabel'),
        zoomModePageBtn: qs('rrZoomModePageBtn'),
        zoomModeWidthBtn: qs('rrZoomModeWidthBtn'),
        mobZoomLabel: qs('rrMobZoomLabel'),
        searchInput: qs('rrPdfSearchInput'),
        searchCount: qs('rrPdfSearchCount'),
        mobCountBadge: qs('rrMobNotesCount'),
        noteFilterInput: qs('rrSideFilterInput'),
        sideSortBtn: qs('rrSideSortBtn'),
        quoteBar: qs('rrSelectionQuoteBar'),
        quoteBtn: qs('rrSelectionQuoteBtn'),
        quoteSearchBtn: qs('rrSelectionSearchBtn'),
        quoteCopyBtn: qs('rrSelectionCopyBtn'),
        studyModal: qs('rrStudyModal'),
        studyBody: qs('rrStudyModalBody'),
        studyCloseBtn: qs('rrStudyCloseBtn'),
        studyCloseBtn2: qs('rrStudyCloseBtn2'),
        backHistoryBtn: qs('rrBackHistoryBtn'),
        backHistoryLbl: qs('rrBackHistoryLbl'),
        shortcutCard: qs('rrShortcutCard'),
        shortcutCloseBtn: qs('rrShortcutCloseBtn'),
        statOfficial: qs('rrStatOfficial'),
        statPrivate: qs('rrStatPrivate'),
        statBab: qs('rrStatBab'),
        tabNotesCount: qs('rrTabNotesCount'),
        tabBabCount: qs('rrTabBabCount'),
        sideTypeChips: qs('rrSideTypeChips'),
        toggleFilterDrawerBtn: qs('rrToggleFilterDrawerBtn'),
        docNumEl: qs('rrDocNum'),
        docCatEl: qs('rrDocCategory'),
        sourceSegGroup: qs('rrSourceSegGroup'),
        studyDocNumEl: qs('rrStudyDocNum'),
        sheetTabs: qs('rrSheetTabs'),
        addRegTabBtn: qs('rrAddRegTabBtn'),
        sheetQuota: qs('rrSheetQuota'),
        pickerModal: qs('rrPickerModal'),
        pickerCountBadge: qs('rrPickerCountBadge'),
        pickerSearchInput: qs('rrPickerSearchInput'),
        pickerStatusText: qs('rrPickerStatusText'),
        pickerList: qs('rrPickerList'),
        pickerCloseBtn: qs('rrPickerCloseBtn'),
        pickerCloseBtn2: qs('rrPickerCloseBtn2'),
        topSectionPill: qs('rrTopSectionPill'),
        progressTip: qs('rrProgressTooltip'),
        quotePinBtn: qs('rrSelectionPinBtn'),
        refPinCard: qs('rrRefPinCard'),
        refPinLabel: qs('rrRefPinLabel'),
        refPinBody: qs('rrRefPinBody'),
        refPinJumpBtn: qs('rrRefPinJumpBtn'),
        refPinCopyBtn: qs('rrRefPinCopyBtn'),
        refPinCollapseBtn: qs('rrRefPinCollapseBtn'),
        refPinCloseBtn: qs('rrRefPinCloseBtn'),
        readingRuler: qs('rrReadingRuler'),
        rulerToggleBtn: qs('rrRulerToggleBtn'),
        crossRefBar: qs('rrCrossRefBar'),
        swapLastTabBtn: qs('rrSwapLastTabBtn')
    };

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function isSpreadResponsive() {
        return state.viewMode === 'spread';
    }

    function syncZoomModeButtons() {
        if (els.zoomModePageBtn) {
            var isPg = state.scaleMode === 'fitPage';
            els.zoomModePageBtn.classList.toggle('is-active', isPg);
            els.zoomModePageBtn.setAttribute('aria-pressed', isPg ? 'true' : 'false');
        }
        if (els.zoomModeWidthBtn) {
            var isW = state.scaleMode === 'fitWidth';
            els.zoomModeWidthBtn.classList.toggle('is-active', isW);
            els.zoomModeWidthBtn.setAttribute('aria-pressed', isW ? 'true' : 'false');
        }
        document.querySelectorAll('[data-rr-mob-fitpage]').forEach(function (b) {
            var isPgMob = state.scaleMode === 'fitPage';
            b.classList.toggle('is-active', isPgMob);
            b.setAttribute('aria-pressed', isPgMob ? 'true' : 'false');
        });
    }

    function getSpreadPages(anchorPage) {
        if (!state.numPages || state.numPages <= 1 || !isSpreadResponsive()) {
            return [Math.max(1, Math.min(state.numPages || 1, anchorPage))];
        }
        var p = Math.max(1, Math.min(state.numPages, Number(anchorPage || 1)));
        // Sampul buku (halaman 1) berdiri sendiri; halaman isi dipasangkan [genap, genap+1]
        if (p === 1) return [1];
        var left = (p % 2 === 0) ? p : (p - 1);
        var out = [left];
        if (left + 1 <= state.numPages) out.push(left + 1);
        return out;
    }

    function activePagesSet() {
        return getSpreadPages(state.page);
    }

    function notify(msg, type) {
        var tone = type === 'error' ? 'error' : (type === 'info' ? 'info' : 'success');
        if (els.toastContainer) {
            var toast = document.createElement('div');
            toast.className = 'rr-toast rr-toast--' + tone;
            var iconCls = tone === 'error' ? 'fas fa-exclamation-circle' : (tone === 'info' ? 'fas fa-info-circle' : 'fas fa-check-circle');
            toast.innerHTML = '<i class="' + iconCls + '"></i><span>' + escHtml(msg || '') + '</span>';
            toast.addEventListener('click', function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            });
            els.toastContainer.appendChild(toast);
            setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 3600);
            return;
        }
        if (typeof window.lpShowToast === 'function') {
            window.lpShowToast(msg, type || 'success');
        } else if (window.BegawiModal && typeof window.BegawiModal.info === 'function') {
            window.BegawiModal.info(msg, type === 'error' ? 'Perhatian' : 'Informasi');
        }
    }

    function setCompError(msg) {
        if (!els.compError) return;
        if (!msg) {
            els.compError.textContent = '';
            els.compError.classList.add('d-none');
        } else {
            els.compError.textContent = msg;
            els.compError.classList.remove('d-none');
        }
    }

    function syncCsrf(newHash) {
        if (!newHash) return;
        csrfHash = newHash;
        document.querySelectorAll('input[name="' + csrfName + '"]').forEach(function (inp) {
            inp.value = newHash;
        });
    }

    function parseSafeJsonResponse(r) {
        var ct = (r.headers.get('content-type') || '').toLowerCase();
        if (ct.indexOf('application/json') === -1) {
            if (r.redirected || r.status === 401 || r.status === 403 || r.status === 419) {
                return Promise.reject(new Error('Sesi masuk atau token keamanan berakhir. Silakan muat ulang halaman.'));
            }
            return Promise.reject(new Error('Respons server tidak valid (HTTP ' + r.status + ').'));
        }
        return r.json().then(function (data) {
            if (data && data.csrf_hash) syncCsrf(data.csrf_hash);
            if (!r.ok || (data && data.ok === false)) {
                throw new Error((data && data.message) || 'Permintaan gagal diproses (' + r.status + ').');
            }
            return data;
        });
    }

    function postJson(url, payload) {
        var headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        var body = Object.assign({}, payload || {});
        body[csrfName] = csrfHash;
        return fetch(url, {
            method: 'POST',
            headers: headers,
            credentials: 'same-origin',
            body: JSON.stringify(body)
        }).then(parseSafeJsonResponse);
    }

    function copyTextWithFallback(txt, successMsg) {
        var fallback = function () {
            var tmp = document.createElement('textarea');
            tmp.value = txt;
            tmp.setAttribute('readonly', 'readonly');
            tmp.style.position = 'fixed';
            tmp.style.left = '-9999px';
            tmp.style.opacity = '0';
            document.body.appendChild(tmp);
            tmp.select();
            tmp.setSelectionRange(0, txt.length);
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (err) { ok = false; }
            document.body.removeChild(tmp);
            if (ok) {
                notify(successMsg || 'Teks disalin ke papan klip!');
            } else {
                notify('Gagal menyalin otomatis. Gunakan Ctrl+C pada tautan di bilah alamat.', 'error');
            }
        };
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(txt).then(function () {
                notify(successMsg || 'Teks disalin ke papan klip!');
            }).catch(fallback);
        } else {
            fallback();
        }
    }

    function loadPdfJsAssets() {
        if (state.pdfLibLoaded && window.pdfjsLib) {
            return Promise.resolve();
        }
        return new Promise(function (resolve, reject) {
            var fb = cfg.pdfjs_fallback || {};
            if (cfg.pdfjs_css_url && !document.querySelector('link[data-rr-pdfcss]')) {
                var lnk = document.createElement('link');
                lnk.rel = 'stylesheet';
                lnk.href = cfg.pdfjs_css_url;
                lnk.setAttribute('data-rr-pdfcss', '1');
                lnk.onerror = function () {
                    if (fb.css && lnk.href !== fb.css) {
                        lnk.onerror = null;
                        lnk.href = fb.css;
                    }
                };
                document.head.appendChild(lnk);
            }
            if (window.pdfjsLib) {
                window.pdfjsLib.GlobalWorkerOptions.workerSrc = cfg.pdfjs_worker_url;
                state.pdfLibLoaded = true;
                resolve();
                return;
            }
            var attachScript = function (srcUrl, workerUrl, allowFallback) {
                var sc = document.createElement('script');
                sc.src = srcUrl;
                sc.onload = function () {
                    if (!window.pdfjsLib) {
                        if (allowFallback && fb.js) {
                            attachScript(fb.js, fb.worker || workerUrl, false);
                            return;
                        }
                        reject(new Error('Library PDF.js tidak terinisialisasi.'));
                        return;
                    }
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl || cfg.pdfjs_worker_url;
                    state.pdfLibLoaded = true;
                    resolve();
                };
                sc.onerror = function () {
                    if (allowFallback && fb.js && srcUrl !== fb.js) {
                        attachScript(fb.js, fb.worker || cfg.pdfjs_worker_url, false);
                        return;
                    }
                    reject(new Error('Gagal memuat berkas pembaca PDF interaktif.'));
                };
                document.body.appendChild(sc);
            };
            attachScript(cfg.pdfjs_url, cfg.pdfjs_worker_url, true);
        });
    }

    function allAnnotations() {
        return (state.publicItems || []).concat(state.privateItems || []);
    }

    function findActiveQuickBookmark() {
        var pages = activePagesSet();
        return (state.privateItems || []).find(function (it) {
            return it.item_type === 'bookmark'
                && (it.source_mode || 'main') === state.source
                && pages.indexOf(Number(it.page_number)) !== -1;
        }) || null;
    }

    function renderDocBookmarkBtn() {
        if (!els.syncBookmarkBtn) return;
        els.syncBookmarkBtn.className = 'rr-cta-sm rr-cta-sm--icon ' + (state.isBookmarked ? 'rr-cta-sm--saved' : '');
        els.syncBookmarkBtn.setAttribute('aria-pressed', state.isBookmarked ? 'true' : 'false');
        els.syncBookmarkBtn.title = state.isBookmarked ? 'Regulasi Disimpan di Bookmark Akun' : 'Simpan regulasi ke Bookmark Akun';
        els.syncBookmarkBtn.innerHTML = '<i class="' + (state.isBookmarked ? 'fas' : 'far') + ' fa-star"></i>';
        document.querySelectorAll('.arena-bookmark-form').forEach(function (frm) {
            var typeInp = frm.querySelector('input[name="type"]');
            var idInp = frm.querySelector('input[name="id"]');
            if (typeInp && idInp && typeInp.value === 'regulation' && Number(idInp.value) === Number(cfg.regulation_id)) {
                var btn = frm.querySelector('.arena-bookmark-btn');
                if (btn) {
                    btn.classList.toggle('is-saved', !!state.isBookmarked);
                    var ico = btn.querySelector('i');
                    if (ico) ico.className = state.isBookmarked ? 'fas fa-bookmark' : 'far fa-bookmark';
                    var sp = btn.querySelector('span');
                    if (sp) sp.textContent = state.isBookmarked ? 'Tersimpan' : 'Simpan';
                }
            }
        });
    }

    function updateStudyStats() {
        var pubCnt = (state.publicItems || []).length;
        var privNotesCnt = (state.privateItems || []).filter(function (x) { return x.item_type !== 'bab'; }).length;
        var notesTotalCnt = (state.publicItems || []).filter(function (x) { return x.item_type !== 'bab'; }).length + privNotesCnt;
        var babCnt = (state.publicItems || []).filter(function (x) { return x.item_type === 'bab' || x.item_type === 'info'; }).length
            + (state.privateItems || []).filter(function (x) { return x.item_type === 'bab'; }).length;
        if (els.statOfficial) els.statOfficial.textContent = String(pubCnt);
        if (els.statPrivate) els.statPrivate.textContent = String(privNotesCnt);
        if (els.statBab) els.statBab.textContent = String(babCnt);
        if (els.tabNotesCount) els.tabNotesCount.textContent = String(notesTotalCnt);
        if (els.tabBabCount) els.tabBabCount.textContent = String(babCnt);
    }

    function renderAnnotations() {
        updateStudyStats();
        if (!els.notesList) return;
        var activePages = activePagesSet();
        var q = (state.filterQuery || '').trim().toLowerCase();
        var tf = state.typeFilter || 'all';
        var cf = state.colorFilter || 'all';
        var filterItems = function (list, scopeName) {
            return (list || []).filter(function (it) {
                // Penanda Bab & Pasal tampil khusus di tab "Bab & Pasal", tidak menumpuk di tab "Catatan"
                if (it.item_type === 'bab') {
                    return false;
                }
                if (state.filterMode === 'current' && activePages.indexOf(Number(it.page_number)) === -1) {
                    return false;
                }
                if (tf === 'official' && scopeName !== 'public') return false;
                if (tf !== 'all' && tf !== 'official' && it.item_type !== tf) return false;
                if (cf !== 'all' && (it.color_tag || 'navy') !== cf) return false;
                if (q !== '') {
                    var hay = ((it.title || '') + ' ' + (it.note || '') + ' hal ' + it.page_number).toLowerCase();
                    if (hay.indexOf(q) === -1) return false;
                }
                return true;
            });
        };

        var sortList = function (arr) {
            var copy = arr.slice();
            if (state.sortMode === 'recent') {
                copy.sort(function (a, b) { return Number(b.id) - Number(a.id); });
            } else {
                copy.sort(function (a, b) {
                    var sd = (Number(a.sort_order) || 0) - (Number(b.sort_order) || 0);
                    if (sd !== 0) return sd;
                    var pd = (Number(a.page_number) || 1) - (Number(b.page_number) || 1);
                    return pd !== 0 ? pd : (Number(a.id) - Number(b.id));
                });
            }
            return copy;
        };

        var pubFiltered  = sortList(filterItems(state.publicItems, 'public'));
        var privFiltered = sortList(filterItems(state.privateItems, 'private'));
        var totalCount   = allAnnotations().length;
        if (els.mobCountBadge) els.mobCountBadge.textContent = totalCount;

        if (pubFiltered.length === 0 && privFiltered.length === 0) {
            els.notesList.innerHTML =
                '<div class="text-center py-4 px-2">' +
                    '<i class="fas fa-book-open fa-2x mb-2 opacity-25"></i>' +
                    '<div class="small fw-bold mb-1">Belum ada penanda atau catatan' + (state.filterMode === 'current' ? ' di halaman ini' : '') + '.</div>' +
                    '<div class="small text-muted">Klik <strong>Tandai Hal. ' + state.page + '</strong>, <strong>+ Catat</strong>, atau blok teks PDF lalu tekan <strong>Kutip</strong>.</div>' +
                '</div>';
            return;
        }

        var typeLabels = {
            note: 'Catatan',
            bab: 'Bab / Pasal',
            bookmark: 'Bookmark',
            hyperlink: 'Hyperlink',
            info: 'Info Resmi'
        };

        var buildCard = function (it) {
            var isMatchPage = activePages.indexOf(Number(it.page_number)) !== -1 && (it.source_mode || 'main') === state.source;
            var isPublic = it.scope === 'public';
            var isCons = it.source_mode === 'consolidated';
            var linkHtml = '';
            if (it.link_url) {
                linkHtml = '<a href="' + escHtml(it.link_url) + '" target="_blank" rel="noopener noreferrer" class="rr-ann-link">' +
                    '<i class="fas fa-external-link-alt"></i> <span>' + escHtml(it.link_label || it.link_url) + '</span>' +
                    '</a>';
            }
            var actionsHtml = '<div class="rr-ann-actions">' +
                '<button type="button" data-rr-act="pin" data-id="' + it.id + '" title="Sematkan ke layar agar tetap tampil saat pindah halaman/tab"><i class="fas fa-thumbtack"></i></button>' +
                '<button type="button" data-rr-act="cite" data-id="' + it.id + '" title="Salin kutipan + sitasi halaman &amp; pasal"><i class="fas fa-quote-right me-1"></i>Sitasi</button>';
            if (it.can_edit) {
                actionsHtml += '<button type="button" data-rr-act="edit" data-id="' + it.id + '" title="Ubah catatan"><i class="fas fa-edit me-1"></i>Ubah</button>';
            }
            if (it.can_delete) {
                actionsHtml += '<button type="button" class="text-danger" data-rr-act="delete" data-id="' + it.id + '" aria-label="Hapus catatan ini" title="Hapus catatan"><i class="fas fa-trash-alt"></i></button>';
            } else if (isPublic) {
                actionsHtml += '<span class="small text-muted ms-1" style="font-size:10px;" title="Info bawaan resmi DIREL PBJ"><i class="fas fa-lock"></i></span>';
            }
            actionsHtml += '</div>';

            var extraBadge = '';
            if (it.item_type && it.item_type !== 'note') {
                extraBadge += '<span class="rr-ann-badge">' + escHtml(typeLabels[it.item_type] || it.item_type) + '</span>';
            }
            if (isPublic) {
                extraBadge += '<span class="rr-ann-badge rr-ann-badge--official">Resmi</span>';
            }
            if (isCons) {
                extraBadge += '<span class="rr-ann-badge">Konsol.</span>';
            }

            return '<div class="rr-ann-card' + (isMatchPage ? ' is-active-page' : '') + '" data-color="' + escHtml(it.color_tag || 'navy') + '" data-id="' + it.id + '" data-page="' + it.page_number + '" data-source="' + escHtml(it.source_mode || 'main') + '" tabindex="0">' +
                '<div class="rr-ann-card__top">' +
                    '<div class="rr-ann-badges">' +
                        '<span class="rr-ann-page">Hal. ' + it.page_number + '</span>' +
                        extraBadge +
                    '</div>' +
                    actionsHtml +
                '</div>' +
                '<div class="rr-ann-title">' + escHtml(it.title) + '</div>' +
                (it.note ? '<div class="rr-ann-note">' + escHtml(it.note) + '</div>' : '') +
                linkHtml +
            '</div>';
        };

        var html = '';
        if (pubFiltered.length > 0) {
            html += '<div class="rr-section-label"><span><i class="fas fa-shield-alt text-success me-1"></i>Panduan &amp; Info Resmi (' + pubFiltered.length + ')</span></div>';
            html += pubFiltered.map(buildCard).join('');
        }
        if (privFiltered.length > 0) {
            html += '<div class="rr-section-label mt-2"><span><i class="fas fa-user-lock text-primary me-1"></i>Catatan &amp; Bookmark Pribadi (' + privFiltered.length + ')</span></div>';
            html += privFiltered.map(buildCard).join('');
        }
        els.notesList.innerHTML = html;

        var firstAct = els.notesList.querySelector('.rr-ann-card.is-active-page');
        if (firstAct && state.activeTab === 'notes') {
            try { firstAct.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) {}
        }
    }

    function buildCombinedTocItems() {
        var curated = (state.publicItems || [])
            .filter(function (it) {
                return (it.item_type === 'bab' || it.item_type === 'info') && (it.source_mode || 'main') === state.source;
            })
            .map(function (it) {
                return {
                    id: Number(it.id) || 0,
                    title: it.title,
                    page: Number(it.page_number) || 1,
                    level: 0,
                    isOfficial: true,
                    isPrivateBab: false,
                    itemType: it.item_type || 'bab',
                    canEdit: !!it.can_edit,
                    canDelete: !!it.can_delete
                };
            });
        var privateBabs = (state.privateItems || [])
            .filter(function (it) {
                return it.item_type === 'bab' && (it.source_mode || 'main') === state.source;
            })
            .map(function (it) {
                return {
                    id: Number(it.id) || 0,
                    title: it.title,
                    page: Number(it.page_number) || 1,
                    level: 0,
                    isOfficial: false,
                    isPrivateBab: true,
                    itemType: 'bab',
                    canEdit: !!it.can_edit,
                    canDelete: !!it.can_delete
                };
            });
        return curated.concat(privateBabs).concat(state.tocItems || []);
    }

    function renderToc() {
        if (!els.tocList) return;
        var combined = buildCombinedTocItems();
        var q = (state.tocFilter || '').trim().toLowerCase();
        var filtered = q !== ''
            ? combined.filter(function (t) { return (t.title || '').toLowerCase().indexOf(q) !== -1; })
            : combined;

        if (!filtered.length) {
            els.tocList.innerHTML = '<div class="text-center py-4 small text-muted"><i class="fas fa-list-ul fa-2x opacity-25 mb-2 d-block"></i>' +
                (q !== '' ? 'Tidak ada Bab/Pasal yang cocok dengan "' + escHtml(q) + '".' : 'Belum ada penanda Bab/Pasal atau sedang memindai struktur PDF...') +
            '</div>';
            return;
        }
        var activePages = activePagesSet();
        var officialRows = filtered.filter(function (t) { return !!t.isOfficial; });
        var privateRows  = filtered.filter(function (t) { return !!t.isPrivateBab; });
        var autoRows     = filtered.filter(function (t) { return !t.isOfficial && !t.isPrivateBab; });

        var renderTocRow = function (t) {
            var isAct = activePages.indexOf(t.page) !== -1;
            var icon = t.isOfficial
                ? '<i class="fas fa-shield-alt text-success me-1" title="Penanda Resmi Kurator"></i>'
                : (t.isPrivateBab ? '<i class="fas fa-bookmark text-warning me-1" title="Penanda Bab/Pasal Pribadi"></i>' : '');
            var acts = '';
            if ((t.isOfficial || t.isPrivateBab) && (t.canEdit || t.canDelete)) {
                acts += '<div class="rr-toc-actions">';
                if (t.canEdit) {
                    acts += '<button type="button" class="rr-toc-actbtn" data-rr-act="edit" data-id="' + t.id + '" title="Ubah Bab / Pasal" aria-label="Ubah Bab atau Pasal"><i class="fas fa-edit"></i></button>';
                }
                if (t.canDelete) {
                    acts += '<button type="button" class="rr-toc-actbtn text-danger" data-rr-act="delete" data-id="' + t.id + '" title="Hapus Bab / Pasal" aria-label="Hapus Bab atau Pasal"><i class="fas fa-trash-alt"></i></button>';
                }
                acts += '</div>';
            } else if (!t.isOfficial && !t.isPrivateBab && state.canManagePublic) {
                acts += '<div class="rr-toc-actions">' +
                    '<button type="button" class="rr-toc-actbtn text-primary" data-rr-toc-promote="1" data-page="' + t.page + '" data-title="' + escHtml(t.title) + '" title="Simpan &amp; Kelola sebagai Panduan Resmi" aria-label="Jadikan Panduan Resmi"><i class="fas fa-plus-circle"></i></button>' +
                '</div>';
            }

            return '<div class="rr-toc-row' + (isAct ? ' is-active-page' : '') + '">' +
                '<button type="button" class="rr-toc-item' + (t.level > 0 ? ' is-child' : '') + '" data-toc-page="' + t.page + '">' +
                    '<span class="text-truncate">' + icon + escHtml(t.title) + '</span>' +
                    '<span class="badge bg-light text-dark border flex-shrink-0">Hal. ' + t.page + '</span>' +
                '</button>' +
                acts +
            '</div>';
        };

        var html = '';
        if (officialRows.length > 0) {
            html += '<div class="rr-section-label"><span><i class="fas fa-shield-alt text-success me-1"></i>Panduan Bab / Pasal Resmi (' + officialRows.length + ')</span></div>';
            html += officialRows.map(renderTocRow).join('');
        }
        if (privateRows.length > 0) {
            html += '<div class="rr-section-label mt-2"><span><i class="fas fa-user-lock text-primary me-1"></i>Penanda Bab / Pasal Pribadi (' + privateRows.length + ')</span></div>';
            html += privateRows.map(renderTocRow).join('');
        }
        if (autoRows.length > 0) {
            if (officialRows.length > 0 || privateRows.length > 0 || state.canManagePublic) {
                html += '<div class="rr-section-label mt-2"><span><i class="fas fa-stream text-primary me-1"></i>Struktur Otomatis PDF (' + autoRows.length + ')</span></div>';
            }
            html += autoRows.map(renderTocRow).join('');
        }
        els.tocList.innerHTML = html;
    }

    function resolveSectionForPage(pageNum) {
        var combined = buildCombinedTocItems();
        if (!combined.length) return '';
        var sorted = combined.slice().sort(function (a, b) {
            return Number(a.page || 1) - Number(b.page || 1);
        });
        var best = '';
        for (var i = 0; i < sorted.length; i++) {
            if (Number(sorted[i].page || 1) <= Number(pageNum || 1)) {
                best = sorted[i].title || '';
            }
        }
        return best ? String(best).trim().slice(0, 120) : '';
    }

    function formatFormalCitation(quoteText, pageNum, noteTitle) {
        var doc = cfg.doc_number || 'DIREL PBJ';
        var sec = resolveSectionForPage(pageNum);
        var loc = doc + (sec ? (', ' + sec) : '') + ', Hal. ' + pageNum;
        if (quoteText) {
            return '"' + quoteText + '" (' + loc + ')';
        }
        return loc + (noteTitle ? (' — ' + noteTitle) : '');
    }

    function syncUrlDeepLink() {
        if (!state.opened || !window.history || typeof window.history.replaceState !== 'function') return;
        if (Number(cfg.regulation_id || 0) !== Number(baseCfg.regulation_id || 0)) return;
        try {
            var url = new URL(window.location.href);
            url.searchParams.set('mode', 'interaktif');
            url.searchParams.set('hal', String(state.page));
            url.searchParams.set('sumber', state.source);
            window.history.replaceState(null, '', url.toString());
        } catch (e) {}
    }

    function updateActiveSheetTabPageBadge() {
        if (!state.tabs || state.activeTabIdx < 0 || !state.tabs[state.activeTabIdx]) return;
        state.tabs[state.activeTabIdx].page = state.page;
        state.tabs[state.activeTabIdx].numPages = state.numPages;
        state.tabs[state.activeTabIdx].source = state.source;
        if (els.sheetTabs) {
            var pgSpan = els.sheetTabs.querySelector('.rr-sheet-tab.is-active .rr-sheet-tab__pg');
            if (pgSpan) pgSpan.textContent = 'Hal. ' + state.page;
        }
    }

    function syncLightPageIndicators() {
        var visiblePages = activePagesSet();
        var labelPage = visiblePages.length > 1 ? (visiblePages[0] + '-' + visiblePages[1]) : String(state.page);
        var maxVisPage = visiblePages[visiblePages.length - 1] || state.page;
        var pct = state.numPages > 0 ? Math.min(100, Math.round((maxVisPage / state.numPages) * 100)) : 0;

        if (els.pageBadge) els.pageBadge.textContent = 'Hal. ' + labelPage + ' / ' + (state.numPages || '-');
        if (els.readPctBadge) els.readPctBadge.textContent = pct + '%';
        if (els.sideActivePill) els.sideActivePill.innerHTML = '<i class="fas fa-circle text-success" style="font-size:7px;"></i> Hal. ' + labelPage + ' Aktif';
        if (els.pageInput) {
            els.pageInput.value = state.page;
            els.pageInput.max = state.numPages || 1;
        }
        if (els.compPage) {
            els.compPage.max = 99999;
            if (!state.editingId && (!els.composer || !els.composer.classList.contains('is-open'))) {
                els.compPage.value = state.page;
            }
        }
        if (els.pageTotal) els.pageTotal.textContent = '/ ' + (state.numPages || '-');
        if (els.quickNoteBtn) els.quickNoteBtn.innerHTML = '<i class="fas fa-pen"></i> + Catat Hal. ' + state.page;

        var activeBm = findActiveQuickBookmark();
        if (els.quickBookmarkBtn) {
            els.quickBookmarkBtn.classList.toggle('rr-cta-sm--saved', !!activeBm);
            els.quickBookmarkBtn.setAttribute('aria-pressed', activeBm ? 'true' : 'false');
            els.quickBookmarkBtn.title = activeBm
                ? ('Halaman ' + activeBm.page_number + ' ditandai bookmark (klik untuk lepas)')
                : ('Tandai bookmark Halaman ' + state.page + ' (B)');
            els.quickBookmarkBtn.innerHTML = '<i class="' + (activeBm ? 'fas' : 'far') + ' fa-bookmark"></i>';
        }

        if (els.progressFill) els.progressFill.style.width = pct + '%';
        if (els.progressTrack) {
            els.progressTrack.setAttribute('aria-valuemax', String(state.numPages || 1));
            els.progressTrack.setAttribute('aria-valuenow', String(state.page || 1));
        }
        if (els.topSectionPill) {
            var activeSec = resolveSectionForPage(state.page);
            if (activeSec) {
                els.topSectionPill.textContent = activeSec;
                els.topSectionPill.title = activeSec + ' (klik untuk lihat daftar Bab & Pasal)';
                els.topSectionPill.classList.remove('d-none');
            } else {
                els.topSectionPill.classList.add('d-none');
            }
        }
        renderCrossRefBar();

        document.querySelectorAll('.rr-thumb-item').forEach(function (el) {
            var p = Number(el.getAttribute('data-thumb-page'));
            el.classList.toggle('is-active', visiblePages.indexOf(p) !== -1);
        });
        updateActiveSheetTabPageBadge();
        syncUrlDeepLink();
    }

    function updatePageIndicators() {
        syncLightPageIndicators();
        renderAnnotations();
        renderToc();
        refreshPageMarginIndicators();
    }

    function scheduleProgressSave() {
        clearTimeout(state.progressTimer);
        if (state.opened) {
            updateActiveSheetTabPageBadge();
            persistTabsToStorage();
        }
        if (!cfg.endpoints || !cfg.endpoints.progress) return;
        state.progressTimer = setTimeout(function () {
            postJson(cfg.endpoints.progress, {
                last_page: state.page,
                total_pages: state.numPages,
                last_source: state.source,
                theme: state.theme,
                view_mode: state.viewMode
            }).catch(function () {});
        }, 700);
    }

    function cancelRenderTasks() {
        state.activeRenderTasks.forEach(function (t) {
            try { t.cancel(); } catch (e) {}
        });
        state.activeRenderTasks = [];
    }

    function clearSpreadCanvases() {
        if (!els.spread) return;
        els.spread.querySelectorAll('canvas').forEach(function (cvs) {
            cvs.width = 0;
            cvs.height = 0;
        });
        els.spread.innerHTML = '';
    }

    function detachActivePdfView() {
        state.loadGen++;
        state.scanGen++;
        state.searchGen++;
        cancelRenderTasks();
        if (state.thumbObserver) {
            try { state.thumbObserver.disconnect(); } catch (e) {}
            state.thumbObserver = null;
        }
        if (state.scrollObserver) {
            try { state.scrollObserver.disconnect(); } catch (e) {}
            state.scrollObserver = null;
        }
        state.scrollBuiltKey = '';
        clearSpreadCanvases();
        if (state.loadingTask && typeof state.loadingTask.destroy === 'function') {
            try { state.loadingTask.destroy(); } catch (e) {}
        }
        state.loadingTask = null;
        state.pdfDoc = null;
        state.pdfUrlLoaded = '';
    }

    function destroyCurrentPdf() {
        var docToFree = state.pdfDoc;
        detachActivePdfView();
        if (docToFree && typeof docToFree.destroy === 'function') {
            try { docToFree.destroy(); } catch (e) {}
        }
        state.pdfTextCache = {};
    }

    function destroyAllTabPdfs() {
        var freed = [];
        if (state.pdfDoc) freed.push(state.pdfDoc);
        detachActivePdfView();
        (state.tabs || []).forEach(function (t) {
            if (t && t.pdfDoc && freed.indexOf(t.pdfDoc) === -1) {
                freed.push(t.pdfDoc);
            }
            if (t) {
                t.pdfDoc = null;
                t.pdfUrlLoaded = '';
                t.loadedState = false;
            }
        });
        freed.forEach(function (doc) {
            if (doc && typeof doc.destroy === 'function') {
                try { doc.destroy(); } catch (e) {}
            }
        });
        state.pdfTextCache = {};
    }

    function computeScaleForPage(viewport1) {
        if (!els.viewport) return 1.0;
        var pad = window.innerWidth < 576 ? 18 : 48;
        var availW = Math.max(200, els.viewport.clientWidth - pad);
        if (isSpreadResponsive()) {
            availW = Math.max(120, (availW - 14) / 2);
        }
        var availH = Math.max(200, els.viewport.clientHeight - 108);
        if (state.scaleMode === 'fitWidth') {
            return Math.max(0.32, Math.min(2.2, availW / viewport1.width));
        }
        if (state.scaleMode === 'fitPage') {
            return Math.max(0.32, Math.min(2.2, Math.min(availW / viewport1.width, availH / viewport1.height)));
        }
        return state.scale;
    }

    function highlightTextMatches(textDiv, query, isCurrentHitPage) {
        if (!textDiv || !query) return;
        var q = query.trim().toLowerCase();
        if (!q) return;

        var spans = Array.prototype.slice.call(textDiv.querySelectorAll('span'));
        var firstMarked = null;

        // 1. Substring exact highlight inside individual spans
        spans.forEach(function (sp) {
            var txt = sp.textContent || '';
            var low = txt.toLowerCase();
            if (low.indexOf(q) === -1) return;
            var frag = document.createDocumentFragment();
            var idx = 0;
            var pos;
            while ((pos = low.indexOf(q, idx)) !== -1) {
                if (pos > idx) {
                    frag.appendChild(document.createTextNode(txt.slice(idx, pos)));
                }
                var mk = document.createElement('mark');
                mk.className = 'rr-hit' + (!firstMarked && isCurrentHitPage ? ' is-current-hit' : '');
                mk.textContent = txt.slice(pos, pos + q.length);
                if (!firstMarked) firstMarked = mk;
                frag.appendChild(mk);
                idx = pos + q.length;
            }
            if (idx < txt.length) {
                frag.appendChild(document.createTextNode(txt.slice(idx)));
            }
            sp.textContent = '';
            sp.appendChild(frag);
        });

        // 2. Fallback: cross-span phrase matching when PDF.js splits words across neighboring <span> nodes
        if (!firstMarked && spans.length > 1) {
            var joined = '';
            var map = [];
            spans.forEach(function (sp, sIdx) {
                var t = (sp.textContent || '').toLowerCase();
                if (joined.length > 0 && joined.charAt(joined.length - 1) !== ' ' && t.length > 0 && t.charAt(0) !== ' ') {
                    joined += ' ';
                }
                var start = joined.length;
                joined += t;
                map.push({ span: sp, start: start, end: joined.length, idx: sIdx });
            });
            var posAll = joined.indexOf(q);
            if (posAll !== -1) {
                var endAll = posAll + q.length;
                map.forEach(function (seg) {
                    if (seg.end > posAll && seg.start < endAll) {
                        seg.span.classList.add('rr-hit');
                        if (!firstMarked) firstMarked = seg.span;
                    }
                });
            }
        }

        if (firstMarked && state.searchPendingScroll) {
            state.searchPendingScroll = false;
            try {
                firstMarked.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
            } catch (e) {}
        }
    }

    function hideSelectionQuoteBar() {
        if (els.quoteBar) els.quoteBar.classList.add('d-none');
    }

    function refreshPageMarginIndicators() {
        if (!els.spread) return;
        els.spread.querySelectorAll('.rr-page-slot[data-page-num]').forEach(function (slot) {
            var pg = Number(slot.getAttribute('data-page-num') || 0);
            if (!pg) return;
            var pageItems = allAnnotations().filter(function (a) {
                return Number(a.page_number) === pg && (a.source_mode || 'main') === state.source;
            });
            var isPinned = (state.privateItems || []).some(function (a) {
                return a.item_type === 'bookmark' && Number(a.page_number) === pg && (a.source_mode || 'main') === state.source;
            });
            var ribbon = slot.querySelector('.rr-page-ribbon');
            if (ribbon) {
                ribbon.classList.toggle('is-pinned', isPinned);
                ribbon.title = isPinned ? ('Halaman ' + pg + ' ditandai bookmark (klik untuk lepas)') : ('Tandai bookmark Halaman ' + pg);
                ribbon.setAttribute('aria-label', ribbon.title);
                ribbon.innerHTML = '<i class="' + (isPinned ? 'fas' : 'far') + ' fa-bookmark"></i>';
            }
            var oldPill = slot.querySelector('.rr-page-note-pill');
            if (pageItems.length > 0) {
                if (!oldPill) {
                    oldPill = document.createElement('button');
                    oldPill.type = 'button';
                    oldPill.className = 'rr-page-note-pill';
                    oldPill.setAttribute('data-rr-focus-notes', String(pg));
                    slot.appendChild(oldPill);
                }
                oldPill.title = 'Lihat ' + pageItems.length + ' catatan/penanda halaman ' + pg;
                oldPill.innerHTML = '<i class="fas fa-highlighter text-warning me-1"></i>' + pageItems.length + ' Penanda';
            } else if (oldPill && oldPill.parentNode) {
                oldPill.parentNode.removeChild(oldPill);
            }
            var hlLayer = slot.querySelector('.rr-hl-layer');
            var tl = slot.querySelector('.textLayer');
            if (tl) {
                tl.querySelectorAll('.rr-user-hl').forEach(function (el) { el.classList.remove('rr-user-hl'); });
                applySavedHighlightsOnTextLayer(tl, pg, hlLayer, slot);
            }
        });
    }

    function normalizeStabiloChar(ch) {
        if (ch === '\u201C' || ch === '\u201D') return '"';
        if (ch === '\u2018' || ch === '\u2019') return "'";
        if (ch === '\u2013' || ch === '\u2014') return '-';
        return ch.toLowerCase();
    }

    function buildTextLayerCompactMap(textDiv) {
        var walker = document.createTreeWalker(textDiv, NodeFilter.SHOW_TEXT, null, false);
        var chars = [];
        var map = [];
        var node;
        while ((node = walker.nextNode())) {
            var val = node.nodeValue || '';
            for (var i = 0; i < val.length; i++) {
                var ch = val.charAt(i);
                if (/\s/.test(ch)) continue;
                chars.push(normalizeStabiloChar(ch));
                map.push({ node: node, offset: i });
            }
        }
        return { str: chars.join(''), map: map };
    }

    function collectRangeRectsForSlice(charMap, startIdx, endIdx, hlRect, outRects) {
        if (startIdx < 0 || endIdx < startIdx || endIdx >= charMap.length) return;
        var pos = startIdx;
        while (pos <= endIdx) {
            var curNode = charMap[pos].node;
            var nodeStartOff = charMap[pos].offset;
            var nodeEndOff = charMap[pos].offset;
            while (pos + 1 <= endIdx && charMap[pos + 1].node === curNode) {
                pos++;
                nodeEndOff = charMap[pos].offset;
            }
            try {
                var r = document.createRange();
                r.setStart(curNode, nodeStartOff);
                r.setEnd(curNode, nodeEndOff + 1);
                var clientRects = r.getClientRects();
                for (var j = 0; j < clientRects.length; j++) {
                    var cr = clientRects[j];
                    if (cr.width < 2 || cr.height < 4) continue;
                    if (cr.height > Math.max(84, hlRect.height * 0.25)) continue;
                    if (cr.width > hlRect.width * 0.98) continue;
                    outRects.push({
                        left: Math.max(0, (cr.left - hlRect.left) - 1),
                        top: Math.max(0, (cr.top - hlRect.top) - 1),
                        width: cr.width + 2,
                        height: cr.height + 2
                    });
                }
            } catch (err) {}
            pos++;
        }
    }

    function applySavedHighlightsOnTextLayer(textDiv, pageNum, hlLayer, slot) {
        if (!textDiv) return;
        var targetSlot = slot || textDiv.parentNode;
        var layer = hlLayer || (targetSlot && targetSlot.querySelector ? targetSlot.querySelector('.rr-hl-layer') : null);
        if (!layer) return;

        var hlGen = String((Number(layer.getAttribute('data-hl-gen') || 0) + 1));
        layer.setAttribute('data-hl-gen', hlGen);

        var pageItems = allAnnotations().filter(function (it) {
            return (it.source_mode || 'main') === state.source
                && Number(it.page_number) === pageNum
                && it.note;
        }).map(function (it) {
            var m = String(it.note || '').match(/"([\s\S]{6,1200})"/);
            return m ? {
                id: it.id,
                color: it.color_tag || 'amber',
                title: it.title || 'Stabilo',
                quote: m[1].trim()
            } : null;
        }).filter(Boolean);

        if (!pageItems.length) {
            layer.innerHTML = '';
            return;
        }

        window.requestAnimationFrame(function () {
            if (!state.opened || !layer.isConnected || !textDiv.isConnected) return;
            if (layer.getAttribute('data-hl-gen') !== hlGen) return;

            var hlRect = layer.getBoundingClientRect();
            if (!hlRect || hlRect.width < 10 || hlRect.height < 10) return;

            var compact = buildTextLayerCompactMap(textDiv);
            layer.innerHTML = '';
            if (!compact.str) return;

            var frag = document.createDocumentFragment();
            pageItems.forEach(function (item) {
                var cq = '';
                for (var i = 0; i < item.quote.length; i++) {
                    var c = item.quote.charAt(i);
                    if (!/\s/.test(c)) cq += normalizeStabiloChar(c);
                }
                if (cq.length < 5) return;

                var rects = [];
                var fullIdx = compact.str.indexOf(cq);
                if (fullIdx !== -1) {
                    collectRangeRectsForSlice(compact.map, fullIdx, fullIdx + cq.length - 1, hlRect, rects);
                } else if (cq.length > 18) {
                    var cursor = 0;
                    var step = 26;
                    for (var s = 0; s < cq.length; s += step) {
                        var chunk = cq.slice(s, Math.min(cq.length, s + step));
                        if (chunk.length < 10) continue;
                        var ci = compact.str.indexOf(chunk, cursor);
                        if (ci === -1) ci = compact.str.indexOf(chunk);
                        if (ci !== -1) {
                            collectRangeRectsForSlice(compact.map, ci, ci + chunk.length - 1, hlRect, rects);
                            cursor = ci + chunk.length;
                        }
                    }
                }

                rects.forEach(function (rc) {
                    var box = document.createElement('div');
                    box.className = 'rr-hl-rect';
                    box.setAttribute('data-color', item.color);
                    box.setAttribute('data-ann-id', String(item.id));
                    box.title = item.title + ' (klik untuk lihat catatan di bilah kiri)';
                    box.style.left = rc.left.toFixed(1) + 'px';
                    box.style.top = rc.top.toFixed(1) + 'px';
                    box.style.width = rc.width.toFixed(1) + 'px';
                    box.style.height = rc.height.toFixed(1) + 'px';
                    frag.appendChild(box);
                });
            });

            layer.appendChild(frag);
        });
    }

    function prefetchAdjacentPages(visiblePages) {
        clearTimeout(state.prefetchTimer);
        if (!state.pdfDoc || !state.opened || !visiblePages.length) return;
        var myGen = state.loadGen;
        state.prefetchTimer = setTimeout(function () {
            if (!state.pdfDoc || !state.opened || myGen !== state.loadGen) return;
            var minPg = Math.min.apply(null, visiblePages);
            var maxPg = Math.max.apply(null, visiblePages);
            [maxPg + 1, minPg - 1].forEach(function (pg) {
                if (pg >= 1 && pg <= state.numPages && !state.pdfTextCache[pg]) {
                    state.pdfDoc.getPage(pg).then(function (pdfPg) {
                        return pdfPg.getTextContent().then(function (tc) {
                            if (myGen === state.loadGen) {
                                state.pdfTextCache[pg] = (tc.items || []).map(function (it) { return it.str; }).join(' ');
                            }
                        });
                    }).catch(function () {});
                }
            });
        }, 160);
    }

    function resolveTocPageForRef(refText) {
        var normRef = String(refText || '').replace(/\s+/g, ' ').trim().toLowerCase();
        if (!normRef) return 0;
        var items = buildCombinedTocItems();
        for (var i = 0; i < items.length; i++) {
            var t = String(items[i].title || '').replace(/\s+/g, ' ').trim().toLowerCase();
            if (t === normRef || t.indexOf(normRef + ' ') === 0 || t.indexOf(normRef + ':') === 0 || t.indexOf(normRef + '-') === 0) {
                return Number(items[i].page || 0);
            }
        }
        return 0;
    }

    function renderCrossRefBar() {
        if (!els.crossRefBar || !state.opened) return;
        var pages = activePagesSet();
        var rawText = pages.map(function (p) { return state.pdfTextCache[p] || ''; }).join(' ');
        if (!rawText.trim()) {
            els.crossRefBar.classList.add('d-none');
            return;
        }
        var curSecLower = resolveSectionForPage(state.page).toLowerCase();
        var seen = {};
        var refs = [];
        var rx = /\b(Pasal\s+\d+[A-Z]?|BAB\s+[IVXLC]+)\b/gi;
        var m;
        while ((m = rx.exec(rawText)) !== null) {
            var token = m[1].replace(/\s+/g, ' ').trim();
            var label = /^bab\s+/i.test(token)
                ? ('BAB ' + token.replace(/^bab\s+/i, '').toUpperCase())
                : ('Pasal ' + token.replace(/^pasal\s+/i, ''));
            var key = label.toLowerCase();
            if (seen[key]) continue;
            if (curSecLower && (curSecLower === key || curSecLower.indexOf(key + ' ') === 0 || curSecLower.indexOf(key + '-') === 0)) continue;
            seen[key] = true;
            var pg = resolveTocPageForRef(label);
            if (pg && pages.indexOf(pg) !== -1) continue;
            refs.push({ label: label, page: pg });
            if (refs.length >= 6) break;
        }
        if (!refs.length) {
            els.crossRefBar.classList.add('d-none');
            return;
        }
        var html = '<span class="rr-crossref-lbl"><i class="fas fa-link text-primary me-1"></i>Rujukan:</span>' +
            refs.map(function (r) {
                return '<button type="button" class="rr-crossref-chip" data-rr-crossref="' + escHtml(r.label) + '"' +
                    (r.page ? (' data-rr-crossref-page="' + r.page + '" title="Lompat ke ' + escHtml(r.label) + ' (Hal. ' + r.page + ')"') : (' title="Cari ' + escHtml(r.label) + ' di dalam dokumen"')) + '>' +
                    escHtml(r.label) + (r.page ? (' · Hal. ' + r.page) : '') +
                '</button>';
            }).join('');
        els.crossRefBar.innerHTML = html;
        els.crossRefBar.classList.remove('d-none');
    }

    function toggleReadingRuler(forceState) {
        state.rulerActive = typeof forceState === 'boolean' ? forceState : !state.rulerActive;
        if (els.readingRuler) els.readingRuler.classList.toggle('d-none', !state.rulerActive);
        if (els.rulerToggleBtn) {
            els.rulerToggleBtn.classList.toggle('is-active', state.rulerActive);
            els.rulerToggleBtn.setAttribute('aria-pressed', state.rulerActive ? 'true' : 'false');
        }
    }

    function swapLastRegulationTab() {
        var count = (state.tabs || []).length;
        if (count < 2) return;
        var target = (state.lastActiveTabIdx >= 0 && state.lastActiveTabIdx < count && state.lastActiveTabIdx !== state.activeTabIdx)
            ? state.lastActiveTabIdx
            : ((state.activeTabIdx + 1) % count);
        activateRegulationTab(target);
    }

    function populatePageSlotElement(slot, pdfPage, pageNum, effScale, genToken) {
        if (!slot || !pdfPage || genToken !== state.loadGen) return Promise.resolve();
        var vp = pdfPage.getViewport({ scale: effScale, rotation: state.rotation });
        var dpr = Math.min(window.devicePixelRatio || 1, 2);

        slot.setAttribute('data-page-num', String(pageNum));
        slot.setAttribute('data-render-state', '1');
        slot.classList.remove('rr-page-slot--placeholder');
        slot.classList.add('is-rendered');
        slot.style.width = Math.floor(vp.width) + 'px';
        slot.style.height = Math.floor(vp.height) + 'px';
        slot.style.setProperty('--scale-factor', String(vp.scale));
        slot.innerHTML = '';

        var pageItems = allAnnotations().filter(function (a) {
            return Number(a.page_number) === pageNum && (a.source_mode || 'main') === state.source;
        });
        var isPinned = (state.privateItems || []).some(function (a) {
            return a.item_type === 'bookmark' && Number(a.page_number) === pageNum && (a.source_mode || 'main') === state.source;
        });
        var ribbon = document.createElement('button');
        ribbon.type = 'button';
        ribbon.className = 'rr-page-ribbon' + (isPinned ? ' is-pinned' : '');
        ribbon.setAttribute('data-rr-page-pin', String(pageNum));
        ribbon.title = isPinned ? ('Halaman ' + pageNum + ' ditandai bookmark (klik untuk lepas)') : ('Tandai bookmark Halaman ' + pageNum);
        ribbon.setAttribute('aria-label', ribbon.title);
        ribbon.innerHTML = '<i class="' + (isPinned ? 'fas' : 'far') + ' fa-bookmark"></i>';
        slot.appendChild(ribbon);

        if (pageItems.length > 0) {
            var pill = document.createElement('button');
            pill.type = 'button';
            pill.className = 'rr-page-note-pill';
            pill.setAttribute('data-rr-focus-notes', String(pageNum));
            pill.title = 'Lihat ' + pageItems.length + ' catatan/penanda halaman ' + pageNum;
            pill.innerHTML = '<i class="fas fa-highlighter text-warning me-1"></i>' + pageItems.length + ' Penanda';
            slot.appendChild(pill);
        }

        var canvas = document.createElement('canvas');
        canvas.width = Math.floor(vp.width * dpr);
        canvas.height = Math.floor(vp.height * dpr);
        canvas.style.width = Math.floor(vp.width) + 'px';
        canvas.style.height = Math.floor(vp.height) + 'px';
        slot.appendChild(canvas);

        var hlLayer = document.createElement('div');
        hlLayer.className = 'rr-hl-layer';
        slot.appendChild(hlLayer);

        var textDiv = document.createElement('div');
        textDiv.className = 'textLayer';
        textDiv.style.width = Math.floor(vp.width) + 'px';
        textDiv.style.height = Math.floor(vp.height) + 'px';
        textDiv.style.setProperty('--scale-factor', String(vp.scale));
        slot.appendChild(textDiv);

        var ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        var task = pdfPage.render({ canvasContext: ctx, viewport: vp });
        state.activeRenderTasks.push(task);

        var textPromise = pdfPage.getTextContent().then(function (tc) {
            if (!state.opened || genToken !== state.loadGen) return;
            if (!state.pdfTextCache[pageNum]) {
                state.pdfTextCache[pageNum] = (tc.items || []).map(function (it) { return it.str; }).join(' ');
                if (activePagesSet().indexOf(pageNum) !== -1) renderCrossRefBar();
            }
            if (window.pdfjsLib && typeof window.pdfjsLib.renderTextLayer === 'function') {
                var tlTask = window.pdfjsLib.renderTextLayer({
                    textContentSource: tc,
                    container: textDiv,
                    viewport: vp,
                    textDivs: []
                });
                return (tlTask.promise || Promise.resolve()).then(function () {
                    if (!state.opened || genToken !== state.loadGen) return;
                    applySavedHighlightsOnTextLayer(textDiv, pageNum, hlLayer, slot);
                    var hitMatch = state.searchMatches[state.searchIdx];
                    var isCurHitPg = !!(hitMatch && hitMatch.page === pageNum);
                    highlightTextMatches(textDiv, state.searchQuery, isCurHitPg);
                });
            }
        }).catch(function () {});

        return Promise.all([task.promise, textPromise]).catch(function () {});
    }

    function renderSinglePageSlot(pageNum, withPulse, sharedScale) {
        var myGen = state.loadGen;
        return state.pdfDoc.getPage(pageNum).then(function (pdfPage) {
            if (!state.opened || myGen !== state.loadGen) return;
            var baseVp = pdfPage.getViewport({ scale: 1.0, rotation: state.rotation });
            var effScale = sharedScale || computeScaleForPage(baseVp);
            if (!sharedScale) {
                state.scale = effScale;
            }
            var pctTxt = Math.round(effScale * 100) + '%';
            if (els.zoomLabel) els.zoomLabel.textContent = pctTxt;
            if (els.mobZoomLabel) els.mobZoomLabel.textContent = pctTxt;

            var slot = document.createElement('div');
            slot.className = 'rr-page-slot' + (withPulse ? ' is-pulse' : '');
            els.spread.appendChild(slot);
            return populatePageSlotElement(slot, pdfPage, pageNum, effScale, myGen);
        });
    }

    function scrollSlotRender(slot, pageNum, sharedScale, genToken) {
        if (!state.pdfDoc || !state.opened || genToken !== state.loadGen || !slot || !slot.isConnected) return Promise.resolve();
        var rState = slot.getAttribute('data-render-state');
        if (rState === '1' || rState === 'loading') return Promise.resolve();
        slot.setAttribute('data-render-state', 'loading');
        return state.pdfDoc.getPage(pageNum).then(function (pdfPage) {
            if (!state.opened || genToken !== state.loadGen || !slot.isConnected) return;
            return populatePageSlotElement(slot, pdfPage, pageNum, sharedScale, genToken);
        }).catch(function () {
            if (slot && slot.isConnected) slot.removeAttribute('data-render-state');
        });
    }

    function resetScrollSlotToPlaceholder(slot) {
        if (!slot || slot.getAttribute('data-render-state') !== '1') return;
        slot.querySelectorAll('canvas').forEach(function (cvs) {
            cvs.width = 0;
            cvs.height = 0;
        });
        slot.innerHTML = '';
        slot.removeAttribute('data-render-state');
        slot.classList.remove('is-rendered');
        slot.classList.add('rr-page-slot--placeholder');
    }

    function scrollToPageSlot(pageNum, smooth) {
        if (!els.viewport || !els.spread) return;
        var targetSlot = els.spread.querySelector('.rr-page-slot[data-page-num="' + pageNum + '"]');
        if (!targetSlot) return;
        state.scrollLockUntil = Date.now() + (smooth ? 480 : 120);
        var topPos = Math.max(0, targetSlot.offsetTop - 16);
        if (!smooth) {
            els.viewport.classList.add('is-instant-scroll');
            els.viewport.scrollTop = topPos;
            window.requestAnimationFrame(function () {
                els.viewport && els.viewport.classList.remove('is-instant-scroll');
            });
        } else {
            els.viewport.scrollTo({ top: topPos, behavior: 'smooth' });
        }
        scrollSlotRender(targetSlot, pageNum, state.scale, state.loadGen);
    }

    function reapplySearchHighlightsInView() {
        if (!els.spread) return;
        els.spread.querySelectorAll('.rr-page-slot.is-rendered[data-page-num]').forEach(function (slot) {
            var pg = Number(slot.getAttribute('data-page-num') || 0);
            var tl = slot.querySelector('.textLayer');
            if (!tl || !pg) return;
            tl.querySelectorAll('mark.rr-hit').forEach(function (mk) {
                var txt = document.createTextNode(mk.textContent || '');
                mk.parentNode && mk.parentNode.replaceChild(txt, mk);
            });
            var hitMatch = state.searchMatches[state.searchIdx];
            var isCurHitPg = !!(hitMatch && hitMatch.page === pg);
            highlightTextMatches(tl, state.searchQuery, isCurHitPg);
        });
    }

    function renderScrollStackView(withPulse, restoreScroll) {
        if (!state.pdfDoc || !els.spread) return Promise.resolve();
        var myGen = state.loadGen;
        if (state.scrollObserver) {
            try { state.scrollObserver.disconnect(); } catch (e) {}
            state.scrollObserver = null;
        }
        cancelRenderTasks();
        hideSelectionQuoteBar();
        if (els.stage) els.stage.classList.add('is-scroll-mode');
        els.spread.classList.remove('is-book-spread', 'is-turning-next', 'is-turning-prev');
        els.spread.classList.add('is-scroll-stack');
        clearSpreadCanvases();

        return state.pdfDoc.getPage(1).then(function (pg1) {
            if (!state.opened || myGen !== state.loadGen) return;
            var base1 = pg1.getViewport({ scale: 1.0, rotation: state.rotation });
            var sc = computeScaleForPage(base1);
            state.scale = sc;
            syncZoomModeButtons();
            var pctTxt = Math.round(sc * 100) + '%';
            if (els.zoomLabel) els.zoomLabel.textContent = pctTxt;
            if (els.mobZoomLabel) els.mobZoomLabel.textContent = pctTxt;

            var vp1 = pg1.getViewport({ scale: sc, rotation: state.rotation });
            var wPx = Math.floor(vp1.width) + 'px';
            var hPx = Math.floor(vp1.height) + 'px';
            var buildKey = (state.pdfUrlLoaded || '') + '|' + state.source + '|' + sc.toFixed(4) + '|' + state.rotation + '|' + state.numPages;
            state.scrollBuiltKey = buildKey;

            var frag = document.createDocumentFragment();
            for (var p = 1; p <= state.numPages; p++) {
                var slot = document.createElement('div');
                slot.className = 'rr-page-slot rr-page-slot--placeholder';
                slot.setAttribute('data-page-num', String(p));
                slot.style.width = wPx;
                slot.style.height = hPx;
                slot.style.setProperty('--scale-factor', String(vp1.scale));
                frag.appendChild(slot);
            }
            els.spread.appendChild(frag);
            els.spread.style.minHeight = '';

            if (restoreScroll && typeof restoreScroll.top === 'number' && els.viewport) {
                els.viewport.classList.add('is-instant-scroll');
                els.viewport.scrollTop = restoreScroll.top;
                els.viewport.scrollLeft = restoreScroll.left || 0;
                window.requestAnimationFrame(function () {
                    els.viewport && els.viewport.classList.remove('is-instant-scroll');
                });
            } else {
                scrollToPageSlot(state.page, false);
            }

            if (typeof IntersectionObserver === 'function') {
                state.scrollObserver = new IntersectionObserver(function (entries) {
                    if (!state.opened || myGen !== state.loadGen || state.viewMode !== 'scroll') return;
                    entries.forEach(function (entry) {
                        var el = entry.target;
                        var pgNum = Number(el.getAttribute('data-page-num') || 0);
                        if (!pgNum) return;
                        if (entry.isIntersecting) {
                            scrollSlotRender(el, pgNum, sc, myGen);
                        } else if (state.numPages > 24 && Math.abs(pgNum - state.page) > 12) {
                            resetScrollSlotToPlaceholder(el);
                        }
                    });
                }, {
                    root: els.viewport || null,
                    rootMargin: '550px 0px'
                });
                els.spread.querySelectorAll('.rr-page-slot').forEach(function (s) {
                    state.scrollObserver.observe(s);
                });
            }

            var immediatePages = [state.page, state.page + 1, state.page - 1];
            var seq = Promise.resolve();
            immediatePages.forEach(function (pg) {
                if (pg >= 1 && pg <= state.numPages) {
                    var tgtSlot = els.spread.querySelector('.rr-page-slot[data-page-num="' + pg + '"]');
                    if (tgtSlot) {
                        seq = seq.then(function () {
                            return scrollSlotRender(tgtSlot, pg, sc, myGen);
                        });
                    }
                }
            });
            return seq.then(function () {
                prefetchAdjacentPages([state.page]);
            });
        }).catch(function () {
            els.spread.style.minHeight = '';
        });
    }

    function renderCurrentView(withPulse, restoreScroll) {
        if (!state.pdfDoc || !els.spread) return Promise.resolve();
        syncZoomModeButtons();
        if (state.viewMode === 'scroll') {
            return renderScrollStackView(withPulse, restoreScroll);
        }
        if (state.scrollObserver) {
            try { state.scrollObserver.disconnect(); } catch (e) {}
            state.scrollObserver = null;
        }
        state.scrollBuiltKey = '';
        if (els.stage) els.stage.classList.remove('is-scroll-mode');
        els.spread.classList.remove('is-scroll-stack');

        cancelRenderTasks();
        hideSelectionQuoteBar();
        var prevH = els.spread.offsetHeight || 0;
        if (prevH > 200) {
            els.spread.style.minHeight = prevH + 'px';
        }
        var pagesToRender = getSpreadPages(state.page);
        var useSpread = pagesToRender.length > 1;
        els.spread.classList.toggle('is-book-spread', useSpread);
        els.spread.classList.remove('is-turning-next', 'is-turning-prev');
        if (state.lastTurnDir > 0) {
            void els.spread.offsetWidth;
            els.spread.classList.add('is-turning-next');
        } else if (state.lastTurnDir < 0) {
            void els.spread.offsetWidth;
            els.spread.classList.add('is-turning-prev');
        }
        state.lastTurnDir = 0;
        clearSpreadCanvases();

        var firstScalePromise = state.pdfDoc.getPage(pagesToRender[0]).then(function (pg1) {
            var base1 = pg1.getViewport({ scale: 1.0, rotation: state.rotation });
            var sc = computeScaleForPage(base1);
            state.scale = sc;
            return sc;
        });

        return firstScalePromise.then(function (sharedScale) {
            var seq = Promise.resolve();
            pagesToRender.forEach(function (p) {
                seq = seq.then(function () {
                    return renderSinglePageSlot(p, withPulse, sharedScale);
                });
            });
            return seq;
        }).then(function () {
            els.spread.style.minHeight = '';
            if (els.viewport && !state.searchPendingScroll) {
                if (restoreScroll && typeof restoreScroll.top === 'number') {
                    els.viewport.scrollTop = restoreScroll.top;
                    els.viewport.scrollLeft = restoreScroll.left || 0;
                } else {
                    els.viewport.scrollTop = 0;
                }
            }
            prefetchAdjacentPages(pagesToRender);
        }).catch(function () {
            els.spread.style.minHeight = '';
        });
    }

    function renderThumbnailCanvas(p, cvs) {
        if (!state.pdfDoc || !cvs || cvs.getAttribute('data-rendered') === '1') return;
        cvs.setAttribute('data-rendered', 'loading');
        var myGen = state.loadGen;
        state.pdfDoc.getPage(p).then(function (pg) {
            if (!state.opened || myGen !== state.loadGen) return;
            var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
            var vp = pg.getViewport({ scale: 0.24 * dpr });
            cvs.width = Math.floor(vp.width);
            cvs.height = Math.floor(vp.height);
            var ctx = cvs.getContext('2d');
            return pg.render({ canvasContext: ctx, viewport: vp }).promise.then(function () {
                if (typeof pg.cleanup === 'function') {
                    try { pg.cleanup(); } catch (e) {}
                }
            });
        }).then(function () {
            if (myGen === state.loadGen) {
                cvs.setAttribute('data-rendered', '1');
            }
        }).catch(function () {
            cvs.removeAttribute('data-rendered');
        });
    }

    function renderVisibleThumbnails() {
        if (!state.pdfDoc || !els.thumbGrid) return;
        if (state.thumbObserver) {
            state.thumbGrid.querySelectorAll('.rr-thumb-item').forEach(function (item) {
                state.thumbObserver.observe(item);
            });
        } else {
            var actPage = state.page || 1;
            var start = Math.max(1, actPage - 6);
            var end = Math.min(state.numPages, actPage + 12);
            for (var p = start; p <= end; p++) {
                var c = document.getElementById('rrThumbCvs_' + p);
                if (c) renderThumbnailCanvas(p, c);
            }
        }
        var actEl = els.thumbGrid.querySelector('.rr-thumb-item.is-active');
        if (actEl) {
            try { actEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) {}
        }
    }

    function buildThumbnails() {
        if (!els.thumbGrid || !state.pdfDoc) return;
        if (state.thumbObserver) {
            try { state.thumbObserver.disconnect(); } catch (e) {}
            state.thumbObserver = null;
        }
        var pages = [];
        var annotatedPages = {};
        allAnnotations().forEach(function (a) {
            if ((a.source_mode || 'main') === state.source) {
                annotatedPages[Number(a.page_number)] = true;
            }
        });
        var visiblePages = activePagesSet();
        for (var p = 1; p <= state.numPages; p++) {
            pages.push('<button type="button" class="rr-thumb-item' + (visiblePages.indexOf(p) !== -1 ? ' is-active' : '') + '" data-thumb-page="' + p + '">' +
                (annotatedPages[p] ? '<span class="rr-thumb-dot" title="Memiliki bookmark/catatan"></span>' : '') +
                '<canvas id="rrThumbCvs_' + p + '"></canvas>' +
                '<span class="rr-thumb-num">Hal. ' + p + '</span>' +
            '</button>');
        }
        els.thumbGrid.innerHTML = pages.join('');

        if (typeof IntersectionObserver === 'function') {
            state.thumbObserver = new IntersectionObserver(function (entries) {
                if (!state.opened || state.activeTab !== 'thumbs') return;
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    var pg = Number(entry.target.getAttribute('data-thumb-page'));
                    var cvs = document.getElementById('rrThumbCvs_' + pg);
                    if (cvs && !cvs.getAttribute('data-rendered')) {
                        renderThumbnailCanvas(pg, cvs);
                    }
                    state.thumbObserver && state.thumbObserver.unobserve(entry.target);
                });
            }, {
                root: els.sideScroll || null,
                rootMargin: '220px 0px'
            });
        }

        if (state.activeTab === 'thumbs') {
            renderVisibleThumbnails();
        }
    }

    function resolveOutlineToPages(outline, level) {
        if (!outline || !outline.length || !state.pdfDoc) return Promise.resolve([]);
        var out = [];
        var chain = Promise.resolve();
        outline.forEach(function (item) {
            chain = chain.then(function () {
                var pageProm = Promise.resolve(null);
                if (typeof item.dest === 'string') {
                    pageProm = state.pdfDoc.getDestination(item.dest).then(function (d) {
                        if (!d || d[0] == null) return null;
                        if (typeof d[0] === 'number') return d[0] + 1;
                        return state.pdfDoc.getPageIndex(d[0]).then(function (i) { return i + 1; });
                    }).catch(function () { return null; });
                } else if (Array.isArray(item.dest) && item.dest[0] != null) {
                    if (typeof item.dest[0] === 'number') {
                        pageProm = Promise.resolve(item.dest[0] + 1);
                    } else {
                        pageProm = state.pdfDoc.getPageIndex(item.dest[0]).then(function (i) { return i + 1; }).catch(function () { return null; });
                    }
                }
                return pageProm.then(function (pg) {
                    var childProm = (item.items && item.items.length)
                        ? resolveOutlineToPages(item.items, level + 1)
                        : Promise.resolve([]);
                    return childProm.then(function (children) {
                        var effectivePg = pg || (children.length ? children[0].page : null);
                        if (effectivePg) {
                            out.push({ title: item.title || ('Bagian (Hal. ' + effectivePg + ')'), page: effectivePg, level: level });
                        }
                        if (children.length) out = out.concat(children);
                    });
                });
            });
        });
        return chain.then(function () { return out; });
    }

    function extractLinesFromTextContent(tc) {
        var lines = [];
        var cur = '';
        (tc.items || []).forEach(function (it) {
            var s = it.str || '';
            cur += (cur && s && !/\s$/.test(cur) && !/^\s/.test(s) ? ' ' : '') + s;
            if (it.hasEOL) {
                if (cur.trim()) lines.push(cur.replace(/\s+/g, ' ').trim());
                cur = '';
            }
        });
        if (cur.trim()) lines.push(cur.replace(/\s+/g, ' ').trim());
        return lines;
    }

    function scanStructureAndIndex() {
        if (!state.pdfDoc) return;
        var myScanGen = ++state.scanGen;
        var myLoadGen = state.loadGen;
        state.tocItems = [];
        state.pdfTextCache = {};
        renderToc();

        state.pdfDoc.getOutline().then(function (outline) {
            if (!state.opened || myScanGen !== state.scanGen || myLoadGen !== state.loadGen) return false;
            if (outline && outline.length > 0) {
                return resolveOutlineToPages(outline, 0).then(function (items) {
                    if (!state.opened || myScanGen !== state.scanGen || myLoadGen !== state.loadGen) return false;
                    if (items.length > 0) {
                        state.tocItems = items;
                        renderToc();
                        return true;
                    }
                    return false;
                });
            }
            return false;
        }).then(function (hadOutline) {
            if (!state.opened || myScanGen !== state.scanGen || myLoadGen !== state.loadGen) return;
            var p = 1;
            var scanLimit = Math.min(state.numPages, 250);
            var foundHeadings = [];
            var headingRx = /^(BAB\s+[IVXLC]+(?:\s+[A-Z0-9,\-\(\)\s]{0,50})?|Bagian\s+(?:Kesatu|Kedua|Ketiga|Keempat|Kelima|Keenam|Ketujuh|\d+)|Paragraf\s+\d+|Pasal\s+\d+[A-Z]?|LAMPIRAN\s*[IVXLC0-9]*)\b/;

            function scanStep() {
                if (!state.opened || myScanGen !== state.scanGen || myLoadGen !== state.loadGen) return;
                if (p > scanLimit) {
                    if (!hadOutline) {
                        state.tocItems = foundHeadings;
                        renderToc();
                    }
                    return;
                }
                var cur = p++;
                state.pdfDoc.getPage(cur).then(function (pg) {
                    return pg.getTextContent();
                }).then(function (tc) {
                    if (!state.opened || myScanGen !== state.scanGen || myLoadGen !== state.loadGen) return;
                    var str = (tc.items || []).map(function (it) { return it.str; }).join(' ');
                    state.pdfTextCache[cur] = str;
                    if (!hadOutline && foundHeadings.length < 200) {
                        var lines = extractLinesFromTextContent(tc);
                        var seenPerPage = {};
                        lines.forEach(function (ln) {
                            var m = ln.match(headingRx);
                            if (m && ln.length <= 95) {
                                var clean = m[0].replace(/\s+/g, ' ').trim().slice(0, 70);
                                if (!seenPerPage[clean]) {
                                    seenPerPage[clean] = true;
                                    var lvl = /^Pasal\s+|^Paragraf\s+/i.test(clean) ? 1 : 0;
                                    foundHeadings.push({ title: clean, page: cur, level: lvl });
                                }
                            }
                        });
                    }
                    setTimeout(scanStep, 14);
                }).catch(function () {
                    setTimeout(scanStep, 14);
                });
            }
            scanStep();
        });
    }

    function showLoaderSpinner() {
        if (!els.loader) return;
        els.loader.style.display = 'inline-block';
        if (els.loaderSpinner) els.loaderSpinner.classList.remove('d-none');
        if (els.loaderError) els.loaderError.classList.add('d-none');
    }

    function showLoaderError(msg) {
        if (!els.loader) return;
        els.loader.style.display = 'inline-block';
        if (els.loaderSpinner) els.loaderSpinner.classList.add('d-none');
        if (els.loaderError) els.loaderError.classList.remove('d-none');
        if (els.loaderErrorMsg) els.loaderErrorMsg.textContent = msg || 'Terjadi kendala saat membuka dokumen PDF.';
        if (els.fallbackDlBtn && cfg.download_urls && cfg.download_urls[state.source]) {
            els.fallbackDlBtn.href = cfg.download_urls[state.source];
        }
    }

    function hideLoader() {
        if (els.loader) els.loader.style.display = 'none';
    }

    function formatPdfError(err) {
        var raw = (err && err.message) ? String(err.message) : '';
        if (err && err.name === 'PasswordException') {
            return 'Dokumen PDF ini dilindungi kata sandi dan tidak dapat dirender langsung. Silakan unduh berkasnya.';
        }
        if (err && (err.name === 'InvalidPDFException' || raw.toLowerCase().indexOf('invalid pdf') !== -1)) {
            return 'Struktur berkas PDF tidak valid atau rusak. Gunakan tombol Unduh PDF atau coba lagi.';
        }
        if (err && (err.name === 'MissingPDFException' || raw.indexOf('404') !== -1)) {
            return 'Berkas PDF tidak ditemukan di server (404).';
        }
        return raw || 'Gagal memuat berkas PDF.';
    }

    function loadPdfSource(sourceMode, targetPage, withPulse, forceReload) {
        var url = (cfg.pdf_sources && cfg.pdf_sources[sourceMode]) || (cfg.pdf_sources && cfg.pdf_sources.main);
        if (!url) return;
        var prevSource = state.source;
        state.source = sourceMode;

        document.querySelectorAll('[data-rr-source]').forEach(function (btn) {
            var isAct = btn.getAttribute('data-rr-source') === sourceMode;
            btn.classList.toggle('is-active', isAct);
            btn.setAttribute('aria-pressed', isAct ? 'true' : 'false');
        });
        var dlUrl = (cfg.download_urls && cfg.download_urls[sourceMode]) || '#';
        if (els.topDownloadBtn) els.topDownloadBtn.href = dlUrl;
        if (els.fallbackDlBtn) els.fallbackDlBtn.href = dlUrl;

        if (!forceReload && state.pdfUrlLoaded === url && state.pdfDoc) {
            goToPage(targetPage || 1, null, !!withPulse);
            return;
        }

        // Clear search query safely across source switch
        if (prevSource !== sourceMode) {
            state.searchQuery = '';
            state.searchMatches = [];
            state.searchIdx = -1;
            if (els.searchInput) els.searchInput.value = '';
            if (els.searchCount) els.searchCount.textContent = '';
        }

        if (forceReload || state.pdfUrlLoaded !== url) {
            if (state.tabs[state.activeTabIdx]) {
                state.tabs[state.activeTabIdx].pdfDoc = null;
                state.tabs[state.activeTabIdx].pdfUrlLoaded = '';
            }
            destroyCurrentPdf();
        }
        var myGen = ++state.loadGen;
        showLoaderSpinner();

        loadPdfJsAssets().then(function () {
            if (!state.opened || myGen !== state.loadGen) return null;
            var task = window.pdfjsLib.getDocument({
                url: url,
                withCredentials: true,
                verbosity: (window.pdfjsLib.VerbosityLevel && window.pdfjsLib.VerbosityLevel.ERRORS) ? window.pdfjsLib.VerbosityLevel.ERRORS : 0
            });
            state.loadingTask = task;
            return task.promise;
        }).then(function (doc) {
            if (!doc || !state.opened || myGen !== state.loadGen) {
                if (doc && typeof doc.destroy === 'function') doc.destroy();
                return;
            }
            state.loadingTask = null;
            state.pdfDoc = doc;
            state.pdfUrlLoaded = url;
            state.numPages = doc.numPages || 1;
            hideLoader();
            var safePage = Math.max(1, Math.min(state.numPages, Number(targetPage || 1)));
            state.page = safePage;
            var curTab = state.tabs[state.activeTabIdx];
            if (curTab) {
                curTab.pdfDoc = doc;
                curTab.pdfUrlLoaded = url;
                curTab.numPages = state.numPages;
                curTab.page = safePage;
                curTab.source = state.source;
                curTab.loadedState = true;
            }
            updatePageIndicators();
            renderSheetTabs();
            buildThumbnails();
            renderCurrentView(!!withPulse);
            scanStructureAndIndex();
            if (prevSource !== sourceMode) {
                scheduleProgressSave();
            }
        }).catch(function (err) {
            if (!state.opened || myGen !== state.loadGen) return;
            state.loadingTask = null;
            showLoaderError(formatPdfError(err));
        });
    }

    function updateHistoryButton() {
        if (!els.backHistoryBtn) return;
        var hasHist = state.pageHistory && state.pageHistory.length > 0;
        els.backHistoryBtn.classList.toggle('d-none', !hasHist);
        if (hasHist && els.backHistoryLbl) {
            var last = state.pageHistory[state.pageHistory.length - 1];
            els.backHistoryLbl.textContent = 'Hal. ' + last.page;
        }
    }

    function pushPageHistory(fromPage, fromSource) {
        if (!state.opened || !fromPage || fromPage < 1) return;
        var top = state.pageHistory[state.pageHistory.length - 1];
        if (top && Number(top.page) === Number(fromPage) && top.source === fromSource) return;
        state.pageHistory.push({ page: Number(fromPage), source: fromSource || 'main' });
        if (state.pageHistory.length > 25) state.pageHistory.shift();
        updateHistoryButton();
    }

    function goBackHistory() {
        if (!state.pageHistory || !state.pageHistory.length) return;
        var prev = state.pageHistory.pop();
        updateHistoryButton();
        if (prev) {
            goToPage(prev.page, prev.source, true, true);
            notify('Kembali ke Halaman ' + prev.page + '.', 'info');
        }
    }

    function goToPage(pageNum, sourceMode, withPulse, skipHistory) {
        if (sourceMode && sourceMode !== state.source && cfg.pdf_sources && cfg.pdf_sources[sourceMode]) {
            if (!skipHistory) pushPageHistory(state.page, state.source);
            loadPdfSource(sourceMode, pageNum, withPulse);
            return;
        }
        var target = Math.max(1, Math.min(state.numPages || 1, Number(pageNum || 1)));
        if (!skipHistory && target !== state.page && (Math.abs(target - state.page) > 1 || withPulse)) {
            pushPageHistory(state.page, state.source);
        }
        var prevPg = state.page;
        state.lastTurnDir = target > state.page ? 1 : (target < state.page ? -1 : 0);
        state.page = target;
        if (state.viewMode === 'scroll' && els.spread && els.spread.classList.contains('is-scroll-stack')) {
            updatePageIndicators();
            scrollToPageSlot(target, !!withPulse && Math.abs(target - prevPg) <= 6);
            if (state.searchQuery) reapplySearchHighlightsInView();
            scheduleProgressSave();
        } else {
            updatePageIndicators();
            renderCurrentView(!!withPulse);
            scheduleProgressSave();
        }
        if (window.innerWidth < 992 && withPulse) {
            rootEl.classList.remove('is-mob-sidebar-open');
        }
    }

    function applyTheme(theme, silent) {
        if (['paper', 'sepia', 'dark'].indexOf(theme) === -1) theme = 'paper';
        state.theme = theme;
        rootEl.setAttribute('data-rr-theme', theme);
        rootEl.setAttribute('data-bs-theme', theme === 'dark' ? 'dark' : 'light');
        document.querySelectorAll('[data-rr-theme-btn]').forEach(function (b) {
            var isAct = b.getAttribute('data-rr-theme-btn') === theme;
            b.classList.toggle('is-active', isAct);
            b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
        });
        if (!silent) scheduleProgressSave();
    }

    function applyViewMode(mode, silent) {
        if (['scroll', 'single', 'spread'].indexOf(mode) === -1) mode = 'single';
        state.viewMode = mode;
        if (els.stage) els.stage.classList.toggle('is-scroll-mode', mode === 'scroll');
        document.querySelectorAll('[data-rr-viewmode]').forEach(function (b) {
            var isAct = b.getAttribute('data-rr-viewmode') === mode;
            b.classList.toggle('is-active', isAct);
            b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
        });
        if (!silent) {
            renderCurrentView(false);
            updatePageIndicators();
            scheduleProgressSave();
        }
    }

    function applyComposerColor(color) {
        var clean = color || 'navy';
        if (els.compColor) els.compColor.value = clean;
        document.querySelectorAll('[data-rr-swatch]').forEach(function (sw) {
            var act = sw.getAttribute('data-rr-swatch') === clean;
            sw.classList.toggle('is-active', act);
            sw.setAttribute('aria-checked', act ? 'true' : 'false');
        });
    }

    function openComposer(item, prefill) {
        if (!els.composer || !els.compForm) return;
        state.editingId = item ? Number(item.id) : 0;
        els.compId.value = state.editingId || '';
        els.compPage.value = item ? item.page_number : ((prefill && prefill.page_number) || state.page);
        els.compPage.max = 99999;
        if (els.compSource) {
            els.compSource.value = item ? (item.source_mode || state.source) : state.source;
            if (!els.compSource.value && els.compSource.options.length > 0) {
                els.compSource.selectedIndex = 0;
            }
        }
        els.compType.value = item ? (item.item_type || 'note') : ((prefill && prefill.item_type) || 'note');
        els.compTitle.value = item ? (item.title || '') : ((prefill && prefill.title) || '');
        els.compNote.value = item ? (item.note || '') : ((prefill && prefill.note) || '');
        applyComposerColor(item ? (item.color_tag || 'navy') : ((prefill && prefill.color_tag) || 'navy'));
        if (els.compLinkUrl) els.compLinkUrl.value = item ? (item.link_url || '') : '';
        if (els.compLinkLabel) els.compLinkLabel.value = item ? (item.link_label || '') : '';
        if (els.compScopePub) {
            els.compScopePub.checked = item ? (item.scope === 'public') : (prefill && prefill.scope ? prefill.scope === 'public' : !!state.canManagePublic);
        }
        if (els.compOrder) {
            els.compOrder.value = String(item && item.sort_order != null ? item.sort_order : 0);
        }
        setCompError('');
        if (els.compHeading) {
            var isBabForm = (els.compType && els.compType.value === 'bab');
            els.compHeading.textContent = item
                ? (isBabForm ? 'Ubah Penanda Bab / Pasal' : 'Ubah Penanda / Catatan')
                : (isBabForm ? 'Tambah Penanda Bab / Pasal' : 'Tambah Catatan / Penanda');
        }
        els.compSubmitBtn.textContent = item ? 'Simpan Perubahan' : 'Simpan ke Halaman Ini';
        els.composer.classList.add('is-open');
        els.composer.scrollTop = 0;
        if (els.quickNoteBtn) els.quickNoteBtn.setAttribute('aria-expanded', 'true');
        if (window.innerWidth < 992) rootEl.classList.add('is-mob-sidebar-open');
        if (els.compTitle) els.compTitle.focus();
    }

    function closeComposer() {
        state.editingId = 0;
        setCompError('');
        if (els.composer) els.composer.classList.remove('is-open');
        if (els.quickNoteBtn) els.quickNoteBtn.setAttribute('aria-expanded', 'false');
    }

    function countOccurrences(hayLower, needleLower) {
        var count = 0;
        var idx = 0;
        var pos;
        while ((pos = hayLower.indexOf(needleLower, idx)) !== -1) {
            count++;
            idx = pos + needleLower.length;
        }
        return count;
    }

    function runPdfSearch() {
        var q = (els.searchInput && els.searchInput.value ? els.searchInput.value : '').trim();
        var mySearchGen = ++state.searchGen;
        var myLoadGen = state.loadGen;
        state.searchQuery = q;
        state.searchMatches = [];
        state.searchIdx = -1;
        state.searchPendingScroll = false;

        if (!q || !state.pdfDoc) {
            if (els.searchCount) els.searchCount.textContent = '';
            renderCurrentView(false);
            return;
        }

        if (els.searchCount) els.searchCount.textContent = '...';
        var lower = q.toLowerCase();
        var matches = [];
        var p = 1;

        function finishSearch() {
            if (!state.opened || mySearchGen !== state.searchGen || myLoadGen !== state.loadGen) return;
            state.searchMatches = matches;
            if (matches.length > 0) {
                var totalOcc = matches.reduce(function (acc, m) { return acc + m.count; }, 0);
                state.searchIdx = 0;
                state.searchPendingScroll = true;
                if (els.searchCount) els.searchCount.textContent = '1/' + matches.length + ' (' + totalOcc + 'x)';
                goToPage(matches[0].page, null, true);
            } else {
                if (els.searchCount) els.searchCount.textContent = '0 temuan';
                if (state.viewMode === 'scroll') {
                    reapplySearchHighlightsInView();
                } else {
                    renderCurrentView(false);
                }
            }
        }

        function processBatch() {
            if (!state.opened || mySearchGen !== state.searchGen || myLoadGen !== state.loadGen) return;
            if (p > state.numPages) {
                finishSearch();
                return;
            }
            var batchEnd = Math.min(state.numPages, p + 5);
            var batchPromises = [];
            for (var pg = p; pg <= batchEnd; pg++) {
                (function (pageNum) {
                    var cached = state.pdfTextCache[pageNum];
                    if (typeof cached === 'string') {
                        var norm = cached.replace(/\s+/g, ' ').toLowerCase();
                        var cnt = countOccurrences(norm, lower);
                        if (cnt > 0) matches.push({ page: pageNum, count: cnt });
                    } else {
                        batchPromises.push(
                            state.pdfDoc.getPage(pageNum).then(function (pageObj) {
                                return pageObj.getTextContent();
                            }).then(function (tc) {
                                var raw = (tc.items || []).map(function (it) { return it.str; }).join(' ');
                                state.pdfTextCache[pageNum] = raw;
                                var norm2 = raw.replace(/\s+/g, ' ').toLowerCase();
                                var cnt2 = countOccurrences(norm2, lower);
                                if (cnt2 > 0) matches.push({ page: pageNum, count: cnt2 });
                            }).catch(function () {})
                        );
                    }
                })(pg);
            }
            p = batchEnd + 1;
            Promise.all(batchPromises).then(function () {
                matches.sort(function (a, b) { return a.page - b.page; });
                setTimeout(processBatch, 8);
            });
        }
        processBatch();
    }

    function stepSearch(delta) {
        if (!state.searchMatches.length) {
            runPdfSearch();
            return;
        }
        state.searchIdx = (state.searchIdx + delta + state.searchMatches.length) % state.searchMatches.length;
        state.searchPendingScroll = true;
        var totalOcc = state.searchMatches.reduce(function (acc, m) { return acc + m.count; }, 0);
        if (els.searchCount) els.searchCount.textContent = (state.searchIdx + 1) + '/' + state.searchMatches.length + ' (' + totalOcc + 'x)';
        goToPage(state.searchMatches[state.searchIdx].page, null, true);
    }

    function buildMarkdownNotebook() {
        var lines = [
            '# Buku Catatan DIREL PBJ — ' + (cfg.doc_number || 'Regulasi'),
            (cfg.title || '') + '\n'
        ];
        if (state.publicItems.length) {
            lines.push('## Panduan & Bab Resmi');
            state.publicItems.forEach(function (it) {
                lines.push('- [Hal. ' + it.page_number + '] **' + it.title + '**' + (it.note ? ': ' + it.note : '') + (it.link_url ? ' (' + it.link_url + ')' : ''));
            });
            lines.push('');
        }
        if (state.privateItems.length) {
            lines.push('## Bookmark & Catatan Pribadi');
            state.privateItems.forEach(function (it) {
                lines.push('- [Hal. ' + it.page_number + '] **' + it.title + '**' + (it.note ? ': ' + it.note : '') + (it.link_url ? ' (' + it.link_url + ')' : ''));
            });
        }
        return lines.join('\n');
    }

    function exportNotesMarkdown() {
        var blob = new Blob([buildMarkdownNotebook()], { type: 'text/markdown;charset=utf-8' });
        var blobUrl = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = blobUrl;
        a.download = 'catatan-' + (cfg.slug || 'regulasi') + '.md';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(blobUrl); }, 2000);
    }

    function formatDurationMMSS(sec) {
        var m = Math.floor(sec / 60);
        var s = sec % 60;
        return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }

    function startSessionTimer() {
        clearInterval(state.sessionTimer);
        state.sessionSeconds = 0;
        if (els.sessionTimerEl) els.sessionTimerEl.innerHTML = '<i class="far fa-clock me-1"></i>00:00';
        state.sessionTimer = setInterval(function () {
            if (!state.opened) return;
            state.sessionSeconds++;
            if (els.sessionTimerEl) {
                els.sessionTimerEl.innerHTML = '<i class="far fa-clock me-1"></i>' + formatDurationMMSS(state.sessionSeconds);
            }
        }, 1000);
    }

    function syncFilterDrawerVisibility() {
        if (els.sideTypeChips) {
            els.sideTypeChips.classList.toggle('d-none', state.activeTab !== 'notes' || !state.filterDrawerOpen);
        }
        if (els.toggleFilterDrawerBtn) {
            var hasSub = (state.typeFilter && state.typeFilter !== 'all') || (state.colorFilter && state.colorFilter !== 'all');
            els.toggleFilterDrawerBtn.classList.toggle('has-active-filter', hasSub || !!state.filterDrawerOpen);
            els.toggleFilterDrawerBtn.setAttribute('aria-expanded', state.filterDrawerOpen ? 'true' : 'false');
        }
    }

    function activateSidebarTab(tabName) {
        state.activeTab = tabName || 'notes';
        document.querySelectorAll('[data-rr-sidetab]').forEach(function (b) {
            var act = b.getAttribute('data-rr-sidetab') === state.activeTab;
            b.classList.toggle('is-active', act);
            b.setAttribute('aria-selected', act ? 'true' : 'false');
        });
        document.querySelectorAll('[data-rr-sidepane]').forEach(function (pane) {
            if (els.sideTypeChips && pane === els.sideTypeChips) return;
            pane.classList.toggle('d-none', pane.getAttribute('data-rr-sidepane') !== state.activeTab);
        });
        syncFilterDrawerVisibility();
        if (state.activeTab === 'thumbs') renderVisibleThumbnails();
    }

    function ensureSidebarVisible() {
        if (window.innerWidth < 992) {
            rootEl.classList.add('is-mob-sidebar-open');
            if (els.sidebarToggleBtn) els.sidebarToggleBtn.setAttribute('aria-expanded', 'true');
        } else if (state.sidebarCollapsed) {
            state.sidebarCollapsed = false;
            rootEl.classList.remove('is-sidebar-collapsed');
            if (els.sidebarToggleBtn) els.sidebarToggleBtn.setAttribute('aria-expanded', 'true');
            setTimeout(function () { renderCurrentView(false); }, 260);
        }
    }

    function focusSidebarAnnotation(annId) {
        if (!annId) return;
        ensureSidebarVisible();
        activateSidebarTab('notes');
        if (state.filterMode !== 'all' || state.typeFilter !== 'all' || state.colorFilter !== 'all' || state.filterQuery) {
            state.filterMode = 'all';
            state.typeFilter = 'all';
            state.colorFilter = 'all';
            state.filterQuery = '';
            syncSidebarFilterUi();
            renderAnnotations();
        }
        var card = els.notesList && els.notesList.querySelector('.rr-ann-card[data-id="' + String(annId) + '"]');
        if (card) {
            try { card.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) {}
            card.classList.remove('is-flash');
            void card.offsetWidth;
            card.classList.add('is-flash');
            setTimeout(function () { card.classList.remove('is-flash'); }, 1800);
        } else {
            activateSidebarTab('toc');
        }
    }

    function renderStudySummaryModal() {
        if (!els.studyBody) return;
        var all = allAnnotations();
        var totalPages = Math.max(1, Number(state.numPages || 1));
        var pct = Math.min(100, Math.round((Number(state.page || 1) / totalPages) * 100));
        var babItems = all.filter(function (it) { return it.item_type === 'bab'; });
        var personalNotes = (state.privateItems || []).filter(function (it) { return it.item_type !== 'bab'; });
        var officialGuides = (state.publicItems || []).filter(function (it) { return it.item_type !== 'bab'; });

        var colorMeta = [
            { key: 'amber', label: 'Penting / Stabilo Kuning', bg: '#fef08a', fg: '#854d0e' },
            { key: 'emerald', label: 'Berlaku / Stabilo Hijau', bg: '#a7f3d0', fg: '#065f46' },
            { key: 'rose', label: 'Kritis / Stabilo Merah', bg: '#fecdd3', fg: '#9f1239' },
            { key: 'indigo', label: 'Kajian / Stabilo Ungu', bg: '#ddd6fe', fg: '#5b21b6' },
            { key: 'navy', label: 'Catatan Umum Biru', bg: '#bfdbfe', fg: '#1e40af' }
        ];
        var colorCounts = {};
        all.forEach(function (it) {
            var k = it.color_tag || 'navy';
            colorCounts[k] = (colorCounts[k] || 0) + 1;
        });

        var kpiHtml =
            '<div class="row g-2 mb-3">' +
                '<div class="col-6 col-sm-3"><div class="p-2 rounded-3 border bg-body-tertiary h-100">' +
                    '<div class="small text-muted" style="font-size:11px;">Progres Baca</div>' +
                    '<div class="fw-bold fs-6">' + state.page + ' / ' + totalPages + ' <span class="text-primary small">(' + pct + '%)</span></div>' +
                    '<div class="progress mt-1" style="height:5px;"><div class="progress-bar" style="width:' + pct + '%"></div></div>' +
                '</div></div>' +
                '<div class="col-6 col-sm-3"><div class="p-2 rounded-3 border bg-body-tertiary h-100">' +
                    '<div class="small text-muted" style="font-size:11px;">Durasi Belajar</div>' +
                    '<div class="fw-bold fs-6"><i class="far fa-clock text-primary me-1"></i>' + formatDurationMMSS(state.sessionSeconds) + '</div>' +
                    '<div class="small text-muted" style="font-size:10.5px;">Sesi aktif</div>' +
                '</div></div>' +
                '<div class="col-6 col-sm-3"><div class="p-2 rounded-3 border bg-body-tertiary h-100">' +
                    '<div class="small text-muted" style="font-size:11px;">Panduan &amp; Bab</div>' +
                    '<div class="fw-bold fs-6">' + (officialGuides.length + babItems.length) + ' Item</div>' +
                    '<div class="small text-muted" style="font-size:10.5px;">Kurasi DIREL PBJ</div>' +
                '</div></div>' +
                '<div class="col-6 col-sm-3"><div class="p-2 rounded-3 border bg-body-tertiary h-100">' +
                    '<div class="small text-muted" style="font-size:11px;">Stabilo &amp; Catatan</div>' +
                    '<div class="fw-bold fs-6">' + personalNotes.length + ' Item</div>' +
                    '<div class="small text-muted" style="font-size:10.5px;">Arsip pribadi Anda</div>' +
                '</div></div>' +
            '</div>';

        var colorHtml = '<div class="mb-3"><div class="fw-bold small mb-2"><i class="fas fa-palette text-primary me-1"></i>Distribusi Stabilo &amp; Prioritas</div><div class="d-flex flex-wrap gap-2">';
        colorMeta.forEach(function (cm) {
            var cnt = colorCounts[cm.key] || 0;
            colorHtml += '<button type="button" class="btn btn-sm border rounded-pill fw-semibold px-3 py-1" data-rr-study-color="' + cm.key + '" style="background:' + cm.bg + ';color:' + cm.fg + ';font-size:11.5px;">' +
                escHtml(cm.label) + ' <span class="badge bg-white text-dark ms-1">' + cnt + '</span>' +
            '</button>';
        });
        colorHtml += '</div></div>';

        var babSection = '';
        if (babItems.length) {
            babSection = '<div class="mb-3"><div class="fw-bold small mb-2"><i class="fas fa-sitemap text-primary me-1"></i>Peta Bab &amp; Pasal Tertaut (' + babItems.length + ')</div>';
            babItems.slice().sort(function (a, b) { return Number(a.page_number) - Number(b.page_number); }).forEach(function (b) {
                babSection += '<div class="rr-study-item" data-rr-study-jump="' + Number(b.page_number) + '" data-rr-study-source="' + escHtml(b.source_mode || 'main') + '">' +
                    '<div><div class="fw-bold small">' + escHtml(b.title || 'Bab / Pasal') + '</div>' +
                    (b.note ? '<div class="small text-muted">' + escHtml(b.note) + '</div>' : '') + '</div>' +
                    '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Hal. ' + Number(b.page_number) + '</span>' +
                '</div>';
            });
            babSection += '</div>';
        }

        var notesSection = '<div><div class="fw-bold small mb-2"><i class="fas fa-highlighter text-warning me-1"></i>Daftar Stabilo, Kutipan &amp; Catatan Anda (' + personalNotes.length + ')</div>';
        if (!personalNotes.length) {
            notesSection += '<div class="p-3 rounded-3 border text-center small text-muted">Belum ada stabilo atau catatan pribadi. Blok teks di PDF lalu pilih warna stabilo untuk menandai pasal penting.</div>';
        } else {
            personalNotes.slice().sort(function (a, b) { return Number(a.page_number) - Number(b.page_number); }).forEach(function (n) {
                notesSection += '<div class="rr-study-item" data-rr-study-jump="' + Number(n.page_number) + '" data-rr-study-source="' + escHtml(n.source_mode || 'main') + '">' +
                    '<div class="pe-2"><div class="fw-bold small">' + escHtml(n.title || 'Catatan') + '</div>' +
                    (n.note ? '<div class="small text-muted text-break">' + escHtml(String(n.note).slice(0, 220)) + (String(n.note).length > 220 ? '...' : '') + '</div>' : '') + '</div>' +
                    '<span class="badge bg-secondary-subtle text-secondary-emphasis border flex-shrink-0">Hal. ' + Number(n.page_number) + '</span>' +
                '</div>';
            });
        }
        notesSection += '</div>';

        els.studyBody.innerHTML = kpiHtml + colorHtml + babSection + notesSection;
    }

    function openStudyModal() {
        if (!els.studyModal) return;
        renderStudySummaryModal();
        els.studyModal.classList.remove('d-none');
    }

    function closeStudyModal() {
        if (els.studyModal) els.studyModal.classList.add('d-none');
    }

    function cloneRegCfg(srcCfg) {
        var c = Object.assign({}, srcCfg || {});
        c.pdf_sources = Object.assign({}, (srcCfg && srcCfg.pdf_sources) || {});
        c.download_urls = Object.assign({}, (srcCfg && srcCfg.download_urls) || {});
        c.endpoints = Object.assign({}, (srcCfg && srcCfg.endpoints) || {});
        return c;
    }

    function getTabsStorageKey() {
        return 'bp_rr_tabs_' + (baseCfg.context || 'landing') + '_' + String(baseCfg.user_id || 0);
    }

    function persistTabsToStorage() {
        try {
            if (!window.sessionStorage || !state.tabs || !state.tabs.length) return;
            var slim = state.tabs.slice(0, MAX_REG_TABS).map(function (t) {
                return {
                    config: cloneRegCfg(t.config),
                    page: Number(t.page || 1),
                    numPages: Number(t.numPages || 0),
                    source: t.source || (t.config && t.config.default_source) || 'main',
                    viewMode: t.viewMode || 'single',
                    scaleMode: t.scaleMode || 'fitWidth',
                    scale: Number(t.scale || 1.0),
                    rotation: Number(t.rotation || 0),
                    scrollTop: Number(t.scrollTop || 0),
                    scrollLeft: Number(t.scrollLeft || 0)
                };
            });
            window.sessionStorage.setItem(getTabsStorageKey(), JSON.stringify({
                activeRegId: Number(cfg.regulation_id || 0),
                tabs: slim
            }));
        } catch (e) {}
    }

    function createTabRecord(tabCfg, saved) {
        var cleanCfg = cloneRegCfg(tabCfg);
        var s = saved || {};
        return {
            config: cleanCfg,
            loadedState: false,
            page: Math.max(1, Number(s.page || 1)),
            numPages: Number(s.numPages || 0),
            source: s.source || cleanCfg.default_source || 'main',
            viewMode: s.viewMode || state.viewMode || 'single',
            scaleMode: s.scaleMode || 'fitWidth',
            scale: Number(s.scale || 1.0),
            rotation: Number(s.rotation || 0),
            scrollTop: Number(s.scrollTop || 0),
            scrollLeft: Number(s.scrollLeft || 0),
            hasRestoredPrefs: !!(s.page || s.source),
            activeTab: 'notes',
            filterMode: 'all',
            typeFilter: 'all',
            colorFilter: 'all',
            sortMode: 'page',
            filterQuery: '',
            tocFilter: '',
            searchQuery: '',
            searchMatches: [],
            searchIdx: -1,
            pageHistory: [],
            canManagePublic: !!baseCfg.can_manage_public,
            isBookmarked: !!cleanCfg.is_bookmarked,
            publicItems: [],
            privateItems: [],
            tocItems: [],
            pdfTextCache: {},
            pdfDoc: null,
            pdfUrlLoaded: ''
        };
    }

    function syncCurrentStateIntoActiveTab() {
        var t = state.tabs[state.activeTabIdx];
        if (!t) return;
        t.config = cloneRegCfg(cfg);
        t.page = Number(state.page || 1);
        t.numPages = Number(state.numPages || 0);
        t.source = state.source || 'main';
        t.viewMode = state.viewMode || 'single';
        t.scaleMode = state.scaleMode || 'fitWidth';
        t.scale = Number(state.scale || 1.0);
        t.rotation = Number(state.rotation || 0);
        t.scrollTop = els.viewport ? Number(els.viewport.scrollTop || 0) : 0;
        t.scrollLeft = els.viewport ? Number(els.viewport.scrollLeft || 0) : 0;
        t.activeTab = state.activeTab || 'notes';
        t.filterMode = state.filterMode || 'all';
        t.typeFilter = state.typeFilter || 'all';
        t.colorFilter = state.colorFilter || 'all';
        t.sortMode = state.sortMode || 'page';
        t.filterQuery = state.filterQuery || '';
        t.tocFilter = state.tocFilter || '';
        t.searchQuery = state.searchQuery || '';
        t.searchMatches = (state.searchMatches || []).slice();
        t.searchIdx = Number(state.searchIdx != null ? state.searchIdx : -1);
        t.pageHistory = (state.pageHistory || []).slice();
        t.canManagePublic = !!state.canManagePublic;
        t.isBookmarked = !!state.isBookmarked;
        t.publicItems = state.publicItems || [];
        t.privateItems = state.privateItems || [];
        t.tocItems = state.tocItems || [];
        t.pdfTextCache = state.pdfTextCache || {};
        t.pdfDoc = state.pdfDoc || null;
        t.pdfUrlLoaded = state.pdfUrlLoaded || '';
    }

    function syncSidebarFilterUi() {
        if (els.noteFilterInput) els.noteFilterInput.value = state.filterQuery || '';
        if (els.tocFilterInput) els.tocFilterInput.value = state.tocFilter || '';
        document.querySelectorAll('[data-rr-filter]').forEach(function (x) {
            var act = (state.filterMode || 'all') === 'current';
            x.classList.toggle('btn-primary', act);
            x.classList.toggle('btn-light', !act);
            x.setAttribute('aria-pressed', act ? 'true' : 'false');
        });
        document.querySelectorAll('[data-rr-typefilter]').forEach(function (c) {
            c.classList.toggle('is-active', (c.getAttribute('data-rr-typefilter') || 'all') === (state.typeFilter || 'all'));
        });
        document.querySelectorAll('[data-rr-colorfilter]').forEach(function (c) {
            c.classList.toggle('is-active', (c.getAttribute('data-rr-colorfilter') || 'all') === (state.colorFilter || 'all'));
        });
        syncFilterDrawerVisibility();
        if (els.sideSortBtn) {
            els.sideSortBtn.title = state.sortMode === 'page' ? 'Urutkan: Halaman' : 'Urutkan: Terbaru';
            els.sideSortBtn.innerHTML = state.sortMode === 'page' ? '<i class="fas fa-sort-numeric-down"></i>' : '<i class="fas fa-clock"></i>';
        }
        if (els.searchInput) els.searchInput.value = state.searchQuery || '';
        if (els.searchCount) {
            if (state.searchMatches && state.searchMatches.length > 0 && state.searchIdx >= 0) {
                var totalOcc = state.searchMatches.reduce(function (acc, m) { return acc + m.count; }, 0);
                els.searchCount.textContent = (state.searchIdx + 1) + '/' + state.searchMatches.length + ' (' + totalOcc + 'x)';
            } else {
                els.searchCount.textContent = '';
            }
        }
    }

    function applyTabConfigToRuntime(tabCfg) {
        var c = cloneRegCfg(tabCfg);
        cfg.regulation_id = c.regulation_id;
        cfg.slug = c.slug;
        cfg.doc_number = c.doc_number;
        cfg.title = c.title;
        cfg.category = c.category;
        cfg.status_label = c.status_label;
        cfg.default_source = c.default_source || 'main';
        cfg.pdf_sources = c.pdf_sources || {};
        cfg.download_urls = c.download_urls || {};
        cfg.endpoints = c.endpoints || {};
        cfg.is_bookmarked = !!c.is_bookmarked;

        if (els.docNumEl) els.docNumEl.textContent = cfg.doc_number || 'Dokumen Regulasi';
        if (els.docCatEl) els.docCatEl.textContent = cfg.category || 'DIREL PBJ';
        if (els.studyDocNumEl) els.studyDocNumEl.textContent = cfg.doc_number || 'Regulasi';
        rootEl.setAttribute('aria-label', 'Ruang Baca Interaktif ' + (cfg.doc_number || ''));

        var hasMain = !!(cfg.pdf_sources && cfg.pdf_sources.main);
        var hasCons = !!(cfg.pdf_sources && cfg.pdf_sources.consolidated);
        if (els.sourceSegGroup) {
            els.sourceSegGroup.classList.toggle('d-lg-inline-flex', hasMain && hasCons);
        }
        if (els.compSource) {
            var optHtml = '';
            if (hasMain) optHtml += '<option value="main">Naskah Resmi</option>';
            if (hasCons) optHtml += '<option value="consolidated">Salinan Konsolidasi</option>';
            els.compSource.innerHTML = optHtml;
        }
    }

    function renderSheetTabs() {
        var count = (state.tabs || []).length;
        if (els.sheetQuota) els.sheetQuota.textContent = count + '/' + MAX_REG_TABS;
        if (els.pickerCountBadge) els.pickerCountBadge.textContent = count + '/' + MAX_REG_TABS + ' Tab';
        if (els.swapLastTabBtn) {
            var canSwap = count >= 2;
            els.swapLastTabBtn.classList.toggle('d-none', !canSwap);
            if (canSwap) {
                var swapIdx = (state.lastActiveTabIdx >= 0 && state.lastActiveTabIdx < count && state.lastActiveTabIdx !== state.activeTabIdx)
                    ? state.lastActiveTabIdx
                    : ((state.activeTabIdx + 1) % count);
                var swapDoc = (state.tabs[swapIdx] && state.tabs[swapIdx].config && state.tabs[swapIdx].config.doc_number) || 'Tab Lain';
                els.swapLastTabBtn.title = 'Tukar cepat ke ' + swapDoc;
            }
        }
        if (els.addRegTabBtn) {
            var atLimit = count >= MAX_REG_TABS;
            els.addRegTabBtn.classList.toggle('is-limit', atLimit);
            els.addRegTabBtn.title = atLimit
                ? ('Batas maksimal ' + MAX_REG_TABS + ' regulasi tercapai. Tutup salah satu tab terlebih dahulu.')
                : 'Tambah regulasi ke ruang baca (Maks. 10 regulasi)';
        }
        if (!els.sheetTabs) return;
        var html = (state.tabs || []).map(function (t, i) {
            var isAct = i === state.activeTabIdx;
            var docNum = (t.config && t.config.doc_number) || ('Regulasi #' + (i + 1));
            var docTitle = (t.config && t.config.title) || docNum;
            var pg = Number(t.page || 1);
            var closeHtml = count > 1
                ? '<span role="button" tabindex="-1" class="rr-sheet-tab__close" data-rr-close-tab="' + i + '" title="Tutup tab ' + escHtml(docNum) + '" aria-label="Tutup tab ' + escHtml(docNum) + '"><i class="fas fa-times"></i></span>'
                : '';
            return '<button type="button" role="tab" aria-selected="' + (isAct ? 'true' : 'false') + '" class="rr-sheet-tab' + (isAct ? ' is-active' : '') + '" data-rr-switch-tab="' + i + '" title="' + escHtml(docNum + ' — ' + docTitle + ' (Hal. ' + pg + ')') + '">' +
                '<i class="far fa-file-pdf text-danger" style="font-size:11px;flex-shrink:0;"></i>' +
                '<span class="rr-sheet-tab__title">' + escHtml(docNum) + '</span>' +
                '<span class="rr-sheet-tab__pg">Hal. ' + pg + '</span>' +
                closeHtml +
            '</button>';
        }).join('');
        els.sheetTabs.innerHTML = html;
        var actBtn = els.sheetTabs.querySelector('.rr-sheet-tab.is-active');
        if (actBtn) {
            try { actBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' }); } catch (e) {}
        }
    }

    function activateRegulationTab(idx, preferredSource, preferredPage, forceRemoteFetch) {
        if (!state.tabs || idx < 0 || idx >= state.tabs.length) return;
        if (state.activeTabIdx >= 0 && state.activeTabIdx !== idx) {
            state.lastActiveTabIdx = state.activeTabIdx;
            syncCurrentStateIntoActiveTab();
        }

        clearTimeout(state.progressTimer);
        clearTimeout(state.prefetchTimer);
        clearTimeout(state.searchDebounce);
        closeComposer();
        closeStudyModal();
        hideSelectionQuoteBar();
        detachActivePdfView();

        state.activeTabIdx = idx;
        var tab = state.tabs[idx];
        applyTabConfigToRuntime(tab.config);

        var tabReqGen = ++state.loadGen;

        if (!forceRemoteFetch && tab.loadedState && tab.pdfDoc) {
            state.page = Number(tab.page || 1);
            state.numPages = Number(tab.numPages || (tab.pdfDoc && tab.pdfDoc.numPages) || 1);
            state.source = tab.source || cfg.default_source || 'main';
            state.viewMode = tab.viewMode || state.viewMode || 'single';
            state.scaleMode = tab.scaleMode || 'fitWidth';
            state.scale = Number(tab.scale || 1.0);
            state.rotation = Number(tab.rotation || 0);
            state.activeTab = tab.activeTab || 'notes';
            state.filterMode = tab.filterMode || 'all';
            state.typeFilter = tab.typeFilter || 'all';
            state.colorFilter = tab.colorFilter || 'all';
            state.sortMode = tab.sortMode || 'page';
            state.filterQuery = tab.filterQuery || '';
            state.tocFilter = tab.tocFilter || '';
            state.searchQuery = tab.searchQuery || '';
            state.searchMatches = (tab.searchMatches || []).slice();
            state.searchIdx = Number(tab.searchIdx != null ? tab.searchIdx : -1);
            state.pageHistory = (tab.pageHistory || []).slice();
            state.canManagePublic = !!tab.canManagePublic;
            state.isBookmarked = !!tab.isBookmarked;
            state.publicItems = tab.publicItems || [];
            state.privateItems = tab.privateItems || [];
            state.tocItems = tab.tocItems || [];
            state.pdfTextCache = tab.pdfTextCache || {};
            state.pdfDoc = tab.pdfDoc;
            state.pdfUrlLoaded = tab.pdfUrlLoaded || '';

            document.querySelectorAll('[data-rr-source]').forEach(function (btn) {
                var isAct = btn.getAttribute('data-rr-source') === state.source;
                btn.classList.toggle('is-active', isAct);
                btn.setAttribute('aria-pressed', isAct ? 'true' : 'false');
            });
            var dlUrl = (cfg.download_urls && cfg.download_urls[state.source]) || '#';
            if (els.topDownloadBtn) els.topDownloadBtn.href = dlUrl;
            if (els.fallbackDlBtn) els.fallbackDlBtn.href = dlUrl;

            if (els.compScopeWrap) els.compScopeWrap.classList.toggle('d-none', !state.canManagePublic);
            if (els.tocAddBtn) els.tocAddBtn.classList.toggle('d-none', !state.canManagePublic);
            renderDocBookmarkBtn();
            applyViewMode(state.viewMode, true);
            syncSidebarFilterUi();
            activateSidebarTab(state.activeTab);
            updateHistoryButton();
            hideLoader();
            renderSheetTabs();
            updatePageIndicators();
            buildThumbnails();
            renderCurrentView(false, { top: tab.scrollTop || 0, left: tab.scrollLeft || 0 });
            persistTabsToStorage();
            return;
        }

        // First activation or reload of this tab: reset workspace view state & fetch annotations/progress
        state.source = tab.source || cfg.default_source || 'main';
        state.page = Number(tab.page || 1);
        state.numPages = 0;
        state.scaleMode = tab.scaleMode || 'fitWidth';
        state.scale = Number(tab.scale || 1.0);
        state.rotation = Number(tab.rotation || 0);
        state.activeTab = tab.activeTab || 'notes';
        state.filterMode = tab.filterMode || 'all';
        state.typeFilter = tab.typeFilter || 'all';
        state.colorFilter = tab.colorFilter || 'all';
        state.sortMode = tab.sortMode || 'page';
        state.filterQuery = tab.filterQuery || '';
        state.tocFilter = tab.tocFilter || '';
        state.searchQuery = '';
        state.searchMatches = [];
        state.searchIdx = -1;
        state.pageHistory = [];
        state.publicItems = [];
        state.privateItems = [];
        state.tocItems = [];
        state.pdfTextCache = {};
        updateHistoryButton();
        syncSidebarFilterUi();
        activateSidebarTab(state.activeTab);
        renderAnnotations();
        renderToc();
        renderSheetTabs();
        showLoaderSpinner();

        fetch(cfg.endpoints.state, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(parseSafeJsonResponse)
            .then(function (resp) {
                if (!state.opened || state.activeTabIdx !== idx || tabReqGen !== state.loadGen) return;
                var d = resp.data || {};
                state.canManagePublic = !!d.can_manage_public;
                state.isBookmarked = !!d.is_bookmarked;
                state.publicItems = d.public_items || [];
                state.privateItems = d.private_items || [];
                tab.canManagePublic = state.canManagePublic;
                tab.isBookmarked = state.isBookmarked;
                tab.publicItems = state.publicItems;
                tab.privateItems = state.privateItems;
                tab.loadedState = true;

                if (els.compScopeWrap) els.compScopeWrap.classList.toggle('d-none', !state.canManagePublic);
                if (els.tocAddBtn) els.tocAddBtn.classList.toggle('d-none', !state.canManagePublic);
                renderDocBookmarkBtn();

                var p = d.progress || {};
                applyTheme(p.theme || state.theme || 'paper', true);
                applyViewMode(tab.hasRestoredPrefs ? tab.viewMode : (p.view_mode || state.viewMode || 'single'), true);

                var fallbackSrc = tab.hasRestoredPrefs ? tab.source : (p.last_source || cfg.default_source || 'main');
                var initSrc = preferredSource || fallbackSrc;
                if (!cfg.pdf_sources || !cfg.pdf_sources[initSrc]) initSrc = cfg.default_source || 'main';
                var initPg = Number(preferredPage || (tab.hasRestoredPrefs ? tab.page : p.last_page) || 1);

                loadPdfSource(initSrc, initPg, false, true);
                renderAnnotations();
                renderSheetTabs();
                persistTabsToStorage();
                if (!preferredPage && !tab.hasRestoredPrefs && p.last_page && Number(p.last_page) > 1) {
                    notify('Melanjutkan ' + (cfg.doc_number || 'regulasi') + ' di Halaman ' + p.last_page + '.', 'info');
                }
            })
            .catch(function (err) {
                if (!state.opened || state.activeTabIdx !== idx || tabReqGen !== state.loadGen) return;
                showLoaderError(err.message || 'Gagal membuka Mode Interaktif.');
                notify(err.message || 'Gagal membuka Mode Interaktif.', 'error');
            });
    }

    function addOrFocusRegulationTab(itemCfg) {
        if (!itemCfg || !itemCfg.regulation_id) return false;
        var rid = Number(itemCfg.regulation_id);
        var existingIdx = -1;
        for (var i = 0; i < state.tabs.length; i++) {
            if (Number(state.tabs[i].config.regulation_id) === rid) {
                existingIdx = i;
                break;
            }
        }
        if (existingIdx !== -1) {
            closePickerModal();
            if (existingIdx !== state.activeTabIdx) {
                activateRegulationTab(existingIdx);
                notify('Beralih ke tab ' + (itemCfg.doc_number || 'Regulasi') + '.', 'info');
            } else {
                notify((itemCfg.doc_number || 'Regulasi') + ' sudah aktif di tab ini.', 'info');
            }
            return true;
        }
        if (state.tabs.length >= MAX_REG_TABS) {
            notify('Maksimal ' + MAX_REG_TABS + ' regulasi dapat dibuka bersamaan. Tutup salah satu tab terlebih dahulu.', 'error');
            return false;
        }
        var initSaved = itemCfg.last_page > 0 ? {
            page: Number(itemCfg.last_page),
            source: (itemCfg.last_source && itemCfg.pdf_sources && itemCfg.pdf_sources[itemCfg.last_source])
                ? itemCfg.last_source
                : (itemCfg.default_source || 'main')
        } : null;
        var newTab = createTabRecord(itemCfg, initSaved);
        state.tabs.push(newTab);
        closePickerModal();
        activateRegulationTab(state.tabs.length - 1, initSaved ? initSaved.source : null, initSaved ? initSaved.page : 1, true);
        notify('Membuka ' + (itemCfg.doc_number || 'Regulasi') + ' di tab baru.', 'success');
        return true;
    }

    function closeRegulationTab(idx) {
        if (!state.tabs || state.tabs.length <= 1) {
            notify('Minimal 1 regulasi harus tetap terbuka.', 'info');
            return;
        }
        if (idx < 0 || idx >= state.tabs.length) return;
        var removed = state.tabs[idx];
        var isRemovingActive = idx === state.activeTabIdx;
        if (isRemovingActive) {
            clearTimeout(state.progressTimer);
            clearTimeout(state.prefetchTimer);
            clearTimeout(state.searchDebounce);
            destroyCurrentPdf();
        } else if (removed && removed.pdfDoc && typeof removed.pdfDoc.destroy === 'function') {
            try { removed.pdfDoc.destroy(); } catch (e) {}
            removed.pdfDoc = null;
        }
        state.tabs.splice(idx, 1);
        if (isRemovingActive) {
            var nextIdx = Math.min(idx, state.tabs.length - 1);
            state.activeTabIdx = -1;
            activateRegulationTab(nextIdx);
        } else {
            if (idx < state.activeTabIdx) {
                state.activeTabIdx--;
            }
            renderSheetTabs();
            persistTabsToStorage();
        }
    }

    function initTabsSession(preferredSource, preferredPage, querySrc, queryPage) {
        var restored = [];
        try {
            if (window.sessionStorage) {
                var raw = window.sessionStorage.getItem(getTabsStorageKey());
                if (raw) {
                    var parsed = JSON.parse(raw);
                    if (parsed && Array.isArray(parsed.tabs)) {
                        restored = parsed.tabs.slice(0, MAX_REG_TABS);
                    }
                }
            }
        } catch (e) {
            restored = [];
        }

        state.tabs = restored.map(function (entry) {
            return createTabRecord(entry.config || {}, entry);
        }).filter(function (t) {
            return t && t.config && Number(t.config.regulation_id) > 0 && t.config.pdf_sources && Object.keys(t.config.pdf_sources).length > 0;
        });

        var baseRid = Number(baseCfg.regulation_id || 0);
        var baseIdx = -1;
        for (var i = 0; i < state.tabs.length; i++) {
            if (Number(state.tabs[i].config.regulation_id) === baseRid) {
                baseIdx = i;
                state.tabs[i].config = cloneRegCfg(baseCfg);
                if (preferredSource || querySrc || preferredPage || queryPage) {
                    state.tabs[i].hasRestoredPrefs = false;
                }
                break;
            }
        }
        if (baseIdx === -1) {
            if (state.tabs.length >= MAX_REG_TABS) {
                state.tabs.shift();
            }
            state.tabs.push(createTabRecord(baseCfg, null));
            baseIdx = state.tabs.length - 1;
        }
        state.activeTabIdx = -1;
        activateRegulationTab(baseIdx, preferredSource || querySrc, Number(preferredPage || queryPage || 0), true);
    }

    function renderPickerList() {
        if (!els.pickerList) return;
        if (state.pickerLoading) {
            els.pickerList.innerHTML = '<div class="text-center py-4 small text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Memuat daftar regulasi DIREL PBJ...</div>';
            return;
        }
        var q = (state.pickerFilter || '').trim().toLowerCase();
        var openMap = {};
        (state.tabs || []).forEach(function (t, i) {
            if (t && t.config && t.config.regulation_id) {
                openMap[Number(t.config.regulation_id)] = { idx: i + 1, page: Number(t.page || 1) };
            }
        });

        var filtered = (state.pickerCatalog || []).filter(function (item) {
            if (!q) return true;
            var hay = ((item.doc_number || '') + ' ' + (item.title || '') + ' ' + (item.category || '') + ' ' + (item.year || '')).toLowerCase();
            return hay.indexOf(q) !== -1;
        });

        if (els.pickerStatusText) {
            els.pickerStatusText.textContent = filtered.length + ' regulasi ber-PDF tersedia' + (q ? ' untuk "' + q + '"' : '') + '. Klik salah satu untuk membuka tab baru.';
        }

        if (!filtered.length) {
            els.pickerList.innerHTML = '<div class="text-center py-4 small text-muted"><i class="fas fa-search fa-2x mb-2 opacity-25 d-block"></i>Tidak ditemukan regulasi yang sesuai kata kunci tersebut.</div>';
            return;
        }

        els.pickerList.innerHTML = filtered.map(function (item) {
            var rid = Number(item.regulation_id);
            var openInfo = openMap[rid];
            var rightBadge = openInfo
                ? '<span class="badge bg-primary text-white flex-shrink-0"><i class="fas fa-check-circle me-1"></i>Tab #' + openInfo.idx + ' · Hal. ' + openInfo.page + '</span>'
                : (Number(item.last_page) > 0
                    ? '<span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0">Terakhir Hal. ' + Number(item.last_page) + '</span>'
                    : '<span class="badge bg-light text-primary border flex-shrink-0"><i class="fas fa-plus me-1"></i>Buka Tab</span>');
            return '<button type="button" class="rr-picker-item' + (openInfo ? ' is-opened' : '') + '" data-rr-pick-id="' + rid + '">' +
                '<div class="pe-2" style="min-width:0;">' +
                    '<div class="d-flex flex-wrap align-items-center gap-1 mb-1">' +
                        '<span class="fw-bold small text-primary">' + escHtml(item.doc_number) + '</span>' +
                        '<span class="badge bg-secondary-subtle text-secondary-emphasis" style="font-size:10px;">' + escHtml(item.category || 'DIREL PBJ') + '</span>' +
                        '<span class="badge bg-info-subtle text-info-emphasis" style="font-size:10px;">' + escHtml(item.status_label || 'Berlaku') + '</span>' +
                    '</div>' +
                    '<div class="small text-body" style="line-height:1.35;">' + escHtml(item.title || '-') + '</div>' +
                '</div>' +
                rightBadge +
            '</button>';
        }).join('');
    }

    function loadPickerCatalog(remoteKeyword) {
        var endpoint = (cfg.endpoints && cfg.endpoints.catalog) || (baseCfg.endpoints && baseCfg.endpoints.catalog);
        if (!endpoint) return;
        state.pickerLoading = true;
        renderPickerList();
        var reqUrl = endpoint + (remoteKeyword ? ('?q=' + encodeURIComponent(remoteKeyword)) : '');
        fetch(reqUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(parseSafeJsonResponse)
            .then(function (resp) {
                state.pickerLoading = false;
                state.pickerLoaded = true;
                var incoming = (resp && resp.items) || [];
                if (!remoteKeyword) {
                    state.pickerCatalog = incoming;
                } else if (incoming.length) {
                    var seen = {};
                    state.pickerCatalog.forEach(function (it) { seen[Number(it.regulation_id)] = true; });
                    incoming.forEach(function (it) {
                        if (!seen[Number(it.regulation_id)]) state.pickerCatalog.push(it);
                    });
                }
                renderPickerList();
            })
            .catch(function (err) {
                state.pickerLoading = false;
                if (els.pickerList) {
                    els.pickerList.innerHTML = '<div class="alert alert-danger small mb-0">' + escHtml(err.message || 'Gagal memuat daftar regulasi.') + '</div>';
                }
            });
    }

    function openPickerModal() {
        if (!els.pickerModal) return;
        if ((state.tabs || []).length >= MAX_REG_TABS) {
            notify('Maksimal ' + MAX_REG_TABS + ' regulasi dapat dibuka bersamaan. Tutup salah satu tab di bawah terlebih dahulu.', 'error');
            return;
        }
        state.pickerFilter = '';
        if (els.pickerSearchInput) els.pickerSearchInput.value = '';
        if (els.pickerCountBadge) els.pickerCountBadge.textContent = (state.tabs || []).length + '/' + MAX_REG_TABS + ' Tab';
        els.pickerModal.classList.remove('d-none');
        if (!state.pickerLoaded) {
            loadPickerCatalog('');
        } else {
            renderPickerList();
        }
        if (els.pickerSearchInput) {
            setTimeout(function () {
                try { els.pickerSearchInput.focus(); } catch (e) {}
            }, 60);
        }
    }

    function closePickerModal() {
        if (els.pickerModal) els.pickerModal.classList.add('d-none');
    }

    function portalOverlayToBody() {
        if (!document.body) return;
        if (rootEl && rootEl.parentElement !== document.body) {
            document.body.appendChild(rootEl);
        }
        var loginModal = document.getElementById('regInteractiveLoginModal');
        if (loginModal && loginModal.parentElement !== document.body) {
            document.body.appendChild(loginModal);
        }
    }

    function lockBackgroundAccessibility(hide) {
        if (hide) {
            state.hiddenBackgroundEls = [];
            Array.prototype.slice.call(document.body.children).forEach(function (el) {
                if (el === rootEl || el.contains(rootEl) || el.id === 'regInteractiveLoginModal' || el.nodeType !== 1 || el.tagName === 'SCRIPT' || el.tagName === 'STYLE') return;
                if ('inert' in el && !el.inert) {
                    el.inert = true;
                    state.hiddenBackgroundEls.push({ el: el, mode: 'inert' });
                } else if (el.getAttribute('aria-hidden') !== 'true') {
                    el.setAttribute('aria-hidden', 'true');
                    state.hiddenBackgroundEls.push({ el: el, mode: 'aria' });
                }
            });
        } else {
            (state.hiddenBackgroundEls || []).forEach(function (rec) {
                if (rec.mode === 'inert') rec.el.inert = false;
                else rec.el.removeAttribute('aria-hidden');
            });
            state.hiddenBackgroundEls = [];
        }
    }

    portalOverlayToBody();

    window.openInteractiveRegReader = function (preferredSource, preferredPage) {
        if (!cfg.is_logged_in) {
            portalOverlayToBody();
            var lm = qs('regInteractiveLoginModal');
            if (lm && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(lm).show();
            } else if (cfg.endpoints && cfg.endpoints.login_gate) {
                window.location.href = cfg.endpoints.login_gate;
            }
            return;
        }

        portalOverlayToBody();
        state.lastFocusedTrigger = document.activeElement;
        state.opened = true;
        state.pageHistory = [];
        updateHistoryButton();
        document.documentElement.classList.add('rr-reader-open');
        document.body.classList.add('rr-reader-open');
        rootEl.classList.add('is-open');
        rootEl.setAttribute('aria-hidden', 'false');
        lockBackgroundAccessibility(true);
        startSessionTimer();
        showLoaderSpinner();

        try { rootEl.focus({ preventScroll: true }); } catch (e) {}

        var querySrc = '';
        var queryPage = 0;
        try {
            var u = new URL(window.location.href);
            querySrc = u.searchParams.get('sumber') || '';
            queryPage = Number(u.searchParams.get('hal') || 0);
        } catch (e) {}

        initTabsSession(preferredSource, preferredPage, querySrc, queryPage);
    };

    window.closeInteractiveRegReader = function () {
        if (state.opened && state.activeTabIdx >= 0) {
            syncCurrentStateIntoActiveTab();
            persistTabsToStorage();
        }
        state.opened = false;
        clearTimeout(state.progressTimer);
        clearTimeout(state.prefetchTimer);
        clearTimeout(state.searchDebounce);
        clearTimeout(state.pickerDebounce);
        clearTimeout(window.__rrResizeTimer);
        clearInterval(state.sessionTimer);
        destroyAllTabPdfs();
        hideSelectionQuoteBar();
        closeStudyModal();
        closePickerModal();
        clearPinnedReference();
        toggleReadingRuler(false);
        state.pageHistory = [];
        updateHistoryButton();
        if (els.shortcutCard) els.shortcutCard.classList.add('d-none');
        rootEl.classList.remove('is-open', 'is-mob-sidebar-open', 'is-zen');
        rootEl.setAttribute('aria-hidden', 'true');
        document.documentElement.classList.remove('rr-reader-open');
        document.body.classList.remove('rr-reader-open');
        lockBackgroundAccessibility(false);

        if (document.fullscreenElement && document.exitFullscreen) {
            document.exitFullscreen().catch(function () {});
        }
        try {
            var u = new URL(window.location.href);
            if (u.searchParams.get('mode') === 'interaktif') {
                u.searchParams.delete('mode');
                u.searchParams.delete('hal');
                u.searchParams.delete('sumber');
                window.history.replaceState(null, '', u.toString());
            }
        } catch (e) {}

        if (state.lastFocusedTrigger && typeof state.lastFocusedTrigger.focus === 'function') {
            try { state.lastFocusedTrigger.focus(); } catch (e) {}
        }
        state.lastFocusedTrigger = null;
    };

    els.retryPdfBtn && els.retryPdfBtn.addEventListener('click', function () {
        loadPdfSource(state.source, state.page, false, true);
    });

    // Delegated & button listeners
    rootEl.addEventListener('click', function (e) {
        var closeTabBtn = e.target.closest('[data-rr-close-tab]');
        if (closeTabBtn) {
            e.preventDefault();
            e.stopPropagation();
            closeRegulationTab(Number(closeTabBtn.getAttribute('data-rr-close-tab')));
            return;
        }

        var switchTabBtn = e.target.closest('[data-rr-switch-tab]');
        if (switchTabBtn) {
            var tabIdx = Number(switchTabBtn.getAttribute('data-rr-switch-tab'));
            if (tabIdx !== state.activeTabIdx) {
                activateRegulationTab(tabIdx);
            }
            return;
        }

        var pickBtn = e.target.closest('[data-rr-pick-id]');
        if (pickBtn) {
            var pickedId = Number(pickBtn.getAttribute('data-rr-pick-id') || 0);
            var matched = null;
            for (var pk = 0; pk < (state.pickerCatalog || []).length; pk++) {
                if (Number(state.pickerCatalog[pk].regulation_id) === pickedId) {
                    matched = state.pickerCatalog[pk];
                    break;
                }
            }
            if (matched) addOrFocusRegulationTab(matched);
            return;
        }

        var crossBtn = e.target.closest('[data-rr-crossref]');
        if (crossBtn) {
            var cPg = Number(crossBtn.getAttribute('data-rr-crossref-page') || 0);
            var cLbl = crossBtn.getAttribute('data-rr-crossref') || '';
            if (cPg > 0) {
                goToPage(cPg, null, true);
                notify('Melompat ke rujukan ' + cLbl + ' (Hal. ' + cPg + '). Klik Kembali untuk pulang.', 'info');
            } else if (cLbl && els.searchInput) {
                els.searchInput.value = cLbl;
                runPdfSearch();
            }
            return;
        }

        var studyJump = e.target.closest('[data-rr-study-jump]');
        if (studyJump) {
            var jpg = Number(studyJump.getAttribute('data-rr-study-jump') || 1);
            var jsrc = studyJump.getAttribute('data-rr-study-source') || 'main';
            closeStudyModal();
            goToPage(jpg, jsrc, true);
            return;
        }

        var studyCol = e.target.closest('[data-rr-study-color]');
        if (studyCol) {
            var scol = studyCol.getAttribute('data-rr-study-color') || 'all';
            closeStudyModal();
            ensureSidebarVisible();
            activateSidebarTab('notes');
            state.filterMode = 'all';
            state.colorFilter = scol;
            syncSidebarFilterUi();
            renderAnnotations();
            return;
        }

        var hlBox = e.target.closest('.rr-hl-rect[data-ann-id]');
        if (hlBox) {
            var selNow = window.getSelection && String(window.getSelection().toString() || '').trim();
            if (!selNow) {
                focusSidebarAnnotation(hlBox.getAttribute('data-ann-id'));
                return;
            }
        }

        var btn = e.target.closest('[data-rr-action]');
        if (btn) {
            var act = btn.getAttribute('data-rr-action');
            if (act === 'close') window.closeInteractiveRegReader();
            else if (act === 'toggle-sidebar') {
                if (window.innerWidth < 992) {
                    var mobOpen = rootEl.classList.toggle('is-mob-sidebar-open');
                    if (els.sidebarToggleBtn) els.sidebarToggleBtn.setAttribute('aria-expanded', mobOpen ? 'true' : 'false');
                } else {
                    state.sidebarCollapsed = !state.sidebarCollapsed;
                    rootEl.classList.toggle('is-sidebar-collapsed', state.sidebarCollapsed);
                    if (els.sidebarToggleBtn) els.sidebarToggleBtn.setAttribute('aria-expanded', state.sidebarCollapsed ? 'false' : 'true');
                    setTimeout(function () { renderCurrentView(false); }, 260);
                }
            } else if (act === 'mob-sidebar') {
                var openMob = rootEl.classList.toggle('is-mob-sidebar-open');
                if (els.sidebarToggleBtn) els.sidebarToggleBtn.setAttribute('aria-expanded', openMob ? 'true' : 'false');
            } else if (act === 'open-reg-picker') {
                openPickerModal();
            } else if (act === 'swap-last-tab') {
                swapLastRegulationTab();
            } else if (act === 'toggle-ruler') {
                toggleReadingRuler();
                notify(state.rulerActive ? 'Garis Pandu Baca diaktifkan (R).' : 'Garis Pandu Baca dimatikan.', 'info');
            } else if (act === 'toggle-filter-drawer') {
                state.filterDrawerOpen = !state.filterDrawerOpen;
                syncFilterDrawerVisibility();
            } else if (act === 'study-summary') {
                openStudyModal();
            } else if (act === 'history-back') {
                goBackHistory();
            } else if (act === 'toggle-zen') {
                state.zen = !state.zen;
                rootEl.classList.toggle('is-zen', state.zen);
                if (els.zenToggleBtn) els.zenToggleBtn.setAttribute('aria-pressed', state.zen ? 'true' : 'false');
                setTimeout(function () { renderCurrentView(false); }, 260);
            } else if (act === 'fullscreen') {
                if (!document.fullscreenElement && rootEl.requestFullscreen) {
                    rootEl.requestFullscreen().then(function () {
                        if (els.fullscreenBtn) els.fullscreenBtn.setAttribute('aria-pressed', 'true');
                    }).catch(function () {});
                } else if (document.fullscreenElement && document.exitFullscreen) {
                    document.exitFullscreen().then(function () {
                        if (els.fullscreenBtn) els.fullscreenBtn.setAttribute('aria-pressed', 'false');
                    }).catch(function () {});
                }
            } else if (act === 'first') goToPage(1);
            else if (act === 'last') goToPage(state.numPages || 1);
            else if (act === 'prev') {
                var backStep = isSpreadResponsive() ? (state.page <= 2 ? 1 : 2) : 1;
                goToPage(state.page - backStep);
            } else if (act === 'next') {
                var fwdStep = isSpreadResponsive() ? (state.page === 1 ? 1 : 2) : 1;
                goToPage(state.page + fwdStep);
            } else if (act === 'zoom-in') { state.scaleMode = 'custom'; state.scale = Math.min(2.5, state.scale + 0.15); renderCurrentView(false); }
            else if (act === 'zoom-out') { state.scaleMode = 'custom'; state.scale = Math.max(0.45, state.scale - 0.15); renderCurrentView(false); }
            else if (act === 'zoom-cycle') {
                var presets = [1.0, 1.25, 1.5, 0.75];
                var curScale = Number(state.scale || 1.0);
                var nextScale = presets[0];
                for (var pi = 0; pi < presets.length; pi++) {
                    if (Math.abs(curScale - presets[pi]) < 0.08) {
                        nextScale = presets[(pi + 1) % presets.length];
                        break;
                    }
                }
                state.scaleMode = 'custom';
                state.scale = nextScale;
                renderCurrentView(false);
            }
            else if (act === 'fit-width') { state.scaleMode = 'fitWidth'; renderCurrentView(false); }
            else if (act === 'fit-page') { state.scaleMode = 'fitPage'; renderCurrentView(false); }
            else if (act === 'rotate') { state.rotation = (state.rotation + 90) % 360; renderCurrentView(false); }
            else if (act === 'search-go') runPdfSearch();
            else if (act === 'search-prev') stepSearch(-1);
            else if (act === 'search-next') stepSearch(1);
            else if (act === 'mob-quick-pin') els.quickBookmarkBtn && els.quickBookmarkBtn.click();
            else if (act === 'toc-add') {
                openComposer(null, { page_number: state.page, item_type: 'bab', scope: 'public' });
            }
            else if (act === 'copy-notes') {
                copyTextWithFallback(buildMarkdownNotebook(), 'Seluruh buku catatan disalin ke papan klip!');
            }
            else if (act === 'export-notes') exportNotesMarkdown();
            else if (act === 'shortcuts') {
                if (els.shortcutCard) els.shortcutCard.classList.toggle('d-none');
            }
            else if (act === 'copy-page-link') {
                try {
                    var targetBase = window.location.href;
                    if (Number(cfg.regulation_id || 0) !== Number(baseCfg.regulation_id || 0)) {
                        if (baseCfg.context === 'admin') {
                            targetBase = window.location.href.replace(/\/regulasi\/\d+.*$/, '/regulasi/' + cfg.regulation_id);
                        } else if (baseCfg.context === 'workspace') {
                            targetBase = window.location.href.replace(/\/regulasi\/[^/?#]+.*$/, '/regulasi/' + cfg.regulation_id);
                        } else if (cfg.endpoints && cfg.endpoints.login_gate) {
                            targetBase = cfg.endpoints.login_gate.replace(/\/mode-interaktif$/, '');
                        }
                    }
                    var shareU = new URL(targetBase);
                    shareU.searchParams.set('mode', 'interaktif');
                    shareU.searchParams.set('hal', String(state.page));
                    shareU.searchParams.set('sumber', state.source);
                    copyTextWithFallback(shareU.toString(), 'Tautan Hal. ' + state.page + ' disalin ke papan klip!');
                } catch (err) {
                    copyTextWithFallback(window.location.href, 'Tautan halaman disalin!');
                }
            } else if (act === 'print') {
                window.print();
            } else if (act === 'toggle-sort') {
                state.sortMode = state.sortMode === 'page' ? 'recent' : 'page';
                if (els.sideSortBtn) {
                    els.sideSortBtn.title = state.sortMode === 'page' ? 'Urutkan: Halaman' : 'Urutkan: Terbaru';
                    els.sideSortBtn.innerHTML = state.sortMode === 'page' ? '<i class="fas fa-sort-numeric-down"></i>' : '<i class="fas fa-clock"></i>';
                }
                renderAnnotations();
            } else if (act === 'cycle-theme') {
                var order = ['paper', 'sepia', 'dark'];
                var curIdx = order.indexOf(state.theme || 'paper');
                var nextTheme = order[(curIdx + 1) % order.length];
                applyTheme(nextTheme);
                var themeNames = { paper: 'Tema Terang', sepia: 'Tema Sepia', dark: 'Tema Malam' };
                notify(themeNames[nextTheme] || 'Tema Diperbarui', 'info');
            }
            return;
        }

        var srcBtn = e.target.closest('[data-rr-source]');
        if (srcBtn) {
            loadPdfSource(srcBtn.getAttribute('data-rr-source'), 1, false);
            return;
        }

        var themeBtn = e.target.closest('[data-rr-theme-btn]');
        if (themeBtn) {
            applyTheme(themeBtn.getAttribute('data-rr-theme-btn'));
            return;
        }

        var modeBtn = e.target.closest('[data-rr-viewmode]');
        if (modeBtn) {
            applyViewMode(modeBtn.getAttribute('data-rr-viewmode'));
            return;
        }

        var tabBtn = e.target.closest('[data-rr-sidetab]');
        if (tabBtn) {
            activateSidebarTab(tabBtn.getAttribute('data-rr-sidetab'));
            return;
        }

        var typeChip = e.target.closest('[data-rr-typefilter]');
        if (typeChip) {
            state.typeFilter = typeChip.getAttribute('data-rr-typefilter') || 'all';
            syncSidebarFilterUi();
            renderAnnotations();
            return;
        }

        var colorChip = e.target.closest('[data-rr-colorfilter]');
        if (colorChip) {
            state.colorFilter = colorChip.getAttribute('data-rr-colorfilter') || 'all';
            syncSidebarFilterUi();
            renderAnnotations();
            return;
        }

        var swatchBtn = e.target.closest('[data-rr-swatch]');
        if (swatchBtn) {
            applyComposerColor(swatchBtn.getAttribute('data-rr-swatch'));
            return;
        }

        var pinMarginBtn = e.target.closest('[data-rr-page-pin]');
        if (pinMarginBtn) {
            var pinPg = Number(pinMarginBtn.getAttribute('data-rr-page-pin') || state.page);
            if (pinPg !== state.page) state.page = pinPg;
            els.quickBookmarkBtn && els.quickBookmarkBtn.click();
            return;
        }

        var focusNotesBtn = e.target.closest('[data-rr-focus-notes]');
        if (focusNotesBtn) {
            if (state.sidebarCollapsed && window.innerWidth >= 992) {
                state.sidebarCollapsed = false;
                rootEl.classList.remove('is-sidebar-collapsed');
            } else if (window.innerWidth < 992) {
                rootEl.classList.add('is-mob-sidebar-open');
            }
            state.activeTab = 'notes';
            state.filterMode = 'current';
            activateSidebarTab('notes');
            syncSidebarFilterUi();
            renderAnnotations();
            return;
        }

        var promoteBtn = e.target.closest('[data-rr-toc-promote]');
        if (promoteBtn) {
            openComposer(null, {
                page_number: Number(promoteBtn.getAttribute('data-page') || state.page),
                item_type: 'bab',
                title: promoteBtn.getAttribute('data-title') || '',
                scope: 'public'
            });
            return;
        }

        var tocBtn = e.target.closest('[data-toc-page]');
        if (tocBtn) {
            goToPage(Number(tocBtn.getAttribute('data-toc-page')), null, true);
            return;
        }

        var thumbBtn = e.target.closest('[data-thumb-page]');
        if (thumbBtn) {
            goToPage(Number(thumbBtn.getAttribute('data-thumb-page')), null, true);
            return;
        }

        var cardAct = e.target.closest('[data-rr-act]');
        if (cardAct) {
            var id = Number(cardAct.getAttribute('data-id'));
            var actType = cardAct.getAttribute('data-rr-act');
            var found = allAnnotations().find(function (x) { return Number(x.id) === id; });
            if (!found) return;
            if (actType === 'jump') {
                goToPage(found.page_number, found.source_mode || 'main', true);
            } else if (actType === 'edit') {
                openComposer(found);
            } else if (actType === 'pin') {
                showPinnedReference({
                    regId: Number(cfg.regulation_id || 0),
                    docNumber: cfg.doc_number || 'Regulasi',
                    title: found.title || ('Hal. ' + found.page_number),
                    body: found.note || found.title || '',
                    page: Number(found.page_number || 1),
                    source: found.source_mode || 'main'
                });
            } else if (actType === 'cite') {
                var secTxt = formatFormalCitation('', found.page_number, found.title) + (found.note ? ': ' + found.note : '');
                copyTextWithFallback(secTxt, 'Sitasi pasal & halaman disalin ke papan klip!');
            } else if (actType === 'delete') {
                if (cardAct.getAttribute('data-rr-confirm') !== '1') {
                    cardAct.setAttribute('data-rr-confirm', '1');
                    cardAct.classList.add('rr-ann-del-confirm');
                    cardAct.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>Yakin?';
                    setTimeout(function () {
                        if (cardAct && cardAct.getAttribute('data-rr-confirm') === '1') {
                            cardAct.removeAttribute('data-rr-confirm');
                            cardAct.classList.remove('rr-ann-del-confirm');
                            cardAct.innerHTML = '<i class="fas fa-trash-alt"></i>';
                        }
                    }, 4000);
                    return;
                }
                if (!cfg.endpoints || !cfg.endpoints.delete_note_base) return;
                cardAct.disabled = true;
                var delUrl = cfg.endpoints.delete_note_base.replace('__ID__', String(id));
                postJson(delUrl, {}).then(function (resp) {
                    state.publicItems = (resp.data && resp.data.public_items) || [];
                    state.privateItems = (resp.data && resp.data.private_items) || [];
                    updatePageIndicators();
                    buildThumbnails();
                    notify('Penanda / catatan berhasil dihapus.');
                }).catch(function (err) {
                    cardAct.disabled = false;
                    notify(err.message, 'error');
                });
            }
            return;
        }

        if (e.target.closest('a.rr-ann-link') || e.target.closest('.rr-ann-actions')) {
            return;
        }

        var card = e.target.closest('.rr-ann-card');
        if (card) {
            goToPage(Number(card.getAttribute('data-page')), card.getAttribute('data-source') || 'main', true);
        }
    });

    rootEl.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            var card = e.target && e.target.classList && e.target.classList.contains('rr-ann-card') ? e.target : null;
            if (card) {
                e.preventDefault();
                goToPage(Number(card.getAttribute('data-page')), card.getAttribute('data-source') || 'main', true);
            }
        }
    });

    els.backdrop && els.backdrop.addEventListener('click', function () {
        rootEl.classList.remove('is-mob-sidebar-open');
        if (els.sidebarToggleBtn) els.sidebarToggleBtn.setAttribute('aria-expanded', 'false');
    });

    // Quick-Bookmark Toggle (menghindari duplikasi kartu pada halaman yang sama)
    els.quickBookmarkBtn && els.quickBookmarkBtn.addEventListener('click', function () {
        if (state.quickBmSaving) return;
        var existingBm = findActiveQuickBookmark();
        if (existingBm && cfg.endpoints && cfg.endpoints.delete_note_base) {
            state.quickBmSaving = true;
            var delUrl = cfg.endpoints.delete_note_base.replace('__ID__', String(existingBm.id));
            postJson(delUrl, {}).then(function (resp) {
                state.publicItems = (resp.data && resp.data.public_items) || [];
                state.privateItems = (resp.data && resp.data.private_items) || [];
                updatePageIndicators();
                buildThumbnails();
                notify('Bookmark halaman ' + existingBm.page_number + ' dilepas.', 'info');
            }).catch(function (err) {
                notify(err.message, 'error');
            }).finally(function () {
                state.quickBmSaving = false;
            });
            return;
        }

        state.quickBmSaving = true;
        var title = 'Penanda Halaman ' + state.page;
        postJson(cfg.endpoints.save_note, {
            page_number: state.page,
            source_mode: state.source,
            item_type: 'bookmark',
            title: title,
            color_tag: 'amber',
            scope: 'private',
            sync_bookmark: true
        }).then(function (resp) {
            state.publicItems = (resp.data && resp.data.public_items) || [];
            state.privateItems = (resp.data && resp.data.private_items) || [];
            state.isBookmarked = !!(resp.data && resp.data.is_bookmarked);
            renderDocBookmarkBtn();
            updatePageIndicators();
            buildThumbnails();
            notify('Halaman ' + state.page + ' ditandai ke bookmark!');
        }).catch(function (err) {
            notify(err.message, 'error');
        }).finally(function () {
            state.quickBmSaving = false;
        });
    });

    els.quickNoteBtn && els.quickNoteBtn.addEventListener('click', function () {
        if (els.composer && els.composer.classList.contains('is-open') && !state.editingId) {
            closeComposer();
        } else {
            openComposer(null);
        }
    });

    qs('rrCompCancelBtn') && qs('rrCompCancelBtn').addEventListener('click', closeComposer);
    qs('rrCompCloseX') && qs('rrCompCloseX').addEventListener('click', closeComposer);

    els.compForm && els.compForm.addEventListener('submit', function (e) {
        e.preventDefault();
        setCompError('');
        var cleanTitle = (els.compTitle.value || '').trim();
        var cleanLink  = els.compLinkUrl ? els.compLinkUrl.value.trim() : '';
        if (!cleanTitle) {
            setCompError('Judul penanda / bab / catatan wajib diisi.');
            els.compTitle && els.compTitle.focus();
            return;
        }
        if (cleanLink && !/^(?!\/\/)(\/|https?:\/\/)/i.test(cleanLink)) {
            setCompError('Hyperlink rujukan harus diawali https://, http://, atau / (path internal).');
            els.compLinkUrl && els.compLinkUrl.focus();
            return;
        }
        var origBtnText = els.compSubmitBtn ? els.compSubmitBtn.textContent : 'Simpan';
        if (els.compSubmitBtn) {
            els.compSubmitBtn.disabled = true;
            els.compSubmitBtn.textContent = 'Menyimpan...';
        }
        var payload = {
            id: state.editingId || 0,
            page_number: Number(els.compPage.value || state.page),
            source_mode: els.compSource.value || state.source,
            item_type: els.compType.value || 'note',
            title: cleanTitle,
            note: (els.compNote.value || '').trim(),
            color_tag: els.compColor.value || 'navy',
            sort_order: els.compOrder ? Number(els.compOrder.value || 0) : 0,
            link_url: cleanLink,
            link_label: els.compLinkLabel ? els.compLinkLabel.value.trim() : '',
            scope: (state.canManagePublic && els.compScopePub && els.compScopePub.checked) ? 'public' : 'private'
        };
        postJson(cfg.endpoints.save_note, payload).then(function (resp) {
            state.publicItems = (resp.data && resp.data.public_items) || [];
            state.privateItems = (resp.data && resp.data.private_items) || [];
            closeComposer();
            if (payload.item_type === 'bab' && state.activeTab !== 'toc') {
                activateSidebarTab('toc');
            }
            updatePageIndicators();
            buildThumbnails();
            if (payload.item_type === 'bab') {
                notify(payload.scope === 'public' ? 'Penanda Bab/Pasal Resmi tersimpan di tab Bab & Pasal.' : 'Penanda Bab/Pasal pribadi tersimpan di tab Bab & Pasal.');
            } else {
                notify(payload.scope === 'public' ? 'Panduan resmi regulasi disimpan (Publik).' : 'Catatan halaman pribadi tersimpan.');
            }
        }).catch(function (err) {
            setCompError(err.message || 'Gagal menyimpan catatan.');
            notify(err.message, 'error');
        }).finally(function () {
            if (els.compSubmitBtn) {
                els.compSubmitBtn.disabled = false;
                els.compSubmitBtn.textContent = origBtnText;
            }
        });
    });

    els.syncBookmarkBtn && els.syncBookmarkBtn.addEventListener('click', function () {
        if (!cfg.endpoints || !cfg.endpoints.bookmark_toggle) return;
        postJson(cfg.endpoints.bookmark_toggle, {
            type: 'regulation',
            id: cfg.regulation_id
        }).then(function (resp) {
            state.isBookmarked = resp && (resp.state === 'added' || resp.bookmarked === true);
            renderDocBookmarkBtn();
            notify(state.isBookmarked ? 'Regulasi disimpan ke Bookmark Akun.' : 'Regulasi dihapus dari Bookmark Akun.');
        }).catch(function () {
            var f = document.querySelector('.arena-bookmark-form');
            if (f) f.submit();
        });
    });

    els.pageInput && els.pageInput.addEventListener('change', function () {
        goToPage(Number(els.pageInput.value || 1), null, true);
    });

    els.searchInput && els.searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(state.searchDebounce);
            runPdfSearch();
        }
    });

    els.searchInput && els.searchInput.addEventListener('input', function () {
        clearTimeout(state.searchDebounce);
        var val = (els.searchInput.value || '').trim();
        if (val === '') {
            runPdfSearch();
            return;
        }
        state.searchDebounce = setTimeout(function () { runPdfSearch(); }, 420);
    });

    qs('rrCompSyncActivePage') && qs('rrCompSyncActivePage').addEventListener('click', function () {
        if (els.compPage) els.compPage.value = state.page;
        if (els.compSource) els.compSource.value = state.source;
    });

    document.querySelectorAll('[data-rr-preset]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            var prefix = chip.getAttribute('data-rr-preset') || '';
            if (els.compTitle) {
                if ((els.compTitle.value || '').indexOf(prefix) !== 0) {
                    els.compTitle.value = prefix + (els.compTitle.value || '');
                }
                els.compTitle.focus();
            }
            if (els.compType && (prefix.indexOf('Pasal') !== -1 || prefix.indexOf('BAB') !== -1)) {
                els.compType.value = 'bab';
            }
        });
    });

    document.querySelectorAll('[data-rr-filter]').forEach(function (b) {
        b.addEventListener('click', function () {
            state.filterMode = state.filterMode === 'current' ? 'all' : 'current';
            syncSidebarFilterUi();
            renderAnnotations();
        });
    });

    els.noteFilterInput && els.noteFilterInput.addEventListener('input', function () {
        state.filterQuery = els.noteFilterInput.value || '';
        renderAnnotations();
    });

    els.tocFilterInput && els.tocFilterInput.addEventListener('input', function () {
        state.tocFilter = els.tocFilterInput.value || '';
        renderToc();
    });

    // Floating Text Selection Study Toolbar (Stabilo 1-klik, Kutip ke Catatan, Salin)
    var activeSelectionText = '';
    var checkTextSelection = function () {
        if (!state.opened || !els.quoteBar || !els.spread) return;
        var sel = window.getSelection ? window.getSelection() : null;
        var txt = sel ? String(sel.toString() || '').trim().replace(/\s+/g, ' ') : '';
        if (txt.length >= 4 && sel.anchorNode && els.spread.contains(sel.anchorNode)) {
            activeSelectionText = txt.slice(0, 1200);
            els.quoteBar.classList.remove('d-none');
        } else {
            activeSelectionText = '';
            hideSelectionQuoteBar();
        }
    };
    els.viewport && els.viewport.addEventListener('mouseup', function () { setTimeout(checkTextSelection, 20); });
    els.viewport && els.viewport.addEventListener('touchend', function () { setTimeout(checkTextSelection, 60); });

    els.quoteBtn && els.quoteBtn.addEventListener('click', function () {
        var txt = activeSelectionText;
        hideSelectionQuoteBar();
        if (!txt) return;
        var m = txt.match(/\b(BAB\s+[IVXLC]+|Pasal\s+\d+[A-Z]?)\b/i);
        var defaultTitle = m ? ('Kutipan ' + m[1] + ' (Hal. ' + state.page + ')') : ('Kutipan Halaman ' + state.page);
        if (state.sidebarCollapsed && window.innerWidth >= 992) {
            state.sidebarCollapsed = false;
            rootEl.classList.remove('is-sidebar-collapsed');
        }
        openComposer(null, {
            page_number: state.page,
            item_type: 'note',
            color_tag: 'amber',
            title: defaultTitle,
            note: '"' + txt + '"'
        });
    });

    function saveQuickStabilo(colorKey) {
        var txt = activeSelectionText;
        hideSelectionQuoteBar();
        if (!txt || !cfg.endpoints || !cfg.endpoints.save_note) return;
        if (window.getSelection) {
            try { window.getSelection().removeAllRanges(); } catch (e) {}
        }
        var col = colorKey || 'amber';
        var colLabels = {
            amber: 'Stabilo Kuning',
            emerald: 'Stabilo Hijau',
            rose: 'Stabilo Merah',
            indigo: 'Stabilo Ungu'
        };
        var m = txt.match(/\b(BAB\s+[IVXLC]+|Pasal\s+\d+[A-Z]?)\b/i);
        var lbl = colLabels[col] || 'Stabilo';
        var hlTitle = m ? (lbl + ' ' + m[1] + ' (Hal. ' + state.page + ')') : (lbl + ' Halaman ' + state.page);
        postJson(cfg.endpoints.save_note, {
            page_number: state.page,
            source_mode: state.source,
            item_type: 'note',
            color_tag: col,
            title: hlTitle,
            note: '"' + txt + '"',
            scope: 'private'
        }).then(function (resp) {
            state.publicItems = (resp.data && resp.data.public_items) || [];
            state.privateItems = (resp.data && resp.data.private_items) || [];
            renderAnnotations();
            updatePageIndicators();
            buildThumbnails();
            notify(lbl + ' tersimpan di Halaman ' + state.page + '!');
        }).catch(function (err) {
            notify(err.message || 'Gagal menyimpan stabilo.', 'error');
        });
    }

    els.quoteBar && els.quoteBar.addEventListener('click', function (e) {
        var swatchBtn = e.target.closest('[data-rr-ql-color]');
        if (swatchBtn) {
            saveQuickStabilo(swatchBtn.getAttribute('data-rr-ql-color') || 'amber');
        }
    });

    els.quoteSearchBtn && els.quoteSearchBtn.addEventListener('click', function () {
        var txt = (activeSelectionText || '').replace(/\s+/g, ' ').trim();
        hideSelectionQuoteBar();
        if (!txt || !els.searchInput) return;
        var term = txt.length > 80 ? txt.slice(0, 80).trim() : txt;
        els.searchInput.value = term;
        runPdfSearch();
    });

    function showPinnedReference(ref) {
        if (!ref || !els.refPinCard) return;
        state.pinnedRef = ref;
        if (els.refPinLabel) {
            els.refPinLabel.innerHTML = '<i class="fas fa-thumbtack me-1"></i>' + escHtml(ref.docNumber + ' · Hal. ' + ref.page);
        }
        if (els.refPinBody) {
            els.refPinBody.innerHTML = (ref.title ? '<div class="fw-bold mb-1">' + escHtml(ref.title) + '</div>' : '') +
                '<div>' + escHtml(ref.body || '') + '</div>';
        }
        els.refPinCard.classList.remove('d-none', 'is-collapsed');
        notify('Rujukan disematkan di sudut layar (tetap tampil saat pindah halaman/tab).', 'info');
    }

    function clearPinnedReference() {
        state.pinnedRef = null;
        if (els.refPinCard) els.refPinCard.classList.add('d-none');
    }

    els.quotePinBtn && els.quotePinBtn.addEventListener('click', function () {
        var txt = activeSelectionText;
        hideSelectionQuoteBar();
        if (!txt) return;
        var sec = resolveSectionForPage(state.page);
        showPinnedReference({
            regId: Number(cfg.regulation_id || 0),
            docNumber: cfg.doc_number || 'DIREL PBJ',
            title: sec || ('Kutipan Hal. ' + state.page),
            body: '"' + txt + '"',
            page: state.page,
            source: state.source
        });
    });

    els.refPinJumpBtn && els.refPinJumpBtn.addEventListener('click', function () {
        var p = state.pinnedRef;
        if (!p) return;
        if (Number(p.regId) === Number(cfg.regulation_id || 0)) {
            goToPage(p.page, p.source, true);
        } else {
            var foundIdx = -1;
            for (var i = 0; i < (state.tabs || []).length; i++) {
                if (Number(state.tabs[i].config && state.tabs[i].config.regulation_id) === Number(p.regId)) {
                    foundIdx = i;
                    break;
                }
            }
            if (foundIdx !== -1) {
                activateRegulationTab(foundIdx, p.source, p.page, false);
            }
        }
    });

    els.refPinCopyBtn && els.refPinCopyBtn.addEventListener('click', function () {
        var p = state.pinnedRef;
        if (!p) return;
        var citeTxt = (p.body || p.title || '') + ' (' + p.docNumber + ', Hal. ' + p.page + ')';
        copyTextWithFallback(citeTxt, 'Rujukan disematkan + sitasi disalin!');
    });

    els.refPinCollapseBtn && els.refPinCollapseBtn.addEventListener('click', function () {
        if (!els.refPinCard) return;
        var collapsed = els.refPinCard.classList.toggle('is-collapsed');
        els.refPinCollapseBtn.innerHTML = '<i class="fas fa-chevron-' + (collapsed ? 'down' : 'up') + '"></i>';
    });

    els.refPinCloseBtn && els.refPinCloseBtn.addEventListener('click', clearPinnedReference);

    els.topSectionPill && els.topSectionPill.addEventListener('click', function () {
        ensureSidebarVisible();
        activateSidebarTab('toc');
    });

    els.quoteCopyBtn && els.quoteCopyBtn.addEventListener('click', function () {
        var txt = activeSelectionText;
        hideSelectionQuoteBar();
        if (!txt) return;
        copyTextWithFallback(formatFormalCitation(txt, state.page), 'Kutipan + sitasi pasal & halaman disalin!');
    });

    els.studyCloseBtn && els.studyCloseBtn.addEventListener('click', closeStudyModal);
    els.studyCloseBtn2 && els.studyCloseBtn2.addEventListener('click', closeStudyModal);
    els.studyModal && els.studyModal.addEventListener('click', function (e) {
        if (e.target === els.studyModal) closeStudyModal();
    });

    els.pickerCloseBtn && els.pickerCloseBtn.addEventListener('click', closePickerModal);
    els.pickerCloseBtn2 && els.pickerCloseBtn2.addEventListener('click', closePickerModal);
    els.pickerModal && els.pickerModal.addEventListener('click', function (e) {
        if (e.target === els.pickerModal) closePickerModal();
    });
    els.pickerSearchInput && els.pickerSearchInput.addEventListener('input', function () {
        state.pickerFilter = els.pickerSearchInput.value || '';
        renderPickerList();
        clearTimeout(state.pickerDebounce);
        var qNow = state.pickerFilter.trim();
        if (qNow.length >= 2) {
            state.pickerDebounce = setTimeout(function () {
                var hasAnyLocal = (state.pickerCatalog || []).some(function (it) {
                    var hay = ((it.doc_number || '') + ' ' + (it.title || '') + ' ' + (it.category || '') + ' ' + (it.year || '')).toLowerCase();
                    return hay.indexOf(qNow.toLowerCase()) !== -1;
                });
                if (!hasAnyLocal) loadPickerCatalog(qNow);
            }, 300);
        }
    });

    els.shortcutCloseBtn && els.shortcutCloseBtn.addEventListener('click', function () {
        if (els.shortcutCard) els.shortcutCard.classList.add('d-none');
    });

    // Keyboard Shortcuts + Modal Focus Trap
    document.addEventListener('keydown', function (e) {
        if (!state.opened) return;
        if (e.key === 'Tab') {
            var focusables = Array.prototype.slice.call(rootEl.querySelectorAll(
                'a[href]:not([tabindex="-1"]), button:not([disabled]):not([tabindex="-1"]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )).filter(function (el) {
                return el.offsetParent !== null || el === document.activeElement;
            });
            if (focusables.length > 0) {
                var first = focusables[0];
                var last = focusables[focusables.length - 1];
                if (e.shiftKey && (document.activeElement === first || !rootEl.contains(document.activeElement))) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
            return;
        }

        var tag = e.target && e.target.tagName ? e.target.tagName.toUpperCase() : '';
        if (e.key === 'Escape') {
            if (els.pickerModal && !els.pickerModal.classList.contains('d-none')) {
                closePickerModal();
            } else if (els.studyModal && !els.studyModal.classList.contains('d-none')) {
                closeStudyModal();
            } else if (state.zen) {
                state.zen = false;
                rootEl.classList.remove('is-zen');
                if (els.zenToggleBtn) els.zenToggleBtn.setAttribute('aria-pressed', 'false');
            } else {
                window.closeInteractiveRegReader();
            }
            return;
        }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') {
            if (els.searchInput) {
                e.preventDefault();
                els.searchInput.focus();
                els.searchInput.select();
            }
            return;
        }
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
        if (e.key === '?' || (e.shiftKey && e.key === '/')) {
            e.preventDefault();
            if (els.shortcutCard) els.shortcutCard.classList.toggle('d-none');
            return;
        } else if (e.key.toLowerCase() === 'b' && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            els.quickBookmarkBtn && els.quickBookmarkBtn.click();
            return;
        } else if (e.key.toLowerCase() === 'n' && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            if (state.sidebarCollapsed && window.innerWidth >= 992) {
                state.sidebarCollapsed = false;
                rootEl.classList.remove('is-sidebar-collapsed');
            }
            openComposer(null);
            return;
        } else if (e.key.toLowerCase() === 'r' && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            toggleReadingRuler();
            return;
        } else if (e.key.toLowerCase() === 'm' && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            var mOrder = ['scroll', 'single', 'spread'];
            var nextMode = mOrder[(mOrder.indexOf(state.viewMode || 'single') + 1) % mOrder.length];
            applyViewMode(nextMode);
            var mLabels = { scroll: 'Mode Scroll (1 Halaman)', single: 'Mode Swipe (1 Halaman)', spread: 'Mode Swipe (2 Halaman Buku)' };
            notify(mLabels[nextMode] || nextMode, 'info');
            return;
        } else if (e.key === ' ' && state.viewMode !== 'scroll') {
            e.preventDefault();
            var spStep = e.shiftKey
                ? -(isSpreadResponsive() ? (state.page <= 2 ? 1 : 2) : 1)
                : (isSpreadResponsive() ? (state.page === 1 ? 1 : 2) : 1);
            goToPage(state.page + spStep);
            return;
        } else if (e.key.toLowerCase() === 'z' && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            state.zen = !state.zen;
            rootEl.classList.toggle('is-zen', state.zen);
            if (els.zenToggleBtn) els.zenToggleBtn.setAttribute('aria-pressed', state.zen ? 'true' : 'false');
            setTimeout(function () { renderCurrentView(false); }, 260);
            return;
        }
        if (e.altKey && e.key === 'ArrowLeft') {
            e.preventDefault();
            goBackHistory();
            return;
        }
        if (e.key === 'ArrowRight' || e.key === 'PageDown') {
            e.preventDefault();
            var fwd = isSpreadResponsive() ? (state.page === 1 ? 1 : 2) : 1;
            goToPage(state.page + fwd);
        } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
            e.preventDefault();
            var back = isSpreadResponsive() ? (state.page <= 2 ? 1 : 2) : 1;
            goToPage(state.page - back);
        } else if (e.key === 'Home') {
            e.preventDefault();
            goToPage(1);
        } else if (e.key === 'End') {
            e.preventDefault();
            goToPage(state.numPages || 1);
        }
    });

    // Continuous Scroll Active Page Tracker + Smooth Touch Swipe & Pinch Zoom
    var scrollTrackPending = false;
    els.viewport && els.viewport.addEventListener('scroll', function () {
        if (!state.opened || state.viewMode !== 'scroll' || !els.spread || Date.now() < state.scrollLockUntil) return;
        if (scrollTrackPending) return;
        scrollTrackPending = true;
        window.requestAnimationFrame(function () {
            scrollTrackPending = false;
            if (!state.opened || state.viewMode !== 'scroll' || !els.viewport || !els.spread) return;
            var midY = els.viewport.scrollTop + (els.viewport.clientHeight * 0.32);
            var bestPage = state.page;
            var bestDist = Infinity;
            els.spread.querySelectorAll('.rr-page-slot[data-page-num]').forEach(function (s) {
                var top = s.offsetTop;
                var bot = top + s.offsetHeight;
                var d = (midY >= top && midY <= bot) ? 0 : Math.min(Math.abs(midY - top), Math.abs(midY - bot));
                if (d < bestDist) {
                    bestDist = d;
                    bestPage = Number(s.getAttribute('data-page-num') || state.page);
                }
            });
            if (bestPage && bestPage !== state.page) {
                state.page = bestPage;
                syncLightPageIndicators();
                if (state.filterMode === 'current') renderAnnotations();
                scheduleProgressSave();
            }
        });
    }, { passive: true });

    var touchStartX = 0;
    var touchStartY = 0;
    var touchMulti = false;
    var swipeLocked = false;
    var pinchStartDist = 0;
    var pinchStartScale = 1.0;

    function touchDistance(t1, t2) {
        var dx = t1.clientX - t2.clientX;
        var dy = t1.clientY - t2.clientY;
        return Math.sqrt(dx * dx + dy * dy);
    }

    function clearSwipeDragVisual() {
        if (!els.spread) return;
        els.spread.classList.remove('is-swiping');
        els.spread.style.transform = '';
        els.spread.style.opacity = '';
    }

    els.viewport && els.viewport.addEventListener('touchstart', function (e) {
        if (!e.touches) return;
        swipeLocked = false;
        if (e.touches.length === 2) {
            touchMulti = true;
            clearSwipeDragVisual();
            pinchStartDist = touchDistance(e.touches[0], e.touches[1]);
            pinchStartScale = state.scale || 1.0;
            return;
        }
        if (e.touches.length === 1) {
            touchMulti = false;
            pinchStartDist = 0;
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
        }
    }, { passive: true });

    els.viewport && els.viewport.addEventListener('touchmove', function (e) {
        if (touchMulti || state.viewMode === 'scroll' || !e.touches || e.touches.length !== 1 || !els.spread) return;
        var isHorizZoomed = els.viewport.scrollWidth > (els.viewport.clientWidth + 6);
        var hasSelection = window.getSelection && String(window.getSelection().toString() || '').trim().length > 0;
        if (isHorizZoomed || hasSelection) return;

        var dx = e.touches[0].clientX - touchStartX;
        var dy = e.touches[0].clientY - touchStartY;
        if (!swipeLocked && Math.abs(dx) > 14 && Math.abs(dx) > Math.abs(dy) * 1.35) {
            swipeLocked = true;
        }
        if (swipeLocked) {
            var clamped = Math.max(-135, Math.min(135, dx * 0.45));
            var tilt = (-clamped / 135) * (isSpreadResponsive() ? 4.5 : 2.5);
            els.spread.classList.add('is-swiping');
            els.spread.style.transform = 'translate3d(' + clamped.toFixed(1) + 'px, 0, 0) rotateY(' + tilt.toFixed(2) + 'deg)';
            els.spread.style.opacity = String(Math.max(0.72, 1 - Math.abs(clamped) / 360));
        }
    }, { passive: true });

    els.viewport && els.viewport.addEventListener('touchend', function (e) {
        clearSwipeDragVisual();
        swipeLocked = false;
        if (touchMulti && pinchStartDist > 0 && e.touches.length === 0) {
            touchMulti = false;
            pinchStartDist = 0;
            return;
        }
        if (pinchStartDist > 0 && e.changedTouches && e.touches && e.touches.length === 1 && e.changedTouches[0]) {
            var endDist = touchDistance(e.touches[0], e.changedTouches[0]);
            if (Math.abs(endDist - pinchStartDist) > 28) {
                var ratio = endDist / pinchStartDist;
                state.scaleMode = 'custom';
                state.scale = Math.max(0.45, Math.min(2.5, pinchStartScale * ratio));
                renderCurrentView(false);
            }
            pinchStartDist = 0;
            return;
        }
        if (touchMulti || state.viewMode === 'scroll' || !e.changedTouches || !e.changedTouches[0]) return;
        var isHorizZoomed = els.viewport.scrollWidth > (els.viewport.clientWidth + 6);
        var hasSelection = window.getSelection && String(window.getSelection().toString() || '').trim().length > 0;
        if (isHorizZoomed || hasSelection) return;

        var dx = e.changedTouches[0].clientX - touchStartX;
        var dy = e.changedTouches[0].clientY - touchStartY;
        if (Math.abs(dx) > 52 && Math.abs(dx) > Math.abs(dy) * 1.35) {
            var step = isSpreadResponsive()
                ? (dx < 0 ? (state.page === 1 ? 1 : 2) : (state.page <= 2 ? 1 : 2))
                : 1;
            var dest = state.page + (dx < 0 ? step : -step);
            if (dest >= 1 && dest <= (state.numPages || 1)) {
                goToPage(dest);
            }
        }
    }, { passive: true });

    // Interactive Top Timeline Scrubber (#rrProgressTrack)
    if (els.progressTrack) {
        var scrubDragging = false;
        var calcScrubTarget = function (clientX) {
            var rect = els.progressTrack.getBoundingClientRect();
            if (!rect || rect.width < 10) return { page: 1, pct: 0 };
            var ratio = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
            var total = Math.max(1, Number(state.numPages || 1));
            var pg = Math.max(1, Math.min(total, Math.round(1 + ratio * (total - 1))));
            return { page: pg, pct: ratio * 100 };
        };
        var showScrubTip = function (clientX) {
            if (!els.progressTip || !state.numPages) return;
            var res = calcScrubTarget(clientX);
            var sec = resolveSectionForPage(res.page);
            els.progressTip.textContent = 'Hal. ' + res.page + '/' + state.numPages + (sec ? (' · ' + sec) : '');
            var safePct = Math.max(8, Math.min(92, res.pct));
            els.progressTip.style.left = safePct.toFixed(1) + '%';
            els.progressTip.classList.remove('d-none');
        };
        els.progressTrack.addEventListener('mousemove', function (e) {
            if (!state.opened || !state.numPages) return;
            showScrubTip(e.clientX);
            if (scrubDragging) {
                var r = calcScrubTarget(e.clientX);
                if (r.page !== state.page) goToPage(r.page, null, false);
            }
        });
        els.progressTrack.addEventListener('mousedown', function (e) {
            if (!state.opened || !state.numPages) return;
            scrubDragging = true;
            var r = calcScrubTarget(e.clientX);
            goToPage(r.page, null, true);
        });
        window.addEventListener('mouseup', function () {
            if (scrubDragging) {
                scrubDragging = false;
                if (els.progressTip) els.progressTip.classList.add('d-none');
            }
        });
        els.progressTrack.addEventListener('mouseleave', function () {
            if (!scrubDragging && els.progressTip) els.progressTip.classList.add('d-none');
        });
    }

    // Desktop Mouse Wheel: Ctrl+Wheel Smooth Zoom + Single/Booklike Edge Wheel Page Flip
    els.viewport && els.viewport.addEventListener('wheel', function (e) {
        if (!state.opened || !state.pdfDoc) return;
        if (e.ctrlKey || e.metaKey) {
            e.preventDefault();
            var deltaScale = e.deltaY < 0 ? 0.12 : -0.12;
            state.scaleMode = 'custom';
            state.scale = Math.max(0.4, Math.min(2.5, Number(state.scale || 1.0) + deltaScale));
            renderCurrentView(false);
            return;
        }
        if (state.viewMode === 'scroll' || Date.now() < state.wheelCooldownUntil) return;
        if (Math.abs(e.deltaY) < 22 || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
        var atTop = els.viewport.scrollTop <= 2;
        var atBottom = (els.viewport.scrollTop + els.viewport.clientHeight) >= (els.viewport.scrollHeight - 2);
        var noVertOverflow = els.viewport.scrollHeight <= (els.viewport.clientHeight + 6);
        if ((e.deltaY > 0 && (noVertOverflow || atBottom)) || (e.deltaY < 0 && (noVertOverflow || atTop))) {
            var step = isSpreadResponsive()
                ? (e.deltaY > 0 ? (state.page === 1 ? 1 : 2) : (state.page <= 2 ? 1 : 2))
                : 1;
            var dest = state.page + (e.deltaY > 0 ? step : -step);
            if (dest >= 1 && dest <= (state.numPages || 1)) {
                e.preventDefault();
                state.wheelCooldownUntil = Date.now() + 280;
                goToPage(dest);
            }
        }
    }, { passive: false });

    // Horizontal mouse wheel scroll & middle-click close on Excel-style sheet tabs
    if (els.sheetTabs) {
        els.sheetTabs.addEventListener('wheel', function (e) {
            if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                els.sheetTabs.scrollLeft += e.deltaY;
                e.preventDefault();
            }
        }, { passive: false });
        els.sheetTabs.addEventListener('auxclick', function (e) {
            if (e.button === 1) {
                var tb = e.target.closest('[data-rr-switch-tab]');
                if (tb && (state.tabs || []).length > 1) {
                    e.preventDefault();
                    closeRegulationTab(Number(tb.getAttribute('data-rr-switch-tab')));
                }
            }
        });
    }

    // Track Focus Reading Ruler along cursor/touch Y inside stage
    if (els.stage && els.readingRuler) {
        var moveRuler = function (clientY) {
            if (!state.opened || !state.rulerActive) return;
            var rect = els.stage.getBoundingClientRect();
            if (!rect || rect.height < 40) return;
            var y = Math.max(24, Math.min(rect.height - 24, clientY - rect.top));
            els.readingRuler.style.top = y.toFixed(1) + 'px';
        };
        els.stage.addEventListener('mousemove', function (e) { moveRuler(e.clientY); }, { passive: true });
        els.stage.addEventListener('touchmove', function (e) {
            if (e.touches && e.touches.length === 1) moveRuler(e.touches[0].clientY);
        }, { passive: true });
    }

    window.addEventListener('resize', function () {
        if (state.opened && state.scaleMode !== 'custom') {
            clearTimeout(window.__rrResizeTimer);
            window.__rrResizeTimer = setTimeout(function () { renderCurrentView(false); }, 180);
        }
    });

    if (cfg.auto_open && cfg.is_logged_in) {
        setTimeout(function () { window.openInteractiveRegReader(); }, 180);
    }
})();
