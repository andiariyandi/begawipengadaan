<?php

namespace App\Models\Communication;

use CodeIgniter\Model;

class MeetingActionItemModel extends Model
{
    protected $table         = 'meeting_action_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'event_id',
        'title',
        'action_description',
        'pic_user_id',
        'pic_organization_unit_id',
        'pic_custom_name',
        'due_date',
        'progress_status',
        'progress_note',
        'sort_order',
        'created_by',
    ];

    public function listByEvent(int $eventId): array
    {
        return $this->db->table('meeting_action_items mai')
            ->select(
                'mai.*, u.name AS pic_user_name, u.email AS pic_user_email, '
                . 'ou.name AS pic_opd_name, ou.code AS pic_opd_code'
            )
            ->join('users u', 'u.id = mai.pic_user_id', 'left')
            ->join('organization_units ou', 'ou.id = mai.pic_organization_unit_id', 'left')
            ->where('mai.event_id', $eventId)
            ->orderBy('mai.sort_order', 'ASC')
            ->orderBy('mai.id', 'ASC')
            ->get()->getResultArray();
    }
}
