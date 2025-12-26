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
$message = "";
$msg_type = "";
$patient_id = isset($_GET['patient_id']) ? $_GET['patient_id'] : '';

// Variables for Patient Data
$patient_name = "Unknown";
$patient_dob = "";
$patient_allergies = "None recorded";
$patient_found = false;

// 1. FETCH PATIENT DETAILS & HISTORY (If ID is provided)
$history_result = null;

if (!empty($patient_id)) {
    // A. Fetch Basic Info (Name/DOB)
    $stmt_info = $conn->prepare("SELECT name, dob FROM patientfiles WHERE patient_id = ?");
    $stmt_info->bind_param("i", $patient_id);
    $stmt_info->execute();
    $res_info = $stmt_info->get_result();
    
    if ($res_info->num_rows > 0) {
        $pat_data = $res_info->fetch_assoc();
        $patient_name = $pat_data['name'];
        $patient_dob = $pat_data['dob'];
        $patient_found = true;

        // B. Fetch Allergies (Crucial for Medication!)
        $stmt_allergy = $conn->prepare("SELECT allergies FROM medicalhistory WHERE patient_id = ?");
        $stmt_allergy->bind_param("i", $patient_id);
        $stmt_allergy->execute();
        $res_allergy = $stmt_allergy->get_result();
        if ($res_allergy->num_rows > 0) {
            $alg_data = $res_allergy->fetch_assoc();
            if(!empty($alg_data['allergies'])) {
                $patient_allergies = $alg_data['allergies'];
            }
        }
    }

    // C. Fetch Medication History
    $stmt_hist = $conn->prepare("SELECT * FROM medications WHERE patient_id = ? ORDER BY visit_date DESC");
    $stmt_hist->bind_param("i", $patient_id);
    $stmt_hist->execute();
    $history_result = $stmt_hist->get_result();
}

// 2. HANDLE FORM SUBMISSION (ADD PRESCRIPTION)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $p_id_post = $_POST['patient-id'];
    $medication_name = $_POST['medication'];
    $dosage = $_POST['dosage'];
    $instructions = $_POST['instructions'];
    $visit_date = date("Y-m-d H:i:s");

    // Double check patient exists
    $check_pat = $conn->prepare("SELECT patient_id FROM patientfiles WHERE patient_id = ?");
    $check_pat->bind_param("i", $p_id_post);
    $check_pat->execute();
    
    if ($check_pat->get_result()->num_rows > 0) {
        $sql = "INSERT INTO medications (patient_id, medication_name, dosage, instructions, visit_date) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("issss", $p_id_post, $medication_name, $dosage, $instructions, $visit_date);
            if ($stmt->execute()) {
                $message = "Prescription added successfully!";
                $msg_type = "success";
                // Refresh logic handled by re-rendering page content below
                // Update history result immediately for display
                $patient_id = $p_id_post; // Ensure history reloads for this ID
            } else {
                $message = "Error: " . $stmt->error;
                $msg_type = "error";
            }
            $stmt->close();
        }
    } else {
        $message = "Error: Patient ID not found.";
        $msg_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthConnectSA - Medication</title>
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

        /* --- SPLIT LAYOUT --- */
        main {
            flex: 1;
            padding: 25px;
            display: flex;
            gap: 25px;
            overflow: hidden;
        }

        /* Left: Form */
        .form-section {
            flex: 1;
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            border: 1px solid #eee;
            overflow-y: auto;
            max-width: 450px;
            display: flex;
            flex-direction: column;
        }

        /* Patient Info Box */
        .patient-context {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .patient-context h3 { margin: 0 0 5px 0; color: #2c3e50; font-size: 1rem; }
        .patient-context p { margin: 0; font-size: 0.9rem; color: #555; }
        .allergy-alert { color: #c0392b; font-weight: bold; margin-top: 5px; display: block; }

        /* Right: History Table */
        .history-section {
            flex: 2;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            border: 1px solid #eee;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        h1, h2 { font-size: 1.3rem; color: #333; margin-bottom: 20px; border-bottom: 2px solid #f4f6f9; padding-bottom: 10px; }

        /* Form Styling */
        label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; font-size: 0.9rem; }
        
        input, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
            margin-bottom: 15px;
        }

        input:focus, textarea:focus { border-color: var(--primary-color); outline: none; }
        textarea { resize: none; height: 100px; }

        input[type="submit"] {
            background-color: var(--primary-color);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }
        input[type="submit"]:hover { background-color: var(--primary-dark); }

        /* Table Styling */
        .table-container { flex: 1; overflow-y: auto; }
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
            vertical-align: top;
        }

        /* Alerts */
        .alert { padding: 12px; border-radius: 5px; margin-bottom: 15px; text-align: center; font-size: 0.9rem; }
        .alert.success { background: #d1fae5; color: #065f46; }
        .alert.error { background: #fee2e2; color: #991b1b; }

        @media (max-width: 900px) {
            .sidebar { width: 70px; }
            .sidebar-brand h2, .sidebar-menu a span { display: none; }
            .sidebar-brand, .sidebar-menu a { justify-content: center; padding-left: 0; }
            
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
            <li><a href="vital_signs.php"><i class="fas fa-stethoscope"></i> <span>Capture Vital Signs</span></a></li>
            <li><a href="intake_discharge.php"><i class="fas fa-door-open"></i> <span>Intake & Discharge</span></a></li>
            <li><a href="medication_management.php" class="active"><i class="fas fa-pills"></i> <span>Medication</span></a></li>
            <li><a href="real_time_tracking.php"><i class="fas fa-map-marker-alt"></i> <span>Real-Time Tracking</span></a></li>
            <li style="margin-top: auto;"><a href="logout.php" style="color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <header>
            <h3>Pharmacy & Prescription</h3>
           <div class="user-wrapper">
    <img src="img/profile-placeholder.png" alt="User">
    <div>
        <h4><?php echo htmlspecialchars($user_name); ?></h4>
        <small><?php echo htmlspecialchars($user_role); ?></small>
    </div>
</div>
        </header>

        <main>
            <!-- 1. LEFT: FORM -->
            <div class="form-section">
                <h1>New Prescription</h1>
                
                <?php if ($message): ?>
                    <div class="alert <?php echo $msg_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <form action="" method="post">
                    <label for="patient-id">Patient ID</label>
                    <input type="text" id="patient-id" name="patient-id" 
                           value="<?php echo htmlspecialchars($patient_id); ?>" 
                           placeholder="Scan or Enter ID" required
                           onchange="if(this.value) window.location.href='?patient_id='+this.value">

                    <!-- NEW: Patient Context Box -->
                    <?php if($patient_found): ?>
                        <div class="patient-context">
                            <h3><i class="fas fa-user-check" style="color:#5fb611;"></i> <?php echo htmlspecialchars($patient_name); ?></h3>
                            <p>DOB: <?php echo htmlspecialchars($patient_dob); ?></p>
                            <span class="allergy-alert"><i class="fas fa-exclamation-triangle"></i> Allergies: <?php echo htmlspecialchars($patient_allergies); ?></span>
                        </div>
                    <?php elseif($patient_id): ?>
                        <div class="patient-context" style="border-color:#fecaca; background:#fee2e2;">
                            <p style="color:#991b1b;"><i class="fas fa-times-circle"></i> Patient ID not found.</p>
                        </div>
                    <?php endif; ?>

                    <label for="medication">Medication Name</label>
                    <input type="text" id="medication" name="medication" placeholder="e.g. Amoxicillin" required>

                    <label for="dosage">Dosage</label>
                    <input type="text" id="dosage" name="dosage" placeholder="e.g. 500mg" required>

                    <label for="instructions">Instructions</label>
                    <textarea id="instructions" name="instructions" placeholder="e.g. Take one tablet every 8 hours with food." required></textarea>

                    <input type="submit" value="Add Prescription">
                </form>
            </div>

            <!-- 2. RIGHT: HISTORY -->
            <div class="history-section">
                <div style="padding: 20px; border-bottom: 1px solid #eee;">
                    <h2>
                        Medication History 
                        <?php if($patient_found) echo "<small style='color:#777; font-weight:normal;'>($patient_name)</small>"; ?>
                    </h2>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th width="20%">Date</th>
                                <th width="25%">Medication</th>
                                <th width="15%">Dosage</th>
                                <th width="40%">Instructions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($history_result && $history_result->num_rows > 0): ?>
                                <?php while ($row = $history_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('d M Y', strtotime($row['visit_date'])); ?></td>
                                        <td style="font-weight:bold; color:var(--primary-color);"><?php echo htmlspecialchars($row['medication_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['dosage']); ?></td>
                                        <td><?php echo htmlspecialchars($row['instructions']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php elseif ($patient_found): ?>
                                <tr><td colspan="4" style="text-align:center; padding:20px;">No medication history found for this patient.</td></tr>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align:center; padding:20px; color:#999;">Enter a valid Patient ID to load profile.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

</body>
</html>