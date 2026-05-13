<?php
// Database connection
$servername = "localhost";
$username = "root";  // Updated database username
$password = "";      // Updated database password
$dbname = "admin_kmce";  // Updated database name

// Get room number from request
$room = isset($_GET['room']) ? $_GET['room'] : '';

if (empty($room)) {
    echo json_encode(['success' => false, 'message' => 'Room number is required']);
    exit;
}

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Get student data for the room
$query = "SELECT student_id, class, year_of_study as year, semester 
          FROM student_assignments 
          WHERE room_number = ? 
          ORDER BY student_id";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $room);
$stmt->execute();
$result = $stmt->get_result();

// Collect all students
$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

// Close connection
$stmt->close();
$conn->close();

// Return data as JSON
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'room' => $room,
    'students' => $students
]);
?> 