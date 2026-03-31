<?php
session_start();
require 'includes/db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT id, name, password, role, is_verified FROM users WHERE email='$email'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            if ($row['is_verified'] == 0) {
                header("Location: verify.php?email=" . urlencode($email));
                exit();
            }
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['name'] = $row['name'];
            $_SESSION['role'] = $row['role'];
            if ($row['role'] == 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "No account found with that email.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - NewCarpool 2.0</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh; background: radial-gradient(circle at center, #E6E6FA, var(--bg));">
    
    <div class="glass-panel" style="margin:0; animation: fadeInUp 0.5s ease-out;">
        <h2 style="text-align:center; color: var(--primary); font-size: 2.5rem; margin-bottom: 2rem;">Welcome Back</h2>
        
        <?php if($error): ?><p style="color:red; text-align:center;"><?php echo $error; ?></p><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" required placeholder="john@example.com">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required placeholder="******">
            </div>
            <div style="text-align: right; margin-bottom: 1rem; margin-top: -0.5rem;">
                <a href="forgot_password.php" style="font-size: 0.9rem; color: var(--primary); text-decoration: none; font-weight: 600;">Forgot Password?</a>
            </div>
            <button type="submit" class="btn btn-primary">Login <i class="ri-login-box-line"></i></button>
        </form>
        <p class="text-center mt-3">Don't have an account? <a href="register.php" style="color:var(--secondary); font-weight:bold;">Sign up here</a>.</p>
        <p class="text-center"><a href="index.php" style="color:#64748b; font-size:0.9rem;">Back to Home</a></p>
    </div>

    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script src="js/script.js"></script>
</body>
</html>
