<?php

namespace App\Application\Commands\Football;

use App\Domain\Events\CompetitionImported;
use App\Domain\Exceptions\RateLimitExceededException;
use App\Domain\Ports\CompetitionRepositoryInterface;
use App\Domain\Ports\FootballDataGatewayInterface;
use App\Domain\Ports\PlayerRepositoryInterface;
use App\Domain\Ports\RateLimiterInterface;
use App\Domain\Ports\TeamRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use Illuminate\Support\Facades\DB;

class ImportCompetitionHandler
{
    public const RATE_LIMIT_KEY = 'football-data:outbound';

    public function __construct(
        private readonly FootballDataGatewayInterface $gateway,
        private readonly RateLimiterInterface $rateLimiter,
        private readonly CompetitionRepositoryInterface $competitions,
        private readonly TeamRepositoryInterface $teams,
        private readonly PlayerRepositoryInterface $players,
    ) {}

    public function handle(string $rawCode, ?int $userId = null): Competition
    {
        $code = strtoupper($rawCode);
        $existing = $this->competitions->findByCode($code);

        if ($existing === null || $existing->external_id === null) {
            $this->consumeRateLimit($code);
            $competitionData = $this->gateway->getCompetition($code);
        } else {
            $competitionData = [
                'external_id' => $existing->external_id,
                'code' => $existing->code,
                'name' => $existing->name,
                'type' => $existing->type,
                'emblem_url' => $existing->emblem_url,
                'area_name' => $existing->area_name,
                'area_code' => $existing->area_code,
                'current_season_start' => $existing->current_season_start?->format('Y-m-d'),
                'current_season_end' => $existing->current_season_end?->format('Y-m-d'),
            ];
        }

        $this->consumeRateLimit($code);
        $teamsData = $this->gateway->getCompetitionTeams($code);

        [$competition, $teamsCount, $playersCount] = DB::transaction(function () use ($code, $competitionData, $teamsData): array {
            $competition = $this->competitions->upsertByCode($code, [
                ...$competitionData,
                'last_synced_at' => now(),
            ]);

            $teamSyncMap = [];
            $uniquePlayerIds = [];
            $syncedAt = now();

            foreach ($teamsData as $teamPayload) {
                $team = $this->teams->upsertByExternalId((int) $teamPayload['external_id'], [
                    'name' => $teamPayload['name'],
                    'short_name' => $teamPayload['short_name'] ?? null,
                    'tla' => $teamPayload['tla'] ?? null,
                    'crest_url' => $teamPayload['crest_url'] ?? null,
                    'address' => $teamPayload['address'] ?? null,
                    'website' => $teamPayload['website'] ?? null,
                    'founded' => $teamPayload['founded'] ?? null,
                    'club_colors' => $teamPayload['club_colors'] ?? null,
                    'venue' => $teamPayload['venue'] ?? null,
                ]);

                $teamSyncMap[$team->id] = [
                    'season_year' => $teamPayload['season_year'] ?? null,
                ];

                $squad = is_array($teamPayload['squad'] ?? null) ? $teamPayload['squad'] : [];
                $playerSyncMap = [];

                foreach ($squad as $playerPayload) {
                    $player = $this->players->upsertByExternalId((int) $playerPayload['external_id'], [
                        'name' => $playerPayload['name'],
                        'position' => $playerPayload['position'] ?? null,
                        'shirt_number' => $playerPayload['shirt_number'] ?? null,
                        'date_of_birth' => $playerPayload['date_of_birth'] ?? null,
                        'nationality' => $playerPayload['nationality'] ?? null,
                    ]);

                    $playerSyncMap[$player->id] = [
                        'position' => $playerPayload['position'] ?? null,
                        'shirt_number' => $playerPayload['shirt_number'] ?? null,
                        'synced_at' => $syncedAt,
                    ];

                    $uniquePlayerIds[$player->id] = true;
                }

                if ($playerSyncMap !== []) {
                    $team->players()->syncWithoutDetaching($playerSyncMap);
                }
            }

            if ($teamSyncMap !== []) {
                $competition->teams()->syncWithoutDetaching($teamSyncMap);
            }

            return [$competition, count($teamSyncMap), count($uniquePlayerIds)];
        });

        CompetitionImported::dispatch($code, $teamsCount, $playersCount, $userId);

        return $this->competitions->findByCodeWithTeams($competition->code) ?? $competition;
    }

    private function consumeRateLimit(string $code): void
    {
        $maxAttempts = (int) config('football_data.rate_limit', 10);
        $windowSeconds = (int) config('football_data.rate_window_seconds', 60);

        $result = $this->rateLimiter->attempt(self::RATE_LIMIT_KEY, $maxAttempts, $windowSeconds);

        if (! $result['allowed']) {
            throw new RateLimitExceededException(
                message: 'Se alcanzó el límite de 10 peticiones por minuto a football-data.org.',
                retryAfter: $result['retry_after'],
                queued: false,
                competitionCode: $code,
            );
        }
    }
}
