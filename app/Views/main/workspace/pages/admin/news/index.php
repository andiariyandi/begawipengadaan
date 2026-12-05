<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/news/_nav', ['activeNewsTab' => 'index']) ?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div class="wsh-hero__grid">
        <div>
            <h1 class="wsh-hero__title">Pusat Kelola Berita &amp; Publikasi PBJ</h1>
            <p class="wsh-hero__desc mb-0">
                Kelola redaksi berita, kategori publikasi, sampul artikel, status tayang &amp; visibilitas publik/internal, serta penetapan Berita Unggulan &amp; Hero Slider halaman Berita Portal BegawiPengadaan.
            </p>
        </div>
        <div>
            <div class="wsh-spotlight">
                <div class="wsh-spotlight__top">
                    <span class="wsh-spotlight__eyebrow">
                        <iconify-icon icon="solar:document-text-bold-duotone"></iconify-icon>
                        <span>Redaksi Portal Live</span>
                    </span>
                    <span class="badge bg-success text-white rounded-pill px-2"><?= (int) ($summary['published'] ?? 0) ?> Tayang</span>
                </div>
                <h3 class="wsh-spotlight__title"><?= (int) ($summary['total'] ?? 0) ?> Artikel Terdaftar</h3>
                <p class="wsh-spotlight__sub">
                    <?= (int) ($summary['featured'] ?? 0) ?> Berita Unggulan &middot; <?= number_format((int) ($summary['total_views'] ?? 0)) ?> Total Pembacaan
                </p>
                <a href="<?= route_to('workspace.admin.news.create') ?>" class="wsh-spotlight__cta">
                    <iconify-icon icon="solar:pen-new-square-bold"></iconify-icon>
                    <span>Tulis Berita Baru</span>
                </a>
            </div>
        </div>
    </div>
</section>

<?php
$anomTotal = (int) ($anomalies['missing_cover'] ?? 0)
    + (int) ($anomalies['missing_category'] ?? 0)
    + (int) ($anomalies['pub_no_date'] ?? 0)
    + (int) ($anomalies['carousel_no_ord'] ?? 0);
?>
<div class="wsh-panel p-3 mb-4 border-start border-4 <?= $anomTotal > 0 ? 'border-warning' : 'border-success' ?>">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-1">
                <i class="fas <?= $anomTotal > 0 ? 'fa-exclamation-triangle text-warning' : 'fa-check-circle text-success' ?> me-2"></i>
                Audit Kelengkapan &amp; Metadata Berita
            </h2>
            <div class="d-flex flex-wrap gap-2 small">
                <span class="badge <?= ($anomalies['missing_cover'] ?? 0) > 0 ? 'bg-info-subtle text-info' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Belum Ada Cover Unggahan: <?= (int) ($anomalies['missing_cover'] ?? 0) ?>
                </span>
                <span class="badge <?= ($anomalies['missing_category'] ?? 0) > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Tanpa Kategori: <?= (int) ($anomalies['missing_category'] ?? 0) ?>
                </span>
                <span class="badge <?= ($anomalies['pub_no_date'] ?? 0) > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Tayang Tanpa Tanggal Terbit: <?= (int) ($anomalies['pub_no_date'] ?? 0) ?>
                </span>
                <span class="badge <?= ($anomalies['carousel_no_ord'] ?? 0) > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Carousel Tanpa Nomor Urut: <?= (int) ($anomalies['carousel_no_ord'] ?? 0) ?>
                </span>
            </div>
        </div>
        <form action="<?= route_to('workspace.admin.news.reconcile') ?>" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold"
                    data-confirm="Sinkronkan tanggal terbit berita yang tayang, visibilitas kosong, dan nomor urut carousel secara otomatis?"
                    data-title="Rekonsiliasi Berita" data-type="info" data-btn-text="Ya, Sinkronkan">
                <i class="fas fa-sync-alt me-1"></i>Rekonsiliasi Metadata
            </button>
        </form>
    </div>
</div>

<?php
$kpis = [
    ['title' => 'Berita Terbit', 'val' => (int) ($summary['published'] ?? 0), 'sub' => (int) ($summary['draft'] ?? 0) . ' draft · ' . (int) ($summary['in_review'] ?? 0) . ' review', 'ico' => 'solar:verified-check-bold-duotone', 'tone' => 'is-emerald'],
    ['title' => 'Unggulan & Carousel', 'val' => (int) ($summary['featured'] ?? 0), 'sub' => (int) ($summary['carousel'] ?? 0) . ' aktif di Hero Slider Berita', 'ico' => 'solar:star-shine-bold-duotone', 'tone' => 'is-amber'],
    ['title' => 'Kategori Berita Aktif', 'val' => (int) ($summary['categories'] ?? 0), 'sub' => 'Topik kanal informasi PBJ', 'ico' => 'solar:tag-bold-duotone', 'tone' => 'is-sky'],
    ['title' => 'Total Pembacaan', 'val' => (int) ($summary['total_views'] ?? 0), 'sub' => 'Akumulasi view artikel publik', 'ico' => 'solar:eye-bold-duotone', 'tone' => ''],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($kpis as $k): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="wsh-panel p-3 h-100 d-flex align-items-center gap-3">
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

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Daftar Artikel Berita (Urut: Unggulan #1 &rarr; Terbaru)</h2>
            <p class="small text-muted mb-0">Ubah konten, sampul, status tayang, maupun pin ke Hero Slider Berita secara langsung.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= route_to('workspace.admin.news.categories') ?>" class="btn btn-sm btn-outline-secondary rounded-3">
                <i class="fas fa-tags me-1"></i>Kelola Kategori
            </a>
            <a href="<?= route_to('workspace.admin.news.create') ?>" class="btn btn-sm btn-primary rounded-3 fw-semibold">
                <i class="fas fa-plus me-1"></i>Tulis Berita Baru
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="82">Cover</th>
                    <th>Judul &amp; Kategori</th>
                    <th>Visibilitas &amp; Tayang</th>
                    <th>Pembaca</th>
                    <th>Status</th>
                    <th class="text-end" width="210">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada berita terdaftar.</td></tr>
                <?php else: foreach ($items as $it):
                    $cover = ! empty($it['cover_file_id'])
                        ? site_url('file/' . (int) $it['cover_file_id'])
                        : (! empty($it['cover_path']) ? base_url(ltrim((string) $it['cover_path'], '/')) : base_url('assets/main/images/blog/blog-1-1.jpg'));
                    $ws = (string) ($it['workflow_status'] ?? 'draft');
                    $badgeCls = match ($ws) {
                        'published' => 'bg-success-subtle text-success',
                        'in_review' => 'bg-warning-subtle text-warning',
                        'archived'  => 'bg-dark-subtle text-dark',
                        default     => 'bg-secondary-subtle text-secondary',
                    };
                ?>
                    <tr>
                        <td>
                            <img src="<?= esc($cover, 'attr') ?>" alt="<?= esc($it['title'], 'attr') ?>"
                                 class="rounded-3 border" style="width:72px; height:48px; object-fit:cover;">
                            <?php if (empty($it['cover_file_id'])): ?>
                                <div class="text-center text-muted" style="font-size: 0.65rem;">Fallback</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-bold text-navy">
                                <?= esc($it['title']) ?>
                                <?php if (! empty($it['is_featured'])): ?>
                                    <span class="badge bg-warning text-dark ms-1">
                                        <i class="fas fa-star"></i> Unggulan<?= ! empty($it['carousel_order']) ? ' #' . (int) $it['carousel_order'] : '' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted">
                                <span class="badge bg-light text-dark border"><?= esc($it['category_name'] ?? 'Tanpa Kategori') ?></span>
                                &middot; <?= esc($it['author_name'] ?? 'Redaksi') ?>
                            </div>
                        </td>
                        <td class="small text-muted">
                            <div><span class="badge bg-info-subtle text-info text-uppercase"><?= esc($it['visibility'] ?? 'public') ?></span></div>
                            <div class="mt-1"><?= ! empty($it['published_at']) ? date('d M Y H:i', strtotime((string) $it['published_at'])) : 'Belum terbit' ?></div>
                        </td>
                        <td class="small fw-semibold text-navy">
                            <i class="far fa-eye text-muted me-1"></i><?= number_format((int) ($it['view_count'] ?? 0)) ?>
                        </td>
                        <td>
                            <span class="badge <?= $badgeCls ?>"><?= esc(ucfirst(str_replace('_', ' ', $ws))) ?></span>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($ws === 'published' && ($it['visibility'] ?? 'public') === 'public'): ?>
                                <a href="<?= site_url('berita/' . ($it['slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer"
                                   class="btn btn-sm btn-outline-info rounded-2" title="Lihat di Landing">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            <?php endif; ?>
                            <a href="<?= route_to('workspace.admin.news.edit', $it['id']) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Ubah Berita">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.news.toggle-spotlight', $it['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm <?= ! empty($it['is_featured']) ? 'btn-warning' : 'btn-outline-warning' ?> rounded-2"
                                        title="Toggle Unggulan &amp; Hero Slider"
                                        data-confirm="<?= ! empty($it['is_featured']) ? 'Lepas berita ini dari daftar Unggulan &amp; Hero Carousel?' : 'Jadikan berita ini Unggulan &amp; tampil di Hero Carousel?' ?>"
                                        data-title="Sorotan Berita" data-type="info" data-btn-text="Ya, Ubah">
                                    <i class="fas fa-star"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.news.toggle-status', $it['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-2"
                                        title="<?= $ws === 'published' ? 'Turunkan ke Draft' : 'Terbitkan' ?>"
                                        data-confirm="<?= $ws === 'published' ? 'Tarik berita ini ke status Draft?' : 'Terbitkan berita ini ke portal publik?' ?>"
                                        data-title="Status Publikasi" data-type="warning" data-btn-text="Ya, Ubah">
                                    <i class="fas <?= $ws === 'published' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.news.delete', $it['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus artikel berita &quot;<?= esc($it['title'], 'attr') ?>&quot;?"
                                        data-title="Hapus Berita" data-type="danger" data-btn-text="Ya, Hapus">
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
