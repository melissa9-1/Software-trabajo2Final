<?php

declare(strict_types=1);

namespace Liga\Http\Requests;

use Liga\Support\ValidationException;

final class StorePartidoRequest extends Request
{
    public function validated(): array
    {
        [$localTeamId, $visitorTeamId] = $this->validatedTeamIds();
        $playedOn = $this->validatedPlayedOn();
        $playedAt = $this->validatedPlayedAt();
        $venue = $this->requiredText('venue', 'El lugar del partido', 200);
        $status = $this->validatedStatus();

        $played = $status === 'played' ? 1 : 0;
        $localScore = 0;
        $visitorScore = 0;
        if ($played === 1) {
            [$localScore, $visitorScore] = $this->validatedScores();
        }

        return compact(
            'localTeamId',
            'visitorTeamId',
            'playedOn',
            'playedAt',
            'venue',
            'played',
            'localScore',
            'visitorScore'
        );
    }

    private function validatedTeamIds(): array
    {
        $localTeamId = $this->integer('local_team_id', 'El equipo local', 1);
        $visitorTeamId = $this->integer('visitor_team_id', 'El equipo visitante', 1);
        if ($localTeamId === $visitorTeamId) {
            throw new ValidationException('Selecciona dos equipos distintos.');
        }
        if (!$this->teamsExist($localTeamId, $visitorTeamId)) {
            throw new ValidationException('Los dos equipos seleccionados deben existir.');
        }

        return [$localTeamId, $visitorTeamId];
    }

    private function teamsExist(int $localTeamId, int $visitorTeamId): bool
    {
        $team = $this->pdo->prepare('SELECT COUNT(*) FROM equipos WHERE id IN (:local, :visitor)');
        $team->execute(['local' => $localTeamId, 'visitor' => $visitorTeamId]);

        return (int) $team->fetchColumn() === 2;
    }

    private function validatedPlayedOn(): string
    {
        $playedOn = $this->input['played_on'] ?? null;
        if (!is_string($playedOn)) {
            throw new ValidationException('La fecha del partido no es válida.');
        }
        $playedOn = trim($playedOn);

        if (!$this->isStrictDate($playedOn)) {
            throw new ValidationException('La fecha del partido no es válida.');
        }

        return $playedOn;
    }

    private function isStrictDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $dateErrors = \DateTimeImmutable::getLastErrors();
        $hasDateErrors = $dateErrors !== false
            && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

        return $date !== false && !$hasDateErrors && $date->format('Y-m-d') === $value;
    }

    private function validatedPlayedAt(): string
    {
        $playedAt = $this->input['played_at'] ?? null;
        if (!is_string($playedAt) || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $playedAt) !== 1) {
            throw new ValidationException('La hora del partido no es válida.');
        }

        return $playedAt;
    }

    private function validatedStatus(): string
    {
        $status = $this->input['status'] ?? null;
        if (!is_string($status) || !in_array($status, ['scheduled', 'played'], true)) {
            throw new ValidationException('Selecciona un estado válido para el partido.');
        }

        return $status;
    }

    private function validatedScores(): array
    {
        $localScore = $this->integer('local_score', 'El marcador local');
        $visitorScore = $this->integer('visitor_score', 'El marcador visitante');

        return [$localScore, $visitorScore];
    }
}