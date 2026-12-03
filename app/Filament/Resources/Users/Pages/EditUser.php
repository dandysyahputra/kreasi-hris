<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Enums\UserRole;
use Modules\Identity\Events\UserChanged;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $originalAttributes = null;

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

        if (filled($data['password'] ?? null)) {
            $data['remember_token'] = null;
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
        $passwordChanged = false;

        foreach (array_keys($record->getChanges()) as $key) {
            if ($key === 'password') {
                $passwordChanged = true;

                continue;
            }

            $changes[$key] = $this->originalAttributes !== null && array_key_exists($key, $this->originalAttributes)
                ? $this->originalAttributes[$key]
                : $record->getRawOriginal($key);
        }

        $after = $record->toArray();

        if ($passwordChanged) {
            $changes['password_changed'] = false;
            $after['password_changed'] = true;
            $record->setRememberToken(null);
            $record->saveQuietly();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $record->getKey())
                    ->delete();
            }
        }

        event(new UserChanged(
            userId: (int) $record->getKey(),
            action: 'updated',
            before: $changes,
            after: $after,
            actorUserId: Auth::id() ? (int) Auth::id() : null,
        ));
    }

    protected function beforeSave(): void
    {
        $this->originalAttributes = $this->getRecord()->getRawOriginal();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
