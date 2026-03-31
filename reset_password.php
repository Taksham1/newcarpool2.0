<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];
$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = $conn->real_escape_string($_POST['otp']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Check if new passwords match
    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // Verify OTP
        $result = $conn->query("SELECT * FROM users WHERE email='$email' AND otp='$otp'");
        
        if ($result->num_rows > 0) {
            // Success - Update Password
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password='$hashed', otp=NULL WHERE email='$email'");

            // Clear session and redirect with JS alert
            unset($_SESSION['reset_email']);
            echo "<script>alert('Password reset successfully! Please login with your new password.'); window.location.href='login.php';</script>";
            exit();
        } else {
            $error = "Incorrect OTP entered.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - NewCarpool 2.0</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh; background: radial-gradient(circle at center, #E6E6FA, var(--bg));">
    
    <div class="glass-panel" style="margin:0; animation: fadeInUp 0.5s ease-out;">
        <h2 style="text-align:center; color: var(--primary); font-size: 2rem; margin-bottom: 2rem;">Secure Reset</h2>
        <p style="text-align:center; color: #64748b; margin-bottom: 2rem;">We have dispatched an email containing your 6-digit OTP to <br><strong><?php echo htmlspecialchars($email); ?></strong></p>
        
        <?php if($error): ?><p style="color:red; text-align:center;"><?php echo $error; ?></p><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>6-Digit OTP</label>
                <input type="text" name="otp" class="form-control" required placeholder="123456" maxlength="6" style="text-align: center; font-size: 1.5rem; letter-spacing: 5px;">
            </div>
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" class="form-control" required placeholder="Create new password">
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required placeholder="Type password again">
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Update Password <i class="ri-lock-password-line"></i></button>
        </form>
        <p class="text-center mt-3"><a href="forgot_password.php" style="color:#64748b;">Request new OTP</a></p>
    </div>

    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script src="js/script.js"></script>
</body>
</html>
