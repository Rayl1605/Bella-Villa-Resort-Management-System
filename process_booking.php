<?php
// process_booking.php

// Include your database connection file
require_once 'db.php';

// Check if the form was actually submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Retrieve the data sent from the HTML form
    $checkin = $_POST['checkin'];
    $checkout = $_POST['checkout'];
    $children = $_POST['children'];
    $adults = $_POST['adult']; 
    $guest_name = $_POST['name'];
    $guest_email = $_POST['email'];

    try {
        // Prepare the SQL statement using placeholders (:name) for security
        $sql = "INSERT INTO bookings (checkin, checkout, children, adults, guest_name, guest_email) 
                VALUES (:checkin, :checkout, :children, :adults, :guest_name, :guest_email)";
        
        $stmt = $pdo->prepare($sql);
        
        // Bind the form data to the SQL placeholders
        $stmt->bindParam(':checkin', $checkin);
        $stmt->bindParam(':checkout', $checkout);
        $stmt->bindParam(':children', $children);
        $stmt->bindParam(':adults', $adults);
        $stmt->bindParam(':guest_name', $guest_name);
        $stmt->bindParam(':guest_email', $guest_email);
        
        // Execute the query to save it to the database
        $stmt->execute();
        
        // Redirect the user back to the booking page and trigger the success message
        header("Location: book.html?status=success");
        exit();
        
    } catch(PDOException $e) {
        // If something goes wrong, show the error
        die("ERROR: Could not execute query. " . $e->getMessage());
    }
} else {
    // If someone tries to visit this PHP file directly, redirect them away
    header("Location: book.html");
    exit();
}
?>