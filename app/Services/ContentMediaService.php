<?php

namespace App\Services;

class ContentMediaService
{
    /**
     * Memproses HTML konten untuk mengekstrak seluruh inline Base64 images
     * dan menyimpannya sebagai file gambar fisik di folder public/uploads/content/{subfolder}/.
     * Mengganti atribut src="data:image/...;base64,..." dengan URL fisik bersih.
     *
     * Hal ini mencegah error MySQL "Got a packet bigger than 'max_allowed_packet' bytes"
     * ketika pengguna menempelkan (paste) gambar/screenshot berukuran megabytes ke textarea.
     *
     * @param string $html Konten HTML yang akan diproses
     * @param string $subfolder Subdirektori penyimpanan (mis. 'articles', 'news', 'lessons')
     * @return string Konten HTML bersih dengan tautan gambar fisik
     */
    public static function processInlineImages(string $html, string $subfolder = 'general'): string
    {
        if (! str_contains($html, 'data:image/')) {
            return $html;
        }

        $subfolder = preg_replace('/[^a-zA-Z0-9_-]/', '', $subfolder) ?: 'general';
        $targetDir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'content' . DIRECTORY_SEPARATOR . $subfolder;

        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        // Pattern untuk mendeteksi data URI gambar base64 di tag <img>
        $pattern = '/<img([^>]*?)src=["\'](data:image\/(png|jpeg|jpg|webp|gif|svg\+xml);base64,([A-Za-z0-9+\/=\s]+))["\']([^>]*?)>/i';

        return preg_replace_callback($pattern, static function ($matches) use ($targetDir, $subfolder) {
            $prefixAttr = $matches[1];
            $rawMime    = strtolower($matches[3]);
            $base64Data = preg_replace('/\s+/', '', $matches[4]);
            $suffixAttr = $matches[5];

            // Tentukan ekstensi file yang valid
            $ext = match ($rawMime) {
                'png'                  => 'png',
                'jpeg', 'jpg'          => 'jpg',
                'webp'                 => 'webp',
                'gif'                  => 'gif',
                'svg+xml'              => 'svg',
                default                => 'png',
            };

            $binaryData = base64_decode($base64Data, true);
            if ($binaryData === false || strlen($binaryData) < 10) {
                // Jika corrupt atau bukan gambar valid, kembalikan tag asli
                return $matches[0];
            }

            // Nama file unik
            $filename = 'inline_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $filePath = $targetDir . DIRECTORY_SEPARATOR . $filename;

            // Simpan binary gambar ke disk
            if (@file_put_contents($filePath, $binaryData) === false) {
                log_message('error', "[ContentMediaService] Gagal menyimpan inline image ke: {$filePath}");
                return $matches[0];
            }

            @chmod($filePath, 0664);

            $publicUrl = function_exists('base_url')
                ? base_url('uploads/content/' . $subfolder . '/' . $filename)
                : ('/uploads/content/' . $subfolder . '/' . $filename);

            // Daftarkan ke tabel file_assets jika ada
            try {
                if (function_exists('db_connect')) {
                    $db = db_connect();
                    if ($db->tableExists('file_assets')) {
                        $userId = function_exists('session') ? session()->get('user_id') : null;
                        $now    = date('Y-m-d H:i:s');
                        $db->table('file_assets')->insert([
                            'disk'             => 'local',
                            'path'             => 'uploads/content/' . $subfolder . '/' . $filename,
                            'original_name'    => $filename,
                            'stored_name'      => $filename,
                            'extension'        => $ext,
                            'mime_type'        => 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext),
                            'size_bytes'       => strlen($binaryData),
                            'visibility'       => 'public',
                            'lifecycle_status' => 'available',
                            'resource_type'    => 'content_inline_image',
                            'resource_id'      => null,
                            'uploaded_by'      => $userId ? (int) $userId : null,
                            'available_at'     => $now,
                            'created_at'       => $now,
                            'updated_at'       => $now,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', '[ContentMediaService] file_assets registration warning: ' . $e->getMessage());
            }

            return "<img{$prefixAttr}src=\"{$publicUrl}\"{$suffixAttr}>";
        }, $html);
    }

    /**
     * Format rasio grafis resmi Multimedia & Galeri Bunga Rampai PBJ.
     *
     * @var array<string, string>
     */
    public const KNOWLEDGE_MEDIA_RATIOS = [
        '3:4'  => '3:4 (Poster / Feed Potret)',
        '9:16' => '9:16 (Story / Infografik Vertikal)',
    ];

    public static function normalizeKnowledgeMediaRatio(?string $ratio): string
    {
        $clean = trim((string) $ratio);
        return array_key_exists($clean, self::KNOWLEDGE_MEDIA_RATIOS) ? $clean : '3:4';
    }

    /**
     * Lengkapi daftar item `knowledge_media` dengan rasio tervalidasi, preview URL,
     * embed YouTube/MP4, array multi-slide terstruktur, metrik, dan tagar secara seragam.
     *
     * @param array<int, array<string, mixed>> $items
     */
    public static function enrichKnowledgeMediaItems(array &$items): void
    {
        foreach ($items as &$item) {
            $id    = (int) ($item['id'] ?? 0);
            $type  = (string) ($item['type'] ?? 'image');
            $url   = (string) ($item['external_url'] ?? '');
            $ratio = self::normalizeKnowledgeMediaRatio($item['aspect_ratio'] ?? null);

            $item['aspect_ratio'] = $ratio;
            $item['aspect_class'] = $ratio === '9:16' ? 'is-ratio-9x16' : 'is-ratio-3x4';

            $youtubeId = null;
            if ($url !== '' && preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts|live)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $m)) {
                $youtubeId = $m[1];
            }

            $item['youtube_id']     = $youtubeId;
            $item['is_video']       = in_array($type, ['youtube', 'video_file'], true) || $youtubeId !== null;
            $item['video_file_url'] = ($type === 'video_file' && ! empty($item['file_id'])) ? site_url('file/' . (int) $item['file_id']) : null;

            if ($youtubeId !== null) {
                $item['preview_url'] = "https://img.youtube.com/vi/{$youtubeId}/hqdefault.jpg";
                $item['embed_url']   = "https://www.youtube.com/embed/{$youtubeId}?autoplay=1";
            } elseif (! empty($item['thumbnail_file_id'])) {
                $item['preview_url'] = site_url('file/' . (int) $item['thumbnail_file_id']);
                $item['embed_url']   = null;
            } elseif (! empty($item['file_id']) && $type !== 'video_file') {
                $item['preview_url'] = site_url('file/' . (int) $item['file_id']);
                $item['embed_url']   = null;
            } elseif (! empty($item['cover_url'])) {
                $item['preview_url'] = (string) $item['cover_url'];
                $item['embed_url']   = null;
            } elseif ($type === 'gallery') {
                $num = (($id % 9) + 1);
                $item['preview_url'] = base_url("assets/main/images/gallery/gallery-page-1-{$num}.jpg");
                $item['embed_url']   = null;
            } else {
                $num = (($id % 6) + 1);
                $item['preview_url'] = base_url("assets/main/images/event/event-1-{$num}.jpg");
                $item['embed_url']   = null;
            }

            $slides = [];
            if (! empty($item['slides_data'])) {
                $parsedSlides = is_string($item['slides_data']) ? json_decode($item['slides_data'], true) : $item['slides_data'];
                if (is_array($parsedSlides) && ! empty($parsedSlides)) {
                    foreach ($parsedSlides as $sIdx => $pSlide) {
                        $sUrl = ! empty($pSlide['file_id'])
                            ? site_url('file/' . (int) $pSlide['file_id'])
                            : ($pSlide['url'] ?? '');
                        if (! empty($sUrl)) {
                            $slides[] = [
                                'url'       => $sUrl,
                                'is_video'  => ! empty($pSlide['is_video']),
                                'embed_url' => $pSlide['embed_url'] ?? '',
                                'video_url' => $pSlide['video_url'] ?? '',
                                'title'     => $pSlide['title'] ?? (($item['title'] ?? '') . ' - Slide ' . ($sIdx + 1)),
                            ];
                        }
                    }
                }
            }

            if (empty($slides)) {
                $slides[] = [
                    'url'       => $item['preview_url'],
                    'is_video'  => $item['is_video'],
                    'embed_url' => $item['embed_url'] ?? '',
                    'video_url' => $item['video_file_url'] ?? '',
                    'title'     => $item['title'] ?? '',
                ];

                // Fallback multi-slide stok hanya bila media seed belum memiliki unggahan file fisik
                if (empty($item['file_id'])) {
                    if ($type === 'gallery') {
                        $extraPhotos = array_values(array_unique([
                            (($id % 9) + 1),
                            ((($id + 2) % 9) + 1),
                            ((($id + 5) % 9) + 1),
                            ((($id + 7) % 9) + 1),
                        ]));
                        for ($s = 1, $cnt = count($extraPhotos); $s < $cnt; $s++) {
                            $slides[] = [
                                'url'       => base_url("assets/main/images/gallery/gallery-page-1-{$extraPhotos[$s]}.jpg"),
                                'is_video'  => false,
                                'embed_url' => '',
                                'video_url' => '',
                                'title'     => ($item['title'] ?? '') . ' - Dokumentasi ' . ($s + 1),
                            ];
                        }
                    } elseif ($type === 'image') {
                        $extraSlides = array_values(array_unique([
                            (($id % 6) + 1),
                            ((($id + 2) % 6) + 1),
                            ((($id + 4) % 6) + 1),
                        ]));
                        for ($s = 1, $cnt = count($extraSlides); $s < $cnt; $s++) {
                            $slides[] = [
                                'url'       => base_url("assets/main/images/event/event-1-{$extraSlides[$s]}.jpg"),
                                'is_video'  => false,
                                'embed_url' => '',
                                'video_url' => '',
                                'title'     => ($item['title'] ?? '') . ' - Bagian ' . ($s + 1),
                            ];
                        }
                    } elseif ($item['is_video']) {
                        $slides[] = [
                            'url'       => base_url('assets/main/images/event/event-1-' . ((($id + 1) % 6) + 1) . '.jpg'),
                            'is_video'  => false,
                            'embed_url' => '',
                            'video_url' => '',
                            'title'     => ($item['title'] ?? '') . ' - Ringkasan Materi',
                        ];
                    }
                }
            }

            // Sinkronkan preview kartu ke slide 1 bila item non-video tidak memakai thumbnail terpisah
            if (! $item['is_video'] && empty($item['thumbnail_file_id']) && ! empty($slides[0]['url'])) {
                $item['preview_url'] = $slides[0]['url'];
            }

            $item['slides']       = $slides;
            $item['slides_count'] = count($slides);

            if (empty($item['likes_count']) || (int) $item['likes_count'] <= 0) {
                $item['likes_count'] = 24 + (($id * 17) % 85);
            }
            if (empty($item['views_count']) || (int) $item['views_count'] <= 0) {
                $item['views_count'] = 160 + (($id * 53) % 720);
            }
            if (empty($item['shares_count']) || (int) $item['shares_count'] <= 0) {
                $item['shares_count'] = 4 + (($id * 7) % 36);
            }

            if (! empty($item['hashtags']) && is_string($item['hashtags'])) {
                $parsedTags = [];
                foreach (preg_split('/[\s,]+/', trim($item['hashtags'])) as $t) {
                    $t = trim((string) $t);
                    if ($t !== '') {
                        $parsedTags[] = str_starts_with($t, '#') ? $t : '#' . $t;
                    }
                }
                $item['hashtags'] = ! empty($parsedTags) ? $parsedTags : ['#PBJLampung'];
            } elseif (empty($item['hashtags']) || ! is_array($item['hashtags'])) {
                if ($item['is_video']) {
                    $item['hashtags'] = ['#PBJLampung', '#TutorialSPSE', '#WebinarPBJ'];
                } elseif ($type === 'gallery') {
                    $item['hashtags'] = ['#PBJLampung', '#DokumentasiKegiatan', '#BiroPBJ'];
                } else {
                    $item['hashtags'] = ['#InfografikPBJ', '#PBJLampung', '#ArtikelGrafis'];
                }
            }
        }
        unset($item);
    }
}
