<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'index']) ?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div class="wsh-hero__grid">
        <div>
            <h1 class="wsh-hero__title">Pusat Kelola Landing Page</h1>
            <p class="wsh-hero__desc mb-0">
                Kelola seluruh konten dinamis portal publik BegawiPengadaan secara terpusat: slider hero, pengumuman popup terjadwal, identitas &amp; kontak lembaga, banner 10 halaman publik, pilar ekosistem, portal mitra, testimoni, tim inovator, widget WhatsApp, serta item unggulan &amp; hero carousel berita.
            </p>
        </div>
        <div>
            <div class="wsh-spotlight">
                <div class="wsh-spotlight__top">
                    <span class="wsh-spotlight__eyebrow">
                        <iconify-icon icon="solar:globe-bold-duotone"></iconify-icon>
                        <span>Sinkronisasi Live Portal</span>
                    </span>
                    <span class="badge bg-success text-white rounded-pill px-2">Aktif</span>
                </div>
                <h3 class="wsh-spotlight__title"><?= esc($org['agency_name'] ?? 'BegawiPengadaan Lampung') ?></h3>
                <p class="wsh-spotlight__sub">
                    <?= (int) ($summary['sliders_active'] ?? 0) ?> Slider &middot; <?= (int) ($summary['banners_total'] ?? 0) ?> Banner Halaman &middot; <?= (int) ($summary['spotlight_count'] ?? 0) ?> Item Unggulan
                </p>
                <a href="<?= site_url('/') ?>" target="_blank" rel="noopener noreferrer" class="wsh-spotlight__cta">
                    <iconify-icon icon="solar:eye-bold"></iconify-icon>
                    <span>Lihat Tampilan Landing Page</span>
                </a>
            </div>
        </div>
    </div>
</section>

<?php
$modules = [
    ['title' => 'Slider & Hero Beranda', 'desc' => 'Slide utama pada halaman beranda portal publik.', 'metric' => ($summary['sliders_active'] ?? 0) . ' / ' . ($summary['sliders_total'] ?? 0) . ' aktif', 'url' => route_to('workspace.admin.landing.sliders'), 'ico' => 'solar:gallery-wide-bold-duotone', 'tone' => ''],
    ['title' => 'Popup Pengumuman', 'desc' => 'Kartu pengumuman pop-up beserta jadwal tanggal aktif.', 'metric' => (($summary['popup_enabled'] ?? false) ? 'Popup Aktif' : 'Popup Nonaktif') . ' · ' . ($summary['announcements_active'] ?? 0) . ' slide', 'url' => route_to('workspace.admin.landing.announcements'), 'ico' => 'solar:bell-bing-bold-duotone', 'tone' => 'is-amber'],
    ['title' => 'Profil Lembaga & Situs', 'desc' => 'Identitas, kontak, jam layanan, peta, sosmed, visi-misi & footer.', 'metric' => 'Site Settings (DB Authoritative)', 'url' => route_to('workspace.admin.landing.profile'), 'ico' => 'solar:buildings-2-bold-duotone', 'tone' => 'is-sky'],
    ['title' => 'Banner 10 Halaman Publik', 'desc' => 'Judul hero, subjudul, placeholder cari & CTA tiap modul portal.', 'metric' => ($summary['banners_total'] ?? 0) . ' halaman terdaftar', 'url' => route_to('workspace.admin.landing.banners'), 'ico' => 'solar:flag-bold-duotone', 'tone' => 'is-emerald'],
    ['title' => 'Pilar, Budaya & Hierarki', 'desc' => '5 Pilar Begawi, PATIK, Hierarki Hukum, Roadmap LKPP & Keamanan.', 'metric' => ($summary['highlights_active'] ?? 0) . ' / ' . ($summary['highlights_total'] ?? 0) . ' item', 'url' => route_to('workspace.admin.landing.highlights'), 'ico' => 'solar:layers-bold-duotone', 'tone' => ''],
    ['title' => 'Portal Mitra Eksternal', 'desc' => 'Tautan ekosistem SPSE, SiRUP, E-Katalog v6, Inaproc & Bela.', 'metric' => ($summary['portals_active'] ?? 0) . ' / ' . ($summary['portals_total'] ?? 0) . ' portal', 'url' => route_to('workspace.admin.landing.portals'), 'ico' => 'solar:link-circle-bold-duotone', 'tone' => 'is-sky'],
    ['title' => 'Testimoni Pengguna', 'desc' => 'Ulasan PPK, Pokja, Penyedia UMKM & Auditor APIP di beranda.', 'metric' => ($summary['testimonials_active'] ?? 0) . ' / ' . ($summary['testimonials_total'] ?? 0) . ' tampil', 'url' => route_to('workspace.admin.landing.testimonials'), 'ico' => 'solar:chat-round-like-bold-duotone', 'tone' => 'is-emerald'],
    ['title' => 'Tim Inovator & Pembina', 'desc' => 'Profil pengarah, pembina & tim pengembang di Beranda & Tentang.', 'metric' => ($summary['team_active'] ?? 0) . ' / ' . ($summary['team_total'] ?? 0) . ' personel', 'url' => route_to('workspace.admin.landing.team'), 'ico' => 'solar:users-group-two-rounded-bold-duotone', 'tone' => 'is-amber'],
    ['title' => 'Widget WhatsApp Helpdesk', 'desc' => 'Nomor WA admin, pesan sambutan & daftar topik konsultasi cepat.', 'metric' => (($summary['wa_enabled'] ?? false) ? 'Aktif' : 'Nonaktif') . ' · ' . ($summary['helpdesk_topics'] ?? 0) . ' topik', 'url' => route_to('workspace.admin.landing.helpdesk'), 'ico' => 'solar:phone-calling-rounded-bold-duotone', 'tone' => 'is-emerald'],
    ['title' => 'Item Unggulan &amp; Hero Berita', 'desc' => 'Tetapkan item unggulan No. Urut 1 per modul dan hero carousel khusus Berita.', 'metric' => ($summary['spotlight_count'] ?? 0) . ' item unggulan aktif', 'url' => route_to('workspace.admin.landing.spotlight'), 'ico' => 'solar:star-shine-bold-duotone', 'tone' => 'is-rose'],
];
?>

<div class="row g-3">
    <?php foreach ($modules as $mod): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <a href="<?= esc($mod['url'], 'attr') ?>" class="wsh-panel p-3 h-100 d-flex flex-column justify-content-between text-decoration-none">
                <div class="d-flex align-items-start gap-3">
                    <div class="wsh-kpi-card__ico <?= esc($mod['tone']) ?>" style="flex-shrink: 0;">
                        <iconify-icon icon="<?= esc($mod['ico']) ?>"></iconify-icon>
                    </div>
                    <div class="min-w-0">
                        <h3 class="h6 fw-bold text-navy mb-1"><?= esc($mod['title']) ?></h3>
                        <p class="small text-muted mb-2" style="line-height: 1.45;"><?= esc($mod['desc']) ?></p>
                    </div>
                </div>
                <div class="pt-2 border-top d-flex align-items-center justify-content-between">
                    <span class="badge bg-primary-subtle text-primary rounded-pill"><?= esc($mod['metric']) ?></span>
                    <span class="small fw-semibold text-primary">Kelola <i class="fas fa-arrow-right ms-1"></i></span>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<?= $this->endSection() ?>
