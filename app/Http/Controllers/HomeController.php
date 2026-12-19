<?php

declare(strict_types=1);

namespace Liga\Http\Controllers;

use Liga\Models\Equipo;
use Liga\Models\Jugador;
use Liga\Models\Partido;

final class HomeController extends Controller
{
    public function index(): void
    {
        $loggedUser = $this->currentUser();
        $this->render('inicio', $this->homeData($loggedUser));
    }

    private function homeData($loggedUser): array
    {
        $equipos = new Equipo($this->pdo);
        $jugadores = new Jugador($this->pdo);
        $partidos = new Partido($this->pdo);

        return [
            'teams' => $equipos->all(),
            'matches' => $partidos->recent(4),
            'standings' => (new EstadisticaController($this->pdo))->standings(),
            'playerCount' => $jugadores->count(),
            'matchCount' => $partidos->count(),
            'loggedUser' => $loggedUser,
        ];
    }
}