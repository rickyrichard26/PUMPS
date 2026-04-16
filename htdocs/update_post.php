<?php
session_start();

if (!isset($_SESSION['user'])) {
    die("User not logged in.");
}

$servername = 'sql204.iceiy.com';  
$dbname = 'icei_38440980_user_management';  
$username = 'icei_38440980';  
$password = 'VwdRGXO64ubW';
try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}

$postId = $_POST['postId'];
$postTitle = $_POST['postTitle'];
$postContent = $_POST['postContent'];
$postFontSize = $_POST['postFontSize'];
$userId = $_SESSION['user']['id'];

try {
    // Check if the post belongs to the logged-in user
    $stmt = $conn->prepare("SELECT id FROM posts WHERE id = :postId");
    $stmt->bindParam(':postId', $postId);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        die("You do not have permission to edit this post.");
    }

    // Update the post
    $stmt = $conn->prepare("UPDATE posts SET title = :title, content = :content, font_size = :fontSize WHERE id = :postId");
    $stmt->bindParam(':title', $postTitle);
    $stmt->bindParam(':content', $postContent);
    $stmt->bindParam(':fontSize', $postFontSize);
    $stmt->bindParam(':postId', $postId);
    $stmt->execute();

    echo "Post updated successfully!";
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>