<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum DecisionAction: string implements HasLabel
{
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function targetStatus(): RequestStatus
    {
        return match ($this) {
            self::Approved => RequestStatus::Approved,
            self::Rejected => RequestStatus::Rejected,
            self::Cancelled => RequestStatus::Cancelled,
        };
    }
}
