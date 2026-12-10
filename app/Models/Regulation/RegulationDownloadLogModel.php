<?php

namespace App\Models\Regulation;

use CodeIgniter\Model;

class RegulationDownloadLogModel extends Model
{
    protected $table         = 'regulation_downloads';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'regulation_id', 'version_id', 'file_id', 'user_id',
        'access_type', 'created_at',
    ];

    public function browse(array $filters = []): array
    {
        $builder = $this->select('regulation_downloads.*, users.username, users.name AS user_name,
                                  r.title AS regulation_title, r.document_number, r.deleted_at AS regulation_deleted_at,
                                  v.version_number')
            ->join('users', 'users.id = regulation_downloads.user_id', 'left')
            ->join('regulations r', 'r.id = regulation_downloads.regulation_id', 'left')
            ->join('regulation_versions v', 'v.id = regulation_downloads.version_id', 'left')
            ->orderBy('regulation_downloads.created_at', 'DESC');

        $this->applyBrowseFilters($builder, $filters);
        if (! empty($filters['limit'])) {
            $builder->limit((int) $filters['limit']);
        }

        return $builder->findAll();
    }

    public function countFiltered(array $filters = []): int
    {
        $builder = $this->join('users', 'users.id = regulation_downloads.user_id', 'left')
            ->join('regulations r', 'r.id = regulation_downloads.regulation_id', 'left');
        $this->applyBrowseFilters($builder, $filters);
        return (int) $builder->countAllResults();
    }

    private function applyBrowseFilters($builder, array $filters): void
    {
        if (! empty($filters['user_id'])) {
            $builder->where('regulation_downloads.user_id', (int) $filters['user_id']);
        }
        if (! empty($filters['regulation_id'])) {
            $builder->where('regulation_downloads.regulation_id', (int) $filters['regulation_id']);
        }
        if (! empty($filters['access_type'])) {
            $builder->where('regulation_downloads.access_type', (string) $filters['access_type']);
        }
        if (! empty($filters['keyword'])) {
            $kw = (string) $filters['keyword'];
            $builder->groupStart()
                ->like('users.name', $kw)
                ->orLike('users.username', $kw)
                ->orLike('r.document_number', $kw)
                ->orLike('r.title', $kw)
                ->groupEnd();
        }
        if (! empty($filters['from'])) {
            $builder->where('regulation_downloads.created_at >=', $filters['from'] . ' 00:00:00');
        }
        if (! empty($filters['to'])) {
            $builder->where('regulation_downloads.created_at <=', $filters['to'] . ' 23:59:59');
        }
    }
}