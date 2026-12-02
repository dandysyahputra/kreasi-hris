<?php

declare(strict_types=1);

namespace Modules\Identity\Contracts;

use Modules\Identity\DTOs\UserRecipientData;
use Modules\Identity\Enums\UserRole;

interface UserRecipientContract
{
    /**
     * @return list<int>
     */
    public function userIdsByRole(UserRole $role): array;

    /**
     * @param  list<int>  $userIds
     * @return list<UserRecipientData>
     */
    public function findByIds(array $userIds): array;
}
