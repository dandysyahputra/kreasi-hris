<?php

declare(strict_types=1);

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Events\EmployeeChanged;

class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        $changes = [];

        foreach (array_keys($record->getChanges()) as $key) {
            $changes[$key] = $record->getRawOriginal($key);
        }

        event(new EmployeeChanged(
            employeeId: (int) $record->getKey(),
            action: 'updated',
            before: $changes,
            after: $record->toArray(),
            actorUserId: Auth::id() ? (int) Auth::id() : null,
        ));
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(function (Model $record) {
                $snapshot = $record->toArray();
                $id = (int) $record->getKey();
                $deleted = $record->delete();

                event(new EmployeeChanged(
                    employeeId: $id,
                    action: 'deleted',
                    before: $snapshot,
                    after: null,
                    actorUserId: Auth::id() ? (int) Auth::id() : null,
                ));

                return $deleted;
            }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
