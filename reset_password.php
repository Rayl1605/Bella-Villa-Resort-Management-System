<?php
// reset_password.php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_pass = $_POST['new_password'];
    // This creates the secure, one-way cryptographic hash
    $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Secure Password Hasher</title>
    <style>
        body { font-family: sans-serif; padding: 50px; background: #f4efe9; }
        .box { background: white; padding: 30px; border-radius: 8px; max-width: 500px; margin: auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; }
        .result { background: #e6fffa; padding: 15px; word-break: break-all; border: 1px solid #b2f5ea; margin-top: 20px; font-family: monospace; }
        .warning { color: #c53030; font-size: 0.8rem; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Generate New Admin Hash</h2>
        <form method="POST">
            <input type="password" name="new_password" placeholder="Enter new password" required>
            <button type="submit" style="background:#2a3b2c; color:white; padding:10px 20px; border:none; cursor:pointer;">Generate Hash</button>
        </form>

        <?php if (isset($hashed_pass)): ?>
            <div class="result">
                <strong>Your New Hash:</strong><br>
                <?php echo $hashed_pass; ?>
            </div>
            <p class="warning"><strong>IMPORTANT:</strong> Copy this string and replace the <code>\$admin_pass_hash</code> value in your <code>admin.php</code>. Then, delete this <code>reset_password.php</code> file immediately!</p>
        <?php endif; ?>
    </div>
</body>
</html>