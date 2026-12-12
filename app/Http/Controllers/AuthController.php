<?php

declare(strict_types=1);

namespace Liga\Http\Controllers;

use Liga\Http\Requests\LoginRequest;
use Liga\Http\Requests\RegisterRequest;
use Liga\Models\User;
use Liga\Support\ValidationException;
use PDOException;

final class AuthController extends Controller
{
    public function login(): void
    {
        $data = $this->validatedLoginData();
        $user = $this->findAuthenticatedUser($data);

        $this->startSession($user);
        flash('success', 'Sesión iniciada correctamente.');
        redirect('/');
    }

    public function register(): void
    {
        $data = $this->validatedRegisterData();
        $this->createUser($data);

        flash('success', 'Usuario registrado correctamente. Ya puedes iniciar sesión.');
        redirect('/');
    }

    public function logout(): void
    {
        $_SESSION = [];
        $this->expireSessionCookie();
        session_destroy();
        redirect('/');
    }

    private function validatedLoginData(): array
    {
        try {
            $data = (new LoginRequest($_POST, $this->pdo))->validated();
        } catch (ValidationException $exception) {
            handle_validation($exception, '/');
        }

        return $data;
    }

    private function findAuthenticatedUser(array $data): array
    {
        $user = (new User($this->pdo))->findByUsername($data['username']);
        $credentialsAreInvalid = $user === null || !password_verify($data['password'], $user['password']);
        if ($credentialsAreInvalid) {
            flash('error', 'Credenciales incorrectas.');
            redirect('/');
        }

        return $user;
    }

    private function startSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
    }

    private function validatedRegisterData(): array
    {
        try {
            $data = (new RegisterRequest($_POST, $this->pdo))->validated();
        } catch (ValidationException $exception) {
            handle_validation($exception, '/');
        }

        return $data;
    }

    private function createUser(array $data): void
    {
        try {
            (new User($this->pdo))->create($data['username'], $data['email'], $data['password']);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            flash('error', 'Ese usuario o correo electrónico ya está registrado.');
            redirect('/');
        }
    }

    private function expireSessionCookie(): void
    {
        if (ini_get('session.use_cookies')) {
            $parameters = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parameters['path'], $parameters['domain'], $parameters['secure'], $parameters['httponly']);
        }
    }
}