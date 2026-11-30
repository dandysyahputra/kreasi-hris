<?php

declare(strict_types=1);

namespace Modules\Leave\Enums;

use Filament\Support\Contracts\HasLabel;

enum AttachmentRequirement: string implements HasLabel
{
    case None = 'none';
    case Optional = 'optional';
    case Required = 'required';

    public function getLabel(): string
    {
        return match ($this) {
            self::None => 'Tidak',
            self::Optional => 'Opsional',
            self::Required => 'Wajib',
        };
    }
}
