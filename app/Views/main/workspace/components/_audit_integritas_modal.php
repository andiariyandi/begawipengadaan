<?php
/**
 * Shared Button Audit + Pop-up Modal Component for Workspace Admin Integrity Panels.
 *
 * Expected vars:
 * - modalId (string)
 * - title (string)
 * - anomTotal (int)
 * - buttonLabel (string, optional)
 * - buttonClass (string, optional)
 * - subtitle (string, optional)
 * - metrics (array of ['label' => string, 'value' => int|string, 'suffix' => string, 'tone' => 'warning'|'danger'|'info'|'success'])
 * - extraLink (array|null: ['url' => string, 'label' => string, 'icon' => string])
 * - reconcileAction (string)
 * - reconcileLabel (string)
 * - reconcileNote (string, optional)
 * - reconcileVariant (string, optional: 'primary'|'warning')
 */
$modalId          = (string) ($modalId ?? 'wsAuditIntegritasModal');
$title            = (string) ($title ?? 'Audit Integritas Data');
$anomTotal        = (int) ($anomTotal ?? 0);
$buttonLabel      = (string) ($buttonLabel ?? 'Audit Integritas');
$metrics          = is_array($metrics ?? null) ? $metrics : [];
$extraLink        = is_array($extraLink ?? null) ? $extraLink : null;
$reconcileAction  = (string) ($reconcileAction ?? '');
$reconcileLabel   = (string) ($reconcileLabel ?? 'Rekonsiliasi Sekarang');
$reconcileNote    = (string) ($reconcileNote ?? '');
$reconcileVariant = (string) ($reconcileVariant ?? 'primary');
$buttonClass      = (string) ($buttonClass ?? ($anomTotal > 0 ? 'btn btn-sm btn-warning text-dark rounded-3 fw-semibold' : 'btn btn-sm btn-outline-secondary rounded-3 fw-semibold'));
?>
<button type="button"
        class="<?= esc($buttonClass, 'attr') ?> d-inline-flex align-items-center gap-1"
        data-bs-toggle="modal"
        data-bs-target="#<?= esc($modalId, 'attr') ?>"
        title="<?= esc($title, 'attr') ?>">
    <i class="fas <?= $anomTotal > 0 ? 'fa-exclamation-triangle' : 'fa-shield-alt text-success' ?>"></i>
    <span><?= esc($buttonLabel) ?></span>
    <?php if ($anomTotal > 0): ?>
        <span class="badge bg-danger text-white rounded-pill ms-1"><?= number_format($anomTotal) ?></span>
    <?php else: ?>
        <span class="badge bg-success-subtle text-success rounded-pill ms-1">0</span>
    <?php endif; ?>
</button>

<div class="modal fade" id="<?= esc($modalId, 'attr') ?>" tabindex="-1" aria-labelledby="<?= esc($modalId . 'Title', 'attr') ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-bottom bg-light px-4 py-3">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle <?= $anomTotal > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success' ?>" style="width:36px;height:36px;">
                        <i class="fas <?= $anomTotal > 0 ? 'fa-exclamation-triangle' : 'fa-check-circle' ?>"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="modal-title fw-bold text-navy mb-0 fs-6" id="<?= esc($modalId . 'Title', 'attr') ?>"><?= esc($title) ?></h5>
                        <?php if (! empty($subtitle)): ?>
                            <div class="small text-muted text-truncate"><?= esc($subtitle) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4">
                <div class="alert <?= $anomTotal > 0 ? 'alert-warning border-warning-subtle' : 'alert-success border-success-subtle' ?> rounded-3 py-2 px-3 small mb-3">
                    <?php if ($anomTotal > 0): ?>
                        <i class="fas fa-tools me-1"></i>
                        Terdeteksi <strong><?= number_format($anomTotal) ?></strong> item anomali / ketidaksinkronan data yang dapat dirapikan secara aman tanpa migrasi DB.
                    <?php else: ?>
                        <i class="fas fa-check-circle me-1"></i>
                        Seluruh parameter audit integritas dalam kondisi sehat dan tersinkron (<strong>0 anomali</strong>).
                    <?php endif; ?>
                </div>

                <?php if ($metrics !== []): ?>
                    <div class="row g-2 mb-3">
                        <?php foreach ($metrics as $m):
                            $val    = (int) ($m['value'] ?? 0);
                            $suffix = trim((string) ($m['suffix'] ?? ''));
                            $tone   = (string) ($m['tone'] ?? 'warning');
                            $badgeCls = $val > 0
                                ? match ($tone) {
                                    'danger' => 'bg-danger-subtle text-danger border-danger-subtle',
                                    'info'   => 'bg-info-subtle text-info border-info-subtle',
                                    default  => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                }
                                : 'bg-success-subtle text-success border-success-subtle';
                        ?>
                            <div class="col-12 col-sm-6">
                                <div class="p-3 rounded-3 border d-flex align-items-center justify-content-between gap-2 bg-white h-100">
                                    <span class="small fw-semibold text-dark"><?= esc((string) ($m['label'] ?? 'Indikator')) ?></span>
                                    <span class="badge border rounded-pill px-2.5 py-1 <?= esc($badgeCls, 'attr') ?>">
                                        <?= number_format($val) ?><?= $suffix !== '' ? ' ' . esc($suffix) : '' ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($extraLink && ! empty($extraLink['url'])): ?>
                    <div class="mb-3">
                        <a href="<?= esc((string) $extraLink['url'], 'attr') ?>" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold">
                            <i class="<?= esc((string) ($extraLink['icon'] ?? 'fas fa-arrow-right'), 'attr') ?> me-1"></i>
                            <?= esc((string) ($extraLink['label'] ?? 'Tindak Lanjut')) ?> &rarr;
                        </a>
                    </div>
                <?php endif; ?>

                <?php if ($reconcileNote !== ''): ?>
                    <div class="p-3 rounded-3 bg-light border small text-muted mb-0">
                        <i class="fas fa-info-circle text-primary me-1"></i>
                        <?= esc($reconcileNote) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer border-top bg-light px-4 py-3 d-flex justify-content-between gap-2">
                <button type="button" class="btn btn-sm btn-light border rounded-3 px-3" data-bs-dismiss="modal">Tutup</button>
                <?php if ($reconcileAction !== ''): ?>
                    <form action="<?= esc($reconcileAction, 'attr') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm <?= $reconcileVariant === 'warning' ? 'btn-warning text-dark' : 'btn-primary' ?> rounded-3 px-3 fw-semibold">
                            <i class="fas fa-magic me-1"></i><?= esc($reconcileLabel) ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
