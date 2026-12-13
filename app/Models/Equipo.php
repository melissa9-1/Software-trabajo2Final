<?php

declare(strict_types=1);

namespace Liga\Models;

final class Equipo extends Model
{
    public function all(): array
    {
        return $this->fetchAll(
            'SELECT ' . $this->selectColumns() . ' FROM equipos ORDER BY nombre ASC'
        );
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM equipos')->fetchColumn();
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT ' . $this->selectColumns() . ' FROM equipos WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public function save(
        ?int $id,
        string $name,
        string $city,
        ?string $logoUrl = null,
        ?string $coach = null,
        ?int $foundedYear = null
    ): void
    {
        $parameters = $this->teamParameters($name, $city, $logoUrl, $coach, $foundedYear);

        if ($id === null) {
            $this->insertEquipo($parameters);
            return;
        }

        $this->updateEquipo($id, $parameters);
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM equipos WHERE id = :id', ['id' => $id]);
    }

    private function selectColumns(): string
    {
        return 'id, nombre AS name, ciudad AS city, url_logo AS logo_url,
                    entrenador AS coach, anio_fundacion AS founded_year';
    }

    private function teamParameters(
        string $name,
        string $city,
        ?string $logoUrl,
        ?string $coach,
        ?int $foundedYear
    ): array {
        return [
            'name' => $name,
            'city' => $city,
            'logo_url' => $logoUrl,
            'coach' => $coach,
            'founded_year' => $foundedYear,
        ];
    }

    private function insertEquipo(array $parameters): void
    {
        $this->run(
            'INSERT INTO equipos (nombre, ciudad, url_logo, entrenador, anio_fundacion)
             VALUES (:name, :city, :logo_url, :coach, :founded_year)',
            $parameters
        );
    }

    private function updateEquipo(int $id, array $parameters): void
    {
        $this->run(
            'UPDATE equipos
             SET nombre = :name, ciudad = :city, url_logo = :logo_url,
                 entrenador = :coach, anio_fundacion = :founded_year
             WHERE id = :id',
            $parameters + ['id' => $id]
        );
    }
}