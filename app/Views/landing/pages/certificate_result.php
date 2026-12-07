<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-about.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-about.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-about.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$result = $result ?? null;
$certLogo = setting('organization.logo_url');
$certLogoSrc = ! empty($certLogo)
    ? (str_starts_with((string) $certLogo, 'http') ? (string) $certLogo : base_url(ltrim((string) $certLogo, '/')))
    : base_url('assets/main/images/resources/logo-4.png');
?>

<section class="evt-main-section evt-d-section evt-d-section--compact abt-main-section">
    <div class="container">

        <!-- Breadcrumb (Hidden on Mobile < 768px) -->
        <nav class="news-detail-breadcrumb-clean mb-2 no-print" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <a href="<?= site_url('verifikasi-sertifikat') ?>">Verifikasi Sertifikat</a>
            <span class="sep">/</span>
            <span class="current">Hasil Otentikasi</span>
        </nav>

        <div class="row justify-content-center">
            <div class="col-xl-10">

                <?php if ($result !== null):
                    $ribbonCls = ! empty($result['is_valid'])
                        ? 'cert-status-ribbon--valid'
                        : (! empty($result['is_revoked']) ? 'cert-status-ribbon--revoked' : 'cert-status-ribbon--expired');
                    $statusIcon = ! empty($result['is_valid'])
                        ? 'fa-check-circle'
                        : (! empty($result['is_revoked']) ? 'fa-times-circle' : 'fa-exclamation-triangle');
                ?>
                    <div class="cert-official-card mb-3" id="printableCertificate">
                        <div class="cert-official-header">
                            <div class="cert-official-emblem">
                                <img src="<?= esc($certLogoSrc, 'attr') ?>" alt="BegawiPengadaan Lampung">
                                <div class="cert-official-emblem__text">
                                    <h4><?= esc(setting('organization.provincial_unit', 'Pemerintah Provinsi Lampung')) ?></h4>
                                    <p><?= esc(setting('organization.agency_name', 'Biro Pengadaan Barang dan Jasa Sekretariat Daerah')) ?></p>
                                </div>
                            </div>
                            <span class="lp-eyebrow mb-0">
                                <i class="fas fa-lock"></i> Verifikasi Resmi
                            </span>
                        </div>

                        <div class="cert-status-ribbon <?= $ribbonCls ?>">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas <?= $statusIcon ?>"></i>
                                <span>STATUS: <?= strtoupper(esc((string) ($result['status_label'] ?? 'VALID'))) ?></span>
                            </div>
                            <span class="font-monospace">REF: <?= esc((string) ($result['security_code'] ?? '-')) ?></span>
                        </div>

                        <div class="cert-official-body">
                            <div class="small text-muted fw-semibold">Sertifikat Terverifikasi Atas Nama:</div>
                            <h1 class="cert-recipient-name"><?= esc((string) ($result['user_name'] ?? '-')) ?></h1>

                            <div class="cert-number-badge">
                                <i class="fas fa-certificate text-warning"></i>
                                <span id="certNumText"><?= esc((string) ($result['certificate_number'] ?? '-')) ?></span>
                                <button type="button" class="cert-btn-copy no-print" onclick="copyCertNumber(this)" title="Salin Nomor Sertifikat" aria-label="Salin Nomor Sertifikat">
                                    <i class="far fa-copy"></i>
                                </button>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <div class="evt-d-checkitem">
                                        <i class="fas fa-graduation-cap text-primary"></i>
                                        <div>
                                            <strong>Kegiatan / Program</strong>
                                            <span><?= esc((string) ($result['title'] ?? '-')) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="evt-d-checkitem">
                                        <i class="fas fa-layer-group text-info"></i>
                                        <div>
                                            <strong>Sumber Layanan PBJ</strong>
                                            <span><?= esc((string) ($result['source_label'] ?? '-')) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="evt-d-checkitem">
                                        <i class="far fa-calendar-check text-success"></i>
                                        <div>
                                            <strong>Tanggal Penerbitan</strong>
                                            <span><?= esc((string) ($result['issued_at_human'] ?? '-')) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="evt-d-checkitem">
                                        <i class="far fa-clock text-warning"></i>
                                        <div>
                                            <strong>Masa Berlaku</strong>
                                            <span><?= esc((string) ($result['expires_at_human'] ?? '-')) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Electronic Signature (TTE) Official Panel -->
                            <div class="p-3 rounded-3 bg-light border mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                                    <div class="lp-eyebrow mb-0">
                                        <i class="fas fa-file-signature"></i>
                                        <span>TTE Resmi</span>
                                        <span class="sep">&middot;</span>
                                        <span class="lp-eyebrow__meta">Tanda Tangan Elektronik Terverifikasi</span>
                                    </div>
                                    <span class="evt-d-pill evt-d-pill--green">
                                        <i class="fas fa-check-double"></i> <?= esc((string) ($result['tte_status'] ?? 'DITANDATANGANI SECARA ELEKTRONIK & SAH')) ?>
                                    </span>
                                </div>
                                <div class="abt-meta-list">
                                    <div class="abt-meta-row"><span>Pejabat Penandatangan</span><strong><?= esc((string) ($result['tte_signer_name'] ?? 'Kepala Biro PBJ')) ?></strong></div>
                                    <div class="abt-meta-row"><span>Jabatan</span><strong><?= esc((string) ($result['tte_signer_position'] ?? 'Kepala Biro Pengadaan Barang dan Jasa')) ?></strong></div>
                                    <div class="abt-meta-row"><span>NIP</span><strong class="font-monospace"><?= esc((string) ($result['tte_signer_nip'] ?? '-')) ?></strong></div>
                                    <div class="abt-meta-row"><span>Waktu Pembubuhan TTE</span><strong><?= esc((string) ($result['tte_timestamp'] ?? '-')) ?></strong></div>
                                    <div class="abt-meta-row"><span>Segel Kriptografis</span><strong class="font-monospace text-primary"><?= esc((string) ($result['tte_checksum'] ?? '-')) ?></strong></div>
                                </div>
                            </div>

                            <div class="p-3 rounded-3 bg-light border d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="abt-seal-box__ico bg-white border text-dark"><i class="fas fa-qrcode"></i></span>
                                    <div>
                                        <strong class="d-block small text-dark"><i class="fas fa-fingerprint text-success me-1"></i> Integritas Kriptografis SHA-256</strong>
                                        <div class="font-monospace text-muted" style="font-size: 11.5px;">Token: <?= esc((string) ($result['masked_hash'] ?? '-')) ?></div>
                                        <div class="text-muted" style="font-size: 11.5px;">Pengesahan: <?= esc((string) ($result['issuer'] ?? 'Biro PBJ Lampung')) ?></div>
                                    </div>
                                </div>
                                <span class="evt-d-pill evt-d-pill--green"><i class="fas fa-database"></i> TERCATAT DI BASIS DATA RESMI</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-2 no-print">
                        <button type="button" class="abt-btn abt-btn--primary" onclick="window.print()">
                            <i class="fas fa-print"></i> Cetak Bukti Verifikasi
                        </button>
                        <button type="button" class="abt-btn abt-btn--soft" onclick="copyVerifyLink(this)">
                            <i class="fas fa-link"></i> Salin Tautan Verifikasi
                        </button>
                        <a href="<?= site_url('verifikasi-sertifikat') ?>" class="abt-btn abt-btn--neutral">
                            <i class="fas fa-search"></i> Periksa Sertifikat Lain
                        </a>
                    </div>

                <?php else: ?>
                    <div class="evt-d-card evt-d-card--compact text-center">
                        <div class="berita-empty border-0 p-2">
                            <div class="berita-empty__icon" style="background: #fee2e2; color: #dc2626;"><i class="fas fa-exclamation-triangle"></i></div>
                            <h1 class="berita-empty__title">Sertifikat Tidak Ditemukan</h1>
                            <p class="berita-empty__desc">
                                <?= esc((string) ($error ?? 'Nomor sertifikat atau kode verifikasi tidak tercatat dalam pangkalan data resmi BegawiPengadaan Pemerintah Provinsi Lampung.')) ?>
                            </p>
                        </div>

                        <div class="text-start p-3 rounded-3 bg-light border mb-3">
                            <strong class="d-block small text-dark mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Panduan Pemeriksaan:</strong>
                            <ul class="small text-muted mb-0 ps-3">
                                <li>Pastikan format nomor sertifikat sesuai (contoh: <code>SERT/2026/00003</code>).</li>
                                <li>Pastikan pemindaian QR Code membaca URL/token secara utuh.</li>
                                <li>Periksa tidak ada spasi berlebih sebelum/sesudah nomor.</li>
                            </ul>
                        </div>

                        <form action="<?= site_url('verifikasi-sertifikat/hasil') ?>" method="post" class="row g-2 justify-content-center mb-3">
                            <?= csrf_field() ?>
                            <div class="col-sm-7">
                                <input type="text" name="certificate_number" class="abt-input" placeholder="Masukkan nomor sertifikat..." value="<?= esc((string) ($searched ?? '')) ?>" required>
                            </div>
                            <div class="col-sm-3">
                                <button type="submit" class="abt-btn abt-btn--primary abt-btn--full">
                                    <i class="fas fa-search"></i> Cek Ulang
                                </button>
                            </div>
                        </form>

                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="<?= site_url('verifikasi-sertifikat') ?>" class="abt-btn abt-btn--neutral">
                                <i class="fas fa-arrow-left"></i> Kembali ke Portal Verifikasi
                            </a>
                            <a href="<?= site_url('kontak') ?>" class="abt-btn abt-btn--soft">
                                <i class="fas fa-headset"></i> Hubungi Helpdesk
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script>
function copyCertNumber(btn) {
    var el = document.getElementById('certNumText');
    if (!el || !navigator.clipboard) return;
    navigator.clipboard.writeText(el.innerText).then(function () {
        if (typeof window.lpShowToast === 'function') {
            window.lpShowToast('Nomor sertifikat berhasil disalin ke papan klip!', 'success');
        }
        if (!btn) return;
        var orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        setTimeout(function () { btn.innerHTML = orig; }, 1600);
    });
}
function copyVerifyLink(btn) {
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(window.location.href).then(function () {
        if (typeof window.lpShowToast === 'function') {
            window.lpShowToast('Tautan verifikasi resmi berhasil disalin!', 'success');
        }
        if (!btn) return;
        var orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Tautan Disalin';
        setTimeout(function () { btn.innerHTML = orig; }, 1600);
    });
}
</script>
<?= $this->endSection() ?>
