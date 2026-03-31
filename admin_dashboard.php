<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch all users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

// Fetch all rides
$rides = $conn->query("
    SELECT r.*, u.name as driver_name, u.email as driver_email 
    FROM rides r 
    JOIN users u ON r.user_id = u.id 
    ORDER BY r.departure_date DESC, r.departure_time DESC
");

// Fetch all bookings
$bookings = $conn->query("
    SELECT b.*, u.name as passenger_name, r.departure, r.destination 
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN rides r ON b.ride_id = r.id 
    ORDER BY b.created_at DESC
");

// Stat counts
$total_users = $users->num_rows;
$total_rides = $rides->num_rows;
$total_bookings = $bookings->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - NewCarpool 2.0</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        .admin-hero {
            position: relative;
            background: url('https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&q=80&w=1920') center/cover no-repeat;
            height: 350px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            margin-top: 60px;
        }
        .admin-hero::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.7);
        }
        .admin-hero-content {
            position: relative;
            z-index: 1;
            animation: fadeInDown 1s ease-out;
        }
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: -50px;
            padding: 0 5%;
            position: relative;
            z-index: 2;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            animation: fadeInUp 0.8s ease-out backwards;
        }
        .stat-card:hover {
            transform: translateY(-15px) scale(1.05);
            box-shadow: 0 25px 45px rgba(79, 70, 229, 0.2);
            border-color: var(--primary-light);
        }
        .stat-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            display: inline-block;
            transition: transform 0.3s ease;
        }
        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }
        .stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        .stat-label {
            color: #64748b;
            font-size: 1.1rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Premium Table Styles */
        .admin-table-container {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.06);
            margin-bottom: 3rem;
            animation: fadeInUp 0.8s ease-out backwards;
            border: 1px solid rgba(0,0,0,0.03);
            position: relative;
            overflow: hidden;
        }
        .admin-table-container::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 5px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px dashed #E2E8F0;
        }
        .table-header h3 {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .admin-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .admin-table th, .admin-table td { padding: 1.2rem 1rem; text-align: left; }
        .admin-table th { 
            background-color: #F8FAFC; 
            color: #475569; 
            font-weight: 600; 
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        .admin-table th:first-child { border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
        .admin-table th:last-child { border-top-right-radius: 12px; border-bottom-right-radius: 12px; }
        .admin-table tr td {
            border-bottom: 1px solid #F1F5F9;
            transition: all 0.3s ease;
        }
        .admin-table tr:last-child td { border-bottom: none; }
        .admin-table tr:hover td {
            background-color: #F8FAFC;
            color: var(--primary);
        }
        .profile-img {
            width: 40px; height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-light), var(--primary));
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: bold;
            margin-right: 15px;
        }
        .flex-row { display: flex; align-items: center; }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">NewCarpool<span style="color:var(--secondary)">2.0</span> <sup style="font-size:0.8rem;background:#EF4444;color:white;padding:2px 6px;border-radius:10px;">ADMIN</sup></a>
        <ul class="nav-links">
            <li><a href="index.php">Home View</a></li>
            <li><a href="logout.php" class="nav-btn">Secure Logout</a></li>
        </ul>
    </nav>

    <!-- Admin Hero -->
    <div class="admin-hero">
        <div class="admin-hero-content">
            <h1 style="font-size: 4rem; font-weight: 800; margin-bottom: 10px;">Command Center</h1>
            <p style="font-size: 1.2rem; color: #cbd5e1;">Manage your entire carpooling ecosystem from one unified dashboard.</p>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="admin-stats">
        <div class="stat-card" style="animation-delay: 0.2s;">
            <i class="ri-group-fill stat-icon" style="color: rgb(59, 130, 246);"></i>
            <div class="stat-value"><?php echo $total_users; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-card" style="animation-delay: 0.4s;">
            <i class="ri-roadster-fill stat-icon" style="color: var(--secondary);"></i>
            <div class="stat-value"><?php echo $total_rides; ?></div>
            <div class="stat-label">Active Rides</div>
        </div>
        <div class="stat-card" style="animation-delay: 0.6s;">
            <i class="ri-bookmark-3-fill stat-icon" style="color: rgb(245, 158, 11);"></i>
            <div class="stat-value"><?php echo $total_bookings; ?></div>
            <div class="stat-label">Total Bookings</div>
        </div>
    </div>

    <div class="dashboard-container" style="max-width: 1400px; padding-top: 4rem;">
        
        <!-- Users Table -->
        <div class="admin-table-container" style="animation-delay: 0.8s;">
            <div class="table-header">
                <h3 style="color: var(--primary);"><i class="ri-user-settings-fill"></i> User Directory</h3>
                <span class="tag" style="background:#EEF2FF; color:var(--primary);"><?php echo $total_users; ?> Records</span>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <tr>
                        <th>User Details</th>
                        <th>Email Address</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined At</th>
                    </tr>
                    <?php 
                    // Reset pointer if we need it again, but we just fetched it
                    // Actually, we already iterated over these in the old code, wait! 
                    // No, we haven't looped them yet because we just fetched them
                    $users->data_seek(0);
                    while($u = $users->fetch_assoc()): 
                        $initial = strtoupper(substr($u['name'], 0, 1));
                    ?>
                    <tr>
                        <td>
                            <div class="flex-row">
                                <div class="profile-img"><?php echo $initial; ?></div>
                                <div>
                                    <strong style="color:var(--dark);"><?php echo htmlspecialchars($u['name']); ?></strong><br>
                                    <small style="color:#94a3b8;">ID: #<?php echo $u['id']; ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><span class="tag" style="background:<?php echo $u['role']=='admin'?'rgba(239,68,68,0.1)':'rgba(59,130,246,0.1)'; ?>; color:<?php echo $u['role']=='admin'?'#EF4444':'#3B82F6'; ?>"><i class="ri-shield-user-line"></i> <?php echo ucfirst($u['role']); ?></span></td>
                        <td><?php echo $u['is_verified'] ? '<span class="tag" style="background:rgba(16,185,129,0.1); color:var(--secondary);"><i class="ri-checkbox-circle-fill"></i> Verified</span>' : '<span class="tag" style="background:rgba(245,158,11,0.1); color:#F59E0B;"><i class="ri-time-fill"></i> Pending</span>'; ?></td>
                        <td style="color:#64748b;"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <!-- Rides Table -->
        <div class="admin-table-container" style="animation-delay: 1.0s;">
            <div class="table-header">
                <h3 style="color: var(--secondary);"><i class="ri-route-fill"></i> Published Rides Fleet</h3>
                <span class="tag" style="background:rgba(16,185,129,0.1); color:var(--secondary);"><?php echo $total_rides; ?> Records</span>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <tr>
                        <th>Driver Info</th>
                        <th>Journey Route</th>
                        <th>Departure Schedule</th>
                        <th>Fare (INR)</th>
                        <th>Seats Lift</th>
                    </tr>
                    <?php 
                    $rides->data_seek(0);
                    while($r = $rides->fetch_assoc()): 
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($r['driver_name']); ?></strong><br>
                            <small style="color:#64748b;"><i class="ri-mail-line"></i> <?php echo htmlspecialchars($r['driver_email']); ?></small>
                        </td>
                        <td>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span style="font-weight:600; color:var(--primary);"><?php echo htmlspecialchars($r['departure']); ?></span>
                                <i class="ri-arrow-right-line" style="color:#94a3b8;"></i>
                                <span style="font-weight:600; color:var(--secondary);"><?php echo htmlspecialchars($r['destination']); ?></span>
                            </div>
                        </td>
                        <td>
                            <div style="color:#475569;"><i class="ri-calendar-event-line"></i> <?php echo date('M d, Y', strtotime($r['departure_date'])); ?></div>
                            <div style="color:#64748b; font-size:0.9rem;"><i class="ri-time-line"></i> <?php echo date('h:i A', strtotime($r['departure_time'])); ?></div>
                        </td>
                        <td><span class="tag" style="background:rgba(16,185,129,0.1); color:var(--secondary); font-size:1.1rem;">₹<?php echo $r['price']; ?></span></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:5px; font-weight:bold; color:var(--dark);">
                                <i class="ri-group-line" style="color:var(--primary);"></i> <?php echo $r['seats']; ?> Open
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <!-- Bookings Table -->
        <div class="admin-table-container" style="animation-delay: 1.2s; margin-bottom: 5rem;">
            <div class="table-header">
                <h3 style="color: #F59E0B;"><i class="ri-pass-valid-fill"></i> Transaction Bookings</h3>
                <span class="tag" style="background:rgba(245,158,11,0.1); color:#F59E0B;"><?php echo $total_bookings; ?> Records</span>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <tr>
                        <th>Booking ID</th>
                        <th>Passenger</th>
                        <th>Target Route</th>
                        <th>Details</th>
                        <th>Status</th>
                    </tr>
                    <?php 
                    $bookings->data_seek(0);
                    while($b = $bookings->fetch_assoc()): 
                    ?>
                    <tr>
                        <td>
                            <span style="font-weight:800; color:#94a3b8;">#TKT-<?php echo str_pad($b['id'], 4, "0", STR_PAD_LEFT); ?></span><br>
                            <small style="color:#cbd5e1;"><?php echo date('M d, Y', strtotime($b['created_at'])); ?></small>
                        </td>
                        <td><strong><i class="ri-user-smile-line"></i> <?php echo htmlspecialchars($b['passenger_name']); ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($b['departure']); ?> <br>
                            <i class="ri-arrow-down-line" style="color:#cbd5e1;"></i><br>
                            <?php echo htmlspecialchars($b['destination']); ?>
                        </td>
                        <td><i class="ri-team-fill" style="color:var(--primary);"></i> <?php echo $b['seats_booked']; ?> Seats</td>
                        <td>
                            <?php if($b['status'] == 'confirmed'): ?>
                                <span class="tag" style="background: rgba(16,185,129,0.1); color: var(--secondary);"><i class="ri-checkbox-circle-fill"></i> Confirmed</span>
                            <?php else: ?>
                                <span class="tag" style="background: rgba(239,68,68,0.1); color: #EF4444;"><i class="ri-close-circle-fill"></i> Cancelled</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

    </div>

    <!-- The moving car from style.css -->
    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script src="js/script.js"></script>
</body>
</html>
