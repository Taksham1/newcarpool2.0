<?php
session_start();
require 'includes/db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = ''; 
$success = '';
$email = isset($_GET['email']) ? $_GET['email'] : '';

if (!$email) {
    header("Location: index.php");
    exit();
}

// Handle OTP Verification
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['otp'])) {
    $entered_otp = $conn->real_escape_string($_POST['otp']);
    $entered_email = $conn->real_escape_string($_POST['email']);
    
    $result = $conn->query("SELECT * FROM users WHERE email='$entered_email' AND otp='$entered_otp'");
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        $conn->query("UPDATE users SET is_verified = 1, otp = NULL WHERE email='$entered_email'");
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Incorrect OTP code. Please check your email again.";
    }
}

// Handle Resend OTP
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['resend'])) {
    $resend_email = $conn->real_escape_string($_POST['email']);

    // Check user exists and is unverified
    $user_result = $conn->query("SELECT * FROM users WHERE email='$resend_email' AND is_verified=0");
    if ($user_result && $user_result->num_rows > 0) {
        $user = $user_result->fetch_assoc();
        $new_otp = rand(100000, 999999);

        // Update OTP
        $conn->query("UPDATE users SET otp='$new_otp' WHERE email='$resend_email'");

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
            $mail->addAddress($resend_email, $user['name']);
            $mail->isHTML(true);
            $mail->Subject = 'Your New OTP - NewCarpool 2.0';
            $mail->Body    = "<h2>Hello {$user['name']}!</h2><p>Your new OTP is: <strong>$new_otp</strong></p><p>This code expires in 10 minutes.</p>";

            $mail->send();
            $success = "A new OTP has been sent to your email!";
        } catch (Exception $e) {
            $error = "Could not resend OTP. Please try again later.";
        }
    } else {
        $error = "Email not found or account already verified.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify Email - NewCarpool 2.0</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        .resend-btn {
            background: none;
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 0.6rem 1.2rem;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 0.8rem;
            font-family: inherit;
        }
        .resend-btn:hover:not(:disabled) {
            background: var(--primary);
            color: white;
        }
        .resend-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .countdown-text {
            text-align: center;
            font-size: 0.85rem;
            color: #94A3B8;
            margin-top: 0.4rem;
            min-height: 20px;
        }
    </style>
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh; background: radial-gradient(circle at center, #E6E6FA, var(--bg));">
    
    <div class="glass-panel" style="margin:0; animation: fadeInUp 0.5s ease-out;">
        <h2 style="text-align:center; color: var(--primary); font-size: 2.5rem; margin-bottom: 2rem;"><i class="ri-mail-check-line"></i> Verify Email</h2>
        <p style="text-align: center; color: #64748b;">We've sent a 6-digit OTP code to <br><strong><?php echo htmlspecialchars($email); ?></strong></p>
        
        <?php if($error): ?>
            <p style="color:red; text-align:center; margin-top:1rem;"><?php echo $error; ?></p>
        <?php endif; ?>
        <?php if($success): ?>
            <p style="color: var(--secondary); text-align:center; margin-top:1rem; font-weight:600;"><i class="ri-checkbox-circle-line"></i> <?php echo $success; ?></p>
        <?php endif; ?>

        <!-- OTP Verify Form -->
        <form method="POST" style="margin-top: 1.5rem;">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <div class="form-group">
                <label>Enter OTP Code</label>
                <input type="text" name="otp" class="form-control" required placeholder="123456" maxlength="6" style="text-align: center; font-size: 1.5rem; letter-spacing: 5px;">
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Verify <i class="ri-check-line"></i></button>
        </form>

        <!-- Resend OTP Form -->
        <form method="POST" id="resend-form">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="resend" value="1">
            <button type="submit" class="resend-btn" id="resend-btn" disabled>
                <i class="ri-mail-send-line"></i> Resend OTP
            </button>
        </form>
        <p class="countdown-text" id="countdown-text">You can resend in <span id="timer">30</span>s</p>
    </div>

    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script src="js/script.js"></script>
    <script>
        // Countdown timer for resend button
        let seconds = 30;
        const btn = document.getElementById('resend-btn');
        const timerEl = document.getElementById('timer');
        const countdownText = document.getElementById('countdown-text');

        const countdown = setInterval(() => {
            seconds--;
            timerEl.textContent = seconds;
            if (seconds <= 0) {
                clearInterval(countdown);
                btn.disabled = false;
                countdownText.textContent = '';
                btn.textContent = '📧 Resend OTP';
            }
        }, 1000);
    </script>
</body>
</html>
