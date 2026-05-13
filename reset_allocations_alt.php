<?php
// Enable error reporting for debugging but don't display to users
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Prevent PHP warnings/notices from disrupting the JSON output
ob_start();

try {
    // Set headers to prevent caching issues
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');

    // Database connection
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "admin_kmce";

    $response = ["success" => false, "message" => ""];

    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Get reset type from POST data
    $resetType = isset($_POST['reset_type']) ? $_POST['reset_type'] : '';
    $response["debug_info"] = "Received reset_type: " . $resetType;

    if (empty($resetType)) {
        throw new Exception("No reset type specified");
    }

    // First, check if we need to create a default empty room for resetting
    $defaultRoomId = "NONE";
    $checkDefaultRoom = $conn->query("SELECT room_number FROM rooms WHERE room_number = '$defaultRoomId'");
    
    if ($checkDefaultRoom->num_rows === 0) {
        // Create a default room for resetting purposes
        $createRoom = $conn->query("INSERT IGNORE INTO rooms (room_number, max_capacity) VALUES ('$defaultRoomId', 0)");
        if (!$createRoom) {
            throw new Exception("Failed to create default room: " . $conn->error);
        }
        $response["debug_info"] .= " | Created default room.";
    } else {
        $response["debug_info"] .= " | Default room exists.";
    }

    // Check what needs to be reset
    if ($resetType === 'students' || $resetType === 'all') {
        // Check if student_assignments table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'student_assignments'");
        if ($tableCheck->num_rows === 0) {
            throw new Exception("Table 'student_assignments' does not exist");
        }
        
        // Get column information to determine the table structure
        $columns = $conn->query("SHOW COLUMNS FROM student_assignments");
        $columnNames = [];
        while ($col = $columns->fetch_assoc()) {
            $columnNames[] = $col['Field'];
        }
        
        // Determine if we should delete records or just update room_number
        $hasAssignmentFields = in_array('assignment_id', $columnNames) || in_array('id', $columnNames);
        
        if ($hasAssignmentFields) {
            // This appears to be an assignments table with separate records for each assignment
            // So we'll delete the records completely
            $sql = "DELETE FROM student_assignments";
            if ($conn->query($sql) === TRUE) {
                $response["message"] .= "Student assignments completely removed. ";
                $response["success"] = true;
            } else {
                throw new Exception("Error removing student assignments: " . $conn->error);
            }
        } else {
            // This appears to be a student table with a room_number column
            // So we'll set room_number to the default room
            $columnCheck = $conn->query("SHOW COLUMNS FROM student_assignments LIKE 'room_number'");
            if ($columnCheck->num_rows === 0) {
                throw new Exception("Column 'room_number' does not exist in student_assignments table");
            }
            
            $sql = "UPDATE student_assignments SET room_number = '$defaultRoomId'";
            if ($conn->query($sql) === TRUE) {
                $response["message"] .= "Student room assignments reset to default room. ";
                $response["success"] = true;
            } else {
                throw new Exception("Error resetting student room assignments: " . $conn->error);
            }
        }
    }

    if ($resetType === 'teachers' || $resetType === 'all') {
        // Check if teacher_data table and column exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'teacher_data'");
        if ($tableCheck->num_rows === 0) {
            throw new Exception("Table 'teacher_data' does not exist");
        }
        
        $columnCheck = $conn->query("SHOW COLUMNS FROM teacher_data LIKE 'room_num'");
        if ($columnCheck->num_rows === 0) {
            throw new Exception("Column 'room_num' does not exist in teacher_data table");
        }
        
        // Check if room_num has a unique constraint
        $uniqueCheck = $conn->query("SHOW INDEX FROM teacher_data WHERE Column_name='room_num' AND Non_unique=0");
        $hasUniqueConstraint = $uniqueCheck->num_rows > 0;
        
        if ($hasUniqueConstraint) {
            // For tables with unique constraints, we need to reset one by one with different values
            $response["debug_info"] .= " | Unique constraint found on room_num, using individual updates.";
            
            // Get all teacher IDs
            $teachers = $conn->query("SELECT teacher_id FROM teacher_data");
            $updateCount = 0;
            
            if ($teachers) {
                while ($teacher = $teachers->fetch_assoc()) {
                    $teacherId = $conn->real_escape_string($teacher['teacher_id']);
                    // Set to a unique identifier (teacher ID prefixed with NONE-)
                    $resetValue = "NONE-" . $teacherId;
                    
                    // Make sure this room exists in the rooms table
                    $conn->query("INSERT IGNORE INTO rooms (room_number, max_capacity) VALUES ('$resetValue', 0)");
                    
                    // Update the teacher assignment
                    $updateSql = "UPDATE teacher_data SET room_num = '$resetValue' WHERE teacher_id = '$teacherId'";
                    
                    if ($conn->query($updateSql) === TRUE) {
                        $updateCount++;
                    }
                }
                $response["message"] .= "Teacher allocations reset successfully ($updateCount teachers). ";
                $response["success"] = true;
            } else {
                throw new Exception("Error fetching teachers: " . $conn->error);
            }
        } else {
            // Reset teacher allocations using the default room
            $sql = "UPDATE teacher_data SET room_num = '$defaultRoomId'";
            if ($conn->query($sql) === TRUE) {
                $response["message"] .= "Teacher allocations reset successfully. ";
                $response["success"] = true;
            } else {
                throw new Exception("Error resetting teacher allocations: " . $conn->error);
            }
        }
    }

    // Close the connection
    $conn->close();
    
} catch (Exception $e) {
    $response["success"] = false;
    $response["message"] = $e->getMessage();
    $response["error_details"] = $e->getTraceAsString();
} finally {
    // Discard any output buffered content
    ob_end_clean();
    
    // Return clean JSON response
    echo json_encode($response);
}
?> 