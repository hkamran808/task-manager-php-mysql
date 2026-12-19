<?php
declare(strict_types=1);

class TaskType
{
    public ?int $idType;
    public string $taskType;

    public function __construct(?int $idType = null, string $taskType = '')
    {
        $this->idType = $idType;
        $this->taskType = $taskType;
    }

    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idType, taskType FROM Type ORDER BY idType ASC');
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = new self((int)$row['idType'], $row['taskType']);
        }
        return $items;
    }
}
