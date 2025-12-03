<?php
session_start();
require_once 'config.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$student_query = "SELECT * FROM students WHERE user_id = '$user_id'";
$student_result = $conn->query($student_query);
$student_data = $student_result->fetch_assoc();
$student_id = $student_data['id'];

$page = isset($_GET['page']) ? $_GET['page'] : 'home';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> <!-- For Analysis Charts -->
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3>Student Portal</h3>
            <p style="text-align: center; font-size: 0.9em; margin-bottom: 20px;">Welcome, <?php echo $student_data['name']; ?></p>
            <a href="?page=home" class="<?php echo $page == 'home' ? 'active' : ''; ?>">Dashboard</a>
            <a href="?page=attendance" class="<?php echo $page == 'attendance' ? 'active' : ''; ?>">Attendance History</a>
            <a href="?page=marks" class="<?php echo $page == 'marks' ? 'active' : ''; ?>">Academic Progress</a>
            <a href="logout.php" style="margin-top: auto; background: var(--danger-color);">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h2><?php echo ucfirst($page); ?></h2>
                <span>Index No: <?php echo $student_data['index_no']; ?></span>
            </div>

            <?php if ($page == 'home'): ?>
                <div class="card-grid">
                    <div class="card">
                        <h3>My Profile</h3>
                        <p><strong>Name:</strong> <?php echo $student_data['name']; ?></p>
                        <p><strong>Grade:</strong> <?php echo $student_data['current_grade']; ?>-<?php echo $student_data['current_class']; ?></p>
                        <p><strong>Email:</strong> <?php echo $student_data['gmail']; ?></p>
                    </div>
                    <div class="card">
                        <h3>Current Status</h3>
                        <?php
                        // Quick Stats
                        $att_res = $conn->query("SELECT count(*) as total, sum(status) as present FROM attendance WHERE student_id='$student_id'");
                        $att_data = $att_res->fetch_assoc();
                        $total = $att_data['total'];
                        $present = $att_data['present'] ?? 0;
                        $percentage = $total > 0 ? round(($present / $total) * 100, 1) : 0;
                        ?>
                        <p><strong>Attendance:</strong> <?php echo $percentage; ?>%</p>
                        <div style="background: #e9ecef; border-radius: 5px; height: 10px; width: 100%; margin-top: 5px;">
                            <div style="background: var(--success-color); height: 100%; width: <?php echo $percentage; ?>%; border-radius: 5px;"></div>
                        </div>
                    </div>
                </div>

            <?php elseif ($page == 'attendance'): ?>
                <div class="card">
                    <h3>Attendance Progress</h3>
                    <p>Total Days: <?php echo $total; ?> | Present: <?php echo $present; ?> | Absent: <?php echo $total - $present; ?></p>
                    
                    <h4 style="margin-top: 20px;">Detailed Log</h4>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Grade</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $log_res = $conn->query("SELECT * FROM attendance WHERE student_id='$student_id' ORDER BY date DESC");
                            while ($row = $log_res->fetch_assoc()) {
                                $status = $row['status'] == 1 ? '<span style="color: green;">Present</span>' : '<span style="color: red;">Absent</span>';
                                echo "<tr>
                                        <td>{$row['date']}</td>
                                        <td>{$row['grade']}</td>
                                        <td>$status</td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'marks'): ?>
                <div class="card">
                    <h3>Academic Progress (All Years)</h3>
                    <?php
                    // Fetch all marks grouped by Year and Semester
                    $marks_query = "
                        SELECT m.*, s.subject_name, s.grade 
                        FROM marks m 
                        JOIN subjects s ON m.subject_id = s.id 
                        WHERE m.student_id = '$student_id' 
                        ORDER BY m.year DESC, m.semester DESC, s.grade DESC";
                    
                    $marks_res = $conn->query($marks_query);
                    
                    $history = [];
                    while ($row = $marks_res->fetch_assoc()) {
                        $key = "Year: " . $row['year'] . " | Grade: " . $row['grade'] . " | Semester: " . $row['semester'];
                        $history[$key][] = $row;
                    }

                    if (empty($history)) {
                        echo "<p>No marks recorded yet.</p>";
                    } else {
                        foreach ($history as $title => $subjects) {
                            $total_marks = 0;
                            $count = 0;
                            foreach ($subjects as $sub) {
                                $total_marks += $sub['marks'];
                                $count++;
                            }
                            $average = $count > 0 ? round($total_marks / $count, 2) : 0;

                            echo "<div style='margin-top: 20px; background: #fff; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;'>";
                            echo "<div style='background: var(--primary-color); color: white; padding: 10px 15px; display: flex; justify-content: space-between; align-items: center;'>
                                    <span>$title</span>
                                    <span style='background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 4px; font-size: 0.9em;'>Average: $average</span>
                                  </div>";
                            echo "<table>
                                    <thead><tr><th>Subject</th><th>Marks</th></tr></thead>
                                    <tbody>";
                            foreach ($subjects as $sub) {
                                echo "<tr>
                                        <td>{$sub['subject_name']}</td>
                                        <td>{$sub['marks']}</td>
                                      </tr>";
                            }
                            echo "</tbody></table>";
                            echo "</div>";
                        }
                    }
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>