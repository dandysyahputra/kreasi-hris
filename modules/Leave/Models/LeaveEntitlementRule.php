<?php

declare(strict_types=1);

namespace Modules\Leave\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Leave\Database\Factories\LeaveEntitlementRuleFactory;

class LeaveEntitlementRule extends Model
{
    /** @use HasFactory<LeaveEntitlementRuleFactory> */
    use HasFactory;

    protected $fillable = [
        'leave_type_id',
        'min_tenure_months',
        'max_tenure_months',
        'entitlement_days',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_tenure_months' => 'integer',
            'max_tenure_months' => 'integer',
            'entitlement_days' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    protected static function newFactory(): LeaveEntitlementRuleFactory
    {
        return LeaveEntitlementRuleFactory::new();
    }
}
