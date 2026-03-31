<?php
session_start();
require 'includes/db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = ''; $success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Check if email exists
    $check = $conn->query("SELECT * FROM users WHERE email='$email'");
    if ($check->num_rows > 0) {
        $error = "Email already exists!";
    } else {
        // Generate a 6-digit OTP
        $otp = rand(100000, 999999);
        
        $sql = "INSERT INTO users (name, email, password, otp, is_verified) VALUES ('$name', '$email', '$password', '$otp', 0)";
        
        if ($conn->query($sql) === TRUE) {
            // Send email using PHPMailer
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'carpoolingsystem26@gmail.com';
                $mail->Password   = 'ecfbsxtjajulqtpu'; // Extracted App Password
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;

                $mail->setFrom('carpoolingsystem26@gmail.com', 'NewCarpool 2.0');
                $mail->addAddress($email, $name);

                $mail->isHTML(true);
                $mail->Subject = 'Verify Your Account - NewCarpool 2.0';
                $mail->Body    = "<h2>Welcome to NewCarpool 2.0, $name!</h2><p>Your One Time Password (OTP) to verify your account is: <strong>$otp</strong></p><p>Please enter this code on the verification page.</p>";

                $mail->send();
                
                header("Location: verify.php?email=" . urlencode($email));
                exit();
            } catch (Exception $e) {
                $error = "Could not send OTP. Mailer Error: {$mail->ErrorInfo}";
                // Let's delete the unverified user if email sending failed, to keep email unique constraint clean
                $conn->query("DELETE FROM users WHERE email='$email'");
            }
        } else {
            $error = "Error creating account. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up - NewCarpool 2.0</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh; background: radial-gradient(circle at center, #E6E6FA, var(--bg));">
    
    <div class="glass-panel" style="margin:0; animation: fadeInUp 0.5s ease-out;">
        <h2 style="text-align:center; color: var(--primary); font-size: 2.5rem; margin-bottom: 2rem;">Join Us</h2>
        
        <?php if($error): ?><p style="color:red; text-align:center;"><?php echo $error; ?></p><?php endif; ?>
        <?php if($success): ?><p style="color:green; text-align:center;"><?php echo $success; ?></p><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" class="form-control" required placeholder="John Doe">
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" required placeholder="john@example.com">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required placeholder="******">
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Sign Up <i class="ri-user-add-line"></i></button>
        </form>
        <p class="text-center mt-3">Already have an account? <a href="login.php" style="color:var(--secondary); font-weight:bold;">Login here</a>.</p>
        <p class="text-center"><a href="index.php" style="color:#64748b; font-size:0.9rem;">Back to Home</a></p>
    </div>

    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script src="js/script.js"></script>
</body>
</html>
