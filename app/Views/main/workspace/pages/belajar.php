<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
// Enforce full-width classroom layout (hides sidebar & workspace breadcrumb)
$hideSidebar = true;
$this->setVar('hideSidebar', true);

$state      = $state ?? [];
$ctx        = $state['class'] ?? $classContext ?? [];
$modules    = $state['modules'] ?? [];
$cta        = $state['cta'] ?? [];
$stateCode  = $state['stateCode'] ?? 'in_learning';
$postTest   = $state['post_test'] ?? [];
$activeType = $activeType ?? 'lesson';
$activeItem = $activeItem ?? null;
$finalScore = $state['enrollment']['final_score'] ?? null;
$fileAsset  = $fileAsset ?? null;
$classId    = (int) ($ctx['id'] ?? 0);

// YouTube / Vimeo embed parser
$embedUrl = null;
if (! empty($activeItem['external_url'])) {
    $rawUrl = trim((string) $activeItem['external_url']);
    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|live|shorts)\/|.*[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $rawUrl, $matches)) {
        $embedUrl = 'https://www.youtube.com/embed/' . $matches[1] . '?rel=0&modestbranding=1';
    } elseif (preg_match('/vimeo\.com\/(?:video\/)?([0-9]+)/', $rawUrl, $matches)) {
        $embedUrl = 'https://player.vimeo.com/video/' . $matches[1];
    }
}
?>

<?= $this->include('main/workspace/components/classroom_start', [
    'state'               => $state,
    'classContext'        => $ctx,
    'activeItem'          => $activeItem,
    'classroomActiveType' => (string) $activeType,
    'classroomActiveId'   => (int) ($activeItem['id'] ?? 0),
]) ?>

<?php
$clsNav      = $GLOBALS['__ws_cls_nav'] ?? [];
$prevStage   = $clsNav['prevStage'] ?? null;
$nextStage   = $clsNav['nextStage'] ?? null;
$stageIndex  = (int) ($clsNav['stageIndex'] ?? -1);
$totalStages = (int) ($clsNav['totalStages'] ?? 0);
$modulUrl    = (string) ($clsNav['modulUrl'] ?? route_to('workspace.participant.study', (string) $classId));
?>

<?php if ($activeType === 'lesson' && ! empty($activeItem)): ?>
    <?php $progStatus = (string) ($activeItem['progress']['status'] ?? ($activeItem['status'] ?? 'in_progress')); ?>

    <!-- Stage Top Bar -->
    <div class="wsp-cls-stage__head">
        <div class="min-w-0">
            <span class="wsp-cls-stage__crumb"><?= esc($activeItem['module_title'] ?? 'Materi Pembelajaran') ?></span>
            <h2 class="wsp-cls-stage__title"><?= esc($activeItem['title'] ?? 'Materi') ?></h2>
        </div>
        <div class="wsp-cls-stage__status <?= $progStatus === 'completed' ? 'text-success' : 'text-primary' ?>">
            <iconify-icon icon="<?= $progStatus === 'completed' ? 'solar:check-circle-bold-duotone' : 'solar:play-circle-bold-duotone' ?>" class="fs-5"></iconify-icon>
            <span><?= $progStatus === 'completed' ? 'Selesai Dipelajari' : 'Sedang Dipelajari' ?></span>
        </div>
    </div>

    <!-- Scrollable Stage Viewport -->
    <div class="wsp-cls-stage__body">
        <?php if (($activeItem['content_type'] ?? '') === 'video'): ?>
            <?php if ($embedUrl !== null): ?>
                <div class="wsp-cls-video-box">
                    <div class="ratio ratio-16x9 rounded-3 overflow-hidden shadow-sm border">
                        <iframe src="<?= esc($embedUrl) ?>" title="<?= esc($activeItem['title']) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                </div>
            <?php elseif (! empty($activeItem['external_url'])): ?>
                <div class="p-4 border rounded-3 bg-light text-center mx-auto mb-3" style="max-width: 560px;">
                    <iconify-icon icon="solar:play-circle-bold-duotone" class="text-primary" style="font-size: 46px;"></iconify-icon>
                    <h3 class="h6 mt-2 mb-1" style="color: #082f5c;"><?= esc($activeItem['title']) ?></h3>
                    <p class="text-muted small mb-3">Materi video tersedia melalui tautan platform media pembelajaran.</p>
                    <a href="<?= esc($activeItem['external_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary rounded-pill px-4">
                        Buka Video Pembelajaran
                    </a>
                </div>
            <?php endif; ?>

            <?php if (! empty($activeItem['content'])): ?>
                <div class="p-3 bg-light rounded-3 border text-dark small lh-base mx-auto" style="max-width: 820px;">
                    <strong class="d-block mb-1" style="color: #082f5c;">Ringkasan &amp; Catatan Materi</strong>
                    <?= nl2br(esc($activeItem['content'])) ?>
                </div>
            <?php endif; ?>

        <?php elseif (($activeItem['content_type'] ?? '') === 'document'): ?>
            <?php if ($fileAsset !== null): ?>
                <div class="wsp-cls-pdf-box">
                    <div class="wsp-cls-pdf-box__bar">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <iconify-icon icon="solar:file-text-bold-duotone" class="text-danger fs-4 flex-shrink-0"></iconify-icon>
                            <div class="min-w-0">
                                <strong class="small text-dark d-block text-truncate"><?= esc($fileAsset['original_name'] ?? 'Dokumen Materi PDF') ?></strong>
                                <span class="text-muted" style="font-size: 11px;"><?= round(($fileAsset['size_bytes'] ?? 0) / 1024, 1) ?> KB &middot; PDF</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <a href="<?= base_url('file/' . $fileAsset['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                Buka Penuh
                            </a>
                            <?php if (! in_array($activeItem['visibility'] ?? 'internal', ['restricted', 'preview_only'], true)): ?>
                                <a href="<?= base_url('file/' . $fileAsset['id']) ?>?download=1" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                                    Unduh PDF
                                </a>
                            <?php else: ?>
                                <span class="text-muted small fw-semibold px-2">Viewer Only</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="wsp-cls-pdf-box__frame">
                        <iframe src="<?= base_url('file/' . $fileAsset['id']) ?>#toolbar=1&navpanes=0" class="w-100 h-100 border-0" title="<?= esc($activeItem['title']) ?>"></iframe>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-4 border rounded-3 bg-light text-center mx-auto mb-3" style="max-width: 560px;">
                    <iconify-icon icon="solar:file-text-bold-duotone" class="text-danger" style="font-size: 44px;"></iconify-icon>
                    <h3 class="h6 mt-2 mb-1" style="color: #082f5c;"><?= esc($activeItem['title']) ?></h3>
                    <p class="text-muted small mb-3">Dokumen pembelajaran terintegrasi.</p>
                    <?php if (! empty($activeItem['external_url'])): ?>
                        <a href="<?= esc($activeItem['external_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary rounded-pill px-4">
                            Buka / Unduh Dokumen
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (! empty($activeItem['content'])): ?>
                <div class="p-3 bg-light rounded-3 border text-dark small lh-base mt-3">
                    <strong class="d-block mb-1" style="color: #082f5c;">Panduan Membaca</strong>
                    <?= nl2br(esc($activeItem['content'])) ?>
                </div>
            <?php endif; ?>

        <?php elseif (($activeItem['content_type'] ?? '') === 'link'): ?>
            <div class="p-4 border rounded-3 bg-light text-center mx-auto mb-3" style="max-width: 560px;">
                <iconify-icon icon="solar:link-circle-bold-duotone" class="text-primary" style="font-size: 44px;"></iconify-icon>
                <h3 class="h6 mt-2 mb-1" style="color: #082f5c;"><?= esc($activeItem['title']) ?></h3>
                <p class="text-muted small mb-3">Tautan referensi dan modul pembelajaran eksternal.</p>
                <?php if (! empty($activeItem['external_url'])): ?>
                    <a href="<?= esc($activeItem['external_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary rounded-pill px-4">
                        Buka Tautan Eksternal
                    </a>
                <?php endif; ?>
            </div>

            <?php if (! empty($activeItem['content'])): ?>
                <div class="p-3 bg-light rounded-3 border text-dark small lh-base mx-auto" style="max-width: 680px;">
                    <strong class="d-block mb-1" style="color: #082f5c;">Catatan Materi</strong>
                    <?= nl2br(esc($activeItem['content'])) ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <?php if (! empty($activeItem['content'])): ?>
                <article class="lesson-article wsp-cls-article">
                    <?= nl2br(esc($activeItem['content'])) ?>
                </article>
            <?php else: ?>
                <p class="text-muted p-4 bg-light rounded-3 text-center mb-0">Isi materi teks belum diunggah oleh instruktur.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Anchored Bottom Action & Step Navigation Dock -->
    <div class="wsp-cls-stage__dock">
        <div>
            <?php if ($prevStage !== null): ?>
                <a href="<?= esc($prevStage['url']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1" title="<?= esc($prevStage['title']) ?>">
                    <iconify-icon icon="solar:alt-arrow-left-linear"></iconify-icon>
                    <span class="text-truncate" style="max-width: 150px;"><?= esc($prevStage['short_title'] ?? $prevStage['title']) ?></span>
                </a>
            <?php else: ?>
                <a href="<?= route_to('workspace.participant.class.detail', (string) $classId) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Detail Kelas</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="text-center">
            <?php if ($progStatus !== 'completed'): ?>
                <form method="post" action="<?= route_to('workspace.participant.lesson.complete', (string) $activeItem['id']) ?>" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm d-inline-flex align-items-center justify-content-center gap-2">
                        <iconify-icon icon="solar:check-circle-bold-duotone"></iconify-icon>
                        <span>Tandai Selesai &amp; Lanjut &raquo;</span>
                    </button>
                </form>
            <?php else: ?>
                <span class="text-success small fw-bold d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:check-read-bold-duotone" class="fs-5"></iconify-icon>
                    <span>Materi Selesai (<?= ($stageIndex + 1) ?>/<?= $totalStages ?>)</span>
                </span>
            <?php endif; ?>
        </div>

        <div class="text-end">
            <?php if ($nextStage !== null): ?>
                <?php if ($nextStage['is_unlocked'] || $progStatus === 'completed'): ?>
                    <a href="<?= esc($nextStage['url']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1" title="<?= esc($nextStage['title']) ?>">
                        <span class="text-truncate" style="max-width: 150px;"><?= esc($nextStage['short_title'] ?? $nextStage['title']) ?></span>
                        <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon>
                    </a>
                <?php else: ?>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 d-inline-flex align-items-center gap-1 opacity-75" disabled title="Selesaikan materi ini untuk membuka tahapan berikutnya">
                        <span class="text-truncate" style="max-width: 150px;"><?= esc($nextStage['short_title'] ?? $nextStage['title']) ?></span>
                        <iconify-icon icon="solar:lock-keyhole-linear"></iconify-icon>
                    </button>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= route_to('workspace.participant.classes') ?>" class="btn btn-success btn-sm rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1">
                    <span>Kelas Saya</span>
                    <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon>
                </a>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>
    <!-- KELULUSAN / OVERVIEW STAGE -->
    <div class="wsp-cls-stage__head">
        <div>
            <span class="wsp-cls-stage__crumb">Ringkasan Hasil</span>
            <h2 class="wsp-cls-stage__title">Kelulusan &amp; Sertifikat</h2>
        </div>
        <a href="<?= route_to('workspace.participant.transcript', (string) $classId) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            Rapor PBJ
        </a>
    </div>

    <div class="wsp-cls-stage__body d-flex align-items-center justify-content-center">
        <div class="text-center py-3 w-100" style="max-width: 580px;">
            <?php if (in_array($stateCode, ['certificate_issued', 'completed_passed'], true)): ?>
                <div class="mb-2" style="font-size: 56px; color: #059669;">
                    <iconify-icon icon="solar:patch-check-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h4 fw-bold mb-2" style="color: #082f5c;">Selamat! Anda Telah Lulus Pembelajaran</h3>
                <p class="text-muted small mb-4">
                    Seluruh materi, kuis, dan ujian akhir telah diselesaikan dengan nilai akhir <strong class="text-success fs-6"><?= (float) ($finalScore ?? 0) ?></strong>.
                </p>
                <?php if ($stateCode === 'certificate_issued'): ?>
                    <a href="<?= route_to('workspace.participant.certificate.download', (string) $state['certificate']['id']) ?>" class="btn btn-success rounded-pill px-4 py-2 fw-bold shadow-sm">
                        Unduh Sertifikat Resmi (PDF)
                    </a>
                <?php else: ?>
                    <span class="text-success fw-bold small">Status: Lulus Pembelajaran</span>
                <?php endif; ?>

            <?php elseif ($stateCode === 'waiting_certificate'): ?>
                <div class="mb-2" style="font-size: 56px; color: #d97706;">
                    <iconify-icon icon="solar:hourglass-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h4 fw-bold mb-2" style="color: #082f5c;">Menunggu Persetujuan Sertifikat</h3>
                <p class="text-muted small mb-0">
                    Anda telah menuntaskan seluruh proses pembelajaran dengan nilai <strong class="text-dark"><?= (float) ($finalScore ?? 0) ?></strong>.<br>
                    Sertifikat Anda sedang dalam antrean verifikasi dan penerbitan oleh Administrator.
                </p>

            <?php elseif ($stateCode === 'completed_failed'): ?>
                <div class="mb-2" style="font-size: 52px; color: #dc3545;">
                    <iconify-icon icon="solar:danger-triangle-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h5 fw-bold mb-2 text-danger">Belum Memenuhi Syarat Kelulusan</h3>
                <p class="text-muted small mb-3">
                    Nilai terbaik Anda <strong class="text-danger"><?= (float) ($finalScore ?? 0) ?></strong> belum mencapai Passing Grade <strong><?= (float) ($ctx['passing_grade'] ?? 70.0) ?></strong>.
                </p>

                <div class="p-3 rounded-3 border bg-light text-start small mb-3">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <iconify-icon icon="solar:check-circle-bold-duotone" class="text-success"></iconify-icon>
                        <span>Materi &amp; Modul: <strong>100% Selesai</strong></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:close-circle-bold-duotone" class="text-danger"></iconify-icon>
                        <span>Passing Grade <?= (float) ($ctx['passing_grade'] ?? 70.0) ?>: Nilai Anda <strong><?= (float) ($finalScore ?? 0) ?></strong></span>
                    </div>
                </div>

                <?php $pRem = (int) ($postTest['remaining_attempts'] ?? 0); ?>
                <?php if ($postTest['exists'] && $pRem > 0): ?>
                    <p class="text-muted small mb-3">Tersedia <strong><?= $pRem ?>x kesempatan</strong> mengulang Post-Test (nilai tertinggi diambil).</p>
                    <a href="<?= route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']) ?>" class="btn btn-warning text-dark rounded-pill px-4 fw-bold shadow-sm">
                        Coba Ulang Post-Test &raquo;
                    </a>
                <?php else: ?>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <?php if ($postTest['exists']): ?>
                            <a href="<?= route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']) ?>" class="btn btn-outline-danger rounded-pill px-4">
                                Pembahasan Post-Test
                            </a>
                        <?php endif; ?>
                        <a href="<?= route_to('workspace.consultation') ?>" class="btn btn-outline-primary rounded-pill px-4">
                            Buka Konsultasi
                        </a>
                    </div>
                <?php endif; ?>

            <?php elseif ($stateCode === 'post_test_reattempt'): ?>
                <div class="mb-2" style="font-size: 52px; color: #b45309;">
                    <iconify-icon icon="solar:refresh-circle-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h5 fw-bold mb-2" style="color: #082f5c;">Peluang Perbaikan Nilai Post-Test</h3>
                <p class="text-muted small mb-3">
                    Nilai Anda saat ini <strong><?= (float) ($finalScore ?? 0) ?></strong> (PG <?= (float) ($ctx['passing_grade'] ?? 70.0) ?>). Tersisa <strong><?= (int) ($postTest['remaining_attempts'] ?? 0) ?>x percobaan</strong>.
                </p>
                <a href="<?= route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']) ?>" class="btn btn-warning text-dark rounded-pill px-4 fw-bold shadow-sm">
                    Coba Ulang Post-Test &raquo;
                </a>

            <?php else: ?>
                <div class="mb-2" style="font-size: 54px; color: #0c5aa6;">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h5 fw-bold mb-2" style="color: #082f5c;">Lanjutkan Alur Belajar Anda</h3>
                <p class="text-muted small mb-3">
                    Gunakan daftar kurikulum di samping kiri atau jalur tahapan di atas untuk melanjutkan belajar.
                </p>
                <?php if (! empty($cta['url']) && empty($cta['disabled'])): ?>
                    <a href="<?= esc($cta['url']) ?>" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                        <?= esc($cta['label']) ?> &raquo;
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="wsp-cls-stage__dock">
        <a href="<?= esc($modulUrl) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2">
            &laquo; Kembali ke Materi
        </a>
        <a href="<?= route_to('workspace.participant.classes') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-4 py-2 fw-semibold">
            Kelas Saya
        </a>
    </div>
<?php endif; ?>

<?= $this->include('main/workspace/components/classroom_end') ?>
<?= $this->endSection() ?>
