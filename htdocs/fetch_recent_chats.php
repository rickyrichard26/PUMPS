<?php
session_start();

require 'db_connection.php';

header('Content-Type: application/json'); // Ensure JSON output

if (!isset($_SESSION['user']['id'])) {
    echo json_encode(["error" => "User not logged in"]);
    exit;
}

$user_id = $_SESSION['user']['id'];
$sql = "SELECT u.id AS user_id, u.fullname, 
        (
            SELECT message FROM messages 
            WHERE (sender_id = u.id AND receiver_id = ?) 
               OR (sender_id = ? AND receiver_id = u.id) 
            ORDER BY sent_at DESC LIMIT 1
        ) AS last_message,
        (
            SELECT sent_at FROM messages 
            WHERE (sender_id = u.id AND receiver_id = ?) 
               OR (sender_id = ? AND receiver_id = u.id) 
            ORDER BY sent_at DESC LIMIT 1
        ) AS last_sent_at,
        (
            SELECT COUNT(*) FROM messages 
            WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0
        ) AS unread_count
        FROM users u 
        WHERE u.id != ? 
        AND EXISTS (
            SELECT 1 FROM messages 
            WHERE (sender_id = u.id AND receiver_id = ?) 
               OR (sender_id = ? AND receiver_id = u.id)
        )
        ORDER BY last_sent_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiiiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$chats = [];

while ($row = $result->fetch_assoc()) {
    $chats[] = $row;
}

echo json_encode($chats);

?>