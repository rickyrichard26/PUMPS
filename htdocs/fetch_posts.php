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

$sort = $_GET['sort'] ?? 'latest';
$order = ($sort === 'oldest') ? 'ASC' : 'DESC';
// Pagination: determine current page and limit
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    // Fetch posts with pagination (limit and offset)
    $stmt = $conn->prepare("
        SELECT posts.id, posts.title, posts.content, posts.font_size, posts.user_id, posts.created_at, users.fullname, posts.tags
        FROM posts 
        JOIN users ON posts.user_id = users.id 
        ORDER BY posts.created_at $order
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count total posts for pagination
    $countStmt = $conn->prepare("SELECT COUNT(*) FROM posts");
    $countStmt->execute();
    $totalPosts = $countStmt->fetchColumn();

    echo json_encode(['posts' => $posts, 'totalPosts' => $totalPosts]);
} catch (PDOException $e) {
    die(json_encode(["error" => "Query failed: " . $e->getMessage()]));
}
?>
