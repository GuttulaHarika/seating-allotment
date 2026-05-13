<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Database configuration
$host = "localhost";
$dbname = "admin_kmce";
$dbuser = "root";
$dbpass = "";

// Create connection
$conn = new mysqli($host, $dbuser, $dbpass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $userid = trim($_POST['userid'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($userid) || empty($password)) {
        echo "<script>alert('Please enter both User ID and Password'); window.location.href='admin_log.html';</script>";
        exit();
    }

    // Prepare query
    $stmt = $conn->prepare("SELECT pwd FROM admin_table WHERE userid = ?");
    $stmt->bind_param("s", $userid);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($db_password);
        $stmt->fetch();

        if ($password === $db_password) {
            // Login successful
            session_regenerate_id(true);
            $_SESSION['userid'] = $userid;
            header("Location: admin_main.html");
            exit();
        } else {
            echo "<script>alert('Invalid User ID or Password'); window.location.href='admin_log.html';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Invalid User ID or Password'); window.location.href='admin_log.html';</script>";
        exit();
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: admin_log.html");
    exit();
}
?>
