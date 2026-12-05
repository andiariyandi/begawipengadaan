<?php
/**
 * Workspace Trainer - Manajemen Seluruh Peserta Binaan
 */
$classes         = $classes ?? [];
$selectedClassId = $selectedClassId ?? null;
$participants    = $participants ?? [];

$totalP     = count($participants);
$activeP    = count(array_filter($participants, static fn($p) => ($p['enrollment_status'] ?? '') === 'active'));
$completedP = count(array_filter($participants, static fn($p) => ! empty($p['passed_at'])));
$pendingP   = count(array_filter($participants, static fn($p) => ($p['enrollment_status'] ?? '') === 'pending'));
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Direktori Peserta Binaan</h1>
                <p class="wsp-hero__desc">
                    Pantau keaktifan, progres penyelesaian modul, nilai akhir, dan rincian evaluasi setiap peserta di seluruh kelas Anda.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Total Peserta <strong><?= $totalP ?></strong></span>
                    <span class="wsp-hero__metric">Aktif <strong><?= $activeP ?></strong></span>
                    <span class="wsp-hero__metric">Lulus <strong><?= $completedP ?></strong></span>
                    <span class="wsp-hero__metric">Menunggu <strong><?= $pendingP ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.classes') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    <span>Daftar Kelas</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Unified Class Scope Selector -->
    <?php if (! empty($classes)): ?>
        <div class="wsp-unified-bar">
            <form method="GET" class="wsp-unified-bar__filters w-100 justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                    <label class="small fw-bold text-navy mb-0 text-nowrap">Filter Kelas:</label>
                    <select name="class_id" class="form-select wsp-sort-select" style="min-width: 240px; max-width: 380px;" onchange="this.form.submit()">
                        <option value="">Semua Kelas Binaan (<?= count($classes) ?>)</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((int) $selectedClassId === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= esc($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
                    <?= $totalP ?> Peserta
                </span>
            </form>
        </div>
    <?php endif; ?>

    <!-- 3. Participants Table -->
    <section class="wsp-panel">
        <div class="wsp-panel__head">
            <div>
                <h2 class="wsp-panel__title">Daftar Peserta Terdaftar</h2>
                <span class="small text-muted">Klik Detail untuk membuka portofolio nilai dan catatan evaluasi instruktur</span>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= $totalP ?> Baris</span>
        </div>

        <?php if (empty($participants)): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <div class="mb-2" style="font-size: 42px; color: #64748b;">
                    <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Peserta</h3>
                <p class="text-muted small mb-0">Belum ada peserta terdaftar pada filter kelas yang dipilih.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table" id="trainerParticipantsTable">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Peserta</th>
                            <th>Kelas</th>
                            <th>Status</th>
                            <th style="width: 190px;">Progres Belajar</th>
                            <th class="text-center">Nilai Akhir</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($participants as $p): ?>
                            <?php
                            $st = (string) ($p['enrollment_status'] ?? 'pending');
                            $stClass = match ($st) {
                                'active'    => 'bg-success-subtle text-success border-success-subtle',
                                'pending'   => 'bg-warning-subtle text-warning border-warning-subtle',
                                'completed' => 'bg-primary-subtle text-primary border-primary-subtle',
                                'withdrawn' => 'bg-danger-subtle text-danger border-danger-subtle',
                                default     => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                            };
                            $stText = match ($st) {
                                'active'    => 'Aktif Belajar',
                                'pending'   => 'Menunggu',
                                'completed' => 'Selesai',
                                'withdrawn' => 'Keluar',
                                'cancelled' => 'Ditolak',
                                default     => ucfirst($st),
                            };
                            $pct        = (float) ($p['progress_percent'] ?? 0);
                            $searchKey  = strtolower(trim(($p['name'] ?? '') . ' ' . ($p['email'] ?? '') . ' ' . ($p['class_name'] ?? '')));
                            ?>
                            <tr class="ws-trainer-participant-row" data-search="<?= esc($searchKey) ?>">
                                <td data-label="Peserta">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-circle bg-primary-subtle text-primary fw-bold flex-shrink-0" style="width: 36px; height: 36px; font-size: 13px;">
                                            <?= strtoupper(substr($p['name'] ?? 'U', 0, 1)) ?>
                                        </span>
                                        <div>
                                            <button type="button" class="ws-user-trigger d-block text-start" data-ws-user-id="<?= (int) ($p['user_id'] ?? 0) ?>" title="Lihat Detail Profil">
                                                <?= esc($p['name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                            </button>
                                            <span class="text-muted d-block" style="font-size: 11.5px;"><?= esc($p['email']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Kelas">
                                    <span class="small fw-semibold text-navy d-block"><?= esc($p['class_name']) ?></span>
                                    <span class="text-muted" style="font-size: 11px;">
                                        Gabung: <?= ! empty($p['enrolled_at']) ? date('d M Y', strtotime($p['enrolled_at'])) : '-' ?>
                                    </span>
                                </td>
                                <td data-label="Status">
                                    <span class="badge border rounded-pill px-2 py-1 <?= $stClass ?>" style="font-size: 11px;"><?= esc($stText) ?></span>
                                </td>
                                <td data-label="Progres">
                                    <div class="d-flex justify-content-between small mb-1" style="font-size: 11.5px;">
                                        <span class="text-muted"><?= (int) ($p['done_lessons'] ?? 0) ?>/<?= (int) ($p['total_lessons'] ?? 0) ?> materi</span>
                                        <strong class="text-navy"><?= number_format($pct, 1) ?>%</strong>
                                    </div>
                                    <div class="progress rounded-pill" style="height: 6px;">
                                        <div class="progress-bar bg-primary rounded-pill" style="width: <?= min(100, max(0, $pct)) ?>%"></div>
                                    </div>
                                </td>
                                <td data-label="Nilai Akhir" class="text-center">
                                    <?php if (! empty($p['passed_at']) || ! empty($p['final_score'])): ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 fw-bold">
                                            <?= esc($p['final_score'] ?? 'Lulus') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                    <a href="<?= route_to('workspace.trainer.participant.detail', (string) $p['class_id'], (string) $p['enrollment_id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                        <i class="fas fa-eye me-1"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
