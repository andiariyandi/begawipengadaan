<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$isEdit               = ! empty($item['id']);
$categories           = $categories ?? [];
$stages               = $stages ?? [];
$competencies         = $competencies ?? [];
$attachedStages       = $attachedStages ?? [];
$attachedComps        = $attachedComps ?? [];
$documentTypes        = $documentTypes ?? [];
$documentNatures      = $documentNatures ?? [];
$ownerUnits           = $ownerUnits ?? [];
$applicationScopes    = $applicationScopes ?? [];
$legalStatuses        = $legalStatuses ?? [];
$verificationStatuses = $verificationStatuses ?? [];
$workflowLabels       = $workflowLabels ?? [];

$selCatId   = (int) old('category_id', $item['category_id'] ?? ($categories[0]['id'] ?? 0));
$curDocCode = (string) old('document_code', $item['document_code'] ?? '');
$curDocType = (string) old('document_type', $item['document_type'] ?? 'peraturan');
$curNature  = (string) old('document_nature', $item['document_nature'] ?? 'statutory');
$curOwner   = (string) old('owner_unit', $item['owner_unit'] ?? 'pengelolaan_pbj');
$curScope   = (string) old('application_scope', $item['application_scope'] ?? 'pemprov_lampung');
$curVerif   = (string) old('verification_status', $item['verification_status'] ?? 'unverified');
$curLeg     = (string) old('legal_status', $item['legal_status'] ?? 'active');
$curWf      = (string) old('workflow_status', $item['workflow_status'] ?? ($isEdit ? 'published' : 'draft'));
$curVis     = (string) old('visibility', $item['visibility'] ?? 'public');
$curFeat    = old('is_featured', $item['is_featured'] ?? 0);
$curPrio    = old('priority_order', $item['carousel_order'] ?? '');

$postStages = old('stages');
$selStages  = is_array($postStages) ? array_map('intval', $postStages) : $attachedStages;
$postComps  = old('competencies');
$selComps   = is_array($postComps) ? array_map('intval', $postComps) : $attachedComps;

$officialVal     = old('official_date', ! empty($item['official_date']) ? date('Y-m-d', strtotime((string) $item['official_date'])) : '');
$promulgationVal = old('promulgation_date', ! empty($item['promulgation_date']) ? date('Y-m-d', strtotime((string) $item['promulgation_date'])) : '');
$effectiveVal    = old('effective_date', ! empty($item['effective_date']) ? date('Y-m-d', strtotime((string) $item['effective_date'])) : '');
$expiredVal      = old('expired_at', ! empty($item['expired_at']) ? date('Y-m-d', strtotime((string) $item['expired_at'])) : '');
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
                        <label class="form-label small fw-bold text-navy">Kategori Regulasi (01–09) <span class="text-danger">*</span></label>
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
                                    <?= ! empty($c['code']) ? '[' . esc($c['code']) . '] ' : '' ?><?= esc($c['name']) ?>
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

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-navy">Kode Sistem (REG-PBJ)</label>
                        <input type="text" name="document_code" class="form-control ws-ev-touch-input" maxlength="32"
                               value="<?= esc($curDocCode) ?>" placeholder="Otomatis: REG-PBJ-XXXXXX">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-navy">Jenis Dokumen</label>
                        <select name="document_type" id="regDocType" class="form-select ws-ev-touch-input">
                            <?php foreach ($documentTypes as $dtk => $dtl): ?>
                                <option value="<?= esc($dtk, 'attr') ?>" <?= $curDocType === $dtk ? 'selected' : '' ?>><?= esc($dtl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-navy">Sifat Dokumen</label>
                        <select name="document_nature" id="regDocNature" class="form-select ws-ev-touch-input">
                            <?php foreach ($documentNatures as $dnk => $dnl): ?>
                                <option value="<?= esc($dnk, 'attr') ?>" <?= $curNature === $dnk ? 'selected' : '' ?>><?= esc($dnl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-8">
                        <label class="form-label small fw-bold text-navy">Nomor Dokumen Regulasi <span class="text-danger">*</span></label>
                        <input type="text" name="document_number" class="form-control ws-ev-touch-input" required maxlength="255"
                               value="<?= esc((string) old('document_number', $item['document_number'] ?? '')) ?>"
                               placeholder="Contoh: Peraturan Presiden Nomor 46 Tahun 2025">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-navy">Tahun Terbit <span class="text-danger">*</span></label>
                        <input type="number" name="document_year" class="form-control ws-ev-touch-input" required min="1945" max="2100"
                               value="<?= esc((string) old('document_year', $item['document_year'] ?? date('Y'))) ?>">
                    </div>

                    <div class="col-12">
                        <label for="wsRegTitleInp" class="form-label small fw-bold text-navy">Judul Lengkap / Tentang <span class="text-danger">*</span></label>
                        <input id="wsRegTitleInp" type="text" name="title" class="form-control ws-ev-touch-input" required maxlength="255"
                               value="<?= esc((string) old('title', $item['title'] ?? '')) ?>"
                               placeholder="Contoh: Perubahan Kedua atas Peraturan Presiden No. 16 Tahun 2018 tentang PBJ Pemerintah">
                    </div>

                    <div class="col-12">
                        <label for="wsRegSlugInp" class="form-label small fw-bold text-navy">Slug URL SEO (DIREL PBJ)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted d-none d-sm-inline-flex"><?= esc(rtrim(site_url('regulasi'), '/') . '/') ?></span>
                            <input id="wsRegSlugInp" type="text" name="slug" class="form-control ws-ev-touch-input font-monospace" maxlength="160"
                                   value="<?= esc((string) old('slug', $item['slug'] ?? '')) ?>"
                                   placeholder="otomatis-dari-nomor-dan-judul-regulasi">
                            <button type="button" id="wsRegGenSlugBtn" class="btn btn-outline-secondary" title="Buat Slug Otomatis dari Nomor &amp; Judul">
                                <i class="fas fa-magic me-1"></i>Otomatis
                            </button>
                        </div>
                        <div class="form-text">Kosongkan untuk generasi otomatis dari Nomor + Judul regulasi agar ramah pencarian Google.</div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-navy">Subkategori / Topik Khusus</label>
                        <input type="text" name="subcategory" class="form-control ws-ev-touch-input" maxlength="150"
                               value="<?= esc((string) old('subcategory', $item['subcategory'] ?? '')) ?>"
                               placeholder="Contoh: Konstruksi / Swakelola / TKDN">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-navy">Unit Pengelola / Pemrakarsa</label>
                        <select name="owner_unit" class="form-select ws-ev-touch-input">
                            <option value="">— Pilih Unit —</option>
                            <?php foreach ($ownerUnits as $ok => $ol): ?>
                                <option value="<?= esc($ok, 'attr') ?>" <?= $curOwner === $ok ? 'selected' : '' ?>><?= esc($ol) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-navy">Cakupan Keberlakuan</label>
                        <select name="application_scope" class="form-select ws-ev-touch-input">
                            <option value="">— Pilih Cakupan —</option>
                            <?php foreach ($applicationScopes as $ak => $al): ?>
                                <option value="<?= esc($ak, 'attr') ?>" <?= $curScope === $ak ? 'selected' : '' ?>><?= esc($al) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small fw-bold text-navy">Tgl Ditetapkan</label>
                        <input type="date" name="official_date" class="form-control ws-ev-touch-input" value="<?= esc((string) $officialVal) ?>">
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small fw-bold text-navy">Tgl Diundangkan</label>
                        <input type="date" name="promulgation_date" class="form-control ws-ev-touch-input" value="<?= esc((string) $promulgationVal) ?>">
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small fw-bold text-navy">Mulai Berlaku</label>
                        <input type="date" name="effective_date" class="form-control ws-ev-touch-input" value="<?= esc((string) $effectiveVal) ?>">
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small fw-bold text-navy">Tgl Berakhir</label>
                        <input type="date" name="expired_at" class="form-control ws-ev-touch-input" value="<?= esc((string) $expiredVal) ?>">
                    </div>

                    <div class="col-12">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                            <label for="wsRegSummaryInp" class="form-label small fw-bold text-navy mb-0">Ringkasan Pokok Muatan / Deskripsi SEO</label>
                            <span id="wsRegDescCounter" class="badge bg-light text-muted border">0 / 160 karakter ideal SEO</span>
                        </div>
                        <textarea id="wsRegSummaryInp" name="summary" rows="3" class="form-control ws-ev-touch-input"
                                  placeholder="Jelaskan ruang lingkup, substansi utama, dan perubahan kunci dalam regulasi ini..."><?= esc((string) old('summary', $item['summary'] ?? '')) ?></textarea>
                    </div>

                    <!-- Live Google SERP Snippet Preview -->
                    <div class="col-12">
                        <div class="p-3 rounded-3 border bg-white shadow-sm">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <span class="small fw-bold text-navy"><i class="fab fa-google text-primary me-1"></i>Pratinjau Hasil Pencarian Google (SERP)</span>
                                <span id="wsRegTitleCounter" class="badge bg-light text-muted border">Judul SERP: 0 / 60 kar</span>
                            </div>
                            <div class="small text-muted text-truncate mb-1" id="wsSerpUrl"><?= esc(site_url('regulasi/' . ($item['slug'] ?? 'slug-regulasi'))) ?></div>
                            <div class="fw-semibold mb-1" style="color: #1a0dab; font-size: 1rem; line-height: 1.3;" id="wsSerpTitle">Judul Regulasi &mdash; DIREL PBJ Lampung</div>
                            <div class="small text-secondary" style="line-height: 1.45;" id="wsSerpDesc">Ringkasan muatan regulasi akan muncul sebagai meta description pada hasil penelusuran mesin pencari...</div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold text-navy">Pasal / Ketentuan / Lampiran Penting</label>
                        <textarea name="key_provisions" rows="3" class="form-control ws-ev-touch-input"
                                  placeholder="Catat pasal krusial (mis. Pasal 38 metode pemilihan, TKDN minimal 40%, Lampiran II template kontrak)..."><?= esc((string) old('key_provisions', $item['key_provisions'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold text-navy">Kata Kunci Penelusuran</label>
                        <input type="text" name="keywords" class="form-control ws-ev-touch-input" maxlength="500"
                               value="<?= esc((string) old('keywords', $item['keywords'] ?? '')) ?>"
                               placeholder="Contoh: hps, tkdn, usaha kecil, e-katalog">
                        <div class="form-text">Dipakai untuk pencarian cepat di Portal Regulasi Publik.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="wsRegSourceUrl" class="form-label small fw-bold text-navy">Tautan Sumber Resmi</label>
                        <div class="input-group">
                            <input id="wsRegSourceUrl" type="url" name="official_source_url" class="form-control ws-ev-touch-input" maxlength="2048"
                                   value="<?= esc((string) old('official_source_url', $item['official_source_url'] ?? '')) ?>"
                                   placeholder="https://jdih.lkpp.go.id/...">
                            <button type="button" id="wsBtnPreviewSourceUrl" class="btn btn-outline-secondary" title="Pratinjau Tautan di Tab Baru">
                                <i class="fas fa-external-link-alt me-1"></i>Cek URL
                            </button>
                        </div>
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

            <!-- Upload Salinan Kerja Konsolidasi (Opsional) -->
            <div class="wsh-panel p-3 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2">
                    <i class="fas fa-layer-group text-info me-1"></i>Naskah Konsolidasi / Salinan Kerja
                </h2>
                <?php if ($isEdit && ! empty($item['consolidated_file_id'])): ?>
                    <div class="p-2 rounded-3 bg-info-subtle small mb-2">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="text-info-emphasis fw-semibold"><i class="fas fa-file-alt me-1"></i>Salinan Kerja Tersedia</span>
                            <a href="<?= site_url('file/' . (int) $item['consolidated_file_id']) ?>" target="_blank" class="btn btn-sm btn-info text-white py-0 px-2 rounded-2">Unduh</a>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="remove_consolidated" id="regRemoveCons" value="1">
                            <label class="form-check-label small text-danger" for="regRemoveCons">Hapus salinan kerja konsolidasi saat simpan</label>
                        </div>
                    </div>
                <?php endif; ?>
                <input type="file" name="consolidated_file" id="wsRegConsFile" class="form-control form-control-sm ws-ev-touch-input mb-1" accept=".pdf,.doc,.docx">
                <div id="wsRegConsFeedback" class="small text-muted mb-2">Opsional: berkas PDF/DOC/DOCX (maksimal 20 MB).</div>
                <input type="text" name="consolidated_note" class="form-control form-control-sm ws-ev-touch-input"
                       value="<?= esc((string) old('consolidated_note', $item['consolidated_note'] ?? '')) ?>"
                       placeholder="Catatan konsolidasi (mis. Gabungan Perpres 16/2018 + 46/2025)">
            </div>

            <!-- Verifikasi Sumber Resmi, Status Hukum, Publikasi & Unggulan Galeri -->
            <div class="wsh-panel p-3 mb-3">
                <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-sliders-h text-primary me-1"></i>Status, Verifikasi &amp; Akses</h2>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Status Legalitas</label>
                    <select name="legal_status" id="regLegalStatus" class="form-select ws-ev-touch-input">
                        <?php foreach ($legalStatuses as $lk => $ll): ?>
                            <option value="<?= esc($lk, 'attr') ?>" <?= $curLeg === $lk ? 'selected' : '' ?>><?= esc($ll) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-check p-2 px-3 rounded-3 border bg-warning-subtle mb-3 <?= in_array($curLeg, ['revoked', 'replaced', 'historical'], true) ? '' : 'd-none' ?>" id="regMoveArchiveWrap">
                    <input class="form-check-input ms-0 me-2" type="checkbox" name="move_to_archive" id="regMoveArchive" value="1">
                    <label class="form-check-label small fw-semibold text-dark" for="regMoveArchive">
                        Pindahkan otomatis ke Kategori 09 (Arsip Historis)
                    </label>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Status Verifikasi Sumber Resmi</label>
                    <select name="verification_status" class="form-select ws-ev-touch-input">
                        <?php foreach ($verificationStatuses as $vk => $vl): ?>
                            <option value="<?= esc($vk, 'attr') ?>" <?= $curVerif === $vk ? 'selected' : '' ?>><?= esc($vl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Catatan Verifikasi Sumber</label>
                    <input type="text" name="verification_notes" class="form-control form-control-sm ws-ev-touch-input"
                           value="<?= esc((string) old('verification_notes', $item['verification_notes'] ?? '')) ?>"
                           placeholder="Mis. Terverifikasi pada portal sumber resmi tanggal ...">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-navy mb-1">Status Publikasi (Workflow)</label>
                    <select name="workflow_status" class="form-select ws-ev-touch-input">
                        <?php foreach ($workflowLabels as $wk => $wl): ?>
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
                        <i class="fas fa-save me-1"></i><?= $isEdit ? 'Simpan Perubahan Regulasi' : 'Simpan Regulasi' ?>
                    </button>
                    <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-light border rounded-3">Batal</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Sticky Mobile Submit Bar -->
    <div class="ws-mob-sticky-bar d-flex align-items-center gap-2 d-lg-none">
        <a href="<?= route_to('workspace.admin.regulations') ?>" class="btn btn-light border rounded-3 px-3 ws-ev-touch-input d-inline-flex align-items-center">Batal</a>
        <button type="submit" class="btn btn-primary rounded-3 fw-semibold flex-grow-1 ws-ev-touch-input">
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

    var legSel  = document.getElementById('regLegalStatus');
    var archWrp = document.getElementById('regMoveArchiveWrap');
    legSel && legSel.addEventListener('change', function () {
        var archiveable = ['revoked', 'replaced', 'historical'].indexOf(legSel.value) !== -1;
        archWrp && archWrp.classList.toggle('d-none', !archiveable);
    });

    var docTypeSel       = document.getElementById('regDocType');
    var docNatureSel     = document.getElementById('regDocNature');
    var docNatureTouched = <?= $isEdit ? 'true' : 'false' ?>;
    docNatureSel && docNatureSel.addEventListener('change', function () {
        docNatureTouched = true;
    });
    docTypeSel && docNatureSel && docTypeSel.addEventListener('change', function () {
        if (docNatureTouched) return;
        var t = docTypeSel.value;
        if (t === 'sop') {
            docNatureSel.value = 'operational';
        } else if (['pedoman', 'template'].indexOf(t) !== -1) {
            docNatureSel.value = 'technical';
        } else if (['putusan', 'hasil_audit', 'kajian_hukum'].indexOf(t) !== -1) {
            docNatureSel.value = 'compliance';
        } else {
            docNatureSel.value = 'statutory';
        }
    });

    var bindFileGuard = function (inpId, fbId, defaultTxt) {
        var inp = document.getElementById(inpId);
        var fb  = document.getElementById(fbId);
        if (!inp || !fb) return;
        inp.addEventListener('change', function () {
            var f = inp.files && inp.files[0];
            if (!f) { fb.textContent = defaultTxt; return; }
            var mb = (f.size / (1024 * 1024)).toFixed(2);
            if (f.size > 20 * 1024 * 1024) {
                fb.innerHTML = '<span class="text-danger fw-bold">Ukuran ' + mb + ' MB melebihi batas maksimal 20 MB!</span>';
                inp.value = '';
            } else {
                fb.innerHTML = '<span class="text-success fw-semibold">Berkas siap diunggah (' + mb + ' MB).</span>';
            }
        });
    };
    bindFileGuard('wsRegDocFile', 'wsRegFileFeedback', 'Format PDF, DOC, atau DOCX (maksimal 20 MB).');
    bindFileGuard('wsRegConsFile', 'wsRegConsFeedback', 'Opsional: berkas PDF/DOC/DOCX (maksimal 20 MB).');

    var srcUrlInp = document.getElementById('wsRegSourceUrl');
    var srcUrlBtn = document.getElementById('wsBtnPreviewSourceUrl');
    srcUrlBtn && srcUrlInp && srcUrlBtn.addEventListener('click', function () {
        var val = (srcUrlInp.value || '').trim();
        if (!/^https?:\/\/\S+/i.test(val)) {
            srcUrlInp.focus();
            if (typeof BegawiModal !== 'undefined' && typeof BegawiModal.warning === 'function') {
                BegawiModal.warning('Masukkan URL tautan resmi berawalan http:// atau https:// terlebih dahulu.', 'URL Tidak Valid');
            }
            return;
        }
        window.open(val, '_blank', 'noopener,noreferrer');
    });

    // Live Google SERP Snippet Preview & Slug Builder
    var docNumInp  = document.querySelector('input[name="document_number"]');
    var docTitleIn = document.getElementById('wsRegTitleInp');
    var slugIn     = document.getElementById('wsRegSlugInp');
    var genSlugBtn = document.getElementById('wsRegGenSlugBtn');
    var sumInp     = document.getElementById('wsRegSummaryInp');
    var issuerInp  = document.querySelector('input[name="issuer_name"]');
    var serpUrlEl  = document.getElementById('wsSerpUrl');
    var serpTitEl  = document.getElementById('wsSerpTitle');
    var serpDescEl = document.getElementById('wsSerpDesc');
    var titleCntEl = document.getElementById('wsRegTitleCounter');
    var descCntEl  = document.getElementById('wsRegDescCounter');
    var slugBase   = <?= json_encode(rtrim(site_url('regulasi'), '/') . '/') ?>;
    var slugDirty  = <?= $isEdit || old('slug') ? 'true' : 'false' ?>;

    function toSlug(s) {
        return String(s || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 140);
    }

    function updateSerpPreview() {
        var num   = (docNumInp && docNumInp.value ? docNumInp.value : '').trim();
        var ttl   = (docTitleIn && docTitleIn.value ? docTitleIn.value : '').trim();
        var iss   = (issuerInp && issuerInp.value ? issuerInp.value : '').trim();
        var sum   = (sumInp && sumInp.value ? sumInp.value : '').replace(/\s+/g, ' ').trim();
        var catNm = '';
        if (catSel && catSel.selectedIndex >= 0) {
            catNm = catSel.options[catSel.selectedIndex].getAttribute('data-cat-name') || '';
        }
        if (!slugDirty && slugIn) {
            slugIn.value = toSlug((num ? num + ' ' : '') + ttl);
        }
        var curSlug = (slugIn && slugIn.value ? slugIn.value : '').trim() || 'slug-regulasi';
        var composedTitle = (num ? num + ' — ' : '') + (ttl || 'Judul Regulasi PBJ') + ' | DIREL PBJ Lampung';
        var composedDesc  = sum || ((num || 'Regulasi') + ' tentang ' + (ttl || 'Pengadaan Barang dan Jasa') + (catNm ? ' (' + catNm + ')' : '') + (iss ? ' oleh ' + iss : '') + '. Naskah resmi & status hukum terverifikasi di DIREL PBJ Lampung.');

        if (serpUrlEl)  serpUrlEl.textContent  = slugBase + curSlug;
        if (serpTitEl)  serpTitEl.textContent  = composedTitle.length > 68 ? composedTitle.slice(0, 65) + '...' : composedTitle;
        if (serpDescEl) serpDescEl.textContent = composedDesc.length > 160 ? composedDesc.slice(0, 157) + '...' : composedDesc;

        if (titleCntEl) {
            var tLen = composedTitle.length;
            titleCntEl.textContent = 'Judul SERP: ' + tLen + ' / 60 kar';
            titleCntEl.className = 'badge border ' + (tLen >= 35 && tLen <= 65 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis');
        }
        if (descCntEl) {
            var dLen = composedDesc.length;
            descCntEl.textContent = dLen + ' / 160 kar ideal SEO';
            descCntEl.className = 'badge border ' + (dLen >= 110 && dLen <= 165 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis');
        }
    }

    slugIn && slugIn.addEventListener('input', function () {
        slugDirty = slugIn.value.trim() !== '';
        updateSerpPreview();
    });
    genSlugBtn && genSlugBtn.addEventListener('click', function () {
        slugDirty = false;
        updateSerpPreview();
    });
    [docNumInp, docTitleIn, sumInp, issuerInp, catSel].forEach(function (el) {
        el && el.addEventListener('input', updateSerpPreview);
        el && el.addEventListener('change', updateSerpPreview);
    });
    updateSerpPreview();
});
</script>

<?= $this->endSection() ?>
