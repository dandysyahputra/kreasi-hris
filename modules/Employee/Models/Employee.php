<?php

declare(strict_types=1);

namespace Modules\Employee\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Employee\Database\Factories\EmployeeFactory;

class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'join_date',
        'approver_id',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'join_date' => 'immutable_date',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(self::class, 'approver_id');
    }

    public function hasCompletedTraining(CarbonImmutable $date): bool
    {
        $joinDate = $this->attributes['join_date'] ?? null;

        if ($joinDate === null) {
            return false;
        }

        return CarbonImmutable::parse($joinDate)->addMonthsNoOverflow(3)->lessThanOrEqualTo($date);
    }

    protected static function newFactory(): EmployeeFactory
    {
        return EmployeeFactory::new();
    }
}
