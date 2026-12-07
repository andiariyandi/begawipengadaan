<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'classes']) ?>

<?php
$isEdit = ! empty($class);
$val    = static fn(string $field, $default = '') => old($field, $class[$field] ?? $default);
$fmtDt  = static function (?string $dt): string {
    if (empty($dt)) {
        return '';
    }
    $ts = strtotime((string) $dt);
    return $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
};
$stages = is_array($batchStages ?? null) && $batchStages !== [] ? $batchStages : default_batch_stages();
?>

<form action="<?= route_to('workspace.admin.learning.classes.save') ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $class['id'] ?>">
    <?php endif; ?>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= $isEdit ? 'Ubah Kelas / Batch: ' . esc($class['code']) : 'Buat Kelas / Batch Baru' ?></h1>
            <p class="small text-muted mb-0">Atur course induk, jadwal pendaftaran &amp; pelaksanaan, bobot evaluasi standar (Post-Test 60%), dan alur tahapan batch.</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($isEdit): ?>
                <a href="<?= route_to('workspace.admin.learning.classes.detail', $class['id']) ?>" class="btn btn-sm btn-outline-primary rounded-3">
                    <i class="fas fa-sliders-h me-1"></i>Ke Studio Kelas
                </a>
            <?php endif; ?>
            <a href="<?= route_to('workspace.admin.learning.classes') ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Course / Mata Diklat <span class="text-danger">*</span></label>
            <select name="course_id" class="form-select" required>
                <option value="">-- Pilih Course --</option>
                <?php $selCourse = (int) $val('course_id', 0); ?>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $selCourse === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= esc($c['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Kode Batch <span class="text-danger">*</span></label>
            <input type="text" name="code" class="form-control text-uppercase" required maxlength="64"
                   value="<?= esc((string) $val('code'), 'attr') ?>" placeholder="PBJ-2026-03">
        </div>
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Nama Kelas / Batch <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required maxlength="255"
                   value="<?= esc((string) $val('name'), 'attr') ?>" placeholder="Pelatihan Kompetensi PBJP Batch 3">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Status Kelas</label>
            <?php $st = (string) $val('status', 'scheduled'); ?>
            <select name="status" class="form-select">
                <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="scheduled" <?= $st === 'scheduled' ? 'selected' : '' ?>>Scheduled (Terjadwal)</option>
                <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Active (Berjalan)</option>
                <option value="completed" <?= $st === 'completed' ? 'selected' : '' ?>>Completed (Selesai)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Metode Pembelajaran</label>
            <?php $mth = (string) $val('learning_method', 'online'); ?>
            <select name="learning_method" class="form-select">
                <option value="online" <?= $mth === 'online' ? 'selected' : '' ?>>Online / Daring</option>
                <option value="offline" <?= $mth === 'offline' ? 'selected' : '' ?>>Offline / Tatap Muka</option>
                <option value="hybrid" <?= $mth === 'hybrid' ? 'selected' : '' ?>>Hybrid (Blended)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Kuota Maksimal</label>
            <input type="number" name="capacity" class="form-control" min="0"
                   value="<?= esc((string) $val('capacity', '100'), 'attr') ?>" placeholder="Tanpa batas">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="clsCert" name="certificate_enabled" value="1"
                       <?= ! empty($val('certificate_enabled', 1)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="clsCert">Sertifikat Aktif</label>
            </div>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="clsFeatured" name="featured" value="1"
                       <?= ! empty($val('featured', 0)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="clsFeatured"><i class="fas fa-star text-warning me-1"></i>Unggulan</label>
            </div>
        </div>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">Lokasi Tatap Muka / Tautan Zoom</label>
            <input type="text" name="location_or_link" class="form-control"
                   value="<?= esc((string) $val('location_or_link'), 'attr') ?>"
                   placeholder="Aula Biro PBJ Provinsi Lampung / https://zoom.us/...">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Sasaran Peserta Batch</label>
            <input type="text" name="target_audience" class="form-control"
                   value="<?= esc((string) $val('target_audience'), 'attr') ?>"
                   placeholder="PPK, Pokja Pemilihan, Pejabat Pengadaan">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Durasi Kustom (Menit)</label>
            <input type="number" name="custom_duration_minutes" class="form-control" min="0"
                   value="<?= esc((string) old('custom_duration_minutes', $customDuration ?? ''), 'attr') ?>" placeholder="Opsional">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Buka Pendaftaran</label>
            <input type="datetime-local" name="registration_open_at" class="form-control"
                   value="<?= esc(old('registration_open_at', $fmtDt($class['registration_open_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tutup Pendaftaran</label>
            <input type="datetime-local" name="registration_close_at" class="form-control"
                   value="<?= esc(old('registration_close_at', $fmtDt($class['registration_close_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Mulai Kelas</label>
            <input type="datetime-local" name="start_at" class="form-control"
                   value="<?= esc(old('start_at', $fmtDt($class['start_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Selesai Kelas</label>
            <input type="datetime-local" name="end_at" class="form-control"
                   value="<?= esc(old('end_at', $fmtDt($class['end_at'] ?? null)), 'attr') ?>">
        </div>

        <div class="col-12 mt-4">
            <div class="p-3 rounded-3 bg-light border">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-balance-scale me-2 text-primary"></i>Bobot Kelulusan Standar Kurikulum PBJ</h2>
                    <span id="wsWeightStatusBadge" class="badge bg-success-subtle text-success rounded-pill px-3">Total: 100% (Valid)</span>
                </div>
                <p class="small text-muted mb-2">Wajib memenuhi <strong>Post-Test = 60%</strong> dan total <code>Quiz + Tugas + Post-Test = 100%</code> (misalnya 20/20/60 atau 40/0/60).</p>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Ambang Lulus (Passing Grade)</label>
                        <input type="number" name="passing_grade" step="0.5" min="0" max="100" class="form-control"
                               value="<?= esc((string) $val('passing_grade', '70'), 'attr') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Bobot Quiz Materi (%)</label>
                        <input type="number" id="wQuiz" name="quiz_weight" step="0.5" min="0" max="40" class="form-control ws-weight-input"
                               value="<?= esc((string) $val('quiz_weight', '20'), 'attr') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Bobot Tugas (%)</label>
                        <input type="number" id="wAssign" name="assignment_weight" step="0.5" min="0" max="40" class="form-control ws-weight-input"
                               value="<?= esc((string) $val('assignment_weight', '20'), 'attr') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Bobot Post-Test (%) [Wajib 60]</label>
                        <input type="number" id="wPost" name="post_test_weight" step="0.5" min="60" max="60" class="form-control ws-weight-input"
                               value="<?= esc((string) $val('post_test_weight', '60'), 'attr') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Deskripsi Kelas / Batch</label>
            <textarea name="description" rows="3" class="form-control"><?= esc((string) old('description', $plainDescription ?? '')) ?></textarea>
        </div>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">Unggah Gambar Sampul Kelas (maks. 3 MB)</label>
            <input type="file" name="cover_image" class="form-control" accept="image/png,image/jpeg,image/webp">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Atau URL / Path Gambar Sampul</label>
            <input type="text" name="cover_url" class="form-control" value="<?= esc((string) $val('cover_url'), 'attr') ?>"
                   placeholder="uploads/learning/classes/contoh.jpg">
        </div>

        <div class="col-12 mt-4">
            <div class="p-3 rounded-3 border bg-white">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-list-ol me-2 text-primary"></i>Tahapan Alur Belajar Batch (Ditampilkan di Landing Page)</h2>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3" onclick="wsAddBatchStage()">
                        <i class="fas fa-plus me-1"></i>Tambah Tahapan
                    </button>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Subjudul Pengantar Tahapan</label>
                    <input type="text" name="batch_stages_subtitle" class="form-control form-control-sm"
                           value="<?= esc((string) old('batch_stages_subtitle', $batchStagesSubtitle ?? ''), 'attr') ?>">
                </div>
                <div id="wsStagesContainer" class="d-flex flex-column gap-2">
                    <?php foreach ($stages as $idx => $stg): ?>
                        <div class="row g-2 align-items-start ws-stage-row p-2 rounded-3 bg-light border">
                            <div class="col-md-4">
                                <input type="text" name="batch_stages[<?= $idx ?>][title]" class="form-control form-control-sm"
                                       value="<?= esc((string) ($stg['title'] ?? ''), 'attr') ?>" placeholder="Judul Tahap">
                            </div>
                            <div class="col-md-7">
                                <input type="text" name="batch_stages[<?= $idx ?>][description]" class="form-control form-control-sm"
                                       value="<?= esc((string) ($stg['description'] ?? ''), 'attr') ?>" placeholder="Penjelasan singkat tahapan...">
                            </div>
                            <div class="col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-2" onclick="this.closest('.ws-stage-row').remove()" title="Hapus Tahap">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= route_to('workspace.admin.learning.classes') ?>" class="btn btn-light border rounded-3 px-4">Batal</a>
        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"
                data-confirm="Simpan konfigurasi Kelas / Batch ini?" data-title="Simpan Kelas" data-type="info" data-btn-text="Ya, Simpan">
            <i class="fas fa-save me-1"></i>Simpan &amp; Lanjut ke Studio Kelas
        </button>
    </div>
</form>

<script>
(function () {
    var stageIdx = <?= count($stages) ?>;
    window.wsAddBatchStage = function () {
        var box = document.getElementById('wsStagesContainer');
        if (!box) return;
        var i = stageIdx++;
        var div = document.createElement('div');
        div.className = 'row g-2 align-items-start ws-stage-row p-2 rounded-3 bg-light border';
        div.innerHTML =
            '<div class="col-md-4"><input type="text" name="batch_stages[' + i + '][title]" class="form-control form-control-sm" placeholder="Judul Tahap Baru"></div>' +
            '<div class="col-md-7"><input type="text" name="batch_stages[' + i + '][description]" class="form-control form-control-sm" placeholder="Penjelasan singkat tahapan..."></div>' +
            '<div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger rounded-2" onclick="this.closest(\'.ws-stage-row\').remove()"><i class="fas fa-times"></i></button></div>';
        box.appendChild(div);
    };

    function syncWeights() {
        var q = parseFloat(document.getElementById('wQuiz')?.value || '0') || 0;
        var a = parseFloat(document.getElementById('wAssign')?.value || '0') || 0;
        var p = parseFloat(document.getElementById('wPost')?.value || '0') || 0;
        var total = Math.round((q + a + p) * 100) / 100;
        var badge = document.getElementById('wsWeightStatusBadge');
        if (!badge) return;
        var ok = Math.abs(p - 60) < 0.01 && Math.abs(total - 100) < 0.01;
        badge.textContent = 'Total: ' + total + '% (' + (ok ? 'Valid' : 'Harus 100% & Post-Test 60%') + ')';
        badge.className = 'badge rounded-pill px-3 ' + (ok ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger');
    }
    document.querySelectorAll('.ws-weight-input').forEach(function (el) {
        el.addEventListener('input', syncWeights);
    });
    syncWeights();
})();
</script>

<?= $this->endSection() ?>
