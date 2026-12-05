<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>
<?php
$kpi         = $kpi ?? [];
$batches     = $batches ?? [];
$latestBatch = $latestBatch ?? null;
?>

<div class="wsp-shell">
    <!-- 1. Compact Executive Hero (No Eyebrow Badge) -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Skrining &amp; Audit Kepatuhan Data RUP</h1>
                <p class="wsp-hero__desc">
                    Sistem penapisan risiko 100% populasi paket RUP berbasis 12 kolom inti CSV SIRUP sesuai Perpres 46/2025 &amp; Perlem LKPP 3/2026.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">OPD Teraudit <strong><?= number_format((int) ($kpi['total_opd'] ?? 0)) ?></strong></span>
                    <span class="wsp-hero__metric">Total Paket <strong><?= number_format((int) ($kpi['total_paket'] ?? 0)) ?></strong></span>
                    <span class="wsp-hero__metric">E-Purchasing <strong><?= number_format((float) ($kpi['persen_epurchasing'] ?? 0), 1) ?>%</strong></span>
                    <span class="wsp-hero__metric">Sesi Audit <strong><?= count($batches) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="#cardUploadRup" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:cloud-upload-bold-duotone"></iconify-icon>
                    <span>Unggah CSV RUP</span>
                </a>
                <?php if ($latestBatch): ?>
                    <a href="<?= site_url('workspace/audit-rup/detail/' . esc($latestBatch['batch_uuid'])) ?>" class="wsp-hero__btn wsp-hero__btn--ghost">
                        <iconify-icon icon="solar:pie-chart-2-bold-duotone"></iconify-icon>
                        <span>Dashboard Terkini</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 2. Swipeable KPI Cards -->
    <div class="wsp-kpi-grid">
        <div class="wsp-kpi-card">
            <div class="wsp-kpi-card__icon wsp-kpi-card__icon--blue"><iconify-icon icon="solar:buildings-2-bold-duotone"></iconify-icon></div>
            <div class="wsp-kpi-card__body">
                <span class="wsp-kpi-card__label">Total OPD</span>
                <strong class="wsp-kpi-card__value"><?= number_format((int) ($kpi['total_opd'] ?? 0)) ?></strong>
                <span class="wsp-kpi-card__sub">Satuan Kerja Teraudit</span>
            </div>
        </div>
        <div class="wsp-kpi-card">
            <div class="wsp-kpi-card__icon wsp-kpi-card__icon--violet"><iconify-icon icon="solar:wallet-money-bold-duotone"></iconify-icon></div>
            <div class="wsp-kpi-card__body">
                <span class="wsp-kpi-card__label">Pagu RUP</span>
                <strong class="wsp-kpi-card__value" style="font-size: 1.05rem;">Rp <?= number_format((float) ($kpi['total_pagu'] ?? 0), 0, ',', '.') ?></strong>
                <span class="wsp-kpi-card__sub"><?= number_format((int) ($kpi['total_paket'] ?? 0)) ?> Paket</span>
            </div>
        </div>
        <div class="wsp-kpi-card">
            <div class="wsp-kpi-card__icon wsp-kpi-card__icon--green"><iconify-icon icon="solar:cart-check-bold-duotone"></iconify-icon></div>
            <div class="wsp-kpi-card__body">
                <span class="wsp-kpi-card__label">Alokasi UMK &amp; E-Purch</span>
                <strong class="wsp-kpi-card__value"><?= number_format((float) ($kpi['persen_umk_penyedia'] ?? 0), 1) ?>%</strong>
                <span class="wsp-kpi-card__sub">&le;15M: <?= number_format((float) ($kpi['persen_umk_eligible'] ?? 0), 1) ?>% (Target &ge;40%)</span>
            </div>
        </div>
        <div class="wsp-kpi-card">
            <div class="wsp-kpi-card__icon wsp-kpi-card__icon--amber"><iconify-icon icon="solar:danger-triangle-bold-duotone"></iconify-icon></div>
            <div class="wsp-kpi-card__body">
                <span class="wsp-kpi-card__label">Pagu Potensi Anomali</span>
                <strong class="wsp-kpi-card__value text-danger" style="font-size: 1.05rem;">Rp <?= number_format((float) ($kpi['pagu_kritis_tinggi'] ?? 0), 0, ',', '.') ?></strong>
                <span class="wsp-kpi-card__sub">Prioritas Reviu Kepatuhan</span>
            </div>
        </div>
    </div>

    <!-- 3. Upload CSV RUP Form Panel -->
    <section class="wsp-panel" id="cardUploadRup">
        <div class="wsp-panel__head flex-wrap gap-2">
            <div>
                <h2 class="wsp-panel__title"><i class="fas fa-file-csv text-primary me-2"></i>Unggah Data RUP (CSV SIRUP)</h2>
                <span class="small text-muted">Mendukung file 1 OPD maupun Multi-OPD (~8.000+ baris) dengan deteksi otomatis kode 22 digit SIPD</span>
            </div>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold" style="font-size: 11px;">
                Skema 12 Kolom Inti CSV (RUP-Only)
            </span>
        </div>

        <form action="<?= site_url('workspace/audit-rup/upload') ?>" method="post" enctype="multipart/form-data" id="formUploadRup">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <label class="form-label fw-semibold text-navy small mb-1">Berkas CSV Ekspor SIRUP <span class="text-danger">*</span></label>
                    <input type="file" name="csv_file" class="form-control rounded-3 py-2" accept=".csv,text/csv" required>
                    <small class="text-muted d-block mt-1" style="font-size: 11px;">Pemisah <code>,</code> atau <code>;</code> dideteksi otomatis (UTF-8).</small>
                </div>

                <div class="col-12 col-lg-6">
                    <label class="form-label fw-semibold text-navy small mb-1">Bandingkan dengan Batch Sebelumnya (Diff-Tracking)</label>
                    <select name="previous_batch_id" class="form-select rounded-3 py-2">
                        <option value="">-- Tanpa Perbandingan (Audit Pertama) --</option>
                        <?php foreach ($batches as $b): ?>
                            <option value="<?= esc($b['id']) ?>">
                                <?= esc($b['batch_uuid']) ?> &middot; <?= esc($b['filename']) ?> (RCI: <?= number_format((float) $b['avg_rci_score'], 1) ?> - <?= date('d/m/Y', strtotime($b['created_at'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted d-block mt-1" style="font-size: 11px;">Opsional: deteksi anomali FIXED vs PERSISTENT antar sesi audit.</small>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold text-navy small mb-1">Catatan Pemeriksaan / Siklus APBD</label>
                    <input type="text" name="notes" class="form-control rounded-3 py-2" placeholder="Contoh: Audit RUP Pra-DPA APBD Murni TA 2026 Seluruh OPD">
                </div>

                <div class="col-12 d-flex justify-content-end pt-2">
                    <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold"
                            data-confirm="Mulai eksekusi skrining kepatuhan dan risiko RUP terhadap seluruh paket dalam berkas CSV ini?"
                            data-title="Konfirmasi Mulai Audit RUP v4.0"
                            data-type="primary"
                            data-btn-text="Ya, Jalankan Audit">
                        <i class="fas fa-play-circle me-1"></i> Jalankan Engine Skrining v4.0
                    </button>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Audit Session History -->
    <section class="wsp-panel">
        <div class="wsp-panel__head">
            <div>
                <h2 class="wsp-panel__title"><i class="fas fa-history text-primary me-2"></i>Riwayat Sesi Audit RUP</h2>
                <span class="small text-muted">Daftar batch unggahan audit RUP yang tersimpan di sistem</span>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($batches) ?> Batch</span>
        </div>

        <?php if (empty($batches)): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <div class="mb-2" style="font-size: 42px; color: #64748b;">
                    <iconify-icon icon="solar:folder-open-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Sesi Audit RUP</h3>
                <p class="text-muted small mb-0">Unggah berkas CSV ekspor SIRUP di atas untuk memulai analisis kepatuhan otomatis.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Waktu</th>
                            <th>Batch UUID</th>
                            <th>Nama Berkas</th>
                            <th class="text-center">OPD</th>
                            <th class="text-center">Paket</th>
                            <th class="text-end">Total Pagu</th>
                            <th class="text-center">RCI</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($batches as $b):
                            $rci        = (float) ($b['avg_rci_score'] ?? 0);
                            $badgeClass = 'bg-success';
                            if ($rci < 50.0) {
                                $badgeClass = 'bg-danger';
                            } elseif ($rci < 70.0) {
                                $badgeClass = 'bg-warning text-dark';
                            } elseif ($rci < 85.0) {
                                $badgeClass = 'bg-info text-dark';
                            }
                        ?>
                            <tr>
                                <td data-label="Waktu">
                                    <strong class="text-navy small d-block"><?= date('d M Y', strtotime($b['created_at'])) ?></strong>
                                    <span class="text-muted" style="font-size: 11px;"><?= date('H:i:s', strtotime($b['created_at'])) ?> WIB</span>
                                </td>
                                <td data-label="Batch">
                                    <code class="fw-bold text-primary small"><?= esc($b['batch_uuid']) ?></code>
                                    <?php if (! empty($b['previous_batch_id'])): ?>
                                        <span class="badge bg-light text-muted border ms-1" style="font-size: 10px;" title="Memiliki perbandingan diff">
                                            <i class="fas fa-code-branch"></i> Diff
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Berkas">
                                    <span class="d-inline-block text-truncate small" style="max-width: 210px;" title="<?= esc($b['filename']) ?>">
                                        <?= esc($b['filename']) ?>
                                    </span>
                                </td>
                                <td data-label="OPD" class="text-center">
                                    <span class="badge bg-light text-navy border rounded-pill px-2 py-1"><?= number_format((int) $b['total_opd']) ?></span>
                                </td>
                                <td data-label="Paket" class="text-center">
                                    <span class="badge bg-light text-navy border rounded-pill px-2 py-1"><?= number_format((int) $b['total_packages']) ?></span>
                                </td>
                                <td data-label="Total Pagu" class="text-end fw-semibold small text-navy">
                                    Rp <?= number_format((float) $b['total_pagu'], 0, ',', '.') ?>
                                </td>
                                <td data-label="Rata-rata RCI" class="text-center">
                                    <span class="badge <?= $badgeClass ?> rounded-pill px-3 py-1 fw-bold">
                                        <?= number_format($rci, 1) ?>
                                    </span>
                                </td>
                                <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                    <div class="wsp-action-row justify-content-end">
                                        <a href="<?= site_url('workspace/audit-rup/detail/' . esc($b['batch_uuid'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" title="Buka Dashboard Analitik 6 Tab">
                                            <i class="fas fa-eye me-1"></i> Buka
                                        </a>
                                        <a href="<?= site_url('workspace/audit-rup/export-excel/' . esc($b['batch_uuid'])) ?>" class="btn btn-sm btn-outline-success rounded-pill px-2" title="Unduh Excel">
                                            <i class="fas fa-file-excel"></i>
                                        </a>
                                        <form action="<?= site_url('workspace/audit-rup/delete/' . esc($b['batch_uuid'])) ?>" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger rounded-pill px-2"
                                                    title="Hapus Riwayat"
                                                    data-confirm="Hapus riwayat sesi audit RUP <?= esc($b['batch_uuid']) ?> beserta seluruh data rekapitulasinya?"
                                                    data-title="Konfirmasi Hapus Batch"
                                                    data-type="danger"
                                                    data-btn-text="Ya, Hapus Permanen">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?= $this->endSection() ?>
