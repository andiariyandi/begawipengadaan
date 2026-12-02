<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'BegawiPengadaan') ?></title>

    <link rel="icon" type="image/png" href="<?= base_url('assets/dashboard/images/favicon.png') ?>" sizes="16x16">
    <link rel="stylesheet" href="<?= base_url('assets/dashboard/css/remixicon.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/dashboard/css/lib/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/dashboard/css/style.css') ?>">

    <style>
        .auth-brand-text {
            color: #082f5c;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.5px;
            line-height: 1.1;
            display: block;
        }

        .auth-brand-subtext {
            color: #64748b;
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .55px;
            margin-top: 2px;
            text-transform: uppercase;
        }

        .auth-left {
            background: linear-gradient(155deg, #041b38 0%, #072c58 48%, #0c5aa6 100%) !important;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow: hidden;
        }

        .auth-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 82% 14%, rgba(245, 158, 11, 0.22), transparent 44%),
                radial-gradient(circle at 14% 88%, rgba(56, 189, 248, 0.18), transparent 46%),
                radial-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px);
            background-size: auto, auto, 22px 22px;
            pointer-events: none;
        }

        .auth-left__content {
            position: relative;
            z-index: 2;
            max-width: 520px;
            padding: 36px 40px;
            text-align: center;
        }

        .auth-left__logo-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(8px);
            margin-bottom: 22px;
        }

        .auth-left__logo-pill img {
            height: 26px;
            width: auto;
            object-fit: contain;
        }

        .auth-left__content h2 {
            color: #ffffff;
            font-weight: 800;
            margin-top: 18px;
            margin-bottom: 8px;
            font-size: 25px;
            letter-spacing: -0.4px;
        }

        .auth-left__content p {
            color: #cbd5e1;
            font-size: 13.5px;
            line-height: 1.6;
            margin-bottom: 0;
        }

        .auth-left__image-wrap {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 22px;
            padding: 20px;
            backdrop-filter: blur(6px);
            box-shadow: 0 24px 48px rgba(2, 16, 36, 0.35);
        }

        .auth-left__image {
            max-height: 270px;
            max-width: 100%;
            object-fit: contain;
            filter: drop-shadow(0 16px 32px rgba(0, 0, 0, 0.25));
        }

        .auth-feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 22px;
            text-align: left;
        }

        .auth-feature-mini {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 12px;
            padding: 11px 12px;
            color: #f8fafc;
        }

        .auth-feature-mini strong {
            display: block;
            font-size: 11.5px;
            font-weight: 700;
            margin-top: 4px;
            line-height: 1.25;
        }

        .auth-feature-mini span {
            display: block;
            font-size: 10.5px;
            color: #cbd5e1;
            margin-top: 2px;
            line-height: 1.3;
        }

        .auth-right {
            min-height: 100vh;
            overflow-y: auto;
            background:
                radial-gradient(circle at 85% 0%, rgba(12, 90, 166, 0.07), transparent 45%),
                linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .auth-form-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            padding: 32px 30px;
            box-shadow: 0 22px 48px -18px rgba(8, 47, 92, 0.12), 0 4px 12px rgba(15, 23, 42, 0.03);
        }

        @media (max-width: 575.98px) {
            .auth-form-card {
                padding: 22px 18px;
                border-radius: 16px;
            }
        }

        .auth-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f1f5f9;
        }

        .auth-home-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .auth-home-pill:hover {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #0c5aa6;
        }

        .auth-mode-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            padding: 5px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            margin-bottom: 22px;
        }

        .auth-mode-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .auth-mode-tab:hover {
            color: #082f5c;
        }

        .auth-mode-tab.is-active {
            background: #ffffff;
            color: #0c5aa6;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(8, 47, 92, 0.08);
        }

        .auth-right .form-control,
        .auth-right .form-select {
            border-color: #dbe3ee;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }

        .auth-right .form-control:focus,
        .auth-right .form-select:focus {
            background-color: #ffffff !important;
            border-color: #0c5aa6;
            box-shadow: 0 0 0 4px rgba(12, 90, 166, 0.12);
        }

        .icon-field:focus-within .icon iconify-icon {
            color: #0c5aa6 !important;
        }

        .auth-captcha-box {
            background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
            border: 1px solid #dbeafe;
            border-radius: 14px;
            padding: 14px 16px;
        }

        .auth-captcha-equation {
            background: linear-gradient(135deg, #052244 0%, #0c5aa6 100%);
            color: #ffffff;
            border-radius: 10px;
            padding: 10px 14px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 0.5px;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 104px;
            box-shadow: 0 6px 14px rgba(12, 90, 166, 0.22);
        }

        .auth-submit-btn {
            background: linear-gradient(135deg, #0c5aa6 0%, #082f5c 100%) !important;
            border: none !important;
            color: #ffffff !important;
            transition: transform 0.15s ease, box-shadow 0.2s ease, opacity 0.2s ease;
        }

        .auth-submit-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(12, 90, 166, 0.28) !important;
        }

        .auth-profile-card {
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 11px 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #f8fafc;
            text-align: left;
            position: relative;
        }

        .auth-profile-card:hover {
            border-color: #93c5fd;
            background: #f0f9ff;
            transform: translateY(-1px);
        }

        .auth-profile-card.is-selected {
            border-color: #0c5aa6;
            background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
            box-shadow: 0 0 0 3px rgba(12, 90, 166, 0.12);
        }

        .auth-profile-card .auth-profile-check {
            position: absolute;
            top: 8px;
            right: 8px;
            opacity: 0;
            color: #0c5aa6;
            transition: opacity 0.15s ease;
        }

        .auth-profile-card.is-selected .auth-profile-check {
            opacity: 1;
        }

        .auth-pw-rule {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11.5px;
            color: #64748b;
            transition: color 0.15s ease;
        }

        .auth-pw-rule.is-met {
            color: #059669;
            font-weight: 600;
        }
    </style>

    <?= $this->renderSection('pageStyles') ?>
</head>

<body>
    <section class="auth bg-base d-flex flex-wrap">
        <div class="auth-left d-lg-block d-none">
            <div class="d-flex align-items-center flex-column h-100 justify-content-center">
                <div class="auth-left__content">
                    <div class="auth-left__logo-pill">
                        <img src="<?= base_url('assets/dashboard/images/logo-icon.png') ?>" alt="Logo BegawiPengadaan">
                        <span class="text-white fw-bold" style="font-size: 12px; letter-spacing: .3px;">BIRO PBJ SETDA PROVINSI LAMPUNG</span>
                    </div>
                    <div class="auth-left__image-wrap">
                        <?php
                        $sideImg = trim((string) $this->renderSection('authLeftImage'));
                        $sideImgSrc = $sideImg !== '' ? $sideImg : base_url('assets/dashboard/images/auth/auth-img.png');
                        ?>
                        <img
                            src="<?= esc($sideImgSrc) ?>"
                            class="auth-left__image"
                            alt="BegawiPengadaan">
                    </div>
                    <h2>BegawiPengadaan</h2>
                    <p>Platform terpadu pembelajaran, regulasi, dan penguatan kompetensi Pengadaan Barang/Jasa Pemerintah Provinsi Lampung.</p>
                    <div class="auth-feature-grid">
                        <div class="auth-feature-mini">
                            <iconify-icon icon="solar:square-academic-cap-bold" style="color:#fbbf24; font-size:18px;"></iconify-icon>
                            <strong>Arena Belajar</strong>
                            <span>Kelas, Kuis &amp; E-Learning PBJ</span>
                        </div>
                        <div class="auth-feature-mini">
                            <iconify-icon icon="solar:scale-bold" style="color:#38bdf8; font-size:18px;"></iconify-icon>
                            <strong>Regulasi Resmi</strong>
                            <span>Arsip Perpres &amp; PerLKPP</span>
                        </div>
                        <div class="auth-feature-mini">
                            <iconify-icon icon="solar:diploma-verified-bold" style="color:#34d399; font-size:18px;"></iconify-icon>
                            <strong>Sertifikat QR</strong>
                            <span>Terverifikasi Kriptografi</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php
        $renderedContainerClass = trim((string) $this->renderSection('containerClass'));
        $containerClass = $renderedContainerClass !== '' ? $renderedContainerClass : ($authContainerClass ?? 'max-w-500-px');
        ?>
        <div class="auth-right py-32 px-20 px-sm-32 d-flex flex-column justify-content-center">
            <div class="<?= esc($containerClass) ?> mx-auto w-100 auth-form-card">
                <?= $this->renderSection('content') ?>
            </div>
        </div>
    </section>

    <script src="<?= base_url('assets/dashboard/js/lib/jquery-3.7.1.min.js') ?>"></script>
    <script src="<?= base_url('assets/dashboard/js/lib/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('assets/dashboard/js/lib/iconify-icon.min.js') ?>"></script>
    <script src="<?= base_url('assets/dashboard/js/app.js') ?>"></script>

    <script>
        function initializePasswordToggle(selector) {
            $(selector).on('click keydown', function(e) {
                if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
                if (e.type === 'keydown') e.preventDefault();
                $(this).toggleClass('ri-eye-off-line');

                const input = $($(this).attr('data-toggle'));
                input.attr('type', input.attr('type') === 'password' ? 'text' : 'password');
            });
        }

        initializePasswordToggle('.toggle-password');

        document.querySelectorAll('.auth-form-card form').forEach((form) => {
            form.addEventListener('submit', () => {
                if (!form.checkValidity()) return;
                const btn = form.querySelector('button[type="submit"]');
                if (!btn || btn.dataset.loadingBound === '1') return;
                btn.dataset.loadingBound = '1';
                const loadingText = btn.getAttribute('data-loading-text') || 'Memproses...';
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>' + loadingText + '</span>';
            });
        });
    </script>

    <?= $this->renderSection('pageScripts') ?>
</body>

</html>