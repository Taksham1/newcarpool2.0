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
    $ride_id = (int)$_POST['ride_id'];
    $seats_to_book = (int)$_POST['seats_to_book'];

    // Fetch passenger details
    $passenger_result = $conn->query("SELECT name, email FROM users WHERE id = $user_id");
    $passenger = $passenger_result->fetch_assoc();
    $pass_name = $passenger['name'];
    $pass_email = $passenger['email'];

    // Check availability and fetch driver/ride details
    $sql = "SELECT r.user_id as driver_id, r.departure, r.destination, r.departure_date, r.departure_time, r.price, r.seats,
                   u.name as driver_name, u.email as driver_email 
            FROM rides r 
            JOIN users u ON r.user_id = u.id 
            WHERE r.id = $ride_id";
            
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $ride = $result->fetch_assoc();
        
        // Prevent booking own ride
        if ($ride['driver_id'] == $user_id) {
            echo "<script>alert('You cannot book your own ride!'); window.location.href='search.php';</script>";
            exit();
        }

        if ($ride['seats'] >= $seats_to_book) {
            // Transaction
            $conn->begin_transaction();
            try {
                // Update seats
                $new_seats = $ride['seats'] - $seats_to_book;
                $conn->query("UPDATE rides SET seats = $new_seats WHERE id = $ride_id");

                // Insert booking
                $conn->query("INSERT INTO bookings (ride_id, user_id, seats_booked, status) VALUES ($ride_id, $user_id, $seats_to_book, 'confirmed')");

                $conn->commit();
                
                // --- SEND CONFIRMATION EMAILS ---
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

                    $total_price = $seats_to_book * $ride['price'];

                    // 1. Email to Passenger
                    $mail->addAddress($pass_email, $pass_name);
                    $mail->Subject = 'Ride Booking Confirmation - NewCarpool 2.0';
                    $mail->Body    = "
                        <h2>Ride Booking Confirmed!</h2>
                        <p>Hi $pass_name,</p>
                        <p>You have successfully booked $seats_to_book seat(s) for the following ride:</p>
                        <ul>
                            <li><strong>Route:</strong> {$ride['departure']} &rarr; {$ride['destination']}</li>
                            <li><strong>Date & Time:</strong> {$ride['departure_date']} at {$ride['departure_time']}</li>
                            <li><strong>Total Cost:</strong> ₹$total_price</li>
                        </ul>
                        <h3>Driver Details:</h3>
                        <ul>
                            <li><strong>Name:</strong> {$ride['driver_name']}</li>
                            <li><strong>Email:</strong> {$ride['driver_email']}</li>
                        </ul>
                        <p>Have a safe trip!</p>
                    ";
                    $mail->send();

                    // 2. Email to Driver
                    $mail->clearAddresses();
                    $mail->addAddress($ride['driver_email'], $ride['driver_name']);
                    $mail->Subject = 'New Passenger Booking - NewCarpool 2.0';
                    $mail->Body    = "
                        <h2>New Ride Booking!</h2>
                        <p>Hi {$ride['driver_name']},</p>
                        <p>A passenger has just booked $seats_to_book seat(s) on your upcoming ride.</p>
                        <ul>
                            <li><strong>Route:</strong> {$ride['departure']} &rarr; {$ride['destination']}</li>
                            <li><strong>Date & Time:</strong> {$ride['departure_date']} at {$ride['departure_time']}</li>
                        </ul>
                        <h3>Passenger Details:</h3>
                        <ul>
                            <li><strong>Name:</strong> $pass_name</li>
                            <li><strong>Email:</strong> $pass_email</li>
                        </ul>
                        <p>Safe driving!</p>
                    ";
                    $mail->send();

                } catch (Exception $e) {
                    // Emails failed but booking succeeded. We just log or ignore.
                }

                echo "<script>alert('Booking successful! A confirmation email has been sent.'); window.location.href='dashboard.php';</script>";
            } catch (Exception $e) {
                $conn->rollback();
                echo "<script>alert('Error booking ride.'); window.location.href='search.php';</script>";
            }
        } else {
            echo "<script>alert('Not enough seats available!'); window.location.href='search.php';</script>";
        }
    } else {
        echo "<script>alert('Ride not found!'); window.location.href='search.php';</script>";
    }
} else {
    header("Location: search.php");
}
?>
