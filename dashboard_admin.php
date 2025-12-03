<?php
session_start();
require_once 'config.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$message = '';

// Handle Leave Actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $leave_id = $_GET['id'];
    $status = $_GET['action'] == 'approve' ? 'Approved' : 'Rejected';
    $conn->query("UPDATE leaves SET status='$status' WHERE id='$leave_id'");
    $message = "Leave request $status.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3>Admin Panel</h3>
            <p style="text-align: center; font-size: 0.9em; margin-bottom: 20px;">Administrator</p>
            <a href="?page=home" class="<?php echo $page == 'home' ? 'active' : ''; ?>">Dashboard</a>
            <a href="?page=attendance" class="<?php echo $page == 'attendance' ? 'active' : ''; ?>">Attendance
                Monitor</a>
            <a href="?page=leaves" class="<?php echo $page == 'leaves' ? 'active' : ''; ?>">Teacher Leaves</a>
            <a href="logout.php" style="margin-top: auto; background: var(--danger-color);">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h2><?php echo ucfirst($page); ?></h2>
                <span><?php echo date('Y-m-d'); ?></span>
            </div>

            <?php if ($message): ?>
                <div style="background: #d4edda; color: #155724; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($page == 'home'): ?>
                <div class="card-grid">
                    <div class="card">
                        <h3>Total Students</h3>
                        <?php
                        $stu_count = $conn->query("SELECT count(*) as c FROM students")->fetch_assoc()['c'];
                        echo "<h1>$stu_count</h1>";
                        ?>
                    </div>
                    <div class="card">
                        <h3>Total Teachers</h3>
                        <?php
                        $tea_count = $conn->query("SELECT count(*) as c FROM teachers")->fetch_assoc()['c'];
                        echo "<h1>$tea_count</h1>";
                        ?>
                    </div>
                    <div class="card">
                        <h3>Pending Leaves</h3>
                        <?php
                        $leave_count = $conn->query("SELECT count(*) as c FROM leaves WHERE status='Pending'")->fetch_assoc()['c'];
                        echo "<h1>$leave_count</h1>";
                        ?>
                    </div>
                </div>

            <?php elseif ($page == 'attendance'): ?>
                <div class="card">
                    <h3>Attendance Analysis (Today)</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Grade</th>
                                <th>Class</th>
                                <th>Total Students</th>
                                <th>Present</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $today = date('Y-m-d');
                            // Get all classes (distinct grade/class from students)
                            $classes = $conn->query("SELECT DISTINCT current_grade, current_class FROM students ORDER BY current_grade, current_class");

                            while ($c = $classes->fetch_assoc()) {
                                $g = $c['current_grade'];
                                $cls = $c['current_class'];

                                // Count students
                                $total_stu = $conn->query("SELECT count(*) as c FROM students WHERE current_grade='$g' AND current_class='$cls'")->fetch_assoc()['c'];

                                // Count present
                                $present_stu = $conn->query("SELECT count(*) as c FROM attendance WHERE grade='$g' AND class_section='$cls' AND date='$today' AND status=1")->fetch_assoc()['c'];

                                $pct = $total_stu > 0 ? round(($present_stu / $total_stu) * 100, 1) : 0;

                                echo "<tr>
                                        <td>$g</td>
                                        <td>$cls</td>
                                        <td>$total_stu</td>
                                        <td>$present_stu</td>
                                        <td>$pct%</td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'leaves'): ?>
                <div class="card">
                    <h3>Teacher Leave Requests</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Date</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $leaves = $conn->query("SELECT l.*, t.name FROM leaves l JOIN teachers t ON l.teacher_id = t.id ORDER BY l.date DESC");
                            while ($l = $leaves->fetch_assoc()) {
                                $action = '';
                                if ($l['status'] == 'Pending') {
                                    $action = "<a href='?page=leaves&action=approve&id={$l['id']}' class='btn btn-primary' style='padding: 5px 10px; font-size: 12px;'>Approve</a> 
                                               <a href='?page=leaves&action=reject&id={$l['id']}' class='btn btn-danger' style='padding: 5px 10px; font-size: 12px; background: #dc3545; color: white;'>Reject</a>";
                                }
                                echo "<tr>
                                        <td>{$l['name']}</td>
                                        <td>{$l['date']}</td>
                                        <td>{$l['reason']}</td>
                                        <td>{$l['status']}</td>
                                        <td>$action</td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>