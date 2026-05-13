<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "admin_kmce";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h1>Database Structure Check</h1>";

// Check if student_assignments table exists and has room_number column
$result = $conn->query("SHOW TABLES LIKE 'student_assignments'");
if ($result->num_rows > 0) {
    echo "<p style='color:green'>✓ Table 'student_assignments' exists.</p>";
    
    // Check for room_number column
    $columns = $conn->query("SHOW COLUMNS FROM student_assignments LIKE 'room_number'");
    if ($columns->num_rows > 0) {
        echo "<p style='color:green'>✓ Column 'room_number' exists in student_assignments table.</p>";
        
        // Check sample data
        $sample = $conn->query("SELECT COUNT(*) as count, COUNT(room_number) as assigned FROM student_assignments");
        if ($row = $sample->fetch_assoc()) {
            echo "<p>Total students: {$row['count']}, Students with room assignments: {$row['assigned']}</p>";
        }
    } else {
        echo "<p style='color:red'>✗ Column 'room_number' DOES NOT exist in student_assignments table!</p>";
    }
} else {
    echo "<p style='color:red'>✗ Table 'student_assignments' DOES NOT exist!</p>";
}

// Check if teacher_data table exists and has room_num column
$result = $conn->query("SHOW TABLES LIKE 'teacher_data'");
if ($result->num_rows > 0) {
    echo "<p style='color:green'>✓ Table 'teacher_data' exists.</p>";
    
    // Check for room_num column
    $columns = $conn->query("SHOW COLUMNS FROM teacher_data LIKE 'room_num'");
    if ($columns->num_rows > 0) {
        echo "<p style='color:green'>✓ Column 'room_num' exists in teacher_data table.</p>";
        
        // Check sample data
        $sample = $conn->query("SELECT COUNT(*) as count, COUNT(room_num) as assigned FROM teacher_data");
        if ($row = $sample->fetch_assoc()) {
            echo "<p>Total teachers: {$row['count']}, Teachers with room assignments: {$row['assigned']}</p>";
        }
    } else {
        echo "<p style='color:red'>✗ Column 'room_num' DOES NOT exist in teacher_data table!</p>";
    }
} else {
    echo "<p style='color:red'>✗ Table 'teacher_data' DOES NOT exist!</p>";
}

// Show table structures
echo "<h2>Table Structures</h2>";

// Student assignments table
$result = $conn->query("DESCRIBE student_assignments");
if ($result->num_rows > 0) {
    echo "<h3>student_assignments structure:</h3>";
    echo "<table border='1' cellpadding='5'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Teacher data table
$result = $conn->query("DESCRIBE teacher_data");
if ($result->num_rows > 0) {
    echo "<h3>teacher_data structure:</h3>";
    echo "<table border='1' cellpadding='5'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$conn->close();
echo "<p><a href='reset-allocations.html'>← Back to Reset Page</a></p>";
?> 