<?php

declare(strict_types=1);

namespace Liga\Http\Controllers;

use Liga\Models\Equipo;
use Liga\Models\Partido;

final class EstadisticaController extends Controller
{
    public function index(): void
    {
        $this->currentUser();
        $this->render('estadisticas/index', [
            'standings' => $this->standings(),
            'completedMatches' => (new Partido($this->pdo))->completed(),
        ]);
    }

    public function standings(): array
    {
        $teams = (new Equipo($this->pdo))->all();
        $playedMatches = $this->playedMatches();

        $standings = [];
        foreach ($teams as $team) {
            $standings[] = $this->teamStanding($team, $playedMatches);
        }

        return $this->sortStandings($standings);
    }

    private function playedMatches(): array
    {
        return $this->pdo->query(
            'SELECT equipo_local_id AS local_team_id, equipo_visitante_id AS visitor_team_id,
                    puntos_local AS local_score, puntos_visitante AS visitor_score
             FROM partidos WHERE jugado = 1'
        )->fetchAll();
    }

    private function teamStanding(array $team, array $matches): array
    {
        $teamId = (int) $team['id'];
        $entry = [
            'id' => $teamId,
            'name' => $team['name'],
            'city' => $team['city'],
            'games' => 0,
            'wins' => 0,
            'losses' => 0,
            'points_for' => 0,
            'points_against' => 0,
            'difference' => 0,
        ];

        foreach ($matches as $match) {
            $entry = $this->addMatchToEntry($entry, $match, $teamId);
        }

        $entry['difference'] = $entry['points_for'] - $entry['points_against'];

        return $entry;
    }

    private function addMatchToEntry(array $entry, array $match, int $teamId): array
    {
        $isLocal = (int) $match['local_team_id'] === $teamId;
        if (!$isLocal && (int) $match['visitor_team_id'] !== $teamId) {
            return $entry;
        }

        $pointsFor = (int) ($isLocal ? $match['local_score'] : $match['visitor_score']);
        $pointsAgainst = (int) ($isLocal ? $match['visitor_score'] : $match['local_score']);
        $entry['games']++;
        $entry['points_for'] += $pointsFor;
        $entry['points_against'] += $pointsAgainst;
        if ($pointsFor > $pointsAgainst) {
            $entry['wins']++;
        } else {
            $entry['losses']++;
        }

        return $entry;
    }

    private function sortStandings(array $standings): array
    {
        usort($standings, static function (array $a, array $b): int {
            return ($b['wins'] <=> $a['wins'])
                ?: ($b['difference'] <=> $a['difference'])
                ?: strcmp($a['name'], $b['name']);
        });

        return $standings;
    }
}