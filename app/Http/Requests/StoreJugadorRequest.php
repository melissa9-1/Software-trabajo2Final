<?php

declare(strict_types=1);

namespace Liga\Http\Requests;

use DateTimeImmutable;
use Liga\Support\ValidationException;

final class StoreJugadorRequest extends Request
{
    public function validated(): array
    {
        $id = $this->optionalId();
        $teamId = $this->validatedTeamId();
        $name = $this->requiredText('name', 'El nombre del jugador', 150);
        $position = $this->requiredText('position', 'La posición', 80);
        $number = $this->integer('number', 'El número de camiseta', 0);
        $height = $this->optionalHeight();
        $birthDate = $this->optionalBirthDate();

        return compact('id', 'teamId', 'name', 'position', 'number', 'height', 'birthDate');
    }

    private function optionalId(): ?int
    {
        $hasNoId = ($this->input['id'] ?? '') === '';

        return $hasNoId ? null : $this->integer('id', 'El jugador', 1);
    }

    private function validatedTeamId(): int
    {
        $teamId = $this->integer('team_id', 'El equipo', 1);
        if (!$this->teamExists($teamId)) {
            throw new ValidationException('Selecciona un equipo existente.');
        }

        return $teamId;
    }

    private function teamExists(int $teamId): bool
    {
        $team = $this->pdo->prepare('SELECT 1 FROM equipos WHERE id = :id');
        $team->execute(['id' => $teamId]);

        return (bool) $team->fetchColumn();
    }

    private function optionalHeight(): ?float
    {
        if (($this->input['height'] ?? '') === '') {
            return null;
        }

        $heightInput = $this->input['height'];
        if (!is_string($heightInput) || !is_numeric($heightInput)) {
            throw new ValidationException('La estatura debe ser un número válido en centímetros.');
        }

        $height = (float) $heightInput;
        if ($height < 50 || $height > 300) {
            throw new ValidationException('La estatura debe estar entre 50 y 300 centímetros.');
        }

        return $height;
    }

    private function optionalBirthDate(): ?string
    {
        if (($this->input['birth_date'] ?? '') === '') {
            return null;
        }

        $birthDateInput = $this->input['birth_date'];
        if (!$this->isValidBirthDate($birthDateInput)) {
            throw new ValidationException('La fecha de nacimiento debe ser válida y no puede ser futura.');
        }

        return $birthDateInput;
    }

    private function isValidBirthDate(mixed $birthDateInput): bool
    {
        $parsedBirthDate = is_string($birthDateInput)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $birthDateInput)
            : false;

        return $parsedBirthDate !== false
            && $parsedBirthDate->format('Y-m-d') === $birthDateInput
            && $parsedBirthDate <= new DateTimeImmutable('today');
    }
}