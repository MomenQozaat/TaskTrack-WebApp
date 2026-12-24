<?php

require_once __DIR__ . '/config/database.php';

$database = new Database();
$db = $database->connect();

// Escape output to prevent HTML injection
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Read search and filter values
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['Pending', 'In Progress', 'Completed'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// Build tasks query
$sql = "SELECT * FROM tasks WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (title LIKE :search OR description LIKE :search)";
    $params['search'] = "%$search%";
}

if ($statusFilter !== '') {
    $sql .= " AND status = :status";
    $params['status'] = $statusFilter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// Get statistics
$totalTasks = $db->query("SELECT COUNT(*) FROM tasks")->fetchColumn();

$pendingTasks = $db->query(
    "SELECT COUNT(*) FROM tasks WHERE status = 'Pending'"
)->fetchColumn();

$inProgressTasks = $db->query(
    "SELECT COUNT(*) FROM tasks WHERE status = 'In Progress'"
)->fetchColumn();

$completedTasks = $db->query(
    "SELECT COUNT(*) FROM tasks WHERE status = 'Completed'"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TaskTrack - Dashboard</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <div class="container">

        <!-- Sidebar -->
        <aside class="sidebar">

            <div class="logo">TaskTrack</div>

            <h3>Workspace</h3>

            <ul>
                <li class="active">
                    <a href="index.php" style="color:inherit;text-decoration:none;">
                        Dashboard
                    </a>
                </li>

                <li>
                    <a href="index.php?status=Pending" style="color:inherit;text-decoration:none;">
                        Pending Tasks
                    </a>
                </li>

                <li>
                    <a href="index.php?status=In%20Progress" style="color:inherit;text-decoration:none;">
                        In Progress
                    </a>
                </li>

                <li>
                    <a href="index.php?status=Completed" style="color:inherit;text-decoration:none;">
                        Completed
                    </a>
                </li>
            </ul>

        </aside>

        <!-- Main Content -->
        <main class="main-content">

            <header class="header">

                <div>
                    <h1>Dashboard</h1>
                    <p>Manage your tasks and stay organized.</p>
                </div>

                <a href="add_task.php" class="btn">
                    + Add New Task
                </a>

            </header>

            <!-- Statistics -->
            <section class="stats">

                <div class="stat-card">
                    <h3>Total Tasks</h3>
                    <div class="number">
                        <?= e($totalTasks) ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Pending Tasks</h3>
                    <div class="number">
                        <?= e($pendingTasks) ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>In Progress</h3>
                    <div class="number">
                        <?= e($inProgressTasks) ?>
                    </div>
                </div>

                <div class="stat-card">
                    <h3>Completed</h3>
                    <div class="number">
                        <?= e($completedTasks) ?>
                    </div>
                </div>

            </section>

            <!-- Tasks Section -->
            <section class="tasks-section">

                <h2>My Tasks</h2>

                <!-- Search Form -->
                <form method="GET" action="index.php" style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">

                    <input type="text" name="search" placeholder="Search tasks..." value="<?= e($search) ?>"
                        style="padding:12px;border:1px solid #cbd5e1;border-radius:8px;flex:1;min-width:180px;">

                    <?php if ($statusFilter !== ''): ?>
                        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                    <?php endif; ?>

                    <button type="submit" class="btn">
                        Search
                    </button>

                    <a href="index.php" class="btn btn-secondary">
                        Reset
                    </a>

                </form>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Due Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($tasks) > 0): ?>

                                <?php foreach ($tasks as $task): ?>

                                    <?php
                                    $statusClass = strtolower(
                                        str_replace(' ', '-', $task['status'])
                                    );

                                    $priorityClass = strtolower($task['priority']);
                                    ?>

                                    <tr>

                                        <td>
                                            <strong><?= e($task['title']) ?></strong>
                                        </td>

                                        <td>
                                            <span class="<?= e($priorityClass) ?>">
                                                <?= e($task['priority']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="badge <?= e($statusClass) ?>">
                                                <?= e($task['status']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= $task['due_date']
                                                ? e($task['due_date'])
                                                : 'No deadline' ?>
                                        </td>

                                        <td>
                                            <div class="actions">

                                                <a class="btn" href="edit_task.php?id=<?= e($task['id']) ?>">
                                                    Edit
                                                </a>
                                                <form method="POST" action="delete_task.php"
                                                    onsubmit="return confirm('Are you sure you want to delete this task?');">

                                                    <input type="hidden" name="id" value="<?= e($task['id']) ?>">

                                                    <button type="submit" class="btn btn-danger">
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5" class="empty-state">
                                        No tasks found. Add your first task!
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>

</body>

</html>