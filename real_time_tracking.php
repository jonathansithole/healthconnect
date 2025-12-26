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

// 1. HANDLE WARD TRANSFER (Check-Out / Check-In)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['transfer_patient'])) {
    $p_id = $_POST['patient_id'];
    $new_ward = $_POST['new_ward'];

    // Update the ward in the database
    $stmt = $conn->prepare("UPDATE admitted_patients SET ward = ? WHERE patient_id = ?");
    $stmt->bind_param("si", $new_ward, $p_id);

    if ($stmt->execute()) {
        $message = "Patient transferred to " . htmlspecialchars($new_ward) . " successfully.";
        $msg_type = "success";
    } else {
        $message = "Error transferring patient: " . $conn->error;
        $msg_type = "error";
    }
    $stmt->close();
}

// 2. FETCH WARD COUNTS
$ward_counts = [
    'Ward A' => 0,
    'Ward B' => 0,
    'ICU' => 0,
    'Emergency' => 0
];

$sql_counts = "SELECT ward, COUNT(*) as count FROM admitted_patients GROUP BY ward";
$res_counts = $conn->query($sql_counts);
if ($res_counts) {
    while ($row = $res_counts->fetch_assoc()) {
        // Map DB ward names to array keys (ensure exact spelling matches your DB)
        $w = trim($row['ward']);
        // Handle "Ward B (Pediatric)" vs "Ward B" mapping if necessary
        if(strpos($w, 'Ward A') !== false) $ward_counts['Ward A'] = $row['count'];
        elseif(strpos($w, 'Ward B') !== false) $ward_counts['Ward B'] = $row['count'];
        elseif(strpos($w, 'ICU') !== false) $ward_counts['ICU'] = $row['count'];
        elseif(strpos($w, 'Emergency') !== false) $ward_counts['Emergency'] = $row['count'];
    }
}

// 3. FETCH ALL ADMITTED PATIENTS
$patients = [];
$sql_all = "SELECT patient_id, full_name, ward, physician_notes FROM admitted_patients ORDER BY ward, full_name";
$res_all = $conn->query($sql_all);
if ($res_all) {
    while ($row = $res_all->fetch_assoc()) {
        $patients[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthConnectSA - Ward Tracking</title>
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

        /* SIDEBAR */
        .sidebar { width: var(--sidebar-width); background: #fff; height: 100%; display: flex; flex-direction: column; border-right: 1px solid #e1e1e1; flex-shrink: 0; }
        .sidebar-brand { height: var(--header-height); display: flex; align-items: center; padding: 0 25px; gap: 12px; border-bottom: 1px solid #f0f0f0; }
        .sidebar-brand i, .sidebar-brand h2 { color: var(--primary-color); }
        .sidebar-menu { list-style: none; padding-top: 20px; flex: 1; overflow-y: auto; }
        .sidebar-menu a { display: flex; align-items: center; padding: 12px 25px; color: var(--text-dark); text-decoration: none; transition: 0.2s; gap: 15px; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: #f0f9eb; color: var(--primary-color); border-left: 4px solid var(--primary-color); }

        /* MAIN CONTENT */
        .main-content { flex: 1; display: flex; flex-direction: column; height: 100%; overflow: hidden; }
        header { height: var(--header-height); background: #fff; display: flex; justify-content: space-between; align-items: center; padding: 0 30px; border-bottom: 1px solid #e1e1e1; flex-shrink: 0; }
        .user-wrapper { display: flex; align-items: center; gap: 10px; }
        .user-wrapper img { width: 40px; height: 40px; border-radius: 50%; border: 1px solid #eee; }

        /* DASHBOARD GRID */
        main {
            flex: 1;
            padding: 25px;
            display: flex;
            flex-direction: column;
            gap: 25px;
            overflow: hidden; 
        }

        /* 1. WARD CARDS (Top) */
        .wards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            flex-shrink: 0;
        }

        .ward-card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            cursor: pointer;
            transition: transform 0.2s, border-color 0.2s;
            border: 2px solid transparent;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .ward-card:hover, .ward-card.active {
            border-color: var(--primary-color);
            transform: translateY(-3px);
        }

        .ward-info h3 { margin: 0; font-size: 1rem; color: #555; }
        .ward-info span { font-size: 0.8rem; color: #999; }
        .ward-count { font-size: 2rem; font-weight: bold; color: var(--primary-color); }

        /* 2. PATIENT LIST (Bottom) */
        .list-container {
            flex: 1;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border: 1px solid #eee;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .list-header {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
        }

        .search-bar {
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 20px;
            width: 300px;
            outline: none;
        }

        .table-wrapper { flex: 1; overflow-y: auto; }

        table { width: 100%; border-collapse: collapse; }
        thead th { position: sticky; top: 0; background: #f9fafb; padding: 15px; text-align: left; color: #555; font-weight: 600; border-bottom: 1px solid #eee; }
        tbody td { padding: 12px 15px; border-bottom: 1px solid #f9f9f9; color: #444; }
        tbody tr:hover { background-color: #fafff5; }

        /* Transfer Button */
        .btn-transfer {
            background: #fff;
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: 0.2s;
        }
        .btn-transfer:hover { background: var(--primary-color); color: #fff; }

        /* MODAL */
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: #fff;
            padding: 25px;
            border-radius: 8px;
            width: 400px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .modal-content h2 { margin-top: 0; color: #333; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }

        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        
        .btn-cancel { background: #eee; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; }
        .btn-confirm { background: var(--primary-color); color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; }

        /* Alert */
        .alert { padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center; }
        .alert.success { background: #d1fae5; color: #065f46; }
        .alert.error { background: #fee2e2; color: #991b1b; }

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
            <li><a href="medication_management.php"><i class="fas fa-pills"></i> <span>Medication</span></a></li>
            <li><a href="real_time_tracking.php" class="active"><i class="fas fa-map-marker-alt"></i> <span>Ward Tracking</span></a></li>
            <li style="margin-top: auto;"><a href="logout.php" style="color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <header>
            <h3>Patient Movement & Tracking</h3>
           <div class="user-wrapper">
    <img src="img/profile-placeholder.png" alt="User">
    <div>
        <h4><?php echo htmlspecialchars($user_name); ?></h4>
        <small><?php echo htmlspecialchars($user_role); ?></small>
    </div>
</div>
        </header>

        <main>
            <?php if ($message): ?>
                <div class="alert <?php echo $msg_type; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <!-- 1. WARD CARDS -->
            <div class="wards-grid">
                <div class="ward-card" onclick="filterWard('Ward A', this)">
                    <div class="ward-info"><h3>Ward A</h3><span>General Male</span></div>
                    <div class="ward-count"><?php echo $ward_counts['Ward A']; ?></div>
                </div>
                <div class="ward-card" onclick="filterWard('Ward B', this)">
                    <div class="ward-info"><h3>Ward B</h3><span>General Female</span></div>
                    <div class="ward-count"><?php echo $ward_counts['Ward B']; ?></div>
                </div>
                <div class="ward-card" onclick="filterWard('ICU', this)">
                    <div class="ward-info"><h3>ICU</h3><span>Intensive Care</span></div>
                    <div class="ward-count"><?php echo $ward_counts['ICU']; ?></div>
                </div>
                <div class="ward-card" onclick="filterWard('Emergency', this)">
                    <div class="ward-info"><h3>Emergency</h3><span>ER / Trauma</span></div>
                    <div class="ward-count"><?php echo $ward_counts['Emergency']; ?></div>
                </div>
            </div>

            <!-- 2. PATIENT LIST -->
            <div class="list-container">
                <div class="list-header">
                    <h3 id="table-title">All Patients</h3>
                    <input type="text" id="search" class="search-bar" placeholder="Search Patient Name or ID..." onkeyup="searchTable()">
                </div>
                
                <div class="table-wrapper">
                    <table id="patientTable">
                        <thead>
                            <tr>
                                <th>Patient ID</th>
                                <th>Name</th>
                                <th>Current Location</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $p): ?>
                                <tr>
                                    <td>#<?php echo $p['patient_id']; ?></td>
                                    <td><?php echo htmlspecialchars($p['full_name']); ?></td>
                                    <td class="ward-cell"><?php echo htmlspecialchars($p['ward']); ?></td>
                                    <td><?php echo htmlspecialchars($p['physician_notes']); ?></td>
                                    <td>
                                        <button class="btn-transfer" onclick="openModal('<?php echo $p['patient_id']; ?>', '<?php echo htmlspecialchars($p['full_name']); ?>', '<?php echo htmlspecialchars($p['ward']); ?>')">
                                            <i class="fas fa-exchange-alt"></i> Transfer
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- TRANSFER MODAL -->
    <div id="transferModal" class="modal">
        <form class="modal-content" method="POST" action="">
            <h2>Transfer Patient</h2>
            <p>Move <strong><span id="modal-patient-name"></span></strong> (ID: <span id="modal-patient-id-disp"></span>)</p>
            
            <input type="hidden" name="patient_id" id="modal-patient-id">
            <input type="hidden" name="transfer_patient" value="1">

            <div class="form-group">
                <label>Current Ward:</label>
                <input type="text" id="modal-current-ward" disabled style="width:100%; padding:8px; background:#f9f9f9; border:1px solid #ddd;">
            </div>

            <div class="form-group">
                <label>Transfer To (Check-In):</label>
                <select name="new_ward" required>
                    <option value="Ward A">Ward A</option>
                    <option value="Ward B">Ward B</option>
                    <option value="ICU">ICU</option>
                    <option value="Emergency">Emergency Room</option>
                </select>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-confirm">Confirm Transfer</button>
            </div>
        </form>
    </div>

    <script>
        // --- FILTER BY WARD ---
        function filterWard(wardName, cardElement) {
            // Highlight Card
            document.querySelectorAll('.ward-card').forEach(c => c.classList.remove('active'));
            if(cardElement) cardElement.classList.add('active');

            // Filter Table
            const rows = document.querySelectorAll('#patientTable tbody tr');
            document.getElementById('table-title').innerText = wardName ? wardName + " Patients" : "All Patients";

            rows.forEach(row => {
                const currentWard = row.querySelector('.ward-cell').innerText;
                // Simple partial match logic
                if (!wardName || currentWard.includes(wardName)) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        }

        // --- SEARCH FUNCTION ---
        function searchTable() {
            const input = document.getElementById('search').value.toLowerCase();
            const rows = document.querySelectorAll('#patientTable tbody tr');

            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(input) ? "" : "none";
            });
        }

        // --- MODAL LOGIC ---
        function openModal(id, name, currentWard) {
            document.getElementById('modal-patient-id').value = id;
            document.getElementById('modal-patient-id-disp').innerText = id;
            document.getElementById('modal-patient-name').innerText = name;
            document.getElementById('modal-current-ward').value = currentWard;
            
            document.getElementById('transferModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('transferModal').style.display = 'none';
        }

        // Close modal on outside click
        window.onclick = function(event) {
            const modal = document.getElementById('transferModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>