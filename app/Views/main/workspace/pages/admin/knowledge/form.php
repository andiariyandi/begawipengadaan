<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$isEdit             = ! empty($item['id']);
$currentType        = (string) old('type', $item['type'] ?? ($defaultType ?? 'article'));
$contentTypes       = $contentTypes ?? [];
$templateCategories = $templateCategories ?? [];
$workflowLabels     = $workflowLabels ?? [];
$stages             = $stages ?? [];
$categories         = $categories ?? [];
$selectedCats       = is_array(old('categories')) ? array_map('intval', old('categories')) : ($selectedCats ?? []);
$selectedTags       = (string) old('tags', $selectedTags ?? '');
$templateFileMeta   = $templateFileMeta ?? null;

$curStatus   = (string) old('workflow_status', $item['workflow_status'] ?? 'published');
$curVis      = (string) old('visibility', $item['visibility'] ?? 'public');
$curStage    = (string) old('procurement_stage', $item['procurement_stage'] ?? '');
$curSeverity = (string) old('case_severity', $item['case_severity'] ?? 'medium');
$curDocCat   = (string) old('document_category', $item['document_category'] ?? 'KAK & Spesifikasi');
$curFeatured = old('featured', $item['featured'] ?? 0);
$curPrio     = old('priority_order', $item['carousel_order'] ?? '');

$coverUrl = '';
if (! empty($item['cover_file_id'])) {
    $ext = strtolower(pathinfo((string) ($item['cover_original_name'] ?? ''), PATHINFO_EXTENSION));
    if ($ext === '' || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        $coverUrl = site_url('file/' . (int) $item['cover_file_id']);
    }
}
?>

<?= view('main/workspace/pages/admin/knowledge/_nav', ['activeKnwTab' => $isEdit ? 'edit' : 'create', 'item' => $item]) ?>

<form id="wsKnowledgeForm" action="<?= route_to('workspace.admin.knowledge.save') ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
    <?php endif; ?>

    <div class="row g-3">
        <!-- Kolom Kiri: Konten & Field Adaptif -->
        <div class="col-12 col-lg-8">
            <div class="wsh-panel p-3 p-md-4 mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                    <div>
                        <h1 class="h5 fw-bold text-navy mb-0"><?= $isEdit ? 'Ubah Konten Bunga Rampai' : 'Tambah Konten Bunga Rampai' ?></h1>
                        <p class="small text-muted mb-0">Pilih tipe konten — kolom formulir akan menyesuaikan secara otomatis.</p>
                    </div>
                    <a href="<?= route_to('workspace.admin.knowledge') ?>" class="btn btn-sm btn-outline-secondary rounded-3">
                        <i class="fas fa-arrow-left me-1"></i>Kembali
                    </a>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-bold text-navy">Tipe Konten <span class="text-danger">*</span></label>
                        <select name="type" id="wsKnwTypeSelect" class="form-select ws-ev-touch-input" required>
                            <?php foreach ($contentTypes as $tk => $tl): ?>
                                <option value="<?= esc($tk, 'attr') ?>" <?= $currentType === $tk ? 'selected' : '' ?>><?= esc($tl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-7">
                        <label class="form-label small fw-bold text-navy" id="wsKnwTitleLabel">Judul Konten / Pertanyaan <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control ws-ev-touch-input" required maxlength="255"
                               value="<?= esc((string) old('title', $item['title'] ?? '')) ?>"
                               placeholder="Tuliskan judul konten atau pertanyaan FAQ...">
                    </div>

                    <!-- Field Khusus Studi Kasus -->
                    <div class="col-12 knw-scope knw-scope-case_study d-none">
                        <div class="row g-3 p-3 rounded-3 border bg-warning-subtle bg-opacity-25">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold text-navy">Unit Kerja / OPD Terkait</label>
                                <input type="text" name="organization_unit" class="form-control ws-ev-touch-input"
                                       value="<?= esc((string) old('organization_unit', $item['organization_unit'] ?? '')) ?>"
                                       placeholder="Contoh: Dinas Kesehatan Provinsi Lampung">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold text-navy">Tingkat Risiko / Dampak</label>
                                <select name="case_severity" class="form-select ws-ev-touch-input">
                                    <?php foreach (['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi', 'critical' => 'Kritis'] as $sk => $sl): ?>
                                        <option value="<?= $sk ?>" <?= $curSeverity === $sk ? 'selected' : '' ?>><?= esc($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Field Khusus Template Dokumen -->
                    <div class="col-12 knw-scope knw-scope-template d-none">
                        <div class="row g-3 p-3 rounded-3 border bg-success-subtle bg-opacity-25">
                            <div class="col-12 col-md-7">
                                <label class="form-label small fw-bold text-navy">Kelompok Format Template</label>
                                <select name="document_category" class="form-select ws-ev-touch-input">
                                    <?php
                                    $matchedCat = array_key_exists($curDocCat, $templateCategories);
                                    if (! $matchedCat && $curDocCat !== ''): ?>
                                        <option value="<?= esc($curDocCat, 'attr') ?>" selected><?= esc($curDocCat) ?></option>
                                    <?php endif;
                                    foreach ($templateCategories as $dk => $dl): ?>
                                        <option value="<?= esc($dk, 'attr') ?>" <?= $curDocCat === $dk ? 'selected' : '' ?>><?= esc($dl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label small fw-bold text-navy">Versi Template</label>
                                <input type="text" name="document_version" class="form-control ws-ev-touch-input"
                                       value="<?= esc((string) old('document_version', $item['document_version'] ?? 'v1.0')) ?>" placeholder="v1.0">
                            </div>
                        </div>
                    </div>

                    <!-- Tahapan Pengadaan (Artikel & Studi Kasus) -->
                    <div class="col-12 col-md-6 knw-scope knw-scope-article knw-scope-case_study d-none">
                        <label class="form-label small fw-bold text-navy">Tahapan Siklus PBJ</label>
                        <select name="procurement_stage" class="form-select ws-ev-touch-input">
                            <option value="">— Umum / Lintas Tahapan —</option>
                            <?php
                            $stageNames = array_map(static fn ($s) => (string) $s['name'], $stages);
                            if ($curStage !== '' && ! in_array($curStage, $stageNames, true)): ?>
                                <option value="<?= esc($curStage, 'attr') ?>" selected><?= esc($curStage) ?></option>
                            <?php endif;
                            foreach ($stageNames as $sn): ?>
                                <option value="<?= esc($sn, 'attr') ?>" <?= $curStage === $sn ? 'selected' : '' ?>><?= esc($sn) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-3 knw-scope knw-scope-article knw-scope-case_study d-none">
                        <label class="form-label small fw-bold text-navy">Estimasi Baca (Menit)</label>
                        <input type="number" name="reading_time" min="1" max="120" class="form-control ws-ev-touch-input"
                               value="<?= (int) old('reading_time', $item['reading_time'] ?? 5) ?>">
                    </div>

                    <div class="col-12 col-md-3 knw-scope knw-scope-article d-none">
                        <label class="form-label small fw-bold text-navy">Tautan Sumber</label>
                        <input type="url" name="source_url" class="form-control ws-ev-touch-input"
                               value="<?= esc((string) old('source_url', $item['source_url'] ?? '')) ?>" placeholder="https://...">
                    </div>

                    <!-- Field Khusus FAQ -->
                    <div class="col-12 col-md-8 knw-scope knw-scope-faq d-none">
                        <label class="form-label small fw-bold text-navy">Dasar Hukum / Rujukan Regulasi</label>
                        <input type="text" name="legal_basis" class="form-control ws-ev-touch-input"
                               value="<?= esc((string) old('legal_basis', $item['legal_basis'] ?? '')) ?>" placeholder="Contoh: Perpres 12/2021 Pasal 54">
                    </div>
                    <div class="col-12 col-md-4 knw-scope knw-scope-faq d-none">
                        <label class="form-label small fw-bold text-navy">Urutan Prioritas FAQ</label>
                        <input type="number" name="sort_order" min="0" class="form-control ws-ev-touch-input"
                               value="<?= (int) old('sort_order', $item['sort_order'] ?? 0) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold text-navy">Ringkasan Eksekutif</label>
                        <textarea name="summary" rows="3" class="form-control"
                                  placeholder="Ringkasan singkat yang ditampilkan pada kartu galeri..."><?= esc((string) old('summary', $item['summary'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold text-navy" id="wsKnwContentLabel">Uraian Lengkap</label>
                        <textarea name="content" rows="10" class="form-control"
                                  placeholder="Tuliskan pembahasan lengkap, jawaban resmi, atau panduan pemakaian template..."><?= esc((string) old('content', $item['content'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12 knw-scope knw-scope-case_study d-none">
                        <label class="form-label small fw-bold text-navy">Solusi &amp; Pelajaran Berharga (Lessons Learned)</label>
                        <textarea name="resolution_summary" rows="3" class="form-control"
                                  placeholder="Tuliskan langkah mitigasi &amp; penyelesaian yang direkomendasikan..."><?= esc((string) old('resolution_summary', $item['resolution_summary'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Taksonomi Kategori & Tagar -->
            <div class="wsh-panel p-3 p-md-4 mb-3">
                <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-tags text-primary me-1"></i>Kategori &amp; Tagar</h2>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy mb-2">Pilar Kategori</label>
                        <div class="d-flex flex-column gap-1">
                            <?php foreach ($categories as $c):
                                $cid = (int) $c['id'];
                            ?>
                                <label class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light-subtle cursor-pointer">
                                    <input type="checkbox" class="form-check-input flex-shrink-0" name="categories[]" value="<?= $cid ?>"
                                           <?= in_array($cid, $selectedCats, true) ? 'checked' : '' ?>>
                                    <span class="small fw-semibold text-dark"><?= esc($c['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy mb-2">Tagar &amp; Kata Kunci</label>
                        <input type="text" name="tags" class="form-control ws-ev-touch-input mb-2"
                               value="<?= esc($selectedTags) ?>" placeholder="HPS, E-Katalog V6, Kontrak, LKPP">
                        <div class="small text-muted">Pisahkan dengan tanda koma (,). Tag baru otomatis ditambahkan ke sistem.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Lampiran Template, Cover Gambar, Publikasi & Unggulan -->
        <div class="col-12 col-lg-4">
            <!-- Berkas Template Dokumen (Terpisah Bersih dari Cover!) -->
            <div class="wsh-panel p-3 mb-3 knw-scope knw-scope-template d-none">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-file-word text-success me-1"></i>Berkas Lampiran Template</h2>
                <?php if ($templateFileMeta): ?>
                    <div class="p-2 rounded-3 bg-success-subtle border border-success-subtle small mb-2 d-flex align-items-center justify-content-between gap-2">
                        <span class="text-truncate text-success-emphasis fw-semibold">
                            <i class="fas fa-check-circle me-1"></i><?= esc($templateFileMeta['original_name']) ?>
                        </span>
                        <span class="badge bg-success"><?= esc(strtoupper((string) ($templateFileMeta['extension'] ?? 'DOC'))) ?></span>
                    </div>
                <?php endif; ?>
                <input type="file" name="template_file" class="form-control ws-ev-touch-input mb-1" accept=".docx,.doc,.xlsx,.xls,.pdf,.pptx,.ppt,.zip">
                <div class="small text-muted">DOCX, XLSX, PDF, PPTX, atau ZIP (Maks 25 MB). Disimpan terpisah dari gambar cover.</div>
            </div>

            <!-- Cover Gambar (Artikel / Studi Kasus / Opsional Template) -->
            <div class="wsh-panel p-3 mb-3 knw-scope knw-scope-article knw-scope-case_study knw-scope-template d-none">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-image text-primary me-1"></i>Gambar Cover (Opsional)</h2>
                <div class="rounded-3 overflow-hidden border bg-light mb-2 d-flex align-items-center justify-content-center" style="aspect-ratio: 16 / 9;">
                    <img id="wsKnwCoverImg" src="<?= esc($coverUrl, 'attr') ?>" alt="Cover Preview" class="w-100 h-100 object-fit-cover <?= $coverUrl === '' ? 'd-none' : '' ?>">
                    <div id="wsKnwCoverFallback" class="text-center text-muted p-3 <?= $coverUrl !== '' ? 'd-none' : '' ?>">
                        <i class="fas fa-image fa-2x mb-1"></i>
                        <div class="small">1200x630 px (JPG/PNG/WEBP, maks 3 MB)</div>
                    </div>
                </div>
                <input type="file" name="cover" id="wsKnwCoverInp" class="form-control ws-ev-touch-input" accept="image/jpeg,image/png,image/webp">
            </div>

            <!-- Status Publikasi & Unggulan -->
            <div class="wsh-panel p-3 mb-3">
                <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-sliders-h text-primary me-1"></i>Publikasi &amp; Urutan Galeri</h2>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Status Publikasi</label>
                    <select name="workflow_status" class="form-select ws-ev-touch-input">
                        <?php foreach ($workflowLabels as $wk => $wl): ?>
                            <option value="<?= esc($wk, 'attr') ?>" <?= $curStatus === $wk ? 'selected' : '' ?>><?= esc($wl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Visibilitas Akses</label>
                    <select name="visibility" class="form-select ws-ev-touch-input">
                        <option value="public" <?= $curVis === 'public' ? 'selected' : '' ?>>Publik (Tampil di Portal)</option>
                        <option value="internal" <?= $curVis === 'internal' ? 'selected' : '' ?>>Internal (Pengguna Login)</option>
                        <option value="restricted" <?= $curVis === 'restricted' ? 'selected' : '' ?>>Terbatas</option>
                    </select>
                </div>
                <div class="p-3 rounded-3 border bg-light-subtle mb-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="featured" id="wsKnwFeatured" value="1" <?= ! empty($curFeatured) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-bold text-navy" for="wsKnwFeatured">
                            <i class="fas fa-star text-warning me-1"></i>Konten Unggulan Galeri
                        </label>
                    </div>
                    <div id="wsKnwPrioWrap" class="<?= empty($curFeatured) ? 'd-none' : '' ?>">
                        <label class="form-label small text-muted mb-1">No. Urut Prioritas Galeri (Opsional)</label>
                        <input type="number" min="1" max="999" name="priority_order" class="form-control form-control-sm ws-ev-touch-input"
                               value="<?= esc((string) $curPrio) ?>" placeholder="1 = Urutan pertama galeri">
                    </div>
                </div>

                <div class="d-none d-lg-grid gap-2">
                    <button type="submit" class="btn btn-primary rounded-3 fw-semibold py-2">
                        <i class="fas fa-save me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Konten' ?>
                    </button>
                    <a href="<?= route_to('workspace.admin.knowledge') ?>" class="btn btn-light border rounded-3">Batal</a>
                </div>
            </div>
        </div>
    </div>

    <div class="ws-mob-sticky-bar d-lg-none">
        <a href="<?= route_to('workspace.admin.knowledge') ?>" class="btn btn-light border rounded-3 px-3">Batal</a>
        <button type="submit" class="btn btn-primary rounded-3 fw-semibold flex-grow-1">
            <i class="fas fa-save me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Konten' ?>
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('has-ws-sticky-dock');

    var typeSel = document.getElementById('wsKnwTypeSelect');
    function syncTypeScopes() {
        var t = typeSel ? typeSel.value : 'article';
        document.querySelectorAll('.knw-scope').forEach(function (el) {
            el.classList.toggle('d-none', !el.classList.contains('knw-scope-' + t));
        });
        var titleLbl = document.getElementById('wsKnwTitleLabel');
        var contLbl  = document.getElementById('wsKnwContentLabel');
        if (titleLbl) titleLbl.innerHTML = (t === 'faq' ? 'Pertanyaan FAQ' : (t === 'template' ? 'Nama Template Dokumen' : 'Judul Konten')) + ' <span class="text-danger">*</span>';
        if (contLbl) contLbl.textContent = t === 'faq' ? 'Uraian Jawaban Resmi' : (t === 'template' ? 'Petunjuk Penggunaan & Catatan Klausul' : (t === 'case_study' ? 'Kronologi & Analisis Kasus' : 'Isi Artikel Lengkap'));
    }
    typeSel && typeSel.addEventListener('change', syncTypeScopes);
    syncTypeScopes();

    var featChk  = document.getElementById('wsKnwFeatured');
    var prioWrap = document.getElementById('wsKnwPrioWrap');
    featChk && featChk.addEventListener('change', function () {
        prioWrap && prioWrap.classList.toggle('d-none', !featChk.checked);
    });

    var covInp = document.getElementById('wsKnwCoverInp');
    var covImg = document.getElementById('wsKnwCoverImg');
    var covFb  = document.getElementById('wsKnwCoverFallback');
    covInp && covInp.addEventListener('change', function () {
        var f = covInp.files && covInp.files[0];
        if (!f) return;
        var r = new FileReader();
        r.onload = function (ev) {
            covImg.src = ev.target.result;
            covImg.classList.remove('d-none');
            covFb && covFb.classList.add('d-none');
        };
        r.readAsDataURL(f);
    });
});
</script>

<?= $this->endSection() ?>
