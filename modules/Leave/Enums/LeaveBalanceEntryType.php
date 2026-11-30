<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum LeaveBalanceEntryType: string implements HasLabel
{
    case Accrual = 'accrual';
    case Usage = 'usage';
    case Reversal = 'reversal';
    case Adjustment = 'adjustment';
    case Expiry = 'expiry';

    public function getLabel(): string
    {
        return match ($this) {
            self::Accrual => 'Pemberian',
            self::Usage => 'Pemakaian',
            self::Reversal => 'Pembalikan',
            self::Adjustment => 'Koreksi',
            self::Expiry => 'Kedaluwarsa',
        };
    }
}
