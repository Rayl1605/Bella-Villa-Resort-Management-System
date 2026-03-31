<?php
// get_bookings.php
require_once 'db.php';

// We only want to show 'Confirmed' dates as "booked" on the calendar
$stmt = $pdo->query("SELECT guest_name as title, checkin as start, checkout as end FROM bookings WHERE status = 'Confirmed'");
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Send data to the calendar
header('Content-Type: application/json');
echo json_encode($events);
?>