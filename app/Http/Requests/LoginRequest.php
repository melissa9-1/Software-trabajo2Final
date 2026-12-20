<?php

declare(strict_types=1);

namespace Liga\Http\Requests;

use Liga\Support\ValidationException;

final class LoginRequest extends Request
{
    public function validated(): array
    {
        $username = $this->requiredText('username', 'El usuario', 100);
        $password = $this->validatedPassword();

        return compact('username', 'password');
    }

    private function validatedPassword(): string
    {
        $password = $this->input['password'] ?? null;
        if (!is_string($password) || $password === '') {
            throw new ValidationException('La contraseña es obligatoria.');
        }

        return $password;
    }
}