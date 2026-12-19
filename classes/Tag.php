<?php
declare(strict_types=1);

class Tag
{
    public ?int $idTag;
    public string $tagName;

    public function __construct(?int $idTag = null, string $tagName = '')
    {
        $this->idTag = $idTag;
        $this->tagName = $tagName;
    }

    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idTag, tagName FROM Tag ORDER BY tagName ASC');
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = new self((int)$row['idTag'], $row['tagName']);
        }
        return $items;
    }

    public static function createIfNotExists(PDO $pdo, string $tagName): int
    {
        $clean = trim($tagName);
        $stmt = $pdo->prepare('SELECT idTag FROM Tag WHERE tagName = :name');
        $stmt->execute([':name' => $clean]);
        $existing = $stmt->fetchColumn();

        if ($existing !== false) {
            return (int)$existing;
        }

        $insert = $pdo->prepare('INSERT INTO Tag (tagName) VALUES (:name)');
        $insert->execute([':name' => $clean]);
        return (int)$pdo->lastInsertId();
    }

    public static function getTagIdsForTask(PDO $pdo, int $taskId): array
    {
        $stmt = $pdo->prepare('SELECT idTag FROM Task_Tag WHERE id = :taskId');
        $stmt->execute([':taskId' => $taskId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function syncTaskTags(PDO $pdo, int $taskId, array $tagIds): void
    {
        $del = $pdo->prepare('DELETE FROM Task_Tag WHERE id = :taskId');
        $del->execute([':taskId' => $taskId]);

        if (empty($tagIds)) {
            return;
        }

        $ins = $pdo->prepare('INSERT IGNORE INTO Task_Tag (id, idTag) VALUES (:taskId, :tagId)');
        foreach ($tagIds as $tagId) {
            $ins->execute([
                ':taskId' => $taskId,
                ':tagId'  => (int)$tagId,
            ]);
        }
    }
}
