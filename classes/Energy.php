<?php
declare(strict_types=1);

class Energy
{
    public ?int $idEnergy;
    public string $energyLevel;

    public function __construct(?int $idEnergy = null, string $energyLevel = '')
    {
        $this->idEnergy = $idEnergy;
        $this->energyLevel = $energyLevel;
    }

    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idEnergy, energyLevel FROM Energy ORDER BY idEnergy ASC');
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = new self((int)$row['idEnergy'], $row['energyLevel']);
        }
        return $items;
    }
}
