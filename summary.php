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

// Handle POST actions (inline status change or task deletion)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['flash_error'] = 'Invalid session token.';
        header('Location: summary.php');
        exit;
    }

    $action = (string)($_POST['action'] ?? '');
    $taskId = (int)($_POST['task_id'] ?? 0);

    if ($action === 'update_status' && $taskId > 0) {
        $newStatusId = (int)($_POST['status_id'] ?? 0);
        if ($newStatusId > 0) {
            Task::updateStatus($pdo, $taskId, $newStatusId);
            $_SESSION['flash_success'] = "Status updated for Task #{$taskId}.";
        }
    } elseif ($action === 'delete_task' && $taskId > 0) {
        Task::delete($pdo, $taskId);
        $_SESSION['flash_success'] = "Task #{$taskId} deleted.";
    }

    header('Location: summary.php');
    exit;
}

// Manage filter state via $_GET and $_SESSION
if (isset($_GET['reset'])) {
    unset($_SESSION['task_filters']);
    header('Location: summary.php');
    exit;
}

if (isset($_GET['filter_submitted'])) {
    $_SESSION['task_filters'] = [
        'status'        => $_GET['status'] ?? 'all',
        'priority'      => $_GET['priority'] ?? 'all',
        'context'       => $_GET['context'] ?? 'all',
        'tag'           => $_GET['tag'] ?? 'all',
        'dateFrom'      => $_GET['dateFrom'] ?? '',
        'dateTo'        => $_GET['dateTo'] ?? '',
        'hideCompleted' => isset($_GET['hideCompleted']) ? 1 : 0,
    ];
}

$filters = $_SESSION['task_filters'] ?? [
    'status'        => 'all',
    'priority'      => 'all',
    'context'       => 'all',
    'tag'           => 'all',
    'dateFrom'      => '',
    'dateTo'        => '',
    'hideCompleted' => 0,
];

$priorities   = Priority::getAll($pdo);
$contexts     = Context::getAll($pdo);
$statuses     = Status::getAll($pdo);
$tags         = Tag::getAll($pdo);
$statusCounts = Status::getCountsByStatus($pdo);
$kpis         = Task::getKpis($pdo);
$tasks        = Task::getFiltered($pdo, $filters);
$chartStats   = Task::getChartStats($pdo, $filters);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Summary &amp; Analytics Dashboard</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="header-inner">
            <div>
                <h1>Task Summary &amp; Analytics</h1>
                <p>Interactive Dashboard, SQL Filtering &amp; Statistical Reporting</p>
            </div>
            <nav class="top-nav" aria-label="Main Navigation">
                <a href="index.php" class="nav-link">+ New Task</a>
                <a href="summary.php" class="nav-link active">Dashboard &amp; Analytics</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success" role="status"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-danger" role="alert"><?= e($flashError) ?></div>
        <?php endif; ?>

        <!-- KPI & Status Summary Cards -->
        <section class="kpi-grid" aria-label="Task Key Performance Indicators">
            <div class="kpi-card">
                <div class="kpi-label">Total Tasks</div>
                <div class="kpi-value"><?= (int)$kpis['total_tasks'] ?></div>
            </div>
            <?php foreach ($statusCounts as $sc): ?>
                <div class="kpi-card <?= (int)$sc['idStatus'] === 3 ? 'kpi-success' : ((int)$sc['idStatus'] === 2 ? 'kpi-info' : '') ?>">
                    <div class="kpi-label"><?= e($sc['status']) ?></div>
                    <div class="kpi-value"><?= (int)$sc['total'] ?></div>
                </div>
            <?php endforeach; ?>
            <div class="kpi-card kpi-danger">
                <div class="kpi-label">Overdue Tasks</div>
                <div class="kpi-value"><?= (int)$kpis['overdue_tasks'] ?></div>
            </div>
            <div class="kpi-card kpi-warning">
                <div class="kpi-label">Due Next 7 Days</div>
                <div class="kpi-value"><?= (int)$kpis['upcoming_tasks'] ?></div>
            </div>
            <div class="kpi-card kpi-success">
                <div class="kpi-label">Completion Rate</div>
                <div class="kpi-value"><?= e((string)$kpis['completion_rate']) ?>%</div>
            </div>
        </section>

        <!-- Filtering & Task Table -->
        <section class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
                <h2 style="margin:0;">Filtered Tasks (<?= count($tasks) ?>)</h2>
                <div class="btn-group action-bar">
                    <a href="index.php" class="btn">+ Add New Task</a>
                    <a href="export_csv.php" class="btn btn-success">Export CSV</a>
                    <button type="button" onclick="window.print()" class="btn btn-secondary">Print Report</button>
                </div>
            </div>

            <form method="get" action="summary.php" class="filter-form">
                <input type="hidden" name="filter_submitted" value="1">

                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="all">All Statuses</option>
                        <?php foreach ($statuses as $st): ?>
                            <option value="<?= $st->idStatus ?>" <?= (string)$filters['status'] === (string)$st->idStatus ? 'selected' : '' ?>>
                                <?= e($st->status) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="priority">Priority</label>
                    <select id="priority" name="priority">
                        <option value="all">All Priorities</option>
                        <?php foreach ($priorities as $p): ?>
                            <option value="<?= $p->idPriority ?>" <?= (string)$filters['priority'] === (string)$p->idPriority ? 'selected' : '' ?>>
                                <?= e($p->priorityLevel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="context">Context</label>
                    <select id="context" name="context">
                        <option value="all">All Contexts</option>
                        <?php foreach ($contexts as $ctx): ?>
                            <option value="<?= $ctx->idContext ?>" <?= (string)$filters['context'] === (string)$ctx->idContext ? 'selected' : '' ?>>
                                <?= e($ctx->context) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="tag">Tag (Many-to-Many)</label>
                    <select id="tag" name="tag">
                        <option value="all">All Tags</option>
                        <?php foreach ($tags as $tg): ?>
                            <option value="<?= $tg->idTag ?>" <?= (string)$filters['tag'] === (string)$tg->idTag ? 'selected' : '' ?>>
                                <?= e($tg->tagName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="dateFrom">Due From</label>
                    <input type="date" id="dateFrom" name="dateFrom" value="<?= e((string)$filters['dateFrom']) ?>">
                </div>

                <div>
                    <label for="dateTo">Due To</label>
                    <input type="date" id="dateTo" name="dateTo" value="<?= e((string)$filters['dateTo']) ?>">
                </div>

                <div class="checkbox-inline">
                    <input type="checkbox" id="hideCompleted" name="hideCompleted" value="1"
                        <?= !empty($filters['hideCompleted']) ? 'checked' : '' ?>>
                    <label for="hideCompleted" style="margin:0;">Hide Completed</label>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn">Apply Filters</button>
                    <a href="summary.php?reset=1" class="btn btn-secondary">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table id="taskTable" class="task-table display">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title &amp; Description</th>
                            <th>Dates</th>
                            <th>Priority</th>
                            <th>Context &amp; Energy</th>
                            <th>Type</th>
                            <th>Tags</th>
                            <th>Progress</th>
                            <th>Update Status</th>
                            <th class="row-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tasks as $t): ?>
                            <?php
                                $isCompleted = ((int)$t['idStatus'] === 3);
                                $isOverdue = (!$isCompleted && (int)$t['idStatus'] !== 4 && !empty($t['dueDate']) && $t['dueDate'] < $today);
                            ?>
                            <tr class="<?= $isCompleted ? 'task-completed' : '' ?>">
                                <td><?= (int)$t['id'] ?></td>
                                <td>
                                    <strong><?= e($t['title']) ?></strong>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge-overdue">Overdue</span>
                                    <?php endif; ?>
                                    <?php if (!empty($t['description'])): ?>
                                        <div style="color:#555; font-size:0.86rem; margin-top:0.2rem;">
                                            <?= e($t['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><small>Created:</small> <?= e($t['createdDate']) ?></div>
                                    <div><small>Due:</small> <?= $t['dueDate'] ? e($t['dueDate']) : '<em>None</em>' ?></div>
                                </td>
                                <td class="priority-<?= (int)$t['idPriority'] ?>">
                                    <?= e($t['priorityLevel']) ?>
                                </td>
                                <td>
                                    <div><strong><?= e($t['context']) ?></strong></div>
                                    <div style="font-size:0.84rem; color:#555;"><?= e($t['energyLevel']) ?></div>
                                </td>
                                <td><?= e($t['taskType']) ?></td>
                                <td>
                                    <?php if (!empty($t['tags'])): ?>
                                        <?php foreach (explode(', ', $t['tags']) as $tagLabel): ?>
                                            <span class="badge-tag"><?= e($tagLabel) ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span style="color:#999;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="progress-bar-wrap">
                                        <div class="progress-bar-fill" style="width: <?= (int)$t['completionPct'] ?>%;"></div>
                                    </div>
                                    <div class="progress-bar-text"><?= (int)$t['completionPct'] ?>%</div>
                                </td>
                                <td>
                                    <div class="status-buttons">
                                        <?php foreach ($statuses as $st): ?>
                                            <?php $isActive = ((int)$t['idStatus'] === $st->idStatus); ?>
                                            <form method="post" action="summary.php" style="margin:0;">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                                                <input type="hidden" name="status_id" value="<?= $st->idStatus ?>">
                                                <button type="submit"
                                                        class="status-btn status-<?= $st->idStatus ?> <?= $isActive ? 'status-active' : '' ?>"
                                                        <?= $isActive ? 'disabled' : '' ?>>
                                                    <?= e($st->status) ?>
                                                </button>
                                            </form>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="row-actions">
                                    <div style="display:flex; flex-direction:column; gap:0.35rem;">
                                        <a href="index.php?edit=<?= (int)$t['id'] ?>" class="btn btn-info btn-sm">Edit</a>
                                        <form method="post" action="summary.php" style="margin:0;"
                                              onsubmit="return confirm('Delete Task #<?= (int)$t['id'] ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="delete_task">
                                            <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" style="width:100%;">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Statistical Charts (Chart.js fed by PHP/SQL Aggregations) -->
        <section class="card">
            <h2>Statistical Reports &amp; Productivity Indicators</h2>
            <div class="charts-grid">
                <div class="chart-box">
                    <h3>Tasks by Status</h3>
                    <div class="chart-canvas-wrap">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

                <div class="chart-box">
                    <h3>Tasks by Priority</h3>
                    <div class="chart-canvas-wrap">
                        <canvas id="priorityChart"></canvas>
                    </div>
                </div>

                <div class="chart-box">
                    <h3>Tasks by Context (Category)</h3>
                    <div class="chart-canvas-wrap">
                        <canvas id="contextChart"></canvas>
                    </div>
                </div>

                <div class="chart-box">
                    <h3>Monthly Created vs. Completed</h3>
                    <div class="chart-canvas-wrap">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <p>Created by Kamran Huseynli &bull; Back-End Web Development Project (PHP &amp; MySQL)</p>
    </footer>

    <script>
        window.CHART_DATA = <?= json_encode($chartStats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="assets/js/dashboard.js"></script>
</body>
</html>