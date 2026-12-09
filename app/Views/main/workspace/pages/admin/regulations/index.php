<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'index']) ?>

<?php
$stats       = $stats ?? [];
$integrity   = $integrity ?? [];
$items       = $items ?? [];
$categories  = $categories ?? [];
$stages      = $stages ?? [];
$filterCat   = (int) ($filterCat ?? 0);
$filterStage = (int) ($filterStage ?? 0);
?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div>
        <span class="wsh-hero__eyebrow">
            <iconify-icon icon="solar:scale-bold-duotone"></iconify-icon>
            JDIH &amp; Repositori Hukum PBJ
        </span>
        <h1 class="wsh-hero__title">Kelola Regulasi Pengadaan</h1>
        <p class="wsh-hero__desc">
            Kelola naskah regulasi, versi dokumen PDF/DOCX, relasi silsilah hukum, tahapan siklus PBJ, kompetensi terkait, serta cover otomatis berbasis kategori.
        </p>
    </div>

    <div class="wsh-spotlight">
        <div class="wsh-spotlight__top">
            <span class="wsh-spotlight__eyebrow">Ringkasan Repositori</span>
            <span class="wsh-spotlight__pill"><?= number_format((int) ($stats['downloads'] ?? 0)) ?> Unduhan</span>
        </div>
        <h2 class="wsh-spotlight__title"><?= number_format((int) ($stats['published'] ?? 0)) ?> Regulasi Publik Aktif</h2>
        <p class="wsh-spotlight__sub">
            <?= number_format((int) ($stats['featured'] ?? 0)) ?> unggulan galeri &middot; <?= number_format((int) ($stats['categories'] ?? 0)) ?> kategori bercover &middot; <?= number_format((int) ($stats['relations'] ?? 0)) ?> relasi hukum
        </p>
        <div class="wsh-spotlight__meta">
            <a href="<?= route_to('workspace.admin.regulations.create') ?>" class="wsh-spotlight__cta">
                <i class="fas fa-plus me-1"></i> Tambah Regulasi Baru
            </a>
        </div>
    </div>
</section>

<!-- Compact KPI Cards -->
<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3">
            <span class="wsh-kpi-card__ico wsh-kpi-card__ico--navy flex-shrink-0"><i class="fas fa-balance-scale"></i></span>
            <div class="min-w-0">
                <div class="h4 fw-bold text-navy mb-0"><?= number_format((int) ($stats['total'] ?? 0)) ?></div>
                <div class="small text-muted text-truncate">Total Dokumen</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3">
            <span class="wsh-kpi-card__ico wsh-kpi-card__ico--green flex-shrink-0"><i class="fas fa-check-circle"></i></span>
            <div class="min-w-0">
                <div class="h4 fw-bold text-success mb-0"><?= number_format((int) ($stats['published'] ?? 0)) ?></div>
                <div class="small text-muted text-truncate">Terbit Publik</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3">
            <span class="wsh-kpi-card__ico wsh-kpi-card__ico--amber flex-shrink-0"><i class="fas fa-star"></i></span>
            <div class="min-w-0">
                <div class="h4 fw-bold text-warning-emphasis mb-0"><?= number_format((int) ($stats['featured'] ?? 0)) ?></div>
                <div class="small text-muted text-truncate">Regulasi Unggulan</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3">
            <span class="wsh-kpi-card__ico wsh-kpi-card__ico--blue flex-shrink-0"><i class="fas fa-file-download"></i></span>
            <div class="min-w-0">
                <div class="h4 fw-bold text-primary mb-0"><?= number_format((int) ($stats['downloads'] ?? 0)) ?></div>
                <div class="small text-muted text-truncate">Total Unduhan</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Server Opsional (Kategori & Tahapan PBJ) -->
<div class="wsh-panel p-3 mb-3">
    <form method="get" action="<?= route_to('workspace.admin.regulations') ?>" class="row g-2 align-items-end">
        <div class="col-12 col-sm-5 col-md-4">
            <label class="form-label small fw-bold text-navy mb-1">Filter Kategori Regulasi</label>
            <select name="category_id" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Kategori (<?= count($categories) ?>)</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $filterCat === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= esc($c['name']) ?> (<?= (int) ($c['regulation_count'] ?? 0) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-5 col-md-4">
            <label class="form-label small fw-bold text-navy mb-1">Filter Tahapan Siklus PBJ</label>
            <select name="stage_id" class="form-select form-select-sm ws-ev-touch-input">
                <option value="">Semua Tahapan PBJ</option>
                <?php foreach ($stages as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= $filterStage === (int) $s['id'] ? 'selected' : '' ?>>
                        <?= esc($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-2 col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold ws-ev-touch-input flex-grow-1 flex-sm-grow-0">
                <i class="fas fa-filter me-1"></i>Terapkan
            </button>
            <?php if ($filterCat > 0 || $filterStage > 0): ?>
                <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-sm btn-outline-secondary rounded-3 px-3 ws-ev-touch-input d-inline-flex align-items-center justify-content-center">
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabel Daftar Regulasi (Unified Smart DataTable) -->
<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Direktori Naskah Regulasi PBJ (<?= count($items) ?>)</h2>
            <p class="small text-muted mb-0">Cover regulasi mewarisi otomatis cover kategori. Tombol <strong>Unggulan</strong> memprioritaskan regulasi di urutan awal galeri publik.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?= view('main/workspace/components/_audit_integritas_modal', [
                'modalId'         => 'wsRegAuditModal',
                'title'           => 'Audit Integritas Regulasi & Cover Kategori',
                'subtitle'        => 'Pemeriksaan otomatis cover kategori, versi naskah aktif, dan kelengkapan metadata penerbit',
                'anomTotal'       => (int) ($integrity['total'] ?? 0),
                'buttonLabel'     => 'Audit Integritas',
                'reconcileAction' => route_to('workspace.admin.regulations.reconcile'),
                'reconcileLabel'  => 'Rekonsiliasi Sekarang',
                'reconcileNote'   => 'Otomatis membuat cover kategori yang kosong, menautkan versi naskah aktif, & merapikan data penerbit.',
                'metrics'         => [
                    ['label' => 'Kategori Belum Punya Cover', 'value' => (int) ($integrity['categories_missing_cover'] ?? 0), 'suffix' => 'kategori', 'tone' => 'warning'],
                    ['label' => 'Terbit Tanpa Versi Naskah Aktif', 'value' => (int) ($integrity['missing_current_version'] ?? 0), 'suffix' => 'regulasi', 'tone' => 'danger'],
                    ['label' => 'Metadata Penerbit Kosong', 'value' => (int) ($integrity['empty_issuer'] ?? 0), 'suffix' => 'regulasi', 'tone' => 'warning'],
                    ['label' => 'Antrean Review / Revisi', 'value' => (int) ($integrity['needs_review'] ?? 0), 'suffix' => 'dokumen', 'tone' => 'info'],
                ],
            ]) ?>
            <a href="<?= route_to('workspace.admin.regulations.categories') ?>" class="btn btn-outline-secondary btn-sm rounded-3 px-3 fw-semibold">
                <i class="fas fa-folder-open me-1"></i>Cover Kategori
            </a>
            <a href="<?= route_to('workspace.admin.regulations.create') ?>" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold">
                <i class="fas fa-plus me-1"></i>Tambah Regulasi
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="10" data-ws-title="Daftar Regulasi PBJ">
            <thead>
                <tr>
                    <th width="86" data-nosort="1" class="no-sort no-export">Cover Kategori</th>
                    <th>Nomor &amp; Judul Regulasi</th>
                    <th>Kategori &amp; Tahapan</th>
                    <th>Status Hukum</th>
                    <th>Workflow</th>
                    <th data-nosort="1" class="no-export">Unggulan Galeri</th>
                    <th class="text-end no-export" width="180" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada dokumen regulasi sesuai filter.</td></tr>
                <?php else: foreach ($items as $r):
                    $rid        = (int) $r['id'];
                    $catCoverId = (int) ($r['category_cover_file_id'] ?? 0);
                    $legStatus  = (string) ($r['legal_status'] ?? 'active');
                    $wfStatus   = (string) ($r['workflow_status'] ?? 'draft');
                    $isFeatured = ! empty($r['is_featured']);

                    $legCls = match ($legStatus) {
                        'active'  => 'bg-success-subtle text-success',
                        'amended' => 'bg-info-subtle text-info-emphasis',
                        'revoked' => 'bg-danger-subtle text-danger',
                        default   => 'bg-secondary-subtle text-secondary',
                    };
                    $wfCls = match ($wfStatus) {
                        'published'         => 'bg-success-subtle text-success',
                        'approved'          => 'bg-primary-subtle text-primary',
                        'submitted', 'in_review' => 'bg-info-subtle text-info-emphasis',
                        'revision_required' => 'bg-warning-subtle text-warning-emphasis',
                        'rejected'          => 'bg-danger-subtle text-danger',
                        default             => 'bg-secondary-subtle text-secondary',
                    };
                ?>
                    <tr>
                        <td data-label="Cover">
                            <div class="rounded-3 overflow-hidden border bg-light d-flex align-items-center justify-content-center" style="width: 72px; height: 42px;">
                                <?php if ($catCoverId > 0): ?>
                                    <img src="<?= site_url('file/' . $catCoverId) ?>" alt="Cover Kategori" class="w-100 h-100 object-fit-cover" loading="lazy">
                                <?php else: ?>
                                    <iconify-icon icon="<?= esc($r['category_icon_class'] ?? 'solar:document-outline', 'attr') ?>" class="text-primary fs-5"></iconify-icon>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Regulasi">
                            <a href="<?= route_to('workspace.admin.regulations.detail', $rid) ?>" class="fw-bold text-navy text-decoration-none d-block">
                                <?= esc($r['document_number']) ?> (<?= (int) $r['document_year'] ?>)
                            </a>
                            <div class="small text-dark"><?= esc(mb_strimwidth((string) $r['title'], 0, 90, '...')) ?></div>
                            <div class="small text-muted">
                                <i class="fas fa-landmark me-1"></i><?= esc($r['issuer_name']) ?>
                                <?php if (! empty($r['current_version_number'])): ?>
                                    &middot; v<?= (int) $r['current_version_number'] ?>
                                <?php endif; ?>
                                &middot; <?= number_format((int) ($r['download_count'] ?? 0)) ?> unduhan
                            </div>
                        </td>
                        <td data-label="Kategori & Tahapan">
                            <span class="badge bg-primary-subtle text-primary mb-1"><?= esc($r['category_name'] ?? '-') ?></span>
                            <?php if (! empty($r['stage_names'])): ?>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <?php foreach (array_slice($r['stage_names'], 0, 2) as $sn): ?>
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;"><?= esc($sn) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($r['stage_names']) > 2): ?>
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">+<?= count($r['stage_names']) - 2 ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Status Hukum">
                            <span class="badge <?= $legCls ?>"><?= esc($legalLabels[$legStatus] ?? $legStatus) ?></span>
                        </td>
                        <td data-label="Workflow">
                            <span class="badge <?= $wfCls ?>"><?= esc($workflowLabels[$wfStatus] ?? $wfStatus) ?></span>
                            <div class="small text-muted mt-1"><?= ($r['visibility'] ?? 'internal') === 'public' ? 'Publik' : esc(ucfirst((string) ($r['visibility'] ?? 'internal'))) ?></div>
                        </td>
                        <td data-label="Unggulan">
                            <form action="<?= route_to('workspace.admin.regulations.toggle-featured', $rid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm rounded-pill px-3 <?= $isFeatured ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary' ?>">
                                    <i class="fas fa-star me-1"></i><?= $isFeatured ? 'Unggulan #' . ((int) ($r['carousel_order'] ?? 1)) : 'Reguler' ?>
                                </button>
                            </form>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <a href="<?= route_to('workspace.admin.regulations.detail', $rid) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Detail & Workflow">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.regulations.edit', $rid) ?>" class="btn btn-sm btn-outline-warning rounded-2" title="Ubah Regulasi">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.regulations.relations') . '?regulation_id=' . $rid ?>" class="btn btn-sm btn-outline-info rounded-2" title="Relasi Silsilah">
                                <i class="fas fa-project-diagram"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.regulations.delete', $rid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Arsipkan / Hapus"
                                        data-confirm="Arsipkan regulasi &quot;<?= esc($r['document_number'], 'attr') ?>&quot;?"
                                        data-title="Arsipkan Regulasi" data-type="danger" data-btn-text="Ya, Arsipkan">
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

<?= $this->endSection() ?>
