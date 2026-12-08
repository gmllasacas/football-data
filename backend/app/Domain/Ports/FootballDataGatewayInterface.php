<?php

namespace App\Domain\Ports;

interface FootballDataGatewayInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listCompetitions(): array;

    /**
     * @return array<string, mixed>
     */
    public function getCompetition(string $code): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function getCompetitionTeams(string $code): array;
}
