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

    // Get all rooms with their capacities
    $query = "SELECT room_number, floor, student_capacity, current_students FROM rooms ORDER BY floor, room_number";
    $result = $conn->query($query);

    if ($result) {
        $rooms = array();
        while ($row = $result->fetch_assoc()) {
            $rooms[] = array(
                'room_number' => $row['room_number'],
                'floor' => $row['floor'],
                'student_capacity' => (int)$row['student_capacity'],
                'current_students' => (int)$row['current_students']
            );
        }

        echo json_encode([
            'success' => true,
            'rooms' => $rooms
        ]);
    } else {
        throw new Exception("Error fetching rooms");
    }

    $conn->close();

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 