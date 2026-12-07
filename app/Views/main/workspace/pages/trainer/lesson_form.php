<?php
/**
 * Workspace Trainer - Form Lesson / Materi Pembelajaran
 */
$mode          = $mode ?? 'create';
$classId       = $classId ?? 0;
$module        = $module ?? [];
$lesson        = $lesson ?? null;
$fileAsset     = $fileAsset ?? null;
$className     = $className ?? 'Kelas';
$targetUrl     = ($mode === 'edit')
    ? route_to('workspace.trainer.lesson.edit', (string) $classId, (string) ($lesson['id'] ?? 0))
    : route_to('workspace.trainer.lesson.create', (string) $classId, (string) ($module['id'] ?? 0));
$currentAccess = $lesson['visibility'] ?? 'internal';
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= $mode === 'edit' ? 'Ubah Materi Pembelajaran' : 'Tambah Materi Baru' ?></h1>
                <p class="wsp-hero__desc">
                    Modul: <strong><?= esc($module['title'] ?? '-') ?></strong> &bull; Kelas: <strong><?= esc($className) ?></strong>
                </p>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=materi" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Silabus</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Form Panel -->
    <section class="wsp-panel">
        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-3" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?= esc($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="wsp-prof-form-head">
            <span><i class="fas fa-book-reader text-primary me-2"></i>Detail Materi Multi-Format</span>
        </div>

        <form method="POST" action="<?= $targetUrl ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-7">
                    <label class="form-label fw-semibold text-navy small mb-1">Judul Materi <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control rounded-3 py-2" placeholder="Contoh: Modul Regulasi PBJ Pemerintah Perpres 12/2021" value="<?= esc($lesson['title'] ?? old('title')) ?>" required>
                </div>

                <div class="col-12 col-md-5">
                    <label class="form-label fw-semibold text-navy small mb-1">Tipe Materi <span class="text-danger">*</span></label>
                    <select name="content_type" id="content_type_select" class="form-select rounded-3 py-2" required onchange="toggleContentFields(this.value)">
                        <?php foreach ([
                            'text'     => 'Teks / Catatan Pembelajaran',
                            'document' => 'Dokumen PDF (Upload & Viewer)',
                            'video'    => 'Video Pembelajaran (YouTube / Vimeo)',
                            'link'     => 'Tautan / Referensi Luar',
                        ] as $key => $label): ?>
                            <option value="<?= $key ?>" <?= (($lesson['content_type'] ?? old('content_type') ?? 'text') === $key) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-4">
                    <label class="form-label fw-semibold text-navy small mb-1">Urutan Materi</label>
                    <input type="number" name="sort_order" class="form-control rounded-3 py-2" value="<?= (int) ($lesson['sort_order'] ?? old('sort_order') ?? 0) ?>" min="0">
                    <small class="text-muted" style="font-size: 11px;">0 = urutan berikutnya</small>
                </div>

                <div class="col-6 col-md-4">
                    <label class="form-label fw-semibold text-navy small mb-1">Status Publikasi</label>
                    <select name="status" class="form-select rounded-3 py-2">
                        <option value="published" <?= (($lesson['status'] ?? old('status') ?? 'published') === 'published') ? 'selected' : '' ?>>Published (Aktif)</option>
                        <option value="draft" <?= (($lesson['status'] ?? old('status')) === 'draft') ? 'selected' : '' ?>>Draft (Draf)</option>
                    </select>
                </div>

                <div class="col-12 col-md-4 d-flex align-items-end pb-1">
                    <div class="form-check">
                        <input type="checkbox" name="is_required" value="1" id="is_required" class="form-check-input"
                            <?= ($mode === 'edit')
                                ? (((int) ($lesson['is_required'] ?? 0) === 1) ? 'checked' : '')
                                : 'checked' ?>>
                        <label class="form-check-label fw-semibold text-navy small" for="is_required">
                            Wajib Ditandai Selesai
                        </label>
                    </div>
                </div>

                <!-- Section: Dokumen PDF -->
                <div class="col-12" id="field_document_section" style="display: none;">
                    <div class="border rounded-3 bg-light p-3 p-md-4">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="fas fa-file-pdf text-danger fs-5"></i>
                            <div>
                                <strong class="text-navy small d-block">Pengelolaan Berkas Materi PDF</strong>
                                <span class="text-muted" style="font-size: 11.5px;">Unggah berkas PDF dan atur hak akses unduh peserta.</span>
                            </div>
                        </div>

                        <?php if ($fileAsset !== null): ?>
                            <div class="p-3 bg-white border rounded-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" id="existing_file_box">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <i class="fas fa-file-pdf text-danger fs-4 flex-shrink-0"></i>
                                    <div class="min-w-0">
                                        <strong class="text-navy small d-block text-truncate"><?= esc($fileAsset['original_name'] ?? 'Berkas-Materi.pdf') ?></strong>
                                        <span class="text-muted" style="font-size: 11px;">
                                            Ukuran: <?= round(($fileAsset['size_bytes'] ?? 0) / 1024, 1) ?> KB &middot; PDF
                                        </span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <a href="<?= base_url('file/' . $fileAsset['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="fas fa-eye me-1"></i> Preview
                                    </a>
                                    <div class="form-check ms-1 mb-0">
                                        <input type="checkbox" name="remove_pdf" value="1" id="remove_pdf_check" class="form-check-input" onchange="toggleRemoveFile(this.checked)">
                                        <label class="form-check-label text-danger small fw-semibold" for="remove_pdf_check">Hapus Berkas</label>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-navy small mb-1" id="file_upload_label">
                                <?= $fileAsset !== null ? 'Ganti File PDF (Opsional)' : 'Unggah File PDF Materi <span class="text-danger">*</span>' ?>
                            </label>
                            <input type="file" name="pdf_file" id="pdf_file_input" class="form-control rounded-3 py-2 bg-white" accept=".pdf,application/pdf" onchange="handlePdfUploadPreview(this)">
                            <small class="text-muted d-block mt-1" style="font-size: 11px;">Format PDF (.pdf), maksimal 50 MB.</small>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold text-navy small mb-2">Pengaturan Akses Unduh Peserta</label>
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <div class="form-check p-3 bg-white border rounded-3 h-100">
                                        <input class="form-check-input ms-0 me-2" type="radio" name="document_access" id="access_preview_only" value="restricted" <?= in_array($currentAccess, ['restricted', 'preview_only'], true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="access_preview_only">
                                            <strong class="text-navy small d-block"><i class="fas fa-shield-alt text-warning me-1"></i> Hanya Lihat (Viewer In-App)</strong>
                                            <span class="text-muted" style="font-size: 11.5px;">Tombol unduh disembunyikan, baca langsung di aplikasi.</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="form-check p-3 bg-white border rounded-3 h-100">
                                        <input class="form-check-input ms-0 me-2" type="radio" name="document_access" id="access_downloadable" value="internal" <?= ! in_array($currentAccess, ['restricted', 'preview_only'], true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="access_downloadable">
                                            <strong class="text-navy small d-block"><i class="fas fa-download text-success me-1"></i> Boleh Diunduh (Full Access)</strong>
                                            <span class="text-muted" style="font-size: 11.5px;">Peserta dapat membaca dan mengunduh PDF offline.</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="pdf_client_preview_box" style="display: none;" class="mt-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <strong class="small text-navy"><i class="fas fa-search me-1"></i> Preview Dokumen:</strong>
                                <span class="badge bg-primary-subtle text-primary small" id="preview_file_name_badge">Preview Aktif</span>
                            </div>
                            <div class="border rounded-3 overflow-hidden bg-white" style="height: 420px;">
                                <iframe id="pdf_preview_iframe" class="w-100 h-100 border-0" src="about:blank"></iframe>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Video & Link -->
                <div class="col-12" id="field_external_url" style="display: none;">
                    <div class="border rounded-3 bg-light p-3 p-md-4">
                        <label class="form-label fw-semibold text-navy small mb-1" id="url_label">URL Tautan / Video <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-white text-muted"><i class="fas fa-link"></i></span>
                            <input type="url" name="external_url" id="external_url_input" class="form-control rounded-end-3 py-2" placeholder="https://www.youtube.com/watch?v=... atau https://vimeo.com/..." value="<?= esc($lesson['external_url'] ?? old('external_url')) ?>" oninput="handleUrlLivePreview(this.value)">
                        </div>
                        <small class="text-muted mt-1 d-block" id="url_help_text">Mendukung tautan YouTube, Vimeo, atau media online.</small>

                        <div id="video_preview_box" class="mt-3" style="display: none;">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <strong class="small text-navy"><i class="fab fa-youtube text-danger me-1"></i> Live Player Preview:</strong>
                                <span class="badge bg-success-subtle text-success small">Player Aktif</span>
                            </div>
                            <div class="ratio ratio-16x9 rounded-3 overflow-hidden border bg-black">
                                <iframe id="video_preview_iframe" src="" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Konten Teks -->
                <div class="col-12" id="field_content">
                    <label class="form-label fw-semibold text-navy small mb-1">
                        <span id="content_field_label">Isi Konten Teks / Catatan Pembelajaran</span>
                    </label>
                    <textarea name="content" class="form-control rounded-3" rows="8" placeholder="Tuliskan uraian materi, penjelasan konsep, studi kasus, atau rangkuman materi..."><?= esc($lesson['content'] ?? old('content')) ?></textarea>
                    <small class="text-muted mt-1 d-block" style="font-size: 11px;">Catatan atau uraian materi ini tampil sebagai panduan belajar peserta.</small>
                </div>
            </div>

            <div class="wsp-action-row justify-content-end mt-4 pt-3 border-top">
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=materi" class="btn btn-outline-secondary rounded-pill px-4">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    <i class="fas fa-save me-1"></i> <?= $mode === 'edit' ? 'Simpan Perubahan' : 'Tambahkan Materi' ?>
                </button>
            </div>
        </form>
    </section>
</div>

<script>
function toggleContentFields(type) {
    var urlField     = document.getElementById('field_external_url');
    var docField     = document.getElementById('field_document_section');
    var contentLabel = document.getElementById('content_field_label');
    var urlLabel     = document.getElementById('url_label');
    var urlHelp      = document.getElementById('url_help_text');

    if (type === 'video') {
        urlField.style.display = 'block';
        docField.style.display = 'none';
        urlLabel.innerHTML = 'URL Video Pembelajaran (YouTube / Vimeo) <span class="text-danger">*</span>';
        urlHelp.textContent = 'Mendukung tautan YouTube (youtube.com atau youtu.be) dan Vimeo.';
        contentLabel.textContent = 'Catatan & Rangkuman Materi Video (Opsional)';
        handleUrlLivePreview(document.getElementById('external_url_input').value);
    } else if (type === 'link') {
        urlField.style.display = 'block';
        docField.style.display = 'none';
        urlLabel.innerHTML = 'URL Tautan Referensi Luar <span class="text-danger">*</span>';
        urlHelp.textContent = 'Masukkan URL website, artikel jurnal, atau dokumen eksternal.';
        contentLabel.textContent = 'Penjelasan & Panduan Tautan (Opsional)';
        document.getElementById('video_preview_box').style.display = 'none';
    } else if (type === 'document') {
        urlField.style.display = 'none';
        docField.style.display = 'block';
        contentLabel.textContent = 'Panduan Membaca & Catatan Modul PDF (Opsional)';
        document.getElementById('video_preview_box').style.display = 'none';
    } else {
        urlField.style.display = 'none';
        docField.style.display = 'none';
        contentLabel.innerHTML = 'Isi Konten Teks Pembelajaran <span class="text-danger">*</span>';
        document.getElementById('video_preview_box').style.display = 'none';
    }
}

function handlePdfUploadPreview(input) {
    var previewBox = document.getElementById('pdf_client_preview_box');
    var iframe     = document.getElementById('pdf_preview_iframe');
    var badge      = document.getElementById('preview_file_name_badge');

    if (input.files && input.files[0]) {
        var file = input.files[0];
        if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
            if (window.BegawiModal && typeof window.BegawiModal.warning === 'function') {
                window.BegawiModal.warning('Silakan pilih berkas materi berekstensi .pdf yang valid.', 'Format Berkas Tidak Sesuai');
            } else {
                alert('Silakan pilih berkas berekstensi .pdf!');
            }
            input.value = '';
            previewBox.style.display = 'none';
            return;
        }
        iframe.src = URL.createObjectURL(file);
        badge.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
        previewBox.style.display = 'block';
    } else {
        previewBox.style.display = 'none';
        iframe.src = 'about:blank';
    }
}

function toggleRemoveFile(isRemove) {
    var uploadLabel = document.getElementById('file_upload_label');
    if (isRemove) {
        uploadLabel.innerHTML = 'Unggah File PDF Pengganti (Wajib Jika File Dihapus) <span class="text-danger">*</span>';
    } else {
        uploadLabel.textContent = 'Ganti File PDF (Opsional)';
    }
}

function handleUrlLivePreview(url) {
    var typeSelect = document.getElementById('content_type_select').value;
    var previewBox = document.getElementById('video_preview_box');
    var iframe     = document.getElementById('video_preview_iframe');

    if (typeSelect !== 'video' || !url || url.trim() === '') {
        previewBox.style.display = 'none';
        iframe.src = '';
        return;
    }

    url = url.trim();
    var embedUrl = null;
    var ytMatch  = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|live)\/|.*[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
    if (ytMatch && ytMatch[1]) {
        embedUrl = 'https://www.youtube.com/embed/' + ytMatch[1] + '?rel=0&modestbranding=1';
    } else {
        var vimeoMatch = url.match(/vimeo\.com\/(?:video\/)?([0-9]+)/);
        if (vimeoMatch && vimeoMatch[1]) {
            embedUrl = 'https://player.vimeo.com/video/' + vimeoMatch[1];
        }
    }

    if (embedUrl) {
        iframe.src = embedUrl;
        previewBox.style.display = 'block';
    } else {
        previewBox.style.display = 'none';
        iframe.src = '';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleContentFields(document.getElementById('content_type_select').value);
    var initialUrl = document.getElementById('external_url_input').value;
    if (initialUrl) { handleUrlLivePreview(initialUrl); }
});
</script>
