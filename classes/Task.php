<?php
declare(strict_types=1);

class Task
{
    public ?int $id;
    public string $title;
    public string $description;
    public string $createdDate;
    public ?string $dueDate;
    public int $completionPct;
    public int $idPriority;
    public int $idEnergy;
    public int $idContext;
    public int $idType;
    public int $idStatus;
    public array $tagIds = [];

    public function __construct(array $data = [])
    {
        $this->id            = isset($data['id']) && $data['id'] !== '' ? (int)$data['id'] : null;
        $this->title         = trim((string)($data['title'] ?? ''));
        $this->description   = trim((string)($data['description'] ?? ''));
        $this->createdDate   = (string)($data['createdDate'] ?? date('Y-m-d'));
        $this->dueDate       = !empty($data['dueDate']) ? (string)$data['dueDate'] : null;
        $this->completionPct = max(0, min(100, (int)($data['completionPct'] ?? 0)));
        $this->idPriority    = (int)($data['idPriority'] ?? 3);
        $this->idEnergy      = (int)($data['idEnergy'] ?? 2);
        $this->idContext     = (int)($data['idContext'] ?? 1);
        $this->idType        = (int)($data['idType'] ?? 1);
        $this->idStatus      = (int)($data['idStatus'] ?? 1);
        $this->tagIds        = array_map('intval', $data['tagIds'] ?? []);

        if ($this->idStatus === 3 && $this->completionPct < 100) {
            $this->completionPct = 100;
        }
    }

    public function validate(): array
    {
        $errors = [];
        if ($this->title === '' || mb_strlen($this->title) > 100) {
            $errors[] = 'Title is required and must be at most 100 characters.';
        }
        if ($this->createdDate === '') {
            $errors[] = 'Created date is required.';
        }
        if ($this->dueDate !== null && $this->dueDate < $this->createdDate) {
            $errors[] = 'Due date cannot be earlier than created date.';
        }
        if ($this->idPriority <= 0 || $this->idEnergy <= 0 || $this->idContext <= 0 || $this->idType <= 0 || $this->idStatus <= 0) {
            $errors[] = 'Please select valid Priority, Energy, Context, Task Type, and Status options.';
        }
        return $errors;
    }

    public function save(PDO $pdo): int
    {
        $pdo->beginTransaction();
        try {
            if ($this->id === null) {
                $sql = 'INSERT INTO Task
                        (title, description, createdDate, dueDate, completionPct, idPriority, idEnergy, idContext, idType, idStatus)
                        VALUES
                        (:title, :description, :createdDate, :dueDate, :completionPct, :idPriority, :idEnergy, :idContext, :idType, :idStatus)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':title'         => $this->title,
                    ':description'   => $this->description,
                    ':createdDate'   => $this->createdDate,
                    ':dueDate'       => $this->dueDate,
                    ':completionPct' => $this->completionPct,
                    ':idPriority'    => $this->idPriority,
                    ':idEnergy'      => $this->idEnergy,
                    ':idContext'     => $this->idContext,
                    ':idType'        => $this->idType,
                    ':idStatus'      => $this->idStatus,
                ]);
                $this->id = (int)$pdo->lastInsertId();
            } else {
                $sql = 'UPDATE Task SET
                        title = :title,
                        description = :description,
                        createdDate = :createdDate,
                        dueDate = :dueDate,
                        completionPct = :completionPct,
                        idPriority = :idPriority,
                        idEnergy = :idEnergy,
                        idContext = :idContext,
                        idType = :idType,
                        idStatus = :idStatus
                        WHERE id = :id';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':title'         => $this->title,
                    ':description'   => $this->description,
                    ':createdDate'   => $this->createdDate,
                    ':dueDate'       => $this->dueDate,
                    ':completionPct' => $this->completionPct,
                    ':idPriority'    => $this->idPriority,
                    ':idEnergy'      => $this->idEnergy,
                    ':idContext'     => $this->idContext,
                    ':idType'        => $this->idType,
                    ':idStatus'      => $this->idStatus,
                    ':id'            => $this->id,
                ]);
            }

            Tag::syncTaskTags($pdo, $this->id, $this->tagIds);
            $pdo->commit();
            return $this->id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM Task WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $task = new self($row);
        $task->tagIds = Tag::getTagIdsForTask($pdo, $id);
        return $task;
    }

    public static function updateStatus(PDO $pdo, int $taskId, int $newStatusId): bool
    {
        $pctSql = $newStatusId === 3 ? ', completionPct = 100' : '';
        $stmt = $pdo->prepare("UPDATE Task SET idStatus = :statusId {$pctSql} WHERE id = :id");
        return $stmt->execute([
            ':statusId' => $newStatusId,
            ':id'       => $taskId,
        ]);
    }

    public static function delete(PDO $pdo, int $taskId): bool
    {
        $stmt = $pdo->prepare('DELETE FROM Task WHERE id = :id');
        return $stmt->execute([':id' => $taskId]);
    }

    public static function getFiltered(PDO $pdo, array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $where[] = 't.idStatus = :status';
            $params[':status'] = (int)$filters['status'];
        }
        if (!empty($filters['priority']) && $filters['priority'] !== 'all') {
            $where[] = 't.idPriority = :priority';
            $params[':priority'] = (int)$filters['priority'];
        }
        if (!empty($filters['context']) && $filters['context'] !== 'all') {
            $where[] = 't.idContext = :context';
            $params[':context'] = (int)$filters['context'];
        }
        if (!empty($filters['tag']) && $filters['tag'] !== 'all') {
            $where[] = 'EXISTS (SELECT 1 FROM Task_Tag tt2 WHERE tt2.id = t.id AND tt2.idTag = :tag)';
            $params[':tag'] = (int)$filters['tag'];
        }
        if (!empty($filters['hideCompleted'])) {
            $where[] = 't.idStatus <> 3';
        }
        if (!empty($filters['dateFrom'])) {
            $where[] = 't.dueDate >= :dateFrom';
            $params[':dateFrom'] = $filters['dateFrom'];
        }
        if (!empty($filters['dateTo'])) {
            $where[] = 't.dueDate <= :dateTo';
            $params[':dateTo'] = $filters['dateTo'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT
                    t.id, t.title, t.description, t.createdDate, t.dueDate, t.updatedAt, t.completionPct,
                    t.idPriority, p.priorityLevel,
                    t.idEnergy, e.energyLevel,
                    t.idContext, c.context,
                    t.idType, ty.taskType,
                    t.idStatus, s.status,
                    GROUP_CONCAT(tg.tagName ORDER BY tg.tagName SEPARATOR ', ') AS tags
                FROM Task t
                JOIN Priority p ON t.idPriority = p.idPriority
                JOIN Energy e ON t.idEnergy = e.idEnergy
                JOIN Context c ON t.idContext = c.idContext
                JOIN Type ty ON t.idType = ty.idType
                JOIN Status s ON t.idStatus = s.idStatus
                LEFT JOIN Task_Tag tt ON t.id = tt.id
                LEFT JOIN Tag tg ON tt.idTag = tg.idTag
                {$whereSql}
                GROUP BY t.id
                ORDER BY t.idPriority ASC, t.dueDate ASC, t.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getChartStats(PDO $pdo, array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $where[] = 't.idStatus = :status';
            $params[':status'] = (int)$filters['status'];
        }
        if (!empty($filters['priority']) && $filters['priority'] !== 'all') {
            $where[] = 't.idPriority = :priority';
            $params[':priority'] = (int)$filters['priority'];
        }
        if (!empty($filters['context']) && $filters['context'] !== 'all') {
            $where[] = 't.idContext = :context';
            $params[':context'] = (int)$filters['context'];
        }
        if (!empty($filters['dateFrom'])) {
            $where[] = 't.dueDate >= :dateFrom';
            $params[':dateFrom'] = $filters['dateFrom'];
        }
        if (!empty($filters['dateTo'])) {
            $where[] = 't.dueDate <= :dateTo';
            $params[':dateTo'] = $filters['dateTo'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $queries = [
            'byStatus' => "SELECT s.status AS label, COUNT(t.id) AS total
                           FROM Status s
                           LEFT JOIN Task t ON s.idStatus = t.idStatus " . ($where ? 'AND ' . implode(' AND ', $where) : '') . "
                           GROUP BY s.idStatus, s.status ORDER BY s.idStatus",
            'byPriority' => "SELECT p.priorityLevel AS label, COUNT(t.id) AS total
                             FROM Priority p
                             LEFT JOIN Task t ON p.idPriority = t.idPriority " . ($where ? 'AND ' . implode(' AND ', $where) : '') . "
                             GROUP BY p.idPriority, p.priorityLevel ORDER BY p.idPriority",
            'byContext' => "SELECT c.context AS label, COUNT(t.id) AS total
                            FROM Context c
                            LEFT JOIN Task t ON c.idContext = t.idContext " . ($where ? 'AND ' . implode(' AND ', $where) : '') . "
                            GROUP BY c.idContext, c.context ORDER BY c.idContext",
            'byMonth' => "SELECT DATE_FORMAT(t.createdDate, '%Y-%m') AS label,
                                 COUNT(t.id) AS created_total,
                                 SUM(CASE WHEN t.idStatus = 3 THEN 1 ELSE 0 END) AS completed_total
                          FROM Task t
                          {$whereSql}
                          GROUP BY DATE_FORMAT(t.createdDate, '%Y-%m')
                          ORDER BY label ASC"
        ];

        $results = [];
        foreach ($queries as $key => $sql) {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results[$key] = $stmt->fetchAll();
        }
        return $results;
    }

    public static function getKpis(PDO $pdo): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_tasks,
                    SUM(CASE WHEN idStatus = 3 THEN 1 ELSE 0 END) AS completed_tasks,
                    SUM(CASE WHEN idStatus IN (1, 2) AND dueDate IS NOT NULL AND dueDate < CURDATE() THEN 1 ELSE 0 END) AS overdue_tasks,
                    SUM(CASE WHEN idStatus IN (1, 2) AND dueDate IS NOT NULL AND dueDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS upcoming_tasks,
                    ROUND(AVG(completionPct), 1) AS avg_completion
                FROM Task";
        $row = $pdo->query($sql)->fetch();
        $total = (int)($row['total_tasks'] ?? 0);
        $completed = (int)($row['completed_tasks'] ?? 0);
        $row['completion_rate'] = $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;
        return $row;
    }
}
