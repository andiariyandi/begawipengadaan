<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'helpdesk']) ?>

<!-- Pengaturan Widget WA -->
<div class="wsh-panel p-4 mb-3">
    <h2 class="wsh-panel__title mb-1"><iconify-icon icon="solar:phone-calling-rounded-bold-duotone" style="color:#059669;"></iconify-icon><span>Konfigurasi Widget Floating WhatsApp</span></h2>
    <p class="wsh-panel__sub mb-3">Judul, subjudul, nomor WhatsApp tujuan, teaser bubble, dan teks sambutan pada chat popup di seluruh portal.</p>
    <form action="<?= route_to('workspace.admin.landing.helpdesk.settings') ?>" method="post" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Nomor WhatsApp (awalan 62)</label><input type="text" name="wa_phone" class="form-control" value="<?= esc($settings['wa_phone'] ?? '6285117779783') ?>"></div>
        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Judul Header Chat</label><input type="text" name="wa_title" class="form-control" value="<?= esc($settings['wa_title'] ?? 'Helpdesk BegawiPengadaan') ?>"></div>
        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Subjudul Instansi</label><input type="text" name="wa_subtitle" class="form-control" value="<?= esc($settings['wa_subtitle'] ?? 'Biro PBJ Prov. Lampung') ?>"></div>
        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Teks Teaser Bubble</label><input type="text" name="wa_teaser_text" class="form-control" value="<?= esc($settings['wa_teaser_text'] ?? '') ?>"></div>
        <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" name="wa_enabled" value="1" id="waEnabledChk" <?= ($settings['wa_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                <label class="form-check-label small fw-bold text-navy" for="waEnabledChk">Aktifkan Floating Widget WhatsApp di Portal Publik</label>
            </div>
        </div>
        <div class="col-12"><label class="form-label small fw-bold text-navy">Pesan Selamat Datang</label><textarea name="wa_welcome_text" rows="2" class="form-control"><?= esc($settings['wa_welcome_text'] ?? '') ?></textarea></div>
        <div class="col-12 text-end">
            <button type="submit" class="btn btn-primary btn-sm rounded-3 px-4 fw-semibold" data-confirm="Simpan konfigurasi Widget WhatsApp Helpdesk?" data-title="Simpan Widget WA" data-type="success" data-btn-text="Ya, Simpan">
                <i class="fas fa-save me-1"></i> Simpan Konfigurasi WA
            </button>
        </div>
    </form>
</div>

<!-- Daftar Topik Cepat WA -->
<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:chat-dots-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Topik Bantuan Cepat WhatsApp (<?= count($topics) ?>)</span></h2>
            <span class="wsh-panel__sub">Tombol pilihan cepat yang diklik pengunjung untuk memulai pesan WA otomatis.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenTopicModal(null)"><i class="fas fa-plus me-1"></i> Tambah Topik</button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th width="65">Urut</th><th>Topik</th><th>Template Pesan WA</th><th>Status</th><th class="text-end" width="150">Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($topics as $tp): $payload = json_encode($tp, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) ($tp['sort_order'] ?? 1) ?></td>
                        <td><div class="fw-bold text-navy"><?= esc($tp['topic_title']) ?></div><small class="text-muted"><code><?= esc($tp['icon_class'] ?? '') ?></code></small></td>
                        <td class="small text-muted" style="max-width:340px;"><?= esc(mb_strimwidth((string) ($tp['default_message'] ?? ''), 0, 110, '...')) ?></td>
                        <td><span class="badge <?= ! empty($tp['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= ! empty($tp['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenTopicModal(<?= $payload ?>)'><i class="fas fa-edit"></i></button>
                            <form action="<?= route_to('workspace.admin.landing.helpdesk.topic.toggle', $tp['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status aktif topik cepat ini?" data-title="Ubah Status Topik" data-type="warning" data-btn-text="Ya, Ubah"><i class="fas <?= ! empty($tp['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i></button></form>
                            <form action="<?= route_to('workspace.admin.landing.helpdesk.topic.delete', $tp['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus topik &quot;<?= esc($tp['topic_title'], 'attr') ?>&quot;?" data-title="Hapus Topik WA" data-type="danger" data-btn-text="Ya, Hapus"><i class="fas fa-trash-alt"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Topik WA -->
<div class="modal fade" id="wsTopicModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--success"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0" id="wsTopicModalTitle">Tambah Topik WhatsApp</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.landing.helpdesk.topic.save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="tp_id" value="0">
                <div class="modal-body p-4">
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Judul Topik *</label><input type="text" name="topic_title" id="tp_title" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Template Pesan WA *</label><textarea name="default_message" id="tp_msg" rows="3" class="form-control" required></textarea></div>
                    <div class="row g-2">
                        <div class="col-7"><label class="form-label small fw-bold text-navy">Icon Iconify</label><input type="text" name="icon_class" id="tp_ico" class="form-control" value="solar:chat-round-dots-bold"></div>
                        <div class="col-5"><label class="form-label small fw-bold text-navy">Urutan</label><input type="number" name="sort_order" id="tp_sort" class="form-control" min="1" value="<?= count($topics) + 1 ?>"></div>
                    </div>
                    <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="tp_active" checked><label class="form-check-label small fw-semibold text-navy" for="tp_active">Aktif</label></div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"><i class="fas fa-save me-1"></i> Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenTopicModal(data) {
    document.getElementById('wsTopicModalTitle').textContent = data ? 'Ubah Topik WhatsApp' : 'Tambah Topik WhatsApp';
    document.getElementById('tp_id').value       = data ? data.id : 0;
    document.getElementById('tp_title').value    = data ? (data.topic_title || '') : '';
    document.getElementById('tp_msg').value      = data ? (data.default_message || '') : '';
    document.getElementById('tp_ico').value      = data ? (data.icon_class || 'solar:chat-round-dots-bold') : 'solar:chat-round-dots-bold';
    document.getElementById('tp_sort').value     = data ? (data.sort_order || 1) : <?= count($topics) + 1 ?>;
    document.getElementById('tp_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsTopicModal')).show();
}
</script>

<?= $this->endSection() ?>
