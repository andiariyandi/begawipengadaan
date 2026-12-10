<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menghapus peran duplikat legacy `admin_pembelajaran` beserta relasi
 * role_permissions, role_requests, dan user_roles terkait (peran kanonik
 * untuk Studio Arena Belajar adalah `admin_arenabelajar`).
 */
class RemoveAdminPembelajaranRole extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('roles')) {
            return;
        }

        $legacyRole = $this->db->table('roles')->where('key', 'admin_pembelajaran')->get()->getRowArray();
        if (! $legacyRole) {
            return;
        }

        $legacyId = (int) $legacyRole['id'];
        $now      = date('Y-m-d H:i:s');

        // Pindahkan pemegang aktif ke peran kanonik `admin_arenabelajar` bila belum memilikinya
        $canonicalRole = $this->db->table('roles')->where('key', 'admin_arenabelajar')->get()->getRowArray();
        if ($canonicalRole && $this->db->tableExists('user_roles')) {
            $canonicalId = (int) $canonicalRole['id'];
            $holders     = $this->db->table('user_roles')
                ->where('role_id', $legacyId)
                ->where('status', 'active')
                ->get()
                ->getResultArray();

            foreach ($holders as $row) {
                $uid = (int) ($row['user_id'] ?? 0);
                if ($uid < 1) {
                    continue;
                }
                $hasCanonical = $this->db->table('user_roles')
                    ->where(['user_id' => $uid, 'role_id' => $canonicalId])
                    ->countAllResults();
                if ($hasCanonical === 0) {
                    $this->db->table('user_roles')->insert([
                        'user_id'    => $uid,
                        'role_id'    => $canonicalId,
                        'status'     => 'active',
                        'granted_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $this->db->table('user_roles')
                        ->where(['user_id' => $uid, 'role_id' => $canonicalId])
                        ->update(['status' => 'active', 'updated_at' => $now]);
                }
            }
        }

        if ($this->db->tableExists('role_permissions')) {
            $this->db->table('role_permissions')->where('role_id', $legacyId)->delete();
        }
        if ($this->db->tableExists('role_requests')) {
            $this->db->table('role_requests')->where('requested_role_id', $legacyId)->delete();
        }
        if ($this->db->tableExists('user_roles')) {
            $this->db->table('user_roles')->where('role_id', $legacyId)->delete();
        }

        $this->db->table('roles')->where('id', $legacyId)->delete();
    }

    public function down(): void
    {
        if (! $this->db->tableExists('roles')) {
            return;
        }
        $exists = $this->db->table('roles')->where('key', 'admin_pembelajaran')->countAllResults();
        if ($exists === 0) {
            $this->db->table('roles')->insert([
                'key'         => 'admin_pembelajaran',
                'name'        => 'Admin Pembelajaran',
                'description' => 'Peran legacy sebelum konsolidasi ke admin_arenabelajar.',
                'is_system'   => 0,
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
