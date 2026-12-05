<?php
// update_participant_type.php

session_start();
require 'db_config.php';

if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $participant_type = $_POST['participant_type'];

    // Update the participant type in the database
    $stmt = $conn2->prepare("UPDATE registrations SET participant_type = ? WHERE id = ?");
    $stmt->bind_param("si", $participant_type, $id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating record: ' . $stmt->error]);
    }
    $stmt->close();
}

$conn2->close();
?>