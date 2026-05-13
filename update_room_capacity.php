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
    
    if (!isset($data['room_number']) || !isset($data['student_capacity'])) {
        throw new Exception("Room number and capacity are required");
    }

    $roomNumber = $data['room_number'];
    $newCapacity = (int)$data['student_capacity'];

    // Validate capacity
    if ($newCapacity < 1) {
        throw new Exception("Capacity must be at least 1");
    }

    // Create connection
    $conn = new mysqli($host, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Check if room exists and get current students
        $stmt = $conn->prepare("SELECT current_students FROM rooms WHERE room_number = ? FOR UPDATE");
        $stmt->bind_param("s", $roomNumber);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $currentStudents = (int)$row['current_students'];
            
            // Ensure new capacity is not less than current students
            if ($newCapacity < $currentStudents) {
                throw new Exception("New capacity cannot be less than current number of students ($currentStudents)");
            }

            // Update room capacity
            $stmt = $conn->prepare("UPDATE rooms SET student_capacity = ? WHERE room_number = ?");
            $stmt->bind_param("is", $newCapacity, $roomNumber);
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating room capacity");
            }

            // Commit transaction
            $conn->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Room capacity updated successfully'
            ]);
        } else {
            throw new Exception("Room not found");
        }

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        throw $e;
    }

    $conn->close();

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 