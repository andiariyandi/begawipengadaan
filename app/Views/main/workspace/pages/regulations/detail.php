<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$reg               = $regulation ?? [];
$rid               = (int) ($reg['id'] ?? 0);
$versions          = $versions ?? [];
$relations         = $relations ?? [];
$competencies      = $competencies ?? [];
$related           = $related ?? [];
$consolidatedFile  = $consolidatedFile ?? null;
$replacementReg    = $replacementReg ?? null;
$isBookmarked      = ! empty($isBookmarked);
$legalLabels       = $legalLabels ?? [];
$verifLabels       = $verifLabels ?? [];
$documentTypes     = $documentTypes ?? [];
$documentNatures   = $documentNatures ?? [];
$ownerUnits        = $ownerUnits ?? [];
$applicationScopes = $applicationScopes ?? [];
$relationTypes     = $relationTypes ?? [];

$leg        = (string) ($reg['legal_status'] ?? 'active');
$vis        = (string) ($reg['visibility'] ?? 'public');
$ver        = (string) ($reg['verification_status'] ?? 'unverified');
$isHistoric = in_array($leg, ['revoked', 'dicabut', 'replaced', 'historical', 'superseded', 'not_applicable', 'expired', 'kedaluwarsa'], true);

$rawMainExt = trim((string) ($reg['current_file_ext'] ?? ''));
$mainMime   = strtolower((string) ($reg['current_file_mime'] ?? ''));
$fileExt    = $rawMainExt !== '' ? strtoupper($rawMainExt) : ($mainMime === 'application/pdf' ? 'PDF' : 'DOK');
$hasMain    = ! empty($reg['current_file_id']);
$isMainPdf  = $hasMain && ($fileExt === 'PDF' || $mainMime === 'application/pdf');
$hasCons    = ! empty($consolidatedFile['id']);
$consExt    = $hasCons ? strtoupper((string) (pathinfo((string) ($consolidatedFile['path'] ?? ''), PATHINFO_EXTENSION) ?: 'PDF')) : '';
$consMime   = strtolower((string) ($consolidatedFile['mime_type'] ?? ''));
$isConsPdf  = $hasCons && ($consExt === 'PDF' || $consMime === 'application/pdf');
$activeExt  = $hasMain ? $fileExt : $consExt;
$canInlinePdf = $isMainPdf || $isConsPdf;
$catCoverId = (int) ($reg['category_cover_file_id'] ?? 0);

$previewMainUrl    = route_to('workspace.regulations.preview', $rid);
$downloadMainUrl   = route_to('workspace.regulations.download', $rid);
$previewConsUrl    = $previewMainUrl . '?file=consolidated';
$downloadConsUrl   = $downloadMainUrl . '?file=consolidated';
$initialPdfUrl     = $isMainPdf ? $previewMainUrl : $previewConsUrl;
$activePreviewUrl  = $canInlinePdf ? $initialPdfUrl : ($hasMain ? $previewMainUrl : $previewConsUrl);
$activeDownloadUrl = $isMainPdf ? $downloadMainUrl : ($isConsPdf ? $downloadConsUrl : ($hasMain ? $downloadMainUrl : $downloadConsUrl));
$canonicalUrl   = current_url();
$citationText   = ($reg['document_number'] ?? '') . ' Tahun ' . ($reg['document_year'] ?? '') . ' tentang ' . ($reg['title'] ?? '') . ' (' . ($legalLabels[$leg] ?? $leg) . ', BegawiPengadaan)';

$resolveRelationLabel = static function (string $relType, bool $isIncoming) use ($relationTypes): string {
    $paired = [
        'amends'              => ['Mengubah', 'Diubah oleh'],
        'amended_by'          => ['Diubah oleh', 'Mengubah'],
        'revokes'             => ['Mencabut', 'Dicabut oleh'],
        'revoked_by'          => ['Dicabut oleh', 'Mencabut'],
        'replaces'            => ['Menggantikan', 'Digantikan oleh'],
        'replaced_by'         => ['Digantikan oleh', 'Menggantikan'],
        'superseded_by'       => ['Digantikan oleh', 'Menggantikan'],
        'implements'          => ['Melaksanakan', 'Dilaksanakan oleh'],
        'implemented_by'      => ['Dilaksanakan oleh', 'Melaksanakan'],
        'legal_basis_for'     => ['Dasar hukum bagi', 'Berlandaskan hukum'],
        'based_on'            => ['Berlandaskan hukum', 'Dasar hukum bagi'],
        'technical_guide_for' => ['Pedoman teknis bagi', 'Berpedoman teknis pada'],
        'guided_by'           => ['Berpedoman teknis pada', 'Pedoman teknis bagi'],
        'transitional_of'     => ['Ketentuan peralihan untuk', 'Diatur peralihan oleh'],
        'has_transitional'    => ['Diatur peralihan oleh', 'Ketentuan peralihan untuk'],
        'references'          => ['Merujuk pada', 'Dirujuk oleh'],
        'referenced_by'       => ['Dirujuk oleh', 'Merujuk pada'],
        'supplements'         => ['Melengkapi', 'Dilengkapi oleh'],
        'supplemented_by'     => ['Dilengkapi oleh', 'Melengkapi'],
    ];
    if (isset($paired[$relType])) {
        return $paired[$relType][$isIncoming ? 1 : 0];
    }
    return $relationTypes[$relType] ?? $relType;
};
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 ws-reg-mob-actions">
    <a href="<?= route_to('workspace.regulations') ?>" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold">
        <i class="fas fa-arrow-left me-1"></i>Kembali ke Portal Regulasi
    </a>
    <div class="d-flex flex-wrap gap-2">
        <form method="post" action="<?= route_to('public.bookmark.toggle') ?>" class="m-0 d-none d-lg-inline-flex">
            <?= csrf_field() ?>
            <input type="hidden" name="type" value="regulation">
            <input type="hidden" name="id" value="<?= $rid ?>">
            <button type="submit" class="btn btn-sm <?= $isBookmarked ? 'btn-warning text-dark' : 'btn-outline-secondary' ?> rounded-3 fw-semibold">
                <i class="<?= $isBookmarked ? 'fas fa-bookmark' : 'far fa-bookmark' ?> me-1"></i><?= $isBookmarked ? 'Tersimpan' : 'Simpan Bookmark' ?>
            </button>
        </form>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" onclick="wsRegCopyText(<?= json_encode($canonicalUrl) ?>, 'Tautan internal disalin!')">
            <i class="fas fa-link me-1"></i>Salin Tautan
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" onclick="wsRegCopyText(<?= json_encode($citationText) ?>, 'Sitasi resmi disalin!')">
            <i class="fas fa-quote-right me-1"></i>Salin Sitasi
        </button>
        <?php if ($canInlinePdf): ?>
            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" style="background: linear-gradient(135deg, #082f5c 0%, #0c5aa6 100%); border-color: #082f5c;" onclick="openInteractiveRegReader()">
                <i class="fas fa-book-reader text-warning me-1"></i>Mode Buku Interaktif
            </button>
        <?php endif; ?>
        <?php if ($hasMain): ?>
            <a href="<?= esc($downloadMainUrl, 'attr') ?>" class="btn btn-sm btn-primary rounded-3 fw-semibold d-none d-lg-inline-flex align-items-center">
                <i class="fas fa-download me-1"></i>Unduh <?= esc($fileExt) ?>
            </a>
        <?php endif; ?>
        <?php if ($hasCons): ?>
            <a href="<?= esc($downloadConsUrl, 'attr') ?>" class="btn btn-sm btn-info text-white rounded-3 fw-semibold d-none d-lg-inline-flex align-items-center">
                <i class="fas fa-layer-group me-1"></i>Unduh Salinan Kerja
            </a>
        <?php endif; ?>
    </div>
</div>

<?php
$legLower    = strtolower($leg);
$isAmberLeg  = in_array($legLower, ['amended', 'diubah', 'under_review', 'not_yet_effective'], true);
$amendingReg = null;
if ($legLower === 'amended' || $legLower === 'diubah') {
    foreach ($relations as $relCandidate) {
        $rDir  = (string) ($relCandidate['direction'] ?? 'outgoing');
        $rType = (string) ($relCandidate['relation_type'] ?? '');
        if (($rDir === 'outgoing' && $rType === 'amended_by') || ($rDir === 'incoming' && $rType === 'amends')) {
            $amendingReg = $relCandidate;
            break;
        }
    }
}
?>
<?php if ($isHistoric): ?>
    <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <div class="fw-bold"><i class="fas fa-exclamation-triangle me-1"></i>Perhatian: Dokumen Status <?= esc($legalLabels[$leg] ?? $leg) ?></div>
            <div class="small">Dokumen ini tidak lagi menjadi acuan hukum utama. Gunakan sebagai arsip historis atau referensi silsilah transisi.</div>
        </div>
        <?php if (! empty($replacementReg['related_slug'])): ?>
            <a href="<?= route_to('workspace.regulations.detail', $replacementReg['related_slug']) ?>" class="btn btn-sm btn-danger rounded-3 fw-semibold" style="min-height: 44px; display: inline-flex; align-items-center;">
                Lihat Pengganti: <?= esc($replacementReg['related_document_number'] ?? 'Buka') ?>
            </a>
        <?php endif; ?>
    </div>
<?php elseif ($legLower === 'amended' || $legLower === 'diubah'): ?>
    <div class="alert alert-warning border-0 border-start border-4 border-warning rounded-4 shadow-sm mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
        <div class="d-flex align-items-start gap-2">
            <i class="fas fa-history text-warning-emphasis mt-1"></i>
            <div>
                <div class="fw-bold text-dark">Dokumen Ini Mengalami Perubahan</div>
                <div class="small text-secondary">Sebagian ketentuan dalam regulasi ini telah diubah. Periksa naskah perubahannya atau gunakan salinan konsolidasi jika tersedia.</div>
            </div>
        </div>
        <?php if (! empty($amendingReg['related_slug'])): ?>
            <a href="<?= route_to('workspace.regulations.detail', $amendingReg['related_slug']) ?>" class="btn btn-sm btn-outline-warning text-dark border-warning rounded-3 fw-semibold" style="min-height: 44px; display: inline-flex; align-items: center;">
                Lihat Perubahan: <?= esc($amendingReg['related_document_number'] ?? 'Buka') ?>
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="wsh-panel overflow-hidden mb-3">
    <div class="row g-0 align-items-stretch">
        <?php if ($catCoverId > 0): ?>
            <div class="col-12 col-md-4 col-lg-3 bg-light border-bottom border-md-bottom-0 border-md-end">
                <div class="d-flex align-items-center justify-content-center h-100" style="aspect-ratio: 16 / 9; max-height: 220px;">
                    <img src="<?= site_url('file/' . $catCoverId) ?>" alt="<?= esc(($reg['document_number'] ?? '') . ' — ' . ($reg['category_name'] ?? 'Cover Kategori')) ?>" width="800" height="450" class="w-100 h-100 object-fit-cover" onerror="this.style.display='none';">
                </div>
            </div>
        <?php endif; ?>
        <div class="col-12 <?= $catCoverId > 0 ? 'col-md-8 col-lg-9' : '' ?> p-3 p-md-4">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <?php if (! empty($reg['document_code'])): ?>
                    <span class="badge bg-dark text-white"><?= esc($reg['document_code']) ?></span>
                <?php endif; ?>
                <span class="badge bg-primary-subtle text-primary"><?= esc($reg['category_name'] ?? 'Regulasi PBJ') ?></span>
                <span class="badge <?= $isHistoric ? 'bg-danger-subtle text-danger' : ($isAmberLeg ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success') ?>"><?= esc($legalLabels[$leg] ?? $leg) ?></span>
                <span class="badge <?= $vis === 'internal' ? 'bg-primary text-white' : ($vis === 'restricted' ? 'bg-danger text-white' : 'bg-light text-secondary border') ?>">
                    Akses: <?= $vis === 'internal' ? 'Internal Workspace' : ($vis === 'restricted' ? 'Terbatas' : 'Publik') ?>
                </span>
                <?php if (! empty($reg['document_type'])): ?>
                    <span class="badge bg-light text-dark border"><?= esc($documentTypes[$reg['document_type']] ?? $reg['document_type']) ?></span>
                <?php endif; ?>
            </div>
            <h1 class="h4 fw-bold text-navy mb-2" style="overflow-wrap: anywhere;"><?= esc($reg['document_number']) ?> (<?= (int) $reg['document_year'] ?>)</h1>
            <p class="lead fs-6 text-dark mb-2" style="overflow-wrap: anywhere;"><?= esc($reg['title']) ?></p>
            <div class="d-flex flex-wrap gap-3 small text-muted">
                <span><i class="fas fa-eye text-info me-1"></i><?= number_format((int) ($reg['view_count'] ?? 0)) ?>x dilihat</span>
                <span><i class="fas fa-download text-success me-1"></i><?= number_format((int) ($reg['download_count'] ?? 0)) ?>x diunduh</span>
            </div>
        </div>
    </div>
</div>

<!-- Sub-Tab Navigasi Interaktif -->
<div class="wsh-panel p-2 mb-3">
    <ul class="nav nav-pills ws-cms-tabbar__scroll gap-1" id="wsRegDetailTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active ws-cms-tabbar__item rounded-3" data-bs-toggle="pill" data-bs-target="#wsRegPaneSummary" type="button" role="tab">
                <i class="fas fa-align-left me-1"></i>Ringkasan &amp; Metadata
            </button>
        </li>
        <?php if ($hasMain || $hasCons): ?>
            <li class="nav-item">
                <button id="wsRegReaderTabBtn" class="nav-link ws-cms-tabbar__item rounded-3" data-bs-toggle="pill" data-bs-target="#wsRegPaneReader" type="button" role="tab" onclick="wsRegLoadViewer()">
                    <i class="fas <?= ($isMainPdf || $isConsPdf) ? 'fa-file-pdf' : 'fa-file-alt' ?> me-1"></i>Pratinjau Dokumen
                </button>
            </li>
        <?php endif; ?>
        <li class="nav-item">
            <button class="nav-link ws-cms-tabbar__item rounded-3" data-bs-toggle="pill" data-bs-target="#wsRegPaneRelations" type="button" role="tab">
                <i class="fas fa-project-diagram me-1"></i>Silsilah Hukum (<?= count($relations) ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link ws-cms-tabbar__item rounded-3" data-bs-toggle="pill" data-bs-target="#wsRegPaneVersions" type="button" role="tab">
                <i class="fas fa-history me-1"></i>Riwayat Versi (<?= count($versions) ?>)
            </button>
        </li>
    </ul>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="tab-content">
            <!-- PANE 1: RINGKASAN -->
            <div class="tab-pane fade show active" id="wsRegPaneSummary" role="tabpanel">
                <div class="wsh-panel p-3 p-md-4 mb-3">
                    <h2 class="h6 fw-bold text-navy mb-2">Ringkasan Pokok Muatan</h2>
                    <p class="small text-dark mb-3" style="white-space: pre-line;"><?= esc((string) ($reg['summary'] ?: 'Ringkasan belum tersedia.')) ?></p>

                    <?php if (! empty($reg['key_provisions'])): ?>
                        <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle mb-3">
                            <div class="small fw-bold text-navy mb-1"><i class="fas fa-bookmark me-1"></i>Pasal / Ketentuan / Lampiran Penting</div>
                            <div class="small text-dark" style="white-space: pre-line;"><?= esc((string) $reg['key_provisions']) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if ($hasCons): ?>
                        <div class="p-3 rounded-3 border bg-info-subtle border-info-subtle d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="min-w-0">
                                <div class="small fw-bold text-navy"><i class="fas fa-layer-group text-info me-1"></i>Naskah Konsolidasi / Salinan Kerja</div>
                                <div class="small text-muted"><?= esc((string) ($reg['consolidated_note'] ?: 'Salinan kerja konsolidasi tersedia untuk kemudahan telaah internal.')) ?></div>
                            </div>
                            <div class="d-flex flex-wrap gap-1 ws-reg-mob-actions">
                                <a href="<?= esc($previewConsUrl, 'attr') ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-3 fw-semibold">Pratinjau</a>
                                <a href="<?= esc($downloadConsUrl, 'attr') ?>" class="btn btn-sm btn-info text-white rounded-3 fw-semibold">Unduh</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="row g-2 small">
                        <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Penerbit:</strong> <?= esc((string) ($reg['issuer_name'] ?: '-')) ?></div></div>
                        <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Unit Pengelola:</strong> <?= esc($ownerUnits[$reg['owner_unit'] ?? ''] ?? ($reg['owner_unit'] ?: '-')) ?></div></div>
                        <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Ditetapkan / Diundangkan:</strong> <?= \App\Services\Regulation\RegulationPublicService::formatIndonesianDate($reg['official_date'] ?? null) ?> / <?= \App\Services\Regulation\RegulationPublicService::formatIndonesianDate($reg['promulgation_date'] ?? null) ?></div></div>
                        <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Mulai Berlaku / Berakhir:</strong> <?= \App\Services\Regulation\RegulationPublicService::formatIndonesianDate($reg['effective_date'] ?? null) ?> / <?= \App\Services\Regulation\RegulationPublicService::formatIndonesianDate($reg['expired_at'] ?? null) ?></div></div>
                        <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Jenis &amp; Sifat:</strong> <?= esc($documentTypes[$reg['document_type'] ?? ''] ?? ($reg['document_type'] ?: '-')) ?> &middot; <?= esc($documentNatures[$reg['document_nature'] ?? ''] ?? ($reg['document_nature'] ?: '-')) ?></div></div>
                        <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Cakupan / Subkategori:</strong> <?= esc($applicationScopes[$reg['application_scope'] ?? ''] ?? ($reg['application_scope'] ?: '-')) ?> &middot; <?= esc((string) ($reg['subcategory'] ?: '-')) ?></div></div>
                    </div>
                </div>
            </div>

            <!-- PANE 2: INLINE DOCUMENT / PDF READER -->
            <?php if ($hasMain || $hasCons): ?>
                <div class="tab-pane fade" id="wsRegPaneReader" role="tabpanel">
                    <div class="wsh-panel p-3 mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div class="small fw-bold text-navy">
                                <i class="fas fa-book-open text-primary me-1"></i>Pembaca Naskah Tersemat
                            </div>
                            <div class="d-flex flex-wrap gap-1 ws-reg-mob-actions">
                                <?php if ($canInlinePdf): ?>
                                    <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" style="background: #082f5c; border-color: #082f5c;" onclick="openInteractiveRegReader()">
                                        <i class="fas fa-book-reader text-warning me-1"></i>Mode Interaktif
                                    </button>
                                <?php endif; ?>
                                <?php if ($isMainPdf && $isConsPdf): ?>
                                    <button type="button" id="wsRegBtnSwitchMain" class="btn btn-sm btn-primary rounded-3" onclick="wsRegSwitchSource('<?= esc($previewMainUrl, 'js') ?>', true)">Naskah Resmi</button>
                                    <button type="button" id="wsRegBtnSwitchCons" class="btn btn-sm btn-outline-info rounded-3" onclick="wsRegSwitchSource('<?= esc($previewConsUrl, 'js') ?>', false)">Salinan Konsolidasi</button>
                                <?php endif; ?>
                                <?php if ($hasMain || $hasCons): ?>
                                    <a href="<?= esc($activePreviewUrl, 'attr') ?>" id="wsRegTabNewBtn" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3">Buka Tab Baru</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($canInlinePdf): ?>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 p-2 rounded-3 bg-light border d-md-none">
                                <span class="small text-muted">Jika PDF tidak tampil di ponsel:</span>
                                <a href="<?= esc($initialPdfUrl, 'attr') ?>" id="wsRegMobFullBtn" target="_blank" class="btn btn-sm btn-primary rounded-3 fw-semibold" style="min-height: 44px; display: inline-flex; align-items: center;">
                                    <i class="fas fa-external-link-alt me-1"></i>Buka PDF Penuh
                                </a>
                            </div>
                            <iframe id="wsRegPdfIframe" class="ws-reg-pdf-frame" title="Pratinjau Dokumen Regulasi"
                                    data-src="<?= esc($initialPdfUrl, 'attr') ?>"></iframe>
                        <?php else: ?>
                            <div class="p-4 text-center rounded-3 border bg-light-subtle">
                                <i class="fas fa-file-word fa-2x text-primary mb-2"></i>
                                <div class="small fw-bold text-navy mb-1">Berkas berformat <?= esc($activeExt ?: 'DOKUMEN') ?> tidak didukung oleh pratinjau langsung browser.</div>
                                <a href="<?= esc($activeDownloadUrl, 'attr') ?>" class="btn btn-sm btn-primary rounded-3 mt-1" style="min-height: 44px; display: inline-flex; align-items: center;">
                                    <i class="fas fa-download me-1"></i>Unduh Berkas <?= esc($activeExt ?: 'Dokumen') ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- PANE 3: SILSILAH HUKUM -->
            <div class="tab-pane fade" id="wsRegPaneRelations" role="tabpanel">
                <div class="wsh-panel p-3 p-md-4 mb-3">
                    <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-project-diagram text-primary me-1"></i>Matriks Relasi &amp; Silsilah Hukum</h2>
                    <?php
                    $groupedRel = ['outgoing' => [], 'incoming' => []];
                    foreach ($relations as $relRow) {
                        $dKey = ($relRow['direction'] ?? 'outgoing') === 'incoming' ? 'incoming' : 'outgoing';
                        $groupedRel[$dKey][] = $relRow;
                    }
                    ?>
                    <?php if (empty($relations)): ?>
                        <p class="small text-muted mb-0">Belum ada relasi silsilah hukum tercatat untuk dokumen ini.</p>
                    <?php else: ?>
                        <div class="row g-2">
                            <?php foreach (['outgoing' => 'Hubungan Dokumen Ini ke Regulasi Lain', 'incoming' => 'Regulasi Lain yang Terkait ke Dokumen Ini'] as $dir => $dirLabel): ?>
                                <?php if (! empty($groupedRel[$dir])): ?>
                                    <div class="col-12">
                                        <div class="small fw-bold text-muted mb-1"><?= esc($dirLabel) ?></div>
                                        <?php foreach ($groupedRel[$dir] as $rel):
                                            $rType = (string) ($rel['relation_type'] ?? '');
                                            $rLbl  = $resolveRelationLabel($rType, $dir === 'incoming');
                                        ?>
                                            <div class="p-2 rounded-3 border bg-light-subtle d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                <div class="min-w-0 flex-grow-1">
                                                    <span class="badge bg-info-subtle text-info-emphasis me-1"><?= esc($rLbl) ?></span>
                                                    <?php if (! empty($rel['related_slug'])): ?>
                                                        <a href="<?= route_to('workspace.regulations.detail', $rel['related_slug']) ?>" class="small fw-bold text-navy text-decoration-none" style="overflow-wrap: anywhere;">
                                                            <?= esc($rel['related_document_number'] ?? '-') ?> — <?= esc(mb_strimwidth((string) ($rel['related_title'] ?? ''), 0, 75, '...')) ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="small fw-bold text-navy"><?= esc($rel['related_document_number'] ?? '-') ?></span>
                                                    <?php endif; ?>
                                                    <?php if (! empty($rel['notes'])): ?>
                                                        <div class="small text-muted"><?= esc($rel['notes']) ?></div>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (! empty($rel['related_slug'])): ?>
                                                    <a href="<?= route_to('workspace.regulations.detail', $rel['related_slug']) ?>" class="btn btn-sm btn-outline-primary rounded-2 flex-shrink-0 d-inline-flex align-items-center" style="min-height: 40px;">Buka</a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PANE 4: RIWAYAT VERSI -->
            <div class="tab-pane fade" id="wsRegPaneVersions" role="tabpanel">
                <div class="wsh-panel p-3 p-md-4 mb-3">
                    <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-history text-primary me-1"></i>Riwayat Versi Naskah (<?= count($versions) ?>)</h2>
                    <?php if (empty($versions)): ?>
                        <p class="small text-muted mb-0">Belum ada file versi terlampir.</p>
                    <?php else: foreach ($versions as $v):
                        $vHasFile = ! empty($v['file_id']);
                        $vSizeKb  = ! empty($v['size_bytes']) ? number_format((float) $v['size_bytes'] / 1024, 0) . ' KB' : '';
                    ?>
                        <div class="p-2 rounded-3 border bg-light-subtle mb-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="small min-w-0 flex-grow-1">
                                <strong>v<?= (int) $v['version_number'] ?></strong>
                                <?php if (! empty($v['is_current'])): ?><span class="badge bg-success ms-1">Aktif</span><?php endif; ?>
                                <?php if (! empty($v['created_at'])): ?>
                                    <span class="text-muted ms-1" style="font-size: 0.72rem;">&middot; <?= \App\Services\Regulation\RegulationPublicService::formatIndonesianDate($v['created_at'], true) ?></span>
                                <?php endif; ?>
                                <div class="text-muted" style="font-size: 0.76rem;"><?= esc($v['changelog'] ?: 'Dokumen resmi') ?></div>
                                <?php if (! empty($v['original_name'])): ?>
                                    <div class="text-muted text-truncate" style="font-size: 0.72rem; max-width: 320px;">
                                        <?= esc($v['original_name']) ?><?= $vSizeKb !== '' ? ' (' . esc($vSizeKb) . ')' : '' ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($vHasFile): ?>
                                <div class="d-flex gap-1 flex-shrink-0 ws-reg-mob-actions">
                                    <a href="<?= route_to('workspace.regulations.preview', $rid) . '?version_id=' . (int) $v['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-2" title="Pratinjau Versi">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?= route_to('workspace.regulations.download', $rid) . '?version_id=' . (int) $v['id'] ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Unduh Versi">
                                        <i class="fas fa-download"></i>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <!-- Status Verifikasi Sumber Resmi -->
        <div class="wsh-panel p-3 mb-3">
            <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-shield-alt text-success me-1"></i>Verifikasi Sumber Resmi</h2>
            <div class="small mb-2">
                Status: <span class="badge <?= match ($ver) { 'verified' => 'bg-success', 'needs_review' => 'bg-warning text-dark', 'broken_link' => 'bg-danger', default => 'bg-secondary' } ?>"><?= esc($verifLabels[$ver] ?? $ver) ?></span>
            </div>
            <?php if (! empty($reg['verified_at'])): ?>
                <div class="small text-muted mb-1">Diverifikasi: <?= date('d M Y', strtotime((string) $reg['verified_at'])) ?></div>
            <?php endif; ?>
            <?php if (! empty($reg['verification_notes'])): ?>
                <div class="small text-muted mb-2"><?= esc($reg['verification_notes']) ?></div>
            <?php endif; ?>
            <?php if (\App\Services\Regulation\RegulationService::isSafeExternalUrl($reg['official_source_url'] ?? null)): ?>
                <a href="<?= esc((string) $reg['official_source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-3 w-100 fw-semibold d-inline-flex align-items-center justify-content-center" style="min-height: 44px;">
                    <i class="fas fa-external-link-alt me-1"></i>Buka Tautan Sumber Resmi
                </a>
            <?php endif; ?>
        </div>

        <!-- Tahapan Siklus & Kompetensi -->
        <?php if (! empty($reg['stages'])): ?>
            <div class="wsh-panel p-3 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-stream text-primary me-1"></i>Tahapan Siklus PBJ</h2>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($reg['stages'] as $st): ?>
                        <a href="<?= route_to('workspace.regulations') . '?stage_id=' . (int) $st['id'] ?>" class="badge bg-primary-subtle text-primary text-decoration-none py-2 px-3">
                            <?= esc($st['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (! empty($competencies)): ?>
            <div class="wsh-panel p-3 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-medal text-warning me-1"></i>Bidang Kompetensi Terkait</h2>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($competencies as $comp): ?>
                        <a href="<?= route_to('workspace.regulations') . '?competency_id=' . (int) ($comp['id'] ?? 0) ?>" class="badge bg-light text-dark border text-decoration-none py-2 px-3">
                            <strong><?= esc($comp['key'] ?? '') ?></strong> &middot; <?= esc($comp['name'] ?? '') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (! empty($related)): ?>
            <div class="wsh-panel p-3">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-folder-open text-info me-1"></i>Regulasi Terkait Lainnya</h2>
                <?php foreach ($related as $relItem): ?>
                    <a href="<?= route_to('workspace.regulations.detail', $relItem['slug']) ?>" class="d-block p-2 rounded-3 border bg-light-subtle text-decoration-none mb-2">
                        <div class="small fw-bold text-navy"><?= esc($relItem['document_number']) ?></div>
                        <div class="small text-muted"><?= esc(mb_strimwidth((string) $relItem['title'], 0, 72, '...')) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Sticky Mobile Action Bar -->
<div class="ws-mob-sticky-bar d-flex align-items-center gap-2 d-lg-none">
    <form method="post" action="<?= route_to('public.bookmark.toggle') ?>" class="m-0">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="regulation">
        <input type="hidden" name="id" value="<?= $rid ?>">
        <button type="submit" class="btn <?= $isBookmarked ? 'btn-warning text-dark' : 'btn-light border' ?> rounded-3 ws-ev-touch-input px-3" aria-label="Bookmark">
            <i class="<?= $isBookmarked ? 'fas fa-bookmark' : 'far fa-bookmark' ?>"></i>
        </button>
    </form>
    <?php if ($hasMain || $hasCons): ?>
        <?php if ($canInlinePdf): ?>
            <button type="button" class="btn btn-dark rounded-3 fw-semibold ws-ev-touch-input px-3" style="background: #082f5c; border-color: #082f5c;" onclick="openInteractiveRegReader()" title="Mode Buku Interaktif" aria-label="Mode Buku Interaktif">
                <i class="fas fa-book-reader text-warning"></i>
            </button>
        <?php endif; ?>
        <a href="<?= esc($activeDownloadUrl, 'attr') ?>" class="btn btn-primary rounded-3 fw-semibold flex-grow-1 ws-ev-touch-input d-inline-flex align-items-center justify-content-center">
            <i class="fas fa-download me-1"></i>Unduh <?= esc($activeExt ?: 'Dokumen') ?>
        </a>
        <a href="<?= esc($activePreviewUrl, 'attr') ?>" target="_blank" class="btn btn-outline-primary rounded-3 fw-semibold ws-ev-touch-input d-inline-flex align-items-center justify-content-center px-3" aria-label="Pratinjau Dokumen">
            <i class="fas fa-eye"></i>
        </a>
    <?php else: ?>
        <a href="<?= route_to('workspace.regulations') ?>" class="btn btn-primary rounded-3 fw-semibold flex-grow-1 ws-ev-touch-input d-inline-flex align-items-center justify-content-center">
            Katalog Regulasi
        </a>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('has-ws-sticky-dock');
    var readerBtn = document.getElementById('wsRegReaderTabBtn');
    if (readerBtn) {
        readerBtn.addEventListener('shown.bs.tab', function () {
            window.wsRegLoadViewer();
        });
    }
});

window.wsRegLoadViewer = function () {
    var fr = document.getElementById('wsRegPdfIframe');
    if (fr && !fr.getAttribute('src') && fr.getAttribute('data-src')) {
        fr.setAttribute('src', fr.getAttribute('data-src'));
    }
};

window.wsRegSwitchSource = function (url, isMain) {
    var fr = document.getElementById('wsRegPdfIframe');
    if (fr && url) {
        fr.setAttribute('data-src', url);
        fr.setAttribute('src', url);
    }
    var tabNew = document.getElementById('wsRegTabNewBtn');
    var mobFull = document.getElementById('wsRegMobFullBtn');
    if (tabNew && url) tabNew.setAttribute('href', url);
    if (mobFull && url) mobFull.setAttribute('href', url);
    var btnMain = document.getElementById('wsRegBtnSwitchMain');
    var btnCons = document.getElementById('wsRegBtnSwitchCons');
    if (btnMain && btnCons && typeof isMain === 'boolean') {
        btnMain.className = 'btn btn-sm rounded-3 ' + (isMain ? 'btn-primary' : 'btn-outline-primary');
        btnCons.className = 'btn btn-sm rounded-3 ' + (!isMain ? 'btn-info text-white' : 'btn-outline-info');
    }
};

window.wsRegCopyText = function (txt, msg) {
    function notifySuccess() {
        if (window.BegawiModal && typeof window.BegawiModal.info === 'function') {
            window.BegawiModal.info(msg, 'Berhasil');
        }
    }
    function fallback() {
        var tmp = document.createElement('textarea');
        tmp.value = txt;
        tmp.style.position = 'fixed';
        tmp.style.opacity = '0';
        document.body.appendChild(tmp);
        tmp.select();
        try {
            if (document.execCommand('copy')) {
                notifySuccess();
            } else if (window.BegawiModal && typeof window.BegawiModal.warning === 'function') {
                window.BegawiModal.warning('Gagal menyalin otomatis. Silakan salin manual.', 'Peringatan');
            }
        } catch (e) {}
        document.body.removeChild(tmp);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(notifySuccess).catch(fallback);
    } else {
        fallback();
    }
};
</script>

<?= view('landing/components/regulation_interactive_reader', [
    'regulation'          => $reg,
    'hasMainPdf'          => $isMainPdf,
    'hasConsPdf'          => $isConsPdf,
    'mainPreviewUrl'      => $previewMainUrl,
    'consPreviewUrl'      => $previewConsUrl,
    'mainDownloadUrl'     => $downloadMainUrl,
    'consDownloadUrl'     => $downloadConsUrl,
    'statusLabel'         => $legalLabels[$leg] ?? $leg,
    'context'             => 'workspace',
    'isBookmarked'        => $isBookmarked,
    'autoOpenInteractive' => ! empty($autoOpenInteractive),
]) ?>

<?= $this->endSection() ?>
