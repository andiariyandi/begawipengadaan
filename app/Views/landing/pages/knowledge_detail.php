<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-knowledge.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-knowledge.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-knowledge.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$item         = $item ?? [];
$bookmarkType = $bookmarkType ?? 'knowledge_article';
$catalogType  = (string) ($catalogType ?? 'articles');
$fileMeta     = $fileMeta ?? null;
$related      = $related ?? [];
$stats        = $stats ?? [];
$topArticles  = $topArticles ?? [];

$catalogTitleMap = [
    'articles'  => 'Artikel PBJ',
    'cases'     => 'Studi Kasus',
    'templates' => 'Template Dokumen',
    'faqs'      => 'Tanya Jawab (FAQ)',
];
$catalogUrlMap = [
    'articles'  => site_url('bunga-rampai/artikel'),
    'cases'     => site_url('bunga-rampai/studi-kasus'),
    'templates' => site_url('bunga-rampai/template-dokumen'),
    'faqs'      => site_url('bunga-rampai/faq'),
];

$catalogTitle = $catalogTitleMap[$catalogType] ?? 'Artikel PBJ';
$catalogUrl   = $catalogUrlMap[$catalogType] ?? site_url('bunga-rampai/artikel');
$itemTitle    = (string) ($item['title'] ?? ($itemTitle ?? 'Konten Bunga Rampai'));

$isCoverImg = false;
if (! empty($item['file_original_name'])) {
    $cExt       = strtolower(pathinfo((string) $item['file_original_name'], PATHINFO_EXTENSION));
    $isCoverImg = in_array($cExt, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true);
}
$coverImg = ! empty($item['cover_url'])
    ? (str_starts_with((string) $item['cover_url'], 'http') ? (string) $item['cover_url'] : base_url(ltrim((string) $item['cover_url'], '/')))
    : (! empty($item['cover_file_id']) && $isCoverImg
        ? site_url('file/' . (int) $item['cover_file_id'])
        : base_url('assets/main/images/blog/blog-2-1.jpg'));

$readingTime = (int) ($item['reading_time'] ?? 5);
$pubDate     = ! empty($item['published_at']) ? date('d F Y', strtotime((string) $item['published_at'])) : 'Terbaru';
$shareUrl    = current_url();

$sev      = strtolower((string) ($item['case_severity'] ?? 'medium'));
$sevLabel = match ($sev) {
    'critical' => 'Risiko Kritis',
    'high'     => 'Risiko Tinggi',
    'low'      => 'Risiko Rendah',
    default    => 'Risiko Sedang',
};
$sevPillCls = in_array($sev, ['critical', 'high'], true) ? 'evt-d-pill--amber' : 'evt-d-pill--blue';

$stageTone = match ($catalogType) {
    'cases'     => 'kr-stage--case',
    'templates' => 'kr-stage--template',
    default     => 'kr-stage--article',
};
$typePillCls = match ($catalogType) {
    'cases'     => 'evt-d-pill--amber',
    'templates' => 'evt-d-pill--green',
    default     => 'evt-d-pill--blue',
};

$downloadUrl = $catalogType === 'templates' && ! empty($item['slug'])
    ? route_to('public.knowledge.templates.download', $item['slug'])
    : null;
?>

<section class="evt-detail-section evt-d-section evt-d-section--compact kr-detail-section">
    <div class="container">

        <!-- Compact Sticky Mobile App Bar (< 768px) -->
        <div class="evt-mob-appbar evt-mob-appbar--sticky d-md-none">
            <a href="<?= esc($catalogUrl, 'attr') ?>" class="evt-mob-appbar__back" aria-label="Kembali ke <?= esc($catalogTitle) ?>">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <span class="d-block text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;"><?= esc($catalogTitle) ?></span>
                <p class="evt-mob-appbar__title text-truncate"><?= esc($itemTitle) ?></p>
            </div>
            <button type="button" class="evt-mob-appbar__back" onclick="window.krCopyShare('<?= esc($shareUrl, 'js') ?>', this)" aria-label="Bagikan Tautan" title="Salin Tautan">
                <i class="fas fa-share-alt text-primary"></i>
            </button>
        </div>

        <!-- Breadcrumb (Hidden on Mobile < 768px) -->
        <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <a href="<?= site_url('bunga-rampai') ?>">Bunga Rampai</a>
            <span class="sep">/</span>
            <a href="<?= esc($catalogUrl, 'attr') ?>"><?= esc($catalogTitle) ?></a>
            <span class="sep">/</span>
            <span class="current text-truncate"><?= esc(mb_strimwidth($itemTitle, 0, 48, '...')) ?></span>
        </nav>

        <!-- ================================================================
             PRECISION HEADER DETAIL CARD + ACTION BOX
             ================================================================ -->
        <div class="evt-stage kr-stage <?= $stageTone ?> mb-3">
            <div class="row g-0 align-items-stretch">

                <!-- Cover Media -->
                <div class="col-lg-3 kr-stage__mediawrap">
                    <div class="evt-stage__media h-100">
                        <img src="<?= esc((string) $coverImg, 'attr') ?>" alt="<?= esc($itemTitle) ?>" loading="eager">
                    </div>
                </div>

                <!-- Summary Folio Column -->
                <div class="col-lg-5 kr-folio__main">
                    <?php
                    $krEyebrowTone = match ($catalogType) {
                        'cases'     => 'lp-eyebrow--amber',
                        'templates' => 'lp-eyebrow--emerald',
                        default     => '',
                    };
                    $krDotCls = match ($catalogType) {
                        'cases'     => 'is-amber',
                        'templates' => 'is-green',
                        default     => 'is-blue',
                    };
                    ?>
                    <div class="lp-eyebrow <?= $krEyebrowTone ?>">
                        <span class="evt-dot <?= $krDotCls ?>"></span>
                        <span><?= esc($catalogTitle) ?></span>
                        <?php if ((int) ($item['featured'] ?? 0) === 1): ?>
                            <span class="sep">&middot;</span>
                            <span class="lp-eyebrow__meta"><i class="fas fa-star text-warning me-1"></i>Pilihan Editor</span>
                        <?php endif; ?>
                        <?php if ($catalogType === 'cases' && ! empty($item['case_severity'])): ?>
                            <span class="sep">&middot;</span>
                            <span class="lp-eyebrow__meta"><?= esc($sevLabel) ?></span>
                        <?php endif; ?>
                    </div>

                    <h1 class="kr-folio__title"><?= esc($itemTitle) ?></h1>
                    <?php if (! empty($item['summary'])): ?>
                        <p class="kr-folio__sub"><?= esc(mb_strimwidth((string) $item['summary'], 0, 180, '...')) ?></p>
                    <?php endif; ?>

                    <div class="kr-folio__facts">
                        <div class="kr-folio__factchip">
                            <i class="fas fa-user-circle text-primary"></i>
                            <strong><?= esc($item['author_name'] ?? 'Biro PBJ Lampung') ?></strong>
                        </div>
                        <div class="kr-folio__factchip">
                            <i class="far fa-calendar-alt text-success"></i>
                            <strong><?= esc($pubDate) ?></strong>
                        </div>
                        <div class="kr-folio__factchip">
                            <i class="far fa-clock text-warning"></i>
                            <strong><?= $readingTime ?> mnt baca</strong>
                        </div>
                    </div>
                </div>

                <!-- Action Box Column -->
                <div class="col-lg-4 kr-folio__aside">
                    <div class="kr-seal-box">
                        <span class="kr-seal-box__ico">
                            <i class="fas <?= $catalogType === 'templates' ? 'fa-file-download' : ($catalogType === 'cases' ? 'fa-shield-alt' : 'fa-book-open') ?>"></i>
                        </span>
                        <div class="min-w-0">
                            <span class="kr-seal-box__title"><?= $catalogType === 'templates' ? 'Template Dokumen PBJ' : 'Referensi Terverifikasi' ?></span>
                            <span class="kr-seal-box__meta">
                                <?php if ($catalogType === 'templates' && ! empty($fileMeta)): ?>
                                    <?= esc(strtoupper((string) ($fileMeta['extension'] ?? 'DOCX'))) ?> &middot; <?= number_format((float) ($fileMeta['size_bytes'] ?? 0) / 1024, 0) ?> KB
                                <?php else: ?>
                                    Biro PBJ Provinsi Lampung
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <?php if ($downloadUrl !== null): ?>
                            <a href="<?= esc($downloadUrl, 'attr') ?>" class="kr-btn kr-btn--primary kr-btn--full">
                                <i class="fas fa-download"></i> Unduh Berkas Template
                            </a>
                        <?php elseif (! empty($item['source_url'])): ?>
                            <a href="<?= esc($item['source_url'], 'attr') ?>" target="_blank" rel="noopener" class="kr-btn kr-btn--primary kr-btn--full">
                                <i class="fas fa-external-link-alt"></i> Buka Sumber Resmi
                            </a>
                        <?php endif; ?>
                        <a href="<?= esc($catalogUrl, 'attr') ?>" class="kr-btn kr-btn--neutral kr-btn--full">
                            <i class="fas fa-arrow-left"></i> Kembali ke <?= esc($catalogTitle) ?>
                        </a>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                        <?php if ($bookmarkType !== null): ?>
                            <?= view('landing/components/bookmark_button', [
                                'type'  => $bookmarkType,
                                'id'    => (int) ($item['id'] ?? 0),
                                'title' => $item['title'] ?? null,
                                'size'  => 'sm',
                            ]) ?>
                        <?php endif; ?>
                        <div class="d-inline-flex align-items-center gap-1 ms-auto">
                            <button type="button" class="kr-btn kr-btn--sm kr-btn--neutral kr-btn--icon" onclick="krCopyShare('<?= esc($shareUrl, 'js') ?>', this)" title="Salin tautan" aria-label="Salin tautan">
                                <i class="fas fa-link"></i>
                            </button>
                            <a href="https://wa.me/?text=<?= urlencode($itemTitle . ' — ' . $shareUrl) ?>" target="_blank" rel="noopener" class="kr-btn kr-btn--sm kr-btn--soft kr-btn--icon" title="Bagikan WhatsApp" aria-label="Bagikan WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- ================================================================
             2-COLUMN CONTENT GRID (BODY + SIDEBAR)
             ================================================================ -->
        <div class="row g-3 g-lg-4">
            <div class="col-lg-8">
                <article class="evt-d-card evt-d-card--compact mb-3">
                    <?php if (! empty($item['summary'])): ?>
                        <div class="evt-d-checkitem mb-3" style="border-left: 3px solid #0c5aa6;">
                            <i class="fas fa-info-circle text-primary"></i>
                            <div>
                                <strong>Ringkasan Materi</strong>
                                <span><?= nl2br(esc((string) $item['summary'])) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <h2 class="evt-d-section-title mb-2">
                        <span class="ico"><i class="fas fa-align-left"></i></span>
                        <span><?= $catalogType === 'templates' ? 'Petunjuk Penggunaan &amp; Uraian' : 'Uraian Lengkap' ?></span>
                    </h2>

                    <div class="knowledge-content mb-3">
                        <?php if (! empty($item['content'])): ?>
                            <?= nl2br(esc((string) $item['content'])) ?>
                        <?php else: ?>
                            <p class="text-muted fst-italic">Uraian konten lengkap belum tersedia.</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($catalogType === 'cases' && ! empty($item['resolution_summary'])): ?>
                        <div class="evt-d-checkitem mb-3" style="background: #fff7ed; border-color: #fed7aa; border-left: 4px solid #ea580c;">
                            <i class="fas fa-lightbulb text-warning"></i>
                            <div>
                                <strong>Pelajaran Berharga &amp; Solusi Rekomendasi</strong>
                                <span><?= nl2br(esc((string) $item['resolution_summary'])) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (! empty($item['legal_basis'])): ?>
                        <div class="evt-d-checkitem mb-3">
                            <i class="fas fa-balance-scale text-primary"></i>
                            <div>
                                <strong>Dasar Hukum &amp; Rujukan Regulasi</strong>
                                <span><?= nl2br(esc((string) $item['legal_basis'])) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($downloadUrl !== null): ?>
                        <div class="kr-seal-box mt-3">
                            <span class="kr-seal-box__ico"><i class="fas fa-file-download"></i></span>
                            <div class="min-w-0 flex-grow-1">
                                <span class="kr-seal-box__title"><?= esc($itemTitle) ?></span>
                                <span class="kr-seal-box__meta">
                                    <?= ! empty($fileMeta)
                                        ? esc($fileMeta['original_name']) . ' · ' . esc(strtoupper((string) $fileMeta['extension'])) . ' · ' . number_format((float) $fileMeta['size_bytes'] / 1024, 1) . ' KB'
                                        : 'Dokumen siap unduh dan disesuaikan untuk paket pengadaan OPD.' ?>
                                </span>
                            </div>
                            <a href="<?= esc($downloadUrl, 'attr') ?>" class="kr-btn kr-btn--sm kr-btn--amber flex-shrink-0">
                                <i class="fas fa-download"></i> Unduh
                            </a>
                        </div>
                    <?php endif; ?>
                </article>

                <!-- Related Items Showcase -->
                <?php if (! empty($related)): ?>
                    <div class="evt-d-card evt-d-card--compact mb-3">
                        <div class="lrn-sec-head mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 class="evt-d-section-title mb-0">
                                <span class="ico"><i class="fas fa-bookmark"></i></span>
                                <span>Materi Terkait</span>
                            </h2>
                            <a href="<?= esc($catalogUrl, 'attr') ?>" class="text-xs fw-bold text-primary text-decoration-none">
                                Lihat Semua <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        <div class="row g-2">
                            <?php foreach ($related as $rel):
                                $relRoute = match ($rel['type']) {
                                    'case_study' => 'public.knowledge.case-study.detail',
                                    'template'   => 'public.knowledge.templates.detail',
                                    default      => 'public.knowledge.article.detail',
                                };
                                $relUrl = route_to($relRoute, $rel['slug']);
                            ?>
                                <div class="col-md-4">
                                    <div class="kr-template-box h-100">
                                        <span class="evt-d-pill evt-d-pill--slate mb-2 align-self-start"><?= (int) ($rel['reading_time'] ?? 5) ?> mnt baca</span>
                                        <h3 class="kr-template-box__title mb-2">
                                            <a href="<?= esc($relUrl, 'attr') ?>"><?= esc($rel['title']) ?></a>
                                        </h3>
                                        <div class="kr-template-box__actions">
                                            <a href="<?= esc($relUrl, 'attr') ?>" class="kr-btn kr-btn--sm kr-btn--soft kr-btn--full">
                                                Buka Materi <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sticky Sidebar -->
            <div class="col-lg-4">
                <aside class="evt-d-side">
                    <div class="evt-sideblock">
                        <h3 class="evt-sideblock__title">
                            <i class="fas fa-info-circle text-primary"></i>
                            <span>Informasi Materi</span>
                        </h3>
                        <div class="kr-meta-list">
                            <div class="kr-meta-row"><span>Kategori Konten</span><strong><?= esc($catalogTitle) ?></strong></div>
                            <div class="kr-meta-row"><span>Status Publikasi</span><strong class="text-success">Terverifikasi</strong></div>
                            <?php if (! empty($item['procurement_stage'])): ?>
                                <div class="kr-meta-row"><span>Tahapan PBJ</span><strong><?= esc($item['procurement_stage']) ?></strong></div>
                            <?php endif; ?>
                            <?php if (! empty($item['organization_unit'])): ?>
                                <div class="kr-meta-row"><span>Unit Kerja</span><strong><?= esc($item['organization_unit']) ?></strong></div>
                            <?php endif; ?>
                            <?php if ($catalogType === 'cases' && ! empty($item['case_severity'])): ?>
                                <div class="kr-meta-row"><span>Tingkat Risiko</span><strong><?= esc($sevLabel) ?></strong></div>
                            <?php endif; ?>
                            <?php if ($catalogType === 'templates' && ! empty($item['document_category'])): ?>
                                <div class="kr-meta-row"><span>Format</span><strong><?= esc($item['document_category']) ?></strong></div>
                            <?php endif; ?>
                            <?php if ($catalogType === 'templates' && ! empty($item['document_version'])): ?>
                                <div class="kr-meta-row"><span>Versi</span><strong><?= esc($item['document_version']) ?></strong></div>
                            <?php endif; ?>
                            <div class="kr-meta-row"><span>Estimasi Baca</span><strong><?= $readingTime ?> Menit</strong></div>
                            <div class="kr-meta-row"><span>Penulis</span><strong><?= esc($item['author_name'] ?? 'Biro PBJ Lampung') ?></strong></div>
                            <div class="kr-meta-row"><span>Terbit</span><strong><?= esc($pubDate) ?></strong></div>
                            <?php if (! empty($fileMeta)): ?>
                                <div class="kr-meta-row"><span>Berkas</span><strong><?= esc($fileMeta['original_name']) ?></strong></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (! empty($topArticles)): ?>
                        <div class="evt-sideblock">
                            <h3 class="evt-sideblock__title">
                                <i class="fas fa-newspaper text-primary"></i>
                                <span>Artikel PBJ Terbaru</span>
                            </h3>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach (array_slice($topArticles, 0, 3) as $aRank => $aItem): ?>
                                    <div class="berita-trend">
                                        <div class="berita-trend__rank is-top"><?= $aRank + 1 ?></div>
                                        <div class="berita-trend__body">
                                            <h4 class="berita-trend__title">
                                                <a href="<?= route_to('public.knowledge.article.detail', $aItem['slug']) ?>">
                                                    <?= esc($aItem['title']) ?>
                                                </a>
                                            </h4>
                                            <div class="berita-trend__meta">
                                                <span><i class="far fa-clock text-primary me-1"></i> <?= (int) ($aItem['reading_time'] ?? 5) ?> mnt</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="evt-sideblock">
                        <h3 class="evt-sideblock__title">
                            <i class="fas fa-graduation-cap text-warning"></i>
                            <span>Arena Belajar PBJ</span>
                        </h3>
                        <p class="small text-muted mb-3">Daftarkan diri ke program kurikulum dan kelas pelatihan aktif di Arena Belajar.</p>
                        <a href="<?= site_url('arena-belajar') ?>" class="kr-btn kr-btn--sm kr-btn--soft kr-btn--full">
                            Buka Arena Belajar <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </aside>
            </div>
        </div>

    </div>
</section>

<script>
window.krCopyShare = function (url, btn) {
    var done = function () {
        if (typeof window.lpShowToast === 'function') {
            window.lpShowToast('Tautan materi berhasil disalin ke papan klip!', 'success');
        }
        if (!btn) return;
        var orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        setTimeout(function () { btn.innerHTML = orig; }, 1600);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(done).catch(function () {});
        return;
    }
    var tmp = document.createElement('input');
    tmp.value = url;
    document.body.appendChild(tmp);
    tmp.select();
    try {
        document.execCommand('copy');
        done();
    } catch (e) {}
    document.body.removeChild(tmp);
};
</script>

<?php
$kbLoggedIn = session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0;
$kbUserId   = (int) session()->get('user_id');
$kbItemId   = (int) ($item['id'] ?? 0);
if (! $kbLoggedIn) {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Login',
        'icon'    => 'fas fa-sign-in-alt',
        'url'     => route_to('dashboard.auth.login'),
        'variant' => 'cta',
    ];
} elseif ($bookmarkType !== null && $kbItemId > 0) {
    $kbSaved = false;
    try {
        $kbSaved = (new \App\Models\Knowledge\BookmarkModel())->exists($kbUserId, $bookmarkType, $kbItemId);
    } catch (\Throwable) {
        $kbSaved = false;
    }
    $GLOBALS['bp_mob_slot5'] = [
        'type'    => 'form',
        'action'  => route_to('public.bookmark.toggle'),
        'hidden'  => ['type' => $bookmarkType, 'id' => $kbItemId],
        'label'   => $kbSaved ? 'Tersimpan' : 'Simpan',
        'icon'    => $kbSaved ? 'fas fa-bookmark' : 'far fa-bookmark',
        'variant' => $kbSaved ? 'success' : 'cta',
    ];
}
?>

<?= $this->endSection() ?>
