<?php
session_start(); // Required to check the session and CSRF token

// --- 1. SECURITY CHECK ---
// Prevent anyone from accessing this file directly via URL without being logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    die("Access Denied: Please login first.");
}

// Prevent CSRF attacks by validating the unique token from admin.php
if (!isset($_GET['token']) || $_GET['token'] !== $_SESSION['csrf_token']) {
    die("Security Error: Invalid Request Token.");
}

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Include Dompdf
require_once 'dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

require 'db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // --- 2. SECURE FETCH (Prepared Statement) ---
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->execute([$id]);
    $booking = $stmt->fetch();

    if ($booking) {
        // Calculation Logic
        $nightly_rate = 150;
        $date1 = new DateTime($booking['checkin']);
        $date2 = new DateTime($booking['checkout']);
        $nights = $date1->diff($date2)->days ?: 1;
        $total = $nights * $nightly_rate;

        // Update Database Status
        $update = $pdo->prepare("UPDATE bookings SET status = 'Confirmed' WHERE id = ?");
        $update->execute([$id]);

        // --- 3. GENERATE PDF RECEIPT ---
        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $dompdf = new Dompdf($options);

        // PDF Styling (Simplified for PDF Engine)
        $html = "
        <div style='padding:40px; font-family:sans-serif;'>
            <h1 style='color:#2a3b2c; border-bottom:2px solid #c4a77d; padding-bottom:10px;'>BELLA VILLA RESORT</h1>
            <p style='font-size:1.2rem;'><strong>Booking Confirmation & Receipt</strong></p>
            <p><strong>Receipt Number:</strong> #BV-{$booking['id']}</p>
            <hr>
            <p><strong>Guest Name:</strong> " . htmlspecialchars($booking['guest_name']) . "</p>
            <p><strong>Stay:</strong> " . date('M j, Y', strtotime($booking['checkin'])) . " to " . date('M j, Y', strtotime($booking['checkout'])) . "</p>
            
            <table style='width:100%; margin-top:30px; border-collapse:collapse;'>
                <tr style='background:#f4efe9;'>
                    <th style='text-align:left; padding:12px; border:1px solid #ddd;'>Description</th>
                    <th style='text-align:right; padding:12px; border:1px solid #ddd;'>Total</th>
                </tr>
                <tr>
                    <td style='padding:12px; border:1px solid #ddd;'>Accommodation Fee ({$nights} Nights)</td>
                    <td style='text-align:right; padding:12px; border:1px solid #ddd;'>\$" . number_format($total, 2) . "</td>
                </tr>
                <tr style='font-weight:bold; font-size:1.2rem;'>
                    <td style='padding:12px; text-align:right;'>Grand Total (Paid)</td>
                    <td style='padding:12px; text-align:right; color:#2a3b2c;'>\$" . number_format($total, 2) . "</td>
                </tr>
            </table>
            <p style='margin-top:50px; text-align:center; color:#777; font-size:12px;'>Thank you for your business! We look forward to your arrival.</p>
        </div>";

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $pdf_content = $dompdf->output();

        // --- 4. SEND BRANDED EMAIL ---
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'villanibella1@gmail.com'; 
            $mail->Password   = 'xapw dcqp obno dbua';   
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('reservations@bellavilla.com', 'Bella Villa Resort');
            $mail->addAddress($booking['guest_email'], $booking['guest_name']);
            
            // Attach PDF
            $mail->addStringAttachment($pdf_content, "BellaVilla_Receipt_{$id}.pdf");

            $mail->isHTML(true);
            $mail->Subject = 'Stay Confirmed - Bella Villa Resort (#' . $id . ')';
            
            // Branded HTML Body
            $mail->Body = "
            <div style='background-color:#f4efe9; padding:30px; font-family:Arial, sans-serif;'>
                <div style='max-width:600px; margin:0 auto; background:white; border-radius:10px; overflow:hidden;'>
                    <div style='background:#2a3b2c; color:#c4a77d; padding:20px; text-align:center;'>
                        <h1 style='margin:0;'>BELLA VILLA</h1>
                    </div>
                    <div style='padding:30px;'>
                        <h2 style='color:#2a3b2c;'>Hello " . htmlspecialchars($booking['guest_name']) . "!</h2>
                        <p>We are excited to confirm your reservation. Your digital receipt is attached to this email as a PDF.</p>
                        <div style='background:#f9f8f6; padding:15px; border-radius:5px; margin:20px 0;'>
                            <p><strong>Check-in:</strong> " . date('M j, Y', strtotime($booking['checkin'])) . "</p>
                            <p><strong>Check-out:</strong> " . date('M j, Y', strtotime($booking['checkout'])) . "</p>
                        </div>
                        <p>If you have any questions, feel free to reply to this email.</p>
                    </div>
                    <div style='background:#eee; padding:15px; text-align:center; font-size:12px; color:#888;'>
                        &copy; 2026 Bella Villa Resort. All rights reserved.
                    </div>
                </div>
            </div>";

            $mail->send();
        } catch (Exception $e) {
            // Error handling could be logged here
        }
    }
}

header("Location: admin.php?status=confirmed");
exit();