<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$ticket             = $ticket ?? [];
$notes              = $notes ?? [];
$isAdmin            = ! empty($isAdmin);
$threads            = $notes['threads'] ?? [];
$initialAttachments = $notes['attachments'] ?? [];
$logs               = $notes['logs'] ?? [];
$isClosed           = in_array($ticket['status'] ?? '', ['closed', 'archived'], true);

$statusBadge = match ($ticket['status'] ?? '') {
    'unread'        => 'bg-danger-subtle text-danger',
    'waiting_admin' => 'bg-info-subtle text-info-emphasis',
    'in_progress', 'waiting_user' => 'bg-warning-subtle text-warning-emphasis',
    'replied'       => 'bg-success-subtle text-success',
    'closed'        => 'bg-secondary-subtle text-secondary',
    default         => 'bg-light text-secondary',
};
$statusLabel = match ($ticket['status'] ?? '') {
    'unread'        => 'Menunggu Ditelaah',
    'waiting_admin' => 'Tanggapan Terkirim ke Petugas',
    'in_progress'   => 'Sedang Ditelaah Petugas',
    'waiting_user'  => 'Menunggu Balasan Anda',
    'read'          => 'Sudah Dibaca Petugas',
    'replied'       => 'Telah Dibalas Petugas',
    'closed'        => 'Selesai & Ditutup',
    default         => ucfirst((string) ($ticket['status'] ?? 'unread')),
};

$priorityLabel = match ($notes['priority'] ?? 'normal') {
    'urgent' => 'Mendesak',
    'high'   => 'Tinggi',
    'low'    => 'Rendah',
    default  => 'Normal',
};

$stageIndex = match ($ticket['status'] ?? '') {
    'unread'                               => 1,
    'read', 'in_progress', 'waiting_admin' => 2,
    'waiting_user', 'replied'              => 3,
    'closed', 'archived'                   => 4,
    default                                => 1,
};
if (! empty($threads) && $stageIndex < 3) {
    $stageIndex = 3;
}

$senderInitials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $init  = mb_strtoupper(mb_substr($parts[0] ?? 'U', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
    return $init !== '' ? $init : 'U';
};
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($ticket['subject'] ?? 'Ruang Konsultasi') ?></h1>
                <p class="wsp-hero__desc">
                    Tiket <strong class="font-monospace">#<?= esc($ticket['ticket_number'] ?? '-') ?></strong>
                    &middot; <?= esc($ticket['service_category'] ?: 'Umum') ?>
                    &middot; Diajukan <?= ! empty($ticket['created_at']) ? date('d M Y, H:i', strtotime($ticket['created_at'])) . ' WIB' : '-' ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Status <strong><?= esc($statusLabel) ?></strong></span>
                    <span class="wsp-hero__metric">Prioritas <strong><?= esc($priorityLabel) ?></strong></span>
                    <span class="wsp-hero__metric">Pesan <strong><?= count($threads) + 1 ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <?php if (! $isClosed): ?>
                    <form action="<?= route_to('workspace.consultation.resolve', $ticket['ticket_number']) ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="wsp-hero__btn wsp-hero__btn--accent border-0"
                                data-confirm="Apakah Anda yakin konsultasi ini telah selesai dan ingin menutup tiket #<?= esc($ticket['ticket_number']) ?>?"
                                data-title="Tutup Tiket Konsultasi"
                                data-type="success"
                                data-btn-text="Ya, Tandai Selesai">
                            <iconify-icon icon="solar:check-circle-bold-duotone"></iconify-icon>
                            <span>Tandai Selesai</span>
                        </button>
                    </form>
                <?php endif; ?>
                <a href="<?= route_to('workspace.consultation.index') ?>" class="wsp-hero__btn">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Daftar Tiket</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Two-Column Seamless Chat & Detail Sidebar -->
    <div class="wsp-ev-grid">
        <!-- Left Main Column: Room Chat -->
        <div class="wsp-ev-main">
            <section class="wsp-chat-shell">
                <!-- Chat Header -->
                <div class="wsp-chat-head">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <div class="position-relative flex-shrink-0">
                            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center shadow-xs" style="width: 38px; height: 38px; font-size: 15px;">
                                <i class="fas fa-headset"></i>
                            </span>
                            <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-white rounded-circle" title="Layanan Helpdesk Aktif"></span>
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h2 class="h6 fw-bold mb-0" style="color: #082f5c; font-size: 14px;">Room Konsultasi Helpdesk PBJ</h2>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-0.5" style="font-size: 10.5px;">
                                    <?= count($threads) + 1 ?> Pesan
                                </span>
                            </div>
                            <small class="text-muted d-block text-truncate" style="font-size: 11.5px;">
                                Petugas: <strong class="text-dark"><?= esc($notes['assigned_to'] ?: 'Tim Helpdesk Biro PBJ Provinsi Lampung') ?></strong>
                            </small>
                        </div>
                    </div>
                    <span class="badge bg-light text-secondary border rounded-pill px-2 py-1 d-none d-sm-inline-flex align-items-center gap-1" style="font-size: 10.5px;">
                        <i class="fas fa-lock text-success"></i> Tercatat Resmi
                    </span>
                </div>

                <!-- Messages Stream -->
                <div class="wsp-chat-stream" id="wsChatMessagesStream">
                    <div class="text-center">
                        <span class="badge bg-white text-muted border px-3 py-1 rounded-pill" style="font-size: 10.5px; font-weight: 600;">
                            <i class="far fa-calendar-alt me-1"></i>Tiket Dibuka &middot; <?= date('d M Y', strtotime($ticket['created_at'])) ?>
                        </span>
                    </div>

                    <?php
                    $initIsMe   = ! $isAdmin;
                    $initSender = (string) ($ticket['sender_name'] ?? 'Pemohon');
                    ?>
                    <div class="ws-chat-row <?= $initIsMe ? 'ws-chat-row--self' : 'ws-chat-row--other' ?>">
                        <span class="ws-chat-avatar <?= $initIsMe ? 'bg-primary text-white' : 'bg-white text-primary border' ?>" title="<?= esc($initSender) ?>">
                            <?= esc($senderInitials($initSender)) ?>
                        </span>
                        <div class="ws-chat-bubble">
                            <div class="ws-chat-meta">
                                <strong><?= esc($initSender) ?><?= $initIsMe ? ' (Anda)' : '' ?></strong>
                                <span class="badge <?= $initIsMe ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' ?>" style="font-size: 9.5px;">Tiket Awal</span>
                            </div>
                            <div style="white-space: pre-wrap;"><?= esc($ticket['message']) ?></div>

                            <?php if (! empty($initialAttachments)): ?>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php foreach ($initialAttachments as $att): ?>
                                        <a href="<?= esc($att['url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer" class="ws-chat-attachment">
                                            <i class="fas fa-paperclip"></i>
                                            <span><?= esc($att['name'] ?? 'Lampiran') ?></span>
                                            <?php if (! empty($att['size_human'])): ?>
                                                <small class="opacity-75">(<?= esc($att['size_human']) ?>)</small>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="ws-chat-time">
                                <span><?= date('H:i', strtotime($ticket['created_at'])) ?> WIB</span>
                            </div>
                        </div>
                    </div>

                    <?php if (! empty($threads)): ?>
                        <?php foreach ($threads as $th): ?>
                            <?php
                            $isThAdmin     = ($th['sender_type'] ?? '') === 'administrator';
                            $isInternal    = ($th['channel'] ?? 'portal') === 'internal';
                            $bubbleIsMe    = ($isAdmin && $isThAdmin) || (! $isAdmin && ! $isThAdmin);
                            $thSender      = (string) ($th['sender_name'] ?? ($isThAdmin ? 'Helpdesk PBJ' : 'Pemohon'));
                            $thAttachments = is_array($th['attachments'] ?? null) ? $th['attachments'] : [];
                            ?>
                            <div class="ws-chat-row <?= $bubbleIsMe ? 'ws-chat-row--self' : 'ws-chat-row--other' ?>">
                                <span class="ws-chat-avatar <?= $isThAdmin ? 'bg-info-subtle text-info-emphasis border' : ($bubbleIsMe ? 'bg-primary text-white' : 'bg-white text-dark border') ?>" title="<?= esc($thSender) ?>">
                                    <?php if ($isThAdmin): ?>
                                        <i class="fas fa-headset"></i>
                                    <?php else: ?>
                                        <?= esc($senderInitials($thSender)) ?>
                                    <?php endif; ?>
                                </span>
                                <div class="ws-chat-bubble <?= $isInternal ? 'wsp-chat-bubble--internal' : '' ?>">
                                    <div class="ws-chat-meta">
                                        <strong><?= esc($thSender) ?><?= $bubbleIsMe ? ' (Anda)' : '' ?></strong>
                                        <?php if ($isThAdmin): ?>
                                            <span class="badge <?= $bubbleIsMe ? 'bg-white text-primary' : 'bg-primary text-white' ?>" style="font-size: 9.5px;">
                                                <?= $isInternal ? 'Internal' : 'Helpdesk Resmi' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="white-space: pre-wrap;"><?= esc($th['message']) ?></div>

                                    <?php if (! empty($thAttachments)): ?>
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            <?php foreach ($thAttachments as $att): ?>
                                                <a href="<?= esc($att['url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer" class="ws-chat-attachment">
                                                    <i class="fas fa-file-download"></i>
                                                    <span><?= esc($att['name'] ?? 'Lampiran') ?></span>
                                                    <?php if (! empty($att['size_human'])): ?>
                                                        <small class="opacity-75">(<?= esc($att['size_human']) ?>)</small>
                                                    <?php endif; ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="ws-chat-time">
                                        <span><?= date('d/m H:i', strtotime($th['created_at'])) ?> WIB</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center my-2">
                            <span class="badge bg-white text-muted border px-3 py-2 rounded-pill fw-normal" style="font-size: 11.5px;">
                                <i class="fas fa-hourglass-half text-warning me-1"></i>
                                Tiket sedang dalam antrean telaah Tim Helpdesk PBJ. Anda tetap dapat mengirim detail tambahan di bawah.
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Composer -->
                <div class="wsp-chat-composer">
                    <?php if ($isClosed && ! $isAdmin): ?>
                        <div class="p-3 rounded-3 bg-light border text-center">
                            <div class="d-inline-flex align-items-center gap-2 text-secondary fw-bold small mb-1">
                                <i class="fas fa-lock"></i>
                                <span>Tiket Konsultasi Telah Selesai &amp; Ditutup</span>
                            </div>
                            <p class="text-muted mb-2" style="font-size: 11.5px;">
                                Seluruh percakapan tersimpan sebagai arsip resmi. Jika memiliki topik baru, silakan buat tiket baru.
                            </p>
                            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                                <button type="button" class="btn btn-sm btn-warning text-dark rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#modalSurveyKepuasan">
                                    <i class="fas fa-star me-1"></i> Penilaian Layanan (IKM)
                                </button>
                                <a href="<?= route_to('workspace.consultation.index') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                    <i class="fas fa-plus-circle me-1"></i> Buat Tiket Baru
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php if ($isClosed && $isAdmin): ?>
                            <div class="alert alert-warning py-1 px-3 rounded-3 small mb-2">
                                <i class="fas fa-info-circle me-1"></i> <strong>Mode Petugas:</strong> Tiket berstatus ditutup, Anda tetap dapat mengirim balasan tambahan.
                            </div>
                        <?php endif; ?>

                        <form action="<?= route_to('workspace.consultation.reply', $ticket['ticket_number']) ?>" method="post" enctype="multipart/form-data" id="wsChatReplyForm">
                            <?= csrf_field() ?>

                            <div id="wsAttachmentPreview" class="d-none mb-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill d-inline-flex align-items-center gap-2 small">
                                    <i class="fas fa-paperclip"></i>
                                    <span id="wsAttachmentFileName">berkas.pdf</span>
                                    <button type="button" class="btn-close" style="font-size: 0.6rem;" id="wsClearAttachmentBtn" aria-label="Hapus lampiran"></button>
                                </span>
                            </div>

                            <textarea name="reply_message" id="wsReplyTextarea" class="form-control rounded-3 mb-2" rows="2" placeholder="Ketik balasan atau klarifikasi lanjutan... (Ctrl+Enter kirim)"></textarea>

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <label for="wsChatAttachmentInput" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold mb-0" style="cursor: pointer;" title="Lampirkan PDF, Office, Gambar, atau ZIP">
                                        <i class="fas fa-paperclip text-primary me-1"></i> Lampirkan
                                    </label>
                                    <input type="file" name="attachment" id="wsChatAttachmentInput" class="d-none" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip,.rar">
                                    <small class="text-muted d-none d-sm-inline" style="font-size: 11px;">Notifikasi dikirim otomatis ke penerima</small>
                                </div>

                                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">
                                    <i class="fas fa-paper-plane me-1"></i> Kirim Pesan
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Right Sticky Sidebar: Tabbed Roadmap/Log & Metadata -->
        <aside class="wsp-ev-side">
            <!-- Panel 1: Roadmap & Log Tabs -->
            <div class="wsp-panel">
                <div class="wsp-chat-tabs" role="tablist">
                    <button type="button" class="active" data-side-tab="roadmap">Roadmap</button>
                    <button type="button" data-side-tab="logs">Log (<?= count($logs) ?>)</button>
                </div>

                <!-- Pane Roadmap -->
                <div data-side-pane="roadmap">
                    <?php
                    $roadmapStages = [
                        1 => ['title' => 'Tiket Diterima', 'desc' => 'Nomor #' . ($ticket['ticket_number'] ?? ''), 'time' => date('d/m H:i', strtotime($ticket['created_at'])) . ' WIB', 'icon' => 'fa-file-signature'],
                        2 => ['title' => 'Telaah Petugas', 'desc' => $notes['assigned_to'] ?: 'Menunggu tim Helpdesk PBJ', 'time' => $stageIndex >= 2 ? 'Diproses' : 'Antrean', 'icon' => 'fa-user-shield'],
                        3 => ['title' => 'Diskusi Aktif', 'desc' => count($threads) . ' balasan percakapan', 'time' => ! empty($ticket['replied_at']) ? date('d/m H:i', strtotime($ticket['replied_at'])) . ' WIB' : ($stageIndex >= 3 ? 'Aktif' : 'Menunggu'), 'icon' => 'fa-comments'],
                        4 => ['title' => 'Selesai / Ditutup', 'desc' => $isClosed ? 'Konsultasi diarsipkan' : 'Menunggu penyelesaian', 'time' => $isClosed ? date('d/m H:i', strtotime($ticket['updated_at'])) . ' WIB' : 'Tahap Akhir', 'icon' => 'fa-check-double'],
                    ];
                    ?>
                    <div class="wsp-prof-timeline">
                        <?php foreach ($roadmapStages as $idx => $st): ?>
                            <?php
                            $isDone   = ($idx < $stageIndex || ($idx === 4 && $isClosed));
                            $isActive = (! $isDone && $idx === $stageIndex);
                            $dotCls   = $isDone ? 'bg-success-subtle text-success' : ($isActive ? 'bg-primary text-white' : 'bg-light text-muted border');
                            ?>
                            <div class="wsp-prof-timeline__item">
                                <span class="wsp-prof-timeline__dot <?= $dotCls ?>">
                                    <i class="fas <?= $isDone ? 'fa-check' : $st['icon'] ?>"></i>
                                </span>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex align-items-center justify-content-between gap-1">
                                        <strong class="text-dark" style="font-size: 12px;"><?= $idx ?>. <?= esc($st['title']) ?></strong>
                                        <span class="text-muted" style="font-size: 10px;"><?= esc($st['time']) ?></span>
                                    </div>
                                    <p class="text-muted mb-0 text-truncate" style="font-size: 11px;"><?= esc($st['desc']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Pane Log -->
                <div class="d-none" data-side-pane="logs">
                    <?php if ($logs === []): ?>
                        <p class="text-muted small text-center py-3 mb-0">Belum ada catatan log aktivitas.</p>
                    <?php else: ?>
                        <div class="wsp-prof-timeline" style="max-height: 290px; overflow-y: auto;">
                            <?php foreach (array_reverse($logs) as $logIdx => $log): ?>
                                <div class="wsp-prof-timeline__item">
                                    <span class="wsp-prof-timeline__dot <?= $logIdx === 0 ? 'bg-primary text-white' : 'bg-success-subtle text-success' ?>">
                                        <i class="fas <?= ($log['actor_role'] ?? '') === 'administrator' ? 'fa-user-tie' : 'fa-check' ?>"></i>
                                    </span>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center gap-1">
                                            <strong class="text-dark" style="font-size: 11.5px;"><?= esc($log['action'] ?? 'Aktivitas') ?></strong>
                                            <span class="text-muted" style="font-size: 10px;"><?= ! empty($log['time']) ? date('d/m H:i', strtotime($log['time'])) : '' ?></span>
                                        </div>
                                        <?php if (! empty($log['detail'])): ?>
                                            <p class="text-muted mb-0" style="font-size: 11px; line-height: 1.35;"><?= esc($log['detail']) ?></p>
                                        <?php endif; ?>
                                        <small class="text-secondary" style="font-size: 10px;"><?= esc($log['actor'] ?? 'Sistem') ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Panel 2: Metadata & Hotline -->
            <div class="wsp-panel">
                <h2 class="wsp-panel__title mb-2" style="font-size: 14px;">Detail Tiket</h2>
                <div class="mb-3">
                    <div class="wsp-prof-kv">
                        <span class="text-muted">Status</span>
                        <span class="badge <?= $statusBadge ?> rounded-pill px-2 py-0.5" style="font-size: 10.5px;"><?= esc($statusLabel) ?></span>
                    </div>
                    <div class="wsp-prof-kv">
                        <span class="text-muted">Pemohon</span>
                        <strong class="text-dark text-truncate" style="max-width: 170px;"><?= esc($ticket['sender_name'] ?? '-') ?></strong>
                    </div>
                    <div class="wsp-prof-kv">
                        <span class="text-muted">Email</span>
                        <span class="text-dark text-truncate" style="max-width: 170px;" title="<?= esc($ticket['sender_email'] ?? '') ?>"><?= esc($ticket['sender_email'] ?? '-') ?></span>
                    </div>
                    <?php if (! empty($ticket['sender_phone'])): ?>
                        <div class="wsp-prof-kv">
                            <span class="text-muted">WhatsApp</span>
                            <span class="text-dark"><?= esc($ticket['sender_phone']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <a href="https://wa.me/6285117779783" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm w-100 rounded-pill fw-bold">
                    <i class="fab fa-whatsapp me-1"></i> Hotline WhatsApp PBJ
                </a>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const stream = document.getElementById('wsChatMessagesStream');
    if (stream) {
        stream.scrollTop = stream.scrollHeight;
    }

    document.querySelectorAll('[data-side-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = this.getAttribute('data-side-tab');
            document.querySelectorAll('[data-side-tab]').forEach(function (b) {
                b.classList.toggle('active', b.getAttribute('data-side-tab') === target);
            });
            document.querySelectorAll('[data-side-pane]').forEach(function (p) {
                p.classList.toggle('d-none', p.getAttribute('data-side-pane') !== target);
            });
        });
    });

    const fileInput = document.getElementById('wsChatAttachmentInput');
    const previewWrap = document.getElementById('wsAttachmentPreview');
    const fileNameEl = document.getElementById('wsAttachmentFileName');
    const clearBtn = document.getElementById('wsClearAttachmentBtn');

    if (fileInput && previewWrap && fileNameEl) {
        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files.length > 0) {
                const f = fileInput.files[0];
                const sizeKB = Math.max(1, Math.round(f.size / 1024));
                fileNameEl.textContent = f.name + ' (' + (sizeKB > 1024 ? (sizeKB / 1024).toFixed(1) + ' MB' : sizeKB + ' KB') + ')';
                previewWrap.classList.remove('d-none');
            } else {
                previewWrap.classList.add('d-none');
            }
        });
    }

    if (clearBtn && fileInput && previewWrap) {
        clearBtn.addEventListener('click', function () {
            fileInput.value = '';
            previewWrap.classList.add('d-none');
        });
    }

    const textarea = document.getElementById('wsReplyTextarea');
    const form = document.getElementById('wsChatReplyForm');
    if (textarea && form) {
        textarea.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                form.submit();
            }
        });
    }

    <?php if (session()->getFlashdata('show_survey_modal')): ?>
    const surveyModalEl = document.getElementById('modalSurveyKepuasan');
    if (surveyModalEl && window.bootstrap) {
        setTimeout(function () {
            const sm = bootstrap.Modal.getOrCreateInstance(surveyModalEl);
            sm.show();
        }, 500);
    }
    <?php endif; ?>
});
</script>
<?= $this->endSection() ?>
