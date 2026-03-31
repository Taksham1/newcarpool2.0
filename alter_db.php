<?php
require 'includes/db.php';

// Add the new columns
$conn->query("ALTER TABLE users ADD COLUMN otp VARCHAR(10) DEFAULT NULL");
$conn->query("ALTER TABLE users ADD COLUMN is_verified TINYINT(1) DEFAULT 0");

echo "Database altered for OTP feature.";
?>
