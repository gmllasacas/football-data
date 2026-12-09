<?php

namespace App\Application\Queries\Football;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\TeamRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Team;

class GetTeamDetailHandler
{
    public function __construct(
        private readonly TeamRepositoryInterface $teams,
    ) {}

    public function handle(int $teamId): Team
    {
        $team = $this->teams->findByIdWithRelations($teamId);

        if ($team === null) {
            throw new ResourceNotFoundException('El equipo solicitado no existe.');
        }

        return $team;
    }
}
