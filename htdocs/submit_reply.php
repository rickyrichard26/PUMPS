<?php
include 'db_connection.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $post_id = $_POST['post_id'];
    $user_id = $_SESSION['user_id']; // Pastikan user login
    $reply_content = trim($_POST['reply_content']);

    if (!empty($reply_content)) {
        $stmt = $conn->prepare("INSERT INTO replies (post_id, user_id, reply_content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $post_id, $user_id, $reply_content);
        if ($stmt->execute()) {
            header("Location: index.php"); // Refresh halaman
        } else {
            echo "Error: " . $conn->error;
        }
    }
}
?>
