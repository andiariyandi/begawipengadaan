<?php

namespace App\Commands;

use App\Services\Regulation\RegulationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Menyelaraskan taksonomi Regulasi PBJ dengan Rancangan Sistem Pengelolaan Regulasi PBJ Lampung:
 * - 9 Kategori Utama (01..09) berbasis sumber & fungsi dokumen
 * - 12 Klasifikasi Siklus PBJ (procurement_stages)
 * - Backfill metadata identitas & cover PNG otomatis untuk seluruh kategori
 */
class AlignRegulationTaxonomy extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'regulation:align-taxonomy';
    protected $description = 'Aligns regulation_categories (01..09), procurement_stages (12 cycles), and existing regulations metadata.';

    public function run(array $params)
    {
        CLI::write('=== MENYELARASKAN TAKSONOMI REGULASI PBJ LAMPUNG (9 KATEGORI + 12 SIKLUS) ===', 'cyan');

        $db         = db_connect();
        $adminUser  = $db->table('users')->orderBy('id', 'ASC')->get()->getRowArray();
        $verifierId = $adminUser ? (int) $adminUser['id'] : null;

        $summary = RegulationService::normalizeAndAlignTaxonomy($verifierId, true);

        CLI::write(' [OK] ' . $summary['categories_aligned'] . ' Kategori Utama (01..09) diselaraskan.', 'green');
        CLI::write(' [OK] ' . $summary['stages_aligned'] . ' Klasifikasi Siklus PBJ (procurement_stages) diselaraskan.', 'green');
        CLI::write(' [OK] ' . $summary['regulations_updated'] . ' regulasi eksisting dinormalisasi metadata-nya.', 'green');
        CLI::write(' [OK] ' . $summary['covers_generated'] . ' berkas cover PNG kategori dibuat/diperbarui.', 'green');

        return 0;
    }
}
