<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$activeTab     = (string) ($activeTab ?? 'general');
$activeSubType = (string) ($activeSubType ?? '');
$tabs          = (array) ($tabs ?? []);
$otherSubtypes = (array) ($otherSubtypes ?? []);
$items         = (array) ($items ?? []);
$counts        = (array) ($counts ?? []);
$otherCounts   = (array) ($otherCounts ?? []);
$diagnostics   = (array) ($diagnostics ?? []);
$diagTotal     = (int) ($diagnostics['total'] ?? 0);

$hubUrl = static function (string $tabKey, string $subKey = ''): string {
    $base   = route_to('workspace.admin.approval-hub');
    $params = [];
    if ($tabKey !== '' && $tabKey !== 'general') {
        $params['tab'] = $tabKey;
    }
    if ($tabKey === 'others' && $subKey !== '') {
        $params['subtype'] = $subKey;
    }
    return $params !== [] ? ($base . '?' . http_build_query($params)) : $base;
};

$fmtRel = static function (string $raw): string {
    $ts = strtotime($raw);
    if (! $ts) {
        return '-';
    }
    $diff = time() - $ts;
    if ($diff < 60) return 'Baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' mnt lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
    return date('d M Y', $ts);
};

$toneIcoMap = [
    'primary' => 'is-sky',
    'indigo'  => 'is-indigo',
    'amber'   => 'is-amber',
    'emerald' => 'is-emerald',
    'sky'     => 'is-sky',
    'rose'    => 'is-rose',
];
?>

<style>
    .ws-ah-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .ws-ah-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 10px;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        background: #f8fafc;
        color: #334155;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
        transition: all .15s ease;
    }
    .ws-ah-tab:hover {
        background: #eff6ff;
        color: #0c4d91;
        border-color: #bfdbfe;
    }
    .ws-ah-tab.is-active {
        background: #0c4d91;
        color: #fff;
        border-color: #0c4d91;
        box-shadow: 0 4px 12px rgba(12, 77, 145, .18);
    }
    .ws-ah-tab .badge {
        font-size: 0.7rem;
        padding: 2px 7px;
    }
    .ws-ah-inspect-btn {
        cursor: pointer;
        text-decoration: none !important;
        transition: color .15s ease;
    }
    .ws-ah-inspect-btn:hover {
        color: #0c4d91 !important;
        text-decoration: underline !important;
    }
    @media (max-width: 767.98px) {
        .ws-ah-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            padding-bottom: 4px;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .ws-ah-tabs::-webkit-scrollbar { display: none; }
    }
</style>

<!-- 1. EXECUTIVE KPI STRIP (KLIK LANGSUNG PINDAH TAB) -->
<div class="wsh-kpi-grid wsh-kpi-grid--compact mb-3">
    <?php foreach ($tabs as $tKey => $tMeta):
        $cnt = (int) ($counts[$tKey] ?? 0);
        $icoTone = $toneIcoMap[$tMeta['tone'] ?? 'primary'] ?? 'is-sky';
    ?>
        <a href="<?= esc($hubUrl($tKey), 'attr') ?>"
           class="wsh-kpi-card text-decoration-none <?= ($tKey === 'general' && $cnt > 0) ? 'is-alert' : '' ?> <?= $activeTab === $tKey ? 'border-primary shadow-sm' : '' ?>">
            <div class="wsh-kpi-card__ico <?= esc($icoTone, 'attr') ?>">
                <iconify-icon icon="<?= esc($tMeta['icon'], 'attr') ?>"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label"><?= esc($tMeta['label']) ?></span>
                <div class="wsh-kpi-card__val"><?= number_format($cnt) ?></div>
                <span class="wsh-kpi-card__sub"><?= $cnt > 0 ? 'menunggu proses' : 'semua selesai' ?></span>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<!-- 2. BARIS TAB JENIS APPROVAL + INFO WAITING-ONLY -->
<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:shield-check-bold-duotone" style="color:#0c5aa6; font-size:20px;"></iconify-icon>
                <span>Approval Hub Terpadu &mdash; Antrean Menunggu (Waiting Approval)</span>
            </h2>
            <p class="small text-muted mb-0 mt-1">
                Klik <strong>nama pemohon</strong> untuk membuka profil akun lengkap beserta detail permohonan approval. Item yang telah disetujui, ditolak, atau diminta revisi otomatis keluar dari daftar.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form action="<?= route_to('workspace.admin.approval-hub.normalize') ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="return_tab" value="<?= esc($activeTab, 'attr') ?>">
                <input type="hidden" name="return_subtype" value="<?= esc($activeSubType, 'attr') ?>">
                <button type="submit"
                        class="btn btn-sm <?= $diagTotal > 0 ? 'btn-warning text-dark' : 'btn-outline-secondary' ?> rounded-3 px-3 fw-semibold"
                        data-confirm="Cek kecocokan seluruh pengajuan Peran Pengadaan PBJ (Verifikasi Peran PBJ) &amp; antrean approval terhadap user aktif. Data dummy/yatim yang user-nya tidak ditemukan (<?= $diagTotal ?> terdeteksi) akan dihapus permanen. Lanjutkan?"
                        data-title="Normalisasi &amp; Bersihkan Data Dummy"
                        data-type="warning"
                        data-btn-text="Normalisasi &amp; Bersihkan">
                    <i class="fas fa-broom me-1"></i> Normalisasi &amp; Bersihkan Dummy
                    <?php if ($diagTotal > 0): ?>
                        <span class="badge bg-danger text-white rounded-pill ms-1"><?= number_format($diagTotal) ?></span>
                    <?php endif; ?>
                </button>
            </form>
            <a href="<?= esc($hubUrl($activeTab, $activeSubType), 'attr') ?>" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold">
                <i class="fas fa-sync-alt me-1"></i> Muat Ulang Antrean
            </a>
        </div>
    </div>

    <nav class="ws-ah-tabs" aria-label="Filter Jenis Approval">
        <?php foreach ($tabs as $tKey => $tMeta):
            $cnt      = (int) ($counts[$tKey] ?? 0);
            $isActive = ($activeTab === $tKey);
        ?>
            <a href="<?= esc($hubUrl($tKey), 'attr') ?>" class="ws-ah-tab <?= $isActive ? 'is-active' : '' ?>">
                <iconify-icon icon="<?= esc($tMeta['icon'], 'attr') ?>" style="font-size:15px;"></iconify-icon>
                <span><?= esc($tMeta['label']) ?></span>
                <span class="badge rounded-pill <?= $isActive ? 'bg-white text-primary' : ($cnt > 0 ? 'bg-warning text-dark' : 'bg-light text-muted border') ?>">
                    <?= number_format($cnt) ?>
                </span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($activeTab === 'others'): ?>
        <div class="d-flex flex-wrap align-items-center gap-1 mt-3 pt-2 border-top">
            <span class="small text-muted fw-semibold me-1">Sub-jenis Lainnya:</span>
            <a href="<?= esc($hubUrl('others', ''), 'attr') ?>"
               class="btn btn-xs <?= $activeSubType === '' ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-2 py-1" style="font-size:0.74rem;">
                Semua Lainnya (<?= (int) ($counts['others'] ?? 0) ?>)
            </a>
            <?php foreach ($otherSubtypes as $subKey => $subLabel):
                $sCnt = (int) ($otherCounts[$subKey] ?? 0);
            ?>
                <a href="<?= esc($hubUrl('others', $subKey), 'attr') ?>"
                   class="btn btn-xs <?= $activeSubType === $subKey ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-2 py-1" style="font-size:0.74rem;">
                    <?= esc($subLabel) ?> (<?= $sCnt ?>)
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- 3. PANEL DAFTAR ANTREAN WAITING APPROVAL -->
<div class="wsh-panel p-3">
    <?php if ($items === []): ?>
        <div class="text-center py-5">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width:64px;height:64px;">
                <iconify-icon icon="solar:check-circle-bold-duotone" style="font-size:34px;"></iconify-icon>
            </div>
            <h3 class="h6 fw-bold text-navy mb-1">Tidak Ada Antrean Menunggu Persetujuan</h3>
            <p class="small text-muted mb-3">Seluruh permohonan pada tab <strong><?= esc($tabs[$activeTab]['label'] ?? 'ini') ?></strong> telah selesai ditindaklanjuti.</p>
            <?php if ($activeTab !== 'general' && (int) ($counts['general'] ?? 0) > 0): ?>
                <a href="<?= esc($hubUrl('general'), 'attr') ?>" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">
                    Lihat <?= (int) ($counts['general'] ?? 0) ?> Antrean di Tab General
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Toolbar Aksi Massal -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
            <div class="small text-muted">
                Menampilkan <strong><?= count($items) ?></strong> permohonan berstatus <strong>Waiting Approval</strong>
                <span id="wsAhSelectedWrap" class="ms-2 badge bg-primary-subtle text-primary d-none">
                    <span id="wsAhSelectedCount">0</span> dipilih
                </span>
            </div>
            <form id="wsAhBulkForm" action="<?= route_to('workspace.admin.approval-hub.bulk') ?>" method="post" class="d-flex flex-wrap gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="bulk_action" id="wsAhBulkAction" value="approve">
                <input type="hidden" name="reason" id="wsAhBulkReason" value="">
                <input type="hidden" name="return_tab" value="<?= esc($activeTab, 'attr') ?>">
                <input type="hidden" name="return_subtype" value="<?= esc($activeSubType, 'attr') ?>">
                <button type="button" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold" onclick="wsAhSubmitBulk('approve')">
                    <i class="fas fa-check-double me-1"></i> Setujui Terpilih
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-3 px-3 fw-semibold" onclick="wsAhSubmitBulk('reject')">
                    <i class="fas fa-times-circle me-1"></i> Tolak Terpilih
                </button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0" id="wsApprovalHubTable" data-page-size="25">
                <thead>
                    <tr>
                        <th width="36" data-no-sort="true">
                            <input type="checkbox" class="form-check-input" id="wsAhCheckAll" aria-label="Pilih semua baris">
                        </th>
                        <th>Pemohon</th>
                        <th>Jenis Approval</th>
                        <th>Ringkasan Permintaan</th>
                        <th>Diajukan</th>
                        <th class="text-end" width="210" data-no-sort="true">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it):
                        $key       = (string) $it['key'];
                        $tone      = (string) ($it['badge_tone'] ?? 'primary');
                        $badgeCls  = "bg-{$tone}-subtle text-{$tone}" . ($tone === 'warning' ? '-emphasis' : '');
                        $createdAt = (string) ($it['created_at'] ?? '');
                        $fmtDate   = strtotime($createdAt) ? date('d M Y H:i', strtotime($createdAt)) : '-';
                    ?>
                        <tr>
                            <td data-label="Pilih">
                                <input type="checkbox" class="form-check-input ws-ah-row-check" value="<?= esc($key, 'attr') ?>" aria-label="Pilih <?= esc($it['user_name'], 'attr') ?>">
                            </td>
                            <td data-label="Pemohon">
                                <button type="button"
                                        class="btn btn-link p-0 text-start fw-bold text-navy ws-ah-inspect-btn d-inline-flex align-items-center gap-1"
                                        data-ah-key="<?= esc($key, 'attr') ?>"
                                        title="Klik untuk melihat Profil Akun & Detail Request Approval">
                                    <span><?= esc($it['user_name'] ?? '-') ?></span>
                                    <i class="fas fa-id-card text-primary" style="font-size:12px;"></i>
                                </button>
                                <div class="small text-muted">
                                    <?= esc($it['user_email'] ?? '-') ?>
                                    <?php if (! empty($it['user_sub'])): ?>
                                        &middot; <span class="fw-medium"><?= esc($it['user_sub']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Jenis Approval">
                                <span class="badge <?= esc($badgeCls, 'attr') ?> border rounded-pill px-2.5 py-1 fw-semibold">
                                    <?= esc($it['type_label'] ?? '-') ?>
                                </span>
                            </td>
                            <td data-label="Ringkasan Permintaan">
                                <div class="small fw-semibold text-dark"><?= esc($it['summary'] ?? '-') ?></div>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill mt-1" style="font-size:0.68rem;">
                                    <i class="fas fa-hourglass-half me-1"></i><?= esc($it['status_label'] ?? 'Waiting Approval') ?>
                                </span>
                            </td>
                            <td data-label="Diajukan" class="small text-nowrap">
                                <div class="fw-medium text-navy"><?= esc($fmtDate) ?></div>
                                <div class="text-muted" style="font-size:0.72rem;"><?= esc($fmtRel($createdAt)) ?></div>
                            </td>
                            <td data-label="Aksi" class="text-end text-nowrap">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary rounded-2 ws-ah-inspect-btn"
                                        data-ah-key="<?= esc($key, 'attr') ?>"
                                        title="Lihat Profil Akun &amp; Detail Request">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <form action="<?= route_to('workspace.admin.approval-hub.approve', $key) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_tab" value="<?= esc($activeTab, 'attr') ?>">
                                    <input type="hidden" name="return_subtype" value="<?= esc($activeSubType, 'attr') ?>">
                                    <button type="submit"
                                            class="btn btn-sm btn-success rounded-2"
                                            title="<?= esc($it['approve_label'] ?? 'Setujui', 'attr') ?>"
                                            data-confirm="Setujui permohonan <?= esc($it['type_label'], 'attr') ?> atas nama <?= esc($it['user_name'], 'attr') ?>?"
                                            data-title="<?= esc($it['approve_label'] ?? 'Setujui Permohonan', 'attr') ?>"
                                            data-type="success"
                                            data-btn-text="<?= esc($it['approve_label'] ?? 'Setujui', 'attr') ?>">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>

                                <?php if (! empty($it['can_revision'])): ?>
                                    <form action="<?= route_to('workspace.admin.approval-hub.revision', $key) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="return_tab" value="<?= esc($activeTab, 'attr') ?>">
                                        <input type="hidden" name="return_subtype" value="<?= esc($activeSubType, 'attr') ?>">
                                        <button type="submit"
                                                class="btn btn-sm btn-info text-white rounded-2"
                                                title="Minta Revisi"
                                                data-confirm="Kembalikan permohonan <?= esc($it['user_name'], 'attr') ?> untuk dilengkapi/direvisi?"
                                                data-title="Minta Revisi Permohonan"
                                                data-type="info"
                                                data-btn-text="Kirim Revisi"
                                                data-require-input="true"
                                                data-input-label="Catatan Perbaikan / Revisi (Wajib)"
                                                data-input-name="reason">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form action="<?= route_to('workspace.admin.approval-hub.reject', $key) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_tab" value="<?= esc($activeTab, 'attr') ?>">
                                    <input type="hidden" name="return_subtype" value="<?= esc($activeSubType, 'attr') ?>">
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger rounded-2"
                                            title="Tolak Permohonan"
                                            data-confirm="Tolak permohonan <?= esc($it['type_label'], 'attr') ?> milik <?= esc($it['user_name'], 'attr') ?>? Item akan dikeluarkan dari daftar menunggu."
                                            data-title="Tolak Permohonan"
                                            data-type="danger"
                                            data-btn-text="Tolak"
                                            data-require-input="true"
                                            data-input-label="Alasan Penolakan (Wajib)"
                                            data-input-name="reason">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- 4. MODAL GABUNGAN: PROFIL AKUN PENGGUNA + DETAIL REQUEST APPROVAL -->
<div class="modal fade" id="wsApprovalInspectorModal" tabindex="-1" aria-labelledby="wsAhModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow-lg">
            <div class="modal-header border-0 text-white py-3 px-4" style="background: linear-gradient(135deg, #052244 0%, #082f5c 58%, #0c4d91 100%);">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <div id="wsAhModalAvatar" class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width:48px;height:48px;background:rgba(255,255,255,0.16);border:2px solid rgba(255,255,255,0.3);font-size:18px;">
                        U
                    </div>
                    <div class="min-w-0">
                        <h5 class="modal-title h6 fw-bold text-white mb-0 text-truncate" id="wsAhModalTitle">Profil Akun &amp; Detail Permohonan Approval</h5>
                        <div id="wsAhModalSub" class="small text-white-50 text-truncate">Memuat informasi pemohon...</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white flex-shrink-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-3 p-md-4 bg-light" id="wsAhModalBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <p class="small mb-0">Memuat profil akun dan detail request approval...</p>
                </div>
            </div>

            <div class="modal-footer bg-white border-top py-2.5 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-2">
                    <a href="#" id="wsAhAdminUserBtn" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold d-none">
                        <i class="fas fa-user-cog me-1"></i> Kelola Akun Lengkap
                    </a>
                    <a href="#" id="wsAhSourceBtn" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold d-none">
                        <i class="fas fa-external-link-alt me-1"></i> Buka Sumber Terkait
                    </a>
                </div>
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-4 ms-auto fw-semibold" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var detailBase  = <?= json_encode(rtrim(site_url('workspace/admin/approval-hub/detail'), '/')) ?>;
    var csrfName    = <?= json_encode(csrf_token()) ?>;
    var csrfHash    = <?= json_encode(csrf_hash()) ?>;
    var returnTab   = <?= json_encode($activeTab) ?>;
    var returnSub   = <?= json_encode($activeSubType) ?>;

    function escH(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Checklist Bulk Select
    var checkAll = document.getElementById('wsAhCheckAll');
    var selWrap  = document.getElementById('wsAhSelectedWrap');
    var selCount = document.getElementById('wsAhSelectedCount');

    function syncSelectedCount() {
        var checked = document.querySelectorAll('.ws-ah-row-check:checked');
        if (selCount) selCount.textContent = String(checked.length);
        if (selWrap) selWrap.classList.toggle('d-none', checked.length === 0);
    }

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.ws-ah-row-check').forEach(function (cb) {
                var row = cb.closest('tr');
                if (row && row.style.display !== 'none') {
                    cb.checked = checkAll.checked;
                }
            });
            syncSelectedCount();
        });
    }

    document.addEventListener('change', function (ev) {
        if (ev.target && ev.target.classList && ev.target.classList.contains('ws-ah-row-check')) {
            syncSelectedCount();
        }
    });

    window.wsAhSubmitBulk = function (action) {
        var checked = Array.prototype.slice.call(document.querySelectorAll('.ws-ah-row-check:checked')).map(function (c) { return c.value; });
        if (checked.length === 0) {
            if (window.BegawiWorkspaceModals && window.BegawiWorkspaceModals.showStatus) {
                window.BegawiWorkspaceModals.showStatus('warning', 'Belum Ada Data Dipilih', 'Centang minimal satu baris permohonan menunggu sebelum memproses aksi massal.');
            } else {
                alert('Centang minimal satu baris permohonan terlebih dahulu.');
            }
            return;
        }

        var form = document.getElementById('wsAhBulkForm');
        if (!form) return;
        form.querySelectorAll('input[name="selected_keys[]"]').forEach(function (el) { el.remove(); });
        checked.forEach(function (k) {
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'selected_keys[]';
            inp.value = k;
            form.appendChild(inp);
        });
        document.getElementById('wsAhBulkAction').value = action;

        if (action === 'reject') {
            var r = prompt('Masukkan alasan penolakan untuk ' + checked.length + ' permohonan terpilih:');
            if (r === null || r.trim() === '') return;
            document.getElementById('wsAhBulkReason').value = r.trim();
        } else {
            if (!confirm('Setujui ' + checked.length + ' permohonan terpilih? Seluruh item yang berhasil akan keluar dari daftar menunggu.')) return;
            document.getElementById('wsAhBulkReason').value = '';
        }
        form.submit();
    };

    // Modal Gabungan: Klik Nama Pemohon -> Profil Akun + Detail Request Approval
    function openInspectorModal(key) {
        var modalEl = document.getElementById('wsApprovalInspectorModal');
        var bodyEl  = document.getElementById('wsAhModalBody');
        var titleEl = document.getElementById('wsAhModalTitle');
        var subEl   = document.getElementById('wsAhModalSub');
        var avEl    = document.getElementById('wsAhModalAvatar');
        var admBtn  = document.getElementById('wsAhAdminUserBtn');
        var srcBtn  = document.getElementById('wsAhSourceBtn');
        if (!modalEl || !bodyEl || typeof bootstrap === 'undefined') return;

        if (titleEl) titleEl.textContent = 'Profil Akun & Detail Request Approval';
        if (subEl) subEl.textContent = 'Mengambil informasi pemohon dan konteks approval...';
        if (avEl) avEl.textContent = '...';
        if (admBtn) admBtn.classList.add('d-none');
        if (srcBtn) srcBtn.classList.add('d-none');

        bodyEl.innerHTML =
            '<div class="text-center py-5 text-muted">' +
            '  <div class="spinner-border text-primary mb-2" role="status"></div>' +
            '  <p class="small mb-0">Memuat profil akun dan detail request approval...</p>' +
            '</div>';

        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        fetch(detailBase + '/' + encodeURIComponent(key), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res || !res.success || !res.data) {
                bodyEl.innerHTML = '<div class="alert alert-warning rounded-3 mb-0 small">' +
                    escH((res && res.message) ? res.message : 'Gagal memuat detail approval.') +
                    '</div>';
                return;
            }

            var d   = res.data;
            var prof = d.profile || null;
            var req  = d.request || {};
            var u    = (prof && prof.user) ? prof.user : {};
            var loc  = (prof && prof.location) ? prof.location : {};
            var stats = (prof && prof.stats) ? prof.stats : {};
            var details = (prof && prof.details) ? prof.details : [];

            var dispName = u.name || (d.item && d.item.user_name) || 'Pengguna';
            if (avEl) avEl.textContent = (dispName.trim().charAt(0) || 'U').toUpperCase();
            if (titleEl) titleEl.textContent = dispName + ' — ' + (req.type_label || 'Request Approval');
            if (subEl) subEl.textContent = (u.username ? '@' + u.username + ' • ' : '') + (u.profile_type_label || 'Akun') + ' • ' + (req.status_label || 'Waiting Approval');

            if (admBtn && prof && prof.admin_detail_url) {
                admBtn.href = prof.admin_detail_url;
                admBtn.classList.remove('d-none');
            }
            if (srcBtn && req.source_url) {
                srcBtn.href = req.source_url;
                srcBtn.classList.remove('d-none');
            }

            // Kolom Kiri: Profil Akun Lengkap
            var profileColHtml = '';
            if (prof) {
                var roleBadges = (u.roles && u.roles.length > 0)
                    ? u.roles.map(function (r) {
                        return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size:11px;">' + escH(r) + '</span>';
                    }).join(' ')
                    : '<span class="badge bg-light text-secondary border rounded-pill px-2 py-1" style="font-size:11px;">Belum ada role aktif</span>';

                var tone = u.status_tone || 'secondary';
                var specRows = details.map(function (item) {
                    return '<div class="ws-upm-kv"><span>' + escH(item.label) + '</span><strong>' + escH(item.value || '-') + '</strong></div>';
                }).join('');

                profileColHtml =
                    '<div class="bg-white border rounded-4 p-3 h-100 shadow-sm">' +
                    '  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">' +
                    '    <div class="small fw-bold text-navy"><i class="fas fa-user-circle text-primary me-1"></i> Profil Akun Pemohon</div>' +
                    '    <span class="badge bg-' + escH(tone) + '-subtle text-' + escH(tone) + ' rounded-pill px-2.5 py-1" style="font-size:11px;">Status Akun: ' + escH(u.status_label || '-') + '</span>' +
                    '  </div>' +
                    '  <div class="d-flex flex-wrap gap-1 mb-3">' +
                    '    <span class="badge bg-light text-navy border rounded-pill px-2.5 py-1" style="font-size:11px;">' + escH(u.profile_type_label || '-') + '</span>' +
                         roleBadges +
                    '  </div>' +
                    '  <div class="ws-upm-stats mb-3">' +
                    '    <div class="ws-upm-stat"><span>Kelas Diikuti</span><strong>' + escH(stats.enrolled || 0) + '</strong></div>' +
                    '    <div class="ws-upm-stat"><span>Lulus Kelas</span><strong class="text-success">' + escH(stats.completed || 0) + '</strong></div>' +
                    '    <div class="ws-upm-stat"><span>Sertifikat</span><strong class="text-primary">' + escH(stats.certs || 0) + '</strong></div>' +
                    '  </div>' +
                    '  <div class="small fw-bold text-navy mb-2">Identitas &amp; Kontak</div>' +
                    '  <div class="ws-upm-kv"><span>Email</span><strong>' + escH(u.email || '-') + '</strong></div>' +
                    '  <div class="ws-upm-kv"><span>No. HP / WA</span><strong>' + escH(u.phone || '-') + '</strong></div>' +
                    '  <div class="ws-upm-kv"><span>Wilayah</span><strong>' + escH(loc.region || '-') + '</strong></div>' +
                    '  <div class="ws-upm-kv"><span>Alamat</span><strong>' + escH(loc.address || '-') + '</strong></div>' +
                    '  <div class="ws-upm-kv mb-3"><span>Terdaftar Sejak</span><strong>' + escH(u.joined_at || '-') + '</strong></div>' +
                    '  <div class="small fw-bold text-navy mb-2 pt-2 border-top">Atribut Profil (' + escH((u.profile_type || 'UMUM').toUpperCase()) + ')</div>' +
                       (specRows || '<p class="small text-muted mb-0">Tidak ada atribut tambahan.</p>') +
                    '</div>';
            } else {
                profileColHtml =
                    '<div class="bg-white border rounded-4 p-3 h-100">' +
                    '  <div class="small fw-bold text-navy mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Identitas Pemohon</div>' +
                    '  <p class="small text-muted mb-0">Permohonan berasal dari proses sistem internal tanpa akun peserta terkait.</p>' +
                    '</div>';
            }

            // Kolom Kanan: Detail Request Approval + Diff + Tombol Keputusan Langsung
            var reqFieldsHtml = (req.fields || []).map(function (f) {
                return '<div class="ws-upm-kv"><span>' + escH(f.label) + '</span><strong>' + escH(f.value || '-') + '</strong></div>';
            }).join('');

            var diffHtml = '';
            if (req.diff_rows && req.diff_rows.length > 0) {
                var diffBody = req.diff_rows.map(function (df) {
                    return '<tr>' +
                        '<td class="fw-semibold text-navy">' + escH(df.label) + '</td>' +
                        '<td class="text-muted text-decoration-line-through">' + escH(df.before) + '</td>' +
                        '<td class="fw-semibold text-success">' + escH(df.after) + '</td>' +
                        '</tr>';
                }).join('');
                diffHtml =
                    '<div class="mt-3 pt-2 border-top">' +
                    '  <div class="small fw-bold text-navy mb-2"><i class="fas fa-exchange-alt text-info me-1"></i> Perbandingan Perubahan Data</div>' +
                    '  <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:0.78rem;">' +
                    '    <thead class="table-light"><tr><th>Atribut</th><th>Sebelumnya</th><th>Usulan Baru</th></tr></thead>' +
                    '    <tbody>' + diffBody + '</tbody>' +
                    '  </table></div>' +
                    '</div>';
            }

            var noteBox = '';
            if (req.reason || req.notes) {
                noteBox =
                    '<div class="alert alert-light border rounded-3 p-2.5 mt-3 mb-0 small">' +
                    (req.reason ? '<div><strong>Alasan Pemohon:</strong> ' + escH(req.reason) + '</div>' : '') +
                    (req.notes ? '<div class="mt-1"><strong>Keterangan:</strong> ' + escH(req.notes) + '</div>' : '') +
                    '</div>';
            }

            var caps = req.capabilities || {};
            var urls = req.action_urls || {};
            var decisionHtml = '';
            if (req.self_blocked) {
                decisionHtml =
                    '<div class="alert alert-danger rounded-3 mt-3 mb-0 small">' +
                    '  <i class="fas fa-shield-alt me-1"></i> <strong>Anti Self-Approval:</strong> Anda tidak dapat menyetujui permohonan milik akun Anda sendiri.' +
                    '</div>';
            } else {
                var hiddenMeta =
                    '<input type="hidden" name="' + escH(csrfName) + '" value="' + escH(csrfHash) + '">' +
                    '<input type="hidden" name="return_tab" value="' + escH(returnTab) + '">' +
                    '<input type="hidden" name="return_subtype" value="' + escH(returnSub) + '">';

                decisionHtml =
                    '<div class="mt-3 pt-3 border-top">' +
                    '  <label for="wsAhDecisionNote" class="form-label small fw-bold text-navy mb-1">Catatan / Alasan Keputusan Admin</label>' +
                    '  <textarea id="wsAhDecisionNote" class="form-control form-control-sm rounded-3 mb-2" rows="2" placeholder="Opsional untuk Setujui, wajib diisi bila Menolak atau Meminta Revisi..."></textarea>' +
                    '  <div class="d-flex flex-wrap gap-2">' +
                    '    <form method="post" action="' + escH(urls.approve || '#') + '" class="d-inline flex-grow-1" onsubmit="return wsAhFillNote(this, false);">' +
                           hiddenMeta +
                    '      <input type="hidden" name="notes" value="">' +
                    '      <button type="submit" class="btn btn-sm btn-success w-100 rounded-3 fw-semibold py-2">' +
                    '        <i class="fas fa-check me-1"></i> ' + escH(caps.approve_label || 'Setujui') +
                    '      </button>' +
                    '    </form>' +
                    (caps.revision
                        ? '<form method="post" action="' + escH(urls.revision || '#') + '" class="d-inline" onsubmit="return wsAhFillNote(this, true);">' +
                            hiddenMeta +
                          ' <input type="hidden" name="reason" value="">' +
                          ' <button type="submit" class="btn btn-sm btn-info text-white rounded-3 fw-semibold py-2 px-3">' +
                          '   <i class="fas fa-undo me-1"></i> Revisi' +
                          ' </button>' +
                          '</form>'
                        : '') +
                    '    <form method="post" action="' + escH(urls.reject || '#') + '" class="d-inline" onsubmit="return wsAhFillNote(this, true);">' +
                           hiddenMeta +
                    '      <input type="hidden" name="reason" value="">' +
                    '      <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 fw-semibold py-2 px-3">' +
                    '        <i class="fas fa-times me-1"></i> Tolak' +
                    '      </button>' +
                    '    </form>' +
                    '  </div>' +
                    '</div>';
            }

            var reqColHtml =
                '<div class="bg-white border rounded-4 p-3 h-100 shadow-sm d-flex flex-column justify-content-between">' +
                '  <div>' +
                '    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">' +
                '      <div class="small fw-bold text-navy"><i class="fas fa-clipboard-list text-primary me-1"></i> Detail Request Approval</div>' +
                '      <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1" style="font-size:11px;">' + escH(req.status_label || 'Waiting Approval') + '</span>' +
                '    </div>' +
                '    <div class="ws-upm-kv"><span>Jenis Approval</span><strong class="text-primary">' + escH(req.type_label || '-') + '</strong></div>' +
                '    <div class="ws-upm-kv"><span>Waktu Pengajuan</span><strong>' + escH(req.submitted_at || '-') + '</strong></div>' +
                     reqFieldsHtml +
                     diffHtml +
                     noteBox +
                '  </div>' +
                     decisionHtml +
                '</div>';

            bodyEl.innerHTML =
                '<div class="row g-3">' +
                '  <div class="col-12 col-lg-6">' + profileColHtml + '</div>' +
                '  <div class="col-12 col-lg-6">' + reqColHtml + '</div>' +
                '</div>';
        })
        .catch(function () {
            bodyEl.innerHTML = '<div class="alert alert-danger rounded-3 mb-0 small">Terjadi kesalahan jaringan saat mengambil detail approval.</div>';
        });
    }

    window.wsAhFillNote = function (formEl, required) {
        var noteEl = document.getElementById('wsAhDecisionNote');
        var val = noteEl ? noteEl.value.trim() : '';
        if (required && val === '') {
            if (noteEl) {
                noteEl.classList.add('is-invalid');
                noteEl.focus();
            }
            alert('Mohon isi catatan / alasan pada kolom di atas terlebih dahulu.');
            return false;
        }
        var targetInp = formEl.querySelector('input[name="reason"], input[name="notes"]');
        if (targetInp) targetInp.value = val;
        return true;
    };

    document.addEventListener('click', function (ev) {
        var trig = ev.target && ev.target.closest ? ev.target.closest('.ws-ah-inspect-btn[data-ah-key]') : null;
        if (!trig) return;
        ev.preventDefault();
        var key = trig.getAttribute('data-ah-key');
        if (key) openInspectorModal(key);
    });
});
</script>

<?= $this->endSection() ?>
