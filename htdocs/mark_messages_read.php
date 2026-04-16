<?php
session_start();
require 'db_connection.php';

$user_id = $_SESSION['user']['id'];
$chat_partner_id = $_POST['chat_partner_id']; // ID of the other user

$sql = "UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $chat_partner_id, $user_id);
$stmt->execute();

echo json_encode(["success" => true]);
?>