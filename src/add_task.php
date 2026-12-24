<?php

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/config/database.php';

$database = new Database();
$db = $database->connect();

$error = '';

$title = '';
$description = '';
$priority = 'Medium';
$status = 'Pending';
$dueDate = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Reject forged requests from other sites
    csrf_verify();

    // Get form values
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $status = $_POST['status'] ?? 'Pending';
    $dueDate = $_POST['due_date'] ?? '';

    // Validate title (mb_strlen counts characters, so Arabic titles are measured correctly)
    if (!mb_check_encoding($title, 'UTF-8') || !mb_check_encoding($description, 'UTF-8')) {
        $error = 'Text must be valid UTF-8.';
    }

    elseif ($title === '' || mb_strlen($title, 'UTF-8') > 150) {
        $error = 'Title is required and must not exceed 150 characters.';
    }

    // Validate priority
    elseif (!in_array($priority, ['Low', 'Medium', 'High'], true)) {
        $error = 'Invalid priority selected.';
    }

    // Validate status
    elseif (!in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
        $error = 'Invalid status selected.';
    }

    // Validate due date
    elseif ($dueDate !== '') {

        $date = DateTime::createFromFormat('!Y-m-d', $dueDate);

        if (!$date || $date->format('Y-m-d') !== $dueDate) {
            $error = 'Invalid due date.';
        }
    }

    // Insert task
    if ($error === '') {

        try {

            $sql = "INSERT INTO tasks
                    (title, description, priority, status, due_date)
                    VALUES
                    (:title, :description, :priority, :status, :due_date)";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'priority' => $priority,
                'status' => $status,
                'due_date' => $dueDate !== '' ? $dueDate : null
            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $exception) {

            error_log($exception->getMessage());
            $error = 'Unable to save the task. Please try again.';

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add New Task - TaskTrack</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="container">

    <aside class="sidebar">

        <div class="logo">TaskTrack</div>

        <h3>Workspace</h3>

        <ul>
            <li>
                <a href="index.php" style="color:inherit;text-decoration:none;">
                    Dashboard
                </a>
            </li>

            <li class="active">Add New Task</li>
        </ul>

    </aside>

    <main class="main-content">

        <header class="header">

            <div>
                <h1>Add New Task</h1>
                <p>Create a new task and organize your work.</p>
            </div>

            <a href="index.php" class="btn btn-secondary">
                Back to Dashboard
            </a>

        </header>

        <section class="form-container">

            <h2 style="margin-bottom:25px;">Task Information</h2>

            <?php if ($error !== ''): ?>

                <div style="background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px;margin-bottom:20px;">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="add_task.php">

                <?= csrf_field() ?>

                <div class="form-group">

                    <label for="title">Task Title *</label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        maxlength="150"
                        value="<?= e($title) ?>"
                        placeholder="Enter task title"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="description">Description</label>

                    <textarea
                        id="description"
                        name="description"
                        placeholder="Describe your task..."
                    ><?= e($description) ?></textarea>

                </div>

                <div class="form-group">

                    <label for="priority">Priority</label>

                    <select id="priority" name="priority">

                        <option value="Low" <?= $priority === 'Low' ? 'selected' : '' ?>>
                            Low
                        </option>

                        <option value="Medium" <?= $priority === 'Medium' ? 'selected' : '' ?>>
                            Medium
                        </option>

                        <option value="High" <?= $priority === 'High' ? 'selected' : '' ?>>
                            High
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="status">Status</label>

                    <select id="status" name="status">

                        <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>
                            Pending
                        </option>

                        <option value="In Progress" <?= $status === 'In Progress' ? 'selected' : '' ?>>
                            In Progress
                        </option>

                        <option value="Completed" <?= $status === 'Completed' ? 'selected' : '' ?>>
                            Completed
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="due_date">Due Date</label>

                    <input
                        type="date"
                        id="due_date"
                        name="due_date"
                        value="<?= e($dueDate) ?>"
                    >

                </div>

                <button type="submit" class="btn">
                    Save Task
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
