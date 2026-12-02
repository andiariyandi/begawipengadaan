<?= $this->extend('dashboard/layouts/dashboard') ?>

<?= $this->section('content') ?>

<?php
$filters         = $filters ?? ['tahun' => 0, 'triwulan' => 0, 'peran' => '', 'rating' => 0, 'q' => ''];
$canManageSurvey = (bool) ($canManageSurvey ?? false);
$canExportSurvey = (bool) ($canExportSurvey ?? false);
$panrbElements   = $panrbElements ?? [];
$aspects         = $aspects ?? [];
$responses       = $responses ?? [];
$rolesCount      = $rolesCount ?? [];
$availableYears  = $availableYears ?? [(int) date('Y')];
$availableRoles  = $availableRoles ?? [];

$exportQuery = array_filter([
    'tahun'    => !empty($filters['tahun']) ? (int) $filters['tahun'] : null,
    'triwulan' => !empty($filters['triwulan']) ? (int) $filters['triwulan'] : null,
    'peran'    => ($filters['peran'] ?? '') !== '' ? $filters['peran'] : null,
    'rating'   => !empty($filters['rating']) ? (int) $filters['rating'] : null,
    'q'        => ($filters['q'] ?? '') !== '' ? $filters['q'] : null,
], static fn ($v) => $v !== null && $v !== '');
$exportUrl = site_url('dashboard/survei-kepuasan/export') . (!empty($exportQuery) ? '?' . http_build_query($exportQuery) : '');
$portalQuery = array_filter([
    'tahun'    => !empty($filters['tahun']) ? (int) $filters['tahun'] : null,
    'triwulan' => !empty($filters['triwulan']) ? (int) $filters['triwulan'] : null,
]);
$portalUrl = site_url('statistik/survei-kepuasan') . (!empty($portalQuery) ? '?' . http_build_query($portalQuery) : '');
?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success bg-success-50 text-success-600 border-success-200 px-24 py-12 mb-20 radius-8 d-flex align-items-center justify-content-between" role="alert">
        <div class="d-flex align-items-center gap-2">
            <iconify-icon icon="solar:check-circle-bold" class="text-xl flex-shrink-0"></iconify-icon>
            <span><?= esc((string) session()->getFlashdata('success')) ?></span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger bg-danger-50 text-danger-600 border-danger-200 px-24 py-12 mb-20 radius-8 d-flex align-items-center justify-content-between" role="alert">
        <div class="d-flex align-items-center gap-2">
            <iconify-icon icon="solar:danger-circle-bold" class="text-xl flex-shrink-0"></iconify-icon>
            <span><?= esc((string) session()->getFlashdata('error')) ?></span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<!-- Header & Action Toolbar -->
<div class="card radius-12 border-0 shadow-sm mb-24 bg-base">
    <div class="card-body p-24">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-20">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-primary-50 text-primary-600 border border-primary-200 px-12 py-6 radius-pill fw-semibold">
                        Standar PermenPAN-RB No. 14 Tahun 2017
                    </span>
                    <span class="badge bg-neutral-100 text-secondary-light border border-neutral-200 px-12 py-6 radius-pill">
                        Bobot Aktif: <?= number_format((float) ($activeWeightTotal ?? 100), 1) ?>%
                    </span>
                </div>
                <h5 class="mb-1 fw-bold text-primary-light">Monitoring &amp; Analisis Survei Kepuasan Masyarakat (IKM)</h5>
                <p class="text-secondary-light mb-0 text-sm">
                    Rekapitulasi nilai unsur pelayanan publik, pengaturan aspek penilaian, dan manajemen tanggapan responden secara real-time.
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= esc($portalUrl, 'attr') ?>" target="_blank" rel="noopener" class="btn btn-outline-primary radius-8 px-16 py-10 d-inline-flex align-items-center gap-2 text-sm fw-semibold">
                    <iconify-icon icon="solar:chart-square-outline" class="text-lg"></iconify-icon>
                    Portal Publik IKM
                </a>
                <?php if ($canExportSurvey): ?>
                    <a href="<?= esc($exportUrl, 'attr') ?>" class="btn btn-success radius-8 px-16 py-10 d-inline-flex align-items-center gap-2 text-sm fw-semibold">
                        <iconify-icon icon="solar:download-minimalistic-bold" class="text-lg"></iconify-icon>
                        Unduh CSV Responden
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filter Form -->
        <form method="get" action="<?= site_url('dashboard/survei-kepuasan') ?>" class="row g-3 align-items-end pt-16 border-top border-neutral-200">
            <div class="col-6 col-md-2">
                <label class="form-label text-xs fw-semibold text-secondary-light mb-1">Tahun</label>
                <select name="tahun" class="form-select form-select-sm radius-8">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($availableYears as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= (int) ($filters['tahun'] ?? 0) === (int) $yr ? 'selected' : '' ?>>
                            <?= (int) $yr ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label text-xs fw-semibold text-secondary-light mb-1">Triwulan</label>
                <select name="triwulan" class="form-select form-select-sm radius-8">
                    <option value="">Semua Triwulan</option>
                    <?php for ($q = 1; $q <= 4; $q++): ?>
                        <option value="<?= $q ?>" <?= (int) ($filters['triwulan'] ?? 0) === $q ? 'selected' : '' ?>>
                            Triwulan <?= $q ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label text-xs fw-semibold text-secondary-light mb-1">Peran Responden</label>
                <select name="peran" class="form-select form-select-sm radius-8">
                    <option value="">Semua Peran</option>
                    <?php foreach ($availableRoles as $rName): ?>
                        <option value="<?= esc((string) $rName, 'attr') ?>" <?= ($filters['peran'] ?? '') === $rName ? 'selected' : '' ?>>
                            <?= esc((string) $rName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label text-xs fw-semibold text-secondary-light mb-1">Rating Umum</label>
                <select name="rating" class="form-select form-select-sm radius-8">
                    <option value="">Semua Rating</option>
                    <?php for ($st = 5; $st >= 1; $st--): ?>
                        <option value="<?= $st ?>" <?= (int) ($filters['rating'] ?? 0) === $st ? 'selected' : '' ?>>
                            <?= $st ?> Bintang
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label text-xs fw-semibold text-secondary-light mb-1">Pencarian</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="q" value="<?= esc((string) ($filters['q'] ?? ''), 'attr') ?>" class="form-control radius-8" placeholder="Tiket, nama, instansi, masukan...">
                    <button type="submit" class="btn btn-primary px-14" title="Terapkan Filter">
                        <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                    </button>
                    <?php if (!empty($exportQuery)): ?>
                        <a href="<?= site_url('dashboard/survei-kepuasan') ?>" class="btn btn-outline-secondary px-12" title="Reset Filter">
                            <iconify-icon icon="solar:restart-linear"></iconify-icon>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-24">
    <div class="col-12 col-xl-4">
        <div class="card h-100 radius-12 border-0 shadow-sm bg-base">
            <div class="card-body p-24 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <span class="text-xs fw-bold text-uppercase text-secondary-light tracking-wider">NILAI IKM KONVERSI</span>
                        <div class="d-flex align-items-baseline gap-2 mt-2">
                            <h2 class="mb-0 fw-bold text-primary-light"><?= number_format((float) ($ikmScore ?? 0), 2) ?></h2>
                            <span class="text-sm text-secondary-light">/ 100.00</span>
                        </div>
                    </div>
                    <span class="badge <?= esc((string) ($mutuBadgeClass ?? 'bg-neutral-100 text-secondary-light'), 'attr') ?> px-12 py-8 radius-8 fw-bold">
                        Mutu <?= esc((string) ($mutuKategori ?? '-')) ?> (<?= esc((string) ($kinerjaPelayanan ?? 'Belum Ada Data')) ?>)
                    </span>
                </div>
                <div class="d-flex align-items-center justify-content-between mt-20 pt-16 border-top border-neutral-200 text-sm">
                    <div>
                        <span class="text-secondary-light">NRR Tertimbang (Skala 4):</span>
                        <strong class="text-primary-light ms-1"><?= number_format((float) ($ikmScale4 ?? 0), 3) ?></strong>
                    </div>
                    <div>
                        <span class="text-secondary-light">Responden:</span>
                        <strong class="text-primary-light ms-1"><?= number_format((int) ($totalResponses ?? 0)) ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-8">
        <div class="row g-3 h-100">
            <?php
            $cardColors = [
                'u1' => ['bg' => 'bg-primary-50', 'text' => 'text-primary-600'],
                'u2' => ['bg' => 'bg-info-50', 'text' => 'text-info-600'],
                'u3' => ['bg' => 'bg-success-50', 'text' => 'text-success-600'],
                'u4' => ['bg' => 'bg-warning-50', 'text' => 'text-warning-600'],
            ];
            ?>
            <?php foreach (['u1', 'u2', 'u3', 'u4'] as $uKey): ?>
                <?php
                $el = $panrbElements[$uKey] ?? null;
                $cStyle = $cardColors[$uKey] ?? ['bg' => 'bg-neutral-100', 'text' => 'text-primary-600'];
                $uCode = strtoupper($el['code'] ?? $uKey);
                $uName = $el['short_label'] ?? ($el['name'] ?? $uCode);
                $uScore5 = (float) ($el['nrr'] ?? 0);
                $uActive = (bool) ($el['is_active'] ?? true);
                ?>
                <div class="col-6 col-md-3">
                    <div class="card h-100 radius-12 border-0 shadow-sm bg-base">
                        <div class="card-body p-20 d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between mb-12">
                                <span class="badge <?= $cStyle['bg'] ?> <?= $cStyle['text'] ?> px-10 py-4 radius-6 fw-bold"><?= esc($uCode) ?></span>
                                <?php if (!$uActive): ?>
                                    <span class="badge bg-neutral-100 text-secondary-light text-xs">Nonaktif</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h4 class="mb-1 fw-bold text-primary-light"><?= number_format($uScore5, 2) ?> <span class="text-xs fw-normal text-secondary-light">/ 5.0</span></h4>
                                <p class="text-xs text-secondary-light mb-0 fw-medium"><?= esc((string) $uName) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Row 2: PermenPAN-RB Table & Respondent Distribution -->
<div class="row g-3 mb-24">
    <div class="col-12 col-xl-8">
        <div class="card h-100 radius-12 border-0 shadow-sm bg-base">
            <div class="card-header border-bottom border-neutral-200 bg-base py-16 px-24 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h6 class="mb-0 fw-bold text-primary-light">Tabel Rekapitulasi Unsur Pelayanan (PermenPAN-RB No. 14 Tahun 2017)</h6>
                    <span class="text-xs text-secondary-light">Konversi NRR Skala 5 menjadi Skala 4 dan pembobotan otomatis sesuai aspek aktif</span>
                </div>
            </div>
            <div class="card-body p-24">
                <div class="table-responsive">
                    <table class="table bordered-table mb-0">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Unsur Pelayanan</th>
                                <th class="text-center">Bobot Aktif</th>
                                <th class="text-center">NRR (1-5)</th>
                                <th class="text-center">NRR (1-4)</th>
                                <th class="text-center">NRR Tertimbang</th>
                                <th class="text-center">Mutu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($panrbElements as $el): ?>
                                <?php $isElActive = (bool) ($el['is_active'] ?? true); ?>
                                <tr class="<?= $isElActive ? '' : 'opacity-50' ?>">
                                    <td><span class="badge bg-primary-50 text-primary-600 fw-bold"><?= esc((string) ($el['code'] ?? '-')) ?></span></td>
                                    <td>
                                        <div class="fw-semibold text-primary-light"><?= esc((string) ($el['name'] ?? '-')) ?></div>
                                        <?php if (!$isElActive): ?>
                                            <span class="badge bg-neutral-100 text-secondary-light text-xs mt-1">Nonaktif (Bobot 0%)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-secondary-light"><?= number_format((float) ($el['weight_pct'] ?? 0), 1) ?>%</td>
                                    <td class="text-center fw-semibold text-primary-light"><?= number_format((float) ($el['nrr'] ?? 0), 2) ?></td>
                                    <td class="text-center text-secondary-light"><?= number_format((float) ($el['nrr_4'] ?? 0), 2) ?></td>
                                    <td class="text-center fw-bold text-primary-light"><?= number_format((float) ($el['nrr_tertimbang'] ?? 0), 3) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-neutral-100 text-primary-light border border-neutral-200 px-10 py-4">
                                            <?= esc((string) ($el['performance'] ?? '-')) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-neutral-50">
                                <th colspan="2" class="text-primary-light">Total Nilai IKM Terkonversi</th>
                                <th class="text-center text-primary-light"><?= number_format((float) ($activeWeightTotal ?? 0), 1) ?>%</th>
                                <th class="text-center text-secondary-light"><?= number_format((float) ($avgTotal ?? 0), 2) ?></th>
                                <th class="text-center text-secondary-light">-</th>
                                <th class="text-center fw-bold text-primary-600"><?= number_format((float) ($ikmScale4 ?? 0), 3) ?></th>
                                <th class="text-center fw-bold text-success-600"><?= number_format((float) ($ikmScore ?? 0), 2) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Role Distribution Card -->
    <div class="col-12 col-xl-4">
        <div class="card h-100 radius-12 border-0 shadow-sm bg-base">
            <div class="card-header border-bottom border-neutral-200 bg-base py-16 px-24">
                <h6 class="mb-0 fw-bold text-primary-light">Sebaran Peran Responden</h6>
                <span class="text-xs text-secondary-light">Berdasarkan filter periode aktif</span>
            </div>
            <div class="card-body p-24">
                <?php if (empty($rolesCount)): ?>
                    <div class="text-center py-32 text-secondary-light text-sm">
                        Belum ada data sebaran peran pada periode ini.
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($rolesCount as $roleItem): ?>
                            <?php
                            $rLabel = (string) ($roleItem['name'] ?? $roleItem['label'] ?? 'Umum / Publik');
                            $rCount = (int) ($roleItem['count'] ?? 0);
                            $rPct   = (float) ($roleItem['pct'] ?? 0);
                            ?>
                            <div>
                                <div class="d-flex align-items-center justify-content-between text-sm mb-1">
                                    <span class="fw-medium text-primary-light"><?= esc($rLabel) ?></span>
                                    <span class="text-secondary-light fw-semibold"><?= number_format($rCount) ?> (<?= number_format($rPct, 1) ?>%)</span>
                                </div>
                                <div class="progress bg-neutral-100" style="height: 8px;">
                                    <div class="progress-bar bg-primary-600" role="progressbar" style="width: <?= min(100, max(0, $rPct)) ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Survey Aspects Management -->
<div class="card radius-12 border-0 shadow-sm mb-24 bg-base">
    <div class="card-header border-bottom border-neutral-200 bg-base py-16 px-24 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h6 class="mb-0 fw-bold text-primary-light">Konfigurasi Aspek Penilaian Survei</h6>
            <span class="text-xs text-secondary-light">Perubahan judul, deskripsi, bobot, dan status aktif langsung disinkronkan ke modal survei &amp; portal statistik publik.</span>
        </div>
    </div>
    <div class="card-body p-24">
        <div class="table-responsive">
            <table class="table bordered-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 70px;">Urutan</th>
                        <th>Kunci Aspek</th>
                        <th>Judul &amp; Pertanyaan Publik</th>
                        <th class="text-center">Bobot</th>
                        <th class="text-center">Status</th>
                        <?php if ($canManageSurvey): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($aspects)): ?>
                        <tr>
                            <td colspan="<?= $canManageSurvey ? 6 : 5 ?>" class="text-center py-24 text-secondary-light">
                                Data aspek penilaian belum tersedia.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($aspects as $asp): ?>
                            <?php $aspActive = (int) ($asp['is_active'] ?? 1) === 1; ?>
                            <tr>
                                <td class="text-center fw-semibold text-primary-light"><?= (int) ($asp['sort_order'] ?? 0) ?></td>
                                <td><code class="text-xs"><?= esc((string) ($asp['aspect_key'] ?? '')) ?></code></td>
                                <td>
                                    <div class="fw-semibold text-primary-light"><?= esc((string) ($asp['title'] ?? '-')) ?></div>
                                    <div class="text-xs text-secondary-light mt-1"><?= esc((string) ($asp['description'] ?? '-')) ?></div>
                                </td>
                                <td class="text-center fw-semibold text-primary-light"><?= number_format((float) ($asp['weight'] ?? 0), 1) ?>%</td>
                                <td class="text-center">
                                    <?php if ($aspActive): ?>
                                        <span class="badge bg-success-50 text-success-600 border border-success-200 px-10 py-4">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-neutral-100 text-secondary-light border border-neutral-200 px-10 py-4">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($canManageSurvey): ?>
                                    <td class="text-end">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary radius-8 px-12 py-6 btn-edit-aspect"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditAspect"
                                            data-action="<?= esc(site_url('dashboard/survei-kepuasan/update-aspect/' . (int) $asp['id']), 'attr') ?>"
                                            data-title="<?= esc((string) ($asp['title'] ?? ''), 'attr') ?>"
                                            data-description="<?= esc((string) ($asp['description'] ?? ''), 'attr') ?>"
                                            data-weight="<?= esc(number_format((float) ($asp['weight'] ?? 25), 2, '.', ''), 'attr') ?>"
                                            data-sort="<?= (int) ($asp['sort_order'] ?? 0) ?>"
                                            data-active="<?= $aspActive ? '1' : '0' ?>">
                                            <iconify-icon icon="solar:pen-bold" class="me-1"></iconify-icon> Ubah
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Row 4: Responses Table & Bulk Management -->
<div class="card radius-12 border-0 shadow-sm bg-base">
    <div class="card-header border-bottom border-neutral-200 bg-base py-16 px-24 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h6 class="mb-0 fw-bold text-primary-light">Daftar Tanggapan Responden</h6>
            <span class="text-xs text-secondary-light">
                Menampilkan <?= number_format(count($responses)) ?> baris pada halaman ini dari <?= number_format((int) ($filteredTotal ?? 0)) ?> tanggapan sesuai filter.
            </span>
        </div>
    </div>
    <div class="card-body p-24">
        <?php if ($canManageSurvey): ?>
            <!-- Bulk Delete Sticky Action Bar -->
            <div id="surveyBulkToolbar" class="d-none alert alert-warning bg-warning-50 border border-warning-200 radius-8 px-20 py-12 mb-16 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2 text-warning-700 fw-semibold">
                    <iconify-icon icon="solar:checklist-minimalistic-bold" class="text-xl"></iconify-icon>
                    <span><strong id="surveySelectedCount">0</strong> tanggapan responden dipilih</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="btnCancelBulkSurvey" class="btn btn-sm btn-outline-secondary radius-8 px-12 py-6">
                        Batal Pilih
                    </button>
                    <button type="button" class="btn btn-sm btn-danger radius-8 px-14 py-6 d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalBulkDeleteSurvey">
                        <iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>
                        Hapus Massal Terpilih
                    </button>
                </div>
            </div>

            <form id="bulkDeleteSurveyForm" method="post" action="<?= site_url('dashboard/survei-kepuasan/hapus-massal') ?>" class="d-none">
                <?= csrf_field() ?>
                <div id="bulkDeleteSurveyInputs"></div>
            </form>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table bordered-table mb-0" data-server-side="true">
                <thead>
                    <tr>
                        <?php if ($canManageSurvey): ?>
                            <th style="width: 44px;" class="text-center">
                                <input class="form-check-input" type="checkbox" id="checkAllSurvey" aria-label="Pilih semua responden di halaman ini">
                            </th>
                        <?php endif; ?>
                        <th>Tiket &amp; Waktu</th>
                        <th>Responden</th>
                        <th class="text-center">Rating</th>
                        <th>Rekomendasi &amp; Masukan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($responses)): ?>
                        <tr>
                            <td colspan="<?= $canManageSurvey ? 6 : 5 ?>" class="text-center py-32 text-secondary-light">
                                Tidak ada data tanggapan survei yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($responses as $resp): ?>
                            <?php
                            $respId      = (int) ($resp['id'] ?? 0);
                            $isAnon      = (int) ($resp['is_anonymous'] ?? 0) === 1;
                            $respName    = $isAnon ? 'Anonim' : (trim((string) ($resp['respondent_name'] ?? '')) ?: 'Responden Teridentifikasi');
                            $respInst    = trim((string) ($resp['respondent_institution'] ?? ''));
                            $respRole    = trim((string) ($resp['respondent_role'] ?? 'Umum / Publik'));
                            $feedbackRaw = (string) ($resp['feedback'] ?? '');
                            $feedbackLen = mb_strlen($feedbackRaw, 'UTF-8');
                            $feedbackPreview = $feedbackRaw !== ''
                                ? mb_strimwidth($feedbackRaw, 0, 120, '...', 'UTF-8')
                                : 'Tidak ada catatan tambahan.';
                            $rOverall = (int) ($resp['rating_overall'] ?? 0);
                            $rU1      = (int) ($resp['service_regulation_rating'] ?? 0);
                            $rU2      = (int) ($resp['service_access_rating'] ?? 0);
                            $rU3      = (int) ($resp['service_helpdesk_rating'] ?? 0);
                            $rU4      = (int) ($resp['service_learning_rating'] ?? 0);
                            $createdAtStr = !empty($resp['created_at']) ? date('d M Y H:i', strtotime((string) $resp['created_at'])) : '-';
                            ?>
                            <tr>
                                <?php if ($canManageSurvey): ?>
                                    <td class="text-center">
                                        <input class="form-check-input survey-row-check" type="checkbox" value="<?= $respId ?>" aria-label="Pilih tanggapan <?= esc((string) ($resp['ticket_number'] ?? $respId), 'attr') ?>">
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <div class="fw-semibold text-primary-light"><?= esc((string) ($resp['ticket_number'] ?? ('#' . $respId))) ?></div>
                                    <div class="text-xs text-secondary-light mt-1"><?= esc($createdAtStr) ?></div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <span class="fw-semibold text-primary-light"><?= esc($respName) ?></span>
                                        <?php if ($isAnon): ?>
                                            <span class="badge bg-neutral-100 text-secondary-light border border-neutral-200 text-xs">Anonim</span>
                                        <?php else: ?>
                                            <span class="badge bg-info-50 text-info-600 border border-info-200 text-xs">Teridentifikasi</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($respInst !== '' && !$isAnon): ?>
                                        <div class="text-xs text-secondary-light mt-1"><?= esc($respInst) ?></div>
                                    <?php endif; ?>
                                    <div class="text-xs text-primary-600 fw-medium mt-1"><?= esc($respRole) ?></div>
                                </td>
                                <td class="text-center">
                                    <div class="fw-bold text-warning-600">
                                        ★ <?= $rOverall ?> <span class="text-xs text-secondary-light fw-normal">/ 5</span>
                                    </div>
                                    <div class="text-xs text-secondary-light mt-1">
                                        U1:<?= $rU1 ?> · U2:<?= $rU2 ?> · U3:<?= $rU3 ?> · U4:<?= $rU4 ?>
                                    </div>
                                </td>
                                <td style="max-width: 340px;">
                                    <span class="badge bg-primary-50 text-primary-600 text-xs mb-1">
                                        <?= esc((string) ($resp['recommendation'] ?? '-')) ?>
                                    </span>
                                    <p class="text-xs text-secondary-light mb-0" style="word-break: break-word;">
                                        <?= esc($feedbackPreview) ?>
                                        <?php if ($feedbackLen > 120): ?>
                                            <span class="text-primary-600 fw-semibold">(<?= number_format($feedbackLen) ?> karakter)</span>
                                        <?php endif; ?>
                                    </p>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary radius-8 px-10 py-6 btn-detail-survey"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDetailResp"
                                            data-ticket="<?= esc((string) ($resp['ticket_number'] ?? ('#' . $respId)), 'attr') ?>"
                                            data-date="<?= esc($createdAtStr, 'attr') ?>"
                                            data-name="<?= esc($respName, 'attr') ?>"
                                            data-anon="<?= $isAnon ? 'Anonim' : 'Teridentifikasi' ?>"
                                            data-institution="<?= esc($isAnon ? '-' : ($respInst !== '' ? $respInst : '-'), 'attr') ?>"
                                            data-role="<?= esc($respRole, 'attr') ?>"
                                            data-overall="<?= $rOverall ?>"
                                            data-u1="<?= $rU1 ?>"
                                            data-u2="<?= $rU2 ?>"
                                            data-u3="<?= $rU3 ?>"
                                            data-u4="<?= $rU4 ?>"
                                            data-recommendation="<?= esc((string) ($resp['recommendation'] ?? '-'), 'attr') ?>"
                                            data-feedback="<?= esc($feedbackRaw !== '' ? $feedbackRaw : 'Tidak ada masukan tertulis.', 'attr') ?>">
                                            <iconify-icon icon="solar:eye-bold"></iconify-icon> Detail
                                        </button>
                                        <?php if ($canManageSurvey): ?>
                                            <button type="button"
                                                class="btn btn-sm btn-outline-danger radius-8 px-10 py-6 btn-delete-survey"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalDeleteSurvey"
                                                data-action="<?= esc(site_url('dashboard/survei-kepuasan/hapus/' . $respId), 'attr') ?>"
                                                data-ticket="<?= esc((string) ($resp['ticket_number'] ?? ('#' . $respId)), 'attr') ?>">
                                                <iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (isset($pager) && $pager): ?>
            <div class="mt-20 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="text-xs text-secondary-light">
                    Total <?= number_format((int) ($filteredTotal ?? 0)) ?> tanggapan
                </span>
                <?= $pager->links('survey_responses', 'default_full') ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Reusable External Modals (Never Inside <table>) -->

<!-- 1. Modal Detail Tanggapan -->
<div class="modal fade" id="modalDetailResp" tabindex="-1" aria-labelledby="modalDetailRespLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content radius-12 bg-base border border-neutral-200">
            <div class="modal-header border-bottom border-neutral-200 px-24 py-16">
                <div>
                    <h6 class="modal-title fw-bold text-primary-light mb-0" id="modalDetailRespLabel">Detail Tanggapan Survei</h6>
                    <span class="text-xs text-secondary-light" id="detailTicketDate">-</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-24">
                <div class="row g-3 mb-20">
                    <div class="col-md-6">
                        <div class="p-16 radius-8 bg-neutral-50 border border-neutral-200 h-100">
                            <div class="text-xs text-secondary-light mb-1">Responden (<span id="detailAnon">-</span>)</div>
                            <div class="fw-bold text-primary-light" id="detailName">-</div>
                            <div class="text-xs text-secondary-light mt-1" id="detailInstitution">-</div>
                            <div class="text-xs text-primary-600 fw-semibold mt-1" id="detailRole">-</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-16 radius-8 bg-neutral-50 border border-neutral-200 h-100">
                            <div class="text-xs text-secondary-light mb-1">Penilaian &amp; Rekomendasi</div>
                            <div class="fw-bold text-warning-600 fs-6" id="detailOverall">-</div>
                            <div class="text-xs text-secondary-light mt-1" id="detailAspects">-</div>
                            <div class="mt-2">
                                <span class="badge bg-primary-50 text-primary-600 text-xs" id="detailRecommendation">-</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="form-label text-xs fw-bold text-secondary-light text-uppercase">Masukan / Aspirasi Lengkap</label>
                    <div id="detailFeedback" class="p-16 radius-8 bg-neutral-50 border border-neutral-200 text-primary-light text-sm" style="white-space: pre-wrap; word-break: break-word; max-height: 360px; overflow-y: auto;">-</div>
                </div>
            </div>
            <div class="modal-footer border-top border-neutral-200 px-24 py-12">
                <button type="button" class="btn btn-outline-secondary radius-8 px-16 py-8" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php if ($canManageSurvey): ?>
<!-- 2. Modal Edit Aspek -->
<div class="modal fade" id="modalEditAspect" tabindex="-1" aria-labelledby="modalEditAspectLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditAspect" method="post" action="#" class="modal-content radius-12 bg-base border border-neutral-200">
            <?= csrf_field() ?>
            <div class="modal-header border-bottom border-neutral-200 px-24 py-16">
                <h6 class="modal-title fw-bold text-primary-light mb-0" id="modalEditAspectLabel">Ubah Aspek Penilaian</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-24">
                <div class="mb-16">
                    <label class="form-label text-sm fw-semibold text-primary-light">Judul Aspek</label>
                    <input type="text" name="title" id="aspectTitleInput" class="form-control radius-8" required maxlength="120">
                </div>
                <div class="mb-16">
                    <label class="form-label text-sm fw-semibold text-primary-light">Deskripsi Pertanyaan</label>
                    <textarea name="description" id="aspectDescInput" rows="3" class="form-control radius-8" maxlength="500"></textarea>
                </div>
                <div class="row g-3 mb-16">
                    <div class="col-6">
                        <label class="form-label text-sm fw-semibold text-primary-light">Bobot (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="weight" id="aspectWeightInput" class="form-control radius-8" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label text-sm fw-semibold text-primary-light">Urutan Tampil</label>
                        <input type="number" min="0" max="99" name="sort_order" id="aspectSortInput" class="form-control radius-8" required>
                    </div>
                </div>
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="aspectActiveInput">
                    <label class="form-check-label text-sm text-primary-light" for="aspectActiveInput">Aktifkan unsur ini pada survei publik &amp; hitung IKM</label>
                </div>
            </div>
            <div class="modal-footer border-top border-neutral-200 px-24 py-12">
                <button type="button" class="btn btn-outline-secondary radius-8 px-16 py-8" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary radius-8 px-16 py-8">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. Modal Konfirmasi Hapus Tunggal -->
<div class="modal fade" id="modalDeleteSurvey" tabindex="-1" aria-labelledby="modalDeleteSurveyLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formDeleteSurvey" method="post" action="#" class="modal-content radius-12 bg-base border border-neutral-200">
            <?= csrf_field() ?>
            <div class="modal-header border-bottom border-neutral-200 px-24 py-16">
                <h6 class="modal-title fw-bold text-danger-600 mb-0" id="modalDeleteSurveyLabel">Konfirmasi Hapus Tanggapan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-24">
                <p class="text-primary-light mb-0">
                    Anda yakin ingin menghapus tanggapan survei <strong id="deleteSurveyTicket">-</strong>? Tindakan ini tidak dapat dibatalkan dan akan dicatat dalam log audit.
                </p>
            </div>
            <div class="modal-footer border-top border-neutral-200 px-24 py-12">
                <button type="button" class="btn btn-outline-secondary radius-8 px-16 py-8" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger radius-8 px-16 py-8">Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

<!-- 4. Modal Konfirmasi Hapus Massal -->
<div class="modal fade" id="modalBulkDeleteSurvey" tabindex="-1" aria-labelledby="modalBulkDeleteSurveyLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-12 bg-base border border-neutral-200">
            <div class="modal-header border-bottom border-neutral-200 px-24 py-16">
                <h6 class="modal-title fw-bold text-danger-600 mb-0" id="modalBulkDeleteSurveyLabel">Konfirmasi Hapus Massal Survei</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-24">
                <p class="text-primary-light mb-0">
                    Anda akan menghapus permanen <strong id="bulkDeleteConfirmCount">0</strong> tanggapan responden yang dipilih. Seluruh penghapusan akan dieksekusi dalam transaksi atomik dan tercatat di log audit.
                </p>
            </div>
            <div class="modal-footer border-top border-neutral-200 px-24 py-12">
                <button type="button" class="btn btn-outline-secondary radius-8 px-16 py-8" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btnConfirmBulkDeleteSurvey" class="btn btn-danger radius-8 px-16 py-8">Ya, Hapus Terpilih</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Detail modal binding
    document.querySelectorAll('.btn-detail-survey').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('detailTicketDate').textContent = (btn.dataset.ticket || '-') + ' • ' + (btn.dataset.date || '-');
            document.getElementById('detailName').textContent = btn.dataset.name || '-';
            document.getElementById('detailAnon').textContent = btn.dataset.anon || '-';
            document.getElementById('detailInstitution').textContent = btn.dataset.institution || '-';
            document.getElementById('detailRole').textContent = btn.dataset.role || '-';
            document.getElementById('detailOverall').textContent = '★ ' + (btn.dataset.overall || '0') + ' / 5';
            document.getElementById('detailAspects').textContent =
                'U1: ' + (btn.dataset.u1 || '0') +
                ' | U2: ' + (btn.dataset.u2 || '0') +
                ' | U3: ' + (btn.dataset.u3 || '0') +
                ' | U4: ' + (btn.dataset.u4 || '0');
            document.getElementById('detailRecommendation').textContent = btn.dataset.recommendation || '-';
            document.getElementById('detailFeedback').textContent = btn.dataset.feedback || 'Tidak ada masukan tertulis.';
        });
    });

    // 2. Edit aspect modal binding
    var formEditAspect = document.getElementById('formEditAspect');
    if (formEditAspect) {
        document.querySelectorAll('.btn-edit-aspect').forEach(function (btn) {
            btn.addEventListener('click', function () {
                formEditAspect.setAttribute('action', btn.dataset.action || '#');
                document.getElementById('aspectTitleInput').value = btn.dataset.title || '';
                document.getElementById('aspectDescInput').value = btn.dataset.description || '';
                document.getElementById('aspectWeightInput').value = btn.dataset.weight || '25.00';
                document.getElementById('aspectSortInput').value = btn.dataset.sort || '0';
                document.getElementById('aspectActiveInput').checked = btn.dataset.active === '1';
            });
        });
    }

    // 3. Single delete modal binding
    var formDeleteSurvey = document.getElementById('formDeleteSurvey');
    if (formDeleteSurvey) {
        document.querySelectorAll('.btn-delete-survey').forEach(function (btn) {
            btn.addEventListener('click', function () {
                formDeleteSurvey.setAttribute('action', btn.dataset.action || '#');
                document.getElementById('deleteSurveyTicket').textContent = btn.dataset.ticket || '-';
            });
        });
    }

    // 4. Bulk select & bulk delete management
    var checkAll = document.getElementById('checkAllSurvey');
    var rowChecks = Array.prototype.slice.call(document.querySelectorAll('.survey-row-check'));
    var bulkToolbar = document.getElementById('surveyBulkToolbar');
    var selectedCountEl = document.getElementById('surveySelectedCount');
    var bulkConfirmCountEl = document.getElementById('bulkDeleteConfirmCount');
    var bulkForm = document.getElementById('bulkDeleteSurveyForm');
    var bulkInputs = document.getElementById('bulkDeleteSurveyInputs');
    var btnCancelBulk = document.getElementById('btnCancelBulkSurvey');
    var btnConfirmBulk = document.getElementById('btnConfirmBulkDeleteSurvey');

    function syncBulkSelectionState() {
        var checked = rowChecks.filter(function (cb) { return cb.checked; });
        var count = checked.length;

        if (selectedCountEl) {
            selectedCountEl.textContent = String(count);
        }
        if (bulkConfirmCountEl) {
            bulkConfirmCountEl.textContent = String(count);
        }
        if (bulkToolbar) {
            if (count > 0) {
                bulkToolbar.classList.remove('d-none');
            } else {
                bulkToolbar.classList.add('d-none');
            }
        }
        if (checkAll && rowChecks.length > 0) {
            checkAll.checked = count === rowChecks.length;
            checkAll.indeterminate = count > 0 && count < rowChecks.length;
        }
    }

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            rowChecks.forEach(function (cb) {
                cb.checked = checkAll.checked;
            });
            syncBulkSelectionState();
        });
    }

    rowChecks.forEach(function (cb) {
        cb.addEventListener('change', syncBulkSelectionState);
    });

    if (btnCancelBulk) {
        btnCancelBulk.addEventListener('click', function () {
            rowChecks.forEach(function (cb) { cb.checked = false; });
            if (checkAll) {
                checkAll.checked = false;
                checkAll.indeterminate = false;
            }
            syncBulkSelectionState();
        });
    }

    if (btnConfirmBulk && bulkForm && bulkInputs) {
        btnConfirmBulk.addEventListener('click', function () {
            bulkInputs.innerHTML = '';
            var checked = rowChecks.filter(function (cb) { return cb.checked; });
            if (checked.length === 0) {
                return;
            }
            checked.forEach(function (cb) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                bulkInputs.appendChild(input);
            });
            bulkForm.submit();
        });
    }
});
</script>

<?= $this->endSection() ?>
