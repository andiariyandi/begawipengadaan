<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'monitoring']) ?>

<?php
$queues        = $queues ?? [];
$counts        = $queues['counts'] ?? [];
$activeQueue   = $activeQueue ?? 'need_verification';
$categories    = $categories ?? [];
$stages        = $stages ?? [];
$documentTypes  = $documentTypes ?? [];
$ownerUnits     = $ownerUnits ?? [];
$legalLabels    = $legalLabels ?? [];
$verifLabels    = $verifLabels ?? [];
$workflowLabels = $workflowLabels ?? [];

$queueMeta = [
    'need_verification' => [
        'label' => 'Belum / Perlu Verifikasi Sumber',
        'icon'  => 'fas fa-shield-alt',
        'tone'  => 'warning',
        'items' => $queues['needVerification'] ?? [],
    ],
    'broken_links' => [
        'label' => 'Tautan Sumber Bermasalah',
        'icon'  => 'fas fa-unlink',
        'tone'  => 'danger',
        'items' => $queues['brokenLinks'] ?? [],
    ],
    'expiring_soon' => [
        'label' => 'Mendekati Masa Berakhir (90 Hari)',
        'icon'  => 'fas fa-hourglass-half',
        'tone'  => 'info',
        'items' => $queues['expiringSoon'] ?? [],
    ],
    'needs_relation' => [
        'label' => 'Dicabut/Diganti Perlu Relasi/Arsip',
        'icon'  => 'fas fa-archive',
        'tone'  => 'secondary',
        'items' => $queues['needsRelationOrArchive'] ?? [],
    ],
];
$currentItems = $queueMeta[$activeQueue]['items'] ?? [];
?>

<!-- Export Laporan Terfilter (CSV / XLSX / PDF) -->
<div class="wsh-panel p-3 p-md-4 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0"><i class="fas fa-file-export text-primary me-1"></i>Ekspor Laporan &amp; Daftar Regulasi PBJ</h1>
            <p class="small text-muted mb-0">Unduh laporan terfilter dalam format CSV, Excel (.xlsx), atau PDF resmi Biro PBJ Provinsi Lampung.</p>
        </div>
    </div>

    <form action="<?= route_to('workspace.admin.regulations.export') ?>" method="get" class="row g-2 align-items-end">
        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
            <label for="monCatId" class="form-label small fw-bold text-navy mb-1">Kategori Regulasi</label>
            <select id="monCatId" name="category_id" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= ! empty($c['code']) ? '[' . esc($c['code']) . '] ' : '' ?><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-md-4 col-lg-2">
            <label for="monStageId" class="form-label small fw-bold text-navy mb-1">Tahapan Siklus</label>
            <select id="monStageId" name="stage_id" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Tahapan</option>
                <?php foreach ($stages as $s): ?>
                    <option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-md-4 col-lg-2">
            <label for="monLegStatus" class="form-label small fw-bold text-navy mb-1">Status Hukum</label>
            <select id="monLegStatus" name="legal_status" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Status</option>
                <?php foreach ($legalLabels as $lk => $ll): ?>
                    <option value="<?= esc($lk, 'attr') ?>"><?= esc($ll) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-md-4 col-lg-2">
            <label for="monVerStatus" class="form-label small fw-bold text-navy mb-1">Verifikasi Sumber</label>
            <select id="monVerStatus" name="verification_status" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Status</option>
                <?php foreach ($verifLabels as $vk => $vl): ?>
                    <option value="<?= esc($vk, 'attr') ?>"><?= esc($vl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-md-4 col-lg-3">
            <label for="monOwnerUnit" class="form-label small fw-bold text-navy mb-1">Unit Pengelola</label>
            <select id="monOwnerUnit" name="owner_unit" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Unit</option>
                <?php foreach ($ownerUnits as $ok => $ol): ?>
                    <option value="<?= esc($ok, 'attr') ?>"><?= esc($ol) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-md-4 col-lg-3">
            <label for="monDocType" class="form-label small fw-bold text-navy mb-1">Jenis Dokumen</label>
            <select id="monDocType" name="document_type" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Jenis</option>
                <?php foreach ($documentTypes as $dtk => $dtl): ?>
                    <option value="<?= esc($dtk, 'attr') ?>"><?= esc($dtl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-md-4 col-lg-3">
            <label for="monWfStatus" class="form-label small fw-bold text-navy mb-1">Workflow</label>
            <select id="monWfStatus" name="workflow_status" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Workflow</option>
                <?php foreach ($workflowLabels as $wk => $wl): ?>
                    <option value="<?= esc($wk, 'attr') ?>"><?= esc($wl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-md-4 col-lg-2">
            <label for="monVisibility" class="form-label small fw-bold text-navy mb-1">Visibilitas Akses</label>
            <select id="monVisibility" name="visibility" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Akses</option>
                <option value="public">Publik</option>
                <option value="internal">Internal</option>
                <option value="restricted">Terbatas</option>
            </select>
        </div>
        <div class="col-6 col-sm-6 col-md-4 col-lg-2">
            <label for="monYear" class="form-label small fw-bold text-navy mb-1">Tahun Terbit</label>
            <input id="monYear" type="number" name="year" min="1945" max="2100" class="form-control form-control-sm ws-ev-touch-input" placeholder="Mis. 2025">
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-lg-2">
            <label for="monKeyword" class="form-label small fw-bold text-navy mb-1">Kata Kunci / Nomor</label>
            <input id="monKeyword" type="search" name="keyword" maxlength="100" class="form-control form-control-sm ws-ev-touch-input" placeholder="Nomor / Judul...">
        </div>

        <div class="col-12 d-flex flex-wrap align-items-center gap-2 pt-2 ws-reg-mob-actions">
            <button type="submit" name="format" value="xlsx" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                <i class="fas fa-file-excel me-1"></i>Unduh Excel (.xlsx)
            </button>
            <button type="submit" name="format" value="pdf" class="btn btn-sm btn-danger rounded-3 px-3 fw-semibold">
                <i class="fas fa-file-pdf me-1"></i>Unduh Laporan PDF
            </button>
            <button type="submit" name="format" value="csv" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold">
                <i class="fas fa-file-csv me-1"></i>Unduh CSV (UTF-8)
            </button>
            <button type="reset" class="btn btn-sm btn-light border rounded-3 px-3">Reset Form</button>
        </div>
    </form>
</div>

<!-- Antrean Pemantauan Tata Kelola -->
<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Worklist Pemantauan Regulasi (<?= (int) ($counts['total'] ?? 0) ?> item antrean)</h2>
            <p class="small text-muted mb-0">Pastikan setiap regulasi terverifikasi terhadap sumber resmi dan memiliki silsilah pencabutan yang utuh.</p>
        </div>
    </div>

    <div class="ws-cms-tabbar__scroll mb-3 pb-1">
        <?php foreach ($queueMeta as $qk => $qm): ?>
            <a href="<?= route_to('workspace.admin.regulations.monitoring') . '?queue=' . $qk ?>"
               class="btn btn-sm ws-cms-tabbar__item rounded-3 <?= $activeQueue === $qk ? 'btn-primary fw-semibold' : 'btn-light text-dark border' ?>">
                <i class="<?= esc($qm['icon'], 'attr') ?> me-1"></i><?= esc($qm['label']) ?>
                <span class="badge bg-<?= esc($qm['tone']) ?><?= $qm['tone'] === 'warning' ? ' text-dark' : '' ?> ms-1"><?= count($qm['items']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table ws-no-datatable">
            <thead>
                <tr>
                    <th>Kode &amp; Dokumen</th>
                    <th>Kategori &amp; Unit</th>
                    <th>Status Hukum</th>
                    <th>Verifikasi / Tautan</th>
                    <th class="text-end">Tindakan Cepat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($currentItems)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-success py-4 fw-semibold">
                            <i class="fas fa-check-circle me-1"></i>Seluruh regulasi pada antrean ini dalam kondisi baik.
                        </td>
                    </tr>
                <?php else: foreach ($currentItems as $row):
                    $rid = (int) $row['id'];
                ?>
                    <tr>
                        <td data-label="Dokumen">
                            <?php if (! empty($row['document_code'])): ?>
                                <span class="badge bg-dark-subtle text-dark mb-1"><?= esc($row['document_code']) ?></span>
                            <?php endif; ?>
                            <a href="<?= route_to('workspace.admin.regulations.detail', $rid) ?>" class="fw-bold text-navy text-decoration-none d-block">
                                <?= esc($row['document_number']) ?> (<?= (int) $row['document_year'] ?>)
                            </a>
                            <div class="small text-muted"><?= esc(mb_strimwidth((string) $row['title'], 0, 85, '...')) ?></div>
                        </td>
                        <td data-label="Kategori & Unit" class="small">
                            <div class="fw-semibold text-navy"><?= esc($row['category_name'] ?? '-') ?></div>
                            <div class="text-muted"><?= esc($ownerUnits[$row['owner_unit'] ?? ''] ?? ($row['owner_unit'] ?: '-')) ?></div>
                        </td>
                        <td data-label="Status Hukum">
                            <span class="badge bg-light text-dark border"><?= esc($legalLabels[$row['legal_status'] ?? ''] ?? ($row['legal_status'] ?? '-')) ?></span>
                            <?php if (! empty($row['expired_at'])): ?>
                                <div class="small text-muted mt-1">Berakhir: <?= date('d M Y', strtotime((string) $row['expired_at'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Verifikasi / Tautan" class="small">
                            <div><?= esc($verifLabels[$row['verification_status'] ?? 'unverified'] ?? 'Belum Diverifikasi') ?></div>
                            <?php if (! empty($row['source_http_status'])): ?>
                                <span class="badge <?= (int) $row['source_http_status'] < 400 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                    HTTP <?= (int) $row['source_http_status'] ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Tindakan" class="text-end text-nowrap ws-mob-cell-actions">
                            <a href="<?= route_to('workspace.admin.regulations.detail', $rid) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Detail">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.regulations.edit', $rid) ?>" class="btn btn-sm btn-outline-warning rounded-2" title="Ubah">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if (! empty($row['official_source_url'])): ?>
                                <form action="<?= route_to('workspace.admin.regulations.check-link', $rid) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-info rounded-2" title="Cek Tautan Sumber Resmi">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if ($activeQueue === 'need_verification'): ?>
                                <form action="<?= route_to('workspace.admin.regulations.verify', $rid) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="verification_status" value="verified">
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-2" title="Tandai Terverifikasi Sumber Resmi"
                                            data-confirm="Tandai &quot;<?= esc($row['document_number'], 'attr') ?>&quot; sebagai Terverifikasi Sumber Resmi?"
                                            data-title="Verifikasi Cepat" data-type="info" data-btn-text="Verifikasi">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                            <?php elseif ($activeQueue === 'needs_relation'): ?>
                                <a href="<?= route_to('workspace.admin.regulations.detail', $rid) . '?tab=relasi' ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Atur Relasi Silsilah Hukum">
                                    <i class="fas fa-project-diagram"></i>
                                </a>
                                <?php if ((string) ($row['category_code'] ?? '') !== '09'): ?>
                                    <form action="<?= route_to('workspace.admin.regulations.quick-update', $rid) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="legal_status" value="<?= esc((string) ($row['legal_status'] ?? 'revoked'), 'attr') ?>">
                                        <input type="hidden" name="visibility" value="<?= esc((string) ($row['visibility'] ?? 'public'), 'attr') ?>">
                                        <input type="hidden" name="workflow_status" value="<?= esc((string) ($row['workflow_status'] ?? 'published'), 'attr') ?>">
                                        <input type="hidden" name="move_to_archive" value="1">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-2" title="Pindahkan ke Kategori 09 (Arsip)"
                                                data-confirm="Pindahkan &quot;<?= esc($row['document_number'], 'attr') ?>&quot; ke Kategori 09 (Arsip Historis)?"
                                                data-title="Arsipkan ke Kategori 09" data-type="warning" data-btn-text="Pindahkan">
                                            <i class="fas fa-archive"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
