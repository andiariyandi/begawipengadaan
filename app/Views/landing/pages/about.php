<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-about.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-about.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-about.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$stats = $stats ?? [];
$featureHighlights = $featureHighlights ?? [];

$abtLogo = setting('organization.logo_url');
$abtLogoSrc = ! empty($abtLogo)
    ? (str_starts_with((string) $abtLogo, 'http') ? (string) $abtLogo : base_url(ltrim((string) $abtLogo, '/')))
    : base_url('assets/main/images/resources/logo-4.png');

$missionItems = setting('vision_mission.mission_items');
$missions = [];
if (! empty($missionItems)) {
    $decoded = json_decode((string) $missionItems, true);
    $missions = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode("\n", (string) $missionItems)));
}
if (empty($missions)) {
    $missionRaw = setting('organization.mission', '');
    if (! empty($missionRaw)) {
        $missions = array_filter(array_map('trim', explode("\n", (string) $missionRaw)));
    }
}
if (empty($missions)) {
    $missions = [
        'Peningkatan Pengetahuan Berkelanjutan: Mengembangkan wawasan dan kapasitas SDM PBJ melalui Arena Belajar digital, bimbingan teknis, dan sertifikat kelulusan resmi.',
        'Penguatan Tata Kelola & Advokasi: Memberikan layanan pembinaan, pendampingan hukum, dan mitigasi risiko pengadaan bagi seluruh OPD.',
        'Akselerasi E-Purchasing & UMKM: Mengoptimalkan E-Katalog Lokal Lampung dan Toko Daring guna menyerap produk dalam negeri (P3DN).',
        'Pusat Literasi & Regulasi Terbuka: Menjamin kemudahan akses regulasi, standar dokumen, dan telaah hukum melalui Bunga Rampai.',
        'Government Intelligence PBJ: Mengintegrasikan data pengadaan untuk pelaporan analitik dan pengambilan keputusan pimpinan.',
    ];
}

$aboutPillars = array_values(array_filter($featureHighlights, static fn($h) => ($h['section_key'] ?? '') === 'pilar_begawi'));
$aboutPatik   = array_values(array_filter($featureHighlights, static fn($h) => ($h['section_key'] ?? '') === 'budaya_patik'));
?>

<section class="evt-main-section evt-d-section evt-d-section--compact abt-main-section">
    <div class="container">

        <!-- Breadcrumb (Hidden on Mobile < 768px via Event Benchmark) -->
        <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <span class="current">Tentang BegawiPengadaan</span>
        </nav>

        <!-- Clean Event-Aligned Stage Header -->
        <div class="evt-stage abt-stage mb-4">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-7 abt-folio__main">
                    <div class="lp-eyebrow">
                        <i class="fas fa-landmark"></i>
                        <span><?= esc(setting('organization.provincial_unit', 'Pemerintah Provinsi Lampung')) ?></span>
                        <span class="sep">&middot;</span>
                        <span class="lp-eyebrow__tag"><?= esc(setting('organization.institution_level', 'UKPBJ Level Proaktif')) ?></span>
                    </div>

                    <h1 class="abt-folio__title">
                        <?= ! empty($pageBanner['title']) ? strip_tags((string) $pageBanner['title'], '<span><br><strong><em>') : 'Membangun Ekosistem Pengadaan Digital Berintegritas &amp; Berdampak' ?>
                    </h1>
                    <p class="abt-folio__sub">
                        <?= esc($pageBanner['subtitle'] ?? 'BegawiPengadaan merupakan pusat inovasi, pembelajaran digital, regulasi hukum, dan intelijen pengadaan terpadu Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung.') ?>
                    </p>

                    <div class="d-flex flex-wrap gap-2 mt-1">
                        <a href="<?= site_url('arena-belajar') ?>" class="abt-btn abt-btn--primary">
                            <i class="fas fa-graduation-cap"></i> Jelajahi Arena Belajar
                        </a>
                        <a href="<?= site_url('regulasi') ?>" class="abt-btn abt-btn--soft">
                            <i class="fas fa-balance-scale"></i> Repositori Regulasi
                        </a>
                        <a href="<?= site_url('kontak') ?>" class="abt-btn abt-btn--neutral">
                            <i class="fas fa-headset"></i> Hubungi Helpdesk
                        </a>
                    </div>
                </div>

                <div class="col-lg-5 abt-folio__aside">
                    <div class="abt-seal-box">
                        <span class="abt-seal-box__ico"><i class="fas fa-feather-alt"></i></span>
                        <div class="min-w-0">
                            <span class="abt-seal-box__title"><?= esc(setting('organization.institution_level', 'UKPBJ Level Proaktif')) ?></span>
                            <span class="abt-seal-box__meta"><?= esc($pageBanner['badge_label'] ?? 'Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung') ?></span>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-white border">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <img src="<?= esc($abtLogoSrc, 'attr') ?>" alt="BegawiPengadaan" style="height: 36px; width: auto; object-fit: contain;">
                            <div class="min-w-0">
                                <strong class="d-block text-dark small">Zona Integritas PBJ</strong>
                                <span class="text-muted" style="font-size: 11.5px;">Profesional · Akuntabel · Transparan</span>
                            </div>
                        </div>
                        <p class="small text-muted mb-0 fst-italic" style="line-height: 1.5;">
                            &ldquo;Pengadaan bukan sekadar membelanjakan anggaran, melainkan instrumen pembangunan yang menggerakkan ekonomi lokal.&rdquo;
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Live KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div class="abt-kpi-card__ico" style="background: #eff6ff; color: #0c5aa6;"><i class="fas fa-balance-scale"></i></div>
                    <div class="abt-kpi-card__num"><?= number_format((int) ($stats['total_regulations'] ?? 0)) ?></div>
                    <div class="abt-kpi-card__lbl mb-0">Regulasi PBJ Terhimpun</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div class="abt-kpi-card__ico" style="background: #ecfdf5; color: #059669;"><i class="fas fa-book-open"></i></div>
                    <div class="abt-kpi-card__num"><?= number_format((int) ($stats['total_courses'] ?? 0)) ?></div>
                    <div class="abt-kpi-card__lbl mb-0">Course Pembelajaran Aktif</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div class="abt-kpi-card__ico" style="background: #fef3c7; color: #d97706;"><i class="fas fa-certificate"></i></div>
                    <div class="abt-kpi-card__num"><?= number_format((int) ($stats['total_certificates'] ?? 0)) ?></div>
                    <div class="abt-kpi-card__lbl mb-0">Sertifikat Resmi Terbit</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card abt-kpi-card--navy">
                    <div class="abt-kpi-card__ico" style="background: rgba(251, 191, 36, 0.2); color: #fbbf24;"><i class="fas fa-users"></i></div>
                    <div class="abt-kpi-card__num"><?= number_format((int) ($stats['total_users'] ?? 0)) ?></div>
                    <div class="abt-kpi-card__lbl mb-0">Pengguna Ekosistem PBJ</div>
                </div>
            </div>
        </div>

        <!-- Filosofi & Visi-Misi -->
        <div class="row g-3 g-lg-4 mb-4" id="visi-misi">
            <div class="col-lg-5">
                <div class="evt-d-card evt-d-card--compact h-100">
                    <h2 class="evt-d-section-title mb-2">
                        <span class="ico"><i class="fas fa-feather-alt"></i></span>
                        <span>Filosofi &ldquo;Begawi&rdquo; &amp; Visi</span>
                    </h2>
                    <div class="evt-d-prose mb-3">
                        <p><?= nl2br(esc(setting('organization.philosophy', "Kata \"Begawi\" berakar dari kearifan budaya Lampung yang mencerminkan etos kerja luhur, bergotong-royong, dan mengabdi dengan penuh kehormatan."))) ?></p>
                    </div>
                    <div class="evt-d-checkitem mb-0" style="border-left: 3px solid #f59e0b;">
                        <i class="fas fa-eye text-warning"></i>
                        <div>
                            <strong>Visi Utama UKPBJ Lampung</strong>
                            <span>&ldquo;<?= esc(setting('organization.vision', 'Terwujudnya Tata Kelola Pengadaan Barang dan Jasa Pemerintah Provinsi Lampung yang Profesional, Transparan, Akuntabel, dan Inklusif.')) ?>&rdquo;</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="evt-d-card evt-d-card--compact h-100">
                    <h2 class="evt-d-section-title mb-3">
                        <span class="ico"><i class="fas fa-tasks"></i></span>
                        <span>Misi Strategis 2024–2029</span>
                    </h2>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($missions as $mIdx => $m):
                            $parts = explode(':', $m, 2);
                        ?>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-check-circle text-success"></i>
                                <div>
                                    <?php if (count($parts) === 2): ?>
                                        <strong><?= esc(trim($parts[0])) ?></strong>
                                        <span><?= esc(trim($parts[1])) ?></span>
                                    <?php else: ?>
                                        <span><?= esc($m) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5 Pilar Ekosistem BegawiPengadaan -->
        <div class="evt-d-card evt-d-card--compact mb-4" id="pilar">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="evt-d-section-title mb-0">
                    <span class="ico"><i class="fas fa-cubes"></i></span>
                    <span>Pilar Layanan Ekosistem BegawiPengadaan</span>
                </h2>
                <span class="lp-eyebrow mb-0">Terintegrasi 1 Portal</span>
            </div>

            <div class="row g-3">
                <?php if (! empty($aboutPillars)):
                    foreach ($aboutPillars as $pIdx => $h):
                        $url = ! empty($h['link_url']) ? (str_starts_with((string) $h['link_url'], 'http') ? (string) $h['link_url'] : site_url($h['link_url'])) : site_url('arena-belajar');
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="abt-pillar-card">
                            <div class="abt-pillar-card__top">
                                <span class="abt-pillar-card__ico bg-primary-subtle text-primary">
                                    <iconify-icon icon="<?= esc(! empty($h['icon_class']) ? $h['icon_class'] : 'solar:layers-bold') ?>"></iconify-icon>
                                </span>
                                <span class="abt-pillar-card__num"><?= esc(! empty($h['code']) ? $h['code'] : sprintf('%02d', $pIdx + 1)) ?></span>
                            </div>
                            <h3 class="abt-pillar-card__title"><?= esc($h['title']) ?></h3>
                            <p class="abt-pillar-card__desc"><?= esc($h['description']) ?></p>
                            <a href="<?= esc($url, 'attr') ?>" class="abt-btn abt-btn--sm abt-btn--soft abt-btn--full mt-auto">
                                <?= esc(! empty($h['subtitle']) ? $h['subtitle'] : 'Lihat Layanan') ?> <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; else:
                    $defaultPillars = [
                        ['01', 'fa-graduation-cap', '#eff6ff', '#0c5aa6', 'Arena Belajar LMS', 'Pusat pelatihan berjenjang, kelas interaktif, kuis evaluasi, dan sertifikat kelulusan resmi.', 'arena-belajar', 'Buka Arena Belajar'],
                        ['02', 'fa-book-open', '#fef3c7', '#d97706', 'Bunga Rampai PBJ', 'Repositori artikel kajian, multimedia edukasi, studi kasus lapangan, template dokumen, dan FAQ.', 'bunga-rampai', 'Akses Bunga Rampai'],
                        ['03', 'fa-balance-scale', '#e0f2fe', '#0284c7', 'DIREL PBJ (Direktori Regulasi PBJ)', 'Kompilasi Perpres, PerLKPP, Perda, dan Pergub dengan riwayat versi & status hukum.', 'regulasi', 'Buka DIREL PBJ'],
                        ['04', 'fa-certificate', '#dcfce7', '#15803d', 'Verifikasi Sertifikat', 'Pembuktian keabsahan sertifikat berbasis kriptografi SHA-256 dan QR-Code anti-pemalsuan.', 'verifikasi-sertifikat', 'Verifikasi Sertifikat'],
                        ['05', 'fa-chart-pie', '#f3e8ff', '#7e22ce', 'Statistik & IKM Publik', 'Data terbuka partisipasi pembelajaran, regulasi, serta Indeks Kepuasan Masyarakat real-time.', 'statistik', 'Lihat Statistik'],
                    ];
                    foreach ($defaultPillars as $dp):
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="abt-pillar-card">
                            <div class="abt-pillar-card__top">
                                <span class="abt-pillar-card__ico" style="background: <?= $dp[2] ?>; color: <?= $dp[3] ?>;"><i class="fas <?= $dp[1] ?>"></i></span>
                                <span class="abt-pillar-card__num"><?= $dp[0] ?></span>
                            </div>
                            <h3 class="abt-pillar-card__title"><?= esc($dp[4]) ?></h3>
                            <p class="abt-pillar-card__desc"><?= esc($dp[5]) ?></p>
                            <a href="<?= site_url($dp[6]) ?>" class="abt-btn abt-btn--sm abt-btn--soft abt-btn--full mt-auto">
                                <?= esc($dp[7]) ?> <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Budaya Kerja PATIK & Struktur Organisasi -->
        <div class="row g-3 g-lg-4 mb-4" id="struktur">
            <div class="col-lg-6">
                <div class="evt-d-card evt-d-card--compact h-100">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="evt-d-section-title mb-0">
                            <span class="ico"><i class="fas fa-award"></i></span>
                            <span>Budaya Kerja P-A-T-I-K</span>
                        </h2>
                        <span class="lp-eyebrow lp-eyebrow--amber mb-0 font-monospace">#BegawiPATIK</span>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <?php if (! empty($aboutPatik)):
                            foreach ($aboutPatik as $pth):
                                $letter = ! empty($pth['code']) ? $pth['code'] : mb_substr($pth['title'], 0, 1);
                        ?>
                            <div class="abt-patik-card">
                                <span class="abt-patik-letter"><?= esc($letter) ?></span>
                                <div>
                                    <h3 class="abt-patik-title"><?= esc($pth['title']) ?></h3>
                                    <p class="abt-patik-desc"><?= esc($pth['description']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; else:
                            $patikDefaults = [
                                ['P', 'Profesional', 'Bekerja berlandaskan keahlian teknis, regulasi, dan kepatuhan SOP pengadaan.'],
                                ['A', 'Akuntabel', 'Setiap proses dapat dipertanggungjawabkan secara hukum dan keterbukaan informasi.'],
                                ['T', 'Transparan', 'Akses informasi jelas, adil, dan tidak diskriminatif bagi penyedia & masyarakat.'],
                                ['I', 'Integritas', 'Menolak segala bentuk suap, gratifikasi, dan konflik kepentingan pengadaan.'],
                                ['K', 'Kolaboratif', 'Sinergi aktif antar OPD, UKPBJ Lampung, penyedia, akademisi, dan publik.'],
                            ];
                            foreach ($patikDefaults as $pd):
                        ?>
                            <div class="abt-patik-card">
                                <span class="abt-patik-letter"><?= $pd[0] ?></span>
                                <div>
                                    <h3 class="abt-patik-title"><?= $pd[1] ?></h3>
                                    <p class="abt-patik-desc"><?= $pd[2] ?></p>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="evt-d-card evt-d-card--compact h-100">
                    <h2 class="evt-d-section-title mb-3">
                        <span class="ico"><i class="fas fa-sitemap"></i></span>
                        <span>Struktur Biro PBJ &amp; Maklumat</span>
                    </h2>

                    <div class="abt-seal-box mb-3">
                        <span class="abt-seal-box__ico"><i class="fas fa-user-tie"></i></span>
                        <div>
                            <span class="abt-seal-box__title">Kepala Biro Pengadaan Barang dan Jasa</span>
                            <span class="abt-seal-box__meta">Sekretariat Daerah Provinsi Lampung</span>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2 mb-3">
                        <div class="evt-d-checkitem">
                            <i class="fas fa-boxes text-primary"></i>
                            <div><strong>Bagian Pengelolaan PBJ</strong><span>Perencanaan, pemilihan penyedia, pengelolaan kontrak, koordinasi Pokja, &amp; e-purchasing katalog.</span></div>
                        </div>
                        <div class="evt-d-checkitem">
                            <i class="fas fa-gavel text-success"></i>
                            <div><strong>Bagian Pembinaan &amp; Advokasi PBJ</strong><span>Pembinaan SDM pengadaan, pelatihan, pendampingan hukum, &amp; mitigasi risiko PBJ.</span></div>
                        </div>
                        <div class="evt-d-checkitem">
                            <i class="fas fa-network-wired text-warning"></i>
                            <div><strong>Bagian Layanan LPSE</strong><span>Infrastruktur SPSE, verifikasi pelaku usaha, keamanan sistem, &amp; helpdesk teknis.</span></div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border" id="maklumat">
                        <span class="lp-eyebrow lp-eyebrow--amber mb-2">Maklumat Pelayanan Publik</span>
                        <p class="small text-muted fst-italic mb-0" style="line-height: 1.55;">
                            &ldquo;<?= esc(setting('organization.service_pledge', 'Kami menyatakan sanggup menyelenggarakan pelayanan pengadaan yang profesional, transparan, akuntabel, bebas gratifikasi, serta siap menerima sanksi apabila melanggar janji pelayanan.')) ?>&rdquo;
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Unified Bottom CTA -->
        <?php
        $abtPUrl = ! empty($pageBanner['cta_primary_btn_url']) ? (string) $pageBanner['cta_primary_btn_url'] : 'kontak';
        $abtSUrl = ! empty($pageBanner['cta_secondary_btn_url']) ? (string) $pageBanner['cta_secondary_btn_url'] : 'verifikasi-sertifikat';
        ?>
        <div class="berita-cta">
            <div class="berita-cta__content">
                <span class="berita-cta__badge"><i class="fas fa-headset"></i> <?= esc(! empty($pageBanner['cta_badge']) ? $pageBanner['cta_badge'] : 'Layanan Resmi Biro PBJ Lampung') ?></span>
                <h2 class="berita-cta__title"><?= esc(! empty($pageBanner['cta_title']) ? $pageBanner['cta_title'] : 'Butuh Konsultasi atau Cek Keabsahan Sertifikat?') ?></h2>
                <p class="berita-cta__desc mb-0">
                    <?= esc(! empty($pageBanner['cta_lead']) ? $pageBanner['cta_lead'] : 'Tim Helpdesk Biro PBJ Setda Provinsi Lampung siap membantu bimbingan SPSE, konsultasi regulasi, dan verifikasi sertifikat.') ?>
                </p>
            </div>
            <div class="berita-cta__actions">
                <a href="<?= esc(str_starts_with($abtPUrl, 'http') ? $abtPUrl : site_url(ltrim($abtPUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--primary">
                    <i class="fas fa-headset"></i> <?= esc(! empty($pageBanner['cta_primary_btn_text']) ? $pageBanner['cta_primary_btn_text'] : 'Hubungi Helpdesk') ?>
                </a>
                <a href="<?= esc(str_starts_with($abtSUrl, 'http') ? $abtSUrl : site_url(ltrim($abtSUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--outline">
                    <i class="fas fa-certificate"></i> <?= esc(! empty($pageBanner['cta_secondary_btn_text']) ? $pageBanner['cta_secondary_btn_text'] : 'Verifikasi Sertifikat') ?>
                </a>
            </div>
        </div>

    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script src="<?= base_url('assets/main/js/lib/iconify-icon.min.js') ?>"></script>
<?= $this->endSection() ?>
