<?php

namespace App\Application\Commands\Users;

use App\Domain\Events\UserDeactivated;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\UserRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class ToggleUserStatusHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function handle(int $userId, bool $isActive): User
    {
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new ResourceNotFoundException('El usuario solicitado no existe.');
        }

        $updated = $this->users->update($user, ['is_active' => $isActive]);

        if (! $isActive) {
            UserDeactivated::dispatch($updated->id);
        }

        return $updated;
    }
}
