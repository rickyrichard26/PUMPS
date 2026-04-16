<?php
session_start();

$host = 'sql204.iceiy.com';  
$dbname = 'icei_38440980_user_management';  
$username = 'icei_38440980';  
$password = 'VwdRGXO64ubW';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}

$search = $_GET['query'] ?? '';
$sort = $_GET['sort'] ?? 'latest';
$order = ($sort === 'oldest') ? 'ASC' : 'DESC';


try {
    if ($search === '') {
        // Return all posts if search string is blank
        $stmt = $conn->prepare("
            SELECT posts.id, posts.title, posts.content, posts.font_size, posts.user_id, posts.created_at, users.fullname 
            FROM posts 
            JOIN users ON posts.user_id = users.id 
            ORDER BY posts.created_at $order
        ");
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("
            SELECT posts.id, posts.title, posts.content, posts.font_size, posts.user_id, posts.created_at, users.fullname 
            FROM posts 
            JOIN users ON posts.user_id = users.id 
            WHERE posts.title LIKE :search
            ORDER BY posts.created_at $order
        ");
        $stmt->execute(['search' => '%' . $search . '%']);
    }
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$posts || count($posts) === 0) {
    echo json_encode(["posts" => [], "message" => "No matching word"]);
} else {
    echo json_encode(["posts" => $posts]);
}

    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

