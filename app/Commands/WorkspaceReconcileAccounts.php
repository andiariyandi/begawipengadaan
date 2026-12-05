<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Audit & Reconcile Sinkronisasi Akun Pengguna, Role, dan Profil (Code-Level, Non-Migration).
 *
 * Penggunaan:
 *   php spark workspace:reconcile-accounts            # Mode audit (dry-run, aman dibaca saja)
 *   php spark workspace:reconcile-accounts --apply    # Terapkan sinkronisasi ke database aktif
 */
class WorkspaceReconcileAccounts extends BaseCommand
{
    protected $group       = 'Maintenance';
    protected $name        = 'workspace:reconcile-accounts';
    protected $description = 'Mengaudit dan menyinkronkan anomali user_roles, user_profiles, serta tabel profil spesifik tanpa migration.';
    protected $usage       = 'workspace:reconcile-accounts [--apply]';
    protected $options     = [
        '--apply' => 'Terapkan perubahan perbaikan sinkronisasi ke database aktif (default: dry-run).',
    ];

    public function run(array $params)
    {
        $apply = array_key_exists('apply', $params) || CLI::getOption('apply') !== null;
        $db    = \Config\Database::connect();
        $now   = date('Y-m-d H:i:s');

        CLI::write('============================================================', 'cyan');
        CLI::write(' AUDIT & RECONCILE SINKRONISASI AKUN WORKSPACE BEGAWI', 'cyan');
        CLI::write(' Mode: ' . ($apply ? 'APPLY (MENULIS KE DATABASE)' : 'DRY-RUN (AUDIT SAJA / READ-ONLY)'), $apply ? 'yellow' : 'green');
        CLI::write('============================================================', 'cyan');

        // 1. Resolve fallback role (peserta -> participant -> user -> public_user)
        $defaultRole = $db->table('roles')
            ->whereIn('key', ['peserta', 'participant', 'user', 'public_user'])
            ->orderBy("FIELD(`key`, 'peserta', 'participant', 'user', 'public_user')", '', false)
            ->get()
            ->getRowArray();

        if (! $defaultRole) {
            CLI::error('Role default (peserta/participant/user) tidak ditemukan pada tabel roles.');
            return EXIT_ERROR;
        }
        $defaultRoleId  = (int) $defaultRole['id'];
        $defaultRoleKey = (string) $defaultRole['key'];

        // 2. Resolve valid fallback wilayah codes (province, regency, district) from wilayah table
        $districtRow = $db->table('wilayah')
            ->where('CHAR_LENGTH(kode) =', 8)
            ->like('kode', '18.', 'after')
            ->orderBy('kode', 'ASC')
            ->get()
            ->getRowArray();

        if (! $districtRow) {
            $districtRow = $db->table('wilayah')
                ->where('CHAR_LENGTH(kode) =', 8)
                ->orderBy('kode', 'ASC')
                ->get()
                ->getRowArray();
        }

        $fallbackDistrict = $districtRow ? (string) $districtRow['kode'] : null;
        $fallbackRegency  = $fallbackDistrict ? substr($fallbackDistrict, 0, 5) : null;
        $fallbackProvince = $fallbackDistrict ? substr($fallbackDistrict, 0, 2) : null;

        // 3. Scan active/non-deleted users missing active role
        $usersMissingRole = $db->table('users u')
            ->select('u.id, u.name, u.username, u.email, u.profile_type, u.account_status')
            ->join('user_roles ur', "ur.user_id = u.id AND ur.status = 'active'", 'left')
            ->where('u.deleted_at IS NULL')
            ->where('ur.id IS NULL')
            ->orderBy('u.id', 'ASC')
            ->get()
            ->getResultArray();

        $activeMissingRole = array_values(array_filter(
            $usersMissingRole,
            static fn(array $u): bool => ($u['account_status'] ?? '') === 'active'
        ));

        // 4. Scan non-deleted users missing user_profiles
        $usersMissingProfile = $db->table('users u')
            ->select('u.id, u.name, u.profile_type, u.account_status')
            ->join('user_profiles up', 'up.user_id = u.id', 'left')
            ->where('u.deleted_at IS NULL')
            ->where('up.user_id IS NULL')
            ->orderBy('u.id', 'ASC')
            ->get()
            ->getResultArray();

        // 5. Scan non-deleted users missing type-specific profile table row
        $detailTables = [
            'asn'      => 'asn_profiles',
            'provider' => 'provider_profiles',
            'academic' => 'academic_profiles',
            'public'   => 'public_profiles',
        ];
        $missingDetailsByType = [];
        foreach ($detailTables as $type => $table) {
            if (! $db->tableExists($table)) {
                $missingDetailsByType[$type] = [];
                continue;
            }
            $rows = $db->table('users u')
                ->select('u.id, u.name, u.email, u.account_status')
                ->join("{$table} dp", 'dp.user_id = u.id', 'left')
                ->where('u.deleted_at IS NULL')
                ->where('u.profile_type', $type)
                ->where('dp.user_id IS NULL')
                ->orderBy('u.id', 'ASC')
                ->get()
                ->getResultArray();
            $missingDetailsByType[$type] = $rows;
        }

        // Report findings
        CLI::write(sprintf('1. Pengguna tanpa role aktif (Total non-deleted: %d | Status active: %d)', count($usersMissingRole), count($activeMissingRole)));
        CLI::write(sprintf('2. Pengguna tanpa baris user_profiles: %d (fallback wilayah: %s / %s / %s)', count($usersMissingProfile), $fallbackProvince ?? '-', $fallbackRegency ?? '-', $fallbackDistrict ?? '-'));
        foreach ($missingDetailsByType as $type => $rows) {
            CLI::write(sprintf('3. Pengguna tipe %-8s tanpa baris %-18s: %d', $type, $detailTables[$type], count($rows)));
        }

        if (! $apply) {
            CLI::newLine();
            CLI::write('Dry-run selesai. Jalankan dengan --apply untuk mengeksekusi rekonsiliasi.', 'green');
            return EXIT_SUCCESS;
        }

        // Apply fixes atomically inside transaction
        $db->transBegin();
        $fixedRoles    = 0;
        $fixedProfiles = 0;
        $fixedDetails  = 0;

        try {
            // A. Reconcile missing active roles for active users
            foreach ($activeMissingRole as $u) {
                $uid = (int) $u['id'];
                $existingRow = $db->table('user_roles')
                    ->where(['user_id' => $uid, 'role_id' => $defaultRoleId])
                    ->get()
                    ->getRowArray();

                if ($existingRow) {
                    $db->table('user_roles')->where('id', (int) $existingRow['id'])->update([
                        'status'     => 'active',
                        'granted_at' => $existingRow['granted_at'] ?: $now,
                        'revoked_at' => null,
                        'revoked_by' => null,
                        'reason'     => 'Auto-reconciled default workspace role via CLI',
                        'updated_at' => $now,
                    ]);
                } else {
                    $db->table('user_roles')->insert([
                        'user_id'    => $uid,
                        'role_id'    => $defaultRoleId,
                        'status'     => 'active',
                        'granted_at' => $now,
                        'reason'     => 'Auto-reconciled default workspace role via CLI',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                $fixedRoles++;
            }

            // B. Reconcile missing user_profiles rows
            if ($fallbackProvince && $fallbackRegency && $fallbackDistrict) {
                foreach ($usersMissingProfile as $u) {
                    $db->table('user_profiles')->insert([
                        'user_id'                   => (int) $u['id'],
                        'address_line'              => 'Alamat belum diatur',
                        'province_code'             => $fallbackProvince,
                        'regency_code'              => $fallbackRegency,
                        'district_code'             => $fallbackDistrict,
                        'village_code'              => null,
                        'profile_completion_status' => 'draft',
                        'created_at'                => $now,
                        'updated_at'                => $now,
                    ]);
                    $fixedProfiles++;
                }
            }

            // C. Reconcile missing type-specific detail skeleton rows
            foreach ($missingDetailsByType as $type => $rows) {
                $table = $detailTables[$type];
                foreach ($rows as $u) {
                    $uid = (int) $u['id'];
                    if ($type === 'asn') {
                        $db->table($table)->insert([
                            'user_id'          => $uid,
                            'origin_type'      => 'lainnya',
                            'institution_name' => 'Instansi belum dilengkapi',
                            'created_at'       => $now,
                            'updated_at'       => $now,
                        ]);
                    } elseif ($type === 'provider') {
                        $db->table($table)->insert([
                            'user_id'             => $uid,
                            'business_name'       => (string) ($u['name'] ?: 'Penyedia Barang/Jasa'),
                            'business_form'       => 'Lainnya',
                            'registrant_position' => 'Perwakilan',
                            'responsible_person'  => (string) ($u['name'] ?: '-'),
                            'created_at'          => $now,
                            'updated_at'          => $now,
                        ]);
                    } elseif ($type === 'academic') {
                        $db->table($table)->insert([
                            'user_id'          => $uid,
                            'institution_name' => 'Institusi belum dilengkapi',
                            'institution_type' => 'perguruan_tinggi',
                            'role_name'        => 'Akademisi / Praktisi',
                            'created_at'       => $now,
                            'updated_at'       => $now,
                        ]);
                    } else {
                        $db->table($table)->insert([
                            'user_id'           => $uid,
                            'occupation_status' => 'Umum',
                            'created_at'        => $now,
                            'updated_at'        => $now,
                        ]);
                    }
                    $fixedDetails++;
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                CLI::error('Gagal menyimpan rekonsiliasi: rollback dijalankan.');
                return EXIT_ERROR;
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            CLI::error('Exception saat rekonsiliasi: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        CLI::newLine();
        CLI::write("Selesai! Diperbaiki: role_aktif={$fixedRoles} (role '{$defaultRoleKey}'), user_profiles={$fixedProfiles}, detail_profiles={$fixedDetails}.", 'green');
        return EXIT_SUCCESS;
    }
}
