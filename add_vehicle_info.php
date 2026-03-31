<?php
require 'includes/db.php';
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS vehicle_info VARCHAR(255) DEFAULT NULL");
echo "<p style='color:green;font-family:sans-serif;'>✅ vehicle_info column added (or already existed). You can delete this file.</p>";
$conn->close();
?>
