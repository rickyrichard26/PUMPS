<?php
session_start();

// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
    header("Location: page.html");
    exit;
}

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database credentials
$host = 'sql204.iceiy.com';  
$dbname = 'icei_38440980_user_management';  
$username = 'icei_38440980';  
$password = 'VwdRGXO64ubW';  
// Create a PDO connection
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}

// Get user ID from session
$user_id = $_SESSION['user']['id'] ?? null;
$chat_link = "chat.php"; // Default link if no chats exist

// Fetch the most recent chat for the user
if ($user_id) {
    $sql = "SELECT DISTINCT 
                u.id AS recent_chat_user,
                u.fullname AS recent_chat_fullname,
                m.sent_at
            FROM messages m
            JOIN users u ON u.id = IF(m.sender_id = :user_id, m.receiver_id, m.sender_id)
            WHERE m.sender_id = :user_id OR m.receiver_id = :user_id 
            ORDER BY m.sent_at DESC 
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $recent_chat = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($recent_chat) {
        $recent_user_id = $recent_chat['recent_chat_user'];
        $recent_fullname = urlencode($recent_chat['recent_chat_fullname']);
        $chat_link = "chat.php?user_id=$recent_user_id&fullname=$recent_fullname";
    }
}

// Fetch the user's profile image
$query = "SELECT profile_image FROM users WHERE id = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if the query returned a result
if (!empty($result)) {
    $user_profile_image = !empty($result['profile_image']) ? $result['profile_image'] : 'default_profile.jpg';
} else {
    // Use a default image if no profile image is found
    $user_profile_image = 'default_profile.jpg';
}

// Fetch the user's role and check if they are banned
try {
    $sql = "SELECT role FROM users WHERE id = :user_id";
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if the user is banned (role == '4')
    if ($user && $user['role'] === '4') {
        header("Location: banned_warned.php");
        exit;
    }
} catch (PDOException $e) {
    // Log the error and handle it gracefully
    error_log("Database Error: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}

// Close the database connection
$conn = null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About</title>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
       body {
            background-color:rgb(220, 232, 244);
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

        .slider-container {
            position: relative;
            width: 80%;
            margin: 50px auto;
            overflow: hidden;
        }

        .slider-box {
            display: flex;
            transition: transform 0.5s ease;
        }

        .advantage-box {
            background-color: #1976d2;
            padding: 20px;
            color: white;
            border-radius: 10px;
            text-align: center;
            opacity: 0;
            height: 200px;
            transform: translateY(50px);
            transition: opacity 5.0s ease, transform 5.0s ease;
            flex: 0 0 100%;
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

        .slider-button {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background-color: #1976d2;
            color: white;
            border: none;
            padding: 10px;
            cursor: pointer;
            border-radius: 50%;
            font-size: 1.5rem;
        }

        .slider-button-left {
            left: 10px;
        }

        .slider-button-right {
            right: 10px;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        margin-top: 50px;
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
                    <li class="nav-item"><a class="nav-link active" href="about.php">About</a></li>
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
    <div class="container mt-5">
        <!-- Ringkasan -->
        <div class="mt-5">
            <h3 class="section-title">About PUMPS</h3><br>
            <p class="section-description">
                President University Marketplace for Students  (PUMPS) is a website used for product trading 
                activities within the President University environment. PUMPS is used as a forum for students 
                to publish and sell their merchandise in the form of food, drinks, snacks and so on. 
                That way, this website will make it easier for buyers to access every product available.<br>
                <br>
             PUMPS was initially created by 6 President University students in order to fulfill a project from one 
                of the courses, namely Economic Survival 1: Business Creation/Internship Experience, which was then 
                continuously developed to become a forum and make it easier for students to carry out trading activities 
                within the campus.
                The six people who created PUMPS are:
                <ol type="1">
                <li>Willbert Leonard Harriman</li>
                <li>Jovan Farentino Thesar</li>
                <li>Ricky Richard Takahindangen</li>
                <li>Albertus Rimba</li>
                <li>Gelsy Shakyla Hermawan</li>
                <li>Prisilia Sibagariang</li>
                <li>Wang Haiyang</li>
                </ol></p>
                
                <p class="section-description">
             PUMPS was created with the aim of facilitating trading activities between President University students. 
                We tried to analyze the problems experienced by students in selling using group chat. We see 
                ineffectiveness in this regard, both from the seller and buyer perspective.<br>
                <br>
                For sellers, the problems experienced can be in the form of group opening and closing hours, 
                ineffectiveness in recording buyer orders, products being covered by other products that have just been 
                sent and time inefficiency.<br>
                <br>
                For buyers, the problems experienced can be in the form of difficulty in finding a particular 
                product they want to buy, confusion due to the accumulation of chats due to many sellers 
                sending products to more than one group and so on.<br>
                <br>
                Therefore, we try to overcome this problem by creating PUMPS. The advantages of PUMPS can be: 
                (1) All products will appear on PUMPS clearly and completely, (2) Ease of managing all orders, 
                so that each order will not be missed, (3) Ease of access and Time Efficiency.
            </p>
        </div>
        </div><br>

        <h3 class="section-title">Timeline</h3>

        <div class="slider-container">
            <div class="slider-box">
                <div class="advantage-box animate">
                    <h4>October, 2024</h4>
                    <p>Conducted observations on problems experienced by students who made purchases through chat groups.<br> 
                        After the problem was found, conduct a brainstorming to solve the existing problem.</p>
                </div>
                <div class="advantage-box animate">
                    <h4>November, 2024</h4>
                    <p>Started creating a Business Model Canvas (BMC) as a reference in developing a website and its features<br> 
                        to solve problems and provide convenience for students who do trading.</p>
                </div>
                <div class="advantage-box animate">
                    <h4>February-March, 2025</h4>
                    <p>Started improving the website layout and reaching out costumers to reach the initial plan of the website.</p>
                </div>
                
            </div>
        
            <button class="slider-button slider-button-left" onclick="moveSlide(-1)">&#10094;</button>
            <button class="slider-button slider-button-right" onclick="moveSlide(1)">&#10095;</button>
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
                <p>&copy; 2024-2025 Group 1 Economics Survival CIT5</p>
            </div>
        </footer>    
</div>
        <script>
            let currentIndex = 0;
            const boxes = document.querySelectorAll('.advantage-box');
            const sliderBox = document.querySelector('.slider-box');

            function updateSlider() {
                sliderBox.style.transform = `translateX(-${currentIndex * 100}%)`;
            }

            function moveSlide(direction) {
                currentIndex += direction;

                if (currentIndex < 0) {
                    currentIndex = boxes.length - 1;
                } else if (currentIndex >= boxes.length) {
                    currentIndex = 0;
                }

                updateSlider();
            }

            window.onload = () => {
                boxes.forEach((box, index) => {
                    setTimeout(() => {
                        box.classList.add('animate');
                    }, 500 * index);
                });
            };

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