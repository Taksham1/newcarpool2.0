<?php
session_start();
require 'includes/db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);

    $check = $conn->query("SELECT * FROM users WHERE email='$email'");

    if ($check->num_rows > 0) {
        $user = $check->fetch_assoc();
        $name = $user['name'];

        // Generate OTP
        $otp = rand(100000, 999999);

        // Update DB
        if ($conn->query("UPDATE users SET otp='$otp' WHERE email='$email'")) {
            // Send email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'carpoolingsystem26@gmail.com';
                $mail->Password   = 'ecfbsxtjajulqtpu'; 
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;

                $mail->setFrom('carpoolingsystem26@gmail.com', 'NewCarpool 2.0');
                $mail->addAddress($email, $name);

                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Request - NewCarpool 2.0';
                $mail->Body    = "<h2>Reset Your Password</h2>
                                  <p>Hi $name,</p>
                                  <p>You requested a password reset. Your 6-digit OTP is: <strong>$otp</strong></p>
                                  <p>If you didn't request this, please ignore this email.</p>";

                $mail->send();
                $_SESSION['reset_email'] = $email;
                header("Location: reset_password.php");
                exit();
            } catch (Exception $e) {
                $error = "Could not send OTP. Please try again later.";
            }
        } else {
            $error = "Database error. Try again.";
        }
    } else {
        $error = "No account found with that email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password - NewCarpool 2.0</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh; background: radial-gradient(circle at center, #E6E6FA, var(--bg));">
    
    <div class="glass-panel" style="margin:0; animation: fadeInUp 0.5s ease-out;">
        <h2 style="text-align:center; color: var(--primary); font-size: 2rem; margin-bottom: 1rem;">Forgot Password</h2>
        <p style="text-align:center; color: #64748b; margin-bottom: 2rem;">Enter your registered email and we'll send you an OTP to reset your password.</p>
        
        <?php if($error): ?><p style="color:red; text-align:center;"><?php echo $error; ?></p><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" required placeholder="john@example.com">
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Send OTP <i class="ri-mail-send-line"></i></button>
        </form>
        <p class="text-center mt-3"><a href="login.php" style="color:var(--secondary); font-weight:bold;">Back to Login</a></p>
    </div>

    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script src="js/script.js"></script>
</body>
</html>
