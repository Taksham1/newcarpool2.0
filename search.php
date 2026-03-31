<?php
session_start();
require 'includes/db.php';

$departure = isset($_GET['departure']) ? $conn->real_escape_string($_GET['departure']) : '';
$destination = isset($_GET['destination']) ? $conn->real_escape_string($_GET['destination']) : '';
$date = isset($_GET['date']) ? $_GET['date'] : '';

$rides = [];

if ($departure || $destination || $date) {
    $where_clauses = [];
    if ($departure) $where_clauses[] = "r.departure LIKE '%$departure%'";
    if ($destination) $where_clauses[] = "r.destination LIKE '%$destination%'";
    if ($date) $where_clauses[] = "r.departure_date = '$date'";
    
    $where_sql = implode(' AND ', $where_clauses);
    $sql = "SELECT r.*, u.name as driver_name,
            ROUND(COALESCE(AVG(rev.rating), 0), 1) as avg_rating,
            COUNT(rev.id) as review_count
            FROM rides r 
            JOIN users u ON r.user_id = u.id
            LEFT JOIN reviews rev ON rev.driver_id = r.user_id
            WHERE $where_sql AND r.seats > 0 AND r.departure_date >= CURDATE()
            GROUP BY r.id
            ORDER BY r.departure_date, r.departure_time";
    
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rides[] = $row;
        }
    }
} else {
    // Show upcoming available rides
    $sql = "SELECT r.*, u.name as driver_name,
            ROUND(COALESCE(AVG(rev.rating), 0), 1) as avg_rating,
            COUNT(rev.id) as review_count
            FROM rides r 
            JOIN users u ON r.user_id = u.id
            LEFT JOIN reviews rev ON rev.driver_id = r.user_id
            WHERE r.seats > 0 AND r.departure_date >= CURDATE()
            GROUP BY r.id
            ORDER BY r.departure_date, r.departure_time LIMIT 10";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rides[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Find Rides - NewCarpool 2.0</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
    .btn-view-profile{display:inline-flex;align-items:center;gap:.3rem;background:rgba(79,70,229,.08);color:#4F46E5;border:1.5px solid rgba(79,70,229,.2);border-radius:9px;padding:.35rem .85rem;font-size:.8rem;font-weight:600;cursor:pointer;font-family:'Outfit',sans-serif;transition:all .25s;text-decoration:none;margin-bottom:.5rem;}
    .btn-view-profile:hover{background:#4F46E5;color:#fff;border-color:#4F46E5;}
    /* Modal */
    .modal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.5);backdrop-filter:blur(4px);z-index:5000;display:flex;align-items:center;justify-content:center;padding:1rem;opacity:0;pointer-events:none;transition:opacity .3s;}
    .modal-overlay.open{opacity:1;pointer-events:all;}
    .modal-box{background:#fff;border-radius:24px;padding:2rem;max-width:460px;width:100%;box-shadow:0 25px 60px rgba(0,0,0,.18);position:relative;max-height:85vh;overflow-y:auto;transform:translateY(20px);transition:transform .3s;}
    .modal-overlay.open .modal-box{transform:translateY(0);}
    .modal-close{position:absolute;top:1rem;right:1rem;background:#F1F5F9;border:none;width:32px;height:32px;border-radius:50%;cursor:pointer;font-size:1.1rem;display:flex;align-items:center;justify-content:center;}
    .modal-close:hover{background:#E2E8F0;}
    .modal-avg{font-size:2.5rem;font-weight:800;color:#0F172A;line-height:1;}
    .modal-stars{display:flex;gap:.2rem;font-size:1.3rem;margin:.3rem 0;}
    .rev-card{background:#F8FAFC;border-radius:12px;padding:.85rem 1rem;margin-top:.7rem;}
    .rev-card .rv-stars{display:flex;gap:.1rem;font-size:.82rem;margin-bottom:.3rem;}
    .rev-card .rv-name{font-size:.8rem;font-weight:600;color:#0F172A;}
    .rev-card .rv-comment{font-size:.82rem;color:#64748B;font-style:italic;margin-top:.2rem;line-height:1.5;}
    @keyframes spin{to{transform:rotate(360deg);}}
    .spin{animation:spin .8s linear infinite;display:inline-block;}
    </style>
</head>
<body style="background: var(--bg); padding-top: 60px;">
    
    <nav class="navbar">
        <a href="index.php" class="nav-brand">NewCarpool<span style="color:var(--secondary)">2.0</span></a>
        <ul class="nav-links">
            <li><a href="search.php" style="color:var(--primary); font-weight:bold;">Find a Ride</a></li>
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

    <div class="dashboard-container">
        
        <!-- Search Panel -->
        <form action="search.php" method="GET" class="glass-panel" style="max-width: 1000px; margin: 0 auto 3rem; display: flex; gap: 10px; flex-wrap: wrap; animation: fadeInDown 0.8s ease-out;">
            <input type="text" name="departure" class="form-control" placeholder="Leaving from" value="<?php echo htmlspecialchars($departure); ?>" style="flex: 1; min-width: 150px;">
            <input type="text" name="destination" class="form-control" placeholder="Going to" value="<?php echo htmlspecialchars($destination); ?>" style="flex: 1; min-width: 150px;">
            <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date); ?>" min="<?php echo date('Y-m-d'); ?>" style="flex: 1; min-width: 130px;">
            <button type="submit" class="btn btn-primary" style="flex: 1; min-width: 120px; padding: 0.8rem;">Filter <i class="ri-filter-line"></i></button>
        </form>

        <h2 style="font-size: 2rem; color: var(--dark); margin-bottom: 2rem; text-align: center;">Available Rides</h2>

        <!-- Results Grid -->
        <div class="grid">
            <?php if(empty($rides)): ?>
                <div class="card" style="grid-column: 1 / -1; text-align: center;">
                    <i class="ri-car-wash-line" style="font-size: 3rem; color: #94A3B8;"></i>
                    <h3 style="margin: 1rem 0; color: #475569;">No rides found</h3>
                    <p style="color: #64748b;">Try adjusting your search filters above.</p>
                </div>
            <?php else: ?>
                <?php foreach($rides as $ride): ?>
                    <div class="card" style="animation: fadeInUp 0.8s ease-out;">
                        <div class="flex-between">
                            <span style="font-size: 1.2rem; font-weight: bold; color: var(--dark);">
                                <?php echo htmlspecialchars($ride['departure']) . ' &rarr; ' . htmlspecialchars($ride['destination']); ?>
                            </span>
                            <span class="tag" style="background: rgba(79, 70, 229, 0.1); color: var(--primary); font-size: 1rem;">
                                ₹<?php echo $ride['price']; ?>
                            </span>
                        </div>
                        <div style="margin: 1.5rem 0;">
                            <p style="color: #64748b; margin-bottom: 0.5rem;"><i class="ri-calendar-line"></i> <?php echo date('M d, Y', strtotime($ride['departure_date'])); ?> at <?php echo date('H:i', strtotime($ride['departure_time'])); ?></p>
                            <p style="color: #64748b; margin-bottom: 0.5rem;"><i class="ri-user-smile-line"></i> Driver: <?php echo htmlspecialchars($ride['driver_name']); ?>
                                <?php if ($ride['review_count'] > 0): ?>
                                    <span style="margin-left:0.5rem; font-size:0.85rem;">
                                        <?php
                                            $avg = $ride['avg_rating'];
                                            for($s=1;$s<=5;$s++) {
                                                if ($s <= round($avg)) echo '<i class="ri-star-fill" style="color:#F59E0B;"></i>';
                                                else echo '<i class="ri-star-line" style="color:#CBD5E1;"></i>';
                                            }
                                        ?>
                                        <span style="color:#94A3B8; font-size:0.8rem;"> (<?php echo $ride['avg_rating']; ?> &middot; <?php echo $ride['review_count']; ?> review<?php echo $ride['review_count'] > 1 ? 's' : ''; ?>)</span>
                                    </span>
                                <?php else: ?>
                                    <span style="margin-left:0.5rem; font-size:0.8rem; color:#CBD5E1;"><i class="ri-star-line"></i> No reviews yet</span>
                                <?php endif; ?>
                            </p>
                            <p style="color: #64748b;"><i class="ri-team-line"></i> Available Seats: <?php echo $ride['seats']; ?></p>
                        </div>
                        <!-- View Driver Profile -->
                        <button class="btn-view-profile" onclick="viewDriverProfile(<?php echo $ride['user_id']; ?>, '<?php echo addslashes(htmlspecialchars($ride['driver_name'])); ?>')">
                            <i class="ri-user-3-line"></i> View Driver Profile
                        </button>
                        <form action="book.php" method="POST">
                            <input type="hidden" name="ride_id" value="<?php echo $ride['id']; ?>">
                            <div class="flex-between" style="gap: 1rem;">
                                <select name="seats_to_book" class="form-control" style="flex: 1;">
                                    <?php for($i=1; $i<=$ride['seats']; $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?> Seat<?php echo $i>1?'s':''; ?></option>
                                    <?php endfor; ?>
                                </select>
                                <button type="submit" class="btn btn-primary" style="flex: 2; padding: 0.8rem;">Book Ride</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

    <!-- Driver Profile Modal -->
    <div class="modal-overlay" id="driverModal" onclick="closeModal(event)">
        <div class="modal-box">
            <button class="modal-close" onclick="document.getElementById('driverModal').classList.remove('open')"><i class="ri-close-line"></i></button>
            <div id="modalContent"><div style="text-align:center;padding:2rem;color:#94A3B8;"><i class="ri-loader-4-line spin" style="font-size:2rem;"></i></div></div>
        </div>
    </div>

    <a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
    <script>
    function closeModal(e){ if(e.target===document.getElementById('driverModal')) document.getElementById('driverModal').classList.remove('open'); }
    function starHTML(avg,size){
        let h=''; for(let s=1;s<=5;s++) h+=`<i class="ri-star-${s<=Math.round(avg)?'fill':'line'}" style="color:${s<=Math.round(avg)?'#F59E0B':'#CBD5E1'};font-size:${size||1}rem;"></i>`; return h;
    }
    function viewDriverProfile(driverId, driverName){
        const modal   = document.getElementById('driverModal');
        const content = document.getElementById('modalContent');
        content.innerHTML = '<div style="text-align:center;padding:2rem;color:#94A3B8;"><i class="ri-loader-4-line spin" style="font-size:2rem;"></i><p style="margin-top:.5rem;font-size:.9rem;">Loading profile...</p></div>';
        modal.classList.add('open');
        fetch('driver_profile_api.php?driver_id=' + driverId)
            .then(r => r.json())
            .then(data => {
                if(data.error){ content.innerHTML='<p style="color:red;">'+data.error+'</p>'; return; }
                const avg   = parseFloat(data.avg_rating)||0;
                const total = data.total_reviews;
                let revsHTML = '';
                if(data.recent_reviews.length > 0){
                    revsHTML = '<div style="margin-top:1.2rem;"><div style="font-size:.82rem;font-weight:700;color:#94A3B8;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem;">Recent Reviews</div>';
                    data.recent_reviews.forEach(r => {
                        const dt = new Date(r.created_at).toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'});
                        revsHTML += `<div class="rev-card"><div class="rv-stars">${starHTML(r.rating,.82)}</div><div class="rv-name">${r.reviewer_name} &middot; <span style="color:#94A3B8;font-weight:400;font-size:.76rem;">${dt}</span></div>${r.comment?'<div class="rv-comment">&ldquo;'+r.comment+'&rdquo;</div>':''}</div>`;
                    });
                    revsHTML += '</div>';
                } else {
                    revsHTML = '<p style="margin-top:1rem;color:#CBD5E1;font-size:.88rem;"><i class="ri-star-line"></i> No reviews yet for this driver.</p>';
                }
                // Avatar initials
                const parts = driverName.trim().split(' ');
                const initials = parts.length>1 ? (parts[0][0]+parts[parts.length-1][0]).toUpperCase() : parts[0].slice(0,2).toUpperCase();
                const colors=['#4F46E5','#10B981','#F59E0B','#EF4444','#8B5CF6'];
                const avColor = colors[driverName.charCodeAt(0) % colors.length];
                content.innerHTML = `
                    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.2rem;">
                        <div style="width:56px;height:56px;border-radius:50%;background:${avColor};display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.1rem;color:#fff;flex-shrink:0;">${initials}</div>
                        <div>
                            <div style="font-size:1.1rem;font-weight:800;color:#0F172A;">${data.driver.name}</div>
                            ${data.driver.vehicle_info?'<div style="font-size:.82rem;color:#64748B;margin-top:.15rem;"><i class="ri-car-line"></i> '+data.driver.vehicle_info+'</div>':''}
                        </div>
                    </div>
                    <div style="background:#F8FAFC;border-radius:16px;padding:1.2rem;text-align:center;">
                        <div class="modal-avg">${avg>0?avg:'—'}</div>
                        <div class="modal-stars" style="justify-content:center;">${avg>0?starHTML(avg,1.3):'<span style="color:#CBD5E1;font-size:.9rem;">Not rated yet</span>'}</div>
                        <div style="font-size:.82rem;color:#94A3B8;margin-top:.2rem;">${total} review${total!==1?'s':''}</div>
                    </div>
                    ${revsHTML}`;
            })
            .catch(() => { content.innerHTML='<p style="color:red;">Failed to load profile.</p>'; });
    }
    </script>
    <script src="js/script.js"></script>
</body>
</html>
