<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Enums\UserRole;
use Modules\Identity\Events\UserChanged;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return $data;
        }

        $rawRole = $user->getAttribute('role');
        $actorRole = $rawRole instanceof UserRole ? $rawRole : UserRole::tryFrom(is_string($rawRole) ? $rawRole : '');
        $targetRole = UserRole::tryFrom((string) ($data['role'] ?? ''));

        if ($actorRole === UserRole::Admin && ($targetRole === UserRole::Admin || $targetRole === UserRole::SuperAdmin)) {
            throw ValidationException::withMessages([
                'data.role' => 'Admin tidak dapat mengubah akun admin/super_admin.',
            ]);
        }

        $record = $this->getRecord();
        if ($record instanceof User) {
            $recordRawRole = $record->getAttribute('role');
            $recordRole = $recordRawRole instanceof UserRole ? $recordRawRole : UserRole::tryFrom(is_string($recordRawRole) ? $recordRawRole : '');

            if ($recordRole === UserRole::SuperAdmin && $targetRole !== UserRole::SuperAdmin) {
                $remainingSuperAdmins = User::query()
                    ->where('role', UserRole::SuperAdmin->value)
                    ->whereKeyNot($record->getKey())
                    ->count();

                if ($remainingSuperAdmins === 0) {
                    throw ValidationException::withMessages([
                        'data.role' => 'Harus ada minimal satu akun Super Admin.',
                    ]);
                }
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        $changes = [];

        foreach (array_keys($record->getChanges()) as $key) {
            $changes[$key] = $this->getRecord()->getRawOriginal($key);
        }

        event(new UserChanged(
            userId: (int) $record->getKey(),
            action: 'updated',
            before: $changes,
            after: $record->toArray(),
            actorUserId: Auth::id() ? (int) Auth::id() : null,
        ));
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}