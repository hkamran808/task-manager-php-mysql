<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Priority.php';
require_once __DIR__ . '/classes/Energy.php';
require_once __DIR__ . '/classes/Context.php';
require_once __DIR__ . '/classes/TaskType.php';
require_once __DIR__ . '/classes/Status.php';
require_once __DIR__ . '/classes/Tag.php';
require_once __DIR__ . '/classes/Task.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$pdo = Database::getConnection();

$priorities = Priority::getAll($pdo);
$energies   = Energy::getAll($pdo);
$contexts   = Context::getAll($pdo);
$types      = TaskType::getAll($pdo);
$statuses   = Status::getAll($pdo);
$tags       = Tag::getAll($pdo);

$errors = [];
$editingTask = null;

if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $editingTask = Task::findById($pdo, (int)$_GET['edit']);
    if (!$editingTask) {
        $_SESSION['flash_error'] = 'Requested task was not found.';
        header('Location: summary.php');
        exit;
    }
}

$formData = [
    'id'            => $editingTask?->id ?? '',
    'title'         => $editingTask?->title ?? '',
    'description'   => $editingTask?->description ?? '',
    'createdDate'   => $editingTask?->createdDate ?? date('Y-m-d'),
    'dueDate'       => $editingTask?->dueDate ?? '',
    'completionPct' => $editingTask?->completionPct ?? 0,
    'idPriority'    => $editingTask?->idPriority ?? 3,
    'idEnergy'      => $editingTask?->idEnergy ?? 2,
    'idContext'     => $editingTask?->idContext ?? 1,
    'idType'        => $editingTask?->idType ?? 1,
    'idStatus'      => $editingTask?->idStatus ?? 1,
    'tagIds'        => $editingTask?->tagIds ?? [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errors[] = 'Invalid session security token. Please reload the page and try again.';
    } else {
        $selectedTagIds = array_map('intval', $_POST['tagIds'] ?? []);

        $newTagRaw = trim((string)($_POST['newTag'] ?? ''));
        if ($newTagRaw !== '') {
            foreach (explode(',', $newTagRaw) as $tagPart) {
                $cleanTag = trim($tagPart);
                if ($cleanTag !== '' && mb_strlen($cleanTag) <= 30) {
                    $selectedTagIds[] = Tag::createIfNotExists($pdo, $cleanTag);
                }
            }
            $selectedTagIds = array_values(array_unique($selectedTagIds));
        }

        $formData = [
            'id'            => $_POST['id'] ?? '',
            'title'         => $_POST['title'] ?? '',
            'description'   => $_POST['description'] ?? '',
            'createdDate'   => $_POST['createdDate'] ?? date('Y-m-d'),
            'dueDate'       => $_POST['dueDate'] ?? '',
            'completionPct' => $_POST['completionPct'] ?? 0,
            'idPriority'    => $_POST['idPriority'] ?? 0,
            'idEnergy'      => $_POST['idEnergy'] ?? 0,
            'idContext'     => $_POST['idContext'] ?? 0,
            'idType'        => $_POST['idType'] ?? 0,
            'idStatus'      => $_POST['idStatus'] ?? 1,
            'tagIds'        => $selectedTagIds,
        ];

        $task = new Task($formData);
        $errors = $task->validate();

        if (empty($errors)) {
            $savedId = $task->save($pdo);
            $_SESSION['flash_success'] = $formData['id'] !== ''
                ? "Task #{$savedId} (\"{$task->title}\") updated successfully."
                : "Task #{$savedId} (\"{$task->title}\") created successfully.";
            header('Location: summary.php');
            exit;
        }
    }
}

$totalTasksCount = (int)$pdo->query('SELECT COUNT(*) FROM Task')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $formData['id'] !== '' ? 'Edit Task' : 'New Task' ?> - My To-Do List</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="header-inner">
            <div>
                <h1>My To-Do List</h1>
                <p>PHP &amp; MySQL Back-End Task Manager</p>
            </div>
            <nav class="top-nav" aria-label="Main Navigation">
                <a href="index.php" class="nav-link active">+ New Task</a>
                <a href="summary.php" class="nav-link">Dashboard &amp; Analytics (<?= $totalTasksCount ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container container-narrow">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Please fix the following errors:</strong>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="card">
            <h2><?= $formData['id'] !== '' ? 'Edit Task #' . e((string)$formData['id']) : 'Create a New Task' ?></h2>

            <form action="index.php<?= $formData['id'] !== '' ? '?edit=' . e((string)$formData['id']) : '' ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="id" value="<?= e((string)$formData['id']) ?>">

                <div class="form-group">
                    <label for="title" class="required">Title</label>
                    <input type="text" id="title" name="title" maxlength="100" required
                           placeholder="Enter task title" value="<?= e((string)$formData['title']) ?>">
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"
                              placeholder="Enter task details"><?= e((string)$formData['description']) ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="createdDate" class="required">Created Date</label>
                        <input type="date" id="createdDate" name="createdDate" required
                               value="<?= e((string)$formData['createdDate']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="dueDate">Due Date (Optional)</label>
                        <input type="date" id="dueDate" name="dueDate"
                               value="<?= e((string)$formData['dueDate']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="completionPct">Completion (%)</label>
                        <input type="number" id="completionPct" name="completionPct" min="0" max="100" step="5"
                               value="<?= e((string)$formData['completionPct']) ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="idPriority" class="required">Priority</label>
                        <select id="idPriority" name="idPriority" required>
                            <?php foreach ($priorities as $p): ?>
                                <option value="<?= $p->idPriority ?>" <?= (int)$formData['idPriority'] === $p->idPriority ? 'selected' : '' ?>>
                                    <?= e($p->priorityLevel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="idEnergy" class="required">Energy Level</label>
                        <select id="idEnergy" name="idEnergy" required>
                            <?php foreach ($energies as $en): ?>
                                <option value="<?= $en->idEnergy ?>" <?= (int)$formData['idEnergy'] === $en->idEnergy ? 'selected' : '' ?>>
                                    <?= e($en->energyLevel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="idContext" class="required">Context (Category)</label>
                        <select id="idContext" name="idContext" required>
                            <?php foreach ($contexts as $ctx): ?>
                                <option value="<?= $ctx->idContext ?>" <?= (int)$formData['idContext'] === $ctx->idContext ? 'selected' : '' ?>>
                                    <?= e($ctx->context) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="idType" class="required">Task Type</label>
                        <select id="idType" name="idType" required>
                            <?php foreach ($types as $tp): ?>
                                <option value="<?= $tp->idType ?>" <?= (int)$formData['idType'] === $tp->idType ? 'selected' : '' ?>>
                                    <?= e($tp->taskType) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="idStatus" class="required">Status</label>
                        <select id="idStatus" name="idStatus" required>
                            <?php foreach ($statuses as $st): ?>
                                <option value="<?= $st->idStatus ?>" <?= (int)$formData['idStatus'] === $st->idStatus ? 'selected' : '' ?>>
                                    <?= e($st->status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Tags (Many-to-Many)</label>
                    <div class="tag-checkbox-grid">
                        <?php foreach ($tags as $tg): ?>
                            <label class="tag-pill-option">
                                <input type="checkbox" name="tagIds[]" value="<?= $tg->idTag ?>"
                                    <?= in_array($tg->idTag, $formData['tagIds'], true) ? 'checked' : '' ?>>
                                <?= e($tg->tagName) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="newTag">Add New Tags (optional, comma-separated)</label>
                    <input type="text" id="newTag" name="newTag" placeholder="e.g. Exam, Backend-PW, Final">
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn">
                        <?= $formData['id'] !== '' ? 'Update Task' : 'Save Task' ?>
                    </button>
                    <a href="summary.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            </form>
        </section>
    </main>

    <footer>
        <p>Created by Kamran Huseynli &bull; Back-End Web Development Project (PHP &amp; MySQL)</p>
    </footer>
</body>
</html>