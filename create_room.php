<?php
header('Content-Type: application/json');

// Database configuration
$host = "localhost";
$dbname = "admin_kmce";
$username = "root";
$password = "";

try {
    // Get POST data
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['room_number']) || !isset($data['floor']) || !isset($data['student_capacity'])) {
        throw new Exception("Room number, floor, and capacity are required");
    }

    $roomNumber = $data['room_number'];
    $floor = $data['floor'];
    $capacity = (int)$data['student_capacity'];

    // Validate inputs
    if ($capacity < 1) {
        throw new Exception("Capacity must be at least 1");
    }

    $validFloors = ['first', 'second', 'fs', 'sh'];
    if (!in_array($floor, $validFloors)) {
        throw new Exception("Invalid floor selection");
    }

    // Create connection
    $conn = new mysqli($host, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Check if room already exists
    $stmt = $conn->prepare("SELECT room_number FROM rooms WHERE room_number = ?");
    $stmt->bind_param("s", $roomNumber);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        throw new Exception("Room already exists");
    }

    // Create new room
    $stmt = $conn->prepare("INSERT INTO rooms (room_number, floor, student_capacity, current_students) VALUES (?, ?, ?, 0)");
    $stmt->bind_param("ssi", $roomNumber, $floor, $capacity);
    
    if (!$stmt->execute()) {
        throw new Exception("Error creating room");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Room created successfully'
    ]);

    $conn->close();

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 