<?php

declare(strict_types=1);

namespace Liga\Http\Requests;

use Liga\Support\ValidationException;
use PDO;

abstract class Request
{
    public function __construct(protected array $inputData, protected PDO $pdo)
    {
    }

    protected function requiredText(string $inputKey, string $fieldLabel, int $maxLength = 255): string
    {
        $rawInputValue = $this->inputData[$inputKey] ?? null;
        if (!is_string($rawInputValue)) {
            throw new ValidationException("{$fieldLabel} debe ser texto válido.");
        }

        $trimmedValue = trim($rawInputValue);
        $characterCount = preg_match_all('/./us', $trimmedValue);
        if ($trimmedValue === '' || $characterCount === false || $characterCount > $maxLength) {
            throw new ValidationException("{$fieldLabel} es obligatorio y no puede superar {$maxLength} caracteres.");
        }
        return $trimmedValue;
    }

    protected function integer(string $inputKey, string $fieldLabel, int $minimum = 0): int
    {
        $intValue = filter_var($this->inputData[$inputKey] ?? null, FILTER_VALIDATE_INT);
        if ($intValue === false || $intValue < $minimum) {
            throw new ValidationException("{$fieldLabel} debe ser un número igual o mayor que {$minimum}.");
        }
        return $intValue;
    }
}
