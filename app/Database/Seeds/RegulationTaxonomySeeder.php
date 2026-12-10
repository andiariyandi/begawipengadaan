<?php

namespace App\Database\Seeds;

use App\Services\Regulation\RegulationService;
use CodeIgniter\Database\Seeder;

/**
 * Seeder idempoten untuk menyelaraskan taksonomi Regulasi PBJ Lampung (01..09, 12 Siklus PBJ, metadata, & cover).
 * Dapat dijalankan via `php spark db:seed RegulationTaxonomySeeder` maupun otomatis via tombol Normalisasi di Workspace Admin.
 */
class RegulationTaxonomySeeder extends Seeder
{
    public function run()
    {
        RegulationService::normalizeAndAlignTaxonomy(null, false);
    }
}
