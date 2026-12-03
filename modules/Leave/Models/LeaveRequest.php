<?php

declare(strict_types=1);

namespace Modules\Leave\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Leave\Database\Factories\LeaveRequestFactory;
use Modules\Leave\Enums\RequestStatus;

class LeaveRequest extends Model
{
    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'arrival_time',
        'reason',
        'attachment_document_id',
        'days',
        'status',
        'submitted_at',
        'backup_employee_id',
        'backup_status',
        'backup_responded_at',
        'backup_is_approver',
        'handover_note',
        'backup_reminded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'days' => 'decimal:2',
            'status' => RequestStatus::class,
            'submitted_at' => 'immutable_datetime',
            'backup_responded_at' => 'immutable_datetime',
            'backup_reminded_at' => 'immutable_datetime',
            'backup_is_approver' => 'boolean',
        ];
    }

    protected static function newFactory(): LeaveRequestFactory
    {
        return LeaveRequestFactory::new();
    }
}
