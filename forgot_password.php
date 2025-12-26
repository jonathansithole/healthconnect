<?php
require 'db_connect.php';
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // In a real app, send an email. For this demo, we just allow reset if email exists.
    $email = $_POST['email'];
    $new_pass = $_POST['new_password'];
    
    $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
        $update->bind_param("ss", $hashed, $email);
        $update->execute();
        $msg = "<span style='color:green'>Password updated! <a href='index.php'>Login here</a></span>";
    } else {
        $msg = "Email address not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Reset Password</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background: white; padding: 40px; border-radius: 10px; width: 350px; text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        button { width: 100%; padding: 12px; background: #5fb611; color: white; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reset Password</h2>
        <?php if($msg) echo "<p style='color:red'>$msg</p>"; ?>
        <form action="" method="post">
            <input type="email" name="email" placeholder="Enter your registered email" required>
            <input type="password" name="new_password" placeholder="Enter new password" required>
            <button type="submit">Reset Password</button>
        </form>
        <p><a href="index.php" style="color:#5fb611; text-decoration:none;">Back to Login</a></p>
    </div>
</body>
</html>