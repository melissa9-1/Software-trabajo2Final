<?php

declare(strict_types=1);

namespace Liga\Http\Requests;

use Liga\Support\ValidationException;

final class StoreResultadoRequest extends Request
{
    public function validated(): array
    {
        $matchId = $this->validatedMatchId();
        $localScore = $this->integer('local_score', 'El marcador local');
        $visitorScore = $this->integer('visitor_score', 'El marcador visitante');

        return compact('matchId', 'localScore', 'visitorScore');
    }

    private function validatedMatchId(): int
    {
        $matchId = $this->integer('match_id', 'El partido', 1);
        if (!$this->matchExists($matchId)) {
            throw new ValidationException('El partido seleccionado no existe.');
        }

        return $matchId;
    }

    private function matchExists(int $matchId): bool
    {
        $match = $this->pdo->prepare('SELECT 1 FROM partidos WHERE id = :id');
        $match->execute(['id' => $matchId]);

        return (bool) $match->fetchColumn();
    }
}