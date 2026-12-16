/**
 * BegawiPengadaan Workspace Smart DataTable, Pagination & User Profile Pop-up Engine
 *
 * 1. Unified Smart DataTable Engine for `.workspace-content table`:
 *    - Compact, non-bleeding responsive wrapper + Mobile Card Stack (<768px)
 *    - Live Search ("Cari data...")
 *    - Auto multi-category Filter Show dropdowns (Status / Kategori / Tipe / Jenis / dll)
 *    - Page size selector: 10, 25, 50, 100, 500, Semua Data
 *    - Sorting on ALL data columns (Header click + Shift multi-sort + Mobile sort select)
 *    - Export CSV (UTF-8 BOM) & Export PDF (Official Print Report)
 *    - Clean pagination controls
 * 2. Modular Card/List Pagination Engine for `.ws-paginated-container`
 * 3. Clickable User Name -> User Detail Profile Modal Pop-up (`#wsUserProfileModal`)
 * 4. Bootstrap Tooltips & Modal Portal Fix
 */
(function () {
    'use strict';

    /* ==========================================================================
       PART 1: MODULAR CARD CONTAINER PAGINATION (.ws-paginated-container)
       ========================================================================== */
    function initWsPagination() {
        var containers = document.querySelectorAll('.ws-paginated-container');
        if (!containers || containers.length === 0) return;

        containers.forEach(function (container) {
            if (container.dataset.wsPaginationInitialized === 'true') return;

            var pageSize = parseInt(container.getAttribute('data-page-size') || '10', 10);
            if (isNaN(pageSize) || pageSize < 1) pageSize = 10;

            var items = Array.prototype.slice.call(container.querySelectorAll('.ws-paginated-item'));
            if (items.length > 0 && items[0].tagName === 'TR' && items[0].closest('table')) {
                return; // Handled by Smart DataTable
            }

            var totalItems = items.length;
            var nextSiblingEl = container.nextElementSibling;
            var existingControls = container.querySelector('.ws-pagination-controls')
                || (nextSiblingEl && nextSiblingEl.classList && nextSiblingEl.classList.contains('ws-pagination-controls') ? nextSiblingEl : null);
            if (existingControls) existingControls.remove();

            if (!container.dataset.wsFilterBound) {
                container.dataset.wsFilterBound = 'true';
                container.addEventListener('ws:refresh-order', function () {
                    if (container.dataset.wsPaginationInitialized === 'true' && typeof container._wsRenderOrder === 'function') {
                        container._wsRenderOrder();
                        return;
                    }
                    var allItems = Array.prototype.slice.call(container.querySelectorAll('.ws-paginated-item'));
                    allItems.forEach(function (it) {
                        it.style.display = (it.dataset && it.dataset.wsFilterHidden === '1') ? 'none' : '';
                    });
                });
            }

            if (totalItems === 0 || (totalItems <= pageSize && container.getAttribute('data-always-paginate') !== 'true')) {
                items.forEach(function (item) {
                    item.style.display = (item.dataset && item.dataset.wsFilterHidden === '1') ? 'none' : '';
                });
                return;
            }

            var currentPage = 1;
            var controls = document.createElement('div');
            controls.className = 'ws-pagination-controls d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top';

            var leftWrap = document.createElement('div');
            leftWrap.className = 'd-flex align-items-center gap-2';

            var infoSpan = document.createElement('span');
            infoSpan.className = 'ws-page-info small text-muted';

            var sizeSelect = document.createElement('select');
            sizeSelect.className = 'ws-dt-select';
            sizeSelect.title = 'Jumlah item per halaman';
            [6, 12, 24, 48, 9999].forEach(function (sz) {
                var opt = document.createElement('option');
                opt.value = String(sz);
                opt.textContent = sz === 9999 ? 'Semua' : sz + ' / hal';
                if (sz === pageSize) opt.selected = true;
                sizeSelect.appendChild(opt);
            });

            leftWrap.appendChild(infoSpan);
            leftWrap.appendChild(sizeSelect);

            var nav = document.createElement('div');
            nav.className = 'ws-page-nav d-flex align-items-center gap-1';

            var prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'ws-page-btn ws-page-btn-nav';
            prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';

            var nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'ws-page-btn ws-page-btn-nav';
            nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';

            var pagesSpan = document.createElement('span');
            pagesSpan.className = 'd-inline-flex gap-1 align-items-center';

            nav.appendChild(prevBtn);
            nav.appendChild(pagesSpan);
            nav.appendChild(nextBtn);
            controls.appendChild(leftWrap);
            controls.appendChild(nav);

            if (container.classList.contains('wsh-swipe-row') && container.parentNode) {
                container.parentNode.insertBefore(controls, container.nextSibling);
            } else {
                container.appendChild(controls);
            }

            function renderPage(page) {
                var activeItems = items.filter(function (el) {
                    return el.dataset.wsFilterHidden !== '1';
                });
                var totalActive = activeItems.length;
                var totalPages  = Math.max(1, Math.ceil(totalActive / pageSize));
                currentPage     = Math.max(1, Math.min(page, totalPages));
                var startIndex  = (currentPage - 1) * pageSize;
                var endIndex    = startIndex + pageSize;

                items.forEach(function (item) { item.style.display = 'none'; });
                activeItems.forEach(function (item, idx) {
                    if (idx >= startIndex && idx < endIndex) {
                        item.style.display = '';
                    }
                });

                var visibleEnd = Math.min(endIndex, totalActive);
                infoSpan.textContent = totalActive > 0
                    ? (startIndex + 1) + '-' + visibleEnd + ' dari ' + totalActive
                    : '0 data';

                prevBtn.disabled = (currentPage === 1);
                nextBtn.disabled = (currentPage === totalPages);

                pagesSpan.innerHTML = '';
                for (var p = 1; p <= totalPages; p++) {
                    if (totalPages > 7 && p > 2 && p < totalPages - 1 && Math.abs(p - currentPage) > 1) {
                        if (p === 3 || p === totalPages - 2) {
                            var dots = document.createElement('span');
                            dots.className = 'px-1 text-muted small';
                            dots.textContent = '...';
                            pagesSpan.appendChild(dots);
                        }
                        continue;
                    }
                    var pBtn = document.createElement('button');
                    pBtn.type = 'button';
                    pBtn.className = 'ws-page-btn' + (p === currentPage ? ' active' : '');
                    pBtn.textContent = String(p);
                    (function (targetPage) {
                        pBtn.addEventListener('click', function (e) {
                            e.preventDefault();
                            if (targetPage !== currentPage) renderPage(targetPage);
                        });
                    })(p);
                    pagesSpan.appendChild(pBtn);
                }
            }

            sizeSelect.addEventListener('change', function () {
                pageSize = parseInt(sizeSelect.value, 10) || 10;
                renderPage(1);
            });
            prevBtn.addEventListener('click', function (e) {
                e.preventDefault();
                if (currentPage > 1) renderPage(currentPage - 1);
            });
            nextBtn.addEventListener('click', function (e) {
                e.preventDefault();
                renderPage(currentPage + 1);
            });
            container._wsRenderOrder = function () {
                items = Array.prototype.slice.call(container.querySelectorAll('.ws-paginated-item'));
                totalItems = items.length;
                renderPage(1);
            };

            container.dataset.wsPaginationInitialized = 'true';
            renderPage(1);
        });
    }

    window.BegawiRefreshPagination = function (selector) {
        var el = typeof selector === 'string' ? document.querySelector(selector) : selector;
        if (!el) return;
        el.dataset.wsPaginationInitialized = 'false';
        initWsPagination();
    };

    /* ==========================================================================
       PART 2: UNIFIED SMART DATATABLE ENGINE
       ========================================================================== */
    function escapeHtml(str) {
        return String(str === undefined || str === null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function cleanCellText(cell) {
        if (!cell) return '';
        var clone = cell.cloneNode(true);
        var ignored = clone.querySelectorAll('button.btn, form, .dropdown-menu, script, style, .no-export, .ws-user-trigger-caret');
        ignored.forEach(function (el) { el.remove(); });
        return (clone.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function parseSortableValue(rawText) {
        if (typeof rawText === 'number' && !isNaN(rawText)) {
            return { type: 'number', val: rawText };
        }
        var str = String(rawText !== undefined && rawText !== null ? rawText : '').trim();
        if (!str || str === '-' || str === '–' || str === '—') {
            return { type: 'empty', val: '' };
        }

        // 1. Date dd/mm/yyyy or dd-mm-yyyy with optional HH:mm[:ss]
        var dmy = str.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})(?:[,\s]+(\d{1,2}):(\d{2}))?/);
        if (dmy) {
            var ts = new Date(
                parseInt(dmy[3], 10),
                parseInt(dmy[2], 10) - 1,
                parseInt(dmy[1], 10),
                parseInt(dmy[4] || '0', 10),
                parseInt(dmy[5] || '0', 10)
            ).getTime();
            if (!isNaN(ts)) return { type: 'number', val: ts };
        }

        // 2. Indonesian / English month date (24 Okt 2026, 05 Des 2026)
        var months = {
            jan: 0, feb: 1, mar: 2, apr: 3, mei: 4, may: 4, jun: 5,
            jul: 6, agu: 7, aug: 7, sep: 8, okt: 9, oct: 9, nop: 10, nov: 10, des: 11, dec: 11
        };
        var dMonY = str.match(/^(\d{1,2})\s+([A-Za-z]{3,})\s+(\d{4})(?:[,\s]+(\d{1,2}):(\d{2}))?/);
        if (dMonY) {
            var mKey = dMonY[2].toLowerCase().substring(0, 3);
            if (months[mKey] !== undefined) {
                var ts2 = new Date(
                    parseInt(dMonY[3], 10),
                    months[mKey],
                    parseInt(dMonY[1], 10),
                    parseInt(dMonY[4] || '0', 10),
                    parseInt(dMonY[5] || '0', 10)
                ).getTime();
                if (!isNaN(ts2)) return { type: 'number', val: ts2 };
            }
        }

        // 3. Indonesian currency: Rp 1.250.000 or Rp 1.250.000,50
        var rpMatch = str.match(/^rp\s*(-?\d[\d.]*(?:,\d+)?)/i);
        if (rpMatch) {
            var rpNum = parseFloat(rpMatch[1].replace(/\./g, '').replace(',', '.'));
            if (!isNaN(rpNum)) return { type: 'number', val: rpNum };
        }

        // 4. Thousand-separated integers like 1.250 or 12.345.678
        if (/^-?\d{1,3}(\.\d{3})+$/.test(str)) {
            var intVal = parseInt(str.replace(/\./g, ''), 10);
            if (!isNaN(intVal)) return { type: 'number', val: intVal };
        }

        // 5. Generic prefix numbers (#42, Ke-2, 85.5%, 4/10, +12.5)
        var stripped = str.replace(/^(#|ke[-\s]*)/i, '').replace(/\s*(%|wib|orang|peserta|soal|modul|materi|data|paket|kali|submission|menit|mnt)\b.*$/i, '').trim();
        if (/^[+-]?\d+([.,]\d+)?$/.test(stripped)) {
            var gNum = parseFloat(stripped.replace(',', '.'));
            if (!isNaN(gNum)) return { type: 'number', val: gNum };
        }

        return { type: 'string', val: str.toLowerCase() };
    }

    function detectTableTitle(table) {
        var explicit = table.getAttribute('data-ws-title') || table.getAttribute('data-export-title');
        if (explicit && explicit.trim()) return explicit.trim();

        var panel = table.closest('.wsp-panel, .card, .workspace-panel, .ws-section-card, .wsh-panel');
        if (panel) {
            var heading = panel.querySelector('.wsp-panel__title, .wsh-panel__title, h2, h3, h4, h5, .card-title');
            if (heading && heading.textContent.trim()) {
                return heading.textContent.replace(/\s+/g, ' ').trim();
            }
        }
        var heroTitle = document.querySelector('.wsp-hero__title, .ws-page-header h1, .workspace-breadcrumb h2');
        return heroTitle ? heroTitle.textContent.replace(/\s+/g, ' ').trim() : 'Data Tabel Workspace';
    }

    function exportTableToCSV(table, headers, visibleRows, exportableCols, title) {
        var csvLines = [];
        csvLines.push(exportableCols.map(function (colIdx) {
            return '"' + (headers[colIdx] || '').replace(/"/g, '""') + '"';
        }).join(','));

        visibleRows.forEach(function (tr) {
            var cells = tr.querySelectorAll('td, th');
            csvLines.push(exportableCols.map(function (colIdx) {
                var text = cleanCellText(cells[colIdx]);
                if (text && /^[=+\-@\t\r]/.test(text)) {
                    text = "'" + text;
                }
                return '"' + text.replace(/"/g, '""') + '"';
            }).join(','));
        });

        var csvContent = '\uFEFF' + csvLines.join('\r\n');
        var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        var slug = title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'workspace-data';
        var dateStr = new Date().toISOString().slice(0, 10);
        link.setAttribute('href', url);
        link.setAttribute('download', slug + '-' + dateStr + '.csv');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    function exportTableToPDF(table, headers, visibleRows, exportableCols, title) {
        var now = new Date();
        var monthsId = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        var pad2 = function (n) { return (n < 10 ? '0' : '') + n; };
        var printedAt = pad2(now.getDate()) + ' ' + (monthsId[now.getMonth()] || '') + ' ' + now.getFullYear() + ', ' + pad2(now.getHours()) + '.' + pad2(now.getMinutes()) + ' WIB';

        var thHtml = '<th style="width:32px;text-align:center;">No</th>';
        exportableCols.forEach(function (colIdx) {
            thHtml += '<th>' + escapeHtml(headers[colIdx] || '') + '</th>';
        });

        var trHtml = '';
        visibleRows.forEach(function (tr, idx) {
            var cells = tr.querySelectorAll('td, th');
            trHtml += '<tr><td style="text-align:center;">' + (idx + 1) + '</td>';
            exportableCols.forEach(function (colIdx) {
                var txt = cleanCellText(cells[colIdx]);
                trHtml += '<td>' + (escapeHtml(txt) || '-') + '</td>';
            });
            trHtml += '</tr>';
        });

        var html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">' +
            '<title>Cetak PDF A4 - ' + escapeHtml(title) + '</title>' +
            '<style>' +
            'body{font-family:Arial,Helvetica,sans-serif;color:#111827;background:#f1f5f9;margin:0;padding:16px;font-size:9.5pt;}' +
            '.pdf-toolbar{max-width:210mm;margin:0 auto 12px;background:#fff;padding:10px 14px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.06);display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;}' +
            '.pdf-btn{border:1px solid #cbd5e1;background:#fff;color:#0f172a;padding:6px 12px;border-radius:999px;font-size:8.5pt;font-weight:600;cursor:pointer;}' +
            '.pdf-btn.active{background:#082f5c;color:#fff;border-color:#082f5c;}' +
            '.pdf-btn.print{background:#0c5aa6;color:#fff;border-color:#0c5aa6;}' +
            '.pdf-sheet{max-width:210mm;margin:0 auto;background:#fff;padding:12mm;border-radius:8px;box-shadow:0 4px 16px rgba(0,0,0,.07);box-sizing:border-box;}' +
            '.kop{text-align:center;border-bottom:3px double #082f5c;padding-bottom:8px;margin-bottom:12px;}' +
            '.kop h4{margin:0;font-size:9.5pt;font-weight:700;color:#334155;letter-spacing:.5px;text-transform:uppercase;}' +
            '.kop h2{margin:3px 0;font-size:12pt;font-weight:800;color:#082f5c;text-transform:uppercase;}' +
            '.kop p{margin:2px 0 0;font-size:8pt;color:#475569;}' +
            '.meta{display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:8px;font-size:9pt;}' +
            '.meta h3{margin:0;font-size:10.5pt;color:#082f5c;}' +
            'table{width:100%;border-collapse:collapse;margin-top:6px;table-layout:auto;}' +
            'th,td{border:1px solid #94a3b8;padding:5px 6px;font-size:8pt;line-height:1.3;text-align:left;vertical-align:top;word-break:break-word;overflow-wrap:anywhere;}' +
            'th{background:#082f5c;color:#fff;font-weight:700;-webkit-print-color-adjust:exact;print-color-adjust:exact;}' +
            'tr{break-inside:avoid;page-break-inside:avoid;}' +
            'thead{display:table-header-group;}' +
            'tr:nth-child(even) td{background:#f8fafc;-webkit-print-color-adjust:exact;print-color-adjust:exact;}' +
            '@media print{body{background:#fff;padding:0;margin:0;}.no-print{display:none!important;}.pdf-sheet{max-width:100%!important;padding:0!important;box-shadow:none!important;border-radius:0!important;}}' +
            '</style>' +
            '<style id="wspOrientationStyle">@page{size:A4 portrait;margin:12mm;}</style>' +
            '</head><body>' +
            '<div class="pdf-toolbar no-print">' +
            '<div style="display:flex;gap:6px;align-items:center;">' +
            '<span style="font-size:8.5pt;color:#475569;font-weight:600;">Orientasi:</span>' +
            '<button type="button" class="pdf-btn active" id="btnPort" onclick="setWspOrient(\'portrait\')">A4 Portrait</button>' +
            '<button type="button" class="pdf-btn" id="btnLand" onclick="setWspOrient(\'landscape\')">A4 Landscape</button>' +
            '</div>' +
            '<button type="button" class="pdf-btn print" onclick="window.print()">Cetak / Simpan PDF (A4)</button>' +
            '</div>' +
            '<div class="pdf-sheet" id="wspPdfSheet">' +
            '<div class="kop">' +
            '<h4>Pemerintah Provinsi Lampung</h4>' +
            '<h2>Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung</h2>' +
            '<p>Portal BegawiPengadaan &bull; Dicetak pada: ' + escapeHtml(printedAt) + '</p>' +
            '</div>' +
            '<div class="meta"><div><h3>' + escapeHtml(title) + '</h3></div><div>Total: <strong>' + visibleRows.length + ' Data</strong></div></div>' +
            '<table><thead><tr>' + thHtml + '</tr></thead><tbody>' + trHtml + '</tbody></table>' +
            '</div>' +
            '<script>' +
            'function setWspOrient(mode){' +
            'var st=document.getElementById("wspOrientationStyle");' +
            'var sh=document.getElementById("wspPdfSheet");' +
            'var bp=document.getElementById("btnPort");var bl=document.getElementById("btnLand");' +
            'if(st){st.textContent="@page{size:A4 "+(mode==="landscape"?"landscape":"portrait")+";margin:12mm;}";}' +
            'if(sh){sh.style.maxWidth=(mode==="landscape"?"297mm":"210mm");}' +
            'if(bp)bp.classList.toggle("active",mode!=="landscape");' +
            'if(bl)bl.classList.toggle("active",mode==="landscape");' +
            '}' +
            'window.onload=function(){setTimeout(function(){window.print();},250);};<\/script>' +
            '</body></html>';

        var win = window.open('', '_blank');
        if (win) {
            win.document.open();
            win.document.write(html);
            win.document.close();
        } else {
            var blockMsg = 'Browser memblokir jendela pratinjau cetak PDF. Mohon izinkan pop-up untuk situs ini lalu coba lagi.';
            if (window.BegawiModal && typeof window.BegawiModal.warning === 'function') {
                window.BegawiModal.warning(blockMsg, 'Pop-up Cetak PDF Terblokir');
            } else {
                alert(blockMsg);
            }
        }
    }

    function extractCellFilterValues(cell) {
        if (!cell) return [];
        var vals = [];
        var badges = cell.querySelectorAll('.badge, .wsp-badge-code');
        if (badges.length > 0) {
            badges.forEach(function (b) {
                var txt = (b.textContent || '').replace(/\s+/g, ' ').trim();
                if (txt && txt.length >= 2 && txt.length <= 40 && !/^\d+(\.\d+)?$/.test(txt)) {
                    vals.push(txt);
                }
            });
        }
        if (vals.length === 0) {
            var raw = cleanCellText(cell);
            if (raw && raw !== '-' && raw !== '–' && raw.length >= 2 && raw.length <= 42) {
                vals.push(raw);
            }
        }
        return vals;
    }

    function initWsSmartTables() {
        var contentArea = document.querySelector('.workspace-content, .workspace-shell');
        if (!contentArea) return;

        var tables = contentArea.querySelectorAll('table');
        tables.forEach(function (table) {
            if (table.dataset.wsSmartTableInitialized === 'true') return;
            if (table.classList.contains('ws-no-datatable') ||
                table.classList.contains('ws-print-table') ||
                table.classList.contains('transcript-table') ||
                table.classList.contains('table-roster')) {
                return;
            }
            if (table.closest('.modal')) return;

            var thead = table.querySelector('thead');
            var tbody = table.querySelector('tbody');
            if (!thead || !tbody) return;

            var headerCells = Array.prototype.slice.call(thead.querySelectorAll('tr:first-child > th, tr:first-child > td'));
            if (headerCells.length < 2) return;

            // Collect primary rows & keep any sibling tr.collapse paired with its primary row
            var rawBodyRows = Array.prototype.slice.call(tbody.querySelectorAll(':scope > tr'));
            var dataRows = [];
            for (var r = 0; r < rawBodyRows.length; r++) {
                var tr = rawBodyRows[r];
                if (tr.classList.contains('collapse')) {
                    if (dataRows.length > 0) {
                        dataRows[dataRows.length - 1]._wsCollapsePartner = tr;
                    }
                    continue;
                }
                var tds = tr.querySelectorAll('td');
                if (tds.length === 1 && parseInt(tds[0].getAttribute('colspan') || '1', 10) > 1) {
                    continue;
                }
                if (tds.length > 0) {
                    dataRows.push(tr);
                }
            }

            if (dataRows.length === 0) {
                table.dataset.wsSmartTableInitialized = 'true';
                return;
            }

            table.dataset.wsSmartTableInitialized = 'true';
            table.classList.add('ws-datatable');

            var headers = headerCells.map(function (th) {
                return (th.textContent || '').replace(/\s+/g, ' ').trim();
            });

            // All data columns (except checkbox-only & action buttons) are sortable and exportable
            var sortableCols = [];
            var exportableCols = [];
            headerCells.forEach(function (th, idx) {
                var label = headers[idx].toLowerCase();
                var hasCheckbox = !!th.querySelector('input[type="checkbox"]');
                var isNoSort = th.getAttribute('data-nosort') === '1' || th.classList.contains('no-sort');
                var isActionCol = (label === 'aksi' || label === 'aksi cepat' || label === 'aksi manajemen' || label === 'tindakan' || label === 'action' || label === 'opsi');
                if (!hasCheckbox && !isActionCol && !isNoSort) {
                    sortableCols.push(idx);
                }
                if (!hasCheckbox && !isActionCol && !th.classList.contains('no-export') && label !== '') {
                    exportableCols.push(idx);
                }
            });

            // Auto-detect up to 2 categorical Filter Show columns (kategori/type/status/jenis/metode/dll)
            var filterKeywordRegex = /(status|kategori|type|tipe|jenis|metode|peran|role|risiko|zona|kelulusan|review|diff|format|program|kelas|bidang|pelaksanaan)/i;
            var filterConfigs = [];
            if (dataRows.length >= 2) {
                var candidateCols = [];
                sortableCols.forEach(function (colIdx) {
                    var th = headerCells[colIdx];
                    if (th && (th.getAttribute('data-nofilter') === '1' || th.classList.contains('no-filter'))) return;
                    var hdr = headers[colIdx] || '';
                    if (!hdr || hdr === '#' || /^no\.?$/i.test(hdr)) return;

                    var valueMap = {};
                    var badgeHits = 0;
                    dataRows.forEach(function (tr) {
                        var cell = tr.querySelectorAll('td, th')[colIdx];
                        if (!cell) return;
                        if (cell.querySelector('.badge')) badgeHits++;
                        extractCellFilterValues(cell).forEach(function (v) {
                            valueMap[v] = (valueMap[v] || 0) + 1;
                        });
                    });

                    var keys = Object.keys(valueMap);
                    var isKeywordCol = filterKeywordRegex.test(hdr);
                    if (keys.length >= 2 && keys.length <= 25 && (isKeywordCol || badgeHits >= Math.ceil(dataRows.length * 0.4))) {
                        candidateCols.push({
                            colIdx: colIdx,
                            label: hdr,
                            priority: (isKeywordCol ? 10 : 0) + (badgeHits > 0 ? 5 : 0) - keys.length * 0.1,
                            options: keys.sort(),
                            counts: valueMap
                        });
                    }
                });

                candidateCols.sort(function (a, b) { return b.priority - a.priority; });
                filterConfigs = candidateCols.slice(0, 2);
            }

            // Fallback: scan general badges if no column header matched
            if (filterConfigs.length === 0 && dataRows.length >= 2) {
                var fallbackMap = {};
                dataRows.forEach(function (tr) {
                    tr.querySelectorAll('.badge').forEach(function (b) {
                        var t = (b.textContent || '').replace(/\s+/g, ' ').trim();
                        if (t && t.length >= 2 && t.length <= 32 && !/^\d+$/.test(t) && !/^#/.test(t)) {
                            fallbackMap[t] = (fallbackMap[t] || 0) + 1;
                        }
                    });
                });
                var fbKeys = Object.keys(fallbackMap).sort();
                if (fbKeys.length >= 2 && fbKeys.length <= 25) {
                    filterConfigs.push({
                        colIdx: -1,
                        label: 'Status / Kategori',
                        options: fbKeys,
                        counts: fallbackMap
                    });
                }
            }

            var attrSize = parseInt(table.getAttribute('data-page-size') || '10', 10);
            var allowedSizes = [10, 15, 25, 50, 100, 500, 999999];
            var defaultPageSize = allowedSizes.indexOf(attrSize) !== -1 ? attrSize : 10;

            var state = {
                search: '',
                colFilters: {}, // { colIdxStr: selectedLowerValue }
                pageSize: defaultPageSize,
                currentPage: 1,
                sortStack: [] // [{ colIdx, dir }]
            };

            dataRows.forEach(function (tr, i) {
                tr.dataset.wsOrigIndex = String(i);
            });

            // Enable sorting on ALL sortable columns
            headerCells.forEach(function (th, colIdx) {
                if (sortableCols.indexOf(colIdx) === -1) return;
                th.classList.add('ws-sortable-th');
                th.setAttribute('title', 'Urutkan kolom ini (Shift+Klik multi-kolom)');

                var icon = document.createElement('i');
                icon.className = 'fas fa-sort ws-sort-icon';
                th.appendChild(icon);

                var orderBadge = document.createElement('span');
                orderBadge.className = 'ws-sort-order-badge d-none';
                th.appendChild(orderBadge);

                th.addEventListener('click', function (ev) {
                    if (ev.target && ev.target.closest('input, button, a, select')) return;
                    var existingIdx = -1;
                    for (var i = 0; i < state.sortStack.length; i++) {
                        if (state.sortStack[i].colIdx === colIdx) {
                            existingIdx = i;
                            break;
                        }
                    }

                    if (ev.shiftKey) {
                        if (existingIdx === -1) {
                            state.sortStack.push({ colIdx: colIdx, dir: 'asc' });
                        } else if (state.sortStack[existingIdx].dir === 'asc') {
                            state.sortStack[existingIdx].dir = 'desc';
                        } else {
                            state.sortStack.splice(existingIdx, 1);
                        }
                    } else {
                        var defDir = th.getAttribute('data-default-sort-dir') || 'asc';
                        if (existingIdx !== -1 && state.sortStack.length === 1) {
                            if (state.sortStack[0].dir === defDir) {
                                state.sortStack[0].dir = (defDir === 'asc' ? 'desc' : 'asc');
                            } else {
                                state.sortStack = [];
                            }
                        } else {
                            state.sortStack = [{ colIdx: colIdx, dir: defDir }];
                        }
                    }

                    updateSortUI();
                    state.currentPage = 1;
                    refreshTable();
                });
            });

            // Build Toolbar: Cari Data, Filter Show, Sort Mobile, Show 10/25/50/100/500/Semua Data, Export CSV & PDF
            var toolbar = document.createElement('div');
            toolbar.className = 'ws-dt-toolbar no-print';

            var leftBar = document.createElement('div');
            leftBar.className = 'ws-dt-toolbar-left';

            var searchWrap = document.createElement('div');
            searchWrap.className = 'ws-dt-search-wrap';
            searchWrap.innerHTML = '<i class="fas fa-search"></i>';
            var searchInput = document.createElement('input');
            searchInput.type = 'search';
            searchInput.className = 'ws-dt-search-input';
            searchInput.placeholder = 'Cari data...';
            searchInput.setAttribute('aria-label', 'Cari data tabel');
            searchWrap.appendChild(searchInput);
            leftBar.appendChild(searchWrap);

            // Render Filter Show selects
            var filterSelectBindings = [];
            filterConfigs.forEach(function (cfg) {
                var sel = document.createElement('select');
                sel.className = 'ws-dt-select ws-dt-filter-select';
                sel.title = 'Filter ' + cfg.label;
                sel.setAttribute('aria-label', 'Filter ' + cfg.label);

                var defOpt = document.createElement('option');
                defOpt.value = '';
                defOpt.textContent = 'Semua ' + cfg.label;
                sel.appendChild(defOpt);

                cfg.options.forEach(function (optVal) {
                    var o = document.createElement('option');
                    o.value = optVal.toLowerCase();
                    o.dataset.rawLabel = optVal;
                    o.textContent = optVal + ' (' + cfg.counts[optVal] + ')';
                    sel.appendChild(o);
                });

                sel.addEventListener('change', function () {
                    state.colFilters[String(cfg.colIdx)] = sel.value;
                    state.currentPage = 1;
                    refreshTable();
                });

                filterSelectBindings.push({ cfg: cfg, sel: sel });
                leftBar.appendChild(sel);
            });

            function recomputeFilterSelectCounts() {
                if (filterSelectBindings.length === 0) return;
                filterSelectBindings.forEach(function (binding) {
                    var cfg = binding.cfg;
                    var counts = {};
                    dataRows.forEach(function (tr) {
                        if (tr.dataset.wsExtHidden === '1') return;
                        if (cfg.colIdx === -1) {
                            tr.querySelectorAll('.badge').forEach(function (b) {
                                var t = (b.textContent || '').replace(/\s+/g, ' ').trim();
                                if (t && t.length >= 2 && t.length <= 32 && !/^\d+$/.test(t) && !/^#/.test(t)) {
                                    counts[t] = (counts[t] || 0) + 1;
                                }
                            });
                        } else {
                            var cell = tr.querySelectorAll('td, th')[cfg.colIdx];
                            if (cell) {
                                extractCellFilterValues(cell).forEach(function (v) {
                                    counts[v] = (counts[v] || 0) + 1;
                                });
                            }
                        }
                    });
                    Array.from(binding.sel.options).forEach(function (opt) {
                        if (!opt.value) return;
                        var lbl = opt.dataset.rawLabel || opt.textContent;
                        var cnt = counts[lbl] || 0;
                        opt.textContent = lbl + ' (' + cnt + ')';
                    });
                });
            }

            // Mobile Sort selector (since thead is hidden on <768px card view)
            var mobSortSelect = document.createElement('select');
            mobSortSelect.className = 'ws-dt-select ws-dt-mob-sort';
            mobSortSelect.title = 'Urutkan kolom';
            mobSortSelect.setAttribute('aria-label', 'Urutkan kolom');
            var mobDef = document.createElement('option');
            mobDef.value = '';
            mobDef.textContent = 'Urutkan: Default';
            mobSortSelect.appendChild(mobDef);
            sortableCols.forEach(function (colIdx) {
                var hName = headers[colIdx] || ('Kolom ' + (colIdx + 1));
                var optAsc = document.createElement('option');
                optAsc.value = colIdx + ':asc';
                optAsc.textContent = hName + ' (A-Z / Kecil)';
                mobSortSelect.appendChild(optAsc);

                var optDesc = document.createElement('option');
                optDesc.value = colIdx + ':desc';
                optDesc.textContent = hName + ' (Z-A / Besar)';
                mobSortSelect.appendChild(optDesc);
            });
            mobSortSelect.addEventListener('change', function () {
                var v = mobSortSelect.value;
                if (!v) {
                    state.sortStack = [];
                } else {
                    var parts = v.split(':');
                    state.sortStack = [{ colIdx: parseInt(parts[0], 10), dir: parts[1] }];
                }
                updateSortUI();
                state.currentPage = 1;
                refreshTable();
            });

            var rightBar = document.createElement('div');
            rightBar.className = 'ws-dt-toolbar-right';
            rightBar.appendChild(mobSortSelect);

            // Row Count selector: 10 / 25 / 50 / 100 / 500 / Semua Data
            var pageSizeSelect = document.createElement('select');
            pageSizeSelect.className = 'ws-dt-select';
            pageSizeSelect.title = 'Jumlah data yang ditampilkan';
            pageSizeSelect.setAttribute('aria-label', 'Jumlah data yang ditampilkan');
            allowedSizes.forEach(function (sz) {
                var opt = document.createElement('option');
                opt.value = String(sz);
                opt.textContent = sz === 999999 ? 'Semua Data' : sz + ' Data';
                if (sz === defaultPageSize) opt.selected = true;
                pageSizeSelect.appendChild(opt);
            });
            rightBar.appendChild(pageSizeSelect);

            var csvBtn = document.createElement('button');
            csvBtn.type = 'button';
            csvBtn.className = 'ws-dt-export-btn ws-dt-export-btn--csv';
            csvBtn.title = 'Ekspor ke CSV';
            csvBtn.innerHTML = '<i class="fas fa-file-csv text-success"></i> <span>CSV</span>';
            rightBar.appendChild(csvBtn);

            var pdfBtn = document.createElement('button');
            pdfBtn.type = 'button';
            pdfBtn.className = 'ws-dt-export-btn ws-dt-export-btn--pdf';
            pdfBtn.title = 'Ekspor / Cetak PDF';
            pdfBtn.innerHTML = '<i class="fas fa-file-pdf text-danger"></i> <span>PDF</span>';
            rightBar.appendChild(pdfBtn);

            toolbar.appendChild(leftBar);
            toolbar.appendChild(rightBar);

            // Wrap tableContainer inside unified card shell (.ws-dt-shell) or insert toolbar + footer cleanly
            var tableContainer = table.closest('.table-responsive') || table;
            tableContainer.classList.add('ws-dt-table-wrap');
            tableContainer.parentNode.insertBefore(toolbar, tableContainer);

            // Remove old card pagination if present
            var parentPaginated = table.closest('.ws-paginated-container');
            if (parentPaginated) {
                var oldCtrl = parentPaginated.querySelector('.ws-pagination-controls');
                if (oldCtrl) oldCtrl.remove();
                parentPaginated.dataset.wsPaginationInitialized = 'true';
            }

            // Build Footer Pagination Bar
            var footer = document.createElement('div');
            footer.className = 'ws-dt-footer no-print';

            var infoEl = document.createElement('span');
            infoEl.className = 'ws-page-info small text-muted fw-medium';

            var navEl = document.createElement('div');
            navEl.className = 'ws-page-nav d-flex align-items-center gap-1';

            var prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'ws-page-btn ws-page-btn-nav';
            prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
            prevBtn.title = 'Sebelumnya';

            var pagesWrap = document.createElement('span');
            pagesWrap.className = 'd-inline-flex gap-1 align-items-center flex-wrap';

            var nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'ws-page-btn ws-page-btn-nav';
            nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
            nextBtn.title = 'Berikutnya';

            navEl.appendChild(prevBtn);
            navEl.appendChild(pagesWrap);
            navEl.appendChild(nextBtn);
            footer.appendChild(infoEl);
            footer.appendChild(navEl);
            tableContainer.parentNode.insertBefore(footer, tableContainer.nextSibling);

            // Empty search result row
            var emptyFilterRow = document.createElement('tr');
            emptyFilterRow.className = 'ws-dt-empty-row';
            emptyFilterRow.style.display = 'none';
            var emptyTd = document.createElement('td');
            emptyTd.colSpan = headerCells.length;
            emptyTd.className = 'text-center py-4 text-muted small';
            emptyTd.innerHTML = '<i class="fas fa-search me-1"></i> Tidak ada data yang cocok dengan pencarian atau filter.';
            emptyFilterRow.appendChild(emptyTd);
            tbody.appendChild(emptyFilterRow);

            function updateSortUI() {
                headerCells.forEach(function (th, colIdx) {
                    var iconEl = th.querySelector('.ws-sort-icon');
                    var badgeEl = th.querySelector('.ws-sort-order-badge');
                    if (!iconEl) return;

                    var entry = null;
                    var orderNum = 0;
                    for (var i = 0; i < state.sortStack.length; i++) {
                        if (state.sortStack[i].colIdx === colIdx) {
                            entry = state.sortStack[i];
                            orderNum = i + 1;
                            break;
                        }
                    }

                    if (!entry) {
                        th.removeAttribute('data-sort-dir');
                        iconEl.className = 'fas fa-sort ws-sort-icon';
                        if (badgeEl) badgeEl.classList.add('d-none');
                    } else {
                        th.setAttribute('data-sort-dir', entry.dir);
                        iconEl.className = entry.dir === 'asc'
                            ? 'fas fa-sort-up ws-sort-icon'
                            : 'fas fa-sort-down ws-sort-icon';
                        if (badgeEl) {
                            if (state.sortStack.length > 1) {
                                badgeEl.textContent = String(orderNum);
                                badgeEl.classList.remove('d-none');
                            } else {
                                badgeEl.classList.add('d-none');
                            }
                        }
                    }
                });

                if (mobSortSelect) {
                    if (state.sortStack.length === 1) {
                        mobSortSelect.value = state.sortStack[0].colIdx + ':' + state.sortStack[0].dir;
                    } else if (state.sortStack.length === 0) {
                        mobSortSelect.value = '';
                    }
                }
            }

            var currentFilteredRows = dataRows.slice();

            function refreshTable() {
                var q = state.search.toLowerCase().trim();
                var activeFilterKeys = Object.keys(state.colFilters).filter(function (k) {
                    return state.colFilters[k] !== '';
                });

                // 1. Filter
                currentFilteredRows = dataRows.filter(function (tr) {
                    if (tr.dataset.wsExtHidden === '1') return false;
                    if (q !== '') {
                        var rowTxt = (tr.textContent || '').toLowerCase();
                        if (rowTxt.indexOf(q) === -1) return false;
                    }
                    for (var f = 0; f < activeFilterKeys.length; f++) {
                        var colKey = activeFilterKeys[f];
                        var expected = state.colFilters[colKey];
                        var cIdx = parseInt(colKey, 10);
                        var matched = false;
                        if (cIdx === -1) {
                            tr.querySelectorAll('.badge').forEach(function (b) {
                                if ((b.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase() === expected) matched = true;
                            });
                        } else {
                            var cell = tr.querySelectorAll('td, th')[cIdx];
                            if (cell) {
                                extractCellFilterValues(cell).forEach(function (v) {
                                    if (v.toLowerCase() === expected) matched = true;
                                });
                            }
                        }
                        if (!matched) return false;
                    }
                    return true;
                });

                // 2. Sort
                if (state.sortStack.length > 0) {
                    currentFilteredRows.sort(function (rowA, rowB) {
                        var cellsA = rowA.querySelectorAll('td, th');
                        var cellsB = rowB.querySelectorAll('td, th');

                        for (var s = 0; s < state.sortStack.length; s++) {
                            var sortItem = state.sortStack[s];
                            var cIdx = sortItem.colIdx;
                            var dirMult = sortItem.dir === 'asc' ? 1 : -1;

                            var cellA = cellsA[cIdx];
                            var cellB = cellsB[cIdx];

                            var valA = cellA ? (cellA.getAttribute('data-order') || cellA.getAttribute('data-sort') || cellA.getAttribute('data-value') || cleanCellText(cellA)) : '';
                            var valB = cellB ? (cellB.getAttribute('data-order') || cellB.getAttribute('data-sort') || cellB.getAttribute('data-value') || cleanCellText(cellB)) : '';

                            var parsedA = parseSortableValue(valA);
                            var parsedB = parseSortableValue(valB);

                            if (parsedA.val === parsedB.val) continue;
                            if (parsedA.type === 'empty') return 1;
                            if (parsedB.type === 'empty') return -1;

                            if (parsedA.type === 'number' && parsedB.type === 'number') {
                                return (parsedA.val - parsedB.val) * dirMult;
                            }
                            return String(parsedA.val).localeCompare(String(parsedB.val), 'id', { numeric: true }) * dirMult;
                        }
                        return parseInt(rowA.dataset.wsOrigIndex, 10) - parseInt(rowB.dataset.wsOrigIndex, 10);
                    });
                } else {
                    currentFilteredRows.sort(function (rowA, rowB) {
                        return parseInt(rowA.dataset.wsOrigIndex, 10) - parseInt(rowB.dataset.wsOrigIndex, 10);
                    });
                }

                // Re-append in sorted order, keeping any collapse partner immediately following its row
                currentFilteredRows.forEach(function (tr) {
                    tbody.insertBefore(tr, emptyFilterRow);
                    if (tr._wsCollapsePartner) {
                        tbody.insertBefore(tr._wsCollapsePartner, emptyFilterRow);
                    }
                });

                dataRows.forEach(function (tr) {
                    tr.style.display = 'none';
                    if (tr._wsCollapsePartner) {
                        tr._wsCollapsePartner.classList.remove('show');
                        tr._wsCollapsePartner.style.display = 'none';
                    }
                });

                var totalFiltered = currentFilteredRows.length;
                if (totalFiltered === 0) {
                    emptyFilterRow.style.display = '';
                    infoEl.textContent = '0 dari ' + dataRows.length + ' data';
                    prevBtn.disabled = true;
                    nextBtn.disabled = true;
                    pagesWrap.innerHTML = '';
                    return;
                }

                emptyFilterRow.style.display = 'none';

                var totalPages = Math.max(1, Math.ceil(totalFiltered / state.pageSize));
                if (state.currentPage > totalPages) state.currentPage = totalPages;
                if (state.currentPage < 1) state.currentPage = 1;

                var startIdx = (state.currentPage - 1) * state.pageSize;
                var endIdx = Math.min(startIdx + state.pageSize, totalFiltered);

                for (var i = startIdx; i < endIdx; i++) {
                    var visibleTr = currentFilteredRows[i];
                    visibleTr.style.display = '';
                    if (visibleTr._wsCollapsePartner) {
                        visibleTr._wsCollapsePartner.style.display = '';
                    }
                }

                infoEl.textContent = 'Menampilkan ' + (startIdx + 1) + '–' + endIdx + ' dari ' + totalFiltered + ' data' +
                    (totalFiltered < dataRows.length ? ' (difilter dari ' + dataRows.length + ')' : '');

                prevBtn.disabled = (state.currentPage <= 1);
                nextBtn.disabled = (state.currentPage >= totalPages);

                pagesWrap.innerHTML = '';
                for (var p = 1; p <= totalPages; p++) {
                    if (totalPages > 7 && p > 2 && p < totalPages - 1 && Math.abs(p - state.currentPage) > 1) {
                        if (p === 3 || p === totalPages - 2) {
                            var dots = document.createElement('span');
                            dots.className = 'px-1 text-muted small';
                            dots.textContent = '...';
                            pagesWrap.appendChild(dots);
                        }
                        continue;
                    }
                    var pBtn = document.createElement('button');
                    pBtn.type = 'button';
                    pBtn.className = 'ws-page-btn' + (p === state.currentPage ? ' active' : '');
                    pBtn.textContent = String(p);
                    (function (targetP) {
                        pBtn.addEventListener('click', function (ev) {
                            ev.preventDefault();
                            state.currentPage = targetP;
                            refreshTable();
                        });
                    })(p);
                    pagesWrap.appendChild(pBtn);
                }
            }

            searchInput.addEventListener('input', function () {
                state.search = searchInput.value;
                state.currentPage = 1;
                refreshTable();
            });

            pageSizeSelect.addEventListener('change', function () {
                state.pageSize = parseInt(pageSizeSelect.value, 10) || 10;
                state.currentPage = 1;
                refreshTable();
            });

            prevBtn.addEventListener('click', function (ev) {
                ev.preventDefault();
                if (state.currentPage > 1) {
                    state.currentPage--;
                    refreshTable();
                }
            });

            nextBtn.addEventListener('click', function (ev) {
                ev.preventDefault();
                state.currentPage++;
                refreshTable();
            });

            csvBtn.addEventListener('click', function () {
                exportTableToCSV(table, headers, currentFilteredRows, exportableCols, detectTableTitle(table));
            });

            pdfBtn.addEventListener('click', function () {
                exportTableToPDF(table, headers, currentFilteredRows, exportableCols, detectTableTitle(table));
            });

            table.addEventListener('ws:refresh', function () {
                state.currentPage = 1;
                recomputeFilterSelectCounts();
                refreshTable();
            });

            refreshTable();
        });
    }

    /* ==========================================================================
       PART 3: CLICKABLE USER PROFILE MODAL POP-UP
       ========================================================================== */
    function openUserProfileModal(userId) {
        var modalEl   = document.getElementById('wsUserProfileModal');
        var bodyEl    = document.getElementById('wsUserProfileModalBody');
        var avatarEl  = document.getElementById('wsUpmAvatar');
        var titleEl   = document.getElementById('wsUserProfileModalLabel');
        var subEl     = document.getElementById('wsUpmSubhead');
        var adminEl   = document.getElementById('wsUpmAdminLink');
        if (!modalEl || !bodyEl || typeof bootstrap === 'undefined') return;

        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        if (titleEl) titleEl.textContent = 'Detail Profil Pengguna';
        if (subEl) subEl.textContent = 'Mengambil informasi profil...';
        if (avatarEl) avatarEl.textContent = '...';
        if (adminEl) adminEl.classList.add('d-none');

        bodyEl.innerHTML =
            '<div class="text-center py-5 text-muted">' +
            '  <div class="spinner-border text-primary mb-2" role="status"></div>' +
            '  <p class="small mb-0">Memuat profil pengguna...</p>' +
            '</div>';

        modal.show();

        var baseUrl = window.BEGAWI_WS_USER_PROFILE_BASE || '/workspace/user-profile';
        fetch(baseUrl + '/' + encodeURIComponent(String(userId)), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) { return res.json(); })
            .then(function (payload) {
                if (!payload || !payload.success || !payload.data) {
                    bodyEl.innerHTML = '<div class="alert alert-danger rounded-3 mb-0 small">' +
                        escapeHtml((payload && payload.message) ? payload.message : 'Gagal memuat profil pengguna.') +
                        '</div>';
                    return;
                }

                var d = payload.data;
                var u = d.user || {};
                var loc = d.location || {};
                var stats = d.stats || {};
                var details = d.details || [];

                var initial = (u.name || 'U').trim().charAt(0).toUpperCase() || 'U';
                if (avatarEl) avatarEl.textContent = initial;
                if (titleEl) titleEl.textContent = u.name || 'Pengguna';
                if (subEl) subEl.textContent = '@' + (u.username || '-') + ' • ' + (u.profile_type_label || 'Pengguna');

                if (adminEl) {
                    if (d.admin_detail_url) {
                        adminEl.setAttribute('href', d.admin_detail_url);
                        adminEl.classList.remove('d-none');
                    } else {
                        adminEl.classList.add('d-none');
                    }
                }

                var roleBadges = (u.roles && u.roles.length > 0)
                    ? u.roles.map(function (r) {
                        return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size:11px;">' + escapeHtml(r) + '</span>';
                    }).join(' ')
                    : '<span class="badge bg-light text-secondary border rounded-pill px-2 py-1" style="font-size:11px;">Peserta</span>';

                var toneClass = 'bg-' + (u.status_tone || 'secondary') + '-subtle text-' + (u.status_tone || 'secondary');

                var statHtml =
                    '<div class="ws-upm-stats mb-3">' +
                    '  <div class="ws-upm-stat"><span>Kelas Diikuti</span><strong>' + escapeHtml(stats.enrolled || 0) + '</strong></div>' +
                    '  <div class="ws-upm-stat"><span>Lulus / Selesai</span><strong class="text-success">' + escapeHtml(stats.completed || 0) + '</strong></div>' +
                    '  <div class="ws-upm-stat"><span>Sertifikat</span><strong class="text-primary">' + escapeHtml(stats.certs || 0) + '</strong></div>' +
                    (stats.teaching > 0
                        ? '<div class="ws-upm-stat"><span>Kelas Diampu</span><strong class="text-navy">' + escapeHtml(stats.teaching) + '</strong></div>'
                        : '<div class="ws-upm-stat"><span>Bergabung</span><strong>' + escapeHtml(u.joined_at || '-') + '</strong></div>') +
                    '</div>';

                var detailRowsHtml = details.map(function (item) {
                    return '<div class="ws-upm-kv"><span>' + escapeHtml(item.label) + '</span><strong>' + escapeHtml(item.value || '-') + '</strong></div>';
                }).join('');

                bodyEl.innerHTML =
                    '<div class="d-flex flex-wrap align-items-center gap-2 mb-3">' +
                    '  <span class="badge ' + toneClass + ' rounded-pill px-3 py-1 fw-semibold" style="font-size:11px;">Status: ' + escapeHtml(u.status_label || '-') + '</span>' +
                    '  <span class="badge bg-light text-navy border rounded-pill px-3 py-1 fw-semibold" style="font-size:11px;">' + escapeHtml(u.profile_type_label || 'Umum') + '</span>' +
                    roleBadges +
                    '</div>' +
                    statHtml +
                    '<div class="row g-3">' +
                    '  <div class="col-12 col-md-6">' +
                    '    <div class="bg-white border rounded-3 p-3 h-100">' +
                    '      <div class="small fw-bold text-navy mb-2"><i class="fas fa-id-badge text-primary me-1"></i> Identitas &amp; Kontak</div>' +
                    '      <div class="ws-upm-kv"><span>Email</span><strong>' + escapeHtml(u.email || '-') + '</strong></div>' +
                    '      <div class="ws-upm-kv"><span>No. HP / WA</span><strong>' + escapeHtml(u.phone || '-') + '</strong></div>' +
                    '      <div class="ws-upm-kv"><span>Wilayah</span><strong>' + escapeHtml(loc.region || '-') + '</strong></div>' +
                    '      <div class="ws-upm-kv"><span>Alamat</span><strong>' + escapeHtml(loc.address || '-') + '</strong></div>' +
                    '    </div>' +
                    '  </div>' +
                    '  <div class="col-12 col-md-6">' +
                    '    <div class="bg-white border rounded-3 p-3 h-100">' +
                    '      <div class="small fw-bold text-navy mb-2"><i class="fas fa-briefcase text-primary me-1"></i> Profil Khusus (' + escapeHtml((u.profile_type || 'UMUM').toUpperCase()) + ')</div>' +
                    (detailRowsHtml || '<p class="small text-muted mb-0">Belum ada atribut profil tambahan.</p>') +
                    '    </div>' +
                    '  </div>' +
                    '</div>';
            })
            .catch(function () {
                bodyEl.innerHTML = '<div class="alert alert-danger rounded-3 mb-0 small">Terjadi kesalahan jaringan saat mengambil detail profil pengguna.</div>';
            });
    }

    window.BegawiOpenUserProfile = openUserProfileModal;

    function initUserProfileTriggers() {
        if (document.documentElement.dataset.wsUserTriggerBound === 'true') return;
        document.documentElement.dataset.wsUserTriggerBound = 'true';

        document.addEventListener('click', function (ev) {
            var trigger = ev.target && ev.target.closest ? ev.target.closest('.ws-user-trigger[data-ws-user-id]') : null;
            if (!trigger) return;
            ev.preventDefault();
            var uid = parseInt(trigger.getAttribute('data-ws-user-id') || '0', 10);
            if (uid > 0) {
                openUserProfileModal(uid);
            }
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Enter' && ev.key !== ' ') return;
            var trigger = ev.target && ev.target.closest ? ev.target.closest('.ws-user-trigger[data-ws-user-id]') : null;
            if (!trigger || trigger.tagName === 'BUTTON' || trigger.tagName === 'A') return;
            ev.preventDefault();
            var uid = parseInt(trigger.getAttribute('data-ws-user-id') || '0', 10);
            if (uid > 0) {
                openUserProfileModal(uid);
            }
        });
    }

    /* ==========================================================================
       PART 4: TOOLTIPS, MODAL PORTAL FIX & INITIALIZATION
       ========================================================================== */
    function initWsTooltips() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).forEach(function (el) {
                if (!bootstrap.Tooltip.getInstance(el)) {
                    new bootstrap.Tooltip(el);
                }
            });
        }
    }

    function bootWorkspaceEnhancements() {
        initWsSmartTables();
        initWsPagination();
        initUserProfileTriggers();
        initWsTooltips();
    }

    window.initWsPagination = bootWorkspaceEnhancements;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootWorkspaceEnhancements);
    } else {
        bootWorkspaceEnhancements();
    }

    document.addEventListener('shown.bs.tab', function () {
        bootWorkspaceEnhancements();
    });

    document.addEventListener('show.bs.modal', function (e) {
        if (e.target && e.target.parentElement !== document.body) {
            document.body.appendChild(e.target);
        }
        document.querySelectorAll('.wsp-room-sidebar.is-open, .wsp-cls-rail.is-open, .wsp-drawer-backdrop.is-open').forEach(function (el) {
            el.classList.remove('is-open');
        });
    });
})();
