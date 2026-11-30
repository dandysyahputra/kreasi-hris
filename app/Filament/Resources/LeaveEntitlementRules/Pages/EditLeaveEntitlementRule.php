<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeaveEntitlementRules\Pages;

use App\Filament\Resources\LeaveEntitlementRules\LeaveEntitlementRuleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLeaveEntitlementRule extends EditRecord
{
    protected static string $resource = LeaveEntitlementRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
