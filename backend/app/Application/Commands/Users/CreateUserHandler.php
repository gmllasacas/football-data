<?php

namespace App\Application\Commands\Users;

use App\Domain\Ports\UserRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class CreateUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): User
    {
        return $this->users->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => (int) $data['role_id'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }
}
