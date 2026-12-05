<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/certificates/_nav', ['activeCertTab' => 'detail', 'certificate' => $certificate]) ?>

<?php
$cId = (int) $certificate['id'];
$st  = (string) ($certificate['status'] ?? 'issued');
?>

<div class="wsh-panel p-4 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge <?= $st === 'issued' ? 'bg-success text-white' : 'bg-danger text-white' ?>">
                    <?= $st === 'issued' ? 'AKTIF / VALID' : 'DICABUT (REVOKED)' ?>
                </span>
                <span class="badge bg-info-subtle text-info"><?= ($certificate['source_type'] ?? '') === 'event_registration' ? 'Event PBJ' : 'Arena Belajar' ?></span>
            </div>
            <h1 class="h5 fw-bold font-monospace text-navy mb-0"><?= esc($certificate['certificate_number']) ?></h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= route_to('workspace.admin.certificates.preview', $cId) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger rounded-3">
                <i class="fas fa-file-pdf me-1"></i>Buka PDF
            </a>
            <a href="<?= route_to('workspace.admin.certificates.download', $cId) ?>" class="btn btn-sm btn-primary rounded-3">
                <i class="fas fa-download me-1"></i>Unduh PDF
            </a>
            <a href="<?= route_to('workspace.admin.certificates') ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Arsip Sertifikat
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <h2 class="h6 fw-bold text-navy mb-3">Informasi Pemegang &amp; Kegiatan</h2>
            <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                <li class="d-flex justify-content-between border-bottom pb-2"><span>Nama Pemegang</span><strong class="text-navy"><?= esc($certificate['user_name'] ?? '-') ?></strong></li>
                <li class="d-flex justify-content-between border-bottom pb-2"><span>Email</span><strong><?= esc($certificate['user_email'] ?? '-') ?></strong></li>
                <li class="d-flex justify-content-between border-bottom pb-2">
                    <span>Kegiatan / Judul</span>
                    <strong class="text-end"><?= esc($certificate['source_label'] ?? ($certificate['event_title'] ?? ($certificate['course_title'] ?? ($certificate['class_name'] ?? '-')))) ?></strong>
                </li>
                <?php if (! empty($certificate['class_name'])): ?>
                    <li class="d-flex justify-content-between border-bottom pb-2"><span>Kelas / Program</span><strong class="text-end"><?= esc($certificate['class_name']) ?><?= ! empty($certificate['program_title']) ? ' (' . esc($certificate['program_title']) . ')' : '' ?></strong></li>
                <?php endif; ?>
                <?php if (isset($certificate['final_score']) && $certificate['final_score'] !== null): ?>
                    <li class="d-flex justify-content-between border-bottom pb-2"><span>Nilai Akhir</span><strong><?= esc((string) $certificate['final_score']) ?></strong></li>
                <?php endif; ?>
                <li class="d-flex justify-content-between border-bottom pb-2"><span>Template Terpakai</span><strong><?= esc($certificate['template_name'] ?? 'Default Template') ?></strong></li>
                <li class="d-flex justify-content-between border-bottom pb-2"><span>Tanggal Terbit</span><strong><?= ! empty($certificate['issued_at']) ? date('d M Y H:i', strtotime((string) $certificate['issued_at'])) : '-' ?></strong></li>
                <?php if (! empty($certificate['issued_by_name'])): ?>
                    <li class="d-flex justify-content-between border-bottom pb-2"><span>Diterbitkan Oleh</span><strong><?= esc($certificate['issued_by_name']) ?></strong></li>
                <?php endif; ?>
                <li class="d-flex justify-content-between"><span>Hash Verifikasi</span><code class="small"><?= esc(substr((string) ($certificate['verification_token_hash'] ?? ''), 0, 20)) ?>...</code></li>
            </ul>
        </div>
        <div class="col-lg-6">
            <h2 class="h6 fw-bold text-navy mb-3">Kontrol Validitas &amp; Regenerasi</h2>

            <?php if ($st === 'issued'): ?>
                <form action="<?= route_to('workspace.admin.certificates.revoke', $cId) ?>" method="post" class="p-3 rounded-3 bg-light border mb-3">
                    <?= csrf_field() ?>
                    <label class="form-label small fw-semibold text-danger">Cabut (Revoke) Keabsahan Sertifikat</label>
                    <textarea name="revocation_reason" rows="2" class="form-control form-control-sm mb-2" required minlength="5"
                              placeholder="Tuliskan alasan resmi pencabutan sertifikat (min. 5 karakter)..."></textarea>
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 fw-semibold"
                            data-confirm="Cabut keabsahan sertifikat <?= esc($certificate['certificate_number'], 'attr') ?>? Pemindaian QR publik akan menunjukkan status TIDAK VALID / DICABUT."
                            data-title="Cabut Sertifikat" data-type="danger" data-btn-text="Ya, Cabut Sertifikat">
                        <i class="fas fa-ban me-1"></i>Cabut Sertifikat
                    </button>
                </form>
            <?php else: ?>
                <div class="p-3 rounded-3 bg-danger-subtle text-danger small border border-danger-subtle mb-3">
                    <strong>Alasan Pencabutan:</strong> <?= esc($certificate['revocation_reason'] ?? '-') ?>
                </div>
            <?php endif; ?>

            <div class="p-3 rounded-3 bg-warning-subtle border border-warning-subtle">
                <div class="small fw-bold text-navy mb-1"><i class="fas fa-redo text-warning me-1"></i>Hapus &amp; Kembalikan ke Antrean Batch</div>
                <p class="small text-muted mb-2">Jika desain template baru diperbarui dan sertifikat ini perlu dicetak ulang dari awal, hapus sertifikat lama lalu terbitkan kembali via menu <strong>Penerbitan Batch</strong>.</p>
                <form action="<?= route_to('workspace.admin.certificates.delete-requeue', $cId) ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-warning rounded-3 fw-semibold"
                            data-confirm="Hapus berkas sertifikat #<?= esc($certificate['certificate_number'], 'attr') ?> dan kembalikan peserta ke daftar siap terbit Batch?"
                            data-title="Hapus &amp; Re-Queue Batch" data-type="warning" data-btn-text="Ya, Kembalikan ke Batch">
                        <i class="fas fa-trash-restore me-1"></i>Hapus &amp; Siapkan Terbit Ulang
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
