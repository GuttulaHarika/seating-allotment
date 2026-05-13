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

    // Start transaction
    $conn->begin_transaction();

    try {
        // Get POST data
        $studentId = trim($_POST['studentId'] ?? '');
        $class = trim($_POST['class'] ?? '');
        $year = (int)($_POST['year'] ?? 0);
        $semester = (int)($_POST['semester'] ?? 0);
        $roomNumber = trim($_POST['roomNumber'] ?? '');

        // Validate input
        if (empty($studentId) || empty($class) || empty($year) || empty($semester) || empty($roomNumber)) {
            throw new Exception("All fields are required");
        }

        // Check if student already has a room
        $stmt = $conn->prepare("SELECT room_number FROM student_assignments WHERE student_id = ?");
        $stmt->bind_param("s", $studentId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            throw new Exception("Student already has a room assignment");
        }
        $stmt->close();

        // Check student capacity
        $stmt = $conn->prepare("SELECT student_capacity, current_students FROM rooms WHERE room_number = ? FOR UPDATE");
        $stmt->bind_param("s", $roomNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            if ($row['current_students'] >= $row['student_capacity']) {
                throw new Exception("Room has reached maximum student capacity");
            }
        } else {
            throw new Exception("Room not found");
        }
        $stmt->close();

        // Insert student assignment
        $stmt = $conn->prepare("INSERT INTO student_assignments (student_id, class, year_of_study, semester, room_number) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiss", $studentId, $class, $year, $semester, $roomNumber);
        
        if (!$stmt->execute()) {
            throw new Exception("Error assigning room to student");
        }
        $stmt->close();

        // Update student count
        $stmt = $conn->prepare("UPDATE rooms SET current_students = current_students + 1 WHERE room_number = ?");
        $stmt->bind_param("s", $roomNumber);
        
        if (!$stmt->execute()) {
            throw new Exception("Error updating student count");
        }
        $stmt->close();

        // Commit transaction
        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Room assigned successfully',
            'room_number' => $roomNumber
        ]);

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