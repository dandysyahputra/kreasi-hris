<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum HolidayType: string implements HasLabel
{
    case National = 'nasional';
    case JointLeave = 'cuti_bersama';
    case Company = 'company';

    public function getLabel(): string
    {
        return match ($this) {
            self::National => 'Libur Nasional',
            self::JointLeave => 'Cuti Bersama / Kolektif',
            self::Company => 'Libur Perusahaan',
        };
    }
}
