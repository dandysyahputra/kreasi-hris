<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Enums\UserRole;
use Modules\Identity\Events\UserChanged;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->assertAdminCanCreateUser($data);

        $data['email_verified_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();
        $userId = Auth::id() ? (int) Auth::id() : null;
        $after = $record->toArray();
        $after['password_changed'] = true;

        event(new UserChanged(
            userId: (int) $record->getKey(),
            action: 'created',
            before: null,
            after: $after,
            actorUserId: $userId,
        ));
    }

    protected function getRedirectUrl(): string
    {
        $record = $this->getRecord();
        $rawRole = $record->getAttribute('role');
        $role = $rawRole instanceof UserRole
            ? $rawRole
            : (is_string($rawRole) ? UserRole::tryFrom($rawRole) : null);

        if ($role === UserRole::Employee) {
            return EmployeeResource::getUrl('create', ['user_id' => $record->getKey()]);
        }

        return $this->getResource()::getUrl('index');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertAdminCanCreateUser(array $data): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $userRole = $user->getAttribute('role');
        $role = $userRole instanceof UserRole ? $userRole : UserRole::tryFrom(is_string($userRole) ? $userRole : '');

        if ($role === UserRole::Admin) {
            $newRole = UserRole::tryFrom((string) ($data['role'] ?? ''));
            if ($newRole !== UserRole::Employee) {
                throw ValidationException::withMessages([
                    'data.role' => 'Admin hanya dapat membuat akun karyawan.',
                ]);
            }
        }
    }
}
