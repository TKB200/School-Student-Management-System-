<?php
session_start();
require_once 'config.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$teacher_query = "SELECT * FROM teachers WHERE user_id = '$user_id'";
$teacher_result = $conn->query($teacher_query);
$teacher_data = $teacher_result->fetch_assoc();
$teacher_id = $teacher_data['id'];

$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$message = '';

// --- Handle Form Submissions ---

// 1. Submit Attendance
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_attendance'])) {
    $grade = $_POST['grade'];
    $class = $_POST['class'];
    $date = $_POST['date'];
    $attendances = $_POST['attendance']; // Array of student_id => status

    foreach ($attendances as $student_id => $status) {
        // Check if exists
        $check = $conn->query("SELECT id FROM attendance WHERE student_id='$student_id' AND date='$date'");
        if ($check->num_rows > 0) {
            $conn->query("UPDATE attendance SET status='$status' WHERE student_id='$student_id' AND date='$date'");
        } else {
            $conn->query("INSERT INTO attendance (student_id, date, status, grade, class_section) VALUES ('$student_id', '$date', '$status', '$grade', '$class')");
        }
    }
    $message = "Attendance updated successfully!";
}

// 2. Add Subjects
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_subjects'])) {
    $grade = $_POST['subject_grade'];
    $new_subjects = explode(',', $_POST['new_subjects']);
    foreach ($new_subjects as $sub) {
        $sub = trim($sub);
        if (!empty($sub)) {
            $conn->query("INSERT INTO subjects (grade, subject_name) VALUES ('$grade', '$sub')");
        }
    }
    $message = "Subjects added for Grade $grade.";
}

// 3. Submit Marks
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_marks'])) {
    $student_id = $_POST['student_id'];
    $year = $_POST['year'];
    $semester = $_POST['semester'];
    $marks_data = $_POST['marks']; // Array of subject_id => mark

    foreach ($marks_data as $subject_id => $mark) {
        $check = $conn->query("SELECT id FROM marks WHERE student_id='$student_id' AND subject_id='$subject_id' AND year='$year' AND semester='$semester'");
        if ($check->num_rows > 0) {
            $conn->query("UPDATE marks SET marks='$mark' WHERE student_id='$student_id' AND subject_id='$subject_id' AND year='$year' AND semester='$semester'");
        } else {
            $conn->query("INSERT INTO marks (student_id, subject_id, year, semester, marks) VALUES ('$student_id', '$subject_id', '$year', '$semester', '$mark')");
        }
    }
    $message = "Marks updated successfully!";
}

// 4. Submit Leave & Assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_leave'])) {
    $leave_date = $_POST['leave_date'];
    $reason = $_POST['reason'];
    
    // Insert Leave
    $conn->query("INSERT INTO leaves (teacher_id, date, reason) VALUES ('$teacher_id', '$leave_date', '$reason')");
    
    // Insert Assignment if provided
    if (!empty($_POST['assign_desc'])) {
        $assign_grade = $_POST['assign_grade'];
        $assign_class = $_POST['assign_class'];
        $assign_desc = $_POST['assign_desc'];
        $conn->query("INSERT INTO assignments (teacher_id, grade, class_section, description, due_date) VALUES ('$teacher_id', '$assign_grade', '$assign_class', '$assign_desc', '$leave_date')");
    }
    $message = "Leave request submitted.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3>Teacher Panel</h3>
            <p style="text-align: center; font-size: 0.9em; margin-bottom: 20px;">Welcome, <?php echo $teacher_data['name']; ?></p>
            <a href="?page=home" class="<?php echo $page == 'home' ? 'active' : ''; ?>">Dashboard</a>
            <a href="?page=attendance" class="<?php echo $page == 'attendance' ? 'active' : ''; ?>">Attendance</a>
            <a href="?page=marks" class="<?php echo $page == 'marks' ? 'active' : ''; ?>">Marks</a>
            <a href="?page=leave" class="<?php echo $page == 'leave' ? 'active' : ''; ?>">Leave & Assignments</a>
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
                        <h3>My Profile</h3>
                        <p><strong>Name:</strong> <?php echo $teacher_data['name']; ?></p>
                        <p><strong>Index No:</strong> <?php echo $teacher_data['index_no']; ?></p>
                        <p><strong>Email:</strong> <?php echo $teacher_data['gmail']; ?></p>
                    </div>
                    <div class="card">
                        <h3>Quick Actions</h3>
                        <a href="?page=attendance" class="btn btn-primary">Mark Attendance</a>
                        <a href="?page=leave" class="btn btn-secondary">Request Leave</a>
                    </div>
                </div>

            <?php elseif ($page == 'attendance'): ?>
                <div class="card">
                    <h3>Update Attendance</h3>
                    <form method="GET" action="">
                        <input type="hidden" name="page" value="attendance">
                        <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                            <select name="grade" class="form-control" required>
                                <option value="">Select Grade</option>
                                <?php for($i=1; $i<=10; $i++) echo "<option value='$i' ".($_GET['grade']==$i?'selected':'').">$i</option>"; ?>
                            </select>
                            <select name="class" class="form-control" required>
                                <option value="">Select Class</option>
                                <?php foreach(['A','B','C','D'] as $c) echo "<option value='$c' ".($_GET['class']==$c?'selected':'').">$c</option>"; ?>
                            </select>
                            <input type="date" name="date" class="form-control" value="<?php echo $_GET['date'] ?? date('Y-m-d'); ?>" required>
                            <button type="submit" class="btn btn-primary">Search</button>
                        </div>
                    </form>

                    <?php
                    if (isset($_GET['grade']) && isset($_GET['class'])) {
                        $g = $_GET['grade'];
                        $c = $_GET['class'];
                        $d = $_GET['date'];
                        
                        $students = $conn->query("SELECT * FROM students WHERE current_grade='$g' AND current_class='$c'");
                        
                        if ($students->num_rows > 0) {
                            echo "<form method='POST'>";
                            echo "<input type='hidden' name='grade' value='$g'>";
                            echo "<input type='hidden' name='class' value='$c'>";
                            echo "<input type='hidden' name='date' value='$d'>";
                            echo "<table><thead><tr><th>Index No</th><th>Name</th><th>Attendance (Present?)</th></tr></thead><tbody>";
                            while ($s = $students->fetch_assoc()) {
                                // Check existing attendance
                                $att_check = $conn->query("SELECT status FROM attendance WHERE student_id='{$s['id']}' AND date='$d'");
                                $is_present = ($att_check->num_rows > 0 && $att_check->fetch_assoc()['status'] == 1) ? 'checked' : '';
                                
                                echo "<tr>
                                        <td>{$s['index_no']}</td>
                                        <td>{$s['name']}</td>
                                        <td>
                                            <label><input type='radio' name='attendance[{$s['id']}]' value='1' $is_present required> Present</label>
                                            <label><input type='radio' name='attendance[{$s['id']}]' value='0' ".($is_present==''?'checked':'')."> Absent</label>
                                        </td>
                                      </tr>";
                            }
                            echo "</tbody></table>";
                            echo "<button type='submit' name='submit_attendance' class='btn btn-primary' style='margin-top: 20px;'>Submit Attendance</button>";
                            echo "</form>";
                        } else {
                            echo "<p>No students found in Grade $g-$c.</p>";
                        }
                    }
                    ?>
                </div>

            <?php elseif ($page == 'marks'): ?>
                <div class="card">
                    <h3>Update Marks</h3>
                    <form method="GET" action="">
                        <input type="hidden" name="page" value="marks">
                        <div style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap;">
                            <select name="grade" class="form-control" style="width: 150px;" required>
                                <option value="">Select Grade</option>
                                <?php for($i=1; $i<=10; $i++) echo "<option value='$i' ".($_GET['grade']==$i?'selected':'').">$i</option>"; ?>
                            </select>
                            <input type="text" name="index_no" class="form-control" placeholder="Student Index No" value="<?php echo $_GET['index_no'] ?? ''; ?>" required style="width: 200px;">
                            <input type="number" name="year" class="form-control" placeholder="Year" value="<?php echo $_GET['year'] ?? date('Y'); ?>" required style="width: 100px;">
                            <select name="semester" class="form-control" style="width: 150px;" required>
                                <option value="1" <?php echo ($_GET['semester']??'')=='1'?'selected':''; ?>>Semester 1</option>
                                <option value="2" <?php echo ($_GET['semester']??'')=='2'?'selected':''; ?>>Semester 2</option>
                                <option value="3" <?php echo ($_GET['semester']??'')=='3'?'selected':''; ?>>Semester 3</option>
                            </select>
                            <button type="submit" class="btn btn-primary">Search</button>
                        </div>
                    </form>

                    <?php
                    if (isset($_GET['grade']) && isset($_GET['index_no'])) {
                        $g = $_GET['grade'];
                        $idx = $_GET['index_no'];
                        $y = $_GET['year'];
                        $sem = $_GET['semester'];

                        // 1. Check if student exists
                        $stu_res = $conn->query("SELECT * FROM students WHERE index_no='$idx'");
                        if ($stu_res->num_rows == 0) {
                            echo "<p style='color: red;'>Student with Index No $idx not found.</p>";
                        } else {
                            $student = $stu_res->fetch_assoc();
                            echo "<h4>Entering Marks for: {$student['name']} (Grade $g)</h4>";

                            // 2. Check subjects
                            $sub_res = $conn->query("SELECT * FROM subjects WHERE grade='$g'");
                            if ($sub_res->num_rows == 0) {
                                echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px;'>
                                        <p>No subjects found for Grade $g. Please add them first.</p>
                                        <form method='POST'>
                                            <input type='hidden' name='subject_grade' value='$g'>
                                            <label>Subjects (comma separated, e.g., Maths, Science, History):</label>
                                            <input type='text' name='new_subjects' class='form-control' required>
                                            <button type='submit' name='add_subjects' class='btn btn-primary' style='margin-top: 10px;'>Add Subjects</button>
                                        </form>
                                      </div>";
                            } else {
                                echo "<form method='POST'>";
                                echo "<input type='hidden' name='student_id' value='{$student['id']}'>";
                                echo "<input type='hidden' name='year' value='$y'>";
                                echo "<input type='hidden' name='semester' value='$sem'>";
                                echo "<table><thead><tr><th>Subject</th><th>Marks</th></tr></thead><tbody>";
                                while ($sub = $sub_res->fetch_assoc()) {
                                    // Get existing mark
                                    $m_check = $conn->query("SELECT marks FROM marks WHERE student_id='{$student['id']}' AND subject_id='{$sub['id']}' AND year='$y' AND semester='$sem'");
                                    $val = ($m_check->num_rows > 0) ? $m_check->fetch_assoc()['marks'] : '';
                                    
                                    echo "<tr>
                                            <td>{$sub['subject_name']}</td>
                                            <td><input type='number' name='marks[{$sub['id']}]' value='$val' class='form-control' style='width: 100px;' required></td>
                                          </tr>";
                                }
                                echo "</tbody></table>";
                                echo "<button type='submit' name='submit_marks' class='btn btn-primary' style='margin-top: 20px;'>Save Marks</button>";
                                echo "</form>";
                            }
                        }
                    }
                    ?>
                </div>

            <?php elseif ($page == 'leave'): ?>
                <div class="card">
                    <h3>Request Leave & Assign Work</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Date of Leave</label>
                            <input type="date" name="leave_date" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Reason</label>
                            <textarea name="reason" class="form-control" required></textarea>
                        </div>
                        
                        <hr style="margin: 20px 0;">
                        <h4>Assign Class Work (Optional)</h4>
                        <div style="display: flex; gap: 10px;">
                            <select name="assign_grade" class="form-control">
                                <option value="">Select Grade</option>
                                <?php for($i=1; $i<=10; $i++) echo "<option value='$i'>$i</option>"; ?>
                            </select>
                            <select name="assign_class" class="form-control">
                                <option value="">Select Class</option>
                                <?php foreach(['A','B','C','D'] as $c) echo "<option value='$c'>$c</option>"; ?>
                            </select>
                        </div>
                        <div class="form-group" style="margin-top: 10px;">
                            <label>Assignment Description</label>
                            <textarea name="assign_desc" class="form-control" placeholder="e.g. Read Chapter 4 and answer questions"></textarea>
                        </div>

                        <button type="submit" name="submit_leave" class="btn btn-primary">Submit Request</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
