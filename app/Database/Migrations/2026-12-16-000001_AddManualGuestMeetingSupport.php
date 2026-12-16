<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddManualGuestMeetingSupport extends Migration
{
    public function up(): void
    {
        // 1. Izinkan peserta non-akun Begawi (guest) pada `event_registrations`
        if ($this->db->tableExists('event_registrations')) {
            $this->db->query('ALTER TABLE `event_registrations` MODIFY COLUMN `user_id` BIGINT UNSIGNED NULL');

            $guestCols = [
                'guest_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                    'after'      => 'user_id',
                ],
                'guest_identifier' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'guest_name',
                ],
                'guest_email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                    'after'      => 'guest_identifier',
                ],
                'guest_phone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => true,
                    'after'      => 'guest_email',
                ],
            ];

            $toAdd = [];
            foreach ($guestCols as $col => $def) {
                if (! $this->db->fieldExists($col, 'event_registrations')) {
                    $toAdd[$col] = $def;
                }
            }
            if ($toAdd !== []) {
                $this->forge->addColumn('event_registrations', $toAdd);
            }
        }

        // 2. Dukung target undangan manual (non-akun Begawi) pada `meeting_invitations`
        if ($this->db->tableExists('meeting_invitations')) {
            $invCols = [
                'manual_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                    'after'      => 'organization_unit_id',
                ],
                'manual_institution' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'manual_name',
                ],
                'manual_contact' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                    'after'      => 'manual_institution',
                ],
            ];

            $toAddInv = [];
            foreach ($invCols as $col => $def) {
                if (! $this->db->fieldExists($col, 'meeting_invitations')) {
                    $toAddInv[$col] = $def;
                }
            }
            if ($toAddInv !== []) {
                $this->forge->addColumn('meeting_invitations', $toAddInv);
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('meeting_invitations')) {
            foreach (['manual_contact', 'manual_institution', 'manual_name'] as $col) {
                if ($this->db->fieldExists($col, 'meeting_invitations')) {
                    $this->forge->dropColumn('meeting_invitations', $col);
                }
            }
        }

        if ($this->db->tableExists('event_registrations')) {
            foreach (['guest_phone', 'guest_email', 'guest_identifier', 'guest_name'] as $col) {
                if ($this->db->fieldExists($col, 'event_registrations')) {
                    $this->forge->dropColumn('event_registrations', $col);
                }
            }
        }
    }
}
