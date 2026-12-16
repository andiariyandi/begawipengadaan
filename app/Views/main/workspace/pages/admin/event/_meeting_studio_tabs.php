<?php
/**
 * Studio Rapat Kedinasan Terintegrasi — Admin Tabs
 * Tabs handled: overview, undangan, daftar_hadir, polling, dokumentasi, notulen.
 * (Tabs `rundown` and `materi` use shared sections in detail.php)
 */
$eventId            = (int) ($event['id'] ?? 0);
$meetingChecklist   = $meetingChecklist ?? [];
$meetingInvitations = $meetingInvitations ?? [];
$meetingOpds        = $meetingOpds ?? [];
$meetingLiveSummary = $meetingLiveSummary ?? [];
$orderedRegs        = $meetingOrderedParticipants ?? [];
$meetingPolls       = $meetingPolls ?? [];
$meetingDocs        = $meetingDocs ?? [];
$meetingMinutes     = $meetingMinutes ?? [];
$meetingRtlItems    = $meetingRtlItems ?? [];
$meetingAllUsers    = $meetingAllUsers ?? [];
$meetingEntryUrl    = $meetingEntryUrl ?? site_url('event/' . ($event['slug'] ?? '') . '/masuk?token=' . urlencode((string) ($event['meeting_qr_token'] ?? '')));
$meetingAccess      = strtolower(trim((string) ($event['meeting_access_type'] ?? 'open')));
?>

<?php if ($activeTab === 'overview'): ?>
    <?php
    $phases     = $meetingChecklist['phases'] ?? [];
    $doneCount  = (int) ($meetingChecklist['done_count'] ?? 0);
    $totalCount = (int) ($meetingChecklist['total'] ?? 12);
    $pctDone    = (int) ($meetingChecklist['percent'] ?? 0);
    ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="wsh-panel p-4 mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold text-navy mb-0">
                            <i class="fas fa-tasks text-primary me-2"></i>Kelengkapan Administrasi Rapat (3 Fase · <?= $doneCount ?>/<?= $totalCount ?>)
                        </h2>
                        <p class="small text-muted mb-0">Seluruh dokumen pertanggungjawaban dari persiapan sebelum rapat hingga tindak lanjut pasca-rapat (tanpa sertifikat).</p>
                    </div>
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'laporan_lengkap') ?>" target="_blank" class="btn btn-sm btn-primary rounded-3 fw-semibold">
                        <i class="fas fa-file-pdf me-1"></i>Cetak Bundel Laporan Lengkap
                    </a>
                </div>

                <div class="progress mb-3" style="height: 8px; background: #e2e8f0;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pctDone ?>%;"></div>
                </div>

                <div class="row g-3">
                    <?php foreach ($phases as $ph): ?>
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border bg-light h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="small text-navy"><?= esc($ph['label']) ?></strong>
                                    <span class="badge <?= (int) $ph['done'] === (int) $ph['total'] ? 'bg-success text-white' : 'bg-secondary-subtle text-dark' ?>">
                                        <?= (int) $ph['done'] ?>/<?= (int) $ph['total'] ?>
                                    </span>
                                </div>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($ph['items'] as $item): ?>
                                        <a href="<?= route_to('workspace.admin.events.detail', $eventId) . '?tab=' . esc($item['tab'], 'url') ?>"
                                           class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-2 bg-white border text-decoration-none small">
                                            <span class="text-dark text-truncate" title="<?= esc($item['label'], 'attr') ?>"><?= esc($item['label']) ?></span>
                                            <span class="flex-shrink-0 <?= ! empty($item['done']) ? 'text-success' : 'text-muted' ?>">
                                                <i class="<?= ! empty($item['done']) ? 'fas fa-check-circle' : 'far fa-circle' ?>"></i>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="wsh-panel p-4">
                <h2 class="h6 fw-bold text-navy mb-2">Agenda, Tujuan &amp; Ubah Cepat Status</h2>
                <?php if (! empty($event['meeting_purpose'])): ?>
                    <div class="p-3 rounded-3 bg-primary-subtle bg-opacity-25 border border-primary-subtle mb-3 small">
                        <strong class="text-primary d-block mb-1">Tujuan Rapat:</strong>
                        <div><?= nl2br(esc((string) $event['meeting_purpose'])) ?></div>
                    </div>
                <?php endif; ?>
                <div class="small text-muted mb-3"><?= nl2br(esc((string) ($event['description'] ?: $event['summary'] ?: '-'))) ?></div>

                <form action="<?= route_to('workspace.admin.events.status', $eventId) ?>" method="post" class="row g-2 align-items-end p-3 rounded-3 bg-light border">
                    <?= csrf_field() ?>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Status Operasional</label>
                        <select name="status" class="form-select form-select-sm">
                            <?php $curSt = (string) ($event['status'] ?? 'open_registration'); ?>
                            <?php foreach ([
                                'draft'             => 'Draft',
                                'coming_soon'       => 'Segera (Terjadwal)',
                                'open_registration' => 'Dibuka / Berlangsung',
                                'finished'          => 'Selesai',
                                'cancelled'         => 'Dibatalkan',
                            ] as $k => $lbl): ?>
                                <option value="<?= $k ?>" <?= $curSt === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Catatan (Opsional)</label>
                        <input type="text" name="cancellation_reason" class="form-control form-control-sm" value="<?= esc((string) ($event['cancellation_reason'] ?? ''), 'attr') ?>" placeholder="Alasan pembatalan jika dibatalkan...">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold">Perbarui Status</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="wsh-panel p-4 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-qrcode text-primary me-2"></i>Akses Rapat &amp; Check-In</h2>
                <div class="text-center p-3 rounded-3 border bg-light mb-2">
                    <?php if (! empty($presenterQrDataUri)): ?>
                        <img src="<?= esc($presenterQrDataUri) ?>" alt="QR Code Rapat" class="img-fluid rounded-2 border bg-white p-1" style="max-width: 170px;">
                    <?php endif; ?>
                    <div class="mt-2">
                        <?php if ($meetingAccess === 'closed'): ?>
                            <span class="badge bg-warning text-dark mb-1"><i class="fas fa-lock me-1"></i>Rapat Tertutup</span>
                            <div class="small text-muted">Kode Rapat:</div>
                            <div class="h5 fw-bold font-monospace text-navy mb-0 user-select-all"><?= esc((string) ($event['meeting_code'] ?? '-')) ?></div>
                        <?php else: ?>
                            <span class="badge bg-success-subtle text-success mb-1"><i class="fas fa-door-open me-1"></i>Rapat Terbuka</span>
                            <div class="small text-muted">Scan QR atau klik link langsung masuk &amp; hadir.</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <a href="<?= route_to('workspace.admin.events.detail', $eventId) . '?tab=daftar_hadir' ?>" class="btn btn-sm btn-primary rounded-3 fw-semibold">
                        <i class="fas fa-broadcast-tower me-1"></i>Pantau Live Attendance (<?= (int) ($meetingLiveSummary['total_present'] ?? 0) ?> Hadir)
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold"
                            onclick="wsCopyQrEntryUrl(<?= esc(json_encode($meetingEntryUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>)">
                        <i class="fas fa-link me-1"></i>Salin Tautan QR Rapat
                    </button>
                    <script>
                    window.wsCopyQrEntryUrl = function (txt) {
                        var done = function () { if (window.showWorkspaceToast) window.showWorkspaceToast('Tautan QR Rapat disalin ke papan klip!', 'success'); };
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(txt).then(done).catch(function () {
                                var ta = document.createElement('textarea');
                                ta.value = txt; ta.style.position = 'fixed'; ta.style.left = '-9999px';
                                document.body.appendChild(ta); ta.select();
                                try { document.execCommand('copy'); done(); } catch (e) {}
                                document.body.removeChild(ta);
                            });
                        } else {
                            var ta = document.createElement('textarea');
                            ta.value = txt; ta.style.position = 'fixed'; ta.style.left = '-9999px';
                            document.body.appendChild(ta); ta.select();
                            try { document.execCommand('copy'); done(); } catch (e) {}
                            document.body.removeChild(ta);
                        }
                    };
                    </script>
                    <?php if (! empty($event['slug'])): ?>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-3 fw-semibold"
                                data-bs-toggle="modal" data-bs-target="#wsMeetingShareCaptionModal">
                            <i class="fas fa-bullhorn me-1"></i>Auto Caption Undangan
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="wsh-panel p-4">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-print text-primary me-2"></i>Pusat Ekspor &amp; Cetak Dokumen</h2>
                <div class="d-grid gap-2 small">
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'agenda') ?>" target="_blank" class="btn btn-sm btn-outline-secondary text-start rounded-3"><i class="far fa-clock me-2 text-primary"></i>Cetak Agenda / Susunan Acara</a>
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'undangan') ?>" target="_blank" class="btn btn-sm btn-outline-secondary text-start rounded-3"><i class="fas fa-envelope-open-text me-2 text-primary"></i>Cetak Daftar Peserta Diundang</a>
                    <a href="<?= route_to('workspace.admin.events.roster.print', $eventId) ?>" target="_blank" class="btn btn-sm btn-outline-secondary text-start rounded-3"><i class="fas fa-clipboard-list me-2 text-success"></i>Cetak Daftar Hadir Resmi Rapat</a>
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'notulen') ?>" target="_blank" class="btn btn-sm btn-outline-secondary text-start rounded-3"><i class="fas fa-file-alt me-2 text-info"></i>Cetak Notulen &amp; Kesimpulan Rapat</a>
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'berita_acara') ?>" target="_blank" class="btn btn-sm btn-outline-secondary text-start rounded-3"><i class="fas fa-file-signature me-2 text-warning"></i>Cetak Berita Acara Rapat</a>
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'rtl') ?>" target="_blank" class="btn btn-sm btn-outline-secondary text-start rounded-3"><i class="fas fa-project-diagram me-2 text-danger"></i>Cetak Matriks Tindak Lanjut (RTL)</a>
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'dokumentasi') ?>" target="_blank" class="btn btn-sm btn-outline-secondary text-start rounded-3"><i class="fas fa-camera me-2 text-secondary"></i>Cetak Lampiran Foto Dokumentasi</a>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'undangan'): ?>
    <?php
    $curInvUserSet = [];
    $curInvOpdSet  = [];
    foreach ($meetingInvitations as $inv) {
        if (($inv['target_type'] ?? '') === 'user' && ! empty($inv['user_id'])) {
            $curInvUserSet[(int) $inv['user_id']] = true;
        } elseif (($inv['target_type'] ?? '') === 'opd' && ! empty($inv['organization_unit_id'])) {
            $curInvOpdSet[(int) $inv['organization_unit_id']] = true;
        }
    }
    ?>
    <form id="wsStudioInviteForm" action="<?= route_to('workspace.admin.events.meeting.invitations.save', $eventId) ?>" method="post" class="wsh-panel p-4 mb-3">
        <?= csrf_field() ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-users-cog text-primary me-2"></i>Pengaturan Daftar Undangan Rapat (By User &amp; By OPD)</h2>
                <p class="small text-muted mb-0">Pengguna atau anggota OPD yang terdaftar pada daftar di bawah akan otomatis diterima &amp; tercatat hadir saat masuk rapat. Peserta di luar daftar ini diminta mengisi formulir alasan keikutsertaan.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <label class="form-check form-check-inline m-0 small fw-semibold text-primary">
                    <input type="checkbox" name="notify_invitees" value="1" class="form-check-input"> Kirim Notifikasi
                </label>
                <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'undangan') ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-3">
                    <i class="fas fa-print me-1"></i>Cetak Undangan
                </a>
                <?php if (! empty($event['slug'])): ?>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsMeetingShareCaptionModal">
                        <i class="fas fa-bullhorn me-1"></i>Auto Caption
                    </button>
                <?php endif; ?>
                <button type="submit" form="wsStudioNotifyInvitesForm" class="btn btn-sm btn-outline-success rounded-3 fw-semibold"
                        data-confirm="Kirim notifikasi undangan rapat sekarang ke seluruh target undangan yang sudah disimpan?"
                        data-title="Kirim Notifikasi Undangan" data-type="info" data-btn-text="Ya, Kirim"
                        title="Kirim notifikasi undangan rapat sekarang ke seluruh target yang sudah disimpan">
                    <i class="fas fa-bell me-1"></i>Kirim Notif Terundang
                </button>
                <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold px-3">
                    <i class="fas fa-save me-1"></i>Simpan Daftar Undangan
                </button>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="p-3 rounded-3 border bg-light h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="small text-navy"><i class="fas fa-building text-primary me-1"></i>Pilih Perangkat Daerah (By OPD)</strong>
                        <span class="badge bg-primary-subtle text-primary" id="wsStudioInvOpdBadge"><?= count($curInvOpdSet) ?> OPD Dipilih</span>
                    </div>
                    <input type="search" id="wsStudioInvOpdSearch" class="form-control form-control-sm mb-2 ws-ev-touch-input" placeholder="Cari Dinas / Biro / Badan...">
                    <div class="bg-white border rounded-3 p-2 overflow-auto" style="max-height: 300px;">
                        <?php foreach ($meetingOpds as $opd):
                            $oid = (int) $opd['id'];
                        ?>
                            <label class="d-flex align-items-center justify-content-between gap-2 py-1 px-2 border-bottom small ws-studio-opd-row cursor-pointer" data-search="<?= esc(strtolower($opd['name'] . ' ' . ($opd['code'] ?? '')), 'attr') ?>">
                                <span class="d-flex align-items-center gap-2 min-w-0">
                                    <input type="checkbox" name="invite_opd_ids[]" value="<?= $oid ?>" class="form-check-input ws-studio-opd-chk" <?= isset($curInvOpdSet[$oid]) ? 'checked' : '' ?>>
                                    <span class="text-truncate"><?= esc($opd['name']) ?></span>
                                </span>
                                <span class="badge bg-light text-dark border flex-shrink-0"><?= (int) ($opd['active_user_count'] ?? 0) ?> ASN</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="p-3 rounded-3 border bg-light h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="small text-navy"><i class="fas fa-user-check text-success me-1"></i>Pilih Pengguna Individu (By User)</strong>
                        <span class="badge bg-success-subtle text-success" id="wsStudioInvUserBadge"><?= count($curInvUserSet) ?> Pengguna Dipilih</span>
                    </div>
                    <input type="search" id="wsStudioInvUserSearch" class="form-control form-control-sm mb-2 ws-ev-touch-input" placeholder="Cari nama, NIP, email, atau OPD (semua akun server)...">
                    <div id="wsStudioInvUserList" class="bg-white border rounded-3 p-2 overflow-auto" style="max-height: 300px;">
                        <?php foreach ($meetingAllUsers as $mu):
                            $uid = (int) $mu['id'];
                            $uHay = strtolower(($mu['name'] ?? '') . ' ' . ($mu['nip'] ?? '') . ' ' . ($mu['email'] ?? '') . ' ' . ($mu['opd_name'] ?? ''));
                        ?>
                            <label class="d-flex align-items-center justify-content-between gap-2 py-1 px-2 border-bottom small ws-studio-user-row cursor-pointer" data-search="<?= esc($uHay, 'attr') ?>">
                                <span class="d-flex align-items-center gap-2 min-w-0">
                                    <input type="checkbox" name="invite_user_ids[]" value="<?= $uid ?>" class="form-check-input ws-studio-user-chk" <?= isset($curInvUserSet[$uid]) ? 'checked' : '' ?>>
                                    <span class="text-truncate">
                                        <strong><?= esc($mu['name'] ?: $mu['username']) ?></strong>
                                        <?php if (! empty($mu['opd_name'])): ?><span class="text-muted"> &middot; <?= esc($mu['opd_name']) ?></span><?php endif; ?>
                                    </span>
                                </span>
                                <?php if (! empty($mu['nip'])): ?><span class="text-muted text-nowrap" style="font-size:11px;"><?= esc($mu['nip']) ?></span><?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <form id="wsStudioNotifyInvitesForm" action="<?= route_to('workspace.admin.events.meeting.invitations.notify', $eventId) ?>" method="post" class="d-none">
        <?= csrf_field() ?>
    </form>

    <form id="wsStudioManualInvForm" action="<?= route_to('workspace.admin.events.meeting.invitations.manual', $eventId) ?>" method="post" class="wsh-panel p-3 mb-3 border border-info-subtle bg-info-subtle bg-opacity-10">
        <?= csrf_field() ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div>
                <h3 class="h6 fw-bold text-navy mb-0"><i class="fas fa-user-tag me-2 text-info"></i>Tambah Undangan Manual (Non-Akun Begawi)</h3>
                <p class="small text-muted mb-0">Daftarkan tamu eksternal, narasumber, atau pejabat yang belum memiliki akun BEGAWI ke dalam daftar undangan resmi.</p>
            </div>
        </div>
        <div class="row g-2 align-items-end">
            <div class="col-md-4 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" name="manual_name" value="<?= esc((string) old('manual_name', ''), 'attr') ?>" class="form-control form-control-sm ws-ev-touch-input" required placeholder="Misal: Ir. Budi Santoso, M.Si">
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Instansi / OPD / Lembaga</label>
                <input type="text" name="manual_institution" value="<?= esc((string) old('manual_institution', ''), 'attr') ?>" class="form-control form-control-sm ws-ev-touch-input" placeholder="Misal: Kejati / BPKP Lampung">
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-semibold mb-1">Jabatan / Peran</label>
                <input type="text" name="role_label" value="<?= esc((string) old('role_label', ''), 'attr') ?>" class="form-control form-control-sm ws-ev-touch-input" placeholder="Narasumber / Undangan">
            </div>
            <div class="col-md-3 col-sm-6 d-flex gap-2 align-items-end">
                <div class="flex-grow-1">
                    <label class="form-label small fw-semibold mb-1">Kontak (Email/WA)</label>
                    <input type="text" name="manual_contact" value="<?= esc((string) old('manual_contact', ''), 'attr') ?>" class="form-control form-control-sm ws-ev-touch-input" placeholder="Opsional">
                </div>
                <button type="submit" class="btn btn-sm btn-info text-white fw-semibold rounded-3 flex-shrink-0" style="min-height: 44px;">
                    <i class="fas fa-plus me-1"></i>Tambah
                </button>
            </div>
        </div>
    </form>

    <div class="wsh-panel p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <h3 class="h6 fw-bold text-navy mb-0">Daftar Undangan Aktif Saat Ini (<?= count($meetingInvitations) ?> Entri)</h3>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="15">
                <thead>
                    <tr>
                        <th>Tipe Target</th>
                        <th>Nama Pengguna / Perangkat Daerah</th>
                        <th class="no-sort no-export" data-nosort="1">Keterangan / Peran</th>
                        <th class="text-end no-sort no-export" data-nosort="1">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($meetingInvitations)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada daftar undangan khusus ditetapkan (semua peserta sah masuk tanpa form tambahan).</td></tr>
                    <?php else: foreach ($meetingInvitations as $inv):
                        $invType = (string) ($inv['target_type'] ?? 'user');
                    ?>
                        <tr>
                            <td data-label="Tipe Target">
                                <?php if ($invType === 'opd'): ?>
                                    <span class="badge bg-primary-subtle text-primary"><i class="fas fa-building me-1"></i>Perangkat Daerah (OPD)</span>
                                <?php elseif ($invType === 'manual'): ?>
                                    <span class="badge bg-secondary-subtle text-dark border"><i class="fas fa-user-tag me-1"></i>Manual (Non-Akun)</span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success"><i class="fas fa-user me-1"></i>Individu (User)</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Target Undangan">
                                <?php if ($invType === 'opd'): ?>
                                    <strong class="text-navy"><?= esc($inv['opd_name'] ?? '-') ?></strong>
                                    <div class="small text-muted"><?= (int) ($inv['opd_member_count'] ?? 0) ?> akun ASN aktif terhubung</div>
                                <?php elseif ($invType === 'manual'): ?>
                                    <strong class="text-navy"><?= esc($inv['manual_name'] ?? '-') ?></strong>
                                    <div class="small text-muted">
                                        <?= esc(($inv['manual_institution'] ?? '') ?: 'Tamu / Eksternal') ?>
                                        <?php if (! empty($inv['manual_contact'])): ?>
                                            &middot; <?= esc((string) $inv['manual_contact']) ?>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <button type="button" class="ws-user-trigger text-start" data-ws-user-id="<?= (int) $inv['user_id'] ?>">
                                        <?= esc($inv['user_name'] ?? $inv['username'] ?? '-') ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                    </button>
                                    <div class="small text-muted"><?= esc($inv['user_opd_name'] ?? $inv['user_institution'] ?? $inv['email'] ?? '-') ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Peran" class="small">
                                <?php
                                $roleInputKey = match ($invType) {
                                    'opd'    => 'opd_' . (int) ($inv['organization_unit_id'] ?? 0),
                                    'manual' => 'manual_' . (int) ($inv['id'] ?? 0),
                                    default  => 'user_' . (int) ($inv['user_id'] ?? 0),
                                };
                                $defaultRolePh = match ($invType) {
                                    'opd'    => 'Perwakilan OPD',
                                    'manual' => 'Undangan Eksternal',
                                    default  => 'Peserta Undangan',
                                };
                                ?>
                                <input type="text"
                                       form="wsStudioInviteForm"
                                       name="invite_role_labels[<?= esc($roleInputKey, 'attr') ?>]"
                                       value="<?= esc((string) ($inv['role_label'] ?? ''), 'attr') ?>"
                                       class="form-control form-control-sm ws-ev-touch-input w-100"
                                       placeholder="<?= esc($defaultRolePh, 'attr') ?>">
                            </td>
                            <td data-label="Aksi" class="text-end text-nowrap">
                                <?php if ($invType === 'manual'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-2 me-1 ws-edit-manual-inv-btn"
                                            data-action="<?= esc(route_to('workspace.admin.events.meeting.invitations.manual.update', $eventId, (int) $inv['id']), 'attr') ?>"
                                            data-name="<?= esc((string) ($inv['manual_name'] ?? ''), 'attr') ?>"
                                            data-institution="<?= esc((string) ($inv['manual_institution'] ?? ''), 'attr') ?>"
                                            data-role="<?= esc((string) ($inv['role_label'] ?? ''), 'attr') ?>"
                                            data-contact="<?= esc((string) ($inv['manual_contact'] ?? ''), 'attr') ?>"
                                            title="Edit Undangan Manual">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                <?php endif; ?>
                                <form action="<?= route_to('workspace.admin.events.meeting.invitations.delete', $eventId, (int) $inv['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus target undangan ini dari daftar?" data-title="Hapus Undangan" data-type="danger" data-btn-text="Hapus"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (! empty($meetingInvitations)): ?>
            <div class="d-flex justify-content-end pt-3 border-top mt-3">
                <button type="submit" form="wsStudioInviteForm" class="btn btn-sm btn-primary rounded-3 fw-semibold px-3">
                    <i class="fas fa-save me-1"></i>Simpan Peran &amp; Daftar Undangan
                </button>
            </div>
        <?php endif; ?>
    </div>
    <div class="modal fade" id="wsStudioEditManualInvModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="wsStudioEditManualInvForm" action="" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header ws-modal-head--navy py-3 px-4">
                        <h5 class="modal-title h6 fw-bold mb-0"><i class="fas fa-user-edit me-2 text-warning"></i>Edit Undangan Manual (Non-Akun)</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="manual_name" id="wsEditManInvName" class="form-control form-control-sm ws-ev-touch-input" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Instansi / OPD / Lembaga</label>
                            <input type="text" name="manual_institution" id="wsEditManInvInst" class="form-control form-control-sm ws-ev-touch-input">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Jabatan / Peran</label>
                            <input type="text" name="role_label" id="wsEditManInvRole" class="form-control form-control-sm ws-ev-touch-input">
                        </div>
                        <div>
                            <label class="form-label small fw-semibold mb-1">Kontak (Email / No. WA)</label>
                            <input type="text" name="manual_contact" id="wsEditManInvContact" class="form-control form-control-sm ws-ev-touch-input">
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2 px-4">
                        <button type="button" class="btn btn-sm btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
    (function () {
        var manForm = document.getElementById('wsStudioManualInvForm');
        var invForm = document.getElementById('wsStudioInviteForm');
        if (manForm && invForm) {
            manForm.addEventListener('submit', function (ev) {
                var dirtyInv = Array.from(invForm.querySelectorAll('input[type="checkbox"], input[type="text"]')).some(function (el) {
                    if (el.type === 'checkbox') return el.checked !== el.defaultChecked;
                    return el.value !== el.defaultValue;
                });
                if (dirtyInv && !window.confirm('Terdapat centang/peran pada form utama Daftar Undangan yang belum disimpan. Lanjutkan menambah undangan manual tanpa menyimpan perubahan di atas?')) {
                    ev.preventDefault();
                }
            });
        }
        document.querySelectorAll('.ws-edit-manual-inv-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var frm = document.getElementById('wsStudioEditManualInvForm');
                if (frm) frm.action = btn.getAttribute('data-action') || '';
                var nm = document.getElementById('wsEditManInvName'); if (nm) nm.value = btn.getAttribute('data-name') || '';
                var ins = document.getElementById('wsEditManInvInst'); if (ins) ins.value = btn.getAttribute('data-institution') || '';
                var rl = document.getElementById('wsEditManInvRole'); if (rl) rl.value = btn.getAttribute('data-role') || '';
                var ct = document.getElementById('wsEditManInvContact'); if (ct) ct.value = btn.getAttribute('data-contact') || '';
                var mdl = document.getElementById('wsStudioEditManualInvModal');
                if (mdl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(mdl).show();
                }
            });
        });
    })();
    </script>
    <script>
    (function () {
        function bindSearch(inpId, rowSel) {
            var inp = document.getElementById(inpId);
            if (!inp) return;
            inp.addEventListener('input', function () {
                var q = (inp.value || '').trim().toLowerCase();
                document.querySelectorAll(rowSel).forEach(function (el) {
                    el.style.display = (q === '' || (el.dataset.search || '').indexOf(q) !== -1) ? '' : 'none';
                });
            });
        }
        bindSearch('wsStudioInvOpdSearch', '.ws-studio-opd-row');

        var opdBadge = document.getElementById('wsStudioInvOpdBadge');
        var usrBadge = document.getElementById('wsStudioInvUserBadge');
        function refreshInvCounts() {
            if (opdBadge) opdBadge.textContent = document.querySelectorAll('.ws-studio-opd-chk:checked').length + ' OPD Dipilih';
            if (usrBadge) usrBadge.textContent = document.querySelectorAll('.ws-studio-user-chk:checked').length + ' Pengguna Dipilih';
        }
        document.querySelectorAll('.ws-studio-opd-chk, .ws-studio-user-chk').forEach(function (chk) {
            chk.addEventListener('change', refreshInvCounts);
        });

        var uInp  = document.getElementById('wsStudioInvUserSearch');
        var uBox  = document.getElementById('wsStudioInvUserList');
        var uUrl  = <?= json_encode(route_to('workspace.admin.events.meeting.search-users'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var uTimer = null;
        var uAbort = null;
        if (uInp) {
            uInp.addEventListener('input', function () {
                var qRaw = (uInp.value || '').trim();
                var q = qRaw.toLowerCase();
                document.querySelectorAll('.ws-studio-user-row').forEach(function (el) {
                    el.style.display = (q === '' || (el.dataset.search || '').indexOf(q) !== -1) ? '' : 'none';
                });
                clearTimeout(uTimer);
                if (qRaw.length >= 2 && uBox && uUrl) {
                    uTimer = setTimeout(function () {
                        if (uAbort) uAbort.abort();
                        uAbort = new AbortController();
                        fetch(uUrl + '?q=' + encodeURIComponent(qRaw), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: uAbort.signal
                        })
                            .then(function (r) { return r.ok ? r.json() : null; })
                            .then(function (res) {
                                if (!res || !Array.isArray(res.users)) return;
                                res.users.forEach(function (mu) {
                                    var uid = String(mu.id || '');
                                    if (!uid || uBox.querySelector('input.form-check-input[value="' + uid + '"]')) return;
                                    var lbl = document.createElement('label');
                                    lbl.className = 'd-flex align-items-center justify-content-between gap-2 py-1 px-2 border-bottom small ws-studio-user-row cursor-pointer';
                                    lbl.dataset.search = ((mu.name || '') + ' ' + (mu.nip || '') + ' ' + (mu.email || '') + ' ' + (mu.opd_name || '')).toLowerCase();
                                    var left = document.createElement('span');
                                    left.className = 'd-flex align-items-center gap-2 min-w-0';
                                    var chk = document.createElement('input');
                                    chk.type = 'checkbox';
                                    chk.name = 'invite_user_ids[]';
                                    chk.value = uid;
                                    chk.className = 'form-check-input ws-studio-user-chk';
                                    chk.addEventListener('change', refreshInvCounts);
                                    var txtWrap = document.createElement('span');
                                    txtWrap.className = 'text-truncate';
                                    var st = document.createElement('strong');
                                    st.textContent = mu.name || mu.username || 'User';
                                    txtWrap.appendChild(st);
                                    if (mu.opd_name) {
                                        var opdSpan = document.createElement('span');
                                        opdSpan.className = 'text-muted';
                                        opdSpan.textContent = ' · ' + mu.opd_name;
                                        txtWrap.appendChild(opdSpan);
                                    }
                                    left.appendChild(chk);
                                    left.appendChild(txtWrap);
                                    lbl.appendChild(left);
                                    if (mu.nip) {
                                        var nipSpan = document.createElement('span');
                                        nipSpan.className = 'text-muted text-nowrap';
                                        nipSpan.style.fontSize = '11px';
                                        nipSpan.textContent = mu.nip;
                                        lbl.appendChild(nipSpan);
                                    }
                                    uBox.appendChild(lbl);
                                });
                            }).catch(function () {});
                    }, 280);
                }
            });
        }
    })();
    </script>

<?php elseif ($activeTab === 'daftar_hadir'): ?>
    <?php
    $live = $meetingLiveSummary;
    $presentCount   = (int) ($live['total_present'] ?? 0);
    $notArrivedUser = $live['not_arrived_users'] ?? [];
    $notArrivedOpd  = $live['not_arrived_opds'] ?? [];
    $uninvitedList  = $live['uninvited_list'] ?? [];
    $presentList    = $live['present_list'] ?? [];
    ?>
    <div class="row g-3 mb-3">
        <!-- Kartu Kredensial QR Rapat & Kode Masuk -->
        <div class="col-lg-4">
            <div class="wsh-panel p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-qrcode text-primary me-1"></i>QR Code &amp; Kode Rapat</h2>
                    <span class="badge <?= $meetingAccess === 'closed' ? 'bg-warning text-dark' : 'bg-success text-white' ?>">
                        <?= $meetingAccess === 'closed' ? 'Tertutup' : 'Terbuka' ?>
                    </span>
                </div>
                <div class="text-center p-3 bg-light rounded-3 border mb-2">
                    <?php if (! empty($presenterQrDataUri)): ?>
                        <img src="<?= esc($presenterQrDataUri) ?>" alt="QR Masuk Rapat" class="img-fluid rounded-2 bg-white p-1 border" style="max-width: 170px;">
                    <?php endif; ?>
                    <?php if ($meetingAccess === 'closed'): ?>
                        <div class="mt-2 small text-muted">Kode Rapat Manual:</div>
                        <div class="h5 fw-bold font-monospace text-navy mb-0 user-select-all"><?= esc((string) ($event['meeting_code'] ?? '-')) ?></div>
                    <?php else: ?>
                        <div class="mt-2 small text-muted">Scan QR langsung masuk &amp; tercatat hadir</div>
                    <?php endif; ?>
                </div>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-sm btn-dark rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsEventPresenterModal">
                        <i class="fas fa-expand-arrows-alt me-1"></i>Mode Proyektor QR &amp; Live Monitor
                    </button>
                    <form action="<?= route_to('workspace.admin.events.meeting.regenerate', $eventId) ?>" method="post" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="text" name="custom_code" class="form-control form-control-sm text-uppercase font-monospace" placeholder="Kode baru (opsional)">
                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark rounded-3 text-nowrap fw-semibold">
                            <i class="fas fa-sync-alt"></i> Reset
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Panel Live Attendance Real-Time (Sudah Hadir, Belum Hadir, Non-Undangan) -->
        <div class="col-lg-8">
            <div class="wsh-panel p-4 h-100">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold text-navy mb-0">
                            <span class="badge bg-success-subtle text-success me-1"><i class="fas fa-circle fa-xs"></i> LIVE</span>
                            Live Attendance Real-Time
                        </h2>
                        <div class="small text-muted" id="wsMeetingLiveClock">Memantau kehadiran secara otomatis...</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-success text-white px-2 py-1" id="wsMtgLivePresentCnt"><?= $presentCount ?> Sudah Hadir</span>
                        <span class="badge bg-warning text-dark px-2 py-1" id="wsMtgLiveNotArrivedCnt"><?= count($notArrivedUser) ?> User &middot; <?= count($notArrivedOpd) ?> OPD Belum Hadir</span>
                        <span class="badge bg-info text-dark px-2 py-1" id="wsMtgLiveUninvitedCnt"><?= count($uninvitedList) ?> Non-Undangan</span>
                    </div>
                </div>

                <div class="mb-2">
                    <input type="search" id="wsMtgLiveSearchInput" class="form-control form-control-sm ws-ev-touch-input" placeholder="Cari cepat nama atau instansi di 3 kolom Live Attendance..." autocomplete="off">
                </div>
                <div class="row g-2" id="wsMeetingLiveColumns">
                    <div class="col-md-4">
                        <div class="p-2 rounded-3 border bg-light h-100">
                            <div class="small fw-bold text-success mb-2"><i class="fas fa-check-circle me-1"></i>Sudah Hadir (<span id="wsMtgLivePresHdrCnt"><?= count($presentList) ?></span>)</div>
                            <div class="d-flex flex-column gap-1 overflow-auto" style="max-height: 220px;" id="wsMtgLivePresentBox">
                                <?php if (empty($presentList)): ?>
                                    <div class="small text-muted fst-italic">Belum ada peserta hadir.</div>
                                <?php else: foreach ($presentList as $pr):
                                    $prUid  = (int) ($pr['user_id'] ?? 0);
                                    $prName = $pr['user_full_name'] ?: ($pr['guest_name'] ?? $pr['username'] ?? 'Peserta');
                                ?>
                                    <div class="p-2 rounded-2 bg-white border small ws-mtg-live-item" data-uid="reg_<?= (int) ($pr['id'] ?? 0) ?>" data-search="<?= esc(strtolower($prName . ' ' . ($pr['resolved_instansi'] ?? '')), 'attr') ?>">
                                        <div class="d-flex justify-content-between gap-1">
                                            <?php if ($prUid > 0): ?>
                                                <button type="button" class="ws-user-trigger text-start fw-bold text-navy text-truncate p-0 border-0 bg-transparent" data-ws-user-id="<?= $prUid ?>">
                                                    <?= esc($prName) ?>
                                                </button>
                                            <?php else: ?>
                                                <strong class="text-navy text-truncate"><?= esc($prName) ?> <span class="badge bg-secondary-subtle text-dark border" style="font-size:9px;">Non-Akun</span></strong>
                                            <?php endif; ?>
                                            <span class="text-success font-monospace flex-shrink-0" style="font-size:11px;"><?= ! empty($pr['attendance_recorded_at']) ? date('H:i', strtotime((string) $pr['attendance_recorded_at'])) : '' ?></span>
                                        </div>
                                        <div class="text-muted text-truncate" style="font-size:11px;"><?= esc($pr['resolved_instansi'] ?? '-') ?></div>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-2 rounded-3 border bg-light h-100">
                            <div class="small fw-bold text-warning-emphasis mb-2"><i class="far fa-clock me-1"></i>Undangan Belum Hadir</div>
                            <div class="d-flex flex-column gap-1 overflow-auto" style="max-height: 220px;" id="wsMtgLiveMissingBox">
                                <?php if (empty($notArrivedUser) && empty($notArrivedOpd)): ?>
                                    <div class="small text-success fst-italic">Seluruh daftar undangan sudah terwakili/hadir.</div>
                                <?php else: ?>
                                    <?php foreach ($notArrivedOpd as $opdMiss): ?>
                                        <div class="p-2 rounded-2 bg-white border small ws-mtg-live-item" data-search="<?= esc(strtolower($opdMiss['opd_name'] ?? ''), 'attr') ?>">
                                            <span class="badge bg-primary-subtle text-primary mb-1" style="font-size:10px;">OPD Belum Hadir</span>
                                            <strong class="d-block text-navy text-truncate"><?= esc($opdMiss['opd_name']) ?></strong>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php foreach ($notArrivedUser as $uMiss):
                                        $isMissManual = (($uMiss['source'] ?? 'user') === 'manual') || ((int) ($uMiss['user_id'] ?? 0) <= 0);
                                    ?>
                                        <div class="p-2 rounded-2 bg-white border small d-flex align-items-center justify-content-between gap-2 ws-mtg-live-item" data-search="<?= esc(strtolower(($uMiss['name'] ?? '') . ' ' . ($uMiss['institution'] ?? '')), 'attr') ?>">
                                            <div class="min-w-0">
                                                <?php if ($isMissManual): ?>
                                                    <span class="badge bg-secondary-subtle text-dark border mb-1" style="font-size:10px;">Undangan Manual</span>
                                                    <strong class="d-block text-navy text-truncate"><?= esc($uMiss['name']) ?></strong>
                                                <?php else: ?>
                                                    <button type="button" class="ws-user-trigger d-block w-100 text-start fw-bold text-navy text-truncate p-0 border-0 bg-transparent" data-ws-user-id="<?= (int) ($uMiss['user_id'] ?? 0) ?>">
                                                        <?= esc($uMiss['name']) ?>
                                                    </button>
                                                <?php endif; ?>
                                                <div class="text-muted text-truncate" style="font-size:11px;"><?= esc($uMiss['institution']) ?></div>
                                            </div>
                                            <?php if ($isMissManual): ?>
                                                <button type="button" class="btn btn-xs btn-outline-success rounded-2 flex-shrink-0 ws-mtg-quick-guest-present-btn"
                                                        data-guest-name="<?= esc((string) ($uMiss['name'] ?? ''), 'attr') ?>"
                                                        data-guest-institution="<?= esc((string) ($uMiss['institution'] ?? ''), 'attr') ?>"
                                                        data-guest-position="<?= esc((string) ($uMiss['role_label'] ?? ''), 'attr') ?>"
                                                        data-guest-contact="<?= esc((string) ($uMiss['contact'] ?? ''), 'attr') ?>"
                                                        data-manual-inv-id="<?= (int) ($uMiss['invitation_id'] ?? 0) ?>"
                                                        title="Tandai Hadir Peserta Manual Ini">
                                                    <i class="fas fa-check"></i> Hadir
                                                </button>
                                            <?php elseif ((int) ($uMiss['user_id'] ?? 0) > 0): ?>
                                                <button type="button" class="btn btn-xs btn-outline-success rounded-2 flex-shrink-0 ws-mtg-quick-present-btn"
                                                        data-user-id="<?= (int) $uMiss['user_id'] ?>"
                                                        title="Tandai Hadir Sekarang">
                                                    <i class="fas fa-check"></i> Hadir
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-2 rounded-3 border bg-light h-100">
                            <div class="small fw-bold text-info-emphasis mb-2"><i class="fas fa-user-plus me-1"></i>Peserta Non-Undangan (<span id="wsMtgLiveUninvHdrCnt"><?= count($uninvitedList) ?></span>)</div>
                            <div class="d-flex flex-column gap-1 overflow-auto" style="max-height: 220px;" id="wsMtgLiveUninvitedBox">
                                <?php if (empty($uninvitedList)): ?>
                                    <div class="small text-muted fst-italic">Tidak ada peserta di luar undangan.</div>
                                <?php else: foreach ($uninvitedList as $un):
                                    $unUid  = (int) ($un['user_id'] ?? 0);
                                    $unName = $un['user_full_name'] ?: ($un['guest_name'] ?? $un['username'] ?? 'Peserta');
                                ?>
                                    <div class="p-2 rounded-2 bg-white border small ws-mtg-live-item" data-search="<?= esc(strtolower($unName . ' ' . ($un['resolved_instansi'] ?? '')), 'attr') ?>">
                                        <?php if ($unUid > 0): ?>
                                            <button type="button" class="ws-user-trigger d-block w-100 text-start fw-bold text-navy text-truncate p-0 border-0 bg-transparent" data-ws-user-id="<?= $unUid ?>">
                                                <?= esc($unName) ?>
                                            </button>
                                        <?php else: ?>
                                            <strong class="d-block text-navy text-truncate"><?= esc($unName) ?> <span class="badge bg-secondary-subtle text-dark border" style="font-size:9px;">Non-Akun</span></strong>
                                        <?php endif; ?>
                                        <div class="text-muted text-truncate" style="font-size:11px;"><?= esc($un['resolved_instansi'] ?? '-') ?></div>
                                        <?php if (! empty($un['participation_reason'])): ?>
                                            <div class="text-info-emphasis mt-1" style="font-size:11px;">&ldquo;<?= esc($un['participation_reason']) ?>&rdquo;</div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Hadir & Pengaturan Urutan Manual (1, 2, 3...) -->
    <div class="wsh-panel p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-sort-numeric-down text-primary me-2"></i>Daftar Hadir Resmi &amp; Pengaturan Urutan Manual</h2>
                <p class="small text-muted mb-0">Atur angka urutan prioritas (<strong>1, 2, 3, ...</strong>) untuk pejabat/pimpinan tertentu. Peserta yang dikosongkan urutannya otomatis ditempatkan di bawah sesuai waktu registrasi/hadir.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsAddParticipantModal" data-default-mode="guest">
                    <i class="fas fa-user-plus me-1"></i>Tambah Manual
                </button>
                <a href="<?= route_to('workspace.admin.events.peserta.export-csv', $eventId) ?>" class="btn btn-sm btn-outline-success rounded-3 fw-semibold">
                    <i class="fas fa-file-csv me-1"></i>CSV
                </a>
                <a href="<?= route_to('workspace.admin.events.roster.print', $eventId) ?>" target="_blank" class="btn btn-sm btn-primary rounded-3 fw-semibold">
                    <i class="fas fa-print me-1"></i>Cetak Daftar Hadir
                </a>
            </div>
        </div>

        <div id="wsMtgRosterRefreshBanner" class="alert alert-info py-2 px-3 small fw-semibold d-none align-items-center justify-content-between gap-2 mb-3">
            <span><i class="fas fa-sync-alt me-1"></i>Terdapat pembaruan kehadiran baru (<strong id="wsMtgRosterRefreshCnt">0</strong> peserta hadir). Muat ulang agar tabel Daftar Hadir Resmi terbaru tampil.</span>
            <button type="button" class="btn btn-xs btn-primary rounded-pill px-3 fw-semibold" onclick="window.location.reload()">Muat Ulang Tabel</button>
        </div>

        <form id="wsMtgManualOrderForm" action="<?= route_to('workspace.admin.events.meeting.orders.save', $eventId) ?>" method="post">
            <?= csrf_field() ?>
            <div class="table-responsive">
                <table class="table align-middle mb-3 ws-mob-card-table" data-page-size="25" data-ws-title="Daftar Hadir Rapat">
                    <thead>
                        <tr>
                            <th width="70">No. Resmi</th>
                            <th width="130" class="no-sort no-export" data-nosort="1">Urutan Manual</th>
                            <th>Nama Peserta</th>
                            <th>Instansi / OPD &amp; Jabatan</th>
                            <th>Status Undangan</th>
                            <th>Waktu Hadir</th>
                            <th class="text-end no-sort no-export" data-nosort="1">Tandai Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orderedRegs)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada peserta tercatat di ruang rapat.</td></tr>
                        <?php else: foreach ($orderedRegs as $idx => $pr):
                            $invStat = (string) ($pr['invitation_status'] ?? 'general');
                            $attSt   = strtolower((string) ($pr['attendance_status'] ?? ''));
                            $isGuestPr = ! empty($pr['is_guest']) || (int) ($pr['user_id'] ?? 0) <= 0;
                            $invBadge = match ($invStat) {
                                'invited_user'   => '<span class="badge bg-success-subtle text-success">Undangan (User)</span>',
                                'invited_opd'    => '<span class="badge bg-primary-subtle text-primary">Undangan (OPD)</span>',
                                'invited_manual' => '<span class="badge bg-info-subtle text-info-emphasis border">Undangan (Manual)</span>',
                                'uninvited'      => '<span class="badge bg-warning-subtle text-warning-emphasis">Non-Undangan</span>',
                                default          => '<span class="badge bg-light text-dark border">Umum</span>',
                            };
                        ?>
                            <tr>
                                <td data-label="No. Resmi" class="fw-bold text-navy text-center"><?= (int) $pr['effective_order'] ?></td>
                                <td data-label="Urutan Manual" class="no-export">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <input type="number" min="1" name="manual_orders[<?= (int) $pr['id'] ?>]"
                                               value="<?= ! empty($pr['manual_order']) ? (int) $pr['manual_order'] : '' ?>"
                                               class="form-control form-control-sm text-center fw-bold ws-ev-touch-input ws-mtg-order-inp"
                                               style="width: 66px;" placeholder="Auto">
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-2 ws-mtg-ord-up" style="min-height:34px;min-width:28px;" title="Naikkan Prioritas Urutan"><i class="fas fa-arrow-up"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-2 ws-mtg-ord-dn" style="min-height:34px;min-width:28px;" title="Turunkan Urutan"><i class="fas fa-arrow-down"></i></button>
                                    </div>
                                </td>
                                <td data-label="Nama Peserta">
                                    <?php if (! $isGuestPr): ?>
                                        <button type="button" class="ws-user-trigger text-start" data-ws-user-id="<?= (int) $pr['user_id'] ?>">
                                            <?= esc($pr['user_full_name'] ?: $pr['username']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                        </button>
                                        <div class="small text-muted"><?= esc($pr['email'] ?? '-') ?></div>
                                    <?php else: ?>
                                        <div class="fw-bold text-navy">
                                            <?= esc($pr['user_full_name'] ?: ($pr['guest_name'] ?? 'Peserta Manual')) ?>
                                            <span class="badge bg-secondary-subtle text-dark border ms-1" style="font-size:10px;">Non-Akun</span>
                                        </div>
                                        <div class="small text-muted"><?= esc(($pr['email'] ?? '') ?: (($pr['guest_phone'] ?? '') ?: (($pr['nip'] ?? '') ?: '-'))) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Instansi / Jabatan" class="small">
                                    <div class="fw-semibold text-dark"><?= esc($pr['resolved_instansi'] ?? '-') ?></div>
                                    <div class="text-muted"><?= esc($pr['resolved_jabatan'] ?? '-') ?></div>
                                </td>
                                <td data-label="Status Undangan" class="small">
                                    <?= $invBadge ?>
                                    <?php if ($invStat === 'uninvited' && ! empty($pr['participation_reason'])): ?>
                                        <div class="text-muted mt-1" style="font-size:11px;"><?= esc($pr['participation_reason']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Waktu Hadir" class="small text-nowrap">
                                    <?php if ($attSt === 'present'): ?>
                                        <span class="badge bg-success-subtle text-success"><i class="fas fa-check me-1"></i>Hadir</span>
                                        <div class="text-muted font-monospace mt-1" style="font-size:11px;">
                                            <?= ! empty($pr['attendance_recorded_at']) ? date('d/m H:i', strtotime((string) $pr['attendance_recorded_at'])) : '-' ?>
                                        </div>
                                    <?php elseif ($attSt === 'excused'): ?>
                                        <span class="badge bg-info-subtle text-info">Izin</span>
                                    <?php elseif ($attSt === 'absent'): ?>
                                        <span class="badge bg-danger-subtle text-danger">Tidak Hadir</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">Terdaftar</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Aksi" class="text-end text-nowrap no-export">
                                    <button type="button"
                                            data-att-url="<?= esc(route_to('workspace.admin.events.registration.attendance', $eventId, (int) $pr['id']), 'attr') ?>"
                                            data-att-val="present"
                                            class="btn btn-xs <?= $attSt === 'present' ? 'btn-success' : 'btn-outline-success' ?> rounded-2 ws-mtg-att-btn" title="Tandai Hadir">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button"
                                            data-att-url="<?= esc(route_to('workspace.admin.events.registration.attendance', $eventId, (int) $pr['id']), 'attr') ?>"
                                            data-att-val="excused"
                                            class="btn btn-xs <?= $attSt === 'excused' ? 'btn-info text-white' : 'btn-outline-info' ?> rounded-2 ws-mtg-att-btn" title="Tandai Izin">
                                        Izin
                                    </button>
                                    <button type="button"
                                            data-att-url="<?= esc(route_to('workspace.admin.events.registration.attendance', $eventId, (int) $pr['id']), 'attr') ?>"
                                            data-att-val="absent"
                                            class="btn btn-xs <?= $attSt === 'absent' ? 'btn-danger text-white' : 'btn-outline-danger' ?> rounded-2 ws-mtg-att-btn" title="Tandai Tidak Hadir">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php if ($isGuestPr): ?>
                                        <button type="button"
                                                class="btn btn-xs btn-outline-primary rounded-2 ws-mtg-edit-guest-btn"
                                                data-action="<?= esc(route_to('workspace.admin.events.peserta.update-manual', $eventId, (int) $pr['id']), 'attr') ?>"
                                                data-guest-name="<?= esc((string) ($pr['guest_name'] ?? $pr['user_full_name'] ?? ''), 'attr') ?>"
                                                data-guest-identifier="<?= esc((string) ($pr['nip'] ?? ''), 'attr') ?>"
                                                data-guest-email="<?= esc((string) ($pr['email'] ?? ''), 'attr') ?>"
                                                data-guest-phone="<?= esc((string) ($pr['guest_phone'] ?? $pr['phone'] ?? ''), 'attr') ?>"
                                                data-institution="<?= esc((string) ($pr['resolved_instansi'] ?? ''), 'attr') ?>"
                                                data-position="<?= esc((string) ($pr['resolved_jabatan'] ?? ''), 'attr') ?>"
                                                data-invitation-status="<?= esc($invStat, 'attr') ?>"
                                                data-reason="<?= esc((string) ($pr['participation_reason'] ?? ''), 'attr') ?>"
                                                title="Edit Data Peserta Non-Akun">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-danger rounded-2 ws-mtg-del-part-btn"
                                            data-del-url="<?= esc(route_to('workspace.admin.events.peserta.delete', $eventId, (int) $pr['id']), 'attr') ?>"
                                            data-del-name="<?= esc((string) ($pr['user_full_name'] ?: ($pr['guest_name'] ?? 'Peserta')), 'attr') ?>"
                                            title="Hapus dari Daftar Hadir">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (! empty($orderedRegs)): ?>
                <div id="wsMtgDupOrderWarn" class="alert alert-warning py-2 px-3 small fw-semibold d-none mb-2">
                    <i class="fas fa-exclamation-triangle me-1"></i>Terdapat nomor urut manual yang duplikat. Sesuaikan agar penomoran daftar hadir unik.
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                    <button type="submit" formaction="<?= route_to('workspace.admin.events.meeting.orders.reset', $eventId) ?>" class="btn btn-sm btn-outline-secondary rounded-3">
                        <i class="fas fa-undo me-1"></i>Reset Semua ke Urutan Waktu Otomatis
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-3 px-4 fw-semibold">
                        <i class="fas fa-save me-1"></i>Simpan Urutan Daftar Hadir
                    </button>
                </div>
            <?php endif; ?>
        </form>
        <form id="wsMtgIsolatedAttForm" action="" method="post" class="d-none">
            <?= csrf_field() ?>
            <input type="hidden" name="attendance_status" id="wsMtgIsolatedAttVal" value="present">
        </form>
        <form id="wsMtgQuickAddPresentForm" action="<?= route_to('workspace.admin.events.peserta.add', $eventId) ?>" method="post" class="d-none">
            <?= csrf_field() ?>
            <input type="hidden" name="entry_mode" value="user">
            <input type="hidden" name="user_id" id="wsMtgQuickAddPresentUid" value="">
            <input type="hidden" name="mark_present" value="1">
        </form>
        <form id="wsMtgQuickAddGuestForm" action="<?= route_to('workspace.admin.events.peserta.add', $eventId) ?>" method="post" class="d-none">
            <?= csrf_field() ?>
            <input type="hidden" name="entry_mode" value="guest">
            <input type="hidden" name="guest_name" id="wsMtgQuickGuestName" value="">
            <input type="hidden" name="attendance_institution" id="wsMtgQuickGuestInst" value="">
            <input type="hidden" name="attendance_position" id="wsMtgQuickGuestPos" value="">
            <input type="hidden" name="guest_phone" id="wsMtgQuickGuestPhone" value="">
            <input type="hidden" name="manual_invitation_id" id="wsMtgQuickGuestInvId" value="0">
            <input type="hidden" name="invitation_status" value="invited_manual">
            <input type="hidden" name="attendance_status" value="present">
        </form>
        <form id="wsMtgDeletePartForm" action="" method="post" class="d-none">
            <?= csrf_field() ?>
        </form>
    </div>

    <?php
    $liveStatsUrl = route_to('workspace.admin.events.attendance.live', $eventId);
    $mtgStatusLower = strtolower(trim((string) ($event['status'] ?? 'open_registration')));
    $isMtgClosedState = in_array($mtgStatusLower, ['draft', 'finished', 'cancelled', 'archived'], true);
    echo view('main/workspace/pages/admin/event/_presenter_modal', [
        'event'              => $event,
        'attCode'            => (string) ($event['meeting_code'] ?? 'RAPAT'),
        'attendanceState'    => $isMtgClosedState ? 'closed' : 'open',
        'attendanceSnapshot' => $attendanceSnapshot ?? [],
        'checkinDirectUrl'   => $meetingEntryUrl,
        'presenterQrDataUri' => $presenterQrDataUri ?? '',
        'liveStatsUrl'       => $liveStatsUrl,
        'jpValue'            => 0,
        'meetingPlatform'    => $meetingPlatform ?? null,
    ]);
    ?>
    <script>
    (function () {
        var liveUrl = <?= json_encode($liveStatsUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var clk = document.getElementById('wsMeetingLiveClock');
        var lastPresentIds = {};
        var lastLiveSig = '';
        document.querySelectorAll('#wsMtgLivePresentBox > div').forEach(function (el) {
            if (el.dataset && el.dataset.uid) lastPresentIds[el.dataset.uid] = true;
        });

        function escHtml(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function fmtHm(dtStr) {
            if (!dtStr) return '';
            var m = String(dtStr).match(/\s(\d{2}:\d{2})/);
            return m ? m[1] : '';
        }

        function renderLiveLists(ml) {
            var pBox = document.getElementById('wsMtgLivePresentBox');
            var mBox = document.getElementById('wsMtgLiveMissingBox');
            var uBox = document.getElementById('wsMtgLiveUninvitedBox');
            if (pBox && Array.isArray(ml.present_list)) {
                var pHdr = document.getElementById('wsMtgLivePresHdrCnt');
                if (pHdr) pHdr.textContent = String(ml.present_list.length);
                if (!ml.present_list.length) {
                    pBox.innerHTML = '<div class="small text-muted fst-italic">Belum ada peserta hadir.</div>';
                } else {
                    pBox.innerHTML = ml.present_list.map(function (pr) {
                        var nm = pr.user_full_name || pr.guest_name || pr.username || 'Peserta';
                        var uid = pr.user_id ? String(pr.user_id) : '';
                        var regKey = pr.id ? ('reg_' + String(pr.id)) : uid;
                        var isNew = regKey && Object.keys(lastPresentIds).length && !lastPresentIds[regKey];
                        if (regKey) lastPresentIds[regKey] = true;
                        var guestTag = (!uid || pr.is_guest) ? ' <span class="badge bg-secondary-subtle text-dark border" style="font-size:9px;">Non-Akun</span>' : '';
                        var nameEl = uid
                            ? '<button type="button" class="ws-user-trigger text-start fw-bold text-navy text-truncate p-0 border-0 bg-transparent" data-ws-user-id="' + escHtml(uid) + '">' + escHtml(nm) + '</button>'
                            : '<strong class="text-navy text-truncate">' + escHtml(nm) + guestTag + '</strong>';
                        return '<div class="p-2 rounded-2 bg-white border small ' + (isNew ? 'border-success bg-success-subtle' : '') + '" data-uid="' + escHtml(regKey) + '">'
                            + '<div class="d-flex justify-content-between gap-1">'
                            + nameEl
                            + '<span class="text-success font-monospace flex-shrink-0" style="font-size:11px;">' + escHtml(fmtHm(pr.attendance_recorded_at)) + '</span>'
                            + '</div>'
                            + '<div class="text-muted text-truncate" style="font-size:11px;">' + escHtml(pr.resolved_instansi || '-') + '</div>'
                            + '</div>';
                    }).join('');
                }
            }
            if (mBox) {
                var opds = Array.isArray(ml.not_arrived_opds) ? ml.not_arrived_opds : [];
                var usrs = Array.isArray(ml.not_arrived_users) ? ml.not_arrived_users : [];
                if (!opds.length && !usrs.length) {
                    mBox.innerHTML = '<div class="small text-success fst-italic">Seluruh daftar undangan sudah terwakili/hadir.</div>';
                } else {
                    var html = '';
                    opds.forEach(function (o) {
                        html += '<div class="p-2 rounded-2 bg-white border small"><span class="badge bg-primary-subtle text-primary mb-1" style="font-size:10px;">OPD Belum Hadir</span><strong class="d-block text-navy text-truncate">' + escHtml(o.opd_name) + '</strong></div>';
                    });
                    usrs.forEach(function (u) {
                        var isMan = (u.source === 'manual') || (!u.user_id || parseInt(u.user_id, 10) <= 0);
                        var uId = u.user_id ? String(u.user_id) : '';
                        var uNameEl = isMan
                            ? '<span class="badge bg-secondary-subtle text-dark border mb-1" style="font-size:10px;">Undangan Manual</span><strong class="d-block text-navy text-truncate">' + escHtml(u.name) + '</strong>'
                            : (uId
                                ? '<button type="button" class="ws-user-trigger d-block w-100 text-start fw-bold text-navy text-truncate p-0 border-0 bg-transparent" data-ws-user-id="' + escHtml(uId) + '">' + escHtml(u.name) + '</button>'
                                : '<strong class="d-block text-navy text-truncate">' + escHtml(u.name) + '</strong>');
                        var qBtn = isMan
                            ? '<button type="button" class="btn btn-xs btn-outline-success rounded-2 flex-shrink-0 ws-mtg-quick-guest-present-btn" data-guest-name="' + escHtml(u.name || '') + '" data-guest-institution="' + escHtml(u.institution || '') + '" data-guest-position="' + escHtml(u.role_label || '') + '" data-guest-contact="' + escHtml(u.contact || '') + '" data-manual-inv-id="' + escHtml(String(u.invitation_id || 0)) + '" title="Tandai Hadir Peserta Manual Ini"><i class="fas fa-check"></i> Hadir</button>'
                            : (uId
                                ? '<button type="button" class="btn btn-xs btn-outline-success rounded-2 flex-shrink-0 ws-mtg-quick-present-btn" data-user-id="' + escHtml(uId) + '" title="Tandai Hadir Sekarang"><i class="fas fa-check"></i> Hadir</button>'
                                : '');
                        html += '<div class="p-2 rounded-2 bg-white border small d-flex align-items-center justify-content-between gap-2"><div class="min-w-0">' + uNameEl + '<div class="text-muted text-truncate" style="font-size:11px;">' + escHtml(u.institution) + '</div></div>' + qBtn + '</div>';
                    });
                    mBox.innerHTML = html;
                }
            }
            if (uBox && Array.isArray(ml.uninvited_list)) {
                var uHdr = document.getElementById('wsMtgLiveUninvHdrCnt');
                if (uHdr) uHdr.textContent = String(ml.uninvited_list.length);
                if (!ml.uninvited_list.length) {
                    uBox.innerHTML = '<div class="small text-muted fst-italic">Tidak ada peserta di luar undangan.</div>';
                } else {
                    uBox.innerHTML = ml.uninvited_list.map(function (un) {
                        var nm = un.user_full_name || un.guest_name || un.username || 'Peserta';
                        var unId = un.user_id ? String(un.user_id) : '';
                        var unEl = unId
                            ? '<button type="button" class="ws-user-trigger d-block w-100 text-start fw-bold text-navy text-truncate p-0 border-0 bg-transparent" data-ws-user-id="' + escHtml(unId) + '">' + escHtml(nm) + '</button>'
                            : '<strong class="d-block text-navy text-truncate">' + escHtml(nm) + ' <span class="badge bg-secondary-subtle text-dark border" style="font-size:9px;">Non-Akun</span></strong>';
                        var rs = un.participation_reason ? '<div class="text-info-emphasis mt-1" style="font-size:11px;">&ldquo;' + escHtml(un.participation_reason) + '&rdquo;</div>' : '';
                        return '<div class="p-2 rounded-2 bg-white border small ws-mtg-live-item" data-search="' + escHtml(String(nm + ' ' + (un.resolved_instansi || '')).toLowerCase()) + '">' + unEl + '<div class="text-muted text-truncate" style="font-size:11px;">' + escHtml(un.resolved_instansi || '-') + '</div>' + rs + '</div>';
                    }).join('');
                }
            }
            applyLiveBoxSearch();
        }

        var liveBoxSearch = document.getElementById('wsMtgLiveSearchInput');
        function applyLiveBoxSearch() {
            if (!liveBoxSearch) return;
            var q = (liveBoxSearch.value || '').trim().toLowerCase();
            document.querySelectorAll('#wsMeetingLiveColumns .ws-mtg-live-item').forEach(function (card) {
                var hay = (card.getAttribute('data-search') || card.textContent || '').toLowerCase();
                card.classList.toggle('d-none', q !== '' && hay.indexOf(q) === -1);
            });
        }
        if (liveBoxSearch) {
            liveBoxSearch.addEventListener('input', applyLiveBoxSearch);
        }

        if (liveUrl) {
            setInterval(function () {
                if (document.hidden) return;
                fetch(liveUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) {
                        if (!r.ok) throw new Error('HTTP ' + r.status);
                        return r.json();
                    })
                    .then(function (d) {
                        if (!d || !d.meeting_live) return;
                        var ml = d.meeting_live;
                        if (d.signature && d.signature === lastLiveSig) {
                            if (clk && d.server_time) clk.textContent = 'Terakhir disinkronkan: ' + d.server_time + ' WIB';
                            return;
                        }
                        lastLiveSig = d.signature || '';
                        var pBadge = document.getElementById('wsMtgLivePresentCnt');
                        var mBadge = document.getElementById('wsMtgLiveNotArrivedCnt');
                        var uBadge = document.getElementById('wsMtgLiveUninvitedCnt');
                        if (pBadge) pBadge.textContent = (ml.total_present || 0) + ' Sudah Hadir';
                        if (mBadge) mBadge.textContent = (ml.not_arrived_user_count || 0) + ' User · ' + (ml.not_arrived_opd_count || 0) + ' OPD Belum Hadir';
                        if (uBadge) uBadge.textContent = (ml.uninvited_present_count || 0) + ' Non-Undangan';
                        renderLiveLists(ml);
                        if (clk && d.server_time) clk.textContent = 'Terakhir disinkronkan: ' + d.server_time + ' WIB';
                        var curPres = parseInt(ml.total_present || 0, 10);
                        var curReg = parseInt(ml.total_registered || 0, 10);
                        var initPres = <?= (int) ($meetingLiveSummary['total_present'] ?? 0) ?>;
                        var initReg  = <?= (int) ($meetingLiveSummary['total_registered'] ?? 0) ?>;
                        var refBanner = document.getElementById('wsMtgRosterRefreshBanner');
                        var refCnt = document.getElementById('wsMtgRosterRefreshCnt');
                        if (refBanner && (curPres !== initPres || curReg !== initReg)) {
                            if (refCnt) refCnt.textContent = String(curPres);
                            refBanner.classList.remove('d-none');
                            refBanner.classList.add('d-flex');
                        }
                    }).catch(function () {
                        if (clk) clk.innerHTML = '<span class="text-warning-emphasis"><i class="fas fa-exclamation-circle me-1"></i>Koneksi sinkronisasi terganggu — mencoba ulang...</span>';
                    });
            }, 4500);
        }

        // Kontrol urutan cepat Naik/Turun (swap dengan baris tetangga / alokasi nilai) + Deteksi Duplikat
        var orderInputs = Array.from(document.querySelectorAll('.ws-mtg-order-inp'));
        var dupWarn = document.getElementById('wsMtgDupOrderWarn');
        function checkOrderDups() {
            if (!dupWarn) return;
            var seen = {};
            var hasDup = false;
            orderInputs.forEach(function (inp) {
                var v = parseInt(inp.value || '0', 10);
                if (v > 0) {
                    if (seen[v]) hasDup = true;
                    seen[v] = true;
                }
            });
            dupWarn.classList.toggle('d-none', !hasDup);
        }
        function nextMaxManualOrder() {
            var max = 0;
            orderInputs.forEach(function (inp) {
                var v = parseInt(inp.value || '0', 10);
                if (v > max) max = v;
            });
            return max + 1;
        }
        orderInputs.forEach(function (inp) { inp.addEventListener('input', checkOrderDups); });
        function findVisibleRowSibling(tr, dir) {
            var sib = dir < 0 ? tr.previousElementSibling : tr.nextElementSibling;
            while (sib) {
                if (sib.style.display !== 'none' && sib.querySelector('.ws-mtg-order-inp')) {
                    return sib;
                }
                sib = dir < 0 ? sib.previousElementSibling : sib.nextElementSibling;
            }
            return null;
        }
        document.querySelectorAll('.ws-mtg-ord-up').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tr = btn.closest('tr');
                var inp = tr?.querySelector('.ws-mtg-order-inp');
                if (!inp) return;
                var prevTr = findVisibleRowSibling(tr, -1);
                var prevInp = prevTr ? prevTr.querySelector('.ws-mtg-order-inp') : null;
                var cur = parseInt(inp.value || '0', 10);
                var prevVal = prevInp ? parseInt(prevInp.value || '0', 10) : 0;
                if (prevInp && cur > 0 && prevVal > 0) {
                    inp.value = String(prevVal);
                    prevInp.value = String(cur);
                } else {
                    inp.value = cur > 1 ? String(cur - 1) : '1';
                }
                checkOrderDups();
            });
        });
        document.querySelectorAll('.ws-mtg-ord-dn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tr = btn.closest('tr');
                var inp = tr?.querySelector('.ws-mtg-order-inp');
                if (!inp) return;
                var nextTr = findVisibleRowSibling(tr, 1);
                var nextInp = nextTr ? nextTr.querySelector('.ws-mtg-order-inp') : null;
                var cur = parseInt(inp.value || '0', 10);
                var nextVal = nextInp ? parseInt(nextInp.value || '0', 10) : 0;
                if (nextInp && cur > 0 && nextVal > 0) {
                    inp.value = String(nextVal);
                    nextInp.value = String(cur);
                } else if (cur > 0) {
                    inp.value = String(cur + 1);
                } else {
                    inp.value = String(nextMaxManualOrder());
                }
                checkOrderDups();
            });
        });
        checkOrderDups();
        var isoAttForm = document.getElementById('wsMtgIsolatedAttForm');
        var isoAttVal  = document.getElementById('wsMtgIsolatedAttVal');
        document.querySelectorAll('.ws-mtg-att-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var dirty = orderInputs.some(function (i) { return i.value !== i.defaultValue; });
                if (dirty && !window.confirm('Ada perubahan angka urutan manual yang belum disimpan. Lanjutkan menandai kehadiran dan muat ulang?')) {
                    return;
                }
                if (isoAttForm && isoAttVal) {
                    isoAttForm.action = btn.dataset.attUrl || '';
                    isoAttVal.value   = btn.dataset.attVal || 'present';
                    isoAttForm.submit();
                }
            });
        });
        var quickAddForm   = document.getElementById('wsMtgQuickAddPresentForm');
        var quickAddUid    = document.getElementById('wsMtgQuickAddPresentUid');
        var quickGuestFrm  = document.getElementById('wsMtgQuickAddGuestForm');
        var quickGName     = document.getElementById('wsMtgQuickGuestName');
        var quickGInst     = document.getElementById('wsMtgQuickGuestInst');
        var quickGPos      = document.getElementById('wsMtgQuickGuestPos');
        var quickGPhone    = document.getElementById('wsMtgQuickGuestPhone');
        var quickGInvId    = document.getElementById('wsMtgQuickGuestInvId');
        var delPartFrm     = document.getElementById('wsMtgDeletePartForm');
        document.addEventListener('click', function (ev) {
            if (!ev.target || !ev.target.closest) return;
            var btn = ev.target.closest('.ws-mtg-quick-present-btn');
            if (btn && quickAddForm && quickAddUid) {
                var dirtyOrd = orderInputs.some(function (i) { return i.value !== i.defaultValue; });
                if (dirtyOrd && !window.confirm('Ada perubahan angka urutan manual yang belum disimpan. Lanjutkan menandai hadir?')) return;
                var uid = btn.getAttribute('data-user-id') || '';
                if (!uid || btn.disabled) return;
                btn.disabled = true;
                quickAddUid.value = uid;
                quickAddForm.submit();
                return;
            }
            var gBtn = ev.target.closest('.ws-mtg-quick-guest-present-btn');
            if (gBtn && quickGuestFrm && quickGName) {
                var dirtyOrdG = orderInputs.some(function (i) { return i.value !== i.defaultValue; });
                if (dirtyOrdG && !window.confirm('Ada perubahan angka urutan manual yang belum disimpan. Lanjutkan menandai hadir?')) return;
                var gn = gBtn.getAttribute('data-guest-name') || '';
                if (!gn || gBtn.disabled) return;
                gBtn.disabled = true;
                quickGName.value = gn;
                if (quickGInst) quickGInst.value = gBtn.getAttribute('data-guest-institution') || '';
                if (quickGPos) quickGPos.value = gBtn.getAttribute('data-guest-position') || '';
                if (quickGPhone) quickGPhone.value = gBtn.getAttribute('data-guest-contact') || '';
                if (quickGInvId) quickGInvId.value = gBtn.getAttribute('data-manual-inv-id') || '0';
                quickGuestFrm.submit();
                return;
            }
            var dBtn = ev.target.closest('.ws-mtg-del-part-btn');
            if (dBtn && delPartFrm) {
                var dUrl = dBtn.getAttribute('data-del-url') || '';
                var dNm  = dBtn.getAttribute('data-del-name') || 'peserta ini';
                if (!dUrl) return;
                var proceedDel = function () { delPartFrm.action = dUrl; delPartFrm.submit(); };
                if (window.BegawiModal && typeof window.BegawiModal.confirm === 'function') {
                    window.BegawiModal.confirm('Hapus Peserta', 'Hapus "' + dNm + '" dari daftar hadir rapat?', proceedDel, 'danger', 'Hapus');
                } else if (window.confirm('Hapus "' + dNm + '" dari daftar hadir rapat?')) {
                    proceedDel();
                }
            }
        });
    })();
    </script>

<?php elseif ($activeTab === 'polling'): ?>
    <div class="row g-3">
        <div class="col-lg-5">
            <form action="<?= route_to('workspace.admin.events.meeting.polls.create', $eventId) ?>" method="post" class="wsh-panel p-4">
                <?= csrf_field() ?>
                <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-poll text-primary me-2"></i>Buat Polling Keputusan Rapat</h2>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Pertanyaan / Keputusan <span class="text-danger">*</span></label>
                    <input type="text" name="question" class="form-control form-control-sm" required placeholder="Contoh: Opsi jadwal penandatanganan kontrak kolektif?">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Keterangan Tambahan</label>
                    <input type="text" name="description" class="form-control form-control-sm" placeholder="Opsional...">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Pilihan Jawaban (1 baris per opsi, min. 2) <span class="text-danger">*</span></label>
                    <textarea name="options_text" rows="4" class="form-control form-control-sm" required placeholder="Setuju Opsi A&#10;Setuju Opsi B&#10;Perlu Pembahasan Lanjutan"></textarea>
                </div>
                <div class="d-flex flex-wrap gap-3 mb-3 small">
                    <label class="form-check m-0">
                        <input type="checkbox" name="allow_multiple" value="1" class="form-check-input"> Boleh pilih >1 opsi
                    </label>
                    <label class="form-check m-0">
                        <input type="checkbox" name="is_anonymous" value="1" class="form-check-input"> Suara Anonim
                    </label>
                </div>
                <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-plus-circle me-1"></i>Terbitkan Polling Sekarang
                </button>
            </form>
        </div>

        <div class="col-lg-7">
            <div class="wsh-panel p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-bold text-navy mb-0">Daftar &amp; Hasil Polling Rapat (<?= count($meetingPolls) ?>)</h2>
                    <?php if (! empty($meetingPolls)): ?>
                        <a href="<?= route_to('workspace.admin.events.meeting.polls.csv', $eventId) ?>" class="btn btn-sm btn-outline-success rounded-3">
                            <i class="fas fa-file-csv me-1"></i>Ekspor CSV Polling
                        </a>
                    <?php endif; ?>
                </div>
                <?php $pollPresentBase = max(0, (int) ($meetingLiveSummary['total_present'] ?? 0)); ?>
                <?php if (empty($meetingPolls)): ?>
                    <div class="text-center text-muted py-4 small">Belum ada polling pemungutan suara dibuat untuk rapat ini.</div>
                <?php else: foreach ($meetingPolls as $poll):
                    $pStat = (string) ($poll['status'] ?? 'open');
                    $pVoters = (int) ($poll['total_voters'] ?? 0);
                    $pQuorumPct = $pollPresentBase > 0 ? min(100, round(($pVoters / $pollPresentBase) * 100, 1)) : 0;
                ?>
                    <div class="p-3 rounded-3 border bg-light mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                    <span class="badge <?= $pStat === 'open' ? 'bg-success text-white' : 'bg-secondary text-white' ?>">
                                        <?= $pStat === 'open' ? 'POLLING DIBUKA' : 'DITUTUP' ?>
                                    </span>
                                    <span class="badge <?= ! empty($poll['is_anonymous']) ? 'bg-dark-subtle text-dark border' : 'bg-info-subtle text-info border' ?>">
                                        <?= ! empty($poll['is_anonymous']) ? 'Suara Anonim' : 'Terbuka' ?>
                                    </span>
                                    <?php if (! empty($poll['allow_multiple'])): ?>
                                        <span class="badge bg-light text-dark border">Multi-Opsi</span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="h6 fw-bold text-navy mb-0"><?= esc($poll['question']) ?></h3>
                                <?php if (! empty($poll['description'])): ?><p class="small text-muted mb-0"><?= esc($poll['description']) ?></p><?php endif; ?>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <form action="<?= route_to('workspace.admin.events.meeting.polls.copy-minutes', $eventId, (int) $poll['id']) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-xs btn-outline-primary rounded-2" title="Salin ringkasan hasil polling ini ke Keputusan Rapat pada Notulen">
                                        <i class="fas fa-copy me-1"></i>Salin ke Notulen
                                    </button>
                                </form>
                                <form action="<?= route_to('workspace.admin.events.meeting.polls.status', $eventId, (int) $poll['id']) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="<?= $pStat === 'open' ? 'closed' : 'open' ?>">
                                    <button type="submit" class="btn btn-xs <?= $pStat === 'open' ? 'btn-outline-warning text-dark' : 'btn-outline-success' ?> rounded-2">
                                        <?= $pStat === 'open' ? 'Tutup Polling' : 'Buka Lagi' ?>
                                    </button>
                                </form>
                                <form action="<?= route_to('workspace.admin.events.meeting.polls.delete', $eventId, (int) $poll['id']) ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-xs btn-outline-danger rounded-2" data-confirm="Hapus polling ini beserta seluruh suara yang sudah masuk?" data-title="Hapus Polling" data-type="danger" data-btn-text="Hapus"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </div>
                        </div>
                        <div class="d-flex flex-column gap-2 mt-2">
                            <?php foreach ($poll['options'] as $opt): ?>
                                <div class="p-2 rounded-2 bg-white border small">
                                    <div class="d-flex justify-content-between fw-semibold mb-1">
                                        <span><?= esc($opt['label']) ?></span>
                                        <span class="text-primary"><?= (int) $opt['vote_count'] ?> suara (<?= (float) $opt['percentage'] ?>%)</span>
                                    </div>
                                    <div class="progress" style="height:6px;">
                                        <div class="progress-bar bg-primary" style="width:<?= (float) $opt['percentage'] ?>%;"></div>
                                    </div>
                                    <?php if (! empty($opt['voter_items'])): ?>
                                        <div class="text-muted mt-1 d-flex flex-wrap align-items-center gap-1" style="font-size:11px;">
                                            <span>Pemilih:</span>
                                            <?php foreach ($opt['voter_items'] as $vIdx => $vi): ?>
                                                <?php if ((int) ($vi['id'] ?? 0) > 0): ?>
                                                    <button type="button" class="ws-user-trigger text-primary fw-semibold p-0 border-0 bg-transparent" data-ws-user-id="<?= (int) $vi['id'] ?>"><?= esc($vi['name']) ?></button><?= ($vIdx < count($opt['voter_items']) - 1) ? '<span>,</span>' : '' ?>
                                                <?php else: ?>
                                                    <span><?= esc($vi['name']) ?></span><?= ($vIdx < count($opt['voter_items']) - 1) ? '<span>,</span>' : '' ?>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php elseif (! empty($opt['voters'])): ?>
                                        <div class="text-muted mt-1" style="font-size:11px;">Pemilih: <?= esc(implode(', ', $opt['voters'])) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted mt-2">
                            <span>Total Pemilih Berpartisipasi: <strong><?= $pVoters ?> peserta</strong></span>
                            <span>Rasio Partisipasi: <strong class="text-primary"><?= $pollPresentBase > 0 ? ($pVoters . ' / ' . $pollPresentBase . ' hadir (' . $pQuorumPct . '%)') : ($pVoters . ' suara masuk') ?></strong></span>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'dokumentasi'): ?>
    <div class="row g-3">
        <div class="col-lg-5">
            <form action="<?= route_to('workspace.admin.events.meeting.docs.upload', $eventId) ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-4 mb-3">
                <?= csrf_field() ?>
                <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-camera text-primary me-2"></i>Unggah Foto / Dokumentasi Rapat</h2>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Judul / Keterangan Foto</label>
                    <input type="text" name="caption" class="form-control form-control-sm" placeholder="Contoh: Suasana Pembahasan & Pimpinan Rapat">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kategori Dokumentasi</label>
                    <select name="doc_category" class="form-select form-select-sm">
                        <option value="foto_kegiatan">Foto Kegiatan Rapat</option>
                        <option value="tangkapan_layar">Screenshot Rapat Daring</option>
                        <option value="dokumen_fisik">Foto Daftar Hadir Fisik / Berita Acara</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Berkas (Bisa Multi-Upload) <span class="text-danger">*</span></label>
                    <input type="file" name="documentation_files[]" multiple required class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf,.mp4,.mov">
                </div>
                <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-cloud-upload-alt me-1"></i>Unggah Dokumentasi
                </button>
            </form>

            <form action="<?= route_to('workspace.admin.events.meeting.recordings.save', $eventId) ?>" method="post" class="wsh-panel p-4">
                <?= csrf_field() ?>
                <h3 class="h6 fw-bold text-navy mb-2"><i class="fas fa-video text-danger me-2"></i>Tambah Tautan Rekaman Rapat</h3>
                <div class="mb-2">
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Judul Rekaman (cth: Rekaman Zoom Sesi Penuh)">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <input type="text" name="platform" class="form-control form-control-sm" placeholder="Zoom Cloud / GDrive / YouTube">
                    </div>
                    <div class="col-7">
                        <input type="url" name="url" class="form-control form-control-sm" required placeholder="https://...">
                    </div>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-link me-1"></i>Simpan Tautan Rekaman
                </button>
            </form>
        </div>

        <div class="col-lg-7">
            <div class="wsh-panel p-4 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold text-navy mb-0">Galeri Dokumentasi (<?= count($meetingDocs) ?>)</h2>
                    <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'dokumentasi') ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-3">
                        <i class="fas fa-print me-1"></i>Cetak Lampiran Foto
                    </a>
                </div>
                <?php if (empty($meetingDocs)): ?>
                    <div class="text-center text-muted py-4 small">Belum ada dokumentasi foto/berkas diunggah.</div>
                <?php else: ?>
                    <div class="row g-2">
                        <?php foreach ($meetingDocs as $doc):
                            $docExt  = strtolower((string) ($doc['extension'] ?? ''));
                            $isImg   = in_array($docExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                            $docIcon = $docExt === 'pdf' ? 'fa-file-pdf text-danger' : 'fa-file-video';
                            $fileUrl = site_url('file/' . (int) $doc['id']);
                        ?>
                            <div class="col-6 col-md-4">
                                <div class="border rounded-3 overflow-hidden bg-light h-100 d-flex flex-column">
                                    <a href="<?= esc($fileUrl, 'attr') ?>" target="_blank" class="d-block bg-white" style="height: 120px;">
                                        <?php if ($isImg): ?>
                                            <img src="<?= esc($fileUrl, 'attr') ?>" alt="<?= esc($doc['caption'], 'attr') ?>" class="w-100 h-100 object-fit-cover">
                                        <?php else: ?>
                                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted"><i class="fas <?= $docIcon ?> fa-2x"></i></div>
                                        <?php endif; ?>
                                    </a>
                                    <div class="p-2 small flex-grow-1 d-flex flex-column justify-content-between">
                                        <div class="fw-semibold text-navy text-truncate" title="<?= esc($doc['caption'], 'attr') ?>"><?= esc($doc['caption']) ?></div>
                                        <div class="d-flex justify-content-between align-items-center mt-1">
                                            <a href="<?= esc($fileUrl . '?download=1', 'attr') ?>" class="text-primary small"><i class="fas fa-download"></i></a>
                                            <form action="<?= route_to('workspace.admin.events.meeting.docs.delete', $eventId, (int) $doc['id']) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-xs btn-link text-danger p-0" data-confirm="Hapus berkas dokumentasi ini?" data-title="Hapus Dokumentasi" data-type="danger" data-btn-text="Hapus"><i class="fas fa-trash-alt"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php $recLinks = $meetingMinutes['recording_list'] ?? []; ?>
            <?php if (! empty($recLinks)): ?>
                <div class="wsh-panel p-4">
                    <h3 class="h6 fw-bold text-navy mb-2">Tautan Rekaman Rapat</h3>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($recLinks as $rIdx => $rl): ?>
                            <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 border bg-light small">
                                <div class="min-w-0">
                                    <strong class="text-navy"><?= esc($rl['title'] ?? 'Rekaman') ?></strong>
                                    <span class="badge bg-secondary-subtle text-dark ms-1"><?= esc($rl['platform'] ?? 'Video') ?></span>
                                    <div class="text-truncate text-muted"><?= esc($rl['url'] ?? '') ?></div>
                                </div>
                                <div class="d-flex gap-1 flex-shrink-0">
                                    <a href="<?= esc($rl['url'] ?? '#', 'attr') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary rounded-2">Buka</a>
                                    <form action="<?= route_to('workspace.admin.events.meeting.recordings.delete', $eventId, (int) $rIdx) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-xs btn-outline-danger rounded-2" data-confirm="Hapus tautan rekaman ini?" data-title="Hapus Tautan Rekaman" data-type="danger" data-btn-text="Hapus"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($activeTab === 'notulen'): ?>
    <?php
    $discList = $meetingMinutes['discussion_list'] ?? [];
    if (empty($discList)) {
        $discList = [['topic' => '', 'presenter' => '', 'notes' => '', 'decision' => '']];
    }
    ?>
    <form action="<?= route_to('workspace.admin.events.meeting.minutes.save', $eventId) ?>" method="post" class="wsh-panel p-4 mb-3">
        <?= csrf_field() ?>
        <input type="hidden" name="discussions_submitted" value="1">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-file-signature text-primary me-2"></i>Notulen, Kesimpulan, Berita Acara &amp; Laporan Rapat</h2>
                <p class="small text-muted mb-0">Simpan hasil pembahasan &amp; keputusan rapat secara terstruktur. Publikasikan agar peserta rapat dapat melihat notulen di Workspace.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'notulen') ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-3"><i class="fas fa-print me-1"></i>Notulen PDF</a>
                <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'berita_acara') ?>" target="_blank" class="btn btn-sm btn-outline-warning text-dark rounded-3"><i class="fas fa-file-contract me-1"></i>Berita Acara PDF</a>
                <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'laporan_lengkap') ?>" target="_blank" class="btn btn-sm btn-primary rounded-3 fw-semibold"><i class="fas fa-book me-1"></i>Bundel Laporan Lengkap</a>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Status Publikasi Notulen</label>
                <select name="status" class="form-select form-select-sm ws-ev-touch-input">
                    <option value="draft" <?= ($meetingMinutes['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft (Hanya Admin)</option>
                    <option value="published" <?= ($meetingMinutes['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>Publikasikan ke Peserta Rapat</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Pimpinan Rapat</label>
                <input type="text" name="leader_name" class="form-control form-control-sm" value="<?= esc((string) ($meetingMinutes['leader_name'] ?? ''), 'attr') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Jabatan Pimpinan Rapat</label>
                <input type="text" name="leader_title" class="form-control form-control-sm" value="<?= esc((string) ($meetingMinutes['leader_title'] ?? ''), 'attr') ?>" placeholder="Pimpinan Rapat">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Notulis / Sekretaris</label>
                <input type="text" name="secretary_name" class="form-control form-control-sm" value="<?= esc((string) ($meetingMinutes['secretary_name'] ?? ''), 'attr') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Jabatan Notulis</label>
                <input type="text" name="secretary_title" class="form-control form-control-sm" value="<?= esc((string) ($meetingMinutes['secretary_title'] ?? ''), 'attr') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Pengantar / Pembukaan Rapat</label>
                <textarea name="opening_note" rows="2" class="form-control form-control-sm" placeholder="Ringkasan pembukaan oleh pimpinan rapat..."><?= esc((string) ($meetingMinutes['opening_note'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="p-3 rounded-3 border bg-light mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <strong class="small text-navy">Butir Pembahasan &amp; Hasil Diskusi</strong>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (! empty($rundownItems)): ?>
                        <button type="button" class="btn btn-xs btn-outline-success rounded-2" onclick="wsImportRundownToMinutes()" title="Salin sesi dari Susunan Acara (Rundown) sebagai pokok pembahasan">
                            <i class="fas fa-magic me-1"></i>Tarik Topik dari Rundown
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-xs btn-outline-primary rounded-2" onclick="wsAddDiscussionRow()"><i class="fas fa-plus me-1"></i>Tambah Topik Pembahasan</button>
                </div>
            </div>
            <div id="wsDiscList" class="d-flex flex-column gap-2">
                <?php foreach ($discList as $dIdx => $dRow): ?>
                    <div class="p-2 rounded-3 bg-white border ws-disc-row">
                        <div class="row g-2 mb-1">
                            <div class="col-md-5"><input type="text" name="discussions[<?= $dIdx ?>][topic]" class="form-control form-control-sm fw-semibold" value="<?= esc((string) ($dRow['topic'] ?? ''), 'attr') ?>" placeholder="Topik / Pokok Bahasan"></div>
                            <div class="col-md-5"><input type="text" name="discussions[<?= $dIdx ?>][presenter]" class="form-control form-control-sm" value="<?= esc((string) ($dRow['presenter'] ?? ''), 'attr') ?>" placeholder="Penyampai / Pemrakarsa"></div>
                            <div class="col-md-2 text-end"><button type="button" class="btn btn-xs btn-outline-danger rounded-2" onclick="this.closest('.ws-disc-row').remove()">Hapus</button></div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6"><textarea name="discussions[<?= $dIdx ?>][notes]" rows="2" class="form-control form-control-sm" placeholder="Catatan pembahasan / dinamika diskusi..."><?= esc((string) ($dRow['notes'] ?? '')) ?></textarea></div>
                            <div class="col-md-6"><textarea name="discussions[<?= $dIdx ?>][decision]" rows="2" class="form-control form-control-sm" placeholder="Keputusan / Arahan pada topik ini..."><?= esc((string) ($dRow['decision'] ?? '')) ?></textarea></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Kesimpulan Rapat</label>
                <textarea name="summary_conclusion" rows="3" class="form-control form-control-sm" placeholder="Intisari kesimpulan hasil rapat..."><?= esc((string) ($meetingMinutes['summary_conclusion'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Keputusan Rapat Resmi</label>
                <textarea name="formal_decisions" rows="3" class="form-control form-control-sm" placeholder="Butir keputusan resmi yang ditetapkan..."><?= esc((string) ($meetingMinutes['formal_decisions'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3 border bg-light h-100">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="ba_enabled" value="0">
                        <input type="checkbox" name="ba_enabled" value="1" class="form-check-input" id="wsBaEnabled" <?= ! empty($meetingMinutes['ba_enabled']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-bold text-navy" for="wsBaEnabled">Aktifkan Berita Acara Rapat</label>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-7"><input type="text" name="ba_number" class="form-control form-control-sm" value="<?= esc((string) ($meetingMinutes['ba_number'] ?? ''), 'attr') ?>" placeholder="Nomor Berita Acara"></div>
                        <div class="col-5"><input type="date" name="ba_date" class="form-control form-control-sm" value="<?= esc((string) ($meetingMinutes['ba_date'] ?? ''), 'attr') ?>"></div>
                    </div>
                    <textarea name="ba_notes" rows="2" class="form-control form-control-sm mb-2" placeholder="Redaksi kesepakatan / isi Berita Acara..."><?= esc((string) ($meetingMinutes['ba_notes'] ?? '')) ?></textarea>
                    <?php $baSigs = $meetingMinutes['signatory_list'] ?? []; ?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-navy">Penandatangan Berita Acara</span>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-2" onclick="wsAddBaSignatoryRow()"><i class="fas fa-plus me-1"></i>Tambah</button>
                    </div>
                    <div id="wsBaSigList" class="d-flex flex-column gap-2">
                        <?php foreach ($baSigs as $sIdx => $sig): ?>
                            <div class="row g-2 align-items-center ws-ba-sig-row">
                                <div class="col-12 col-sm-4"><input type="text" name="ba_signatories[<?= $sIdx ?>][name]" class="form-control form-control-sm ws-ev-touch-input" value="<?= esc((string) ($sig['name'] ?? ''), 'attr') ?>" placeholder="Nama"></div>
                                <div class="col-12 col-sm-4"><input type="text" name="ba_signatories[<?= $sIdx ?>][role]" class="form-control form-control-sm ws-ev-touch-input" value="<?= esc((string) ($sig['role'] ?? ''), 'attr') ?>" placeholder="Jabatan / Peran"></div>
                                <div class="col-9 col-sm-3"><input type="text" name="ba_signatories[<?= $sIdx ?>][nip]" class="form-control form-control-sm ws-ev-touch-input" value="<?= esc((string) ($sig['nip'] ?? ''), 'attr') ?>" placeholder="NIP"></div>
                                <div class="col-3 col-sm-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger rounded-2 w-100" style="min-height:44px;" onclick="this.closest('.ws-ba-sig-row').remove()"><i class="fas fa-times"></i></button></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 border bg-light h-100">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="report_enabled" value="0">
                        <input type="checkbox" name="report_enabled" value="1" class="form-check-input" id="wsRepEnabled" <?= ! empty($meetingMinutes['report_enabled']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-bold text-navy" for="wsRepEnabled">Aktifkan Narasi Laporan Pelaksanaan Rapat</label>
                    </div>
                    <textarea name="report_summary" rows="4" class="form-control form-control-sm" placeholder="Narasi ringkasan pelaksanaan rapat untuk Laporan Pelaksanaan Terpadu..."><?= esc((string) ($meetingMinutes['report_summary'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-end align-items-center gap-3">
            <label class="form-check form-check-inline m-0 small fw-semibold text-primary">
                <input type="checkbox" name="notify_participants" value="1" class="form-check-input"> Kirim Notifikasi Hasil &amp; Tugas RTL ke Peserta/PIC <span class="text-muted fw-normal">(hanya terkirim saat Status = Publikasikan)</span>
            </label>
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-4 fw-semibold">
                <i class="fas fa-save me-1"></i>Simpan Notulen, Berita Acara &amp; Laporan
            </button>
        </div>
    </form>

    <!-- MATRIKS TINDAK LANJUT (RTL) -->
    <div class="wsh-panel p-4" id="rtlSection">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0"><i class="fas fa-project-diagram text-primary me-2"></i>Matriks Rencana Tindak Lanjut (RTL) (<?= count($meetingRtlItems) ?>)</h2>
                <p class="small text-muted mb-0">Tetapkan tugas tindak lanjut, penanggung jawab (PIC User atau OPD), target selesai, dan status progres.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= route_to('workspace.admin.events.meeting.rtl.csv', $eventId) ?>" class="btn btn-sm btn-outline-success rounded-3"><i class="fas fa-file-csv me-1"></i>CSV RTL</a>
                <a href="<?= route_to('workspace.admin.events.meeting.print', $eventId, 'rtl') ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-3"><i class="fas fa-print me-1"></i>Cetak Matriks RTL</a>
            </div>
        </div>

        <form action="<?= route_to('workspace.admin.events.meeting.rtl.save', $eventId) ?>" method="post" class="row g-2 p-3 rounded-3 border bg-light mb-3 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Uraian Tindak Lanjut <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control form-control-sm ws-ev-touch-input" required placeholder="Contoh: Finalisasi SK Pokja...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">PIC Perangkat Daerah (OPD)</label>
                <select name="pic_organization_unit_id" class="form-select form-select-sm ws-ev-touch-input">
                    <option value="">-- Pilih OPD (Opsional) --</option>
                    <?php foreach ($meetingOpds as $opd): ?>
                        <option value="<?= (int) $opd['id'] ?>"><?= esc($opd['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">PIC Individu (User)</label>
                <input type="search" id="wsRtlPicSearch" class="form-control form-control-sm ws-ev-touch-input mb-1" placeholder="Cari PIC (nama/NIP/OPD)..." autocomplete="off">
                <select name="pic_user_id" id="wsRtlPicUser" class="form-select form-select-sm ws-ev-touch-input">
                    <option value="">-- Pilih User --</option>
                    <?php foreach ($meetingAllUsers as $mu): ?>
                        <option value="<?= (int) $mu['id'] ?>"><?= esc($mu['name'] ?: $mu['username']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">PIC Nama Kustom</label>
                <input type="text" name="pic_custom_name" class="form-control form-control-sm ws-ev-touch-input" placeholder="Subbagian / Pejabat">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Target Selesai</label>
                <input type="date" name="due_date" class="form-control form-control-sm ws-ev-touch-input">
            </div>
            <div class="col-md-7">
                <label class="form-label small fw-semibold mb-1">Detail Teknis / Output Diharapkan</label>
                <input type="text" name="action_description" class="form-control form-control-sm ws-ev-touch-input" placeholder="Detail teknis / output yang diharapkan (opsional)...">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold" style="min-height: 44px;">
                    <i class="fas fa-plus me-1"></i>Tambah RTL
                </button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="15">
                <thead>
                    <tr>
                        <th width="45">No</th>
                        <th>Rencana Tindak Lanjut</th>
                        <th>Penanggung Jawab (PIC)</th>
                        <th>Target</th>
                        <th>Progres Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($meetingRtlItems)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada item tindak lanjut (RTL) ditambahkan.</td></tr>
                    <?php else: foreach ($meetingRtlItems as $rIdx => $rtl):
                        $picLbl = trim(implode(' / ', array_filter([
                            $rtl['pic_opd_name'] ?? '',
                            $rtl['pic_user_name'] ?? '',
                            $rtl['pic_custom_name'] ?? '',
                        ]))) ?: '-';
                        $st = (string) ($rtl['progress_status'] ?? 'pending');
                    ?>
                        <tr>
                            <td data-label="No" class="fw-bold text-center"><?= $rIdx + 1 ?></td>
                            <td data-label="Tindak Lanjut">
                                <div class="fw-semibold text-navy"><?= esc($rtl['title']) ?></div>
                                <?php if (! empty($rtl['action_description'])): ?><div class="small text-muted"><?= esc($rtl['action_description']) ?></div><?php endif; ?>
                            </td>
                            <td data-label="PIC" class="small"><?= esc($picLbl) ?></td>
                            <td data-label="Target" class="small text-nowrap"><?php
                                if (! empty($rtl['due_date']) && ($tsDue = strtotime((string) $rtl['due_date']))) {
                                    $mSh = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
                                    echo esc(date('d', $tsDue) . ' ' . ($mSh[(int) date('n', $tsDue)] ?? date('M', $tsDue)) . ' ' . date('Y', $tsDue));
                                } else {
                                    echo '-';
                                }
                            ?></td>
                            <td data-label="Progres">
                                <form action="<?= route_to('workspace.admin.events.meeting.rtl.status', $eventId, (int) $rtl['id']) ?>" method="post" class="d-flex gap-1">
                                    <?= csrf_field() ?>
                                    <select name="progress_status" class="form-select form-select-sm ws-ev-touch-input" onchange="this.form.submit()">
                                        <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>Belum Mulai</option>
                                        <option value="in_progress" <?= $st === 'in_progress' ? 'selected' : '' ?>>Dalam Proses</option>
                                        <option value="completed" <?= $st === 'completed' ? 'selected' : '' ?>>Selesai</option>
                                    </select>
                                </form>
                            </td>
                            <td data-label="Aksi" class="text-end text-nowrap">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary rounded-2 me-1 ws-edit-rtl-btn"
                                        title="Ubah Item RTL"
                                        data-id="<?= (int) $rtl['id'] ?>"
                                        data-title="<?= esc((string) $rtl['title'], 'attr') ?>"
                                        data-desc="<?= esc((string) ($rtl['action_description'] ?? ''), 'attr') ?>"
                                        data-opd="<?= (int) ($rtl['pic_organization_unit_id'] ?? 0) ?>"
                                        data-user="<?= (int) ($rtl['pic_user_id'] ?? 0) ?>"
                                        data-user-name="<?= esc((string) ($rtl['pic_user_name'] ?? ''), 'attr') ?>"
                                        data-custom="<?= esc((string) ($rtl['pic_custom_name'] ?? ''), 'attr') ?>"
                                        data-due="<?= esc((string) ($rtl['due_date'] ?? ''), 'attr') ?>"
                                        data-status="<?= esc($st, 'attr') ?>"
                                        data-note="<?= esc((string) ($rtl['progress_note'] ?? ''), 'attr') ?>">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <form action="<?= route_to('workspace.admin.events.meeting.rtl.delete', $eventId, (int) $rtl['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus item rencana tindak lanjut (RTL) ini?" data-title="Hapus Item RTL" data-type="danger" data-btn-text="Hapus"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Edit Item RTL -->
    <div class="modal fade" id="wsEditRtlModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content rounded-4 border-0 shadow">
                <form action="<?= route_to('workspace.admin.events.meeting.rtl.save', $eventId) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="item_id" id="wsEditRtlId" value="">
                    <div class="modal-header ws-modal-head--navy py-3 px-4">
                        <h5 class="modal-title h6 fw-bold mb-0"><i class="fas fa-pen me-2 text-warning"></i>Edit Item Tindak Lanjut (RTL)</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Judul Tindak Lanjut <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="wsEditRtlTitle" class="form-control form-control-sm ws-ev-touch-input" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Uraian Teknis / Output</label>
                            <textarea name="action_description" id="wsEditRtlDesc" rows="2" class="form-control form-control-sm"></textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">PIC OPD</label>
                                <select name="pic_organization_unit_id" id="wsEditRtlOpd" class="form-select form-select-sm ws-ev-touch-input">
                                    <option value="">-- Opsional --</option>
                                    <?php foreach ($meetingOpds as $opd): ?>
                                        <option value="<?= (int) $opd['id'] ?>"><?= esc($opd['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">PIC Individu (User)</label>
                                <input type="search" id="wsEditRtlUserSearch" class="form-control form-control-sm mb-1 ws-ev-touch-input" placeholder="Cari PIC (nama/NIP/OPD)..." autocomplete="off">
                                <select name="pic_user_id" id="wsEditRtlUser" class="form-select form-select-sm ws-ev-touch-input">
                                    <option value="">-- Opsional --</option>
                                    <?php foreach ($meetingAllUsers as $mu): ?>
                                        <option value="<?= (int) $mu['id'] ?>"><?= esc($mu['name'] ?: $mu['username']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">PIC Nama Kustom</label>
                                <input type="text" name="pic_custom_name" id="wsEditRtlCustom" class="form-control form-control-sm ws-ev-touch-input">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Target Selesai</label>
                                <input type="date" name="due_date" id="wsEditRtlDue" class="form-control form-control-sm ws-ev-touch-input">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-12 col-sm-5">
                                <label class="form-label small fw-semibold">Status Progres</label>
                                <select name="progress_status" id="wsEditRtlStatus" class="form-select form-select-sm ws-ev-touch-input">
                                    <option value="pending">Belum Mulai</option>
                                    <option value="in_progress">Dalam Proses</option>
                                    <option value="completed">Selesai</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-7">
                                <label class="form-label small fw-semibold">Catatan Progres</label>
                                <input type="text" name="progress_note" id="wsEditRtlNote" class="form-control form-control-sm ws-ev-touch-input">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2 px-4">
                        <button type="button" class="btn btn-sm btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var rtlSearchUrl = <?= json_encode(route_to('workspace.admin.events.meeting.search-users'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        function bindRtlUserAjaxSearch(inputEl, selectEl) {
            if (!inputEl || !selectEl) return;
            var timer = null;
            var ctrl = null;
            var pool = Array.from(selectEl.options).map(function (opt) {
                return { value: String(opt.value || ''), text: String(opt.textContent || '') };
            });
            function rebuildSelect(q) {
                var curVal = String(selectEl.value || '');
                selectEl.innerHTML = '';
                pool.forEach(function (item) {
                    if (item.value === '' || item.value === curVal || q === '' || item.text.toLowerCase().indexOf(q) !== -1) {
                        var o = document.createElement('option');
                        o.value = item.value;
                        o.textContent = item.text;
                        if (item.value === curVal) o.selected = true;
                        selectEl.appendChild(o);
                    }
                });
            }
            inputEl.addEventListener('input', function () {
                var qRaw = (inputEl.value || '').trim();
                var q = qRaw.toLowerCase();
                rebuildSelect(q);
                clearTimeout(timer);
                if (qRaw.length >= 2 && rtlSearchUrl) {
                    timer = setTimeout(function () {
                        if (ctrl) ctrl.abort();
                        ctrl = new AbortController();
                        fetch(rtlSearchUrl + '?q=' + encodeURIComponent(qRaw), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: ctrl.signal
                        })
                            .then(function (r) { return r.ok ? r.json() : null; })
                            .then(function (res) {
                                if (!res || !Array.isArray(res.users)) return;
                                res.users.forEach(function (mu) {
                                    var uid = String(mu.id || '');
                                    if (!uid) return;
                                    var label = (mu.name || mu.username || ('User #' + uid)) + (mu.opd_name ? ' — ' + mu.opd_name : '');
                                    if (!pool.some(function (p) { return p.value === uid; })) {
                                        pool.push({ value: uid, text: label });
                                    }
                                });
                                rebuildSelect((inputEl.value || '').trim().toLowerCase());
                            })
                            .catch(function () {});
                    }, 260);
                }
            });
        }
        bindRtlUserAjaxSearch(document.getElementById('wsRtlPicSearch'), document.getElementById('wsRtlPicUser'));
        bindRtlUserAjaxSearch(document.getElementById('wsEditRtlUserSearch'), document.getElementById('wsEditRtlUser'));

        document.querySelectorAll('.ws-edit-rtl-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('wsEditRtlId').value = btn.dataset.id || '';
                document.getElementById('wsEditRtlTitle').value = btn.dataset.title || '';
                document.getElementById('wsEditRtlDesc').value = btn.dataset.desc || '';
                document.getElementById('wsEditRtlOpd').value = btn.dataset.opd && btn.dataset.opd !== '0' ? btn.dataset.opd : '';
                var picUserSel = document.getElementById('wsEditRtlUser');
                var targetUid = btn.dataset.user && btn.dataset.user !== '0' ? btn.dataset.user : '';
                if (picUserSel && targetUid && !picUserSel.querySelector('option[value="' + targetUid + '"]')) {
                    var injectOpt = document.createElement('option');
                    injectOpt.value = targetUid;
                    injectOpt.textContent = btn.dataset.userName || ('User #' + targetUid);
                    picUserSel.appendChild(injectOpt);
                }
                if (picUserSel) {
                    picUserSel.value = targetUid;
                }
                var editSearch = document.getElementById('wsEditRtlUserSearch');
                if (editSearch) {
                    editSearch.value = '';
                    if (picUserSel) Array.from(picUserSel.options).forEach(function (o) { o.hidden = false; });
                }
                document.getElementById('wsEditRtlCustom').value = btn.dataset.custom || '';
                document.getElementById('wsEditRtlDue').value = btn.dataset.due || '';
                document.getElementById('wsEditRtlStatus').value = btn.dataset.status || 'pending';
                document.getElementById('wsEditRtlNote').value = btn.dataset.note || '';
                var el = document.getElementById('wsEditRtlModal');
                if (el && window.bootstrap) bootstrap.Modal.getOrCreateInstance(el).show();
            });
        });
        var idxCounter = <?= count($discList) ?>;
        function appendDiscRow(topicVal, presenterVal, notesVal, decisionVal) {
            var box = document.getElementById('wsDiscList');
            if (!box) return;
            var i = idxCounter++;
            var div = document.createElement('div');
            div.className = 'p-2 rounded-3 bg-white border ws-disc-row';
            div.innerHTML =
                '<div class="row g-2 mb-1">' +
                '<div class="col-md-5"><input type="text" name="discussions[' + i + '][topic]" class="form-control form-control-sm fw-semibold" placeholder="Topik / Pokok Bahasan"></div>' +
                '<div class="col-md-5"><input type="text" name="discussions[' + i + '][presenter]" class="form-control form-control-sm" placeholder="Penyampai / Pemrakarsa"></div>' +
                '<div class="col-md-2 text-end"><button type="button" class="btn btn-xs btn-outline-danger rounded-2" onclick="this.closest(\'.ws-disc-row\').remove()">Hapus</button></div>' +
                '</div>' +
                '<div class="row g-2">' +
                '<div class="col-md-6"><textarea name="discussions[' + i + '][notes]" rows="2" class="form-control form-control-sm" placeholder="Catatan pembahasan..."></textarea></div>' +
                '<div class="col-md-6"><textarea name="discussions[' + i + '][decision]" rows="2" class="form-control form-control-sm" placeholder="Keputusan pada topik ini..."></textarea></div>' +
                '</div>';
            div.querySelector('[name$="[topic]"]').value = topicVal || '';
            div.querySelector('[name$="[presenter]"]').value = presenterVal || '';
            div.querySelector('[name$="[notes]"]').value = notesVal || '';
            div.querySelector('[name$="[decision]"]').value = decisionVal || '';
            box.appendChild(div);
        }
        window.wsAddDiscussionRow = function () {
            appendDiscRow('', '', '', '');
        };
        var studioRundownItems = <?= json_encode(array_values($rundownItems ?? []), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.wsImportRundownToMinutes = function () {
            var box = document.getElementById('wsDiscList');
            if (!box || !Array.isArray(studioRundownItems) || !studioRundownItems.length) return;
            var existingTopics = Array.from(box.querySelectorAll('input[name$="[topic]"]')).map(function (inp) {
                return (inp.value || '').trim().toLowerCase();
            });
            box.querySelectorAll('.ws-disc-row').forEach(function (row) {
                var tp = (row.querySelector('input[name$="[topic]"]')?.value || '').trim();
                var nt = (row.querySelector('textarea[name$="[notes]"]')?.value || '').trim();
                var dc = (row.querySelector('textarea[name$="[decision]"]')?.value || '').trim();
                if (!tp && !nt && !dc && box.querySelectorAll('.ws-disc-row').length > 0) {
                    row.remove();
                }
            });
            var added = 0;
            studioRundownItems.forEach(function (rd) {
                var title = String(rd.title || '').trim();
                if (!title || existingTopics.indexOf(title.toLowerCase()) !== -1) return;
                appendDiscRow(title, String(rd.speaker || ''), String(rd.description || ''), '');
                existingTopics.push(title.toLowerCase());
                added++;
            });
            if (added > 0 && window.showWorkspaceToast) {
                showWorkspaceToast(added + ' topik rundown ditambahkan ke Notulen.', 'success');
            }
        };
        var sigCounter = <?= count($baSigs ?? []) ?>;
        window.wsAddBaSignatoryRow = function () {
            var box = document.getElementById('wsBaSigList');
            if (!box) return;
            var s = sigCounter++;
            var row = document.createElement('div');
            row.className = 'row g-2 align-items-center ws-ba-sig-row';
            row.innerHTML =
                '<div class="col-12 col-sm-4"><input type="text" name="ba_signatories[' + s + '][name]" class="form-control form-control-sm ws-ev-touch-input" placeholder="Nama"></div>' +
                '<div class="col-12 col-sm-4"><input type="text" name="ba_signatories[' + s + '][role]" class="form-control form-control-sm ws-ev-touch-input" placeholder="Jabatan / Peran"></div>' +
                '<div class="col-9 col-sm-3"><input type="text" name="ba_signatories[' + s + '][nip]" class="form-control form-control-sm ws-ev-touch-input" placeholder="NIP"></div>' +
                '<div class="col-3 col-sm-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger rounded-2 w-100" style="min-height:44px;" onclick="this.closest(\'.ws-ba-sig-row\').remove()"><i class="fas fa-times"></i></button></div>';
            box.appendChild(row);
        };
    })();
    </script>
<?php endif; ?>

<?php if (in_array($activeTab, ['overview', 'undangan'], true) && ! empty($event['slug'])): ?>
    <?= view('landing/components/_event_share_caption_modal', [
        'modalId'                 => 'wsMeetingShareCaptionModal',
        'event'                   => $event,
        'shareUrl'                => site_url('event/' . $event['slug']),
        'meetingEntryUrl'         => $meetingEntryUrl ?? '',
        'meetingPlatform'         => $meetingPlatform ?? null,
        'allowIncludeMeetingCode' => true,
    ]) ?>
<?php endif; ?>
