<?php
declare(strict_types=1);

class Priority
{
    public ?int $idPriority;
    public string $priorityLevel;

    public function __construct(?int $idPriority = null, string $priorityLevel = '')
    {
        $this->idPriority = $idPriority;
        $this->priorityLevel = $priorityLevel;
    }

    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idPriority, priorityLevel FROM Priority ORDER BY idPriority ASC');
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = new self((int)$row['idPriority'], $row['priorityLevel']);
        }
        return $items;
    }
}
