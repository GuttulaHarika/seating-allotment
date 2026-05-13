<?php
header('Content-Type: application/json');

// Database configuration
$host = "localhost";
$dbname = "admin_kmce";
$username = "root";
$password = "";

try {
    // Create connection
    $conn = new mysqli($host, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Step 1: Update current_students in all rooms
    $updateQuery = "
        UPDATE rooms r
        LEFT JOIN (
            SELECT room_number, COUNT(*) AS student_count
            FROM student_assignments
            GROUP BY room_number
        ) sa ON LOWER(r.room_number) = LOWER(sa.room_number)
        SET r.current_students = IFNULL(sa.student_count, 0);
    ";

    if (!$conn->query($updateQuery)) {
        throw new Exception("Error updating current_students: " . $conn->error);
    }

    // Step 2: Get specific room info from request
    $room = strtolower($_GET['room'] ?? '');
    
    if (empty($room)) {
        throw new Exception("Room number is required");
    }

    $stmt = $conn->prepare("SELECT student_capacity, current_students FROM rooms WHERE LOWER(room_number) = ?");
    $stmt->bind_param("s", $room);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo json_encode([
            'success' => true,
            'student_capacity' => (int)$row['student_capacity'],
            'current_students' => (int)$row['current_students']
        ]);
    } else {
        throw new Exception("Room not found");
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
