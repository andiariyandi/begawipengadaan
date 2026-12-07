<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-about.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-about.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-about.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$stats        = $stats ?? [];
$ikmAnalytics = $ikmAnalytics ?? [];
$activeTab    = (string) ($activeTab ?? 'all');

$kpiIkmTotal = (int) ($ikmAnalytics['total_responses'] ?? 0);
$kpiIkmAvg   = (float) ($ikmAnalytics['avg_overall'] ?? 0);
?>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact abt-main-section" id="statistik-portal-section">
    <div class="container">

        <!-- Editorial Header (Auto-collapses on < 768px) -->
        <div class="evt-gal-head evt-gal-head--compact">
            <nav class="news-detail-breadcrumb-clean mb-1" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <span class="current">Statistik Publik</span>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-8">
                    <?php $statBanner = \App\Services\Landing\LandingChromeService::getPageBanner('statistics'); ?>
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <h1 class="evt-gal-head__title">
                            <?= ! empty($statBanner['hero_title']) ? strip_tags((string) $statBanner['hero_title'], '<span><br><strong><em>') : 'Statistik &amp; Data Terbuka <span>PBJ Lampung</span>' ?>
                        </h1>
                        <span class="evt-gal-head__count">
                            <span class="evt-dot is-green"></span>
                            Terintegrasi Real-Time
                        </span>
                    </div>
                    <p class="evt-gal-head__lead mb-0">
                        <?= esc(! empty($statBanner['hero_subtitle']) ? $statBanner['hero_subtitle'] : 'Transparansi capaian pembelajaran, kepatuhan regulasi hukum, partisipasi agenda pembinaan, survei kepuasan masyarakat (IKM), dan sertifikat kelulusan.') ?>
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= site_url('statistik/survei-kepuasan') ?>" class="abt-btn abt-btn--amber">
                        <i class="fas fa-award"></i> Lihat Laporan IKM Resmi
                    </a>
                </div>
            </div>
        </div>

        <!-- Single-Line Sub-Navigation Cluster Tabs -->
        <div class="evt-gal-controls">
            <div class="evt-view-tabs abt-stat-tabs" role="navigation" aria-label="Klaster Statistik Publik">
                <a href="<?= site_url('statistik') ?>" class="evt-view-tab <?= $activeTab === 'all' ? 'active' : '' ?>">
                    <i class="fas fa-chart-pie"></i><span>Semua Data</span>
                </a>
                <a href="<?= site_url('statistik/pembelajaran') ?>" class="evt-view-tab <?= $activeTab === 'learning' ? 'active' : '' ?>">
                    <i class="fas fa-graduation-cap"></i><span>Pembelajaran</span>
                </a>
                <a href="<?= site_url('statistik/event') ?>" class="evt-view-tab <?= $activeTab === 'events' ? 'active' : '' ?>">
                    <i class="far fa-calendar-check"></i><span>Event &amp; Agenda</span>
                </a>
                <a href="<?= site_url('statistik/kompetensi') ?>" class="evt-view-tab <?= $activeTab === 'competency' ? 'active' : '' ?>">
                    <i class="fas fa-certificate"></i><span>Sertifikat</span>
                </a>
                <a href="<?= site_url('statistik/survei-kepuasan') ?>" class="evt-view-tab">
                    <i class="fas fa-star"></i><span>Survei IKM</span>
                </a>
            </div>
        </div>

        <!-- 6 GRAND KPI METRICS -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="abt-kpi-card">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-balance-scale"></i></div>
                        <div class="abt-kpi-card__num"><?= number_format((int) ($stats['regulations'] ?? 0)) ?></div>
                        <div class="abt-kpi-card__lbl">Regulasi PBJ</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--green align-self-start"><?= (int) ($stats['reg_active'] ?? 0) ?> Berlaku</span>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="abt-kpi-card">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: #ede9fe; color: #7c3aed;"><i class="fas fa-graduation-cap"></i></div>
                        <div class="abt-kpi-card__num"><?= number_format((int) ($stats['courses'] ?? 0)) ?></div>
                        <div class="abt-kpi-card__lbl">Course PBJ</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--blue align-self-start">Terstruktur</span>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="abt-kpi-card">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: #dcfce7; color: #16a34a;"><i class="fas fa-chalkboard-teacher"></i></div>
                        <div class="abt-kpi-card__num"><?= number_format((int) ($stats['classes'] ?? 0)) ?></div>
                        <div class="abt-kpi-card__lbl">Kelas &amp; Batch</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--green align-self-start">Terjadwal</span>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="abt-kpi-card">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: #fef3c7; color: #d97706;"><i class="far fa-calendar-alt"></i></div>
                        <div class="abt-kpi-card__num"><?= number_format((int) ($stats['events'] ?? 0)) ?></div>
                        <div class="abt-kpi-card__lbl">Event Pembinaan</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--amber align-self-start"><?= (int) ($stats['event_online'] ?? 0) ?> Daring</span>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="abt-kpi-card">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: #fce7f3; color: #db2777;"><i class="fas fa-certificate"></i></div>
                        <div class="abt-kpi-card__num"><?= number_format((int) ($stats['certificates'] ?? 0)) ?></div>
                        <div class="abt-kpi-card__lbl">Sertifikat Digital</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--slate align-self-start">SHA-256 QR</span>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="abt-kpi-card abt-kpi-card--navy">
                    <div>
                        <div class="abt-kpi-card__ico" style="background: rgba(245, 158, 11, 0.22); color: #fbbf24;"><i class="fas fa-award"></i></div>
                        <div class="abt-kpi-card__num"><?= $kpiIkmTotal > 0 ? number_format($kpiIkmAvg, 2) : '0.00' ?> <span style="font-size: 13px; font-weight: 500; opacity: 0.75;">/ 5.0</span></div>
                        <div class="abt-kpi-card__lbl">Mutu IKM Publik</div>
                    </div>
                    <span class="evt-d-pill evt-d-pill--amber align-self-start">
                        <?= $kpiIkmTotal > 0 ? esc($ikmAnalytics['predicate']['label'] ?? 'Sangat Baik') : 'Belum Ada Data' ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- 2-COLUMN CLUSTER PANELS + INSIGHT SIDEBAR -->
        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-lg-8">

                <?php if ($activeTab === 'all' || $activeTab === 'learning'): ?>
                    <div class="evt-d-card evt-d-card--compact mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="evt-d-section-title mb-0">
                                <span class="ico"><i class="fas fa-graduation-cap"></i></span>
                                <span>Capaian Kurikulum &amp; Arena Belajar PBJ</span>
                            </h2>
                            <a href="<?= site_url('arena-belajar') ?>" class="abt-btn abt-btn--sm abt-btn--soft">Buka Arena Belajar <i class="fas fa-arrow-right"></i></a>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <div class="evt-d-checkitem text-center justify-content-center flex-column align-items-center">
                                    <span class="small text-muted fw-semibold">Tingkat Dasar (Basic)</span>
                                    <strong class="fs-5 text-primary"><?= (int) ($stats['course_basic'] ?? 0) ?> Course</strong>
                                    <small class="text-muted">Pengantar &amp; Etika PBJ</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="evt-d-checkitem text-center justify-content-center flex-column align-items-center">
                                    <span class="small text-muted fw-semibold">Menengah (Intermediate)</span>
                                    <strong class="fs-5 text-warning-emphasis"><?= (int) ($stats['course_intermediate'] ?? 0) ?> Course</strong>
                                    <small class="text-muted">HPS, KAK &amp; Pemilihan</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="evt-d-checkitem text-center justify-content-center flex-column align-items-center">
                                    <span class="small text-muted fw-semibold">Lanjutan (Advanced)</span>
                                    <strong class="fs-5 text-success"><?= (int) ($stats['course_advanced'] ?? 0) ?> Course</strong>
                                    <small class="text-muted">Kontrak Kritis &amp; Mitigasi</small>
                                </div>
                            </div>
                        </div>

                        <div class="evt-d-checkitem justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-users text-primary"></i>
                                <div>
                                    <strong>Total Peserta Terdaftar di Ekosistem</strong>
                                    <span>ASN, Pejabat Pengadaan, Pokja, Penyedia, &amp; Akademisi</span>
                                </div>
                            </div>
                            <span class="evt-d-pill evt-d-pill--blue"><?= number_format((int) ($stats['users'] ?? 0)) ?> Akun</span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($activeTab === 'all' || $activeTab === 'competency'): ?>
                    <div class="evt-d-card evt-d-card--compact mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="evt-d-section-title mb-0">
                                <span class="ico"><i class="fas fa-balance-scale"></i></span>
                                <span>Hierarki &amp; Status Hukum Regulasi PBJ</span>
                            </h2>
                            <a href="<?= site_url('regulasi') ?>" class="abt-btn abt-btn--sm abt-btn--soft">Telusuri Regulasi <i class="fas fa-arrow-right"></i></a>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-4">
                                <div class="evt-d-checkitem" style="border-left: 3px solid #10b981;">
                                    <i class="fas fa-check-circle text-success"></i>
                                    <div><strong><?= (int) ($stats['reg_active'] ?? 0) ?> Masih Berlaku</strong><span>Norma hukum rujukan operasional</span></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="evt-d-checkitem" style="border-left: 3px solid #f59e0b;">
                                    <i class="fas fa-pen text-warning"></i>
                                    <div><strong><?= (int) ($stats['reg_amended'] ?? 0) ?> Telah Diubah</strong><span>Mengalami addendum norma</span></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="evt-d-checkitem" style="border-left: 3px solid #ef4444;">
                                    <i class="fas fa-archive text-danger"></i>
                                    <div><strong><?= (int) ($stats['reg_revoked'] ?? 0) ?> Dicabut / Usang</strong><span>Arsip sejarah perundangan</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($activeTab === 'all' || $activeTab === 'events'): ?>
                    <div class="evt-d-card evt-d-card--compact mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="evt-d-section-title mb-0">
                                <span class="ico"><i class="far fa-calendar-alt"></i></span>
                                <span>Distribusi Pelaksanaan Event &amp; Pembinaan</span>
                            </h2>
                            <a href="<?= site_url('event') ?>" class="abt-btn abt-btn--sm abt-btn--soft">Buka Event PBJ <i class="fas fa-arrow-right"></i></a>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-4">
                                <div class="evt-d-checkitem text-center justify-content-center flex-column align-items-center">
                                    <span class="evt-d-pill evt-d-pill--green mb-1">Daring (Online)</span>
                                    <strong class="fs-5 text-dark"><?= (int) ($stats['event_online'] ?? 0) ?> Agenda</strong>
                                    <small class="text-muted">Webinar &amp; Sosialisasi</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="evt-d-checkitem text-center justify-content-center flex-column align-items-center">
                                    <span class="evt-d-pill evt-d-pill--blue mb-1">Tatap Muka (Offline)</span>
                                    <strong class="fs-5 text-dark"><?= (int) ($stats['event_offline'] ?? 0) ?> Agenda</strong>
                                    <small class="text-muted">Bimtek &amp; Lokakarya</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="evt-d-checkitem text-center justify-content-center flex-column align-items-center">
                                    <span class="evt-d-pill evt-d-pill--amber mb-1">Campuran (Hybrid)</span>
                                    <strong class="fs-5 text-dark"><?= (int) ($stats['event_hybrid'] ?? 0) ?> Agenda</strong>
                                    <small class="text-muted">Rapat Koordinasi Terpadu</small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <!-- Right Sidebar -->
            <div class="col-lg-4">
                <aside class="evt-d-side">
                    <div class="evt-sideblock">
                        <div class="abt-seal-box mb-3">
                            <span class="abt-seal-box__ico"><i class="fas fa-star"></i></span>
                            <div>
                                <span class="abt-seal-box__title">Indeks Kepuasan Masyarakat</span>
                                <span class="abt-seal-box__meta">PermenPAN-RB No. 14/2017</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-light border mb-3">
                            <div>
                                <div class="fs-3 fw-bold text-primary"><?= $kpiIkmTotal > 0 ? number_format($kpiIkmAvg, 2) : '0.00' ?></div>
                                <div class="small text-muted">Mutu: <?= esc($ikmAnalytics['predicate']['label'] ?? 'Belum Ada Penilaian') ?></div>
                            </div>
                            <div class="text-warning"><?= $kpiIkmTotal > 0 ? str_repeat('★', (int) round($kpiIkmAvg)) . str_repeat('☆', 5 - (int) round($kpiIkmAvg)) : '☆☆☆☆☆' ?></div>
                        </div>
                        <a href="<?= site_url('statistik/survei-kepuasan') ?>" class="abt-btn abt-btn--amber abt-btn--full">
                            <i class="fas fa-chart-line"></i> Buka Rincian Survei IKM
                        </a>
                    </div>

                    <div class="evt-sideblock">
                        <h3 class="evt-sideblock__title"><i class="fas fa-shield-alt text-primary"></i> Verifikasi Sertifikat</h3>
                        <p class="small text-muted mb-3">Periksa keaslian sertifikat pelatihan &amp; event berbasis SHA-256 secara real-time.</p>
                        <a href="<?= site_url('verifikasi-sertifikat') ?>" class="abt-btn abt-btn--sm abt-btn--soft abt-btn--full">
                            <i class="fas fa-qrcode"></i> Verifikasi Sekarang
                        </a>
                    </div>

                    <div class="evt-sideblock">
                        <h3 class="evt-sideblock__title"><i class="fas fa-headset text-success"></i> Helpdesk &amp; Konsultasi</h3>
                        <p class="small text-muted mb-3">Butuh pendampingan SPSE, e-Katalog, atau informasi kegiatan pembinaan?</p>
                        <a href="<?= site_url('kontak') ?>" class="abt-btn abt-btn--sm abt-btn--neutral abt-btn--full">
                            <i class="fab fa-whatsapp text-success"></i> Hubungi Helpdesk LPSE
                        </a>
                    </div>
                </aside>
            </div>
        </div>

        <!-- Bottom CTA -->
        <?php
        $statPUrl = ! empty($statBanner['cta_primary_btn_url']) ? (string) $statBanner['cta_primary_btn_url'] : 'arena-belajar';
        $statSUrl = ! empty($statBanner['cta_secondary_btn_url']) ? (string) $statBanner['cta_secondary_btn_url'] : 'regulasi';
        ?>
        <div class="berita-cta">
            <div class="berita-cta__content">
                <span class="berita-cta__badge"><i class="fas fa-eye"></i> <?= esc(! empty($statBanner['cta_badge']) ? $statBanner['cta_badge'] : 'Keterbukaan Informasi Publik') ?></span>
                <h2 class="berita-cta__title"><?= esc(! empty($statBanner['cta_title']) ? $statBanner['cta_title'] : 'Mewujudkan Pengadaan Berintegritas & Berdampak') ?></h2>
                <p class="berita-cta__desc mb-0"><?= esc(! empty($statBanner['cta_lead']) ? $statBanner['cta_lead'] : 'Data dihimpun secara objektif untuk memastikan transparansi dan peningkatan kapabilitas pengadaan barang/jasa di Provinsi Lampung.') ?></p>
            </div>
            <div class="berita-cta__actions">
                <a href="<?= esc(str_starts_with($statPUrl, 'http') ? $statPUrl : site_url(ltrim($statPUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--primary"><i class="fas fa-graduation-cap"></i> <?= esc(! empty($statBanner['cta_primary_btn_text']) ? $statBanner['cta_primary_btn_text'] : 'Buka Arena Belajar') ?></a>
                <a href="<?= esc(str_starts_with($statSUrl, 'http') ? $statSUrl : site_url(ltrim($statSUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--outline"><i class="fas fa-balance-scale"></i> <?= esc(! empty($statBanner['cta_secondary_btn_text']) ? $statBanner['cta_secondary_btn_text'] : 'Regulasi PBJ') ?></a>
            </div>
        </div>

    </div>
</section>

<?= $this->endSection() ?>
