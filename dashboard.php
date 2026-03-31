<?php
session_start();
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$name    = $_SESSION['name'];

// Stats
$total_bookings      = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$user_id")->fetch_assoc()['c'];
$total_published     = $conn->query("SELECT COUNT(*) c FROM rides WHERE user_id=$user_id")->fetch_assoc()['c'];
$reviews_given       = $conn->query("SELECT COUNT(*) c FROM reviews WHERE reviewer_id=$user_id")->fetch_assoc()['c'];
$completed_count     = $conn->query("SELECT COUNT(*) c FROM bookings b JOIN rides r ON b.ride_id=r.id WHERE b.user_id=$user_id AND b.status='confirmed' AND r.departure_date < CURDATE()")->fetch_assoc()['c'];

// Booked Rides (with driver avg rating via subquery to avoid GROUP BY issues)
$br = $conn->query("
    SELECT b.id as booking_id, b.seats_booked, b.status,
           r.id as ride_id, r.departure, r.destination, r.departure_date, r.departure_time, r.price,
           u.id as driver_id, u.name as driver_name,
           COALESCE(u.vehicle_info,'') as vehicle_info,
           rev.id as review_id, rev.rating as my_rating, rev.comment as my_comment,
           ROUND(COALESCE((SELECT AVG(rv.rating) FROM reviews rv WHERE rv.driver_id=u.id),0),1) as driver_avg,
           (SELECT COUNT(*) FROM reviews rv WHERE rv.driver_id=u.id) as driver_rev_count
    FROM bookings b
    JOIN rides r ON b.ride_id=r.id
    JOIN users u ON r.user_id=u.id
    LEFT JOIN reviews rev ON rev.booking_id=b.id
    WHERE b.user_id=$user_id
    ORDER BY r.departure_date DESC, r.departure_time DESC
");
$booked_rides = [];
while ($row = $br->fetch_assoc()) $booked_rides[] = $row;

// Published Rides
$pr = $conn->query("
    SELECT r.*, COUNT(DISTINCT b.id) as total_bookings,
           COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.seats_booked ELSE 0 END),0) as seats_sold
    FROM rides r
    LEFT JOIN bookings b ON b.ride_id=r.id
    WHERE r.user_id=$user_id
    GROUP BY r.id
    ORDER BY r.departure_date DESC
");
$published_rides = [];
while ($row = $pr->fetch_assoc()) $published_rides[] = $row;

// Helper: avatar initials + color
function getAvatar($name) {
    $colors = ['#4F46E5','#10B981','#F59E0B','#EF4444','#8B5CF6','#06B6D4','#F97316'];
    $parts = explode(' ', trim($name));
    $initials = strtoupper($parts[0][0] ?? '?');
    if (count($parts) > 1) $initials .= strtoupper($parts[count($parts)-1][0]);
    return ['color' => $colors[ord($name[0]) % count($colors)], 'initials' => $initials];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Dashboard – NewCarpool 2.0</title>
<meta name="description" content="View your ride history, manage bookings, and rate drivers on NewCarpool 2.0.">
<link rel="stylesheet" href="css/style.css">
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
<style>
/* ── Hero ── */
.dash-hero{background:linear-gradient(135deg,#4F46E5 0%,#7C3AED 55%,#10B981 100%);padding:8rem 5% 5.5rem;color:#fff;position:relative;overflow:hidden;}
.dash-hero::before{content:'';position:absolute;top:-40%;right:-8%;width:520px;height:520px;background:rgba(255,255,255,.06);border-radius:50%;}
.dash-hero::after{content:'';position:absolute;bottom:-30%;left:-5%;width:380px;height:380px;background:rgba(255,255,255,.04);border-radius:50%;}
.dash-hero-inner{position:relative;z-index:1;}
.dash-hero h1{font-size:2.6rem;font-weight:800;margin-bottom:.4rem;}
.dash-hero p{font-size:1.05rem;opacity:.85;}

/* ── Stats ── */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:1.4rem;max-width:1200px;margin:-3rem auto 0;padding:0 5%;position:relative;z-index:10;}
.stat-card{background:#fff;border-radius:20px;padding:1.4rem 1.6rem;box-shadow:0 10px 40px rgba(0,0,0,.09);display:flex;align-items:center;gap:1rem;transition:transform .3s;}
.stat-card:hover{transform:translateY(-5px);}
.stat-icon{width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0;}
.stat-info h3{font-size:2rem;font-weight:800;color:#0F172A;line-height:1;}
.stat-info p{font-size:.82rem;color:#94A3B8;font-weight:500;margin-top:.15rem;}

/* ── Tabs ── */
.tab-nav{display:flex;gap:.4rem;background:#F1F5F9;border-radius:14px;padding:.3rem;max-width:fit-content;margin-bottom:2rem;}
.tab-btn{padding:.65rem 1.4rem;border-radius:10px;border:none;background:transparent;font-family:'Outfit',sans-serif;font-size:.93rem;font-weight:600;color:#64748B;cursor:pointer;transition:all .3s;display:flex;align-items:center;gap:.4rem;}
.tab-btn.active{background:#fff;color:#4F46E5;box-shadow:0 4px 12px rgba(0,0,0,.08);}
.tab-content{display:none;animation:fadeInUp .35s ease-out;}
.tab-content.active{display:block;}

/* ── Section header ── */
.sec-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;}
.sec-header h2{font-size:1.35rem;font-weight:700;color:#0F172A;display:flex;align-items:center;gap:.5rem;}
.count-badge{background:#4F46E5;color:#fff;border-radius:20px;padding:.2rem .75rem;font-size:.78rem;font-weight:700;}

/* ── Ride Cards Grid ── */
.ride-cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:1.4rem;}

/* ── Booked Ride Card ── */
.ride-card{background:#fff;border-radius:20px;padding:1.4rem;box-shadow:0 4px 20px rgba(0,0,0,.06);border:1px solid #F1F5F9;transition:all .3s;position:relative;overflow:hidden;}
.ride-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(135deg,#4F46E5,#10B981);opacity:0;transition:opacity .3s;}
.ride-card:hover{transform:translateY(-4px);box-shadow:0 14px 40px rgba(0,0,0,.1);}
.ride-card:hover::before{opacity:1;}

/* ── Driver Row ── */
.driver-row{display:flex;align-items:center;gap:.7rem;margin-bottom:.9rem;}
.avatar{width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.9rem;color:#fff;flex-shrink:0;}
.driver-info h4{font-size:.88rem;font-weight:700;color:#0F172A;}
.driver-stars{display:flex;align-items:center;gap:.15rem;margin-top:.1rem;}
.driver-stars i{font-size:.78rem;}

/* ── Route ── */
.route-box{background:#F8FAFC;border-radius:12px;padding:.8rem 1rem;margin:.7rem 0;display:flex;align-items:center;gap:.6rem;}
.route-box .leg{flex:1;}
.route-box .leg .lbl{font-size:.62rem;color:#94A3B8;text-transform:uppercase;letter-spacing:.05em;font-weight:500;}
.route-box .leg .val{font-size:.9rem;font-weight:700;color:#0F172A;}

/* ── Chips ── */
.chips{display:flex;flex-wrap:wrap;gap:.4rem;margin:.7rem 0;}
.chip{display:flex;align-items:center;gap:.25rem;background:#F1F5F9;border-radius:8px;padding:.28rem .65rem;font-size:.78rem;color:#64748B;font-weight:500;}
.chip-price{background:rgba(79,70,229,.08);color:#4F46E5;font-weight:700;}

/* ── Status ── */
.s-badge{display:inline-flex;align-items:center;padding:.22rem .7rem;border-radius:20px;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;}
.s-confirmed{background:rgba(16,185,129,.1);color:#10B981;}
.s-pending{background:rgba(245,158,11,.1);color:#F59E0B;}
.s-cancelled{background:rgba(239,68,68,.1);color:#EF4444;}

/* ── Review ── */
.review-section{margin-top:.9rem;padding-top:.9rem;border-top:1px solid #F1F5F9;}
.stars-row{display:flex;gap:.12rem;align-items:center;}
.stars-row i{font-size:.95rem;}
.review-comment{font-size:.82rem;color:#64748B;font-style:italic;margin-top:.3rem;line-height:1.5;}

/* ── Buttons ── */
.btn-rate{display:inline-flex;align-items:center;gap:.35rem;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;border:none;border-radius:10px;padding:.45rem .95rem;font-size:.83rem;font-weight:600;cursor:pointer;text-decoration:none;font-family:'Outfit',sans-serif;transition:all .3s;}
.btn-rate:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(245,158,11,.4);}
.btn-edit-rev{display:inline-flex;align-items:center;gap:.3rem;background:transparent;color:#4F46E5;border:1.5px solid #4F46E5;border-radius:8px;padding:.28rem .7rem;font-size:.76rem;font-weight:600;cursor:pointer;text-decoration:none;font-family:'Outfit',sans-serif;transition:all .3s;margin-left:.5rem;}
.btn-edit-rev:hover{background:#4F46E5;color:#fff;}
.btn-cancel-bk{display:inline-flex;align-items:center;gap:.35rem;background:rgba(239,68,68,.07);color:#EF4444;border:1.5px solid rgba(239,68,68,.2);border-radius:10px;padding:.4rem .9rem;font-size:.82rem;font-weight:600;cursor:pointer;font-family:'Outfit',sans-serif;transition:all .3s;}
.btn-cancel-bk:hover{background:rgba(239,68,68,.14);border-color:#EF4444;}

/* ── Published Card ── */
.pub-card{background:#fff;border-radius:20px;padding:1.4rem;box-shadow:0 4px 20px rgba(0,0,0,.06);border:1px solid #F1F5F9;transition:all .3s;}
.pub-card:hover{transform:translateY(-4px);box-shadow:0 14px 40px rgba(0,0,0,.1);}
.pub-stat{flex:1;text-align:center;}
.pub-stat .val{font-weight:800;font-size:1.25rem;}
.pub-stat .lbl{font-size:.74rem;color:#94A3B8;}

/* ── Empty State ── */
.empty-state{text-align:center;padding:3.5rem 2rem;background:#fff;border-radius:20px;}
.empty-state i{font-size:3.2rem;color:#CBD5E1;margin-bottom:1rem;display:block;}
.empty-state h3{color:#475569;margin-bottom:.4rem;}
.empty-state p{color:#94A3B8;margin-bottom:1.4rem;}

/* ── Driver Profile Modal ── */
.modal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.5);backdrop-filter:blur(4px);z-index:5000;display:flex;align-items:center;justify-content:center;padding:1rem;opacity:0;pointer-events:none;transition:opacity .3s;}
.modal-overlay.open{opacity:1;pointer-events:all;}
.modal-box{background:#fff;border-radius:24px;padding:2rem;max-width:480px;width:100%;box-shadow:0 25px 60px rgba(0,0,0,.18);position:relative;max-height:85vh;overflow-y:auto;transform:translateY(20px);transition:transform .3s;}
.modal-overlay.open .modal-box{transform:translateY(0);}
.modal-close{position:absolute;top:1rem;right:1rem;background:#F1F5F9;border:none;width:32px;height:32px;border-radius:50%;cursor:pointer;font-size:1.1rem;display:flex;align-items:center;justify-content:center;transition:background .2s;}
.modal-close:hover{background:#E2E8F0;}
.modal-stars{display:flex;gap:.2rem;font-size:1.2rem;}
.modal-rev-card{background:#F8FAFC;border-radius:12px;padding:.9rem 1rem;margin-top:.7rem;}
.modal-rev-card .rv-stars{display:flex;gap:.1rem;margin-bottom:.3rem;}
.modal-rev-card .rv-stars i{font-size:.85rem;}

/* ── Responsive ── */
@media(max-width:900px){.stats-row{grid-template-columns:repeat(2,1fr);margin-top:-2rem;}}
@media(max-width:600px){.stats-row{grid-template-columns:1fr;}.dash-hero h1{font-size:1.9rem;}.ride-cards-grid{grid-template-columns:1fr;}}
</style>
</head>
<body>
<nav class="navbar">
    <a href="index.php" class="nav-brand">NewCarpool<span style="color:var(--secondary)">2.0</span></a>
    <ul class="nav-links">
        <li><a href="search.php">Find a Ride</a></li>
        <li><a href="publishride.php">Publish Ride</a></li>
        <li><a href="dashboard.php" style="color:var(--primary);font-weight:bold;">Dashboard</a></li>
        <li><a href="logout.php" class="nav-btn">Logout</a></li>
    </ul>
</nav>

<!-- Hero -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <h1>Welcome back, <?php echo htmlspecialchars($name); ?>! 👋</h1>
        <p>Track your rides, manage bookings, and review your experiences all in one place.</p>
    </div>
</div>

<!-- Stats -->
<div class="stats-row">
    <div class="stat-card" style="animation:fadeInUp .5s ease-out;">
        <div class="stat-icon" style="background:rgba(79,70,229,.1);color:#4F46E5;"><i class="ri-bookmark-fill"></i></div>
        <div class="stat-info"><h3><?php echo $total_bookings; ?></h3><p>Total Bookings</p></div>
    </div>
    <div class="stat-card" style="animation:fadeInUp .6s ease-out;">
        <div class="stat-icon" style="background:rgba(16,185,129,.1);color:#10B981;"><i class="ri-car-fill"></i></div>
        <div class="stat-info"><h3><?php echo $total_published; ?></h3><p>Rides Published</p></div>
    </div>
    <div class="stat-card" style="animation:fadeInUp .7s ease-out;">
        <div class="stat-icon" style="background:rgba(245,158,11,.1);color:#F59E0B;"><i class="ri-checkbox-circle-fill"></i></div>
        <div class="stat-info"><h3><?php echo $completed_count; ?></h3><p>Completed Rides</p></div>
    </div>
    <div class="stat-card" style="animation:fadeInUp .8s ease-out;">
        <div class="stat-icon" style="background:rgba(139,92,246,.1);color:#8B5CF6;"><i class="ri-star-fill"></i></div>
        <div class="stat-info"><h3><?php echo $reviews_given; ?></h3><p>Reviews Given</p></div>
    </div>
</div>

<!-- Main -->
<div class="dashboard-container" style="padding-top:5rem;">
    <div class="tab-nav">
        <button class="tab-btn active" id="btn-booked" onclick="switchTab('booked',this)">
            <i class="ri-bookmark-line"></i> My Booked Rides
        </button>
        <button class="tab-btn" id="btn-published" onclick="switchTab('published',this)">
            <i class="ri-car-line"></i> My Published Rides
        </button>
    </div>

    <!-- ── Booked Rides ── -->
    <div class="tab-content active" id="tab-booked">
        <div class="sec-header">
            <h2><i class="ri-road-map-line" style="color:#4F46E5;"></i> Your Ride History</h2>
            <span class="count-badge"><?php echo count($booked_rides); ?></span>
        </div>

        <?php if(empty($booked_rides)): ?>
        <div class="empty-state">
            <i class="ri-car-wash-line"></i>
            <h3>No bookings yet</h3>
            <p>Find and book your first ride to get started.</p>
            <a href="search.php" class="btn btn-primary" style="width:auto;padding:.75rem 2rem;display:inline-block;">Find a Ride</a>
        </div>
        <?php else: ?>
        <div class="ride-cards-grid">
        <?php foreach($booked_rides as $ride):
            $isPast  = $ride['departure_date'] < date('Y-m-d');
            $isCon   = $ride['status'] === 'confirmed';
            $hasRev  = !empty($ride['review_id']);
            $av      = getAvatar($ride['driver_name']);
        ?>
        <div class="ride-card">
            <!-- Driver -->
            <div class="driver-row">
                <div class="avatar" style="background:<?php echo $av['color']; ?>;"><?php echo $av['initials']; ?></div>
                <div class="driver-info">
                    <h4><?php echo htmlspecialchars($ride['driver_name']); ?></h4>
                    <div class="driver-stars">
                        <?php if($ride['driver_rev_count'] > 0):
                            for($s=1;$s<=5;$s++) echo '<i class="ri-star-'.($s<=round($ride['driver_avg'])?'fill':'line').'" style="color:'.($s<=round($ride['driver_avg'])?'#F59E0B':'#CBD5E1').';"></i>';
                        ?>
                        <span style="color:#94A3B8;font-size:.73rem;margin-left:3px;"><?php echo $ride['driver_avg']; ?> &middot; <?php echo $ride['driver_rev_count']; ?> review<?php echo $ride['driver_rev_count']!=1?'s':''; ?></span>
                        <?php else: ?>
                        <span style="color:#CBD5E1;font-size:.73rem;"><i class="ri-star-line"></i> No reviews yet</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="margin-left:auto;">
                    <span class="s-badge s-<?php echo $ride['status']; ?>"><?php echo ucfirst($ride['status']); ?></span>
                </div>
            </div>

            <!-- Route -->
            <div class="route-box">
                <div class="leg"><div class="lbl">From</div><div class="val"><?php echo htmlspecialchars($ride['departure']); ?></div></div>
                <i class="ri-arrow-right-line" style="color:#CBD5E1;font-size:1.1rem;"></i>
                <div class="leg"><div class="lbl">To</div><div class="val"><?php echo htmlspecialchars($ride['destination']); ?></div></div>
            </div>

            <!-- Meta chips -->
            <div class="chips">
                <span class="chip"><i class="ri-calendar-line"></i><?php echo date('M d, Y', strtotime($ride['departure_date'])); ?></span>
                <span class="chip"><i class="ri-time-line"></i><?php echo date('H:i', strtotime($ride['departure_time'])); ?></span>
                <span class="chip"><i class="ri-group-line"></i><?php echo $ride['seats_booked']; ?> seat<?php echo $ride['seats_booked']>1?'s':''; ?></span>
                <span class="chip chip-price"><i class="ri-money-rupee-circle-line"></i>₹<?php echo number_format($ride['price']*$ride['seats_booked'],2); ?></span>
                <?php if(!empty($ride['vehicle_info'])): ?>
                <span class="chip"><i class="ri-car-line"></i><?php echo htmlspecialchars($ride['vehicle_info']); ?></span>
                <?php endif; ?>
            </div>

            <!-- Review / Action -->
            <div class="review-section">
                <?php if($isPast && $isCon): ?>
                    <?php if($hasRev): ?>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.35rem;">
                            <div style="display:flex;align-items:center;gap:.5rem;">
                                <div class="stars-row">
                                    <?php for($s=1;$s<=5;$s++) echo '<i class="ri-star-'.($s<=$ride['my_rating']?'fill':'line').'" style="color:'.($s<=$ride['my_rating']?'#F59E0B':'#E2E8F0').';"></i>'; ?>
                                </div>
                                <span style="font-size:.8rem;font-weight:700;color:#0F172A;"><?php echo $ride['my_rating']; ?>/5</span>
                            </div>
                            <a href="review.php?booking_id=<?php echo $ride['booking_id']; ?>&edit=1" class="btn-edit-rev"><i class="ri-edit-line"></i> Edit</a>
                        </div>
                        <?php if(!empty($ride['my_comment'])): ?>
                        <p class="review-comment">"<?php echo htmlspecialchars($ride['my_comment']); ?>"</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="review.php?booking_id=<?php echo $ride['booking_id']; ?>" class="btn-rate">
                            <i class="ri-star-line"></i> Rate &amp; Review this Ride
                        </a>
                    <?php endif; ?>
                <?php elseif(!$isPast && $isCon): ?>
                    <form action="cancel_booking.php" method="POST" onsubmit="return confirm('Cancel this booking?');">
                        <input type="hidden" name="booking_id" value="<?php echo $ride['booking_id']; ?>">
                        <button type="submit" class="btn-cancel-bk"><i class="ri-close-circle-line"></i> Cancel Booking</button>
                    </form>
                <?php elseif($ride['status']==='pending'): ?>
                    <span style="font-size:.82rem;color:#F59E0B;"><i class="ri-time-line"></i> Awaiting confirmation</span>
                <?php elseif($ride['status']==='cancelled'): ?>
                    <span style="font-size:.82rem;color:#EF4444;"><i class="ri-close-circle-line"></i> Booking was cancelled</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ── Published Rides ── -->
    <div class="tab-content" id="tab-published">
        <div class="sec-header">
            <h2><i class="ri-car-line" style="color:#10B981;"></i> Your Published Rides</h2>
            <span class="count-badge" style="background:#10B981;"><?php echo count($published_rides); ?></span>
        </div>

        <?php if(empty($published_rides)): ?>
        <div class="empty-state">
            <i class="ri-car-line"></i>
            <h3>No rides published yet</h3>
            <p>Share your ride and split travel costs with fellow passengers.</p>
            <a href="publishride.php" class="btn btn-primary" style="width:auto;padding:.75rem 2rem;display:inline-block;background:linear-gradient(135deg,#10B981,#059669);">Publish a Ride</a>
        </div>
        <?php else: ?>
        <div class="ride-cards-grid">
        <?php foreach($published_rides as $ride):
            $isPast = $ride['departure_date'] < date('Y-m-d');
        ?>
        <div class="pub-card">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:.8rem;">
                <div>
                    <div style="font-size:.7rem;color:#94A3B8;text-transform:uppercase;letter-spacing:.05em;font-weight:500;">Route</div>
                    <div style="font-weight:700;font-size:.97rem;color:#0F172A;margin-top:.1rem;">
                        <?php echo htmlspecialchars($ride['departure']); ?> <i class="ri-arrow-right-line" style="color:#CBD5E1;"></i> <?php echo htmlspecialchars($ride['destination']); ?>
                    </div>
                </div>
                <span class="tag" style="background:rgba(79,70,229,.1);color:#4F46E5;font-size:.9rem;">₹<?php echo $ride['price']; ?></span>
            </div>
            <div class="chips" style="margin-bottom:.9rem;">
                <span class="chip"><i class="ri-calendar-line"></i><?php echo date('M d, Y', strtotime($ride['departure_date'])); ?></span>
                <span class="chip"><i class="ri-time-line"></i><?php echo date('H:i', strtotime($ride['departure_time'])); ?></span>
                <span class="chip"><i class="ri-team-line"></i><?php echo $ride['seats']; ?> seats left</span>
            </div>
            <div style="display:flex;gap:.5rem;padding-top:.8rem;border-top:1px solid #F1F5F9;">
                <div class="pub-stat"><div class="val" style="color:#4F46E5;"><?php echo $ride['total_bookings']; ?></div><div class="lbl">Bookings</div></div>
                <div class="pub-stat"><div class="val" style="color:#10B981;"><?php echo $ride['seats_sold']; ?></div><div class="lbl">Seats Sold</div></div>
                <div class="pub-stat">
                    <div class="val" style="color:<?php echo $isPast?'#94A3B8':'#F59E0B'; ?>;"><?php echo $isPast?'Past':'Active'; ?></div>
                    <div class="lbl">Status</div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Driver Profile Modal (triggered from search.php) -->
<div class="modal-overlay" id="driverModal" onclick="closeModal(event)">
    <div class="modal-box">
        <button class="modal-close" onclick="document.getElementById('driverModal').classList.remove('open')"><i class="ri-close-line"></i></button>
        <div id="modalContent"><div style="text-align:center;padding:2rem;color:#94A3B8;"><i class="ri-loader-4-line" style="font-size:2rem;"></i></div></div>
    </div>
</div>

<a href="index.php" class="moving-car"><i class="ri-car-side-fill"></i></a>
<script>
function switchTab(tab, btn) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    btn.classList.add('active');
}
function closeModal(e) {
    if (e.target === document.getElementById('driverModal'))
        document.getElementById('driverModal').classList.remove('open');
}
</script>
<script src="js/script.js"></script>
</body>
</html>
