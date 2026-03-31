<?php
session_start();
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id    = $_SESSION['user_id'];
$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$is_edit    = isset($_GET['edit']) && $_GET['edit'] == '1';
$error = '';

// Verify booking belongs to this user and is confirmed
$br = $conn->query("
    SELECT b.*, r.departure, r.destination, r.departure_date, r.user_id as driver_id, u.name as driver_name
    FROM bookings b
    JOIN rides r ON b.ride_id=r.id
    JOIN users u ON r.user_id=u.id
    WHERE b.id=$booking_id AND b.user_id=$user_id AND b.status='confirmed'
");
if (!$br || $br->num_rows === 0) {
    echo "<script>alert('Invalid booking or unauthorised.'); window.location.href='dashboard.php';</script>"; exit();
}
$booking = $br->fetch_assoc();

// Ride must have passed
if ($booking['departure_date'] >= date('Y-m-d')) {
    echo "<script>alert('You can only review a ride after it has taken place.'); window.location.href='dashboard.php';</script>"; exit();
}

// Check existing review
$er = $conn->query("SELECT * FROM reviews WHERE booking_id=$booking_id");
$existing = ($er && $er->num_rows > 0) ? $er->fetch_assoc() : null;

// If not edit mode and review already exists → redirect
if (!$is_edit && $existing) {
    echo "<script>alert('Already reviewed. Use the Edit button on your dashboard.'); window.location.href='dashboard.php';</script>"; exit();
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating    = (int)$_POST['rating'];
    $comment   = $conn->real_escape_string(trim($_POST['comment']));
    $driver_id = (int)$booking['driver_id'];
    $ride_id   = (int)$booking['ride_id'];

    if ($rating < 1 || $rating > 5) {
        $error = "Please select a rating between 1 and 5 stars.";
    } else {
        if ($existing) {
            $rid = (int)$existing['id'];
            $sql = "UPDATE reviews SET rating=$rating, comment='$comment' WHERE id=$rid AND reviewer_id=$user_id";
            $verb = 'updated';
        } else {
            $sql = "INSERT INTO reviews (booking_id,reviewer_id,driver_id,ride_id,rating,comment) VALUES ($booking_id,$user_id,$driver_id,$ride_id,$rating,'$comment')";
            $verb = 'submitted';
        }
        if ($conn->query($sql)) {
            echo "<script>alert('Review $verb successfully! 🌟'); window.location.href='dashboard.php';</script>"; exit();
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

$prefill_rating  = $existing ? (int)$existing['rating'] : 0;
$prefill_comment = $existing ? htmlspecialchars($existing['comment']) : '';
$page_title      = $is_edit ? 'Edit Your Review' : 'Rate Your Ride';
$submit_label    = $is_edit ? 'Update Review' : 'Submit Review';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?php echo $page_title; ?> – NewCarpool 2.0</title>
<link rel="stylesheet" href="css/style.css">
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
<style>
.star-group{display:flex;flex-direction:row-reverse;justify-content:center;gap:.3rem;margin:1.5rem 0;}
.star-group input{display:none;}
.star-group label{font-size:2.8rem;color:#CBD5E1;cursor:pointer;transition:color .2s,transform .2s;}
.star-group input:checked ~ label,
.star-group label:hover,
.star-group label:hover ~ label{color:#F59E0B;transform:scale(1.15);}
.rating-text{text-align:center;font-size:.9rem;color:#64748B;min-height:24px;margin-bottom:1rem;font-weight:600;}
textarea.form-control{resize:vertical;min-height:100px;}
.ride-badge{background:rgba(79,70,229,.07);border-radius:12px;padding:1rem 1.2rem;margin-bottom:1.5rem;font-size:.93rem;color:#475569;}
.ride-badge strong{color:var(--primary);}
.edit-banner{background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.25);border-radius:10px;padding:.65rem 1rem;margin-bottom:1.2rem;font-size:.85rem;color:#92400E;display:flex;align-items:center;gap:.4rem;}
</style>
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;background:radial-gradient(circle at center,#E6E6FA,var(--bg));">

<div class="glass-panel" style="margin:0;animation:fadeInUp .5s ease-out;max-width:520px;">
    <h2 style="text-align:center;color:var(--primary);font-size:2rem;margin-bottom:.4rem;">
        <i class="ri-<?php echo $is_edit ? 'edit' : 'star-smile'; ?>-line"></i> <?php echo $page_title; ?>
    </h2>
    <p style="text-align:center;color:#64748B;margin-bottom:1.3rem;">
        <?php echo $is_edit ? 'Update your experience below.' : 'How was your experience?'; ?>
    </p>

    <?php if($is_edit): ?>
    <div class="edit-banner"><i class="ri-pencil-line"></i> You are editing an existing review.</div>
    <?php endif; ?>

    <div class="ride-badge">
        <i class="ri-map-pin-2-line"></i>
        <strong><?php echo htmlspecialchars($booking['departure']); ?></strong> &rarr;
        <strong><?php echo htmlspecialchars($booking['destination']); ?></strong><br>
        <i class="ri-user-star-line"></i> Driver: <strong><?php echo htmlspecialchars($booking['driver_name']); ?></strong>
        &nbsp;|&nbsp; <i class="ri-calendar-line"></i> <?php echo date('M d, Y', strtotime($booking['departure_date'])); ?>
    </div>

    <?php if($error): ?>
    <p style="color:red;text-align:center;margin-bottom:1rem;"><?php echo $error; ?></p>
    <?php endif; ?>

    <form method="POST" id="review-form">
        <div class="star-group" id="star-group">
            <?php for($s=5;$s>=1;$s--): ?>
            <input type="radio" id="s<?php echo $s; ?>" name="rating" value="<?php echo $s; ?>" <?php echo $prefill_rating==$s?'checked':''; ?>>
            <label for="s<?php echo $s; ?>" title="<?php echo $s; ?> star<?php echo $s>1?'s':''; ?>"><i class="ri-star-fill"></i></label>
            <?php endfor; ?>
        </div>
        <div class="rating-text" id="rating-text">
            <?php
            $labels = ['','Terrible','Poor','Okay','Good','Excellent'];
            echo $prefill_rating > 0 ? $labels[$prefill_rating].' ('.$prefill_rating.'/5)' : 'Tap a star to rate';
            ?>
        </div>

        <div class="form-group">
            <label>Your Comment <span style="color:#94A3B8;font-weight:400;">(optional)</span></label>
            <textarea name="comment" class="form-control" placeholder="Share your experience with the driver..."><?php echo $prefill_comment; ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary" id="submit-btn"
            <?php echo $prefill_rating==0?'disabled style="opacity:.5;"':''; ?>>
            <?php echo $submit_label; ?> <i class="ri-send-plane-line"></i>
        </button>
    </form>
    <p class="text-center mt-3"><a href="dashboard.php" style="color:#64748B;font-size:.9rem;">&#8592; Back to Dashboard</a></p>
</div>

<a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
<script>
const labels = ['Terrible','Poor','Okay','Good','Excellent'];
const radios  = document.querySelectorAll('#star-group input[type=radio]');
const rtxt    = document.getElementById('rating-text');
const sbtn    = document.getElementById('submit-btn');
radios.forEach(r => r.addEventListener('change', () => {
    const v = parseInt(r.value);
    rtxt.textContent = labels[v-1] + ' (' + v + '/5)';
    sbtn.disabled    = false;
    sbtn.style.opacity = '1';
}));
</script>
<script src="js/script.js"></script>
</body>
</html>
