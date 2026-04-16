<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("Method not allowed");
}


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

if (empty($_POST['username']) || empty($_POST['password'])) {
    echo 'empty_fields';
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE fullname = :username LIMIT 1");
    $stmt->bindParam(':username', $_POST['username']);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($_POST['password'], $user['password'])) {
        // ✅ Fix: Store user_id separately so save_forum_post.php can find it
        $_SESSION['user_id'] = $user['id']; 

        $_SESSION['user'] = [
            'id' => $user['id'],
            'fullname' => $user['fullname'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        session_regenerate_id(true);
        echo 'success';
    } else {
        echo 'invalid_credentials';
    }
} catch (PDOException $e) {
    error_log("Login error: " . $e->getMessage());
    echo 'database_error';
}
?>
