<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.form.html");
    exit;
}

include "db_connection.php"; // Assumes $conn is your mysqli connection

$current_user_id = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname    = $_POST['fullname'] ?? '';
    $specialties = $_POST['specialties'] ?? '';
    $description = $_POST['description'] ?? '';
    
    // Initialize profile_image variable
    $profile_image = '';

    // Check if a new file was uploaded
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
        // Allowed file types
        $allowed = array(
            'jpg'  => 'image/jpeg', 
            'jpeg' => 'image/jpeg', 
            'png'  => 'image/png', 
            'gif'  => 'image/gif'
        );
        $filename  = $_FILES['profile_image']['name'];
        $filetype  = $_FILES['profile_image']['type'];
        $filesize  = $_FILES['profile_image']['size'];

        // Verify file extension
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!array_key_exists($ext, $allowed)) {
            die("Error: Please select a valid file format (jpg, jpeg, png, gif).");
        }

        // Verify file size (max 5MB)
        $maxsize = 5 * 1024 * 1024;
        if ($filesize > $maxsize) {
            die("Error: File size is larger than the allowed limit of 5MB.");
        }

        // Verify MIME type
        if (!in_array($filetype, $allowed)) {
            die("Error: There was a problem with your file upload. Please try again.");
        }

        // Create upload directory if it doesn't exist
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Generate a unique file name to avoid overwriting
        $new_filename = uniqid() . "." . $ext;
        $destination  = $upload_dir . $new_filename;

        // Move the file
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $destination)) {
            $profile_image = $destination;
        } else {
            die("Error: There was a problem uploading your file.");
        }
    } else {
        // No new file uploaded; fetch the existing profile_image value from database
        $sql = "SELECT profile_image FROM users WHERE id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $current_user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $profile_image = $row['profile_image'] ?? 'default.jpg';
            $stmt->close();
        }
    }

    // Prepare and execute the update query
    $sql = "UPDATE users SET fullname = ?, specialties = ?, description = ?, profile_image = ? WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssssi", $fullname, $specialties, $description, $profile_image, $current_user_id);
        $stmt->execute();
        $stmt->close();

        // Update session info if needed
        $_SESSION['user']['fullname'] = $fullname;
        header("Location: profile_self.php");
        exit;
    } else {
        echo "Error updating profile: " . $conn->error;
    }
} else {
    // For GET requests, fetch the current user's data to pre-fill the form
    $sql = "SELECT fullname, specialties, description, profile_image FROM users WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();
    } else {
        echo "Error fetching profile data.";
        exit;
    }
}

$query = "SELECT profile_image FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $current_user_id);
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
  <title>Edit Profile - <?php echo htmlspecialchars($user_data['fullname']); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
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

    /* Search Bar Styles */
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

    /* Profile Image */
    .profile-img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: block;
        object-fit: cover;
    }

    /* Sidebar Mobile Styles */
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

    /* Edit Profile Styles */
    .edit-profile-container {
        max-width: 1000px;
        margin: 2rem auto;
        padding: 2rem;
        background: white;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }

    .profile-preview {
        text-align: center;
        padding: 1.5rem;
        border: 2px dashed #e0e0e0;
        border-radius: 12px;
        margin-bottom: 2rem;
        transition: border-color 0.3s ease;
    }

    .profile-preview:hover {
        border-color: #007bff;
    }

    .preview-image {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        margin-bottom: 1rem;
        border: 3px solid #f0f0f0;
        cursor: pointer;
    }

    .upload-label {
        cursor: pointer;
        color: #007bff;
        font-weight: 500;
        transition: color 0.3s ease;
    }

    .upload-label:hover {
        color: #0056b3;
    }

    .form-section {
        padding: 1.5rem;
        background: #f8f9fa;
        border-radius: 12px;
    }

    .form-control:focus {
        box-shadow: 0 0 0 0.25rem rgba(0,123,255,0.15);
    }

    .save-btn {
        width: 100%;
        padding: 12px;
        font-size: 1.1rem;
        border-radius: 8px;
        transition: transform 0.2s ease;
    }

    .save-btn:hover {
        transform: translateY(-2px);
    }

    /* Footer Styles */
    .footer {
        background-color: #c8d5e0;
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

    /* Responsive Styles */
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
    }

    @media (max-width: 768px) {
        .edit-profile-container {
            margin: 1rem;
            padding: 1.5rem;
        }
        .preview-image {
            width: 120px;
            height: 120px;
        }
        .navvy {
            display: none !important;
        }
        .search-container {
            width: 100%;
            max-width: 90%;
            margin-top: 45px !important;
            margin-bottom: 10px;
        }
    }

    @media (min-width: 521px) {
        .sidebar, .hamburger {
            display: none;
        }
    }

    /* Blur effect when sidebar is open */
    .main-content.blur {
        filter: blur(5px);
        transition: filter 0.5s ease-in-out;
    }

    .form-label {
    font-weight: bold !important;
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
                    <li class="nav-item"><a class="nav-link" href="termspolicies.php">Terms & Policies</a></li>
                    <li class="nav-item"><a class="nav-link logout-btn" href="logout.php">Log-out</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>


<div class="main-content">
  <div class="edit-profile-container">
    <h2 class="text-center mb-4">Edit Your Profile</h2>
    
    <form action="profile_edit.php" method="POST" enctype="multipart/form-data">
      <div class="row g-4">
        <!-- Left Column - Image Upload -->
        <div class="col-md-4">
          <div class="profile-preview">
            <img src="<?php echo htmlspecialchars($user_profile_image); ?>" 
                 class="preview-image" 
                 id="imagePreview"
                 alt="Current profile image">
            <label for="profile_image" class="upload-label">
              <i class="bi bi-camera-fill"></i> Change Photo
            </label>
            <input type="file" 
                   id="profile_image" 
                   name="profile_image" 
                   class="d-none"
                   accept="image/*">
          </div>
        </div>

        <!-- Right Column - Form Fields -->
        <div class="col-md-8">
          <div class="form-section">
            <div class="mb-3">
              <label for="fullname" class="form-label">Full Name</label>
              <input type="text" 
                     id="fullname" 
                     name="fullname" 
                     class="form-control"
                     value="<?php echo htmlspecialchars($user_data['fullname']); ?>"
                     required>
            </div>

            <div class="mb-3">
              <label for="description" class="form-label">Description</label>
              <textarea id="description" 
                        name="description" 
                        class="form-control" 
                        rows="3"
                        placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user_data['description'] ?? ''); ?></textarea>
            </div>

            <div class="mb-4">
              <label for="specialties" class="form-label">Specialties</label>
              <input type="text" 
                     id="specialties" 
                     name="specialties" 
                     class="form-control"
                     placeholder="Enter comma-separated skills"
                     value="<?php echo htmlspecialchars($user_data['specialties'] ?? ''); ?>">
              <small class="text-muted">Example: Indonesian Food, Coffee and Tea, Baking</small>
            </div>

            <button type="submit" class="btn btn-primary save-btn">
              Save Changes
            </button>
          </div>
        </div>
      </div>
    </form>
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
      <p>&copy;2024-2025 Group 1 Economics Survival CIT5</p>
    </div>
  </footer>
  </div>

  <script>    document.addEventListener("DOMContentLoaded", function () {
    const hamburger = document.getElementById("hamburger");
    const sidebar = document.querySelector(".sidebar");
    const mainContent = document.querySelector(".main-content");

    hamburger.addEventListener("click", function () {
        sidebar.classList.toggle("active");
        mainContent.classList.toggle("blur");
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const imageInput = document.getElementById('profile_image');
    const imagePreview = document.getElementById('imagePreview');

    imageInput.addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
          imagePreview.src = e.target.result;
        }
        reader.readAsDataURL(file);
      }
    });
    
    // Click image to trigger file input
    imagePreview.addEventListener('click', () => {
      imageInput.click();
    });
  });
</script>
</body>
</html>
