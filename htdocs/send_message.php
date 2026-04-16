<?php
session_start();
include 'db_connection.php'; // Your database connection file

if (!isset($_SESSION['user'])) {
    die("Unauthorized");
}

$sender_id = $_SESSION['user']['id'];
$receiver_id = $_POST['receiver_id'];
$message = trim($_POST['message']);

if (!empty($message)) {
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
    if ($stmt->execute()) {
        echo "Message sent";
    } else {
        echo "Error sending message";
    }
}
?>