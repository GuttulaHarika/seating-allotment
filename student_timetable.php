<?php
// student_timetable.php

// Enable error reporting for debugging but don't display to users
error_reporting(E_ALL);
ini_set('display_errors', 0);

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

// Get student details from session or POST
session_start();

// If not logged in and no POST data, redirect to login
if (!isset($_SESSION['student_id']) && !isset($_POST['roll'])) {
    header("Location: student.html");
    exit;
}

// If POST data is present, save to session
if (isset($_POST['roll'])) {
    $_SESSION['student_id'] = $_POST['roll'];
    $_SESSION['branch'] = $_POST['branch'];
    $_SESSION['year'] = $_POST['year'];
}

$studentId = $_SESSION['student_id'];
$branch = $_SESSION['branch'];
$year = $_SESSION['year'];

// Convert year format for querying
$yearForQuery = str_replace(array('1st', '2nd', '3rd', '4th'), array('1', '2', '3', '4'), $year);

// Start HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Timetable - KMCE</title>
    <!-- bootstrap core css -->
    <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,700&display=swap" rel="stylesheet">
    <!-- Custom styles for this template -->
    <link href="css/style.css" rel="stylesheet" />
    <!-- responsive style -->
    <link href="css/responsive.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8fafc;
            font-family: 'Poppins', sans-serif;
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
        .timetable-container {
            max-width: 1000px;
            margin: 100px auto 40px auto;
            padding: 2rem;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
        }
        .student-info {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e0e7ef;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
        }
        .student-info-item {
            flex: 1;
            min-width: 150px;
            margin-bottom: 0.5rem;
        }
        .student-info-label {
            font-weight: 600;
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        .student-info-value {
            font-size: 1.1rem;
            color: #1e293b;
        }
        .timetable-header {
            margin-bottom: 2rem;
        }
        .timetable-header h1 {
            font-size: 1.8rem;
            color: #1e293b;
            margin-bottom: 0.5rem;
            text-align: center;
        }
        .timetable-subheader {
            text-align: center;
            color: #64748b;
            font-size: 1rem;
            margin-bottom: 1.5rem;
        }
        .exam-card {
            background: #fff;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #e0e7ef;
            overflow: hidden;
        }
        .exam-card-header {
            background: #2563eb;
            color: white;
            padding: 1rem;
            font-weight: 600;
            font-size: 1.1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .exam-date-badge {
            background: rgba(255,255,255,0.2);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .exam-card-body {
            padding: 1.5rem;
        }
        .exam-details {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
        }
        .exam-detail-item {
            margin-bottom: 0.5rem;
        }
        .exam-detail-label {
            font-weight: 600;
            color: #64748b;
            font-size: 0.85rem;
            margin-bottom: 0.25rem;
        }
        .exam-detail-value {
            font-size: 1rem;
            color: #1e293b;
        }
        .exam-notes {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e0e7ef;
            font-style: italic;
            color: #64748b;
        }
        .no-exams {
            text-align: center;
            padding: 3rem 1rem;
            color: #64748b;
        }
        .no-exams i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
            display: block;
        }
        .badge {
            display: inline-block;
            padding: 0.25em 0.5em;
            font-size: 0.75em;
            font-weight: 500;
            border-radius: 20px;
            margin-left: 0.5rem;
            vertical-align: middle;
        }
        .badge-info {
            background-color: #3b82f6;
            color: white;
        }
        @media (max-width: 768px) {
            .timetable-container {
                padding: 1.5rem;
                margin-top: 80px;
            }
            .exam-details {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Main Navbar -->
    <nav class="navbar navbar-expand-lg main-navbar">
        <div class="container-fluid">
            <a class="navbar-brand" href="index3.html">
                <img src="images/logo.png" alt="KMCE Logo" />
                KMCE
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="student_allot.php">Room Details</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="student_timetable.php">Exam Timetable</a>
                    </li>
                </ul>
                <div class="user_option ml-3">
                    <a href="logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="timetable-container">
        <div class="timetable-header">
            <h1>Exam Timetable</h1>
            <p class="timetable-subheader">View your upcoming exams and details</p>
        </div>

        <div class="student-info">
            <div class="student-info-item">
                <div class="student-info-label">Student ID</div>
                <div class="student-info-value"><?php echo htmlspecialchars($studentId); ?></div>
            </div>
            <div class="student-info-item">
                <div class="student-info-label">Branch</div>
                <div class="student-info-value"><?php echo htmlspecialchars($branch); ?></div>
            </div>
            <div class="student-info-item">
                <div class="student-info-label">Year</div>
                <div class="student-info-value"><?php echo htmlspecialchars($year); ?></div>
            </div>
            <?php
            // Remove room allocation display
            $roomStmt = $conn->prepare("SELECT room_number FROM student_assignments WHERE student_id = ?");
            $roomStmt->bind_param("s", $studentId);
            $roomStmt->execute();
            $roomStmt->bind_result($roomNumber);
            $roomStmt->fetch();
            $roomStmt->close();
            ?>
        </div>

        <?php
        try {
            // Query for exams that apply to this student
            $sql = "SELECT * FROM exams WHERE 
                    (exam_for = ? OR exam_for = 'All Students') AND 
                    (branch = ? OR branch = 'All Branches')
                    ORDER BY exam_date ASC, exam_time ASC";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $yearForQuery, $branch);
            $stmt->execute();
            $result = $stmt->get_result();
            
            // Get today's date for comparison
            $today = new DateTime('today');
            $tomorrow = new DateTime('tomorrow');
            $todayFormatted = $today->format('Y-m-d');
            $tomorrowFormatted = $tomorrow->format('Y-m-d');
            
            if ($result->num_rows > 0) {
                $upcomingExams = false;
                
                while ($exam = $result->fetch_assoc()) {
                    // Get exam date as Y-m-d string for comparison
                    $examDateStr = $exam['exam_date'];
                    
                    // Check if the exam is in the future
                    $examDate = new DateTime($examDateStr);
                    $isPastExam = $examDate < $today;
                    
                    // Convert exam time to a readable format
                    $examTime = date("g:i A", strtotime($exam['exam_time']));
                    
                    // Format the date nicely
                    $formattedDate = date("l, F j, Y", strtotime($exam['exam_date']));
                    
                    if (!$isPastExam) {
                        $upcomingExams = true;
                    }
                    
                    // Determine if exam is today, tomorrow, or further in future
                    if ($examDateStr === $todayFormatted) {
                        $daysText = "Today";
                    } elseif ($examDateStr === $tomorrowFormatted) {
                        $daysText = "Tomorrow";
                    } else {
                        // Calculate days remaining for dates further in future
                        $interval = $today->diff($examDate);
                        $daysRemaining = $interval->days;
                        $daysText = "$daysRemaining days away";
                    }
                    
                    // Skip past exams
                    if ($isPastExam) {
                        continue;
                    }
            ?>
            <div class="exam-card">
                <div class="exam-card-header">
                    <?php echo htmlspecialchars($exam['title']); ?>
                    <span class="exam-date-badge"><?php echo $daysText; ?></span>
                </div>
                <div class="exam-card-body">
                    <div class="exam-details">
                        <div class="exam-detail-item">
                            <div class="exam-detail-label"><i class="fas fa-calendar"></i> Date</div>
                            <div class="exam-detail-value"><?php echo $formattedDate; ?></div>
                        </div>
                        <div class="exam-detail-item">
                            <div class="exam-detail-label"><i class="fas fa-clock"></i> Time</div>
                            <div class="exam-detail-value"><?php echo $examTime; ?></div>
                        </div>
                        <div class="exam-detail-item">
                            <div class="exam-detail-label"><i class="fas fa-tag"></i> Type</div>
                            <div class="exam-detail-value"><?php echo htmlspecialchars($exam['type']); ?></div>
                        </div>
                        <div class="exam-detail-item">
                            <div class="exam-detail-label"><i class="fas fa-hourglass-half"></i> Duration</div>
                            <div class="exam-detail-value"><?php echo htmlspecialchars($exam['duration']); ?> minutes</div>
                        </div>
                        <div class="exam-detail-item">
                            <div class="exam-detail-label"><i class="fas fa-code-branch"></i> Branch</div>
                            <div class="exam-detail-value">
                                <?php echo htmlspecialchars($exam['branch']); ?>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($exam['notes'])): ?>
                    <div class="exam-notes">
                        <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($exam['notes']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php
                }
                
                if (!$upcomingExams) {
                    echo '<div class="no-exams">';
                    echo '<i class="fas fa-calendar-check"></i>';
                    echo '<h3>No Upcoming Exams</h3>';
                    echo '<p>You don\'t have any scheduled exams at this time. Check back later for updates.</p>';
                    echo '</div>';
                }
            } else {
                echo '<div class="no-exams">';
                echo '<i class="fas fa-calendar-check"></i>';
                echo '<h3>No Exams Found</h3>';
                echo '<p>There are no exams scheduled for your branch and year at this time.</p>';
                echo '</div>';
            }
            
            $stmt->close();
        } catch (Exception $e) {
            echo '<div class="alert alert-danger">';
            echo '<i class="fas fa-exclamation-circle"></i> An error occurred: ' . htmlspecialchars($e->getMessage());
            echo '</div>';
        }
        
        $conn->close();
        ?>
    </div>

    <script src="js/jquery-3.4.1.min.js"></script>
    <script src="js/bootstrap.js"></script>
</body>
</html> 