<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-regulation.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-regulation.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-regulation.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$regulation    = $regulation ?? [];
$versions      = $versions ?? [];
$relations     = $relations ?? [];
$competencies  = $competencies ?? [];
$related       = $related ?? [];
$categories    = $categories ?? [];
$stats         = $stats ?? [];
$viewMode      = $viewMode ?? 'detail';
$latestVersion = ! empty($versions) ? $versions[0] : null;

$idMonths = [
    'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April',
    'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus',
    'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
];
$formatDateId = static function (?string $dateStr) use ($idMonths): string {
    if (empty($dateStr)) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if (! $ts) {
        return '-';
    }
    return date('d', $ts) . ' ' . ($idMonths[date('F', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
};

$legalStatus = strtolower((string) ($regulation['legal_status'] ?? 'active'));
if (in_array($legalStatus, ['amended', 'diubah'], true)) {
    $dotColorClass = 'is-amber';
    $stageToneCls  = 'reg-stage--amended';
    $statusLabel   = 'Telah Diubah';
    $statusPillCls = 'evt-d-pill--amber';
} elseif (in_array($legalStatus, ['revoked', 'dicabut', 'expired', 'kedaluwarsa'], true)) {
    $dotColorClass = 'is-slate';
    $stageToneCls  = 'reg-stage--revoked';
    $statusLabel   = ($legalStatus === 'expired' || $legalStatus === 'kedaluwarsa') ? 'Kedaluwarsa' : 'Telah Dicabut';
    $statusPillCls = 'evt-d-pill--slate';
} else {
    $dotColorClass = 'is-green';
    $stageToneCls  = 'reg-stage--active';
    $statusLabel   = 'Berlaku Resmi';
    $statusPillCls = 'evt-d-pill--green';
}

$regSlug       = (string) ($regulation['slug'] ?? '');
$docNumber     = (string) ($regulation['document_number'] ?? 'Dokumen Regulasi');
$docTitle      = (string) ($regulation['title'] ?? '-');
$catName       = (string) ($regulation['category_name'] ?? 'Regulasi PBJ');
$catSlug       = (string) ($regulation['category_slug'] ?? '');
$docYear       = (string) ($regulation['document_year'] ?? date('Y'));
$issuerName    = (string) ($regulation['issuer_name'] ?? 'Pemerintah');
$verNum        = (string) ($regulation['current_version_number'] ?? ($latestVersion['version_number'] ?? '1'));
$dlCount       = (int) ($regulation['download_count'] ?? 0);
$officialDate  = $formatDateId($regulation['official_date'] ?? null);
$effectiveDate = $formatDateId($regulation['effective_date'] ?? null);

$hasFile     = ! empty($latestVersion['file_id']) || ! empty($regulation['current_file_id']);
$rawBytes    = ! empty($latestVersion['size_bytes']) ? (float) $latestVersion['size_bytes'] : (float) ($regulation['current_file_size'] ?? 0);
$fileSize    = $rawBytes > 0 ? number_format($rawBytes / 1024, 0) . ' KB' : 'PDF';
$fileExt     = strtoupper((string) ($regulation['current_file_ext'] ?? 'PDF'));
$fileName    = (string) ($regulation['current_file_name'] ?? ($latestVersion['original_name'] ?? $docNumber . '.pdf'));
$downloadUrl = site_url('regulasi/' . $regSlug . '/unduh');
$previewUrl  = site_url('regulasi/' . $regSlug . '/preview');
$shareUrl    = site_url('regulasi/' . $regSlug);

$catCoverId    = (int) ($regulation['category_cover_file_id'] ?? 0);
$resolvedCover = $catCoverId > 0
    ? site_url('file/' . $catCoverId)
    : (! empty($regulation['cover_file_id'])
        ? site_url('file/' . (int) $regulation['cover_file_id'])
        : (! empty($regulation['cover_image_path']) ? base_url($regulation['cover_image_path']) : null));

$visibleCategories = [];
foreach ($categories as $cIt) {
    $cNameUpper = strtoupper((string) ($cIt['name'] ?? ''));
    $isCActive  = (int) ($regulation['category_id'] ?? 0) === (int) ($cIt['id'] ?? 0);
    if ((str_starts_with($cNameUpper, 'QA AUDIT') || str_starts_with($cNameUpper, 'TEST')) && ! $isCActive) {
        continue;
    }
    $visibleCategories[] = $cIt;
}
?>

<section class="evt-detail-section evt-d-section evt-d-section--compact reg-detail-section">
    <div class="container">

        <!-- Compact Sticky Mobile App Bar (< 768px) -->
        <div class="evt-mob-appbar evt-mob-appbar--sticky d-md-none">
            <a href="<?= site_url('regulasi') ?>" class="evt-mob-appbar__back" aria-label="Kembali ke Pusat Regulasi">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <span class="d-block text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;"><?= esc($catName) ?> &middot; <?= esc($statusLabel) ?></span>
                <p class="evt-mob-appbar__title text-truncate"><?= esc($docNumber) ?></p>
            </div>
            <button type="button" class="evt-mob-appbar__back" id="btnMobShareReg" aria-label="Salin Tautan Regulasi" title="Salin Tautan">
                <i class="fas fa-share-alt text-primary"></i>
            </button>
        </div>

        <!-- Compact Breadcrumb (Hidden on Mobile < 768px) -->
        <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <a href="<?= site_url('regulasi') ?>">Regulasi PBJ</a>
            <?php if ($catName !== '' && $catSlug !== ''): ?>
                <span class="sep">/</span>
                <a href="<?= site_url('regulasi/kategori/' . $catSlug) ?>"><?= esc($catName) ?></a>
            <?php elseif ($catName !== ''): ?>
                <span class="sep">/</span>
                <a href="<?= site_url('regulasi?category_id=' . (int) ($regulation['category_id'] ?? 0)) ?>"><?= esc($catName) ?></a>
            <?php endif; ?>
            <span class="sep">/</span>
            <span class="current text-truncate"><?= esc(mb_strimwidth($docNumber, 0, 52, '...')) ?></span>
        </nav>

        <!-- COMPACT APP-STYLE FOLIO CARD (Clean Mobile App Header Card) -->
        <div class="evt-stage reg-stage <?= $stageToneCls ?> mb-3">
            <div class="row g-0 align-items-stretch">
                <?php if ($resolvedCover): ?>
                    <div class="col-lg-5 evt-stage__mediacol evt-stage__mediacol--rich reg-stage__mediawrap">
                        <div class="evt-stage__media">
                            <img src="<?= esc($resolvedCover, 'attr') ?>" alt="<?= esc($docNumber) ?>" loading="eager">
                        </div>
                    </div>
                <?php endif; ?>

                <div class="<?= $resolvedCover ? 'col-lg-7' : 'col-lg-8' ?> reg-folio__main">
                    <div class="evt-d-eyebrowline mb-2">
                        <span class="evt-dot <?= $dotColorClass ?>"></span>
                        <span class="evt-d-eyebrowline__st"><?= esc($statusLabel) ?></span>
                        <span class="sep">&middot;</span>
                        <span class="text-primary fw-bold text-truncate"><?= esc($catName) ?></span>
                        <span class="sep">&middot;</span>
                        <span class="text-slate-600 fw-bold">v<?= esc($verNum) ?></span>
                        <span class="sep d-none d-sm-inline">&middot;</span>
                        <span class="text-muted d-none d-sm-inline"><?= number_format($dlCount) ?>x unduh</span>
                    </div>

                    <h1 class="reg-folio__title"><?= esc($docNumber) ?></h1>
                    <p class="reg-folio__subject"><?= esc($docTitle) ?></p>

                    <div class="reg-folio__abstract d-none d-md-block">
                        <i class="fas fa-quote-left text-primary opacity-50 me-1"></i>
                        <?= ! empty($regulation['summary'])
                            ? esc(mb_strimwidth((string) $regulation['summary'], 0, 280, '...'))
                            : esc('Naskah hukum ' . $catName . ' terbitan ' . $issuerName . ' sebagai pedoman tata kelola Pengadaan Barang/Jasa.') ?>
                    </div>

                    <div class="reg-folio__facts">
                        <span class="reg-folio__factchip">
                            <i class="far fa-calendar text-primary"></i>
                            <span>Ditetapkan: <strong><?= esc($officialDate) ?></strong></span>
                        </span>
                        <span class="reg-folio__factchip">
                            <i class="far fa-calendar-check text-success"></i>
                            <span>Berlaku: <strong><?= esc($effectiveDate) ?></strong></span>
                        </span>
                        <span class="reg-folio__factchip is-wide">
                            <i class="fas fa-university text-info"></i>
                            <strong><?= esc($issuerName) ?></strong>
                        </span>
                    </div>
                </div>

                <?php if (! $resolvedCover): ?>
                    <div class="col-lg-4 reg-folio__aside">
                        <div class="reg-seal-box d-none d-lg-flex">
                            <span class="reg-seal-box__ico"><i class="fas fa-balance-scale"></i></span>
                            <div class="min-w-0">
                                <span class="reg-seal-box__title">Naskah JDIH Resmi &middot; <?= esc($docYear) ?></span>
                                <span class="reg-seal-box__meta">Versi v<?= esc($verNum) ?> &middot; <?= $hasFile ? esc($fileExt . ' · ' . $fileSize) : 'Terverifikasi' ?></span>
                            </div>
                        </div>

                        <div class="evt-focus__cta">
                            <?php if ($hasFile): ?>
                                <div class="d-grid gap-2">
                                    <div class="reg-action-duo reg-action-duo--even">
                                        <a href="<?= esc($downloadUrl, 'attr') ?>" class="reg-btn reg-btn--primary">
                                            <i class="fas fa-download"></i>
                                            <span>Unduh (<?= esc($fileSize) ?>)</span>
                                        </a>
                                        <button type="button" class="reg-btn reg-btn--soft" onclick="openInlinePdfTab()">
                                            <i class="fas fa-book-open"></i>
                                            <span>Baca PDF</span>
                                        </button>
                                    </div>
                                    <div class="reg-action-row justify-content-between">
                                        <div class="d-flex align-items-center gap-2">
                                            <a href="<?= esc($previewUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--neutral reg-btn--sm">
                                                <i class="fas fa-external-link-alt"></i>
                                                <span>Tab Baru</span>
                                            </a>
                                            <?= view('landing/components/bookmark_button', [
                                                'type'     => 'regulation',
                                                'id'       => (int) ($regulation['id'] ?? 0),
                                                'title'    => $docTitle,
                                                'size'     => 'sm',
                                                'iconOnly' => false,
                                            ]) ?>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <a href="https://api.whatsapp.com/send?text=<?= urlencode($docNumber . ' — ' . $docTitle . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--wa" title="Bagikan WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                            <a href="https://telegram.me/share/url?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($docNumber . ' — ' . $docTitle) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--tg" title="Bagikan Telegram" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
                                            <button type="button" class="evt-tool-ico evt-d-sharebtn--copy" id="btnCopyLink" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif (! empty($regulation['official_source_url'])): ?>
                                <div class="d-grid gap-2">
                                    <a href="<?= esc($regulation['official_source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--primary reg-btn--full">
                                        <i class="fas fa-external-link-alt"></i>
                                        <span>Buka Sumber Resmi JDIH</span>
                                    </a>
                                    <?= view('landing/components/bookmark_button', [
                                        'type'     => 'regulation',
                                        'id'       => (int) ($regulation['id'] ?? 0),
                                        'title'    => $docTitle,
                                        'size'     => 'md',
                                        'iconOnly' => false,
                                    ]) ?>
                                </div>
                            <?php else: ?>
                                <div class="evt-d-state evt-d-state--muted">
                                    <i class="fas fa-info-circle"></i>
                                    <div><strong>Berkas Digital Dalam Verifikasi.</strong></div>
                                </div>
                            <?php endif; ?>

                            <?php if (! $hasFile): ?>
                                <div class="evt-focus__tools">
                                    <a href="<?= site_url('regulasi') ?>" class="evt-tool-link">
                                        <i class="fas fa-arrow-left text-primary"></i> Semua Regulasi
                                    </a>
                                    <div class="d-flex align-items-center gap-1">
                                        <a href="https://api.whatsapp.com/send?text=<?= urlencode($docNumber . ' — ' . $docTitle . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--wa" title="Bagikan WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                        <a href="https://telegram.me/share/url?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($docNumber . ' — ' . $docTitle) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--tg" title="Bagikan Telegram" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
                                        <button type="button" class="evt-tool-ico evt-d-sharebtn--copy" id="btnCopyLink" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($resolvedCover): ?>
                <div class="p-3 border-top bg-light reg-cover-actions d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="reg-action-row flex-wrap">
                        <?php if ($hasFile): ?>
                            <a href="<?= esc($downloadUrl, 'attr') ?>" class="reg-btn reg-btn--primary">
                                <i class="fas fa-download"></i> Unduh <?= esc($fileExt) ?> (<?= esc($fileSize) ?>)
                            </a>
                            <button type="button" class="reg-btn reg-btn--soft" onclick="openInlinePdfTab()">
                                <i class="fas fa-book-open"></i> Baca PDF
                            </button>
                        <?php elseif (! empty($regulation['official_source_url'])): ?>
                            <a href="<?= esc($regulation['official_source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--primary">
                                <i class="fas fa-external-link-alt"></i> Buka Sumber JDIH
                            </a>
                        <?php endif; ?>
                        <?= view('landing/components/bookmark_button', [
                            'type'     => 'regulation',
                            'id'       => (int) ($regulation['id'] ?? 0),
                            'title'    => $docTitle,
                            'size'     => 'md',
                            'iconOnly' => false,
                        ]) ?>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <a href="https://api.whatsapp.com/send?text=<?= urlencode($docNumber . ' — ' . $docTitle . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--wa" title="WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                        <a href="https://telegram.me/share/url?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($docNumber . ' — ' . $docTitle) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--tg" title="Telegram" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
                        <button type="button" class="evt-tool-ico evt-d-sharebtn--copy" id="btnCopyLink" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- COMPACT BODY CONTENT: SEGMENTED APP TABS (LEFT 8) | SIMPLE CARDS (RIGHT 4) -->
        <div class="row g-3 align-items-start" id="regContentArea">
            <div class="col-lg-8">
                <article class="evt-d-card evt-d-card--modern evt-d-card--compact">
                    <div class="reg-app-tabs" role="tablist" aria-label="Detail konten regulasi">
                        <button type="button" id="regTabBtnRingkasan" class="reg-app-tab <?= $viewMode === 'detail' ? 'is-active' : '' ?>" role="tab" onclick="switchRegTab('tab-ringkasan', this)">
                            <i class="fas fa-align-left"></i>
                            <span>Ringkas<span class="d-none d-sm-inline">an</span></span>
                        </button>
                        <?php if ($hasFile): ?>
                            <button type="button" id="regTabBtnNaskah" class="reg-app-tab" role="tab" onclick="switchRegTab('tab-naskah', this)">
                                <i class="fas fa-file-pdf"></i>
                                <span><span class="d-none d-sm-inline">Naskah </span>PDF</span>
                            </button>
                        <?php endif; ?>
                        <button type="button" id="regTabBtnRelasi" class="reg-app-tab <?= $viewMode === 'relations' ? 'is-active' : '' ?>" role="tab" onclick="switchRegTab('tab-relasi', this)">
                            <i class="fas fa-project-diagram"></i>
                            <span>Relasi (<?= count($relations) ?>)</span>
                        </button>
                        <button type="button" id="regTabBtnVersi" class="reg-app-tab <?= $viewMode === 'versions' ? 'is-active' : '' ?>" role="tab" onclick="switchRegTab('tab-versi', this)">
                            <i class="fas fa-history"></i>
                            <span>Versi (<?= count($versions) ?>)</span>
                        </button>
                        <button type="button" id="regTabBtnTahapan" class="reg-app-tab" role="tab" onclick="switchRegTab('tab-tahapan', this)">
                            <i class="fas fa-tasks"></i>
                            <span>Tahap<span class="d-none d-sm-inline">an</span></span>
                        </button>
                    </div>

                    <!-- TAB 1: RINGKASAN & POKOK PENGATURAN -->
                    <div id="tab-ringkasan" class="reg-tab-pane" style="<?= $viewMode === 'detail' ? '' : 'display: none;' ?>">
                        <section class="mb-3">
                            <h2 class="evt-d-section-title mb-2">
                                <span class="ico"><i class="fas fa-align-left"></i></span>
                                <span>Ringkasan Materi &amp; Pokok Pengaturan</span>
                            </h2>
                            <div class="evt-d-prose">
                                <?php if (! empty($regulation['summary'])): ?>
                                    <?= nl2br(esc((string) $regulation['summary'])) ?>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Ringkasan khusus belum tersedia untuk dokumen ini. Buka tab Naskah PDF atau unduh berkas resmi untuk membaca isi selengkapnya.</span>
                                <?php endif; ?>
                            </div>
                        </section>

                        <hr class="evt-d-divider my-3">

                        <section>
                            <h2 class="evt-d-section-title mb-2">
                                <span class="ico ico--green"><i class="fas fa-shield-alt"></i></span>
                                <span>Kepastian Hukum &amp; Rujukan</span>
                            </h2>
                            <div class="evt-d-checklist">
                                <div class="evt-d-checkitem">
                                    <i class="fas fa-balance-scale text-success"></i>
                                    <div>
                                        <strong>Dasar Penerbitan Resmi</strong>
                                        <span>Diterbitkan oleh <strong><?= esc($issuerName) ?></strong> pada <?= esc($officialDate) ?> dan berlaku efektif sejak <?= esc($effectiveDate) ?>.</span>
                                    </div>
                                </div>
                                <div class="evt-d-checkitem">
                                    <i class="fas fa-check-circle text-primary"></i>
                                    <div>
                                        <strong>Status Keberlakuan &amp; Relasi</strong>
                                        <span>
                                            Status tercatat: <strong><?= esc($statusLabel) ?></strong> (v<?= esc($verNum) ?>).
                                            <?php if (! empty($relations)): ?>
                                                <button type="button" class="reg-inline-chip" onclick="switchRegTab('tab-relasi', document.getElementById('regTabBtnRelasi'))">
                                                    <i class="fas fa-project-diagram"></i> Lihat <?= count($relations) ?> Relasi
                                                </button>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if (! empty($regulation['official_source_url'])): ?>
                                    <div class="evt-d-checkitem">
                                        <i class="fas fa-external-link-alt text-warning"></i>
                                        <div>
                                            <strong>Tautan Sumber Asli Eksternal</strong>
                                            <span>
                                                Verifikasi langsung pada portal sumber resmi:
                                                <a href="<?= esc($regulation['official_source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-inline-chip text-decoration-none">
                                                    Buka JDIH / LKPP <i class="fas fa-arrow-up-right-from-square"></i>
                                                </a>
                                            </span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </section>
                    </div>

                    <!-- TAB 2: INLINE LAZY PDF DOCUMENT READER -->
                    <?php if ($hasFile): ?>
                        <div id="tab-naskah" class="reg-tab-pane" style="display: none;">
                            <div class="reg-pdf-toolbar">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <i class="fas fa-file-pdf text-danger fs-5 flex-shrink-0"></i>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 13px;"><?= esc($fileName) ?></div>
                                        <div class="text-muted" style="font-size: 11px;">Format <?= esc($fileExt) ?> &middot; <?= esc($fileSize) ?> &middot; v<?= esc($verNum) ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <a href="<?= esc($previewUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--soft reg-btn--sm">
                                        <i class="fas fa-external-link-alt"></i> Layar Penuh
                                    </a>
                                    <a href="<?= esc($downloadUrl, 'attr') ?>" class="reg-btn reg-btn--primary reg-btn--sm">
                                        <i class="fas fa-download"></i> Unduh
                                    </a>
                                </div>
                            </div>
                            <?php if (strtoupper($fileExt) === 'PDF'): ?>
                                <div class="reg-pdf-framewrap">
                                    <iframe id="regPdfFrame"
                                        class="reg-pdf-frame"
                                        data-src="<?= esc($previewUrl . '#toolbar=1&navpanes=0', 'attr') ?>"
                                        title="Pratinjau Dokumen <?= esc($docNumber) ?>"
                                        loading="lazy"></iframe>
                                </div>
                                <div class="text-xs text-muted mt-2">
                                    <i class="fas fa-info-circle text-primary me-1"></i> Jika browser seluler tidak menampilkan PDF inline, ketuk <strong>Layar Penuh</strong> atau <strong>Unduh</strong>.
                                </div>
                            <?php else: ?>
                                <div class="evt-d-state evt-d-state--muted text-center py-4">
                                    <i class="fas fa-file-word text-primary fs-3 mb-2"></i>
                                    <div class="fw-semibold text-dark mb-1">Dokumen berformat <?= esc($fileExt) ?> tidak mendukung pratinjau langsung di browser.</div>
                                    <div class="small text-muted mb-3">Silakan unduh berkas naskah resmi di atas untuk membukanya dengan pengolah dokumen.</div>
                                    <a href="<?= esc($downloadUrl, 'attr') ?>" class="reg-btn reg-btn--primary reg-btn--sm">
                                        <i class="fas fa-download"></i> Unduh <?= esc($fileExt) ?> (<?= esc($fileSize) ?>)
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- TAB 3: MATRIKS RELASI REGULASI (DIRECTIONAL) -->
                    <div id="tab-relasi" class="reg-tab-pane" style="<?= $viewMode === 'relations' ? '' : 'display: none;' ?>">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 class="evt-d-section-title mb-0">
                                <span class="ico"><i class="fas fa-project-diagram"></i></span>
                                <span>Matriks Relasi &amp; Keterkaitan</span>
                            </h2>
                            <span class="evt-d-pill evt-d-pill--blue"><?= count($relations) ?> Hubungan</span>
                        </div>

                        <?php if (empty($relations)): ?>
                            <div class="evt-d-state evt-d-state--muted">
                                <i class="fas fa-link"></i>
                                <div>Belum ada relasi regulasi khusus yang tercatat untuk dokumen ini.</div>
                            </div>
                        <?php else: ?>
                            <div class="d-grid gap-2">
                                <?php foreach ($relations as $rel):
                                    $relType      = (string) ($rel['relation_type'] ?? '');
                                    $relDir       = (string) ($rel['direction'] ?? 'outgoing');
                                    $isIncoming   = ($relDir === 'incoming');
                                    $relTitle     = (string) ($rel['related_title'] ?? '-');
                                    $relDocNumber = (string) ($rel['related_document_number'] ?? $relTitle);
                                    $relSlug      = (string) ($rel['related_slug'] ?? '');

                                    $typeConfig = match ($relType) {
                                        'amends'         => ['label' => $isIncoming ? 'Diubah oleh' : 'Mengubah', 'cls' => 'reg-rel-pill--amber', 'icon' => 'fa-pen'],
                                        'amended_by'     => ['label' => $isIncoming ? 'Mengubah' : 'Diubah oleh', 'cls' => 'reg-rel-pill--amber', 'icon' => 'fa-pen'],
                                        'replaces'       => ['label' => $isIncoming ? 'Digantikan oleh' : 'Menggantikan', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-exchange-alt'],
                                        'replaced_by'    => ['label' => $isIncoming ? 'Menggantikan' : 'Digantikan oleh', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-exchange-alt'],
                                        'revokes'        => ['label' => $isIncoming ? 'Dicabut oleh' : 'Mencabut', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-ban'],
                                        'revoked_by'     => ['label' => $isIncoming ? 'Mencabut' : 'Dicabut oleh', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-ban'],
                                        'implements'     => ['label' => $isIncoming ? 'Dilaksanakan oleh' : 'Melaksanakan', 'cls' => 'reg-rel-pill--green', 'icon' => 'fa-check-circle'],
                                        'implemented_by' => ['label' => $isIncoming ? 'Melaksanakan' : 'Dilaksanakan oleh', 'cls' => 'reg-rel-pill--green', 'icon' => 'fa-check-circle'],
                                        'references'     => ['label' => $isIncoming ? 'Dirujuk oleh' : 'Merujuk', 'cls' => 'reg-rel-pill--blue', 'icon' => 'fa-book-reader'],
                                        'referenced_by'  => ['label' => $isIncoming ? 'Merujuk' : 'Dirujuk oleh', 'cls' => 'reg-rel-pill--blue', 'icon' => 'fa-book-reader'],
                                        default          => ['label' => ucwords(str_replace('_', ' ', $relType)), 'cls' => 'reg-rel-pill--slate', 'icon' => 'fa-link'],
                                    };
                                ?>
                                    <div class="reg-rel-item">
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="mb-1">
                                                <span class="reg-rel-pill <?= $typeConfig['cls'] ?>">
                                                    <i class="fas <?= $typeConfig['icon'] ?>"></i> <?= esc($typeConfig['label']) ?>
                                                </span>
                                            </div>
                                            <h3 class="h6 fw-bold mb-1">
                                                <?php if ($relSlug !== ''): ?>
                                                    <a href="<?= site_url('regulasi/' . $relSlug) ?>" class="text-dark text-decoration-none">
                                                        <?= esc($relDocNumber) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <?= esc($relDocNumber) ?>
                                                <?php endif; ?>
                                            </h3>
                                            <div class="text-xs text-muted"><?= esc($relTitle) ?></div>
                                            <?php if (! empty($rel['notes'])): ?>
                                                <div class="text-xs fst-italic text-slate-500 mt-1"><i class="fas fa-info-circle me-1"></i> <?= esc($rel['notes']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($relSlug !== ''): ?>
                                            <a href="<?= site_url('regulasi/' . $relSlug) ?>" class="reg-btn reg-btn--soft reg-btn--sm">
                                                <span>Buka</span>
                                                <i class="fas fa-arrow-right"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- TAB 4: RIWAYAT VERSI DOKUMEN -->
                    <div id="tab-versi" class="reg-tab-pane" style="<?= $viewMode === 'versions' ? '' : 'display: none;' ?>">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 class="evt-d-section-title mb-0">
                                <span class="ico ico--amber"><i class="fas fa-history"></i></span>
                                <span>Riwayat Versi Naskah</span>
                            </h2>
                            <span class="evt-d-pill evt-d-pill--amber"><?= count($versions) ?> Versi</span>
                        </div>

                        <?php if (empty($versions)): ?>
                            <div class="evt-d-state evt-d-state--muted">
                                <i class="fas fa-history"></i>
                                <div>Belum ada riwayat revisi tambahan untuk dokumen ini.</div>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 reg-ver-table">
                                    <thead class="small bg-light text-muted">
                                        <tr>
                                            <th>Versi</th>
                                            <th>Tanggal &amp; Berkas</th>
                                            <th>Catatan Pembaruan</th>
                                            <th>Status</th>
                                            <th class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($versions as $ver):
                                            $isCurrent  = (int) ($ver['is_current'] ?? 0) === 1;
                                            $verHasFile = ! empty($ver['file_id']);
                                            $verSizeKb  = ! empty($ver['size_bytes']) ? number_format((float) $ver['size_bytes'] / 1024, 0) . ' KB' : '';
                                        ?>
                                            <tr>
                                                <td>
                                                    <span class="fw-bold <?= $isCurrent ? 'text-primary' : 'text-muted' ?>">
                                                        v<?= (int) ($ver['version_number'] ?? 1) ?>
                                                    </span>
                                                </td>
                                                <td class="small text-secondary">
                                                    <div><?= ! empty($ver['created_at']) ? date('d M Y, H:i', strtotime((string) $ver['created_at'])) : '-' ?></div>
                                                    <?php if (! empty($ver['original_name'])): ?>
                                                        <div class="text-xs text-muted text-truncate" style="max-width: 170px;" title="<?= esc($ver['original_name']) ?>">
                                                            <?= esc($ver['original_name']) ?><?= $verSizeKb !== '' ? ' (' . esc($verSizeKb) . ')' : '' ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-dark">
                                                    <?= esc($ver['changelog'] ?? 'Rilis dokumen resmi.') ?>
                                                </td>
                                                <td>
                                                    <span class="evt-d-pill <?= $isCurrent ? 'evt-d-pill--green' : 'evt-d-pill--slate' ?>">
                                                        <?= $isCurrent ? 'Aktif Berlaku' : 'Arsip' ?>
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <?php if ($verHasFile): ?>
                                                        <a href="<?= esc($downloadUrl . '?version_id=' . (int) ($ver['id'] ?? 0), 'attr') ?>" class="reg-btn reg-btn--soft reg-btn--sm">
                                                            <i class="fas fa-download"></i>
                                                            <span><?= $isCurrent ? 'Unduh' : 'Arsip' ?></span>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- TAB 5: TAHAPAN & BIDANG PBJ -->
                    <div id="tab-tahapan" class="reg-tab-pane" style="display: none;">
                        <h2 class="evt-d-section-title mb-2">
                            <span class="ico"><i class="fas fa-tasks"></i></span>
                            <span>Tahapan Siklus PBJ Terkait</span>
                        </h2>

                        <?php if (! empty($regulation['stages'])): ?>
                            <div class="reg-stage-strip mb-3">
                                <?php foreach ($regulation['stages'] as $stg): ?>
                                    <a href="<?= site_url('regulasi?stage_id=' . (int) ($stg['id'] ?? 0)) ?>" class="reg-stage-chip">
                                        <i class="fas fa-layer-group"></i>
                                        <span><?= esc($stg['name'] ?? '-') ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="evt-d-state evt-d-state--muted mb-3">
                                <i class="fas fa-layer-group"></i>
                                <div>Berlaku umum di seluruh tahapan siklus pengadaan barang/jasa.</div>
                            </div>
                        <?php endif; ?>

                        <?php if (! empty($competencies)): ?>
                            <hr class="evt-d-divider my-3">
                            <h3 class="evt-d-section-title mb-2">
                                <span class="ico ico--green"><i class="fas fa-user-graduate"></i></span>
                                <span>Bidang Kompetensi PBJ</span>
                            </h3>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($competencies as $comp): ?>
                                    <span class="evt-d-pill evt-d-pill--blue">
                                        <strong><?= esc($comp['key'] ?? '') ?></strong> &middot; <?= esc($comp['name'] ?? '') ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            </div>

            <!-- RIGHT SIDEBAR CARDS (Clean Mobile Stacking) -->
            <div class="col-lg-4">
                <div class="evt-sideblock evt-sideblock--emerald evt-sideblock--compact mb-3">
                    <h2 class="evt-d-section-title mb-2">
                        <span class="ico ico--green"><i class="fas fa-info-circle"></i></span>
                        <span>Metadata Dokumen</span>
                    </h2>
                    <div class="reg-meta-list">
                        <div class="reg-meta-row"><span>Nomor</span><strong><?= esc($docNumber) ?></strong></div>
                        <div class="reg-meta-row"><span>Tahun</span><strong><?= esc($docYear) ?></strong></div>
                        <div class="reg-meta-row"><span>Kategori</span><strong><?= esc($catName) ?></strong></div>
                        <div class="reg-meta-row"><span>Penerbit</span><strong title="<?= esc($issuerName) ?>"><?= esc($issuerName) ?></strong></div>
                        <div class="reg-meta-row"><span>Ditetapkan</span><strong><?= esc($officialDate) ?></strong></div>
                        <div class="reg-meta-row"><span>Berlaku</span><strong><?= esc($effectiveDate) ?></strong></div>
                        <div class="reg-meta-row"><span>Status</span><span class="evt-d-pill <?= $statusPillCls ?>"><?= esc($statusLabel) ?></span></div>
                        <div class="reg-meta-row"><span>Versi / Unduh</span><strong>v<?= esc($verNum) ?> &middot; <?= number_format($dlCount) ?>x</strong></div>
                    </div>
                </div>

                <?php if (! empty($visibleCategories)): ?>
                    <div class="evt-sideblock evt-sideblock--compact mb-3 d-none d-lg-block">
                        <h2 class="evt-d-section-title mb-2">
                            <span class="ico"><i class="fas fa-folder-open"></i></span>
                            <span>Jelajahi Kategori Regulasi</span>
                        </h2>
                        <form action="<?= site_url('regulasi') ?>" method="get" class="evt-inline-search mb-2" role="search" aria-label="Cari regulasi">
                            <i class="fas fa-search evt-inline-search__icon" aria-hidden="true"></i>
                            <input type="text" name="q" placeholder="Cari nomor / topik..." aria-label="Cari regulasi">
                            <button type="submit" class="evt-inline-search__btn">Cari</button>
                        </form>
                        <div class="reg-side-cats">
                            <a href="<?= site_url('regulasi') ?>" class="reg-side-catlink">
                                <span class="text-truncate">Semua Regulasi PBJ</span>
                                <span class="cnt"><?= (int) ($stats['total'] ?? 0) ?></span>
                            </a>
                            <?php foreach (array_slice($visibleCategories, 0, 7) as $cIt):
                                $cUrl = ! empty($cIt['slug'])
                                    ? site_url('regulasi/kategori/' . $cIt['slug'])
                                    : site_url('regulasi?category_id=' . (int) ($cIt['id'] ?? 0));
                                $isAct = (int) ($regulation['category_id'] ?? 0) === (int) ($cIt['id'] ?? 0);
                            ?>
                                <a href="<?= esc($cUrl, 'attr') ?>" class="reg-side-catlink <?= $isAct ? 'is-active' : '' ?>">
                                    <span class="text-truncate"><?= esc($cIt['name']) ?></span>
                                    <span class="cnt"><?= (int) ($cIt['regulation_count'] ?? $cIt['total_regulations'] ?? 0) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="evt-d-orgcard evt-d-orgcard--compact">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="evt-d-orgcard__ico"><i class="fas fa-headset"></i></span>
                        <div>
                            <div class="evt-d-orgcard__sub">Bantuan &amp; Advokasi PBJ</div>
                            <div class="evt-d-orgcard__name">Helpdesk Biro PBJ Lampung</div>
                        </div>
                    </div>
                    <div class="text-xs text-slate-600 mb-3 d-grid gap-1">
                        <div><i class="far fa-envelope me-1 text-primary"></i> <?= esc((string) setting('landing.helpdesk_email', 'biropbj@lampungprov.go.id')) ?></div>
                        <div><i class="fas fa-phone me-1 text-success"></i> <?= esc((string) setting('landing.contact_phone', '+62 851-1777-9783')) ?></div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="<?= site_url('arena-belajar') ?>" class="reg-btn reg-btn--neutral reg-btn--sm reg-btn--full">
                            <i class="fas fa-graduation-cap text-primary"></i> Arena Belajar PBJ
                        </a>
                        <a href="<?= site_url('kontak') ?>" class="reg-btn reg-btn--soft reg-btn--sm reg-btn--full">
                            <i class="fas fa-comments"></i> Konsultasi &amp; Telaah Hukum
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Visual Related Regulations Grid -->
        <?php if (! empty($related)): ?>
            <div class="evt-d-related mt-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="evt-d-section-title mb-0">
                        <span class="ico"><i class="fas fa-balance-scale"></i></span>
                        <span>Regulasi Terkait Lainnya</span>
                    </h2>
                    <a href="<?= site_url('regulasi') ?>" class="reg-inline-chip text-decoration-none">
                        Lihat Semua <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="row g-3">
                    <?php foreach (array_slice($related, 0, 3) as $rel):
                        $relCatCoverId = (int) ($rel['category_cover_file_id'] ?? 0);
                        $relCover = $relCatCoverId > 0
                            ? site_url('file/' . $relCatCoverId)
                            : (! empty($rel['cover_file_id'])
                                ? site_url('file/' . (int) $rel['cover_file_id'])
                                : (! empty($rel['cover_image_path']) ? base_url($rel['cover_image_path']) : null));
                        $relYear   = (string) ($rel['document_year'] ?? date('Y'));
                        $relCat    = (string) ($rel['category_name'] ?? $catName);
                        $relIssuer = (string) ($rel['issuer_name'] ?? $issuerName);
                        $relVer    = (string) ($rel['current_version_number'] ?? '1');
                        $relStat   = strtolower((string) ($rel['legal_status'] ?? 'active'));
                        $relDot    = in_array($relStat, ['amended', 'diubah'], true) ? 'is-amber' : (in_array($relStat, ['revoked', 'dicabut'], true) ? 'is-slate' : 'is-green');
                    ?>
                        <div class="col-md-4">
                            <a href="<?= site_url('regulasi/' . ($rel['slug'] ?? '')) ?>" class="evt-d-relposter">
                                <div class="evt-d-relposter__media">
                                    <?php if ($relCover): ?>
                                        <img src="<?= esc($relCover, 'attr') ?>" alt="<?= esc($rel['document_number'] ?? '') ?>" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="evt-d-relposter__ph" style="display: none;">
                                            <i class="fas fa-balance-scale"></i>
                                            <span><?= esc($relCat) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="evt-d-relposter__ph">
                                            <i class="fas fa-balance-scale"></i>
                                            <span><?= esc($relCat) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <span class="evt-d-relposter__date"><?= esc($relYear) ?></span>
                                </div>
                                <div class="evt-d-relposter__body">
                                    <div class="evt-d-relposter__type">
                                        <span class="d-inline-flex align-items-center gap-1"><span class="evt-dot <?= $relDot ?>"></span> <?= esc($relCat) ?></span>
                                        <span class="text-primary">v<?= esc($relVer) ?></span>
                                    </div>
                                    <h3 class="evt-d-relposter__title"><?= esc(($rel['document_number'] ?? '-') . ' — ' . ($rel['title'] ?? '')) ?></h3>
                                    <div class="evt-d-relposter__foot">
                                        <span><i class="fas fa-university me-1"></i><?= esc(mb_strimwidth($relIssuer, 0, 22, '...')) ?></span>
                                        <span class="cta">Detail <i class="fas fa-arrow-right ms-1"></i></span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php
if ($hasFile) {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Buka Regulasi',
        'icon'    => 'fas fa-book-open',
        'url'     => $previewUrl,
        'target'  => '_blank',
        'variant' => 'cta',
    ];
} elseif (! empty($regulation['official_source_url'])) {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Buka Regulasi',
        'icon'    => 'fas fa-external-link-alt',
        'url'     => $regulation['official_source_url'],
        'target'  => '_blank',
        'variant' => 'cta',
    ];
} else {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Buka Regulasi',
        'icon'    => 'fas fa-file-alt',
        'url'     => '#tab-ringkasan',
        'variant' => 'cta',
    ];
}
?>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script>
    function loadInlinePdfIfNeeded(tabId) {
        if (tabId !== 'tab-naskah') return;
        var frame = document.getElementById('regPdfFrame');
        if (frame && !frame.getAttribute('src')) {
            var targetSrc = frame.getAttribute('data-src');
            if (targetSrc) {
                frame.setAttribute('src', targetSrc);
            }
        }
    }

    function switchRegTab(tabId, btn) {
        document.querySelectorAll('.reg-tab-pane').forEach(function (el) {
            el.style.display = 'none';
        });
        document.querySelectorAll('.reg-app-tabs .reg-app-tab').forEach(function (el) {
            el.classList.remove('is-active');
        });
        var target = document.getElementById(tabId);
        if (target) {
            target.style.display = 'block';
        }
        if (btn) {
            btn.classList.add('is-active');
        }
        loadInlinePdfIfNeeded(tabId);
    }

    function openInlinePdfTab() {
        var btn = document.getElementById('regTabBtnNaskah');
        var area = document.getElementById('regContentArea');
        switchRegTab('tab-naskah', btn);
        if (area && typeof area.scrollIntoView === 'function') {
            area.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var btnCopy = document.getElementById('btnCopyLink');
        var shareUrl = <?= json_encode($shareUrl) ?>;

        function showToast() {
            if (typeof window.lpShowToast === 'function') {
                window.lpShowToast('Tautan regulasi berhasil disalin ke papan klip!', 'success');
            }
        }

        function fallbackCopy(text) {
            var tmp = document.createElement('input');
            tmp.value = text;
            document.body.appendChild(tmp);
            tmp.select();
            try {
                document.execCommand('copy');
                showToast();
            } catch (e) {}
            document.body.removeChild(tmp);
        }

        var btnCopyMob = document.getElementById('btnMobShareReg');
        [btnCopy, btnCopyMob].forEach(function (btnEl) {
            if (!btnEl) return;
            btnEl.addEventListener('click', function () {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(shareUrl).then(showToast).catch(function () { fallbackCopy(shareUrl); });
                } else {
                    fallbackCopy(shareUrl);
                }
            });
        });

        document.querySelectorAll('a[href="#tab-ringkasan"]').forEach(function (lnk) {
            lnk.addEventListener('click', function () {
                switchRegTab('tab-ringkasan', document.getElementById('regTabBtnRingkasan'));
            });
        });
    });
</script>
<?= $this->endSection() ?>
