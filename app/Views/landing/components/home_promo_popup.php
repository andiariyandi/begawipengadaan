<?php
$popupEnabled = setting('announcement.popup_enabled', '1');
if ($popupEnabled !== '1' && $popupEnabled !== 1 && $popupEnabled !== true && $popupEnabled !== 'true') {
    return;
}

// Announcements fallback (request-memoized)
if (! isset($announcements) || empty($announcements)) {
    $announcements = \App\Services\Landing\LandingChromeService::getActiveAnnouncements();
}

if (empty($announcements)) {
    return;
}
$isHomePage = ! empty($isHome) || url_is('/') || url_is('index.php');
$promoCount = count($announcements);
?>

<!-- =========================================================
     BEGAWIPENGADAAN — POPUP PENGUMUMAN SWIPEABLE CARD DECK
     ========================================================= -->
<div id="homePromoOverlay" class="home-promo-overlay" role="dialog" aria-modal="true" aria-labelledby="homePromoTitle" aria-hidden="true" style="display: none;">
    <div class="home-promo-backdrop" id="homePromoBackdrop"></div>

    <div class="home-promo-dialog">
        <div class="home-promo-topbar">
            <button type="button" class="home-promo-close" id="homePromoCloseBtn" aria-label="Tutup Pengumuman">
                <iconify-icon icon="solar:close-circle-bold"></iconify-icon>
            </button>
        </div>

        <div class="home-promo-stage">
            <?php if ($promoCount > 1): ?>
                <button type="button" class="home-promo-nav-btn home-promo-prev d-none d-md-inline-flex" id="homePromoPrevBtn" aria-label="Pengumuman Sebelumnya">
                    <iconify-icon icon="solar:alt-arrow-left-linear"></iconify-icon>
                </button>
            <?php endif; ?>

            <div class="home-promo-track<?= $promoCount === 1 ? ' is-single' : '' ?>" id="homePromoTrack" aria-label="Daftar Kartu Pengumuman">
                <?php $fallbackPromoImg = base_url('assets/main/images/event/event-details-top-img-1.jpg'); ?>
                <?php foreach ($announcements as $index => $item):
                    $rawPromoImg = trim((string) ($item['image_url'] ?? ''));
                    if ($rawPromoImg === '') {
                        $imgSrc = $fallbackPromoImg;
                    } elseif (str_starts_with($rawPromoImg, 'http://') || str_starts_with($rawPromoImg, 'https://')) {
                        $imgSrc = $rawPromoImg;
                    } elseif (preg_match('#^(?:index\.php/)?file/(\d+)$#', ltrim($rawPromoImg, '/'), $m)) {
                        $imgSrc = site_url('file/' . $m[1]);
                    } else {
                        $imgSrc = base_url(ltrim($rawPromoImg, '/'));
                    }
                    $titleText = (string) ($item['title'] ?? '');
                    $content = ! empty($item['description']) ? $item['description'] : ($item['message'] ?? $item['content'] ?? '');
                    $actionUrl = $item['cta_url'] ?? $item['action_url'] ?? '/';
                    $actionHref = str_starts_with($actionUrl, 'http') ? $actionUrl : site_url($actionUrl);
                    $actionText = ! empty($item['cta_label']) ? $item['cta_label'] : (! empty($item['action_text']) ? $item['action_text'] : 'Lihat Detail');
                ?>
                    <article class="home-promo-card-item<?= $index === 0 ? ' is-active' : '' ?>" data-promo-index="<?= $index ?>">
                        <div class="home-promo-card-media">
                            <img src="<?= esc($imgSrc) ?>"
                                 alt="<?= esc($titleText) ?>"
                                 loading="lazy"
                                 draggable="false"
                                 onerror="this.onerror=null;this.src='<?= esc($fallbackPromoImg, 'js') ?>';">
                        </div>
                        <div class="home-promo-card-body">
                            <h3 class="home-promo-card-title" <?= $index === 0 ? 'id="homePromoTitle"' : '' ?>><?= esc($titleText) ?></h3>
                            <?php if ($content !== ''): ?>
                                <p class="home-promo-card-desc"><?= esc($content) ?></p>
                            <?php endif; ?>
                            <a href="<?= esc($actionHref) ?>" class="home-promo-card-btn">
                                <span><?= esc($actionText) ?></span>
                                <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($promoCount > 1): ?>
                <button type="button" class="home-promo-nav-btn home-promo-next d-none d-md-inline-flex" id="homePromoNextBtn" aria-label="Pengumuman Berikutnya">
                    <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon>
                </button>
            <?php endif; ?>
        </div>

        <div class="home-promo-bottom">
            <?php if ($promoCount > 1): ?>
                <div class="home-promo-dots" id="homePromoDots" aria-label="Navigasi Pengumuman">
                    <?php foreach ($announcements as $index => $item): ?>
                        <button type="button"
                                class="home-promo-dot<?= $index === 0 ? ' is-active' : '' ?>"
                                data-promo-target="<?= $index ?>"
                                aria-label="Pengumuman <?= $index + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <label class="home-promo-dont-show">
                <input type="checkbox" id="homePromoDontShowToday">
                <span>Jangan tampilkan otomatis hari ini</span>
            </label>
        </div>
    </div>
</div>

<!-- Floating Info & Pengumuman Trigger Button (Tampil di Semua Landing Page) -->
<div class="bp-promo-float" id="bpPromoFloat">
    <button type="button" class="bp-promo-trigger-btn" id="homePromoTriggerBtn" aria-controls="homePromoOverlay" aria-expanded="false" aria-label="Buka Info &amp; Pengumuman Resmi" title="Info &amp; Pengumuman">
        <span class="bp-promo-badge"><?= $promoCount ?></span>
        <iconify-icon icon="solar:bell-bing-bold" class="bp-promo-ico"></iconify-icon>
        <span class="bp-promo-label d-none d-md-inline-block">Pengumuman</span>
    </button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const overlay = document.getElementById('homePromoOverlay');
    const backdrop = document.getElementById('homePromoBackdrop');
    const closeBtn = document.getElementById('homePromoCloseBtn');
    const floatWrap = document.getElementById('bpPromoFloat');
    const triggerBtn = document.getElementById('homePromoTriggerBtn');
    const dontShowCheckbox = document.getElementById('homePromoDontShowToday');
    const track = document.getElementById('homePromoTrack');
    const prevBtn = document.getElementById('homePromoPrevBtn');
    const nextBtn = document.getElementById('homePromoNextBtn');
    const cards = track ? Array.prototype.slice.call(track.querySelectorAll('.home-promo-card-item')) : [];
    const dots = Array.prototype.slice.call(document.querySelectorAll('.home-promo-dot'));
    const isHomePage = <?= $isHomePage ? 'true' : 'false' ?>;

    const STORAGE_KEY_DISMISSED = 'begawi_home_promo_dismissed_date';
    const SESSION_KEY_CLOSED = 'begawi_home_promo_closed_session';
    let lastTriggerEl = null;
    let activeIdx = 0;
    let suppressCardClickUntil = 0;
    let scrollSyncRaf = null;

    function getTodayString() {
        const now = new Date();
        return now.getFullYear() + '-' + (now.getMonth() + 1) + '-' + now.getDate();
    }

    function isDismissedToday() {
        try {
            return localStorage.getItem(STORAGE_KEY_DISMISSED) === getTodayString();
        } catch (e) {
            return false;
        }
    }

    function isClosedThisSession() {
        try {
            return sessionStorage.getItem(SESSION_KEY_CLOSED) === 'true';
        } catch (e) {
            return false;
        }
    }

    function setFloatVisible(show) {
        if (!floatWrap) return;
        floatWrap.style.display = show ? 'block' : 'none';
    }

    function updateActiveCardUI(idx) {
        activeIdx = idx;
        cards.forEach(function (card, i) {
            card.classList.toggle('is-active', i === idx);
        });
        dots.forEach(function (dot, i) {
            dot.classList.toggle('is-active', i === idx);
        });
        if (prevBtn) prevBtn.disabled = idx <= 0;
        if (nextBtn) nextBtn.disabled = idx >= cards.length - 1;
    }

    function getCenteredScrollLeft(card) {
        if (!track || !card) return 0;
        return card.offsetLeft - (track.clientWidth - card.offsetWidth) / 2;
    }

    function scrollToCard(idx, smooth) {
        if (!track || !cards.length) return;
        const targetIdx = Math.max(0, Math.min(cards.length - 1, idx));
        const targetCard = cards[targetIdx];
        track.scrollTo({
            left: getCenteredScrollLeft(targetCard),
            behavior: smooth === false ? 'auto' : 'smooth'
        });
        updateActiveCardUI(targetIdx);
    }

    function syncActiveFromScroll() {
        if (!track || !cards.length) return;
        const centerX = track.scrollLeft + track.clientWidth / 2;
        let closestIdx = 0;
        let minDist = Infinity;
        cards.forEach(function (card, idx) {
            const cardCenter = card.offsetLeft + card.offsetWidth / 2;
            const dist = Math.abs(cardCenter - centerX);
            if (dist < minDist) {
                minDist = dist;
                closestIdx = idx;
            }
        });
        updateActiveCardUI(closestIdx);
    }

    function openPromoPopup(invoker) {
        if (!overlay) return;
        if (!invoker && document.body.classList.contains('modal-open')) return;
        lastTriggerEl = invoker || null;
        overlay.setAttribute('aria-hidden', 'false');
        overlay.setAttribute('aria-modal', 'true');
        overlay.style.display = 'flex';
        void overlay.offsetWidth;
        overlay.classList.add('is-active');
        overlay.classList.remove('is-closing');
        if (triggerBtn) triggerBtn.setAttribute('aria-expanded', 'true');
        setFloatVisible(false);
        document.body.style.overflow = 'hidden';
        scrollToCard(0, false);
        if (closeBtn) closeBtn.focus({ preventScroll: true });
    }

    function closePromoPopup() {
        if (!overlay) return;
        if (document.activeElement && overlay.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
        overlay.classList.add('is-closing');
        overlay.classList.remove('is-active');
        overlay.setAttribute('aria-hidden', 'true');
        if (triggerBtn) triggerBtn.setAttribute('aria-expanded', 'false');

        try {
            sessionStorage.setItem(SESSION_KEY_CLOSED, 'true');
            if (dontShowCheckbox && dontShowCheckbox.checked) {
                localStorage.setItem(STORAGE_KEY_DISMISSED, getTodayString());
            }
        } catch (e) {}

        setTimeout(function () {
            overlay.style.display = 'none';
            overlay.classList.remove('is-closing');
            if (!document.body.classList.contains('modal-open')) {
                document.body.style.overflow = '';
            }
            setFloatVisible(true);
            if (lastTriggerEl && typeof lastTriggerEl.focus === 'function' && document.body.contains(lastTriggerEl)) {
                lastTriggerEl.focus({ preventScroll: true });
            }
        }, 280);
    }

    // Track scroll & mouse drag-to-swipe
    if (track && cards.length > 1) {
        track.addEventListener('scroll', function () {
            if (scrollSyncRaf) cancelAnimationFrame(scrollSyncRaf);
            scrollSyncRaf = requestAnimationFrame(syncActiveFromScroll);
        }, { passive: true });

        let isDown = false;
        let startX = 0;
        let startScroll = 0;
        let movedPx = 0;

        track.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            isDown = true;
            movedPx = 0;
            startX = e.clientX;
            startScroll = track.scrollLeft;
            track.classList.add('is-dragging');
        });

        window.addEventListener('mousemove', function (e) {
            if (!isDown) return;
            const dx = e.clientX - startX;
            movedPx = Math.max(movedPx, Math.abs(dx));
            track.scrollLeft = startScroll - dx;
        });

        function endDrag() {
            if (!isDown) return;
            isDown = false;
            track.classList.remove('is-dragging');
            if (movedPx > 8) {
                suppressCardClickUntil = Date.now() + 260;
            }
            syncActiveFromScroll();
            scrollToCard(activeIdx, true);
        }

        window.addEventListener('mouseup', endDrag);
        track.addEventListener('mouseleave', endDrag);

        track.addEventListener('click', function (e) {
            if (Date.now() < suppressCardClickUntil) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            scrollToCard(activeIdx - 1, true);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            scrollToCard(activeIdx + 1, true);
        });
    }

    dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
            const idx = Number(dot.getAttribute('data-promo-target'));
            scrollToCard(isNaN(idx) ? 0 : idx, true);
        });
    });

    // Show floating icon on every landing page; auto-open centered blocking modal once per session on Home
    setFloatVisible(true);
    if (isHomePage && !isDismissedToday() && !isClosedThisSession()) {
        setTimeout(function () {
            openPromoPopup(null);
        }, 1200);
    }

    if (triggerBtn) {
        triggerBtn.addEventListener('click', function () {
            openPromoPopup(triggerBtn);
        });
    }

    if (closeBtn) closeBtn.addEventListener('click', closePromoPopup);
    if (backdrop) backdrop.addEventListener('click', closePromoPopup);

    document.addEventListener('keydown', function (e) {
        if (!overlay || !overlay.classList.contains('is-active')) return;
        if (e.key === 'Tab' && typeof window.lpTrapModalTab === 'function') {
            window.lpTrapModalTab(e, overlay);
            return;
        }
        if (e.key === 'Escape') {
            closePromoPopup();
        } else if (e.key === 'ArrowLeft' && cards.length > 1) {
            scrollToCard(activeIdx - 1, true);
        } else if (e.key === 'ArrowRight' && cards.length > 1) {
            scrollToCard(activeIdx + 1, true);
        }
    });
});
</script>
