<?php

declare(strict_types=1);

namespace Modules\Leave\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Leave\Database\Factories\LeaveTypeFactory;
use Modules\Leave\Enums\AttachmentRequirement;
use Modules\Leave\Enums\DayCountMode;
use Modules\Leave\Enums\LeaveUnit;
use Modules\Leave\Enums\QuotaPeriod;

class LeaveType extends Model
{
    /** @use HasFactory<LeaveTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'unit',
        'day_count_mode',
        'deducts_balance',
        'attachment_requirement',
        'min_notice_days',
        'min_tenure_months',
        'allows_backdating',
        'requires_arrival_time',
        'latest_arrival_time',
        'quota_limit',
        'quota_period',
        'is_active',
        'requires_backup',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => LeaveUnit::class,
            'day_count_mode' => DayCountMode::class,
            'attachment_requirement' => AttachmentRequirement::class,
            'quota_period' => QuotaPeriod::class,
            'deducts_balance' => 'boolean',
            'allows_backdating' => 'boolean',
            'is_active' => 'boolean',
            'min_notice_days' => 'integer',
            'min_tenure_months' => 'integer',
            'requires_arrival_time' => 'boolean',
            'quota_limit' => 'integer',
            'requires_backup' => 'boolean',
        ];
    }

    protected static function newFactory(): LeaveTypeFactory
    {
        return LeaveTypeFactory::new();
    }
}
