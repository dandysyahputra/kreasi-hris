<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveEntitlementRules\Pages;

use App\Filament\Resources\LeaveEntitlementRules\LeaveEntitlementRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLeaveEntitlementRules extends ListRecords
{
    protected static string $resource = LeaveEntitlementRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
