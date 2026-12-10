<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'logs']) ?>

<?php
$logs             = $logs ?? [];
$totalLogs        = (int) ($totalLogs ?? count($logs));
$regOptions       = $regOptions ?? [];
$filterRegId      = (int) ($filterRegId ?? 0);
$filterAccessType = (string) ($filterAccessType ?? '');
$filterKeyword    = (string) ($filterKeyword ?? '');
$filterFrom       = (string) ($filterFrom ?? '');
$filterTo         = (string) ($filterTo ?? '');
$hasLogFilter     = $filterRegId > 0 || $filterAccessType !== '' || $filterKeyword !== '' || $filterFrom !== '' || $filterTo !== '';
?>

<div class="wsh-panel p-3 mb-3">
    <form method="get" action="<?= route_to('workspace.admin.regulations.download-logs') ?>" class="row g-2 align-items-end">
        <div class="col-12 col-sm-6 col-lg-3">
            <label for="dlRegId" class="form-label small fw-bold text-navy mb-1">Filter Regulasi</label>
            <select id="dlRegId" name="regulation_id" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Regulasi</option>
                <?php foreach ($regOptions as $ro): ?>
                    <option value="<?= (int) $ro['id'] ?>" <?= $filterRegId === (int) $ro['id'] ? 'selected' : '' ?>>
                        <?= esc($ro['document_number']) ?> — <?= esc(mb_strimwidth((string) $ro['title'], 0, 55, '...')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-lg-2">
            <label for="dlAccessType" class="form-label small fw-bold text-navy mb-1">Tipe Akses</label>
            <select id="dlAccessType" name="access_type" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Tipe</option>
                <option value="public_download" <?= $filterAccessType === 'public_download' ? 'selected' : '' ?>>Unduh Publik (public_download)</option>
                <option value="workspace_internal" <?= $filterAccessType === 'workspace_internal' ? 'selected' : '' ?>>Unduh Internal Workspace (workspace_internal)</option>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-lg-2">
            <label for="dlKeyword" class="form-label small fw-bold text-navy mb-1">Kata Kunci / Pengguna</label>
            <input id="dlKeyword" type="search" name="q" maxlength="100" class="form-control form-control-sm ws-ev-touch-input"
                   value="<?= esc($filterKeyword, 'attr') ?>" placeholder="Nomor / Nama...">
        </div>
        <div class="col-6 col-sm-6 col-lg-2">
            <label for="dlFrom" class="form-label small fw-bold text-navy mb-1">Dari Tanggal</label>
            <input id="dlFrom" type="date" name="from" class="form-control form-control-sm ws-ev-touch-input" value="<?= esc($filterFrom) ?>">
        </div>
        <div class="col-6 col-sm-6 col-lg-2">
            <label for="dlTo" class="form-label small fw-bold text-navy mb-1">Sampai Tanggal</label>
            <input id="dlTo" type="date" name="to" class="form-control form-control-sm ws-ev-touch-input" value="<?= esc($filterTo) ?>">
        </div>
        <div class="col-12 col-lg-1 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-2 fw-semibold ws-ev-touch-input flex-grow-1" title="Terapkan Filter">Cari</button>
            <?php if ($hasLogFilter): ?>
                <a href="<?= route_to('workspace.admin.regulations.download-logs') ?>" class="btn btn-sm btn-outline-secondary rounded-3 px-2 ws-ev-touch-input d-inline-flex align-items-center justify-content-center" title="Reset Filter">
                    <i class="fas fa-times"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Log Unduhan Regulasi Terbaru (<?= number_format($totalLogs) ?>)</h1>
            <p class="small text-muted mb-0">Menampilkan <?= count($logs) ?> dari <?= number_format($totalLogs) ?> aktivitas unduhan terbaru (batas maks 500 per halaman) dengan ekspor CSV/PDF bawaan tabel.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="25" data-ws-title="Log Unduhan Regulasi PBJ">
            <thead>
                <tr>
                    <th>Waktu Unduh</th>
                    <th>Regulasi</th>
                    <th>Versi</th>
                    <th>Pengunjung / Pengguna</th>
                    <th>Tipe Akses</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada log unduhan regulasi.</td></tr>
                <?php else: foreach ($logs as $dl): ?>
                    <tr>
                        <td data-label="Waktu" data-order="<?= esc($dl['created_at'], 'attr') ?>" class="small text-muted">
                            <?= date('d M Y H:i', strtotime((string) $dl['created_at'])) ?>
                        </td>
                        <td data-label="Regulasi">
                            <?php if (empty($dl['regulation_deleted_at'])): ?>
                                <a href="<?= route_to('workspace.admin.regulations.detail', (int) $dl['regulation_id']) ?>" class="fw-bold text-navy text-decoration-none d-block">
                                    <?= esc($dl['document_number'] ?: ('Regulasi #' . (int) $dl['regulation_id'])) ?>
                                </a>
                            <?php else: ?>
                                <span class="fw-bold text-muted d-block">
                                    <?= esc($dl['document_number'] ?: ('Regulasi #' . (int) $dl['regulation_id'])) ?>
                                    <span class="badge bg-danger-subtle text-danger ms-1">Dihapus</span>
                                </span>
                            <?php endif; ?>
                            <div class="small text-muted"><?= esc(mb_strimwidth((string) ($dl['regulation_title'] ?? ''), 0, 70, '...')) ?></div>
                        </td>
                        <td data-label="Versi" class="small"><?= ! empty($dl['version_number']) ? '<span class="badge bg-light text-dark border">v' . (int) $dl['version_number'] . '</span>' : '-' ?></td>
                        <td data-label="Pengguna" class="small">
                            <?php $dlUser = (string) ($dl['user_name'] ?: ($dl['username'] ?? '')); ?>
                            <?php if (! empty($dl['user_id']) && $dlUser !== ''): ?>
                                <button type="button" class="ws-user-trigger border-0 bg-transparent p-0 text-decoration-none fw-semibold text-navy text-start" data-ws-user-id="<?= (int) $dl['user_id'] ?>">
                                    <i class="fas fa-user-circle me-1 text-primary"></i><?= esc($dlUser) ?>
                                </button>
                            <?php else: ?>
                                <span class="text-muted">Tamu Publik</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Akses"><span class="badge bg-info-subtle text-info-emphasis"><?= esc($dl['access_type']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
