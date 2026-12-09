<?php

namespace App\Application\Queries\Football;

use App\Application\Commands\Football\ImportCompetitionHandler;
use App\Application\Support\PermissionChecker;
use App\Domain\Exceptions\ExternalServiceErrorException;
use App\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Domain\Exceptions\RateLimitExceededException;
use App\Domain\Exceptions\UnauthorizedDomainActionException;
use App\Domain\Ports\CompetitionRepositoryInterface;
use App\Domain\Ports\FootballDataGatewayInterface;
use App\Domain\Ports\RateLimiterInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class ListCompetitionsHandler
{
    private const CACHE_KEY = 'football_data:competitions:list';

    public function __construct(
        private readonly CompetitionRepositoryInterface $competitions,
        private readonly FootballDataGatewayInterface $gateway,
        private readonly RateLimiterInterface $rateLimiter,
        private readonly PermissionChecker $permissions,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{paginator: LengthAwarePaginator, source: string, cached_at: string|null, upstream_warning: string|null}
     */
    public function handle(User $user, array $filters, int $perPage = 15, int $page = 1, bool $refresh = false): array
    {
        $canImport = $this->permissions->allows($user, 'import', 'Competition');

        if ($refresh && ! $canImport) {
            throw new UnauthorizedDomainActionException('No tienes permiso para refrescar competiciones desde el servicio externo.');
        }

        $cachedAt = Cache::get(self::CACHE_KEY);

        if (! $refresh && is_string($cachedAt)) {
            return [
                'paginator' => $this->competitions->paginate($filters, $perPage, $page),
                'source' => 'cache',
                'cached_at' => $cachedAt,
                'upstream_warning' => null,
            ];
        }

        if (! $canImport) {
            return [
                'paginator' => $this->competitions->paginate($filters, $perPage, $page),
                'source' => 'database',
                'cached_at' => null,
                'upstream_warning' => null,
            ];
        }

        try {
            $maxAttempts = (int) config('football_data.rate_limit', 10);
            $windowSeconds = (int) config('football_data.rate_window_seconds', 60);
            $limitResult = $this->rateLimiter->attempt(ImportCompetitionHandler::RATE_LIMIT_KEY, $maxAttempts, $windowSeconds);

            if (! $limitResult['allowed']) {
                throw new RateLimitExceededException(
                    message: 'Se alcanzó el límite de 10 peticiones por minuto a football-data.org.',
                    retryAfter: $limitResult['retry_after'],
                );
            }

            $list = $this->gateway->listCompetitions();
            $this->competitions->syncManyBaseMetadata($list);

            $syncedAt = now()->toIso8601String();
            $ttl = (int) config('football_data.competitions_ttl', 1800);
            Cache::put(self::CACHE_KEY, $syncedAt, $ttl);

            return [
                'paginator' => $this->competitions->paginate($filters, $perPage, $page),
                'source' => 'upstream',
                'cached_at' => $syncedAt,
                'upstream_warning' => null,
            ];
        } catch (RateLimitExceededException|ExternalServiceErrorException|ExternalServiceUnavailableException $e) {
            if (Competition::query()->exists()) {
                return [
                    'paginator' => $this->competitions->paginate($filters, $perPage, $page),
                    'source' => 'database_fallback',
                    'cached_at' => null,
                    'upstream_warning' => $e->getMessage(),
                ];
            }

            throw $e;
        }
    }
}
