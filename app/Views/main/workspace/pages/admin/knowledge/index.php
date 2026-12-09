<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$activeTypeTab  = $activeTypeTab ?? 'all';
$stats          = $stats ?? [];
$integrity      = $integrity ?? [];
$items          = $items ?? [];
$contentTypes   = $contentTypes ?? [];
$workflowLabels = $workflowLabels ?? [];
$defaultCreateType = $activeTypeTab !== 'all' ? $activeTypeTab : 'article';
?>

<?= view('main/workspace/pages/admin/knowledge/_nav', ['activeKnwTab' => $activeTypeTab]) ?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div>
        <span class="wsh-hero__eyebrow">
            <iconify-icon icon="solar:book-2-bold-duotone"></iconify-icon>
            Pusat Pengetahuan PBJ
        </span>
        <h1 class="wsh-hero__title">Kelola Bunga Rampai PBJ</h1>
        <p class="wsh-hero__desc">
            Kelola Artikel, Studi Kasus, Tanya Jawab (FAQ), Template Dokumen, serta Media &amp; Galeri dalam satu studio kerja yang ringkas.
        </p>
    </div>

    <div class="wsh-spotlight">
        <div class="wsh-spotlight__top">
            <span class="wsh-spotlight__eyebrow">Ekosistem Pengetahuan</span>
            <span class="wsh-spotlight__pill"><?= number_format((int) ($stats['media'] ?? 0)) ?> Media Visual</span>
        </div>
        <h2 class="wsh-spotlight__title"><?= number_format((int) ($stats['published'] ?? 0)) ?> Konten Terbit Publik</h2>
        <p class="wsh-spotlight__sub">
            <?= number_format((int) ($stats['featured'] ?? 0)) ?> unggulan galeri &middot; <?= number_format((int) ($stats['categories'] ?? 0)) ?> kategori &middot; <?= number_format((int) ($stats['tags'] ?? 0)) ?> tagar
        </p>
        <div class="wsh-spotlight__meta">
            <a href="<?= route_to('workspace.admin.knowledge.create') . '?type=' . urlencode($defaultCreateType) ?>" class="wsh-spotlight__cta">
                <i class="fas fa-plus me-1"></i> Tambah Konten Baru
            </a>
        </div>
    </div>
</section>

<!-- Compact KPI Cards -->
<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-xl-3">
        <a href="<?= route_to('workspace.admin.knowledge') . '?tab=article' ?>" class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3 text-decoration-none">
            <span class="wsh-kpi-card__ico wsh-kpi-card__ico--navy flex-shrink-0"><i class="fas fa-newspaper"></i></span>
            <div class="min-w-0">
                <div class="h4 fw-bold text-navy mb-0"><?= number_format((int) ($stats['articles'] ?? 0)) ?></div>
                <div class="small text-muted text-truncate">Artikel PBJ</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="<?= route_to('workspace.admin.knowledge') . '?tab=case_study' ?>" class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3 text-decoration-none">
            <span class="wsh-kpi-card__ico wsh-kpi-card__ico--amber flex-shrink-0"><i class="fas fa-briefcase"></i></span>
            <div class="min-w-0">
                <div class="h4 fw-bold text-warning-emphasis mb-0"><?= number_format((int) ($stats['case_studies'] ?? 0)) ?></div>
                <div class="small text-muted text-truncate">Studi Kasus</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="<?= route_to('workspace.admin.knowledge') . '?tab=faq' ?>" class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3 text-decoration-none">
            <span class="wsh-kpi-card__ico wsh-kpi-card__ico--blue flex-shrink-0"><i class="fas fa-question-circle"></i></span>
            <div class="min-w-0">
                <div class="h4 fw-bold text-primary mb-0"><?= number_format((int) ($stats['faqs'] ?? 0)) ?></div>
                <div class="small text-muted text-truncate">Tanya Jawab FAQ</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="<?= route_to('workspace.admin.knowledge') . '?tab=template' ?>" class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3 text-decoration-none">
            <span class="wsh-kpi-card__ico wsh-kpi-card__ico--green flex-shrink-0"><i class="fas fa-file-download"></i></span>
            <div class="min-w-0">
                <div class="h4 fw-bold text-success mb-0"><?= number_format((int) ($stats['templates'] ?? 0)) ?></div>
                <div class="small text-muted text-truncate">Template Dokumen</div>
            </div>
        </a>
    </div>
</div>

<!-- Tabel Daftar Konten Bunga Rampai -->
<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">
                <?= $activeTypeTab === 'all' ? 'Seluruh Repositori Konten' : esc($contentTypes[$activeTypeTab] ?? 'Konten') ?> (<?= count($items) ?>)
            </h2>
            <p class="small text-muted mb-0">Status <strong>Unggulan</strong> hanya menentukan prioritas urutan kartu di galeri portal publik.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?= view('main/workspace/components/_audit_integritas_modal', [
                'modalId'         => 'wsKnwAuditModal',
                'title'           => 'Audit Integritas Bunga Rampai',
                'subtitle'        => 'Deteksi lampiran template lama, visibilitas terbit, dan residu carousel',
                'anomTotal'       => (int) ($integrity['total'] ?? 0),
                'buttonLabel'     => 'Audit Integritas',
                'reconcileAction' => route_to('workspace.admin.knowledge.reconcile'),
                'reconcileLabel'  => 'Rekonsiliasi Sekarang',
                'reconcileNote'   => 'Memisahkan berkas lampiran template dari cover gambar, menyinkronkan visibilitas publik, dan membersihkan flag carousel lama.',
                'metrics'         => [
                    ['label' => 'Template Lampiran di Cover', 'value' => (int) ($integrity['template_cover_overlap'] ?? 0), 'suffix' => 'template', 'tone' => 'warning'],
                    ['label' => 'Terbit tapi Visibilitas Internal', 'value' => (int) ($integrity['published_internal'] ?? 0), 'suffix' => 'konten', 'tone' => 'danger'],
                    ['label' => 'Residu Flag Carousel Konten', 'value' => (int) ($integrity['carousel_residue'] ?? 0), 'suffix' => 'item', 'tone' => 'info'],
                    ['label' => 'Konten Terbit Tanpa Kategori', 'value' => (int) ($integrity['no_category'] ?? 0), 'suffix' => 'catatan', 'tone' => 'info'],
                ],
            ]) ?>

            <div class="btn-group">
                <a href="<?= route_to('workspace.admin.knowledge.create') . '?type=' . urlencode($defaultCreateType) ?>" class="btn btn-primary btn-sm fw-semibold">
                    <i class="fas fa-plus me-1"></i>Tambah <?= esc($activeTypeTab === 'all' ? 'Konten' : ($contentTypes[$activeTypeTab] ?? 'Konten')) ?>
                </a>
                <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="visually-hidden">Pilih Tipe</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item small" href="<?= route_to('workspace.admin.knowledge.create') ?>?type=article"><i class="fas fa-newspaper text-primary me-2"></i>Artikel PBJ</a></li>
                    <li><a class="dropdown-item small" href="<?= route_to('workspace.admin.knowledge.create') ?>?type=case_study"><i class="fas fa-briefcase text-warning me-2"></i>Studi Kasus</a></li>
                    <li><a class="dropdown-item small" href="<?= route_to('workspace.admin.knowledge.create') ?>?type=faq"><i class="fas fa-question-circle text-info me-2"></i>Tanya Jawab (FAQ)</a></li>
                    <li><a class="dropdown-item small" href="<?= route_to('workspace.admin.knowledge.create') ?>?type=template"><i class="fas fa-file-download text-success me-2"></i>Template Dokumen</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="10" data-ws-title="Daftar Konten Bunga Rampai">
            <thead>
                <tr>
                    <th>Tipe</th>
                    <th>Judul &amp; Atribut</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th data-nosort="1" class="no-export">Unggulan Galeri</th>
                    <th class="text-end no-export" width="180" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada konten bunga rampai pada kategori ini.</td></tr>
                <?php else: foreach ($items as $it):
                    $kid   = (int) $it['id'];
                    $kType = (string) ($it['type'] ?? 'article');
                    $wf    = (string) ($it['workflow_status'] ?? 'draft');
                    $vis   = (string) ($it['visibility'] ?? 'public');
                    $isFeat = ! empty($it['featured']);

                    $typeBadge = match ($kType) {
                        'case_study' => ['label' => 'Studi Kasus', 'cls' => 'bg-warning-subtle text-warning-emphasis'],
                        'faq'        => ['label' => 'FAQ',         'cls' => 'bg-info-subtle text-info-emphasis'],
                        'template'   => ['label' => 'Template',    'cls' => 'bg-success-subtle text-success'],
                        default      => ['label' => 'Artikel',     'cls' => 'bg-primary-subtle text-primary'],
                    };

                    $publicUrl = match ($kType) {
                        'case_study' => site_url('bunga-rampai/studi-kasus/' . $it['slug']),
                        'template'   => site_url('bunga-rampai/template-dokumen/' . $it['slug']),
                        'faq'        => site_url('bunga-rampai/faq') . '#krCatFaq_' . $kid,
                        default      => site_url('bunga-rampai/artikel/' . $it['slug']),
                    };
                ?>
                    <tr>
                        <td data-label="Tipe">
                            <span class="badge <?= $typeBadge['cls'] ?>"><?= esc($typeBadge['label']) ?></span>
                        </td>
                        <td data-label="Judul">
                            <a href="<?= route_to('workspace.admin.knowledge.edit', $kid) ?>" class="fw-bold text-navy text-decoration-none d-block">
                                <?= esc($it['title']) ?>
                            </a>
                            <div class="small text-muted">
                                <?php if ($kType === 'template'): ?>
                                    <?= esc($it['document_category'] ?: 'Standar PBJ') ?> &middot; <?= esc($it['document_version'] ?: 'v1.0') ?>
                                <?php elseif ($kType === 'case_study'): ?>
                                    <?= esc($it['organization_unit'] ?: 'Pemprov Lampung') ?>
                                    <?= ! empty($it['procurement_stage']) ? ' · ' . esc($it['procurement_stage']) : '' ?>
                                <?php elseif ($kType === 'faq'): ?>
                                    Urutan #<?= (int) ($it['sort_order'] ?? 0) ?>
                                    <?= ! empty($it['legal_basis']) ? ' · ' . esc(mb_strimwidth((string) $it['legal_basis'], 0, 50, '...')) : '' ?>
                                <?php else: ?>
                                    <?= esc($it['author_name'] ?: 'Admin') ?>
                                    <?= ! empty($it['procurement_stage']) ? ' · ' . esc($it['procurement_stage']) : '' ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Kategori">
                            <?php if (empty($it['category_names'])): ?>
                                <span class="small text-muted">—</span>
                            <?php else: ?>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach (array_slice($it['category_names'], 0, 2) as $cn): ?>
                                        <span class="badge bg-light text-dark border" style="font-size: 0.7rem;"><?= esc($cn) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Status">
                            <span class="badge <?= $wf === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= esc($workflowLabels[$wf] ?? $wf) ?>
                            </span>
                            <div class="small text-muted mt-1"><?= $vis === 'public' ? 'Publik' : esc(ucfirst($vis)) ?></div>
                        </td>
                        <td data-label="Unggulan">
                            <form action="<?= route_to('workspace.admin.knowledge.toggle-featured', $kid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm rounded-pill px-3 <?= $isFeat ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary' ?>">
                                    <i class="fas fa-star me-1"></i><?= $isFeat ? 'Unggulan #' . ((int) ($it['carousel_order'] ?? 1)) : 'Reguler' ?>
                                </button>
                            </form>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <?php if ($wf === 'published' && $vis === 'public'): ?>
                                <a href="<?= esc($publicUrl, 'attr') ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-2" title="Lihat di Portal">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            <?php endif; ?>
                            <a href="<?= route_to('workspace.admin.knowledge.edit', $kid) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Ubah Konten">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.knowledge.toggle-status', $kid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" title="<?= $wf === 'published' ? 'Kembalikan ke Draft' : 'Terbitkan Sekarang' ?>">
                                    <i class="fas <?= $wf === 'published' ? 'fa-eye-slash' : 'fa-paper-plane' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.knowledge.delete', $kid) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Arsipkan / Hapus"
                                        data-confirm="Arsipkan konten &quot;<?= esc($it['title'], 'attr') ?>&quot;?" data-title="Arsipkan Konten" data-type="danger" data-btn-text="Ya, Arsipkan">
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
