<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;

class EventAssessmentService
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Get assessment configuration for an event (Pre-test and Post-test).
     */
    public function getAssessmentConfig(int $eventId): array
    {
        $defaultConfig = [
            'jp'                     => 4,
            'meeting_platform'       => 'auto',
            'meeting_platform_label' => '',
            'pre_test'  => [
                'enabled'          => false,
                'title'            => 'Pre-Test Pemahaman Materi',
                'instructions'     => 'Kerjakan pre-test ini sebelum pemaparan dimulai guna mengukur pemahaman awal terhadap topik kegiatan.',
                'duration_minutes' => 15,
                'passing_score'    => 70,
                'questions'        => [],
            ],
            'post_test' => [
                'enabled'          => false,
                'title'            => 'Post-Test Evaluasi Kegiatan',
                'instructions'     => 'Kerjakan post-test ini setelah menyimak paparan materi untuk mengevaluasi pemahaman akhir Anda.',
                'duration_minutes' => 15,
                'passing_score'    => 70,
                'questions'        => [],
            ],
            'self_paced' => [
                'enabled'             => false,
                'recording_url'       => '',
                'recording_title'     => 'Rekaman Sesi Paparan Narasumber',
                'extended_until'      => null,
                'min_post_test_score' => 70,
                'require_pre_test'    => true,
                'require_materials'   => true,
                'require_post_test'   => true,
                'instructions'        => 'Kegiatan ini telah selesai diselenggarakan dan dibuka kembali untuk Pembelajaran Mandiri. Simak rekaman sesi paparan, pelajari dokumen materi, serta selesaikan pre-test dan post-test untuk mengklaim E-Sertifikat resmi.',
            ],
        ];

        // 1. Check file_assets table
        $row = $this->db->table('file_assets')
            ->where('resource_type', 'event_assessment')
            ->where('resource_id', $eventId)
            ->where('deleted_at IS NULL')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if ($row && ! empty($row['metadata'])) {
            $parsed = is_string($row['metadata']) ? json_decode($row['metadata'], true) : $row['metadata'];
            if (is_array($parsed)) {
                return $this->normalizeConfig($parsed, $defaultConfig);
            }
        }

        // 2. Fallback to filesystem if any
        $filePath = WRITEPATH . 'uploads/events/assessments/assessment_' . $eventId . '.json';
        if (is_file($filePath)) {
            $content = @file_get_contents($filePath);
            if ($content !== false) {
                $parsed = json_decode($content, true);
                if (is_array($parsed)) {
                    return $this->normalizeConfig($parsed, $defaultConfig);
                }
            }
        }

        return $defaultConfig;
    }

    /**
     * Normalize and guarantee structure of assessment config.
     */
    protected function normalizeConfig(array $data, array $default): array
    {
        $result = $default;
        $result['jp'] = max(1, min(120, (int) ($data['jp'] ?? ($default['jp'] ?? 4))));
        $allowedPlatforms = ['auto', 'zoom', 'gmeet', 'msteams', 'youtube', 'other'];
        $rawPlatform = strtolower(trim((string) ($data['meeting_platform'] ?? ($default['meeting_platform'] ?? 'auto'))));
        $result['meeting_platform'] = in_array($rawPlatform, $allowedPlatforms, true) ? $rawPlatform : 'auto';
        $result['meeting_platform_label'] = mb_substr(trim((string) ($data['meeting_platform_label'] ?? ($default['meeting_platform_label'] ?? ''))), 0, 80);

        foreach (['pre_test', 'post_test'] as $type) {
            if (isset($data[$type]) && is_array($data[$type])) {
                $src = $data[$type];
                $result[$type]['enabled'] = ! empty($src['enabled']);
                $result[$type]['title'] = trim((string) ($src['title'] ?? $default[$type]['title']));
                $result[$type]['instructions'] = trim((string) ($src['instructions'] ?? $default[$type]['instructions']));
                $result[$type]['duration_minutes'] = max(1, (int) ($src['duration_minutes'] ?? $default[$type]['duration_minutes']));
                $result[$type]['passing_score'] = max(1, min(100, (int) ($src['passing_score'] ?? $default[$type]['passing_score'])));

                $questions = [];
                if (! empty($src['questions']) && is_array($src['questions'])) {
                    $qIdx = 1;
                    foreach ($src['questions'] as $q) {
                        if (! is_array($q)) {
                            continue;
                        }
                        $questionText = trim((string) ($q['question'] ?? ''));
                        if ($questionText === '') {
                            continue;
                        }
                        $options = [];
                        $rawToCleanIdx = [];
                        if (isset($q['options']) && is_array($q['options'])) {
                            foreach ($q['options'] as $rawOptIdx => $opt) {
                                $optText = trim((string) $opt);
                                if ($optText !== '') {
                                    $rawToCleanIdx[(int) $rawOptIdx] = count($options);
                                    $options[] = $optText;
                                }
                            }
                        }
                        if (count($options) < 2) {
                            continue;
                        }

                        $rawAnswer = (int) ($q['answer'] ?? 0);
                        if (array_key_exists($rawAnswer, $rawToCleanIdx)) {
                            $answer = $rawToCleanIdx[$rawAnswer];
                        } elseif ($rawAnswer >= 0 && $rawAnswer < count($options)) {
                            $answer = $rawAnswer;
                        } else {
                            $answer = 0;
                        }

                        $questions[] = [
                            'id'          => $qIdx++,
                            'question'    => $questionText,
                            'options'     => array_values($options),
                            'answer'      => $answer,
                            'explanation' => trim((string) ($q['explanation'] ?? '')),
                        ];
                    }
                }
                $result[$type]['questions'] = $questions;
            }
        }

        if (isset($data['self_paced']) && is_array($data['self_paced'])) {
            $sp = $data['self_paced'];
            $result['self_paced']['enabled'] = ! empty($sp['enabled']);
            $rawRecUrl = trim((string) ($sp['recording_url'] ?? ''));
            $result['self_paced']['recording_url'] = ($rawRecUrl !== '' && preg_match('#^https?://#i', $rawRecUrl)) ? $rawRecUrl : '';
            $result['self_paced']['recording_title'] = trim((string) ($sp['recording_title'] ?? $default['self_paced']['recording_title']));
            $result['self_paced']['extended_until'] = ! empty($sp['extended_until']) ? trim((string) $sp['extended_until']) : null;
            $result['self_paced']['min_post_test_score'] = max(1, min(100, (int) ($sp['min_post_test_score'] ?? $default['self_paced']['min_post_test_score'])));
            $result['self_paced']['require_pre_test'] = array_key_exists('require_pre_test', $sp) ? ! empty($sp['require_pre_test']) : true;
            $result['self_paced']['require_materials'] = array_key_exists('require_materials', $sp) ? ! empty($sp['require_materials']) : true;
            $result['self_paced']['require_post_test'] = array_key_exists('require_post_test', $sp) ? ! empty($sp['require_post_test']) : true;
            $result['self_paced']['instructions'] = trim((string) ($sp['instructions'] ?? $default['self_paced']['instructions']));
        }

        return $result;
    }

    /**
     * Save assessment configuration for an event.
     */
    public function saveAssessmentConfig(int $eventId, array $config, ?int $actorId = null): bool
    {
        $normalized = $this->normalizeConfig($config, $this->getAssessmentConfig($eventId));
        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $now = date('Y-m-d H:i:s');

        // Check existing file_assets row
        $existing = $this->db->table('file_assets')
            ->where('resource_type', 'event_assessment')
            ->where('resource_id', $eventId)
            ->where('deleted_at IS NULL')
            ->get()->getRowArray();

        $dir = WRITEPATH . 'uploads/events/assessments';
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filename = 'assessment_' . $eventId . '.json';
        $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;
        @file_put_contents($fullPath, $json);

        if ($existing) {
            $this->db->table('file_assets')
                ->where('id', $existing['id'])
                ->update([
                    'metadata'   => $json,
                    'size_bytes' => strlen($json),
                    'updated_at' => $now,
                ]);
        } else {
            $this->db->table('file_assets')->insert([
                'disk'             => 'local',
                'path'             => 'uploads/events/assessments/' . $filename,
                'original_name'    => $filename,
                'stored_name'      => $filename,
                'extension'        => 'json',
                'mime_type'        => 'application/json',
                'size_bytes'       => strlen($json),
                'visibility'       => 'restricted',
                'lifecycle_status' => 'available',
                'resource_type'    => 'event_assessment',
                'resource_id'      => $eventId,
                'uploaded_by'      => $this->sanitizeUserId($actorId),
                'metadata'         => $json,
                'available_at'     => $now,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }

        return true;
    }

    /**
     * Get list of materials uploaded for an event.
     */
    public function getMaterials(int $eventId): array
    {
        if (! function_exists('site_url')) {
            helper('url');
        }

        $rows = $this->db->table('file_assets')
            ->where('resource_type', 'event_material')
            ->where('resource_id', $eventId)
            ->where('deleted_at IS NULL')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $materials = [];
        foreach ($rows as $row) {
            $meta = [];
            if (! empty($row['metadata'])) {
                $meta = is_string($row['metadata']) ? json_decode($row['metadata'], true) : $row['metadata'];
            }
            if (! is_array($meta)) {
                $meta = [];
            }

            $ext = strtolower((string) ($row['extension'] ?? pathinfo($row['original_name'], PATHINFO_EXTENSION)));
            $isImage = in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);
            $icon = match ($ext) {
                'pdf'                   => 'fas fa-file-pdf text-danger',
                'ppt', 'pptx'           => 'fas fa-file-powerpoint text-warning',
                'xls', 'xlsx'           => 'fas fa-file-excel text-success',
                'doc', 'docx'           => 'fas fa-file-word text-primary',
                'png', 'jpg', 'jpeg', 'webp' => 'fas fa-image text-info',
                default                 => 'fas fa-file-alt text-secondary',
            };

            $materials[] = [
                'id'            => (int) $row['id'],
                'event_id'      => $eventId,
                'title'         => $meta['title'] ?? pathinfo($row['original_name'], PATHINFO_FILENAME),
                'speaker'       => $meta['speaker'] ?? '',
                'notes'         => $meta['notes'] ?? '',
                'category'      => $meta['category'] ?? 'materi_tayang',
                'original_name' => $row['original_name'],
                'stored_name'   => $row['stored_name'],
                'path'          => (string) ($row['path'] ?? ''),
                'extension'     => $ext,
                'is_image'      => $isImage,
                'mime_type'     => $row['mime_type'],
                'size_bytes'    => (int) $row['size_bytes'],
                'size_human'    => $this->formatBytes((int) $row['size_bytes']),
                'icon'          => $icon,
                'created_at'    => $row['created_at'],
                'url'           => site_url('file/' . (int) $row['id']),
                'download_url'  => site_url('file/' . (int) $row['id'] . '?download=1'),
            ];
        }

        return $materials;
    }

    /**
     * Deteksi batch status Pembelajaran Mandiri aktif pada kumpulan event lampau (tanpa N+1 query).
     *
     * @return array<int, bool>
     */
    public function resolveSelfPacedActiveMap(array $rows): array
    {
        $now = time();
        $pastIds = [];
        foreach ($rows as $r) {
            $id = (int) ($r['event_id'] ?? $r['id'] ?? 0);
            $endTs = ! empty($r['end_at']) ? strtotime((string) $r['end_at']) : 0;
            if ($id > 0 && $endTs > 0 && $endTs < $now) {
                $pastIds[] = $id;
            }
        }
        if ($pastIds === []) {
            return [];
        }

        $activeMap = [];
        $assetRows = $this->db->table('file_assets')
            ->select('resource_id, metadata')
            ->where('resource_type', 'event_assessment')
            ->whereIn('resource_id', $pastIds)
            ->where('deleted_at IS NULL')
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        $seenIds = [];
        foreach ($assetRows as $ar) {
            $eid = (int) ($ar['resource_id'] ?? 0);
            if ($eid <= 0 || isset($seenIds[$eid])) {
                continue;
            }
            $seenIds[$eid] = true;
            $parsed = is_string($ar['metadata']) ? json_decode($ar['metadata'], true) : $ar['metadata'];
            $sp = is_array($parsed) ? ($parsed['self_paced'] ?? []) : [];
            if (! empty($sp['enabled']) && (empty($sp['extended_until']) || strtotime((string) $sp['extended_until']) >= $now)) {
                $activeMap[$eid] = true;
            }
        }

        foreach ($pastIds as $eid) {
            if (isset($seenIds[$eid])) {
                continue;
            }
            $filePath = WRITEPATH . 'uploads/events/assessments/assessment_' . $eid . '.json';
            if (is_file($filePath)) {
                $parsed = json_decode((string) @file_get_contents($filePath), true);
                $sp = is_array($parsed) ? ($parsed['self_paced'] ?? []) : [];
                if (! empty($sp['enabled']) && (empty($sp['extended_until']) || strtotime((string) $sp['extended_until']) >= $now)) {
                    $activeMap[$eid] = true;
                }
            }
        }

        return $activeMap;
    }

    /**
     * Perbarui metadata materi event tanpa harus mengunggah ulang berkas.
     */
    public function updateMaterialMetadata(int $fileAssetId, int $eventId, array $metadata): bool
    {
        $row = $this->db->table('file_assets')
            ->where('id', $fileAssetId)
            ->where('resource_type', 'event_material')
            ->where('resource_id', $eventId)
            ->where('deleted_at IS NULL')
            ->get()->getRowArray();

        if (! $row) {
            return false;
        }

        $oldMeta = ! empty($row['metadata'])
            ? (is_string($row['metadata']) ? (json_decode($row['metadata'], true) ?: []) : (array) $row['metadata'])
            : [];

        $newCategory = trim((string) ($metadata['category'] ?? ($oldMeta['category'] ?? 'materi_tayang')));
        $ext         = strtolower((string) ($row['extension'] ?? pathinfo((string) ($row['path'] ?? ''), PATHINFO_EXTENSION)));
        if ($newCategory === 'virtual_background' && ! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            $newCategory = (string) ($oldMeta['category'] ?? 'materi_tayang');
        }

        $newTitle = trim((string) ($metadata['title'] ?? ''));
        $newMeta = array_merge($oldMeta, [
            'title'      => $newTitle !== '' ? $newTitle : ($oldMeta['title'] ?? pathinfo((string) $row['original_name'], PATHINFO_FILENAME)),
            'speaker'    => trim((string) ($metadata['speaker'] ?? ($oldMeta['speaker'] ?? ''))),
            'category'   => $newCategory,
            'notes'      => trim((string) ($metadata['notes'] ?? ($oldMeta['notes'] ?? ''))),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return (bool) $this->db->table('file_assets')
            ->where('id', $fileAssetId)
            ->update([
                'metadata'   => json_encode($newMeta, JSON_UNESCAPED_UNICODE),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * Upload an event presentation or handout material.
     */
    public function uploadMaterial(int $eventId, UploadedFile $file, array $metadata = [], ?int $actorId = null): ?int
    {
        if (! $file->isValid() || $file->hasMoved()) {
            return null;
        }

        $maxSizeBytes = 20 * 1024 * 1024; // 20 MB
        $sizeBytes    = (int) ($file->getSize() ?: 0);
        if ($sizeBytes <= 0 || $sizeBytes > $maxSizeBytes) {
            return null;
        }

        $category          = trim((string) ($metadata['category'] ?? 'materi_tayang'));
        $imageExtensions   = ['png', 'jpg', 'jpeg', 'webp'];
        $docExtensions     = ['pdf', 'ppt', 'pptx', 'xls', 'xlsx', 'doc', 'docx'];
        $allowedExtensions = ($category === 'virtual_background')
            ? $imageExtensions
            : array_merge($docExtensions, $imageExtensions);

        $ext = strtolower($file->getClientExtension() ?: $file->guessExtension() ?: '');
        if (! in_array($ext, $allowedExtensions, true)) {
            return null;
        }

        // Validasi MIME server-side berbasis konten berkas (anti spoof ekstensi)
        $tmpPath      = $file->getTempName();
        $detectedMime = '';
        if ($tmpPath !== '' && is_file($tmpPath) && class_exists(\finfo::class)) {
            $finfo        = new \finfo(FILEINFO_MIME_TYPE);
            $detectedMime = strtolower((string) $finfo->file($tmpPath));
        }
        if ($detectedMime === '') {
            $detectedMime = strtolower((string) ($file->getMimeType() ?: $file->getClientMimeType() ?: ''));
        }

        $blockedMimes = [
            'text/html',
            'application/xhtml+xml',
            'image/svg+xml',
            'text/xml',
            'application/xml',
            'application/javascript',
            'text/javascript',
            'application/x-httpd-php',
            'text/x-php',
            'text/x-shellscript',
        ];
        if (in_array($detectedMime, $blockedMimes, true)) {
            return null;
        }
        if (in_array($ext, $imageExtensions, true) && ! in_array($detectedMime, ['image/png', 'image/jpeg', 'image/pjpeg', 'image/webp'], true)) {
            return null;
        }
        if ($ext === 'pdf') {
            $isPdfSignature = $tmpPath !== '' && is_file($tmpPath) && strncmp((string) @file_get_contents($tmpPath, false, null, 0, 5), '%PDF-', 5) === 0;
            if (! in_array($detectedMime, ['application/pdf', 'application/x-pdf'], true) && ! ($detectedMime === 'application/octet-stream' && $isPdfSignature)) {
                return null;
            }
            if ($detectedMime === 'application/octet-stream' && $isPdfSignature) {
                $detectedMime = 'application/pdf';
            }
        }
        if (in_array($ext, ['docx', 'xlsx', 'pptx'], true) && $detectedMime !== '') {
            $allowedOoxml = [
                'application/zip',
                'application/x-zip-compressed',
                'application/octet-stream',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            ];
            if (! in_array($detectedMime, $allowedOoxml, true) && ! str_starts_with($detectedMime, 'application/vnd.openxmlformats-officedocument.')) {
                return null;
            }
        }
        if (in_array($ext, ['doc', 'xls', 'ppt'], true) && $detectedMime !== '') {
            $allowedLegacyOffice = [
                'application/msword',
                'application/vnd.ms-excel',
                'application/vnd.ms-powerpoint',
                'application/x-ole-storage',
                'application/cdfv2',
                'application/zip',
                'application/octet-stream',
            ];
            if (! in_array($detectedMime, $allowedLegacyOffice, true)) {
                return null;
            }
        }

        $dir = WRITEPATH . 'uploads/events/materials';
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return null;
        }

        $storedName = $file->getRandomName();
        if (! $file->move($dir, $storedName)) {
            return null;
        }

        $now          = date('Y-m-d H:i:s');
        $relativePath = 'uploads/events/materials/' . $storedName;
        $storedMime   = $detectedMime !== '' ? $detectedMime : ($file->getClientMimeType() ?: 'application/octet-stream');

        $metaPayload = [
            'title'       => trim((string) ($metadata['title'] ?? pathinfo($file->getClientName(), PATHINFO_FILENAME))),
            'speaker'     => trim((string) ($metadata['speaker'] ?? '')),
            'notes'       => trim((string) ($metadata['notes'] ?? '')),
            'category'    => $category !== '' ? $category : 'materi_tayang',
            'uploaded_at' => $now,
        ];

        $this->db->table('file_assets')->insert([
            'disk'             => 'local',
            'path'             => $relativePath,
            'original_name'    => $file->getClientName() ?: $storedName,
            'stored_name'      => $storedName,
            'extension'        => $ext,
            'mime_type'        => $storedMime,
            'size_bytes'       => $sizeBytes,
            'visibility'       => 'restricted',
            'lifecycle_status' => 'available',
            'resource_type'    => 'event_material',
            'resource_id'      => $eventId,
            'uploaded_by'      => $this->sanitizeUserId($actorId),
            'metadata'         => json_encode($metaPayload, JSON_UNESCAPED_UNICODE),
            'available_at'     => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * Delete an event material.
     */
    public function deleteMaterial(int $fileAssetId, int $eventId): bool
    {
        $row = $this->db->table('file_assets')
            ->where('id', $fileAssetId)
            ->where('resource_type', 'event_material')
            ->where('resource_id', $eventId)
            ->get()->getRowArray();

        if (! $row) {
            return false;
        }

        // Soft delete and physically remove file
        $this->db->table('file_assets')
            ->where('id', $fileAssetId)
            ->update([
                'deleted_at'       => date('Y-m-d H:i:s'),
                'lifecycle_status' => 'deleted',
            ]);

        $filePath = WRITEPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $row['path']), DIRECTORY_SEPARATOR);
        if (is_file($filePath)) {
            @unlink($filePath);
        }

        return true;
    }

    /**
     * Submit a quiz attempt (pre-test or post-test).
     */
    public function submitQuizAttempt(int $eventId, int $userId, int $registrationId, string $quizType, array $submittedAnswers): array
    {
        if (! in_array($quizType, ['pre_test', 'post_test'], true)) {
            throw new \InvalidArgumentException('Tipe kuis tidak valid.');
        }

        $config = $this->getAssessmentConfig($eventId);
        $quiz = $config[$quizType] ?? null;

        if (! $quiz || empty($quiz['enabled']) || empty($quiz['questions'])) {
            throw new \RuntimeException('Kuis ' . ($quizType === 'pre_test' ? 'Pre-Test' : 'Post-Test') . ' tidak aktif pada event ini.');
        }

        $questions = $quiz['questions'];
        $totalQuestions = count($questions);
        $correctCount = 0;
        $review = [];

        foreach ($questions as $idx => $q) {
            $qId = (string) $q['id'];
            $userAns = null;
            if (array_key_exists($qId, $submittedAnswers)) {
                $userAns = (int) $submittedAnswers[$qId];
            } elseif (array_key_exists((int) $qId, $submittedAnswers)) {
                $userAns = (int) $submittedAnswers[(int) $qId];
            } elseif (array_key_exists($idx, $submittedAnswers)) {
                $userAns = (int) $submittedAnswers[$idx];
            }
            $correctAns = (int) $q['answer'];
            $isCorrect = ($userAns !== null && $userAns === $correctAns);

            if ($isCorrect) {
                $correctCount++;
            }

            $review[] = [
                'id'             => $q['id'],
                'question'       => $q['question'],
                'options'        => $q['options'],
                'user_answer'    => $userAns,
                'correct_answer' => $correctAns,
                'is_correct'     => $isCorrect,
                'explanation'    => $q['explanation'] ?? '',
            ];
        }

        $score = $totalQuestions > 0 ? (int) round(($correctCount / $totalQuestions) * 100) : 0;
        $passingScore = (int) ($quiz['passing_score'] ?? 70);
        $isPassed = ($score >= $passingScore);
        $now = date('Y-m-d H:i:s');

        $submissionData = [
            'registration_id' => $registrationId,
            'user_id'         => $userId,
            'quiz_type'       => $quizType,
            'quiz_title'      => $quiz['title'],
            'score'           => $score,
            'correct_count'   => $correctCount,
            'total_questions' => $totalQuestions,
            'passing_score'   => $passingScore,
            'is_passed'       => $isPassed,
            'submitted_answers' => $submittedAnswers,
            'review'          => $review,
            'submitted_at'    => $now,
        ];

        $json = json_encode($submissionData, JSON_UNESCAPED_UNICODE);

        // Store into file_assets table
        $this->db->table('file_assets')->insert([
            'disk'             => 'local',
            'path'             => 'uploads/events/submissions/evt_' . $eventId . '_u' . $userId . '_' . $quizType . '.json',
            'original_name'    => 'submission_' . $quizType . '_' . $userId . '.json',
            'stored_name'      => 'submission_' . $quizType . '_' . $userId . '_' . time() . '.json',
            'extension'        => 'json',
            'mime_type'        => 'application/json',
            'size_bytes'       => strlen($json),
            'visibility'       => 'restricted',
            'lifecycle_status' => 'available',
            'resource_type'    => 'event_quiz_submission',
            'resource_id'      => $eventId,
            'uploaded_by'      => $this->sanitizeUserId($userId),
            'metadata'         => $json,
            'available_at'     => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        // Auto-Presensi untuk Pembelajaran Mandiri Pasca-Acara jika syarat terpenuhi
        if ($quizType === 'post_test' && $isPassed) {
            try {
                $evRow  = $this->db->table('events')->where('id', $eventId)->where('deleted_at IS NULL')->get()->getRowArray();
                $regRow = $this->db->table('event_registrations')->where('id', $registrationId)->get()->getRowArray();
                $cfg    = $this->getAssessmentConfig($eventId);
                $sp     = $cfg['self_paced'] ?? [];

                $evStatus        = strtolower(trim((string) ($evRow['status'] ?? '')));
                $isPastEvent     = $evRow && ! empty($evRow['end_at']) && (strtotime((string) $evRow['end_at']) < time());
                $isSelfPaced     = ! empty($sp['enabled']);
                $isNotExpired    = empty($sp['extended_until']) || strtotime((string) $sp['extended_until']) >= time();
                $hasRegAccess    = $regRow && \App\Services\Communication\EventRegistrationStatus::hasAccess((string) ($regRow['status'] ?? ''));
                $minSelfScore    = max($passingScore, (int) ($sp['min_post_test_score'] ?? $passingScore));
                $meetsSelfScore  = ($score >= $minSelfScore);

                if ($evRow && ! in_array($evStatus, ['cancelled', 'draft', 'archived'], true) && $hasRegAccess && $isSelfPaced && $isPastEvent && $isNotExpired && $meetsSelfScore) {
                    $reqPreTest = ! empty($cfg['pre_test']['enabled']) && ! empty($cfg['pre_test']['questions']) && ! empty($sp['require_pre_test']);
                    $preAttempt = $this->getUserAttempt($eventId, $userId, 'pre_test');
                    $preOk      = (! $reqPreTest) || (! empty($preAttempt));

                    if ($preOk) {
                        $attRow = $this->db->table('attendances')
                            ->where('event_registration_id', $registrationId)
                            ->get()
                            ->getRowArray();

                        if ($attRow) {
                            if (($attRow['status'] ?? '') !== 'present') {
                                $this->db->table('attendances')->where('id', $attRow['id'])->update([
                                    'status'      => 'present',
                                    'recorded_by' => $userId,
                                    'recorded_at' => $attRow['recorded_at'] ?? $now,
                                    'notes'       => 'Hadir via Jalur Pembelajaran Mandiri Pasca-Acara (Post-Test: ' . $score . ')',
                                    'updated_at'  => $now,
                                ]);
                            }
                        } else {
                            $this->db->table('attendances')->insert([
                                'event_registration_id' => $registrationId,
                                'status'                => 'present',
                                'recorded_by'           => $userId,
                                'recorded_at'           => $now,
                                'notes'                 => 'Hadir via Jalur Pembelajaran Mandiri Pasca-Acara (Post-Test: ' . $score . ')',
                                'created_at'            => $now,
                                'updated_at'            => $now,
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'Auto-presensi self-paced gagal: ' . $e->getMessage());
            }
        }

        return [
            'success'         => true,
            'quiz_type'       => $quizType,
            'quiz_title'      => $quiz['title'],
            'score'           => $score,
            'correct_count'   => $correctCount,
            'total_questions' => $totalQuestions,
            'passing_score'   => $passingScore,
            'is_passed'       => $isPassed,
            'submitted_at'    => $now,
            'review'          => $review,
        ];
    }

    /**
     * Get participant's latest attempt for a quiz type.
     */
    public function getUserAttempt(int $eventId, int $userId, string $quizType): ?array
    {
        $row = $this->db->table('file_assets')
            ->where('resource_type', 'event_quiz_submission')
            ->where('resource_id', $eventId)
            ->where('uploaded_by', $userId)
            ->where('deleted_at IS NULL')
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        foreach ($row as $r) {
            if (empty($r['metadata'])) {
                continue;
            }
            $meta = is_string($r['metadata']) ? json_decode($r['metadata'], true) : $r['metadata'];
            if (is_array($meta) && ($meta['quiz_type'] ?? '') === $quizType) {
                return $meta;
            }
        }

        return null;
    }

    /**
     * Get assessment statistics for an event (for administrator view).
     */
    public function getAssessmentStats(int $eventId): array
    {
        $rows = $this->db->table('file_assets')
            ->where('resource_type', 'event_quiz_submission')
            ->where('resource_id', $eventId)
            ->where('deleted_at IS NULL')
            ->get()->getResultArray();

        $stats = [
            'pre_test_count'    => 0,
            'pre_test_passed'   => 0,
            'pre_test_avg'      => 0,
            'post_test_count'   => 0,
            'post_test_passed'  => 0,
            'post_test_avg'     => 0,
            'pre_test_scores'   => [],
            'post_test_scores'  => [],
        ];

        $latestByUser = [];
        foreach ($rows as $r) {
            if (empty($r['metadata'])) {
                continue;
            }
            $meta = is_string($r['metadata']) ? json_decode($r['metadata'], true) : $r['metadata'];
            if (! is_array($meta)) {
                continue;
            }
            $type = (string) ($meta['quiz_type'] ?? '');
            if (! in_array($type, ['pre_test', 'post_test'], true)) {
                continue;
            }
            $uidKey = (int) ($meta['user_id'] ?? $r['uploaded_by'] ?? 0);
            $dedupeKey = $type . ':' . ($uidKey > 0 ? (string) $uidKey : ('row_' . (int) ($r['id'] ?? 0)));
            $rowId = (int) ($r['id'] ?? 0);
            if (! isset($latestByUser[$dedupeKey]) || $rowId >= $latestByUser[$dedupeKey]['row_id']) {
                $latestByUser[$dedupeKey] = [
                    'row_id'    => $rowId,
                    'type'      => $type,
                    'score'     => (int) ($meta['score'] ?? 0),
                    'is_passed' => ! empty($meta['is_passed']),
                ];
            }
        }

        foreach ($latestByUser as $entry) {
            $type     = $entry['type'];
            $score    = $entry['score'];
            $isPassed = $entry['is_passed'];

            if ($type === 'pre_test') {
                $stats['pre_test_count']++;
                $stats['pre_test_scores'][] = $score;
                if ($isPassed) {
                    $stats['pre_test_passed']++;
                }
            } elseif ($type === 'post_test') {
                $stats['post_test_count']++;
                $stats['post_test_scores'][] = $score;
                if ($isPassed) {
                    $stats['post_test_passed']++;
                }
            }
        }

        if ($stats['pre_test_count'] > 0) {
            $stats['pre_test_avg'] = round(array_sum($stats['pre_test_scores']) / $stats['pre_test_count'], 1);
        }
        if ($stats['post_test_count'] > 0) {
            $stats['post_test_avg'] = round(array_sum($stats['post_test_scores']) / $stats['post_test_count'], 1);
        }

        return $stats;
    }

    /**
     * Rekap skor Pre-Test & Post-Test per individu peserta untuk Studio Admin Event.
     */
    public function getParticipantSubmissionsSummary(int $eventId): array
    {
        $rows = $this->db->table('file_assets fa')
            ->select('fa.uploaded_by, fa.metadata, fa.created_at, u.name AS user_name, u.email AS user_email')
            ->join('users u', 'u.id = fa.uploaded_by', 'left')
            ->where('fa.resource_type', 'event_quiz_submission')
            ->where('fa.resource_id', $eventId)
            ->where('fa.deleted_at IS NULL')
            ->orderBy('fa.id', 'ASC')
            ->get()->getResultArray();

        $byUser = [];
        foreach ($rows as $r) {
            $meta = is_string($r['metadata']) ? json_decode($r['metadata'], true) : $r['metadata'];
            if (! is_array($meta)) {
                continue;
            }
            $uid = (int) ($meta['user_id'] ?? $r['uploaded_by'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            if (! isset($byUser[$uid])) {
                $byUser[$uid] = [
                    'user_id'           => $uid,
                    'user_name'         => trim((string) ($r['user_name'] ?? '')) ?: ('Peserta #' . $uid),
                    'user_email'        => (string) ($r['user_email'] ?? '-'),
                    'pre_score'         => null,
                    'pre_passed'        => null,
                    'post_score'        => null,
                    'post_passed'       => null,
                    'last_submitted_at' => (string) ($meta['submitted_at'] ?? $r['created_at'] ?? ''),
                ];
            }
            $qType = (string) ($meta['quiz_type'] ?? '');
            $score = (int) ($meta['score'] ?? 0);
            $pass  = ! empty($meta['is_passed']);
            $subAt = (string) ($meta['submitted_at'] ?? $r['created_at'] ?? '');
            if ($qType === 'pre_test') {
                $byUser[$uid]['pre_score']  = $score;
                $byUser[$uid]['pre_passed'] = $pass;
            } elseif ($qType === 'post_test') {
                $byUser[$uid]['post_score']  = $score;
                $byUser[$uid]['post_passed'] = $pass;
            }
            if ($subAt > $byUser[$uid]['last_submitted_at']) {
                $byUser[$uid]['last_submitted_at'] = $subAt;
            }
        }

        $out = array_values($byUser);
        usort($out, static fn(array $a, array $b): int => strcmp($b['last_submitted_at'], $a['last_submitted_at']));
        return $out;
    }

    /**
     * Kanonik tunggal penentuan apakah mode Pembelajaran Mandiri aktif saat ini.
     */
    public static function isSelfPacedCurrentlyActive(array $event, array $config = [], ?int $now = null): bool
    {
        $now ??= time();
        $status = strtolower(trim((string) ($event['status'] ?? '')));
        if (in_array($status, ['cancelled', 'draft', 'archived'], true)) {
            return false;
        }
        $endTs = ! empty($event['end_at']) ? strtotime((string) $event['end_at']) : 0;
        if ($endTs <= 0 || $endTs >= $now) {
            return false;
        }
        $sp = $config['self_paced'] ?? [];
        if (empty($sp['enabled'])) {
            return false;
        }
        $extTs = ! empty($sp['extended_until']) ? strtotime((string) $sp['extended_until']) : null;
        return $extTs === null || $extTs >= $now;
    }

    /**
     * Check self-paced learning progress for a participant.
     */
    public function getSelfPacedProgress(int $eventId, int $userId, int $registrationId, bool $isPast = false): array
    {
        $eventRow  = $this->db->table('events')->where('id', $eventId)->where('deleted_at IS NULL')->get()->getRowArray();
        $config    = $this->getAssessmentConfig($eventId);
        $selfPaced = $config['self_paced'] ?? [];
        $preTest   = $config['pre_test'] ?? [];
        $postTest  = $config['post_test'] ?? [];

        $preAttempt  = $this->getUserAttempt($eventId, $userId, 'pre_test');
        $postAttempt = $this->getUserAttempt($eventId, $userId, 'post_test');
        $materials   = $this->getMaterials($eventId);

        $now                = time();
        $evStatus           = strtolower(trim((string) ($eventRow['status'] ?? '')));
        $isBlockedEvent     = (! $eventRow || in_array($evStatus, ['cancelled', 'draft', 'archived'], true));
        $hasCertEnabled     = ($eventRow && ! empty($eventRow['certificate_enabled']));
        $computedIsPast     = $isPast || ($eventRow && ! empty($eventRow['end_at']) && strtotime((string) $eventRow['end_at']) < $now);
        $extendedUntil      = ! empty($selfPaced['extended_until']) ? (string) $selfPaced['extended_until'] : null;
        $extTs              = $extendedUntil !== null ? strtotime($extendedUntil) : null;
        $isSelfPacedExpired = ($extTs !== null && $extTs < $now);

        $isSelfPacedEnabled = ! empty($selfPaced['enabled']) && ! $isBlockedEvent && ! $isSelfPacedExpired;

        // Requirements for self-paced certification
        $isPreTestReq = ! empty($preTest['enabled']) && ! empty($preTest['questions']) && ! empty($selfPaced['require_pre_test']);
        $isPostTestReq = ! empty($postTest['enabled']) && ! empty($postTest['questions']) && ! empty($selfPaced['require_post_test']);
        $isMaterialsReq = ! empty($materials) || ! empty($selfPaced['recording_url']);

        $hasCompletedPreTest = (! $isPreTestReq) || (! empty($preAttempt));

        $minScore = (int) ($selfPaced['min_post_test_score'] ?? ($postTest['passing_score'] ?? 70));
        $postScore = (int) ($postAttempt['score'] ?? 0);
        $hasPassedPostTest = (! $isPostTestReq) || (! empty($postAttempt) && $postScore >= $minScore);

        $hasAccessedMaterials = true; // Materials and recording are available for open self-study

        $isEligible = ($isSelfPacedEnabled && $computedIsPast && $hasCertEnabled && $hasCompletedPreTest && $hasPassedPostTest && $hasAccessedMaterials);

        // Check existing certificate
        $cert = $this->db->table('certificates')
            ->where('source_type', 'event_registration')
            ->where('source_id', $registrationId)
            ->get()->getRowArray();

        $hasCertificate = (! empty($cert) && ($cert['status'] ?? '') === 'issued');

        return [
            'is_self_paced_enabled'   => $isSelfPacedEnabled,
            'is_self_paced_expired'   => $isSelfPacedExpired,
            'extended_until'          => $extendedUntil,
            'certificate_enabled'     => $hasCertEnabled,
            'is_past'                 => $computedIsPast,
            'recording_url'           => $selfPaced['recording_url'] ?? '',
            'recording_title'         => $selfPaced['recording_title'] ?? 'Rekaman Sesi Paparan Narasumber',
            'recording_embed_url'     => self::getYoutubeEmbedUrl($selfPaced['recording_url'] ?? ''),
            'instructions'            => $selfPaced['instructions'] ?? '',
            'min_post_test_score'     => $minScore,
            'is_pre_test_required'    => $isPreTestReq,
            'has_completed_pre_test'  => $hasCompletedPreTest,
            'pre_test_attempt'        => $preAttempt,
            'is_materials_required'   => $isMaterialsReq,
            'has_accessed_materials'  => $hasAccessedMaterials,
            'is_post_test_required'   => $isPostTestReq,
            'has_passed_post_test'    => $hasPassedPostTest,
            'post_test_attempt'       => $postAttempt,
            'is_eligible_for_cert'    => $isEligible,
            'has_certificate'         => $hasCertificate,
            'certificate'             => $cert,
        ];
    }

    /**
     * Claim E-Certificate for self-paced participant after fulfilling activities.
     */
    public function claimSelfPacedCertificate(int $eventId, int $userId, int $registrationId, ?int $actorId = null): array
    {
        $eventRow = $this->db->table('events')->where('id', $eventId)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $eventRow) {
            throw new \RuntimeException('Agenda tidak ditemukan.');
        }
        $evStatus = strtolower(trim((string) ($eventRow['status'] ?? '')));
        if (in_array($evStatus, ['cancelled', 'draft', 'archived'], true)) {
            throw new \RuntimeException('Kegiatan telah dibatalkan atau tidak aktif untuk klaim sertifikat.');
        }
        if (empty($eventRow['certificate_enabled'])) {
            throw new \RuntimeException('Sertifikat tidak diaktifkan untuk kegiatan ini.');
        }

        $regRow = $this->db->table('event_registrations')
            ->where('id', $registrationId)
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->get()->getRowArray();
        if (! $regRow || ! \App\Services\Communication\EventRegistrationStatus::hasAccess((string) ($regRow['status'] ?? ''))) {
            throw new \RuntimeException('Akses peserta belum disetujui atau pendaftaran telah dibatalkan.');
        }

        $isPast   = ! empty($eventRow['end_at']) && strtotime((string) $eventRow['end_at']) < time();
        $progress = $this->getSelfPacedProgress($eventId, $userId, $registrationId, $isPast);

        if (! empty($progress['is_self_paced_expired'])) {
            throw new \RuntimeException('Batas waktu Pembelajaran Mandiri telah berakhir.');
        }
        if (! $progress['is_self_paced_enabled']) {
            throw new \RuntimeException('Mode Pembelajaran Mandiri tidak diaktifkan pada agenda ini.');
        }
        if (! $progress['is_past']) {
            throw new \RuntimeException('Klaim sertifikat mandiri hanya tersedia setelah agenda selesai.');
        }

        if (! $progress['is_eligible_for_cert']) {
            $reasons = [];
            if (! $progress['has_completed_pre_test']) {
                $reasons[] = 'Selesaikan Pre-Test terlebih dahulu';
            }
            if (! $progress['has_passed_post_test']) {
                $reasons[] = 'Lulus Post-Test dengan nilai minimal ' . $progress['min_post_test_score'];
            }
            throw new \RuntimeException('Syarat sertifikat belum terpenuhi: ' . implode(', ', $reasons) . '.');
        }

        if ($progress['has_certificate']) {
            return [
                'success'            => true,
                'message'            => 'Sertifikat telah terbit sebelumnya.',
                'certificate_number' => $progress['certificate']['certificate_number'],
                'certificate_id'     => $progress['certificate']['id'],
            ];
        }

        $now = date('Y-m-d H:i:s');
        $preScore = $progress['pre_test_attempt']['score'] ?? '-';
        $postScore = $progress['post_test_attempt']['score'] ?? '-';
        $noteText = 'Hadir via Pembelajaran Mandiri (Pre-Test: ' . $preScore . ', Post-Test: ' . $postScore . ')';

        $attActor = $this->sanitizeUserId($actorId) ?: $this->sanitizeUserId($userId);

        $this->db->transStart();

        // Update or insert attendance record marked as present
        $existingAtt = $this->db->table('attendances')
            ->where('event_registration_id', $registrationId)
            ->get()->getRowArray();

        if ($existingAtt) {
            $this->db->table('attendances')->where('id', $existingAtt['id'])->update([
                'status'      => 'present',
                'recorded_by' => $attActor,
                'recorded_at' => $now,
                'notes'       => $noteText,
                'updated_at'  => $now,
            ]);
        } else {
            $this->db->table('attendances')->insert([
                'event_registration_id' => $registrationId,
                'status'                => 'present',
                'recorded_by'           => $attActor,
                'recorded_at'           => $now,
                'notes'                 => $noteText,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
        }

        // Generate certificate using official CertificateGenerator
        $generator = new \App\Services\CertificateGenerator();
        $adminUser = $this->db->table('users')->where('deleted_at IS NULL')->orderBy('id', 'ASC')->get()->getRowArray();
        $generatorActor = $attActor ?: ($adminUser ? (int) $adminUser['id'] : null);

        $certResult = $generator->generateDirect('event_registration', $registrationId, $generatorActor);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Gagal memproses kehadiran dan penerbitan sertifikat mandiri.');
        }

        return [
            'success'            => true,
            'message'            => 'E-Sertifikat Pembelajaran Mandiri berhasil diterbitkan.',
            'certificate_number' => $certResult['certificate_number'] ?? '',
            'certificate_id'     => $certResult['certificate_id'] ?? null,
        ];
    }

    /**
     * Helper to extract YouTube video embed URL.
     */
    public static function getYoutubeEmbedUrl(string $url): ?string
    {
        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }
        return null;
    }

    /**
     * Helper to format bytes to human readable format.
     */
    protected function formatBytes(int $bytes, int $precision = 1): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Verify that user exists in users table before setting uploaded_by foreign key.
     */
    protected function sanitizeUserId(?int $userId): ?int
    {
        if ($userId === null || $userId <= 0) {
            return null;
        }
        $exists = $this->db->table('users')->where('id', $userId)->countAllResults();
        return $exists > 0 ? $userId : null;
    }

    /**
     * Selesaikan metadata platform ruang meeting (Zoom / Google Meet / Microsoft Teams / YouTube / Lainnya)
     * tanpa mengubah skema database.
     *
     * @return array{key: string, label: string, button: string, noun: string, icon: string}
     */
    public static function resolveMeetingPlatformMeta(array $assessmentConfig, ?string $meetingUrl = null): array
    {
        $key         = strtolower(trim((string) ($assessmentConfig['meeting_platform'] ?? 'auto')));
        $customLabel = trim((string) ($assessmentConfig['meeting_platform_label'] ?? ''));

        if ($key === '' || $key === 'auto') {
            $url = strtolower(trim((string) $meetingUrl));
            if ($url !== '') {
                if (str_contains($url, 'meet.google.com')) {
                    $key = 'gmeet';
                } elseif (str_contains($url, 'teams.microsoft.com') || str_contains($url, 'teams.live.com')) {
                    $key = 'msteams';
                } elseif (str_contains($url, 'zoom.us') || str_contains($url, 'zoom.com')) {
                    $key = 'zoom';
                } elseif (str_contains($url, 'youtube.com') || str_contains($url, 'youtu.be')) {
                    $key = 'youtube';
                } else {
                    $key = 'other';
                }
            } else {
                $key = 'other';
            }
        }

        return match ($key) {
            'zoom' => [
                'key'    => 'zoom',
                'label'  => 'Zoom Meeting',
                'button' => 'Gabung Ruang Zoom',
                'noun'   => 'Daring via Zoom',
                'icon'   => 'fas fa-video',
            ],
            'gmeet' => [
                'key'    => 'gmeet',
                'label'  => 'Google Meet',
                'button' => 'Gabung Google Meet',
                'noun'   => 'Daring via Google Meet',
                'icon'   => 'fas fa-video',
            ],
            'msteams' => [
                'key'    => 'msteams',
                'label'  => 'Microsoft Teams',
                'button' => 'Gabung Microsoft Teams',
                'noun'   => 'Daring via Microsoft Teams',
                'icon'   => 'fas fa-users',
            ],
            'youtube' => [
                'key'    => 'youtube',
                'label'  => 'YouTube Live',
                'button' => 'Tonton Live Streaming',
                'noun'   => 'Siaran YouTube Live',
                'icon'   => 'fab fa-youtube',
            ],
            default => [
                'key'    => 'other',
                'label'  => $customLabel !== '' ? $customLabel : 'Ruang Pertemuan Daring',
                'button' => 'Gabung ' . ($customLabel !== '' ? $customLabel : 'Ruang Pertemuan Daring'),
                'noun'   => 'Daring via ' . ($customLabel !== '' ? $customLabel : 'Platform Online'),
                'icon'   => 'fas fa-video',
            ],
        };
    }

    /**
     * Ambil peta metadata platform meeting untuk sekumpulan event sekaligus (tanpa query N+1).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array{key: string, label: string, button: string, noun: string, icon: string}>
     */
    public function resolveMeetingPlatformMap(array $rows): array
    {
        $ids = array_values(array_filter(array_unique(array_map(
            static fn($r): int => (int) ($r['event_id'] ?? $r['id'] ?? 0),
            $rows
        ))));
        if ($ids === []) {
            return [];
        }

        $assetRows = $this->db->table('file_assets')
            ->select('resource_id, metadata')
            ->where('resource_type', 'event_assessment')
            ->whereIn('resource_id', $ids)
            ->where('deleted_at IS NULL')
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        $cfgByEvent = [];
        foreach ($assetRows as $ar) {
            $eid = (int) ($ar['resource_id'] ?? 0);
            if ($eid > 0 && ! isset($cfgByEvent[$eid])) {
                $parsed = is_string($ar['metadata']) ? json_decode($ar['metadata'], true) : $ar['metadata'];
                if (is_array($parsed)) {
                    $cfgByEvent[$eid] = $parsed;
                }
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $eid = (int) ($r['event_id'] ?? $r['id'] ?? 0);
            if ($eid > 0) {
                $out[$eid] = self::resolveMeetingPlatformMeta($cfgByEvent[$eid] ?? [], $r['meeting_url'] ?? null);
            }
        }

        return $out;
    }
}
