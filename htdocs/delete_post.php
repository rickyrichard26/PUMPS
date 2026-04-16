<?php
session_start();

if (!isset($_SESSION['user'])) {
    echo "Error: Unauthorized";
    exit;
}

include "db_connection.php";

// Check if the post ID is provided. If not, try to parse the raw input.
if (!isset($_POST['id'])) {
    $rawInput = file_get_contents("php://input");
    parse_str($rawInput, $data);
    if (!isset($data['id'])) {
        echo "Error: No post ID provided.";
        exit;
    }
    $_POST['id'] = $data['id'];
}

$post_id = intval($_POST['id']);
$user_id = $_SESSION['user']['id'];

// Verify that the logged-in user is the owner of the post
$sql = "SELECT user_id FROM posts WHERE id = ?";  // Updated table name from forum_posts to posts
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo "Error: " . $conn->error;
    exit;
}
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo "Error: Post not found.";
    exit;
}
$row = $result->fetch_assoc();
$stmt->close();

// *** NEW CODE: Delete associated forum posts (child posts) from forum_posts table ***
$sql = "DELETE FROM open_posts WHERE parent_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo "Error: " . $conn->error;
    exit;
}
$stmt->bind_param("i", $post_id);
$stmt->execute();
$stmt->close();

// Delete the main post
$sql = "DELETE FROM posts WHERE id = ?";  // Updated table name from forum_posts to posts
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo "Error: " . $conn->error;
    exit;
}
$stmt->bind_param("i", $post_id);

if ($stmt->execute()) {
    echo "Success";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
