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
$documentTypes = $documentTypes ?? [];
$documentNatures = $documentNatures ?? [];
$legalLabels   = $legalLabels ?? [];
$verifLabels   = $verifLabels ?? [];
$relationTypes = $relationTypes ?? [];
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
$isHistoric  = in_array($legalStatus, ['revoked', 'dicabut', 'replaced', 'historical', 'superseded', 'not_applicable', 'expired', 'kedaluwarsa'], true);
if (in_array($legalStatus, ['amended', 'diubah', 'under_review', 'not_yet_effective'], true)) {
    $dotColorClass = 'is-amber';
    $stageToneCls  = 'reg-stage--amended';
    $statusLabel   = $legalLabels[$legalStatus] ?? 'Telah Diubah';
    $statusPillCls = 'evt-d-pill--amber';
} elseif ($isHistoric) {
    $dotColorClass = 'is-slate';
    $stageToneCls  = 'reg-stage--revoked';
    $statusLabel   = $legalLabels[$legalStatus] ?? (($legalStatus === 'expired' || $legalStatus === 'kedaluwarsa') ? 'Kedaluwarsa' : 'Telah Dicabut');
    $statusPillCls = 'evt-d-pill--slate';
} else {
    $dotColorClass = 'is-green';
    $stageToneCls  = 'reg-stage--active';
    $statusLabel   = 'Berlaku Resmi';
    $statusPillCls = 'evt-d-pill--green';
}

$replacementRel = null;
foreach ($relations as $relCandidate) {
    $rDir  = (string) ($relCandidate['direction'] ?? 'outgoing');
    $rType = (string) ($relCandidate['relation_type'] ?? '');
    $isReplacement = ($rDir === 'outgoing' && in_array($rType, ['revoked_by', 'replaced_by', 'superseded_by'], true))
        || ($rDir === 'incoming' && in_array($rType, ['revokes', 'replaces'], true));
    if ($isReplacement) {
        $replacementRel = $relCandidate;
        break;
    }
}

$regSlug         = (string) ($regulation['slug'] ?? '');
$docCode         = (string) ($regulation['document_code'] ?? '');
$docTypeLbl      = $documentTypes[$regulation['document_type'] ?? ''] ?? (string) ($regulation['document_type'] ?? '');
$docNatureLbl    = $documentNatures[$regulation['document_nature'] ?? ''] ?? (string) ($regulation['document_nature'] ?? '');
$verStatus       = (string) ($regulation['verification_status'] ?? 'unverified');
$verStatusLbl    = $verifLabels[$verStatus] ?? 'Belum Diverifikasi';
$docNumber       = (string) ($regulation['document_number'] ?? 'Dokumen Regulasi');
$docTitle        = (string) ($regulation['title'] ?? '-');
$catName         = (string) ($regulation['category_name'] ?? 'Regulasi PBJ');
$catSlug         = (string) ($regulation['category_slug'] ?? '');
$docYear         = (string) ($regulation['document_year'] ?? date('Y'));
$issuerName      = (string) ($regulation['issuer_name'] ?? 'Pemerintah');
$ownerUnit       = (string) (\App\Services\Regulation\RegulationService::OWNER_UNITS[$regulation['owner_unit'] ?? ''] ?? ($regulation['owner_unit'] ?? ''));
$appScope        = (string) (\App\Services\Regulation\RegulationService::APPLICATION_SCOPES[$regulation['application_scope'] ?? ''] ?? ($regulation['application_scope'] ?? ''));
$verNum          = (string) ($regulation['current_version_number'] ?? ($latestVersion['version_number'] ?? '1'));
$dlCount         = (int) ($regulation['download_count'] ?? 0);
$viewCount       = (int) ($regulation['view_count'] ?? 0);
$isUserLoggedIn  = (session()->get('isLoggedIn') === true) && (int) (session()->get('user_id') ?: 0) > 0;
$officialDate    = $formatDateId($regulation['official_date'] ?? null);
$promulDate      = $formatDateId($regulation['promulgation_date'] ?? null);
$effectiveDate   = $formatDateId($regulation['effective_date'] ?? null);
$expiredDate     = $formatDateId($regulation['expired_at'] ?? null);
$hasPrimaryFile  = ! empty($latestVersion['file_id']) || ! empty($regulation['current_file_id']);
$hasConsolidated = ! empty($regulation['consolidated_file_path']);
$hasFile         = $hasPrimaryFile || $hasConsolidated;
$rawBytes        = ! empty($latestVersion['size_bytes']) ? (float) $latestVersion['size_bytes'] : (float) ($regulation['current_file_size'] ?? 0);
$consBytes       = (float) ($regulation['consolidated_file_size'] ?? 0);
$fileSize        = $rawBytes > 0 ? number_format($rawBytes / 1024, 0) . ' KB' : ($consBytes > 0 ? number_format($consBytes / 1024, 0) . ' KB' : 'PDF');
$rawExt          = trim((string) ($regulation['current_file_ext'] ?? ''));
$mainMime        = strtolower((string) ($regulation['current_file_mime'] ?? ($latestVersion['mime_type'] ?? '')));
$fileExt         = $rawExt !== '' ? strtoupper($rawExt) : ($mainMime === 'application/pdf' ? 'PDF' : 'DOK');
$isMainPdf       = $hasPrimaryFile && ($fileExt === 'PDF' || $mainMime === 'application/pdf');
$consExt         = $hasConsolidated ? strtoupper((string) (pathinfo((string) $regulation['consolidated_file_path'], PATHINFO_EXTENSION) ?: 'PDF')) : '';
$consMime        = strtolower((string) ($regulation['consolidated_file_mime'] ?? ''));
$isConsPdf       = $hasConsolidated && ($consExt === 'PDF' || $consMime === 'application/pdf');
$isPdf           = $isMainPdf || $isConsPdf;
$activeExt       = $hasPrimaryFile ? $fileExt : $consExt;
$readerToolbarExt  = $isMainPdf ? $fileExt : ($isConsPdf ? $consExt : $activeExt);
$readerToolbarSize = ($isMainPdf || (! $isConsPdf && $rawBytes > 0))
    ? ($rawBytes > 0 ? number_format($rawBytes / 1024, 0) . ' KB' : $fileSize)
    : ($consBytes > 0 ? number_format($consBytes / 1024, 0) . ' KB' : $fileSize);
$readerToolbarName = $isMainPdf
    ? (string) ($regulation['current_file_name'] ?? ($latestVersion['original_name'] ?? $docNumber . '.pdf'))
    : ($isConsPdf
        ? (string) ($regulation['consolidated_file_name'] ?? ($docNumber . '-konsolidasi.pdf'))
        : ($hasPrimaryFile
            ? (string) ($regulation['current_file_name'] ?? ($latestVersion['original_name'] ?? $docNumber . '.' . strtolower($fileExt)))
            : (string) ($regulation['consolidated_file_name'] ?? ($docNumber . '-konsolidasi.' . strtolower($consExt ?: 'pdf')))));
$fileName        = $hasPrimaryFile
    ? (string) ($regulation['current_file_name'] ?? ($latestVersion['original_name'] ?? $docNumber . '.' . strtolower($fileExt)))
    : (string) ($regulation['consolidated_file_name'] ?? ($docNumber . '-konsolidasi.' . strtolower($consExt ?: 'pdf')));
$downloadUrl     = site_url('regulasi/' . $regSlug . '/unduh') . (! $hasPrimaryFile && $hasConsolidated ? '?file=consolidated' : '');
$previewUrl      = site_url('regulasi/' . $regSlug . '/preview') . (! $hasPrimaryFile && $hasConsolidated ? '?file=consolidated' : '');
$consPreviewUrl  = site_url('regulasi/' . $regSlug . '/preview?file=consolidated');
$consDownloadUrl = site_url('regulasi/' . $regSlug . '/unduh?file=consolidated');
$readerPdfSrc    = ($hasPrimaryFile && $isMainPdf) ? $previewUrl : ($isConsPdf ? $consPreviewUrl : $previewUrl);
$readerDlSrc     = ($hasPrimaryFile && $isMainPdf) ? $downloadUrl : ($isConsPdf ? $consDownloadUrl : $downloadUrl);
$safeSourceUrl   = \App\Services\Regulation\RegulationService::isSafeExternalUrl($regulation['official_source_url'] ?? null)
    ? (string) $regulation['official_source_url']
    : '';
$shareUrl        = site_url('regulasi/' . $regSlug);
$citationText    = $docNumber . ' Tahun ' . $docYear . ' tentang ' . $docTitle . ' (' . $statusLabel . ', DIREL PBJ · Biro PBJ Setda Lampung)';
$waShareText     = "📜 *{$docNumber} ({$docYear})*\n{$docTitle}\nStatus: *{$statusLabel}*\nKategori: {$catName}\n\n🔗 Baca & unduh naskah resmi:\n{$shareUrl}";

$amendingRel = null;
if (in_array($legalStatus, ['amended', 'diubah'], true)) {
    foreach ($relations as $relCandidate) {
        $rDir  = (string) ($relCandidate['direction'] ?? 'outgoing');
        $rType = (string) ($relCandidate['relation_type'] ?? '');
        if (($rDir === 'outgoing' && $rType === 'amended_by') || ($rDir === 'incoming' && $rType === 'amends')) {
            $amendingRel = $relCandidate;
            break;
        }
    }
}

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
            <a href="<?= site_url('regulasi') ?>" class="evt-mob-appbar__back" aria-label="Kembali ke DIREL PBJ">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <p class="evt-mob-appbar__title text-truncate mb-0"><?= esc($docNumber) ?></p>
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

        <?php if ($isHistoric): ?>
            <div class="reg-historic-alert mb-3" role="alert">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fas fa-exclamation-triangle text-danger mt-1"></i>
                        <div>
                            <div class="fw-bold text-danger">Arsip Historis &middot; Status Dokumen: <?= esc($statusLabel) ?></div>
                            <div class="small text-dark">Dokumen ini tidak lagi menjadi rujukan hukum utama. Silakan merujuk pada peraturan pengganti atau pencabut yang berlaku saat ini.</div>
                        </div>
                    </div>
                    <?php if (! empty($replacementRel['related_slug'])): ?>
                        <a href="<?= site_url('regulasi/' . $replacementRel['related_slug']) ?>" class="reg-btn reg-btn--primary reg-btn--sm">
                            <span>Buka Pengganti: <?= esc($replacementRel['related_document_number'] ?? 'Regulasi Baru') ?></span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($legalStatus === 'amended' || $legalStatus === 'diubah'): ?>
            <div class="alert alert-warning border-0 border-start border-4 border-warning rounded-3 shadow-sm mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
                <div class="d-flex align-items-start gap-2">
                    <i class="fas fa-history text-warning-emphasis mt-1"></i>
                    <div>
                        <div class="fw-bold text-dark">Dokumen Ini Mengalami Perubahan</div>
                        <div class="small text-secondary">Sebagian ketentuan dalam regulasi ini telah diubah. Silakan periksa naskah perubahannya atau gunakan salinan konsolidasi jika tersedia.</div>
                    </div>
                </div>
                <?php if (! empty($amendingRel['related_slug'])): ?>
                    <a href="<?= site_url('regulasi/' . $amendingRel['related_slug']) ?>" class="reg-btn reg-btn--soft reg-btn--sm">
                        <span>Lihat Perubahan: <?= esc($amendingRel['related_document_number'] ?? 'Regulasi') ?></span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (! empty($autoOpenInteractive) && ! $isPdf): ?>
            <div class="alert alert-info border-0 border-start border-4 border-info rounded-3 shadow-sm mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
                <div class="d-flex align-items-start gap-2">
                    <i class="fas fa-info-circle text-info-emphasis mt-1"></i>
                    <div>
                        <div class="fw-bold text-dark">Mode Buku Interaktif Belum Tersedia untuk Berkas <?= esc($activeExt ?: 'Non-PDF') ?></div>
                        <div class="small text-secondary">Dokumen regulasi ini tersedia dalam format <?= esc($activeExt ?: 'DOKUMEN') ?> (non-PDF). Anda dapat mengunduh naskah aslinya secara langsung.</div>
                    </div>
                </div>
                <?php if ($hasFile): ?>
                    <a href="<?= esc($downloadUrl, 'attr') ?>" rel="nofollow" class="reg-btn reg-btn--primary reg-btn--sm">
                        <i class="fas fa-download"></i> Unduh <?= esc($activeExt ?: 'Dokumen') ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- COMPACT APP-STYLE FOLIO CARD (Clean Mobile App Header Card) -->
        <div class="evt-stage reg-stage <?= $stageToneCls ?> mb-3">
            <div class="row g-0 align-items-stretch">
                <?php if ($resolvedCover): ?>
                    <div class="col-lg-5 evt-stage__mediacol evt-stage__mediacol--rich reg-stage__mediawrap">
                        <div class="evt-stage__media">
                            <img src="<?= esc($resolvedCover, 'attr') ?>" alt="<?= esc($docNumber . ' — ' . $catName) ?>" width="800" height="450" loading="eager">
                        </div>
                    </div>
                <?php endif; ?>

                <div class="<?= $resolvedCover ? 'col-lg-7' : 'col-lg-8' ?> reg-folio__main">
                    <div class="evt-d-eyebrowline mb-2">
                        <span class="evt-dot <?= $dotColorClass ?>"></span>
                        <span class="evt-d-eyebrowline__st"><?= esc($statusLabel) ?></span>
                        <?php if ($docCode !== ''): ?>
                            <span class="sep">&middot;</span>
                            <span class="badge bg-dark-subtle text-dark" style="font-size: 10px;"><?= esc($docCode) ?></span>
                        <?php endif; ?>
                        <span class="sep">&middot;</span>
                        <span class="text-primary fw-bold text-truncate"><?= esc($catName) ?></span>
                        <span class="sep">&middot;</span>
                        <span class="text-slate-600 fw-bold">v<?= esc($verNum) ?></span>
                        <?php if ($verStatus === 'verified'): ?>
                            <span class="sep d-none d-sm-inline">&middot;</span>
                            <span class="text-success fw-bold d-none d-sm-inline"><i class="fas fa-shield-alt me-1"></i>Terverifikasi</span>
                        <?php endif; ?>
                        <span class="sep d-none d-sm-inline">&middot;</span>
                        <span class="text-muted d-none d-sm-inline"><?= number_format($viewCount) ?>x dilihat</span>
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
                                <span class="reg-seal-box__title">Naskah DIREL PBJ &middot; <?= esc($docYear) ?></span>
                                <span class="reg-seal-box__meta">Versi v<?= esc($verNum) ?> &middot; <?= $hasFile ? esc($fileExt . ' · ' . $fileSize) : 'Terverifikasi' ?></span>
                            </div>
                        </div>

                        <div class="evt-focus__cta">
                            <?php if ($hasFile): ?>
                                <div class="d-grid gap-2">
                                    <div class="reg-action-duo reg-action-duo--even">
                                        <a href="<?= esc($downloadUrl, 'attr') ?>" rel="nofollow" class="reg-btn reg-btn--primary">
                                            <i class="fas fa-download"></i>
                                            <span>Unduh (<?= esc($fileSize) ?>)</span>
                                        </a>
                                        <button type="button" class="reg-btn reg-btn--soft" onclick="openInlinePdfTab()">
                                            <i class="fas <?= $isPdf ? 'fa-book-open' : 'fa-file-alt' ?>"></i>
                                            <span><?= $isPdf ? 'Baca PDF' : 'Info ' . esc($activeExt) ?></span>
                                        </button>
                                    </div>
                                    <?php if ($isPdf): ?>
                                        <button type="button" class="reg-btn reg-btn--primary reg-btn--full" style="background: linear-gradient(135deg, #082f5c 0%, #0c5aa6 100%); border-color: #082f5c;" onclick="openInteractiveRegReader()">
                                            <i class="fas fa-book-reader text-warning"></i>
                                            <span>Lihat Mode Interaktif<?= ! $isUserLoggedIn ? ' (Login)' : '' ?></span>
                                        </button>
                                    <?php endif; ?>
                                    <div class="reg-action-row flex-wrap justify-content-between gap-2">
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
                                            <a href="https://api.whatsapp.com/send?text=<?= urlencode($waShareText) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--wa" title="Bagikan WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                            <a href="https://telegram.me/share/url?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($docNumber . ' — ' . $docTitle) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--tg" title="Bagikan Telegram" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
                                            <button type="button" class="evt-tool-ico evt-d-sharebtn--copy" id="btnCopyLink" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                                            <button type="button" class="evt-tool-ico" id="btnCopyCitation" title="Salin Sitasi Resmi" aria-label="Salin Sitasi"><i class="fas fa-quote-right"></i></button>
                                            <button type="button" class="evt-tool-ico" onclick="window.print()" title="Cetak Ringkasan" aria-label="Cetak Ringkasan"><i class="fas fa-print"></i></button>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="d-grid gap-2">
                                    <?php if ($safeSourceUrl !== ''): ?>
                                        <a href="<?= esc($safeSourceUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--primary reg-btn--full">
                                            <i class="fas fa-external-link-alt"></i>
                                            <span>Buka Tautan Sumber Resmi</span>
                                        </a>
                                    <?php else: ?>
                                        <div class="evt-d-state evt-d-state--muted">
                                            <i class="fas fa-info-circle"></i>
                                            <div><strong>Berkas Digital Dalam Verifikasi.</strong></div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="evt-focus__tools">
                                        <?= view('landing/components/bookmark_button', [
                                            'type'     => 'regulation',
                                            'id'       => (int) ($regulation['id'] ?? 0),
                                            'title'    => $docTitle,
                                            'size'     => 'sm',
                                            'iconOnly' => false,
                                        ]) ?>
                                        <div class="d-flex align-items-center gap-1 ms-auto">
                                            <a href="https://api.whatsapp.com/send?text=<?= urlencode($waShareText) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--wa" title="Bagikan WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                            <a href="https://telegram.me/share/url?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($docNumber . ' — ' . $docTitle) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--tg" title="Bagikan Telegram" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
                                            <button type="button" class="evt-tool-ico evt-d-sharebtn--copy" id="btnCopyLink" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                                            <button type="button" class="evt-tool-ico" id="btnCopyCitation" title="Salin Sitasi Resmi" aria-label="Salin Sitasi"><i class="fas fa-quote-right"></i></button>
                                            <button type="button" class="evt-tool-ico" onclick="window.print()" title="Cetak Ringkasan" aria-label="Cetak Ringkasan"><i class="fas fa-print"></i></button>
                                        </div>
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
                            <a href="<?= esc($downloadUrl, 'attr') ?>" rel="nofollow" class="reg-btn reg-btn--primary">
                                <i class="fas fa-download"></i> Unduh <?= esc($activeExt) ?> (<?= esc($fileSize) ?>)
                            </a>
                            <button type="button" class="reg-btn reg-btn--soft" onclick="openInlinePdfTab()">
                                <i class="fas <?= $isPdf ? 'fa-book-open' : 'fa-file-alt' ?>"></i> <?= $isPdf ? 'Baca PDF' : 'Info ' . esc($activeExt) ?>
                            </button>
                            <?php if ($isPdf): ?>
                                <button type="button" class="reg-btn reg-btn--primary" style="background: linear-gradient(135deg, #082f5c 0%, #0c5aa6 100%); border-color: #082f5c;" onclick="openInteractiveRegReader()">
                                    <i class="fas fa-book-reader text-warning"></i> Lihat Mode Interaktif<?= ! $isUserLoggedIn ? ' (Login)' : '' ?>
                                </button>
                            <?php endif; ?>
                            <a href="<?= esc($previewUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--neutral">
                                <i class="fas fa-external-link-alt"></i> Tab Baru
                            </a>
                        <?php elseif ($safeSourceUrl !== ''): ?>
                            <a href="<?= esc($safeSourceUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--primary">
                                <i class="fas fa-external-link-alt"></i> Buka Sumber Resmi
                            </a>
                        <?php else: ?>
                            <span class="small text-muted fw-semibold"><i class="fas fa-info-circle me-1"></i>Berkas Digital Dalam Verifikasi</span>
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
                        <a href="https://api.whatsapp.com/send?text=<?= urlencode($waShareText) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--wa" title="WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                        <a href="https://telegram.me/share/url?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($docNumber . ' — ' . $docTitle) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--tg" title="Telegram" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
                        <button type="button" class="evt-tool-ico evt-d-sharebtn--copy" id="btnCopyLink" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                        <button type="button" class="evt-tool-ico" id="btnCopyCitation" title="Salin Sitasi" aria-label="Salin Sitasi"><i class="fas fa-quote-right"></i></button>
                        <button type="button" class="evt-tool-ico" onclick="window.print()" title="Cetak Ringkasan" aria-label="Cetak"><i class="fas fa-print"></i></button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- COMPACT BODY CONTENT: SEGMENTED APP TABS (LEFT 8) | SIMPLE CARDS (RIGHT 4) -->
        <div class="row g-3 align-items-start" id="regContentArea">
            <div class="col-lg-8">
                <article class="evt-d-card evt-d-card--modern evt-d-card--compact">
                    <div class="reg-app-tabs" role="tablist" aria-label="Detail konten regulasi">
                        <button type="button" id="regTabBtnRingkasan" class="reg-app-tab <?= $viewMode === 'detail' ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $viewMode === 'detail' ? 'true' : 'false' ?>" aria-controls="tab-ringkasan" onclick="switchRegTab('tab-ringkasan', this)">
                            <i class="fas fa-align-left"></i>
                            <span>Ringkasan</span>
                        </button>
                        <?php if ($hasFile): ?>
                            <button type="button" id="regTabBtnNaskah" class="reg-app-tab" role="tab" aria-selected="false" aria-controls="tab-naskah" onclick="switchRegTab('tab-naskah', this)">
                                <i class="fas <?= $isPdf ? 'fa-file-pdf' : 'fa-file-alt' ?>"></i>
                                <span>Naskah <?= esc($activeExt) ?></span>
                            </button>
                        <?php endif; ?>
                        <button type="button" id="regTabBtnRelasi" class="reg-app-tab <?= $viewMode === 'relations' ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $viewMode === 'relations' ? 'true' : 'false' ?>" aria-controls="tab-relasi" onclick="switchRegTab('tab-relasi', this)">
                            <i class="fas fa-project-diagram"></i>
                            <span>Relasi (<?= count($relations) ?>)</span>
                        </button>
                        <button type="button" id="regTabBtnVersi" class="reg-app-tab <?= $viewMode === 'versions' ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $viewMode === 'versions' ? 'true' : 'false' ?>" aria-controls="tab-versi" onclick="switchRegTab('tab-versi', this)">
                            <i class="fas fa-history"></i>
                            <span>Versi (<?= count($versions) ?>)</span>
                        </button>
                        <button type="button" id="regTabBtnTahapan" class="reg-app-tab" role="tab" aria-selected="false" aria-controls="tab-tahapan" onclick="switchRegTab('tab-tahapan', this)">
                            <i class="fas fa-tasks"></i>
                            <span>Tahapan</span>
                        </button>
                    </div>

                    <!-- TAB 1: RINGKASAN & POKOK PENGATURAN -->
                    <div id="tab-ringkasan" class="reg-tab-pane" role="tabpanel" aria-labelledby="regTabBtnRingkasan" style="<?= $viewMode === 'detail' ? '' : 'display: none;' ?>">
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

                        <?php if (! empty($regulation['key_provisions'])): ?>
                            <div class="p-3 rounded-3 bg-light border mb-3">
                                <div class="small fw-bold text-navy mb-1"><i class="fas fa-bookmark text-primary me-1"></i>Pasal / Ketentuan / Lampiran Penting</div>
                                <div class="small text-dark" style="white-space: pre-line;"><?= esc((string) $regulation['key_provisions']) ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($hasConsolidated): ?>
                            <div class="p-3 rounded-3 bg-info-subtle border border-info-subtle mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="small fw-bold text-navy"><i class="fas fa-layer-group text-info me-1"></i>Naskah Konsolidasi / Salinan Kerja</div>
                                    <div class="small text-muted"><?= esc((string) ($regulation['consolidated_note'] ?: 'Salinan kerja konsolidasi tersedia untuk kemudahan telaah.')) ?></div>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="<?= esc($consPreviewUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--soft reg-btn--sm">
                                        <i class="fas fa-eye"></i><span>Pratinjau</span>
                                    </a>
                                    <a href="<?= esc($consDownloadUrl, 'attr') ?>" rel="nofollow" class="reg-btn reg-btn--primary reg-btn--sm">
                                        <i class="fas fa-download"></i><span>Unduh</span>
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>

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
                                <div class="evt-d-checkitem">
                                    <i class="fas <?= $verStatus === 'verified' ? 'fa-shield-alt text-success' : 'fa-clock text-secondary' ?>"></i>
                                    <div>
                                        <strong>Verifikasi Sumber Resmi</strong>
                                        <span>
                                            Status verifikasi: <strong><?= esc($verStatusLbl) ?></strong>
                                            <?php if (! empty($regulation['verified_at'])): ?> (<?= esc($formatDateId($regulation['verified_at'])) ?>)<?php endif; ?>.
                                            <?php if (! empty($regulation['verification_notes'])): ?>
                                                <?= esc((string) $regulation['verification_notes']) ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($safeSourceUrl !== ''): ?>
                                    <div class="evt-d-checkitem">
                                        <i class="fas fa-external-link-alt text-warning"></i>
                                        <div>
                                            <strong>Tautan Sumber Asli Eksternal</strong>
                                            <span>
                                                Verifikasi langsung pada portal sumber resmi:
                                                <a href="<?= esc($safeSourceUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-inline-chip text-decoration-none">
                                                    Buka Sumber Resmi <i class="fas fa-arrow-up-right-from-square"></i>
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
                        <div id="tab-naskah" class="reg-tab-pane" role="tabpanel" aria-labelledby="regTabBtnNaskah" style="display: none;">
                            <div class="reg-pdf-toolbar">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <i class="fas fa-file-pdf text-danger fs-5 flex-shrink-0"></i>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 13px;"><?= esc($readerToolbarName) ?></div>
                                        <div class="text-muted" style="font-size: 11px;">Format <?= esc($readerToolbarExt) ?> &middot; <?= esc($readerToolbarSize) ?> &middot; v<?= esc($verNum) ?></div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                    <?php if ($hasPrimaryFile && $hasConsolidated && $isMainPdf && $isConsPdf): ?>
                                        <div class="btn-group btn-group-sm reg-pdf-source-switch" role="group" aria-label="Pilih naskah">
                                            <button type="button" class="btn btn-primary" id="regBtnSwitchMain" onclick="switchPubPdfSource(<?= json_encode($previewUrl) ?>, <?= json_encode($downloadUrl) ?>, true)">Asli</button>
                                            <button type="button" class="btn btn-outline-primary" id="regBtnSwitchCons" onclick="switchPubPdfSource(<?= json_encode($consPreviewUrl) ?>, <?= json_encode($consDownloadUrl) ?>, false)">Konsolidasi</button>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($isPdf): ?>
                                        <button type="button" class="reg-btn reg-btn--primary reg-btn--sm" style="background: linear-gradient(135deg, #082f5c 0%, #0c5aa6 100%); border-color: #082f5c;" onclick="openInteractiveRegReader()">
                                            <i class="fas fa-book-reader text-warning"></i> Mode Interaktif
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?= esc($readerPdfSrc, 'attr') ?>" id="regPdfFullBtn" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--soft reg-btn--sm">
                                        <i class="fas fa-external-link-alt"></i> Layar Penuh
                                    </a>
                                    <a href="<?= esc($readerDlSrc, 'attr') ?>" id="regPdfDlBtn" rel="nofollow" class="reg-btn reg-btn--primary reg-btn--sm">
                                        <i class="fas fa-download"></i> Unduh
                                    </a>
                                </div>
                            </div>
                            <?php if ($isPdf): ?>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 p-2 rounded-3 bg-light border d-md-none">
                                    <span class="small text-muted">Jika PDF tidak tampil di ponsel:</span>
                                    <a href="<?= esc($readerPdfSrc, 'attr') ?>" id="regPdfMobFullBtn" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary rounded-3 fw-semibold" style="min-height: 44px; display: inline-flex; align-items: center;">
                                        <i class="fas fa-external-link-alt me-1"></i>Buka PDF Penuh
                                    </a>
                                </div>
                                <div class="reg-pdf-framewrap">
                                    <iframe id="regPdfFrame"
                                        class="reg-pdf-frame"
                                        data-src="<?= esc($readerPdfSrc . '#toolbar=1&navpanes=0', 'attr') ?>"
                                        title="Pratinjau Dokumen <?= esc($docNumber) ?>"
                                        loading="lazy"></iframe>
                                </div>
                                <div class="text-xs text-muted mt-2 d-none d-md-block">
                                    <i class="fas fa-info-circle text-primary me-1"></i> Klik <strong>Layar Penuh</strong> untuk membuka di tab baru atau <strong>Unduh</strong> untuk menyimpan berkas.
                                </div>
                            <?php else: ?>
                                <div class="evt-d-state evt-d-state--muted text-center py-4">
                                    <i class="fas fa-file-word text-primary fs-3 mb-2"></i>
                                    <div class="fw-semibold text-dark mb-1">Dokumen berformat <?= esc($activeExt) ?> tidak mendukung pratinjau langsung di browser.</div>
                                    <div class="small text-muted mb-3">Silakan unduh berkas naskah resmi di atas untuk membukanya dengan pengolah dokumen.</div>
                                    <a href="<?= esc($downloadUrl, 'attr') ?>" class="reg-btn reg-btn--primary reg-btn--sm">
                                        <i class="fas fa-download"></i> Unduh <?= esc($activeExt) ?> (<?= esc($fileSize) ?>)
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- TAB 3: MATRIKS RELASI REGULASI (DIRECTIONAL) -->
                    <div id="tab-relasi" class="reg-tab-pane" role="tabpanel" aria-labelledby="regTabBtnRelasi" style="<?= $viewMode === 'relations' ? '' : 'display: none;' ?>">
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
                                        'amends'              => ['label' => $isIncoming ? 'Diubah oleh' : 'Mengubah', 'cls' => 'reg-rel-pill--amber', 'icon' => 'fa-pen'],
                                        'amended_by'          => ['label' => $isIncoming ? 'Mengubah' : 'Diubah oleh', 'cls' => 'reg-rel-pill--amber', 'icon' => 'fa-pen'],
                                        'replaces'            => ['label' => $isIncoming ? 'Digantikan oleh' : 'Menggantikan', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-exchange-alt'],
                                        'replaced_by'         => ['label' => $isIncoming ? 'Menggantikan' : 'Digantikan oleh', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-exchange-alt'],
                                        'superseded_by'       => ['label' => $isIncoming ? 'Menggantikan' : 'Digantikan / Tidak Berlaku Karena', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-exchange-alt'],
                                        'revokes'             => ['label' => $isIncoming ? 'Dicabut oleh' : 'Mencabut', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-ban'],
                                        'revoked_by'          => ['label' => $isIncoming ? 'Mencabut' : 'Dicabut oleh', 'cls' => 'reg-rel-pill--red', 'icon' => 'fa-ban'],
                                        'implements'          => ['label' => $isIncoming ? 'Dilaksanakan oleh' : 'Melaksanakan', 'cls' => 'reg-rel-pill--green', 'icon' => 'fa-check-circle'],
                                        'implemented_by'      => ['label' => $isIncoming ? 'Melaksanakan' : 'Dilaksanakan oleh', 'cls' => 'reg-rel-pill--green', 'icon' => 'fa-check-circle'],
                                        'supplements'         => ['label' => $isIncoming ? 'Dilengkapi oleh' : 'Melengkapi / Lampiran', 'cls' => 'reg-rel-pill--blue', 'icon' => 'fa-plus-circle'],
                                        'supplemented_by'     => ['label' => $isIncoming ? 'Melengkapi / Lampiran' : 'Dilengkapi oleh', 'cls' => 'reg-rel-pill--blue', 'icon' => 'fa-plus-circle'],
                                        'legal_basis_for'     => ['label' => $isIncoming ? 'Berlandaskan Hukum' : 'Dasar Hukum Bagi', 'cls' => 'reg-rel-pill--green', 'icon' => 'fa-gavel'],
                                        'based_on'            => ['label' => $isIncoming ? 'Dasar Hukum Bagi' : 'Berlandaskan Hukum', 'cls' => 'reg-rel-pill--green', 'icon' => 'fa-gavel'],
                                        'technical_guide_for' => ['label' => $isIncoming ? 'Berpedoman Teknis Pada' : 'Menjadi Pedoman Teknis Bagi', 'cls' => 'reg-rel-pill--blue', 'icon' => 'fa-book-open'],
                                        'guided_by'           => ['label' => $isIncoming ? 'Menjadi Pedoman Teknis Bagi' : 'Berpedoman Teknis Pada', 'cls' => 'reg-rel-pill--blue', 'icon' => 'fa-book-open'],
                                        'transitional_of'     => ['label' => $isIncoming ? 'Diatur Peralihan Oleh' : 'Ketentuan Peralihan Untuk', 'cls' => 'reg-rel-pill--amber', 'icon' => 'fa-route'],
                                        'has_transitional'    => ['label' => $isIncoming ? 'Ketentuan Peralihan Untuk' : 'Diatur Ketentuan Peralihan Oleh', 'cls' => 'reg-rel-pill--amber', 'icon' => 'fa-route'],
                                        'references'          => ['label' => $isIncoming ? 'Dirujuk oleh' : 'Merujuk', 'cls' => 'reg-rel-pill--blue', 'icon' => 'fa-book-reader'],
                                        'referenced_by'       => ['label' => $isIncoming ? 'Merujuk' : 'Dirujuk oleh', 'cls' => 'reg-rel-pill--blue', 'icon' => 'fa-book-reader'],
                                        default               => ['label' => ($isIncoming ? 'Terkait dari: ' : '') . ($relationTypes[$relType] ?? ucwords(str_replace('_', ' ', $relType))), 'cls' => 'reg-rel-pill--slate', 'icon' => 'fa-link'],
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
                    <div id="tab-versi" class="reg-tab-pane" role="tabpanel" aria-labelledby="regTabBtnVersi" style="<?= $viewMode === 'versions' ? '' : 'display: none;' ?>">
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
                                                    <div><?= \App\Services\Regulation\RegulationPublicService::formatIndonesianDate($ver['created_at'] ?? null, true) ?></div>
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
                                                <td class="text-end text-nowrap">
                                                    <?php if ($verHasFile): ?>
                                                        <div class="d-inline-flex gap-1">
                                                            <a href="<?= esc(site_url('regulasi/' . $regSlug . '/preview?version_id=' . (int) ($ver['id'] ?? 0)), 'attr') ?>" target="_blank" rel="noopener noreferrer" class="reg-btn reg-btn--neutral reg-btn--sm" title="Pratinjau Versi">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="<?= esc(site_url('regulasi/' . $regSlug . '/unduh?version_id=' . (int) ($ver['id'] ?? 0)), 'attr') ?>" rel="nofollow" class="reg-btn reg-btn--soft reg-btn--sm">
                                                                <i class="fas fa-download"></i>
                                                                <span><?= $isCurrent ? 'Unduh' : 'Arsip' ?></span>
                                                            </a>
                                                        </div>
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
                    <div id="tab-tahapan" class="reg-tab-pane" role="tabpanel" aria-labelledby="regTabBtnTahapan" style="display: none;">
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
                                    <a href="<?= site_url('regulasi?competency_id=' . (int) ($comp['id'] ?? 0)) ?>" class="reg-stage-chip">
                                        <i class="fas fa-user-graduate text-success"></i>
                                        <span><strong><?= esc($comp['key'] ?? '') ?></strong> &middot; <?= esc($comp['name'] ?? '') ?></span>
                                    </a>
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
                        <?php if ($docCode !== ''): ?>
                            <div class="reg-meta-row"><span>Kode Sistem</span><strong><?= esc($docCode) ?></strong></div>
                        <?php endif; ?>
                        <div class="reg-meta-row"><span>Nomor</span><strong><?= esc($docNumber) ?></strong></div>
                        <div class="reg-meta-row"><span>Tahun</span><strong><?= esc($docYear) ?></strong></div>
                        <?php if ($docTypeLbl !== ''): ?>
                            <div class="reg-meta-row"><span>Jenis / Sifat</span><strong><?= esc($docTypeLbl) ?><?= $docNatureLbl !== '' ? ' · ' . esc($docNatureLbl) : '' ?></strong></div>
                        <?php endif; ?>
                        <div class="reg-meta-row"><span>Kategori</span><strong><?= esc($catName) ?></strong></div>
                        <div class="reg-meta-row"><span>Penerbit</span><strong title="<?= esc($issuerName) ?>"><?= esc($issuerName) ?></strong></div>
                        <?php if ($ownerUnit !== ''): ?>
                            <div class="reg-meta-row"><span>Unit Pengelola</span><strong><?= esc($ownerUnit) ?></strong></div>
                        <?php endif; ?>
                        <?php if ($appScope !== ''): ?>
                            <div class="reg-meta-row"><span>Cakupan</span><strong><?= esc($appScope) ?></strong></div>
                        <?php endif; ?>
                        <div class="reg-meta-row"><span>Ditetapkan</span><strong><?= esc($officialDate) ?></strong></div>
                        <?php if ($promulDate !== '-'): ?>
                            <div class="reg-meta-row"><span>Diundangkan</span><strong><?= esc($promulDate) ?></strong></div>
                        <?php endif; ?>
                        <div class="reg-meta-row"><span>Berlaku</span><strong><?= esc($effectiveDate) ?></strong></div>
                        <?php if ($expiredDate !== '-'): ?>
                            <div class="reg-meta-row"><span>Berakhir</span><strong><?= esc($expiredDate) ?></strong></div>
                        <?php endif; ?>
                        <div class="reg-meta-row"><span>Status</span><span class="evt-d-pill <?= $statusPillCls ?>"><?= esc($statusLabel) ?></span></div>
                        <div class="reg-meta-row"><span>Verifikasi</span><strong><?= esc($verStatusLbl) ?></strong></div>
                        <div class="reg-meta-row"><span>Versi / Unduh</span><strong>v<?= esc($verNum) ?> &middot; <?= number_format($dlCount) ?>x</strong></div>
                        <div class="reg-meta-row"><span>Total Dilihat</span><strong><?= number_format($viewCount) ?>x dilihat</strong></div>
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
                    <?php
                    $hdEmail = (string) setting('organization.email', 'biropbj@lampungprov.go.id');
                    $hdPhone = (string) setting('helpdesk.wa_phone', '+62 851-1777-9783');
                    $hdWaDigits = preg_replace('/[^0-9]/', '', $hdPhone);
                    if (str_starts_with($hdWaDigits, '0')) {
                        $hdWaDigits = '62' . substr($hdWaDigits, 1);
                    }
                    ?>
                    <div class="text-xs text-slate-600 mb-3 d-grid gap-1">
                        <div>
                            <i class="far fa-envelope me-1 text-primary"></i>
                            <a href="mailto:<?= esc($hdEmail, 'attr') ?>" class="text-slate-600 text-decoration-none"><?= esc($hdEmail) ?></a>
                        </div>
                        <div>
                            <i class="fas fa-phone me-1 text-success"></i>
                            <a href="<?= $hdWaDigits !== '' ? esc('https://wa.me/' . $hdWaDigits, 'attr') : esc('tel:' . preg_replace('/\s+/', '', $hdPhone), 'attr') ?>" target="_blank" rel="noopener noreferrer" class="text-slate-600 text-decoration-none"><?= esc($hdPhone) ?></a>
                        </div>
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
                <div class="row g-3 evt-related-mob-scroll">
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
                                        <img src="<?= esc($relCover, 'attr') ?>" alt="<?= esc(($rel['document_number'] ?? '') . ' — ' . $relCat) ?>" width="800" height="450" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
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
if ($hasFile && $isPdf) {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Baca PDF',
        'icon'    => 'fas fa-book-open',
        'url'     => $readerPdfSrc,
        'target'  => '_blank',
        'variant' => 'cta',
    ];
} elseif ($hasFile) {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Unduh ' . $activeExt,
        'icon'    => 'fas fa-download',
        'url'     => $downloadUrl,
        'variant' => 'cta',
    ];
} elseif ($safeSourceUrl !== '') {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Sumber Resmi',
        'icon'    => 'fas fa-external-link-alt',
        'url'     => $safeSourceUrl,
        'target'  => '_blank',
        'variant' => 'cta',
    ];
} else {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Ringkasan',
        'icon'    => 'fas fa-file-alt',
        'url'     => '#tab-ringkasan',
        'variant' => 'cta',
    ];
}
$ldSummary = trim(strip_tags((string) ($regulation['summary'] ?? '')));
if ($ldSummary === '') {
    $ldSummary = $docNumber . ' tentang ' . $docTitle . ' — ' . $catName . ' (' . $statusLabel . ').';
}
$legalForceSchema = $isHistoric
    ? 'https://schema.org/NotInForce'
    : (in_array($legalStatus, ['amended', 'diubah'], true) ? 'https://schema.org/PartiallyInForce' : 'https://schema.org/InForce');
$legislationLd = [
    '@context'              => 'https://schema.org',
    '@type'                 => 'Legislation',
    'name'                  => $docTitle,
    'legislationIdentifier' => $docNumber,
    'description'           => mb_strimwidth($ldSummary, 0, 260, '...'),
    'legislationType'       => $docTypeLbl !== '' ? $docTypeLbl : $catName,
    'legislationLegalForce' => $legalForceSchema,
    'datePublished'         => ! empty($regulation['official_date']) ? date('Y-m-d', strtotime((string) $regulation['official_date'])) : $docYear . '-01-01',
    'dateModified'          => ! empty($regulation['updated_at']) ? date('c', strtotime((string) $regulation['updated_at'])) : (! empty($regulation['official_date']) ? date('c', strtotime((string) $regulation['official_date'])) : null),
    'legislationPassedBy'   => ['@type' => 'GovernmentOrganization', 'name' => $issuerName],
    'url'                   => $shareUrl,
    'inLanguage'            => 'id',
];
if ($resolvedCover) {
    $legislationLd['image'] = $resolvedCover;
}
if ($hasFile) {
    $legislationLd['encoding'] = [
        '@type'          => 'MediaObject',
        'contentUrl'     => $downloadUrl,
        'encodingFormat' => $isPdf ? 'application/pdf' : ($mainMime ?: 'application/octet-stream'),
    ];
}
$detailBreadcrumbLd = [
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => array_values(array_filter([
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => site_url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'DIREL PBJ', 'item' => site_url('regulasi')],
        $catName !== '' && $catSlug !== ''
            ? ['@type' => 'ListItem', 'position' => 3, 'name' => $catName, 'item' => site_url('regulasi/kategori/' . $catSlug)]
            : null,
        ['@type' => 'ListItem', 'position' => ($catName !== '' && $catSlug !== '') ? 4 : 3, 'name' => $docNumber, 'item' => $shareUrl],
    ])),
];
?>
<script type="application/ld+json"><?= json_encode(array_filter($legislationLd, static fn ($v) => $v !== null && $v !== ''), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>
<script type="application/ld+json"><?= json_encode($detailBreadcrumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>

<?= view('landing/components/regulation_interactive_reader', [
    'regulation'          => $regulation,
    'hasMainPdf'          => $isMainPdf,
    'hasConsPdf'          => $isConsPdf,
    'mainPreviewUrl'      => site_url('regulasi/' . $regSlug . '/preview'),
    'consPreviewUrl'      => $consPreviewUrl,
    'mainDownloadUrl'     => site_url('regulasi/' . $regSlug . '/unduh'),
    'consDownloadUrl'     => $consDownloadUrl,
    'statusLabel'         => $statusLabel,
    'context'             => 'landing',
    'isBookmarked'        => $isBookmarked ?? false,
    'autoOpenInteractive' => ! empty($autoOpenInteractive),
]) ?>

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

    function switchPubPdfSource(previewUrl, downloadUrl, isMain) {
        var iframeUrl = previewUrl ? previewUrl + '#toolbar=1&navpanes=0' : '';
        var frame = document.getElementById('regPdfFrame');
        if (frame && iframeUrl) {
            frame.setAttribute('data-src', iframeUrl);
            frame.setAttribute('src', iframeUrl);
        }
        var fullBtn = document.getElementById('regPdfFullBtn');
        var mobFullBtn = document.getElementById('regPdfMobFullBtn');
        var dlBtn = document.getElementById('regPdfDlBtn');
        if (fullBtn && previewUrl) fullBtn.setAttribute('href', previewUrl);
        if (mobFullBtn && previewUrl) mobFullBtn.setAttribute('href', previewUrl);
        if (dlBtn && downloadUrl) dlBtn.setAttribute('href', downloadUrl);
        var btnMain = document.getElementById('regBtnSwitchMain');
        var btnCons = document.getElementById('regBtnSwitchCons');
        if (btnMain && btnCons) {
            btnMain.className = 'btn ' + (isMain ? 'btn-primary' : 'btn-outline-primary');
            btnCons.className = 'btn ' + (!isMain ? 'btn-primary' : 'btn-outline-primary');
        }
    }

    function switchRegTab(tabId, btn) {
        document.querySelectorAll('.reg-tab-pane').forEach(function (el) {
            el.style.display = 'none';
        });
        document.querySelectorAll('.reg-app-tabs .reg-app-tab').forEach(function (el) {
            el.classList.remove('is-active');
            el.setAttribute('aria-selected', 'false');
        });
        var target = document.getElementById(tabId);
        if (target) {
            target.style.display = 'block';
        }
        if (btn) {
            btn.classList.add('is-active');
            btn.setAttribute('aria-selected', 'true');
        }
        loadInlinePdfIfNeeded(tabId);
        if (history && history.replaceState) {
            history.replaceState(null, '', '#' + tabId);
        }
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
        var btnCopy     = document.getElementById('btnCopyLink');
        var btnCopyCite = document.getElementById('btnCopyCitation');
        var shareUrl    = <?= json_encode($shareUrl) ?>;
        var citationTxt = <?= json_encode($citationText) ?>;
        var shareTitle  = <?= json_encode($docNumber . ' — ' . $docTitle) ?>;

        function showToast(msg, type) {
            if (typeof window.lpShowToast === 'function') {
                window.lpShowToast(msg || 'Berhasil disalin ke papan klip!', type || 'success');
            }
        }

        function fallbackCopy(text, msg) {
            var tmp = document.createElement('textarea');
            tmp.value = text;
            tmp.style.position = 'fixed';
            tmp.style.opacity = '0';
            document.body.appendChild(tmp);
            tmp.select();
            try {
                if (document.execCommand('copy')) {
                    showToast(msg, 'success');
                } else {
                    showToast('Gagal menyalin teks. Salin manual dari bilah alamat.', 'warning');
                }
            } catch (e) {
                showToast('Gagal menyalin teks.', 'warning');
            }
            document.body.removeChild(tmp);
        }

        function copyText(text, msg) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () { showToast(msg, 'success'); }).catch(function () { fallbackCopy(text, msg); });
            } else {
                fallbackCopy(text, msg);
            }
        }

        if (btnCopy) {
            btnCopy.addEventListener('click', function () { copyText(shareUrl, 'Tautan regulasi disalin!'); });
        }
        if (btnCopyCite) {
            btnCopyCite.addEventListener('click', function () { copyText(citationTxt, 'Sitasi resmi regulasi disalin!'); });
        }

        var btnCopyMob = document.getElementById('btnMobShareReg');
        if (btnCopyMob) {
            btnCopyMob.addEventListener('click', function () {
                if (navigator.share) {
                    navigator.share({ title: shareTitle, text: citationTxt, url: shareUrl }).catch(function () {
                        copyText(shareUrl, 'Tautan regulasi disalin!');
                    });
                } else {
                    copyText(shareUrl, 'Tautan regulasi disalin!');
                }
            });
        }

        var hash = (window.location.hash || '').replace('#', '');
        if (['tab-ringkasan', 'tab-naskah', 'tab-relasi', 'tab-versi', 'tab-tahapan'].indexOf(hash) !== -1) {
            var mapBtn = {
                'tab-ringkasan': 'regTabBtnRingkasan',
                'tab-naskah': 'regTabBtnNaskah',
                'tab-relasi': 'regTabBtnRelasi',
                'tab-versi': 'regTabBtnVersi',
                'tab-tahapan': 'regTabBtnTahapan'
            };
            var b = document.getElementById(mapBtn[hash]);
            if (b) switchRegTab(hash, b);
        }

        document.querySelectorAll('a[href="#tab-ringkasan"]').forEach(function (lnk) {
            lnk.addEventListener('click', function () {
                switchRegTab('tab-ringkasan', document.getElementById('regTabBtnRingkasan'));
            });
        });
    });
</script>
<?= $this->endSection() ?>
