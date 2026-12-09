<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$isEdit         = ! empty($item['id']);
$categories     = $categories ?? [];
$stages         = $stages ?? [];
$competencies   = $competencies ?? [];
$attachedStages = $attachedStages ?? [];
$attachedComps  = $attachedComps ?? [];
$legalStatuses  = $legalStatuses ?? [];
$workflowLabels = $workflowLabels ?? [];

$selCatId   = (int) old('category_id', $item['category_id'] ?? ($categories[0]['id'] ?? 0));
$curLeg     = (string) old('legal_status', $item['legal_status'] ?? 'active');
$curWf      = (string) old('workflow_status', $item['workflow_status'] ?? ($isEdit ? 'published' : 'published'));
$curVis     = (string) old('visibility', $item['visibility'] ?? 'public');
$curFeat    = old('is_featured', $item['is_featured'] ?? 0);
$curPrio    = old('priority_order', $item['carousel_order'] ?? '');

$postStages = old('stages');
$selStages  = is_array($postStages) ? array_map('intval', $postStages) : $attachedStages;
$postComps  = old('competencies');
$selComps   = is_array($postComps) ? array_map('intval', $postComps) : $attachedComps;

$officialVal  = old('official_date', ! empty($item['official_date']) ? date('Y-m-d', strtotime((string) $item['official_date'])) : '');
$effectiveVal = old('effective_date', ! empty($item['effective_date']) ? date('Y-m-d', strtotime((string) $item['effective_date'])) : '');
?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => $isEdit ? 'edit' : 'create', 'item' => $item]) ?>

<form id="wsRegForm" action="<?= route_to('workspace.admin.regulations.save') ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
    <?php endif; ?>

    <div class="row g-3">
        <!-- Kolom Utama: Identitas, Ringkasan, Relasi Tahapan & Kompetensi -->
        <div class="col-12 col-lg-8">
            <div class="wsh-panel p-3 p-md-4 mb-3">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                    <div>
                        <h1 class="h5 fw-bold text-navy mb-0"><?= $isEdit ? 'Ubah Naskah Regulasi' : 'Tambah Naskah Regulasi PBJ' ?></h1>
                        <p class="small text-muted mb-0">Lengkapi metadata hukum resmi, nomor dokumen, penerbit, dan kata kunci penelusuran.</p>
                    </div>
                    <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-sm btn-outline-secondary rounded-3">
                        <i class="fas fa-arrow-left me-1"></i>Kembali
                    </a>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy">Kategori Regulasi <span class="text-danger">*</span></label>
                        <select name="category_id" id="regCategoryId" class="form-select ws-ev-touch-input" required>
                            <option value="">— Pilih Kategori —</option>
                            <?php foreach ($categories as $c):
                                $cCover = ! empty($c['icon_file_id']) ? site_url('file/' . (int) $c['icon_file_id']) : '';
                            ?>
                                <option value="<?= (int) $c['id'] ?>"
                                        data-cover-url="<?= esc($cCover, 'attr') ?>"
                                        data-cat-name="<?= esc($c['name'], 'attr') ?>"
                                        data-icon="<?= esc($c['icon_class'] ?? 'solar:document-outline', 'attr') ?>"
                                        <?= $selCatId === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= esc($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy">Penerbit / Instansi Penetap <span class="text-danger">*</span></label>
                        <input type="text" name="issuer_name" class="form-control ws-ev-touch-input" required maxlength="255"
                               value="<?= esc((string) old('issuer_name', $item['issuer_name'] ?? 'Presiden Republik Indonesia')) ?>"
                               placeholder="Contoh: Kepala LKPP RI / Gubernur Lampung">
                    </div>

                    <div class="col-12 col-md-8">
                        <label class="form-label small fw-bold text-navy">Nomor Dokumen Regulasi <span class="text-danger">*</span></label>
                        <input type="text" name="document_number" class="form-control ws-ev-touch-input" required maxlength="255"
                               value="<?= esc((string) old('document_number', $item['document_number'] ?? '')) ?>"
                               placeholder="Contoh: Peraturan Presiden Nomor 12 Tahun 2021">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-navy">Tahun Terbit <span class="text-danger">*</span></label>
                        <input type="number" name="document_year" class="form-control ws-ev-touch-input" required min="1945" max="2100"
                               value="<?= esc((string) old('document_year', $item['document_year'] ?? date('Y'))) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold text-navy">Judul Lengkap / Tentang <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control ws-ev-touch-input" required maxlength="255"
                               value="<?= esc((string) old('title', $item['title'] ?? '')) ?>"
                               placeholder="Contoh: Perubahan atas Peraturan Presiden No. 16 Tahun 2018 tentang Pengadaan Barang/Jasa Pemerintah">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy">Tanggal Ditetapkan</label>
                        <input type="date" name="official_date" class="form-control ws-ev-touch-input" value="<?= esc((string) $officialVal) ?>">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy">Tanggal Mulai Berlaku</label>
                        <input type="date" name="effective_date" class="form-control ws-ev-touch-input" value="<?= esc((string) $effectiveVal) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold text-navy">Ringkasan Pokok Muatan Regulasi</label>
                        <textarea name="summary" rows="4" class="form-control"
                                  placeholder="Jelaskan ruang lingkup, substansi utama, dan perubahan kunci dalam regulasi ini..."><?= esc((string) old('summary', $item['summary'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy">Kata Kunci Penelusuran</label>
                        <input type="text" name="keywords" class="form-control ws-ev-touch-input" maxlength="500"
                               value="<?= esc((string) old('keywords', $item['keywords'] ?? '')) ?>"
                               placeholder="Contoh: hps, tkdn, usaha kecil, e-katalog">
                        <div class="form-text">Dipakai untuk pencarian cepat di Portal Regulasi Publik.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy">Tautan JDIH / Sumber Resmi</label>
                        <input type="url" name="official_source_url" class="form-control ws-ev-touch-input" maxlength="2048"
                               value="<?= esc((string) old('official_source_url', $item['official_source_url'] ?? '')) ?>"
                               placeholder="https://jdih.lkpp.go.id/...">
                    </div>
                </div>
            </div>

            <!-- Pemetaan Tahapan Siklus PBJ & Kompetensi -->
            <div class="wsh-panel p-3 p-md-4 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-stream text-primary me-1"></i>Tahapan Siklus PBJ Terkait</h2>
                <p class="small text-muted mb-3">Pilih tahapan siklus pengadaan yang diatur atau dipengaruhi oleh regulasi ini.</p>
                <div class="row g-2 mb-4">
                    <?php if (empty($stages)): ?>
                        <div class="col-12 small text-muted">Belum ada tahapan PBJ aktif.</div>
                    <?php else: foreach ($stages as $stg):
                        $sid = (int) $stg['id'];
                    ?>
                        <div class="col-12 col-sm-6">
                            <label class="d-flex align-items-start gap-2 p-2 rounded-3 border bg-light-subtle cursor-pointer h-100">
                                <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" name="stages[]" value="<?= $sid ?>"
                                       <?= in_array($sid, $selStages, true) ? 'checked' : '' ?>>
                                <div>
                                    <div class="small fw-bold text-navy"><?= esc($stg['name']) ?></div>
                                    <?php if (! empty($stg['description'])): ?>
                                        <div class="text-muted" style="font-size: 0.72rem;"><?= esc(mb_strimwidth((string) $stg['description'], 0, 80, '...')) ?></div>
                                    <?php endif; ?>
                                </div>
                            </label>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-medal text-warning me-1"></i>Kompetensi PBJ Terkait</h2>
                <div class="row g-2">
                    <?php if (empty($competencies)): ?>
                        <div class="col-12 small text-muted">Belum ada data kompetensi aktif.</div>
                    <?php else: foreach ($competencies as $cmp):
                        $cid = (int) $cmp['id'];
                    ?>
                        <div class="col-12 col-sm-6">
                            <label class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light-subtle cursor-pointer">
                                <input type="checkbox" class="form-check-input flex-shrink-0" name="competencies[]" value="<?= $cid ?>"
                                       <?= in_array($cid, $selComps, true) ? 'checked' : '' ?>>
                                <span class="small fw-semibold text-dark"><?= esc($cmp['name']) ?></span>
                            </label>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Cover Otomatis Kategori, Naskah PDF/DOCX, Status & Urutan Galeri -->
        <div class="col-12 col-lg-4">
            <!-- Pratinjau Cover Otomatis dari Kategori -->
            <div class="wsh-panel p-3 mb-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-image text-primary me-1"></i>Cover Regulasi (Dari Kategori)</h2>
                    <a href="<?= route_to('workspace.admin.regulations.categories') ?>" class="small text-decoration-none fw-semibold">Atur Cover</a>
                </div>
                <div class="rounded-3 overflow-hidden border bg-light mb-2 position-relative" style="aspect-ratio: 16 / 9;">
                    <img id="wsRegCatCoverImg" src="" alt="Cover Kategori" class="w-100 h-100 object-fit-cover d-none">
                    <div id="wsRegCatCoverFallback" class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-muted p-3 text-center">
                        <i class="fas fa-balance-scale fa-2x mb-2 text-primary"></i>
                        <span class="small fw-semibold" id="wsRegCatCoverName">Pilih Kategori Regulasi</span>
                    </div>
                </div>
                <p class="small text-muted mb-0">
                    Input cover manual ditiadakan agar tampilan seluruh regulasi seragam dan otomatis mengikuti cover resmi kategorinya.
                </p>
            </div>

            <!-- Upload Naskah Dokumen -->
            <div class="wsh-panel p-3 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2">
                    <i class="fas fa-file-pdf text-danger me-1"></i><?= $isEdit ? 'Unggah Naskah / Versi Baru' : 'Berkas Naskah Regulasi' ?>
                </h2>
                <?php if ($isEdit && ! empty($item['current_file_id'])): ?>
                    <div class="p-2 rounded-3 bg-success-subtle border border-success-subtle small mb-2 d-flex align-items-center justify-content-between gap-2">
                        <span class="text-success-emphasis fw-semibold">
                            <i class="fas fa-check-circle me-1"></i>Versi #<?= (int) ($item['current_version_number'] ?? 1) ?> Aktif
                        </span>
                        <a href="<?= site_url('file/' . (int) $item['current_file_id']) ?>" target="_blank" class="btn btn-sm btn-success py-0 px-2 rounded-2">Lihat</a>
                    </div>
                <?php endif; ?>
                <input type="file" name="file" id="wsRegDocFile" class="form-control ws-ev-touch-input mb-2" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                <div id="wsRegFileFeedback" class="small text-muted mb-2">Format PDF, DOC, atau DOCX (maksimal 20 MB).<?= $isEdit ? ' Kosongkan jika tidak mengubah berkas.' : '' ?></div>
                <?php if ($isEdit): ?>
                    <label class="form-label small fw-semibold text-navy mb-1">Catatan Pembaruan Versi (Changelog)</label>
                    <input type="text" name="changelog" class="form-control form-control-sm ws-ev-touch-input" placeholder="Contoh: Penyesuaian lampiran revisi tahun berjalan">
                <?php endif; ?>
            </div>

            <!-- Status Hukum, Publikasi & Unggulan Galeri -->
            <div class="wsh-panel p-3 mb-3">
                <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-sliders-h text-primary me-1"></i>Status &amp; Tampilan Galeri</h2>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Status Legalitas</label>
                    <select name="legal_status" class="form-select ws-ev-touch-input">
                        <?php foreach ($legalStatuses as $lk => $ll): ?>
                            <option value="<?= esc($lk, 'attr') ?>" <?= $curLeg === $lk ? 'selected' : '' ?>><?= esc($ll) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Status Publikasi (Workflow)</label>
                    <select name="workflow_status" class="form-select ws-ev-touch-input">
                        <?php foreach (['published' => 'Dipublikasikan', 'draft' => 'Draft', 'submitted' => 'Diajukan Review', 'in_review' => 'Sedang Ditinjau', 'approved' => 'Disetujui', 'archived' => 'Diarsipkan'] as $wk => $wl): ?>
                            <option value="<?= esc($wk, 'attr') ?>" <?= $curWf === $wk ? 'selected' : '' ?>><?= esc($wl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Visibilitas Akses</label>
                    <select name="visibility" class="form-select ws-ev-touch-input">
                        <option value="public" <?= $curVis === 'public' ? 'selected' : '' ?>>Publik (Portal Terbuka)</option>
                        <option value="internal" <?= $curVis === 'internal' ? 'selected' : '' ?>>Internal (Pengguna Login)</option>
                        <option value="restricted" <?= $curVis === 'restricted' ? 'selected' : '' ?>>Terbatas</option>
                    </select>
                </div>

                <div class="p-3 rounded-3 border bg-light-subtle mb-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="regIsFeatured" value="1" <?= ! empty($curFeat) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-bold text-navy" for="regIsFeatured">
                            <i class="fas fa-star text-warning me-1"></i>Regulasi Unggulan Galeri
                        </label>
                    </div>
                    <div id="regPriorityWrap" class="<?= empty($curFeat) ? 'd-none' : '' ?>">
                        <label class="form-label small text-muted mb-1">No. Urut Prioritas Galeri (Opsional)</label>
                        <input type="number" min="1" max="999" name="priority_order" class="form-control form-control-sm ws-ev-touch-input"
                               value="<?= esc((string) $curPrio) ?>" placeholder="1 = Paling awal di galeri">
                    </div>
                </div>

                <div class="d-none d-lg-grid gap-2">
                    <button type="submit" class="btn btn-primary rounded-3 fw-semibold py-2">
                        <i class="fas fa-save me-1"></i><?= $isEdit ? 'Simpan Perubahan Regulasi' : 'Simpan & Publikasikan' ?>
                    </button>
                    <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-light border rounded-3">Batal</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Sticky Mobile Submit Bar -->
    <div class="ws-mob-sticky-bar d-lg-none">
        <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-light border rounded-3 px-3">Batal</a>
        <button type="submit" class="btn btn-primary rounded-3 fw-semibold flex-grow-1">
            <i class="fas fa-save me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Regulasi' ?>
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('has-ws-sticky-dock');

    var catSel = document.getElementById('regCategoryId');
    var imgEl  = document.getElementById('wsRegCatCoverImg');
    var fbEl   = document.getElementById('wsRegCatCoverFallback');
    var nameEl = document.getElementById('wsRegCatCoverName');

    function syncCatCover() {
        if (!catSel) return;
        var opt = catSel.options[catSel.selectedIndex];
        var url = opt ? opt.getAttribute('data-cover-url') : '';
        var nm  = opt ? opt.getAttribute('data-cat-name') : 'Pilih Kategori Regulasi';
        if (nameEl) nameEl.textContent = nm || 'Pilih Kategori Regulasi';
        if (url && imgEl) {
            imgEl.src = url;
            imgEl.classList.remove('d-none');
            fbEl && fbEl.classList.add('d-none');
        } else {
            imgEl && imgEl.classList.add('d-none');
            fbEl && fbEl.classList.remove('d-none');
        }
    }
    catSel && catSel.addEventListener('change', syncCatCover);
    syncCatCover();

    var featChk  = document.getElementById('regIsFeatured');
    var prioWrap = document.getElementById('regPriorityWrap');
    featChk && featChk.addEventListener('change', function () {
        prioWrap && prioWrap.classList.toggle('d-none', !featChk.checked);
    });

    var docInp = document.getElementById('wsRegDocFile');
    var fbTxt  = document.getElementById('wsRegFileFeedback');
    docInp && docInp.addEventListener('change', function () {
        var f = docInp.files && docInp.files[0];
        if (!f) return;
        var mb = (f.size / (1024 * 1024)).toFixed(2);
        if (f.size > 20 * 1024 * 1024) {
            fbTxt.innerHTML = '<span class="text-danger fw-bold">Ukuran ' + mb + ' MB melebihi batas maksimal 20 MB!</span>';
            docInp.value = '';
        } else {
            fbTxt.innerHTML = '<span class="text-success fw-semibold">Berkas siap diunggah (' + mb + ' MB).</span>';
        }
    });
});
</script>

<?= $this->endSection() ?>
