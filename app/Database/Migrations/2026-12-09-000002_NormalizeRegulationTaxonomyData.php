<?php

namespace App\Database\Migrations;

use App\Services\Regulation\RegulationService;
use CodeIgniter\Database\Migration;

/**
 * Data migration idempoten untuk menyelaraskan taksonomi Regulasi PBJ Lampung (01..09),
 * 12 tahapan siklus PBJ, kode unik dokumen (REG-PBJ-...), serta cover default kategori
 * secara otomatis ketika server menjalankan `php spark migrate`.
 */
class NormalizeRegulationTaxonomyData extends Migration
{
    public function up()
    {
        RegulationService::normalizeAndAlignTaxonomy(null, false);
    }

    public function down()
    {
        // Penyelarasan taksonomi bersifat aditif/idempoten; tidak dilakukan rollback destruktif.
    }
}
