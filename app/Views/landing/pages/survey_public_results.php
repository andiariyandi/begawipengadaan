<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-about.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-about.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-about.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$analytics       = $analytics ?? [];
$totalResp       = (int) ($analytics['total_responses'] ?? 0);
$avgOverall      = (float) ($analytics['avg_overall'] ?? 0);
$scorePct        = (float) ($analytics['score_pct'] ?? 0);
$ikmKonversi     = (float) ($analytics['ikm_konversi'] ?? $scorePct);
$nrrTertimbang   = (float) ($analytics['total_nrr_tertimbang'] ?? 0);
$pred            = $analytics['predicate'] ?? ['grade' => '-', 'label' => 'Belum Ada Penilaian', 'class' => 'secondary'];
$recPct          = (float) ($analytics['recommendation_pct'] ?? 0);
$panrbElements   = $analytics['panrb_elements'] ?? [];
$benchmarks      = $analytics['benchmarks'] ?? [];
$stars           = $analytics['stars'] ?? [];
$roles           = $analytics['roles'] ?? [];
$quarterlyTrends = $analytics['quarterly_trends'] ?? [];
$feedbacks       = $analytics['feedbacks'] ?? [];
$evaluatedAt     = $analytics['evaluated_at'] ?? date('F Y');
?>

<!-- Formal Print Letterhead -->
<div class="print-header-letterhead">
    <div style="font-size: 15pt; font-weight: bold; text-transform: uppercase;">Pemerintah Provinsi Lampung</div>
    <div style="font-size: 13pt; font-weight: bold; text-transform: uppercase;">Sekretariat Daerah &bull; Biro Pengadaan Barang dan Jasa</div>
    <div style="font-size: 9pt; color: #555;">Kompleks Kantor Gubernur Lampung, Jl. Wolter Monginsidi No. 69, Bandar Lampung</div>
    <div style="font-size: 11pt; font-weight: bold; margin-top: 8px; text-decoration: underline;">
        LAPORAN RESMI INDEKS KEPUASAN MASYARAKAT (IKM) &bull; PERMENPAN-RB NO. 14 TAHUN 2017
    </div>
    <div style="font-size: 8.5pt; color: #666; margin-top: 2px;">
        Dicetak pada: <?= date('d F Y, H:i') ?> WIB
    </div>
</div>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact abt-main-section">
    <div class="container">

        <!-- Editorial Header -->
        <div class="evt-gal-head evt-gal-head--compact no-print">
            <nav class="news-detail-breadcrumb-clean mb-1" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <a href="<?= site_url('statistik') ?>">Statistik</a>
                <span class="sep">/</span>
                <span class="current">Hasil Survei IKM</span>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <?php $srvBanner = $pageBanner ?? \App\Services\Landing\LandingChromeService::getPageBanner('survey'); ?>
                        <h1 class="evt-gal-head__title"><?= ! empty($srvBanner['hero_title']) ? strip_tags((string) $srvBanner['hero_title'], '<span><br><strong><em>') : 'Hasil Survei Kepuasan Publik <span>(IKM)</span>' ?></h1>
                        <span class="evt-gal-head__count">
                            <span class="evt-dot is-green"></span>
                            <?= number_format($totalResp) ?> responden &middot; <?= esc($evaluatedAt) ?>
                        </span>
                    </div>
                    <p class="evt-gal-head__lead mb-0">
                        <?= esc(! empty($srvBanner['hero_subtitle']) ? $srvBanner['hero_subtitle'] : ('Laporan akuntabilitas mutu pelayanan publik Biro Pengadaan Barang dan Jasa Provinsi Lampung berdasarkan ' . ($analytics['legal_basis'] ?? 'PermenPAN-RB No. 14/2017') . '.')) ?>
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <button type="button" onclick="window.print()" class="abt-btn abt-btn--neutral">
                        <i class="fas fa-print"></i> Cetak Dokumen PDF
                    </button>
                </div>
            </div>
        </div>

        <!-- Single-Line Sub-Navigation Cluster Tabs -->
        <div class="evt-gal-controls no-print">
            <div class="evt-view-tabs abt-stat-tabs" role="navigation" aria-label="Klaster Statistik">
                <a href="<?= site_url('statistik') ?>" class="evt-view-tab"><i class="fas fa-chart-pie"></i><span>Semua Data</span></a>
                <a href="<?= site_url('statistik/pembelajaran') ?>" class="evt-view-tab"><i class="fas fa-graduation-cap"></i><span>Pembelajaran</span></a>
                <a href="<?= site_url('statistik/event') ?>" class="evt-view-tab"><i class="far fa-calendar-check"></i><span>Event &amp; Agenda</span></a>
                <a href="<?= site_url('statistik/kompetensi') ?>" class="evt-view-tab"><i class="fas fa-certificate"></i><span>Sertifikat</span></a>
                <a href="<?= site_url('statistik/survei-kepuasan') ?>" class="evt-view-tab active"><i class="fas fa-star"></i><span>Survei IKM</span></a>
            </div>
        </div>

        <!-- Stage Folio Hero Score -->
        <div class="evt-stage abt-stage mb-4">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-7 abt-folio__main">
                    <div class="lp-eyebrow">
                        <i class="fas fa-balance-scale"></i>
                        <span><?= esc($analytics['legal_basis'] ?? 'PermenPAN-RB No. 14/2017') ?></span>
                        <span class="sep">&middot;</span>
                        <span class="lp-eyebrow__tag">Data Real-Time Terverifikasi</span>
                    </div>
                    <h2 class="abt-folio__title">Indeks Kepuasan Masyarakat Biro PBJ Provinsi Lampung</h2>
                    <p class="abt-folio__sub">
                        Pengukuran dihimpun secara berkelanjutan dari Penyedia Barang/Jasa, PPK, Pokja Pemilihan, APIP, serta ASN Perangkat Daerah.
                    </p>
                    <div class="d-flex flex-wrap gap-2 no-print">
                        <button type="button" class="abt-btn abt-btn--primary" data-bs-toggle="modal" data-bs-target="#modalSurveyKepuasan">
                            <i class="fas fa-edit"></i> Isi Survei Kepuasan (1 Menit)
                        </button>
                        <a href="#tabel-panrb" class="abt-btn abt-btn--soft">
                            <i class="fas fa-table"></i> Rincian 4 Unsur Layanan
                        </a>
                    </div>
                </div>

                <div class="col-lg-5 abt-folio__aside">
                    <div class="abt-seal-box">
                        <span class="abt-seal-box__ico"><i class="fas fa-medal"></i></span>
                        <div class="min-w-0">
                            <span class="abt-seal-box__title">Nilai Konversi IKM: <?= $totalResp > 0 ? number_format($ikmKonversi, 2) : '0.00' ?> / 100</span>
                            <span class="abt-seal-box__meta">Mutu <?= esc($pred['grade']) ?> (<?= esc($pred['label']) ?>) &middot; Skala 5: <?= number_format($avgOverall, 2) ?></span>
                        </div>
                    </div>
                    <div class="abt-meta-list bg-white p-3 rounded-3 border">
                        <div class="abt-meta-row"><span>Total Responden</span><strong><?= number_format($totalResp, 0, ',', '.') ?> Orang</strong></div>
                        <div class="abt-meta-row"><span>Tingkat Rekomendasi</span><strong><?= number_format($recPct, 1) ?>% Puas</strong></div>
                        <div class="abt-meta-row"><span>Periode Evaluasi</span><strong><?= esc($evaluatedAt) ?></strong></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 KEY KPI METRICS -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: #eff6ff; color: #0c5aa6;"><i class="fas fa-chart-line"></i></div>
                        <div class="abt-kpi-card__num"><?= number_format($ikmKonversi, 2) ?></div>
                        <div class="abt-kpi-card__lbl">Konversi IKM (25–100)</div>
                    </div>
                    <small class="text-muted font-monospace" style="font-size: 11px;">NRR: <?= number_format($nrrTertimbang, 3) ?></small>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: #dcfce7; color: #15803d;"><i class="fas fa-certificate"></i></div>
                        <div class="abt-kpi-card__num"><?= esc($pred['label']) ?></div>
                        <div class="abt-kpi-card__lbl">Mutu Pelayanan Publik</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--green align-self-start">Kategori <?= esc($pred['grade']) ?></span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-users"></i></div>
                        <div class="abt-kpi-card__num"><?= number_format($totalResp, 0, ',', '.') ?></div>
                        <div class="abt-kpi-card__lbl">Total Responden</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--blue align-self-start">Multi-Stakeholder</span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card abt-kpi-card--navy">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24;"><i class="fas fa-thumbs-up"></i></div>
                        <div class="abt-kpi-card__num"><?= number_format($recPct, 1) ?>%</div>
                        <div class="abt-kpi-card__lbl">Tingkat Rekomendasi</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--amber align-self-start">NPS Layanan</span>
                </div>
            </div>
        </div>

        <!-- TABEL REKAPITULASI PERMENPAN-RB 14/2017 -->
        <div class="evt-d-card evt-d-card--compact mb-4 p-0 overflow-hidden" id="tabel-panrb">
            <div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white">
                <div>
                    <h2 class="evt-d-section-title mb-1"><span class="ico"><i class="fas fa-table-list"></i></span><span>Rekapitulasi Unsur Pelayanan (PermenPAN-RB 14/2017)</span></h2>
                    <p class="small text-muted mb-0">Rincian Nilai Rata-Rata (NRR), bobot tertimbang, dan konversi mutu unsur.</p>
                </div>
                <span class="evt-d-pill evt-d-pill--slate font-monospace">IKM = &Sigma; NRR Tertimbang &times; 25</span>
            </div>
            <div class="table-responsive">
                <table class="table panrb-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center ps-3">Kode</th>
                            <th>Unsur Pelayanan</th>
                            <th class="text-center">NRR (5)</th>
                            <th class="text-center">NRR (4)</th>
                            <th class="text-center">Bobot</th>
                            <th class="text-center">Tertimbang</th>
                            <th class="text-center pe-3">Mutu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($panrbElements)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">Data unsur pelayanan belum tersedia.</td></tr>
                        <?php else: foreach ($panrbElements as $elem): $isAct = (bool) ($elem['is_active'] ?? true); ?>
                            <tr class="<?= $isAct ? '' : 'opacity-50' ?>">
                                <td class="text-center ps-3"><span class="badge bg-primary text-white font-monospace"><?= esc($elem['code']) ?></span></td>
                                <td>
                                    <div class="fw-bold text-dark" style="font-size: 13.5px;"><?= esc($elem['name']) ?></div>
                                    <small class="text-muted"><?= esc($elem['description']) ?></small>
                                </td>
                                <td class="text-center font-monospace fw-bold"><?= $isAct ? number_format((float) ($elem['nrr'] ?? 0), 2) : '-' ?></td>
                                <td class="text-center font-monospace fw-bold text-primary"><?= $isAct ? number_format((float) ($elem['nrr_4'] ?? 0), 2) : '-' ?></td>
                                <td class="text-center font-monospace small"><?= number_format((float) ($elem['weight_pct'] ?? 0), 1) ?>%</td>
                                <td class="text-center font-monospace fw-bold text-success"><?= $isAct ? number_format((float) ($elem['nrr_tertimbang'] ?? 0), 3) : '-' ?></td>
                                <td class="text-center pe-3">
                                    <span class="evt-d-pill <?= $isAct ? 'evt-d-pill--green' : 'evt-d-pill--slate' ?>">
                                        <?= $isAct ? 'Kategori ' . esc($elem['performance'] ?? '-') : 'Nonaktif' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="5" class="text-end ps-3">Nilai Konversi IKM (Total Tertimbang &times; 25):</td>
                            <td class="text-center font-monospace text-primary fs-5"><?= number_format($ikmKonversi, 2) ?></td>
                            <td class="text-center pe-3"><span class="evt-d-pill evt-d-pill--blue"><?= esc($pred['grade']) ?> (<?= esc($pred['label']) ?>)</span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- INTERACTIVE CHARTS -->
        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-lg-7">
                <div class="evt-d-card evt-d-card--compact h-100">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <h3 class="evt-d-section-title mb-0"><span class="ico"><i class="fas fa-chart-area"></i></span><span>Tren Capaian IKM (<?= date('Y') ?>)</span></h3>
                        <span class="evt-d-pill evt-d-pill--green">Target &ge; 88.31</span>
                    </div>
                    <div id="chartQuarterlyTrend" style="min-height: 280px;"></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="evt-d-card evt-d-card--compact h-100">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <h3 class="evt-d-section-title mb-0"><span class="ico"><i class="fas fa-spider"></i></span><span>Radar Dimensi Mutu</span></h3>
                        <span class="evt-d-pill evt-d-pill--amber">Skala 100%</span>
                    </div>
                    <div id="chartAspectRadar" style="min-height: 280px;"></div>
                </div>
            </div>
        </div>

        <!-- STAKEHOLDER DONUT & STAR DISTRIBUTION -->
        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-lg-6">
                <div class="evt-d-card evt-d-card--compact h-100">
                    <h3 class="evt-d-section-title mb-3"><span class="ico"><i class="fas fa-users-cog"></i></span><span>Komposisi Pemangku Kepentingan</span></h3>
                    <div class="row align-items-center g-2">
                        <div class="col-sm-6"><div id="chartRolesDonut" style="min-height: 220px;"></div></div>
                        <div class="col-sm-6">
                            <?php if (empty($roles)): ?>
                                <p class="small text-muted text-center mb-0">Belum ada data responden.</p>
                            <?php else: ?>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($roles as $r): ?>
                                        <div class="abt-meta-row py-1">
                                            <span><i class="fas fa-circle me-1" style="color: <?= esc($r['color'], 'attr') ?>; font-size: 9px;"></i> <?= esc($r['name']) ?></span>
                                            <strong class="font-monospace"><?= esc($r['pct']) ?>% (<?= number_format((int) $r['count']) ?>)</strong>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="evt-d-card evt-d-card--compact h-100">
                    <h3 class="evt-d-section-title mb-3"><span class="ico"><i class="fas fa-star"></i></span><span>Sebaran Rating Kepuasan</span></h3>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($stars as $sVal): ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-center small mb-1">
                                    <span><strong class="text-warning"><?= str_repeat('★', (int) $sVal['stars']) ?></strong> <?= esc($sVal['label']) ?></span>
                                    <span class="font-monospace fw-bold"><?= esc($sVal['pct']) ?>% (<?= number_format((int) $sVal['count']) ?>)</span>
                                </div>
                                <div class="progress" style="height: 8px; border-radius: 999px; background: #f1f5f9;">
                                    <div class="progress-bar bg-warning" style="width: <?= esc($sVal['pct'], 'attr') ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- MATRIKS KONVERSI & ULASAN PUBLIK -->
        <div class="evt-d-card evt-d-card--compact mb-4 p-0 overflow-hidden">
            <div class="p-3 p-md-4 border-bottom">
                <h3 class="evt-d-section-title mb-0"><span class="ico"><i class="fas fa-balance-scale"></i></span><span>Matriks Interpretasi Mutu IKM (PermenPAN-RB 14/2017)</span></h3>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead class="table-light">
                        <tr>
                            <th>Nilai Persepsi</th>
                            <th>Interval IKM</th>
                            <th>Skala 4</th>
                            <th>Mutu</th>
                            <th>Kinerja Unit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($benchmarks as $bm): $isCur = ($pred['grade'] === $bm['grade']); ?>
                            <tr class="<?= $isCur ? 'table-warning fw-bold' : '' ?>">
                                <td class="font-monospace"><?= esc($bm['grade'] === 'A' ? '4' : ($bm['grade'] === 'B' ? '3' : ($bm['grade'] === 'C' ? '2' : '1'))) ?></td>
                                <td class="font-monospace fw-bold"><?= esc($bm['range_interval']) ?></td>
                                <td class="font-monospace text-muted"><?= esc($bm['scale_4']) ?></td>
                                <td><span class="evt-d-pill evt-d-pill--blue">Mutu <?= esc($bm['grade']) ?></span></td>
                                <td><?= esc($bm['label']) ?><?php if ($isCur): ?> <span class="badge bg-primary text-white ms-1">SAAT INI</span><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ASPIRASI PUBLIK -->
        <div class="evt-d-card evt-d-card--compact mb-4" id="feedbackList">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h3 class="evt-d-section-title mb-0"><span class="ico"><i class="fas fa-comments"></i></span><span>Aspirasi &amp; Ulasan Publik Terverifikasi</span></h3>
                <button type="button" class="abt-btn abt-btn--sm abt-btn--soft no-print" data-bs-toggle="modal" data-bs-target="#modalSurveyKepuasan">
                    <i class="fas fa-plus"></i> Tulis Ulasan
                </button>
            </div>
            <?php if (empty($feedbacks)): ?>
                <p class="text-muted small mb-0">Belum ada ulasan publik yang dipublikasikan.</p>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($feedbacks as $fb): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="abt-info-card">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-warning small"><?= str_repeat('★', (int) ($fb['rating'] ?? 5)) ?></span>
                                    <span class="evt-d-pill evt-d-pill--slate font-monospace"><?= esc($fb['ticket']) ?></span>
                                </div>
                                <p class="small text-dark mb-3 flex-grow-1" style="line-height: 1.55;">&ldquo;<?= esc($fb['feedback']) ?>&rdquo;</p>
                                <div class="pt-2 border-top small">
                                    <strong class="d-block text-dark"><?= esc($fb['name']) ?></strong>
                                    <span class="text-muted"><?= esc($fb['institution']) ?> &middot; <?= esc($fb['date']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- CTA BANNER -->
        <div class="berita-cta no-print">
            <div class="berita-cta__content">
                <span class="berita-cta__badge"><i class="fas fa-heart"></i> <?= esc(! empty($srvBanner['cta_badge']) ? $srvBanner['cta_badge'] : 'Partisipasi Publik Aktif') ?></span>
                <h2 class="berita-cta__title"><?= esc(! empty($srvBanner['cta_title']) ? $srvBanner['cta_title'] : 'Suara Anda Kunci Kemajuan Layanan PBJ Lampung') ?></h2>
                <p class="berita-cta__desc mb-0"><?= esc(! empty($srvBanner['cta_lead']) ? $srvBanner['cta_lead'] : 'Sampaikan penilaian objektif Anda dalam 1 menit melalui formulir Survei Kepuasan Masyarakat.') ?></p>
            </div>
            <div class="berita-cta__actions">
                <button type="button" class="berita-cta__btn berita-cta__btn--primary" data-bs-toggle="modal" data-bs-target="#modalSurveyKepuasan">
                    <i class="fas fa-edit"></i> Buka Formulir Survei
                </button>
            </div>
        </div>

    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script src="<?= base_url('assets/main/js/lib/apexcharts.min.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const quarterlyData = <?= json_encode($quarterlyTrends) ?>;
    const panrbData = <?= json_encode($panrbElements) ?>;
    const rolesData = <?= json_encode($roles) ?>;
    if (typeof ApexCharts === 'undefined') return;

    const trendEl = document.getElementById('chartQuarterlyTrend');
    if (trendEl) {
        if (Array.isArray(quarterlyData) && quarterlyData.length > 0) {
            new ApexCharts(trendEl, {
                series: [{ name: 'Skor IKM', type: 'area', data: quarterlyData.map(i => parseFloat(i.pct || 0)) }],
                chart: { height: 280, type: 'area', toolbar: { show: false } },
                colors: ['#0c5aa6'],
                stroke: { curve: 'smooth', width: 3 },
                xaxis: { categories: quarterlyData.map(i => i.period || 'Periode') },
                yaxis: { min: 25, max: 100 }
            }).render();
        } else {
            trendEl.innerHTML = '<div class="text-center text-muted py-5 small">Belum ada data tren triwulan IKM.</div>';
        }
    }

    const radarEl = document.getElementById('chartAspectRadar');
    if (radarEl) {
        const activeElems = panrbData ? Object.values(panrbData).filter(el => el && el.is_active !== false) : [];
        if (<?= (int) $totalResp ?> > 0 && activeElems.length >= 3) {
            new ApexCharts(radarEl, {
                series: [{ name: 'Mutu (%)', data: activeElems.map(el => parseFloat(((parseFloat(el.nrr_4 || 0) / 4) * 100).toFixed(1))) }],
                chart: { height: 280, type: 'radar', toolbar: { show: false } },
                colors: ['#f59e0b'],
                yaxis: { show: false, min: 0, max: 100 },
                xaxis: { categories: activeElems.map(el => (el.code || '') + ': ' + (el.short_label || el.name || 'Aspek')) }
            }).render();
        } else {
            radarEl.innerHTML = '<div class="text-center text-muted py-5 small">Data aspek belum cukup untuk grafik radar.</div>';
        }
    }

    const donutEl = document.getElementById('chartRolesDonut');
    if (donutEl) {
        if (Array.isArray(rolesData) && rolesData.length > 0) {
            new ApexCharts(donutEl, {
                series: rolesData.map(r => parseInt(r.count || 0, 10)),
                labels: rolesData.map(r => r.name || 'Pengguna'),
                chart: { height: 220, type: 'donut' },
                colors: ['#0c5aa6', '#f59e0b', '#10b981', '#6366f1', '#ec4899'],
                legend: { show: false },
                dataLabels: { enabled: false }
            }).render();
        } else {
            donutEl.innerHTML = '<div class="text-center text-muted py-4 small">Belum ada data komposisi responden.</div>';
        }
    }
});
</script>
<?= $this->endSection() ?>
