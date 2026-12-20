<?php

declare(strict_types=1);

namespace Liga\Http\Requests;

use DateTimeImmutable;
use Liga\Support\ValidationException;

final class StoreJugadorRequest extends Request
{
    public function validated(): array
    {
        $playerId = ($this->inputData['id'] ?? '') === '' ? null : $this->integer('id', 'El jugador', 1);
        $selectedTeamId = $this->integer('team_id', 'El equipo', 1);
        $teamCheck = $this->pdo->prepare('SELECT 1 FROM equipos WHERE id = :id');
        $teamCheck->execute(['id' => $selectedTeamId]);
        if (!$teamCheck->fetchColumn()) {
            throw new ValidationException('Selecciona un equipo existente.');
        }

        $playerName = $this->requiredText('name', 'El nombre del jugador', 150);
        $playerPosition = $this->requiredText('position', 'La posición', 80);
        $playerNumber = $this->integer('number', 'El número de camiseta', 0);
        $playerHeight = null;
        if (($this->inputData['height'] ?? '') !== '') {
            $heightInput = $this->inputData['height'];
            if (!is_string($heightInput) || !is_numeric($heightInput)) {
                throw new ValidationException('La estatura debe ser un número válido en centímetros.');
            }
            $playerHeight = (float) $heightInput;
            if ($playerHeight < 50 || $playerHeight > 300) {
                throw new ValidationException('La estatura debe estar entre 50 y 300 centímetros.');
            }
        }

        $playerBirthDate = null;
        if (($this->inputData['birth_date'] ?? '') !== '') {
            $birthDateInput = $this->inputData['birth_date'];
            $parsedBirthDate = is_string($birthDateInput)
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $birthDateInput)
                : false;
            if (
                $parsedBirthDate === false
                || $parsedBirthDate->format('Y-m-d') !== $birthDateInput
                || $parsedBirthDate > new DateTimeImmutable('today')
            ) {
                throw new ValidationException('La fecha de nacimiento debe ser válida y no puede ser futura.');
            }
            $playerBirthDate = $birthDateInput;
        }

        return compact('playerId', 'selectedTeamId', 'playerName', 'playerPosition', 'playerNumber', 'playerHeight', 'playerBirthDate');
    }
}
