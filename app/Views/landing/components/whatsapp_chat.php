<?php
/**
 * WhatsApp Floating Chat Widget for BegawiPengadaan Lampung
 * Position: Bottom-Left Corner
 * Directs to: Official Helpdesk PBJ WhatsApp
 */
$waEnabled = setting('helpdesk.wa_enabled', '1');
if ($waEnabled !== '1' && $waEnabled !== 1 && $waEnabled !== true && $waEnabled !== 'true') {
    return;
}

$waPhoneRaw     = setting('helpdesk.wa_phone', '6285117779783');
$waPhone        = preg_replace('/[^0-9]/', '', $waPhoneRaw);
$waTitle        = trim((string) setting('helpdesk.wa_title', 'Helpdesk BegawiPengadaan')) ?: 'Helpdesk BegawiPengadaan';
$waSubtitle     = trim((string) setting('helpdesk.wa_subtitle', 'Biro PBJ Prov. Lampung')) ?: 'Biro PBJ Prov. Lampung';
$welcomeRaw     = (string) setting('helpdesk.wa_welcome_text', "Halo! Selamat datang di BegawiPengadaan 👋\n\nAda yang bisa kami bantu terkait regulasi PBJ, pelatihan di Arena Belajar, atau template dokumen kerja?");
$welcomeMsg     = nl2br(esc(trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $welcomeRaw)))));
$teaserText     = setting('helpdesk.wa_teaser_text', 'Butuh bantuan seputar PBJ? Chat kami! 👋');
$defaultMessage = 'Halo Helpdesk BegawiPengadaan Provinsi Lampung, saya ingin berkonsultasi mengenai pengadaan barang dan jasa.';
$defaultWaUrl   = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($defaultMessage);

// Load helpdesk topics once per request
$helpdeskTopics = \App\Services\Landing\LandingChromeService::getHelpdeskTopics();
?>

<!-- =========================================================
     FLOATING WHATSAPP CHAT POP-UP (POJOK KIRI BAWAH)
     ========================================================= -->
<div class="bp-wa-widget" id="bpWaWidget">
    <!-- Chat Pop-up Box Window -->
    <div class="bp-wa-box" id="bpWaBox" role="dialog" aria-label="Chat Helpdesk BegawiPengadaan" aria-hidden="true">
        <!-- Header -->
        <div class="bp-wa-header">
            <div class="bp-wa-header-avatar">
                <div class="bp-wa-avatar-img">
                    <iconify-icon icon="solar:headphones-round-bold" class="bp-wa-avatar-icon"></iconify-icon>
                </div>
                <span class="bp-wa-status-dot" title="Online"></span>
            </div>
            <div class="bp-wa-header-info">
                <h6 class="bp-wa-title"><?= esc($waTitle) ?></h6>
                <p class="bp-wa-subtitle">
                    <span class="bp-wa-badge-online">Online</span>
                    <span><?= esc($waSubtitle) ?></span>
                </p>
            </div>
            <button type="button" class="bp-wa-close-btn" id="bpWaCloseBtn" aria-label="Tutup Chat WhatsApp">
                <iconify-icon icon="solar:close-circle-linear"></iconify-icon>
            </button>
        </div>

        <!-- Chat Conversation Area -->
        <div class="bp-wa-body">
            <div class="bp-wa-time-badge">
                <span>Layanan Konsultasi Resmi &bull; Hari Ini</span>
            </div>

            <!-- Inbound Chat Bubble -->
            <div class="bp-wa-bubble">
                <div class="bp-wa-bubble-sender">Helpdesk PBJ Lampung</div>
                <div class="bp-wa-bubble-text">
                    <?= $welcomeMsg ?>
                </div>
                <div class="bp-wa-bubble-meta">
                    <span class="bp-wa-time" id="bpWaTime">Sekarang</span>
                    <iconify-icon icon="solar:check-read-bold" class="bp-wa-read-check"></iconify-icon>
                </div>
            </div>

            <!-- Quick Question Chips -->
            <div class="bp-wa-quick-chips">
                <p class="bp-wa-chips-title">Pilih topik bantuan cepat:</p>
                <?php if (!empty($helpdeskTopics)): ?>
                    <?php foreach ($helpdeskTopics as $topic): ?>
                        <?php $topicIcon = !empty($topic['icon_class']) ? $topic['icon_class'] : (!empty($topic['icon']) ? $topic['icon'] : 'solar:chat-round-dots-bold'); ?>
                        <button type="button" class="bp-wa-chip" data-msg="<?= esc($topic['default_message'] ?? '') ?>">
                            <span class="bp-wa-chip__left">
                                <iconify-icon icon="<?= esc($topicIcon) ?>"></iconify-icon>
                                <span><?= esc($topic['topic_title'] ?? '') ?></span>
                            </span>
                            <iconify-icon icon="solar:arrow-right-linear" class="bp-wa-chip__go"></iconify-icon>
                        </button>
                    <?php endforeach; ?>
                <?php else: ?>
                    <button type="button" class="bp-wa-chip" data-msg="Halo Helpdesk BegawiPengadaan, saya ingin konsultasi mengenai regulasi PBJ terbaru (Perpres/PerLKPP).">
                        <span class="bp-wa-chip__left">
                            <iconify-icon icon="solar:document-text-bold"></iconify-icon>
                            <span>Regulasi &amp; Payung Hukum</span>
                        </span>
                        <iconify-icon icon="solar:arrow-right-linear" class="bp-wa-chip__go"></iconify-icon>
                    </button>
                    <button type="button" class="bp-wa-chip" data-msg="Halo Helpdesk BegawiPengadaan, saya butuh informasi seputar kursus dan sertifikasi di Arena Belajar.">
                        <span class="bp-wa-chip__left">
                            <iconify-icon icon="solar:graduation-cap-bold"></iconify-icon>
                            <span>Arena Belajar &amp; Kursus</span>
                        </span>
                        <iconify-icon icon="solar:arrow-right-linear" class="bp-wa-chip__go"></iconify-icon>
                    </button>
                    <button type="button" class="bp-wa-chip" data-msg="Halo Helpdesk BegawiPengadaan, saya ingin bertanya tentang template dokumen kerja di Bunga Rampai.">
                        <span class="bp-wa-chip__left">
                            <iconify-icon icon="solar:folder-with-files-bold"></iconify-icon>
                            <span>Template Bunga Rampai</span>
                        </span>
                        <iconify-icon icon="solar:arrow-right-linear" class="bp-wa-chip__go"></iconify-icon>
                    </button>
                    <button type="button" class="bp-wa-chip" data-msg="Halo Helpdesk BegawiPengadaan, saya butuh bantuan teknis terkait akun atau portal LPSE/SPSE.">
                        <span class="bp-wa-chip__left">
                            <iconify-icon icon="solar:shield-check-bold"></iconify-icon>
                            <span>Bantuan Akun &amp; SPSE</span>
                        </span>
                        <iconify-icon icon="solar:arrow-right-linear" class="bp-wa-chip__go"></iconify-icon>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer / Input Form -->
        <div class="bp-wa-footer">
            <div class="bp-wa-input-wrap">
                <input type="text" class="bp-wa-input" id="bpWaInput" placeholder="Ketik pertanyaan Anda..." autocomplete="off">
                <button type="button" class="bp-wa-send-btn" id="bpWaSendBtn" aria-label="Kirim ke WhatsApp">
                    <iconify-icon icon="solar:plain-bold"></iconify-icon>
                </button>
            </div>
            <a href="<?= $defaultWaUrl ?>" target="_blank" rel="noopener noreferrer" class="bp-wa-direct-link" id="bpWaDirectLink">
                <iconify-icon icon="logos:whatsapp-icon" class="bp-wa-logo-sm"></iconify-icon>
                <span>Lanjut di WhatsApp Web / Aplikasi</span>
                <iconify-icon icon="solar:arrow-right-up-linear"></iconify-icon>
            </a>
        </div>
    </div>

    <!-- Floating Trigger Button (Bottom-Left) -->
    <div class="bp-wa-trigger-wrap">
        <button type="button" class="bp-wa-trigger-btn" id="bpWaTriggerBtn" aria-expanded="false" aria-controls="bpWaBox" aria-label="Buka Chat WhatsApp Helpdesk PBJ">
            <span class="bp-wa-pulse-ring" aria-hidden="true"></span>
            <span class="bp-wa-unread-badge" id="bpWaBadge">1</span>
            <iconify-icon icon="logos:whatsapp-icon" class="bp-wa-icon-main"></iconify-icon>
            <span class="bp-wa-trigger-label d-none d-md-inline-block">Chat Helpdesk</span>
        </button>

        <!-- Teaser Speech Bubble (Desktop only, auto-dismiss) -->
        <div class="bp-wa-teaser" id="bpWaTeaser">
            <span><?= esc($teaserText) ?></span>
            <button type="button" class="bp-wa-teaser-close" id="bpWaTeaserClose" aria-label="Tutup Pesan">&times;</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const waPhone = '<?= $waPhone ?>';
    const triggerBtn = document.getElementById('bpWaTriggerBtn');
    const waBox = document.getElementById('bpWaBox');
    const closeBtn = document.getElementById('bpWaCloseBtn');
    const teaser = document.getElementById('bpWaTeaser');
    const teaserClose = document.getElementById('bpWaTeaserClose');
    const unreadBadge = document.getElementById('bpWaBadge');
    const inputEl = document.getElementById('bpWaInput');
    const sendBtn = document.getElementById('bpWaSendBtn');
    const chips = document.querySelectorAll('.bp-wa-chip');
    const timeEl = document.getElementById('bpWaTime');

    // Update real current time
    if (timeEl) {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        timeEl.textContent = hours + ':' + minutes;
    }

    function openWaBox() {
        if (!waBox) return;
        waBox.classList.add('active');
        waBox.setAttribute('aria-hidden', 'false');
        if (triggerBtn) triggerBtn.setAttribute('aria-expanded', 'true');
        if (unreadBadge) unreadBadge.style.display = 'none';
        if (teaser) teaser.style.display = 'none';
        setTimeout(() => {
            if (inputEl && window.innerWidth >= 768) inputEl.focus();
        }, 200);
    }

    function closeWaBox(restoreFocus) {
        if (!waBox) return;
        if (document.activeElement && waBox.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
        waBox.classList.remove('active');
        waBox.setAttribute('aria-hidden', 'true');
        if (triggerBtn) {
            triggerBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus && typeof triggerBtn.focus === 'function') {
                triggerBtn.focus({ preventScroll: true });
            }
        }
    }

    function toggleBox() {
        if (!waBox) return;
        if (waBox.classList.contains('active')) {
            closeWaBox(false);
        } else {
            openWaBox();
        }
    }

    if (triggerBtn) {
        triggerBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            toggleBox();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            closeWaBox(true);
        });
    }

    if (teaserClose && teaser) {
        teaserClose.addEventListener('click', function (e) {
            e.stopPropagation();
            teaser.style.display = 'none';
        });
    }

    // Send Message Handler
    function sendWaMessage(customText) {
        const message = (customText || (inputEl ? inputEl.value : '')).trim();
        const textToSend = message || 'Halo Helpdesk BegawiPengadaan Provinsi Lampung, saya ingin berkonsultasi mengenai pengadaan barang dan jasa.';
        const waUrl = 'https://wa.me/' + waPhone + '?text=' + encodeURIComponent(textToSend);
        window.open(waUrl, '_blank', 'noopener,noreferrer');
        if (inputEl) inputEl.value = '';
        closeWaBox(false);
    }

    if (sendBtn) {
        sendBtn.addEventListener('click', function () {
            sendWaMessage();
        });
    }

    if (inputEl) {
        inputEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                sendWaMessage();
            }
        });
    }

    // Quick chips click
    chips.forEach(chip => {
        chip.addEventListener('click', function () {
            const msg = this.getAttribute('data-msg');
            sendWaMessage(msg);
        });
    });

    // Close on outside click
    document.addEventListener('click', function (e) {
        if (waBox && waBox.classList.contains('active')) {
            if (!waBox.contains(e.target) && !triggerBtn.contains(e.target)) {
                closeWaBox(false);
            }
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && waBox && waBox.classList.contains('active')) {
            closeWaBox(true);
        }
    });

    // Auto-dismiss teaser after 8 seconds
    if (teaser) {
        setTimeout(() => {
            if (teaser && !waBox.classList.contains('active')) {
                teaser.style.opacity = '0';
                teaser.style.transition = 'opacity 0.6s ease';
                setTimeout(() => { teaser.style.display = 'none'; }, 600);
            }
        }, 8000);
    }
});
</script>
