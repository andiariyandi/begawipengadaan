<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>

<?php
$activeAssignment  = $activeAssignment ?? null;
$latestSubmission  = $latestSubmission ?? null;
$bestSubmission    = $bestSubmission ?? null;
$highestScore      = $highestScore ?? null;
$reviewSubmission  = $reviewSubmission ?? ($bestSubmission ?? $latestSubmission);
$allSubmissions    = $allSubmissions ?? (! empty($latestSubmission) ? [$latestSubmission] : []);
$submittedFile     = $submittedFile ?? null;
$assignmentsList   = $assignmentsList ?? [];
$sectionContent    = $sectionContent ?? [];
$passingGrade      = (float) ($passingGrade ?? 70.0);
$attemptLimit      = (int) ($attemptLimit ?? ($activeAssignment['max_attempts'] ?? 1));
$attemptCount      = (int) ($attemptCount ?? count($allSubmissions));
$remainingAttempts = (int) ($remainingAttempts ?? max(0, $attemptLimit - $attemptCount));
$inClassroomMode   = ! empty($activeAssignment) && ! empty($state);
?>

<?php if (! empty($activeAssignment)): ?>
    <?php if ($inClassroomMode): ?>
        <?php
        $hideSidebar = true;
        $this->setVar('hideSidebar', true);
        ?>
        <?= $this->include('main/workspace/components/classroom_start', [
            'state'               => $state,
            'classContext'        => $classContext ?? ($state['class'] ?? []),
            'classroomClassId'    => (int) ($activeAssignment['class_id'] ?? 0),
            'classroomActiveType' => 'assignment',
            'classroomActiveId'   => (int) ($activeAssignment['id'] ?? 0),
        ]) ?>
        <?php
        $clsNav    = $GLOBALS['__ws_cls_nav'] ?? [];
        $prevStage = $clsNav['prevStage'] ?? null;
        $nextStage = $clsNav['nextStage'] ?? null;
        $clsId     = (int) ($activeAssignment['class_id'] ?? 0);
        ?>
        <div class="wsp-cls-stage__head">
            <div class="min-w-0">
                <span class="wsp-cls-stage__crumb">Penugasan Mandiri</span>
                <h2 class="wsp-cls-stage__title"><?= esc($activeAssignment['title'] ?? 'Pengumpulan Tugas') ?></h2>
            </div>
            <div class="text-muted small fw-semibold d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <span>Batas: <?= esc($activeAssignment['due_at'] ? date('d M Y, H:i', strtotime($activeAssignment['due_at'])) : 'Fleksibel') ?></span>
                <span>&middot;</span>
                <span>Percobaan <?= $attemptCount ?>/<?= $attemptLimit ?></span>
                <?php if ($highestScore !== null): ?>
                    <span>&middot;</span>
                    <strong class="<?= (float) $highestScore >= $passingGrade ? 'text-success' : 'text-danger' ?>">Nilai <?= (float) $highestScore ?></strong>
                <?php endif; ?>
            </div>
        </div>
        <div class="wsp-cls-stage__body">
    <?php else: ?>
        <div class="wsp-shell">
            <section class="wsp-hero">
                <div class="wsp-hero__inner">
                    <div class="wsp-hero__main">
                        <h1 class="wsp-hero__title"><?= esc($activeAssignment['title'] ?? 'Pengumpulan Tugas') ?></h1>
                        <p class="wsp-hero__desc">
                            Batas: <?= esc($activeAssignment['due_at'] ? date('d M Y, H:i', strtotime($activeAssignment['due_at'])) : 'Fleksibel') ?>
                            &middot; Maksimal <?= esc($activeAssignment['max_attempts'] ?? 1) ?>x percobaan
                            <?php if ($highestScore !== null): ?>
                                &middot; Nilai tertinggi: <?= (float) $highestScore ?>/100
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="wsp-hero__aside">
                        <a href="<?= route_to('workspace.participant.study', (string) $activeAssignment['class_id']) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                            <iconify-icon icon="solar:play-circle-bold-duotone"></iconify-icon>
                            <span>Ruang Kelas</span>
                        </a>
                        <a href="<?= site_url('workspace/peserta/kelas/' . esc($activeAssignment['class_id']) . '/tugas') ?>" class="wsp-hero__btn">
                            <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                            <span>Daftar Tugas</span>
                        </a>
                    </div>
                </div>
            </section>
            <div class="wsp-panel">
    <?php endif; ?>

        <?php $parsedGuide = parse_assignment_guide($activeAssignment['instructions'] ?? ''); ?>
        <!-- Instructions Box -->
        <div class="p-3 rounded-4 bg-light border mb-3">
            <h6 class="text-muted small text-uppercase fw-bold mb-2" style="letter-spacing: 0.5px; font-size: 0.72rem;">
                <i class="bi bi-info-circle-fill text-primary me-1"></i> Instruksi &amp; Panduan Pengerjaan:
            </h6>
            <div class="text-dark lh-base small mb-0"><?= nl2br(esc(! empty($parsedGuide['clean_instructions']) ? $parsedGuide['clean_instructions'] : 'Ikuti seluruh petunjuk teknis yang tertera pada berkas tugas.')) ?></div>

            <?php if (! empty($parsedGuide['guide_url'])): ?>
                <div class="mt-3 p-3 rounded-3 bg-white border border-danger-subtle d-flex align-items-center justify-content-between flex-wrap gap-2 shadow-xs">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 p-2 bg-danger-subtle text-danger fs-4 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <div>
                            <strong class="d-block text-navy small"><?= esc($parsedGuide['guide_filename'] ?? 'File_Petunjuk_Tugas.pdf') ?></strong>
                            <small class="text-muted">Dokumen acuan teknis dan lembar kerja studi kasus yang dapat dipelajari.</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold shadow-xs" data-bs-toggle="modal" data-bs-target="#pdfViewerModal">
                            <i class="fas fa-eye me-1"></i> Lihat PDF
                        </button>
                        <a href="<?= base_url($parsedGuide['guide_url']) ?>" target="_blank" download class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                            <i class="fas fa-download me-1"></i> Unduh
                        </a>
                    </div>
                </div>

                <!-- Modal View PDF Interaktif -->
                <div class="modal fade" id="pdfViewerModal" tabindex="-1" aria-labelledby="pdfViewerModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content rounded-4 border-0 shadow">
                            <div class="modal-header ws-modal-head--navy py-3">
                                <h5 class="modal-title h6 fw-bold mb-0" id="pdfViewerModalLabel">
                                    <i class="fas fa-file-pdf text-warning me-2"></i><?= esc($parsedGuide['guide_filename'] ?? 'Petunjuk Pengerjaan Tugas') ?>
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-0" style="height: 75vh;">
                                <iframe src="<?= base_url($parsedGuide['guide_url']) ?>" style="width: 100%; height: 100%;" frameborder="0"></iframe>
                            </div>
                            <div class="modal-footer border-top py-2 d-flex justify-content-between">
                                <small class="text-muted">Gunakan kontrol di dalam dokumen untuk zoom, cetak, atau menyalin teks.</small>
                                <div class="d-flex gap-2">
                                    <a href="<?= base_url($parsedGuide['guide_url']) ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                        <i class="fas fa-external-link-alt me-1"></i> Buka di Tab Baru
                                    </a>
                                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Riwayat Submission, Review, dan Status Evaluasi Tugas -->
        <?php if (! empty($allSubmissions)): ?>
            <?php
            $isPassAsg      = ($highestScore !== null && (float) $highestScore >= $passingGrade);
            $bestScoreDisp  = $highestScore !== null ? (float) $highestScore : null;
            $activeReviewId = (int) ($reviewSubmission['id'] ?? 0);
            ?>

            <div class="card border rounded-4 p-3 mb-3 bg-white shadow-xs">
                <div class="row align-items-center g-3">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0 <?= $bestScoreDisp !== null ? ($isPassAsg ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis') : 'bg-primary-subtle text-primary' ?>" style="width: 48px; height: 48px;">
                                <i class="bi <?= $bestScoreDisp !== null ? ($isPassAsg ? 'bi-patch-check-fill' : 'bi-exclamation-triangle-fill') : 'bi-hourglass-split' ?> fs-4"></i>
                            </div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h2 class="h6 fw-bold mb-0 text-navy">
                                        Status Evaluasi:
                                        <?php if ($bestScoreDisp !== null): ?>
                                            <span class="<?= $isPassAsg ? 'text-success' : 'text-danger' ?>">
                                                <?= $isPassAsg ? 'Lulus Passing Grade' : 'Belum Memenuhi Passing Grade' ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-primary">Menunggu Penilaian Instruktur</span>
                                        <?php endif; ?>
                                    </h2>
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1 small">
                                        Min. <?= (float) $passingGrade ?>
                                    </span>
                                </div>
                                <p class="text-muted small mb-2">
                                    Nilai resmi yang dihitung adalah <strong>Nilai Tertinggi</strong>:
                                    <?php if ($bestScoreDisp !== null): ?>
                                        <strong class="<?= $isPassAsg ? 'text-success' : 'text-danger' ?>"><?= $bestScoreDisp ?></strong> / 100.
                                    <?php else: ?>
                                        <span class="fst-italic">Belum dinilai instruktur.</span>
                                    <?php endif; ?>
                                </p>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge bg-light text-dark border px-2 py-1 rounded-pill small">
                                        Percobaan: <strong><?= $attemptCount ?></strong>/<strong><?= $attemptLimit ?>x</strong>
                                    </span>
                                    <?php if ($remainingAttempts > 0): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1 rounded-pill small fw-semibold">
                                            <i class="bi bi-arrow-repeat me-1"></i> Sisa: <?= $remainingAttempts ?>x
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 rounded-pill small">
                                            Kesempatan Habis
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($bestScoreDisp !== null): ?>
                        <div class="col-lg-4 text-lg-end">
                            <div class="p-2 px-3 rounded-4 bg-light border d-inline-block text-center">
                                <span class="d-block text-muted small fw-semibold text-uppercase" style="font-size: 10.5px;">Nilai Tertinggi</span>
                                <span class="h4 fw-bold mb-0 <?= $isPassAsg ? 'text-success' : 'text-danger' ?>"><?= $bestScoreDisp ?></span>
                                <span class="text-muted small">/ 100</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border rounded-4 mb-3 bg-white overflow-hidden">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h3 class="h6 fw-bold mb-0 text-navy">
                        <i class="bi bi-clock-history me-1 text-primary"></i> Riwayat Pengumpulan &amp; Review Tugas
                    </h3>
                    <span class="badge bg-primary rounded-pill px-3 py-1 small">Nilai Tertinggi Diambil</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Percobaan</th>
                                <th>Waktu Pengumpulan</th>
                                <th class="text-center">Skor</th>
                                <th class="text-center">Status Nilai</th>
                                <th>Status Pemeriksaan</th>
                                <th class="text-end pe-3">Aksi Review</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allSubmissions as $subRow): ?>
                                <?php
                                $subId              = (int) $subRow['id'];
                                $subScore           = $subRow['score'] !== null ? (float) $subRow['score'] : null;
                                $isThisHighest      = ($bestSubmission !== null && (int) $bestSubmission['id'] === $subId);
                                $isThisActiveReview = ($activeReviewId === $subId);
                                $isPassSub          = ($subScore !== null && $subScore >= $passingGrade);
                                $st                 = (string) ($subRow['status'] ?? 'submitted');
                                $stLabel            = match ($st) {
                                    'graded'            => 'Telah Dinilai',
                                    'revision_required' => 'Perlu Revisi',
                                    'in_review'         => 'Sedang Diperiksa',
                                    default             => 'Menunggu Penilaian',
                                };
                                $stBadge = match ($st) {
                                    'graded'            => 'bg-success-subtle text-success border-success-subtle',
                                    'revision_required' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                    'in_review'         => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                    default             => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                                };
                                ?>
                                <tr class="<?= $isThisActiveReview ? 'table-primary-subtle' : '' ?>">
                                    <td class="ps-3">
                                        <strong class="text-navy">Percobaan #<?= (int) ($subRow['attempt_number'] ?? 1) ?></strong>
                                        <?php if ($isThisActiveReview): ?>
                                            <span class="badge bg-primary ms-1" style="font-size: 9px;">Ditinjau</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= ! empty($subRow['submitted_at']) ? esc(date('d M Y, H:i', strtotime($subRow['submitted_at']))) . ' WIB' : '-' ?></td>
                                    <td class="text-center">
                                        <?php if ($subScore !== null): ?>
                                            <strong class="<?= $isPassSub ? 'text-success' : 'text-danger' ?>"><?= $subScore ?></strong><span class="text-muted small">/100</span>
                                        <?php else: ?>
                                            <span class="text-muted small fst-italic">Belum Dinilai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($isThisHighest && $subScore !== null): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1 rounded-pill fw-bold">
                                                <i class="bi bi-trophy-fill me-1"></i> Nilai Tertinggi
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1 rounded-pill small">Arsip</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $stBadge ?> border px-2 py-1 rounded-pill small"><?= esc($stLabel) ?></span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="<?= site_url('workspace/peserta/kelas/' . esc($activeAssignment['class_id']) . '/tugas/kirim?assignment_id=' . esc($activeAssignment['id']) . '&submission_id=' . $subId) ?>#submissionReviewDetail" class="btn btn-sm <?= $isThisActiveReview ? 'btn-primary' : 'btn-outline-primary' ?> rounded-pill px-3 fw-semibold">
                                            <i class="bi bi-eye me-1"></i> <?= $isThisActiveReview ? 'Ditinjau' : 'Review' ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if (! empty($reviewSubmission)): ?>
                <?php
                $revStatus           = (string) ($reviewSubmission['status'] ?? 'submitted');
                $revStatusAlertClass = match ($revStatus) {
                    'graded'            => 'alert-success border-success-subtle bg-success-subtle text-success-emphasis',
                    'revision_required' => 'alert-warning border-warning-subtle bg-warning-subtle text-warning-emphasis',
                    'in_review'         => 'alert-info border-info-subtle bg-info-subtle text-info-emphasis',
                    default             => 'alert-primary border-primary-subtle bg-primary-subtle text-primary-emphasis',
                };
                $revStatusLabel = match ($revStatus) {
                    'graded'            => 'Telah Dinilai Pengajar',
                    'revision_required' => 'Perlu Perbaikan / Revisi',
                    'in_review'         => 'Sedang Dalam Peninjauan',
                    default             => 'Telah Dikumpulkan (Menunggu Penilaian)',
                };
                $revFile = $submittedFile ?? ($reviewSubmission['file'] ?? null);
                ?>
                <div id="submissionReviewDetail" class="alert <?= $revStatusAlertClass ?> rounded-4 p-3 mb-3 border">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom border-secondary border-opacity-10">
                        <div>
                            <span class="badge bg-dark rounded-pill px-2 py-1 mb-1 fw-semibold">Review Percobaan #<?= (int) ($reviewSubmission['attempt_number'] ?? 1) ?></span>
                            <h5 class="h6 alert-heading fw-bold mb-1">
                                <i class="bi bi-patch-check-fill me-1"></i> <?= esc($revStatusLabel) ?>
                            </h5>
                            <small class="text-muted d-block">Dikumpulkan pada: <strong><?= esc($reviewSubmission['submitted_at'] ?? '-') ?> WIB</strong></small>
                        </div>

                        <?php if ($reviewSubmission['score'] !== null): ?>
                            <div class="p-2 px-3 rounded-3 bg-white border text-center">
                                <span class="d-block text-muted" style="font-size: 10.5px;">Nilai</span>
                                <strong class="h5 fw-bold mb-0 <?= (float) $reviewSubmission['score'] >= $passingGrade ? 'text-success' : 'text-danger' ?>"><?= (float) $reviewSubmission['score'] ?></strong>
                                <span class="text-muted small">/100</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-2 p-2 px-3 bg-white rounded-3 border">
                        <strong class="text-dark small d-block mb-1">
                            <i class="bi bi-file-text-fill text-primary me-1"></i> Uraian Jawaban / Ringkasan:
                        </strong>
                        <p class="mb-0 text-dark lh-base small"><?= nl2br(esc($reviewSubmission['content'] ?? 'Tidak ada uraian tertulis.')) ?></p>
                    </div>

                    <?php if (! empty($reviewSubmission['feedback'])): ?>
                        <div class="mt-2 p-2 px-3 bg-white rounded-3 border">
                            <strong class="text-dark small d-block mb-1">
                                <i class="bi bi-chat-left-quote-fill text-primary me-1"></i> Catatan &amp; Feedback Pengajar:
                            </strong>
                            <p class="mb-0 text-muted lh-base small"><?= nl2br(esc($reviewSubmission['feedback'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (! empty($revFile)): ?>
                        <div class="mt-2 p-2 px-3 bg-white rounded-3 border d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-paperclip text-primary fs-5"></i>
                                <div>
                                    <strong class="small d-block text-dark"><?= esc($revFile['original_name'] ?? 'Berkas Tugas') ?></strong>
                                    <span class="text-muted" style="font-size: 11px;"><?= round(($revFile['size_bytes'] ?? 0) / 1024, 1) ?> KB &middot; <?= esc($revFile['mime_type'] ?? 'file') ?></span>
                                </div>
                            </div>
                            <a href="<?= base_url('file/' . $revFile['id']) ?>?download=1" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                <i class="bi bi-download me-1"></i> Unduh Berkas
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php
        $canSubmit = empty($latestSubmission) || ($latestSubmission['status'] ?? '') === 'revision_required' || $remainingAttempts > 0;
        ?>

        <?php if ($canSubmit): ?>
            <div class="pt-3 border-top mt-2">
                <h4 class="h6 fw-bold mb-3" style="color: #082f5c;">
                    <i class="bi bi-cloud-arrow-up-fill text-primary me-2"></i>
                    <?= ! empty($latestSubmission) ? 'Form Kirim Revisi Tugas' : 'Form Pengumpulan Tugas' ?>
                </h4>

                <form method="post" action="<?= site_url('workspace/peserta/kelas/' . esc($activeAssignment['class_id']) . '/tugas/kirim') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="assignment_id" value="<?= esc($activeAssignment['id']) ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Uraian Jawaban / Ringkasan Laporan Tugas <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control rounded-3 p-3" rows="5" placeholder="Ketik ringkasan laporan tugas, penjelasan jawaban praktis, atau link dokumen pendukung di sini..." required><?= esc($latestSubmission['content'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Unggah Berkas Pendukung (Opsional / Disarankan)</label>
                        <div class="ws-file-upload-box" onclick="document.getElementById('submissionFileInput').click();">
                            <i class="bi bi-cloud-arrow-up text-primary fs-2 mb-1 d-block"></i>
                            <strong class="d-block text-dark small mb-1" id="fileUploadPrompt">Pilih atau seret berkas tugas Anda ke sini</strong>
                            <p class="text-muted small mb-0" style="font-size: 11.5px;">Format: <strong>PDF, DOCX, XLSX, ZIP</strong> (Maks. 10MB)</p>
                            <input type="file" name="submission_file" id="submissionFileInput" class="d-none" onchange="handleFileSelected(this)">
                        </div>
                        <div id="fileSelectedBadge" class="mt-2 d-none">
                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2 rounded-pill small fw-normal">
                                <i class="bi bi-file-earmark-check-fill me-1 text-success"></i> <span id="fileSelectedName">Nama Berkas</span>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                        <?php if ($inClassroomMode): ?>
                            <a href="<?= route_to('workspace.participant.study', (string) $activeAssignment['class_id']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-4">
                                Ruang Belajar
                            </a>
                        <?php else: ?>
                            <a href="<?= site_url('workspace/peserta/kelas/' . esc($activeAssignment['class_id']) . '/tugas') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-4">
                                Batal
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                            <i class="bi bi-send-check me-1"></i> Kirim Tugas Sekarang
                        </button>
                    </div>
                </form>
            </div>

            <script>
            function handleFileSelected(input) {
                if (input.files && input.files[0]) {
                    var file = input.files[0];
                    document.getElementById('fileUploadPrompt').innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i> Berkas terpilih: <strong>' + file.name + '</strong> (' + Math.round(file.size / 1024) + ' KB)';
                    document.getElementById('fileSelectedName').textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
                    document.getElementById('fileSelectedBadge').classList.remove('d-none');
                }
            }
            </script>
        <?php else: ?>
            <div class="alert alert-secondary rounded-4 p-3 text-center mb-0 border">
                <i class="bi bi-lock-fill text-muted fs-4 d-block mb-1"></i>
                <h5 class="h6 fw-bold text-dark mb-1">Pengumpulan Telah Ditutup</h5>
                <p class="text-muted small mb-0">Tugas ini telah dinilai dan batas maksimal percobaan pengumpulan (<?= (int) ($activeAssignment['max_attempts'] ?? 1) ?>x) telah terpenuhi.</p>
            </div>
        <?php endif; ?>

    <?php if ($inClassroomMode): ?>
        </div><!-- /wsp-cls-stage__body -->
        <div class="wsp-cls-stage__dock">
            <div>
                <?php if ($prevStage !== null): ?>
                    <a href="<?= esc($prevStage['url']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1" title="<?= esc($prevStage['title']) ?>">
                        <iconify-icon icon="solar:alt-arrow-left-linear"></iconify-icon>
                        <span class="text-truncate" style="max-width: 150px;"><?= esc($prevStage['short_title'] ?? $prevStage['title']) ?></span>
                    </a>
                <?php else: ?>
                    <a href="<?= route_to('workspace.participant.class.detail', (string) $clsId) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1">
                        <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                        <span>Detail Kelas</span>
                    </a>
                <?php endif; ?>
            </div>
            <div class="text-muted small fw-semibold d-none d-md-block">
                Sisa Kesempatan: <strong class="text-dark"><?= $remainingAttempts ?>x</strong>
            </div>
            <div class="text-end">
                <?php if ($nextStage !== null): ?>
                    <?php if ($nextStage['is_unlocked'] || ! empty($allSubmissions)): ?>
                        <a href="<?= esc($nextStage['url']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1" title="<?= esc($nextStage['title']) ?>">
                            <span class="text-truncate" style="max-width: 150px;"><?= esc($nextStage['short_title'] ?? $nextStage['title']) ?></span>
                            <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon>
                        </a>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1 opacity-75" disabled title="Kumpulkan tugas ini untuk membuka tahapan berikutnya">
                            <span class="text-truncate" style="max-width: 150px;"><?= esc($nextStage['short_title'] ?? $nextStage['title']) ?></span>
                            <iconify-icon icon="solar:lock-keyhole-linear"></iconify-icon>
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= route_to('workspace.participant.study', (string) $clsId) ?>" class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-semibold">
                        Ruang Belajar &raquo;
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?= $this->include('main/workspace/components/classroom_end') ?>
    <?php else: ?>
            </div><!-- /wsp-panel -->
        </div><!-- /wsp-shell -->
    <?php endif; ?>

<?php else: ?>
    <?php
    $openAssignments   = [];
    $gradedAssignments = [];
    $lockedAssignments = [];

    foreach ($assignmentsList as $asgItem) {
        $subSt      = (string) ($asgItem['submission_status'] ?? 'not_submitted');
        $isUnlocked = ! isset($asgItem['is_unlocked']) || (bool) $asgItem['is_unlocked'];
        if ($subSt === 'graded') {
            $gradedAssignments[] = $asgItem;
        } elseif (! $isUnlocked) {
            $lockedAssignments[] = $asgItem;
        } else {
            $openAssignments[] = $asgItem;
        }
    }

    $renderAssignmentCard = static function (array $asg): string {
        $subStatus  = (string) ($asg['submission_status'] ?? 'not_submitted');
        $isUnlocked = ! isset($asg['is_unlocked']) || (bool) $asg['is_unlocked'];

        $cardMod = 'wsp-task-card';
        if ($subStatus === 'graded') {
            $cardMod .= ' wsp-task-card--done';
        } elseif (! $isUnlocked) {
            $cardMod .= ' wsp-task-card--locked';
        } elseif ($subStatus === 'revision_required') {
            $cardMod .= ' wsp-task-card--warn';
        }

        $badgeClass = match ($subStatus) {
            'graded'            => 'bg-success-subtle text-success-emphasis',
            'submitted'         => 'bg-primary-subtle text-primary-emphasis',
            'revision_required' => 'bg-warning-subtle text-warning-emphasis',
            'in_review'         => 'bg-info-subtle text-info-emphasis',
            default             => 'bg-secondary-subtle text-secondary-emphasis',
        };

        $asgGuide   = parse_assignment_guide($asg['instructions'] ?? '');
        $dueTs      = ! empty($asg['due_at']) ? strtotime((string) $asg['due_at']) : PHP_INT_MAX;
        $asgId      = (int) ($asg['id'] ?? 0);
        $searchBlob = strtolower(trim(($asg['title'] ?? '') . ' ' . ($asg['class_name'] ?? '')));

        ob_start();
        ?>
        <article class="<?= $cardMod ?> ws-paginated-item ws-tugas-card-item"
                 data-search="<?= esc($searchBlob) ?>"
                 data-due="<?= $dueTs ?>"
                 data-id="<?= $asgId ?>"
                 data-name="<?= esc($asg['title'] ?? '') ?>">
            <div class="min-w-0">
                <div class="wsp-task-card__head mb-2">
                    <div class="d-flex align-items-center gap-1 flex-wrap min-w-0">
                        <span class="wsp-task-card__badge <?= $badgeClass ?>">
                            <?= esc($asg['submission_status_label'] ?? 'Belum Mengumpulkan') ?>
                        </span>
                        <?php if (! $isUnlocked): ?>
                            <span class="wsp-task-card__badge bg-secondary-subtle text-secondary-emphasis">
                                <i class="fas fa-lock"></i> Terkunci
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($asg['score'] !== null): ?>
                        <span class="wsp-task-card__score">
                            <i class="bi bi-star-fill"></i> <?= (float) $asg['score'] ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (! empty($asg['class_name'])): ?>
                    <div class="wsp-task-card__class" title="<?= esc($asg['class_name']) ?>">
                        <?= esc($asg['class_name']) ?>
                    </div>
                <?php endif; ?>

                <h2 class="wsp-task-card__title"><?= esc($asg['title'] ?? 'Tugas') ?></h2>

                <?php if (! empty($asgGuide['clean_instructions'])): ?>
                    <p class="wsp-task-card__desc"><?= esc(mb_strimwidth($asgGuide['clean_instructions'], 0, 100, '...')) ?></p>
                <?php endif; ?>

                <?php if (! empty($asgGuide['guide_url'])): ?>
                    <div class="mt-2">
                        <span class="wsp-task-card__badge bg-danger-subtle text-danger">
                            <i class="fas fa-file-pdf"></i> Panduan PDF
                        </span>
                    </div>
                <?php endif; ?>

                <?php if (! $isUnlocked): ?>
                    <div class="wsp-task-card__lock mt-2">
                        <i class="fas fa-lock mt-1 flex-shrink-0"></i>
                        <span><?= esc($asg['lock_reason'] ?: 'Selesaikan materi modul terlebih dahulu.') ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="wsp-task-card__foot">
                <div class="wsp-task-card__meta">
                    <span><i class="bi bi-calendar-event me-1"></i> Batas</span>
                    <strong class="text-dark"><?= esc(! empty($asg['due_at']) ? date('d M Y', strtotime($asg['due_at'])) : 'Fleksibel') ?></strong>
                </div>

                <?php if (! $isUnlocked): ?>
                    <a href="<?= esc($asg['study_url'] ?? route_to('workspace.participant.study', (string) $asg['class_id'])) ?>" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="fas fa-arrow-right me-1"></i> Buka Materi
                    </a>
                <?php else: ?>
                    <a href="<?= esc($asg['submit_url'] ?? site_url('workspace/peserta/kelas/' . esc($asg['class_id']) . '/tugas/kirim?assignment_id=' . esc($asg['id']))) ?>" class="btn <?= $subStatus === 'graded' ? 'btn-outline-success' : ($subStatus === 'revision_required' ? 'btn-warning text-dark' : 'btn-primary') ?> btn-sm w-100">
                        <?php if ($subStatus === 'submitted'): ?>
                            <i class="bi bi-eye me-1"></i> Lihat Pengumpulan
                        <?php elseif ($subStatus === 'revision_required'): ?>
                            <i class="bi bi-arrow-repeat me-1"></i> Kirim Revisi
                        <?php elseif ($subStatus === 'graded'): ?>
                            <i class="bi bi-check2-circle me-1"></i> Lihat Hasil
                        <?php else: ?>
                            <i class="bi bi-pencil me-1"></i> Kerjakan Tugas
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            </div>
        </article>
        <?php
        return (string) ob_get_clean();
    };
    ?>

    <div class="wsp-shell">
        <!-- 1. Compact Hero -->
        <section class="wsp-hero">
            <div class="wsp-hero__inner">
                <div class="wsp-hero__main">
                    <h1 class="wsp-hero__title"><?= esc($pageTitle ?? 'Tugas Saya') ?></h1>
                    <p class="wsp-hero__desc">
                        <?= esc($sectionContent['description'] ?? 'Daftar penugasan mandiri dari kelas pembelajaran Anda yang terbuka mengikuti alur kurikulum.') ?>
                    </p>
                    <div class="wsp-hero__metrics">
                        <span class="wsp-hero__metric">Terbuka <strong><?= count($openAssignments) ?></strong></span>
                        <span class="wsp-hero__metric">Telah Dinilai <strong><?= count($gradedAssignments) ?></strong></span>
                        <span class="wsp-hero__metric">Terkunci <strong><?= count($lockedAssignments) ?></strong></span>
                    </div>
                </div>
                <div class="wsp-hero__aside">
                    <a href="<?= route_to('workspace.participant.classes') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                        <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                        <span>Kelas Saya</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- 2. Unified Toolbar -->
        <div class="wsp-unified-bar">
            <ul class="nav wsp-tabs" id="tugasTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-semua-tgs-btn" data-bs-toggle="tab" data-bs-target="#tab-semua-tgs" type="button" role="tab">
                        <iconify-icon icon="solar:widget-2-bold-duotone"></iconify-icon>
                        <span>Semua</span>
                        <span class="wsp-tab-count"><?= count($assignmentsList) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-buka-tgs-btn" data-bs-toggle="tab" data-bs-target="#tab-buka-tgs" type="button" role="tab">
                        <iconify-icon icon="solar:pen-new-square-bold-duotone"></iconify-icon>
                        <span>Terbuka</span>
                        <span class="wsp-tab-count"><?= count($openAssignments) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-nilai-tgs-btn" data-bs-toggle="tab" data-bs-target="#tab-nilai-tgs" type="button" role="tab">
                        <iconify-icon icon="solar:check-circle-bold-duotone"></iconify-icon>
                        <span>Telah Dinilai</span>
                        <span class="wsp-tab-count"><?= count($gradedAssignments) ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-kunci-tgs-btn" data-bs-toggle="tab" data-bs-target="#tab-kunci-tgs" type="button" role="tab">
                        <iconify-icon icon="solar:lock-keyhole-bold-duotone"></iconify-icon>
                        <span>Terkunci</span>
                        <span class="wsp-tab-count"><?= count($lockedAssignments) ?></span>
                    </button>
                </li>
            </ul>

            <div class="wsp-unified-bar__filters">
                <div class="wsp-search-wrap">
                    <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                    <input type="text" id="wsTugasSearchInput" class="form-control" placeholder="Cari tugas atau nama kelas...">
                </div>
                <select id="wsTugasSortSelect" class="form-select wsp-sort-select" aria-label="Urutkan tugas">
                    <option value="due-asc" selected>Batas Waktu Terdekat</option>
                    <option value="latest-desc">Tugas Terbaru</option>
                    <option value="name-asc">Judul (A-Z)</option>
                </select>
            </div>
        </div>

        <!-- 3. Tab Panes -->
        <div class="tab-content" id="tugasTabContent">
            <div class="tab-pane fade show active" id="tab-semua-tgs" role="tabpanel">
                <?php if ($assignmentsList === []): ?>
                    <div class="wsp-empty-state">
                        <div class="mb-2" style="font-size: 44px; color: #0c5aa6;">
                            <iconify-icon icon="solar:document-text-bold-duotone"></iconify-icon>
                        </div>
                        <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Tugas Pembelajaran</h2>
                        <p class="text-muted small mx-auto mb-3" style="max-width: 440px;">
                            Saat ini belum ada tugas mandiri atau tugas akhir pada kelas yang Anda ikuti.
                        </p>
                        <a href="<?= route_to('workspace.participant.classes') ?>" class="btn btn-primary rounded-pill px-4 fw-semibold">
                            Buka Kelas Saya
                        </a>
                    </div>
                <?php else: ?>
                    <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                        <?php foreach ($assignmentsList as $asg): ?>
                            <?= $renderAssignmentCard($asg) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="tab-buka-tgs" role="tabpanel">
                <?php if ($openAssignments === []): ?>
                    <div class="wsp-empty-state">
                        <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Tugas Terbuka</h2>
                        <p class="text-muted small mb-0">Seluruh tugas aktif Anda sudah dinilai atau masih mengikuti progres modul.</p>
                    </div>
                <?php else: ?>
                    <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                        <?php foreach ($openAssignments as $asg): ?>
                            <?= $renderAssignmentCard($asg) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="tab-nilai-tgs" role="tabpanel">
                <?php if ($gradedAssignments === []): ?>
                    <div class="wsp-empty-state">
                        <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Belum Ada Tugas Dinilai</h2>
                        <p class="text-muted small mb-0">Tugas yang telah selesai diperiksa oleh instruktur akan tampil di tab ini.</p>
                    </div>
                <?php else: ?>
                    <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                        <?php foreach ($gradedAssignments as $asg): ?>
                            <?= $renderAssignmentCard($asg) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="tab-kunci-tgs" role="tabpanel">
                <?php if ($lockedAssignments === []): ?>
                    <div class="wsp-empty-state">
                        <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Tugas Terkunci</h2>
                        <p class="text-muted small mb-0">Semua tugas pada kelas Anda sudah terbuka untuk dikerjakan.</p>
                    </div>
                <?php else: ?>
                    <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                        <?php foreach ($lockedAssignments as $asg): ?>
                            <?= $renderAssignmentCard($asg) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var searchInput = document.getElementById('wsTugasSearchInput');
        var sortSelect = document.getElementById('wsTugasSortSelect');
        var tabContent = document.getElementById('tugasTabContent');
        var currentSearch = '';
        var currentSort = 'due-asc';

        function applyTugasFilter() {
            var pane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
            if (!pane) return;
            var items = pane.querySelectorAll('.ws-tugas-card-item');
            var ctrl = pane.querySelector('.ws-pagination-controls');
            if (!items.length) return;

            if (currentSearch === '' && ctrl) {
                ctrl.style.display = '';
                var activeBtn = ctrl.querySelector('.ws-page-btn.active') || ctrl.querySelector('.ws-page-nav span .ws-page-btn');
                if (activeBtn) {
                    items.forEach(function (el) { el.classList.remove('d-none'); });
                    activeBtn.click();
                }
                var oldEmpty = pane.querySelector('.ws-filter-empty-alert');
                if (oldEmpty) oldEmpty.remove();
                return;
            }

            if (currentSearch !== '' && ctrl) ctrl.style.display = 'none';

            var visible = 0;
            items.forEach(function (el) {
                var hay = (el.getAttribute('data-search') || '').toLowerCase();
                if (currentSearch === '' || hay.indexOf(currentSearch) !== -1) {
                    el.classList.remove('d-none');
                    el.style.display = '';
                    visible++;
                } else {
                    el.classList.add('d-none');
                    el.style.display = 'none';
                }
            });

            var emptyAlert = pane.querySelector('.ws-filter-empty-alert');
            if (visible === 0) {
                if (!emptyAlert) {
                    emptyAlert = document.createElement('div');
                    emptyAlert.className = 'ws-filter-empty-alert wsp-empty-state mt-2';
                    emptyAlert.innerHTML = '<h3 class="h6 fw-bold mb-1" style="color:#082f5c;">Tidak Ada Tugas yang Cocok</h3><p class="text-muted small mb-0">Ubah kata kunci pencarian Anda.</p>';
                    pane.appendChild(emptyAlert);
                }
            } else if (emptyAlert) {
                emptyAlert.remove();
            }
        }

        function sortTugas() {
            var pane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
            if (!pane) return;
            var items = Array.prototype.slice.call(pane.querySelectorAll('.ws-tugas-card-item'));
            if (items.length < 2) return;
            var grid = items[0].parentElement;
            if (!grid) return;

            items.sort(function (a, b) {
                if (currentSort === 'latest-desc') {
                    return parseInt(b.getAttribute('data-id') || '0', 10) - parseInt(a.getAttribute('data-id') || '0', 10);
                }
                if (currentSort === 'name-asc') {
                    return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
                }
                return parseInt(a.getAttribute('data-due') || '0', 10) - parseInt(b.getAttribute('data-due') || '0', 10);
            });

            items.forEach(function (el) { grid.appendChild(el); });
            grid.dispatchEvent(new CustomEvent('ws:refresh-order'));
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                currentSearch = (this.value || '').trim().toLowerCase();
                applyTugasFilter();
            });
        }
        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                currentSort = this.value || 'due-asc';
                sortTugas();
                applyTugasFilter();
            });
        }
        document.querySelectorAll('#tugasTab button[data-bs-toggle="tab"]').forEach(function (btn) {
            btn.addEventListener('shown.bs.tab', function () {
                sortTugas();
                applyTugasFilter();
            });
        });
    });
    </script>
<?php endif; ?>

<?= $this->endSection() ?>
