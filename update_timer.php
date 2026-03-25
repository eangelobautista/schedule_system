<?php
include "db.php";

if (!isset($_POST['id']) || !isset($_POST['status'])) {
    exit("invalid");
}

$id = (int) $_POST['id'];
$status = trim($_POST['status']);
$seconds = isset($_POST['seconds']) ? (int) $_POST['seconds'] : 0;

if ($id <= 0) {
    exit("invalid");
}

if ($seconds < 0) {
    $seconds = 0;
}

if ($status === "running") {
    $startTimeUnix = time();

    $stmt = $conn->prepare("
        UPDATE review_schedule
        SET status = 'running',
            remaining_seconds = ?,
            start_time_unix = ?
        WHERE id = ?
    ");

    if (!$stmt) {
        exit("db_error");
    }

    $stmt->bind_param("iii", $seconds, $startTimeUnix, $id);

} elseif ($status === "stopped") {
    $startTimeUnix = 0;

    $stmt = $conn->prepare("
        UPDATE review_schedule
        SET status = 'stopped',
            remaining_seconds = ?,
            start_time_unix = ?
        WHERE id = ?
    ");

    if (!$stmt) {
        exit("db_error");
    }

    $stmt->bind_param("iii", $seconds, $startTimeUnix, $id);

} else {
    exit("invalid_status");
}

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error";
}

$stmt->close();
$conn->close();
?>