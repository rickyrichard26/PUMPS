<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.form.html");
    exit;
}

include "db_connection.php"; // Ensure this uses MySQLi
$user_id = $_SESSION['user']['id'] ?? null;
$chat_link = "chat.php"; // Default link if no chats exist
$userRole = '1'; // Default role

// Fetch user role from the database
if ($user_id) {
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $userRole = $row['role']; // Get the actual role
    }
    $stmt->close();
}

// Fetch the most recent chat
if ($user_id) {
    $sql = "SELECT DISTINCT 
                CASE 
                    WHEN sender_id = ? THEN receiver_id
                    ELSE sender_id
                END AS recent_chat_user, 
                (SELECT fullname FROM users WHERE id = recent_chat_user) AS recent_chat_fullname,
                sent_at
            FROM messages 
            WHERE sender_id = ? OR receiver_id = ? 
            ORDER BY sent_at DESC 
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $user_id, $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $recent_chat = $result->fetch_assoc();

    if ($recent_chat) {
        $recent_user_id = $recent_chat['recent_chat_user'];
        $recent_fullname = urlencode($recent_chat['recent_chat_fullname']);
        $chat_link = "chat.php?user_id=$recent_user_id&fullname=$recent_fullname";
    }
}

// Fetch the profile image using MySQLi
$query = "SELECT profile_image FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id); // Use "i" for integer
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

// Check if there's a result
if (!empty($row)) {
    $user_profile_image = !empty($row['profile_image']) ? $row['profile_image'] : 'default_profile.jpg';
} else {
    // Use default image if no result
    $user_profile_image = 'default_profile.jpg';
}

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

// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum Website</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
    <style>
       .navbar {
           background-color: #c8d5e0;
           position: sticky;
           top: 0;
           z-index: 1000;
       }
       .navbar-nav {
           flex-direction: row;
       }
       .navbar-nav .nav-item {
           margin-left: 20px;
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
       .section-title {
           text-align: center;
           font-size: 2rem;
           font-weight: bold;
           margin-top: 20px;
       }
       .section-description {
           font-size: 1.1rem;
           color: #555;
       }
       ol {
           font-size: 1.1rem;
           color: #555;
       }
       .footer {
           background-color: #c8d5e0;
           padding: 20px;
           display: flex;
           flex-direction: column;
           align-items: flex-start;
           position: relative;
           width: 100%;
           margin-top: 50px;
       }
       .footer-left {
           display: flex;
           flex-direction: column;
           text-align: left;
       }
       .footer-left i {
           margin-right: 10px;
       }
       .footer-left p {
           margin: 0;
       }
       .footer-divider {
           width: 100%;
           border-top: 1.5px solid #1976d2;
           margin: 15px 0;
       }
       .footer-right {
           text-align: left;
           width: 100%;
       }
       .footer-right h5 {
           margin-bottom: 10px;
       }
       .footer-right .d-flex {
           margin-bottom: 10px;
       }
       .footer-right i {
           margin-right: 10px;
       }
       .about-us-btn {
           direction: rtl;
           color: black;
           padding: 0;
           margin-left: 50px;
           text-decoration: none;
           font-size: 15px;
           display: inline-block;
           transition: color 0.3s;
           align-self: center;
       }
       .about-us-btn:hover {
           color: #353535;
       }
       .footer-left .d-flex p {
           margin-right: 20px;
           display: inline-block;
       }
       .custom-search-bar {
           width: 70%;
       }
       span.forum {
           font-size: 4rem;
           font-weight: bolder;
       }
       span.description {
           font-size: medium;
           color: #6c757d;
       }
       .list-group-item {
           box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
           border-radius: 8px;
           margin-bottom: 20px;
           position: relative;
           padding: 15px;
       }
       .btn-open-forum {
           position: absolute;
           bottom: 10px;
           right: 10px;
           width: auto;
           min-width: 150px;
           padding: 8px 16px;
       }
       .btn-chat-user {
           width: auto;
           min-width: 150px;
           padding: 8px 16px;
       }
       .btn-edit-post {
           width: auto;
           min-width: 100px;
           padding: 8px 16px;
       }
       .btn-delete-post {
           width: auto;
           min-width: 100px;
           padding: 8px 16px;
       }
       .post-buttons {
           display: flex;
           justify-content: flex-start;
           align-items: flex-end;
           gap: 10px;
           margin-top: 10px;
       }
       .ql-editor img {
           max-width: 100%;
           height: auto;
           display: block;
           margin: 10px auto;
       }
       /* Ensure Quill editor container styles */
       #postContent, #editPostContent {
           height: 200px;
           overflow: visible;
           background-color: white;
       }

       /* Search Bar should stay in the center */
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
    margin-top: 45px; !important
    margin-bottom: 10px;
}

#navbarNav{
    margin-top: 10px;
}

.search-container form {
    width: 100%;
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
    margin-top: 20px;
    margin-bottom: 10px;
}

#navbarNav{
    margin-top: 10px;
}

.search-container form {
    width: 100%;
}
}

.profile-container {
    display: flex;
    align-items: center;
    justify-content: center;
    width: fit-content; /* Prevents excessive width */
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

@media (min-width: 320px) and (max-width: 600px){
    .custom-search-bar {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .search-group {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
    }

    .search-group input {
        flex: 1;
    }

    .search-group button {
        flex-shrink: 0;
        margin-left: 5px;
    }

    .sort-group {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
    }

    .sort-group select {
        flex: 1;
    }

    .sort-group button {
        flex-shrink: 0;
        margin-left: 5px;
    }

    .btn-primary {
        width: 90%;
        margin-top: 10px;
    }


     .card {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 15px;
        width: 100%;
        box-sizing: border-box; /* Ensures consistent sizing */
    }

    .post-tags {
        margin-top: 5px;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 5px;
    }

    .post-tags .badge {
        font-size: 14px;
        padding: 5px 10px;
    }

    .user-info {
        display: flex;
        flex-direction: column;
        align-items: center;
        background: rgba(185, 207, 238, 0.85);
        padding: 10px;
        border-radius: 12px;
        margin: 10px 0;
        width: 100%;
    }

    .user-info img {
        width: 30px;
        height: 30px;
        border-radius: 50%;
    }

    .ql-editor {
        margin-top: 10px;
        text-align: justify;
        font-size: 15px;
        max-width: 100%;
        word-wrap: break-word;
        padding: 10px;
    }

    .custom-post-buttons {
    display: flex;
    flex-direction: column;
    gap: 10px; /* Adds spacing between buttons */
    align-items: center; /* Center-align buttons */
    width: 100%;
    margin-top: 15px;
}

.custom-btn {
    width: 100%; /* Ensure all buttons take full width */
    max-width: 250px; /* Prevent buttons from being too large */
    text-align: center;
    padding: 12px;
    font-size: 16px;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none; /* Remove link underline */
    display: inline-block; /* Make sure it behaves like a button */
}

.custom-open-forum {
    background-color: #007bff;
    color: white;
    border: none;
}

.custom-chat-user {
    background-color: white;
    color: #007bff;
    border: 2px solid #007bff;
}

.custom-edit-post {
    background-color: #ffc107;
    color: black;
    border: none;
}

.custom-delete-post {
    background-color: #dc3545;
    color: white;
    border: none;
}

/* Hover effects */
.custom-btn:hover {
    opacity: 0.8;
}


    /* Ensures all posts have uniform size */
    .col-lg-8, .col-md-10, .col-sm-12 {
        width: 100% !important;
    }

    .card:first-child {
        max-width: 100%;
    }

    .card:not(:first-child) {
        max-width: 100%;
        padding: 15px; /* Ensures consistent padding for all posts */
    }
}

@media (min-width: 601px) { 
    .post-buttons a, 
    .post-buttons button {
        display: inline-block; /* Ensures proper button display on larger screens */
        width: auto; /* Prevents full-width buttons on PC */
    }
    .custom-open-forum {
    background-color: #007bff;
    color: white;
    border: none;
}

.custom-chat-user {
    background-color: white;
    color: #007bff;
    border: 2px solid #007bff;
    
}

.custom-edit-post {
    background-color: #ffc107;
    color: black;
    border: none;
}

.custom-delete-post {
    background-color: #dc3545;
    color: white;
    border: none;
}
}
    </style>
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
                <img src="<?php echo htmlspecialchars($user_profile_image); ?>" 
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
                <img src="<?php echo htmlspecialchars($user_profile_image); ?>" 
                     alt="Profile" 
                     class="profile-img">
            </a>

            <!-- Navigation Links -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link active" href="FORUM.php">Forum</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $chat_link; ?>">Chats Inbox</a></li>
                    <li class="nav-item"><a class="nav-link" href="termspolicies.php">Terms & Policies</a></li>
                    <li class="nav-item"><a class="nav-link logout-btn" href="logout.php">Log-out</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="main-content">
    <div class="container mt-5">
    <div class="d-flex flex-column align-items-stretch">
        
        <!-- First Search Bar (Forum Topics) -->
        <div class="search-group">
            <input type="text" id="searchInput" class="form-control" placeholder="Search forum topics..." aria-label="Search forum">
            <button id="searchButton" class="btn btn-outline-secondary" type="button">Search</button>
        </div>
        <br>
        <!-- Sorting Dropdown and Apply Button -->
        <div class="sort-group">
            <select id="sortSelect" class="form-select">
                <option value="latest">The Latest Post</option>
                <option value="oldest">The Oldest Post</option>
            </select>
            <button id="applySortButton" class="btn btn-outline-secondary" type="button">Apply</button>
        </div>
<br>
        <!-- Second Search Bar (By Tag) -->
        <div class="search-group">
            <input type="text" id="searchBar" class="form-control" placeholder="Search by tag..." aria-label="Search forum">
            <button id="searchButton2" class="btn btn-outline-secondary" type="button">Search</button>
        </div>
<br><br>


        <!-- Add Post Button (Centered for Admins) -->
        <?php if ($userRole == '2' || $userRole == '3'): ?>
            <button class="btn btn-primary ms-3" data-bs-toggle="modal" data-bs-target="#addPostModal">Add Post</button>
        <?php endif; ?>
        <?php if ($userRole == '1'): ?>
        <a href = "activate_seller.php">Want to be seller? Enter your assigned code here!</a>
        <?php endif; ?>
        
    </div>
</div>

<div class="list-group mt-4" id="forumPosts2">
    <span class="forum" style="position: relative; left: 25px;">Forum</span>
    <span class="description" style="position: relative; left: 30px; font-size:25px;">
        Please refer to the rules and keep the forum a safe environment. Happy buying/selling :)
    </span>
    <br><br>
    </div>

    <div class="list-group mt-4" id="forumPosts">
    <br><br>
    </div>

    <!-- Pagination Controls -->
    <div id="paginationControls" style="text-align: center; margin-top: 20px;"></div>


    <!-- Add Post Modal -->
    <div class="modal fade" id="addPostModal" tabindex="-1" aria-labelledby="addPostModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPostModalLabel">Add New Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="postTitle" class="form-label">Heading</label>
                        <input type="text" class="form-control" id="postTitle" placeholder="Enter post heading">
                    </div>
                    <div class="mb-3">
                        <label for="postFontSize" class="form-label">Font Size (15-25)</label>
                        <input type="number" id="postFontSize" class="form-control" min="15" max="25" value="25">
                    </div>
                    <div class="mb-3">
                        <label for="postContent" class="form-label">Content</label>
                        <div id="postContent" style="height: 200px;"></div>
                    </div>
                    <div class="mb-3">
                        <label for="postTags" class="form-label">Add Tags (Max 3)</label>
                        <div class="input-group">
                            <input type="text" id="postTags" class="form-control" placeholder="Type a tag and press Enter">
                            <button type="button" id="addTagButton" class="btn btn-primary">+</button>
                        </div>
                        <div id="tagsContainer" class="mt-2"></div>
                    </div>         
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="savePostButton">Save Post</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Post Modal -->
    <div class="modal fade" id="editPostModal" tabindex="-1" aria-labelledby="editPostModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPostModalLabel">Edit Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editPostTitle" class="form-label">Heading</label>
                        <input type="text" class="form-control" id="editPostTitle" placeholder="Enter post heading">
                    </div>
                    <div class="mb-3">
                        <label for="editPostFontSize" class="form-label">Font Size (15-25)</label>
                        <input type="number" id="editPostFontSize" class="form-control" min="15" max="25" value="25">
                    </div>
                    <div class="mb-3">
                        <label for="editPostContent" class="form-label">Content</label>
                        <div id="editPostContent" style="height: 200px;"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" id="editPostId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="updatePostButton">Update Post</button>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer" style="position:relative; bottom:0%">
        <div class="footer-left">
            <div class="d-flex">
                <p><strong>Find Us:</strong></p><br>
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
            <p>&copy;2024-2025 Group 1 Economics Survival CIT5</p>
        </div>
    </footer>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
    <script>
        const quill = new Quill('#postContent', {
            theme: 'snow',
            placeholder: 'Write something amazing...',
            modules: {
                toolbar: [
                    ['bold', 'italic', 'underline'],
                    [{ 'header': [1, 2, 3, false] }],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    ['link'],
                    [{ 'font': [] }],
                    ['clean'],
                ]
            }
        });

        const editQuill = new Quill('#editPostContent', {
            theme: 'snow',
            placeholder: 'Write something amazing...',
            modules: {
                toolbar: [
                    ['bold', 'italic', 'underline'],
                    [{ 'header': [1, 2, 3, false] }],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    ['link'],
                    [{ 'font': [] }],
                    ['clean'],
                ]
            }
        });

        // Save new post
        document.getElementById('savePostButton').addEventListener('click', function () {
            const postTitle = document.getElementById('postTitle').value;
            const postContent = quill.root.innerHTML;
            const postFontSize = document.getElementById('postFontSize').value;

            if (postTitle && postContent) {
                const formData = new FormData();
                formData.append('postTitle', postTitle);
                formData.append('postContent', postContent);
                formData.append('postFontSize', postFontSize);
                formData.append('tags', JSON.stringify(tagsArray));

                fetch('save_post.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    alert(data);
                    if (data === "Post saved successfully!") {
                        location.reload(); // Reload the page to show the new post
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
            } else {
                alert('Please fill in both title and content!');
            }
        });

        // Function to fetch posts using given URL (includes sort parameter)
        // Modify fetchPosts to accept a page parameter (default to 1)
function fetchPosts(url, page = 1) {
    // Append the page parameter to the URL
    const connector = url.includes('?') ? '&' : '?';
    url = url + connector + 'page=' + page;

    fetch(url)
        .then(response => response.json())
        .then(data => {
            // data.posts contains the posts, data.totalPosts the total count
            const posts = data.posts;
            const totalPosts = data.totalPosts;
            const forumPosts = document.getElementById('forumPosts');
            forumPosts.innerHTML = ''; // Clear current posts

            if (data.error) {
                const errorMessage = document.createElement('div');
                errorMessage.className = 'list-group-item';
                errorMessage.textContent = data.error;
                forumPosts.appendChild(errorMessage);
            } else if (posts.length === 0) {
                forumPosts.innerHTML = '<br><p style="text-align: center;">No post was found!</p>';
            } else {
                posts.forEach(post => {
                    const newPost = document.createElement('div');
                    newPost.className = 'col-lg-8 col-md-10 col-sm-12';
                    newPost.style.margin = 'auto';
                    newPost.style.padding = '15px';

                    let tagsHtml = '';
                    if (post.tags) {
                        let tagList = post.tags.split(',').map(tag => tag.trim());
                        tagsHtml = `<div class="post-tags">` + 
                                   tagList.map(tag => `<span class="badge bg-secondary">${tag}</span>`).join(' ') + 
                                   `</div>`;
                    }

                    newPost.innerHTML = `
    <div class="card shadow-sm p-3 rounded border border-light" 
         style="border-color:rgb(136, 189, 236); background: linear-gradient(135deg, #f8fbff, #eaf2ff); position: relative;">
        <h5 style="font-size: ${post.font_size}px;">${post.title}</h5>
        <div class="post-tags">
            ${tagsHtml}
        </div>
        <div class="user-info">
            <a href="profile_controller.php?user_id=${post.user_id}" style="color: inherit; text-decoration: none;">
                <img src="<?php echo htmlspecialchars($user_profile_image); ?>" 
                     style="width: 30px; height: 30px; border-radius: 50%;">
                <strong>${post.fullname}</strong>
            </a>
            <br> 🕒 ${post.created_at}
        </div>
        <div class="ql-editor">${post.content}</div>
        
        <!-- Post Buttons Wrapper -->
        <div class="custom-post-buttons">
    <a href="open.php?post_id=${post.id}" class="custom-btn custom-open-forum">Open Forum</a>

    ${post.user_id == <?php echo $_SESSION['user']['id']; ?> || <?php echo $_SESSION['user']['role']; ?> == 3 ? `
    <button type="button" class="custom-btn custom-edit-post" 
        data-id="${post.id}" data-title="${post.title}" 
        data-content="${post.content}" data-font-size="${post.font_size}">
        Edit
    </button>
    <button type="button" class="custom-btn custom-delete-post" data-id="${post.id}">
        Delete
    </button>
` : `
    <a href="chat.php?user_id=${post.user_id}&fullname=${encodeURIComponent(post.fullname)}" 
        class="custom-btn custom-chat-user">
        Chat User
    </a>
`}
</div>
    </div>
`;
                    forumPosts.appendChild(newPost);
                });

                // Setup Edit and Delete event listeners (same as your current code)
                document.querySelectorAll('.custom-edit-post').forEach(button => {
                    button.addEventListener('click', function () {
                        const postId = this.getAttribute('data-id');
                        const postTitle = this.getAttribute('data-title');
                        const postContent = this.getAttribute('data-content');
                        const postFontSize = this.getAttribute('data-font-size');

                        document.getElementById('editPostTitle').value = postTitle;
                        editQuill.root.innerHTML = postContent;
                        document.getElementById('editPostFontSize').value = postFontSize;
                        document.getElementById('editPostId').value = postId;

                        const editModal = new bootstrap.Modal(document.getElementById('editPostModal'));
                        editModal.show();
                    });
                });
                document.querySelectorAll('.custom-delete-post').forEach(button => {
                    button.addEventListener('click', function () {
                        const postId = this.getAttribute('data-id');
                        if (confirm("Are you sure you want to delete this post?")) {
                            fetch("delete_post.php", {
                                method: "POST",
                                headers: {
                                    "Content-Type": "application/x-www-form-urlencoded"
                                },
                                body: new URLSearchParams({ id: postId })
                            })
                            .then(response => response.text())
                            .then(data => {
                                if (data.trim() === "Success") {
                                    alert("Post deleted successfully!");
                                    location.reload();
                                } else {
                                    alert("Error deleting post: " + data);
                                }
                            })
                            .catch(error => {
                                console.error("Error:", error);
                            });
                        }
                    });
                });
            }

            // Generate pagination controls
            generatePagination(totalPosts, page);
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Generate pagination controls based on total posts and current page
// Generate pagination controls based on total posts and current page
// Generate pagination controls based on total posts and current page
function generatePagination(totalPosts, currentPage) {
    const totalPages = Math.ceil(totalPosts / 10);
    const paginationContainer = document.getElementById('paginationControls');
    paginationContainer.innerHTML = ''; // Clear previous controls

    if (totalPages <= 1) return; // No pagination needed

    // Create "Previous" button if not on the first page
    if (currentPage > 1) {
        const prevBtn = document.createElement('button');
        prevBtn.textContent = '<';
        // Use the add post button blue color for previous/next buttons
        prevBtn.style.backgroundColor = '#0d6efd';
        prevBtn.style.color = 'white';
        prevBtn.style.border = 'none';
        prevBtn.style.marginRight = '10px';
        prevBtn.style.padding = '8px 12px';
        prevBtn.style.borderRadius = '4px';
        prevBtn.style.cursor = 'pointer';
        prevBtn.addEventListener('click', () => {
            const sort = document.getElementById('sortSelect').value;
            fetchPosts('fetch_posts.php?sort=' + sort, currentPage - 1);
        });
        paginationContainer.appendChild(prevBtn);
    }

    // Create buttons for each page number (use header/footer blue color)
    for (let i = 1; i <= totalPages; i++) {
        const pageBtn = document.createElement('button');
        pageBtn.textContent = i;
        pageBtn.style.backgroundColor = '#c8d5e0';
        pageBtn.style.color = 'black';
        pageBtn.style.border = 'none';
        pageBtn.style.marginRight = '10px';
        pageBtn.style.padding = '8px 12px';
        pageBtn.style.borderRadius = '4px';
        pageBtn.style.cursor = 'pointer';
        if (i === currentPage) {
            // Highlight the active page with an outline
            pageBtn.style.outline = '3px solid #0d6efd';
        }
        pageBtn.addEventListener('click', () => {
            const sort = document.getElementById('sortSelect').value;
            fetchPosts('fetch_posts.php?sort=' + sort, i);
        });
        paginationContainer.appendChild(pageBtn);
    }

    // Create "Next" button if not on the last page
    if (currentPage < totalPages) {
        const nextBtn = document.createElement('button');
        nextBtn.textContent = '>';
        nextBtn.style.backgroundColor = '#0d6efd';
        nextBtn.style.color = 'white';
        nextBtn.style.border = 'none';
        nextBtn.style.marginRight = '10px';
        nextBtn.style.padding = '8px 12px';
        nextBtn.style.borderRadius = '4px';
        nextBtn.style.cursor = 'pointer';
        nextBtn.addEventListener('click', () => {
            const sort = document.getElementById('sortSelect').value;
            fetchPosts('fetch_posts.php?sort=' + sort, currentPage + 1);
        });
        paginationContainer.appendChild(nextBtn);
    }
}


// On page load, fetch posts (with default page 1)
document.addEventListener('DOMContentLoaded', function () {
    const initialSort = document.getElementById('sortSelect').value;
    fetchPosts('fetch_posts.php?sort=' + initialSort, 1);
});

// Update your search buttons to include page 1 when fetching new posts
document.getElementById('searchButton2').addEventListener('click', function () {
    const query = document.getElementById('searchBar').value.trim();
    const sort = document.getElementById('sortSelect').value;
    const url = query === '' 
        ? 'fetch_posts.php?sort=' + sort 
        : 'search_tags.php?search=' + encodeURIComponent(query) + '&sort=' + sort;
    fetchPosts(url, 1);
});

document.getElementById('searchButton').addEventListener('click', function () {
    const query = document.getElementById('searchInput').value.trim();
    const sort = document.getElementById('sortSelect').value;
    const url = query === '' 
        ? 'fetch_posts.php?sort=' + sort 
        : 'search_posts.php?query=' + encodeURIComponent(query) + '&sort=' + sort;
    fetchPosts(url, 1);
});

// Apply button also resets to page 1
document.getElementById('applySortButton').addEventListener('click', function () {
    const sort = document.getElementById('sortSelect').value;
    fetchPosts('fetch_posts.php?sort=' + sort, 1);
});

        // Update post
        document.getElementById('updatePostButton').addEventListener('click', function () {
            const postId = document.getElementById('editPostId').value;
            const postTitle = document.getElementById('editPostTitle').value;
            const postContent = editQuill.root.innerHTML;
            const postFontSize = document.getElementById('editPostFontSize').value;

            if (postTitle && postContent) {
                const formData = new FormData();
                formData.append('postId', postId);
                formData.append('postTitle', postTitle);
                formData.append('postContent', postContent);
                formData.append('postFontSize', postFontSize);

                fetch('update_post.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    alert(data);
                    if (data === "Post updated successfully!") {
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
            } else {
                alert('Please fill in both title and content!');
            }
        });

        const tagsContainer = document.getElementById("tagsContainer");
        const tagsInput = document.getElementById("postTags");
        const addTagButton = document.getElementById("addTagButton");
        let tagsArray = [];

        // Function to add a tag
        function addTag() {
            const tagText = tagsInput.value.trim();

            if (tagText && !tagsArray.includes(tagText)) {
                if (tagsArray.length < 3) {
                    tagsArray.push(tagText);
                    renderTags();
                    tagsInput.value = ""; // Clear input
                    tagsInput.classList.remove("border-danger"); // Remove red border if previously shown
                } else {
                    tagsInput.classList.add("border-danger"); // Show red border if exceeding limit
                }
            }
        }

        // Handle Enter key event
        tagsInput.addEventListener("keypress", function (event) {
            if (event.key === "Enter") {
                event.preventDefault();
                addTag();
            }
        });

        // Handle add button click
        addTagButton.addEventListener("click", addTag);

        // Render tags and update UI
        function renderTags() {
            tagsContainer.innerHTML = ""; // Clear before rendering
            tagsArray.forEach((tag, index) => {
                const tagElement = document.createElement("span");
                tagElement.className = "badge bg-primary me-2 p-2";
                tagElement.textContent = tag;

                const removeBtn = document.createElement("button");
                removeBtn.className = "btn-close ms-2";
                removeBtn.style.fontSize = "10px";
                removeBtn.addEventListener("click", () => {
                    tagsArray.splice(index, 1);
                    renderTags();
                    tagsInput.classList.remove("border-danger"); // Remove red border when tags are removed
                });

                tagElement.appendChild(removeBtn);
                tagsContainer.appendChild(tagElement);
            });
        }

        // Include tags in form submission
        document.getElementById("savePostButton").addEventListener("click", function () {
            const postTags = tagsArray.join(","); // Convert array to comma-separated string
            console.log("Tags:", postTags); // You can append this to formData when sending
        });

        document.addEventListener("DOMContentLoaded", function () {
    const hamburger = document.getElementById("hamburger");
    const sidebar = document.querySelector(".sidebar");
    const mainContent = document.querySelector(".main-content");

    hamburger.addEventListener("click", function () {
        sidebar.classList.toggle("active");
        mainContent.classList.toggle("blur");
    });
});
console.log("Sort:", document.getElementById('sortSelect').value);
console.log("Search Query:", query);

    </script>
</body>
</html>
