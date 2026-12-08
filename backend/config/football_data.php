<?php

return [
    'mode' => env('FOOTBALL_DATA_MODE', 'mock'),
    'base_url' => env('FOOTBALL_DATA_BASE_URL', 'https://api.football-data.org/v4'),
    'token' => env('FOOTBALL_DATA_TOKEN', ''),
    'rate_limit' => (int) env('FOOTBALL_DATA_RATE_LIMIT', 10),
    'rate_window_seconds' => 60,
    'competitions_ttl' => (int) env('FOOTBALL_DATA_COMPETITIONS_TTL', 1800),
    'timeout_seconds' => (int) env('FOOTBALL_DATA_TIMEOUT', 15),
];
