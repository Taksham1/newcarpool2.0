<?php
session_start();
require 'includes/db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $booking_id = (int)$_POST['booking_id'];

    // Fetch booking details including the tied ride and driver info
    $sql = "SELECT b.id, b.ride_id, b.seats_booked, b.status, 
                   r.user_id as driver_id, r.departure, r.destination, r.departure_date, r.departure_time,
                   u.name as driver_name, u.email as driver_email 
            FROM bookings b 
            JOIN rides r ON b.ride_id = r.id 
            JOIN users u ON r.user_id = u.id 
            WHERE b.id = $booking_id AND b.user_id = $user_id AND b.status = 'confirmed'";
            
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        $ride_id = $booking['ride_id'];
        $seats_to_restore = $booking['seats_booked'];

        // Fetch passenger info
        $pass_res = $conn->query("SELECT name, email FROM users WHERE id = $user_id");
        $passenger = $pass_res->fetch_assoc();
        $pass_name = $passenger['name'];
        $pass_email = $passenger['email'];

        $conn->begin_transaction();
        try {
            // Restore seats on the ride
            $conn->query("UPDATE rides SET seats = seats + $seats_to_restore WHERE id = $ride_id");
            
            // Mark booking as cancelled
            $conn->query("UPDATE bookings SET status = 'cancelled' WHERE id = $booking_id");
            
            $conn->commit();
            
            // --- SEND CANCELLATION EMAILS ---
            try {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'carpoolingsystem26@gmail.com';
                $mail->Password   = 'ecfbsxtjajulqtpu'; 
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;
                $mail->setFrom('carpoolingsystem26@gmail.com', 'NewCarpool 2.0');
                $mail->isHTML(true);

                // 1. Email to Passenger
                $mail->addAddress($pass_email, $pass_name);
                $mail->Subject = 'Ride Cancellation Confirmed - NewCarpool 2.0';
                $mail->Body    = "
                    <h2>Booking Cancelled</h2>
                    <p>Hi $pass_name,</p>
                    <p>You have successfully cancelled your booking ($seats_to_restore seats) for the following ride:</p>
                    <ul>
                        <li><strong>Route:</strong> {$booking['departure']} &rarr; {$booking['destination']}</li>
                        <li><strong>Date & Time:</strong> {$booking['departure_date']} at {$booking['departure_time']}</li>
                        <li><strong>Driver:</strong> {$booking['driver_name']}</li>
                    </ul>
                    <p>If you'd like to book a different ride, please visit NewCarpool 2.0.</p>
                ";
                $mail->send();

                // 2. Email to Driver
                $mail->clearAddresses();
                $mail->addAddress($booking['driver_email'], $booking['driver_name']);
                $mail->Subject = 'Passenger Cancelled Booking - NewCarpool 2.0';
                $mail->Body    = "
                    <h2>A passenger cancelled their booking</h2>
                    <p>Hi {$booking['driver_name']},</p>
                    <p>The passenger <strong>$pass_name</strong> ($pass_email) has cancelled their booking for $seats_to_restore seat(s) on your upcoming ride.</p>
                    <ul>
                        <li><strong>Route:</strong> {$booking['departure']} &rarr; {$booking['destination']}</li>
                        <li><strong>Date & Time:</strong> {$booking['departure_date']} at {$booking['departure_time']}</li>
                    </ul>
                    <p>The $seats_to_restore seat(s) have been successfully restored and put back up for availability on your ride.</p>
                ";
                $mail->send();

            } catch (Exception $e) {
                // Email failed, but logic succeeded. Ignore failure.
            }

            echo "<script>alert('Booking cancelled successfully.'); window.location.href='dashboard.php';</script>";
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Error processing cancellation.'); window.location.href='dashboard.php';</script>";
        }
    } else {
        echo "<script>alert('Invalid booking or already cancelled.'); window.location.href='dashboard.php';</script>";
    }
} else {
    header("Location: dashboard.php");
}
?>
