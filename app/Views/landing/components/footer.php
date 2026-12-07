<footer class="site-footer bp-min-footer">
    <div class="bp-min-footer__main">
        <div class="container">
            <div class="row g-3 g-lg-4 align-items-start">

                <!-- Brand, Compact Contacts & Socials -->
                <div class="col-lg-5">
                    <?php
                    $footerLogoRaw = trim((string) setting('organization.logo_footer_url', 'assets/main/images/resources/site-footer-logo-2.png'));
                    $footerLogoUrl = str_starts_with($footerLogoRaw, 'http') ? $footerLogoRaw : base_url(ltrim($footerLogoRaw, '/'));
                    $footerDesc    = trim((string) setting('organization.description', '')) ?: trim((string) setting('general.app_description', 'BEGAWI PBJ (Bimbingan Edukasi & Gerakan Akselerasi Wawasan PBJ) Pemerintah Provinsi Lampung.'));
                    ?>
                    <div class="bp-min-footer__logo">
                        <a href="<?= site_url('/') ?>">
                            <img src="<?= esc($footerLogoUrl, 'attr') ?>" alt="BegawiPengadaan">
                        </a>
                    </div>
                    <p class="bp-min-footer__desc">
                        <?= esc($footerDesc) ?>
                    </p>

                    <div class="bp-min-footer__contacts">
                        <a href="mailto:<?= esc(setting('organization.email', 'biropbj@lampungprov.go.id'), 'attr') ?>" class="bp-min-footer__contact-item">
                            <i class="fas fa-envelope"></i>
                            <span><?= esc(setting('organization.email', 'biropbj@lampungprov.go.id')) ?></span>
                        </a>
                        <a href="tel:<?= preg_replace('/[^0-9+]/', '', (string) setting('organization.phone', '+6285117779783')) ?>" class="bp-min-footer__contact-item">
                            <i class="fas fa-phone-alt"></i>
                            <span><?= esc(setting('organization.phone', '+62 851-1777-9783')) ?></span>
                        </a>
                        <span class="bp-min-footer__contact-item">
                            <i class="far fa-clock"></i>
                            <span><?= esc(setting('organization.operational_hours', 'Senin–Jumat, 08.00–16.00 WIB')) ?></span>
                        </span>
                    </div>

                    <?php
                    $socialLinks = [
                        ['url' => trim((string) setting('social.linkedin_url', '')),  'icon' => 'fab fa-linkedin-in', 'label' => 'LinkedIn'],
                        ['url' => trim((string) setting('social.facebook_url', '')),  'icon' => 'fab fa-facebook-f',  'label' => 'Facebook'],
                        ['url' => trim((string) setting('social.instagram_url', '')), 'icon' => 'fab fa-instagram',   'label' => 'Instagram'],
                        ['url' => trim((string) setting('social.youtube_url', '')),   'icon' => 'fab fa-youtube',     'label' => 'YouTube'],
                    ];
                    ?>
                    <div class="bp-min-footer__socials">
                        <?php foreach ($socialLinks as $soc):
                            $hasExt = $soc['url'] !== '' && $soc['url'] !== '#' && preg_match('#^https?://#i', $soc['url']);
                        ?>
                            <a href="<?= $hasExt ? esc($soc['url'], 'attr') : site_url('kontak') ?>"
                               <?= $hasExt ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                               class="bp-min-footer__socbtn"
                               aria-label="<?= esc($soc['label'], 'attr') ?>">
                                <i class="<?= esc($soc['icon'], 'attr') ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Portal Utama -->
                <div class="col-6 col-sm-3 col-lg-2">
                    <h4 class="bp-min-footer__heading">Portal</h4>
                    <ul class="bp-min-footer__links">
                        <li><a href="<?= site_url('/') ?>">Beranda</a></li>
                        <li><a href="<?= site_url('tentang') ?>">Tentang Kami</a></li>
                        <li><a href="<?= site_url('arena-belajar') ?>">Arena Belajar</a></li>
                        <li><a href="<?= site_url('bunga-rampai') ?>">Bunga Rampai</a></li>
                        <li><a href="<?= site_url('berita') ?>">Berita PBJ</a></li>
                        <li><a href="<?= site_url('event') ?>">Event &amp; Agenda</a></li>
                    </ul>
                </div>

                <!-- Layanan & Data -->
                <div class="col-6 col-sm-3 col-lg-2">
                    <h4 class="bp-min-footer__heading">Layanan</h4>
                    <ul class="bp-min-footer__links">
                        <li><a href="<?= site_url('regulasi') ?>">Regulasi PBJ</a></li>
                        <li><a href="<?= site_url('statistik') ?>">Statistik Publik</a></li>
                        <li><a href="<?= site_url('survei-kepuasan') ?>">Survei IKM</a></li>
                        <li><a href="<?= site_url('statistik/survei-kepuasan') ?>">Hasil IKM</a></li>
                        <li><a href="<?= site_url('verifikasi-sertifikat') ?>">Cek Sertifikat</a></li>
                        <li><a href="<?= site_url('kontak') ?>">Hubungi Kami</a></li>
                    </ul>
                </div>

                <!-- Minimalist Newsletter Card -->
                <div class="col-sm-6 col-lg-3">
                    <div class="bp-min-footer__nlcard">
                        <h4 class="bp-min-footer__heading mb-1">Newsletter PBJ</h4>
                        <p class="bp-min-footer__nlsub">Info pelatihan, agenda, dan pembaruan regulasi terbaru.</p>

                        <form class="bp-min-footer__nlform" id="footerNewsletterForm" action="<?= site_url('newsletter/subscribe') ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="email" name="email" class="bp-min-footer__nlinput" required placeholder="Email Anda..." aria-label="Alamat email newsletter">
                            <button type="submit" class="bp-min-footer__nlbtn" id="footerNewsletterBtn">Kirim</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="bp-min-footer__bar">
        <div class="container">
            <?php
            $rawCopyright = trim((string) setting('footer.copyright_text', 'Copyright © {year} BegawiPengadaan. Pemerintah Provinsi Lampung.'));
            $copyrightRendered = str_replace('{year}', date('Y'), $rawCopyright);
            ?>
            <div class="bp-min-footer__barinner">
                <div><?= esc($copyrightRendered) ?></div>
                <div><?= esc(setting('footer.subtext', setting('general.tagline', 'Pengadaan kompeten, transparan, dan berdampak.'))) ?></div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var nlForm = document.getElementById('footerNewsletterForm');
        var nlBtn = document.getElementById('footerNewsletterBtn');
        if (!nlForm || !window.fetch) return;
        nlForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var origText = nlBtn ? nlBtn.textContent : 'Kirim';
            if (nlBtn) { nlBtn.disabled = true; nlBtn.textContent = '...'; }
            fetch(nlForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(nlForm)
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var ok = res && res.status === 'success';
                var msg = (res && res.message) ? res.message : 'Permintaan diproses.';
                if (typeof window.lpShowStatusModal === 'function') {
                    window.lpShowStatusModal({
                        type: ok ? 'success' : 'error',
                        badge: ok ? 'Berhasil' : 'Gagal',
                        title: ok ? 'Langganan Newsletter Aktif' : 'Gagal Berlangganan',
                        message: msg
                    });
                } else if (typeof window.lpShowToast === 'function') {
                    window.lpShowToast(msg, ok ? 'success' : 'error');
                }
                if (ok) nlForm.reset();
            })
            .catch(function () { nlForm.submit(); })
            .finally(function () { if (nlBtn) { nlBtn.disabled = false; nlBtn.textContent = origText; } });
        });
    });
    </script>
</footer>
