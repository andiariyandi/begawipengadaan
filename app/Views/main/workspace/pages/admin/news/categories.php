<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/news/_nav', ['activeNewsTab' => 'categories']) ?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Kelola Kategori Berita PBJ</h1>
            <p class="small text-muted mb-0">Kategori yang aktif otomatis muncul di filter sidebar dan dropdown halaman Berita Portal Publik.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenNewsCatModal(null)">
            <i class="fas fa-plus me-1"></i>Tambah Kategori Baru
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama Kategori &amp; Slug</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Berita</th>
                    <th>Status</th>
                    <th class="text-end" width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kategori berita.</td></tr>
                <?php else: foreach ($categories as $cat):
                    $payload = json_encode($cat, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($cat['name']) ?></div>
                            <code class="small text-muted"><?= esc($cat['slug']) ?></code>
                        </td>
                        <td class="small text-muted"><?= esc(mb_strimwidth((string) ($cat['description'] ?? '-'), 0, 110, '...')) ?></td>
                        <td><span class="badge bg-primary-subtle text-primary"><?= (int) ($cat['news_count'] ?? 0) ?> berita</span></td>
                        <td>
                            <span class="badge <?= ! empty($cat['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= ! empty($cat['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenNewsCatModal(<?= $payload ?>)' title="Ubah Kategori">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.news.categories.toggle', $cat['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" title="Toggle Aktif"
                                        data-confirm="Ubah status aktif kategori &quot;<?= esc($cat['name'], 'attr') ?>&quot;?"
                                        data-title="Ubah Status Kategori" data-type="warning" data-btn-text="Ya, Ubah">
                                    <i class="fas <?= ! empty($cat['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.news.categories.delete', $cat['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus kategori &quot;<?= esc($cat['name'], 'attr') ?>&quot;? (Hanya dapat dihapus jika belum digunakan oleh berita)"
                                        data-title="Hapus Kategori" data-type="danger" data-btn-text="Ya, Hapus">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah / Ubah Kategori Berita -->
<div class="modal fade" id="wsNewsCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= route_to('workspace.admin.news.categories.save') ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ncId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="ncModalTitle">Tambah Kategori Berita</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="ncName" class="form-control" required maxlength="255" placeholder="Contoh: Pengumuman Resmi">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Slug (opsional)</label>
                    <input type="text" name="slug" id="ncSlug" class="form-control" maxlength="255" placeholder="otomatis-dari-nama">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Kanal Kategori</label>
                    <textarea name="description" id="ncDesc" rows="3" class="form-control" placeholder="Penjelasan singkat ruang lingkup topik kategori ini..."></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="ncActive" value="1" checked>
                    <label class="form-check-label small fw-semibold" for="ncActive">Aktif di Portal Publik</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<script>
window.wsOpenNewsCatModal = function (cat) {
    document.getElementById('ncModalTitle').textContent = cat ? 'Ubah Kategori Berita' : 'Tambah Kategori Berita Baru';
    document.getElementById('ncId').value = cat ? cat.id : '';
    document.getElementById('ncName').value = cat ? (cat.name || '') : '';
    document.getElementById('ncSlug').value = cat ? (cat.slug || '') : '';
    document.getElementById('ncDesc').value = cat ? (cat.description || '') : '';
    document.getElementById('ncActive').checked = cat ? !!Number(cat.is_active) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsNewsCategoryModal')).show();
};
</script>

<?= $this->endSection() ?>
