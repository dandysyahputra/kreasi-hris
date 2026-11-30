<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum QuotaPeriod: string implements HasLabel
{
    case Year = 'year';
    case Month = 'month';
    case Occurrence = 'occurrence';

    public function getLabel(): string
    {
        return match ($this) {
            self::Year => 'Per Tahun',
            self::Month => 'Per Bulan',
            self::Occurrence => 'Per Kejadian',
        };
    }
}
