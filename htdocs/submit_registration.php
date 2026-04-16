<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database credentials
$host = 'sql204.iceiy.com';  
$dbname = 'icei_38440980_user_management';  
$username = 'icei_38440980';  
$password = 'VwdRGXO64ubW';

// Create a MySQLi connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm-password'];

    if (empty($fullname) || empty($email) || empty($password) || empty($confirm_password)) {
        echo "<script>alert('All fields are required.'); window.history.back();</script>";
        exit();
    }

    // Check if fullname is at least 4 characters long
    if (strlen($fullname) < 4) {
        echo "<script>alert('Full name must be at least 4 characters long.'); window.history.back();</script>";
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Invalid email format.'); window.history.back();</script>";
        exit();
    }

    if ($password !== $confirm_password) {
        echo "<script>alert('Password and Confirm Password do not match.'); window.history.back();</script>";
        exit();
    }

    try {
        // Check if username already exists (case-insensitive)
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE LOWER(fullname) = LOWER(?)");
        $stmt->bind_param("s", $fullname);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $userExists = $row['count'];

        if ($userExists > 0) {
            echo "<script>alert('Username already taken. Please choose another one.'); window.history.back();</script>";
            exit();
        }

        // Validate password strength
        if (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@#$%^&*!{}\-_\.]).{8,}$/', $password)) {
    echo "<script>alert('Password must be at least 8 characters long, include 1 uppercase letter, 1 lowercase letter, 1 number, and 1 special character.'); window.history.back();</script>";
    exit();
}

        // Hash password and insert user into database
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $fullname, $email, $hashed_password);
        $stmt->execute();

        echo "<script>alert('Registration successful! Redirecting to login...'); window.location.href = 'login.form.html';</script>";
        exit();
    } catch (Exception $e) {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
        exit();
    }
} else {
    echo "<script>alert('Invalid request.'); window.history.back();</script>";
    exit();
}

// Close the database connection
$conn->close();
?>