<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$sectionContent = $sectionContent ?? [];
$gradingList    = $gradingList ?? [];
$cards          = $sectionContent['cards'] ?? [];
$items          = $sectionContent['items'] ?? [];
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($pageTitle ?? 'Penilaian & Evaluasi') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($sectionContent['description'] ?? 'Pantau hasil pre-test, kuis, post-test, penilaian akhir, serta umpan balik pembelajaran.') ?>
                </p>
                <?php if (! empty($cards)): ?>
                    <div class="wsp-hero__metrics">
                        <?php foreach ($cards as $card): ?>
                            <span class="wsp-hero__metric"><?= esc($card['title']) ?> <strong><?= esc($card['value']) ?></strong></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.participant.classes') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    <span>Kelas Saya</span>
                </a>
            </div>
        </div>
    </section>

    <?php if (! empty($gradingList)): ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div>
                    <h2 class="wsp-panel__title">Rekap Nilai Peserta Kelas</h2>
                    <span class="small text-muted">Ringkasan kelulusan dan kelayakan sertifikat peserta</span>
                </div>
                <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($gradingList) ?> Data</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                    <thead class="table-light">
                        <tr>
                            <th>Peserta</th>
                            <th>Tanggal Terdaftar</th>
                            <th>Nilai Akhir</th>
                            <th>Status Kelulusan</th>
                            <th>Sertifikat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gradingList as $g): ?>
                            <tr>
                                <td data-label="Peserta">
                                    <strong class="d-block text-navy"><?= esc($g['user_name'] ?? 'Peserta') ?></strong>
                                    <small class="text-muted"><?= esc($g['user_email'] ?? '') ?></small>
                                </td>
                                <td data-label="Terdaftar" class="text-muted small"><?= esc($g['enrolled_at'] ?? '-') ?></td>
                                <td data-label="Nilai"><strong><?= $g['final_score'] !== null ? esc($g['final_score']) : '-' ?></strong></td>
                                <td data-label="Status">
                                    <span class="badge <?= ($g['status'] ?? '') === 'completed' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1">
                                        <?= esc(ucfirst((string) ($g['status'] ?? 'active'))) ?>
                                    </span>
                                </td>
                                <td data-label="Sertifikat">
                                    <?php if (! empty($g['certificate_eligible_at'])): ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">Memenuhi Syarat</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-secondary border rounded-pill px-2 py-1">Belum Eligible</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php elseif (! empty($items)): ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <h2 class="wsp-panel__title">Daftar Item &amp; Evaluasi</h2>
                <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($items) ?> Item</span>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($items as $item): ?>
                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                        <span class="small fw-semibold text-dark"><?= is_array($item) ? esc($item['title'] ?? '') : esc($item) ?></span>
                        <?php if (is_array($item) && ! empty($item['url'])): ?>
                            <a href="<?= esc($item['url']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">Buka</a>
                        <?php else: ?>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">Aktif</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <div class="wsp-empty-state">
            <div class="mb-2" style="font-size: 42px; color: #0c5aa6;">
                <iconify-icon icon="solar:clipboard-check-bold-duotone"></iconify-icon>
            </div>
            <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Belum Ada Data Penilaian</h2>
            <p class="text-muted small mb-0">Hasil kuis, tugas, dan nilai akhir kelas akan tampil di sini.</p>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
