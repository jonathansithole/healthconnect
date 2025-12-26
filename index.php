<?php
session_start();
require 'db_connect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Prepare SQL to prevent SQL Injection
    $stmt = $conn->prepare("SELECT user_id, username, password_hash, role FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username); // Allow login by username or email
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify Password
        if (password_verify($password, $user['password_hash'])) {
            // SET SESSION VARIABLES
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role']; // <--- Role is set here

            // Redirect to dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User not found.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthConnectSA - Login</title>
    <style>
        /* [KEEP YOUR EXISTING CSS HERE] */
        /* Paste the CSS from your previous request here exactly as it was */
        
        /* Add this tiny bit for error messages */
        .error-msg {
            color: #e74c3c;
            background-color: #fadbd8;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 0.9rem;
        }
        
        /* CSS RESET & BASE */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; height: 100vh; width: 100vw; overflow: hidden; display: flex; }
        .left-panel { flex: 1.2; background: linear-gradient(135deg, #5fb611 0%, #4cae4f 100%); color: white; padding: 40px; display: flex; flex-direction: column; justify-content: space-between; position: relative; }
        .logo { font-size: 1.8rem; font-weight: bold; display: flex; align-items: center; gap: 10px; }
        .hero-content { text-align: left; margin-top: -40px; }
        .hero-content h1 { font-size: 3rem; margin-bottom: 15px; line-height: 1.1; }
        .hero-content p { font-size: 1.2rem; opacity: 0.9; max-width: 500px; margin-bottom: 40px; }
        .feature-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; max-width: 600px; }
        .feature-item { background: rgba(255, 255, 255, 0.15); padding: 15px; border-radius: 10px; display: flex; align-items: center; gap: 15px; backdrop-filter: blur(5px); transition: transform 0.2s ease; cursor: default; }
        .feature-item:hover { transform: translateY(-3px); background: rgba(255, 255, 255, 0.25); }
        .feature-item img { width: 35px; height: 35px; filter: brightness(0) invert(1); }
        .feature-text h4 { font-size: 0.95rem; margin-bottom: 2px; }
        .feature-text span { font-size: 0.75rem; opacity: 0.8; display: block; line-height: 1.2; }
        .footer-links { font-size: 0.8rem; opacity: 0.7; }
        .footer-links a { color: white; text-decoration: none; margin-right: 15px; }
        .right-panel { flex: 0.8; background-color: #ffffff; display: flex; align-items: center; justify-content: center; position: relative; }
        .login-wrapper { width: 100%; max-width: 380px; padding: 40px; }
        .login-wrapper h2 { font-size: 2rem; color: #333; margin-bottom: 30px; }
        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; font-size: 0.9rem; color: #666; margin-bottom: 8px; }
        .input-group input { width: 100%; padding: 12px 15px; border: 2px solid #eee; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s; }
        .input-group input:focus { border-color: #5fb611; outline: none; }
        .btn-login { width: 100%; padding: 14px; background-color: #5fb611; color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: bold; cursor: pointer; transition: background-color 0.3s; margin-bottom: 20px; }
        .btn-login:hover { background-color: #4cae4f; }
        .helper-links { text-align: center; font-size: 0.9rem; color: #666; line-height: 1.6; }
        .helper-links a { color: #5fb611; text-decoration: none; font-weight: 600; }
        .helper-links a:hover { text-decoration: underline; }
        @media (max-width: 900px) { body { flex-direction: column-reverse; height: auto; overflow-y: auto; } .left-panel, .right-panel { flex: none; width: 100%; padding: 30px; } .right-panel { min-height: 60vh; } }
    </style>
</head>
<body>

    <div class="left-panel">
        <div class="logo">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            HealthConnectSA
        </div>
        <div class="hero-content">
            <h1>Healthcare<br>Simpler. Faster.</h1>
            <p>Streamlining patient care through digital innovation. Log in to manage patients, medications, and tracking in real-time.</p>
            <div class="feature-grid">
                <div class="feature-item"><img src="img/registration.png" alt="Reg"><div class="feature-text"><h4>Registration</h4><span>Fast onboarding</span></div></div>
                <div class="feature-item"><img src="img/medication.png" alt="Meds"><div class="feature-text"><h4>Medication</h4><span>Smart scheduling</span></div></div>
                <div class="feature-item"><img src="img/tracking.png" alt="Track"><div class="feature-text"><h4>Tracking</h4><span>Real-time locations</span></div></div>
                <div class="feature-item"><img src="img/dashboard.png" alt="Dash"><div class="feature-text"><h4>Analytics</h4><span>Live Dashboard</span></div></div>
            </div>
        </div>
        <div class="footer-links">
            <a href="#">About Us</a> <a href="#">Contact Support</a> <span>&copy; 2024 HealthConnectSA</span>
        </div>
    </div>

    <div class="right-panel">
        <div class="login-wrapper">
            <h2>Welcome Back</h2>
            
            <?php if($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="index.php" method="post">
                <div class="input-group">
                    <label for="username">Username / Email</label>
                    <input type="text" id="username" name="username" placeholder="Enter your ID or Email" required>
                </div>
        
                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
        
                <button type="submit" class="btn-login">Log In</button>
            </form>

            <div class="helper-links">
                <p><a href="forgot_password.php">Forgot Password?</a></p>
                <p style="margin-top: 10px;">New staff member? <br><a href="signup.php">Create an Account</a></p>
            </div>
        </div>
    </div>

</body>
</html>