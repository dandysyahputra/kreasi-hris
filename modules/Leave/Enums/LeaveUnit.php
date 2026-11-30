<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum LeaveUnit: string implements HasLabel
{
    case Day = 'day';
    case Occurrence = 'occurrence';

    public function getLabel(): string
    {
        return match ($this) {
            self::Day => 'Hari',
            self::Occurrence => 'Kali',
        };
    }
}
