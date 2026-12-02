<?php

declare(strict_types=1);

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Events\EmployeeChanged;

class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $originalAttributes = null;

    protected function beforeSave(): void
    {
        $this->originalAttributes = $this->getRecord()->getRawOriginal();
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        $changes = [];

        foreach (array_keys($record->getChanges()) as $key) {
            $changes[$key] = $this->originalAttributes[$key] ?? $record->getRawOriginal($key);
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
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
