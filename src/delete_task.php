<?php

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Reject forged requests from other sites
csrf_verify();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid task ID.');
}

try {

    $database = new Database();
    $db = $database->connect();

    $stmt = $db->prepare("DELETE FROM tasks WHERE id = :id");
    $stmt->execute(['id' => $id]);

    header('Location: index.php');
    exit;

} catch (PDOException $exception) {

    error_log($exception->getMessage());
    http_response_code(500);
    exit('Unable to delete the task.');

}
