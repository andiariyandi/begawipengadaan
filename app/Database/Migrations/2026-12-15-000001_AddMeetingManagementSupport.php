<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Mengembangkan modul Event & Agenda agar mendukung Rapat Kedinasan Terintegrasi
 * (terbuka/tertutup, undangan User & OPD, pengurutan daftar hadir manual + otomatis,
 * polling keputusan rapat, notulen & berita acara, dokumentasi rapat, dan matriks RTL).
 */
class AddMeetingManagementSupport extends Migration
{
    public function up()
    {
        // 1. Perluasan tabel `events`
        if ($this->db->tableExists('events')) {
            $eventCols = [
                'event_category' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => false,
                    'default'    => 'event',
                    'after'      => 'type',
                ],
                'organizer_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'event_category',
                ],
                'meeting_purpose' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'summary',
                ],
                'meeting_access_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => false,
                    'default'    => 'open',
                    'after'      => 'organizer_name',
                ],
                'meeting_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => true,
                    'after'      => 'meeting_access_type',
                ],
                'meeting_code_hash' => [
                    'type'       => 'CHAR',
                    'constraint' => 64,
                    'null'       => true,
                    'after'      => 'meeting_code',
                ],
                'meeting_qr_token' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => true,
                    'after'      => 'meeting_code_hash',
                ],
                'meeting_leader_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'meeting_qr_token',
                ],
                'meeting_leader_title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'meeting_leader_name',
                ],
                'meeting_secretary_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'meeting_leader_title',
                ],
                'meeting_secretary_title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'meeting_secretary_name',
                ],
                'allow_uninvited_access' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 1,
                    'after'      => 'meeting_secretary_title',
                ],
            ];

            $toAdd = [];
            foreach ($eventCols as $col => $def) {
                if (! $this->db->fieldExists($col, 'events')) {
                    $toAdd[$col] = $def;
                }
            }
            if ($toAdd !== []) {
                $this->forge->addColumn('events', $toAdd);
            }

            $this->ensureIndex('events', 'events_category_access_idx', '`event_category`, `meeting_access_type`');
            $this->ensureIndex('events', 'events_meeting_qr_token_idx', '`meeting_qr_token`');
            $this->ensureIndex('events', 'events_meeting_code_idx', '`meeting_code`');
        }

        // 2. Perluasan tabel `event_registrations`
        if ($this->db->tableExists('event_registrations')) {
            $regCols = [
                'invitation_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => false,
                    'default'    => 'general',
                    'after'      => 'status',
                ],
                'manual_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'invitation_status',
                ],
                'representation_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => true,
                    'after'      => 'manual_order',
                ],
                'attendance_institution' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'representation_type',
                ],
                'attendance_position' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'attendance_institution',
                ],
                'participation_reason' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'attendance_position',
                ],
                'participant_note' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'participation_reason',
                ],
                'access_method' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => true,
                    'after'      => 'participant_note',
                ],
            ];

            $toAdd = [];
            foreach ($regCols as $col => $def) {
                if (! $this->db->fieldExists($col, 'event_registrations')) {
                    $toAdd[$col] = $def;
                }
            }
            if ($toAdd !== []) {
                $this->forge->addColumn('event_registrations', $toAdd);
            }

            $this->ensureIndex('event_registrations', 'er_event_manual_order_idx', '`event_id`, `manual_order`');
            $this->ensureIndex('event_registrations', 'er_event_inv_status_idx', '`event_id`, `invitation_status`');
        }

        // 3. Tabel Daftar Undangan Rapat (By User & By OPD)
        if (! $this->db->tableExists('meeting_invitations')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'event_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'target_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'null'       => false,
                    'default'    => 'user',
                ],
                'user_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'organization_unit_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'role_label' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 160,
                    'null'       => true,
                ],
                'invited_quota' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'notes' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'invited_by' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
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
            $this->forge->addKey(['event_id', 'target_type'], false, false, 'mi_event_target_idx');
            $this->forge->addUniqueKey(['event_id', 'user_id'], 'mi_event_user_uq');
            $this->forge->addUniqueKey(['event_id', 'organization_unit_id'], 'mi_event_opd_uq');
            $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE', 'mi_event_fk');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'mi_user_fk');
            $this->forge->addForeignKey('organization_unit_id', 'organization_units', 'id', 'CASCADE', 'CASCADE', 'mi_opd_fk');
            $this->forge->createTable('meeting_invitations', true);
        }

        // 4. Tabel Polling Rapat
        if (! $this->db->tableExists('meeting_polls')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'event_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'question' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => false,
                ],
                'description' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'allow_multiple' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 0,
                ],
                'is_anonymous' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 0,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => false,
                    'default'    => 'open',
                ],
                'created_by' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'opened_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'closed_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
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
            $this->forge->addKey(['event_id', 'status'], false, false, 'mp_event_status_idx');
            $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE', 'mp_event_fk');
            $this->forge->createTable('meeting_polls', true);
        }

        // 5. Tabel Opsi Polling
        if (! $this->db->tableExists('meeting_poll_options')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'poll_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'label' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => false,
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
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
            $this->forge->addKey(['poll_id', 'sort_order'], false, false, 'mpo_poll_sort_idx');
            $this->forge->addForeignKey('poll_id', 'meeting_polls', 'id', 'CASCADE', 'CASCADE', 'mpo_poll_fk');
            $this->forge->createTable('meeting_poll_options', true);
        }

        // 6. Tabel Suara Polling
        if (! $this->db->tableExists('meeting_poll_votes')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'poll_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'option_id' => [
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
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['poll_id', 'option_id', 'user_id'], 'mpv_poll_opt_user_uq');
            $this->forge->addKey(['poll_id', 'user_id'], false, false, 'mpv_poll_user_idx');
            $this->forge->addForeignKey('poll_id', 'meeting_polls', 'id', 'CASCADE', 'CASCADE', 'mpv_poll_fk');
            $this->forge->addForeignKey('option_id', 'meeting_poll_options', 'id', 'CASCADE', 'CASCADE', 'mpv_opt_fk');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'mpv_user_fk');
            $this->forge->createTable('meeting_poll_votes', true);
        }

        // 7. Tabel Notulen, Kesimpulan, Berita Acara & Arsip Rapat
        if (! $this->db->tableExists('meeting_minutes')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'event_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => false,
                    'default'    => 'draft',
                ],
                'leader_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'leader_title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'secretary_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'secretary_title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'opening_note' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'discussion_items' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'summary_conclusion' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'formal_decisions' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'ba_enabled' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 0,
                ],
                'ba_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 128,
                    'null'       => true,
                ],
                'ba_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'ba_notes' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'ba_signatories' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'report_enabled' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 0,
                ],
                'report_summary' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'recording_links' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'published_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_by' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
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
            $this->forge->addUniqueKey('event_id', 'mm_event_uq');
            $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE', 'mm_event_fk');
            $this->forge->createTable('meeting_minutes', true);
        }

        // 8. Tabel Matriks Tindak Lanjut (RTL) Rapat
        if (! $this->db->tableExists('meeting_action_items')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'event_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => false,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => false,
                ],
                'action_description' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'pic_user_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'pic_organization_unit_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'pic_custom_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'due_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'progress_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => false,
                    'default'    => 'pending',
                ],
                'progress_note' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 0,
                ],
                'created_by' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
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
            $this->forge->addKey(['event_id', 'sort_order'], false, false, 'mai_event_sort_idx');
            $this->forge->addKey(['pic_user_id', 'progress_status'], false, false, 'mai_pic_user_idx');
            $this->forge->addKey(['pic_organization_unit_id', 'progress_status'], false, false, 'mai_pic_opd_idx');
            $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE', 'mai_event_fk');
            $this->forge->addForeignKey('pic_user_id', 'users', 'id', 'SET NULL', 'CASCADE', 'mai_pic_user_fk');
            $this->forge->addForeignKey('pic_organization_unit_id', 'organization_units', 'id', 'SET NULL', 'CASCADE', 'mai_pic_opd_fk');
            $this->forge->createTable('meeting_action_items', true);
        }
    }

    public function down()
    {
        foreach ([
            'meeting_action_items',
            'meeting_minutes',
            'meeting_poll_votes',
            'meeting_poll_options',
            'meeting_polls',
            'meeting_invitations',
        ] as $tbl) {
            if ($this->db->tableExists($tbl)) {
                $this->forge->dropTable($tbl, true);
            }
        }

        if ($this->db->tableExists('event_registrations')) {
            foreach ([
                'access_method',
                'participant_note',
                'participation_reason',
                'attendance_position',
                'attendance_institution',
                'representation_type',
                'manual_order',
                'invitation_status',
            ] as $col) {
                if ($this->db->fieldExists($col, 'event_registrations')) {
                    $this->forge->dropColumn('event_registrations', $col);
                }
            }
        }

        if ($this->db->tableExists('events')) {
            foreach ([
                'allow_uninvited_access',
                'meeting_secretary_title',
                'meeting_secretary_name',
                'meeting_leader_title',
                'meeting_leader_name',
                'meeting_qr_token',
                'meeting_code_hash',
                'meeting_code',
                'meeting_access_type',
                'organizer_name',
                'meeting_purpose',
                'event_category',
            ] as $col) {
                if ($this->db->fieldExists($col, 'events')) {
                    $this->forge->dropColumn('events', $col);
                }
            }
        }
    }

    private function ensureIndex(string $table, string $indexName, string $columnsSql): void
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$table, $indexName]
        )->getRowArray();

        if ((int) ($row['cnt'] ?? 0) === 0) {
            $this->db->query("CREATE INDEX `{$indexName}` ON `{$table}` ({$columnsSql})");
        }
    }
}
