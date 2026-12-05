<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'spotlight']) ?>

<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <?php
            $spotTabs = [
                'arena'      => 'Arena Belajar',
                'knowledge'  => 'Bunga Rampai',
                'regulation' => 'Regulasi PBJ',
                'news'       => 'Berita PBJ (Hero Carousel)',
                'event'      => 'Event & Agenda',
            ];
            foreach ($spotTabs as $tKey => $tLbl):
            ?>
                <a href="<?= route_to('workspace.admin.landing.spotlight') . '?tab=' . urlencode($tKey) ?>"
                   class="btn btn-sm <?= $tab === $tKey ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?> rounded-3">
                    <?= esc($tLbl) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?php if (! empty($supportsCarousel)): ?>
                <form action="<?= route_to('workspace.admin.landing.spotlight.bulk') ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tab" value="<?= esc($tab, 'attr') ?>">
                    <input type="hidden" name="action" value="disable_all_carousel">
                    <button type="submit" class="btn btn-sm btn-outline-warning rounded-3"
                            data-confirm="Matikan seluruh Hero Carousel di tab Berita PBJ?"
                            data-title="Reset Hero Carousel" data-type="warning" data-btn-text="Ya, Nonaktifkan">
                        <i class="fas fa-images me-1"></i> Reset Hero Carousel
                    </button>
                </form>
            <?php endif; ?>
            <form action="<?= route_to('workspace.admin.landing.spotlight.bulk') ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="tab" value="<?= esc($tab, 'attr') ?>">
                <input type="hidden" name="action" value="disable_all_featured">
                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"
                        data-confirm="Reset seluruh status Item Unggulan dan nomor urutan prioritas di tab <?= esc($spotTabs[$tab] ?? $tab, 'attr') ?>?"
                        data-title="Reset Item Unggulan" data-type="danger" data-btn-text="Ya, Reset Semua">
                    <i class="fas fa-power-off me-1"></i> Reset Unggulan Tab Ini
                </button>
            </form>
        </div>
    </div>

    <div class="alert alert-info border-0 bg-info-subtle text-dark py-2 px-3 small mb-3 rounded-3">
        <i class="fas fa-info-circle text-info me-1"></i>
        <?php if (! empty($supportsCarousel)): ?>
            <strong>Berita PBJ</strong> masih menampilkan <strong>Hero Slider Carousel</strong> di halaman utama Berita. Mengaktifkan <em>Unggulan</em> atau <em>Hero Carousel</em> otomatis menempatkan berita tersebut pada <strong>No. Urut Pertama (#1)</strong>, diikuti berita terbit terbaru.
        <?php else: ?>
            Modul <strong><?= esc($spotTabs[$tab] ?? $tab) ?></strong> tidak lagi memakai Hero Carousel; pengaturan di sini berfokus pada <strong>Item Unggulan</strong>. Saat diaktifkan sebagai <em>Unggulan</em>, item otomatis menempati <strong>No. Urut Pertama (#1)</strong> di galeri/katalog publik, diikuti item tanggal terbaru.
        <?php endif; ?>
    </div>

    <form action="<?= route_to('workspace.admin.landing.spotlight.settings') ?>" method="post" class="row g-2 align-items-end pt-2 border-top">
        <?= csrf_field() ?>
        <input type="hidden" name="group" value="<?= esc($cfgGroup, 'attr') ?>">
        <div class="col-md-5">
            <label class="form-label small fw-bold text-navy mb-1">
                <?= ! empty($supportsCarousel) ? 'Mode Hero Carousel & Tampilan Berita' : 'Mode Prioritas Tampil (' . esc($spotTabs[$tab] ?? $tab) . ')' ?>
            </label>
            <select name="spotlight_mode" class="form-select form-select-sm">
                <option value="all" <?= ($cfg['spotlight_mode'] ?? 'all') === 'all' ? 'selected' : '' ?>>Semua Terbit Terbaru (Unggulan di Urutan #1)</option>
                <option value="featured_only" <?= ($cfg['spotlight_mode'] ?? '') === 'featured_only' ? 'selected' : '' ?>>Hanya Item Unggulan Terpilih</option>
                <?php if (! empty($supportsCarousel)): ?>
                    <option value="carousel_only" <?= ($cfg['spotlight_mode'] ?? '') === 'carousel_only' ? 'selected' : '' ?>>Hanya Berita Hero Carousel Terpilih</option>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold text-navy mb-1">Maksimal Item Sorotan (3–15)</label>
            <input type="number" name="spotlight_limit" class="form-control form-control-sm" min="3" max="15" value="<?= (int) ($cfg['spotlight_limit'] ?? 6) ?>">
        </div>
        <div class="col-md-4 text-md-end">
            <button type="submit" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold"
                    data-confirm="Terapkan konfigurasi prioritas item unggulan di portal publik?" data-title="Simpan Pengaturan" data-type="info" data-btn-text="Simpan">
                <i class="fas fa-save me-1"></i> Simpan Pengaturan
            </button>
        </div>
    </form>
</div>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title">
                <iconify-icon icon="solar:star-shine-bold-duotone" style="color:#d97706;"></iconify-icon>
                <span><?= ! empty($supportsCarousel) ? 'Konten Berita, Unggulan & Hero Carousel' : 'Daftar Item & Pengaturan Unggulan' ?> (<?= count($items) ?>)</span>
            </h2>
            <span class="wsh-panel__sub">Aktifkan tombol <strong>Unggulan</strong> untuk otomatis menempatkan item/produk sebagai <strong>Urutan #1</strong> di galeri Landing Page.</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Tipe</th>
                    <th>Judul &amp; Tanggal Terbit</th>
                    <?php if (! empty($supportsCarousel)): ?>
                        <th>Hero Carousel</th>
                    <?php endif; ?>
                    <th>Status Unggulan</th>
                    <th width="160">No. Urut Prioritas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><span class="badge bg-info-subtle text-info"><?= esc($it['type']) ?></span></td>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($it['title']) ?></div>
                            <div class="small text-muted"><?= esc($it['sub']) ?></div>
                        </td>
                        <?php if (! empty($supportsCarousel)): ?>
                            <td>
                                <form action="<?= route_to('workspace.admin.landing.spotlight.toggle') ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="feature" value="<?= esc($it['feature'], 'attr') ?>">
                                    <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                                    <input type="hidden" name="field" value="carousel">
                                    <button type="submit" class="btn btn-sm <?= ! empty($it['carousel_enabled']) ? 'btn-success' : 'btn-outline-secondary' ?> rounded-pill px-3">
                                        <?= ! empty($it['carousel_enabled']) ? 'Carousel #Aktif' : 'Biasa' ?>
                                    </button>
                                </form>
                            </td>
                        <?php endif; ?>
                        <td>
                            <form action="<?= route_to('workspace.admin.landing.spotlight.toggle') ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="feature" value="<?= esc($it['feature'], 'attr') ?>">
                                <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                                <input type="hidden" name="field" value="featured">
                                <button type="submit" class="btn btn-sm <?= ! empty($it['featured']) ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' ?> rounded-pill px-3">
                                    <?php if (! empty($it['featured'])): ?>
                                        <i class="fas fa-star me-1"></i>Unggulan<?= ! empty($it['order']) ? ' #' . (int) $it['order'] : '' ?>
                                    <?php else: ?>
                                        Jadikan Unggulan
                                    <?php endif; ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <form action="<?= route_to('workspace.admin.landing.spotlight.order') ?>" method="post" class="d-flex gap-1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="feature" value="<?= esc($it['feature'], 'attr') ?>">
                                <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                                <input type="number" name="order" min="1" class="form-control form-control-sm" value="<?= esc((string) ($it['order'] ?? '')) ?>" placeholder="-" style="width:70px;">
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Simpan Urutan Manual"><i class="fas fa-check"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
