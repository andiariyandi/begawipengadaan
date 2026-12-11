<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$regulations      = $regulations ?? [];
$categories       = $categories ?? [];
$stages           = $stages ?? [];
$competencies     = $competencies ?? [];
$years            = $years ?? [];
$issuers          = $issuers ?? [];
$recentChanges    = $recentChanges ?? [];
$documentTypes    = $documentTypes ?? [];
$documentNatures  = $documentNatures ?? [];
$ownerUnits       = $ownerUnits ?? [];
$legalLabels      = $legalLabels ?? [];
$verifLabels      = $verifLabels ?? [];
$stats            = $stats ?? [];
$visibilities         = $visibilities ?? ['public', 'internal'];
$bookmarkedIds        = $bookmarkedIds ?? [];
$isPrivileged         = in_array('restricted', $visibilities, true);
$canManageRegulations = ! empty($canManageRegulations);

$selectedCategory   = (int) ($selectedCategory ?? 0);
$selectedStage      = (int) ($selectedStage ?? 0);
$selectedCompetency = (int) ($selectedCompetency ?? 0);
$selectedStatus     = (string) ($selectedStatus ?? '');
$selectedYear       = (int) ($selectedYear ?? 0);
$selectedDocType    = (string) ($selectedDocType ?? '');
$selectedOwner      = (string) ($selectedOwner ?? '');
$selectedIssuer     = (string) ($selectedIssuer ?? '');
$selectedVerif      = (string) ($selectedVerif ?? '');
$selectedVis        = (string) ($selectedVis ?? '');
$selectedSort       = (string) ($selectedSort ?? 'newest');
$includeArchive     = ! empty($includeArchive);
$explicitArchive    = (service('request')->getGet('include_archive') ?? '') === '1';
$keyword            = (string) ($keyword ?? '');

$hasFilter = $selectedCategory > 0 || $selectedStage > 0 || $selectedCompetency > 0 || $selectedStatus !== '' || $selectedYear > 0
    || $selectedDocType !== '' || $selectedOwner !== '' || $selectedIssuer !== '' || $selectedVerif !== ''
    || $selectedVis !== '' || $includeArchive || $keyword !== '' || ($selectedSort !== '' && $selectedSort !== 'newest');

$buildWsRegUrl = static function (array $overrides = []) use (
    $selectedCategory,
    $selectedStage,
    $selectedCompetency,
    $selectedStatus,
    $selectedYear,
    $selectedDocType,
    $selectedOwner,
    $selectedIssuer,
    $selectedVerif,
    $selectedVis,
    $selectedSort,
    $includeArchive,
    $keyword
): string {
    $params = [
        'q'                   => $keyword,
        'category_id'         => $selectedCategory ?: '',
        'stage_id'            => $selectedStage ?: '',
        'competency_id'       => $selectedCompetency ?: '',
        'status'              => $selectedStatus,
        'year'                => $selectedYear ?: '',
        'document_type'       => $selectedDocType,
        'owner_unit'          => $selectedOwner,
        'issuer'              => $selectedIssuer,
        'verification_status' => $selectedVerif,
        'visibility'          => $selectedVis,
        'include_archive'     => $includeArchive ? '1' : '',
        'sort'                => ($selectedSort !== '' && $selectedSort !== 'newest') ? $selectedSort : '',
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    if (($params['sort'] ?? '') === 'newest') {
        $params['sort'] = '';
    }
    $clean = array_filter($params, static fn ($v) => $v !== null && $v !== '');
    return route_to('workspace.regulations') . (! empty($clean) ? '?' . http_build_query($clean) : '');
};

$activeCount = (int) ($stats['active_count'] ?? 0);
$amendedCount = (int) ($stats['amended_count'] ?? 0);
$downloadCountTotal = (int) ($stats['downloaded'] ?? 0);
$totalPagesInt = max(1, (int) ($totalPages ?? 1));
$currentPageInt = max(1, (int) ($currentPage ?? 1));
?>

<section class="wsh-hero <?= $canManageRegulations ? 'wsh-hero--admin' : 'wsh-hero--participant' ?> mb-3">
    <div class="wsh-hero__grid">
        <div>
            <h1 class="wsh-hero__title">Portal Regulasi &amp; Tata Kelola PBJ Internal</h1>
            <p class="wsh-hero__desc mb-0">
                Akses terpadu peraturan PBJ, SOP &amp; kebijakan Biro PBJ Setda Provinsi Lampung, template pengadaan, serta naskah konsolidasi salinan kerja.
            </p>
        </div>

        <div>
            <div class="wsh-spotlight">
                <div class="wsh-spotlight__top">
                    <span class="badge bg-light text-dark rounded-pill px-2 py-1" style="font-size: 11px;">
                        <i class="fas fa-lock me-1 text-primary"></i><?= $isPrivileged ? 'Publik + Internal + Terbatas' : 'Publik + Internal' ?>
                    </span>
                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1" style="font-size: 11px;">
                        <?= number_format($downloadCountTotal) ?> Unduhan
                    </span>
                </div>
                <h2 class="wsh-spotlight__title"><?= number_format((int) ($stats['total'] ?? 0)) ?> Regulasi Tersedia</h2>
                <p class="wsh-spotlight__sub mb-3">
                    <?= number_format($activeCount) ?> berlaku aktif &middot; <?= number_format($amendedCount) ?> diubah &middot; <?= count($categories) ?> kategori
                </p>
                <div class="d-flex flex-wrap gap-2 wsh-spotlight__actions">
                    <a href="<?= route_to('workspace.bookmarks.regulations') ?>" class="wsh-spotlight__cta">
                        <iconify-icon icon="solar:bookmark-bold-duotone"></iconify-icon>
                        <span>Bookmark Saya</span>
                    </a>
                    <?php if ($canManageRegulations): ?>
                        <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold d-inline-flex align-items-center" style="min-height: 44px;">
                            <i class="fas fa-cog me-1"></i>Kelola
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Panel Kontrol & Filter Terpadu -->
<?php
$advCount = ($selectedCategory > 0 ? 1 : 0) + ($selectedDocType !== '' ? 1 : 0) + ($selectedStage > 0 ? 1 : 0)
    + ($selectedCompetency > 0 ? 1 : 0) + ($selectedStatus !== '' ? 1 : 0) + ($selectedYear > 0 ? 1 : 0)
    + ($selectedOwner !== '' ? 1 : 0) + ($selectedIssuer !== '' ? 1 : 0) + ($selectedVerif !== '' ? 1 : 0)
    + (($selectedSort !== '' && $selectedSort !== 'newest') ? 1 : 0);

$wsChips = [];
if ($keyword !== '') {
    $wsChips[] = ['label' => 'Cari: "' . $keyword . '"', 'url' => $buildWsRegUrl(['q' => '', 'page' => null])];
}
if ($selectedVis !== '') {
    $wsChips[] = ['label' => 'Akses: ' . ($selectedVis === 'internal' ? 'Internal Biro PBJ' : ($selectedVis === 'restricted' ? 'Terbatas' : 'Publik')), 'url' => $buildWsRegUrl(['visibility' => '', 'page' => null])];
}
if ($includeArchive) {
    $wsChips[] = ['label' => 'Arsip Historis', 'url' => $buildWsRegUrl(['include_archive' => '', 'page' => null])];
}
if ($selectedCategory > 0) {
    $catMap = array_column($categories, 'name', 'id');
    $wsChips[] = ['label' => 'Kategori: ' . ($catMap[$selectedCategory] ?? '#' . $selectedCategory), 'url' => $buildWsRegUrl(['category_id' => '', 'page' => null])];
}
if ($selectedDocType !== '') {
    $wsChips[] = ['label' => 'Jenis: ' . ($documentTypes[$selectedDocType] ?? $selectedDocType), 'url' => $buildWsRegUrl(['document_type' => '', 'page' => null])];
}
if ($selectedStage > 0) {
    $stgMap = array_column($stages, 'name', 'id');
    $wsChips[] = ['label' => 'Siklus: ' . ($stgMap[$selectedStage] ?? '#' . $selectedStage), 'url' => $buildWsRegUrl(['stage_id' => '', 'page' => null])];
}
if ($selectedCompetency > 0) {
    $compMap = array_column($competencies, 'name', 'id');
    $wsChips[] = ['label' => 'Kompetensi: ' . ($compMap[$selectedCompetency] ?? '#' . $selectedCompetency), 'url' => $buildWsRegUrl(['competency_id' => '', 'page' => null])];
}
if ($selectedStatus !== '') {
    $wsChips[] = ['label' => 'Status: ' . ($legalLabels[$selectedStatus] ?? $selectedStatus), 'url' => $buildWsRegUrl(['status' => '', 'page' => null])];
}
if ($selectedYear > 0) {
    $wsChips[] = ['label' => 'Tahun: ' . $selectedYear, 'url' => $buildWsRegUrl(['year' => '', 'page' => null])];
}
if ($selectedOwner !== '') {
    $wsChips[] = ['label' => 'Unit: ' . ($ownerUnits[$selectedOwner] ?? $selectedOwner), 'url' => $buildWsRegUrl(['owner_unit' => '', 'page' => null])];
}
if ($selectedIssuer !== '') {
    $wsChips[] = ['label' => 'Penerbit: ' . $selectedIssuer, 'url' => $buildWsRegUrl(['issuer' => '', 'page' => null])];
}
if ($selectedVerif !== '') {
    $wsChips[] = ['label' => 'Verifikasi: ' . ($verifLabels[$selectedVerif] ?? $selectedVerif), 'url' => $buildWsRegUrl(['verification_status' => '', 'page' => null])];
}
?>
<div class="wsh-panel p-3 mb-3">
    <div class="d-flex align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
        <div class="ws-cms-tabbar__scroll flex-grow-1 min-w-0">
            <a href="<?= esc($buildWsRegUrl(['visibility' => '', 'include_archive' => '', 'page' => null]), 'attr') ?>"
               class="btn btn-sm ws-cms-tabbar__item rounded-3 <?= $selectedVis === '' && ! $includeArchive ? 'btn-primary fw-semibold' : 'btn-light text-dark border' ?>">
                Semua Aktif
            </a>
            <a href="<?= esc($buildWsRegUrl(['visibility' => 'public', 'page' => null]), 'attr') ?>"
               class="btn btn-sm ws-cms-tabbar__item rounded-3 <?= $selectedVis === 'public' ? 'btn-primary fw-semibold' : 'btn-light text-dark border' ?>">
                Publik
            </a>
            <a href="<?= esc($buildWsRegUrl(['visibility' => 'internal', 'page' => null]), 'attr') ?>"
               class="btn btn-sm ws-cms-tabbar__item rounded-3 <?= $selectedVis === 'internal' ? 'btn-primary fw-semibold' : 'btn-light text-dark border' ?>">
                Internal Biro PBJ
            </a>
            <?php if ($isPrivileged): ?>
                <a href="<?= esc($buildWsRegUrl(['visibility' => 'restricted', 'page' => null]), 'attr') ?>"
                   class="btn btn-sm ws-cms-tabbar__item rounded-3 <?= $selectedVis === 'restricted' ? 'btn-danger text-white fw-semibold' : 'btn-light text-danger border' ?>">
                    Terbatas (Admin)
                </a>
            <?php endif; ?>
            <a href="<?= esc($buildWsRegUrl(['include_archive' => $includeArchive ? '' : '1', 'page' => null]), 'attr') ?>"
               class="btn btn-sm ws-cms-tabbar__item rounded-3 <?= $includeArchive ? 'btn-secondary text-white fw-semibold' : 'btn-light text-secondary border' ?>">
                Arsip Historis
            </a>
        </div>
    </div>

    <form method="get" action="<?= route_to('workspace.regulations') ?>">
        <?php if ($selectedVis !== ''): ?><input type="hidden" name="visibility" value="<?= esc($selectedVis) ?>"><?php endif; ?>
        <?php if ($explicitArchive): ?><input type="hidden" name="include_archive" value="1"><?php endif; ?>

        <!-- Mobile Row: Search + Offcanvas Bottom Sheet Trigger -->
        <div class="row g-2 align-items-end mb-2 mb-md-0">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label small fw-bold text-navy mb-1">Kata Kunci / Nomor / Kode</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="q" class="form-control ws-ev-touch-input"
                           value="<?= esc($keyword) ?>" placeholder="Cari REG-PBJ, Perpres 46, SOP...">
                    <button type="submit" class="btn btn-primary d-md-none px-3 fw-semibold" style="min-height: 44px;">Cari</button>
                </div>
            </div>
            <div class="col-12 d-md-none d-flex align-items-center justify-content-between gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold flex-grow-1" style="min-height: 44px;"
                        data-bs-toggle="offcanvas" data-bs-target="#wsRegMobFilterDrawer" aria-controls="wsRegMobFilterDrawer">
                    <i class="fas fa-sliders-h me-1"></i>Filter &amp; Urutkan <?= $advCount > 0 ? '(' . $advCount . ')' : '' ?>
                </button>
                <?php if ($hasFilter): ?>
                    <a href="<?= route_to('workspace.regulations') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-inline-flex align-items-center" style="min-height: 44px;">Reset</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-none d-md-block mt-2" id="wsRegAdvFilters">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label small fw-bold text-navy mb-1">Kategori Regulasi (01–10)</label>
                    <select name="category_id" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Kategori (<?= count($categories) ?>)</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= $selectedCategory === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= ! empty($cat['code']) ? '[' . esc($cat['code']) . '] ' : '' ?><?= esc($cat['name']) ?> (<?= (int) ($cat['regulation_count'] ?? 0) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-2">
                    <label class="form-label small fw-bold text-navy mb-1">Jenis Dokumen</label>
                    <select name="document_type" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Jenis</option>
                        <?php foreach ($documentTypes as $dk => $dl): ?>
                            <option value="<?= esc($dk, 'attr') ?>" <?= $selectedDocType === $dk ? 'selected' : '' ?>><?= esc($dl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-2">
                    <label class="form-label small fw-bold text-navy mb-1">12 Siklus PBJ</label>
                    <select name="stage_id" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Tahapan</option>
                        <?php foreach ($stages as $stg): ?>
                            <option value="<?= (int) $stg['id'] ?>" <?= $selectedStage === (int) $stg['id'] ? 'selected' : '' ?>><?= esc($stg['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-2">
                    <label class="form-label small fw-bold text-navy mb-1">Status Hukum</label>
                    <select name="status" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Status</option>
                        <?php foreach ($legalLabels as $lk => $ll): ?>
                            <option value="<?= esc($lk, 'attr') ?>" <?= $selectedStatus === $lk ? 'selected' : '' ?>><?= esc($ll) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-6 col-lg-3">
                    <label class="form-label small fw-bold text-navy mb-1">Unit Pengelola</label>
                    <select name="owner_unit" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Unit</option>
                        <?php foreach ($ownerUnits as $ok => $ol): ?>
                            <option value="<?= esc($ok, 'attr') ?>" <?= $selectedOwner === $ok ? 'selected' : '' ?>><?= esc($ol) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <label class="form-label small fw-bold text-navy mb-1">Tahun</label>
                    <select name="year" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Tahun</option>
                        <?php foreach ($years as $yr): ?>
                            <option value="<?= (int) $yr ?>" <?= $selectedYear === (int) $yr ? 'selected' : '' ?>><?= (int) $yr ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-4 col-lg-3">
                    <label class="form-label small fw-bold text-navy mb-1">Penerbit</label>
                    <select name="issuer" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Penerbit</option>
                        <?php foreach ($issuers as $iss): ?>
                            <option value="<?= esc($iss, 'attr') ?>" <?= $selectedIssuer === $iss ? 'selected' : '' ?>><?= esc($iss) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-4 col-lg-3">
                    <label class="form-label small fw-bold text-navy mb-1">Verifikasi Sumber</label>
                    <select name="verification_status" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="">Semua Verifikasi</option>
                        <?php foreach ($verifLabels as $vk => $vl): ?>
                            <option value="<?= esc($vk, 'attr') ?>" <?= $selectedVerif === $vk ? 'selected' : '' ?>><?= esc($vl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <label class="form-label small fw-bold text-navy mb-1">Urutkan</label>
                    <select name="sort" class="form-select form-select-sm ws-ev-touch-input">
                        <option value="newest" <?= $selectedSort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                        <option value="year_desc" <?= $selectedSort === 'year_desc' ? 'selected' : '' ?>>Tahun Terbit</option>
                        <option value="views" <?= $selectedSort === 'views' ? 'selected' : '' ?>>Terbanyak Dilihat</option>
                        <option value="downloads" <?= $selectedSort === 'downloads' ? 'selected' : '' ?>>Terpopuler (Unduh)</option>
                        <option value="number" <?= $selectedSort === 'number' ? 'selected' : '' ?>>Nomor Dokumen</option>
                        <option value="title" <?= $selectedSort === 'title' ? 'selected' : '' ?>>Judul A–Z</option>
                    </select>
                </div>
                <?php if (! empty($competencies)): ?>
                    <div class="col-6 col-sm-6 col-lg-3">
                        <label class="form-label small fw-bold text-navy mb-1">Kompetensi PBJ</label>
                        <select name="competency_id" class="form-select form-select-sm ws-ev-touch-input">
                            <option value="">Semua Kompetensi</option>
                            <?php foreach ($competencies as $cp): ?>
                                <option value="<?= (int) ($cp['id'] ?? 0) ?>" <?= $selectedCompetency === (int) ($cp['id'] ?? 0) ? 'selected' : '' ?>>
                                    <?= esc(($cp['key'] ?? '') ? '[' . $cp['key'] . '] ' : '') ?><?= esc($cp['name'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-12 col-sm-8 col-lg-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter me-1"></i>Terapkan
                    </button>
                    <?php if ($hasFilter): ?>
                        <a href="<?= route_to('workspace.regulations') ?>" class="btn btn-sm btn-outline-secondary rounded-3 px-2 d-none d-md-inline-flex align-items-center justify-content-center" style="min-height: 44px; min-width: 44px;" title="Reset Filter">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>

    <?php if (! empty($wsChips)): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 pt-2 mt-2 border-top">
            <span class="small text-muted fw-semibold me-1">Filter aktif:</span>
            <?php foreach ($wsChips as $wch): ?>
                <a href="<?= esc($wch['url'], 'attr') ?>" class="badge rounded-pill bg-primary-subtle text-primary text-decoration-none py-2 px-3 d-inline-flex align-items-center" style="min-height: 36px;">
                    <?= esc($wch['label']) ?> <i class="fas fa-times ms-1"></i>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="d-flex align-items-center justify-content-between small text-muted mb-2 px-1">
    <span>Menampilkan <strong><?= count($regulations) ?></strong> dari <strong><?= number_format((int) ($totalRegulations ?? 0)) ?></strong> regulasi</span>
    <span>Halaman <?= $currentPageInt ?> dari <?= $totalPagesInt ?></span>
</div>

<!-- Grid Katalog Regulasi -->
<?php if (empty($regulations)): ?>
    <div class="wsh-panel p-5 text-center">
        <iconify-icon icon="solar:scale-bold-duotone" class="text-muted mb-3" style="font-size: 48px;"></iconify-icon>
        <h2 class="h5 fw-bold text-navy">Belum Ada Regulasi Sesuai Kriteria</h2>
        <p class="small text-muted mb-3">Coba perluas filter atau aktifkan opsi arsip historis untuk melihat peraturan yang sudah dicabut.</p>
        <a href="<?= route_to('workspace.regulations') ?>" class="btn btn-sm btn-primary rounded-3 px-3">Tampilkan Semua Regulasi</a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($regulations as $reg):
            $regId      = (int) $reg['id'];
            $leg        = strtolower((string) ($reg['legal_status'] ?? 'active'));
            $vis        = (string) ($reg['visibility'] ?? 'public');
            $ver        = (string) ($reg['verification_status'] ?? 'unverified');
            $catCoverId = (int) ($reg['category_cover_file_id'] ?? 0);
            $hasMainF   = ! empty($reg['current_file_id']);
            $hasConsF   = ! empty($reg['consolidated_file_id']);
            $hasDocFile = $hasMainF || $hasConsF;
            $verNumCard = (string) ($reg['current_version_number'] ?? '1');
            $dlCardCnt  = (int) ($reg['download_count'] ?? 0);
            $vwCardCnt  = (int) ($reg['view_count'] ?? 0);
            $isHis      = in_array($leg, ['revoked', 'dicabut', 'replaced', 'diganti', 'historical', 'superseded', 'not_applicable', 'expired', 'kedaluwarsa'], true);
            $isBm       = in_array($regId, $bookmarkedIds, true);
            $legCls     = match ($leg) {
                'active', 'berlaku'                                          => 'bg-success-subtle text-success',
                'amended', 'diubah', 'under_review', 'not_yet_effective'     => 'bg-warning-subtle text-warning-emphasis',
                'revoked', 'dicabut', 'replaced', 'diganti', 'historical', 'superseded', 'expired', 'kedaluwarsa' => 'bg-danger-subtle text-danger',
                default                                                      => 'bg-secondary-subtle text-secondary',
            };
            $visCls = match ($vis) {
                'internal'   => 'bg-primary text-white',
                'restricted' => 'bg-danger text-white',
                default      => 'bg-light text-secondary border',
            };
        ?>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="wsh-panel p-3 h-100 d-flex flex-column justify-content-between <?= $isHis ? 'border-danger-subtle bg-light-subtle' : '' ?>">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2 pb-2 border-bottom">
                            <div class="rounded-3 overflow-hidden border bg-light flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 64px; aspect-ratio: 16 / 9;">
                                <?php if ($catCoverId > 0): ?>
                                    <img src="<?= site_url('file/' . $catCoverId) ?>" alt="<?= esc($reg['category_name'] ?? 'Cover Kategori') ?>" width="64" height="36" class="w-100 h-100 object-fit-cover" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
                                    <iconify-icon icon="<?= esc($reg['category_icon_class'] ?? 'solar:scale-bold-duotone', 'attr') ?>" class="text-primary fs-5" style="display: none;"></iconify-icon>
                                <?php else: ?>
                                    <iconify-icon icon="<?= esc($reg['category_icon_class'] ?? 'solar:scale-bold-duotone', 'attr') ?>" class="text-primary fs-5"></iconify-icon>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0 flex-grow-1">
                                <div class="small fw-semibold text-primary text-truncate"><?= esc($reg['category_name'] ?? 'Regulasi PBJ') ?></div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <?php if (! empty($reg['document_code'])): ?>
                                        <span class="badge bg-dark-subtle text-dark" style="font-size: 0.65rem;"><?= esc($reg['document_code']) ?></span>
                                    <?php endif; ?>
                                    <span class="badge <?= $visCls ?>" style="font-size: 0.65rem;">
                                        <?= $vis === 'internal' ? 'Internal' : ($vis === 'restricted' ? 'Terbatas' : 'Publik') ?>
                                    </span>
                                    <span class="badge <?= $legCls ?>" style="font-size: 0.65rem;"><?= esc($legalLabels[$leg] ?? $leg) ?></span>
                                </div>
                            </div>
                        </div>

                        <h3 class="h6 fw-bold text-navy mb-1" style="overflow-wrap: anywhere;">
                            <a href="<?= route_to('workspace.regulations.detail', $reg['slug']) ?>" class="text-decoration-none text-navy">
                                <?= esc($reg['document_number']) ?> (<?= (int) $reg['document_year'] ?>)
                            </a>
                        </h3>
                        <p class="small text-dark mb-2" style="overflow-wrap: anywhere;"><?= esc(mb_strimwidth((string) $reg['title'], 0, 115, '...')) ?></p>
                        <div class="small text-muted mb-2">
                            <i class="fas fa-landmark me-1"></i><?= esc($reg['issuer_name']) ?>
                            <?php if (! empty($reg['document_type']) && isset($documentTypes[$reg['document_type']])): ?>
                                &middot; <?= esc($documentTypes[$reg['document_type']]) ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                        <div class="text-muted">
                            <i class="fas <?= $ver === 'verified' ? 'fa-shield-alt text-success' : 'fa-clock text-secondary' ?> me-1"></i>
                            <?= esc($verifLabels[$ver] ?? $ver) ?> &middot; v<?= esc($verNumCard) ?> &middot; <?= number_format($vwCardCnt) ?> lihat &middot; <?= number_format($dlCardCnt) ?> unduh
                            <?php if ($hasConsF): ?>
                                &middot; <span class="text-info fw-semibold">Konsolidasi</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center gap-1 ws-reg-mob-actions">
                            <?php if ($hasDocFile): ?>
                                <?php
                                    $isCardPdf = strtolower((string) ($reg['file_ext'] ?? '')) === 'pdf'
                                        || strtolower((string) ($reg['file_mime'] ?? '')) === 'application/pdf'
                                        || ($hasConsF && (strtolower((string) ($reg['consolidated_file_ext'] ?? '')) === 'pdf' || strtolower((string) ($reg['consolidated_file_mime'] ?? '')) === 'application/pdf'));
                                ?>
                                <?php if ($isCardPdf): ?>
                                    <a href="<?= route_to('workspace.regulations.detail', $reg['slug']) . '?mode=interaktif' ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Buka Mode Buku Interaktif">
                                        <i class="fas fa-book-reader"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= route_to('workspace.regulations.preview', $regId) . (! $hasMainF && $hasConsF ? '?file=consolidated' : '') ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3" title="Pratinjau Dokumen">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                            <form method="post" action="<?= route_to('public.bookmark.toggle') ?>" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="type" value="regulation">
                                <input type="hidden" name="id" value="<?= $regId ?>">
                                <button type="submit" class="btn btn-sm <?= $isBm ? 'btn-warning text-dark' : 'btn-outline-secondary' ?> rounded-3" title="<?= $isBm ? 'Hapus dari Bookmark' : 'Simpan ke Bookmark' ?>">
                                    <i class="<?= $isBm ? 'fas fa-bookmark' : 'far fa-bookmark' ?>"></i>
                                </button>
                            </form>
                            <a href="<?= route_to('workspace.regulations.detail', $reg['slug']) ?>" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold">
                                Buka <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPagesInt > 1): ?>
        <nav class="mt-4 d-flex justify-content-center" aria-label="Navigasi Halaman Regulasi">
            <ul class="pagination pagination-sm mb-0 flex-wrap justify-content-center gap-1">
                <li class="page-item <?= $currentPageInt <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link ws-page-btn" href="<?= esc($buildWsRegUrl(['page' => max(1, $currentPageInt - 1)]), 'attr') ?>">&laquo;</a>
                </li>
                <?php for ($p = 1; $p <= $totalPagesInt; $p++): ?>
                    <?php if ($p === 1 || $p === $totalPagesInt || ($p >= $currentPageInt - 1 && $p <= $currentPageInt + 1)): ?>
                        <li class="page-item <?= $p === $currentPageInt ? 'active' : '' ?>">
                            <a class="page-link ws-page-btn" href="<?= esc($buildWsRegUrl(['page' => $p]), 'attr') ?>"><?= $p ?></a>
                        </li>
                    <?php elseif (($p === 2 && $currentPageInt > 3) || ($p === $totalPagesInt - 1 && $currentPageInt < $totalPagesInt - 2)): ?>
                        <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                    <?php endif; ?>
                <?php endfor; ?>
                <li class="page-item <?= $currentPageInt >= $totalPagesInt ? 'disabled' : '' ?>">
                    <a class="page-link ws-page-btn" href="<?= esc($buildWsRegUrl(['page' => min($totalPagesInt, $currentPageInt + 1)]), 'attr') ?>">&raquo;</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<!-- Mobile Filter Bottom Sheet Drawer (< 768px) -->
<div class="offcanvas offcanvas-bottom rounded-top-4 d-md-none" tabindex="-1" id="wsRegMobFilterDrawer" aria-labelledby="wsRegMobFilterLabel" style="height: auto; max-height: 85vh;">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold text-navy" id="wsRegMobFilterLabel">
            <i class="fas fa-sliders-h text-primary me-2"></i>Filter &amp; Urutkan Regulasi
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body pb-4">
        <form method="get" action="<?= route_to('workspace.regulations') ?>" class="row g-3">
            <?php if ($keyword !== ''): ?><input type="hidden" name="q" value="<?= esc($keyword) ?>"><?php endif; ?>
            <?php if ($selectedVis !== ''): ?><input type="hidden" name="visibility" value="<?= esc($selectedVis) ?>"><?php endif; ?>
            <?php if ($explicitArchive): ?><input type="hidden" name="include_archive" value="1"><?php endif; ?>
            <div class="col-12">
                <label class="form-label small fw-bold mb-1">Kategori Regulasi (01–10)</label>
                <select name="category_id" class="form-select ws-ev-touch-input">
                    <option value="">Semua Kategori (<?= count($categories) ?>)</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $selectedCategory === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= ! empty($cat['code']) ? '[' . esc($cat['code']) . '] ' : '' ?><?= esc($cat['name']) ?> (<?= (int) ($cat['regulation_count'] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small fw-bold mb-1">Jenis Dokumen</label>
                <select name="document_type" class="form-select ws-ev-touch-input">
                    <option value="">Semua Jenis</option>
                    <?php foreach ($documentTypes as $dk => $dl): ?>
                        <option value="<?= esc($dk, 'attr') ?>" <?= $selectedDocType === $dk ? 'selected' : '' ?>><?= esc($dl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small fw-bold mb-1">Status Hukum</label>
                <select name="status" class="form-select ws-ev-touch-input">
                    <option value="">Semua Status</option>
                    <?php foreach ($legalLabels as $lk => $ll): ?>
                        <option value="<?= esc($lk, 'attr') ?>" <?= $selectedStatus === $lk ? 'selected' : '' ?>><?= esc($ll) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-bold mb-1">12 Siklus PBJ</label>
                <select name="stage_id" class="form-select ws-ev-touch-input">
                    <option value="">Semua Tahapan</option>
                    <?php foreach ($stages as $stg): ?>
                        <option value="<?= (int) $stg['id'] ?>" <?= $selectedStage === (int) $stg['id'] ? 'selected' : '' ?>><?= esc($stg['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (! empty($competencies)): ?>
                <div class="col-12">
                    <label class="form-label small fw-bold mb-1">Kompetensi PBJ</label>
                    <select name="competency_id" class="form-select ws-ev-touch-input">
                        <option value="">Semua Kompetensi</option>
                        <?php foreach ($competencies as $cp): ?>
                            <option value="<?= (int) ($cp['id'] ?? 0) ?>" <?= $selectedCompetency === (int) ($cp['id'] ?? 0) ? 'selected' : '' ?>>
                                <?= esc(($cp['key'] ?? '') ? '[' . $cp['key'] . '] ' : '') ?><?= esc($cp['name'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="col-6">
                <label class="form-label small fw-bold mb-1">Unit Pengelola</label>
                <select name="owner_unit" class="form-select ws-ev-touch-input">
                    <option value="">Semua Unit</option>
                    <?php foreach ($ownerUnits as $ok => $ol): ?>
                        <option value="<?= esc($ok, 'attr') ?>" <?= $selectedOwner === $ok ? 'selected' : '' ?>><?= esc($ol) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small fw-bold mb-1">Tahun</label>
                <select name="year" class="form-select ws-ev-touch-input">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($years as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= $selectedYear === (int) $yr ? 'selected' : '' ?>><?= (int) $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small fw-bold mb-1">Penerbit</label>
                <select name="issuer" class="form-select ws-ev-touch-input">
                    <option value="">Semua Penerbit</option>
                    <?php foreach ($issuers as $iss): ?>
                        <option value="<?= esc($iss, 'attr') ?>" <?= $selectedIssuer === $iss ? 'selected' : '' ?>><?= esc($iss) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small fw-bold mb-1">Verifikasi Sumber</label>
                <select name="verification_status" class="form-select ws-ev-touch-input">
                    <option value="">Semua Verifikasi</option>
                    <?php foreach ($verifLabels as $vk => $vl): ?>
                        <option value="<?= esc($vk, 'attr') ?>" <?= $selectedVerif === $vk ? 'selected' : '' ?>><?= esc($vl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-bold mb-1">Urutkan</label>
                <select name="sort" class="form-select ws-ev-touch-input">
                    <option value="newest" <?= $selectedSort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                    <option value="year_desc" <?= $selectedSort === 'year_desc' ? 'selected' : '' ?>>Tahun Terbit</option>
                    <option value="views" <?= $selectedSort === 'views' ? 'selected' : '' ?>>Terbanyak Dilihat</option>
                    <option value="downloads" <?= $selectedSort === 'downloads' ? 'selected' : '' ?>>Terpopuler (Unduh)</option>
                    <option value="number" <?= $selectedSort === 'number' ? 'selected' : '' ?>>Nomor Dokumen</option>
                    <option value="title" <?= $selectedSort === 'title' ? 'selected' : '' ?>>Judul A–Z</option>
                </select>
            </div>
            <div class="col-12 d-flex gap-2 pt-1">
                <a href="<?= route_to('workspace.regulations') ?>" class="btn btn-light border rounded-3 px-3 d-inline-flex align-items-center" style="min-height: 44px;">Reset</a>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold flex-grow-1" style="min-height: 44px;">Terapkan Filter</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
