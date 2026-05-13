<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "admin_kmce";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

// Get teacher room allocation data
$query = "SELECT teacher_id, teacher_name, room_num FROM teacher_data ORDER BY room_num";

$result = $conn->query($query);

// Check if query was successful
if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . $conn->error]);
    exit;
}

// Collect all teacher allocations
$teachers = [];
while ($row = $result->fetch_assoc()) {
    $teachers[] = $row;
}

// Close connection
$conn->close();

// Return data as JSON
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'teachers' => $teachers
]);
?> 