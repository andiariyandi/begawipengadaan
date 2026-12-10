<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menjamin keberadaan 5 peran Admin Partikel Workspace (admin_*) beserta
 * pemetaan izin domain default agar langsung siap ditugaskan pada Manajemen Akses.
 */
class EnsureModularAdminParticleRoles extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('roles') || ! $this->db->tableExists('permissions') || ! $this->db->tableExists('role_permissions')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $particleDefs = [
            'admin_regulasi' => [
                'name'        => 'Admin Regulasi',
                'description' => 'Mengelola Studio DIREL PBJ (Direktori Regulasi PBJ: dokumen, kategori & cover, silsilah hukum, tahapan siklus PBJ, pemantauan sumber resmi) di Workspace.',
                'permissions' => [
                    'regulation.view', 'regulation.manage', 'regulation.create', 'regulation.edit',
                    'regulation.delete', 'regulation.approve', 'regulation.category.manage', 'regulation.stage.manage',
                ],
            ],
            'admin_arenabelajar' => [
                'name'        => 'Admin Arena Belajar',
                'description' => 'Mengelola Studio Arena Belajar (program, course, kelas, kurikulum, peserta, penilaian) dan penugasan kelas penuh di Workspace.',
                'permissions' => [
                    'learning.view', 'lms.manage', 'learning.program.manage', 'learning.course.manage',
                    'learning.class.view', 'learning.class.create', 'learning.class.update', 'learning.class.delete',
                    'learning.curriculum.manage', 'learning.enrollment.view', 'learning.enrollment.verify',
                    'enrollment.verify', 'learning.assessment.view', 'learning.assessment.manage',
                    'assessment.evaluate', 'learning.grading.manage', 'learning.report.view', 'learning.certificate.manage',
                ],
            ],
            'admin_berita' => [
                'name'        => 'Admin Berita',
                'description' => 'Mengelola Studio Berita & Informasi PBJ (artikel berita, kategori, status terbit, headline) di Workspace.',
                'permissions' => [
                    'communication.view', 'communication.news.manage',
                ],
            ],
            'admin_event' => [
                'name'        => 'Admin Event',
                'description' => 'Mengelola Studio Event & Agenda PBJ (event, rundown, registrasi, presensi, materi, assessment) di Workspace.',
                'permissions' => [
                    'communication.view', 'communication.event.view', 'communication.event.manage', 'communication.attendance.manage',
                ],
            ],
            'admin_bungarampai' => [
                'name'        => 'Admin Bunga Rampai',
                'description' => 'Mengelola Studio Bunga Rampai (artikel, studi kasus, FAQ, template dokumen, media & galeri, kategori, tagar) di Workspace.',
                'permissions' => [
                    'bunga.view', 'kms.manage', 'bunga.article.manage', 'bunga.faq.manage',
                    'bunga.casestudy.manage', 'bunga.template.manage', 'bunga.media.manage', 'bunga.taxonomy.manage',
                ],
            ],
        ];

        $permRows = $this->db->table('permissions')->select('id, key')->get()->getResultArray();
        $permMap  = [];
        foreach ($permRows as $pr) {
            $permMap[(string) $pr['key']] = (int) $pr['id'];
        }

        foreach ($particleDefs as $roleKey => $meta) {
            $existing = $this->db->table('roles')->where('key', $roleKey)->get()->getRowArray();
            if ($existing) {
                $roleId = (int) $existing['id'];
                if (trim((string) ($existing['description'] ?? '')) === '') {
                    $this->db->table('roles')->where('id', $roleId)->update([
                        'description' => $meta['description'],
                        'updated_at'  => $now,
                    ]);
                }
            } else {
                $this->db->table('roles')->insert([
                    'key'         => $roleKey,
                    'name'        => $meta['name'],
                    'description' => $meta['description'],
                    'is_system'   => 0,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $roleId = (int) $this->db->insertID();
            }

            if ($roleId <= 0) {
                continue;
            }

            $existingPermIds = array_map(
                static fn ($r): int => (int) ($r['permission_id'] ?? 0),
                $this->db->table('role_permissions')->select('permission_id')->where('role_id', $roleId)->get()->getResultArray()
            );

            // Hanya isi default role_permissions jika role ini belum pernah dikonfigurasi sama sekali
            if ($existingPermIds === []) {
                $batch = [];
                foreach ($meta['permissions'] as $permKey) {
                    $pid = $permMap[$permKey] ?? 0;
                    if ($pid > 0) {
                        $batch[] = [
                            'role_id'       => $roleId,
                            'permission_id' => $pid,
                            'created_at'    => $now,
                        ];
                    }
                }
                if ($batch !== []) {
                    $this->db->table('role_permissions')->insertBatch($batch);
                }
            }
        }
    }

    public function down(): void
    {
        // Pertahankan peran produksi yang mungkin telah ditugaskan ke akun aktif.
    }
}
