<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$myRequests     = $myRequests ?? [];
$availableRoles = $availableRoles ?? [];
$currentRoles   = $currentRoles ?? [];
$currentRoleIds = array_map('intval', array_column($currentRoles, 'id'));
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Pengajuan Peran Tambahan</h1>
                <p class="wsp-hero__desc">
                    Ajukan peran fungsional sebagai Pengajar (Trainer) atau Operator PBJ disertai rekam jejak kompetensi Anda.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Peran Aktif <strong><?= count($currentRoles) ?></strong></span>
                    <span class="wsp-hero__metric">Riwayat Pengajuan <strong><?= count($myRequests) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.profile.index') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Profil</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Two-Column Form & History -->
    <div class="row g-3">
        <!-- Left Form -->
        <div class="col-lg-5">
            <section class="wsp-panel h-100">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-paper-plane text-primary me-2"></i>Formulir Pengajuan Peran</span>
                </div>

                <div class="mb-3">
                    <span class="d-block small fw-bold text-muted mb-2">Peran Aktif Saat Ini</span>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($currentRoles as $cr): ?>
                            <span class="badge bg-primary-subtle text-primary px-3 py-1 rounded-pill" style="font-size: 11.5px;">
                                <i class="fas fa-check-circle me-1"></i> <?= esc($cr['name']) ?>
                            </span>
                        <?php endforeach; ?>
                        <?php if ($currentRoles === []): ?>
                            <span class="badge bg-light text-secondary border px-3 py-1 rounded-pill" style="font-size: 11.5px;">Peserta</span>
                        <?php endif; ?>
                    </div>
                </div>

                <form action="<?= route_to('workspace.profile.role-requests.store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Peran yang Diajukan <span class="text-danger">*</span></label>
                        <select name="requested_role_id" class="form-select rounded-3" required>
                            <option value="">-- Pilih Peran --</option>
                            <?php foreach ($availableRoles as $ar): ?>
                                <?php $owned = in_array((int) $ar['id'], $currentRoleIds, true); ?>
                                <option value="<?= (int) $ar['id'] ?>" <?= $owned ? 'disabled' : '' ?>>
                                    <?= esc($ar['name']) ?><?= $owned ? ' (Sudah Aktif)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Alasan &amp; Kualifikasi Pendukung <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="4" class="form-control rounded-3" placeholder="Tuliskan nomor SK / Sertifikat Kompetensi PBJ / pengalaman mengajar atau penugasan UKPBJ..." required><?= esc((string) old('reason')) ?></textarea>
                        <small class="text-muted d-block mt-1" style="font-size: 11px;">Minimal 10 karakter. Tim Administrator akan meninjau permohonan Anda.</small>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-bold">
                        <i class="fas fa-paper-plane me-1"></i> Kirim Permohonan Peran
                    </button>
                </form>
            </section>
        </div>

        <!-- Right History -->
        <div class="col-lg-7">
            <section class="wsp-panel h-100">
                <div class="wsp-panel__head">
                    <div>
                        <h2 class="wsp-panel__title">Riwayat Permohonan Peran</h2>
                        <span class="small text-muted">Status verifikasi pengajuan peran fungsional Anda</span>
                    </div>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($myRequests) ?> Pengajuan</span>
                </div>

                <?php if ($myRequests === []): ?>
                    <div class="wsp-empty-state border-0 shadow-none py-4">
                        <div class="mb-2" style="font-size: 38px; color: #64748b;">
                            <iconify-icon icon="solar:inbox-archive-bold-duotone"></iconify-icon>
                        </div>
                        <p class="small text-muted mb-0">Belum ada riwayat permohonan penambahan peran.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0 ws-mob-card-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Peran Diminta</th>
                                    <th>Alasan &amp; Catatan</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myRequests as $req): ?>
                                    <?php
                                    $st = $req['status'] ?? 'submitted';
                                    $badgeClass = match ($st) {
                                        'approved'          => 'bg-success-subtle text-success',
                                        'rejected'          => 'bg-danger-subtle text-danger',
                                        'revision_required' => 'bg-warning-subtle text-warning-emphasis',
                                        default             => 'bg-info-subtle text-info-emphasis',
                                    };
                                    $label = match ($st) {
                                        'approved'          => 'Disetujui',
                                        'rejected'          => 'Ditolak',
                                        'revision_required' => 'Perlu Revisi',
                                        'in_review'         => 'Ditinjau',
                                        default             => 'Diajukan',
                                    };
                                    ?>
                                    <tr>
                                        <td data-label="Peran" class="fw-bold text-navy"><?= esc($req['role_name'] ?? '-') ?></td>
                                        <td data-label="Alasan">
                                            <div><?= esc($req['reason'] ?? '-') ?></div>
                                            <?php if (! empty($req['review_notes'])): ?>
                                                <div class="mt-1 p-2 rounded bg-light border text-muted" style="font-size: 11px;">
                                                    <strong>Catatan Verifikator:</strong> <?= esc($req['review_notes']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Status">
                                            <span class="badge <?= $badgeClass ?> rounded-pill px-2 py-1"><?= esc($label) ?></span>
                                        </td>
                                        <td data-label="Tanggal" class="text-muted text-nowrap">
                                            <?= ! empty($req['created_at']) ? date('d M Y', strtotime($req['created_at'])) : '-' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
