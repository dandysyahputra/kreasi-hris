<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveBalanceEntries\Pages;

use App\Filament\Resources\LeaveBalanceEntries\LeaveBalanceEntryResource;
use Filament\Resources\Pages\ListRecords;

class ListLeaveBalanceEntries extends ListRecords
{
    protected static string $resource = LeaveBalanceEntryResource::class;
}
