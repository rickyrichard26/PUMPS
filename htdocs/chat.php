<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Redirect to login if user is not logged in
if (!isset($_SESSION['user'])) {
    header("Location: page.html");
    exit;
}

include "db_connection.php"; // Ensure this uses MySQLi
$user_id = $_SESSION['user']['id'] ?? null;
$chat_link = "chat.php"; // Default link if no chats exist

if ($user_id) {
    // Fetch the most recent chat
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

$chat_user_id = $_GET['user_id'] ?? null;
$chat_fullname = $_GET['fullname'] ?? 'Unknown User';

// Fetch the profile image using MySQLi
$query = "SELECT profile_image FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id); // Use "i" for integer
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

// Check if there's a result
if (!empty($row)) {
    $user_profile_image = !empty($row['profile_image']) ? $row['profile_image'] : 'default.jpg';
} else {
    // Use default image if no result
    $user_profile_image = 'default.jpg';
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
    <title>Chat with <?php echo htmlspecialchars($chat_fullname); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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

        .chat-placeholder {
    color: #999; /* Optional: Add a subtle color for the placeholder */
    font-size: 1.5rem; /* Optional: Adjust font size */
    position: relative; /* Position the placeholder absolutely within its parent */
    text-align: center; /* Ensure text is centered */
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

        .chat-container {
            max-width: 700px;
            margin: 20px auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e6ecf0;
        }

        .chat-header h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 600;
            color: #14171a;
        }

        .chat-box {
            height: 450px;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            background-color: #fff;
        }

        .chat-message {
            padding: 12px 16px;
            border-radius: 18px;
            margin-bottom: 8px;
            max-width: 70%;
            word-wrap: break-word;
            font-size: 0.95rem;
            line-height: 1.4;
        }

        .sent {
            align-self: flex-end;
            background-color: #1da1f2;
            color: white;
            margin-left: 30%;
        }

        .received {
            align-self: flex-start;
            background-color: #f1f3f4;
            color: #14171a;
            margin-right: 30%;
        }

        .input-area {
            display: flex;
            align-items: center;
            padding: 15px;
            background: #fff;
            border-top: 1px solid #e6ecf0;
        }

        .message-input {
            flex-grow: 1;
            padding: 12px;
            border: 1px solid #e6ecf0;
            border-radius: 24px;
            margin-right: 12px;
            font-size: 0.95rem;
            transition: border-color 0.2s;
        }

        .message-input:focus {
            outline: none;
            border-color: #1da1f2;
        }

        .send-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background-color: #1da1f2;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .send-btn:hover {
            background-color: #1991db;
        }

        .send-btn:disabled {
            background-color: #9bd1f9;
            cursor: not-allowed;
        }

        .back-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 20px;
            background-color: #1da1f2;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .back-btn:hover {
            background-color: #1991db;
        }


        .footer {
            margin-top: auto;
            background-color: #c8d5e0;
            padding: 20px;
            width: 100%;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-left {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .footer-divider {
            width: 100%;
            border-top: 1.5px solid #1976d2;
            margin: 15px 0;
        }

        .footer-right p {
            margin: 0;
            font-size: 0.9rem;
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


html, body {
    height: 100%;
    margin: 0;
    display: flex;
    flex-direction: column;
}

#main-content {
    flex: 1; /* Expands dynamically */
    padding: 20px;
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
                    <li class="nav-item"><a class="nav-link active" href="<?php echo $chat_link; ?>">Chats Inbox</a></li>
                    <li class="nav-item"><a class="nav-link" href="termspolicies.php">Terms & Policies</a></li>
                    <li class="nav-item"><a class="nav-link logout-btn" href="logout.php">Log-out</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="main-content">
    <div class="container">
        <div class="mt-4">
            <a href="FORUM.php">
                <button class="back-btn">
                    <i class="fas fa-arrow-left me-2"></i>Back to Forum
                </button>
            </a>
        </div>


    <div class="container mt-4">
    <div class="row">
        <!-- Left Panel: List of Recent Chats -->
    <div class="col-md-4 recent-chats">
            <div class="recent-chats-header">
        <h5>Recent Chats</h5>
        </div>
        <div id="recentChats">
            <div class="chat-placeholder">No one to chat!</div>
        </div>
    </div>

        <!-- Right Panel: Chat Interaction -->
        <div class="chat-container">
        <?php if (!empty($chat_fullname) && $chat_fullname !== 'Unknown User'): ?>
            <br>
    <div class="chat-header">
        <h3>Chat with <?php echo htmlspecialchars($chat_fullname); ?></h3>
    </div>
<?php else: ?>
    <br><div class="chat-header" style="text-align: center; padding: 20px; background-color: #f8f9fa; border-bottom: 1px solid #e6ecf0;">
        <h3>Start Chatting With People in the Forum!</h3>
    </div>
<?php endif; ?>
            <div class="chat-box" id="chatBox">
                <!-- Messages will be loaded here -->
            </div>

            <div class="input-area">
                <input type="text" id="messageInput" class="message-input" placeholder="Type your message...">
                <button class="send-btn" onclick="sendMessage()" id="sendButton" disabled>
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>
    </div>
</div>


<style>
    .recent-chats {
        background: #fff;
        border-radius: 10px;
        padding: 15px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .recent-chats-header {
        font-weight: bold;
        margin-bottom: 10px;
    }

    .list-group-item {
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .list-group-item:hover {
        background-color: #f1f3f4;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const chatBox = document.getElementById('chatBox');
        const messageInput = document.getElementById('messageInput');
        const sendButton = document.getElementById('sendButton');
        
        const senderId = <?php echo $_SESSION['user']['id']; ?>;
        const receiverId = <?php echo $chat_user_id; ?>; // The person you're chatting with

        // Fetch messages and recent chats when the page loads
        fetchMessages();
        fetchRecentChats();

        // Set up intervals to refresh messages and recent chats
        setInterval(fetchMessages, 500); // Refresh messages every 0.5 seconds
        setInterval(fetchRecentChats, 2000); // Refresh recent chats every 2 seconds

        function fetchMessages() {
            fetch(`fetch_messages.php?receiver_id=${receiverId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Failed to fetch messages');
                    }
                    return response.json();
                })
                .then(messages => {
                    chatBox.innerHTML = ""; // Clear old messages
                    messages.forEach(msg => {
                        const messageElement = document.createElement('div');
                        messageElement.classList.add('chat-message', msg.sender_id === senderId ? 'sent' : 'received');
                        messageElement.textContent = msg.message;
                        chatBox.appendChild(messageElement);
                    });
                    chatBox.scrollTop = chatBox.scrollHeight; // Scroll to the latest message
                })
                .catch(error => {
                    console.error('Error fetching messages:', error);
                    chatBox.innerHTML = "<div class='chat-placeholder'>Failed to load messages. Please try again later.</div>";
                });
        }

        function sendMessage() {
            const message = messageInput.value.trim();
            if (message === "") return;

            // Disable button to prevent double sending
            sendButton.setAttribute('disabled', 'true');

            fetch('send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `receiver_id=${receiverId}&message=${encodeURIComponent(message)}`
            })
            .then(() => {
                messageInput.value = ""; // Clear the input field
                messageInput.focus(); // Focus back on the input field
                fetchMessages(); // Refresh messages after sending
            })
            .catch(error => {
                console.error('Error sending message:', error);
                alert('Failed to send message. Please try again.');
            })
            .finally(() => {
                sendButton.removeAttribute('disabled'); // Re-enable the send button
            });
        }

        // Enable/disable send button based on input field
        messageInput.addEventListener('input', function () {
            if (this.value.trim().length > 0) {
                sendButton.removeAttribute('disabled'); // Enable button when text exists
            } else {
                sendButton.setAttribute('disabled', 'true'); // Disable when empty
            }
        });

        sendButton.addEventListener('click', sendMessage);

        messageInput.addEventListener('keypress', function (event) {
            if (event.key === 'Enter' && !event.shiftKey && !sendButton.disabled) {
                event.preventDefault();
                sendMessage();
            }
        });

        function fetchRecentChats() {
            fetch('fetch_recent_chats.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Failed to fetch recent chats');
                    }
                    return response.json();
                })
                .then(chats => {
                    const recentChatsContainer = document.getElementById('recentChats');
                    recentChatsContainer.innerHTML = ""; // Clear old content

                    if (chats.length === 0) {
                        recentChatsContainer.innerHTML = "<div class='chat-placeholder'>No recent chats</div>";
                        return;
                    }

                    chats.forEach(chat => {
                        const chatItem = document.createElement('div');
                        chatItem.classList.add('list-group-item', 'd-flex', 'justify-content-between', 'align-items-center');

                        chatItem.innerHTML = `
                            <div>
                                <strong>${chat.fullname}</strong><br>
                                <small>${chat.last_message || 'No messages yet'}</small>
                            </div>
                            ${chat.unread_count > 0 ? '<span class="badge bg-danger rounded-pill">New</span>' : ''}
                        `;


                        chatItem.addEventListener('click', function () {
                            fetch('mark_messages_read.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `chat_partner_id=${chat.user_id}`
                            })
                        .then(response => response.json())
                        .then(data => {
                         if (data.success) {
                                fetchRecentChats(); // Refresh to remove "New" badge
                        }
                        });
                            window.location.href = `chat.php?user_id=${chat.user_id}&fullname=${encodeURIComponent(chat.fullname)}`;
                        });

                        recentChatsContainer.appendChild(chatItem);
                    });
                })
                .catch(error => {
                    console.error("Error fetching recent chats:", error);
                    const recentChatsContainer = document.getElementById('recentChats');
                    recentChatsContainer.innerHTML = "<div class='chat-placeholder'>Failed to load recent chats. Please try again later.</div>";
                });
        }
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

</script>

<br><br>
<footer class="footer">
        <div class="footer-content">
            <div class="footer-left">
                <p><strong>Find Us:</strong></p>
                <p>+62 851 6181 3839 (Wilbert)</p>
                <p>pumps.desk@gmail.com</p>
            </div>
            <div class="footer-divider"></div>
            <div class="footer-right">
                <p>&copy; 2024-2025 Group 1 Economics Survival CIT5</p>
            </div>
        </div>
    </footer>
</div>
</body>
</html>