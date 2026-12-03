<?php

declare(strict_types=1);

namespace Modules\Leave\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Modules\Leave\Database\Factories\LeaveBalanceEntryFactory;
use Modules\Leave\Enums\LeaveBalanceEntryType;

class LeaveBalanceEntry extends Model
{
    /** @use HasFactory<LeaveBalanceEntryFactory> */
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'entry_type',
        'amount_days',
        'effective_date',
        'reference_type',
        'reference_id',
        'reason',
        'discussed_with',
        'actor_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_type' => LeaveBalanceEntryType::class,
            'amount_days' => 'decimal:2',
            'effective_date' => 'immutable_date',
        ];
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    protected static function newFactory(): LeaveBalanceEntryFactory
    {
        return LeaveBalanceEntryFactory::new();
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Leave balance entries are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Leave balance entries are immutable.');
        });
    }
}
