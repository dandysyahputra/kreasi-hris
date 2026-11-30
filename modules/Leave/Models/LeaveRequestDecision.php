<?php

declare(strict_types=1);

namespace Modules\Leave\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Enums\DecisionAction;

class LeaveRequestDecision extends Model
{
    protected $fillable = [
        'leave_request_id',
        'decision',
        'actor_user_id',
        'actor_role',
        'on_behalf_of_employee_id',
        'confirmation_note',
        'reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => DecisionAction::class,
            'actor_role' => UserRole::class,
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Approval decisions are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Approval decisions are immutable.');
        });
    }
}
