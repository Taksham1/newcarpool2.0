<?php
require 'includes/db.php';

$email = 'admin@gmail.com';
$password = password_hash('admin@123', PASSWORD_DEFAULT);

$check = $conn->query("SELECT * FROM users WHERE email='$email'");

if ($check->num_rows == 0) {
    // Insert admin user
    $sql = "INSERT INTO users (name, email, password, role, is_verified) VALUES ('System Admin', '$email', '$password', 'admin', 1)";
    if ($conn->query($sql) === TRUE) {
        echo "Admin successfully seeded.";
    } else {
        echo "Error: " . $conn->error;
    }
} else {
    // Update existing to admin if necessary
    $conn->query("UPDATE users SET role='admin', is_verified=1, password='$password' WHERE email='$email'");
    echo "Admin updated.";
}
?>
