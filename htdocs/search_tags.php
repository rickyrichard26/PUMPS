<?php
require 'db_connection.php';

$searchQuery = $_GET['search'] ?? '';
$sortOrder = $_GET['sort'] ?? 'DESC';

$allowedSorts = ['ASC', 'DESC'];
if (!in_array($sortOrder, $allowedSorts)) {
    $sortOrder = 'DESC';
}

$searchWords = explode(" ", trim($searchQuery));

$sql = "SELECT posts.id, posts.title, posts.content, posts.font_size, posts.user_id, posts.created_at, users.fullname, posts.tags
        FROM posts 
        JOIN users ON posts.user_id = users.id 
        WHERE";

$params = [];
$types = '';

if (!empty($searchQuery)) {
    foreach ($searchWords as $index => $word) {
        $sql .= ($index === 0) ? " tags LIKE ?" : " OR tags LIKE ?";
        $params[] = "%$word%";
        $types .= "s";
    }
} else {
    $sql .= " 1"; // Return all posts if search is empty
}

$sql .= " ORDER BY posts.created_at $sortOrder";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$posts = $result->fetch_all(MYSQLI_ASSOC);

if (!$posts || count($posts) === 0) {
    echo json_encode(["posts" => [], "message" => "No matching tag found"]);
} else {
    echo json_encode(["posts" => $posts]);
}
?>
