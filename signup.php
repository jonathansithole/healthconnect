<?php
require 'db_connect.php';
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Image Handling
   // Image Handling
    $target_dir = "uploads/";
    $profile_pic = "img/profile-placeholder.png"; // Default image path

    // 1. AUTOMATICALLY CREATE FOLDER IF MISSING
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if ($password !== $confirm_password) {
        $msg = "Passwords do not match!";
    } else {
        // 2. Check if Webcam Image exists
        if (!empty($_POST['webcam_image'])) {
            $data = $_POST['webcam_image'];
            
            // Remove header "data:image/png;base64," if present
            if (strpos($data, 'base64') !== false) {
                list($type, $data) = explode(';', $data);
                list(, $data)      = explode(',', $data);
            }
            
            $data = base64_decode($data);
            $filename = "user_" . time() . ".png";
            
            // Save file
            if (file_put_contents($target_dir . $filename, $data)) {
                $profile_pic = $target_dir . $filename;
            } else {
                $msg = "Error saving webcam image. Check folder permissions.";
            }
        } 
        // 3. Check if File Upload exists
        elseif (!empty($_FILES["file_upload"]["name"])) {
            $filename = "user_" . time() . "_" . basename($_FILES["file_upload"]["name"]);
            $target_file = $target_dir . $filename;
            if(move_uploaded_file($_FILES["file_upload"]["tmp_name"], $target_file)) {
                $profile_pic = $target_file;
            }
        }
    }

    if ($password !== $confirm_password) {
        $msg = "Passwords do not match!";
    } else {
        // 1. Check if Webcam Image exists
        if (!empty($_POST['webcam_image'])) {
            $data = $_POST['webcam_image'];
            // Remove header "data:image/png;base64,"
            list($type, $data) = explode(';', $data);
            list(, $data)      = explode(',', $data);
            $data = base64_decode($data);
            $filename = "user_" . time() . ".png";
            file_put_contents($target_dir . $filename, $data);
            $profile_pic = $target_dir . $filename;
        } 
        // 2. Check if File Upload exists
        elseif (!empty($_FILES["file_upload"]["name"])) {
            $filename = "user_" . time() . "_" . basename($_FILES["file_upload"]["name"]);
            $target_file = $target_dir . $filename;
            if(move_uploaded_file($_FILES["file_upload"]["tmp_name"], $target_file)) {
                $profile_pic = $target_file;
            }
        }

        // Check if user exists
        $check = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $msg = "Error: Username or Email already exists.";
        } else {
            // Hash and Insert
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, role, profile_pic) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $email, $hashed_password, $role, $profile_pic);

            if ($stmt->execute()) {
                header("Location: index.php");
                exit();
            } else {
                $msg = "Database Error: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>HealthConnectSA - Sign Up</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 450px; }
        h2 { text-align: center; color: #333; margin-top: 0; }
        input, select { width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;}
        button { width: 100%; padding: 12px; background: #5fb611; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; margin-top: 15px; }
        button:hover { background: #4cae4f; }
        .link { text-align: center; margin-top: 15px; font-size: 0.9rem; }
        .alert { color: red; text-align: center; margin-bottom: 10px; }
        
        /* Camera/Upload Tabs */
        .photo-options { display: flex; gap: 10px; margin-bottom: 10px; }
        .photo-btn { flex: 1; background: #eee; color: #333; padding: 8px; text-align: center; cursor: pointer; border-radius: 4px; }
        .photo-btn.active { background: #5fb611; color: white; }
        
        #camera-section, #upload-section { display: none; text-align: center; margin-bottom: 15px; border: 1px dashed #ccc; padding: 10px; }
        video, canvas { width: 100%; max-width: 200px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Create Account</h2>
        <?php if($msg) echo "<p class='alert'>$msg</p>"; ?>
        
        <form action="" method="post" enctype="multipart/form-data">
            
            <!-- Photo Selection -->
            <label>Profile Picture</label>
            <div class="photo-options">
                <div class="photo-btn" onclick="showOption('upload')">Upload File</div>
                <div class="photo-btn" onclick="showOption('camera')">Use Camera</div>
            </div>

            <div id="upload-section">
                <input type="file" name="file_upload" accept="image/*">
            </div>

            <div id="camera-section">
                <video id="video" autoplay></video>
                <button type="button" id="snap" style="margin-top:5px; background:#333;">Capture Photo</button>
                <canvas id="canvas" style="display:none;"></canvas>
                <input type="hidden" name="webcam_image" id="webcam_image">
                <p id="cam-status" style="font-size:0.8rem; color:green; display:none;">Photo Captured!</p>
            </div>

            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email Address" required>
            
            <select name="role">
                <option value="Nurse">Nurse</option>
                <option value="Doctor">Doctor</option>
                <option value="Receptionist">Receptionist</option>
                <option value="Admin">Admin</option>
            </select>

            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>

            <button type="submit">Register</button>
        </form>
        <div class="link">
            Already have an account? <a href="index.php" style="color: #5fb611;">Log In</a>
        </div>
    </div>

    <script>
        // Tab Logic
        function showOption(type) {
            document.getElementById('upload-section').style.display = type === 'upload' ? 'block' : 'none';
            document.getElementById('camera-section').style.display = type === 'camera' ? 'block' : 'none';
            if(type === 'camera') startCamera();
        }

        // Camera Logic
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const snap = document.getElementById('snap');
        const hiddenInput = document.getElementById('webcam_image');

        function startCamera() {
            navigator.mediaDevices.getUserMedia({ video: true })
            .then(stream => { video.srcObject = stream; })
            .catch(err => { console.log("Camera Error: " + err); });
        }

        snap.addEventListener("click", function() {
            const context = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, video.videoWidth, video.videoHeight);
            
            // Convert to Base64
            const dataURL = canvas.toDataURL('image/png');
            hiddenInput.value = dataURL;
            
            // UI Feedback
            video.style.display = 'none';
            canvas.style.display = 'block';
            document.getElementById('cam-status').style.display = 'block';
        });
        
        // Show upload by default
        showOption('upload');
    </script>
</body>
</html>