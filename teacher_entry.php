<?php
// Database config
$host = "localhost";
$dbname = "admin_kmce";
$username = "root";
$password = "";

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get POST data and sanitize
$teacherName = trim($_POST['teacherName']);
$teacherId = trim($_POST['teacherId']);
$floor = trim($_POST['floor']);
$roomNumber = trim($_POST['roomNumber']);

if ($teacherName && $teacherId && $floor && $roomNumber) {
    // Prepare insert statement
    $stmt = $conn->prepare("INSERT INTO teacher_data (teacher_name, teacher_id, floor, room_num) VALUES (?, ?, ?, ?)");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("ssss", $teacherName, $teacherId, $floor, $roomNumber);

    try {
        if ($stmt->execute()) {
            echo "<script>alert('Room successfully assigned.'); window.location.href = 'teacher-form.html';</script>";
        } else {
            // Check for duplicate entries
            if ($conn->errno === 1062) {
                echo "<script>alert('Duplicate entry: Teacher ID or Room is already assigned.'); window.history.back();</script>";
            } else {
                echo "<script>alert('Error: " . $conn->error . "'); window.history.back();</script>";
            }
        }
    } catch (Exception $e) {
        echo "<script>alert('Exception occurred.'); window.history.back();</script>";
    }

    $stmt->close();
} else {
    echo "<script>alert('All fields are required.'); window.history.back();</script>";
}

$conn->close();
?>
