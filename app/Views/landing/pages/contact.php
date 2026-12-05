<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-about.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-about.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-about.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$contact           = $contact ?? [];
$serviceCategories = $serviceCategories ?? [];
$trackCode         = $trackCode ?? '';
$trackedTicket     = $trackedTicket ?? null;
?>

<section class="evt-main-section evt-d-section evt-d-section--compact abt-main-section">
    <div class="container">

        <!-- Breadcrumb (Hidden on Mobile < 768px) -->
        <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <span class="current">Hubungi Kami &amp; Helpdesk</span>
        </nav>

        <!-- Unified Header Stage -->
        <div class="evt-stage abt-stage mb-4">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-7 abt-folio__main">
                    <div class="lp-eyebrow">
                        <i class="fas fa-headset"></i>
                        <span><?= esc($pageBanner['badge_label'] ?? 'Layanan Bantuan & Helpdesk PBJ') ?></span>
                        <span class="sep">&middot;</span>
                        <span class="lp-eyebrow__tag">Bebas Biaya</span>
                    </div>
                    <h1 class="abt-folio__title">
                        <?= ! empty($pageBanner['title']) ? strip_tags((string) $pageBanner['title'], '<span><br><strong><em>') : 'Hubungi Biro PBJ &amp; Helpdesk LPSE Lampung' ?>
                    </h1>
                    <p class="abt-folio__sub mb-0">
                        <?= esc($pageBanner['subtitle'] ?? 'Konsultasi teknis PBJ, fasilitasi SPSE, pendampingan regulasi, dan layanan informasi resmi Pemerintah Provinsi Lampung.') ?>
                    </p>
                </div>
                <div class="col-lg-5 abt-folio__aside">
                    <div class="abt-seal-box">
                        <span class="abt-seal-box__ico"><i class="fas fa-comments"></i></span>
                        <div class="min-w-0">
                            <span class="abt-seal-box__title">Respon Helpdesk 1 × 24 Jam Kerja</span>
                            <span class="abt-seal-box__meta"><?= esc($contact['hours_weekday'] ?? 'Senin–Kamis 08.00–16.00 WIB') ?></span>
                        </div>
                    </div>
                    <div class="d-grid d-sm-flex gap-2">
                        <a href="#form-konsultasi" class="abt-btn abt-btn--primary flex-grow-1">
                            <i class="fas fa-paper-plane"></i> Kirim Pesan / Tiket
                        </a>
                        <a href="<?= esc($contact['whatsapp_link'] ?? '#', 'attr') ?>" target="_blank" rel="noopener noreferrer" class="abt-btn abt-btn--emerald">
                            <i class="fab fa-whatsapp"></i> WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Direct Info Channels -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="abt-info-card">
                    <div class="abt-info-card__ico mb-2" style="background: #eff6ff; color: #0c5aa6;"><i class="fas fa-map-marked-alt"></i></div>
                    <h2 class="abt-info-card__title">Lokasi Kantor</h2>
                    <p class="abt-info-card__desc"><?= esc($contact['address'] ?? 'Kompleks Kantor Gubernur Lampung') ?></p>
                    <a href="<?= esc($contact['maps_dir_link'] ?? '#', 'attr') ?>" target="_blank" rel="noopener noreferrer" class="abt-btn abt-btn--sm abt-btn--soft abt-btn--full mt-auto">
                        <i class="fas fa-directions"></i> Petunjuk Maps
                    </a>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="abt-info-card">
                    <div class="abt-info-card__ico mb-2" style="background: #dcfce7; color: #15803d;"><i class="fab fa-whatsapp"></i></div>
                    <h2 class="abt-info-card__title">WhatsApp Helpdesk</h2>
                    <p class="abt-info-card__desc">Layanan chat cepat seputar SPSE, verifikasi profil penyedia, &amp; konsultasi PBJ.</p>
                    <a href="<?= esc($contact['whatsapp_link'] ?? '#', 'attr') ?>" target="_blank" rel="noopener noreferrer" class="abt-btn abt-btn--sm abt-btn--emerald abt-btn--full mt-auto">
                        <i class="fab fa-whatsapp"></i> <?= esc($contact['whatsapp'] ?? 'Chat Helpdesk') ?>
                    </a>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="abt-info-card">
                    <div class="abt-info-card__ico mb-2" style="background: #fef3c7; color: #b45309;"><i class="fas fa-envelope-open-text"></i></div>
                    <h2 class="abt-info-card__title">Surat Elektronik</h2>
                    <p class="abt-info-card__desc">
                        <strong class="text-dark d-block text-truncate"><?= esc($contact['email'] ?? 'biropbj@lampungprov.go.id') ?></strong>
                        <span><?= esc($contact['email_alt'] ?? '') ?></span>
                    </p>
                    <a href="mailto:<?= esc($contact['email'] ?? 'biropbj@lampungprov.go.id', 'attr') ?>" class="abt-btn abt-btn--sm abt-btn--soft abt-btn--full mt-auto">
                        <i class="fas fa-paper-plane"></i> Kirim Email
                    </a>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="abt-info-card">
                    <div class="abt-info-card__ico mb-2" style="background: #f3e8ff; color: #7e22ce;"><i class="fas fa-clock"></i></div>
                    <h2 class="abt-info-card__title">Jam Pelayanan</h2>
                    <p class="abt-info-card__desc mb-2">
                        <?= esc($contact['hours_weekday'] ?? 'Senin - Kamis') ?><br>
                        <?= esc($contact['hours_friday'] ?? 'Jumat') ?>
                    </p>
                    <span class="evt-d-pill evt-d-pill--green align-self-start mt-auto">
                        <i class="fas fa-check-circle"></i> Gratis Bebas Pungli
                    </span>
                </div>
            </div>
        </div>

        <!-- Ticket Tracker + Contact Form & Embedded Map -->
        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-lg-7" id="form-konsultasi">
                <div class="evt-d-card evt-d-card--compact">
                    <h2 class="evt-d-section-title mb-2">
                        <span class="ico"><i class="fas fa-envelope"></i></span>
                        <span>Kirim Permohonan &amp; Lacak Tiket</span>
                    </h2>
                    <p class="text-muted small mb-3">Gunakan pelacak tiket untuk memantau balasan petugas, atau kirim permohonan baru melalui formulir berikut.</p>

                    <!-- Ticket Tracker Box -->
                    <div class="p-3 rounded-3 bg-light border mb-3" id="lacak-tiket">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <strong class="small text-dark"><i class="fas fa-search text-primary me-1"></i> Lacak Status Tiket Konsultasi</strong>
                            <span class="text-muted" style="font-size: 11.5px;">Contoh: TKT-20261020-XXXXX</span>
                        </div>
                        <form method="get" action="<?= site_url('kontak#lacak-tiket') ?>" class="row g-2 align-items-center">
                            <div class="col-sm-8">
                                <input type="text" name="lacak" class="abt-input" placeholder="Masukkan nomor tiket..." value="<?= esc((string) $trackCode) ?>" required>
                            </div>
                            <div class="col-sm-4">
                                <button type="submit" class="abt-btn abt-btn--primary abt-btn--full">
                                    <i class="fas fa-search"></i> Cek Status
                                </button>
                            </div>
                        </form>

                        <?php if (! empty($trackCode) && ! empty($trackedTicket)):
                            $tStatusText = match ($trackedTicket['status']) {
                                'unread'        => 'Menunggu Ditelaah',
                                'waiting_admin' => 'Tanggapan Masuk',
                                'in_progress'   => 'Sedang Ditelaah',
                                'waiting_user'  => 'Menunggu Konfirmasi',
                                'read'          => 'Sudah Dibaca Petugas',
                                'replied'       => 'Sudah Dibalas',
                                'closed'        => 'Selesai & Ditutup',
                                default         => ucfirst((string) $trackedTicket['status']),
                            };
                        ?>
                            <div class="mt-3 p-3 bg-white rounded-3 border">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 pb-2 border-bottom">
                                    <div>
                                        <span class="evt-d-pill evt-d-pill--blue font-monospace">#<?= esc($trackedTicket['ticket_number']) ?></span>
                                        <strong class="text-dark small ms-1"><?= esc($trackedTicket['subject']) ?></strong>
                                    </div>
                                    <span class="evt-d-pill evt-d-pill--green"><?= esc($tStatusText) ?></span>
                                </div>
                                <div class="small text-muted mb-2">
                                    Diajukan: <strong><?= date('d M Y, H:i', strtotime((string) $trackedTicket['created_at'])) ?> WIB</strong> &middot; Kategori: <strong><?= esc($trackedTicket['service_category'] ?: 'Umum') ?></strong>
                                </div>
                                <div class="p-2 bg-light rounded-2 text-dark small mb-2" style="white-space: pre-wrap;"><?= esc($trackedTicket['message']) ?></div>

                                <?php $trackedAtts = $trackedTicket['parsed_notes']['attachments'] ?? []; ?>
                                <?php if (! empty($trackedAtts)): ?>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <?php foreach ($trackedAtts as $tAtt): ?>
                                            <a href="<?= esc($tAtt['url'] ?? '#', 'attr') ?>" target="_blank" rel="noopener noreferrer" class="evt-d-pill evt-d-pill--blue text-decoration-none">
                                                <i class="fas fa-paperclip"></i> <?= esc($tAtt['name'] ?? 'Lampiran') ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (! empty($trackedTicket['public_threads'])): ?>
                                    <h3 class="fw-bold text-dark small mb-2"><i class="fas fa-comments text-success me-1"></i> Balasan Petugas:</h3>
                                    <div class="d-flex flex-column gap-2">
                                        <?php foreach ($trackedTicket['public_threads'] as $pth): ?>
                                            <div class="p-2 rounded-2 bg-light border small">
                                                <div class="d-flex justify-content-between mb-1 text-muted" style="font-size: 11px;">
                                                    <strong><?= esc($pth['sender_name'] ?? 'Petugas') ?></strong>
                                                    <span><?= date('d M Y H:i', strtotime((string) $pth['created_at'])) ?> WIB</span>
                                                </div>
                                                <div class="text-dark" style="white-space: pre-wrap;"><?= esc($pth['message']) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php elseif (! empty($trackCode)): ?>
                            <?php
                            $GLOBALS['lp_pending_feedback'][] = [
                                'mode'    => 'modal',
                                'type'    => 'error',
                                'badge'   => 'Tidak Ditemukan',
                                'title'   => 'Tiket Tidak Ditemukan',
                                'message' => 'Nomor tiket "' . $trackCode . '" tidak tercatat dalam sistem helpdesk kami. Pastikan penulisan kode tiket sudah benar.',
                            ];
                            ?>
                        <?php endif; ?>
                    </div>

                    <?php if (session()->get('isLoggedIn') === true): ?>
                        <div class="p-3 rounded-3 bg-light border mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="small text-dark">
                                <i class="fas fa-user-check text-primary me-1"></i> Login sebagai <strong><?= esc(session()->get('name') ?: session()->get('username')) ?></strong>. Pantau balasan langsung di Workspace.
                            </div>
                            <a href="<?= route_to('workspace.consultation.index') ?>" class="abt-btn abt-btn--sm abt-btn--primary">
                                <i class="fas fa-comments"></i> Tiket Saya
                            </a>
                        </div>
                    <?php endif; ?>

                    <form action="<?= site_url('kontak') ?>" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="text" name="website_url" style="display:none !important; position:absolute; left:-9999px;" tabindex="-1" autocomplete="off" aria-hidden="true">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="abt-input-label">Nama Lengkap *</label>
                                <input type="text" id="name" name="name" class="abt-input" placeholder="Nama lengkap Anda" value="<?= old('name', session()->get('name') ?: session()->get('username') ?: '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="abt-input-label">Alamat Email *</label>
                                <input type="email" id="email" name="email" class="abt-input" placeholder="nama@instansi.go.id" value="<?= old('email', session()->get('email') ?: '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="abt-input-label">Nomor WhatsApp / Telepon</label>
                                <input type="text" id="phone" name="phone" class="abt-input" placeholder="0812xxxxxxxx" value="<?= old('phone', session()->get('phone') ?: '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="organization" class="abt-input-label">Instansi / OPD / Perusahaan</label>
                                <input type="text" id="organization" name="organization" class="abt-input" placeholder="Nama OPD atau Perusahaan" value="<?= old('organization') ?>">
                            </div>
                            <div class="col-12">
                                <label for="service_type" class="abt-input-label">Kategori Layanan *</label>
                                <select id="service_type" name="service_type" class="abt-input form-select" required>
                                    <option value="" disabled <?= old('service_type') ? '' : 'selected' ?>>Pilih Kategori Layanan...</option>
                                    <?php foreach ($serviceCategories as $cat): ?>
                                        <option value="<?= esc($cat) ?>" <?= old('service_type') === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="subject" class="abt-input-label">Subjek / Pokok Pertanyaan *</label>
                                <input type="text" id="subject" name="subject" class="abt-input" placeholder="Ringkasan topik konsultasi" value="<?= old('subject') ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="message" class="abt-input-label">Isi Pesan / Uraian *</label>
                                <textarea id="message" name="message" class="abt-input" rows="4" style="min-height: 110px;" placeholder="Tuliskan pertanyaan atau kebutuhan pendampingan Anda..." required><?= old('message') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="attachment" class="abt-input-label">Lampiran (Opsional, Maks 1 MB)</label>
                                <input type="file" id="attachment" name="attachment" class="abt-input form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip,.rar">
                            </div>
                            <div class="col-md-6">
                                <label for="captcha_answer" class="abt-input-label">
                                    Captcha *: <span class="badge bg-primary text-white ms-1 font-monospace"><?= esc($captchaQuestion ?? '4 + 5') ?> = ?</span>
                                </label>
                                <input type="number" id="captcha_answer" name="captcha_answer" class="abt-input" placeholder="Hasil penjumlahan..." required>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="abt-btn abt-btn--primary abt-btn--full">
                                    <i class="fas fa-paper-plane"></i> Kirim Permohonan Konsultasi
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Map + FAQ Accordion -->
            <div class="col-lg-5">
                <aside class="evt-d-side">
                    <div class="evt-sideblock">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h3 class="evt-sideblock__title mb-0"><i class="fas fa-map-marker-alt text-danger"></i> Lokasi Kantor</h3>
                            <a href="<?= esc($contact['maps_dir_link'] ?? '#', 'attr') ?>" target="_blank" rel="noopener noreferrer" class="abt-btn abt-btn--sm abt-btn--soft">Buka Peta</a>
                        </div>
                        <iframe src="<?= esc($contact['maps_embed_url'] ?? '', 'attr') ?>" class="abt-map-iframe mb-2" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Kantor Gubernur Lampung"></iframe>
                        <p class="small text-muted mb-0">
                            <strong class="text-dark">Gedung Biro PBJ Setda Provinsi Lampung</strong><br>
                            Kompleks Kantor Gubernur Lampung, Jl. Wolter Monginsidi No. 69, Bandar Lampung 35211
                        </p>
                    </div>

                    <div class="evt-sideblock">
                        <h3 class="evt-sideblock__title"><i class="fas fa-question-circle text-primary"></i> Pertanyaan Umum Helpdesk</h3>
                        <div class="accordion" id="contactFaqAcc">
                            <?php
                            $faqHelp = [
                                ['Apakah layanan konsultasi dipungut biaya?', 'Seluruh layanan konsultasi, helpdesk LPSE, dan pendampingan PBJ Provinsi Lampung 100% GRATIS dan bebas gratifikasi.'],
                                ['Berapa lama estimasi respon tiket?', 'Tim helpdesk merespons maksimal 1 × 24 jam kerja. Untuk kebutuhan mendesak, silakan hubungi WhatsApp Helpdesk.'],
                                ['Bagaimana mengajukan pendampingan OPD?', 'OPD dapat mengajukan permohonan melalui formulir di samping dengan memilih kategori layanan terkait.'],
                                ['Akun SPSE penyedia terkunci atau lupa sandi?', 'Bawa dokumen legalitas perusahaan & KTP penanggung jawab ke Helpdesk LPSE Lampung atau hubungi WhatsApp Helpdesk.'],
                            ];
                            foreach ($faqHelp as $fIdx => $fh):
                                $cId = 'cFaq_' . $fIdx;
                            ?>
                                <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                                    <h4 class="accordion-header">
                                        <button class="accordion-button <?= $fIdx === 0 ? '' : 'collapsed' ?> py-2 px-3 small fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $cId ?>">
                                            <?= esc($fh[0]) ?>
                                        </button>
                                    </h4>
                                    <div id="<?= $cId ?>" class="accordion-collapse collapse <?= $fIdx === 0 ? 'show' : '' ?>" data-bs-parent="#contactFaqAcc">
                                        <div class="accordion-body small text-muted py-2 px-3"><?= esc($fh[1]) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script src="<?= base_url('assets/main/js/lib/iconify-icon.min.js') ?>"></script>
<?= $this->endSection() ?>
