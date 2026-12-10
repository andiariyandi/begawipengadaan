<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menghapus peran legacy `operator` beserta relasi role_permissions,
 * role_requests, dan user_roles terkait (peran operasional digantikan
 * oleh modul Admin Partikel admin_* dan Full Admin).
 */
class RemoveOperatorRole extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('roles')) {
            return;
        }

        $opRole = $this->db->table('roles')->where('key', 'operator')->get()->getRowArray();
        if (! $opRole) {
            return;
        }

        $opId = (int) $opRole['id'];
        $now  = date('Y-m-d H:i:s');

        // Jamin fallback peran 'peserta' bagi pengguna yang sebelumnya hanya memegang 'operator'
        $pesertaRole = $this->db->table('roles')->where('key', 'peserta')->get()->getRowArray();
        if ($pesertaRole && $this->db->tableExists('user_roles')) {
            $pesertaId = (int) $pesertaRole['id'];
            $opUsers   = $this->db->table('user_roles')->where('role_id', $opId)->get()->getResultArray();
            foreach ($opUsers as $row) {
                $uid = (int) ($row['user_id'] ?? 0);
                if ($uid < 1) {
                    continue;
                }
                $otherActive = $this->db->table('user_roles')
                    ->where('user_id', $uid)
                    ->where('role_id !=', $opId)
                    ->where('status', 'active')
                    ->countAllResults();
                $hasPeserta = $this->db->table('user_roles')
                    ->where(['user_id' => $uid, 'role_id' => $pesertaId])
                    ->countAllResults();
                if ($otherActive === 0 && $hasPeserta === 0) {
                    $this->db->table('user_roles')->insert([
                        'user_id'    => $uid,
                        'role_id'    => $pesertaId,
                        'status'     => 'active',
                        'granted_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        if ($this->db->tableExists('role_permissions')) {
            $this->db->table('role_permissions')->where('role_id', $opId)->delete();
        }
        if ($this->db->tableExists('role_requests')) {
            $this->db->table('role_requests')->where('requested_role_id', $opId)->delete();
        }
        if ($this->db->tableExists('user_roles')) {
            $this->db->table('user_roles')->where('role_id', $opId)->delete();
        }

        $this->db->table('roles')->where('id', $opId)->delete();
    }

    public function down(): void
    {
        if (! $this->db->tableExists('roles')) {
            return;
        }
        $exists = $this->db->table('roles')->where('key', 'operator')->countAllResults();
        if ($exists === 0) {
            $this->db->table('roles')->insert([
                'key'         => 'operator',
                'name'        => 'Operator',
                'description' => 'Operator operasional legacy.',
                'is_system'   => 1,
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
