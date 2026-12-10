<?php

namespace App\Database\Migrations;

use App\Services\Regulation\RegulationService;
use CodeIgniter\Database\Migration;

/**
 * Menyelaraskan penamaan fitur regulasi menjadi DIREL PBJ (Direktori Regulasi PBJ),
 * menegakkan penggunaan cover kategori tunggal (tanpa duplikasi gambar per regulasi),
 * dan meregenerasi cover kategori tematik Biro PBJ Setda Provinsi Lampung.
 */
class RebrandRegulationDirelPbj extends Migration
{
    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        if ($this->db->tableExists('page_banners')) {
            $this->db->table('page_banners')
                ->where('page_key', 'regulation')
                ->update([
                    'hero_badge'         => 'DIREL PBJ · Direktori Regulasi PBJ',
                    'hero_title'         => 'Direktori Regulasi PBJ <span>Biro PBJ Setda Provinsi Lampung</span>',
                    'search_placeholder' => 'Cari nomor peraturan, judul, atau kata kunci DIREL PBJ...',
                    'updated_at'         => $now,
                ]);
        }

        if ($this->db->tableExists('roles')) {
            $this->db->table('roles')
                ->where('key', 'admin_regulasi')
                ->update([
                    'description' => 'Mengelola Studio DIREL PBJ (Direktori Regulasi PBJ: dokumen, kategori & cover, silsilah hukum, tahapan siklus PBJ, pemantauan sumber resmi) di Workspace.',
                    'updated_at'  => $now,
                ]);
        }

        // Hapus referensi cover duplikat per-postingan regulasi sehingga seluruh regulasi hanya mewarisi cover kategori tunggal
        if ($this->db->tableExists('regulations') && $this->db->fieldExists('cover_file_id', 'regulations')) {
            $this->db->table('regulations')
                ->groupStart()
                    ->where('cover_file_id IS NOT NULL', null, false)
                    ->orWhere('cover_image_path IS NOT NULL', null, false)
                ->groupEnd()
                ->update([
                    'cover_file_id'    => null,
                    'cover_image_path' => null,
                    'updated_at'       => $now,
                ]);
        }

        // Regenerasi cover kategori tematik ringan (800x450 / 16:9) secara in-place
        if ($this->db->tableExists('regulation_categories') && $this->db->tableExists('file_assets')) {
            RegulationService::ensureCategoryCovers(null, true);

            // Bersihkan aset cover yatim (orphan) yang tidak lagi direferensikan oleh regulation_categories.icon_file_id
            $activeIconIds = array_values(array_filter(array_map(
                static fn ($r): int => (int) ($r['icon_file_id'] ?? 0),
                $this->db->table('regulation_categories')->select('icon_file_id')->get()->getResultArray()
            )));
            $orphanBuilder = $this->db->table('file_assets')
                ->where('resource_type', 'regulation_category_icon')
                ->where('deleted_at', null);
            if ($activeIconIds !== []) {
                $orphanBuilder->whereNotIn('id', $activeIconIds);
            }
            $orphanBuilder->update([
                'lifecycle_status' => 'deleted',
                'deleted_at'       => $now,
                'updated_at'       => $now,
            ]);

            // Hapus berkas PNG yatim pada direktori cover kategori agar penyimpanan bersih tanpa duplikat
            $activeFileNames = [];
            if ($activeIconIds !== []) {
                $activeRows = $this->db->table('file_assets')->select('stored_name')->whereIn('id', $activeIconIds)->get()->getResultArray();
                $activeFileNames = array_filter(array_column($activeRows, 'stored_name'));
            }
            $dir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'regulations' . DIRECTORY_SEPARATOR . 'categories';
            if (is_dir($dir)) {
                foreach ((array) @glob($dir . DIRECTORY_SEPARATOR . 'cat_cover_*.png') as $filePath) {
                    if ($filePath && ! in_array(basename($filePath), $activeFileNames, true)) {
                        @unlink($filePath);
                    }
                }
            }

            RegulationService::invalidatePublicCache();
        }
    }

    public function down(): void
    {
        // Idempotent metadata alignment; tidak perlu rollback destruktif.
    }
}
