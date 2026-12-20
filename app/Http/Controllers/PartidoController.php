<?php

declare(strict_types=1);

namespace Liga\Http\Controllers;

use Liga\Http\Requests\StorePartidoRequest;
use Liga\Http\Requests\StoreResultadoRequest;
use Liga\Models\Equipo;
use Liga\Models\Partido;
use Liga\Support\ValidationException;

final class PartidoController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->render('partidos/index', [
            'teams' => (new Equipo($this->pdo))->all(),
            'matches' => (new Partido($this->pdo))->all(),
        ]);
    }

    public function results(): void
    {
        $this->requireAdmin();
        $this->render('partidos/resultados', ['matches' => (new Partido($this->pdo))->all()]);
    }

    public function save(): void
    {
        $this->requireAdmin();
        try {
            $validatedData = (new StorePartidoRequest($_POST, $this->pdo))->validated();
        } catch (ValidationException $exception) {
            handle_validation($exception, '/partidos/index.php');
        }

        (new Partido($this->pdo))->schedule(
            $validatedData['localTeamId'],
            $validatedData['visitorTeamId'],
            $validatedData['playedOn'],
            $validatedData['playedAt'],
            $validatedData['venue'],
            (bool) $validatedData['played'],
            $validatedData['localScore'],
            $validatedData['visitorScore']
        );
        flash('success', $validatedData['played'] === 1 ? 'Partido registrado correctamente.' : 'Partido programado correctamente.');
        redirect('/partidos/index.php');
    }

    public function saveResult(): void
    {
        $this->requireAdmin();
        try {
            $validatedData = (new StoreResultadoRequest($_POST, $this->pdo))->validated();
        } catch (ValidationException $exception) {
            handle_validation($exception, '/partidos/resultado.php');
        }

        (new Partido($this->pdo))->recordResult(
            $validatedData['matchId'],
            $validatedData['localScore'],
            $validatedData['visitorScore']
        );
        flash('success', 'Marcador registrado correctamente.');
        redirect('/partidos/resultado.php');
    }

    public function delete(): void
    {
        $this->requireAdmin();
        $matchId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($matchId === false || $matchId < 1) {
            flash('error', 'El partido seleccionado no es válido.');
            redirect('/partidos/index.php');
        }

        (new Partido($this->pdo))->delete($matchId);
        flash('success', 'Partido eliminado.');
        redirect('/partidos/index.php');
    }
}
