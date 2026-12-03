<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum BackupStatus: string implements HasLabel
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Accepted => 'Diterima',
            self::Declined => 'Ditolak',
        };
    }
}
