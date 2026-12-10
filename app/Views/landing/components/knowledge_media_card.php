<?php
/**
 * Shared Multimedia & Galeri PBJ Card untuk Bunga Rampai Landing & Katalog.
 * Mendukung rasio ukuran `3:4` dan `9:16` secara utuh tanpa terpotong serta
 * mini-slider interaktif otomatis bila memiliki lebih dari 1 gambar.
 *
 * @var array<string, mixed> $m
 */
$mType       = (string) ($m['type'] ?? 'image');
$mRatio      = \App\Services\ContentMediaService::normalizeKnowledgeMediaRatio($m['aspect_ratio'] ?? '3:4');
$ratioCls    = $mRatio === '9:16' ? 'kr-media-stage--9x16' : 'kr-media-stage--3x4';
$isVideo     = ! empty($m['is_video']);
$slides      = is_array($m['slides'] ?? null) ? $m['slides'] : [];
$slidesCount = (int) ($m['slides_count'] ?? count($slides));
$typeLabel   = match ($mType) {
    'youtube', 'video_file' => 'Video PBJ',
    'gallery'               => 'Galeri Foto',
    default                 => 'Infografik',
};
$dotCls   = $isVideo ? 'is-amber' : 'is-green';
$cardTone = $isVideo ? 'evt-gal-card--amber' : 'evt-gal-card--open';

$modalPayload = json_encode([
    'id'             => (int) ($m['id'] ?? 0),
    'title'          => $m['title'] ?? 'Multimedia PBJ',
    'caption'        => $m['caption'] ?? '',
    'type'           => $mType,
    'type_label'     => $typeLabel,
    'aspect_ratio'   => $mRatio,
    'date'           => ! empty($m['published_at']) ? date('d M Y', strtotime((string) $m['published_at'])) : 'Terbaru',
    'location'       => $m['location'] ?? '',
    'likes_count'    => (int) ($m['likes_count'] ?? 24),
    'views_count'    => (int) ($m['views_count'] ?? 150),
    'external_url'   => $m['external_url'] ?? '',
    'preview_url'    => $m['preview_url'] ?? '',
    'embed_url'      => $m['embed_url'] ?? '',
    'video_file_url' => $m['video_file_url'] ?? '',
    'is_video'       => $isVideo,
    'slides'         => $slides,
    'hashtags'       => $m['hashtags'] ?? ['#PBJLampung'],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<div class="col-12 col-sm-6 col-md-4 col-lg-3">
    <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
        <div class="evt-gal-card__media kr-media-stage <?= $ratioCls ?>"
             role="button"
             tabindex="0"
             data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>"
             data-slide-idx="0"
             onclick="openMediaModalFromEl(this, Number(this.getAttribute('data-slide-idx') || 0))"
             onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openMediaModalFromEl(this, Number(this.getAttribute('data-slide-idx') || 0));}"
             aria-label="Lihat full view <?= esc($m['title'] ?? 'Multimedia PBJ') ?>">
            <?php if (! empty($m['preview_url'])): ?>
                <img src="<?= esc((string) $m['preview_url'], 'attr') ?>"
                     alt="<?= esc($m['alt_text'] ?? $m['title'] ?? 'Multimedia PBJ') ?>"
                     class="kr-card-slide-img"
                     loading="lazy"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div class="kr-gal-media--fallback" style="display: none;">
                    <i class="fas <?= $isVideo ? 'fa-play-circle' : 'fa-images' ?>"></i>
                    <span><?= esc($m['title'] ?? 'Multimedia PBJ') ?></span>
                </div>
            <?php else: ?>
                <div class="kr-gal-media--fallback">
                    <i class="fas <?= $isVideo ? 'fa-play-circle' : 'fa-images' ?>"></i>
                    <span><?= esc($m['title'] ?? 'Multimedia PBJ') ?></span>
                </div>
            <?php endif; ?>

            <span class="kr-media-type-badge <?= $isVideo ? 'is-video' : '' ?>">
                <i class="fas <?= $isVideo ? 'fa-play' : ($mType === 'gallery' ? 'fa-images' : 'fa-image') ?>"></i>
                <?= esc($typeLabel) ?>
            </span>

            <span class="kr-media-ratio-badge" title="Format ukuran <?= esc($mRatio) ?>"><?= esc($mRatio) ?></span>

            <?php if ($slidesCount > 1): ?>
                <span class="kr-media-slides-badge" title="<?= $slidesCount ?> Slide Gambar">
                    <i class="fas fa-clone"></i> <span class="kr-card-slide-cur">1</span>/<?= $slidesCount ?>
                </span>
                <button type="button" class="kr-card-nav kr-card-nav--prev" onclick="event.stopPropagation();krStepCardSlide(this,-1);" aria-label="Slide Sebelumnya">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" class="kr-card-nav kr-card-nav--next" onclick="event.stopPropagation();krStepCardSlide(this,1);" aria-label="Slide Berikutnya">
                    <i class="fas fa-chevron-right"></i>
                </button>
                <div class="kr-card-dots" onclick="event.stopPropagation();">
                    <?php for ($di = 0; $di < min($slidesCount, 8); $di++): ?>
                        <button type="button" class="kr-card-dot <?= $di === 0 ? 'is-active' : '' ?>" onclick="event.stopPropagation();krJumpCardSlide(this,<?= $di ?>);" aria-label="Slide <?= $di + 1 ?>"></button>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

            <?php if ($isVideo): ?>
                <span class="kr-media-play-badge" aria-hidden="true">
                    <i class="fas fa-play" style="margin-left: 2px;"></i>
                </span>
            <?php endif; ?>
        </div>

        <div class="evt-gal-card__body">
            <div class="evt-gal-card__meta">
                <span class="evt-status-inline min-w-0">
                    <span class="evt-dot <?= $dotCls ?>"></span>
                    <span class="st-text"><?= esc($typeLabel) ?></span>
                    <span class="sep">&middot;</span>
                    <span class="type-text text-truncate"><?= $slidesCount > 1 ? $slidesCount . ' Slide' : esc($mRatio) ?></span>
                </span>
            </div>

            <h2 class="evt-gal-card__title" title="<?= esc($m['title'] ?? '') ?>">
                <a href="javascript:void(0)" data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>" onclick="openMediaModalFromEl(this, 0)">
                    <?= esc($m['title'] ?? 'Multimedia PBJ') ?>
                </a>
            </h2>

            <div class="evt-gal-card__facts">
                <?php if (! empty($m['caption'])): ?>
                    <div class="evt-gal-card__fact"><i class="fas fa-align-left text-primary"></i><span class="text-truncate"><?= esc($m['caption']) ?></span></div>
                <?php endif; ?>
                <div class="evt-gal-card__fact"><i class="far fa-eye text-info"></i><span><?= number_format((int) ($m['views_count'] ?? 150)) ?> dilihat &middot; <?= number_format((int) ($m['likes_count'] ?? 24)) ?> suka</span></div>
            </div>

            <div class="evt-gal-card__footer">
                <span class="evt-gal-card__quota"><?= $isVideo ? 'Putar Video' : ($slidesCount > 1 ? 'Slider ' . $slidesCount . ' Foto' : 'Full View') ?></span>
                <div class="d-inline-flex align-items-center gap-1">
                    <?= view('landing/components/bookmark_button', [
                        'type'     => 'knowledge_media',
                        'id'       => (int) ($m['id'] ?? 0),
                        'title'    => $m['title'] ?? null,
                        'size'     => 'sm',
                        'iconOnly' => true,
                    ]) ?>
                    <button type="button" class="evt-gal-cta is-primary border-0" data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>" onclick="var st=this.closest('.evt-gal-card').querySelector('.kr-media-stage');openMediaModalFromEl(this, st ? Number(st.getAttribute('data-slide-idx')||0) : 0);">
                        <span><?= $isVideo ? 'Putar' : 'Buka' ?></span>
                        <i class="fas <?= $isVideo ? 'fa-play' : 'fa-expand' ?>"></i>
                    </button>
                </div>
            </div>
        </div>
    </article>
</div>
