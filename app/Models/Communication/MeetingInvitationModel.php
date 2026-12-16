<?php

namespace App\Models\Communication;

use CodeIgniter\Model;

class MeetingInvitationModel extends Model
{
    protected $table         = 'meeting_invitations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'event_id',
        'target_type',
        'user_id',
        'organization_unit_id',
        'manual_name',
        'manual_institution',
        'manual_contact',
        'role_label',
        'invited_quota',
        'notes',
        'invited_by',
    ];

    public function listByEvent(int $eventId): array
    {
        return $this->db->table('meeting_invitations mi')
            ->select(
                'mi.*, u.name AS user_name, u.username, u.email, u.phone, '
                . 'ap.employee_identifier AS user_nip, ap.position_name AS user_position, ap.institution_name AS user_institution, '
                . 'uopd.name AS user_opd_name, '
                . 'ou.code AS opd_code, ou.name AS opd_name, ou.type AS opd_type, '
                . '(SELECT COUNT(*) FROM asn_profiles apc JOIN users uc ON uc.id = apc.user_id '
                . ' WHERE apc.organization_unit_id = mi.organization_unit_id AND uc.deleted_at IS NULL AND uc.account_status = "active") AS opd_member_count'
            )
            ->join('users u', 'u.id = mi.user_id', 'left')
            ->join('asn_profiles ap', 'ap.user_id = u.id', 'left')
            ->join('organization_units uopd', 'uopd.id = ap.organization_unit_id', 'left')
            ->join('organization_units ou', 'ou.id = mi.organization_unit_id', 'left')
            ->where('mi.event_id', $eventId)
            ->orderBy('FIELD(mi.target_type, "opd", "user", "manual")', '', false)
            ->orderBy('COALESCE(ou.sort_order, 9999)', 'ASC', false)
            ->orderBy('COALESCE(u.name, ou.name, mi.manual_name)', 'ASC', false)
            ->get()->getResultArray();
    }
}
