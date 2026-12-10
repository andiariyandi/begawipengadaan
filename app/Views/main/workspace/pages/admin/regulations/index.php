<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'index']) ?>

<?php
$stats            = $stats ?? [];
$integrity        = $integrity ?? [];
$items            = $items ?? [];
$categories       = $categories ?? [];
$stages           = $stages ?? [];
$documentTypes    = $documentTypes ?? [];
$ownerUnits       = $ownerUnits ?? [];
$verifLabels      = $verifLabels ?? [];
$monitoringCounts = $monitoringCounts ?? [];
$taxonomyPending  = $taxonomyPending ?? ['needs_sync' => false];
$filterCat        = (int) ($filterCat ?? 0);
$filterStage      = (int) ($filterStage ?? 0);
$filterDocType    = (string) ($filterDocType ?? '');
$filterOwner      = (string) ($filterOwner ?? '');
$filterVerif      = (string) ($filterVerif ?? '');
$filterStatus     = (string) ($filterStatus ?? '');
$filterWorkflow   = (string) ($filterWorkflow ?? '');
$filterVis        = (string) ($filterVis ?? '');
$workflowLabels   = $workflowLabels ?? [];
$hasAnyFilter     = $filterCat > 0 || $filterStage > 0 || $filterDocType !== '' || $filterOwner !== '' || $filterVerif !== '' || $filterStatus !== '' || $filterWorkflow !== '' || $filterVis !== '';
$monTotal         = (int) ($monitoringCounts['total'] ?? 0);
$activeFilterCount = count(array_filter([
    $filterCat > 0 ? $filterCat : null,
    $filterStage > 0 ? $filterStage : null,
    $filterDocType ?: null,
    $filterOwner ?: null,
    $filterVerif ?: null,
    $filterStatus ?: null,
    $filterWorkflow ?: null,
    $filterVis ?: null,
]));
$exportQs         = http_build_query(array_filter([
    'format'              => 'xlsx',
    'category_id'         => $filterCat ?: null,
    'stage_id'            => $filterStage ?: null,
    'document_type'       => $filterDocType ?: null,
    'owner_unit'          => $filterOwner ?: null,
    'verification_status' => $filterVerif ?: null,
    'legal_status'        => $filterStatus ?: null,
    'workflow_status'     => $filterWorkflow ?: null,
    'visibility'          => $filterVis ?: null,
], static fn ($v) => $v !== null && $v !== ''));
?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div class="wsh-hero__grid">
        <div>
            <h1 class="wsh-hero__title">DIREL PBJ &mdash; Direktori Regulasi PBJ</h1>
            <p class="wsh-hero__desc mb-0">
                Kelola naskah regulasi pengadaan, versi dokumen PDF/DOCX, relasi silsilah hukum, tahapan siklus PBJ, kompetensi terkait, serta cover otomatis berbasis kategori.
            </p>
        </div>
        <div>
            <div class="wsh-spotlight">
                <div class="wsh-spotlight__top">
                    <span class="wsh-spotlight__eyebrow">
                        <iconify-icon icon="solar:scale-bold-duotone"></iconify-icon>
                        <span>DIREL PBJ Live</span>
                    </span>
                    <span class="badge bg-success text-white rounded-pill px-2"><?= number_format((int) ($stats['published'] ?? 0)) ?> Terbit Publik</span>
                </div>
                <h3 class="wsh-spotlight__title"><?= number_format((int) ($stats['total'] ?? 0)) ?> Naskah Regulasi Terdaftar</h3>
                <p class="wsh-spotlight__sub">
                    <?= number_format((int) ($stats['featured'] ?? 0)) ?> Unggulan Galeri &middot; <?= number_format((int) ($stats['categories'] ?? 0)) ?> Kategori &middot; <?= number_format((int) ($stats['relations'] ?? 0)) ?> Relasi Hukum
                </p>
                <a href="<?= route_to('workspace.admin.regulations.create') ?>" class="wsh-spotlight__cta">
                    <iconify-icon icon="solar:add-circle-bold"></iconify-icon>
                    <span>Tambah Regulasi Baru</span>
                </a>
            </div>
        </div>
    </div>
</section>

<?php
$kpis = [
    [
        'title' => 'Terbit Publik',
        'val'   => (int) ($stats['published'] ?? 0),
        'sub'   => (int) ($stats['draft'] ?? 0) . ' draft · ' . (int) ($stats['needs_review'] ?? 0) . ' review',
        'ico'   => 'solar:verified-check-bold-duotone',
        'tone'  => 'is-emerald',
    ],
    [
        'title' => 'Total Naskah Regulasi',
        'val'   => (int) ($stats['total'] ?? 0),
        'sub'   => (int) ($stats['categories'] ?? 0) . ' kategori bercover · ' . (int) ($stats['stages'] ?? 0) . ' siklus PBJ',
        'ico'   => 'solar:document-text-bold-duotone',
        'tone'  => '',
    ],
    [
        'title' => 'Unggulan & Relasi',
        'val'   => (int) ($stats['featured'] ?? 0),
        'sub'   => (int) ($stats['relations'] ?? 0) . ' tautan silsilah hukum aktif',
        'ico'   => 'solar:star-shine-bold-duotone',
        'tone'  => 'is-amber',
    ],
    [
        'title' => 'Total Unduhan & Dilihat',
        'val'   => (int) ($stats['downloads'] ?? 0),
        'sub'   => number_format((int) ($stats['views'] ?? 0)) . 'x dilihat · ' . (int) ($stats['verified'] ?? 0) . ' terverifikasi',
        'ico'   => 'solar:download-minimalistic-bold-duotone',
        'tone'  => 'is-sky',
    ],
];
?>
<div class="row g-2 g-md-3 mb-4">
    <?php foreach ($kpis as $k): ?>
        <div class="col-6 col-xl-3">
            <div class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3">
                <div class="wsh-kpi-card__ico <?= esc($k['tone']) ?>" style="flex-shrink:0;">
                    <iconify-icon icon="<?= esc($k['ico']) ?>"></iconify-icon>
                </div>
                <div class="min-w-0">
                    <div class="small text-muted fw-medium"><?= esc($k['title']) ?></div>
                    <div class="h5 fw-bold text-navy mb-0"><?= number_format($k['val']) ?></div>
                    <div class="small text-muted text-truncate"><?= esc($k['sub']) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (! empty($taxonomyPending['needs_sync'])): ?>
<div class="wsh-panel p-3 mb-3 border-start border-4 border-primary bg-primary-subtle">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="small text-dark">
            <div class="fw-bold text-navy"><i class="fas fa-sync-alt text-primary me-1"></i>Normalisasi Taksonomi Pasca-Migrasi Server Diperlukan</div>
            <div>Terdeteksi: <strong><?= (int) ($taxonomyPending['missing_codes'] ?? 0) ?> kategori</strong> belum berkode 01–09, <strong><?= (int) ($taxonomyPending['missing_stages'] ?? 0) ?> siklus PBJ</strong> belum sinkron, dan <strong><?= (int) ($taxonomyPending['missing_reg_meta'] ?? 0) ?> dokumen</strong> belum memiliki kode/unit pengelola.</div>
        </div>
        <form action="<?= route_to('workspace.admin.regulations.normalize') ?>" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold"
                    data-confirm="Bersihkan cover kategori sebelumnya, selaraskan 9 kategori utama (01–09) & 12 siklus PBJ tanpa menghapus regulasi eksisting, serta generate ulang seluruh cover?"
                    data-title="Generate & Selaraskan Kategori" data-type="info" data-btn-text="Generate & Selaraskan">
                <i class="fas fa-magic me-1"></i>Generate & Selaraskan Sekarang
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$regExtraLink = ($monTotal > 0)
    ? [
        'url'   => route_to('workspace.admin.regulations.monitoring'),
        'label' => $monTotal . ' Antrean Pemantauan Tata Kelola (' . (int) ($monitoringCounts['need_verification'] ?? 0) . ' Verifikasi, ' . (int) ($monitoringCounts['broken_links'] ?? 0) . ' Tautan, ' . (int) ($monitoringCounts['expiring_soon'] ?? 0) . ' Berakhir)',
        'icon'  => 'fas fa-clipboard-check',
    ]
    : null;
?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">DIREL PBJ — Direktori Regulasi PBJ (<?= count($items) ?> Naskah)</h2>
            <p class="small text-muted mb-0">Urutan: Unggulan Galeri &rarr; Terbaru. Klik <strong>Detail</strong> untuk Versi Dokumen, Workflow, Verifikasi Sumber &amp; Relasi Silsilah.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 ws-reg-mob-actions">
            <button type="button" id="wsRegMobSelectAll" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold d-md-none" title="Pilih semua regulasi di tampilan saat ini">
                <i class="fas fa-check-double me-1"></i>Pilih Semua
            </button>
            <?php if ($monTotal > 0): ?>
                <a href="<?= route_to('workspace.admin.regulations.monitoring') ?>"
                   class="btn btn-sm btn-outline-warning text-dark rounded-3 fw-semibold"
                   title="Lihat antrean verifikasi sumber resmi, tautan bermasalah, masa berlaku, dan kelengkapan relasi">
                    <i class="fas fa-clipboard-check me-1"></i>Pemantauan
                    <span class="badge bg-warning text-dark ms-1"><?= $monTotal ?></span>
                </a>
            <?php endif; ?>
            <button type="button"
                    class="btn btn-sm <?= $hasAnyFilter ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-3 fw-semibold"
                    data-bs-toggle="collapse"
                    data-bs-target="#wsAdminRegFilterCollapse"
                    aria-expanded="<?= $hasAnyFilter ? 'true' : 'false' ?>"
                    aria-controls="wsAdminRegFilterCollapse"
                    title="Filter Lanjutan Repositori Server">
                <i class="fas fa-sliders-h me-1"></i>Filter Lanjutan
                <?php if ($activeFilterCount > 0): ?>
                    <span class="badge bg-white text-primary ms-1"><?= $activeFilterCount ?></span>
                <?php endif; ?>
            </button>
            <?= view('main/workspace/components/_audit_integritas_modal', [
                'modalId'         => 'wsRegAuditModal',
                'title'           => 'Audit Integritas Regulasi & Cover Kategori',
                'subtitle'        => 'Pemeriksaan otomatis cover kategori, versi naskah aktif, dan kelengkapan metadata penerbit.',
                'anomTotal'       => (int) ($integrity['total'] ?? 0),
                'buttonLabel'     => 'Audit Integritas',
                'extraLink'       => $regExtraLink,
                'reconcileAction' => route_to('workspace.admin.regulations.reconcile'),
                'reconcileLabel'  => 'Rekonsiliasi Sekarang',
                'reconcileNote'   => 'Otomatis membuat cover kategori yang kosong, menautkan versi naskah aktif, dan merapikan metadata penerbit.',
                'metrics'         => [
                    ['label' => 'Kategori Belum Punya Cover',      'value' => (int) ($integrity['categories_missing_cover'] ?? 0), 'suffix' => 'kategori', 'tone' => 'warning'],
                    ['label' => 'Terbit Tanpa Versi Naskah Aktif', 'value' => (int) ($integrity['missing_current_version'] ?? 0),  'suffix' => 'regulasi', 'tone' => 'danger'],
                    ['label' => 'Metadata Penerbit Kosong',        'value' => (int) ($integrity['empty_issuer'] ?? 0),             'suffix' => 'regulasi', 'tone' => 'warning'],
                    ['label' => 'Antrean Review / Revisi',         'value' => (int) ($integrity['needs_review'] ?? 0),             'suffix' => 'dokumen',  'tone' => 'info'],
                ],
            ]) ?>
            <div class="btn-group">
                <a href="<?= route_to('workspace.admin.regulations.create') ?>" class="btn btn-sm btn-primary rounded-start-3 fw-semibold">
                    <i class="fas fa-plus me-1"></i>Tambah Regulasi
                </a>
                <button type="button" class="btn btn-sm btn-primary dropdown-toggle dropdown-toggle-split rounded-end-3" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu utilitas regulasi">
                    <span class="visually-hidden">Opsi Lainnya</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                    <li>
                        <a class="dropdown-item small fw-semibold text-success" href="<?= route_to('workspace.admin.regulations.export') . '?' . $exportQs ?>">
                            <i class="fas fa-file-excel me-2"></i>Export Laporan Excel
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item small" href="<?= route_to('workspace.admin.regulations.monitoring') ?>">
                            <i class="fas fa-chart-bar me-2 text-primary"></i>Pemantauan Tata Kelola
                        </a>
                    </li>
                    <?php if (empty($taxonomyPending['needs_sync'])): ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="<?= route_to('workspace.admin.regulations.normalize') ?>" method="post" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item small text-primary"
                                    data-confirm="Jalankan normalisasi 9 Kategori (01–09), 12 Siklus PBJ, kode unik dokumen yang masih kosong, serta generate cover kategori yang belum ada? Data manual admin tetap aman."
                                    data-title="Normalisasi Taksonomi Regulasi" data-type="info" data-btn-text="Ya, Normalisasi">
                                <i class="fas fa-sync-alt me-2"></i>Normalisasi Taksonomi Data
                            </button>
                        </form>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Filter Server Lanjutan Terintegrasi -->
    <div id="wsAdminRegFilterCollapse" class="collapse <?= $hasAnyFilter ? 'show' : '' ?> mb-3">
        <div class="p-3 rounded-3 bg-light border">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <span class="small fw-bold text-navy"><i class="fas fa-filter text-primary me-1"></i>Filter Repositori Server (<?= count($items) ?> dokumen tampil)</span>
                <?php if ($hasAnyFilter): ?>
                    <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0">Reset Semua Filter</a>
                <?php endif; ?>
            </div>
            <form method="get" action="<?= route_to('workspace.admin.regulations') ?>" class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="fAdminCat" class="form-label small fw-semibold text-navy mb-1">Kategori Regulasi (01–09)</label>
                    <select id="fAdminCat" name="category_id" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Kategori (<?= count($categories) ?>)</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $filterCat === (int) $c['id'] ? 'selected' : '' ?>>
                                <?= ! empty($c['code']) ? '[' . esc($c['code']) . '] ' : '' ?><?= esc($c['name']) ?> (<?= (int) ($c['regulation_count'] ?? 0) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-3">
                    <label for="fAdminStage" class="form-label small fw-semibold text-navy mb-1">Siklus PBJ (12 Tahap)</label>
                    <select id="fAdminStage" name="stage_id" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Tahapan</option>
                        <?php foreach ($stages as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $filterStage === (int) $s['id'] ? 'selected' : '' ?>>
                                <?= esc($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-2">
                    <label for="fAdminType" class="form-label small fw-semibold text-navy mb-1">Jenis Dokumen</label>
                    <select id="fAdminType" name="document_type" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Jenis</option>
                        <?php foreach ($documentTypes as $dtk => $dtl): ?>
                            <option value="<?= esc($dtk, 'attr') ?>" <?= $filterDocType === $dtk ? 'selected' : '' ?>><?= esc($dtl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-2">
                    <label for="fAdminStatus" class="form-label small fw-semibold text-navy mb-1">Status Hukum</label>
                    <select id="fAdminStatus" name="legal_status" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Status</option>
                        <?php foreach (($legalLabels ?? []) as $lk => $ll): ?>
                            <option value="<?= esc($lk, 'attr') ?>" <?= $filterStatus === $lk ? 'selected' : '' ?>><?= esc($ll) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-2">
                    <label for="fAdminVis" class="form-label small fw-semibold text-navy mb-1">Visibilitas Akses</label>
                    <select id="fAdminVis" name="visibility" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Akses</option>
                        <option value="public" <?= $filterVis === 'public' ? 'selected' : '' ?>>Publik</option>
                        <option value="internal" <?= $filterVis === 'internal' ? 'selected' : '' ?>>Internal Workspace</option>
                        <option value="restricted" <?= $filterVis === 'restricted' ? 'selected' : '' ?>>Terbatas (Admin)</option>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-3">
                    <label for="fAdminOwner" class="form-label small fw-semibold text-navy mb-1">Unit Pengelola</label>
                    <select id="fAdminOwner" name="owner_unit" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Unit</option>
                        <?php foreach ($ownerUnits as $ok => $ol): ?>
                            <option value="<?= esc($ok, 'attr') ?>" <?= $filterOwner === $ok ? 'selected' : '' ?>><?= esc($ol) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-3">
                    <label for="fAdminVerif" class="form-label small fw-semibold text-navy mb-1">Verifikasi Sumber</label>
                    <select id="fAdminVerif" name="verification_status" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Verifikasi</option>
                        <?php foreach ($verifLabels as $vk => $vl): ?>
                            <option value="<?= esc($vk, 'attr') ?>" <?= $filterVerif === $vk ? 'selected' : '' ?>><?= esc($vl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-3">
                    <label for="fAdminWf" class="form-label small fw-semibold text-navy mb-1">Workflow</label>
                    <select id="fAdminWf" name="workflow_status" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Workflow</option>
                        <?php foreach ($workflowLabels as $wk => $wl): ?>
                            <option value="<?= esc($wk, 'attr') ?>" <?= $filterWorkflow === $wk ? 'selected' : '' ?>><?= esc($wl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-12 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold ws-ev-touch-input flex-grow-1" title="Terapkan Filter">
                        <i class="fas fa-filter me-1"></i>Terapkan Filter
                    </button>
                    <?php if ($hasAnyFilter): ?>
                        <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-sm btn-outline-secondary rounded-3 px-2 ws-ev-touch-input d-inline-flex align-items-center justify-content-center" title="Reset Filter">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Aksi Massal Regulasi Terpilih -->
    <form id="wsRegBulkForm" action="<?= route_to('workspace.admin.regulations.bulk') ?>" method="post" class="d-none p-2 px-3 rounded-3 bg-primary-subtle border border-primary-subtle mb-3 flex-wrap align-items-center justify-content-between gap-2">
        <?= csrf_field() ?>
        <div class="small fw-bold text-navy"><i class="fas fa-check-square text-primary me-1"></i><span id="wsRegBulkCount">0</span> regulasi terpilih</div>
        <div class="d-flex flex-wrap gap-2">
            <button type="submit" name="bulk_action" value="publish" class="btn btn-sm btn-success rounded-3 fw-semibold"
                    data-confirm="Terbitkan seluruh regulasi terpilih agar langsung tayang sesuai visibilitasnya?" data-title="Publikasi Massal" data-type="info" data-btn-text="Ya, Publikasikan">Publikasikan</button>
            <button type="submit" name="bulk_action" value="verify" class="btn btn-sm btn-info text-white rounded-3 fw-semibold"
                    data-confirm="Tandai seluruh regulasi terpilih sebagai Terverifikasi Sumber Resmi?" data-title="Verifikasi Massal" data-type="info" data-btn-text="Ya, Verifikasi">Tandai Terverifikasi</button>
            <button type="submit" name="bulk_action" value="archive" class="btn btn-sm btn-outline-danger rounded-3 fw-semibold"
                    data-confirm="Arsipkan seluruh regulasi terpilih ke Kategori 09 (Historis)?" data-title="Arsip Massal" data-type="warning" data-btn-text="Ya, Arsipkan">Arsipkan (09)</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" id="wsRegAdminTable" data-page-size="10" data-ws-title="DIREL PBJ (Direktori Regulasi PBJ)">
            <thead>
                <tr>
                    <th width="34" data-nosort="1" class="no-sort no-export text-center">
                        <input type="checkbox" class="form-check-input" id="wsRegSelectAll" aria-label="Pilih Semua">
                    </th>
                    <th width="78" data-nosort="1" class="no-sort no-export">Sampul</th>
                    <th data-nofilter="1" class="no-filter">Nomor &amp; Judul Regulasi</th>
                    <th>Kategori &amp; Siklus</th>
                    <th data-nofilter="1" class="no-filter">Tayang &amp; Verifikasi</th>
                    <th>Status</th>
                    <th class="text-end no-export" width="220" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada dokumen regulasi sesuai kriteria.</td></tr>
                <?php else: foreach ($items as $r):
                    $rid        = (int) $r['id'];
                    $catCoverId = (int) ($r['category_cover_file_id'] ?? 0);
                    $legStatus  = (string) ($r['legal_status'] ?? 'active');
                    $wfStatus   = (string) ($r['workflow_status'] ?? 'draft');
                    $verStatus  = (string) ($r['verification_status'] ?? 'unverified');
                    $isFeatured = ! empty($r['is_featured']);

                    $legCls = match ($legStatus) {
                        'active'                            => 'bg-success-subtle text-success',
                        'amended', 'under_review'           => 'bg-info-subtle text-info-emphasis',
                        'not_yet_effective'                 => 'bg-primary-subtle text-primary',
                        'revoked', 'replaced', 'superseded' => 'bg-danger-subtle text-danger',
                        default                             => 'bg-secondary-subtle text-secondary',
                    };
                    $verCls = match ($verStatus) {
                        'verified'     => 'text-success',
                        'needs_review' => 'text-warning-emphasis',
                        'broken_link'  => 'text-danger',
                        default        => 'text-muted',
                    };
                    $wfCls = match ($wfStatus) {
                        'published'              => 'bg-success-subtle text-success',
                        'approved'               => 'bg-primary-subtle text-primary',
                        'submitted', 'in_review' => 'bg-info-subtle text-info-emphasis',
                        'revision_required'      => 'bg-warning-subtle text-warning-emphasis',
                        'rejected'               => 'bg-danger-subtle text-danger',
                        default                  => 'bg-secondary-subtle text-secondary',
                    };
                    $visLabel = match ((string) ($r['visibility'] ?? 'internal')) {
                        'public'     => 'Publik',
                        'restricted' => 'Terbatas',
                        default      => 'Internal',
                    };
                ?>
                    <tr>
                        <td data-label="Pilih" class="text-center">
                            <input type="checkbox" class="form-check-input ws-reg-row-check" value="<?= $rid ?>" aria-label="Pilih #<?= $rid ?>">
                        </td>
                        <td data-label="Sampul" class="no-export">
                            <div class="rounded-3 overflow-hidden border bg-light d-flex align-items-center justify-content-center" style="width:68px; height:46px;">
                                <?php if ($catCoverId > 0): ?>
                                    <img src="<?= site_url('file/' . $catCoverId) ?>" alt="<?= esc($r['category_name'] ?? 'Cover Regulasi', 'attr') ?>" class="w-100 h-100 object-fit-cover" loading="lazy">
                                <?php else: ?>
                                    <iconify-icon icon="<?= esc($r['category_icon_class'] ?? 'solar:document-outline', 'attr') ?>" class="text-primary fs-5"></iconify-icon>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Nomor &amp; Judul" data-order="<?= (int) ($r['document_year'] ?? 0) ?>">
                            <div class="fw-bold text-navy d-flex flex-wrap justify-content-end justify-content-md-start align-items-center gap-1">
                                <a href="<?= route_to('workspace.admin.regulations.detail', $rid) ?>" class="text-navy text-decoration-none">
                                    <?= esc($r['document_number']) ?> (<?= (int) $r['document_year'] ?>)
                                </a>
                                <?php if ($isFeatured): ?>
                                    <span class="badge bg-warning text-dark" title="Diprioritaskan di urutan awal galeri regulasi"><i class="fas fa-star"></i> Unggulan #<?= (int) ($r['carousel_order'] ?? 1) ?></span>
                                <?php endif; ?>
                                <?php if (! empty($r['document_code'])): ?>
                                    <span class="badge bg-light text-dark border" style="font-size: 0.66rem;"><?= esc($r['document_code']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-dark"><?= esc(mb_strimwidth((string) $r['title'], 0, 96, '...')) ?></div>
                            <div class="d-flex flex-wrap justify-content-end justify-content-md-start align-items-center gap-2 mt-1 text-muted" style="font-size: 11px;">
                                <span><i class="fas fa-landmark me-1 text-secondary"></i><?= esc($r['issuer_name'] ?: '-') ?></span>
                                <?php if (! empty($r['document_type']) && isset($documentTypes[$r['document_type']])): ?>
                                    <span class="text-navy fw-semibold">&middot; <?= esc($documentTypes[$r['document_type']]) ?></span>
                                <?php endif; ?>
                                <?php if (! empty($r['owner_unit'])): ?>
                                    <span>&middot; <?= esc($ownerUnits[$r['owner_unit']] ?? $r['owner_unit']) ?></span>
                                <?php endif; ?>
                                <?php if (! empty($r['current_version_number'])): ?>
                                    <span>&middot; v<?= (int) $r['current_version_number'] ?></span>
                                <?php endif; ?>
                                <span>&middot; <?= number_format((int) ($r['view_count'] ?? 0)) ?> lihat</span>
                                <span>&middot; <?= number_format((int) ($r['download_count'] ?? 0)) ?> unduhan</span>
                            </div>
                        </td>
                        <td data-label="Kategori &amp; Siklus">
                            <span class="badge bg-primary-subtle text-primary"><?= esc($r['category_name'] ?? '-') ?></span>
                            <?php if (! empty($r['stage_names'])): ?>
                                <div class="d-flex flex-wrap justify-content-end justify-content-md-start gap-1 mt-1">
                                    <?php foreach (array_slice($r['stage_names'], 0, 2) as $sn): ?>
                                        <span class="d-inline-block bg-light text-secondary border rounded-2 px-1" style="font-size: 0.68rem;"><?= esc($sn) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($r['stage_names']) > 2): ?>
                                        <span class="d-inline-block bg-light text-secondary border rounded-2 px-1" style="font-size: 0.68rem;">+<?= count($r['stage_names']) - 2 ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Tayang &amp; Verifikasi" class="small">
                            <span class="badge <?= $wfCls ?>"><?= esc($workflowLabels[$wfStatus] ?? $wfStatus) ?></span>
                            <div class="mt-1 <?= $verCls ?> fw-semibold" style="font-size: 11px;">
                                <i class="fas <?= $verStatus === 'verified' ? 'fa-shield-alt' : 'fa-clock' ?> me-1"></i><?= esc($verifLabels[$verStatus] ?? $verStatus) ?>
                            </div>
                            <div class="text-muted" style="font-size: 11px;"><i class="fas <?= ($r['visibility'] ?? '') === 'public' ? 'fa-globe' : 'fa-lock' ?> me-1"></i><?= esc($visLabel) ?></div>
                        </td>
                        <td data-label="Status" data-order="<?= esc($legStatus, 'attr') ?>">
                            <span class="badge <?= $legCls ?>"><?= esc($legalLabels[$legStatus] ?? $legStatus) ?></span>
                            <?php if (! empty($r['effective_date'])): ?>
                                <div class="small text-muted mt-1" style="font-size: 11px;">Berlaku: <?= date('d M y', strtotime((string) $r['effective_date'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <form action="<?= route_to('workspace.admin.regulations.toggle-featured', $rid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="btn btn-sm <?= $isFeatured ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?> rounded-2"
                                        title="<?= $isFeatured ? 'Lepas Status Unggulan' : 'Jadikan Regulasi Unggulan (Prioritas Urutan Galeri)' ?>">
                                    <i class="fas fa-star"></i>
                                </button>
                            </form>
                            <a href="<?= route_to('workspace.admin.regulations.detail', $rid) ?>" class="btn btn-sm btn-primary rounded-2" title="Detail, Versi Dokumen, Workflow &amp; Relasi Silsilah">
                                <i class="fas fa-sliders-h me-1"></i>Kelola
                            </a>
                            <a href="<?= route_to('workspace.admin.regulations.detail', $rid) . '?tab=interaktif' ?>" class="btn btn-sm btn-outline-dark rounded-2" title="Kelola Panduan Mode Buku Interaktif">
                                <i class="fas fa-book-reader text-warning"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.regulations.edit', $rid) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Ubah Info Regulasi">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.regulations.create') . '?copy_from=' . $rid ?>" class="btn btn-sm btn-outline-secondary rounded-2" title="Duplikat Regulasi Baru">
                                <i class="fas fa-copy"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.regulations.delete', $rid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus Regulasi (Soft Delete)"
                                        data-confirm="Hapus regulasi &quot;<?= esc($r['document_number'], 'attr') ?>&quot; dari daftar aktif? Data dapat dipulihkan admin database bila diperlukan."
                                        data-title="Hapus Regulasi" data-type="danger" data-btn-text="Ya, Hapus">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var selAll = document.getElementById('wsRegSelectAll');
    var form   = document.getElementById('wsRegBulkForm');
    var cntEl  = document.getElementById('wsRegBulkCount');

    function visibleRowChecks() {
        return Array.prototype.slice.call(document.querySelectorAll('.ws-reg-row-check')).filter(function (c) {
            var tr = c.closest('tr');
            return tr && tr.style.display !== 'none';
        });
    }

    function syncBulk() {
        var checks = Array.prototype.slice.call(document.querySelectorAll('.ws-reg-row-check:checked'));
        if (!form || !cntEl) return;
        cntEl.textContent = checks.length;
        form.classList.toggle('d-none', checks.length === 0);
        form.classList.toggle('d-flex', checks.length > 0);
        Array.prototype.slice.call(form.querySelectorAll('input[name="ids[]"]')).forEach(function (n) { n.remove(); });
        checks.forEach(function (chk) {
            var hid = document.createElement('input');
            hid.type  = 'hidden';
            hid.name  = 'ids[]';
            hid.value = chk.value;
            form.appendChild(hid);
        });
        if (selAll) {
            var vis = visibleRowChecks();
            var visChecked = vis.filter(function (c) { return c.checked; });
            selAll.checked = vis.length > 0 && visChecked.length === vis.length;
            selAll.indeterminate = visChecked.length > 0 && visChecked.length < vis.length;
        }
        var mobBtn = document.getElementById('wsRegMobSelectAll');
        if (mobBtn) {
            var visM = visibleRowChecks();
            var allSel = visM.length > 0 && visM.every(function (c) { return c.checked; });
            mobBtn.innerHTML = allSel ? '<i class="fas fa-times-circle me-1"></i>Batal Pilih' : '<i class="fas fa-check-double me-1"></i>Pilih Semua';
        }
    }

    var mobSelBtn = document.getElementById('wsRegMobSelectAll');
    mobSelBtn && mobSelBtn.addEventListener('click', function () {
        var vis = visibleRowChecks();
        var allChecked = vis.length > 0 && vis.every(function (c) { return c.checked; });
        vis.forEach(function (c) { c.checked = !allChecked; });
        syncBulk();
    });

    selAll && selAll.addEventListener('change', function () {
        visibleRowChecks().forEach(function (c) { c.checked = selAll.checked; });
        syncBulk();
    });
    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('ws-reg-row-check')) {
            syncBulk();
        }
    });
    var tblPanel = document.querySelector('#wsRegAdminTable') && document.querySelector('#wsRegAdminTable').closest('.wsh-panel');
    if (tblPanel) {
        ['click', 'input', 'change'].forEach(function (evName) {
            tblPanel.addEventListener(evName, function () { setTimeout(syncBulk, 30); });
        });
    }
});
</script>

<?= $this->endSection() ?>
