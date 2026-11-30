<?php

declare(strict_types=1);

namespace Modules\Leave\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Leave\Database\Factories\HolidayFactory;
use Modules\Leave\Enums\HolidaySource;
use Modules\Leave\Enums\HolidayType;

#[Table(dateFormat: 'Y-m-d')]
class Holiday extends Model
{
    /** @use HasFactory<HolidayFactory> */
    use HasFactory;

    protected $fillable = [
        'external_id',
        'date',
        'name',
        'type',
        'description',
        'source',
        'year',
        'is_joint_leave',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'type' => HolidayType::class,
            'source' => HolidaySource::class,
            'year' => 'integer',
            'is_joint_leave' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): HolidayFactory
    {
        return HolidayFactory::new();
    }
}
