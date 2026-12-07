<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/certificates/_nav', ['activeCertTab' => 'template_form']) ?>

<?php
$isEdit      = ! empty($item);
$templateId  = $isEdit ? (int) $item['id'] : 0;
$sourceType  = old('source_type', $item['source_type'] ?? 'learning');
$layoutMode  = (string) ($payload['layout_mode'] ?? 'pdf_placeholders');
$targetScope = (string) ($payload['target_scope'] ?? 'global');
$certCode    = (string) ($payload['certificate_code'] ?? ($sourceType === 'learning' ? 'AB' : 'WB'));
$pdfPh       = is_array($payload['pdf_placeholders'] ?? null) ? $payload['pdf_placeholders'] : [];
$wMm         = (float) ($payload['page_width_mm'] ?? 297.0);
$hMm         = (float) ($payload['page_height_mm'] ?? 210.0);
$bgUrl       = $isEdit && ! empty($item['background_file_id'] ?? ($payload['background_path'] ?? ''))
    ? route_to('workspace.admin.certificates.templates.background-file', $templateId)
    : '';
$lockInfo       = $hierarchy['lockInfo'] ?? [];
$assignedEvents = $hierarchy['assignedEvents'] ?? [];
$bgExt          = strtolower((string) ($bgExt ?? ''));
$sampleQrUri    = (string) ($sampleQrUri ?? '');
?>

<style>
.ws-tpl-stage-wrap {
    position: relative;
    width: 100%;
    background: #e2e8f0;
    border: 1px solid #cbd5e1;
    border-radius: 0.75rem;
    overflow: hidden;
    user-select: none;
}
.ws-tpl-stage {
    position: relative;
    width: 100%;
    aspect-ratio: <?= number_format($wMm, 2, '.', '') ?> / <?= number_format($hMm, 2, '.', '') ?>;
    background: #ffffff;
    overflow: hidden;
}
.ws-tpl-bg-media {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: contain;
    pointer-events: none;
    z-index: 1;
}
#wsMaskLayer,
#wsMarkersLayer {
    position: absolute;
    inset: 0;
    z-index: 5;
}
#wsMaskLayer { pointer-events: none; z-index: 3; }
.ws-tpl-marker {
    position: absolute;
    cursor: grab;
    box-sizing: border-box;
    border: 1px solid transparent;
    border-radius: 3px;
    transition: border-color .12s ease, background-color .12s ease, box-shadow .12s ease;
    line-height: 1.2;
    z-index: 10;
    font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
}
.ws-tpl-stage.stage-mode-sample .ws-tpl-marker:hover {
    border: 1px dashed #0284c7 !important;
    background-color: rgba(2, 132, 199, 0.08) !important;
    z-index: 20 !important;
}
.ws-tpl-stage.stage-mode-sample .ws-tpl-marker.is-selected {
    border: 1.5px solid #2563eb !important;
    background-color: rgba(37, 99, 235, 0.08) !important;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.22) !important;
    z-index: 30 !important;
}
.ws-tpl-stage.stage-mode-tags .ws-tpl-marker {
    z-index: 12;
}
.ws-tpl-stage.stage-mode-tags .ws-tpl-marker.is-selected {
    box-shadow: 0 0 0 2px #f59e0b, 0 3px 8px rgba(0, 0, 0, 0.22) !important;
    z-index: 30 !important;
}
.ws-tpl-marker.is-locked {
    cursor: not-allowed;
}
.ws-tpl-marker.is-locked.is-selected {
    border-color: #d97706 !important;
    box-shadow: 0 0 0 2px rgba(217, 119, 6, 0.25) !important;
}
.ws-tpl-marker:active:not(.is-locked) { cursor: grabbing; }
.ws-ph-chip-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 7px;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 600;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    color: #fff;
    white-space: nowrap;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.22);
}
.ws-ph-chip-badge.is-text { background: #0f172a; }
.ws-ph-chip-badge.is-qr { background: #059669; }
.ws-ph-chip-badge.is-tte { background: #7c3aed; }
.ws-coord-tip {
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    margin-bottom: 3px;
    padding: 2px 6px;
    background: #0f172a;
    color: #fff;
    font-size: 9.5px;
    font-family: ui-monospace, SFMono-Regular, monospace;
    border-radius: 3px;
    white-space: nowrap;
    pointer-events: none;
    z-index: 40;
}
.ws-ph-chip {
    cursor: pointer;
    transition: transform .1s ease, background .15s ease;
    font-size: 0.7rem;
}
.ws-ph-chip:hover {
    transform: translateY(-1px);
}
</style>

<form id="wsTplDesignerForm" action="<?= route_to('workspace.admin.certificates.templates.save') ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $templateId ?>">
    <?php endif; ?>
    <input type="hidden" name="payload[pdf_placeholders_json]" id="wsPdfPlaceholdersJson" value="<?= esc(json_encode($pdfPh, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'attr') ?>">
    <input type="hidden" name="payload[page_width_mm]" id="wsPageWidthMm" value="<?= number_format($wMm, 2, '.', '') ?>">
    <input type="hidden" name="payload[page_height_mm]" id="wsPageHeightMm" value="<?= number_format($hMm, 2, '.', '') ?>">

    <!-- Header Bar -->
    <div class="wsh-panel p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= $isEdit ? 'Desainer Template: ' . esc($item['name']) : 'Buat Template Sertifikat Baru' ?></h1>
            <p class="small text-muted mb-0">Unggah PDF/Gambar dari Canva, inspeksi otomatis <code>{{placeholder}}</code>, geser posisi di kanvas, lalu uji PDF secara real-time.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-outline-danger rounded-3 fw-semibold" id="wsBtnLivePreviewPdf">
                <i class="fas fa-eye me-1"></i>Live Preview PDF
            </button>
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold"
                    data-confirm="Simpan rancangan template &amp; koordinat placeholder ini?" data-title="Simpan Template" data-type="info" data-btn-text="Ya, Simpan">
                <i class="fas fa-save me-1"></i>Simpan Template
            </button>
            <a href="<?= route_to('workspace.admin.certificates.templates') ?>" class="btn btn-sm btn-light border rounded-3">Kembali</a>
        </div>
    </div>

    <div class="row g-3">
        <!-- Kolom Kiri (Kanvas + Konfigurasi Dasar) -->
        <div class="col-xl-8">
            <div class="wsh-panel p-3 mb-3">
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Nama Template <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="wsTplName" class="form-control form-control-sm" required maxlength="255"
                               value="<?= esc((string) old('name', $item['name'] ?? ''), 'attr') ?>"
                               placeholder="Contoh: Sertifikat Bimtek PBJ 2026">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Jenis Sumber</label>
                        <select name="source_type" id="wsTplSourceType" class="form-select form-select-sm">
                            <option value="learning" <?= $sourceType === 'learning' ? 'selected' : '' ?>>Arena Belajar (LMS)</option>
                            <option value="event" <?= $sourceType === 'event' ? 'selected' : '' ?>>Event &amp; Agenda PBJ</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Kode Nomor</label>
                        <select name="payload[certificate_code]" class="form-select form-select-sm">
                            <?php foreach (['AB' => 'AB (Arena Belajar)', 'EV' => 'EV (Event)', 'WB' => 'WB (Webinar)', 'BT' => 'BT (Bimtek)', 'WS' => 'WS (Workshop)', 'SO' => 'SO (Sosialisasi)', 'SM' => 'SM (Seminar)', 'PL' => 'PL (Pelatihan)', 'RK' => 'RK (Rakor)', 'KL' => 'KL (Klinik)'] as $ck => $cl): ?>
                                <option value="<?= $ck ?>" <?= $certCode === $ck ? 'selected' : '' ?>><?= $cl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" id="wsTplActive" name="is_active" value="1"
                                   <?= old('is_active', $item['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="wsTplActive">Aktif</label>
                        </div>
                    </div>

                    <!-- Scope Selectors -->
                    <div class="col-md-4 ws-scope-learning">
                        <label class="form-label small fw-semibold mb-1">Cakupan Arena Belajar</label>
                        <select name="payload[target_scope]" id="wsLearningScope" class="form-select form-select-sm">
                            <option value="global" <?= $targetScope === 'global' ? 'selected' : '' ?>>Global (Default Semua)</option>
                            <option value="program" <?= $targetScope === 'program' ? 'selected' : '' ?>>Khusus 1 Program</option>
                            <option value="course" <?= $targetScope === 'course' ? 'selected' : '' ?>>Khusus 1 Course</option>
                            <option value="class" <?= $targetScope === 'class' ? 'selected' : '' ?>>Khusus 1 Kelas</option>
                        </select>
                    </div>
                    <div class="col-md-8 ws-scope-learning ws-target-pick" data-scope="program" style="display:none;">
                        <label class="form-label small fw-semibold mb-1">Pilih Program Pembelajaran</label>
                        <select name="payload[program_id]" class="form-select form-select-sm">
                            <option value="">-- Pilih Program --</option>
                            <?php foreach (($hierarchy['programs'] ?? []) as $pr):
                                $locked = isset($lockInfo['locked_programs'][(int) $pr['id']]);
                            ?>
                                <option value="<?= (int) $pr['id'] ?>" <?= (int) ($payload['program_id'] ?? 0) === (int) $pr['id'] ? 'selected' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                                    <?= esc($pr['title']) ?><?= $locked ? ' [Terkunci]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8 ws-scope-learning ws-target-pick" data-scope="course" style="display:none;">
                        <label class="form-label small fw-semibold mb-1">Pilih Course / Diklat</label>
                        <select name="payload[course_id]" class="form-select form-select-sm">
                            <option value="">-- Pilih Course --</option>
                            <?php foreach (($hierarchy['courses'] ?? []) as $co):
                                $locked = isset($lockInfo['locked_courses'][(int) $co['id']]) || isset($lockInfo['locked_programs'][(int) ($co['program_id'] ?? 0)]);
                            ?>
                                <option value="<?= (int) $co['id'] ?>" <?= (int) ($payload['course_id'] ?? 0) === (int) $co['id'] ? 'selected' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                                    <?= esc($co['title']) ?><?= $locked ? ' [Terkunci]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8 ws-scope-learning ws-target-pick" data-scope="class" style="display:none;">
                        <label class="form-label small fw-semibold mb-1">Pilih Kelas Spesifik</label>
                        <select name="payload[class_id]" class="form-select form-select-sm">
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach (($hierarchy['classes'] ?? []) as $cl):
                                $locked = isset($lockInfo['locked_classes'][(int) $cl['id']]) || isset($lockInfo['locked_courses'][(int) ($cl['course_id'] ?? 0)]) || isset($lockInfo['locked_programs'][(int) ($cl['program_id'] ?? 0)]);
                            ?>
                                <option value="<?= (int) $cl['id'] ?>" <?= (int) ($payload['class_id'] ?? 0) === (int) $cl['id'] ? 'selected' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                                    <?= esc($cl['name']) ?> (<?= esc($cl['course_title'] ?? '-') ?>)<?= $locked ? ' [Terkunci]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 ws-scope-event" style="display:none;">
                        <label class="form-label small fw-semibold mb-1">Ikat ke Event PBJ (Unik 1:1) <span class="text-danger">*</span></label>
                        <select name="payload[event_id]" class="form-select form-select-sm">
                            <option value="">-- Pilih Event PBJ --</option>
                            <?php foreach (($hierarchy['events'] ?? []) as $ev):
                                $used = isset($assignedEvents[(int) $ev['id']]);
                            ?>
                                <option value="<?= (int) $ev['id'] ?>" <?= (int) ($payload['event_id'] ?? 0) === (int) $ev['id'] ? 'selected' : '' ?> <?= $used ? 'disabled' : '' ?>>
                                    <?= esc($ev['title']) ?><?= $used ? ' [Sudah Ada Template]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Background File & Canvas Visual Stage -->
            <div class="wsh-panel p-3 mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-bold text-navy small"><i class="fas fa-desktop me-1 text-primary"></i>Kanvas Desain Visual &amp; Posisi Placeholder</span>
                        <select name="payload[layout_mode]" id="wsLayoutMode" class="form-select form-select-sm d-inline-block w-auto">
                            <option value="pdf_placeholders" <?= $layoutMode === 'pdf_placeholders' ? 'selected' : '' ?>>Kanvas Visual / PDF Placeholder</option>
                            <option value="auto_overlay" <?= $layoutMode === 'auto_overlay' ? 'selected' : '' ?>>Overlay Background Otomatis</option>
                            <option value="custom_html" <?= $layoutMode === 'custom_html' ? 'selected' : '' ?>>Custom HTML / CSS</option>
                        </select>
                    </div>
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-primary rounded-start-2 py-1 px-2 small" id="wsBtnModeSample">
                                <i class="fas fa-eye me-1"></i>Data Asli
                            </button>
                            <button type="button" class="btn btn-outline-secondary rounded-end-2 py-1 px-2 small" id="wsBtnModeTags">
                                <i class="fas fa-code me-1"></i>Tag
                            </button>
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-warning text-dark rounded-2 py-1 px-2 small fw-semibold" id="wsBtnLockTtdQr" title="Kunci TTD di (64,68) &amp; QR di (9,76) ukuran 80px">
                            <i class="fas fa-lock me-1"></i>Kunci TTD &amp; QR
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-info rounded-2 py-1 px-2 small" id="wsBtnInspectPdf">
                            <i class="fas fa-magic me-1"></i>Deteksi {{...}} PDF
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-2 py-1 px-2 small" id="wsBtnAddPreset">
                            <i class="fas fa-layer-group me-1"></i>Preset Standar
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-danger rounded-2 py-1 px-2 small" id="wsBtnClearPh">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>

                <div class="row g-2 align-items-center mb-2">
                    <div class="col-md-8">
                        <input type="file" name="background_file" id="wsTplBgFile" class="form-control form-control-sm" accept=".pdf,.png,.jpg,.jpeg">
                    </div>
                    <div class="col-md-4">
                        <?php if ($bgUrl !== ''): ?>
                            <div class="form-check small">
                                <input class="form-check-input" type="checkbox" name="remove_background" id="wsRemoveBg" value="1">
                                <label class="form-check-label text-danger" for="wsRemoveBg">Hapus Background Lama</label>
                            </div>
                        <?php else: ?>
                            <span class="small text-muted">Upload PDF (Canva/Word) atau PNG/JPG</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="wsInspectStatusBanner" class="alert alert-info py-1.5 px-3 small d-none mb-2"></div>

                <!-- Visual Stage Container -->
                <div class="ws-tpl-stage-wrap" id="wsStageBox">
                    <div class="ws-tpl-stage stage-mode-sample" id="wsTplStage">
                        <canvas id="wsPdfBgCanvas" class="ws-tpl-bg-media d-none"></canvas>
                        <img id="wsImgBgEl" src="<?= $bgExt && $bgExt !== 'pdf' && $bgUrl !== '' ? esc($bgUrl, 'attr') : '' ?>"
                             class="ws-tpl-bg-media <?= ($bgExt && $bgExt !== 'pdf' && $bgUrl !== '') ? '' : 'd-none' ?>" alt="Background">
                        <div id="wsMaskLayer"></div>
                        <div id="wsMarkersLayer"></div>
                    </div>
                </div>

                <!-- Custom HTML Panel (Visible when custom_html chosen) -->
                <div id="wsCustomHtmlPanel" class="mt-3" style="<?= $layoutMode === 'custom_html' ? '' : 'display:none;' ?>">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Body HTML (Klik chip placeholder di kanan untuk sisipkan)</label>
                            <textarea name="payload[body_html]" id="wsBodyHtmlInput" rows="7" class="form-control form-control-sm font-monospace"><?= esc((string) ($payload['body_html'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Custom CSS</label>
                            <textarea name="payload[css]" rows="7" class="form-control form-control-sm font-monospace"><?= esc((string) ($payload['css'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Penandatangan & Pengesahan TTE -->
            <div class="wsh-panel p-3">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-signature text-primary me-1"></i>Pejabat Penandatangan &amp; Pengesahan</h2>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Instansi Penerbit (`{{penerbit}}`)</label>
                        <input type="text" name="payload[issuer_name]" class="form-control form-control-sm" value="<?= esc((string) ($payload['issuer_name'] ?? ''), 'attr') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Mode TTE / QR</label>
                        <?php $tte = (string) ($payload['tte_mode'] ?? 'visual_qr'); ?>
                        <select name="payload[tte_mode]" class="form-select form-select-sm">
                            <option value="visual_qr" <?= $tte === 'visual_qr' ? 'selected' : '' ?>>Visual QR Verifikasi Resmi</option>
                            <option value="cryptographic_pades" <?= $tte === 'cryptographic_pades' ? 'selected' : '' ?>>Kriptografi PAdES + QR</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Nama Penandatangan</label>
                        <input type="text" name="payload[signer_name]" class="form-control form-control-sm" value="<?= esc((string) ($payload['signer_name'] ?? ''), 'attr') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Jabatan Penandatangan</label>
                        <input type="text" name="payload[signer_position]" class="form-control form-control-sm" value="<?= esc((string) ($payload['signer_position'] ?? ''), 'attr') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">NIP Penandatangan</label>
                        <input type="text" name="payload[signer_nip]" class="form-control form-control-sm" value="<?= esc((string) ($payload['signer_nip'] ?? ''), 'attr') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan (Inspector Placeholder Terpilih + Katalog Placeholder Interaktif) -->
        <div class="col-xl-4">
            <div class="wsh-panel p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                    <h2 class="h6 fw-bold text-navy mb-0">Properti Placeholder Terpilih</h2>
                    <span class="badge bg-primary-subtle text-primary" id="wsPhCountBadge"><?= count($pdfPh) ?> item</span>
                </div>

                <div id="wsPhInspectorEmpty" class="small text-muted py-2">
                    Klik salah satu label di kanvas (atau klik placeholder di bawah untuk menambah) agar dapat mengatur posisi X/Y, ukuran font, warna, dan perataan.
                </div>

                <div id="wsPhInspectorBody" class="d-none">
                    <div class="mb-2">
                        <label class="small fw-semibold">Tag Placeholder</label>
                        <input type="text" id="inpPhTag" class="form-control form-control-sm font-monospace bg-light" readonly>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="small fw-semibold">Posisi X (%)</label>
                            <input type="number" step="0.5" min="0" max="100" id="inpPhX" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="small fw-semibold">Posisi Y (%)</label>
                            <input type="number" step="0.5" min="0" max="100" id="inpPhY" class="form-control form-control-sm">
                        </div>
                        <div class="col-4">
                            <label class="small fw-semibold">Font (pt)</label>
                            <input type="number" min="6" max="96" id="inpPhSize" class="form-control form-control-sm">
                        </div>
                        <div class="col-4">
                            <label class="small fw-semibold">Warna</label>
                            <input type="color" id="inpPhColor" class="form-control form-control-sm form-control-color w-100">
                        </div>
                        <div class="col-4">
                            <label class="small fw-semibold">Tebal</label>
                            <select id="inpPhWeight" class="form-select form-select-sm">
                                <option value="normal">Normal</option>
                                <option value="bold">Bold</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="small fw-semibold">Perataan</label>
                            <select id="inpPhAlign" class="form-select form-select-sm">
                                <option value="center">Center</option>
                                <option value="left">Left</option>
                                <option value="right">Right</option>
                            </select>
                        </div>
                        <div class="col-6" id="wsQrSizeWrap" style="display:none;">
                            <label class="small fw-semibold">Ukuran QR (px)</label>
                            <input type="number" min="40" max="320" id="inpPhQrSize" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" id="inpPhMask">
                                <label class="form-check-label small" for="inpPhMask">Mask Putih</label>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" id="inpPhLocked">
                                <label class="form-check-label small fw-semibold text-warning-emphasis" for="inpPhLocked">
                                    <i class="fas fa-lock me-1"></i>Kunci Posisi
                                </label>
                            </div>
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-danger rounded-2 py-1 px-2 small" id="wsBtnRemoveSelectedPh">
                            <i class="fas fa-trash me-1"></i>Hapus Tag
                        </button>
                    </div>
                </div>
            </div>

            <!-- Katalog Semua Placeholder Klik-Untuk-Tambah -->
            <div class="wsh-panel p-3">
                <h2 class="h6 fw-bold text-navy mb-1">Katalog Placeholder Dinamis</h2>
                <p class="small text-muted mb-2">Klik placeholder di bawah untuk menambah ke kanvas (atau menyisipkan ke HTML).</p>
                <div style="max-height: 410px; overflow-y: auto;">
                    <?php foreach ($availablePlaceholders as $grp => $tags): ?>
                        <div class="mb-2.5">
                            <div class="small fw-bold text-primary text-uppercase mb-1" style="font-size: 0.68rem;"><?= esc($grp) ?></div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($tags as $tg): ?>
                                    <button type="button" class="btn btn-light border rounded-pill px-2 py-1 ws-ph-chip"
                                            title="<?= esc($tg['label'] . ' — Contoh: ' . $tg['example'], 'attr') ?>"
                                            onclick="wsInsertPlaceholder('<?= esc($tg['tag'], 'js') ?>', '<?= esc($tg['label'], 'js') ?>')">
                                        <code><?= esc($tg['tag']) ?></code>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
(function () {
    if (window.pdfjsLib) {
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    var form = document.getElementById('wsTplDesignerForm');
    var srcSel = document.getElementById('wsTplSourceType');
    var scopeSel = document.getElementById('wsLearningScope');
    var layoutSel = document.getElementById('wsLayoutMode');

    function syncVisibility() {
        var isEv = srcSel && srcSel.value === 'event';
        document.querySelectorAll('.ws-scope-learning').forEach(function (el) { el.style.display = isEv ? 'none' : ''; });
        document.querySelectorAll('.ws-scope-event').forEach(function (el) { el.style.display = isEv ? '' : 'none'; });
        if (!isEv && scopeSel) {
            var sc = scopeSel.value;
            document.querySelectorAll('.ws-target-pick').forEach(function (el) {
                el.style.display = (el.dataset.scope === sc) ? '' : 'none';
            });
        }
        var customPanel = document.getElementById('wsCustomHtmlPanel');
        var stageBox = document.getElementById('wsStageBox');
        if (layoutSel && customPanel && stageBox) {
            customPanel.style.display = layoutSel.value === 'custom_html' ? '' : 'none';
            stageBox.style.display = layoutSel.value === 'custom_html' ? 'none' : '';
        }
    }
    srcSel && srcSel.addEventListener('change', syncVisibility);
    scopeSel && scopeSel.addEventListener('change', syncVisibility);
    layoutSel && layoutSel.addEventListener('change', syncVisibility);
    syncVisibility();

    // --- Interactive Placeholder State ---
    var sampleMap = <?= json_encode($sampleMap, JSON_UNESCAPED_UNICODE) ?>;
    var sampleQrUri = <?= json_encode($sampleQrUri, JSON_UNESCAPED_SLASHES) ?>;
    var signerNameInp = form.querySelector('input[name="payload[signer_name]"]');
    var signerPosInp  = form.querySelector('input[name="payload[signer_position]"]');
    var signerNipInp  = form.querySelector('input[name="payload[signer_nip]"]');

    var SIGNATURE_TAGS = ['{{tanda_tangan}}', '{{stempel_tte}}', '{{segel_digital}}'];
    var QR_TAGS        = ['{{qr_code}}', '{{qr_block}}', '__QR_BLOCK__'];

    var placeholders = [];
    try { placeholders = JSON.parse(document.getElementById('wsPdfPlaceholdersJson').value || '[]') || []; } catch (e) { placeholders = []; }
    var selectedId = placeholders.length ? placeholders[0].id : null;
    var viewMode = 'sample';

    var maskLayer    = document.getElementById('wsMaskLayer');
    var markersLayer = document.getElementById('wsMarkersLayer');
    var stageEl      = document.getElementById('wsTplStage');
    var pdfCanvas    = document.getElementById('wsPdfBgCanvas');

    function isSigTag(tag, type) { return SIGNATURE_TAGS.indexOf(tag) !== -1 || type === 'signature'; }
    function isQrTag(tag, type)  { return QR_TAGS.indexOf(tag) !== -1 || type === 'qr'; }
    function escHtml(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function setViewMode(mode) {
        viewMode = mode === 'tags' ? 'tags' : 'sample';
        stageEl.classList.remove('stage-mode-sample', 'stage-mode-tags');
        stageEl.classList.add(viewMode === 'sample' ? 'stage-mode-sample' : 'stage-mode-tags');
        var bs = document.getElementById('wsBtnModeSample');
        var bt = document.getElementById('wsBtnModeTags');
        if (bs && bt) {
            bs.className = 'btn btn-sm rounded-start-2 py-1 px-2 small ' + (viewMode === 'sample' ? 'btn-primary' : 'btn-outline-secondary');
            bt.className = 'btn btn-sm rounded-end-2 py-1 px-2 small ' + (viewMode === 'tags' ? 'btn-primary' : 'btn-outline-secondary');
        }
        renderMarkers();
    }
    document.getElementById('wsBtnModeSample')?.addEventListener('click', function () { setViewMode('sample'); });
    document.getElementById('wsBtnModeTags')?.addEventListener('click', function () { setViewMode('tags'); });

    function syncHiddenJson() {
        document.getElementById('wsPdfPlaceholdersJson').value = JSON.stringify(placeholders);
        document.getElementById('wsPhCountBadge').textContent = placeholders.length + ' item';
    }

    function selectPlaceholder(id) {
        selectedId = id;
        var ph = placeholders.find(function (p) { return p.id === id; });
        var emptyBox = document.getElementById('wsPhInspectorEmpty');
        var bodyBox = document.getElementById('wsPhInspectorBody');
        if (!ph) {
            emptyBox.classList.remove('d-none');
            bodyBox.classList.add('d-none');
            renderMarkers();
            return;
        }
        emptyBox.classList.add('d-none');
        bodyBox.classList.remove('d-none');
        var isLocked = !!ph.locked;
        document.getElementById('inpPhTag').value = ph.tag || '';
        document.getElementById('inpPhX').value = ph.x_pct ?? 50;
        document.getElementById('inpPhY').value = ph.y_pct ?? 50;
        document.getElementById('inpPhX').readOnly = isLocked;
        document.getElementById('inpPhY').readOnly = isLocked;
        document.getElementById('inpPhAlign').disabled = isLocked;
        document.getElementById('inpPhSize').value = ph.font_size ?? 14;
        document.getElementById('inpPhColor').value = ph.color || '#0f172a';
        document.getElementById('inpPhWeight').value = ph.font_weight || 'normal';
        document.getElementById('inpPhAlign').value = ph.align || 'center';
        document.getElementById('inpPhMask').checked = !!ph.mask_bg;
        document.getElementById('inpPhLocked').checked = isLocked;
        var isQr = isQrTag(ph.tag, ph.type);
        document.getElementById('wsQrSizeWrap').style.display = isQr ? '' : 'none';
        document.getElementById('inpPhQrSize').value = ph.qr_size || 80;
        document.getElementById('inpPhQrSize').readOnly = isLocked && isQr;
        renderMarkers();
    }

    function renderMarkers() {
        if (!markersLayer || !stageEl) return;
        markersLayer.innerHTML = '';
        if (maskLayer) maskLayer.innerHTML = '';

        var rect = stageEl.getBoundingClientRect();
        var pageW = parseFloat(document.getElementById('wsPageWidthMm')?.value || '297') || 297;
        var ptToPx = rect.width > 0 ? (rect.width / (pageW * 72 / 25.4)) : 1.0;

        placeholders.forEach(function (ph) {
            var isQr = isQrTag(ph.tag, ph.type);
            var isTte = isSigTag(ph.tag, ph.type);
            var isSelected = ph.id === selectedId;
            var isLocked = !!ph.locked;

            // Mask layer untuk menutup teks {{...}} asli pada canvas PDF di mode Data Asli
            if (maskLayer && (viewMode === 'sample' || ph.mask_bg)) {
                var ox = ph.orig_x_pct !== undefined ? ph.orig_x_pct : ph.x_pct;
                var oy = ph.orig_y_pct !== undefined ? ph.orig_y_pct : ph.y_pct;
                var ow = ph.orig_w_pct !== undefined ? ph.orig_w_pct : 18;
                var oh = ph.orig_h_pct !== undefined ? ph.orig_h_pct : 3.2;
                var bgCol = ph.mask_color || '#ffffff';
                if (pdfCanvas && pdfCanvas.width > 0 && pdfCanvas.height > 0 && !pdfCanvas.classList.contains('d-none')) {
                    try {
                        var ctx = pdfCanvas.getContext('2d', { willReadFrequently: true });
                        var sx = Math.min(pdfCanvas.width - 1, Math.max(0, Math.round(((ox + Math.min(2, ow / 2)) / 100) * pdfCanvas.width)));
                        var sy = Math.min(pdfCanvas.height - 1, Math.max(0, Math.round(((oy - 0.3) / 100) * pdfCanvas.height)));
                        var px = ctx.getImageData(sx, sy, 1, 1).data;
                        if (px[3] > 0) bgCol = 'rgb(' + px[0] + ',' + px[1] + ',' + px[2] + ')';
                    } catch (e) {}
                }
                var m = document.createElement('div');
                m.style.position = 'absolute';
                m.style.left = Math.max(0, ox - 0.15) + '%';
                m.style.top = Math.max(0, oy - 0.15) + '%';
                m.style.width = (ow + 0.3) + '%';
                m.style.height = (oh + 0.3) + '%';
                m.style.backgroundColor = bgCol;
                m.style.borderRadius = '2px';
                maskLayer.appendChild(m);
            }

            var div = document.createElement('div');
            div.className = 'ws-tpl-marker' + (isSelected ? ' is-selected' : '') + (isLocked ? ' is-locked' : '');
            div.style.left = (ph.x_pct ?? 50) + '%';
            div.style.top  = (ph.y_pct ?? 50) + '%';

            // Anchor horizontal tepat mengikuti CertificateTemplateRenderer (top-anchored vertically)
            var al = ph.align || 'center';
            if (al === 'center') {
                div.style.transform = 'translateX(-50%)';
                div.style.textAlign = 'center';
            } else if (al === 'right') {
                div.style.transform = 'translateX(-100%)';
                div.style.textAlign = 'right';
            } else {
                div.style.transform = 'none';
                div.style.textAlign = 'left';
            }

            if (viewMode === 'tags') {
                var cls = isQr ? 'is-qr' : (isTte ? 'is-tte' : 'is-text');
                var lockIco = isLocked ? '<i class="fas fa-lock text-warning"></i> ' : '';
                div.innerHTML = '<span class="ws-ph-chip-badge ' + cls + '">' + lockIco + escHtml(ph.tag) + '</span>';
            } else if (isQr) {
                var qSize = Math.max(24, Math.round((ph.qr_size || 80) * ptToPx));
                div.style.width = qSize + 'px';
                div.style.height = qSize + 'px';
                div.style.padding = '2px';
                div.style.background = '#ffffff';
                div.style.border = '1px solid #cbd5e1';
                div.style.borderRadius = '3px';
                div.innerHTML = sampleQrUri
                    ? '<img src="' + sampleQrUri + '" style="width:100%;height:100%;object-fit:contain;display:block;pointer-events:none;" alt="QR">'
                    : '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#ecfdf5;color:#065f46;font-size:9px;font-weight:700;">QR</div>';
            } else if (isTte) {
                var sName = (signerNameInp && signerNameInp.value) || sampleMap['{{penandatangan_nama}}'] || 'Kepala Biro PBJ';
                var sPos  = (signerPosInp && signerPosInp.value) || sampleMap['{{penandatangan_jabatan}}'] || 'Pejabat Penanda Tangan';
                var sNip  = (signerNipInp && signerNipInp.value) || sampleMap['{{penandatangan_nip}}'] || '-';
                if (ph.tag === '{{tanda_tangan}}') {
                    div.style.width = Math.max(120, Math.round(250 * ptToPx)) + 'px';
                    div.style.padding = '4px 6px';
                    div.style.background = 'rgba(255,255,255,0.95)';
                    div.style.border = '1px solid #0284c7';
                    div.style.textAlign = 'left';
                    div.innerHTML = '<div style="font-size:' + Math.max(6, Math.round(7 * ptToPx)) + 'px;color:#0284c7;font-weight:700;line-height:1.25;">Ditandatangani Elektronik:<br><span style="color:#0f172a;font-size:' + Math.max(7, Math.round(9 * ptToPx)) + 'px;">' + escHtml(sName) + '</span><br><span style="color:#475569;font-weight:400;">' + escHtml(sPos) + ' (NIP ' + escHtml(sNip) + ')</span></div>';
                } else {
                    var boxW = Math.max(110, Math.round(200 * ptToPx));
                    div.style.width = boxW + 'px';
                    div.style.padding = Math.max(3, Math.round(4 * ptToPx)) + 'px ' + Math.max(4, Math.round(7 * ptToPx)) + 'px';
                    div.style.background = '#f0f9ff';
                    div.style.border = '1.5px solid #0284c7';
                    div.style.borderRadius = '4px';
                    div.style.textAlign = 'left';
                    div.innerHTML = '<div style="pointer-events:none;line-height:1.2;">'
                        + '<div style="font-size:' + Math.max(6, Math.round(7.5 * ptToPx)) + 'px;font-weight:700;color:#0c4a6e;">SERTIFIKAT ELEKTRONIK</div>'
                        + '<div style="font-size:' + Math.max(5.5, Math.round(6 * ptToPx)) + 'px;color:#075985;">TEROTENTIKASI &bull; TTE PBJ</div>'
                        + '<div style="font-size:' + Math.max(5.5, Math.round(5.5 * ptToPx)) + 'px;font-family:monospace;color:#0284c7;border-top:1px solid #bae6fd;margin-top:2px;padding-top:1px;">SHA256:8F4A12BC</div>'
                        + '</div>';
                }
            } else {
                var fPx = Math.max(6, Math.round((ph.font_size || 14) * ptToPx * 10) / 10);
                div.style.fontSize = fPx + 'px';
                div.style.fontWeight = ph.font_weight === 'bold' ? '700' : '400';
                div.style.color = ph.color || '#0f172a';
                div.style.whiteSpace = 'nowrap';
                div.textContent = sampleMap[ph.tag] || ph.tag;
            }

            if (isSelected) {
                var tip = document.createElement('div');
                tip.className = 'ws-coord-tip';
                tip.textContent = (isLocked ? '[LOCKED] ' : '') + ph.tag + ' (' + ph.x_pct + '%, ' + ph.y_pct + '%)';
                div.appendChild(tip);
            }

            div.addEventListener('mousedown', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                selectPlaceholder(ph.id);
                if (ph.locked) return;
                var stRect = stageEl.getBoundingClientRect();
                var startX = ev.clientX, startY = ev.clientY;
                var initX = ph.x_pct ?? 50, initY = ph.y_pct ?? 50;
                function onMove(mv) {
                    var dxPct = ((mv.clientX - startX) / stRect.width) * 100;
                    var dyPct = ((mv.clientY - startY) / stRect.height) * 100;
                    ph.x_pct = Math.round(Math.max(0, Math.min(100, initX + dxPct)) * 100) / 100;
                    ph.y_pct = Math.round(Math.max(0, Math.min(100, initY + dyPct)) * 100) / 100;
                    div.style.left = ph.x_pct + '%';
                    div.style.top = ph.y_pct + '%';
                    if (selectedId === ph.id) {
                        document.getElementById('inpPhX').value = ph.x_pct;
                        document.getElementById('inpPhY').value = ph.y_pct;
                    }
                    syncHiddenJson();
                }
                function onUp() {
                    document.removeEventListener('mousemove', onMove);
                    document.removeEventListener('mouseup', onUp);
                    renderMarkers();
                }
                document.addEventListener('mousemove', onMove);
                document.addEventListener('mouseup', onUp);
            });
            markersLayer.appendChild(div);
        });
        syncHiddenJson();
    }

    ['inpPhX', 'inpPhY', 'inpPhSize', 'inpPhColor', 'inpPhWeight', 'inpPhAlign', 'inpPhMask', 'inpPhQrSize', 'inpPhLocked'].forEach(function (inpId) {
        document.getElementById(inpId)?.addEventListener('input', function () {
            var ph = placeholders.find(function (p) { return p.id === selectedId; });
            if (!ph) return;
            ph.locked = !!document.getElementById('inpPhLocked').checked;
            if (!ph.locked) {
                ph.x_pct = parseFloat(document.getElementById('inpPhX').value || '50');
                ph.y_pct = parseFloat(document.getElementById('inpPhY').value || '50');
                ph.align = document.getElementById('inpPhAlign').value || 'center';
                ph.qr_size = parseInt(document.getElementById('inpPhQrSize').value || '80', 10);
            }
            ph.font_size = parseInt(document.getElementById('inpPhSize').value || '14', 10);
            ph.color = document.getElementById('inpPhColor').value || '#0f172a';
            ph.font_weight = document.getElementById('inpPhWeight').value || 'normal';
            ph.mask_bg = document.getElementById('inpPhMask').checked;
            if (inpId === 'inpPhLocked') { selectPlaceholder(ph.id); return; }
            renderMarkers();
        });
    });

    function lockTtdAndQrPositions() {
        var foundSig = false, foundQr = false;
        placeholders.forEach(function (ph) {
            if (isSigTag(ph.tag, ph.type)) {
                foundSig = true;
                ph.type = 'signature';
                ph.x_pct = 64; ph.y_pct = 68; ph.align = 'left'; ph.locked = true;
            } else if (isQrTag(ph.tag, ph.type)) {
                foundQr = true;
                ph.type = 'qr';
                ph.x_pct = 9; ph.y_pct = 76; ph.align = 'center'; ph.qr_size = 80; ph.locked = true;
            }
        });
        if (!foundSig) {
            placeholders.push({ id: 'ph_sig_' + Date.now(), tag: '{{segel_digital}}', label: 'Segel Digital TTE', type: 'signature', x_pct: 64, y_pct: 68, font_size: 10, font_weight: 'normal', color: '#0f172a', align: 'left', mask_bg: false, qr_size: 80, locked: true });
        }
        if (!foundQr) {
            placeholders.push({ id: 'ph_qr_' + Date.now(), tag: '{{qr_code}}', label: 'QR Verifikasi', type: 'qr', x_pct: 9, y_pct: 76, font_size: 8, font_weight: 'normal', color: '#0f172a', align: 'center', mask_bg: false, qr_size: 80, locked: true });
        }
        selectPlaceholder(selectedId || (placeholders[0] && placeholders[0].id));
    }
    document.getElementById('wsBtnLockTtdQr')?.addEventListener('click', lockTtdAndQrPositions);

    document.getElementById('wsBtnRemoveSelectedPh')?.addEventListener('click', function () {
        if (!selectedId) return;
        placeholders = placeholders.filter(function (p) { return p.id !== selectedId; });
        selectPlaceholder(placeholders.length ? placeholders[0].id : null);
    });

    document.getElementById('wsBtnClearPh')?.addEventListener('click', function () {
        placeholders = [];
        selectPlaceholder(null);
    });

    window.wsInsertPlaceholder = function (tag, label) {
        if (layoutSel && layoutSel.value === 'custom_html') {
            var ta = document.getElementById('wsBodyHtmlInput');
            if (ta) {
                var s = ta.selectionStart || 0;
                ta.value = ta.value.slice(0, s) + tag + ta.value.slice(ta.selectionEnd || s);
            }
            return;
        }
        var id = 'ph_' + Date.now() + '_' + Math.floor(Math.random() * 100);
        var isQr = isQrTag(tag, '');
        var isSig = isSigTag(tag, '');
        placeholders.push({
            id: id, tag: tag, label: label || tag, type: isQr ? 'qr' : (isSig ? 'signature' : 'text'),
            x_pct: isQr ? 9 : (isSig ? 64 : 50),
            y_pct: isQr ? 76 : (isSig ? 68 : (38 + (placeholders.length % 5) * 8)),
            font_size: tag === '{{nama_peserta}}' ? 24 : (isSig ? 10 : 14),
            font_weight: tag === '{{nama_peserta}}' ? 'bold' : 'normal',
            color: '#0f172a',
            align: isSig ? 'left' : 'center',
            mask_bg: false,
            qr_size: 80,
            locked: isQr || isSig
        });
        selectPlaceholder(id);
    };

    document.getElementById('wsBtnAddPreset')?.addEventListener('click', function () {
        [
            ['{{nomor_sertifikat}}', 'Nomor Sertifikat', 50, 22, 13, 'bold', 'center', false, 80],
            ['{{nama_peserta}}', 'Nama Peserta', 50, 34, 24, 'bold', 'center', false, 80],
            ['{{instansi}}', 'Instansi', 50, 41, 12, 'normal', 'center', false, 80],
            ['{{judul_kegiatan}}', 'Judul Kegiatan', 50, 48, 15, 'bold', 'center', false, 80],
            ['{{tanggal_terbit}}', 'Tanggal Terbit', 75, 60, 12, 'normal', 'left', false, 80],
            ['{{segel_digital}}', 'Segel Digital TTE', 64, 68, 10, 'normal', 'left', true, 80],
            ['{{qr_code}}', 'QR Verifikasi', 9, 76, 8, 'normal', 'center', true, 80]
        ].forEach(function (pr, idx) {
            if (!placeholders.some(function (p) { return p.tag === pr[0]; })) {
                var isQr = isQrTag(pr[0], '');
                var isSig = isSigTag(pr[0], '');
                placeholders.push({
                    id: 'preset_' + idx + '_' + Date.now(), tag: pr[0], label: pr[1],
                    type: isQr ? 'qr' : (isSig ? 'signature' : 'text'),
                    x_pct: pr[2], y_pct: pr[3], font_size: pr[4], font_weight: pr[5],
                    color: '#0f172a', align: pr[6], mask_bg: false, qr_size: pr[8], locked: !!pr[7]
                });
            }
        });
        selectPlaceholder(placeholders.length ? placeholders[0].id : null);
    });

    if (window.ResizeObserver && stageEl) {
        new ResizeObserver(function () { renderMarkers(); }).observe(stageEl);
    } else {
        window.addEventListener('resize', renderMarkers);
    }

    // --- PDF Rendering + Server Inspect ---
    function renderPdfBuffer(buf) {
        if (!window.pdfjsLib) return;
        window.pdfjsLib.getDocument({ data: buf }).promise.then(function (pdf) {
            return pdf.getPage(1);
        }).then(function (page) {
            var vp = page.getViewport({ scale: 1.5 });
            var canvas = document.getElementById('wsPdfBgCanvas');
            var imgEl = document.getElementById('wsImgBgEl');
            if (!canvas) return;
            canvas.width = vp.width;
            canvas.height = vp.height;
            canvas.classList.remove('d-none');
            imgEl && imgEl.classList.add('d-none');
            var wMm = Math.round((vp.width / 1.5) * 0.352778 * 100) / 100;
            var hMm = Math.round((vp.height / 1.5) * 0.352778 * 100) / 100;
            document.getElementById('wsPageWidthMm').value = wMm;
            document.getElementById('wsPageHeightMm').value = hMm;
            stageEl.style.aspectRatio = wMm + ' / ' + hMm;
            return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise.then(function () {
                renderMarkers();
            });
        });
    }

    [signerNameInp, signerPosInp, signerNipInp].forEach(function (inp) {
        inp && inp.addEventListener('input', renderMarkers);
    });

    <?php if ($bgUrl !== '' && $bgExt === 'pdf'): ?>
    fetch('<?= esc($bgUrl, 'js') ?>').then(function (r) { return r.arrayBuffer(); }).then(renderPdfBuffer);
    <?php endif; ?>

    function runPdfInspect() {
        var fileInp = document.getElementById('wsTplBgFile');
        var file = fileInp && fileInp.files ? fileInp.files[0] : null;
        var banner = document.getElementById('wsInspectStatusBanner');
        var fd = new FormData();
        var csrf = form.querySelector('input[type="hidden"][name^="csrf_"]');
        if (csrf) fd.append(csrf.name, csrf.value);
        if (file) fd.append('background_file', file);
        fd.append('template_id', '<?= $templateId ?>');

        banner.classList.remove('d-none', 'alert-warning', 'alert-success', 'alert-danger');
        banner.classList.add('alert-info');
        banner.textContent = 'Memindai {{placeholder}} dari file PDF...';

        fetch('<?= route_to('workspace.admin.certificates.templates.inspect-pdf') ?>', {
            method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); }).then(function (res) {
            if (res && res.status === 'ok') {
                if (res.page_width_mm && res.page_height_mm) {
                    document.getElementById('wsPageWidthMm').value = res.page_width_mm;
                    document.getElementById('wsPageHeightMm').value = res.page_height_mm;
                    stageEl.style.aspectRatio = res.page_width_mm + ' / ' + res.page_height_mm;
                }
                if (Array.isArray(res.placeholders) && res.placeholders.length) {
                    placeholders = res.placeholders;
                    selectPlaceholder(placeholders[0].id);
                    banner.classList.replace('alert-info', 'alert-success');
                    banner.textContent = 'Berhasil mendeteksi ' + placeholders.length + ' placeholder dari PDF.';
                } else {
                    banner.classList.replace('alert-info', 'alert-warning');
                    banner.textContent = 'PDF dimuat, tetapi tidak ada tag {{...}} ditemukan di stream PDF. Tambahkan manual dari Katalog di kanan.';
                }
            } else {
                banner.classList.replace('alert-info', 'alert-danger');
                banner.textContent = (res && res.message) ? res.message : 'Gagal menginspeksi PDF.';
            }
        }).catch(function () {
            banner.classList.replace('alert-info', 'alert-danger');
            banner.textContent = 'Terjadi kesalahan saat menginspeksi PDF.';
        });
    }

    document.getElementById('wsBtnInspectPdf')?.addEventListener('click', runPdfInspect);

    document.getElementById('wsTplBgFile')?.addEventListener('change', function (e) {
        var f = e.target.files && e.target.files[0];
        if (!f) return;
        var ext = f.name.split('.').pop().toLowerCase();
        if (ext === 'pdf') {
            f.arrayBuffer().then(renderPdfBuffer);
            runPdfInspect();
        } else {
            var r = new FileReader();
            r.onload = function (ev) {
                var imgEl = document.getElementById('wsImgBgEl');
                var canvas = document.getElementById('wsPdfBgCanvas');
                canvas && canvas.classList.add('d-none');
                if (imgEl && ev.target && ev.target.result) {
                    imgEl.src = ev.target.result;
                    imgEl.classList.remove('d-none');
                }
            };
            r.readAsDataURL(f);
        }
    });

    // --- Live PDF Preview ---
    document.getElementById('wsBtnLivePreviewPdf')?.addEventListener('click', function () {
        var fd = new FormData(form);
        fd.append('template_id', '<?= $templateId ?>');
        fetch('<?= route_to('workspace.admin.certificates.templates.live-preview-pdf') ?>', {
            method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) {
            if (!r.ok) throw new Error('Gagal render PDF preview.');
            return r.blob();
        }).then(function (blob) {
            var url = URL.createObjectURL(blob);
            window.open(url, '_blank', 'noopener');
        }).catch(function (err) {
            alert(err.message);
        });
    });

    selectPlaceholder(selectedId);
})();
</script>

<?= $this->endSection() ?>
