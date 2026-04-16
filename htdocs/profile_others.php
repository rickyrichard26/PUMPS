<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.form.html");
    exit;
}

include "db_connection.php"; // Assumes $conn is your mysqli connection

$current_user_id = $_SESSION['user']['id'];


// Rest of your code...
// Check if a user_id is provided via GET
if (!isset($_GET['user_id'])) {
    echo "No user specified.";
    exit;
}
$profile_user_id = intval($_GET['user_id']);

// If the requested profile is the current user's own, redirect to profile_self.php
if ($profile_user_id === $current_user_id) {
    header("Location: profile_self.php");
    exit;
}

$chat_link = "chat.php";
// Get the most recent chat for dynamic chat link
$sql = "SELECT DISTINCT 
            u.id AS recent_chat_user,
            u.fullname AS recent_chat_fullname,
            m.sent_at
        FROM messages m
        JOIN users u ON u.id = IF(m.sender_id = ?, m.receiver_id, m.sender_id)
        WHERE m.sender_id = ? OR m.receiver_id = ?
        ORDER BY m.sent_at DESC 
        LIMIT 1";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("iii", $current_user_id, $current_user_id, $current_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $recent_chat = $result->fetch_assoc();
    $stmt->close();
    if ($recent_chat) {
        $recent_user_id = $recent_chat['recent_chat_user'];
        $recent_fullname = urlencode($recent_chat['recent_chat_fullname']);
        $chat_link = "chat.php?user_id=$recent_user_id&fullname=$recent_fullname";
    }
}

$fullname = ""; // Default value

$sql = "SELECT fullname FROM users WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $profile_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if ($user) {
        $fullname = $user['fullname'];
    }
}


// Fetch the profile data for the other user
$sql = "SELECT id, fullname, role, specialties, description, profile_image FROM users WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $profile_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $profile_user = $result->fetch_assoc();
    $stmt->close();
} else {
    echo "Error fetching user data.";
    exit;
}

if (!$profile_user) {
    echo "User not found.";
    exit;
}

$sql = "SELECT role FROM users WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $profile_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user) {
        $user_role = $user['role']; // Store the role in a variable
    } else {
        echo "User not found.";
        exit;
    }
} else {
    echo "Error fetching user data.";
    exit;
}

// Follow/Unfollow functionality
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include "db_connection.php";
    
    if (isset($_POST['follow_action'])) {
        $target_user_id = $profile_user_id;
        $follower_id = $current_user_id;
        
        if ($_POST['follow_action'] === 'follow') {
            // Follow user
            $stmt = $conn->prepare("INSERT INTO followers (user_id, follower_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $target_user_id, $follower_id);
            $stmt->execute();
        } elseif ($_POST['follow_action'] === 'unfollow') {
            // Unfollow user
            $stmt = $conn->prepare("DELETE FROM followers WHERE user_id = ? AND follower_id = ?");
            $stmt->bind_param("ii", $target_user_id, $follower_id);
            $stmt->execute();
        }
    }
}

// Get follower count and follow status
$follower_count = 0;
$is_following = false;
if (isset($conn)) {
    // Get follower count
    $stmt = $conn->prepare("SELECT COUNT(*) FROM followers WHERE user_id = ?");
    $stmt->bind_param("i", $profile_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $follower_count = $result->fetch_row()[0];

    // Check if current user is following
    $stmt = $conn->prepare("SELECT 1 FROM followers WHERE user_id = ? AND follower_id = ?");
    $stmt->bind_param("ii", $profile_user_id, $current_user_id);
    $stmt->execute();
    $is_following = $stmt->get_result()->num_rows > 0;
}

// Use database values or default fallbacks for the other user's data
$other_fullname      = $profile_user['fullname'];
$other_specialties   = !empty($profile_user['specialties']) ? $profile_user['specialties'] : 'Not specified';
$other_description   = !empty($profile_user['description']) ? $profile_user['description'] : 'No description provided.';
$other_profile_image = !empty($profile_user['profile_image']) ? $profile_user['profile_image'] : 'default.jpg';

// Determine if the other user is a seller (role = 2)
$isSeller = ($profile_user['role'] == 2);

// Get the logged-in user's profile image for the navigation bar
$sql = "SELECT profile_image FROM users WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $current_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $loggedInUser = $result->fetch_assoc();
    $stmt->close();
}
$logged_profile_image = !empty($loggedInUser['profile_image']) ? $loggedInUser['profile_image'] : 'default.jpg';

// Fetch the user's role and check if they are banned
try {
    $sql = "SELECT role FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Check if the user is banned (role == '4')
    if ($user && $user['role'] === '4') {
        header("Location: banned_warned.php");
        exit;
    }
} catch (mysqli_sql_exception $e) {
    // Log the error and handle it gracefully
    error_log("Database Error: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}

$nameParts = explode(' ', $other_fullname);
$firstName = htmlspecialchars($nameParts[0]);

// Close the database connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile - <?php echo htmlspecialchars($other_fullname); ?></title>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    /* Base and Navbar Styles */
    body {
    background-color: #f8f9fa;
    background: linear-gradient(to right, rgb(244,244,244), rgb(232,245,254));
    margin: 0;
    padding: 0;
}

.navbar {
            background-color: #c8d5e0;
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-nav {
            flex-direction: row;
        }
/* Fixes for Navbar Elements */
.navbar-brand img {
    margin-right: 15px;
}

.navbar-nav {
    display: flex;
    align-items: center;
}

.navbar-nav .nav-item {
    margin-left: 20px;
}

.navbar-nav li.nav-item img.profile-icon {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: 50%;
    margin-left: 8px;
}

/* Fixes for Logout Button */
.logout-btn {
    font-weight: bold;
    background-color: red;
    color: white;
    padding: 5px 16px;
    border-radius: 25px;
    text-align: center;
    transition: background-color 0.3s;
}

.logout-btn:hover {
    background-color: #b50b16;
    color: white;
}
    /* Footer Styles */
    .footer {
      background-color: #bbdefb;
      padding: 20px;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      width: 100%;
      margin-top: 50px;
    }
    .footer-left, .footer-right {
      text-align: left;
      width: 100%;
    }
    .footer-divider {
      width: 100%;
      border-top: 1.5px solid #1976d2;
      margin: 15px 0;
    }
    .about-us-btn {
      direction: rtl;
      color: black;
      margin-left: 50px;
      text-decoration: none;
      font-size: 15px;
      transition: color 0.3s;
    }
    .about-us-btn:hover {
      color: #353535;
    }
    /* Profile Container and Header */
    .profile-container {
      width: 80%;
      margin: 30px auto;
    }
    .profile-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 15px;
      border-radius: 15px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.15);
      background-color: white;
      transition: transform 0.3s;
    }
    .profile-header:hover {
      transform: scale(1.01);
    }
    .profile-header img.profile-image {
      width: 85px;
      height: 85px;
      border-radius: 50%;
      border: 3px solid #62b6ff;
      margin-left: 30px;
      margin-right: 50px;
    }
    .username-box {
      background: #e6f2ff;
      padding: 15px;
      border-radius: 20px 15px;
      text-align: center;
      font-size: 22px;
      font-weight: bold;
      color: #0073e6;
    }
    .profile-actions {
      margin-left: auto;
      display: flex;
      gap: 12px;
    }
    .follow-btn, .message-btn {
      background-color: #28a745;
      color: white;
      padding: 12px;
      border: none;
      cursor: pointer;
      border-radius: 5px;
      font-weight: 600;
      transition: background-color 0.3s;
      text-decoration: none;
    }

    .follow-btn {
    background: white !important;
    color: var(--primary) !important;
    border: 2px solid var(--primary);
    padding: 0.75rem 1.5rem;
    border-radius: 0.5rem;
    text-decoration: none;
    transition: all 0.3s ease;
    cursor: pointer;
    }
    
    .follow-btn:hover {
    background: var(--primary) !important;
    color: white !important;
    }
    .message-btn {
      background-color: #007bff;
    }
    .message-btn:hover {
      background-color: #0056b3;
    }
    /* Main Content Layout */
    .main-content {
      display: flex;
      justify-content: space-between;
      margin-top: 20px;
    }
    .user-info {
      width: 30%;
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    .user-info p {
      font-size: 16px;
      font-weight: 500;
      color: #333;
    }
    .wall-posts {
      width: 65%;
    }
    .wall-post {
      background: white;
      padding: 20px;
      border-radius: 15px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    .wall-post textarea {
      width: 100%;
      height: 70px;
      padding: 10px;
      border-radius: 8px;
      border: 1px solid #ccc;
      font-size: 14px;
    }
    .wall-post button {
      background-color: #007bff;
      color: white;
      padding: 10px 15px;
      border: none;
      margin-top: 12px;
      border-radius: 5px;
      cursor: pointer;
      font-weight: 600;
      transition: background-color 0.3s;
    }
    .wall-post button:hover {
      background-color: #0056b3;
    }
    .post-list {
      margin-top: 20px;
    }
    .post {
      background: white;
      padding: 12px;
      border-radius: 10px;
      margin-top: 12px;
      box-shadow: 0 0 7px rgba(0,0,0,0.1);
      transition: transform 0.3s;
    }
    .post:hover {
      transform: translateY(-2px);
    }
    .post-actions {
      margin-top: 8px;
    }
    .post-actions button {
      border: none;
      cursor: pointer;
      padding: 6px 10px;
      border-radius: 4px;
      transition: background 0.2s;
    }
    .like-btn {
      color: green;
    }
    .like-btn:hover {
      background: rgba(0,255,0,0.1);
    }
    .dislike-btn {
      color: red;
    }
    .dislike-btn:hover {
      background: rgba(255,0,0,0.1);
    }

    .header {
           display: flex;
           justify-content: space-between;
           margin-bottom: 20px;
       }

       .navbar {
        background-color: #c8d5e0;
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            
        }
       .table {
           border-collapse: collapse;
           width: 100%;
           margin-top: 46px;
       }
       .table th, .table td {
           border: 1px solid black;
           padding: 10px;
           text-align: left;
       }
       .hidden {
           display: none;
       }
       .toolbar {
           margin-bottom: 10px;
       }

       .logout-btn {
            font-weight: bold;
            background-color: red;
            color: white;
            margin-top: 3px;
            padding: 5px 16px;
            border-radius: 25px;
            text-align: center;
        }

        .logout-btn:hover {
            background-color: #b50b16;
            color: white;
        }

       .footer{
        background-color: #c8d5e0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            position: relative;
            width: 100%;
            margin-top: 50px;
       }
       td {
    max-width: 300px; /* Batasi lebar kolom */
    word-wrap: break-word; /* Agar kata bisa terpotong dan turun ke baris berikutnya */
    white-space: normal; /* Pastikan teks bisa turun ke baris baru */
       /* Search Bar should stay in the center */
       }

       .search-container {
    flex-grow: 0.5;
    display: flex;
    justify-content: center; /* Forces it to the center */
    max-width: 100%; /* Set a reasonable width */
}

.search-container form {
    width: 100%;
    display: flex;
}

/* Ensure spacing remains even */
.navbar-nav {
    flex-wrap: nowrap;
}


.searchText {
    flex: 1;
    padding: 10px 15px;
    border: 2px solid #ddd;
    border-right: none;
    border-radius: 25px 0 0 25px;
    font-size: 16px;
    outline: none;
    height: 45px;
    resize: none;  /* 🔹 This prevents dragging/resizing */
    overflow: hidden;  /* 🔹 Ensures text doesn’t cause scrollbars */
    white-space: nowrap;
}

.searchButton {
    padding: 10px 15px;
    background-color: rgb(116, 190, 203);
    color: white;
    border: none;
    border-radius: 0 25px 25px 0;
    cursor: pointer;
    font-size: 16px;
    transition: background-color 0.3s ease;
}

/* Responsive Fix */

@media (max-width: 1280px) { /* For smaller screens */

.container-fluid {
    flex-direction: column;
    align-items: center;
}
.search-container {
    max-width: 100%; /* Allows full width on smaller devices */
}

.search-container {
    width: 100%;
    max-width: 90%;
    margin-top: 20px;
    margin-bottom: 10px;
}

#navbarNav{
    margin-top: 10px;
}

.search-container form {
    width: 100%;
}

.follow-btn {
  font-size: 12px;  /* Reduce text size */
  padding: 10px 20px; /* Adjust padding */
}

.message-btn{
  font-size: 12px;  /* Reduce text size */
  padding: 10px 20px; /* Adjust padding */
}
}

@media (max-width: 768px) { /* Mobile */
.container-fluid {
    flex-direction: column;
    align-items: center;
}

.search-container {
    width: 100%;
    max-width: 90%;
    margin-top: 45px; !important
    margin-bottom: 10px;
}

#navbarNav{
    margin-top: 10px;
}

.search-container form {
    width: 100%;
}

.follow-btn {
  font-size: 12px;  /* Reduce text size */
  padding: 5px 10px; /* Adjust padding */
}

.message-btn{
  font-size: 12px;  /* Reduce text size */
  padding: 5px 10px; /* Adjust padding */
}

.username-box{
  font-size: 14px;  /* Reduce text size */
  padding: 7px 10px;
}
}

#navbarNav {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-grow: 1; /* Let it take only necessary space */
    min-width: auto; /* Prevents unnecessary width */
    max-width: fit-content; /* Ensures it doesn't take excess space */
}

.post a {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    margin: 0;
    background: transparent;
    border: none;
    box-shadow: none;
}

.post {
    padding: 0;
    margin: 0;
    background: transparent;
    box-shadow: none;
    border: none;
}

/* Ensure the navbar items don't stretch */
.navbar-collapse {
    flex-grow: 0;
    min-width: auto;
    max-width: fit-content;
}

/* Fix excessive spacing */
.logout-btn {
    margin-left: 10px; /* Adjust as needed */
}


.custom-search-bar button:hover {
    background-color: #3399ff; 
}

.custom-search-bar select {
    padding: 10px 15px;
    border: 2px solid #d1d1d1;
    border-radius: 25px; 
    font-size: 14px;
    background-color: #f8f9fa;
    cursor: pointer;
    outline: none;
    transition: 0.3s;
}

.custom-search-bar select:focus {
    border-color: #80bdff;
    box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
}

.profile-img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: block;
    object-fit: cover;
}

#main-content {
    flex: 1; /* Expands dynamically */
    padding: 20px;
}

.sidebar {
    position: fixed;
    left: -250px;
    top: 0;
    width: 200px;
    height: 100vh;
    background: rgba(0, 0, 0, 0.9);
    display: flex;
    flex-direction: column;
    justify-content: center;
    transition: left 0.3s ease-in-out;
    z-index: 1000;
}

/* Sidebar open state */
.sidebar.active {
    left: 0;
}

/* Sidebar menu items */
.sidebar-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.menu-item {
    position: relative;
    padding: 15px;
    text-align: center;
}

.menu-item a {
    color: white;
    font-size: 24px;
    text-decoration: none;
    display: block;
}

/* Tooltip Effect */
.menu-item:hover::after {
    content: attr(data-label);
    position: absolute;
    left: 60px;
    background: white;
    color: black;
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 14px;
    box-shadow: 0px 0px 5px rgba(0, 0, 0, 0.3);
}

/* Hamburger menu */
.hamburger {
    position: fixed;
    top: 15px;
    left: 15px;
    z-index: 1100;
    cursor: pointer;
    background: rgba(255, 255, 255, 0.8);
    padding: 8px 10px;
    border-radius: 5px;
}

.bar {
    width: 30px;
    height: 4px;
    background: black;
    margin: 5px 0;
}

/* Blur effect when sidebar is open */
.main-content.blur {
    filter: blur(5px);
    transition: filter 0.5s ease-in-out;
}


/* Ensure desktop navbar remains unchanged */
@media (min-width: 521px) {
    .sidebar, .hamburger {
        display: none;
    }
}

@media (max-width: 520px) {
    .navvy {
        display: none !important;
    }
}

html, body {
    height: 100%;
    margin: 0;
    display: flex;
    flex-direction: column;
}

/* Ensure main content grows and pushes footer down */
.main-content {
    flex: 1 !important; 
    display: flex;
    flex-direction: column;
}

/* Footer sticks to bottom */
.footer {
    width: 100%;
    background: #f8f9fa;
    padding: 10px 20px;
    text-align: center;
    margin-top: auto !important;
}
@media screen and (max-width: 600px) {
    .profile-container {
        width: 95%;
        margin: 0 auto;
    }

    .profile-header {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    .profile-actions {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        width: 100%;
    }

    .follow-btn, .message-btn {
        width: 90%;
        text-align: center;
        font-size: 14px;
    }

    .user-info, .wall-posts {
        width: 90%;
        margin: 10px auto;
    }

    .wall-post {
        text-align: center;
    }
}

@media screen and (max-width: 400px) {
    .profile-image {
        width: 60px;
        height: 60px;
    }

    .username-box {
        font-size: 14px;
    }

    .follow-btn, .message-btn {
        font-size: 12px;
        padding: 6px 10px;
    }

    .user-info, .wall-posts {
        width: 95%;
    }
}

.admin-actions {
  margin-top: 20px;
}

.warn-btn, .ban-btn {
  padding: 10px 20px;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  font-weight: 600;
  transition: background-color 0.3s;
}

.warn-btn {
  background-color: #ffc107;
  color: black;
}

.warn-btn:hover {
  background-color: #e0a800;
}

.ban-btn {
  background-color: #dc3545;
  color: white;
}

.ban-btn:hover {
  background-color: #c82333;
}

#warn-form, #ban-form {
  margin-top: 20px;
}

.banned-warning {
  background-color: red;
  color: white;
  padding: 15px;
  border-radius: 10px;
  text-align: center;
  margin-bottom: 20px;
  width: 80%; /* Match the width of the profile container */
  margin: 0 auto; /* Center the div */
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15); /* Add a subtle shadow */
}

.admin-actions {
    background: #fff;
    padding: 1.5rem;
    border-radius: 0.5rem;
    box-shadow: var(--shadow);
}

.action-buttons {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.warn-btn {
    background: #ffc107;
    color: #000;
}

.ban-btn {
    background: #dc3545;
    color: #fff;
}

.admin-form {
    display: none;
    margin-top: 1.5rem;
}

.form-footer {
    margin-top: 1rem;
    text-align: right;
}

/* Seller Items */
.seller-items {
    padding: 1rem;
}

.item-input {
    width: 100%;
    height: 100px;
    padding: 1rem;
    border: 1px solid #ddd;
    border-radius: 0.5rem;
    margin: 1rem 0;
}

.add-item-btn {
    background: var(--primary);
    color: white;
    padding: 0.75rem 1.5rem;
}

:root {
            --primary: #2563eb;
            --secondary: #3b82f6;
            --light: #f8fafc;
            --dark: #0f172a;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .follow-btn, .message-btn {
        background: white !important;
        color: var(--primary) !important;
        border: 2px solid var(--primary);
        padding: 0.75rem 1.5rem;
        border-radius: 0.5rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
    }

    .follow-btn:hover, .message-btn:hover {
        background: var(--primary) !important;
        color: white !important;
    }

        .profile-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .profile-card {
            background: white;
            border-radius: 1rem;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .profile-header {
            padding: 2rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 3px solid white;
            object-fit: cover;
        }

        .profile-info {
            flex: 1;
        }

        .profile-name {
            font-size: 2rem;
            margin: 0 0 0.5rem;
            font-weight: 600;
        }

        .profile-stats {
            display: flex;
            gap: 1.5rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .profile-content {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 2rem;
            padding: 2rem;
        }

        .detail-section {
            margin-bottom: 2rem;
        }

        .detail-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .detail-content {
            color: #475569;
            line-height: 1.6;
            padding-left: 2rem;
        }

        .role-card {
            background: var(--light);
            padding: 2rem;
            border-radius: 1rem;
            text-align: center;
        }

        .role-icon {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .profile-content {
                grid-template-columns: 1fr;
            }

            .profile-stats {
                justify-content: center;
            }
        }

        @media (max-width: 768px) {
    h1[style] {
        text-align: center !important;
        padding: 0 !important;
    }
}

.role-card.admin-card {
    background: #ffe5e5 !important;
    border: 2px solid #ffcccc;
}

.role-card.admin-card .role-icon {
    color: #cc0000 !important;
}

.role-card.seller-card {
    background: #fff3cd !important;
    border: 2px solid #ffeeba;
}

.role-card.seller-card .role-icon {
    color: #cc9900 !important;
}

.role-card.buyer-card {
    background: #d4edda !important;
    border: 2px solid #c3e6cb;
}

.role-card.buyer-card .role-icon {
    color: #28a745 !important;
}
  </style>

<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light">
    <div class="container-fluid d-flex align-items-center">
        
        <!-- Left: Logo -->
        <div class="d-flex align-items-center flex-grow-0">
            <a href="index.php">
                <img src="PUMPS.jpg" width="135px" height="25px" alt="Logo">
            </a>
        </div>

        <!-- Center: Search Bar (Flex-grow to stay in center) -->
        <div class="search-container d-flex justify-content-center flex-grow-0.8">
            <form action="search_users.php" method="GET" class="d-flex">
                <input type="text" id="searchText" name="search" placeholder="Search users..."  class="searchText" maxlength="40"></textarea>
                <button type="submit" class="searchButton">Search</button>
            </form>
        </div>

        <div id="hamburger" class="hamburger d-lg-none">
            <div class="bar"></div>
            <div class="bar"></div>
            <div class="bar"></div>
        </div>

        <div class="sidebar align-items-center">
        <a href="profile_controller.php" class="me-3">
                <img src="<?php echo htmlspecialchars($logged_profile_image); ?>" 
                     alt="Profile" 
                     class="profile-img">
            </a>
            <br><br>
            <ul class="sidebar-menu">
                <li class="menu-item" data-label="Home"><a href="index.php">🏠 Home </a></li>
                <li class="menu-item" data-label="About"><a href="about.php">ℹ️ About</a></li>
                <li class="menu-item" data-label="Forum"><a href="FORUM.php">💬 Forum</a></li>
                <li class="menu-item" data-label="Chats Inbox"><a href="<?php echo $chat_link; ?>">📥 Chat Inbox</a></li>
                <li class="menu-item" data-label="Terms & Policies"><a href="termspolicies.php">📜 Terms & Policies</a></li>
                <li class="menu-item logout" data-label="Log-out"><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </div>


        <!-- Right: Profile Picture & Navbar -->
        <div class="d-flex align-items-center ms navvy">
            <!-- Profile Picture -->
            <a href="profile_controller.php" class="me-3">
                <img src="<?php echo htmlspecialchars($logged_profile_image); ?>" 
                     alt="Profile" 
                     class="profile-img">
            </a>

            <!-- Navigation Links -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="FORUM.php">Forum</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $chat_link; ?>">Chats Inbox</a></li>
                    <li class="nav-item"><a class="nav-link" href="termspolicies.php">Terms & Policies</a></li>
                    <li class="nav-item"><a class="nav-link logout-btn" href="logout.php">Log-out</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="main-content">

<?php if ($user_role == 4): ?>
  <div class="banned-warning" style="background-color: red; color: white; padding: 15px; border-radius: 10px; text-align: center; margin-bottom: 20px;">
    This user has been banned for violating the rules.
  </div>
<?php endif; ?>


<main class="profile-container">
<h1 style="font-weight: bold; color: var(--primary); margin: 0 0 1rem 0; padding-left: 1rem;">
    <?php echo $firstName; ?>'s Profile
</h1>
    <div class="profile-card">
        <div class="profile-header">
            <img src="<?php echo htmlspecialchars($other_profile_image); ?>" 
                 alt="Profile Picture" 
                 class="profile-avatar">
            <div class="profile-info">
                <div class="profile-name">
                    <?php echo htmlspecialchars($other_fullname); ?>
                </div>
                <div class="profile-stats">
                    <span><i class="fas fa-users"></i> <?php echo $follower_count; ?> Followers</span>
                </div>
            </div>
            <div class="profile-actions">
            <form method="POST" action="">
                <?php if ($is_following): ?>
                    <button type="submit" class="follow-btn">
                        <i class="fas fa-user-minus"></i>
                        Unfollow
                    </button>
                    <input type="hidden" name="follow_action" value="unfollow">
                <?php else: ?>
                    <button type="submit" class="follow-btn">
                        <i class="fas fa-user-plus"></i>
                        Follow User
                    </button>
                    <input type="hidden" name="follow_action" value="follow">
                <?php endif; ?>
                <input type="hidden" name="user_id" value="<?php echo $profile_user_id; ?>">
            </form>
                <a href="<?php echo "chat.php?user_id=$profile_user_id&fullname=".urlencode($fullname); ?>" 
                   class="message-btn">
                    <i class="fas fa-comment"></i>
                    Message User
                </a>
            </div>
        </div>

        <div class="profile-content">
            <div class="profile-details">
                <div class="detail-section">
                    <h2 class="detail-title">
                        <i class="fas fa-user-circle"></i>
                        About Me
                    </h2>
                    <p class="detail-content">
                        <?php echo htmlspecialchars($other_description); ?>
                    </p>
                </div>

                <div class="detail-section">
                    <h2 class="detail-title">
                        <i class="fas fa-tools"></i>
                        Specialties
                    </h2>
                    <p class="detail-content">
                        <?php echo htmlspecialchars($other_specialties); ?>
                    </p>
                </div>

                <?php if ($_SESSION['user']['role'] == 3): ?>
                <h2 class="detail-title">
                        <i class="fas fa-shield-alt"></i>
                        Admin Actions
                    </h2>
                <div class="admin-actions">
      <!-- Toggle Buttons -->
      <button id="warn-toggle" class="warn-btn">Warn User</button>
      <button id="ban-toggle" class="ban-btn">Ban User</button>

      <!-- Warn Form -->
      <form id="warn-form" action="process_ban_warn.php" method="POST" style="display: none;">
        <input type="hidden" name="user_id" value="<?php echo $profile_user_id; ?>">
        <input type="hidden" name="action" value="warn">
        <input type="hidden" name="reason" id="warn-reason">

        <!-- Quill Editor for Warn Reason -->
        <div id="warn-reason-editor" style="height: 150px; margin-bottom: 20px;"></div>

        <!-- Input for Days Banned -->
        <div style="margin-bottom: 10px;">
          <label for="days-banned">Days Banned:</label>
          <input type="text" id="days-banned" name="days_banned" placeholder="Enter number of days (e.g., 1 or 1.5)" required>
        </div>

        <button type="submit" class="warn-btn">Submit Warn</button>
      </form>

      <!-- Ban Form -->
      <form id="ban-form" action="process_ban_warn.php" method="POST" style="display: none;">
        <input type="hidden" name="user_id" value="<?php echo $profile_user_id; ?>">
        <input type="hidden" name="action" value="ban">
        <input type="hidden" name="reason" id="ban-reason">

        <!-- Quill Editor for Ban Reason -->
        <div id="ban-reason-editor" style="height: 150px; margin-bottom: 20px;"></div>

        <button type="submit" class="ban-btn">Submit Ban</button>
      </form>
    </div>
                <?php endif; ?>
            </div>

            <aside class="role-card 
    <?php 
    if ($profile_user['role'] == 3) echo 'admin-card';
    elseif ($isSeller) echo 'seller-card';
    else echo 'buyer-card';
    ?>">
    <?php if ($profile_user['role'] == 3): ?>
    <div class="role-icon">
        <i class="fas fa-shield-alt"></i>
    </div>
    <h3>Administrator Badge</h3>
    <p>This user has the right to the system access and management privileges.</p>

    <?php elseif ($isSeller): ?>
    <div class="role-icon">
        <i class="fas fa-store"></i>
    </div>
    <h3>Seller Badge</h3>
    <p>This user could sell products in this marketplace.</p>

    <?php else: ?>
    <div class="role-icon">
        <i class="fas fa-shopping-cart"></i>
    </div>
    <h3>Buyer Badge</h3>
    <p>This user is not selling anything in this marketplace.</p>
    <?php endif; ?>
</aside>
        </div>
    </div>
</main>

  <footer class="footer">
    <div class="footer-left">
      <div class="d-flex">
        <p><strong>Find Us:</strong></p>
      </div>
      <div class="d-flex">
        <p>+62 851 6181 3839 (Wilbert)</p>
      </div>
      <div class="d-flex">
        <p>pumps.desk@gmail.com</p>
      </div>
      <div class="footer-divider"></div>
    </div>
    <div class="footer-right">
      <p>&copy; 2024-2025 Group 1 Economics Survival CIT5</p>
    </div>
  </footer>

  <script>
  document.addEventListener("DOMContentLoaded", function () {
    const hamburger = document.getElementById("hamburger");
    const sidebar = document.querySelector(".sidebar");
    const mainContent = document.querySelector(".main-content");

    hamburger.addEventListener("click", function () {
        sidebar.classList.toggle("active");
        mainContent.classList.toggle("blur");
    });
});

 const warnQuill = new Quill('#warn-reason-editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        ['bold', 'italic', 'underline', 'strike'], // Text formatting
        ['link'], // Add links
        [{ 'list': 'ordered'}, { 'list': 'bullet' }], // Lists
        ['clean'] // Remove formatting
      ]
    },
    placeholder: 'Enter the reason for the warning...'
  });

  const banQuill = new Quill('#ban-reason-editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        ['bold', 'italic', 'underline', 'strike'], // Text formatting
        ['link'], // Add links
        [{ 'list': 'ordered'}, { 'list': 'bullet' }], // Lists
        ['clean'] // Remove formatting
      ]
    },
    placeholder: 'Enter the reason for the ban...'
  });

  // Toggle between Warn and Ban forms
  document.getElementById('warn-toggle').addEventListener('click', function () {
    document.getElementById('warn-form').style.display = 'block';
    document.getElementById('ban-form').style.display = 'none';
  });

  document.getElementById('ban-toggle').addEventListener('click', function () {
    document.getElementById('ban-form').style.display = 'block';
    document.getElementById('warn-form').style.display = 'none';
  });

  // Handle Warn Form Submission
  document.getElementById('warn-form').addEventListener('submit', function (e) {
    // Get the HTML content from Quill
    const reason = warnQuill.root.innerHTML;
    // Set the value of the hidden input
    document.getElementById('warn-reason').value = reason;

    // Validate Days Banned input
    const daysBannedInput = document.getElementById('days-banned');
    const daysBanned = parseFloat(daysBannedInput.value);

    if (isNaN(daysBanned)) {
      alert('Please enter a valid number for days banned.');
      e.preventDefault(); // Prevent form submission
    } else if (daysBanned <= 0) {
      alert('Days banned must be greater than 0.');
      e.preventDefault(); // Prevent form submission
    }
  });

  // Handle Ban Form Submission
  document.getElementById('ban-form').addEventListener('submit', function (e) {
    // Get the HTML content from Quill
    const reason = banQuill.root.innerHTML;
    // Set the value of the hidden input
    document.getElementById('ban-reason').value = reason;
  });
</script>
</body>
</html>
