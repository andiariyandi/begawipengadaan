<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambahkan kolom `aspect_ratio` pada `knowledge_media` untuk mendukung
 * format grafis galeri Bunga Rampai PBJ berukuran `3:4` dan `9:16`.
 */
class AddAspectRatioToKnowledgeMedia extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('knowledge_media')) {
            return;
        }

        if (! $this->db->fieldExists('aspect_ratio', 'knowledge_media')) {
            $this->forge->addColumn('knowledge_media', [
                'aspect_ratio' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'null'       => false,
                    'default'    => '3:4',
                    'after'      => 'type',
                ],
            ]);
        }

        // Pastikan baris eksisting dengan nilai kosong mendapat default kanonik '3:4'
        $this->db->table('knowledge_media')
            ->groupStart()
                ->where('aspect_ratio IS NULL', null, false)
                ->orWhere('aspect_ratio', '')
            ->groupEnd()
            ->update(['aspect_ratio' => '3:4']);
    }

    public function down(): void
    {
        if ($this->db->tableExists('knowledge_media') && $this->db->fieldExists('aspect_ratio', 'knowledge_media')) {
            $this->forge->dropColumn('knowledge_media', 'aspect_ratio');
        }
    }
}
