<?php
// student_allot.php

// DB connection settings
$host = "localhost";
$username = "root";
$password = "";
$database = "admin_kmce";

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session
session_start();

// Get student ID from session or POST
if (isset($_POST['roll'])) {
    $_SESSION['student_id'] = $_POST['roll'];
    $_SESSION['branch'] = $_POST['branch'];
    $_SESSION['year'] = $_POST['year'];
    $roll = $_POST['roll'];
} elseif (isset($_SESSION['student_id'])) {
    $roll = $_SESSION['student_id'];
} else {
    // Redirect to login if no student ID
    header("Location: student.html");
    exit;
}

// Start output buffer
ob_start();

// HTML header
echo "<!DOCTYPE html>";
echo "<html lang='en'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Student Room Details</title>";
echo "<link rel='stylesheet' type='text/css' href='css/bootstrap.css' />";
echo "<link href='https://fonts.googleapis.com/css?family=Poppins:400,700&display=swap' rel='stylesheet'>";
echo "<link href='css/style.css' rel='stylesheet' />";
echo "<link href='css/responsive.css' rel='stylesheet' />";
echo "<link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css' rel='stylesheet'>";
echo "<style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: #f8fafc; 
            padding-top: 80px; 
        }
        .container { 
            background: #fff; 
            padding: 2rem; 
            border-radius: 16px; 
            box-shadow: 0 4px 24px rgba(0,0,0,0.07); 
            max-width: 600px; 
            margin: 2rem auto; 
        }
        .header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .header h2 {
            color: #2563eb;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        .room-info {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .info-item {
            margin-bottom: 1rem;
        }
        .info-label {
            font-weight: 600;
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        .info-value {
            font-size: 1.2rem;
            color: #1e293b;
        }
        .navigation {
            margin-top: 2rem;
            text-align: center;
        }
        .navigation a {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .navigation a:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }
        .main-navbar {
            width: 100%;
            background: #1a2e35;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            padding: 0.5rem 0;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
        }
        .main-navbar .navbar-brand {
            color: #fff;
            font-weight: 700;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
        }
        .main-navbar .navbar-brand img {
            height: 40px;
            margin-right: 10px;
        }
        .main-navbar .nav-link {
            color: #fff !important;
            font-weight: 500;
            font-size: 1.1rem;
            margin-right: 1rem;
        }
        .main-navbar .nav-link.active, .main-navbar .nav-link:focus, .main-navbar .nav-link:hover {
            color: #ffe082 !important;
        }
        .main-navbar .user_option .btn {
            border-radius: 20px;
            font-weight: 500;
        }
      </style>";
echo "</head>";
echo "<body>";

// Navbar
echo "<nav class='navbar navbar-expand-lg main-navbar'>";
echo "<div class='container-fluid'>";
echo "<a class='navbar-brand' href='index3.html'><img src='images/logo.png' alt='KMCE Logo' />KMCE</a>";
echo "<button class='navbar-toggler' type='button' data-toggle='collapse' data-target='#navbarNav' aria-controls='navbarNav' aria-expanded='false' aria-label='Toggle navigation'><span class='navbar-toggler-icon'></span></button>";
echo "<div class='collapse navbar-collapse' id='navbarNav'>";
echo "<ul class='navbar-nav ml-auto'>";
echo "<li class='nav-item'><a class='nav-link active' href='student_allot.php'>Room Details</a></li>";
echo "<li class='nav-item'><a class='nav-link' href='student_timetable.php'>Exam Timetable</a></li>";
echo "</ul>";
echo "<div class='user_option ml-3'><a href='logout.php' class='btn btn-outline-light'><i class='fas fa-sign-out-alt'></i> Logout</a></div>";
echo "</div>";
echo "</div>";
echo "</nav>";

echo "<div class='container'>";
echo "<div class='header'><h2>Your Room Assignment</h2><p>View your assigned examination room details</p></div>";

if ($roll) {
    $stmt = $conn->prepare("SELECT room_number FROM student_assignments WHERE student_id = ?");
    $stmt->bind_param("s", $roll);
    $stmt->execute();
    $stmt->bind_result($room_number);

    if ($stmt->fetch()) {
        echo "<div class='room-info'>";
        echo "<div class='info-item'><div class='info-label'>Student ID</div><div class='info-value'>" . htmlspecialchars($roll) . "</div></div>";
        echo "<div class='info-item'><div class='info-label'>Room Number</div><div class='info-value'>" . htmlspecialchars($room_number) . "</div></div>";
        
        // Add hidden input field to store room number
        echo "<input type='hidden' name='roomNumber' value='" . htmlspecialchars($room_number) . "'>";
        
        // Add hidden element for room title
        echo "<div id='room-title' style='display:none;'>Room " . htmlspecialchars($room_number) . "</div>";

        // Extract first two characters of room number
        $prefix = strtoupper(substr($room_number, 0, 2));
        $floor = "Unknown";

        // Determine floor based on prefix
        switch ($prefix) {
            case "FF":
                $floor = "First Floor";
                break;
            case "SF":
                $floor = "Second Floor";
                break;
            case "FS":
                $floor = "Finishing School Ground Floor";
                break;
            case "SH":
                $floor = "Seminar Hall First Floor";
                break;
            default:
                $floor = "Unknown Floor";
        }

        echo "<div class='info-item'><div class='info-label'>Floor</div><div class='info-value'>" . htmlspecialchars($floor) . "</div></div>";
        
        echo "</div>";
    } else {
        echo "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle'></i> No room assignment found for your ID.</div>";
    }

    $stmt->close();
} else {
    echo "<div class='alert alert-danger'><i class='fas fa-exclamation-circle'></i> Invalid request. Please log in again.</div>";
    echo "<div class='navigation'><a href='student.html'>Return to Login</a></div>";
}

echo "</div>";

echo "<script src='js/jquery-3.4.1.min.js'></script>";
echo "<script src='js/bootstrap.js'></script>";

// Add PDF generation libraries
echo "<script src='https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'></script>";
echo "<script src='https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js'></script>";
echo "<script src='js/pdf-generator.js'></script>";

echo "</body>";
echo "</html>";

$conn->close();
ob_end_flush();
?>
