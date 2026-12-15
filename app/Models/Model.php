<?php

declare(strict_types=1);

namespace Liga\Models;

use PDO;
use PDOStatement;

abstract class Model
{
    public function __construct(protected PDO $pdo)
    {
    }

    protected function fetchAll(string $sql, array $parameters = []): array
    {
        return $this->execute($sql, $parameters)->fetchAll();
    }

    protected function fetchOne(string $sql, array $parameters = []): ?array
    {
        $result = $this->execute($sql, $parameters)->fetch();
        return $result === false ? null : $result;
    }

    protected function run(string $sql, array $parameters = []): void
    {
        $this->execute($sql, $parameters);
    }

    private function execute(string $sql, array $parameters): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }
}