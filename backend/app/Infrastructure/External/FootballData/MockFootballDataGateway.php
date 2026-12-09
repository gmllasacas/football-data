<?php

namespace App\Infrastructure\External\FootballData;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\FootballDataGatewayInterface;

class MockFootballDataGateway implements FootballDataGatewayInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listCompetitions(): array
    {
        return array_values(array_map(
            static fn (array $competition): array => array_diff_key($competition, ['teams' => true]),
            $this->catalog()
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function getCompetition(string $code): array
    {
        $normalized = strtoupper($code);
        $catalog = $this->catalog();

        if (! isset($catalog[$normalized])) {
            throw new ResourceNotFoundException("La competición '{$normalized}' no existe en football-data.org.");
        }

        return array_diff_key($catalog[$normalized], ['teams' => true]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getCompetitionTeams(string $code): array
    {
        $normalized = strtoupper($code);
        $catalog = $this->catalog();

        if (! isset($catalog[$normalized])) {
            throw new ResourceNotFoundException("La competición '{$normalized}' no existe en football-data.org.");
        }

        return $catalog[$normalized]['teams'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function catalog(): array
    {
        return [
            'PL' => [
                'external_id' => 2021,
                'code' => 'PL',
                'name' => 'Premier League',
                'type' => 'LEAGUE',
                'emblem_url' => 'https://crests.football-data.org/PL.png',
                'area_name' => 'England',
                'area_code' => 'ENG',
                'current_season_start' => '2025-08-15',
                'current_season_end' => '2026-05-24',
                'teams' => [
                    [
                        'external_id' => 57,
                        'name' => 'Arsenal FC',
                        'short_name' => 'Arsenal',
                        'tla' => 'ARS',
                        'crest_url' => 'https://crests.football-data.org/57.png',
                        'address' => '75 Drayton Park London N5 1BU',
                        'website' => 'https://www.arsenal.com',
                        'founded' => 1886,
                        'club_colors' => 'Red / White',
                        'venue' => 'Emirates Stadium',
                        'season_year' => '2025',
                        'squad' => [
                            ['external_id' => 1001, 'name' => 'Bukayo Saka', 'position' => 'Right Winger', 'shirt_number' => 7, 'date_of_birth' => '2001-09-05', 'nationality' => 'England'],
                            ['external_id' => 1002, 'name' => 'Martin Odegaard', 'position' => 'Attacking Midfield', 'shirt_number' => 8, 'date_of_birth' => '1998-12-17', 'nationality' => 'Norway'],
                            ['external_id' => 1003, 'name' => 'Declan Rice', 'position' => 'Defensive Midfield', 'shirt_number' => 41, 'date_of_birth' => '1999-01-14', 'nationality' => 'England'],
                        ],
                    ],
                    [
                        'external_id' => 65,
                        'name' => 'Manchester City FC',
                        'short_name' => 'Man City',
                        'tla' => 'MCI',
                        'crest_url' => 'https://crests.football-data.org/65.png',
                        'address' => 'SportCity Manchester M11 3FF',
                        'website' => 'https://www.mancity.com',
                        'founded' => 1880,
                        'club_colors' => 'Sky Blue / White',
                        'venue' => 'Etihad Stadium',
                        'season_year' => '2025',
                        'squad' => [
                            ['external_id' => 1004, 'name' => 'Erling Haaland', 'position' => 'Centre-Forward', 'shirt_number' => 9, 'date_of_birth' => '2000-07-21', 'nationality' => 'Norway'],
                            ['external_id' => 1005, 'name' => 'Rodri', 'position' => 'Defensive Midfield', 'shirt_number' => 16, 'date_of_birth' => '1996-06-22', 'nationality' => 'Spain'],
                        ],
                    ],
                ],
            ],
            'PD' => [
                'external_id' => 2014,
                'code' => 'PD',
                'name' => 'Primera Division',
                'type' => 'LEAGUE',
                'emblem_url' => 'https://crests.football-data.org/PD.png',
                'area_name' => 'Spain',
                'area_code' => 'ESP',
                'current_season_start' => '2025-08-15',
                'current_season_end' => '2026-05-24',
                'teams' => [
                    [
                        'external_id' => 86,
                        'name' => 'Real Madrid CF',
                        'short_name' => 'Real Madrid',
                        'tla' => 'RMA',
                        'crest_url' => 'https://crests.football-data.org/86.png',
                        'address' => 'Avenida Concha Espina, 1 Madrid 28036',
                        'website' => 'https://www.realmadrid.com',
                        'founded' => 1902,
                        'club_colors' => 'White / Gold',
                        'venue' => 'Santiago Bernabeu',
                        'season_year' => '2025',
                        'squad' => [
                            ['external_id' => 2001, 'name' => 'Jude Bellingham', 'position' => 'Attacking Midfield', 'shirt_number' => 5, 'date_of_birth' => '2003-06-29', 'nationality' => 'England'],
                            ['external_id' => 2002, 'name' => 'Vinicius Junior', 'position' => 'Left Winger', 'shirt_number' => 7, 'date_of_birth' => '2000-07-12', 'nationality' => 'Brazil'],
                        ],
                    ],
                    [
                        'external_id' => 81,
                        'name' => 'FC Barcelona',
                        'short_name' => 'Barca',
                        'tla' => 'FCB',
                        'crest_url' => 'https://crests.football-data.org/81.png',
                        'address' => 'Avenida Aristides Maillol s/n Barcelona 08028',
                        'website' => 'https://www.fcbarcelona.com',
                        'founded' => 1899,
                        'club_colors' => 'Red / Navy Blue',
                        'venue' => 'Spotify Camp Nou',
                        'season_year' => '2025',
                        'squad' => [
                            ['external_id' => 2003, 'name' => 'Lamine Yamal', 'position' => 'Right Winger', 'shirt_number' => 19, 'date_of_birth' => '2007-07-13', 'nationality' => 'Spain'],
                            ['external_id' => 2004, 'name' => 'Pedri', 'position' => 'Central Midfield', 'shirt_number' => 8, 'date_of_birth' => '2002-11-25', 'nationality' => 'Spain'],
                        ],
                    ],
                ],
            ],
            'CL' => [
                'external_id' => 2001,
                'code' => 'CL',
                'name' => 'UEFA Champions League',
                'type' => 'CUP',
                'emblem_url' => 'https://crests.football-data.org/CL.png',
                'area_name' => 'Europe',
                'area_code' => 'EUR',
                'current_season_start' => '2025-09-16',
                'current_season_end' => '2026-05-30',
                'teams' => [
                    [
                        'external_id' => 57,
                        'name' => 'Arsenal FC',
                        'short_name' => 'Arsenal',
                        'tla' => 'ARS',
                        'crest_url' => 'https://crests.football-data.org/57.png',
                        'address' => '75 Drayton Park London N5 1BU',
                        'website' => 'https://www.arsenal.com',
                        'founded' => 1886,
                        'club_colors' => 'Red / White',
                        'venue' => 'Emirates Stadium',
                        'season_year' => '2025',
                        'squad' => [
                            ['external_id' => 1001, 'name' => 'Bukayo Saka', 'position' => 'Right Winger', 'shirt_number' => 7, 'date_of_birth' => '2001-09-05', 'nationality' => 'England'],
                        ],
                    ],
                    [
                        'external_id' => 86,
                        'name' => 'Real Madrid CF',
                        'short_name' => 'Real Madrid',
                        'tla' => 'RMA',
                        'crest_url' => 'https://crests.football-data.org/86.png',
                        'address' => 'Avenida Concha Espina, 1 Madrid 28036',
                        'website' => 'https://www.realmadrid.com',
                        'founded' => 1902,
                        'club_colors' => 'White / Gold',
                        'venue' => 'Santiago Bernabeu',
                        'season_year' => '2025',
                        'squad' => [
                            ['external_id' => 2001, 'name' => 'Jude Bellingham', 'position' => 'Attacking Midfield', 'shirt_number' => 5, 'date_of_birth' => '2003-06-29', 'nationality' => 'England'],
                        ],
                    ],
                ],
            ],
            'BL1' => [
                'external_id' => 2002,
                'code' => 'BL1',
                'name' => 'Bundesliga',
                'type' => 'LEAGUE',
                'emblem_url' => 'https://crests.football-data.org/BL1.png',
                'area_name' => 'Germany',
                'area_code' => 'DEU',
                'current_season_start' => '2025-08-22',
                'current_season_end' => '2026-05-16',
                'teams' => [
                    [
                        'external_id' => 5,
                        'name' => 'FC Bayern Munchen',
                        'short_name' => 'Bayern',
                        'tla' => 'FCB',
                        'crest_url' => 'https://crests.football-data.org/5.png',
                        'address' => 'Sabener Strasse 51 Munchen 81547',
                        'website' => 'https://www.fcbayern.com',
                        'founded' => 1900,
                        'club_colors' => 'Red / White',
                        'venue' => 'Allianz Arena',
                        'season_year' => '2025',
                        'squad' => [
                            ['external_id' => 3001, 'name' => 'Harry Kane', 'position' => 'Centre-Forward', 'shirt_number' => 9, 'date_of_birth' => '1993-07-28', 'nationality' => 'England'],
                            ['external_id' => 3002, 'name' => 'Jamal Musiala', 'position' => 'Attacking Midfield', 'shirt_number' => 42, 'date_of_birth' => '2003-02-26', 'nationality' => 'Germany'],
                        ],
                    ],
                ],
            ],
            'SA' => [
                'external_id' => 2019,
                'code' => 'SA',
                'name' => 'Serie A',
                'type' => 'LEAGUE',
                'emblem_url' => 'https://crests.football-data.org/SA.png',
                'area_name' => 'Italy',
                'area_code' => 'ITA',
                'current_season_start' => '2025-08-23',
                'current_season_end' => '2026-05-24',
                'teams' => [
                    [
                        'external_id' => 108,
                        'name' => 'FC Internazionale Milano',
                        'short_name' => 'Inter',
                        'tla' => 'INT',
                        'crest_url' => 'https://crests.football-data.org/108.png',
                        'address' => 'Viale della Liberazione 16/18 Milano 20124',
                        'website' => 'https://www.inter.it',
                        'founded' => 1908,
                        'club_colors' => 'Blue / Black',
                        'venue' => 'San Siro',
                        'season_year' => '2025',
                        'squad' => [
                            ['external_id' => 4001, 'name' => 'Lautaro Martinez', 'position' => 'Centre-Forward', 'shirt_number' => 10, 'date_of_birth' => '1997-08-22', 'nationality' => 'Argentina'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
