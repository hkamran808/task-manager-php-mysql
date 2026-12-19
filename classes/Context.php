<?php
declare(strict_types=1);

class Context
{
    public ?int $idContext;
    public string $context;

    public function __construct(?int $idContext = null, string $context = '')
    {
        $this->idContext = $idContext;
        $this->context = $context;
    }

    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idContext, context FROM Context ORDER BY idContext ASC');
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = new self((int)$row['idContext'], $row['context']);
        }
        return $items;
    }
}
