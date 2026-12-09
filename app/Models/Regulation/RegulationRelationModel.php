<?php

namespace App\Models\Regulation;

use CodeIgniter\Model;

class RegulationRelationModel extends Model
{
    protected $table         = 'regulation_relations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'source_regulation_id', 'target_regulation_id',
        'relation_type', 'notes', 'created_by', 'created_at',
    ];

    public function listForAdmin(?int $regulationId = null): array
    {
        $builder = $this->select('regulation_relations.*,
                              r_src.title AS source_title, r_src.document_number AS source_number, r_src.slug AS source_slug,
                              r_tgt.title AS target_title, r_tgt.document_number AS target_number, r_tgt.slug AS target_slug,
                              u.username AS creator_username')
            ->join('regulations r_src', 'r_src.id = regulation_relations.source_regulation_id', 'inner')
            ->join('regulations r_tgt', 'r_tgt.id = regulation_relations.target_regulation_id', 'inner')
            ->join('users u', 'u.id = regulation_relations.created_by', 'left')
            ->where('r_src.deleted_at', null)
            ->where('r_tgt.deleted_at', null);

        if ($regulationId !== null && $regulationId > 0) {
            $builder->groupStart()
                ->where('regulation_relations.source_regulation_id', $regulationId)
                ->orWhere('regulation_relations.target_regulation_id', $regulationId)
                ->groupEnd();
        }

        return $builder->orderBy('regulation_relations.created_at', 'DESC')->findAll();
    }
}