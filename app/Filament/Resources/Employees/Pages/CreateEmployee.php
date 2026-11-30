<?php

declare(strict_types=1);

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Events\EmployeeChanged;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        event(new EmployeeChanged(
            employeeId: (int) $record->getKey(),
            action: 'created',
            before: null,
            after: $record->toArray(),
            actorUserId: Auth::id() ? (int) Auth::id() : null,
        ));
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
