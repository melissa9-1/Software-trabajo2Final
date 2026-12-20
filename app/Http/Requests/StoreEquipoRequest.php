<?php

declare(strict_types=1);

namespace Liga\Http\Requests;

use Liga\Support\ValidationException;

final class StoreEquipoRequest extends Request
{
    public function validated(): array
    {
        $teamName = $this->requiredText('name', 'El nombre del equipo', 150);
        $teamCity = $this->requiredText('city', 'La ciudad', 150);
        $teamId = ($this->inputData['id'] ?? '') === '' ? null : $this->integer('id', 'El equipo', 1);
        $teamCoach = $this->optionalText('coach', 'El entrenador', 150);
        $teamLogoUrl = $this->optionalUrl('logo_url', 'El logo');
        $teamFoundedYear = $this->optionalFoundedYear();

        return compact('teamId', 'teamName', 'teamCity', 'teamLogoUrl', 'teamCoach', 'teamFoundedYear');
    }

    private function optionalText(string $inputKey, string $fieldLabel, int $maxLength): ?string
    {
        $rawInputValue = $this->inputData[$inputKey] ?? '';
        if (!is_string($rawInputValue)) {
            throw new ValidationException("{$fieldLabel} debe ser texto válido.");
        }

        $trimmedValue = trim($rawInputValue);
        $characterCount = preg_match_all('/./us', $trimmedValue);
        if ($characterCount === false || $characterCount > $maxLength) {
            throw new ValidationException("{$fieldLabel} no puede superar {$maxLength} caracteres.");
        }

        return $trimmedValue === '' ? null : $trimmedValue;
    }

    private function optionalUrl(string $inputKey, string $fieldLabel): ?string
    {
        $urlText = $this->optionalText($inputKey, $fieldLabel, 2048);
        if ($urlText === null) {
            return null;
        }

        $urlScheme = parse_url($urlText, PHP_URL_SCHEME);
        if (filter_var($urlText, FILTER_VALIDATE_URL) === false || !in_array(strtolower((string) $urlScheme), ['http', 'https'], true)) {
            throw new ValidationException("{$fieldLabel} debe ser una URL válida que comience con http:// o https://.");
        }

        return $urlText;
    }

    private function optionalFoundedYear(): ?int
    {
        $yearString = $this->inputData['founded_year'] ?? '';
        if (!is_string($yearString) || trim($yearString) === '') {
            return null;
        }

        $yearValue = filter_var($yearString, FILTER_VALIDATE_INT);
        if ($yearValue === false || $yearValue < 1800 || $yearValue > (int) date('Y')) {
            throw new ValidationException('El año de fundación debe estar entre 1800 y el año actual.');
        }

        return $yearValue;
    }
}
