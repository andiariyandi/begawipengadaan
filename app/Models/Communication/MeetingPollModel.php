<?php

namespace App\Models\Communication;

use CodeIgniter\Model;

class MeetingPollModel extends Model
{
    protected $table         = 'meeting_polls';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'event_id',
        'question',
        'description',
        'allow_multiple',
        'is_anonymous',
        'status',
        'created_by',
        'opened_at',
        'closed_at',
    ];
}
