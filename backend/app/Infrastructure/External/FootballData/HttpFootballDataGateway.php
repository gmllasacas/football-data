<?php

namespace App\Infrastructure\External\FootballData;

use App\Domain\Exceptions\ExternalServiceErrorException;
use App\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Domain\Exceptions\RateLimitExceededException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\FootballDataGatewayInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class HttpFootballDataGateway implements FootballDataGatewayInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listCompetitions(): array
    {
        $payload = $this->request('/competitions');
        $competitions = $payload['competitions'] ?? [];

        if (! is_array($competitions)) {
            throw new ExternalServiceErrorException('Formato inesperado al listar competiciones en football-data.org.');
        }

        return array_values(array_map(
            fn (array $item): array => $this->mapCompetition($item),
            $competitions
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function getCompetition(string $code): array
    {
        $normalized = strtoupper($code);
        $payload = $this->request("/competitions/{$normalized}");

        return $this->mapCompetition($payload);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getCompetitionTeams(string $code): array
    {
        $normalized = strtoupper($code);
        $payload = $this->request("/competitions/{$normalized}/teams");
        $teams = $payload['teams'] ?? [];
        $seasonStart = $payload['season']['startDate'] ?? null;
        $seasonYear = is_string($seasonStart) ? substr($seasonStart, 0, 4) : null;

        if (! is_array($teams)) {
            throw new ExternalServiceErrorException('Formato inesperado al consultar equipos en football-data.org.');
        }

        return array_values(array_map(
            fn (array $team): array => $this->mapTeam($team, $seasonYear),
            $teams
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $uri): array
    {
        try {
            $response = $this->client()->get($uri);
        } catch (ConnectionException $e) {
            throw new ExternalServiceUnavailableException('No se pudo conectar con football-data.org: '.$e->getMessage());
        }

        if ($response->successful()) {
            $json = $response->json();

            if (! is_array($json)) {
                throw new ExternalServiceErrorException('La respuesta de football-data.org no es un JSON válido.');
            }

            return $json;
        }

        $this->throwMappedHttpError($response);
    }

    private function throwMappedHttpError(Response $response): never
    {
        $status = $response->status();

        if ($status === 404) {
            throw new ResourceNotFoundException('La competición solicitada no existe en football-data.org.');
        }

        if ($status === 429) {
            $retryAfter = (int) ($response->header('Retry-After')
                ?: $response->header('X-RequestCounter-Reset')
                ?: 60);

            throw new RateLimitExceededException(
                message: 'Se alcanzó el límite de peticiones en football-data.org.',
                retryAfter: max(1, $retryAfter),
            );
        }

        if ($status >= 500) {
            throw new ExternalServiceUnavailableException('football-data.org devolvió un error de servidor.');
        }

        throw new ExternalServiceErrorException("football-data.org rechazó la solicitud (HTTP {$status}).");
    }

    private function client(): PendingRequest
    {
        $token = (string) config('football_data.token', '');

        if ($token === '') {
            throw new ExternalServiceUnavailableException('Falta configurar FOOTBALL_DATA_TOKEN para el modo live.');
        }

        return Http::baseUrl((string) config('football_data.base_url'))
            ->timeout((int) config('football_data.timeout_seconds', 15))
            ->acceptJson()
            ->withHeaders(['X-Auth-Token' => $token]);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function mapCompetition(array $item): array
    {
        return [
            'external_id' => isset($item['id']) ? (int) $item['id'] : null,
            'code' => strtoupper((string) ($item['code'] ?? '')),
            'name' => (string) ($item['name'] ?? ''),
            'type' => $item['type'] ?? null,
            'emblem_url' => $item['emblem'] ?? null,
            'area_name' => $item['area']['name'] ?? null,
            'area_code' => $item['area']['code'] ?? null,
            'current_season_start' => $item['currentSeason']['startDate'] ?? null,
            'current_season_end' => $item['currentSeason']['endDate'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $team
     * @return array<string, mixed>
     */
    private function mapTeam(array $team, ?string $seasonYear): array
    {
        $squad = is_array($team['squad'] ?? null) ? $team['squad'] : [];

        return [
            'external_id' => (int) $team['id'],
            'name' => (string) ($team['name'] ?? ''),
            'short_name' => $team['shortName'] ?? null,
            'tla' => $team['tla'] ?? null,
            'crest_url' => $team['crest'] ?? null,
            'address' => $team['address'] ?? null,
            'website' => $team['website'] ?? null,
            'founded' => isset($team['founded']) ? (int) $team['founded'] : null,
            'club_colors' => $team['clubColors'] ?? null,
            'venue' => $team['venue'] ?? null,
            'season_year' => $seasonYear,
            'squad' => array_values(array_map(static fn (array $player): array => [
                'external_id' => (int) $player['id'],
                'name' => (string) ($player['name'] ?? ''),
                'position' => $player['position'] ?? null,
                'shirt_number' => isset($player['shirtNumber']) ? (int) $player['shirtNumber'] : null,
                'date_of_birth' => $player['dateOfBirth'] ?? null,
                'nationality' => $player['nationality'] ?? null,
            ], $squad)),
        ];
    }
}
