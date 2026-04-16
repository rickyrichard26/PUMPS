<?php
session_start();
require 'db_connection.php'; // assumes $conn is your mysqli connection

$userId = $_SESSION['user_id'] ?? null;
$inputCode = $_POST['code'] ?? '';

$response = ['success' => false, 'message' => 'Invalid request'];

if ($userId && $inputCode) {
    // Check if code exists
    $stmt = $conn->prepare("SELECT code FROM codes WHERE code = ?");
    $stmt->bind_param("s", $inputCode);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Code valid, delete it
        $deleteStmt = $conn->prepare("DELETE FROM codes WHERE code = ?");
        $deleteStmt->bind_param("s", $inputCode);
        $deleteStmt->execute();

        // Update user role to 2 (Seller)
        $updateStmt = $conn->prepare("UPDATE users SET role = 2 WHERE id = ?");
        $updateStmt->bind_param("i", $userId);
        $updateStmt->execute();

        $response = ['success' => true, 'message' => 'Seller activation successful!'];
    } else {
        $response = ['success' => false, 'message' => 'Invalid activation code.'];
    }
}

echo json_encode($response);
?>
