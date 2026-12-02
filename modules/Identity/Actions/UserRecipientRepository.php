<?php

declare(strict_types=1);

namespace Modules\Identity\Actions;

use App\Models\User;
use Modules\Identity\Contracts\UserRecipientContract;
use Modules\Identity\DTOs\UserRecipientData;
use Modules\Identity\Enums\UserRole;

final class UserRecipientRepository implements UserRecipientContract
{
    /**
     * @return list<int>
     */
    public function userIdsByRole(UserRole $role): array
    {
        return User::query()
            ->where('role', $role->value)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $userIds
     * @return list<UserRecipientData>
     */
    public function findByIds(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->get(['id', 'name', 'email'])
            ->map(static fn (User $user): UserRecipientData => new UserRecipientData(
                id: (int) $user->getKey(),
                name: (string) $user->name,
                email: (string) $user->email,
            ))
            ->values()
            ->all();
    }
}
