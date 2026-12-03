<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class AdminDashboard extends Dashboard
{
    protected static ?string $title = 'Ringkasan';

    protected static ?string $navigationLabel = 'Dasbor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.admin-dashboard';

    public function getHeading(): string | Htmlable | null
    {
        return null;
    }
}
