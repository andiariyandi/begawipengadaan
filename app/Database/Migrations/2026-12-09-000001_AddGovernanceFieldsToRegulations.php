<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGovernanceFieldsToRegulations extends Migration
{
    public function up()
    {
        // 1. Kategori Utama (01..09) & Urutan
        $catFields = [];
        if (! $this->db->fieldExists('code', 'regulation_categories')) {
            $catFields['code'] = [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => true,
                'default'    => null,
                'after'      => 'id',
            ];
        }
        if (! $this->db->fieldExists('sort_order', 'regulation_categories')) {
            $catFields['sort_order'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
                'default'    => 0,
                'after'      => 'icon_file_id',
            ];
        }
        if (! $this->db->fieldExists('is_archive_bucket', 'regulation_categories')) {
            $catFields['is_archive_bucket'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => false,
                'default'    => 0,
                'after'      => 'sort_order',
            ];
        }
        if (! empty($catFields)) {
            $this->forge->addColumn('regulation_categories', $catFields);
        }

        // 2. Metadata Identitas, Klasifikasi, Verifikasi JDIH & Konsolidasi pada `regulations`
        $regFields = [];
        $specs = [
            'document_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
                'default'    => null,
                'after'      => 'id',
            ],
            'document_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
                'default'    => 'peraturan',
                'after'      => 'category_id',
            ],
            'document_nature' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => false,
                'default'    => 'statutory',
                'after'      => 'document_type',
            ],
            'subcategory' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'document_nature',
            ],
            'promulgation_date' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
                'after'   => 'official_date',
            ],
            'expired_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
                'after'   => 'effective_date',
            ],
            'owner_unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'default'    => null,
                'after'      => 'issuer_name',
            ],
            'application_scope' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
                'default'    => 'pemprov_lampung',
                'after'      => 'owner_unit',
            ],
            'key_provisions' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
                'after'   => 'summary',
            ],
            'verification_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => false,
                'default'    => 'unverified',
                'after'      => 'legal_status',
            ],
            'verified_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
                'after'      => 'verification_status',
            ],
            'verified_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
                'after'   => 'verified_by',
            ],
            'verification_notes' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
                'after'   => 'verified_at',
            ],
            'source_checked_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
                'after'   => 'official_source_url',
            ],
            'source_http_status' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
                'after'      => 'source_checked_at',
            ],
            'consolidated_file_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
                'after'      => 'current_version_id',
            ],
            'consolidated_note' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
                'after'      => 'consolidated_file_id',
            ],
        ];

        foreach ($specs as $col => $def) {
            if (! $this->db->fieldExists($col, 'regulations')) {
                $regFields[$col] = $def;
            }
        }
        if (! empty($regFields)) {
            $this->forge->addColumn('regulations', $regFields);
        }
    }

    public function down()
    {
        $dropCat = [];
        foreach (['is_archive_bucket', 'sort_order', 'code'] as $col) {
            if ($this->db->fieldExists($col, 'regulation_categories')) {
                $dropCat[] = $col;
            }
        }
        if (! empty($dropCat)) {
            $this->forge->dropColumn('regulation_categories', $dropCat);
        }

        $dropReg = [];
        foreach ([
            'consolidated_note', 'consolidated_file_id', 'source_http_status', 'source_checked_at',
            'verification_notes', 'verified_at', 'verified_by', 'verification_status',
            'key_provisions', 'application_scope', 'owner_unit', 'expired_at',
            'promulgation_date', 'subcategory', 'document_nature', 'document_type', 'document_code',
        ] as $col) {
            if ($this->db->fieldExists($col, 'regulations')) {
                $dropReg[] = $col;
            }
        }
        if (! empty($dropReg)) {
            $this->forge->dropColumn('regulations', $dropReg);
        }
    }
}
