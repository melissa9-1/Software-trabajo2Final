<?php

declare(strict_types=1);

namespace Liga\Http\Controllers;

use Liga\Http\Requests\StoreJugadorRequest;
use Liga\Models\Equipo;
use Liga\Models\Jugador;
use Liga\Support\ValidationException;

final class JugadorController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $jugadorModel = new Jugador($this->pdo);
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
        $editingPlayer = $editId !== false && $editId > 0 ? $jugadorModel->find($editId) : null;
        $teamFilter = null;
        if (isset($_GET['team_id']) && $_GET['team_id'] !== '') {
            $teamFilter = filter_var($_GET['team_id'], FILTER_VALIDATE_INT);
            if ($teamFilter === false || $teamFilter < 1) {
                $teamFilter = null;
                flash('error', 'El equipo seleccionado para filtrar no es válido.');
            }
        }

        $this->render('jugadores/index', [
            'teams' => (new Equipo($this->pdo))->all(),
            'players' => $jugadorModel->all($teamFilter),
            'editingPlayer' => $editingPlayer,
            'teamFilter' => $teamFilter,
        ]);
    }

    public function save(): void
    {
        $this->requireAdmin();
        try {
            $validatedData = (new StoreJugadorRequest($_POST, $this->pdo))->validated();
        } catch (ValidationException $exception) {
            handle_validation($exception, '/jugadores/index.php');
        }

        (new Jugador($this->pdo))->save(
            $validatedData['id'],
            $validatedData['teamId'],
            $validatedData['name'],
            $validatedData['position'],
            $validatedData['number'],
            $validatedData['height'],
            $validatedData['birthDate']
        );
        flash('success', $validatedData['id'] === null ? 'Jugador agregado.' : 'Jugador actualizado.');
        redirect('/jugadores/index.php');
    }

    public function delete(): void
    {
        $this->requireAdmin();
        $playerId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($playerId === false || $playerId < 1) {
            flash('error', 'El jugador seleccionado no es válido.');
            redirect('/jugadores/index.php');
        }

        (new Jugador($this->pdo))->delete($playerId);
        flash('success', 'Jugador eliminado.');
        redirect('/jugadores/index.php');
    }
}
