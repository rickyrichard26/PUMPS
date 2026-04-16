<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: page.html");
    exit;
}

include "db_connection.php";

// Get logged-in user's ID
$current_user_id = $_SESSION['user']['id'];

// Fetch complete user data from database
$sql = "SELECT id, fullname, profile_image, role FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$result = $stmt->get_result();
$current_user = $result->fetch_assoc();

// Update session with fresh data
$_SESSION['user'] = [
    'id' => $current_user['id'],
    'fullname' => $current_user['fullname'],
    'profile_image' => $current_user['profile_image'],
    'role' => $current_user['role']
];

// Get search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Chat link setup
$chat_link = "chat.php";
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
$stmt->bind_param("iii", $current_user_id, $current_user_id, $current_user_id);
$stmt->execute();
$result = $stmt->get_result();
$recent_chat = $result->fetch_assoc();

if ($recent_chat) {
    $recent_user_id = $recent_chat['recent_chat_user'];
    $recent_fullname = urlencode($recent_chat['recent_chat_fullname']);
    $chat_link = "chat.php?user_id=$recent_user_id&fullname=$recent_fullname";
}

// Database query for search results
$admins = [];
$sellers = [];
$buyers = [];
if (!empty($search)) {
    $stmt = $conn->prepare("SELECT id, fullname, profile_image, role 
                           FROM users 
                           WHERE fullname LIKE ? 
                           ORDER BY role DESC, fullname ASC");
    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($user = $result->fetch_assoc()) {
        if ($user['role'] == '3') {
            $admins[] = $user;
        } elseif ($user['role'] == '2') {
            $sellers[] = $user;
        } else {
            $buyers[] = $user;
        }
    }
}

// Profile image setup with fallback
$user_profile_image = !empty($current_user['profile_image']) 
                    ? $current_user['profile_image'] 
                    : 'default.jpg';

// Check if user is banned
try {
    $sql = "SELECT role FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $current_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && $user['role'] === '4') {
        header("Location: banned_warned.php");
        exit;
    }
} catch (mysqli_sql_exception $e) {
    error_log("Database Error: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results</title>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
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
    background-color: #b0c4de;
    color: #000;
}

.search-container {
    flex-grow: 0.5;
    display: flex;
    justify-content: center;
    max-width: 100%;
}

.search-container form {
    width: 100%;
    display: flex;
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
    resize: none;
    overflow: hidden;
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

.profile-img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: block;
    object-fit: cover;
}

.user-card {
    display: flex;
    align-items: center;
    padding: 15px;
    margin-bottom: 15px;
    background-color: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
    cursor: pointer;
}

.user-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.user-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    margin-right: 20px;
    object-fit: cover;
}

.role-badge {
    font-size: 0.8rem;
    margin-left: 10px;
}

.section-heading {
    margin: 30px 0 15px 0;
    padding-bottom: 10px;
    border-bottom: 2px solid #1976d2;
}

.footer {
    background-color: #c8d5e0;
    padding: 20px;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    width: 100%;
    margin-top: auto;
}

.footer-left {
    display: flex;
    flex-direction: column;
    text-align: left;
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

.sidebar.active {
    left: 0;
}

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

@media (max-width: 768px) {
    .container-fluid {
        flex-direction: column;
        align-items: center;
    }
    
    .search-container {
        width: 100%;
        max-width: 90%;
        margin-top: 45px !important;
        margin-bottom: 10px;
    }
    
    #navbarNav {
        margin-top: 10px;
    }
    
    .search-container form {
        width: 100%;
    }
}

@media (max-width: 520px) {
    .navvy {
        display: none !important;
    }
}
    </style>
</head>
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
    <div id="main-content" class="container mt-4">
        <div class="search-results">
            <h2>Search Results for "<?php echo htmlspecialchars($search); ?>"</h2>
            
            <?php if (empty($search)): ?>
                <div class="alert alert-info mt-3">Please enter a search term</div>
            <?php elseif (empty($admins) && empty($sellers) && empty($buyers)): ?>
                <div class="alert alert-warning mt-3">No users found matching your search</div>
            <?php else: ?>
                <!-- Administrators Section -->
                <?php if (!empty($admins)): ?>
                    <h4 class="section-heading">Administrators</h4>
                    <div class="admin-list">
                        <?php foreach ($admins as $user): ?>
                            <a href="profile_controller.php?user_id=<?php echo $user['id']; ?>" class="text-decoration-none text-dark">
                                <div class="user-card">
                                    <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($user['fullname']); ?>" 
                                         class="user-avatar">
                                    <div class="user-info">
                                        <h5><?php echo htmlspecialchars($user['fullname']); ?>
                                            <span class="badge bg-danger role-badge">Administrator</span>
                                        </h5>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Sellers Section -->
                <?php if (!empty($sellers)): ?>
                    <h4 class="section-heading">Sellers</h4>
                    <div class="seller-list">
                        <?php foreach ($sellers as $user): ?>
                            <a href="profile_controller.php?user_id=<?php echo $user['id']; ?>" class="text-decoration-none text-dark">
                                <div class="user-card">
                                    <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($user['fullname']); ?>" 
                                         class="user-avatar">
                                    <div class="user-info">
                                        <h5><?php echo htmlspecialchars($user['fullname']); ?>
                                            <span class="badge bg-warning role-badge">Seller</span>
                                        </h5>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Buyers Section -->
                <?php if (!empty($buyers)): ?>
                    <h4 class="section-heading">Buyers</h4>
                    <div class="buyer-list">
                        <?php foreach ($buyers as $user): ?>
                            <a href="profile_controller.php?user_id=<?php echo $user['id']; ?>" class="text-decoration-none text-dark">
                                <div class="user-card">
                                    <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($user['fullname']); ?>" 
                                         class="user-avatar">
                                    <div class="user-info">
                                        <h5><?php echo htmlspecialchars($user['fullname']); ?>
                                            <span class="badge bg-success role-badge">Buyer</span>
                                        </h5>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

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
</div>
<script>document.addEventListener("DOMContentLoaded", function () {
    const hamburger = document.getElementById("hamburger");
    const sidebar = document.querySelector(".sidebar");
    const mainContent = document.querySelector(".main-content");

    hamburger.addEventListener("click", function () {
        sidebar.classList.toggle("active");
        mainContent.classList.toggle("blur");
    });
});
</script>
</body>
</html>