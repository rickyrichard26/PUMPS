<?php
session_start();

$servername = 'sql204.iceiy.com';  
$dbname = 'icei_38440980_user_management';  
$username = 'icei_38440980';  
$password = 'VwdRGXO64ubW'; 

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set timezone to match PHP and MySQL
    $conn->exec("SET time_zone = '+00:00';");
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}

// Rate limiting: Sellers (role = '2') can only post once every 20 minutes
$userId = $_SESSION['user']['id'];
try {
    // Fetch user role
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $userRole = $stmt->fetchColumn();

    if ($userRole === '2') {
        // Get time difference in seconds between now and their most recent post
        $stmt = $conn->prepare(
            "SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS sec_diff
             FROM posts
             WHERE user_id = :user_id
             ORDER BY created_at DESC
             LIMIT 1"
        );
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        $diff = $stmt->fetchColumn(); // Keep as NULL if no previous posts

        // Only check if user has previous posts (diff is not NULL)
        if ($diff !== false && $diff < 20 * 60) {
            $remaining = 20 * 60 - $diff;
            $minutes   = floor($remaining / 60);
            $seconds   = $remaining % 60;
            die("Please wait {$minutes} minute(s) and {$seconds} second(s) before posting again.");
        }
    }
} catch (PDOException $e) {
    error_log("Rate limit check error: " . $e->getMessage());
}

// Process post data
$postTitle    = $_POST['postTitle'] ?? '';
$postContent  = $_POST['postContent'] ?? '';
$postFontSize = $_POST['postFontSize'] ?? 16;
$tagsJson     = $_POST['tags'] ?? '[]';

// Validate required fields
if (empty($postTitle) || empty($postContent)) {
    die("Title and content are required fields");
}

try {
    // Convert JSON tags to string
    $tagsArray = json_decode($tagsJson, true) ?? [];
    $tagsString = implode(',', array_slice($tagsArray, 0, 5)); // Limit to 5 tags

    // Insert post
    $stmt = $conn->prepare("INSERT INTO posts (user_id, title, content, font_size, tags) VALUES (:user_id, :title, :content, :font_size, :tags)");
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':title', $postTitle);
    $stmt->bindParam(':content', $postContent);
    $stmt->bindParam(':font_size', $postFontSize);
    $stmt->bindParam(':tags', $tagsString);
    $stmt->execute();

    echo "Post saved successfully!";
} catch (PDOException $e) {
    error_log("Post creation error: " . $e->getMessage());
    die("Error saving post. Please try again later.");
}