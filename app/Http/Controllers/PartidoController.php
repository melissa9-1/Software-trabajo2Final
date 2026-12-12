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
        $data = $this->validatedPartidoData();

        $this->schedulePartido($data);

        $wasPlayed = $data['played'] === 1;
        $message = $wasPlayed ? 'Partido registrado correctamente.' : 'Partido programado correctamente.';
        flash('success', $message);
        redirect('/partidos/index.php');
    }

    public function saveResult(): void
    {
        $this->requireAdmin();
        $data = $this->validatedResultadoData();

        (new Partido($this->pdo))->recordResult(
            $data['matchId'],
            $data['localScore'],
            $data['visitorScore']
        );
        flash('success', 'Marcador registrado correctamente.');
        redirect('/partidos/resultado.php');
    }

    public function delete(): void
    {
        $this->requireAdmin();
        $id = $this->validatedMatchId();

        (new Partido($this->pdo))->delete($id);
        flash('success', 'Partido eliminado.');
        redirect('/partidos/index.php');
    }

    private function validatedPartidoData(): array
    {
        try {
            $data = (new StorePartidoRequest($_POST, $this->pdo))->validated();
        } catch (ValidationException $exception) {
            handle_validation($exception, '/partidos/index.php');
        }

        return $data;
    }

    private function schedulePartido(array $data): void
    {
        (new Partido($this->pdo))->schedule(
            $data['localTeamId'],
            $data['visitorTeamId'],
            $data['playedOn'],
            $data['playedAt'],
            $data['venue'],
            (bool) $data['played'],
            $data['localScore'],
            $data['visitorScore']
        );
    }

    private function validatedResultadoData(): array
    {
        try {
            $data = (new StoreResultadoRequest($_POST, $this->pdo))->validated();
        } catch (ValidationException $exception) {
            handle_validation($exception, '/partidos/resultado.php');
        }

        return $data;
    }

    private function validatedMatchId(): int
    {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            flash('error', 'El partido seleccionado no es válido.');
            redirect('/partidos/index.php');
        }

        return $id;
    }
}