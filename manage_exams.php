<?php
// manage_exams.php - Script to handle exam CRUD operations

// Enable error reporting for debugging but don't display to users
error_reporting(E_ALL);
ini_set('display_errors', 0);

// First clean any previous output that might exist
if (ob_get_level()) {
    ob_end_clean();
}

// Start fresh output buffer
ob_start();

// Set proper headers for JSON response before any output
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: 0');

$response = ['success' => false, 'message' => ''];

try {
    // DB connection settings
    $host = "localhost";
    $username = "root";
    $password = "";
    $database = "admin_kmce";

    // Create connection
    $conn = new mysqli($host, $username, $password, $database);

    // Check connection
    if ($conn->connect_error) {
        throw new Exception('Connection failed: ' . $conn->connect_error);
    }

    // Function to sanitize input data
    function sanitizeInput($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    // Handle different operations based on request method
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    switch ($action) {
        case 'list':
            // Get all exams
            $sql = "SELECT * FROM exams ORDER BY exam_date ASC, exam_time ASC";
            $result = $conn->query($sql);
            
            $exams = [];
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $exams[] = $row;
                }
            }
            
            // Clear buffer before outputting JSON
            ob_end_clean();
            echo json_encode($exams);
            exit;
            
        case 'add':
            // Add new exam
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $title = sanitizeInput($_POST['title']);
                $exam_date = sanitizeInput($_POST['date']);
                $exam_time = sanitizeInput($_POST['time']);
                $duration = sanitizeInput($_POST['duration']);
                $type = sanitizeInput($_POST['type']);
                $exam_for = sanitizeInput($_POST['for']);
                $branch = sanitizeInput($_POST['branch']);
                $notes = isset($_POST['notes']) ? sanitizeInput($_POST['notes']) : '';
                
                $sql = "INSERT INTO exams (title, exam_date, exam_time, duration, type, exam_for, branch, notes) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssissss", $title, $exam_date, $exam_time, $duration, $type, $exam_for, $branch, $notes);
                
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Exam added successfully!'];
                } else {
                    throw new Exception('Error: ' . $stmt->error);
                }
                
                $stmt->close();
            }
            break;
            
        case 'update':
            // Update existing exam
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $exam_id = sanitizeInput($_POST['id']);
                $title = sanitizeInput($_POST['title']);
                $exam_date = sanitizeInput($_POST['date']);
                $exam_time = sanitizeInput($_POST['time']);
                $duration = sanitizeInput($_POST['duration']);
                $type = sanitizeInput($_POST['type']);
                $exam_for = sanitizeInput($_POST['for']);
                $branch = sanitizeInput($_POST['branch']);
                $notes = isset($_POST['notes']) ? sanitizeInput($_POST['notes']) : '';
                
                $sql = "UPDATE exams SET 
                        title = ?, 
                        exam_date = ?, 
                        exam_time = ?, 
                        duration = ?, 
                        type = ?, 
                        exam_for = ?, 
                        branch = ?, 
                        notes = ? 
                        WHERE exam_id = ?";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssississi", $title, $exam_date, $exam_time, $duration, $type, $exam_for, $branch, $notes, $exam_id);
                
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Exam updated successfully!'];
                } else {
                    throw new Exception('Error: ' . $stmt->error);
                }
                
                $stmt->close();
            }
            break;
            
        case 'delete':
            // Delete an exam
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $exam_id = sanitizeInput($_POST['id']);
                
                $sql = "DELETE FROM exams WHERE exam_id = ?";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $exam_id);
                
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Exam deleted successfully!'];
                } else {
                    throw new Exception('Error: ' . $stmt->error);
                }
                
                $stmt->close();
            }
            break;
            
        default:
            throw new Exception('Invalid action');
    }

    $conn->close();

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    // Optionally add debugging info
    // $response['trace'] = $e->getTraceAsString();
} finally {
    // Clean any output before sending JSON
    ob_end_clean();
    
    // Send the response
    echo json_encode($response);
    exit;
}
?> 