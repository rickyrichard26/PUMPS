<?php
session_start();

// Redirect if not logged in or not an administrator
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 3) {
    header("Location: login.form.html");
    exit;
}

include "db_connection.php"; // Assumes $conn is your mysqli connection

// Get the user ID, action, reason, and days banned from the form
$user_id = intval($_POST['user_id']);
$action = $_POST['action']; // 'warn' or 'ban'
$reason = $_POST['reason']; // Rich text reason from Quill Editor
$days_banned = $_POST['days_banned']; // Number of days banned (only for warn action)

// Validate the action
if (!in_array($action, ['warn', 'ban'])) {
    echo "Invalid action.";
    exit;
}

// Validate days_banned for warn action
if ($action == 'warn') {
    if (!is_numeric($days_banned) || $days_banned <= 0) {
        echo "Invalid number of days banned.";
        exit;
    }
}

// Fetch the user's current role
$sql = "SELECT role FROM users WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        echo "User not found.";
        exit;
    }

    $current_role = $user['role'];
}

// Perform the action
if ($action == 'warn') {
    // Calculate banned_until date
    $banned_until = date('Y-m-d H:i:s', strtotime("+$days_banned days"));

    // Update the user's role and ban details
    $sql = "UPDATE users SET role = 4, banned_until = ?, ban_reason = ? WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssi", $banned_until, $reason, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    echo "User warned successfully.";
} elseif ($action == 'ban') {
    // Ban the user: Set role to 4 (banned) permanently
    $sql = "UPDATE users SET role = 4, banned_until = NULL, ban_reason = ? WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("si", $reason, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    echo "User banned successfully.";
}

// Redirect back to the profile page
header("Location: profile_others.php?user_id=$user_id");
exit;
?>