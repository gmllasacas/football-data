<?php

namespace App\Application\Queries\Users;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\UserRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class GetUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function handle(int $userId): User
    {
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new ResourceNotFoundException('El usuario solicitado no existe.');
        }

        return $user;
    }
}
