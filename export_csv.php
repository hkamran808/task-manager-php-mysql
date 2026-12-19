<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Task.php';

$pdo = Database::getConnection();
$filters = $_SESSION['task_filters'] ?? [];
$tasks = Task::getFiltered($pdo, $filters);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="tasks_export_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'ID', 'Title', 'Description', 'Created Date', 'Due Date',
    'Priority', 'Energy', 'Context', 'Type', 'Status', 'Completion %', 'Tags'
]);

foreach ($tasks as $t) {
    fputcsv($output, [
        $t['id'],
        $t['title'],
        $t['description'],
        $t['createdDate'],
        $t['dueDate'] ?? '',
        $t['priorityLevel'],
        $t['energyLevel'],
        $t['context'],
        $t['taskType'],
        $t['status'],
        $t['completionPct'] . '%',
        $t['tags'] ?? '',
    ]);
}

fclose($output);
exit;