<?php
$safeSite = static function (string $path = ''): string {
    if (function_exists('site_url')) {
        return site_url($path);
    }
    return '/' . ltrim($path, '/');
};
$safeBase = static function (string $path = ''): string {
    if (function_exists('base_url')) {
        return base_url($path);
    }
    return '/' . ltrim($path, '/');
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan | BegawiPengadaan</title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= htmlspecialchars($safeBase('assets/main/images/favicons/favicon-32x32.png'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Outfit', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: radial-gradient(900px 420px at 85% -10%, rgba(12, 90, 166, 0.14), transparent 60%),
                        radial-gradient(700px 400px at 10% 110%, rgba(245, 158, 11, 0.14), transparent 60%),
                        #f8fafc;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .bp-err-card {
            width: 100%;
            max-width: 680px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 5px solid #0c5aa6;
            border-radius: 22px;
            padding: 40px 32px;
            box-shadow: 0 20px 50px -12px rgba(8, 47, 92, 0.14);
            text-align: center;
        }
        .bp-err-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
            text-decoration: none;
        }
        .bp-err-brand img {
            height: 38px;
            width: auto;
        }
        .bp-err-code {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 16px;
            border-radius: 999px;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.4px;
            margin-bottom: 16px;
        }
        .bp-err-num {
            font-size: clamp(3.2rem, 8vw, 4.75rem);
            font-weight: 800;
            line-height: 1;
            margin: 0 0 10px;
            background: linear-gradient(135deg, #082f5c 0%, #0c5aa6 65%, #f59e0b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        h1 {
            margin: 0 0 10px;
            font-size: clamp(1.35rem, 2.5vw, 1.75rem);
            font-weight: 800;
            color: #082f5c;
        }
        .bp-err-desc {
            margin: 0 auto 26px;
            max-width: 520px;
            font-size: 15px;
            line-height: 1.65;
            color: #475569;
        }
        .bp-err-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-bottom: 24px;
        }
        .bp-btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 999px;
            background: linear-gradient(135deg, #082f5c 0%, #0c5aa6 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            box-shadow: 0 8px 20px rgba(12, 90, 166, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .bp-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(12, 90, 166, 0.32);
        }
        .bp-btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 999px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #1e293b;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .bp-btn-outline:hover {
            background: #eff6ff;
            border-color: #0c5aa6;
            color: #0c5aa6;
        }
        .bp-err-links {
            border-top: 1px solid #f1f5f9;
            padding-top: 18px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 14px;
            font-size: 13px;
        }
        .bp-err-links a {
            color: #0c5aa6;
            text-decoration: none;
            font-weight: 600;
        }
        .bp-err-links a:hover {
            text-decoration: underline;
        }
        .bp-err-debug {
            margin-top: 20px;
            padding: 12px 16px;
            background: #f1f5f9;
            border-radius: 10px;
            font-size: 12px;
            color: #475569;
            text-align: left;
            word-break: break-word;
        }
        @media (max-width: 575.98px) {
            .bp-err-card { padding: 28px 20px; }
            .bp-btn-primary, .bp-btn-outline { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <main class="bp-err-card" role="main">
        <a href="<?= htmlspecialchars($safeSite('/'), ENT_QUOTES, 'UTF-8') ?>" class="bp-err-brand" aria-label="BegawiPengadaan Provinsi Lampung">
            <img src="<?= htmlspecialchars($safeBase('assets/main/images/resources/logo-4.png'), ENT_QUOTES, 'UTF-8') ?>" alt="BegawiPengadaan">
        </a>
        <div><span class="bp-err-code">Galat HTTP 404</span></div>
        <div class="bp-err-num" aria-hidden="true">404</div>
        <h1>Maaf, Halaman Tidak Ditemukan</h1>
        <p class="bp-err-desc">
            Tautan yang Anda tuju tidak tersedia, sudah dipindahkan, atau alamat URL keliru. Silakan kembali ke Beranda atau pilih layanan resmi BegawiPengadaan di bawah ini.
        </p>

        <div class="bp-err-actions">
            <a href="<?= htmlspecialchars($safeSite('/'), ENT_QUOTES, 'UTF-8') ?>" class="bp-btn-primary">Kembali ke Beranda</a>
            <a href="<?= htmlspecialchars($safeSite('kontak'), ENT_QUOTES, 'UTF-8') ?>" class="bp-btn-outline">Hubungi Helpdesk LPSE</a>
        </div>

        <nav class="bp-err-links" aria-label="Tautan Layanan">
            <a href="<?= htmlspecialchars($safeSite('arena-belajar'), ENT_QUOTES, 'UTF-8') ?>">Arena Belajar</a>
            <a href="<?= htmlspecialchars($safeSite('bunga-rampai'), ENT_QUOTES, 'UTF-8') ?>">Bunga Rampai</a>
            <a href="<?= htmlspecialchars($safeSite('regulasi'), ENT_QUOTES, 'UTF-8') ?>">Regulasi PBJ</a>
            <a href="<?= htmlspecialchars($safeSite('berita'), ENT_QUOTES, 'UTF-8') ?>">Berita</a>
            <a href="<?= htmlspecialchars($safeSite('event'), ENT_QUOTES, 'UTF-8') ?>">Event &amp; Agenda</a>
            <a href="<?= htmlspecialchars($safeSite('verifikasi-sertifikat'), ENT_QUOTES, 'UTF-8') ?>">Verifikasi Sertifikat</a>
        </nav>

        <?php if (defined('ENVIRONMENT') && ENVIRONMENT !== 'production' && ! empty($message)): ?>
            <div class="bp-err-debug">
                <strong>Detail Rute:</strong> <?= nl2br(htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8')) ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
