<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'profile']) ?>

<form action="<?= route_to('workspace.admin.landing.profile.save') ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <!-- 1. Identitas, Logo & Deskripsi Portal -->
    <div class="wsh-panel p-4 mb-3">
        <h2 class="wsh-panel__title mb-1"><iconify-icon icon="solar:buildings-2-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Identitas Lembaga &amp; Brand Portal</span></h2>
        <p class="wsh-panel__sub mb-3">Seluruh perubahan disinkronkan langsung ke Header, Footer, Beranda, Tentang Kami, dan Halaman Kontak.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Nama Aplikasi</label>
                <input type="text" name="general[app_name]" class="form-control" value="<?= esc($general['app_name'] ?? 'BegawiPengadaan') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Tagline Utama</label>
                <input type="text" name="general[tagline]" class="form-control" value="<?= esc($general['tagline'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Nama Instansi / Lembaga</label>
                <input type="text" name="organization[agency_name]" class="form-control" value="<?= esc($organization['agency_name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Unit Provinsi / Induk</label>
                <input type="text" name="organization[provincial_unit]" class="form-control" value="<?= esc($organization['provincial_unit'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Level Kematangan UKPBJ</label>
                <input type="text" name="organization[institution_level]" class="form-control" value="<?= esc($organization['institution_level'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Predikat Zona Integritas</label>
                <input type="text" name="organization[institution_zone]" class="form-control" value="<?= esc($organization['institution_zone'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-bold text-navy">Deskripsi Organisasi (Footer &amp; Seksi Ekosistem Beranda)</label>
                <textarea name="organization[description]" rows="2" class="form-control"><?= esc($organization['description'] ?? ($general['app_description'] ?? '')) ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label small fw-bold text-navy">Deskripsi Aplikasi (Meta &amp; Fallback)</label>
                <textarea name="general[app_description]" rows="2" class="form-control"><?= esc($general['app_description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold text-navy">Logo Header</label>
                <input type="file" name="logo_file" class="form-control form-control-sm mb-1" accept="image/*">
                <input type="text" name="organization[logo_url]" class="form-control form-control-sm" value="<?= esc($organization['logo_url'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold text-navy">Logo Footer</label>
                <input type="file" name="logo_footer_file" class="form-control form-control-sm mb-1" accept="image/*">
                <input type="text" name="organization[logo_footer_url]" class="form-control form-control-sm" value="<?= esc($organization['logo_footer_url'] ?? 'assets/main/images/resources/site-footer-logo-2.png') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold text-navy">Stempel / Seal Lembaga</label>
                <input type="file" name="seal_file" class="form-control form-control-sm mb-1" accept="image/*">
                <input type="text" name="organization[seal_url]" class="form-control form-control-sm" value="<?= esc($organization['seal_url'] ?? '') ?>">
            </div>
        </div>
    </div>

    <!-- 2. Kontak, Jam Layanan, Peta & Footer -->
    <div class="wsh-panel p-4 mb-3">
        <h2 class="wsh-panel__title mb-3"><iconify-icon icon="solar:map-point-bold-duotone" style="color:#059669;"></iconify-icon><span>Kontak Resmi, Jam Layanan, Peta &amp; Footer</span></h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-navy">Telepon / Hotline</label>
                <input type="text" name="organization[phone]" class="form-control" value="<?= esc($organization['phone'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold text-navy">Email Utama</label>
                <input type="email" name="organization[email]" class="form-control" value="<?= esc($organization['email'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold text-navy">Email Alternatif / LPSE</label>
                <input type="email" name="organization[email_alt]" class="form-control" value="<?= esc($organization['email_alt'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-bold text-navy">Alamat Lengkap</label>
                <textarea name="organization[address]" rows="2" class="form-control"><?= esc($organization['address'] ?? '') ?></textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-navy">Jam Ringkas (Footer)</label>
                <input type="text" name="organization[operational_hours]" class="form-control" value="<?= esc($organization['operational_hours'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-navy">Jam Senin–Kamis (Kontak)</label>
                <input type="text" name="organization[hours_weekday]" class="form-control" value="<?= esc($organization['hours_weekday'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-navy">Jam Jumat (Kontak)</label>
                <input type="text" name="organization[hours_friday]" class="form-control" value="<?= esc($organization['hours_friday'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-navy">Akhir Pekan (Kontak)</label>
                <input type="text" name="organization[hours_weekend]" class="form-control" value="<?= esc($organization['hours_weekend'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Link Google Maps (Arah Lokasi)</label>
                <input type="url" name="organization[maps_dir_link]" class="form-control" value="<?= esc($organization['maps_dir_link'] ?? ($organization['google_maps_url'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">URL Embed Iframe Google Maps</label>
                <input type="url" name="organization[maps_embed_url]" class="form-control" value="<?= esc($organization['maps_embed_url'] ?? '') ?>">
            </div>
            <div class="col-md-3"><label class="form-label small fw-bold text-navy">Facebook URL</label><input type="url" name="social[facebook_url]" class="form-control" value="<?= esc($social['facebook_url'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-bold text-navy">Instagram URL</label><input type="url" name="social[instagram_url]" class="form-control" value="<?= esc($social['instagram_url'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-bold text-navy">YouTube URL</label><input type="url" name="social[youtube_url]" class="form-control" value="<?= esc($social['youtube_url'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label small fw-bold text-navy">LinkedIn URL</label><input type="url" name="social[linkedin_url]" class="form-control" value="<?= esc($social['linkedin_url'] ?? '') ?>"></div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Teks Hak Cipta Footer <span class="text-muted fw-normal">({year} otomatis tahun berjalan)</span></label>
                <input type="text" name="footer[copyright_text]" class="form-control" value="<?= esc($footer['copyright_text'] ?? 'Copyright © {year} BegawiPengadaan. Pemerintah Provinsi Lampung.') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-bold text-navy">Subteks / Slogan Footer</label>
                <input type="text" name="footer[subtext]" class="form-control" value="<?= esc($footer['subtext'] ?? '') ?>">
            </div>
        </div>
    </div>

    <!-- 3. Visi Misi, Filosofi & Maklumat -->
    <div class="wsh-panel p-4 mb-3">
        <h2 class="wsh-panel__title mb-3"><iconify-icon icon="solar:document-text-bold-duotone" style="color:#d97706;"></iconify-icon><span>Visi, Misi, Filosofi "Begawi" &amp; Maklumat Pelayanan</span></h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label small fw-bold text-navy">Judul Visi</label><input type="text" name="vision_mission[vision_title]" class="form-control" value="<?= esc($visionMission['vision_title'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small fw-bold text-navy">Fokus Strategis</label><input type="text" name="vision_mission[vision_focus]" class="form-control" value="<?= esc($visionMission['vision_focus'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label small fw-bold text-navy">Pernyataan Visi</label><textarea name="vision_mission[vision_statement]" rows="2" class="form-control"><?= esc($visionMission['vision_statement'] ?? '') ?></textarea></div>
            <div class="col-12"><label class="form-label small fw-bold text-navy">Daftar Misi (1 baris = 1 butir misi)</label><textarea name="vision_mission[mission_items_raw]" rows="5" class="form-control"><?= esc($missionRaw) ?></textarea></div>
            <div class="col-md-6"><label class="form-label small fw-bold text-navy">Judul Filosofi</label><input type="text" name="philosophy[philosophy_title]" class="form-control" value="<?= esc($philosophy['philosophy_title'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small fw-bold text-navy">Kutipan Filosofi</label><input type="text" name="philosophy[philosophy_quote]" class="form-control" value="<?= esc($philosophy['philosophy_quote'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small fw-bold text-navy">Paragraf Filosofi 1</label><textarea name="philosophy[philosophy_p1]" rows="3" class="form-control"><?= esc($philosophy['philosophy_p1'] ?? '') ?></textarea></div>
            <div class="col-md-6"><label class="form-label small fw-bold text-navy">Paragraf Filosofi 2</label><textarea name="philosophy[philosophy_p2]" rows="3" class="form-control"><?= esc($philosophy['philosophy_p2'] ?? '') ?></textarea></div>
            <div class="col-12"><label class="form-label small fw-bold text-navy">Teks Maklumat Pelayanan</label><textarea name="pledge[maklumat_pelayanan]" rows="3" class="form-control"><?= esc($pledge['maklumat_pelayanan'] ?? '') ?></textarea></div>
        </div>
    </div>

    <div class="text-end">
        <button type="submit" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold"
                data-confirm="Simpan seluruh pembaruan profil lembaga, kontak, dan footer ke sistem?"
                data-title="Simpan Profil Lembaga" data-type="success" data-btn-text="Ya, Simpan Semua">
            <i class="fas fa-save me-1"></i> Simpan Semua Pengaturan Lembaga
        </button>
    </div>
</form>

<?= $this->endSection() ?>
