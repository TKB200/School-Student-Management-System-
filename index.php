<?php
session_start();
require_once 'config.php';

// Seed Admin User if not exists
$checkAdmin = "SELECT * FROM users WHERE username = 'AminVNS'";
$result = $conn->query($checkAdmin);
if ($result->num_rows == 0) {
    $password = password_hash('VNS123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (username, password, role) VALUES ('AminVNS', '$password', 'admin')";
    $conn->query($sql);
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];

            if ($row['role'] == 'admin') {
                header("Location: dashboard_admin.php");
            } elseif ($row['role'] == 'teacher') {
                header("Location: dashboard_teacher.php");
            } elseif ($row['role'] == 'student') {
                header("Location: dashboard_student.php");
            }
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - School Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="login-container">
        <div class="login-box">
            <h2>School Management System</h2>
            <?php if ($error): ?>
                <p style="color: red; margin-bottom: 15px;"><?php echo $error; ?></p>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">UserID / Username</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
            </form>
            <div style="margin-top: 15px;">
                <a href="register_student.php" style="color: var(--primary-color); font-size: 0.9em;">Register as
                    Student</a> |
                <a href="register_teacher.php" style="color: var(--primary-color); font-size: 0.9em;">Register as
                    Teacher</a>
            </div>
        </div>
    </div>
</body>

</html>