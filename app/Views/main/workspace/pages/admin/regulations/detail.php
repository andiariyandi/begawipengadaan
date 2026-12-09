<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$rid           = (int) $item['id'];
$activeTab     = $activeTab ?? 'ringkasan';
$catCoverId    = (int) ($item['category_cover_file_id'] ?? 0);
$wf            = (string) ($item['workflow_status'] ?? 'draft');
$leg           = (string) ($item['legal_status'] ?? 'active');
$versions      = $item['versions'] ?? [];
$stages        = $item['stages'] ?? [];
$attachedComps = $attachedComps ?? [];
$availableComps= $availableComps ?? [];
$regRelations  = $regRelations ?? [];
$otherRegs     = $otherRegs ?? [];
$downloads     = $downloads ?? [];
?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'detail', 'item' => $item]) ?>

<!-- Header Banner dengan Cover Kategori -->
<div class="wsh-panel overflow-hidden mb-3">
    <div class="row g-0 align-items-stretch">
        <div class="col-12 col-md-4 col-lg-3 bg-light border-end">
            <div class="h-100 d-flex align-items-center justify-content-center" style="min-height: 150px; max-height: 220px;">
                <?php if ($catCoverId > 0): ?>
                    <img src="<?= site_url('file/' . $catCoverId) ?>" alt="Cover Kategori" class="w-100 h-100 object-fit-cover">
                <?php else: ?>
                    <div class="text-center text-muted p-3">
                        <iconify-icon icon="<?= esc($item['category_icon_class'] ?? 'solar:document-outline', 'attr') ?>" class="text-primary fs-1"></iconify-icon>
                        <div class="small fw-semibold mt-1"><?= esc($item['category_name'] ?? 'Regulasi') ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-12 col-md-8 col-lg-9 p-3 p-md-4 d-flex flex-column justify-content-between gap-2">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary"><?= esc($item['category_name'] ?? 'Kategori') ?></span>
                    <span class="badge bg-success-subtle text-success"><?= esc($legalLabels[$leg] ?? $leg) ?></span>
                    <span class="badge bg-info-subtle text-info-emphasis"><?= esc($workflowLabels[$wf] ?? $wf) ?></span>
                    <?php if (! empty($item['is_featured'])): ?>
                        <span class="badge bg-warning text-dark"><i class="fas fa-star me-1"></i>Unggulan #<?= (int) ($item['carousel_order'] ?? 1) ?></span>
                    <?php endif; ?>
                </div>
                <h1 class="h5 fw-bold text-navy mb-1"><?= esc($item['document_number']) ?> — <?= esc($item['title']) ?></h1>
                <div class="small text-muted">
                    <i class="fas fa-landmark me-1"></i><?= esc($item['issuer_name']) ?> &middot; Tahun <?= (int) $item['document_year'] ?> &middot; <?= number_format(count($downloads)) ?> log unduhan terbaru
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= route_to('workspace.admin.regulations.edit', $rid) ?>" class="btn btn-sm btn-outline-warning rounded-3 fw-semibold">
                        <i class="fas fa-edit me-1"></i>Ubah Metadata
                    </a>
                    <?php if (! empty($item['current_file_id'])): ?>
                        <a href="<?= site_url('file/' . (int) $item['current_file_id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold">
                            <i class="fas fa-file-pdf me-1"></i>Buka Naskah v<?= (int) ($item['current_version_number'] ?? 1) ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($wf === 'published' && ($item['visibility'] ?? '') === 'public'): ?>
                        <a href="<?= site_url('regulasi/' . $item['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-3 fw-semibold">
                            <i class="fas fa-external-link-alt me-1"></i>Lihat di Portal
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Workflow Action Buttons -->
                <div class="d-flex flex-wrap gap-1">
                    <?php if (in_array($wf, ['draft', 'revision_required'], true)): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="submit">
                            <button type="submit" class="btn btn-sm btn-info text-white rounded-3 fw-semibold">
                                <i class="fas fa-paper-plane me-1"></i><?= $wf === 'revision_required' ? 'Submit Ulang' : 'Ajukan Review' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if (in_array($wf, ['submitted', 'in_review'], true)): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold">
                                <i class="fas fa-check me-1"></i>Setujui
                            </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-warning text-dark rounded-3 fw-semibold" onclick="wsOpenRegNoteModal('revision', 'Minta Revisi Regulasi')">
                            <i class="fas fa-undo me-1"></i>Minta Revisi
                        </button>
                    <?php endif; ?>
                    <?php if ($wf === 'approved'): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="publish">
                            <button type="submit" class="btn btn-sm btn-success rounded-3 fw-semibold">
                                <i class="fas fa-globe me-1"></i>Publikasikan
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if (in_array($wf, ['draft', 'submitted', 'revision_required', 'approved', 'published', 'rejected'], true)): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="archive">
                            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3"
                                    data-confirm="Arsipkan regulasi ini dari tampilan aktif?" data-title="Arsipkan" data-type="warning" data-btn-text="Arsipkan">
                                <i class="fas fa-archive"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Studio Detail Sub-Tabs -->
<div class="wsh-panel p-2 mb-3">
    <div class="ws-cms-tabbar__scroll">
        <?php
        $subTabs = [
            'ringkasan'  => ['label' => 'Ringkasan & Tahapan', 'icon' => 'fas fa-info-circle'],
            'versi'      => ['label' => 'Riwayat Versi (' . count($versions) . ')', 'icon' => 'fas fa-history'],
            'relasi'     => ['label' => 'Relasi Silsilah (' . count($regRelations) . ')', 'icon' => 'fas fa-project-diagram'],
            'kompetensi' => ['label' => 'Kompetensi (' . count($attachedComps) . ')', 'icon' => 'fas fa-medal'],
            'log'        => ['label' => 'Log Unduhan (' . count($downloads) . ')', 'icon' => 'fas fa-download'],
        ];
        foreach ($subTabs as $sk => $st):
        ?>
            <a href="<?= route_to('workspace.admin.regulations.detail', $rid) . '?tab=' . $sk ?>"
               class="btn btn-sm ws-cms-tabbar__item <?= $activeTab === $sk ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                <i class="<?= esc($st['icon'], 'attr') ?> me-1"></i><?= esc($st['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($activeTab === 'ringkasan'): ?>
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="wsh-panel p-3 p-md-4 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2">Ringkasan Muatan Regulasi</h2>
                <p class="text-dark mb-3" style="white-space: pre-line;"><?= esc((string) ($item['summary'] ?: 'Belum ada ringkasan.')) ?></p>
                <div class="row g-2 small">
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Tanggal Ditetapkan:</strong> <?= ! empty($item['official_date']) ? date('d M Y', strtotime((string) $item['official_date'])) : '-' ?></div></div>
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Tanggal Berlaku:</strong> <?= ! empty($item['effective_date']) ? date('d M Y', strtotime((string) $item['effective_date'])) : '-' ?></div></div>
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Kata Kunci:</strong> <?= esc((string) ($item['keywords'] ?: '-')) ?></div></div>
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Sumber Resmi:</strong>
                        <?php if (! empty($item['official_source_url'])): ?>
                            <a href="<?= esc((string) $item['official_source_url'], 'attr') ?>" target="_blank" rel="noopener">Buka Tautan</a>
                        <?php else: ?>-<?php endif; ?>
                    </div></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="wsh-panel p-3">
                <h2 class="h6 fw-bold text-navy mb-2">Tahapan Siklus PBJ (<?= count($stages) ?>)</h2>
                <?php if (empty($stages)): ?>
                    <p class="small text-muted mb-0">Belum ditautkan ke tahapan PBJ mana pun.</p>
                <?php else: foreach ($stages as $st): ?>
                    <div class="p-2 rounded-3 border bg-light-subtle mb-2">
                        <div class="small fw-bold text-navy"><?= esc($st['name']) ?></div>
                        <?php if (! empty($st['description'])): ?>
                            <div class="text-muted" style="font-size: 0.74rem;"><?= esc($st['description']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'versi'): ?>
    <div class="wsh-panel p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0">Riwayat Versi Naskah Dokumen</h2>
                <p class="small text-muted mb-0">Unggah pembaruan naskah PDF/DOC/DOCX (maks 20 MB, otomatis publik).</p>
            </div>
            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsRegVersionModal">
                <i class="fas fa-upload me-1"></i>Unggah Versi Baru
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table ws-no-datatable">
                <thead>
                    <tr>
                        <th>Versi</th>
                        <th>Berkas</th>
                        <th>Catatan Perubahan</th>
                        <th>Diunggah</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($versions)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada berkas naskah regulasi.</td></tr>
                    <?php else: foreach ($versions as $v): ?>
                        <tr>
                            <td data-label="Versi">
                                <span class="badge bg-primary-subtle text-primary">v<?= (int) $v['version_number'] ?></span>
                                <?php if (! empty($v['is_current'])): ?>
                                    <span class="badge bg-success ms-1">Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Berkas">
                                <div class="small fw-semibold text-navy"><?= esc($v['original_name'] ?? 'Dokumen #' . (int) $v['file_id']) ?></div>
                                <div class="small text-muted"><?= number_format(((float) ($v['size_bytes'] ?? 0)) / 1024, 0) ?> KB</div>
                            </td>
                            <td data-label="Catatan" class="small"><?= esc($v['changelog'] ?: '-') ?></td>
                            <td data-label="Tanggal" class="small text-muted"><?= date('d M Y H:i', strtotime((string) $v['created_at'])) ?></td>
                            <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                                <?php if (! empty($v['file_id'])): ?>
                                    <a href="<?= site_url('file/' . (int) $v['file_id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-2"><i class="fas fa-eye"></i></a>
                                <?php endif; ?>
                                <?php if (empty($v['is_current'])): ?>
                                    <form action="<?= route_to('workspace.admin.regulations.version.current', $rid) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="version_id" value="<?= (int) $v['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-2">Jadikan Aktif</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($activeTab === 'relasi'): ?>
    <div class="wsh-panel p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0">Relasi Silsilah Regulasi</h2>
                <p class="small text-muted mb-0">Hubungan mencabut, mengubah, melaksanakan, atau merujuk terhadap peraturan lain.</p>
            </div>
            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsRegAddRelationModal">
                <i class="fas fa-plus me-1"></i>Tambah Relasi Baru
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table ws-no-datatable">
                <thead>
                    <tr>
                        <th>Sumber</th>
                        <th>Jenis Hubungan</th>
                        <th>Target</th>
                        <th>Catatan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($regRelations)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada relasi silsilah tercatat.</td></tr>
                    <?php else: foreach ($regRelations as $rel): ?>
                        <tr>
                            <td data-label="Sumber"><div class="small fw-bold text-navy"><?= esc($rel['source_number']) ?></div><div class="small text-muted"><?= esc(mb_strimwidth((string) $rel['source_title'], 0, 50, '...')) ?></div></td>
                            <td data-label="Jenis"><span class="badge bg-info-subtle text-info-emphasis"><?= esc($relationTypes[$rel['relation_type']] ?? $rel['relation_type']) ?></span></td>
                            <td data-label="Target"><div class="small fw-bold text-navy"><?= esc($rel['target_number']) ?></div><div class="small text-muted"><?= esc(mb_strimwidth((string) $rel['target_title'], 0, 50, '...')) ?></div></td>
                            <td data-label="Catatan" class="small text-muted"><?= esc((string) ($rel['notes'] ?: '-')) ?></td>
                            <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                <form action="<?= route_to('workspace.admin.regulations.relations.delete', $rel['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                            data-confirm="Hapus relasi hukum ini?" data-title="Hapus Relasi" data-type="danger" data-btn-text="Hapus">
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

<?php elseif ($activeTab === 'kompetensi'): ?>
    <div class="wsh-panel p-3">
        <div class="row g-3 align-items-start">
            <div class="col-12 col-lg-7">
                <h2 class="h6 fw-bold text-navy mb-2">Kompetensi PBJ Terhubung (<?= count($attachedComps) ?>)</h2>
                <?php if (empty($attachedComps)): ?>
                    <p class="small text-muted">Belum ada kompetensi tertaut pada regulasi ini.</p>
                <?php else: foreach ($attachedComps as $ac): ?>
                    <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 border bg-light-subtle mb-2">
                        <div>
                            <div class="small fw-bold text-navy"><?= esc($ac['name']) ?></div>
                            <code class="small text-muted"><?= esc($ac['key']) ?></code>
                        </div>
                        <form action="<?= route_to('workspace.admin.regulations.competency.detach', $rid, $ac['id']) ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                    data-confirm="Lepas kompetensi &quot;<?= esc($ac['name'], 'attr') ?>&quot;?" data-title="Lepas Kompetensi" data-type="warning" data-btn-text="Lepas">
                                <i class="fas fa-unlink"></i>
                            </button>
                        </form>
                    </div>
                <?php endforeach; endif; ?>
            </div>
            <div class="col-12 col-lg-5">
                <div class="p-3 rounded-3 border bg-light-subtle">
                    <h3 class="h6 fw-bold text-navy mb-2">Tautkan Kompetensi Tambahan</h3>
                    <?php if (empty($availableComps)): ?>
                        <p class="small text-muted mb-0">Seluruh kompetensi aktif sudah tertaut, atau kelola kompetensi baru di tab <a href="<?= route_to('workspace.admin.regulations.competencies') ?>">Kompetensi</a>.</p>
                    <?php else: ?>
                        <form action="<?= route_to('workspace.admin.regulations.competency.attach', $rid) ?>" method="post">
                            <?= csrf_field() ?>
                            <select name="competency_id" class="form-select ws-ev-touch-input mb-2" required>
                                <option value="">— Pilih Kompetensi —</option>
                                <?php foreach ($availableComps as $av): ?>
                                    <option value="<?= (int) $av['id'] ?>">[<?= esc($av['key']) ?>] <?= esc($av['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold w-100">
                                <i class="fas fa-link me-1"></i>Tautkan Kompetensi
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="wsh-panel p-3">
        <h2 class="h6 fw-bold text-navy mb-2">Riwayat Log Unduhan Dokumen</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="10" data-ws-title="Log Unduhan Regulasi #<?= $rid ?>">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna / Pengunjung</th>
                        <th>Versi</th>
                        <th>Tipe Akses</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($downloads)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada log unduhan.</td></tr>
                    <?php else: foreach ($downloads as $dl): ?>
                        <tr>
                            <td data-label="Waktu" class="small"><?= date('d M Y H:i', strtotime((string) $dl['created_at'])) ?></td>
                            <td data-label="Pengguna" class="small"><?= ! empty($dl['user_name']) ? esc($dl['user_name']) : '<span class="text-muted">Tamu Publik</span>' ?></td>
                            <td data-label="Versi" class="small"><?= ! empty($dl['version_number']) ? 'v' . (int) $dl['version_number'] : '-' ?></td>
                            <td data-label="Akses"><span class="badge bg-light text-dark border"><?= esc($dl['access_type']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Catatan Revisi -->
<div class="modal fade" id="wsRegNoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="wsRegNoteAction" value="revision">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="wsRegNoteTitle">Minta Revisi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-bold">Catatan Perbaikan <span class="text-danger">*</span></label>
                <textarea name="notes" rows="4" class="form-control" required placeholder="Tuliskan catatan perbaikan yang diperlukan..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-dark fw-semibold rounded-3">Kirim Catatan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Unggah Versi Baru -->
<div class="modal fade" id="wsRegVersionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.version.save', $rid) ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy">Unggah Versi Naskah Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Berkas PDF/DOC/DOCX (Maks 20 MB) <span class="text-danger">*</span></label>
                    <input type="file" name="file" class="form-control ws-ev-touch-input" accept=".pdf,.doc,.docx" required>
                </div>
                <div>
                    <label class="form-label small fw-bold">Catatan Perubahan (Changelog)</label>
                    <textarea name="changelog" rows="3" class="form-control" placeholder="Contoh: Konsolidasi lampiran resmi..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold rounded-3">Unggah Versi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Relasi dari Detail -->
<div class="modal fade" id="wsRegAddRelationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.relations.save') ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="source_regulation_id" value="<?= $rid ?>">
            <input type="hidden" name="redirect_to" value="<?= esc(route_to('workspace.admin.regulations.detail', $rid) . '?tab=relasi', 'attr') ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy">Tambah Relasi Silsilah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Jenis Hubungan <span class="text-danger">*</span></label>
                    <select name="relation_type" class="form-select ws-ev-touch-input" required>
                        <?php foreach ($relationTypes as $rk => $rl): ?>
                            <option value="<?= esc($rk, 'attr') ?>"><?= esc($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Regulasi Target <span class="text-danger">*</span></label>
                    <select name="target_regulation_id" class="form-select ws-ev-touch-input" required>
                        <option value="">— Pilih Regulasi Target —</option>
                        <?php foreach ($otherRegs as $or): ?>
                            <option value="<?= (int) $or['id'] ?>"><?= esc($or['document_number']) ?> — <?= esc(mb_strimwidth((string) $or['title'], 0, 70, '...')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label small fw-bold">Catatan Penjelasan</label>
                    <textarea name="notes" rows="3" class="form-control" placeholder="Contoh: Melaksanakan Pasal 91 ayat (2)..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold rounded-3">Simpan Relasi</button>
            </div>
        </form>
    </div>
</div>

<script>
window.wsOpenRegNoteModal = function (action, title) {
    document.getElementById('wsRegNoteAction').value = action;
    document.getElementById('wsRegNoteTitle').textContent = title;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsRegNoteModal')).show();
};
</script>

<?= $this->endSection() ?>
