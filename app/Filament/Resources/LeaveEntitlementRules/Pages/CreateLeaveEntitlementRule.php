<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveEntitlementRules\Pages;

use App\Filament\Resources\LeaveEntitlementRules\LeaveEntitlementRuleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLeaveEntitlementRule extends CreateRecord
{
    protected static string $resource = LeaveEntitlementRuleResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
