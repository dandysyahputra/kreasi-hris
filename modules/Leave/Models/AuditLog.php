<?php

declare(strict_types=1);

namespace Modules\Leave\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLog extends Model
{
    /** @use HasFactory<Factory<AuditLog>> */
    use HasFactory;

    protected function performUpdate(Builder $query): bool
    {
        throw new LogicException('Audit logs are append-only and cannot be updated.');
    }

    protected function performDeleteOnModel(): void
    {
        throw new LogicException('Audit logs are append-only and cannot be deleted.');
    }

    protected $fillable = [
        'action',
        'auditable_type',
        'auditable_id',
        'actor_user_id',
        'before',
        'after',
        'reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function beforeData(): array
    {
        $before = $this->getAttribute('before');

        return is_array($before) ? $before : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function afterData(): array
    {
        $after = $this->getAttribute('after');

        return is_array($after) ? $after : [];
    }
}
