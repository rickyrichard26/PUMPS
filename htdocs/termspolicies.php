<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: page.html");
    exit;
}

include "db_connection.php";
$user_id = $_SESSION['user']['id'] ?? null;
$chat_link = "chat.php"; // Default link if no chats exist

if ($user_id) {
    $sql = "SELECT DISTINCT 
        u.id AS recent_chat_user,
        u.fullname AS recent_chat_fullname,
        m.sent_at
    FROM messages m
    JOIN users u ON u.id = IF(m.sender_id = ?, m.receiver_id, m.sender_id)
    WHERE m.sender_id = ? OR m.receiver_id = ? 
    ORDER BY m.sent_at DESC 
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

$host = 'sql109.iceiy.com';  
$dbname = 'icei_38565583_user_management';  
$username = 'icei_38565583';  
$password = 'p2GrhkHzLdxV';  
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}

$query = "SELECT profile_image FROM users WHERE id = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

$user_profile_image = !empty($result) && !empty($result['profile_image']) ? $result['profile_image'] : 'default_profile.jpg';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy &amp; Terms - PUMPS</title>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: rgb(220, 232, 244);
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
            flex-wrap: nowrap;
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
            margin-left: 10px;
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
            margin-top: 15px;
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
        .footer-divider {
            width: 100%;
            border-top: 1.5px solid #1976d2;
            margin: 15px 0;
        }
        .footer-right {
            text-align: left;
            width: 100%;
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
        @media (max-width: 1280px) {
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
            #navbarNav {
                margin-top: 10px;
            }
            .search-container form {
                width: 100%;
            }
        }
        @media (max-width: 768px) {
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
            #navbarNav {
                margin-top: 10px;
            }
            .search-container form {
                width: 100%;
            }
        }
        /* --- Mobile Hamburger and Sidebar (Added) --- */
        .hamburger {
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1100;
            cursor: pointer;
            background: rgba(255, 255, 255, 0.8);
            padding: 8px 10px;
            border-radius: 5px;
            display: none; /* Hidden by default on larger screens */
        }
        .bar {
            width: 30px;
            height: 4px;
            background: black;
            margin: 5px 0;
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
            text-align: center;
        }
        .sidebar-menu .menu-item {
            padding: 15px;
        }
        .sidebar-menu .menu-item a {
            color: white;
            font-size: 24px;
            text-decoration: none;
        }
        /* Show hamburger on mobile screens */
        @media (max-width: 520px) {
            .hamburger {
                display: block;
            }
            /* Optionally hide the regular navbar links */
            .navvy {
                display: none !important;
            }
        }
    </style>
</head>
<body>
<!-- Header / Navbar -->
<nav class="navbar navbar-expand-lg navbar-light">
  <div class="container-fluid d-flex align-items-center">
      <!-- Left: Logo -->
      <div class="d-flex align-items-center flex-grow-0">
          <a href="index.php">
              <img src="PUMPS.jpg" width="135px" height="25px" alt="Logo">
          </a>
      </div>
      <!-- Center: Search Bar -->
      <div class="search-container d-flex justify-content-center flex-grow-0.8">
          <form action="search_users.php" method="GET" class="d-flex">
              <input type="text" id="searchText" name="search" placeholder="Search users..." class="searchText" maxlength="40">
              <button type="submit" class="searchButton">Search</button>
          </form>
      </div>
      <!-- Right: Profile Picture & Navbar -->
      <div class="d-flex align-items-center ms navvy">
          <!-- Profile Picture -->
          <a href="profile_controller.php" class="me-3">
              <img src="<?php echo htmlspecialchars($user_profile_image); ?>" alt="Profile" class="profile-img">
          </a>
          <!-- Navigation Links (Terms link included) -->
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

<!-- Mobile Hamburger and Sidebar (Added) -->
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
        <li class="menu-item" data-label="Home"><a href="index.php">🏠 Home</a></li>
        <li class="menu-item" data-label="About"><a href="about.php">ℹ️ About</a></li>
        <li class="menu-item" data-label="Forum"><a href="FORUM.php">💬 Forum</a></li>
        <li class="menu-item" data-label="Chats Inbox"><a href="<?php echo $chat_link; ?>">📥 Chat Inbox</a></li>
        <li class="menu-item" data-label="Terms & Policies"><a href="termspolicies.php">📜 Terms & Policies</a></li>
        <li class="menu-item logout" data-label="Log-out"><a href="logout.php">🚪 Logout</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="container mt-5">
  <!-- Privacy Policy Section -->
  <div id="privacy-section">
    <h3 class="section-title">Community Terms & Policies</h3>
    <div class="section-description">
        <p>Last modified: March 25, 2025</p>
        <p>Our goal in creating this Privacy Policy is to keep the buying and selling activities at PUMPS safe
        and comfortable for all parties. That way, each party can feel the benefits and make
        this place a marketplace that respects each other. We try our best to
        protect everyone's interests by creating this terms and policies. Therefore, cooperation from each party is also needed.</p>
        
        <h4>1. What information do we collect?</h4>
        <p>PUMPS collect general information from each user while upholding the security of existing data. The information we collect is in the form of
        name, email address, sales location, delivery, payment matters and other important information
        that can facilitate and support transaction activities between parties.</p>
        
        <h4>2. What is your information used for?</h4>
        <p>The information we collect aims to support the smoothness
        and ease of existing transactions. We can help in creating
        and managing your account, preventing any form of fraud that violates rights, transaction activities and good interactions
        according to the role of both sellers/buyers. We can also use your information
        for the future development of our website in order to provide a platform that satisfies you. This also applies if you also have
        suggestions and input that we can consider in the future.</p>
        
        <h4>3. Third parties and information sharing</h4>
        <p>Your information may be required by third parties, such as service providers
        the payment method you use and the purpose of managing your session on this website,
        collecting your information and buying/selling actions; and existing legal requirements. Outside of these matters, if in the future, we need your information for certain purposes,
        we will contact you and ask for further availability.</p>

        <h4>4. Only as a place to buy and sell, nothing else</h4>
        <p>We created PUMPS with the aim of facilitating buying and selling activities on campus.
        For buyers, upload only the products you want to sell and not other content
        that is not related to buying and selling activities, as well as for buyers
        who can buy goods from sellers.</p>

        <h4>5. The use of bad words, pornographic content, bullying and racism is strictly prohibited</h4>
        <p>We urge cooperation from all parties, both sellers and buyers to avoid things that are not in
        accordance with ethics and existing laws. Any form of rudeness in this forum, such as the use 
        of harsh words, pornography, bullying, racism and other things that can cause uncomfortable 
        buying and selling activities, are strictly prohibited and not tolerated. If we find something 
        similar, your account will be blocked and deleted. Respect all parties present and 
        behave wisely and politely to create a positive shopping environment.</p>

        <h4>6. It is forbidden to duplicate/use the PUMPS website/logo without permission</h4>
        <p>The website and also the logo involving PUMPS are of course our rights
        which we will protect and are exclusive. Therefore, every party is prohibited from
        duplicating/modifying/using the PUMPS website/logo without official permission
        from us. Any form of involvement of the PUMPS website/logo outside and also
        misuse of the existing PUMPS website/logo is strictly prohibited and constitutes
        a violation of rights.</p>

        
        <h4>7. Suggestions and prohibitions regarding product sales</h4>
        <p>The main purpose of PUMPS is as a marketplace that
        helps to sell products easily and conveniently. Therefore,
        the following should be considered:
        <ol>
        <li>The seller must provide a clear description and image of the product being sold.</li>
        <li>Include the availability of delivery locations, additional fees, product categories, product images and descriptions that are
        correct, actual and clear so that they can arouse the interest and trust of buyers.</li>
        <li>It is prohibited to falsify personal/product identities (such as seller/buyer names, product names, delivery locations, etc.) to cheat.</li>
        <li>It is prohibited to sell products of poor quality and provide wrong product information that does not match the information listed on the forum.</li>
        <li>It is prohibited to manipulate prices on products listed on the forum.</li>
        <li>Promotion of other marketplaces/platforms on PUMPS and the inclusion of links in images/descriptions of the forum that take buyers out of the PUMPS website are strictly prohibited.</li>
        </ol></p>
        
        <h4>8. Selling products in the form of physical goods, not services</h4>
        <p>PUMPS was created as a comfortable and safe place to buy and sell for
        each party, so it is important to include clear information
        regarding the goods and products being sold. Therefore, we do not support
        and guarantee any form of service sales in this forum.</p>

        <h4>9. It is prohibited to spam and upload duplicate products</h4>
        <p>Your cooperation is expected to maintain the buying and selling environment in PUMPS to remain conducive and respectful
        to each other. One way to do this is by not spamming/uploading the same product repeatedly. A product is considered spam if 
        the same account uploads the product more than 3 times a day on this website without making a significant difference from the previous posts.</p>

        <h4>10. Use the chat feature wisely</h4>
        <p>We provide a chat feature between users in the hope of facilitating 
        and clarifying existing buying and selling transaction activities. That way, you are expected to use the existing chat feature wisely to 
        discuss existing products clearly and transparently between sellers and buyers involved in the existing product. Bullying, violence and 
        using the chat feature outside of the related product discussion are prohibited.<p>

        <h4>11. Protect your personal information</h4>
        <p>PUMPS is only used as a means of buying and selling between parties. Therefore, please note the following:
        <ol>
        <li>It is prohibited to disseminate personal information that is not related to buying and selling activities at PUMPS and that is not requested by us. 
        We will not be responsible for any leaks and dissemination of your personal information caused by your own negligence.</li>
        <li>It is prohibited to commit fraud/crime in the name of PUMPS for personal gain.
        This is a violation of the law. All forms of information and official notifications from PUMPS only come from the 
        official contact person we have listed on this website (Wilbert).</li>
        </ol></p>

        <h4>12. Regarding payment methods</h4>
        <p>The use of direct payment methods from this website is still in the development stage. 
        For now, we provide the freedom to use payment methods and procedures agreed upon by both 
        parties between the seller and the buyer regarding a product. We continue to urge that the 
        payment method used is an official and safe payment method for each party. Once again we 
        emphasize that we are not responsible for any losses experienced by sellers and buyers 
        related to the existing payment methods because we have given freedom regarding the agreement 
        of both parties. We apologize for the inconvenience. We will try to immediately provide a 
        payment method directly on this website in order to create an easy and safe transaction process.
        <p>

        <h4>13. Changes to the terms and policies</h4>
        <p>We will continue to update these terms and policies in the future for the common good.
        If there are any changes regarding this, we will inform you via the email you registered or from 
        this website itself. You can also provide a response regarding changes to the existing policies. 
        Continuing to use this website means agreeing to the existing terms and policies.<p>

        <h4>14. Contact us if needed</h4>
        <p>For further questions and concerns regarding the existing terms and policies or regarding the buying and selling process at PUMPS, please contact:<br>
        <strong>Wilbert</strong><br>
        <strong>+62 851 6181 3839</strong><p><br>

        <p>Thank you for complying with the existing terms and policies. We greatly appreciate 
        you for being willing to cooperate and use PUMPS. Continue to create a safe, comfortable 
        and practical buying and selling environment by supporting and respecting each other. 
        Interact well, stay alert to all forms of fraud/cheating. We really need your awareness 
        and support to develop PUMPS to be even better in the future.</p>

        <p>We really need your feedback and suggestions for the development of PUMPS.
        If you have ideas or things you want to convey to improve your comfort while shopping, 
        do not hesitate to contact the contact person that we have provided on this website.</p>

        <p>Please communicate anything related to PUMPS with us.</p>
    </div>
  </div>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="footer-left">
        <div class="d-flex">
            <p><strong>Find Us:</strong></p>
        </div>
        <div class="d-flex">
            <p>+62 851 6181 3839 (Wilbert)</p>
        </div>
        <div class="d-flex">
            <p>pumps_desk.@gmail.com</p>
        </div>
        <div class="footer-divider"></div>
    </div>
    <div class="footer-right">
        <p>&copy; 2024-2025 Group 1 Economics Survival CIT5</p>
    </div>
</footer>    

<!-- Mobile Sidebar Toggle Script (Added) -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const hamburger = document.getElementById("hamburger");
    const sidebar = document.querySelector(".sidebar");
    const mainContent = document.querySelector(".container");
    
    hamburger.addEventListener("click", function () {
        sidebar.classList.toggle("active");
        mainContent.classList.toggle("blur");
    });
});
</script>
</body>
</html>
