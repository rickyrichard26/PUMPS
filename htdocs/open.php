<?php 
session_start();
require 'db_connection.php';

if (!isset($_SESSION['user'])) {
    header("Location: page.html");
    exit;
}

if (isset($_GET['post_id'])) {
    $_SESSION['post_id'] = $_GET['post_id'];
}

$parent_id = $_SESSION['post_id'];


$query = "SELECT open_posts.*, users.fullname 
          FROM open_posts 
          JOIN users ON open_posts.user_id = users.id 
          ORDER BY open_posts.created_at ASC";

$result = $conn->query($query);


$user_id = $_SESSION['user_id'] ?? 0;

if ($user_id > 0) {
    $query = "SELECT profile_image FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result_profile = $stmt->get_result();

    if ($result_profile->num_rows > 0) {
        $row = $result_profile->fetch_assoc();
        $user_profile_image = !empty($row['profile_image']) ? $row['profile_image'] : 'default_profile.jpg';
    } else {
        $user_profile_image = 'default_profile.jpg';
    }

    $stmt->close();
} else {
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

if ($user_id) {
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result2 = $stmt->get_result();
    if ($row = $result2->fetch_assoc()) {
        $userRole = $row['role']; // Get the actual role
    }
    $stmt->close();
}



// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Forum</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="script.js"></script> 
    <script>
    
    </script>
    <style>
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
        margin-top: 45px;!important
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

/* Hide sidebar by default */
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

    .hamburger{
        bottom: 20px;!important
    }
}

@media (max-width: 520px) {
    .navvy {
        display: none !important;
    }
}


@media (min-width:320px) and (max-width: 600px) {
    .user-box {
        flex-direction: column; 
        text-align: center; 
        align-items: center; 
    }

    .profile-pic {
        width: 50px;
        height: 50px;
        margin-bottom: 5px;
    }

    .post-img {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
        display: block;
        margin: 10px auto;
    }

    .post-buttons {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
    }

    .post-buttons .btn {
        width: 90%;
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
                    <li class="nav-item"><a class="nav-link" href="FORUM.php">Forum</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $chat_link; ?>">Chats Inbox</a></li>
                    <li class="nav-item"><a class="nav-link active" href="termspolicies.php">Terms & Policies</a></li>
                    <li class="nav-item"><a class="nav-link logout-btn" href="logout.php">Log-out</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>


<div class="main-content">
<div class="header">
   <h2>🍔🍚🧋🍜🍩</h2>
</div>

<ol class="list-group list-group-numbered mt-4" id="forumPosts">
    <span class="forum" style="position: relative; left: 30px;"><h1>Hello!! Welcome to PUMPS </h1></span>
    <span class="description" style="position: relative; left: 30px; font-size:25px;">Please refer to the rules and keep the forum a safe environment. Happy buying/selling (˶ˆᗜˆ˵)</span>
    <br><br>
</ol>

<div class="container mt-4 d-flex justify-content-between">
    <a href="FORUM.php">
        <button id="backforum" class="btnforumreturn" style="border: none; border-radius:10px; width: 150px; height: 40px; background-color: blue; color:white;">
            Back To Forum
        </button>
    </a>

    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#postModal" 
        style="border: none; border-radius:10px; width: 150px; height: 40px; background-color: blue; color:white;">
        Add Post
    </button>
</div>

<div class="container mt-4">
   
<!-- Modal Add New Post -->
<div class="modal fade" id="postModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
            <form id="postForm" action="save_forum_post.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" id="post_id" name="post_id" value=""> <!-- ID post jika ini edit -->
    <input type="hidden" name="parent_id" value="<?php echo($parent_id)?>">
    
    <div class="mb-3">
        <label class="form-label">Font Size (15-25)</label>
        <input type="number" class="form-control" name="font_size" min="15" max="25" value="15">
    </div>

    <div class="mb-3">
        <label class="form-label">Content</label>
        <textarea id="postContent" class="form-control" name="content" rows="3" required></textarea>
    </div>

<?php if ($userRole == '2' || $userRole == '3'): ?>
    <div class="mb-3">
        <label class="form-label">Upload Image</label>
        <input type="file" class="form-control" name="image">
    </div>
<?php endif; ?>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Post</button>
    </div>
</form>

            <form id="postForm2" action="load_forumPost.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="parent_id" value="<?php echo isset($parent_id) ? htmlspecialchars($parent_id) : ''; ?>">
            </form>

            </div>
        </div>
    </div>
</div>

    
    <!-- List of Posts -->
    <div id="postList" class="mt-4">
        <?php include 'load_forumPost.php'; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function replyToUser(postId, username) {
        document.getElementById("post_id").value = postId;
        var textarea = document.getElementById("postContent");
        textarea.value = "@" + username + " ";
        textarea.focus();
        var postModal = new bootstrap.Modal(document.getElementById("postModal"));
        postModal.show();
    }
</script>

<footer class="footer">
    <div class="footer-left">
        <div class="d-flex">
            <p><strong>Find Us:</strong></p><br>
        </div>
        <div class="d-flex">
            <p>+62 123 456 7890</p>
        </div>
        <div class="d-flex">
           <p>pumps.desk@gmail.com</p>
        </div>
        <div class="footer-divider"></div>
    </div>
    <div class="footer-right">
        <p>&copy; 2024 Group 1 | All Rights Reserved</p>
    </div>
</footer>
</div>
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

</script>
</body>
</html>

