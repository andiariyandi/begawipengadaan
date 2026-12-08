<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'verifications', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:id-card-bold-duotone" style="color:#d97706;"></iconify-icon><span>Antrean Verifikasi Akun &amp; Profil (<?= count($items) ?>)</span></h2>
            <span class="wsh-panel__sub">Klik nama pengguna untuk melihat identitas lengkap (NIP, OPD, wilayah) sebelum menyetujui atau meminta revisi.</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>ID</th><th>Nama &amp; Identitas</th><th>Tipe / OPD</th><th>Tipe Verifikasi</th><th>Status</th><th>Tanggal</th><th class="text-end" width="180">Aksi</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it):
                    $st = (string) ($it['status'] ?? 'pending');
                    $badge = match ($st) {
                        'approved'          => 'bg-success-subtle text-success',
                        'rejected'          => 'bg-danger-subtle text-danger',
                        'revision_required' => 'bg-info-subtle text-info',
                        default             => 'bg-warning-subtle text-warning-emphasis',
                    };
                    $canDecide = in_array($st, ['pending', 'in_review', 'revision_required'], true);
                ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) $it['id'] ?></td>
                        <td>
                            <span role="button" tabindex="0" class="fw-bold text-navy ws-user-trigger d-inline-block" data-ws-user-id="<?= (int) $it['user_id'] ?>"><?= esc($it['user_name'] ?? '-') ?></span>
                            <div class="small text-muted"><?= esc($it['email'] ?? '-') ?> <?php if (! empty($it['nip'])): ?>&middot; <code><?= esc($it['nip']) ?></code><?php endif; ?></div>
                        </td>
                        <td class="small">
                            <span class="badge bg-light text-dark border"><?= strtoupper(esc((string) ($it['profile_type'] ?? 'public'))) ?></span>
                            <div class="text-muted text-truncate" style="max-width:200px;"><?= esc($it['opd_name'] ?? '') ?></div>
                        </td>
                        <td><span class="badge bg-primary-subtle text-primary"><?= esc($it['verification_type'] ?? 'umum') ?></span></td>
                        <td><span class="badge <?= $badge ?>"><?= esc(ucwords(str_replace('_', ' ', $st))) ?></span></td>
                        <td class="small"><?= esc(date('d M Y H:i', strtotime((string) $it['created_at']))) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= route_to('workspace.admin.access.users.detail', $it['user_id']) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Tinjau Detail"><i class="fas fa-eye"></i></a>
                            <?php if ($canDecide): ?>
                                <form action="<?= route_to('workspace.admin.access.verifications.approve', $it['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-success rounded-2" data-confirm="Setujui verifikasi identitas dan aktifkan akun pengguna ini?" data-title="Setujui Verifikasi" data-type="success" data-btn-text="Setujui"><i class="fas fa-check"></i></button>
                                </form>
                                <form action="<?= route_to('workspace.admin.access.verifications.revision', $it['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-info text-white rounded-2" data-confirm="Minta revisi data profil ke pengguna ini?" data-title="Minta Revisi Profil" data-type="info" data-btn-text="Kirim Revisi" data-require-input="true" data-input-label="Catatan Perbaikan (Wajib)" data-input-name="reason"><i class="fas fa-undo"></i></button>
                                </form>
                                <form action="<?= route_to('workspace.admin.access.verifications.reject', $it['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Tolak permohonan verifikasi profil ini?" data-title="Tolak Verifikasi" data-type="danger" data-btn-text="Tolak" data-require-input="true" data-input-label="Alasan Penolakan (Wajib)" data-input-name="reason"><i class="fas fa-times"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
