<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$tickets      = $tickets ?? [];
$totalTickets = (int) ($totalTickets ?? count($tickets));
$activeCount  = (int) ($activeCount ?? 0);
$repliedCount = (int) ($repliedCount ?? 0);
$categories   = $categories ?? [];

$activeTickets  = [];
$repliedTickets = [];
foreach ($tickets as $tk) {
    $st = (string) ($tk['status'] ?? '');
    if (in_array($st, ['unread', 'read', 'in_progress', 'waiting_admin', 'waiting_user'], true)) {
        $activeTickets[] = $tk;
    }
    if (in_array($st, ['replied', 'closed'], true)) {
        $repliedTickets[] = $tk;
    }
}

$renderTicketCard = static function (array $t): string {
    $status = (string) ($t['status'] ?? 'unread');
    $badgeClass = match ($status) {
        'unread'        => 'bg-danger-subtle text-danger',
        'waiting_admin' => 'bg-info-subtle text-info-emphasis',
        'in_progress', 'waiting_user' => 'bg-warning-subtle text-warning-emphasis',
        'replied'       => 'bg-success-subtle text-success',
        'closed'        => 'bg-secondary-subtle text-secondary',
        default         => 'bg-light text-secondary',
    };
    $statusLabel = match ($status) {
        'unread'        => 'Menunggu Telaah',
        'waiting_admin' => 'Menunggu Petugas',
        'in_progress'   => 'Ditelaah Petugas',
        'waiting_user'  => 'Menunggu Anda',
        'read'          => 'Sudah Dibaca',
        'replied'       => 'Telah Dibalas',
        'closed'        => 'Selesai',
        default         => ucfirst($status),
    };
    $cardMod = match ($status) {
        'replied', 'closed'           => 'wsp-task-card wsp-task-card--done',
        'unread'                      => 'wsp-task-card wsp-task-card--danger',
        'waiting_user', 'in_progress' => 'wsp-task-card wsp-task-card--warn',
        default                       => 'wsp-task-card',
    };

    $hasAtt     = ! empty($t['parsed_notes']['attachments']);
    $chatCount  = (int) ($t['threads_count'] ?? 0);
    $catName    = (string) ($t['service_category'] ?: 'Umum');
    $ts         = ! empty($t['updated_at']) ? (int) strtotime((string) $t['updated_at']) : (! empty($t['created_at']) ? (int) strtotime((string) $t['created_at']) : 0);
    $detailUrl  = route_to('workspace.consultation.detail', $t['ticket_number']);
    $searchBlob = strtolower(trim(($t['ticket_number'] ?? '') . ' ' . ($t['subject'] ?? '') . ' ' . $catName . ' ' . ($t['message'] ?? '')));

    ob_start();
    ?>
    <article class="<?= $cardMod ?> ws-paginated-item ws-konsul-card-item"
             data-search="<?= esc($searchBlob) ?>"
             data-category="<?= esc(strtolower($catName)) ?>"
             data-ts="<?= $ts ?>"
             data-name="<?= esc($t['subject'] ?? '') ?>">
        <div class="min-w-0">
            <div class="wsp-task-card__head mb-2">
                <a href="<?= $detailUrl ?>" class="wsp-task-card__badge bg-light text-primary border font-monospace text-decoration-none">
                    #<?= esc($t['ticket_number']) ?>
                </a>
                <span class="wsp-task-card__badge <?= $badgeClass ?>">
                    <?= esc($statusLabel) ?>
                </span>
            </div>

            <div class="wsp-task-card__class" title="<?= esc($catName) ?>">
                <?= esc($catName) ?>
            </div>

            <h2 class="wsp-task-card__title">
                <a href="<?= $detailUrl ?>" class="text-decoration-none text-reset"><?= esc($t['subject']) ?></a>
            </h2>

            <?php if (! empty($t['message'])): ?>
                <p class="wsp-task-card__desc"><?= esc(mb_strimwidth((string) $t['message'], 0, 95, '...')) ?></p>
            <?php endif; ?>
        </div>

        <div class="wsp-task-card__foot">
            <div class="wsp-task-card__meta">
                <span>
                    <i class="far fa-clock me-1"></i><?= ! empty($t['created_at']) ? esc(date('d M y', strtotime($t['created_at']))) : '-' ?>
                </span>
                <span class="d-inline-flex align-items-center gap-2">
                    <?php if ($hasAtt): ?>
                        <i class="fas fa-paperclip text-secondary" title="Memiliki Lampiran"></i>
                    <?php endif; ?>
                    <strong class="text-primary">
                        <i class="fas fa-comment-dots me-1"></i><?= $chatCount + 1 ?>
                    </strong>
                </span>
            </div>

            <a href="<?= $detailUrl ?>" class="btn <?= in_array($status, ['waiting_user', 'unread'], true) ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm w-100">
                <i class="fas fa-comments me-1"></i> Buka Room Chat
            </a>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
};
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Konsultasi &amp; Tiket Saya</h1>
                <p class="wsp-hero__desc">
                    Layanan helpdesk &amp; room chat dua arah bersama Tim Helpdesk PBJ Biro Pengadaan Provinsi Lampung.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Total Tiket <strong><?= number_format($totalTickets) ?></strong></span>
                    <span class="wsp-hero__metric">Aktif / Ditelaah <strong><?= number_format($activeCount) ?></strong></span>
                    <span class="wsp-hero__metric">Terbalas &amp; Selesai <strong><?= number_format($repliedCount) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <button type="button" class="wsp-hero__btn wsp-hero__btn--accent border-0" data-bs-toggle="modal" data-bs-target="#modalNewTicket">
                    <iconify-icon icon="solar:add-circle-bold-duotone"></iconify-icon>
                    <span>Buat Tiket Baru</span>
                </button>
            </div>
        </div>
    </section>

    <!-- 2. Unified Single Toolbar -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs" id="konsulTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-semua-kn-btn" data-bs-toggle="tab" data-bs-target="#tab-semua-kn" type="button" role="tab">
                    <iconify-icon icon="solar:widget-2-bold-duotone"></iconify-icon>
                    <span>Semua Tiket</span>
                    <span class="wsp-tab-count"><?= count($tickets) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-aktif-kn-btn" data-bs-toggle="tab" data-bs-target="#tab-aktif-kn" type="button" role="tab">
                    <iconify-icon icon="solar:hourglass-bold-duotone"></iconify-icon>
                    <span>Aktif / Ditelaah</span>
                    <span class="wsp-tab-count"><?= count($activeTickets) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-selesai-kn-btn" data-bs-toggle="tab" data-bs-target="#tab-selesai-kn" type="button" role="tab">
                    <iconify-icon icon="solar:check-circle-bold-duotone"></iconify-icon>
                    <span>Terbalas &amp; Selesai</span>
                    <span class="wsp-tab-count"><?= count($repliedTickets) ?></span>
                </button>
            </li>
        </ul>

        <div class="wsp-unified-bar__filters">
            <div class="wsp-search-wrap">
                <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                <input type="text" id="wsKonsulSearchInput" class="form-control" placeholder="Cari no. tiket, subjek, atau pesan...">
            </div>
            <select id="wsKonsulCatSelect" class="form-select wsp-sort-select" aria-label="Filter kategori layanan">
                <option value="all" selected>Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= esc(strtolower((string) $cat)) ?>"><?= esc($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="wsKonsulSortSelect" class="form-select wsp-sort-select" aria-label="Urutkan tiket">
                <option value="latest-desc" selected>Terbaru</option>
                <option value="oldest-asc">Terlama</option>
                <option value="name-asc">Subjek (A-Z)</option>
            </select>
        </div>
    </div>

    <!-- 3. Tab Panes -->
    <div class="tab-content" id="konsulTabContent">
        <div class="tab-pane fade show active" id="tab-semua-kn" role="tabpanel">
            <?php if ($tickets === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 44px; color: #0c5aa6;">
                        <iconify-icon icon="solar:chat-round-dots-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Tiket Konsultasi</h2>
                    <p class="text-muted small mx-auto mb-3" style="max-width: 460px;">
                        Ajukan pertanyaan terkait pengadaan barang dan jasa untuk memulai sesi Room Chat bersama tim Helpdesk.
                    </p>
                    <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalNewTicket">
                        <i class="fas fa-plus-circle me-1"></i> Ajukan Konsultasi Baru
                    </button>
                </div>
            <?php else: ?>
                <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($tickets as $t): ?>
                        <?= $renderTicketCard($t) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-aktif-kn" role="tabpanel">
            <?php if ($activeTickets === []): ?>
                <div class="wsp-empty-state">
                    <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Tiket Aktif</h2>
                    <p class="text-muted small mb-0">Seluruh tiket konsultasi Anda sudah ditanggapi atau ditutup.</p>
                </div>
            <?php else: ?>
                <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($activeTickets as $t): ?>
                        <?= $renderTicketCard($t) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-selesai-kn" role="tabpanel">
            <?php if ($repliedTickets === []): ?>
                <div class="wsp-empty-state">
                    <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Belum Ada Tiket Terbalas / Selesai</h2>
                    <p class="text-muted small mb-0">Tiket yang telah dibalas petugas atau ditandai selesai akan tersimpan di sini.</p>
                </div>
            <?php else: ?>
                <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($repliedTickets as $t): ?>
                        <?= $renderTicketCard($t) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Buat Tiket Konsultasi Baru -->
<div class="modal fade" id="modalNewTicket" tabindex="-1" aria-labelledby="modalNewTicketLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="<?= route_to('workspace.consultation.store') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header ws-modal-head--navy p-3 px-4">
                    <div>
                        <h5 class="modal-title h6 fw-bold mb-0" id="modalNewTicketLabel">
                            <i class="fas fa-comments text-warning me-2"></i>Formulir Konsultasi Pengadaan Baru
                        </h5>
                        <small class="text-white-50">Ajukan pertanyaan langsung ke Room Chat Helpdesk PBJ Biro Pengadaan Provinsi Lampung.</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 px-3 rounded-3 small mb-3">
                        <i class="fas fa-info-circle me-1"></i> Akun pengaju: <strong><?= esc(session()->get('name') ?: session()->get('username')) ?></strong> (<?= esc(session()->get('email')) ?>).
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">Kategori Layanan <span class="text-danger">*</span></label>
                            <select name="service_type" class="form-select rounded-3" required>
                                <option value="" disabled selected>Pilih Kategori Permohonan...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= esc($cat) ?>"><?= esc($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">No. WhatsApp / Telepon</label>
                            <input type="text" name="phone" class="form-control rounded-3" placeholder="Contoh: 081234567890" value="<?= esc(session()->get('phone') ?? '') ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small text-dark">Subjek / Pokok Pertanyaan <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control rounded-3" placeholder="Contoh: Klarifikasi Metode E-Purchasing Paket Peralatan" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small text-dark">Uraian Pertanyaan <span class="text-danger">*</span></label>
                            <textarea name="message" class="form-control rounded-3" rows="4" placeholder="Tuliskan pokok persoalan atau pertanyaan yang ingin dikonsultasikan (min. 10 karakter)..." required></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small text-dark">Lampiran Dokumen / Gambar (Opsional)</label>
                            <input type="file" name="attachment" class="form-control rounded-3" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip">
                            <small class="text-muted" style="font-size: 11px;">Format: PDF, Word, Excel, PowerPoint, JPG/PNG, WebP, ZIP/RAR (Maks. 5 MB).</small>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top p-3 px-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="fas fa-paper-plane me-1"></i> Buat Tiket &amp; Buka Room Chat
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('wsKonsulSearchInput');
    var catSelect = document.getElementById('wsKonsulCatSelect');
    var sortSelect = document.getElementById('wsKonsulSortSelect');
    var tabContent = document.getElementById('konsulTabContent');

    var currentSearch = '';
    var currentCat = 'all';
    var currentSort = 'latest-desc';

    function applyKonsulFilter() {
        var pane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!pane) return;
        var items = pane.querySelectorAll('.ws-konsul-card-item');
        var ctrl = pane.querySelector('.ws-pagination-controls');
        if (!items.length) return;

        var isFiltering = (currentSearch !== '' || currentCat !== 'all');
        if (!isFiltering && ctrl) {
            ctrl.style.display = '';
            var activeBtn = ctrl.querySelector('.ws-page-btn.active') || ctrl.querySelector('.ws-page-nav span .ws-page-btn');
            if (activeBtn) {
                items.forEach(function (el) { el.classList.remove('d-none'); });
                activeBtn.click();
            }
            var oldEmpty = pane.querySelector('.ws-filter-empty-alert');
            if (oldEmpty) oldEmpty.remove();
            return;
        }

        if (isFiltering && ctrl) ctrl.style.display = 'none';

        var visible = 0;
        items.forEach(function (el) {
            var hay = (el.getAttribute('data-search') || '').toLowerCase();
            var cat = (el.getAttribute('data-category') || '').toLowerCase();
            var okSearch = currentSearch === '' || hay.indexOf(currentSearch) !== -1;
            var okCat = currentCat === 'all' || cat === currentCat;
            if (okSearch && okCat) {
                el.classList.remove('d-none');
                el.style.display = '';
                visible++;
            } else {
                el.classList.add('d-none');
                el.style.display = 'none';
            }
        });

        var emptyAlert = pane.querySelector('.ws-filter-empty-alert');
        if (visible === 0) {
            if (!emptyAlert) {
                emptyAlert = document.createElement('div');
                emptyAlert.className = 'ws-filter-empty-alert wsp-empty-state mt-2';
                emptyAlert.innerHTML = '<h3 class="h6 fw-bold mb-1" style="color:#082f5c;">Tidak Ada Tiket yang Cocok</h3><p class="text-muted small mb-0">Ubah kata kunci pencarian atau filter kategori.</p>';
                pane.appendChild(emptyAlert);
            }
        } else if (emptyAlert) {
            emptyAlert.remove();
        }
    }

    function sortKonsul() {
        var pane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!pane) return;
        var items = Array.prototype.slice.call(pane.querySelectorAll('.ws-konsul-card-item'));
        if (items.length < 2) return;
        var grid = items[0].parentElement;
        if (!grid) return;

        items.sort(function (a, b) {
            if (currentSort === 'oldest-asc') {
                return parseInt(a.getAttribute('data-ts') || '0', 10) - parseInt(b.getAttribute('data-ts') || '0', 10);
            }
            if (currentSort === 'name-asc') {
                return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
            }
            return parseInt(b.getAttribute('data-ts') || '0', 10) - parseInt(a.getAttribute('data-ts') || '0', 10);
        });

        items.forEach(function (el) { grid.appendChild(el); });
        grid.dispatchEvent(new CustomEvent('ws:refresh-order'));
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearch = (this.value || '').trim().toLowerCase();
            applyKonsulFilter();
        });
    }
    if (catSelect) {
        catSelect.addEventListener('change', function () {
            currentCat = this.value || 'all';
            applyKonsulFilter();
        });
    }
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            currentSort = this.value || 'latest-desc';
            sortKonsul();
            applyKonsulFilter();
        });
    }
    document.querySelectorAll('#konsulTab button[data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            sortKonsul();
            applyKonsulFilter();
        });
    });
});
</script>
<?= $this->endSection() ?>
