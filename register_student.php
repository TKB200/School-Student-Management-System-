<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect data
    $name = $_POST['name'];
    $index_no = $_POST['index_no'];
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $address = $_POST['address'];
    $parent_tp = $_POST['parent_tp'];
    $gmail = $_POST['gmail'];
    $password = $_POST['password'];

    // Basic Validation
    if (empty($name) || empty($index_no) || empty($password)) {
        $error = "Please fill all required fields.";
    } else {
        $conn->begin_transaction();
        try {
            // 1. Create User Account
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'student')");
            $stmt->bind_param("ss", $index_no, $hashed_password);
            $stmt->execute();
            $user_id = $conn->insert_id;

            // 2. Create Student Profile
            // Defaulting grade/class to 1-A for new registrations, can be updated by admin/teacher later
            $default_grade = 1;
            $default_class = 'A';

            $stmt = $conn->prepare("INSERT INTO students (user_id, index_no, name, gender, dob, address, parent_tp, gmail, current_grade, current_class) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssssis", $user_id, $index_no, $name, $gender, $dob, $address, $parent_tp, $gmail, $default_grade, $default_class);
            $stmt->execute();

            $conn->commit();
            $success = "Registration successful! You can now login.";
        } catch (Exception $e) {
            $conn->rollback();
            if ($conn->errno == 1062) { // Duplicate entry
                $error = "Index Number already registered.";
            } else {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="container" style="max-width: 600px; margin-top: 50px;">
        <div class="card">
            <h2 style="text-align: center; color: var(--primary-color);">Student Registration</h2>
            <?php if ($error): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                    <?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                    <?php echo $success; ?> <a href="index.php">Login here</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Student Index No (Username)</label>
                    <input type="text" name="index_no" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>Parent TP</label>
                    <input type="text" name="parent_tp" class="form-control">
                </div>
                <div class="form-group">
                    <label>Gmail</label>
                    <input type="email" name="gmail" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Register</button>
            </form>
            <p style="text-align: center; margin-top: 15px;">
                Already have an account? <a href="index.php" style="color: var(--primary-color);">Login</a>
            </p>
        </div>
    </div>
</body>

</html>