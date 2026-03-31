<?php
session_start();
require_once 'db.php';

// --- SECURITY SETTINGS ---
$admin_user = "admin";
$admin_pass_hash = '$2y$10$A4QfpLnnpKHxL6dogYL0SuDLq6JrFGfzVTf3WOVd4bH72dvk.6cNe'; // Hash for "12345"
$max_attempts = 3;
$lockout_minutes = 15;
$nightly_rate = 150; 

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- HELPER FUNCTION ---
function calculateStay($checkin, $checkout, $rate) {
    $date1 = new DateTime($checkin);
    $date2 = new DateTime($checkout);
    $interval = $date1->diff($date2);
    $nights = $interval->days ?: 1;
    return ['nights' => $nights, 'total' => $nights * $rate];
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit();
}

// --- LOGIN LOGIC ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $stmt = $pdo->query("SELECT failed_attempts, lockout_time FROM admins_meta WHERE id = 1");
    $meta = $stmt->fetch();
    
    $is_locked = false;
    if ($meta['lockout_time'] && strtotime($meta['lockout_time']) > time()) {
        $wait = ceil((strtotime($meta['lockout_time']) - time()) / 60);
        $error = "Too many attempts. Locked for $wait more minutes.";
        $is_locked = true;
    }

    if (!$is_locked) {
        if ($_POST['username'] === $admin_user && password_verify($_POST['password'], $admin_pass_hash)) {
            $_SESSION['logged_in'] = true;
            $pdo->query("UPDATE admins_meta SET failed_attempts = 0, lockout_time = NULL WHERE id = 1");
        } else {
            $new_attempts = $meta['failed_attempts'] + 1;
            if ($new_attempts >= $max_attempts) {
                $lock_until = date('Y-m-d H:i:s', strtotime("+$lockout_minutes minutes"));
                $pdo->prepare("UPDATE admins_meta SET failed_attempts = ?, lockout_time = ? WHERE id = 1")->execute([$new_attempts, $lock_until]);
                $error = "Account locked for $lockout_minutes minutes.";
            } else {
                $pdo->prepare("UPDATE admins_meta SET failed_attempts = ? WHERE id = 1")->execute([$new_attempts]);
                $error = "Invalid credentials. " . ($max_attempts - $new_attempts) . " attempts remaining.";
            }
        }
    }
}

// Fetch Bookings
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $stmt = $pdo->query("SELECT * FROM bookings ORDER BY booking_date DESC");
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bella Villa</title>
    
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Montserrat', sans-serif; }
        body { background-color: #f4efe9; color: #333; display: flex; flex-direction: column; min-height: 100vh; }
        
        /* Navigation */
        .admin-header { background: #2a3b2c; color: white; padding: 1.5rem 5%; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .admin-header h2 { font-weight: 400; letter-spacing: 1px; font-size: 1.2rem; }
        .admin-header a { color: #c4a77d; text-decoration: none; font-weight: 500; font-size: 0.9rem; border: 1px solid #c4a77d; padding: 8px 15px; border-radius: 4px; transition: 0.3s; }
        .admin-header a:hover { background: #c4a77d; color: #2a3b2c; }
        
        /* Layout */
        .main-content { display: grid; grid-template-columns: 350px 1fr; gap: 2rem; padding: 2rem 3%; flex: 1; }
        .calendar-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); height: fit-content; position: sticky; top: 100px; }
        #calendar { font-size: 0.8rem; }
        
        /* Table Container */
        .dashboard-container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .dashboard-container h2 { margin-bottom: 1.5rem; color: #2a3b2c; font-size: 1.4rem; display: flex; justify-content: space-between; align-items: center; }
        
        /* Notifications */
        .alert { padding: 12px; margin-bottom: 20px; border-radius: 4px; font-size: 0.85rem; text-align: center; }
        .alert-success { background: #e6fffa; color: #2c7a7b; border: 1px solid #b2f5ea; }
        .alert-danger { background: #fff5f5; color: #c53030; border: 1px solid #feb2b2; }

        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background-color: #f9f8f6; color: #4a5d4e; text-transform: uppercase; font-size: 0.7rem; letter-spacing: 1px; }
        
        /* Badges */
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 0.65rem; font-weight: 600; text-transform: uppercase; }
        .status-pending { background: #fff4e5; color: #b7791f; }
        .status-confirmed { background: #e6fffa; color: #2c7a7b; }
        
        /* Buttons */
        .action-btn { padding: 7px 12px; border-radius: 4px; text-decoration: none; font-size: 0.7rem; font-weight: 600; margin-right: 5px; transition: 0.3s; display: inline-block; }
        .confirm-btn { border: 1px solid #2c7a7b; color: #2c7a7b; }
        .confirm-btn:hover { background: #2c7a7b; color: white; }
        .delete-btn { border: 1px solid #e53e3e; color: #e53e3e; }
        .delete-btn:hover { background: #e53e3e; color: white; }
        
        .price-text { font-weight: 600; color: #2a3b2c; font-size: 0.95rem; }
        .nights-label { font-size: 0.65rem; color: #888; display: block; margin-top: 2px; }

        .login-container { max-width: 400px; margin: 15vh auto; background: white; padding: 3rem; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-top: 5px solid #2a3b2c; }
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; font-size: 0.8rem; margin-bottom: 5px; color: #666; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; outline: none; transition: 0.3s; }
        .form-group input:focus { border-color: #2a3b2c; }
        .btn-login { width: 100%; padding: 15px; background: #2a3b2c; color: white; border: none; cursor: pointer; text-transform: uppercase; letter-spacing: 1px; border-radius: 4px; font-weight: 600; }
    </style>
</head>
<body>

    <?php if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true): ?>
        <div class="login-container">
            <h1 style="text-align:center; color: #2a3b2c; margin-bottom:10px;">BELLA VILLA</h1>
            <p style="text-align:center; color:#888; font-size:0.8rem; margin-bottom:25px;">Management Portal</p>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="login" class="btn-login">Secure Login</button>
            </form>
        </div>

    <?php else: ?>
        <div class="admin-header">
            <h2>BELLA VILLA Control Panel</h2>
            <a href="?logout=true">Logout Session</a>
        </div>

        <div class="main-content">
            <div class="calendar-section">
                <h3 style="margin-bottom:15px; font-size:0.9rem; color:#2a3b2c; text-transform:uppercase; letter-spacing:1px;">Live Availability</h3>
                <div id='calendar'></div>
            </div>

            <div class="dashboard-container">
                <h2>
                    Recent Reservations
                    <span style="font-size: 0.8rem; font-weight: normal; color: #888;"><?php echo count($bookings); ?> total</span>
                </h2>

                <?php if(isset($_GET['status']) && $_GET['status'] == 'confirmed'): ?>
                    <div class="alert alert-success">✓ Booking confirmed. Receipt and PDF have been sent to the guest.</div>
                <?php endif; ?>
                <?php if(isset($_GET['status']) && $_GET['status'] == 'deleted'): ?>
                    <div class="alert alert-danger">✕ Reservation has been removed from the system.</div>
                <?php endif; ?>
                
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Guest Details</th>
                                <th>Stay Dates</th>
                                <th>Total Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($bookings) > 0): ?>
                                <?php foreach ($bookings as $booking): 
                                    $statusClass = ($booking['status'] == 'Confirmed') ? 'status-confirmed' : 'status-pending';
                                    $stayData = calculateStay($booking['checkin'], $booking['checkout'], $nightly_rate);
                                ?>
                                    <tr>
                                        <td>
                                            <strong style="color:#2a3b2c;"><?php echo htmlspecialchars($booking['guest_name']); ?></strong>
                                            <small style="display:block; color:#888; font-size:0.7rem;"><?php echo htmlspecialchars($booking['guest_email']); ?></small>
                                        </td>
                                        <td>
                                            <span style="font-size:0.9rem;"><?php echo date('M j', strtotime($booking['checkin'])); ?> - <?php echo date('M j', strtotime($booking['checkout'])); ?></span>
                                            <span class="nights-label"><?php echo $stayData['nights']; ?> Night(s)</span>
                                        </td>
                                        <td class="price-text">$<?php echo number_format($stayData['total'], 2); ?></td>
                                        <td><span class="badge <?php echo $statusClass; ?>"><?php echo $booking['status']; ?></span></td>
                                        <td style="white-space:nowrap;">
                                            <?php if ($booking['status'] !== 'Confirmed'): ?>
                                                <a href="confirm_booking.php?id=<?php echo $booking['id']; ?>&token=<?php echo $_SESSION['csrf_token']; ?>" class="action-btn confirm-btn">Confirm</a>
                                            <?php endif; ?>
                                            <a href="delete_booking.php?id=<?php echo $booking['id']; ?>&token=<?php echo $_SESSION['csrf_token']; ?>" class="action-btn delete-btn" onclick="return confirm('Permanently delete this reservation?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align:center; padding:3rem; color:#888;">No reservations found in the database.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var calendarEl = document.getElementById('calendar');
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    height: 'auto',
                    events: 'get_bookings.php',
                    eventColor: '#2a3b2c',
                    headerToolbar: { left: 'prev,next', center: 'title', right: '' }
                });
                calendar.render();
            });
        </script>
    <?php endif; ?>

</body>
</html>