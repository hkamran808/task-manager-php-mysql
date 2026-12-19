<?php
declare(strict_types=1);

class Status
{
    public ?int $idStatus;
    public string $status;

    public function __construct(?int $idStatus = null, string $status = '')
    {
        $this->idStatus = $idStatus;
        $this->status = $status;
    }

    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idStatus, status FROM Status ORDER BY idStatus ASC');
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = new self((int)$row['idStatus'], $row['status']);
        }
        return $items;
    }

    public static function getCountsByStatus(PDO $pdo): array
    {
        $sql = 'SELECT s.idStatus, s.status, COUNT(t.id) AS total
                FROM Status s
                LEFT JOIN Task t ON s.idStatus = t.idStatus
                GROUP BY s.idStatus, s.status
                ORDER BY s.idStatus ASC';
        return $pdo->query($sql)->fetchAll();
    }
}
