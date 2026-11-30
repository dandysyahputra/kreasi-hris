<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum DayCountMode: string implements HasLabel
{
    case WorkingDay = 'working_day';
    case CalendarDay = 'calendar_day';

    public function getLabel(): string
    {
        return match ($this) {
            self::WorkingDay => 'Hari Kerja',
            self::CalendarDay => 'Hari Kalender',
        };
    }
}
