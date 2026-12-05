<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$isAdmin   = ! empty($isAdmin);
$operators = $operators ?? [];
$classes   = $classes ?? [];
$trainers  = $trainers ?? [];

$withTrainers = count(array_filter($classes, static fn($c) => ! empty(array_filter($c['trainers'] ?? [], static fn($t) => ($t['status'] ?? '') === 'active'))));
$withOps      = count(array_filter($classes, static fn($c) => ! empty(array_filter($c['operators'] ?? [], static fn($o) => ($o['status'] ?? '') === 'active'))));
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= $isAdmin ? 'Penugasan Kelas, Operator &amp; Trainer' : 'Kelas Kelolaan &amp; Penugasan Trainer' ?></h1>
                <p class="wsp-hero__desc">
                    <?= $isAdmin
                        ? 'Tugaskan Operator Asisten dan Multi-Trainer ke kelas pembelajaran secara fleksibel sesuai peran RBAC.'
                        : 'Daftar kelas yang Anda kelola beserta tim Multi-Trainer yang ditugaskan.' ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric"><?= $isAdmin ? 'Total Kelas' : 'Ditugaskan' ?> <strong><?= count($classes) ?></strong></span>
                    <span class="wsp-hero__metric">Ber-Trainer <strong><?= $withTrainers ?></strong></span>
                    <span class="wsp-hero__metric">Ber-Operator <strong><?= $withOps ?></strong></span>
                    <span class="wsp-hero__metric">Trainer Aktif <strong><?= count($trainers) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <button type="button" class="wsp-hero__btn wsp-hero__btn--accent border-0" data-bs-toggle="modal" data-bs-target="#assignTrainerModal">
                    <iconify-icon icon="solar:user-plus-bold-duotone"></iconify-icon>
                    <span><?= $isAdmin ? 'Tugaskan Operator / Trainer' : 'Tugaskan Trainer' ?></span>
                </button>
            </div>
        </div>
    </section>

    <!-- 2. Unified Tabs -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs" id="opAssignTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-assign-classes" type="button" role="tab">
                    <iconify-icon icon="solar:layers-bold-duotone"></iconify-icon>
                    <span>Penugasan Kelas</span>
                    <span class="wsp-tab-count"><?= count($classes) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-assign-trainers" type="button" role="tab">
                    <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
                    <span>Direktori Trainer</span>
                    <span class="wsp-tab-count"><?= count($trainers) ?></span>
                </button>
            </li>
        </ul>
    </div>

    <!-- 3. Tab Panes -->
    <div class="tab-content">
        <!-- Pane 1: Classes & Assignments -->
        <div class="tab-pane fade show active" id="tab-assign-classes" role="tabpanel">
            <section class="wsp-panel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table" data-export-title="Daftar Penugasan Kelas Operator dan Trainer">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Kelas &amp; Course</th>
                                <th>Kode &amp; Periode</th>
                                <th>Peserta</th>
                                <th>Operator Asisten</th>
                                <th>Tim Multi-Trainer</th>
                                <th class="text-end" data-no-sort="true">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($classes === []): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted small">
                                        <?= $isAdmin ? 'Belum ada kelas pembelajaran.' : 'Belum ada kelas yang ditugaskan kepada Anda.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($classes as $c): ?>
                                    <?php
                                    $activeOperators = array_values(array_filter($c['operators'] ?? [], static fn($o) => ($o['status'] ?? '') === 'active'));
                                    $activeTrainers  = array_values(array_filter($c['trainers'] ?? [], static fn($t) => ($t['status'] ?? '') === 'active'));
                                    ?>
                                    <tr>
                                        <td data-label="Kelas">
                                            <strong class="text-navy small d-block"><?= esc($c['name']) ?></strong>
                                            <span class="text-muted d-block" style="font-size: 11px;"><?= esc($c['course_title'] ?? 'Course PBJ') ?></span>
                                        </td>
                                        <td data-label="Periode">
                                            <span class="badge bg-light text-dark border font-monospace mb-1"><?= esc($c['code'] ?? '-') ?></span>
                                            <div class="text-muted" style="font-size: 11px;">
                                                <?= ! empty($c['start_at']) ? date('d/m/y', strtotime($c['start_at'])) : '-' ?> &ndash; <?= ! empty($c['end_at']) ? date('d/m/y', strtotime($c['end_at'])) : '-' ?>
                                            </div>
                                        </td>
                                        <td data-label="Peserta">
                                            <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1"><?= (int) ($c['student_count'] ?? 0) ?> Peserta</span>
                                        </td>
                                        <td data-label="Operator">
                                            <?php if ($activeOperators === []): ?>
                                                <span class="text-muted small">Belum ada</span>
                                            <?php else: ?>
                                                <div class="d-flex flex-column gap-1">
                                                    <?php foreach ($activeOperators as $op): ?>
                                                        <div class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 bg-warning-subtle rounded-2" style="font-size: 11.5px;">
                                                            <button type="button" class="ws-user-trigger text-truncate" data-ws-user-id="<?= (int) ($op['user_id'] ?? 0) ?>" title="Lihat Detail Profil">
                                                                <?= esc($op['name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                                            </button>
                                                            <?php if ($isAdmin): ?>
                                                                <form method="POST" action="<?= route_to('workspace.operator.class-trainers.revoke') ?>" class="d-inline">
                                                                    <?= csrf_field() ?>
                                                                    <input type="hidden" name="class_id" value="<?= esc($c['id']) ?>">
                                                                    <input type="hidden" name="user_id" value="<?= esc($op['user_id']) ?>">
                                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Cabut Operator"
                                                                            data-confirm="Cabut penugasan Operator <?= esc($op['name']) ?> dari kelas <?= esc($c['name']) ?>?"
                                                                            data-title="Cabut Penugasan Operator"
                                                                            data-type="danger"
                                                                            data-btn-text="Ya, Cabut">
                                                                        <i class="fas fa-times-circle"></i>
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Trainer">
                                            <?php if ($activeTrainers === []): ?>
                                                <span class="text-warning-emphasis small">Belum ada trainer</span>
                                            <?php else: ?>
                                                <div class="d-flex flex-column gap-1">
                                                    <?php foreach ($activeTrainers as $tr): ?>
                                                        <?php
                                                        $roleBadge = match ($tr['role'] ?? 'primary') {
                                                            'co_trainer' => ['label' => 'Co', 'cls' => 'bg-info-subtle text-info-emphasis'],
                                                            'guest'      => ['label' => 'Tamu', 'cls' => 'bg-secondary-subtle text-secondary'],
                                                            default      => ['label' => 'Utama', 'cls' => 'bg-primary-subtle text-primary'],
                                                        };
                                                        ?>
                                                        <div class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 bg-light border rounded-2" style="font-size: 11.5px;">
                                                            <div class="text-truncate">
                                                                <button type="button" class="ws-user-trigger" data-ws-user-id="<?= (int) ($tr['user_id'] ?? 0) ?>" title="Lihat Detail Profil">
                                                                    <?= esc($tr['name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                                                </button>
                                                                <span class="badge <?= $roleBadge['cls'] ?> py-0 px-1 ms-1" style="font-size: 9.5px;"><?= $roleBadge['label'] ?></span>
                                                            </div>
                                                            <form method="POST" action="<?= route_to('workspace.operator.class-trainers.revoke') ?>" class="d-inline">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="class_id" value="<?= esc($c['id']) ?>">
                                                                <input type="hidden" name="user_id" value="<?= esc($tr['user_id']) ?>">
                                                                <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Cabut Penugasan"
                                                                        data-confirm="Cabut penugasan pengajar <?= esc($tr['name']) ?> dari kelas <?= esc($c['name']) ?>?"
                                                                        data-title="Cabut Penugasan Pengajar"
                                                                        data-type="danger"
                                                                        data-btn-text="Ya, Cabut">
                                                                    <i class="fas fa-times-circle"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end ws-mob-cell-actions">
                                            <a href="<?= route_to('workspace.trainer.class.detail', (string) $c['id']) ?>" class="btn btn-sm btn-success rounded-pill px-3">
                                                <i class="fas fa-laptop-house me-1"></i> Kelola
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#assignTrainerModal" onclick="setModalClass(<?= esc($c['id']) ?>)">
                                                <i class="fas fa-user-plus me-1"></i> Assign
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Pane 2: Trainers Directory -->
        <div class="tab-pane fade" id="tab-assign-trainers" role="tabpanel">
            <section class="wsp-panel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table" data-export-title="Direktori Trainer Begawi">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Nama Pengajar</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Kelas Diampu</th>
                                <th class="text-end" data-no-sort="true">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($trainers === []): ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted small">Belum ada user dengan role Trainer.</td></tr>
                            <?php else: ?>
                                <?php foreach ($trainers as $t): ?>
                                    <tr>
                                        <td data-label="Pengajar">
                                            <button type="button" class="ws-user-trigger" data-ws-user-id="<?= (int) ($t['id'] ?? 0) ?>" title="Lihat Detail Profil">
                                                <?= esc($t['name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                            </button>
                                        </td>
                                        <td data-label="Email" class="small text-muted"><?= esc($t['email']) ?></td>
                                        <td data-label="Status">
                                            <span class="badge <?= ($t['account_status'] === 'active') ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?> rounded-pill px-2 py-1">
                                                <?= esc(ucfirst($t['account_status'] ?? 'active')) ?>
                                            </span>
                                        </td>
                                        <td data-label="Diampu">
                                            <strong class="text-primary"><?= (int) ($t['active_classes_count'] ?? 0) ?></strong> Kelas
                                        </td>
                                        <td class="text-end ws-mob-cell-actions">
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#assignTrainerModal" onclick="setModalTrainer(<?= esc($t['id']) ?>)">
                                                <i class="fas fa-link me-1"></i> Hubungkan ke Kelas
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Modal Assign Operator & Multi-Trainer -->
<div class="modal fade" id="assignTrainerModal" tabindex="-1" aria-labelledby="assignTrainerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form method="POST" action="<?= route_to('workspace.operator.class-trainers.assign') ?>">
                <?= csrf_field() ?>
                <div class="modal-header ws-modal-head--navy py-3">
                    <h5 class="modal-title h6 fw-bold mb-0" id="assignTrainerModalLabel">
                        <i class="fas fa-sitemap text-warning me-2"></i><?= $isAdmin ? 'Penugasan Kelas: Operator & Multi-Trainer' : 'Penugasan Multi-Trainer ke Kelas' ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-navy small mb-1">Pilih Kelas Pembelajaran <span class="text-danger">*</span></label>
                        <select name="class_id" id="modalClassSelect" class="form-select rounded-3 py-2" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= esc($cl['id']) ?>"><?= esc($cl['name']) ?> (<?= esc($cl['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($isAdmin): ?>
                        <div class="mb-3 p-3 rounded-3 border bg-warning-subtle bg-opacity-25">
                            <label class="form-label fw-bold text-navy small mb-2">
                                <i class="fas fa-user-shield text-warning-emphasis me-1"></i> Operator Pengelola / Asisten Trainer (Opsional)
                            </label>
                            <div class="row g-2" style="max-height: 150px; overflow-y: auto;">
                                <?php foreach ($operators as $op): ?>
                                    <div class="col-md-6">
                                        <label class="d-flex align-items-center gap-2 p-2 rounded-2 bg-white border small cursor-pointer">
                                            <input type="checkbox" name="operator_ids[]" value="<?= esc($op['id']) ?>" class="form-check-input mt-0">
                                            <span class="text-truncate">
                                                <strong class="text-navy"><?= esc($op['name']) ?></strong>
                                                <small class="text-muted d-block"><?= esc($op['email']) ?> (<?= (int) ($op['active_classes_count'] ?? 0) ?> kelas)</small>
                                            </span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3 p-3 rounded-3 border bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <label class="form-label fw-bold text-navy small mb-0">
                                <i class="fas fa-chalkboard-teacher text-primary me-1"></i> Pilih Pengajar / Multi-Trainer
                            </label>
                            <select name="trainer_role" class="form-select form-select-sm rounded-pill px-3" style="width: auto;">
                                <option value="primary">Trainer Utama</option>
                                <option value="co_trainer">Co-Trainer</option>
                                <option value="guest">Pengajar Tamu</option>
                            </select>
                        </div>

                        <div class="row g-2" style="max-height: 200px; overflow-y: auto;">
                            <?php foreach ($trainers as $tr): ?>
                                <div class="col-md-6">
                                    <label class="d-flex align-items-center gap-2 p-2 rounded-2 bg-white border small cursor-pointer">
                                        <input type="checkbox" name="trainer_ids[]" value="<?= esc($tr['id']) ?>" class="form-check-input mt-0 modal-trainer-checkbox">
                                        <span class="text-truncate">
                                            <strong class="text-navy"><?= esc($tr['name']) ?></strong>
                                            <small class="text-muted d-block"><?= esc($tr['email']) ?> &bull; <?= (int) ($tr['active_classes_count'] ?? 0) ?> Kelas</small>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-check p-3 bg-light rounded-3 border">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="replace_existing" value="1" id="replaceExistingCheck">
                        <label class="form-check-label text-navy small fw-semibold" for="replaceExistingCheck">
                            Ganti Tim Trainer Sebelumnya pada Kelas Ini
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-top py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-save me-1"></i> Simpan Penugasan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setModalClass(classId) {
    var select = document.getElementById('modalClassSelect');
    if (select) select.value = classId;
}
function setModalTrainer(trainerId) {
    document.querySelectorAll('.modal-trainer-checkbox').forEach(function (cb) {
        cb.checked = (String(cb.value) === String(trainerId));
    });
}
</script>
<?= $this->endSection() ?>
