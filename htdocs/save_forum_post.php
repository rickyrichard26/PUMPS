<?php
include 'db_connection.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user'])) {
    die("Unauthorized");
}

$user_id = $_SESSION['user']['id'];
$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
$parent_id = $_POST['parent_id'];
$font_size = $_POST['font_size'];
$content = $_POST['content'];
$image = '';

if (!empty($_FILES['image']['name'])) {
    $target_dir = "uploads/";
    $image = $target_dir . basename($_FILES["image"]["name"]);
    move_uploaded_file($_FILES["image"]["tmp_name"], $image);
}

// **Jika post_id ada, lakukan update**
if ($post_id > 0) {
    $stmt = $conn->prepare("UPDATE open_posts SET content = ?, font_size = ?, image = ? WHERE id = ?");
    $stmt->bind_param("sisi", $content, $font_size, $image, $post_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Post updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update post.";
    }
    $stmt->close();
} else {
    // **Jika post_id kosong, buat postingan baru**
    $stmt = $conn->prepare("INSERT INTO open_posts (user_id, content, font_size, image, parent_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isisi", $user_id, $content, $font_size, $image, $parent_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Post created successfully!";
    } else {
        $_SESSION['error'] = "Failed to create post.";
    }
    $stmt->close();
}

header("Location: open.php");
exit();
?>
