<?php
session_start();
include 'db_connection.php';

if (!isset($_SESSION['user'])) {
    die("Unauthorized");
}

$sender_id = $_SESSION['user']['id'];
$receiver_id = $_GET['receiver_id'];

$stmt = $conn->prepare("
    SELECT sender_id, message, sent_at FROM messages 
    WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) 
    ORDER BY sent_at ASC
");
$stmt->bind_param("iiii", $sender_id, $receiver_id, $receiver_id, $sender_id);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

echo json_encode($messages);
?>