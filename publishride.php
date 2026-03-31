<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = ''; $error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $departure = $conn->real_escape_string($_POST['departure']);
    $destination = $conn->real_escape_string($_POST['destination']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $seats = (int) $_POST['seats'];
    $price = (float) $_POST['price'];

    $sql = "INSERT INTO rides (user_id, departure, destination, departure_date, departure_time, seats, price) 
            VALUES ('$user_id', '$departure', '$destination', '$date', '$time', '$seats', '$price')";
    
    if ($conn->query($sql) === TRUE) {
        $success = "Ride published successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Publish a Ride - NewCarpool 2.0</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">NewCarpool<span style="color:var(--secondary)">2.0</span></a>
        <ul class="nav-links">
            <li><a href="search.php">Find a Ride</a></li>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="logout.php" class="nav-btn">Logout</a></li>
        </ul>
    </nav>

    <div class="dashboard-container">
        <div class="glass-panel text-center" style="animation: fadeInUp 0.5s ease-out; max-width: 600px;">
            <h2 style="color: var(--primary); margin-bottom: 2rem;">Publish a Ride</h2>
            
            <?php if($error): ?><p style="color:red; text-align:center;"><?php echo $error; ?></p><?php endif; ?>
            <?php if($success): ?><p style="color:green; text-align:center;"><?php echo $success; ?></p><?php endif; ?>

            <form method="POST">
                <div class="form-group" style="text-align: left;">
                    <label>Leaving From</label>
                    <input type="text" name="departure" class="form-control" required placeholder="City or Address">
                </div>
                <div class="form-group" style="text-align: left;">
                    <label>Going To</label>
                    <input type="text" name="destination" class="form-control" required placeholder="City or Address">
                </div>
                <div style="display: flex; gap: 1rem;">
                    <div class="form-group" style="flex:1; text-align: left;">
                        <label>Date</label>
                        <input type="date" name="date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group" style="flex:1; text-align: left;">
                        <label>Time</label>
                        <input type="time" name="time" class="form-control" required>
                    </div>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <div class="form-group" style="flex:1; text-align: left;">
                        <label>Available Seats</label>
                        <input type="number" name="seats" class="form-control" required min="1" max="8">
                    </div>
                    <div class="form-group" style="flex:1; text-align: left;">
                        <label>Price per Seat (₹)</label>
                        <input type="number" step="0.01" name="price" class="form-control" required min="1">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Publish Ride</button>
            </form>
        </div>
    </div>
    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script src="js/script.js"></script>
</body>
</html>
