<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.form.html");
    exit;
}

include "db_connection.php"; // Assumes $conn is your mysqli connection

// Fetch the user's role and ban details
$current_user_id = $_SESSION['user']['id'];
$user_id = $_SESSION['user']['id'] ?? null;

$chat_link = "chat.php"; // Default link if no chats exist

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

$sql = "SELECT role FROM users WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $current_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close(); // Close the statement after fetching data

    if (!$user || $user['role'] == 2) {
        // If the user is not banned/warned, redirect to the home page
        header("Location: index.php");
        exit;
    }

} else {
    echo "Error fetching user data.";
    exit;
}

$query = "SELECT profile_image FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Periksa apakah ada hasil dari query
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $user_profile_image = !empty($row['profile_image']) ? $row['profile_image'] : 'default_profile.jpg';
} else {
    // Jika tidak ada hasil, gunakan default image
    $user_profile_image = 'default_profile.jpg';
}


// Close the database connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activation Code</title>
    <!-- Link ke Bootstrap 5 CSS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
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

        .hero-section {
            position: relative;
            width: 100%;
            height: 400px;
            overflow: hidden;
            text-align: center;
        }

        .hero-images {
            display: flex;
            width: 300%;
            height: 100%;
            animation: slideImages 15s infinite;
        }

        .hero-image {
            width: 33.33%;
            height: 100%;
            object-fit: cover;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.548);
            z-index: 0;
        }

        .hero-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 3rem;
            font-weight: bold;
            z-index: 1;
        }

        @keyframes slideImages {
            0% {
                transform: translateX(0);
            }
            30% {
                transform: translateX(0);
            }
            33.33% {
                transform: translateX(-33.33%);
            }
            63.33% {
                transform: translateX(-33.33%);
            }
            66.66% {
                transform: translateX(-66.66%);
            }
            95% {
                transform: translateX(-66.66%);
            }
            100% {
                transform: translateX(0);
            }
        }

        .btn-primary {
            background-color: #1976d2;
            border-color: #1976d2;
            display: inline-block;
            width: 200px;
            padding: 10px 20px;
            margin-top: 20px;
            z-index: 2;
        }

        .btn-primary:hover {
            background-color: #1565c0;
            border-color: #1565c0;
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

        .service-box, .delivery-box {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            height: 350px;
        }

        .service-box img, .delivery-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .service-box:hover, .delivery-box:hover {
            transform: translateY(-10px);
        }

        .box-content {
            position: absolute;
            bottom: 20px;
            left: 20px;
            color: white;
            z-index: 1;
        }

        .box-title {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .box-description {
            font-size: 1rem;
            margin-top: 10px;
        }

        .btn-box {
            margin-top: 15px;
            padding: 8px 20px;
            background-color: #1976d2;
            color: white;
            border: none;
            border-radius: 5px;
        }

        .btn-box:hover {
            background-color: #1565c0;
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

        .explore-products {
            text-align: center;
            margin-top: 50px;
        }

        .explore-products h3 {
            font-size: 2rem;
            font-weight: bold;
        }

        .explore-products .btn-explore {
            margin-top: 20px;
            padding: 10px 25px;
            background-color: #86a6bf;
            color: white;
            border: none;
            border-radius: 5px;
        }

        .explore-products .btn-explore:hover {
            background-color: #506d85;
        }

        @keyframes slideUp {
            from {
                transform: translateY(100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .advantage-box {
            background-color: #86a6bf;
            padding: 20px;
            color: white;
            border-radius: 10px;
            text-align: center;
            opacity: 0;
            height: 200px;
            transform: translateY(50px);
            transition: opacity 5.0s ease, transform 5.0s ease;
        }

        .advantage-box.animate {
            animation: slideUp 1.5s forwards;
        }

        .advantage-box h4 {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .advantage-box p {
            font-size: 1rem;
            margin-top: 10px;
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
    margin-top: 20px;
    margin-bottom: 10px;
}

#navbarNav{
    margin-top: 10px;
}

.search-container form {
    width: 100%;
}

.hero-text{
    font-size: 35px;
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
    margin-top: 40px;
    margin-bottom: 10px;
}

#navbarNav{
    margin-top: 10px;
}

.search-container form {
    width: 100%;
}

.hero-text{
    font-size: 30px;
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
}

@media (max-width: 520px) {
    .navvy {
        display: none !important;
    }
}

.restricted-container {
  background-color: white;
  padding: 30px;
  border-radius: 15px;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
  text-align: center;
  max-width: 500px;
  width: 100%;
}

.restricted-container h1 {
  color: #dc3545;
  margin-bottom: 20px;
}

.restricted-container p {
  font-size: 18px;
  margin-bottom: 20px;
}

.restricted-container .logout-btn {
  background-color: #dc3545;
  color: white;
  padding: 10px 20px;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  font-size: 16px;
  transition: background-color 0.3s;
}

.restricted-container .logout-btn:hover {
  background-color: #c82333;
}

html, body {
    height: 100%;
    margin: 0;
    display: flex;
    flex-direction: column;
}

.main-content {
    flex: 1;!important /* Expands dynamically */
    padding: 20px;
}

.main-content {
    max-width: 600px;
    margin: 30px auto;
    padding: 20px;
    background: linear-gradient(145deg, #f8f9fa, #e9ecef);
    border-radius: 15px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
    text-align: center;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.sac-title {
    font-size: 28px;
    color: #343a40;
    margin-bottom: 25px;
}

.sac-section {
    display: flex;
    flex-direction: column;
    gap: 15px;
    align-items: center;
}

.form-control-custom {
    padding: 12px 20px;
    width: 100%;
    max-width: 400px;
    border: 2px solid #ced4da;
    border-radius: 10px;
    font-size: 16px;
    transition: 0.3s ease;
}

.form-control-custom:focus {
    outline: none;
    border-color: #6f42c1;
    box-shadow: 0 0 8px rgba(111, 66, 193, 0.3);
}

.btn-custom {
    background-color: #6f42c1;
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: 0.3s ease;
}

.btn-custom:hover {
    background-color: #59329c;
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(0, 0, 0, 0.15);
}

.sac-message {
    margin-top: 10px;
    font-weight: 500;
    color: #dc3545;
    font-size: 15px;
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
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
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
    <br>
    <h1 class="sac-title">🚀 Become a Seller Now!</h1>

    <div class="sac-section">
        <input type="text" id="sacInput" placeholder="Enter your Seller Activation Code..." class="form-control-custom">
        <button onclick="verifySAC()" class="btn-custom">🔓 Activate Seller Key (ASK)</button>
        <p id="sacResponse" class="sac-message"></p>
        <h3>How to obtain your own unique key?</h3><br>

        <ol type="1">
    <li>Contact one of these people through Whatsapp: Prisilia (082214722836), Richard (085693230231)</li>
    <li>Confirm that you want to be a part in our community as seller</li>
    <li>Pay <b>IDR 5000</b> as fee of entering as seller</li>
    <li>Confirm your payment</li>
    <li>Wait for your activation code to be delivered :D</li>
    </ol><br>

    <h3>Perks of being seller</h3><br>
    <ol type="1">
    <li>You may add post directly in the "Forum". This is your chance to advertise your products!</li>
    <li>You can also add image during forum discussion</li>
    </ol><br>
    </div>

</div>

    <footer class="footer">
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
    <script>
document.addEventListener("DOMContentLoaded", function () {
    // Hamburger menu functionality
    const hamburger = document.getElementById("hamburger");
    const sidebar = document.querySelector(".sidebar");
    const mainContent = document.querySelector(".main-content");

    if (hamburger && sidebar && mainContent) {
        hamburger.addEventListener("click", function () {
            sidebar.classList.toggle("active");
            mainContent.classList.toggle("blur");
        });
    }

    // IntersectionObserver for .advantage-box
    const boxes = document.querySelectorAll('.advantage-box');

    if (boxes.length > 0) {
        const animateBox = (box, delay) => {
            setTimeout(() => {
                box.classList.add('animate');
            }, delay);
        };

        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    if (entry.target === boxes[0]) {
                        animateBox(boxes[1], 600);
                        animateBox(boxes[2], 1200);
                    }

                    entry.target.classList.add('animate');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        observer.observe(boxes[0]);
    }
});

function verifySAC() {
    const code = document.getElementById('sacInput').value.trim();
    const responseEl = document.getElementById('sacResponse');

    if (code === '') {
        responseEl.textContent = "Please enter a code.";
        responseEl.style.color = "crimson";
        return;
    }

    fetch('verify_code.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `code=${encodeURIComponent(code)}`
    })
    .then(res => res.json())
    .then(data => {
        responseEl.textContent = data.message;
        responseEl.style.color = data.success ? "green" : "crimson";
    })
    .catch(err => {
        responseEl.textContent = "Invalid Code.";
        responseEl.style.color = "crimson";
    });
}
</script>


</body>
</html>
