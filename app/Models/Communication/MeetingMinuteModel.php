<?php

namespace App\Models\Communication;

use CodeIgniter\Model;

class MeetingMinuteModel extends Model
{
    protected $table         = 'meeting_minutes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'event_id',
        'status',
        'leader_name',
        'leader_title',
        'secretary_name',
        'secretary_title',
        'opening_note',
        'discussion_items',
        'summary_conclusion',
        'formal_decisions',
        'ba_enabled',
        'ba_number',
        'ba_date',
        'ba_notes',
        'ba_signatories',
        'report_enabled',
        'report_summary',
        'recording_links',
        'published_at',
        'updated_by',
    ];
}
