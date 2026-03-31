<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NewCarpool 2.0 - Eco-Friendly Rides</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">NewCarpool<span style="color:var(--secondary)">2.0</span></a>
        <ul class="nav-links">
            <li><a href="search.php">Find a Ride</a></li>
            <?php if(isset($_SESSION['user_id'])): ?>
                <li><a href="publishride.php">Publish Ride</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="logout.php" class="nav-btn">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php" class="nav-btn">Sign Up</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="hero">
        <div class="hero-content">
            <h1 class="hero-title">Your Pick of Rides at Low Prices.</h1>
            <p class="hero-subtitle">Eco-friendly carpooling made simple, beautifully animated, and incredibly affordable. Share costs and travel everywhere with verified members.</p>
            
            <form action="search.php" method="GET" class="glass-panel" style="margin: 2rem 0; padding: 1.5rem; display: flex; gap: 10px; flex-wrap: wrap;">
                <input type="text" name="departure" class="form-control" placeholder="Leaving from" style="flex: 1; min-width: 150px;" required>
                <input type="text" name="destination" class="form-control" placeholder="Going to" style="flex: 1; min-width: 150px;" required>
                <input type="date" name="date" class="form-control" style="flex: 1; min-width: 130px;" min="<?php echo date('Y-m-d'); ?>" required>
                <button type="submit" class="btn btn-primary" style="flex: 1; min-width: 120px; padding: 0.8rem;">Search <i class="ri-search-line"></i></button>
            </form>
        </div>
        <div class="hero-image">
            <img src="https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&q=80&w=800" alt="Carpooling Journey">
        </div>
    </div>

    <!-- Running Car Animation -->
    <div class="animation-section">
        <div class="road">
            <div class="road-line"></div>
            <a href="index.php"><i class="ri-car-side-fill running-car"></i></a>
        </div>
    </div>

    <!-- Extra UI Section -->
    <div class="dashboard-container" style="padding-top: 2rem;">
        <h2 style="text-align:center; font-size: 2.5rem; color: var(--dark); margin-bottom: 2rem;">Why choose NewCarpool 2.0?</h2>
        <div class="grid">
            <div class="card" style="text-align:center;">
                <i class="ri-earth-line" style="font-size: 3rem; color: var(--primary);"></i>
                <h3 style="margin: 1rem 0;">Travel everywhere</h3>
                <p style="color: #64748b;">Explore endless routes and flexible detours.</p>
            </div>
            <div class="card" style="text-align:center;">
                <i class="ri-wallet-3-line" style="font-size: 3rem; color: var(--secondary);"></i>
                <h3 style="margin: 1rem 0;">Lowest Prices</h3>
                <p style="color: #64748b;">Save a lot by sharing rides with verified community members.</p>
            </div>
            <div class="card" style="text-align:center;">
                <i class="ri-shield-check-line" style="font-size: 3rem; color: var(--primary-light);"></i>
                <h3 style="margin: 1rem 0;">Trust & Safety</h3>
                <p style="color: #64748b;">We take the time to verify every user's profile and reviews.</p>
            </div>
        </div>
    </div>
    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script src="js/script.js"></script>
</body>
</html>
