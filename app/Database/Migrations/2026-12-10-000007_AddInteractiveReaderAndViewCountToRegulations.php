<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambahkan dukungan DIREL PBJ Interactive Book Reader (anotasi resmi publik/admin & privat user + progres baca)
 * serta kolom `view_count` pada tabel `regulations`.
 */
class AddInteractiveReaderAndViewCountToRegulations extends Migration
{
    public function up()
    {
        // 1. Kolom view_count pada `regulations`
        if ($this->db->tableExists('regulations') && ! $this->db->fieldExists('view_count', 'regulations')) {
            $this->forge->addColumn('regulations', [
                'view_count' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 0,
                    'after'      => 'consolidated_note',
                ],
            ]);
        }

        // 2. Tabel Anotasi & Penanda Halaman Interaktif (Bawaan Publik dari Admin/admin_regulasi + Privat User)
        if (! $this->db->tableExists('regulation_reader_annotations')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'regulation_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'user_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'scope' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => false,
                    'default'    => 'private',
                ],
                'item_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => false,
                    'default'    => 'note',
                ],
                'source_mode' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => false,
                    'default'    => 'main',
                ],
                'page_number' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 1,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => false,
                ],
                'note' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'link_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 1000,
                    'null'       => true,
                ],
                'link_label' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'color_tag' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => false,
                    'default'    => 'navy',
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 0,
                ],
                'is_locked' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 0,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['regulation_id', 'scope', 'page_number'], false, false, 'idx_reg_ann_scope_page');
            $this->forge->addKey(['regulation_id', 'user_id'], false, false, 'idx_reg_ann_user');
            $this->forge->createTable('regulation_reader_annotations', true);
        }

        // 3. Tabel Progres & Preferensi Baca per Pengguna per Regulasi
        if (! $this->db->tableExists('regulation_reader_progress')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'regulation_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'user_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'last_page' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 1,
                ],
                'total_pages' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 0,
                ],
                'last_source' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => false,
                    'default'    => 'main',
                ],
                'theme' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => false,
                    'default'    => 'paper',
                ],
                'view_mode' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => false,
                    'default'    => 'single',
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['regulation_id', 'user_id'], 'uk_reg_reader_prog');
            $this->forge->createTable('regulation_reader_progress', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('regulation_reader_progress', true);
        $this->forge->dropTable('regulation_reader_annotations', true);
        if ($this->db->tableExists('regulations') && $this->db->fieldExists('view_count', 'regulations')) {
            $this->forge->dropColumn('regulations', 'view_count');
        }
    }
}
