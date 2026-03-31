<?php
// Run this ONCE to add the reviews table to the database
require 'includes/db.php';

$sql = "CREATE TABLE IF NOT EXISTS reviews (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    booking_id INT(11) NOT NULL UNIQUE,
    reviewer_id INT(11) NOT NULL,
    driver_id INT(11) NOT NULL,
    ride_id INT(11) NOT NULL,
    rating INT(1) NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ride_id) REFERENCES rides(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "<p style='color:green; font-family:sans-serif;'>✅ Reviews table created successfully! You can delete this file now.</p>";
} else {
    echo "<p style='color:red; font-family:sans-serif;'>❌ Error: " . $conn->error . "</p>";
}

$conn->close();
?>
