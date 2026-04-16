<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: page.html");
    exit;
}

// If a user_id is provided via GET, determine which profile to display
if (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
    $profile_user_id = (int) $_GET['user_id'];
    
    // If the requested profile is the current user's own, redirect to profile_self.php
    if ($profile_user_id === $_SESSION['user']['id']) {
        header("Location: profile_self.php");
        exit;
    } else {
        // For other users, include the profile_others.php page
        include 'profile_others.php';
        exit;
    }
} else {
    // No user_id provided, so assume the user wants to view their own profile
    include 'profile_self.php';
    exit;
}
?>
