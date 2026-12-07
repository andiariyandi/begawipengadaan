<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>
<?php
$batch                 = $batch ?? [];
$activeTab             = $activeTab ?? 'leaderboard';
$opdLeaderboard        = $opdLeaderboard ?? [];
$packages              = $packages ?? [];
$opdList               = $opdList ?? [];
$filters               = $filters ?? ['opd' => '', 'severity' => 'ALL', 'budget_cycle' => 'ALL', 'search' => ''];
$totalPackagesFiltered = (int) ($totalPackagesFiltered ?? count($packages));
$currentPage           = (int) ($currentPage ?? 1);
$totalPages            = (int) ($totalPages ?? 1);
$clusters              = $clusters ?? [];
$macroSummary          = $macroSummary ?? [];
?>

<div class="wsp-shell">
    <!-- 1. Compact Batch Hero (No Eyebrow Badge) -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Audit Kepatuhan: <?= esc($batch['nama_instansi'] ?? 'Instansi') ?></h1>
                <p class="wsp-hero__desc">
                    Batch <code><?= esc($batch['batch_uuid'] ?? '-') ?></code> &bull; TA <?= esc($batch['tahun_anggaran'] ?? '-') ?> &bull;
                    Berkas <code><?= esc($batch['filename'] ?? '-') ?></code> (<?= ! empty($batch['created_at']) ? date('d M Y H:i', strtotime($batch['created_at'])) . ' WIB' : '-' ?>)
                    <?php if (! empty($batch['previous_batch_id'])): ?>
                        &bull; Diff #<?= esc($batch['previous_batch_id']) ?>
                    <?php endif; ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">OPD <strong><?= number_format((int) ($batch['total_opd'] ?? 0)) ?> Satker</strong></span>
                    <span class="wsp-hero__metric">Paket <strong><?= number_format((int) ($batch['total_packages'] ?? 0)) ?></strong></span>
                    <span class="wsp-hero__metric">Total Pagu <strong>Rp <?= number_format((float) ($batch['total_pagu'] ?? 0), 0, ',', '.') ?></strong></span>
                    <span class="wsp-hero__metric">Penyedia <strong>Rp <?= number_format((float) ($batch['total_pagu_penyedia'] ?? 0), 0, ',', '.') ?></strong></span>
                    <span class="wsp-hero__metric">Rata RCI <strong><?= number_format((float) ($batch['avg_rci_score'] ?? 0), 1) ?> / 100</strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= site_url('workspace/audit-rup/export-excel/' . esc($batch['batch_uuid'])) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:file-download-bold-duotone"></iconify-icon>
                    <span>Excel 5-Sheet</span>
                </a>
                <a href="<?= site_url('workspace/audit-rup') ?>" class="wsp-hero__btn wsp-hero__btn--ghost">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Mandatory Regulatory Notice (Pasal 8 Perlem LKPP 3/2026) -->
    <div class="wsp-state-banner wsp-state-banner--warning">
        <div class="wsp-state-banner__lead">
            <div class="wsp-state-banner__icon text-warning">
                <iconify-icon icon="solar:shield-warning-bold-duotone"></iconify-icon>
            </div>
            <div>
                <strong class="d-block text-navy small">
                    Mandatori Pasal 8 Peraturan LKPP No. 3 Tahun 2026 &mdash; Evaluasi Pemilik Manfaat (Beneficial Ownership)
                </strong>
                <p class="small text-muted mb-0 mt-1">
                    Untuk paket pengadaan sejak <strong>1 November 2026</strong> dan seterusnya, Pokja/PP wajib mengevaluasi data Pemilik Manfaat pada SPSE. Peserta tanpa data atau memiliki kesamaan pemilik manfaat dalam paket yang sama wajib digugurkan.
                </p>
            </div>
        </div>
    </div>

    <!-- 3. Unified Swipeable 6-Tab Navigation -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs" id="rupAuditTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $activeTab === 'leaderboard' ? 'active' : '' ?>"
                   href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=leaderboard') ?>">
                    <iconify-icon icon="solar:cup-star-bold-duotone"></iconify-icon>
                    <span>Leaderboard OPD</span>
                    <span class="wsp-tab-count"><?= count($opdLeaderboard) ?></span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $activeTab === 'action-sheet' ? 'active' : '' ?>"
                   href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=action-sheet') ?>">
                    <iconify-icon icon="solar:clipboard-list-bold-duotone"></iconify-icon>
                    <span>Kertas Kerja Paket</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $activeTab === 'clusters' ? 'active' : '' ?>"
                   href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=clusters') ?>">
                    <iconify-icon icon="solar:diagram-up-bold-duotone"></iconify-icon>
                    <span>Klaster Splitting</span>
                    <span class="wsp-tab-count"><?= count($clusters) ?></span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $activeTab === 'diff-tracking' ? 'active' : '' ?>"
                   href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=diff-tracking') ?>">
                    <iconify-icon icon="solar:git-compare-bold-duotone"></iconify-icon>
                    <span>Diff Monitor</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $activeTab === 'export-docs' ? 'active' : '' ?>"
                   href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=export-docs') ?>">
                    <iconify-icon icon="solar:printer-bold-duotone"></iconify-icon>
                    <span>Ekspor &amp; BA</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= $activeTab === 'batas-pemeriksaan' ? 'active' : '' ?>"
                   href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=batas-pemeriksaan') ?>">
                    <iconify-icon icon="solar:shield-check-bold-duotone"></iconify-icon>
                    <span>Batas Pemeriksaan</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- 4. Active Tab Content -->
    <div class="tab-content" id="rupAuditTabsContent">
        <?php if ($activeTab === 'leaderboard'): ?>
            <section class="wsp-panel">
                <div class="wsp-panel__head">
                    <div>
                        <h2 class="wsp-panel__title"><i class="fas fa-chart-bar text-primary me-2"></i>Multi-OPD Compliance Leaderboard</h2>
                        <span class="small text-muted">Diurutkan berdasarkan Risk Attention Score dari prioritas tertinggi ke terendah</span>
                    </div>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($opdLeaderboard) ?> OPD</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th style="width: 44px;">No</th>
                                <th>Satuan Kerja (OPD)</th>
                                <th class="text-center">RCI</th>
                                <th class="text-center">Zona</th>
                                <th class="text-center">Paket</th>
                                <th class="text-end">Total Pagu</th>
                                <th class="text-center">E-Purch</th>
                                <th class="text-center">UMK</th>
                                <th class="text-center">PDN</th>
                                <th class="text-end">Pagu Anomali</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; foreach ($opdLeaderboard as $opd):
                                $rci        = (float) $opd['skor_rci'];
                                $badgeClass = match ($opd['predikat_risiko']) {
                                    'HIJAU'  => 'bg-success text-white',
                                    'KUNING' => 'bg-warning text-dark',
                                    'ORANYE' => 'bg-orange text-white',
                                    default  => 'bg-danger text-white',
                                };
                                $flags        = json_decode((string) ($opd['macro_flags'] ?? '[]'), true);
                                $displayFlags = is_array($flags) ? array_filter($flags, static fn($f) => is_string($f) && $f !== '') : [];
                            ?>
                                <tr>
                                    <td data-label="No" class="fw-bold text-muted"><?= $rank++ ?></td>
                                    <td data-label="OPD">
                                        <strong class="text-navy small d-block"><?= esc($opd['nama_opd_clean']) ?></strong>
                                        <span class="text-muted d-block" style="font-size: 11px;">Kode: <?= esc($opd['kode_satker_sipd'] ?: '-') ?></span>
                                        <?php if (! empty($displayFlags)): ?>
                                            <div class="mt-1 d-flex flex-wrap gap-1">
                                                <?php foreach ($displayFlags as $fl): ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 10px;"><?= esc((string) $fl) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Skor RCI" class="text-center fw-bold text-navy"><?= number_format($rci, 1) ?></td>
                                    <td data-label="Zona Risiko" class="text-center">
                                        <span class="badge <?= $badgeClass ?> rounded-pill px-2 py-1 fw-bold" style="font-size: 11px;"><?= esc($opd['predikat_risiko']) ?></span>
                                    </td>
                                    <td data-label="Paket" class="text-center fw-semibold small"><?= number_format((int) $opd['total_paket']) ?></td>
                                    <td data-label="Total Pagu" class="text-end fw-semibold small">Rp <?= number_format((float) $opd['total_pagu'], 0, ',', '.') ?></td>
                                    <td data-label="% E-Purch" class="text-center small <?= $opd['persen_epurchasing'] < 30.0 ? 'text-danger fw-bold' : 'text-success' ?>">
                                        <?= number_format((float) $opd['persen_epurchasing'], 1) ?>%
                                    </td>
                                    <td data-label="% UMK" class="text-center small <?= ($opd['persen_umk_penyedia'] < 40.0 && $opd['persen_umk_eligible_le15m'] < 80.0) ? 'text-danger fw-bold' : 'text-primary' ?>" title="Eligible <=15M: <?= number_format((float) $opd['persen_umk_eligible_le15m'], 1) ?>%">
                                        <?= number_format((float) $opd['persen_umk_penyedia'], 1) ?>%
                                    </td>
                                    <td data-label="% PDN" class="text-center text-muted small"><?= number_format((float) $opd['persen_pdn'], 1) ?>%</td>
                                    <td data-label="Pagu Anomali" class="text-end small <?= $opd['pagu_bermasalah_kritis_tinggi'] > 0 ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        Rp <?= number_format((float) $opd['pagu_bermasalah_kritis_tinggi'], 0, ',', '.') ?>
                                    </td>
                                    <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                        <div class="wsp-action-row justify-content-end">
                                            <a href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=action-sheet&opd=' . urlencode($opd['nama_opd_clean'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="Lihat Paket OPD">
                                                <i class="fas fa-search"></i>
                                            </a>
                                            <a href="<?= site_url('workspace/audit-rup/export-pdf/' . esc($batch['batch_uuid']) . '/' . urlencode($opd['kode_satker_sipd'] ?: $opd['nama_opd_clean'])) ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Cetak Berita Acara PDF">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        <?php elseif ($activeTab === 'action-sheet'): ?>
            <section class="wsp-panel">
                <div class="wsp-panel__head flex-wrap gap-2">
                    <div>
                        <h2 class="wsp-panel__title"><i class="fas fa-clipboard-list text-primary me-2"></i>Kertas Kerja Audit Paket</h2>
                        <span class="small text-muted">Menampilkan <strong><?= count($packages) ?></strong> dari <strong><?= number_format($totalPackagesFiltered) ?></strong> paket</span>
                    </div>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= number_format($totalPackagesFiltered) ?> Paket</span>
                </div>

                <form method="get" action="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid'])) ?>" class="row g-2 align-items-center mb-3">
                    <input type="hidden" name="tab" value="action-sheet">
                    <div class="col-12 col-md-3">
                        <select name="opd" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                            <option value="">-- Semua Satuan Kerja --</option>
                            <?php foreach ($opdList as $opdName): ?>
                                <option value="<?= esc($opdName) ?>" <?= $filters['opd'] === $opdName ? 'selected' : '' ?>><?= esc($opdName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="severity" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                            <option value="ALL">-- Risiko --</option>
                            <option value="KRITIS" <?= $filters['severity'] === 'KRITIS' ? 'selected' : '' ?>>KRITIS</option>
                            <option value="TINGGI" <?= $filters['severity'] === 'TINGGI' ? 'selected' : '' ?>>TINGGI</option>
                            <option value="SEDANG" <?= $filters['severity'] === 'SEDANG' ? 'selected' : '' ?>>SEDANG</option>
                            <option value="RENDAH" <?= $filters['severity'] === 'RENDAH' ? 'selected' : '' ?>>RENDAH</option>
                            <option value="INFO" <?= $filters['severity'] === 'INFO' ? 'selected' : '' ?>>INFO</option>
                            <option value="AMAN" <?= $filters['severity'] === 'AMAN' ? 'selected' : '' ?>>AMAN</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="cycle" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                            <option value="ALL">-- Siklus --</option>
                            <option value="MURNI" <?= $filters['budget_cycle'] === 'MURNI' ? 'selected' : '' ?>>APBD Murni</option>
                            <option value="PERUBAHAN" <?= $filters['budget_cycle'] === 'PERUBAHAN' ? 'selected' : '' ?>>APBD-P</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <input type="text" name="q" class="form-control form-control-sm rounded-3" placeholder="Cari nama paket / kode RUP..." value="<?= esc($filters['search']) ?>">
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 flex-grow-1 fw-semibold">
                            <i class="fas fa-filter me-1"></i> Filter
                        </button>
                        <a href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=action-sheet') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-2" title="Reset Filter">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table" id="tableActionSheet" data-page-size="50" style="font-size: 13px;">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Kode RUP</th>
                                <th>Satuan Kerja</th>
                                <th>Nama Paket</th>
                                <th>Metode</th>
                                <th class="text-end" data-default-sort-dir="desc">Pagu RUP</th>
                                <th class="text-center" data-default-sort-dir="desc">Risiko</th>
                                <th class="text-center">Diff</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($packages as $pkg):
                                $sev        = $pkg['max_severity'];
                                $badgeClass = match ($sev) {
                                    'KRITIS' => 'bg-danger text-white',
                                    'TINGGI' => 'bg-orange text-white',
                                    'SEDANG' => 'bg-warning text-dark',
                                    'RENDAH' => 'bg-info text-dark',
                                    default  => 'bg-success text-white',
                                };
                                $sevRank = match ($sev) {
                                    'KRITIS' => 5,
                                    'TINGGI' => 4,
                                    'SEDANG' => 3,
                                    'RENDAH' => 2,
                                    default  => 1,
                                };
                                $sevWeight = ($sevRank * 1000) + (int) ($pkg['violation_count'] ?? 0);
                            ?>
                                <tr>
                                    <td data-label="Kode RUP">
                                        <code class="fw-bold text-navy"><?= esc($pkg['kode_rup']) ?></code>
                                        <span class="d-block text-muted" style="font-size: 11px;"><?= esc($pkg['budget_cycle']) ?></span>
                                    </td>
                                    <td data-label="Satuan Kerja">
                                        <span class="d-inline-block text-truncate fw-semibold text-navy" style="max-width: 170px;" title="<?= esc($pkg['nama_opd_clean']) ?>">
                                            <?= esc($pkg['nama_opd_clean']) ?>
                                        </span>
                                    </td>
                                    <td data-label="Paket">
                                        <strong class="text-navy d-block"><?= esc($pkg['nama_paket']) ?></strong>
                                        <?php if (! empty($pkg['nama_paket_objek']) && $pkg['nama_paket_objek'] !== $pkg['nama_paket_clean']): ?>
                                            <small class="text-muted">Objek Inti: <em><?= esc($pkg['nama_paket_objek']) ?></em></small>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Metode">
                                        <span class="badge bg-light text-navy border" style="font-size: 11px;"><?= esc($pkg['cara_pengadaan']) ?></span>
                                        <span class="d-block text-muted" style="font-size: 11px;"><?= esc($pkg['metode_pengadaan']) ?> &middot; <?= esc($pkg['jenis_pengadaan']) ?></span>
                                    </td>
                                    <td data-label="Pagu RUP" class="text-end fw-bold text-navy" data-order="<?= (float) $pkg['total_nilai'] ?>" data-sort="<?= (float) $pkg['total_nilai'] ?>">
                                        Rp <?= number_format((float) $pkg['total_nilai'], 0, ',', '.') ?>
                                    </td>
                                    <td data-label="Risiko" class="text-center" data-order="<?= $sevWeight ?>" data-sort="<?= $sevWeight ?>" data-severity-rank="<?= $sevRank ?>" data-severity="<?= esc($sev) ?>">
                                        <span class="badge <?= $badgeClass ?> rounded-pill px-2 py-1" style="font-size: 11px;"><?= esc($sev) ?></span>
                                        <small class="d-block text-muted" style="font-size: 11px;"><?= (int) $pkg['violation_count'] ?> Temuan</small>
                                    </td>
                                    <td data-label="Diff" class="text-center">
                                        <?php if ($pkg['diff_status'] === 'PERSISTENT'): ?>
                                            <span class="badge bg-danger-subtle text-danger border" style="font-size: 10px;">PERSISTENT</span>
                                        <?php elseif ($pkg['diff_status'] === 'FIXED'): ?>
                                            <span class="badge bg-success-subtle text-success border" style="font-size: 10px;">FIXED</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary-subtle text-primary border" style="font-size: 10px;">NEW</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold btn-detail-paket" data-package-id="<?= esc($pkg['id']) ?>">
                                            <i class="fas fa-info-circle me-1"></i> Rincian
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                        <small class="text-muted">Halaman <?= $currentPage ?> dari <?= $totalPages ?></small>
                        <ul class="pagination pagination-sm mb-0">
                            <?php for ($p = max(1, $currentPage - 2); $p <= min($totalPages, $currentPage + 2); $p++): ?>
                                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= site_url('workspace/audit-rup/detail/' . esc($batch['batch_uuid']) . '?tab=action-sheet&page=' . $p . '&opd=' . urlencode($filters['opd']) . '&severity=' . $filters['severity'] . '&cycle=' . $filters['budget_cycle'] . '&q=' . urlencode($filters['search']) . (! empty($sortBy) && $sortBy !== 'total_nilai' ? '&sort=' . urlencode($sortBy) . '&dir=' . urlencode($sortDir ?? 'DESC') : '')) ?>">
                                        <?= $p ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </section>

        <?php elseif ($activeTab === 'clusters'): ?>
            <section class="wsp-panel">
                <div class="wsp-panel__head">
                    <div>
                        <h2 class="wsp-panel__title"><i class="fas fa-project-diagram text-primary me-2"></i>Matriks Klaster Splitting &amp; Konsolidasi</h2>
                        <span class="small text-muted">Pengelompokan kemiripan teks Jaccard (&ge; 0.78) untuk deteksi pemecahan paket</span>
                    </div>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($clusters) ?> Klaster</span>
                </div>

                <?php if (empty($clusters)): ?>
                    <div class="wsp-empty-state border-0 shadow-none py-4">
                        <i class="fas fa-check-circle text-success fa-3x mb-2"></i>
                        <h3 class="h6 fw-bold text-navy mb-1">Tidak Terdeteksi Pemecahan Paket (Splitting)</h3>
                        <p class="text-muted small mb-0">Seluruh paket Pengadaan Langsung berada di bawah batas akumulasi regulasi.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($clusters as $cls):
                            $isSplitting = str_contains((string) $cls['kategori_temuan'], 'SPLITTING');
                            $borderClass = $isSplitting ? 'border-danger' : 'border-warning';
                            $headerClass = $isSplitting ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-dark';
                            $rups        = json_decode((string) ($cls['daftar_kode_rup'] ?? '[]'), true) ?: [];
                        ?>
                            <div class="col-12 col-lg-6">
                                <article class="border <?= $borderClass ?> rounded-4 overflow-hidden h-100 bg-white">
                                    <div class="p-3 <?= $headerClass ?> d-flex justify-content-between align-items-center gap-2">
                                        <div class="min-w-0">
                                            <span class="badge bg-white text-navy border fw-bold me-1"><?= esc($cls['cluster_uuid']) ?></span>
                                            <strong class="small"><?= esc($cls['kategori_temuan']) ?></strong>
                                        </div>
                                        <span class="badge <?= ($cls['severity'] ?? '') === 'KRITIS' ? 'bg-danger' : 'bg-warning text-dark' ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                            <?= esc($cls['severity']) ?>
                                        </span>
                                    </div>
                                    <div class="p-3">
                                        <h3 class="h6 fw-bold text-navy mb-1"><?= esc($cls['nama_komoditas_klaster']) ?></h3>
                                        <p class="small text-muted mb-2">
                                            Satker: <strong><?= esc($cls['nama_opd_clean']) ?></strong> &middot; <?= esc($cls['budget_cycle']) ?> &middot; <?= esc($cls['jenis_pengadaan']) ?>
                                        </p>

                                        <div class="bg-light p-2 p-md-3 rounded-3 mb-3">
                                            <div class="row g-2 text-center">
                                                <div class="col-4">
                                                    <small class="text-muted d-block" style="font-size: 11px;">Jumlah Paket</small>
                                                    <strong class="text-navy small"><?= number_format((int) $cls['jumlah_paket_terpecah']) ?></strong>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted d-block" style="font-size: 11px;">Total Pagu</small>
                                                    <strong class="text-danger small">Rp <?= number_format((float) $cls['total_pagu_klaster'], 0, ',', '.') ?></strong>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted d-block" style="font-size: 11px;">Batas PL</small>
                                                    <strong class="text-navy small">Rp <?= number_format((float) $cls['batas_regulasi_pl'], 0, ',', '.') ?></strong>
                                                </div>
                                            </div>
                                        </div>

                                        <p class="small text-dark mb-2">
                                            <strong class="text-muted">Tindak Lanjut:</strong> <?= esc($cls['instruksi_konsolidasi']) ?>
                                        </p>

                                        <?php if (is_array($rups) && ! empty($rups)): ?>
                                            <div class="d-flex flex-wrap gap-1">
                                                <?php foreach ($rups as $r): if (! is_scalar($r)) { continue; } ?>
                                                    <span class="badge bg-light text-navy border"><code><?= esc((string) $r) ?></code></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

        <?php elseif ($activeTab === 'diff-tracking'):
            $diff    = $macroSummary['diff_tracking'] ?? [];
            $hasDiff = ! empty($diff['is_comparison_active']);
        ?>
            <?php if (! $hasDiff): ?>
                <section class="wsp-panel">
                    <div class="wsp-empty-state border-0 shadow-none py-4">
                        <div class="mb-2" style="font-size: 42px; color: #0c5aa6;">
                            <iconify-icon icon="solar:git-compare-bold-duotone"></iconify-icon>
                        </div>
                        <h2 class="h6 fw-bold text-navy mb-1">Tidak Ada Batch Pembanding Sebelumnya</h2>
                        <p class="text-muted small mb-0" style="max-width: 520px; margin: 0 auto;">
                            Sesi audit ini diproses sebagai baseline. Pilih batch ini sebagai pembanding saat mengunggah berkas CSV revisi berikutnya untuk melacak perubahan temuan.
                        </p>
                    </div>
                </section>
            <?php else: ?>
                <div class="wsp-kpi-grid">
                    <div class="wsp-kpi-card">
                        <div class="wsp-kpi-card__icon wsp-kpi-card__icon--green"><iconify-icon icon="solar:check-circle-bold-duotone"></iconify-icon></div>
                        <div class="wsp-kpi-card__body">
                            <span class="wsp-kpi-card__label">Diperbaiki (FIXED)</span>
                            <strong class="wsp-kpi-card__value text-success"><?= number_format((int) ($diff['total_anomali_telah_diperbaiki_fixed'] ?? 0)) ?></strong>
                            <span class="wsp-kpi-card__sub">Paket disesuaikan</span>
                        </div>
                    </div>
                    <div class="wsp-kpi-card">
                        <div class="wsp-kpi-card__icon wsp-kpi-card__icon--amber"><iconify-icon icon="solar:danger-triangle-bold-duotone"></iconify-icon></div>
                        <div class="wsp-kpi-card__body">
                            <span class="wsp-kpi-card__label">Bertahan (PERSISTENT)</span>
                            <strong class="wsp-kpi-card__value text-danger"><?= number_format((int) ($diff['total_anomali_masih_bertahan_persistent'] ?? 0)) ?></strong>
                            <span class="wsp-kpi-card__sub">Belum diperbaiki</span>
                        </div>
                    </div>
                    <div class="wsp-kpi-card">
                        <div class="wsp-kpi-card__icon wsp-kpi-card__icon--blue"><iconify-icon icon="solar:add-circle-bold-duotone"></iconify-icon></div>
                        <div class="wsp-kpi-card__body">
                            <span class="wsp-kpi-card__label">Anomali Baru (NEW)</span>
                            <strong class="wsp-kpi-card__value"><?= number_format((int) ($diff['total_anomali_baru_muncul_new'] ?? 0)) ?></strong>
                            <span class="wsp-kpi-card__sub">Pasca revisi SIRUP</span>
                        </div>
                    </div>
                    <div class="wsp-kpi-card">
                        <div class="wsp-kpi-card__icon wsp-kpi-card__icon--violet"><iconify-icon icon="solar:graph-up-bold-duotone"></iconify-icon></div>
                        <div class="wsp-kpi-card__body">
                            <span class="wsp-kpi-card__label">Delta Skor RCI</span>
                            <strong class="wsp-kpi-card__value text-primary"><?= esc($diff['delta_skor_rci_instansi'] ?? '+0.00') ?></strong>
                            <span class="wsp-kpi-card__sub"><?= number_format((float) ($diff['prev_rci_score'] ?? 0), 1) ?> &rarr; <?= number_format((float) ($batch['avg_rci_score'] ?? 0), 1) ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif ($activeTab === 'export-docs'): ?>
            <section class="wsp-panel">
                <div class="wsp-panel__head">
                    <div>
                        <h2 class="wsp-panel__title"><i class="fas fa-file-export text-primary me-2"></i>Ekspor Kertas Kerja &amp; Berita Acara</h2>
                        <span class="small text-muted">Unduh kertas kerja audit Excel 5-Sheet dan Berita Acara Reviu RUP PDF resmi</span>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <div class="border rounded-4 p-3 p-md-4 bg-light h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <span class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                        <i class="fas fa-file-excel"></i>
                                    </span>
                                    <div>
                                        <h3 class="h6 fw-bold text-navy mb-0">Kertas Kerja Excel 5-Sheet (.xlsx)</h3>
                                        <small class="text-muted">Ringkasan, Paket, Splitting, Profil Risiko, Batas Pemeriksaan</small>
                                    </div>
                                </div>
                                <p class="small text-muted mb-3">
                                    Berisi 5 lembar kerja lengkap untuk analisis reviu internal UKPBJ &amp; APIP.
                                </p>
                            </div>
                            <a href="<?= site_url('workspace/audit-rup/export-excel/' . esc($batch['batch_uuid'])) ?>" class="btn btn-success rounded-pill px-4 py-2 fw-semibold w-100">
                                <i class="fas fa-download me-1"></i> Unduh Berkas Excel (.xlsx)
                            </a>
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="border rounded-4 p-3 p-md-4 bg-light h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <span class="rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                        <i class="fas fa-file-pdf"></i>
                                    </span>
                                    <div>
                                        <h3 class="h6 fw-bold text-navy mb-0">Cetak Berita Acara Hasil Reviu (.pdf)</h3>
                                        <small class="text-muted">Dokumen resmi per OPD siap tanda tangan Pimpinan</small>
                                    </div>
                                </div>
                                <p class="small text-muted mb-3">
                                    Pilih OPD untuk mengunduh Berita Acara berpedoman pada Perpres 46/2025, UU 20/2023, dan Perlem LKPP 3/2026.
                                </p>
                            </div>
                            <div class="input-group">
                                <select id="selectOpdPdf" class="form-select rounded-start-pill">
                                    <?php foreach ($opdList as $opdName): ?>
                                        <option value="<?= urlencode($opdName) ?>"><?= esc($opdName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-danger rounded-end-pill px-3 fw-semibold" id="btnCetakPdf">
                                    <i class="fas fa-print me-1"></i> PDF
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        <?php elseif ($activeTab === 'batas-pemeriksaan'): ?>
            <section class="wsp-panel">
                <div class="wsp-panel__head flex-wrap gap-2">
                    <div>
                        <h2 class="wsp-panel__title"><i class="fas fa-shield-alt text-danger me-2"></i>Batas Pemeriksaan &amp; Inferensi</h2>
                        <span class="small text-muted">Aturan berikut ditandai <code>PERLU_VERIFIKASI</code> atau <code>NON-AKTIF</code> karena memerlukan fakta di luar 12 kolom CSV</span>
                    </div>
                    <span class="badge bg-danger text-white rounded-pill px-3 py-1 fw-bold" style="font-size: 11px;">12 Kolom Inti CSV</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table" style="font-size: 13px;">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th style="width: 44px;">No</th>
                                <th>Tema Pemeriksaan</th>
                                <th>Dasar Regulasi</th>
                                <th>Fakta Tidak Tersedia di CSV</th>
                                <th class="text-center">Status Engine</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td data-label="No" class="fw-bold">1</td>
                                <td data-label="Tema"><strong>Alasan Penunjukan Langsung (R-08)</strong></td>
                                <td data-label="Regulasi" class="small">Pasal 38 ayat (4)-(5) &amp; Pasal 41 ayat (4)-(5) Perpres 46/2025</td>
                                <td data-label="Batas Data" class="small text-muted">Tidak ada justifikasi keadaan darurat, hak paten, repeat order, atau tarif resmi.</td>
                                <td data-label="Status" class="text-center"><span class="badge bg-warning text-dark">PERLU_VERIFIKASI</span></td>
                            </tr>
                            <tr>
                                <td data-label="No" class="fw-bold">2</td>
                                <td data-label="Tema"><strong>Ketersediaan Produk E-Katalog (R-15)</strong></td>
                                <td data-label="Regulasi" class="small">Pasal 38 ayat (2) Perpres 46/2025 jo. PerLKPP 2/2026</td>
                                <td data-label="Batas Data" class="small text-muted">Tidak ada ID produk, status tayang live, atau harga katalog pada CSV.</td>
                                <td data-label="Status" class="text-center"><span class="badge bg-warning text-dark">PERLU_VERIFIKASI</span></td>
                            </tr>
                            <tr>
                                <td data-label="No" class="fw-bold">3</td>
                                <td data-label="Tema"><strong>Tipe I s.d. IV Swakelola (R-12)</strong></td>
                                <td data-label="Regulasi" class="small">PerLKPP Nomor 3 Tahun 2021</td>
                                <td data-label="Batas Data" class="small text-muted">Tidak ada kolom tipe swakelola pada skema 12 kolom CSV RUP.</td>
                                <td data-label="Status" class="text-center"><span class="badge bg-warning text-dark">PERLU_VERIFIKASI</span></td>
                            </tr>
                            <tr>
                                <td data-label="No" class="fw-bold">4</td>
                                <td data-label="Tema"><strong>Fitur Transaksional SPSE (R-04b)</strong></td>
                                <td data-label="Regulasi" class="small">Pasal 3 Perlem LKPP Nomor 3 Tahun 2026</td>
                                <td data-label="Batas Data" class="small text-muted">Tidak ada catatan transaksi SPSE atau berita acara reviu APIP pada RUP.</td>
                                <td data-label="Status" class="text-center"><span class="badge bg-warning text-dark">PERLU_VERIFIKASI</span></td>
                            </tr>
                            <tr>
                                <td data-label="No" class="fw-bold">5</td>
                                <td data-label="Tema"><strong>Cakupan RUP vs Pagu DPA (R-26.4)</strong></td>
                                <td data-label="Regulasi" class="small">PP 12/2019 &amp; Permendagri 77/2020</td>
                                <td data-label="Batas Data" class="small text-muted">Pagu DPA/DPPA tidak termasuk dalam berkas ekspor CSV RUP.</td>
                                <td data-label="Status" class="text-center"><span class="badge bg-secondary text-white">NON-AKTIF</span></td>
                            </tr>
                            <tr>
                                <td data-label="No" class="fw-bold">6</td>
                                <td data-label="Tema"><strong>Kronologi Jadwal &amp; Kontrak (R-31)</strong></td>
                                <td data-label="Regulasi" class="small">Pasal 22 Perpres 16/2018 jo. Perpres 46/2025</td>
                                <td data-label="Batas Data" class="small text-muted">Tidak ada tanggal pengumuman, pemilihan, atau kontrak pada CSV.</td>
                                <td data-label="Status" class="text-center"><span class="badge bg-secondary text-white">NON-AKTIF</span></td>
                            </tr>
                            <tr>
                                <td data-label="No" class="fw-bold">7</td>
                                <td data-label="Tema"><strong>Pengawasan Riil Konstruksi (R-32)</strong></td>
                                <td data-label="Regulasi" class="small">Pasal 7 Perlem LKPP 3/2026 &amp; PP 16/2021</td>
                                <td data-label="Batas Data" class="small text-muted">Tidak ada data personel pengawas atau surat tugas tim teknis.</td>
                                <td data-label="Status" class="text-center"><span class="badge bg-info text-dark">INFORMATIF</span></td>
                            </tr>
                            <tr>
                                <td data-label="No" class="fw-bold">8</td>
                                <td data-label="Tema"><strong>Pengangkatan Non-ASN (R-11)</strong></td>
                                <td data-label="Regulasi" class="small">Pasal 65-66 UU Nomor 20 Tahun 2023 (ASN)</td>
                                <td data-label="Batas Data" class="small text-muted">Tidak ada data kepegawaian atau SK hubungan kerja non-ASN.</td>
                                <td data-label="Status" class="text-center"><span class="badge bg-warning text-dark">PERLU_VERIFIKASI</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail Temuan Paket (AJAX) -->
<div class="modal fade" id="modalDetailPaket" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header ws-modal-head--navy py-3 px-4">
                <h5 class="modal-title h6 fw-bold mb-0">
                    <i class="fas fa-search-plus text-warning me-2"></i> Rincian Temuan &amp; Rekomendasi SIRUP
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="modalDetailPaketBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="text-muted small mt-2">Memuat rincian paket...</p>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-2 px-4">
                <button type="button" class="btn btn-secondary rounded-pill btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var btnPdf = document.getElementById('btnCetakPdf');
    if (btnPdf) {
        btnPdf.addEventListener('click', function () {
            var opdVal = document.getElementById('selectOpdPdf').value;
            if (opdVal) {
                var url = "<?= site_url('workspace/audit-rup/export-pdf/' . esc($batch['batch_uuid'])) ?>/" + opdVal;
                window.open(url, '_blank');
            }
        });
    }

    var modalEl   = document.getElementById('modalDetailPaket');
    var modalObj  = modalEl ? new bootstrap.Modal(modalEl) : null;
    var modalBody = document.getElementById('modalDetailPaketBody');

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    document.querySelectorAll('.btn-detail-paket').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var pkgId = this.getAttribute('data-package-id');
            if (!pkgId || !modalObj) return;

            modalBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="text-muted small mt-2">Memuat rincian paket...</p></div>';
            modalObj.show();

            fetch("<?= site_url('workspace/audit-rup/api-row-detail') ?>/" + encodeURIComponent(pkgId))
                .then(function (res) { return res.json(); })
                .then(function (res) {
                    if (!res.success) {
                        modalBody.innerHTML = '<div class="alert alert-danger mb-0">' + escapeHtml(res.message || 'Gagal memuat rincian paket.') + '</div>';
                        return;
                    }

                    var d = res.data || {};
                    var html = '';

                    html += '<div class="mb-3 pb-3 border-bottom">';
                    html += '  <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-1">';
                    html += '    <span class="badge bg-danger text-white rounded-pill px-3 py-1">12 Kolom Inti CSV RUP (Fakta Sumber)</span>';
                    html += '    <code class="text-navy fw-bold">Kode RUP: ' + escapeHtml(d.kode_rup || '-') + '</code>';
                    html += '  </div>';
                    html += '  <h5 class="h6 fw-bold text-navy mb-2">' + escapeHtml(d.nama_paket || '-') + '</h5>';
                    html += '  <div class="row g-2 small text-secondary">';
                    html += '    <div class="col-md-6"><strong>Instansi:</strong> ' + escapeHtml(d.nama_instansi || '-') + '</div>';
                    html += '    <div class="col-md-6"><strong>Satuan Kerja:</strong> ' + escapeHtml(d.nama_satuan_kerja || '-') + '</div>';
                    html += '    <div class="col-6 col-md-3"><strong>TA:</strong> ' + escapeHtml(d.tahun_anggaran || '-') + '</div>';
                    html += '    <div class="col-6 col-md-3"><strong>Cara:</strong> ' + escapeHtml(d.cara_pengadaan || '-') + '</div>';
                    html += '    <div class="col-6 col-md-3"><strong>Metode:</strong> ' + escapeHtml(d.metode_pengadaan || '-') + '</div>';
                    html += '    <div class="col-6 col-md-3"><strong>Jenis:</strong> ' + escapeHtml(d.jenis_pengadaan || '-') + '</div>';
                    html += '    <div class="col-6 col-md-3"><strong>Sumber Dana:</strong> ' + escapeHtml(d.sumber_dana || '-') + '</div>';
                    html += '    <div class="col-6 col-md-3"><strong>PDN:</strong> ' + escapeHtml(d.produk_dalam_negeri || '-') + '</div>';
                    html += '    <div class="col-6 col-md-3"><strong>UMK:</strong> ' + escapeHtml(d.status_umk || '-') + '</div>';
                    html += '    <div class="col-6 col-md-3"><strong>Total Nilai:</strong> <span class="text-primary fw-bold">Rp ' + escapeHtml(Number(d.total_nilai || 0).toLocaleString('id-ID')) + '</span></div>';
                    html += '  </div>';
                    html += '</div>';

                    html += '<div class="mb-3 pb-2 border-bottom">';
                    html += '  <span class="badge bg-secondary-subtle text-secondary mb-2">Atribut Turunan Analisis</span>';
                    html += '  <div class="row g-2 small text-muted">';
                    html += '    <div class="col-md-6"><strong>Profil Dana:</strong> ' + escapeHtml(d.source_funding_profile || d.sumber_dana || '-') + '</div>';

                    var regimeDisplay = String(d.regime_status || '-');
                    if (regimeDisplay.indexOf('2026') !== -1 || regimeDisplay.indexOf('PERPRES_46') !== -1) {
                        regimeDisplay = 'Perpres 46/2025 (TA 2026)';
                    } else if (regimeDisplay.indexOf('TRANSISI') !== -1 || regimeDisplay.indexOf('2025') !== -1) {
                        regimeDisplay = 'Ketentuan Transisi (TA 2025)';
                    } else if (regimeDisplay.indexOf('2021') !== -1 || regimeDisplay.indexOf('PERPRES_12') !== -1) {
                        regimeDisplay = 'Perpres 12/2021 (TA 2021-2024)';
                    } else {
                        regimeDisplay = regimeDisplay.replace(/REZIM_/gi, '').replace(/KETENTUAN_/gi, '').replace(/_/g, ' ');
                    }
                    html += '    <div class="col-md-6"><strong>Ketentuan Berlaku:</strong> ' + escapeHtml(regimeDisplay) + '</div>';
                    if (d.serial_sequence_number) {
                        html += '    <div class="col-md-6"><strong>Nomor Seri:</strong> #' + escapeHtml(d.serial_sequence_number) + '</div>';
                    }
                    if (d.location_identity_key) {
                        html += '    <div class="col-md-6"><strong>Penanda Lokasi:</strong> ' + escapeHtml(d.location_identity_key) + '</div>';
                    }
                    html += '  </div>';
                    html += '</div>';

                    var violations = Array.isArray(d.violations) ? d.violations : [];
                    html += '<h6 class="fw-bold text-navy mb-2"><i class="fas fa-exclamation-triangle text-danger me-1"></i> Daftar Temuan Regulasi (' + violations.length + ' Catatan):</h6>';

                    if (violations.length === 0) {
                        html += '<div class="alert alert-success small mb-0">Paket ini memenuhi standar regulasi.</div>';
                    } else {
                        html += '<div class="d-flex flex-column gap-2">';
                        violations.forEach(function (v) {
                            var statusBadge = 'bg-secondary';
                            if (v.finding_status === 'POTENSI_TIDAK_SESUAI') statusBadge = 'bg-danger text-white';
                            else if (v.finding_status === 'PERLU_VERIFIKASI') statusBadge = 'bg-warning text-dark';
                            else if (v.finding_status === 'SINYAL_RISIKO') statusBadge = 'bg-info text-dark';
                            else if (v.finding_status === 'ANOMALI_DATA') statusBadge = 'bg-danger text-white';
                            else if (v.finding_status === 'INFORMATIF') statusBadge = 'bg-light text-navy border';

                            var bClass = (v.severity === 'KRITIS' || v.severity === 'TINGGI') ? 'bg-danger text-white' : (v.severity === 'SEDANG' ? 'bg-warning text-dark' : 'bg-info text-dark');

                            html += '<div class="border rounded-3 p-3 bg-light">';
                            html += '  <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">';
                            html += '    <div>';
                            html += '      <strong class="text-navy small">' + escapeHtml(v.rule_id || '') + ': ' + escapeHtml(v.kategori || '') + '</strong>';
                            html += '      <span class="badge ' + statusBadge + ' ms-1" style="font-size: 10px;">' + escapeHtml(v.finding_status || 'POTENSI_TIDAK_SESUAI') + '</span>';
                            html += '    </div>';
                            html += '    <div>';
                            html += '      <span class="badge bg-secondary-subtle text-secondary me-1" style="font-size: 10px;">' + escapeHtml(v.confidence_level || 'TINGGI') + '</span>';
                            html += '      <span class="badge ' + bClass + '" style="font-size: 10px;">' + escapeHtml(v.severity || '') + '</span>';
                            html += '    </div>';
                            html += '  </div>';
                            html += '  <p class="small text-dark mb-2">' + escapeHtml(v.deskripsi_pelanggaran || '') + '</p>';
                            html += '  <div class="bg-white p-2 rounded border small text-primary mb-2">';
                            html += '    <strong>Rekomendasi Koreksi:</strong> ' + escapeHtml(v.recommendation_text || v.rekomendasi_perbaikan || '-');
                            html += '  </div>';
                            if (v.limitation_note) {
                                html += '  <div class="small text-muted bg-white p-2 rounded border mb-1">';
                                html += '    <i class="fas fa-info-circle me-1 text-secondary"></i><strong>Batas Inferensi:</strong> ' + escapeHtml(v.limitation_note);
                                html += '  </div>';
                            }
                            html += '  <small class="text-muted d-block mt-1">Dasar Regulasi: <em>' + escapeHtml(v.regulasi || '-') + '</em></small>';
                            html += '</div>';
                        });
                        html += '</div>';
                    }

                    modalBody.innerHTML = html;
                })
                .catch(function (err) {
                    modalBody.innerHTML = '<div class="alert alert-danger mb-0">Gagal menghubungi server: ' + escapeHtml(err && err.message ? err.message : err) + '</div>';
                });
        });
    });
});
</script>

<?= $this->endSection() ?>
