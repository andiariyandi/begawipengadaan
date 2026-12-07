<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$sectionContent = $sectionContent ?? [];
$cards          = $sectionContent['cards'] ?? [];
$table          = $sectionContent['table'] ?? null;
$items          = $sectionContent['items'] ?? [];
$headers        = $table['headers'] ?? [];
$rows           = $table['rows'] ?? [];
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($sectionContent['title'] ?? 'Operasional') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($sectionContent['description'] ?? 'Pantau verifikasi operasional, kelas, approval, dan laporan kegiatan.') ?>
                </p>
                <?php if (! empty($cards)): ?>
                    <div class="wsp-hero__metrics">
                        <?php foreach ($cards as $card): ?>
                            <span class="wsp-hero__metric"><?= esc($card['title']) ?> <strong><?= esc($card['value']) ?></strong></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.operator.home') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:home-2-bold-duotone"></iconify-icon>
                    <span>Beranda Operasional</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Main Table Panel -->
    <?php if (! empty($table)): ?>
        <?php $hasBulk = ! empty($sectionContent['bulkConfig']); ?>
        <?php if ($hasBulk): ?>
            <form id="wsBulkActionForm" method="POST" action="<?= esc($sectionContent['bulkConfig']['url']) ?>" class="d-none">
                <?= csrf_field() ?>
                <input type="hidden" name="bulk_action" id="wsBulkActionInput" value="">
            </form>
        <?php endif; ?>

        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 class="wsp-panel__title mb-0"><?= esc($sectionContent['tableTitle'] ?? 'Data Operasional') ?></h2>
                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 11px;">
                        <?= count($rows) ?> Data
                    </span>
                </div>

                <?php if ($hasBulk): ?>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span id="wsBulkCountBadge" class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 small d-none">
                            <i class="fas fa-check-square me-1"></i><span id="wsBulkCountNum">0</span> dipilih
                        </span>
                        <?php foreach ($sectionContent['bulkConfig']['actions'] as $bAct): ?>
                            <button type="button" class="btn btn-sm <?= esc($bAct['class'] ?? 'btn-primary') ?> rounded-pill px-3 fw-semibold ws-bulk-trigger-btn d-none" data-action="<?= esc($bAct['action']) ?>" data-label="<?= esc($bAct['label']) ?>">
                                <i class="<?= esc($bAct['icon'] ?? 'fas fa-cog') ?> me-1"></i><?= esc($bAct['label']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                    <thead class="table-light">
                        <tr>
                            <?php foreach ($headers as $header): ?>
                                <th class="small text-uppercase text-muted"><?= $header ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="<?= max(1, count($headers)) ?>" class="text-center py-4 text-muted small">
                                    Belum ada antrean data pada kategori ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $cleanLabels = [];
                            foreach ($headers as $hIdx => $hHtml) {
                                $txt = trim(strip_tags((string) $hHtml));
                                $cleanLabels[$hIdx] = $txt !== '' ? $txt : 'Pilih';
                            }
                            ?>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <?php $lastIdx = count($row) - 1; ?>
                                    <?php foreach ($row as $cIdx => $cell): ?>
                                        <?php
                                        $lbl = $cleanLabels[$cIdx] ?? '';
                                        $isActCol = ($cIdx === $lastIdx && stripos($lbl, 'aksi') !== false);
                                        ?>
                                        <td <?= $lbl !== '' && ! $isActCol ? 'data-label="' . esc($lbl) . '"' : '' ?> class="<?= $isActCol ? 'ws-mob-cell-actions' : '' ?>">
                                            <?= $cell ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($hasBulk): ?>
            <script src="<?= base_url('assets/main/js/begawi-batch-runner.js') ?>?v=<?= file_exists(FCPATH . 'assets/main/js/begawi-batch-runner.js') ? filemtime(FCPATH . 'assets/main/js/begawi-batch-runner.js') : '2.0' ?>"></script>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const selectAll = document.getElementById('wsBulkSelectAll');
                const checkboxes = document.querySelectorAll('.ws-bulk-check');
                const countBadge = document.getElementById('wsBulkCountBadge');
                const countNum = document.getElementById('wsBulkCountNum');
                const triggerBtns = document.querySelectorAll('.ws-bulk-trigger-btn');
                const bulkForm = document.getElementById('wsBulkActionForm');
                const actionInput = document.getElementById('wsBulkActionInput');

                function updateBulkToolbar() {
                    let selected = 0;
                    checkboxes.forEach(function(cb) { if (cb.checked) selected++; });
                    if (countNum) countNum.textContent = selected;

                    if (selected > 0) {
                        if (countBadge) countBadge.classList.remove('d-none');
                        triggerBtns.forEach(function(b) { b.classList.remove('d-none'); });
                    } else {
                        if (countBadge) countBadge.classList.add('d-none');
                        triggerBtns.forEach(function(b) { b.classList.add('d-none'); });
                    }

                    if (selectAll && checkboxes.length > 0) {
                        selectAll.checked = (selected === checkboxes.length);
                        selectAll.indeterminate = (selected > 0 && selected < checkboxes.length);
                    }
                }

                if (selectAll) {
                    selectAll.addEventListener('change', function() {
                        const isChecked = this.checked;
                        checkboxes.forEach(function(cb) { cb.checked = isChecked; });
                        updateBulkToolbar();
                    });
                }

                checkboxes.forEach(function(cb) {
                    cb.addEventListener('change', updateBulkToolbar);
                });

                triggerBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const act = this.getAttribute('data-action');
                        const lbl = this.getAttribute('data-label') || 'Proses';
                        let selected = 0;
                        checkboxes.forEach(function(cb) { if (cb.checked) selected++; });
                        if (selected === 0) return;

                        if (actionInput) actionInput.value = act;
                        const modalType = (act === 'reject') ? 'danger' : 'success';
                        const msg = 'Apakah Anda yakin ingin memproses "' + lbl + '" untuk ' + selected + ' data terpilih sekaligus?';

                        if (window.BegawiModal) {
                            window.BegawiModal.confirm({
                                type: modalType,
                                title: lbl + ' (' + selected + ' Data)',
                                badgeText: 'Operasi Massal',
                                message: msg,
                                detail: 'Seluruh ' + selected + ' antrean terpilih akan diperbarui statusnya dan dicatat ke log audit.',
                                btnText: 'Ya, ' + lbl
                            }).then(function(ok) {
                                if (ok) submitBulk();
                            });
                        } else if (confirm(msg)) {
                            submitBulk();
                        }
                    });
                });

                function submitBulk() {
                    const selectedIds = [];
                    checkboxes.forEach(function(cb) { if (cb.checked) selectedIds.push(parseInt(cb.value, 10)); });
                    if (selectedIds.length === 0) return;

                    const act = actionInput ? actionInput.value : 'approve';
                    const actionLabel = act === 'approve' ? 'Persetujuan' : 'Penolakan';

                    if (typeof BegawiBatchRunner !== 'undefined') {
                        BegawiBatchRunner.start({
                            title: actionLabel + ' Massal (' + selectedIds.length + ' Data)',
                            subtitle: 'Operator Workspace: Memproses tindakan approval massal (chunked stay-alive).',
                            items: selectedIds,
                            chunkUrl: bulkForm.action,
                            chunkDataBuilder: (chunkIds) => ({
                                is_chunk: 1,
                                bulk_action: act,
                                selected_ids: chunkIds,
                                notes: (act === 'approve' ? 'Disetujui massal oleh Operator.' : 'Ditolak massal oleh Operator.')
                            }),
                            chunkSize: 10,
                            onComplete: () => { window.location.reload(); }
                        });
                        return;
                    }

                    bulkForm.querySelectorAll('input[name="selected_ids[]"]').forEach(function(el) { el.remove(); });
                    selectedIds.forEach(function(id) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'selected_ids[]';
                        hidden.value = id;
                        bulkForm.appendChild(hidden);
                    });
                    bulkForm.submit();
                }
            });
            </script>
        <?php endif; ?>
    <?php endif; ?>

    <!-- 3. Quick Navigation Items -->
    <?php if (! empty($items)): ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <h2 class="wsp-panel__title">Navigasi Cepat &amp; Modul Terkait</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($items as $item): ?>
                    <div class="list-group-item px-0 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <?php if (is_array($item)): ?>
                            <span class="fw-semibold small text-dark"><?= esc($item['label']) ?></span>
                            <?php if (! empty($item['url'])): ?>
                                <a href="<?= esc($item['url']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3"><?= esc($item['btn'] ?? 'Buka') ?></a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="small text-dark"><?= esc($item) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
