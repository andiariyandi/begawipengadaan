<?php
$tagline = $tagline ?? 'BegawiPengadaan';
$title = $title ?? '';
$description = $description ?? null;
$alignment = $alignment ?? 'left';
?>
<div class="section-title <?= $alignment === 'center' ? 'text-center' : 'text-left' ?>">
    <?php if (! empty($tagline)): ?>
        <div class="lp-eyebrow <?= $alignment === 'center' ? 'justify-content-center' : '' ?> mb-2">
            <span><?= esc($tagline) ?></span>
        </div>
    <?php endif; ?>
    <h2 class="section-title__title"><?= esc($title) ?></h2>
    <?php if ($description): ?><p class="mt-3 text-muted"><?= esc($description) ?></p><?php endif; ?>
</div>