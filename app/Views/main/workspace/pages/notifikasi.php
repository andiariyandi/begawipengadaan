<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$notifications   = $sectionContent['notifications'] ?? [];
$unreadTotal     = (int) ($sectionContent['unread'] ?? 0);
$categoryCounts  = $categoryCounts ?? [];
$currentCategory = (string) ($currentCategory ?? '');
$currentStatus   = (string) ($currentStatus ?? '');
$detailItem      = $detailItem ?? null;
$pagination      = $pagination ?? [];

$isAllActive     = ($currentCategory === '' && $currentStatus === '');
$isUnreadActive  = ($currentStatus === 'unread');
$isLearningAct   = ($currentCategory === 'learning');
$isEventAct      = ($currentCategory === 'event');
$isConsultAct    = ($currentCategory === 'consultation');
$isCertAct       = ($currentCategory === 'certificate');
$isSystemAct     = ($currentCategory === 'system');
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($sectionContent['title'] ?? 'Notifikasi') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($sectionContent['description'] ?? 'Pusat pembaruan pembelajaran, event, tugas, konsultasi, dan informasi sistem.') ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Belum Dibaca <strong><?= sprintf('%02d', $categoryCounts['unread'] ?? 0) ?></strong></span>
                    <span class="wsp-hero__metric">Pembelajaran <strong><?= sprintf('%02d', $categoryCounts['learning'] ?? 0) ?></strong></span>
                    <span class="wsp-hero__metric">Konsultasi <strong><?= sprintf('%02d', $categoryCounts['consultation'] ?? 0) ?></strong></span>
                    <span class="wsp-hero__metric">Total <strong><?= sprintf('%02d', $categoryCounts['all'] ?? 0) ?></strong></span>
                </div>
            </div>
            <?php if ($unreadTotal > 0): ?>
                <div class="wsp-hero__aside">
                    <form action="<?= route_to('workspace.notifications.read-all') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="wsp-hero__btn wsp-hero__btn--accent border-0">
                            <iconify-icon icon="solar:check-read-bold-duotone"></iconify-icon>
                            <span>Tandai Semua Dibaca</span>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 2. Compact Push Notification Strip -->
    <section class="wsp-notif-pushbar" id="wsPushNotificationCard">
        <div class="wsp-notif-pushbar__lead">
            <div class="wsp-notif-pushbar__icon">
                <i class="fas fa-desktop" id="wsPushIcon"></i>
            </div>
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h2 class="h6 fw-bold mb-0" style="color: #082f5c; font-size: 13.5px;">Notifikasi Desktop &amp; Suara</h2>
                    <span id="wsPushStatusBadge" class="badge rounded-pill px-2 py-1 bg-secondary" style="font-size: 10.5px;">
                        <i class="fas fa-spinner fa-spin me-1"></i> Memeriksa...
                    </span>
                </div>
                <p class="text-muted mb-0 text-truncate" id="wsPushStatusDesc" style="font-size: 11.5px; max-width: 640px;">
                    Aktifkan notifikasi browser untuk pembaruan kelas, tiket helpdesk, dan konfirmasi event secara real-time.
                </p>
                <div id="wsPushInsecureNotice" class="text-muted d-none mt-1" style="font-size: 11px;">
                    <i class="fas fa-info-circle text-info me-1"></i>
                    <span id="wsPushInsecureText">Mode In-App Toast &amp; Audio Chime aktif pada HTTP lokal; notifikasi native desktop optimal di HTTPS / localhost.</span>
                </div>
            </div>
        </div>
        <div class="wsp-notif-pushbar__actions">
            <button type="button" id="wsBtnActivatePush" class="btn btn-primary btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-1" onclick="window.wsActivatePushNotification()">
                <i class="fas fa-bell"></i> <span id="wsBtnActivatePushText">Aktifkan</span>
            </button>
            <button type="button" id="wsBtnTestPush" class="btn btn-outline-primary btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-1" title="Uji suara chime dan banner desktop" onclick="window.wsTestPushNotification()">
                <i class="fas fa-vial"></i> <span>Uji</span>
            </button>
            <button type="button" id="wsBtnTestBgPush" class="btn btn-outline-success btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-1" title="Uji notifikasi jeda 5 detik di latar belakang" onclick="window.wsTestBackgroundPushNotification()">
                <i class="fas fa-stopwatch"></i> <span>Uji 5s</span>
            </button>
        </div>
    </section>

    <!-- Optional Detail Item -->
    <?php if (! empty($detailItem)): ?>
        <?php
        $detailMeta = \App\Services\NotificationService::formatCategory($detailItem['type'] ?? 'system');
        $detailTime = \App\Services\NotificationService::timeAgo($detailItem['created_at'] ?? null);
        ?>
        <section class="wsp-panel border-start border-4 border-primary">
            <div class="wsp-panel__head">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="badge rounded-pill px-2 py-1 <?= esc($detailMeta['badge']) ?>" style="font-size: 10.5px;"><?= esc($detailMeta['label']) ?></span>
                    <span class="text-muted small">#<?= (int) ($detailItem['id'] ?? 0) ?> &middot; <?= esc($detailTime) ?></span>
                </div>
                <a href="<?= route_to('workspace.notifications') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="fas fa-arrow-left me-1"></i> Daftar
                </a>
            </div>
            <h2 class="h6 fw-bold mb-2" style="color: #082f5c;"><?= esc($detailItem['title'] ?? '-') ?></h2>
            <div class="p-3 rounded-3 bg-light text-secondary small" style="white-space: pre-wrap;"><?= esc($detailItem['body'] ?? '-') ?></div>
        </section>
    <?php endif; ?>

    <!-- 3. Unified Category Tabs + Live Search Toolbar -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs">
            <li class="nav-item">
                <a href="<?= route_to('workspace.notifications') ?>" class="nav-link <?= $isAllActive ? 'active' : '' ?>">
                    <span>Semua</span>
                    <span class="wsp-tab-count"><?= (int) ($categoryCounts['all'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= route_to('workspace.notifications') ?>?status=unread" class="nav-link <?= $isUnreadActive ? 'active' : '' ?>">
                    <span>Belum Dibaca</span>
                    <span class="wsp-tab-count"><?= (int) ($categoryCounts['unread'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= route_to('workspace.notifications') ?>?category=learning" class="nav-link <?= $isLearningAct ? 'active' : '' ?>">
                    <span>Pembelajaran</span>
                    <span class="wsp-tab-count"><?= (int) ($categoryCounts['learning'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= route_to('workspace.notifications') ?>?category=event" class="nav-link <?= $isEventAct ? 'active' : '' ?>">
                    <span>Event</span>
                    <span class="wsp-tab-count"><?= (int) ($categoryCounts['event'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= route_to('workspace.notifications') ?>?category=consultation" class="nav-link <?= $isConsultAct ? 'active' : '' ?>">
                    <span>Konsultasi</span>
                    <span class="wsp-tab-count"><?= (int) ($categoryCounts['consultation'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= route_to('workspace.notifications') ?>?category=certificate" class="nav-link <?= $isCertAct ? 'active' : '' ?>">
                    <span>Sertifikat</span>
                    <span class="wsp-tab-count"><?= (int) ($categoryCounts['certificate'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= route_to('workspace.notifications') ?>?category=system" class="nav-link <?= $isSystemAct ? 'active' : '' ?>">
                    <span>Sistem</span>
                    <span class="wsp-tab-count"><?= (int) ($categoryCounts['system'] ?? 0) ?></span>
                </a>
            </li>
        </ul>

        <div class="wsp-unified-bar__filters">
            <div class="wsp-search-wrap">
                <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                <input type="text" id="wsNotifSearchInput" class="form-control" placeholder="Cari isi atau judul notifikasi...">
            </div>
        </div>
    </div>

    <!-- 4. Compact Notification Feed -->
    <section class="wsp-panel p-0 overflow-hidden">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 bg-light border-bottom">
            <div class="d-flex align-items-center gap-2">
                <h2 class="wsp-panel__title mb-0" style="font-size: 14px;">Riwayat Pemberitahuan</h2>
                <?php if ($unreadTotal > 0): ?>
                    <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 10.5px;"><?= $unreadTotal ?> baru</span>
                <?php endif; ?>
            </div>
            <span class="text-muted small" style="font-size: 11.5px;">Menampilkan <?= count($notifications) ?> item</span>
        </div>

        <?php if ($notifications === []): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <div class="mb-2" style="font-size: 40px; color: #64748b;">
                    <iconify-icon icon="solar:bell-off-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Notifikasi</h3>
                <p class="text-muted small mb-3">Tidak ditemukan pemberitahuan pada filter atau status yang dipilih saat ini.</p>
                <?php if ($currentCategory !== '' || $currentStatus !== ''): ?>
                    <a href="<?= route_to('workspace.notifications') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class="fas fa-undo me-1"></i> Tampilkan Semua
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="wsp-notif-list" id="wsNotifList">
                <?php foreach ($notifications as $item): ?>
                    <?php
                    $isUnread  = empty($item['is_read']) && empty($item['read_at']);
                    $catMeta   = \App\Services\NotificationService::formatCategory($item['type'] ?? 'system');
                    $timeAgo   = \App\Services\NotificationService::timeAgo($item['created_at'] ?? null);
                    $itemData  = ! empty($item['data']) ? (is_array($item['data']) ? $item['data'] : json_decode((string) $item['data'], true)) : [];
                    $targetUrl = ! empty($itemData['url']) ? (string) $itemData['url'] : null;
                    $typeStr   = (string) ($item['type'] ?? 'system');
                    $searchHay = strtolower(trim(($item['title'] ?? '') . ' ' . ($item['body'] ?? '') . ' ' . ($catMeta['label'] ?? '')));
                    ?>
                    <article class="wsp-notif-item <?= $isUnread ? 'wsp-notif-item--unread' : '' ?>" data-search="<?= esc($searchHay) ?>">
                        <div class="wsp-notif-item__icon">
                            <i class="<?= esc($catMeta['fa']) ?>"></i>
                        </div>
                        <div class="wsp-notif-item__body">
                            <div class="wsp-notif-item__head">
                                <div class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                                    <span class="badge rounded-pill px-2 py-0.5 <?= esc($catMeta['badge']) ?>" style="font-size: 10px;">
                                        <?= esc($catMeta['label']) ?>
                                    </span>
                                    <?php if ($isUnread): ?>
                                        <span class="badge bg-danger rounded-pill px-2 py-0.5" style="font-size: 9.5px;">Baru</span>
                                    <?php endif; ?>
                                    <h3 class="wsp-notif-item__title"><?= esc($item['title']) ?></h3>
                                </div>
                                <span class="text-muted text-nowrap" style="font-size: 11px;" title="<?= esc($item['created_at']) ?>">
                                    <i class="far fa-clock me-1"></i><?= esc($timeAgo) ?>
                                </span>
                            </div>

                            <p class="wsp-notif-item__text text-break"><?= esc($item['body'] ?? '') ?></p>

                            <div class="wsp-notif-item__foot">
                                <div>
                                    <?php if ($targetUrl !== null): ?>
                                        <a href="<?= esc($targetUrl) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-0.5 fw-semibold" style="font-size: 11.5px;">
                                            <?php if (str_contains($typeStr, 'ticket') || str_contains($typeStr, 'contact')): ?>
                                                <i class="fas fa-comments me-1"></i> Buka Tiket
                                            <?php elseif (str_contains($typeStr, 'certificate')): ?>
                                                <i class="fas fa-award me-1"></i> Akses Sertifikat
                                            <?php elseif (str_contains($typeStr, 'account') || str_contains($typeStr, 'profile')): ?>
                                                <i class="fas fa-id-card me-1"></i> Verifikasi Berkas
                                            <?php elseif (str_contains($typeStr, 'class') || str_contains($typeStr, 'lesson')): ?>
                                                <i class="fas fa-graduation-cap me-1"></i> Akses Kelas
                                            <?php elseif (str_contains($typeStr, 'event')): ?>
                                                <i class="fas fa-calendar-alt me-1"></i> Rincian Event
                                            <?php else: ?>
                                                <i class="fas fa-external-link-alt me-1"></i> Lihat Rincian
                                            <?php endif; ?>
                                        </a>
                                    <?php endif; ?>
                                </div>

                                <?php if ($isUnread): ?>
                                    <form action="<?= route_to('workspace.notifications.read', $item['id']) ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-link text-decoration-none text-muted py-0 px-1" style="font-size: 11.5px;" title="Tandai notifikasi telah dibaca">
                                            <i class="fas fa-check me-1"></i> Tandai Dibaca
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php
        $pgPage         = (int) ($pagination['page'] ?? 1);
        $pgTotalPages   = (int) ($pagination['totalPages'] ?? 1);
        $pgTotal        = (int) ($pagination['total'] ?? count($notifications));
        $buildWsPageUrl = static function (int $targetPage) use ($currentCategory, $currentStatus): string {
            $params = array_filter([
                'category' => $currentCategory ?: null,
                'status'   => $currentStatus ?: null,
                'page'     => $targetPage > 1 ? $targetPage : null,
            ]);
            $q = http_build_query($params);
            return route_to('workspace.notifications') . ($q !== '' ? '?' . $q : '');
        };
        ?>
        <?php if ($pgTotalPages > 1): ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 bg-light border-top">
                <span class="text-muted small">Halaman <?= $pgPage ?> dari <?= $pgTotalPages ?> (<?= number_format($pgTotal, 0, ',', '.') ?> total)</span>
                <nav aria-label="Paginasi Notifikasi">
                    <ul class="pagination pagination-sm mb-0 gap-1">
                        <li class="page-item <?= $pgPage <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link rounded-pill px-3" href="<?= esc($buildWsPageUrl(max(1, $pgPage - 1))) ?>">&laquo; Prev</a>
                        </li>
                        <?php for ($p = max(1, $pgPage - 2); $p <= min($pgTotalPages, $pgPage + 2); $p++): ?>
                            <li class="page-item <?= $p === $pgPage ? 'active' : '' ?>">
                                <a class="page-link rounded-pill" href="<?= esc($buildWsPageUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $pgPage >= $pgTotalPages ? 'disabled' : '' ?>">
                            <a class="page-link rounded-pill px-3" href="<?= esc($buildWsPageUrl(min($pgTotalPages, $pgPage + 1))) ?>">Next &raquo;</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script>
window.updateWorkspacePushCard = function() {
    const badge = document.getElementById('wsPushStatusBadge');
    const desc = document.getElementById('wsPushStatusDesc');
    const btnAct = document.getElementById('wsBtnActivatePush');
    const btnActText = document.getElementById('wsBtnActivatePushText');
    const notice = document.getElementById('wsPushInsecureNotice');
    const icon = document.getElementById('wsPushIcon');

    if (!badge) return;

    const isSecure = window.isSecureContext || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
    if (!isSecure && notice) {
        notice.classList.remove('d-none');
    }

    if (!('Notification' in window)) {
        badge.className = 'badge rounded-pill px-2 py-1 bg-info-subtle text-info';
        badge.innerHTML = '<i class="fas fa-volume-up me-1"></i> In-App Toast &amp; Suara Aktif';
        if (desc) desc.textContent = 'Notifikasi mengambang (In-App Toast) dan suara chime aktif penuh di browser ini.';
        if (btnAct) btnAct.style.display = 'none';
        return;
    }

    if (Notification.permission === 'granted') {
        badge.className = 'badge rounded-pill px-2 py-1 bg-success-subtle text-success';
        badge.innerHTML = '<i class="fas fa-check-circle me-1"></i> Aktif (Desktop &amp; Toast)';
        if (desc) desc.textContent = 'Notifikasi desktop browser dan chime harmonik aktif saat ada pembaruan.';
        if (btnAct) {
            btnAct.className = 'btn btn-outline-success btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-1';
            btnAct.disabled = true;
            if (btnActText) btnActText.textContent = 'Sudah Aktif';
        }
        if (icon) {
            icon.className = 'fas fa-check-circle text-success';
        }
    } else if (Notification.permission === 'denied') {
        badge.className = 'badge rounded-pill px-2 py-1 bg-danger-subtle text-danger';
        badge.innerHTML = '<i class="fas fa-ban me-1"></i> Diblokir Browser';
        if (desc) desc.textContent = 'Izin notifikasi diblokir. Klik ikon setelan di samping URL browser untuk mengizinkan.';
        if (btnAct) {
            btnAct.className = 'btn btn-outline-secondary btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-1';
            btnAct.disabled = false;
            if (btnActText) btnActText.textContent = 'Cara Buka Blokir';
            btnAct.onclick = function() {
                var guideMsg = '1. Klik ikon setelan / gembok di samping URL browser. 2. Ubah setelan "Notifikasi" menjadi "Izinkan / Allow". 3. Muat ulang halaman ini.';
                if (window.BegawiModal) {
                    window.BegawiModal.info(guideMsg, 'Cara Mengizinkan Notifikasi Browser');
                } else {
                    alert(guideMsg);
                }
            };
        }
    } else {
        badge.className = 'badge rounded-pill px-2 py-1 bg-warning-subtle text-warning-emphasis';
        badge.innerHTML = '<i class="fas fa-bell me-1"></i> Belum Diaktifkan';
        if (desc) desc.textContent = 'Izinkan notifikasi agar browser menampilkan pembaruan kelas, konsultasi, dan event secara seketika.';
        if (btnAct) {
            btnAct.className = 'btn btn-primary btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-1';
            btnAct.disabled = false;
            if (btnActText) btnActText.textContent = 'Aktifkan';
            btnAct.onclick = window.wsActivatePushNotification;
        }
    }
};

window.wsActivatePushNotification = function() {
    if (typeof window.bpRequestPushPermission === 'function') {
        window.bpRequestPushPermission();
    } else if ('Notification' in window) {
        Notification.requestPermission().then(function(perm) {
            window.updateWorkspacePushCard();
            if (perm === 'granted') {
                window.wsTestPushNotification('Notifikasi Desktop Berhasil Diaktifkan!');
            }
        });
    }
};

window.wsTestPushNotification = function(customTitle) {
    if (typeof window.bpTestNotification === 'function') {
        window.bpTestNotification({
            id: Date.now(),
            title: customTitle || 'Uji Coba Notifikasi BegawiPengadaan',
            body: 'Selamat! Audio chime harmonik, floating toast, dan notifikasi native browser berhasil berjalan.',
            fa: 'fas fa-vial text-primary',
            badge: 'bg-primary text-white',
            url: window.location.href
        });
    } else {
        if (window.BegawiModal) {
            window.BegawiModal.success('Notifikasi uji coba berhasil dikirim.', 'Uji Notifikasi');
        } else {
            alert('Notifikasi uji coba terkirim.');
        }
    }
};

window.wsTestBackgroundPushNotification = function() {
    const btn = document.getElementById('wsBtnTestBgPush');
    let secondsLeft = 5;
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Tunggu ${secondsLeft}s...`;
    }

    if (typeof window.bpShowToast === 'function') {
        window.bpShowToast({
            title: 'Hitungan Mundur 5 Detik Dimulai!',
            body: 'Minimalkan browser atau pindah ke aplikasi lain sekarang untuk menguji notifikasi latar belakang.',
            badge: 'bg-warning text-dark',
            fa: 'fas fa-stopwatch text-warning'
        });
    }

    const countdown = setInterval(function() {
        secondsLeft--;
        if (secondsLeft > 0) {
            if (btn) btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Tunggu ${secondsLeft}s...`;
        } else {
            clearInterval(countdown);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = `<i class="fas fa-stopwatch"></i> <span>Uji 5s</span>`;
            }
            window.wsTestPushNotification('Uji Notifikasi Latar Belakang Berhasil!');
        }
    }, 1000);
};

document.addEventListener('DOMContentLoaded', function() {
    window.updateWorkspacePushCard();

    const searchInput = document.getElementById('wsNotifSearchInput');
    const listWrap = document.getElementById('wsNotifList');
    if (searchInput && listWrap) {
        searchInput.addEventListener('input', function() {
            const q = (this.value || '').trim().toLowerCase();
            const items = listWrap.querySelectorAll('.wsp-notif-item');
            let visible = 0;
            items.forEach(function(el) {
                const hay = el.getAttribute('data-search') || '';
                const ok = (q === '' || hay.indexOf(q) !== -1);
                el.style.display = ok ? '' : 'none';
                if (ok) visible++;
            });

            let emptyNotice = listWrap.parentElement.querySelector('.ws-notif-search-empty');
            if (visible === 0 && items.length > 0) {
                if (!emptyNotice) {
                    emptyNotice = document.createElement('div');
                    emptyNotice.className = 'ws-notif-search-empty text-center py-4 text-muted small';
                    emptyNotice.textContent = 'Tidak ada notifikasi yang cocok pada halaman ini.';
                    listWrap.after(emptyNotice);
                }
            } else if (emptyNotice) {
                emptyNotice.remove();
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
