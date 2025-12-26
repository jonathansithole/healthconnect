<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get Role for display
$user_role = $_SESSION['role']; 
$user_name = $_SESSION['username'];

// Initialize variables
$patient_id = isset($_GET['patient_id']) ? $_GET['patient_id'] : '';
$heart_rate = $blood_pressure_systolic = $blood_pressure_diastolic = $temperature = $oxygen_saturation = '';
$message = '';
$msg_type = ''; // 'success' or 'error'

// 1. HANDLE FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $patient_id = $_POST['patient_id'];
    $heart_rate = $_POST['heart_rate'];
    $blood_pressure_systolic = $_POST['blood_pressure_systolic'];
    $blood_pressure_diastolic = $_POST['blood_pressure_diastolic'];
    $temperature = $_POST['temperature'];
    $oxygen_saturation = $_POST['oxygen_saturation'];

    // Fix: Updated bind_param types (i=int, d=double/decimal) -> iiiidd
    // Fix: Updated table name to 'vitalsigns' to match SQL dump
    $stmt = $conn->prepare("INSERT INTO vitalsigns (patient_id, heart_rate, blood_pressure_systolic, blood_pressure_diastolic, temperature, oxygen_saturation) VALUES (?, ?, ?, ?, ?, ?)");
    
    if ($stmt) {
        $stmt->bind_param("iiiidd", $patient_id, $heart_rate, $blood_pressure_systolic, $blood_pressure_diastolic, $temperature, $oxygen_saturation);

        if ($stmt->execute()) {
            $message = "Vital signs recorded successfully!";
            $msg_type = 'success';
            // Clear inputs except ID so user can see history
            $heart_rate = $blood_pressure_systolic = $blood_pressure_diastolic = $temperature = $oxygen_saturation = '';
        } else {
            $message = "Error: " . $conn->error;
            $msg_type = 'error';
        }
        $stmt->close();
    } else {
        $message = "Database error: " . $conn->error;
        $msg_type = 'error';
    }
}

// 2. FETCH HISTORY (If patient ID is set)
$history_result = null;
if (!empty($patient_id)) {
    // Fix: Table name 'vitalsigns'
    $stmt = $conn->prepare("SELECT * FROM vitalsigns WHERE patient_id = ? ORDER BY recorded_at DESC");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $history_result = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthConnectSA - Vital Signs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* --- CSS RESET & VARIABLES --- */
        :root {
            --primary-color: #5fb611;
            --primary-dark: #4cae4f;
            --bg-color: #f4f6f9;
            --sidebar-width: 250px;
            --header-height: 70px;
            --text-dark: #333;
            --text-light: #777;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-color);
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: var(--sidebar-width);
            background: #fff;
            height: 100%;
            display: flex;
            flex-direction: column;
            border-right: 1px solid #e1e1e1;
            flex-shrink: 0;
        }

        .sidebar-brand {
            height: var(--header-height);
            display: flex;
            align-items: center;
            padding: 0 25px;
            gap: 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .sidebar-brand i { font-size: 1.6rem; color: var(--primary-color); }
        .sidebar-brand h2 { font-size: 1.3rem; color: var(--primary-color); font-weight: 700; white-space: nowrap; }

        .sidebar-menu { list-style: none; padding-top: 20px; flex: 1; overflow-y: auto; }
        .sidebar-menu li { margin-bottom: 5px; }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: var(--text-dark);
            text-decoration: none;
            font-size: 0.95rem;
            transition: 0.2s;
            border-left: 4px solid transparent;
            gap: 15px;
        }

        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: #f0f9eb;
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }

        /* --- MAIN CONTENT --- */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            height: 100%;
            overflow: hidden;
        }

        header {
            height: var(--header-height);
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            border-bottom: 1px solid #e1e1e1;
            flex-shrink: 0;
        }

        .user-wrapper { display: flex; align-items: center; gap: 10px; }
        .user-wrapper img { width: 40px; height: 40px; border-radius: 50%; border: 1px solid #eee; }
        .user-wrapper h4 { margin: 0; font-size: 0.95rem; }
        .user-wrapper small { color: var(--text-light); font-size: 0.8rem; }

        /* --- SPLIT LAYOUT --- */
        main {
            flex: 1;
            padding: 25px;
            display: flex;
            gap: 25px;
            overflow: hidden;
        }

        /* Left Column: Form */
        .form-section {
            flex: 1;
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            border: 1px solid #eee;
            overflow-y: auto;
            max-width: 500px;
        }

        /* Right Column: History */
        .history-section {
            flex: 1.5;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            border: 1px solid #eee;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        h2 { font-size: 1.2rem; color: #333; margin-bottom: 20px; border-bottom: 2px solid #f4f6f9; padding-bottom: 10px; }

        /* FORM STYLING */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-group { margin-bottom: 15px; }
        .form-group.full { grid-column: span 2; }

        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555; }
        
        input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: 0.3s;
        }

        input:focus { border-color: var(--primary-color); outline: none; }

        .btn-submit {
            width: 100%;
            background-color: var(--primary-color);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            grid-column: span 2;
        }

        .btn-submit:hover { background-color: var(--primary-dark); }

        /* TABLE STYLING */
        .table-container {
            flex: 1;
            overflow-y: auto;
        }

        table { width: 100%; border-collapse: collapse; }
        
        thead th {
            background: #f9fafb;
            color: #555;
            padding: 15px;
            text-align: left;
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid #eee;
        }

        tbody td {
            padding: 12px 15px;
            border-bottom: 1px solid #f9f9f9;
            color: #444;
            font-size: 0.9rem;
        }

        /* ALERTS */
        .alert {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 0.9rem;
            text-align: center;
        }
        .alert.success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        @media (max-width: 900px) {
            .sidebar { width: 70px; }
            .sidebar-brand h2, .sidebar-menu a span { display: none; }
            .sidebar-brand, .sidebar-menu a { justify-content: center; padding-left: 0; padding-right: 0; }
            
            main { flex-direction: column; overflow-y: auto; }
            .form-section { max-width: 100%; }
            body { height: auto; overflow: auto; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-heartbeat"></i> 
            <h2>HealthConnectSA</h2>
        </div>

        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="patient_management.php"><i class="fas fa-user-injured"></i> <span>View Patient Files</span></a></li>
            <li><a href="admitted_patients.php"><i class="fas fa-procedures"></i> <span>Admitted Patients</span></a></li>
            <li><a href="vital_signs.php" class="active"><i class="fas fa-stethoscope"></i> <span>Capture Vital Signs</span></a></li>
            <li><a href="intake_discharge.php"><i class="fas fa-door-open"></i> <span>Intake & Discharge</span></a></li>
            <li><a href="medication_management.php"><i class="fas fa-pills"></i> <span>Medication</span></a></li>
            <li><a href="real_time_tracking.php"><i class="fas fa-map-marker-alt"></i> <span>Real-Time Tracking</span></a></li>
            <li style="margin-top: auto;"><a href="logout.php" style="color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <header>
            <h3>Clinical Vitals</h3>
           <div class="user-wrapper">
    <img src="img/profile-placeholder.png" alt="User">
    <div>
        <h4><?php echo htmlspecialchars($user_name); ?></h4>
        <small><?php echo htmlspecialchars($user_role); ?></small>
    </div>
</div>
        </header>

        <main>
            <!-- 1. LEFT: CAPTURE FORM -->
            <div class="form-section">
                <h2>Record New Vitals</h2>
                
                <?php if ($message): ?>
                    <div class="alert <?php echo $msg_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <form action="vital_signs.php" method="POST" class="form-grid">
                    <div class="form-group full">
                        <label for="patient_id">Patient ID</label>
                        <!-- Auto-submit form when ID changes to load history -->
                        <input type="number" id="patient_id" name="patient_id" 
                               value="<?php echo htmlspecialchars($patient_id); ?>" 
                               placeholder="Scan or enter ID" required 
                               onchange="if(this.value) window.location.href='?patient_id='+this.value">
                    </div>

                    <div class="form-group">
                        <label for="blood_pressure_systolic">Systolic BP (mmHg)</label>
                        <input type="number" name="blood_pressure_systolic" placeholder="120" value="<?php echo htmlspecialchars($blood_pressure_systolic); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="blood_pressure_diastolic">Diastolic BP (mmHg)</label>
                        <input type="number" name="blood_pressure_diastolic" placeholder="80" value="<?php echo htmlspecialchars($blood_pressure_diastolic); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="heart_rate">Heart Rate (BPM)</label>
                        <input type="number" name="heart_rate" placeholder="72" value="<?php echo htmlspecialchars($heart_rate); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="temperature">Temp (°C)</label>
                        <input type="number" step="0.1" name="temperature" placeholder="36.5" value="<?php echo htmlspecialchars($temperature); ?>" required>
                    </div>

                    <div class="form-group full">
                        <label for="oxygen_saturation">Oxygen Saturation (%)</label>
                        <input type="number" step="0.1" name="oxygen_saturation" placeholder="98" value="<?php echo htmlspecialchars($oxygen_saturation); ?>" required>
                    </div>

                    <button type="submit" class="btn-submit">Save Vitals</button>
                </form>
            </div>

            <!-- 2. RIGHT: HISTORY TABLE -->
            <div class="history-section">
                <div style="padding: 20px; border-bottom: 1px solid #eee;">
                    <h2>
                        Patient History 
                        <?php if($patient_id) echo "<small style='font-weight:normal; font-size:0.9rem; color:#777;'>(ID: #$patient_id)</small>"; ?>
                    </h2>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date/Time</th>
                                <th>BP (mmHg)</th>
                                <th>HR (BPM)</th>
                                <th>Temp (°C)</th>
                                <th>O2 (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($history_result && $history_result->num_rows > 0): ?>
                                <?php while ($row = $history_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, H:i', strtotime($row['recorded_at'])); ?></td>
                                        <td>
                                            <span style="font-weight:bold; color:var(--text-dark);">
                                                <?php echo htmlspecialchars($row['blood_pressure_systolic']); ?>/<?php echo htmlspecialchars($row['blood_pressure_diastolic']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['heart_rate']); ?></td>
                                        <td><?php echo htmlspecialchars($row['temperature']); ?></td>
                                        <td><?php echo htmlspecialchars($row['oxygen_saturation']); ?>%</td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php elseif ($patient_id): ?>
                                <tr><td colspan="5" style="text-align:center; padding:20px;">No history found for this patient.</td></tr>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align:center; padding:20px; color:#999;">Enter a Patient ID to view history.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

</body>
</html>