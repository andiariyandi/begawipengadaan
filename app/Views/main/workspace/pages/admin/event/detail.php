<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/event/_nav', ['activeEventTab' => 'detail', 'event' => $event]) ?>

<?php
$eventId = (int) $event['id'];
$preCfg  = $assessmentConfig['pre_test'] ?? [];
$postCfg = $assessmentConfig['post_test'] ?? [];
$spCfg   = $assessmentConfig['self_paced'] ?? [];

$tabs = [
    ['key' => 'overview',   'label' => 'Ringkasan',                     'icon' => 'fas fa-info-circle'],
    ['key' => 'rundown',    'label' => 'Rundown (' . count($rundownItems) . ')', 'icon' => 'fas fa-clock'],
    ['key' => 'materi',     'label' => 'Materi Tayang (' . count($materials) . ')', 'icon' => 'fas fa-file-powerpoint'],
    ['key' => 'assessment', 'label' => 'Pre/Post-Test & Self-Paced',    'icon' => 'fas fa-tasks'],
    ['key' => 'presensi',   'label' => 'Kontrol Presensi',              'icon' => 'fas fa-qrcode'],
    ['key' => 'peserta',    'label' => 'Peserta & Sertifikat (' . count($registrations) . ')', 'icon' => 'fas fa-users'],
];
?>

<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary text-uppercase"><?= esc($event['type'] ?? 'webinar') ?></span>
                <span class="badge bg-info-subtle text-info text-uppercase"><?= esc($event['mode'] ?? 'online') ?></span>
                <span class="badge bg-light text-dark border"><?= (int) ($assessmentConfig['jp'] ?? 4) ?> JP</span>
                <?php if (! empty($event['is_featured'])): ?>
                    <span class="badge bg-warning text-dark"><i class="fas fa-star"></i> Unggulan #1</span>
                <?php endif; ?>
            </div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= esc($event['title']) ?></h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= route_to('workspace.admin.events.edit', $eventId) ?>" class="btn btn-sm btn-outline-primary rounded-3">
                <i class="fas fa-edit me-1"></i>Ubah Pengaturan Event
            </a>
            <a href="<?= site_url('event/' . ($event['slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info rounded-3">
                <i class="fas fa-external-link-alt me-1"></i>Lihat di Portal
            </a>
            <a href="<?= route_to('workspace.admin.events') ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Semua Event
            </a>
        </div>
    </div>

    <nav class="ws-cms-tabbar__scroll" aria-label="Tab Studio Event">
        <?php foreach ($tabs as $tb): ?>
            <a href="<?= route_to('workspace.admin.events.detail', $eventId) . '?tab=' . $tb['key'] ?>"
               class="btn btn-sm ws-cms-tabbar__item <?= $activeTab === $tb['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                <i class="<?= esc($tb['icon'], 'attr') ?> me-1"></i><?= esc($tb['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</div>

<?php if ($activeTab === 'overview'): ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="wsh-panel p-4 h-100">
                <h2 class="h6 fw-bold text-navy mb-2">Ringkasan &amp; Deskripsi Event</h2>
                <p class="fw-semibold text-dark small mb-2"><?= esc($event['summary'] ?? '-') ?></p>
                <div class="small text-muted mb-4"><?= nl2br(esc((string) ($event['description'] ?? 'Belum ada deskripsi lengkap.'))) ?></div>

                <h3 class="h6 fw-bold text-navy mb-2">Ubah Cepat Status Event</h3>
                <form action="<?= route_to('workspace.admin.events.status', $eventId) ?>" method="post" class="row g-2 align-items-end p-3 rounded-3 bg-light border">
                    <?= csrf_field() ?>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Status Operasional</label>
                        <select name="status" class="form-select form-select-sm">
                            <?php $curSt = (string) ($event['status'] ?? 'draft'); ?>
                            <?php foreach ([
                                'draft'             => 'Draft',
                                'coming_soon'       => 'Coming Soon',
                                'open_registration' => 'Pendaftaran Dibuka',
                                'full'              => 'Kuota Penuh',
                                'finished'          => 'Selesai',
                                'cancelled'         => 'Dibatalkan',
                            ] as $k => $lbl): ?>
                                <option value="<?= $k ?>" <?= $curSt === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Catatan / Alasan (Jika Dibatalkan)</label>
                        <input type="text" name="cancellation_reason" class="form-control form-control-sm"
                               value="<?= esc((string) ($event['cancellation_reason'] ?? ''), 'attr') ?>" placeholder="Opsional...">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold"
                                data-confirm="Ubah status operasional event ini?" data-title="Ubah Status Event" data-type="warning" data-btn-text="Ya, Ubah">
                            Perbarui Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="wsh-panel p-4 h-100">
                <h2 class="h6 fw-bold text-navy mb-3">Detail Pelaksanaan &amp; Kuota</h2>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                    <li class="d-flex justify-content-between"><span>Mulai</span><strong><?= ! empty($event['start_at']) ? date('d M Y H:i', strtotime((string) $event['start_at'])) : '-' ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Selesai</span><strong><?= ! empty($event['end_at']) ? date('d M Y H:i', strtotime((string) $event['end_at'])) : '-' ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Buka Daftar</span><strong><?= ! empty($event['registration_open_at']) ? date('d M Y H:i', strtotime((string) $event['registration_open_at'])) : '-' ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Tutup Daftar</span><strong><?= ! empty($event['registration_close_at']) ? date('d M Y H:i', strtotime((string) $event['registration_close_at'])) : '-' ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Lokasi</span><strong><?= esc($event['location'] ?: '-') ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Kuota</span><strong><?= ! empty($event['capacity']) ? (int) $event['capacity'] . ' peserta' : 'Tanpa Batas' ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Peserta Disetujui</span><strong><?= (int) ($regStats['confirmed'] ?? 0) ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Waitlist</span><strong><?= (int) ($regStats['waitlist'] ?? 0) ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Hadir</span><strong><?= (int) ($regStats['attended'] ?? 0) ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Sertifikat Terbit</span><strong><?= (int) ($regStats['certified'] ?? 0) ?></strong></li>
                </ul>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'rundown'): ?>
    <form id="wsRundownTabForm" action="<?= route_to('workspace.admin.events.rundown', $eventId) ?>" method="post" class="wsh-panel p-4">
        <?= csrf_field() ?>
        <input type="hidden" name="rundown_data" id="wsStudioRundownInput" value="">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0">Susunan Acara / Rundown Event</h2>
                <p class="small text-muted mb-0">Item otomatis diurutkan berdasarkan jam mulai dan tampil langsung di halaman detail Event publik.</p>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-3" onclick="wsAddStudioRundown()">
                <i class="fas fa-plus me-1"></i>Tambah Sesi Acara
            </button>
        </div>

        <div id="wsStudioRundownList" class="d-flex flex-column gap-2 mb-3"></div>

        <div class="pt-3 border-top text-end">
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-4 fw-semibold"
                    data-confirm="Simpan susunan acara / rundown event ini?" data-title="Simpan Rundown" data-type="info" data-btn-text="Ya, Simpan">
                <i class="fas fa-save me-1"></i>Simpan Rundown Event
            </button>
        </div>
    </form>

    <script>
    (function () {
        var box = document.getElementById('wsStudioRundownList');
        var init = <?= json_encode($rundownItems, JSON_UNESCAPED_UNICODE) ?>;
        function addRow(it) {
            it = it || {};
            var row = document.createElement('div');
            row.className = 'row g-2 align-items-center ws-srd-row p-2 bg-light rounded-3 border';
            row.innerHTML =
                '<div class="col-md-2"><input type="text" class="form-control form-control-sm rd-s" placeholder="08:30" value="' + (it.start_time || '').replace(/"/g, '&quot;') + '"></div>' +
                '<div class="col-md-2"><input type="text" class="form-control form-control-sm rd-e" placeholder="10:00" value="' + (it.end_time || '').replace(/"/g, '&quot;') + '"></div>' +
                '<div class="col-md-4"><input type="text" class="form-control form-control-sm rd-t" placeholder="Judul Sesi / Paparan" value="' + (it.title || '').replace(/"/g, '&quot;') + '" required></div>' +
                '<div class="col-md-3"><input type="text" class="form-control form-control-sm rd-sp" placeholder="Narasumber / Moderator" value="' + (it.speaker || '').replace(/"/g, '&quot;') + '"></div>' +
                '<div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger rounded-2" onclick="this.closest(\'.ws-srd-row\').remove()"><i class="fas fa-times"></i></button></div>' +
                '<div class="col-12"><input type="text" class="form-control form-control-sm rd-d" placeholder="Deskripsi singkat sesi..." value="' + (it.description || '').replace(/"/g, '&quot;') + '"></div>';
            box.appendChild(row);
        }
        window.wsAddStudioRundown = function () { addRow({}); };
        if (Array.isArray(init) && init.length) init.forEach(addRow);
        else addRow({});

        document.getElementById('wsRundownTabForm')?.addEventListener('submit', function () {
            var arr = [];
            document.querySelectorAll('#wsStudioRundownList .ws-srd-row').forEach(function (r) {
                var t = (r.querySelector('.rd-t')?.value || '').trim();
                if (!t) return;
                arr.push({
                    start_time: (r.querySelector('.rd-s')?.value || '').trim(),
                    end_time: (r.querySelector('.rd-e')?.value || '').trim(),
                    title: t,
                    speaker: (r.querySelector('.rd-sp')?.value || '').trim(),
                    description: (r.querySelector('.rd-d')?.value || '').trim()
                });
            });
            document.getElementById('wsStudioRundownInput').value = JSON.stringify(arr);
        });
    })();
    </script>

<?php elseif ($activeTab === 'materi'): ?>
    <div class="row g-3">
        <div class="col-lg-5">
            <form action="<?= route_to('workspace.admin.events.material.upload', $eventId) ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-4">
                <?= csrf_field() ?>
                <h2 class="h6 fw-bold text-navy mb-3"><i class="fas fa-upload me-2 text-primary"></i>Unggah Materi Tayang / Bahan Paparan</h2>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Judul Bahan Tayang</label>
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Contoh: Slide Strategi Pengadaan E-Katalog v6">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Narasumber</label>
                    <input type="text" name="speaker" class="form-control form-control-sm" placeholder="Opsional...">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="materi_tayang">Materi Tayang (Slide)</option>
                        <option value="modul_bimtek">Modul / Handout</option>
                        <option value="regulasi_pendukung">Regulasi Pendukung</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">File Dokumen (PDF, PPTX, DOCX, XLSX) <span class="text-danger">*</span></label>
                    <input type="file" name="material_file" class="form-control form-control-sm" required accept=".pdf,.ppt,.pptx,.doc,.docx,.xls,.xlsx">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Singkat</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Keterangan tambahan...">
                </div>
                <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-cloud-upload-alt me-1"></i>Unggah Materi
                </button>
            </form>
        </div>
        <div class="col-lg-7">
            <div class="wsh-panel p-3 h-100">
                <h2 class="h6 fw-bold text-navy mb-3">Daftar Materi Tersedia (<?= count($materials) ?>)</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Judul &amp; File</th>
                                <th>Ukuran</th>
                                <th class="text-end" width="120">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($materials)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">Belum ada bahan materi diunggah.</td></tr>
                            <?php else: foreach ($materials as $mt): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-navy"><i class="<?= esc($mt['icon'] ?? 'fas fa-file', 'attr') ?> me-1"></i> <?= esc($mt['title'] ?? $mt['original_name']) ?></div>
                                        <div class="small text-muted"><?= esc($mt['speaker'] ?: ($mt['original_name'] ?? '')) ?></div>
                                    </td>
                                    <td class="small text-muted"><?= esc($mt['size_human'] ?? '-') ?></td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= esc($mt['download_url'] ?? '#', 'attr') ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Unduh"><i class="fas fa-download"></i></a>
                                        <form action="<?= route_to('workspace.admin.events.material.delete', $eventId, $mt['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                                    data-confirm="Hapus file materi &quot;<?= esc($mt['title'] ?? $mt['original_name'], 'attr') ?>&quot;?"
                                                    data-title="Hapus Materi" data-type="danger" data-btn-text="Ya, Hapus">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'assessment'): ?>
    <form id="wsEventAssessmentForm" action="<?= route_to('workspace.admin.events.assessment', $eventId) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="pre_test_data" id="wsPreTestJson" value="">
        <input type="hidden" name="post_test_data" id="wsPostTestJson" value="">
        <input type="hidden" name="self_paced_data" id="wsSelfPacedJson" value="">

        <div class="wsh-panel p-3 mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Jam Pelajaran (JP) pada E-Sertifikat</label>
                    <input type="number" name="jp" min="1" max="120" class="form-control form-control-sm" value="<?= (int) ($assessmentConfig['jp'] ?? 4) ?>">
                </div>
                <div class="col-md-9">
                    <div class="d-flex flex-wrap gap-3 small">
                        <span class="badge bg-info-subtle text-info px-3 py-2">Pre-Test: <?= (int) ($assessmentStats['pre_test_count'] ?? 0) ?> peserta &middot; Rata-rata <?= $assessmentStats['pre_test_avg'] ?? 0 ?></span>
                        <span class="badge bg-primary-subtle text-primary px-3 py-2">Post-Test: <?= (int) ($assessmentStats['post_test_count'] ?? 0) ?> peserta &middot; Lulus <?= (int) ($assessmentStats['post_test_passed'] ?? 0) ?> &middot; Rata-rata <?= $assessmentStats['post_test_avg'] ?? 0 ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <?php foreach (['pre_test' => ['label' => 'Pre-Test Diagnostik', 'cfg' => $preCfg], 'post_test' => ['label' => 'Post-Test Evaluasi Akhir', 'cfg' => $postCfg]] as $qKey => $qMeta): ?>
                <div class="col-lg-6">
                    <div class="wsh-panel p-3 h-100" data-quiz-box="<?= $qKey ?>">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                            <h2 class="h6 fw-bold text-navy mb-0"><?= esc($qMeta['label']) ?></h2>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input qz-enabled" type="checkbox" id="<?= $qKey ?>Enabled" <?= ! empty($qMeta['cfg']['enabled']) ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="<?= $qKey ?>Enabled">Aktif</label>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Judul</label>
                                <input type="text" class="form-control form-control-sm qz-title" value="<?= esc((string) ($qMeta['cfg']['title'] ?? $qMeta['label']), 'attr') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">Durasi (mnt)</label>
                                <input type="number" min="1" class="form-control form-control-sm qz-dur" value="<?= (int) ($qMeta['cfg']['duration_minutes'] ?? 15) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">Lulus (&ge;)</label>
                                <input type="number" min="1" max="100" class="form-control form-control-sm qz-pass" value="<?= (int) ($qMeta['cfg']['passing_score'] ?? 70) ?>">
                            </div>
                            <div class="col-12">
                                <input type="text" class="form-control form-control-sm qz-inst" placeholder="Instruksi pengerjaan..." value="<?= esc((string) ($qMeta['cfg']['instructions'] ?? ''), 'attr') ?>">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold text-navy">Daftar Soal Pilihan Ganda</span>
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-2 py-1 px-2 small" onclick="wsAddEventQuizQ('<?= $qKey ?>')">
                                <i class="fas fa-plus me-1"></i>Tambah Soal
                            </button>
                        </div>
                        <div class="qz-questions-list d-flex flex-column gap-2" id="<?= $qKey ?>QuestionsBox"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="wsh-panel p-4 mb-3" id="wsSelfPacedBox">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                <div>
                    <h2 class="h6 fw-bold text-navy mb-0">Mode Pembelajaran Mandiri (Self-Paced Pasca Event)</h2>
                    <p class="small text-muted mb-0">Izinkan peserta menonton rekaman paparan dan lulus Post-Test secara mandiri untuk mengklaim E-Sertifikat setelah event selesai.</p>
                </div>
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" id="spEnabled" <?= ! empty($spCfg['enabled']) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="spEnabled">Aktifkan Self-Paced</label>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Judul Rekaman</label>
                    <input type="text" id="spRecTitle" class="form-control form-control-sm" value="<?= esc((string) ($spCfg['recording_title'] ?? 'Rekaman Sesi Paparan Narasumber'), 'attr') ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">URL Rekaman (YouTube / Google Drive / Vimeo)</label>
                    <input type="url" id="spRecUrl" class="form-control form-control-sm" value="<?= esc((string) ($spCfg['recording_url'] ?? ''), 'attr') ?>" placeholder="https://youtube.com/watch?v=...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Skor Minimal Post-Test</label>
                    <input type="number" id="spMinScore" min="1" max="100" class="form-control form-control-sm" value="<?= (int) ($spCfg['min_post_test_score'] ?? 70) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Batas Waktu Klaim (Opsional)</label>
                    <input type="datetime-local" id="spExtUntil" class="form-control form-control-sm" value="<?= ! empty($spCfg['extended_until']) ? esc(date('Y-m-d\TH:i', strtotime((string) $spCfg['extended_until'])), 'attr') : '' ?>">
                </div>
                <div class="col-md-8 d-flex flex-wrap gap-4 align-items-end pb-1">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="spReqPre" <?= ! isset($spCfg['require_pre_test']) || ! empty($spCfg['require_pre_test']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="spReqPre">Wajib Pre-Test</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="spReqMat" <?= ! isset($spCfg['require_materials']) || ! empty($spCfg['require_materials']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="spReqMat">Wajib Materi</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="spReqPost" <?= ! isset($spCfg['require_post_test']) || ! empty($spCfg['require_post_test']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="spReqPost">Wajib Lulus Post-Test</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Instruksi Pembelajaran Mandiri</label>
                    <textarea id="spInstructions" rows="2" class="form-control form-control-sm"><?= esc((string) ($spCfg['instructions'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="text-end">
            <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"
                    data-confirm="Simpan seluruh konfigurasi JP, Pre-Test, Post-Test, dan Pembelajaran Mandiri (Self-Paced)?"
                    data-title="Simpan Pengaturan Evaluasi" data-type="info" data-btn-text="Ya, Simpan">
                <i class="fas fa-save me-1"></i>Simpan Semua Pengaturan Evaluasi
            </button>
        </div>
    </form>

    <script>
    (function () {
        var initPre  = <?= json_encode($preCfg['questions'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
        var initPost = <?= json_encode($postCfg['questions'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
        var qUid = 1;

        function buildQuestionCard(qType, item) {
            item = item || {};
            var opts = Array.isArray(item.options) ? item.options : ['', '', '', ''];
            while (opts.length < 4) opts.push('');
            var ans = Number(item.answer || 0);
            var gid = 'evq_' + (qUid++);
            var div = document.createElement('div');
            div.className = 'p-2 rounded-3 bg-light border ws-ev-qitem';
            var html =
                '<div class="d-flex gap-2 mb-2">' +
                '<input type="text" class="form-control form-control-sm q-text" placeholder="Tuliskan pertanyaan..." value="' + (item.question || '').replace(/"/g, '&quot;') + '">' +
                '<button type="button" class="btn btn-sm btn-outline-danger rounded-2" onclick="this.closest(\'.ws-ev-qitem\').remove()"><i class="fas fa-trash"></i></button>' +
                '</div><div class="row g-1">';
            ['A', 'B', 'C', 'D'].forEach(function (ltr, idx) {
                html += '<div class="col-6"><div class="input-group input-group-sm">' +
                    '<span class="input-group-text"><input type="radio" class="form-check-input mt-0 me-1 q-ans" name="' + gid + '" value="' + idx + '" ' + (ans === idx ? 'checked' : '') + '>' + ltr + '</span>' +
                    '<input type="text" class="form-control q-opt" placeholder="Opsi ' + ltr + '" value="' + (opts[idx] || '').replace(/"/g, '&quot;') + '">' +
                    '</div></div>';
            });
            html += '</div>';
            div.innerHTML = html;
            return div;
        }

        window.wsAddEventQuizQ = function (qType, item) {
            var box = document.getElementById(qType + 'QuestionsBox');
            if (box) box.appendChild(buildQuestionCard(qType, item));
        };

        initPre.forEach(function (q) { wsAddEventQuizQ('pre_test', q); });
        initPost.forEach(function (q) { wsAddEventQuizQ('post_test', q); });

        function collectQuiz(qType) {
            var wrap = document.querySelector('[data-quiz-box="' + qType + '"]');
            if (!wrap) return {};
            var qs = [];
            wrap.querySelectorAll('.ws-ev-qitem').forEach(function (card) {
                var qt = (card.querySelector('.q-text')?.value || '').trim();
                if (!qt) return;
                var opts = [];
                card.querySelectorAll('.q-opt').forEach(function (inp) {
                    var v = inp.value.trim();
                    if (v) opts.push(v);
                });
                if (opts.length < 2) return;
                var checked = card.querySelector('.q-ans:checked');
                var ans = checked ? Number(checked.value) : 0;
                if (ans >= opts.length) ans = 0;
                qs.push({ question: qt, options: opts, answer: ans, explanation: '' });
            });
            return {
                enabled: !!wrap.querySelector('.qz-enabled')?.checked,
                title: (wrap.querySelector('.qz-title')?.value || '').trim(),
                duration_minutes: Number(wrap.querySelector('.qz-dur')?.value || 15),
                passing_score: Number(wrap.querySelector('.qz-pass')?.value || 70),
                instructions: (wrap.querySelector('.qz-inst')?.value || '').trim(),
                questions: qs
            };
        }

        document.getElementById('wsEventAssessmentForm')?.addEventListener('submit', function () {
            document.getElementById('wsPreTestJson').value  = JSON.stringify(collectQuiz('pre_test'));
            document.getElementById('wsPostTestJson').value = JSON.stringify(collectQuiz('post_test'));
            document.getElementById('wsSelfPacedJson').value = JSON.stringify({
                enabled: !!document.getElementById('spEnabled')?.checked,
                recording_title: (document.getElementById('spRecTitle')?.value || '').trim(),
                recording_url: (document.getElementById('spRecUrl')?.value || '').trim(),
                min_post_test_score: Number(document.getElementById('spMinScore')?.value || 70),
                extended_until: (document.getElementById('spExtUntil')?.value || '').trim() || null,
                require_pre_test: !!document.getElementById('spReqPre')?.checked,
                require_materials: !!document.getElementById('spReqMat')?.checked,
                require_post_test: !!document.getElementById('spReqPost')?.checked,
                instructions: (document.getElementById('spInstructions')?.value || '').trim()
            });
        });
    })();
    </script>

<?php elseif ($activeTab === 'presensi'): ?>
    <?php
    $attCode      = trim((string) ($event['attendance_code'] ?? ''));
    $attState     = (string) ($attendanceState ?? 'not_open');
    $stateBadge   = match ($attState) {
        'open'   => ['cls' => 'bg-success text-white', 'label' => 'STATUS: PRESENSI DIBUKA'],
        'closed' => ['cls' => 'bg-danger text-white', 'label' => 'STATUS: PRESENSI DITUTUP'],
        default  => ['cls' => 'bg-secondary text-white', 'label' => 'STATUS: BELUM DIBUKA'],
    };
    ?>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="wsh-panel p-4 h-100">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                    <div>
                        <h2 class="h6 fw-bold text-navy mb-1">Kontrol Kode Kehadiran &amp; Check-In Peserta</h2>
                        <p class="small text-muted mb-0">Scan QR Code atau bagikan tautan check-in langsung ke peserta untuk presensi otomatis.</p>
                    </div>
                    <?php if ($attCode !== ''): ?>
                        <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsEventPresenterModal">
                            <i class="fas fa-qrcode me-1"></i>Presenter Presensi &amp; QR
                        </button>
                    <?php endif; ?>
                </div>

                <div class="p-4 rounded-4 bg-light border text-center mb-3 mt-3">
                    <div class="small text-muted text-uppercase fw-semibold mb-1">Kode Presensi Event</div>
                    <div class="display-6 fw-bold font-monospace text-primary mb-2" id="wsAttendanceCodeDisplay"><?= esc($attCode !== '' ? $attCode : 'BELUM ADA') ?></div>
                    <div class="mb-2">
                        <span class="badge <?= esc($stateBadge['cls'], 'attr') ?> rounded-pill px-3 py-1">
                            <?= esc($stateBadge['label']) ?>
                        </span>
                    </div>
                    <?php if (! empty($checkinDirectUrl)): ?>
                        <div class="mt-2 pt-2 border-top small">
                            <span class="text-muted d-block mb-1">Tautan Auto Check-In QR:</span>
                            <code class="d-inline-block bg-white px-2 py-1 rounded border text-break user-select-all" id="wsCheckinUrlInline"><?= esc($checkinDirectUrl) ?></code>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <?php if ($attCode !== ''): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsEventPresenterModal">
                            <i class="fas fa-desktop me-1"></i>Tampilkan Presenter Pop-Up
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" onclick="wsCopyPresensiLink(this)">
                            <i class="fas fa-copy me-1"></i>Salin Tautan
                        </button>
                    <?php endif; ?>
                    <form action="<?= route_to('workspace.admin.events.attendance.open', $eventId) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-success rounded-3 fw-semibold"
                                data-confirm="Buka sesi presensi sekarang agar peserta dapat melakukan check-in?"
                                data-title="Buka Presensi" data-type="success" data-btn-text="Ya, Buka Presensi">
                            <i class="fas fa-door-open me-1"></i>Buka Presensi
                        </button>
                    </form>
                    <form action="<?= route_to('workspace.admin.events.attendance.close', $eventId) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-warning rounded-3 fw-semibold"
                                data-confirm="Tutup sesi presensi? Peserta tidak akan bisa check-in lagi menggunakan kode."
                                data-title="Tutup Presensi" data-type="warning" data-btn-text="Ya, Tutup">
                            <i class="fas fa-lock me-1"></i>Tutup Presensi
                        </button>
                    </form>
                    <form action="<?= route_to('workspace.admin.events.attendance.generate', $eventId) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold"
                                data-confirm="Generate kode acak baru untuk presensi event ini? Kode lama tidak berlaku lagi."
                                data-title="Generate Ulang Kode" data-type="warning" data-btn-text="Ya, Generate">
                            <i class="fas fa-sync-alt me-1"></i><?= $attCode !== '' ? 'Generate Kode Baru' : 'Buat Kode Presensi' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="wsh-panel p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="h6 fw-bold text-navy mb-0">Ringkasan Kehadiran &amp; Alur Auto-Direct QR</h2>
                </div>
                <div class="row g-2 mt-1 mb-3">
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-primary-subtle text-primary text-center">
                            <div class="h4 fw-bold mb-0"><?= (int) ($regStats['confirmed'] ?? 0) ?></div>
                            <div class="small">Terdaftar Disetujui</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-success-subtle text-success text-center">
                            <div class="h4 fw-bold mb-0"><?= (int) ($regStats['attended'] ?? 0) ?></div>
                            <div class="small">Tercatat Hadir</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-warning-subtle text-warning text-center">
                            <div class="h4 fw-bold mb-0"><?= (int) ($regStats['waitlist'] ?? 0) ?></div>
                            <div class="small">Antrean Waitlist</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-info-subtle text-info text-center">
                            <div class="h4 fw-bold mb-0"><?= (int) ($regStats['certified'] ?? 0) ?></div>
                            <div class="small">Sertifikat Terbit</div>
                        </div>
                    </div>
                </div>
                <div class="p-3 rounded-3 bg-light border small">
                    <div class="fw-bold text-navy mb-1"><i class="fas fa-route text-primary me-1"></i>Alur Check-In Otomatis via QR / Tautan</div>
                    <ol class="mb-0 ps-3 text-muted">
                        <li><strong>Belum Login:</strong> Diarahkan ke Login, lalu otomatis kembali ke rute check-in event ini.</li>
                        <li><strong>Sudah Terdaftar:</strong> Check-in otomatis tercatat (<em>Hadir</em>) dan masuk ke <em>Status Peserta Event</em>.</li>
                        <li><strong>Belum Terdaftar:</strong> Otomatis diarahkan ke halaman <em>Detail Event Landing Page</em> untuk daftar, lalu lanjut check-in.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <?php if ($attCode !== ''): ?>
        <!-- Modal Presenter Presensi & QR Code (Compact & QR/Code Focused) -->
        <style>
            #wsEventPresenterModal .modal-dialog {
                max-width: 580px;
            }
            #wsPresenterModalCard:fullscreen {
                display: flex;
                flex-direction: column;
                justify-content: center;
                background: #f8fafc;
            }
            #wsPresenterModalCard:fullscreen .ws-presenter-qr-img {
                width: 320px !important;
                height: 320px !important;
            }
            #wsEventPresenterModalLabel {
                color: #ffffff !important;
                font-size: 1rem;
                line-height: 1.35;
            }
            .ws-presenter-chip {
                display: inline-flex;
                align-items: center;
                gap: 0.32rem;
                font-size: 0.74rem;
                color: #475569;
                background: #f1f5f9;
                border: 1px solid #e2e8f0;
                border-radius: 999px;
                padding: 0.25rem 0.68rem;
                max-width: 100%;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .ws-presenter-codepill {
                display: inline-flex;
                align-items: center;
                gap: 0.85rem;
                background: #f8fafc;
                border: 1.5px solid #cbd5e1;
                border-radius: 999px;
                padding: 0.5rem 0.7rem 0.5rem 1.4rem;
            }
            .ws-presenter-livebar {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 0.85rem;
                padding: 0.6rem 0.8rem;
                text-align: left;
            }
            .ws-presenter-scroll {
                max-height: 124px;
                overflow-y: auto;
                scrollbar-width: thin;
                contain: content;
            }
            .ws-presenter-namerow {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.35rem;
                font-size: 0.71rem;
                padding: 0.22rem 0.45rem;
                border-radius: 0.4rem;
                background: #ffffff;
                border: 1px solid #eef2f6;
            }
            @keyframes wsAttendPopIn {
                0% {
                    opacity: 0;
                    transform: translateY(-6px) scale(0.98);
                    background-color: #a7f3d0;
                    border-color: #10b981;
                }
                45% {
                    opacity: 1;
                    transform: translateY(0) scale(1.01);
                    background-color: #d1fae5;
                    border-color: #34d399;
                }
                100% {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                    background-color: #ffffff;
                    border-color: #eef2f6;
                }
            }
            .ws-presenter-namerow.is-new-checkin {
                animation: wsAttendPopIn 1.4s ease-out forwards;
            }
            @keyframes wsCounterBump {
                0% { transform: scale(1); color: #0f172a; }
                40% { transform: scale(1.07); color: #059669; }
                100% { transform: scale(1); color: #0f172a; }
            }
            .ws-counter-bump {
                display: inline-block;
                animation: wsCounterBump 0.55s ease-out;
            }
            @keyframes wsLivePulse {
                0%, 100% { opacity: 1; transform: scale(1); }
                50% { opacity: 0.45; transform: scale(1.25); }
            }
            .ws-live-dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                display: inline-block;
                background: #10b981;
                animation: wsLivePulse 1.5s infinite ease-in-out;
            }
        </style>
        <?php
        $snap          = $attendanceSnapshot ?? ['is_open' => ($attState === 'open'), 'confirmed_total' => (int) ($regStats['confirmed'] ?? 0), 'attended_total' => (int) ($regStats['attended'] ?? 0), 'unattended_total' => 0, 'percent' => 0, 'attended_list' => [], 'unattended_list' => []];
        $liveStatsUrl  = route_to('workspace.admin.events.attendance.live', $eventId);
        ?>
        <div class="modal fade" id="wsEventPresenterModal" tabindex="-1" aria-labelledby="wsEventPresenterModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden" id="wsPresenterModalCard">
                    <!-- Compact Top Header -->
                    <div class="modal-header border-0 py-3 px-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); color: #ffffff !important;">
                        <div class="min-w-0 pe-2">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge <?= esc($stateBadge['cls'], 'attr') ?> rounded-pill" style="font-size: 0.68rem; padding: 0.24rem 0.6rem;">
                                    <?= $attState === 'open' ? 'Presensi Aktif' : ($attState === 'closed' ? 'Presensi Ditutup' : 'Belum Dibuka') ?>
                                </span>
                                <span style="font-size: 0.72rem; color: rgba(255, 255, 255, 0.82) !important;">Mode Presenter QR</span>
                            </div>
                            <h5 class="modal-title fw-bold mb-0" id="wsEventPresenterModalLabel">
                                <?= esc($event['title']) ?>
                            </h5>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <button type="button" class="btn btn-sm p-1" style="color: rgba(255, 255, 255, 0.85) !important;" onclick="wsTogglePresenterFullscreen()" title="Layar Penuh">
                                <i class="fas fa-expand-arrows-alt"></i>
                            </button>
                            <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                    </div>

                    <!-- Center Focus: QR Code + Kode Presensi -->
                    <div class="modal-body px-4 pt-4 pb-3 text-center bg-white">
                        <div class="p-3 bg-white rounded-4 border shadow-sm d-inline-block mb-3">
                            <?php if (! empty($presenterQrDataUri)): ?>
                                <img src="<?= esc($presenterQrDataUri) ?>" alt="QR Presensi <?= esc($attCode, 'attr') ?>" class="img-fluid ws-presenter-qr-img rounded-2" style="width: 256px; height: 256px;">
                            <?php else: ?>
                                <div class="p-4 text-muted small">QR tidak tersedia.</div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <div class="text-uppercase fw-semibold text-muted mb-1" style="font-size: 0.7rem; letter-spacing: 0.12em;">Kode Sandi Kehadiran</div>
                            <div class="ws-presenter-codepill">
                                <span class="fw-bold font-monospace text-navy user-select-all" style="font-size: 2.15rem; line-height: 1; letter-spacing: 0.2em;"><?= esc($attCode) ?></span>
                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.76rem;" onclick="wsCopyPresensiCode(this)" title="Salin Kode">
                                    <i class="fas fa-copy me-1"></i>Salin
                                </button>
                            </div>
                        </div>

                        <!-- Micro Particle Metadata -->
                        <div class="d-flex flex-wrap justify-content-center gap-1.5 mb-2.5">
                            <span class="ws-presenter-chip">
                                <i class="fas fa-tag text-primary"></i>
                                <?= esc(ucfirst((string) ($event['type'] ?? 'webinar'))) ?> &middot; <?= esc(ucfirst((string) ($event['mode'] ?? 'online'))) ?> &middot; <?= (int) ($assessmentConfig['jp'] ?? 4) ?> JP
                            </span>
                            <span class="ws-presenter-chip">
                                <i class="fas fa-clock text-primary"></i>
                                <?= ! empty($event['start_at']) ? date('d M Y, H:i', strtotime((string) $event['start_at'])) : '-' ?> WIB
                            </span>
                            <span class="ws-presenter-chip" style="max-width: 240px;">
                                <i class="fas fa-map-marker-alt text-primary"></i>
                                <?= esc($event['location'] ?: ($event['meeting_url'] ? 'Daring / Online' : 'Portal BegawiPengadaan')) ?>
                            </span>
                        </div>

                        <!-- Live Counter & Mini Scrollable Attendance Roster -->
                        <div class="ws-presenter-livebar mb-2.5">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1.5">
                                <div class="d-flex align-items-center gap-1.5">
                                    <span class="ws-live-dot" id="wsPresenterLiveDot" style="<?= empty($snap['is_open']) ? 'background:#94a3b8; animation:none;' : '' ?>"></span>
                                    <span class="fw-bold text-navy" style="font-size: 0.74rem;" id="wsLiveCounterText">
                                        Hadir: <?= (int) $snap['attended_total'] ?> / <?= (int) $snap['confirmed_total'] ?> Peserta (<?= (int) $snap['percent'] ?>%)
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-1.5" style="font-size: 0.68rem;">
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2" id="wsLiveAttBadge">Sudah: <?= (int) $snap['attended_total'] ?></span>
                                    <span class="badge bg-warning-subtle text-warning rounded-pill px-2" id="wsLiveWaitBadge">Belum: <?= (int) $snap['unattended_total'] ?></span>
                                </div>
                            </div>
                            <div class="progress mb-2" style="height: 5px; background: #e2e8f0;">
                                <div class="progress-bar bg-success" id="wsLiveProgressBar" role="progressbar" style="width: <?= (int) $snap['percent'] ?>%; transition: width .4s ease;"></div>
                            </div>
                            <div id="wsLiveArrivalBanner" class="d-none mb-2 px-2.5 py-1 rounded-pill bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.69rem;"></div>
                            <div class="mb-2">
                                <input type="search" id="wsLiveSearchInput" class="form-control form-control-sm rounded-pill bg-white" style="height: 25px; font-size: 0.7rem; padding: 0.1rem 0.75rem;" placeholder="Cari nama peserta (mendukung 100+ peserta)..." autocomplete="off">
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="fw-semibold text-success mb-1" style="font-size: 0.67rem;">
                                        <i class="fas fa-check-circle me-1"></i>Sudah Presensi (<span id="wsLiveAttCount"><?= (int) $snap['attended_total'] ?></span>)
                                    </div>
                                    <div class="ws-presenter-scroll d-flex flex-column gap-1" id="wsLiveAttendedList">
                                        <?php if (empty($snap['attended_list'])): ?>
                                            <div class="text-muted fst-italic" style="font-size: 0.68rem;">Belum ada yang check-in.</div>
                                        <?php else: foreach (array_slice($snap['attended_list'], 0, 80) as $it): ?>
                                            <div class="ws-presenter-namerow">
                                                <span class="text-truncate text-navy fw-medium"><?= esc($it['name']) ?></span>
                                                <span class="text-success flex-shrink-0 font-monospace" style="font-size: 0.65rem;"><?= esc($it['time']) ?></span>
                                            </div>
                                        <?php endforeach; endif; ?>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="fw-semibold text-muted mb-1" style="font-size: 0.67rem;">
                                        <i class="far fa-clock me-1"></i>Belum Presensi (<span id="wsLiveUnattCount"><?= (int) $snap['unattended_total'] ?></span>)
                                    </div>
                                    <div class="ws-presenter-scroll d-flex flex-column gap-1" id="wsLiveUnattendedList">
                                        <?php if (empty($snap['unattended_list'])): ?>
                                            <div class="text-success fst-italic" style="font-size: 0.68rem;">Semua peserta terdaftar sudah hadir.</div>
                                        <?php else: foreach (array_slice($snap['unattended_list'], 0, 80) as $it): ?>
                                            <div class="ws-presenter-namerow">
                                                <span class="text-truncate text-muted"><?= esc($it['name']) ?></span>
                                            </div>
                                        <?php endforeach; endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Ultra-compact Check-in Link Pill -->
                        <button type="button" onclick="wsCopyPresensiLink(this)" class="btn btn-light border rounded-pill w-100 py-1.5 px-3 d-flex align-items-center justify-content-between gap-2 text-start" style="font-size: 0.7rem;" title="Klik untuk menyalin tautan auto check-in">
                            <span class="text-truncate text-muted font-monospace"><?= esc($checkinDirectUrl) ?></span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill flex-shrink-0"><i class="fas fa-link me-1"></i>Salin Link</span>
                        </button>
                        <div class="text-muted mt-2" style="font-size: 0.68rem;">
                            Scan QR &rarr; Auto-Direct Login &rarr; Check-In Otomatis / Daftar Event
                        </div>
                    </div>

                    <div class="modal-footer border-0 bg-light py-2 px-3 d-flex justify-content-between">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" style="font-size: 0.74rem;" onclick="wsCopyPresensiLink(this)">
                            <i class="fas fa-share-alt me-1"></i>Bagikan Tautan
                        </button>
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" style="font-size: 0.74rem;" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
    window.wsFlashCopyMsg = function (msg) {
        if (typeof window.showWorkspaceToast === 'function' && !document.fullscreenElement) {
            window.showWorkspaceToast(msg, 'success');
            return;
        }
        var host = document.fullscreenElement || document.body;
        var toast = document.createElement('div');
        toast.className = 'position-fixed bottom-0 end-0 m-3 px-3 py-2 rounded-3 bg-success text-white shadow fw-semibold small';
        toast.style.zIndex = '2090';
        toast.textContent = msg;
        host.appendChild(toast);
        setTimeout(function () { if (toast.parentNode) toast.parentNode.removeChild(toast); }, 2500);
    };

    window.wsCopyWithFallback = function (text, successMsg, triggerBtn) {
        if (!text) return;

        function markCopied() {
            wsFlashCopyMsg(successMsg);
            if (triggerBtn) {
                var target = triggerBtn.querySelector('.badge') || triggerBtn;
                if (!target.dataset.origHtml) {
                    target.dataset.origHtml = target.innerHTML;
                }
                target.innerHTML = '<i class="fas fa-check me-1"></i>Tersalin';
                clearTimeout(target._copyTimer);
                target._copyTimer = setTimeout(function () {
                    if (target.dataset.origHtml) {
                        target.innerHTML = target.dataset.origHtml;
                    }
                }, 1800);
            }
        }

        function legacyCopy() {
            var container = (triggerBtn && triggerBtn.closest('.modal-content')) || document.body;
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '0';
            ta.style.left = '0';
            ta.style.opacity = '0';
            ta.style.pointerEvents = 'none';
            container.appendChild(ta);
            ta.focus();
            ta.select();
            ta.setSelectionRange(0, text.length);
            var ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (e) {
                ok = false;
            }
            container.removeChild(ta);
            if (ok) {
                markCopied();
            } else {
                window.prompt('Salin teks di bawah ini secara manual (Ctrl+C):', text);
            }
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(markCopied).catch(legacyCopy);
        } else {
            legacyCopy();
        }
    };

    window.wsCopyPresensiCode = function (btn) {
        var txt = '<?= esc($attCode, 'js') ?>';
        wsCopyWithFallback(txt, 'Kode presensi ' + txt + ' disalin ke clipboard.', btn);
    };
    window.wsCopyPresensiLink = function (btn) {
        var url = '<?= esc((string) ($checkinDirectUrl ?? ''), 'js') ?>';
        wsCopyWithFallback(url, 'Tautan auto check-in berhasil disalin ke clipboard.', btn);
    };
    window.wsTogglePresenterFullscreen = function () {
        var el = document.getElementById('wsPresenterModalCard');
        if (!el) return;
        if (!document.fullscreenElement) {
            el.requestFullscreen && el.requestFullscreen();
        } else {
            document.exitFullscreen && document.exitFullscreen();
        }
    };

    (function () {
        var modalEl = document.getElementById('wsEventPresenterModal');
        var liveUrl = '<?= esc((string) ($liveStatsUrl ?? ''), 'js') ?>';
        if (!modalEl || !liveUrl) return;

        var RENDER_LIMIT = 80;
        var pollTimer = null;
        var inFlight = false;
        var lastSignature = null;
        var seededKnown = false;
        var knownAttendedIds = new Set();
        var latestData = <?= json_encode($snap, JSON_UNESCAPED_UNICODE) ?>;
        var showAllAtt = false;
        var showAllUnatt = false;
        var bannerTimer = null;

        if (latestData && Array.isArray(latestData.attended_list)) {
            latestData.attended_list.forEach(function (it) {
                if (it && typeof it.id !== 'undefined') knownAttendedIds.add(Number(it.id));
            });
            seededKnown = true;
            lastSignature = latestData.signature || null;
        }

        function renderColumn(container, items, isAttended, newIdSet, expandAll) {
            if (!container) return;
            var q = (document.getElementById('wsLiveSearchInput')?.value || '').trim().toLowerCase();
            var filtered = q === '' ? items : items.filter(function (it) {
                return String(it.name || '').toLowerCase().indexOf(q) !== -1;
            });

            var frag = document.createDocumentFragment();
            if (!Array.isArray(filtered) || filtered.length === 0) {
                var empty = document.createElement('div');
                empty.className = (isAttended ? 'text-muted' : 'text-success') + ' fst-italic';
                empty.style.fontSize = '0.68rem';
                empty.textContent = q !== ''
                    ? 'Tidak cocok pencarian.'
                    : (isAttended ? 'Belum ada yang check-in.' : 'Semua peserta terdaftar sudah hadir.');
                frag.appendChild(empty);
                container.innerHTML = '';
                container.appendChild(frag);
                return;
            }

            var cap = expandAll ? filtered.length : Math.min(RENDER_LIMIT, filtered.length);
            for (var i = 0; i < cap; i++) {
                var it = filtered[i];
                var row = document.createElement('div');
                var isNew = isAttended && newIdSet && newIdSet.has(Number(it.id));
                row.className = 'ws-presenter-namerow' + (isNew ? ' is-new-checkin' : '');

                var nameSpan = document.createElement('span');
                nameSpan.className = isAttended ? 'text-truncate text-navy fw-medium' : 'text-truncate text-muted';
                nameSpan.textContent = it.name || '-';
                row.appendChild(nameSpan);

                if (isAttended && it.time) {
                    var timeSpan = document.createElement('span');
                    timeSpan.className = 'text-success flex-shrink-0 font-monospace';
                    timeSpan.style.fontSize = '0.65rem';
                    timeSpan.textContent = it.time;
                    row.appendChild(timeSpan);
                }
                frag.appendChild(row);
            }

            if (filtered.length > cap) {
                var moreBtn = document.createElement('button');
                moreBtn.type = 'button';
                moreBtn.className = 'btn btn-link btn-sm p-0 text-decoration-none text-primary text-start';
                moreBtn.style.fontSize = '0.66rem';
                moreBtn.textContent = '+ Tampilkan semua (' + (filtered.length - cap) + ' lainnya)';
                moreBtn.addEventListener('click', function () {
                    if (isAttended) showAllAtt = true; else showAllUnatt = true;
                    renderColumn(container, items, isAttended, null, true);
                });
                frag.appendChild(moreBtn);
            }

            container.innerHTML = '';
            container.appendChild(frag);
        }

        function showArrivalTicker(newNames) {
            var banner = document.getElementById('wsLiveArrivalBanner');
            if (!banner || !newNames.length) return;
            var label = newNames.slice(0, 2).join(', ') + (newNames.length > 2 ? ' +' + (newNames.length - 2) + ' lainnya' : '');
            banner.innerHTML = '<i class="fas fa-user-check me-1"></i>Baru check-in: ' + label.replace(/[<>&"]/g, '');
            banner.classList.remove('d-none');
            clearTimeout(bannerTimer);
            bannerTimer = setTimeout(function () {
                banner.classList.add('d-none');
            }, 3800);
        }

        function applySnapshot(data, allowAnimate) {
            if (!data || typeof data.confirmed_total === 'undefined') return;
            latestData = data;

            var newIds = new Set();
            var newNames = [];
            var attItems = Array.isArray(data.attended_list) ? data.attended_list : [];

            if (seededKnown && allowAnimate) {
                attItems.forEach(function (it) {
                    var uid = Number(it.id);
                    if (uid && !knownAttendedIds.has(uid)) {
                        newIds.add(uid);
                        if (it.name) newNames.push(it.name);
                    }
                });
            }
            knownAttendedIds = new Set(attItems.map(function (it) { return Number(it.id); }));
            seededKnown = true;

            var dot = document.getElementById('wsPresenterLiveDot');
            if (dot) {
                dot.style.background = data.is_open ? '#10b981' : '#94a3b8';
                dot.style.animation = data.is_open ? '' : 'none';
            }
            var ct = document.getElementById('wsLiveCounterText');
            if (ct) {
                ct.textContent = 'Hadir: ' + data.attended_total + ' / ' + data.confirmed_total + ' Peserta (' + data.percent + '%)';
                if (newIds.size > 0) {
                    ct.classList.remove('ws-counter-bump');
                    void ct.offsetWidth;
                    ct.classList.add('ws-counter-bump');
                }
            }
            var ab = document.getElementById('wsLiveAttBadge');
            if (ab) ab.textContent = 'Sudah: ' + data.attended_total;
            var wb = document.getElementById('wsLiveWaitBadge');
            if (wb) wb.textContent = 'Belum: ' + data.unattended_total;
            var pb = document.getElementById('wsLiveProgressBar');
            if (pb) pb.style.width = data.percent + '%';
            var ac = document.getElementById('wsLiveAttCount');
            if (ac) ac.textContent = data.attended_total;
            var uc = document.getElementById('wsLiveUnattCount');
            if (uc) uc.textContent = data.unattended_total;

            if (newNames.length > 0) {
                showArrivalTicker(newNames);
            }

            renderColumn(document.getElementById('wsLiveAttendedList'), attItems, true, newIds, showAllAtt);
            renderColumn(document.getElementById('wsLiveUnattendedList'), data.unattended_list || [], false, null, showAllUnatt);
        }

        function refreshLiveStats() {
            if (inFlight) return;
            inFlight = true;
            fetch(liveUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data || typeof data.confirmed_total === 'undefined') return;
                    if (data.signature && data.signature === lastSignature) return;
                    lastSignature = data.signature || null;
                    applySnapshot(data, true);
                })
                .catch(function () { /* silent retry next tick */ })
                .finally(function () { inFlight = false; });
        }

        var searchInp = document.getElementById('wsLiveSearchInput');
        if (searchInp) {
            searchInp.addEventListener('input', function () {
                renderColumn(document.getElementById('wsLiveAttendedList'), (latestData && latestData.attended_list) || [], true, null, showAllAtt);
                renderColumn(document.getElementById('wsLiveUnattendedList'), (latestData && latestData.unattended_list) || [], false, null, showAllUnatt);
            });
        }

        modalEl.addEventListener('shown.bs.modal', function () {
            refreshLiveStats();
            clearInterval(pollTimer);
            pollTimer = setInterval(refreshLiveStats, 4000);
        });
        modalEl.addEventListener('hidden.bs.modal', function () {
            clearInterval(pollTimer);
            pollTimer = null;
            inFlight = false;
        });
    })();
    </script>

<?php elseif ($activeTab === 'peserta'): ?>
    <div class="wsh-panel p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Peserta Terdaftar &amp; Status Registrasi</h2>
            <p class="small text-muted mb-0">Promosikan antrean waitlist, tandai kehadiran manual, dan pantau penerbitan E-Sertifikat terpadu per event.</p>
        </div>
        <a href="<?= route_to('workspace.admin.certificates.batch') ?>?tab=event&amp;event_id=<?= $eventId ?>" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
            <i class="fas fa-layer-group me-1"></i>Terbitkan via Kelola Sertifikat (Progress)
        </a>
    </div>

    <div class="wsh-panel p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama Peserta</th>
                        <th>Status Kanonik</th>
                        <th>Presensi Manual</th>
                        <th>Sertifikat</th>
                        <th class="text-end" width="210">Ubah Status Registrasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registrations)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada peserta mendaftar pada event ini.</td></tr>
                    <?php else: foreach ($registrations as $r):
                        $cKey = (string) ($r['canonical_status'] ?? 'waitlist');
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-navy"><?= esc($r['user_name'] ?: ($r['guest_name'] ?? 'Peserta')) ?></div>
                                <div class="small text-muted"><?= esc($r['user_email'] ?: ($r['guest_email'] ?? '-')) ?></div>
                            </td>
                            <td>
                                <span class="badge <?= esc(\App\Services\Communication\EventRegistrationStatus::badgeClass($cKey), 'attr') ?>">
                                    <?= esc(\App\Services\Communication\EventRegistrationStatus::shortLabel($cKey)) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-inline-flex gap-1">
                                    <form action="<?= route_to('workspace.admin.events.registration.attendance', $eventId, $r['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="attendance_status" value="present">
                                        <button type="submit" class="btn btn-xs btn-outline-success rounded-2 py-1 px-2 small" title="Tandai Hadir">
                                            <i class="fas fa-check"></i> Hadir
                                        </button>
                                    </form>
                                    <form action="<?= route_to('workspace.admin.events.registration.attendance', $eventId, $r['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="attendance_status" value="absent">
                                        <button type="submit" class="btn btn-xs btn-outline-secondary rounded-2 py-1 px-2 small" title="Tandai Tidak Hadir">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="small">
                                <?php if (! empty($r['certificate_number'])): ?>
                                    <span class="badge bg-success-subtle text-success"><?= esc($r['certificate_number']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">Belum terbit</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form action="<?= route_to('workspace.admin.events.registration.status', $eventId, $r['id']) ?>" method="post" class="d-inline-flex gap-1">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-select form-select-sm" style="width:130px;">
                                        <?php foreach (\App\Services\Communication\EventRegistrationStatus::options() as $optVal => $optLbl): ?>
                                            <option value="<?= esc($optVal, 'attr') ?>" <?= $cKey === $optVal ? 'selected' : '' ?>><?= esc($optLbl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary rounded-2"
                                            data-confirm="Ubah status registrasi peserta ini?" data-title="Ubah Status Peserta" data-type="warning" data-btn-text="Simpan">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>
