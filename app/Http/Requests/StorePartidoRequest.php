<?php

declare(strict_types=1);

namespace Liga\Http\Requests;

use Liga\Support\ValidationException;

final class StorePartidoRequest extends Request
{
    public function validated(): array
    {
        [$homeTeamId, $awayTeamId] = $this->validatedTeamIds();
        $matchDate = $this->validatedPlayedOn();
        $matchTime = $this->validatedPlayedAt();
        $matchVenue = $this->requiredText('venue', 'El lugar del partido', 200);
        $matchStatus = $this->validatedStatus();

        $isPlayed = $matchStatus === 'played' ? 1 : 0;
        $homeScore = 0;
        $awayScore = 0;
        if ($isPlayed === 1) {
            [$homeScore, $awayScore] = $this->validatedScores();
        }

        return compact(
            'homeTeamId',
            'awayTeamId',
            'matchDate',
            'matchTime',
            'matchVenue',
            'isPlayed',
            'homeScore',
            'awayScore'
        );
    }

    private function validatedTeamIds(): array
    {
        $homeTeamId = $this->integer('local_team_id', 'El equipo local', 1);
        $awayTeamId = $this->integer('visitor_team_id', 'El equipo visitante', 1);
        if ($homeTeamId === $awayTeamId) {
            throw new ValidationException('Selecciona dos equipos distintos.');
        }

        $teamCheck = $this->pdo->prepare('SELECT COUNT(*) FROM equipos WHERE id IN (:local, :visitor)');
        $teamCheck->execute(['local' => $homeTeamId, 'visitor' => $awayTeamId]);
        if ((int) $teamCheck->fetchColumn() !== 2) {
            throw new ValidationException('Los dos equipos seleccionados deben existir.');
        }

        return [$homeTeamId, $awayTeamId];
    }

    private function validatedPlayedOn(): string
    {
        $matchDateInput = $this->inputData['played_on'] ?? null;
        if (!is_string($matchDateInput)) {
            throw new ValidationException('La fecha del partido no es válida.');
        }
        $matchDateInput = trim($matchDateInput);

        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $matchDateInput);
        $dateErrors = \DateTimeImmutable::getLastErrors();
        $hasDateErrors = $dateErrors !== false
            && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);

        if ($parsedDate === false || $hasDateErrors || $parsedDate->format('Y-m-d') !== $matchDateInput) {
            throw new ValidationException('La fecha del partido no es válida.');
        }

        return $matchDateInput;
    }

    private function validatedPlayedAt(): string
    {
        $matchTimeInput = $this->inputData['played_at'] ?? null;
        if (!is_string($matchTimeInput) || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $matchTimeInput) !== 1) {
            throw new ValidationException('La hora del partido no es válida.');
        }

        return $matchTimeInput;
    }

    private function validatedStatus(): string
    {
        $statusInput = $this->inputData['status'] ?? null;
        if (!is_string($statusInput) || !in_array($statusInput, ['scheduled', 'played'], true)) {
            throw new ValidationException('Selecciona un estado válido para el partido.');
        }

        return $statusInput;
    }

    private function validatedScores(): array
    {
        $homeScore = $this->integer('local_score', 'El marcador local');
        $awayScore = $this->integer('visitor_score', 'El marcador visitante');

        return [$homeScore, $awayScore];
    }
}
