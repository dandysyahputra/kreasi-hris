<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum RequestStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function blocksOverlap(): bool
    {
        return in_array($this, [self::Draft, self::Submitted, self::Approved], true);
    }
}
