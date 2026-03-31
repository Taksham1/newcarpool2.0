<?php
require 'includes/db.php';
header('Content-Type: application/json');

$driver_id = isset($_GET['driver_id']) ? (int)$_GET['driver_id'] : 0;
if (!$driver_id) { echo json_encode(['error' => 'Invalid']); exit(); }

$driver = $conn->query("SELECT id, name, email, COALESCE(vehicle_info,'') as vehicle_info FROM users WHERE id = $driver_id")->fetch_assoc();
if (!$driver) { echo json_encode(['error' => 'Not found']); exit(); }

$stats = $conn->query("SELECT ROUND(AVG(rating),1) as avg_rating, COUNT(*) as total FROM reviews WHERE driver_id = $driver_id")->fetch_assoc();

$rr = $conn->query("
    SELECT rv.rating, rv.comment, rv.created_at, u.name as reviewer_name
    FROM reviews rv
    JOIN users u ON rv.reviewer_id = u.id
    WHERE rv.driver_id = $driver_id
    ORDER BY rv.created_at DESC LIMIT 3
");
$reviews = [];
while ($r = $rr->fetch_assoc()) $reviews[] = $r;

echo json_encode([
    'driver'         => $driver,
    'avg_rating'     => $stats['avg_rating'] ?? 0,
    'total_reviews'  => (int)($stats['total'] ?? 0),
    'recent_reviews' => $reviews
]);
?>
