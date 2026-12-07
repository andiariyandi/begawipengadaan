<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$sectionContent = $sectionContent ?? [];
$cards          = $sectionContent['cards'] ?? [];
$items          = $sectionContent['items'] ?? [];
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($sectionContent['title'] ?? 'Kelas Saya') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($sectionContent['description'] ?? 'Ringkasan seluruh kelas pelatihan dan pembelajaran yang Anda ikuti.') ?>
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
                    <span>Kelola Kelas</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Classes Grid -->
    <section class="wsp-panel">
        <div class="wsp-panel__head">
            <h2 class="wsp-panel__title">
                <?= $items && is_array($items[0] ?? null) ? 'Kelas Terdaftar' : 'Materi &amp; Kelas Tersedia' ?>
            </h2>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($items) ?> Item</span>
        </div>

        <?php if (empty($items)): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <p class="small text-muted mb-0">Belum ada kelas aktif.</p>
            </div>
        <?php elseif (is_array($items[0] ?? null)): ?>
            <div class="wsp-task-grid ws-paginated-container" data-page-size="12">
                <?php foreach ($items as $item): ?>
                    <?php
                    $status = (string) ($item['enrollment_status'] ?? 'pending');
                    $statusClass = match ($status) {
                        'active', 'completed'  => 'bg-success-subtle text-success-emphasis',
                        'cancelled', 'withdrawn' => 'bg-secondary-subtle text-secondary-emphasis',
                        default                => 'bg-warning-subtle text-warning-emphasis',
                    };
                    $cardMod = in_array($status, ['active', 'completed'], true) ? 'wsp-task-card wsp-task-card--done' : 'wsp-task-card wsp-task-card--warn';
                    ?>
                    <article class="<?= $cardMod ?> ws-paginated-item">
                        <div class="min-w-0">
                            <div class="wsp-task-card__head mb-2">
                                <span class="wsp-task-card__badge <?= $statusClass ?>"><?= esc(ucfirst($status)) ?></span>
                                <span class="text-muted font-monospace" style="font-size: 10.5px;"><?= esc($item['class_code'] ?? '-') ?></span>
                            </div>
                            <?php if (! empty($item['program_title'])): ?>
                                <div class="wsp-task-card__class"><?= esc($item['program_title']) ?></div>
                            <?php endif; ?>
                            <h3 class="wsp-task-card__title"><?= esc($item['class_name'] ?? '-') ?></h3>
                            <p class="wsp-task-card__desc"><?= esc($item['course_title'] ?? '-') ?></p>
                        </div>

                        <div class="wsp-task-card__foot">
                            <div class="wsp-task-card__meta">
                                <span>Jadwal</span>
                                <strong class="text-dark"><?= esc($item['start_at'] ?? '-') ?> &ndash; <?= esc($item['end_at'] ?? '-') ?></strong>
                            </div>
                            <a class="btn btn-outline-primary btn-sm w-100" href="<?= route_to('workspace.participant.class.detail', $item['class_id']) ?>">
                                Lihat Kelas
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($items as $item): ?>
                    <div class="list-group-item px-0 small text-muted"><?= esc((string) $item) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
