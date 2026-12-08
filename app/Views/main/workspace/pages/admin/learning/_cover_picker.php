<?php
/**
 * Reusable cover image preview, file upload, URL input, and existing-file gallery picker
 * for Admin Learning (Program / Course / Class).
 *
 * Expects:
 * - string $currentCoverUrl
 * - int|null $currentCoverFileId
 * - array $existingCovers
 * - string $placeholderPath (e.g. 'uploads/learning/classes/contoh.jpg')
 */
$rawCur   = trim((string) ($currentCoverUrl ?? ''));
$curFid   = ! empty($currentCoverFileId) ? (int) $currentCoverFileId : null;
$fallback = base_url('assets/main/images/resources/course-details-img-1.jpg');

if ($rawCur !== '') {
    if (str_starts_with($rawCur, 'http://') || str_starts_with($rawCur, 'https://')) {
        $previewSrc = $rawCur;
    } elseif (preg_match('#^(?:index\.php/)?file/(\d+)$#', ltrim($rawCur, '/'), $m)) {
        $previewSrc = site_url('file/' . $m[1]);
    } else {
        $previewSrc = base_url(ltrim($rawCur, '/'));
    }
} elseif ($curFid) {
    $previewSrc = site_url('file/' . $curFid);
} else {
    $previewSrc = '';
}
?>
<div class="col-12">
    <div class="p-3 rounded-3 border bg-light-subtle">
        <div class="row g-3 align-items-start">
            <div class="col-md-4">
                <label class="form-label small fw-semibold d-block">Pratinjau Sampul Saat Ini</label>
                <div class="rounded-3 border bg-white overflow-hidden d-flex align-items-center justify-content-center" style="height: 120px;">
                    <img id="wsLearningCoverPreview"
                         src="<?= esc($previewSrc ?: $fallback) ?>"
                         alt="Pratinjau Sampul"
                         class="w-100 h-100 <?= $previewSrc === '' ? 'opacity-50' : '' ?>"
                         style="object-fit: cover;"
                         onerror="this.onerror=null;this.src='<?= esc($fallback, 'js') ?>';">
                </div>
                <?php if ($previewSrc !== ''): ?>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="remove_cover" value="1" id="wsRemoveLearningCover">
                        <label class="form-check-label small text-danger" for="wsRemoveLearningCover">Hapus sampul saat ini</label>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-8">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Unggah Gambar Baru (JPG/PNG/WEBP, maks. 3 MB)</label>
                        <input type="file" name="cover_image" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp" onchange="wsPreviewUploadedCover(this)">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Atau Path / URL Gambar Sampul</label>
                        <input type="text" name="cover_url" id="wsLearningCoverUrl" class="form-control form-control-sm"
                               value="<?= esc($rawCur, 'attr') ?>"
                               placeholder="<?= esc($placeholderPath ?? 'uploads/learning/classes/contoh.jpg', 'attr') ?>"
                               oninput="wsUpdateLearningCoverPreview(this.value)">
                    </div>
                </div>

                <?php if (! empty($existingCovers)): ?>
                    <div class="mt-3">
                        <div class="small fw-semibold text-navy mb-1">
                            <i class="fas fa-images text-primary me-1"></i>Pilih File Gambar Eksisting di Server (<?= count($existingCovers) ?>)
                        </div>
                        <div class="d-flex flex-wrap gap-2" style="max-height: 112px; overflow-y: auto;">
                            <?php foreach ($existingCovers as $ec):
                                $isPicked = ($rawCur === $ec['rel_path']);
                            ?>
                                <button type="button"
                                        class="btn p-1 border rounded-2 bg-white ws-pick-existing-cover <?= $isPicked ? 'border-primary border-2' : '' ?>"
                                        title="<?= esc($ec['rel_path'], 'attr') ?>"
                                        onclick="wsPickExistingLearningCover('<?= esc($ec['rel_path'], 'js') ?>', '<?= esc($ec['url'], 'js') ?>', this)">
                                    <img src="<?= esc($ec['url']) ?>" alt="<?= esc($ec['filename'], 'attr') ?>"
                                         class="rounded-1 d-block" style="width: 72px; height: 46px; object-fit: cover;">
                                    <span class="d-block text-muted text-truncate mt-1" style="width: 72px; font-size: 9px;"><?= esc($ec['filename']) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var baseU = <?= json_encode(rtrim(base_url('/'), '/') . '/', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var fileU = <?= json_encode(rtrim(site_url('file'), '/') . '/', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var fallbackU = <?= json_encode($fallback, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    window.wsUpdateLearningCoverPreview = function (val) {
        var img = document.getElementById('wsLearningCoverPreview');
        if (!img) return;
        val = (val || '').trim();
        var m = val.replace(/^\/+/, '').match(/^(?:index\.php\/)?file\/(\d+)$/);
        if (!val) {
            img.src = fallbackU;
            img.classList.add('opacity-50');
        } else if (/^https?:\/\//i.test(val)) {
            img.src = val;
            img.classList.remove('opacity-50');
        } else if (m) {
            img.src = fileU + m[1];
            img.classList.remove('opacity-50');
        } else {
            img.src = baseU + val.replace(/^\/+/, '');
            img.classList.remove('opacity-50');
        }
    };

    window.wsPreviewUploadedCover = function (inp) {
        if (inp.files && inp.files[0]) {
            var r = new FileReader();
            r.onload = function (e) {
                var img = document.getElementById('wsLearningCoverPreview');
                if (img && e.target && e.target.result) {
                    img.src = e.target.result;
                    img.classList.remove('opacity-50');
                }
            };
            r.readAsDataURL(inp.files[0]);
        }
    };

    window.wsPickExistingLearningCover = function (relPath, fullUrl, btn) {
        var inp = document.getElementById('wsLearningCoverUrl');
        var rem = document.getElementById('wsRemoveLearningCover');
        if (inp) inp.value = relPath;
        if (rem) rem.checked = false;
        window.wsUpdateLearningCoverPreview(fullUrl || relPath);
        document.querySelectorAll('.ws-pick-existing-cover').forEach(function (b) {
            b.classList.remove('border-primary', 'border-2');
        });
        if (btn) btn.classList.add('border-primary', 'border-2');
    };
})();
</script>
