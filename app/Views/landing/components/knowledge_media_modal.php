<!-- Unified Media Detail Lightbox (Adaptive 3:4 / 9:16 Full View + Multi-Image Slider + Swipe + Video Player) -->
<div id="mediaPreviewModal" class="media-modal-backdrop" onclick="handleMediaModalBackdrop(event)" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="media-modal-card" id="mediaModalCard">
        <button type="button" class="media-modal-close-btn" onclick="closeMediaModal()" aria-label="Tutup pratinjau">&times;</button>

        <!-- Media Stage (Adaptive 3:4 / 9:16 / Video + Multi-Slide Slider) -->
        <div class="media-modal-stage is-aspect-3x4" id="mediaModalStage">
            <div class="position-absolute top-0 start-0 m-3 z-3 d-flex align-items-center gap-2">
                <span id="modalRatioBadge" class="badge rounded-pill px-2 py-1" style="background: rgba(12, 90, 166, 0.9); color: #ffffff; font-size: 11px;">3:4</span>
                <div id="modalSlideCounter" class="d-none">
                    <span class="badge rounded-pill px-2 py-1" style="background: rgba(15, 23, 42, 0.82); color: #ffffff; font-size: 11px;">
                        <i class="fas fa-clone me-1"></i> <span id="modalCurrentSlide">1</span> / <span id="modalTotalSlides">1</span>
                    </span>
                </div>
            </div>

            <button type="button" class="modal-slide-arrow modal-slide-prev d-none" id="modalSlidePrev" aria-label="Slide Sebelumnya" onclick="navigateModalSlide(-1)">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button type="button" class="modal-slide-arrow modal-slide-next d-none" id="modalSlideNext" aria-label="Slide Berikutnya" onclick="navigateModalSlide(1)">
                <i class="fas fa-chevron-right"></i>
            </button>

            <div id="modalImageContainer" class="w-100 h-100 d-flex align-items-center justify-content-center">
                <img id="modalPreviewImage" src="" alt="Pratinjau Media PBJ" class="w-100 h-100" style="object-fit: contain;">
            </div>

            <div id="modalVideoContainer" class="w-100 ratio ratio-16x9 d-none">
                <iframe id="modalPreviewIframe" src="" title="Pemutar Video PBJ" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="border: 0;"></iframe>
            </div>

            <div id="modalNativeVideoContainer" class="w-100 h-100 d-none align-items-center justify-content-center p-2">
                <video id="modalNativeVideo" controls playsinline style="max-width: 100%; max-height: 82vh; border-radius: 8px;"></video>
            </div>

            <div id="modalSlideDots" class="media-modal-dots d-none" aria-label="Indikator slide"></div>
            <div id="modalThumbStrip" class="media-modal-thumbs d-none" aria-label="Daftar slide"></div>
        </div>

        <!-- Detail Metadata & Actions Sidebar -->
        <div class="media-modal-sidebar">
            <div>
                <div class="d-flex align-items-center gap-2 mb-3 pb-3 border-bottom">
                    <img src="<?= base_url('assets/main/images/resources/logo-1.png') ?>" alt="Biro PBJ Lampung" class="rounded-circle border p-1" style="width: 36px; height: 36px; object-fit: contain;">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-1">
                            <strong class="text-dark" style="font-size: 13.5px;">Biro PBJ Lampung</strong>
                            <i class="fas fa-check-circle text-primary" style="font-size: 12px;"></i>
                        </div>
                        <div class="text-muted" style="font-size: 11px;">
                            <span id="modalDate">Terbaru</span>
                            <span id="modalLocationWrap" class="d-none">&middot; <i class="fas fa-map-marker-alt text-danger"></i> <span id="modalLocation"></span></span>
                        </div>
                    </div>
                </div>

                <span id="modalTypeBadge" class="evt-d-pill evt-d-pill--blue mb-2 d-inline-flex">Multimedia PBJ</span>
                <h3 id="modalTitle" class="fw-bold mb-2 text-dark" style="font-size: 16.5px; line-height: 1.35;"></h3>
                <p id="modalCaption" class="text-muted small mb-3" style="font-size: 13px; line-height: 1.55;"></p>
                <div id="modalHashtags" class="mb-3"></div>
            </div>

            <div class="pt-3 border-top">
                <div class="d-flex align-items-center justify-content-between mb-3 small text-muted">
                    <span id="modalLikes"><i class="fas fa-heart text-danger me-1"></i> 24 Suka</span>
                    <span id="modalViews"><i class="fas fa-eye me-1"></i> 180 Dilihat</span>
                </div>
                <div class="d-grid gap-2">
                    <a id="modalOpenRawBtn" href="#" target="_blank" rel="noopener noreferrer" class="kr-btn kr-btn--sm kr-btn--soft kr-btn--full d-none">
                        <i class="fas fa-up-right-from-square"></i> <span>Lihat Ukuran Asli</span>
                    </a>
                    <a id="modalExternalBtn" href="#" target="_blank" rel="noopener noreferrer" class="kr-btn kr-btn--sm kr-btn--danger kr-btn--full d-none">
                        <i class="fab fa-youtube"></i> <span>Tonton / Buka Sumber Asli</span>
                    </a>
                    <button type="button" class="kr-btn kr-btn--sm kr-btn--primary kr-btn--full" onclick="copyModalLink(this)">
                        <i class="fas fa-link"></i> <span>Salin Tautan Multimedia</span>
                    </button>
                    <button type="button" class="kr-btn kr-btn--sm kr-btn--neutral kr-btn--full" onclick="closeMediaModal()">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var currentModalData = null;
    var currentSlideIndex = 0;

    function updateCardSlideUi(stageEl, nextIdx) {
        if (!stageEl) return;
        var raw = stageEl.getAttribute('data-kr-media');
        if (!raw) return;
        try {
            var data = JSON.parse(raw);
            var slides = Array.isArray(data.slides) ? data.slides : [];
            if (slides.length <= 1) return;
            var total = slides.length;
            var idx = ((nextIdx % total) + total) % total;
            stageEl.setAttribute('data-slide-idx', String(idx));

            var img = stageEl.querySelector('.kr-card-slide-img');
            if (img && slides[idx] && slides[idx].url) {
                img.src = slides[idx].url;
            }
            var curBadge = stageEl.querySelector('.kr-card-slide-cur');
            if (curBadge) curBadge.textContent = String(idx + 1);

            var dots = stageEl.querySelectorAll('.kr-card-dot');
            dots.forEach(function (d, di) {
                d.classList.toggle('is-active', di === idx);
            });
        } catch (err) {}
    }

    window.krStepCardSlide = function (btnEl, dir) {
        var stageEl = btnEl ? btnEl.closest('[data-kr-media]') : null;
        if (!stageEl) return;
        var cur = Number(stageEl.getAttribute('data-slide-idx') || 0);
        updateCardSlideUi(stageEl, cur + dir);
    };

    window.krJumpCardSlide = function (btnEl, idx) {
        var stageEl = btnEl ? btnEl.closest('[data-kr-media]') : null;
        if (!stageEl) return;
        updateCardSlideUi(stageEl, idx);
    };

    window.openMediaModalFromEl = function (el, initialSlideIndex) {
        if (!el) return;
        var raw = el.getAttribute('data-kr-media');
        if (!raw) return;
        try {
            var data = JSON.parse(raw);
            window.openMediaModalSlide(data, initialSlideIndex || 0);
        } catch (err) {
            console.error(err);
        }
    };

    window.openMediaModal = function (data) {
        window.openMediaModalSlide(data, 0);
    };

    window.openMediaModalSlide = function (data, initialSlideIndex) {
        var modal = document.getElementById('mediaPreviewModal');
        if (!modal || !data) return;

        currentModalData = data;
        currentSlideIndex = initialSlideIndex || 0;

        document.getElementById('modalTitle').textContent = data.title || 'Multimedia PBJ';
        document.getElementById('modalCaption').textContent = data.caption || 'Materi edukasi visual & dokumentasi Pengadaan Barang/Jasa Pemerintah.';
        document.getElementById('modalDate').textContent = data.date || 'Terbaru';
        document.getElementById('modalTypeBadge').textContent = data.type_label || 'Multimedia PBJ';
        document.getElementById('modalLikes').innerHTML = '<i class="fas fa-heart text-danger me-1"></i> ' + (data.likes_count || 24) + ' Suka';
        document.getElementById('modalViews').innerHTML = '<i class="fas fa-eye me-1"></i> ' + (data.views_count || 150) + ' Dilihat';

        var ratioBadge = document.getElementById('modalRatioBadge');
        var ratioStr = (data.aspect_ratio === '9:16') ? '9:16' : '3:4';
        if (ratioBadge) {
            ratioBadge.textContent = ratioStr;
        }

        var locWrap = document.getElementById('modalLocationWrap');
        var locSpan = document.getElementById('modalLocation');
        if (locWrap && locSpan) {
            if (data.location) {
                locSpan.textContent = data.location;
                locWrap.classList.remove('d-none');
            } else {
                locWrap.classList.add('d-none');
            }
        }

        var htBox = document.getElementById('modalHashtags');
        htBox.innerHTML = '';
        if (Array.isArray(data.hashtags)) {
            data.hashtags.forEach(function (tag) {
                var sp = document.createElement('span');
                sp.className = 'media-hashtag-pill';
                sp.textContent = tag;
                htBox.appendChild(sp);
            });
        }

        var extBtn = document.getElementById('modalExternalBtn');
        if (data.external_url) {
            extBtn.href = data.external_url;
            extBtn.classList.remove('d-none');
        } else {
            extBtn.classList.add('d-none');
        }

        renderModalSlide(currentSlideIndex);
        modal._lastTrigger = document.activeElement;
        modal.setAttribute('aria-hidden', 'false');
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        var closeBtn = modal.querySelector('.media-modal-close-btn');
        if (closeBtn) closeBtn.focus({ preventScroll: true });
    };

    window.renderModalSlide = function (slideIndex) {
        if (!currentModalData) return;
        var slides = Array.isArray(currentModalData.slides) && currentModalData.slides.length > 0
            ? currentModalData.slides
            : [{
                url: currentModalData.preview_url,
                is_video: !!currentModalData.is_video,
                embed_url: currentModalData.embed_url || '',
                video_url: currentModalData.video_file_url || '',
                title: currentModalData.title || ''
            }];

        var totalSlides = slides.length;
        currentSlideIndex = Math.max(0, Math.min(slideIndex, totalSlides - 1));
        var slide = slides[currentSlideIndex];

        var stageEl  = document.getElementById('mediaModalStage');
        var imgBox   = document.getElementById('modalImageContainer');
        var vidBox   = document.getElementById('modalVideoContainer');
        var natBox   = document.getElementById('modalNativeVideoContainer');
        var imgEl    = document.getElementById('modalPreviewImage');
        var iframe   = document.getElementById('modalPreviewIframe');
        var natVid   = document.getElementById('modalNativeVideo');
        var rawBtn   = document.getElementById('modalOpenRawBtn');
        var ratioStr = (currentModalData.aspect_ratio === '9:16') ? '9:16' : '3:4';

        iframe.src = '';
        if (natVid) { natVid.pause(); natVid.removeAttribute('src'); natVid.load(); }

        if (stageEl) {
            stageEl.classList.remove('is-aspect-3x4', 'is-aspect-9x16', 'is-aspect-video');
            if ((slide.is_video && (slide.embed_url || slide.video_url)) && currentModalData.aspect_ratio !== '9:16') {
                stageEl.classList.add('is-aspect-video');
            } else {
                stageEl.classList.add(ratioStr === '9:16' ? 'is-aspect-9x16' : 'is-aspect-3x4');
            }
        }

        if (slide.is_video && slide.embed_url) {
            imgBox.classList.add('d-none');
            natBox.classList.add('d-none');
            natBox.classList.remove('d-flex');
            vidBox.classList.remove('d-none');
            iframe.src = slide.embed_url;
            if (rawBtn) rawBtn.classList.add('d-none');
        } else if (slide.is_video && slide.video_url) {
            imgBox.classList.add('d-none');
            vidBox.classList.add('d-none');
            natBox.classList.remove('d-none');
            natBox.classList.add('d-flex');
            natVid.src = slide.video_url;
            if (rawBtn) { rawBtn.href = slide.video_url; rawBtn.classList.remove('d-none'); }
        } else {
            vidBox.classList.add('d-none');
            natBox.classList.add('d-none');
            natBox.classList.remove('d-flex');
            imgBox.classList.remove('d-none');
            var activeUrl = slide.url || currentModalData.preview_url || '';
            imgEl.src = activeUrl;
            if (rawBtn) {
                if (activeUrl) {
                    rawBtn.href = activeUrl;
                    rawBtn.classList.remove('d-none');
                } else {
                    rawBtn.classList.add('d-none');
                }
            }
        }

        var prevBtn = document.getElementById('modalSlidePrev');
        var nextBtn = document.getElementById('modalSlideNext');
        var counterWrap = document.getElementById('modalSlideCounter');
        var dotsWrap = document.getElementById('modalSlideDots');
        var thumbsWrap = document.getElementById('modalThumbStrip');

        if (totalSlides > 1) {
            counterWrap.classList.remove('d-none');
            document.getElementById('modalCurrentSlide').textContent = currentSlideIndex + 1;
            document.getElementById('modalTotalSlides').textContent = totalSlides;
            prevBtn.classList.toggle('d-none', currentSlideIndex <= 0);
            nextBtn.classList.toggle('d-none', currentSlideIndex >= totalSlides - 1);

            dotsWrap.classList.remove('d-none');
            dotsWrap.innerHTML = '';
            for (var i = 0; i < totalSlides; i++) {
                (function (idx) {
                    var dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'media-modal-dot' + (idx === currentSlideIndex ? ' is-active' : '');
                    dot.setAttribute('aria-label', 'Slide ' + (idx + 1));
                    dot.addEventListener('click', function () { renderModalSlide(idx); });
                    dotsWrap.appendChild(dot);
                })(i);
            }

            if (thumbsWrap) {
                thumbsWrap.classList.remove('d-none');
                thumbsWrap.innerHTML = '';
                slides.forEach(function (sl, sIdx) {
                    if (!sl.url) return;
                    var tb = document.createElement('button');
                    tb.type = 'button';
                    tb.className = 'media-modal-thumb' + (sIdx === currentSlideIndex ? ' is-active' : '');
                    tb.setAttribute('aria-label', 'Pilih Slide ' + (sIdx + 1));
                    tb.innerHTML = '<img src="' + sl.url + '" alt="Slide ' + (sIdx + 1) + '" loading="lazy">';
                    tb.addEventListener('click', function () { renderModalSlide(sIdx); });
                    thumbsWrap.appendChild(tb);
                });
            }
        } else {
            counterWrap.classList.add('d-none');
            prevBtn.classList.add('d-none');
            nextBtn.classList.add('d-none');
            dotsWrap.classList.add('d-none');
            if (thumbsWrap) {
                thumbsWrap.classList.add('d-none');
                thumbsWrap.innerHTML = '';
            }
        }
    };

    // Swipe kiri/kanan pada layar sentuh untuk Full View multi-slide
    var modalStageForSwipe = document.getElementById('mediaModalStage');
    if (modalStageForSwipe && !modalStageForSwipe.__swipeBound) {
        modalStageForSwipe.__swipeBound = true;
        var touchStartX = 0;
        var touchStartY = 0;
        modalStageForSwipe.addEventListener('touchstart', function (ev) {
            if (!ev.touches || !ev.touches[0]) return;
            touchStartX = ev.touches[0].clientX;
            touchStartY = ev.touches[0].clientY;
        }, { passive: true });
        modalStageForSwipe.addEventListener('touchend', function (ev) {
            if (!ev.changedTouches || !ev.changedTouches[0]) return;
            var dx = ev.changedTouches[0].clientX - touchStartX;
            var dy = ev.changedTouches[0].clientY - touchStartY;
            if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy)) {
                window.navigateModalSlide(dx < 0 ? 1 : -1);
            }
        }, { passive: true });
    }

    window.navigateModalSlide = function (dir) {
        if (!currentModalData) return;
        window.renderModalSlide(currentSlideIndex + dir);
    };

    window.closeMediaModal = function () {
        var modal = document.getElementById('mediaPreviewModal');
        if (!modal) return;
        if (document.activeElement && modal.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
        modal.setAttribute('aria-hidden', 'true');
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
        var iframe = document.getElementById('modalPreviewIframe');
        if (iframe) iframe.src = '';
        var natVid = document.getElementById('modalNativeVideo');
        if (natVid) { natVid.pause(); natVid.removeAttribute('src'); }
        currentModalData = null;
        if (modal._lastTrigger && typeof modal._lastTrigger.focus === 'function' && document.body.contains(modal._lastTrigger)) {
            modal._lastTrigger.focus({ preventScroll: true });
        }
    };

    window.handleMediaModalBackdrop = function (e) {
        if (e.target && e.target.id === 'mediaPreviewModal') {
            window.closeMediaModal();
        }
    };

    window.copyModalLink = function (btn) {
        var url = (currentModalData && currentModalData.external_url) ? currentModalData.external_url : window.location.href;
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(url).then(function () {
            if (typeof window.lpShowToast === 'function') {
                window.lpShowToast('Tautan multimedia berhasil disalin ke papan klip!', 'success');
            }
            if (!btn) return;
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> <span>Tautan Disalin!</span>';
            setTimeout(function () { btn.innerHTML = orig; }, 1600);
        });
    };

    document.addEventListener('keydown', function (e) {
        var modal = document.getElementById('mediaPreviewModal');
        if (!modal || !modal.classList.contains('is-open')) return;
        if (e.key === 'Tab' && typeof window.lpTrapModalTab === 'function') {
            window.lpTrapModalTab(e, modal);
            return;
        }
        if (e.key === 'Escape') window.closeMediaModal();
        else if (e.key === 'ArrowLeft') window.navigateModalSlide(-1);
        else if (e.key === 'ArrowRight') window.navigateModalSlide(1);
    });

    // Scroll-Preserving AJAX Pagination for Bunga Rampai
    if (!window.__krAjaxPagerBound) {
        window.__krAjaxPagerBound = true;
        document.addEventListener('click', async function (e) {
            var link = e.target.closest('[data-kr-ajax-zone] .berita-pagination a.berita-pgbtn');
            if (!link) return;
            if (link.classList.contains('is-disabled') || link.classList.contains('is-active') || link.getAttribute('aria-disabled') === 'true') {
                e.preventDefault();
                return;
            }
            var zone = link.closest('[data-kr-ajax-zone]');
            var href = link.getAttribute('href');
            if (!zone || !href) return;
            e.preventDefault();

            var zoneId = zone.getAttribute('data-kr-ajax-zone');
            var savedScrollY = window.scrollY || window.pageYOffset || 0;
            zone.classList.add('is-loading');

            try {
                var fetchUrl = href.split('#')[0];
                var res = await fetch(fetchUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                var doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                var incoming = doc.getElementById(zoneId);
                if (!incoming) {
                    window.location.href = href;
                    return;
                }
                zone.innerHTML = incoming.innerHTML;
                window.history.pushState({ krZone: zoneId }, '', fetchUrl);
                window.scrollTo({ top: savedScrollY, behavior: 'auto' });
            } catch (err) {
                window.location.href = href;
            } finally {
                zone.classList.remove('is-loading');
            }
        });
    }
})();
</script>
