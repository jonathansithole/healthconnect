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
// Fetch all patient records
$sql = "SELECT * FROM patientfiles ORDER BY registration_date DESC";
$result = $conn->query($sql);

$patients = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthConnectSA - Patient Files</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    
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

        /* --- CONTENT AREA --- */
        main {
            flex: 1;
            padding: 25px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            overflow: hidden;
        }

        /* Search Bar Area */
        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
            flex-shrink: 0;
        }

        .search-container {
            position: relative;
            width: 100%;
            max-width: 400px;
        }

        .search-container i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
        }

        .search-container input {
            width: 100%;
            padding: 10px 10px 10px 40px;
            border: 1px solid #ddd;
            border-radius: 30px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s;
        }

        .search-container input:focus { border-color: var(--primary-color); }

        /* Table Wrapper */
        .table-wrapper {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
            flex: 1;
            overflow-y: auto;
            border: 1px solid #eee;
        }

        table { width: 100%; border-collapse: collapse; }

        thead th {
            background: #f9fafb;
            color: #555;
            font-weight: 700;
            padding: 15px 20px;
            text-align: left;
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid #eee;
        }

        tbody td {
            padding: 12px 20px;
            border-bottom: 1px solid #f9f9f9;
            color: #444;
            font-size: 0.9rem;
        }

        tbody tr:hover { background-color: #fafff5; }

        /* View Button */
        .btn-view {
            background-color: var(--primary-color);
            color: white;
            padding: 6px 15px;
            font-size: 13px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.2s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-view:hover { background-color: var(--primary-dark); }

        /* --- MODAL --- */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(3px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            position: relative;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            animation: slideDown 0.3s ease-out;
            max-height: 85vh;
            overflow-y: auto;
        }

        @keyframes slideDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .close-btn {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 28px;
            color: #aaa;
            cursor: pointer;
            transition: color 0.2s;
        }

        .close-btn:hover { color: #333; }

        .modal-section-title {
            color: var(--primary-color);
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
            margin-top: 20px;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        /* Admit Button in Modal */
        #btn-admit-dynamic {
            width: 100%;
            background-color: var(--primary-color);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            margin-top: 20px;
            cursor: pointer;
        }
        #btn-admit-dynamic:hover { background-color: var(--primary-dark); }

        @media (max-width: 900px) {
            .sidebar { width: 70px; }
            .sidebar-brand h2, .sidebar-menu a span { display: none; }
            .sidebar-brand, .sidebar-menu a { justify-content: center; padding-left: 0; padding-right: 0; }
            .main-content { margin-left: 0; }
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
            <li><a href="patient_management.php" class="active"><i class="fas fa-user-injured"></i> <span>View Patient Files</span></a></li>
            <li><a href="admitted_patients.php"><i class="fas fa-procedures"></i> <span>Admitted Patients</span></a></li>
            <li><a href="vital_signs.php"><i class="fas fa-stethoscope"></i> <span>Capture Vital Signs</span></a></li>
            <li><a href="intake_discharge.php"><i class="fas fa-door-open"></i> <span>Intake & Discharge</span></a></li>
            <li><a href="medication_management.php"><i class="fas fa-pills"></i> <span>Medication</span></a></li>
            <li><a href="real_time_tracking.php"><i class="fas fa-map-marker-alt"></i> <span>Real-Time Tracking</span></a></li>
            <li style="margin-top: auto;"><a href="logout.php" style="color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <header>
            <h3>Patient Files Management</h3>
           <div class="user-wrapper">
    <img src="img/profile-placeholder.png" alt="User">
    <div>
        <h4><?php echo htmlspecialchars($user_name); ?></h4>
        <small><?php echo htmlspecialchars($user_role); ?></small>
    </div>
</div>
        </header>

        <main>
            <!-- Search Bar -->
            <div class="action-bar">
                <div class="search-container">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchQuery" placeholder="Search by name, ID number, or patient ID..." onkeyup="searchPatients()">
                </div>
            </div>

            <!-- Table -->
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID Number</th>
                            <th>Patient ID</th>
                            <th>Full Name</th>
                            <th>Date of Birth</th>
                            <th>Gender</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="patientTableBody">
                        <?php foreach ($patients as $patient): ?>
                            <tr>
                                <td><?= htmlspecialchars($patient['id_number']) ?></td>
                                <td><strong>#<?= htmlspecialchars($patient['patient_id']) ?></strong></td>
                                <td><?= htmlspecialchars($patient['name']) ?></td>
                                <td><?= htmlspecialchars($patient['dob']) ?></td>
                                <td><?= htmlspecialchars($patient['gender']) ?></td>
                                <td>
                                    <button class="btn-view" onclick='openModal("<?= $patient["patient_id"] ?>")'>
                                        <i class="fas fa-eye"></i> View Profile
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- MODAL -->
    <div id="patient-modal" class="modal">
        <div class="modal-content">
            <span id="close-modal" class="close-btn">&times;</span>
            <h2 style="text-align:center; color: #333; margin-bottom:5px;">Patient Information</h2>
            <p style="text-align:center; color:#777; font-size:0.9rem;">Click outside to close</p>
            
            <div id="patient-details">
                <!-- Data loaded via AJAX -->
            </div>
            
            <!-- Dynamic button that will be updated by JS -->
            <button id="btn-admit-dynamic" onclick="">Admit This Patient</button>
        </div>
    </div>

    <script>
        // Search Function
        function searchPatients() {
            var query = document.getElementById("searchQuery").value.toLowerCase();
            var rows = document.querySelectorAll("#patientTableBody tr");

            rows.forEach(function(row) {
                // Combine text from relevant columns
                var idNum = row.cells[0].innerText.toLowerCase();
                var pId = row.cells[1].innerText.toLowerCase();
                var name = row.cells[2].innerText.toLowerCase();

                if (name.includes(query) || idNum.includes(query) || pId.includes(query)) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        }

        // Open Modal and Fetch Details
        function openModal(patientId) {
            // Show modal and loading state
            document.getElementById("patient-modal").style.display = "flex";
            document.getElementById("patient-details").innerHTML = '<p style="text-align:center; padding:20px;">Loading data...</p>';
            
            // Set the Admit button link dynamically
            document.getElementById("btn-admit-dynamic").onclick = function() {
                window.location.href = 'admit_patient.php?patient_id=' + patientId;
            };

            var xhr = new XMLHttpRequest();
            xhr.open("GET", "get_patient_details.php?patient_id=" + patientId, true);
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.error) {
                            document.getElementById("patient-details").innerHTML = `<p style="color:red; text-align:center;">${response.error}</p>`;
                        } else {
                            var details = `
                                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-top:15px;">
                                    <p><strong>Name:</strong> ${response.name || "N/A"}</p>
                                    <p><strong>DOB:</strong> ${response.dob || "N/A"}</p>
                                    <p><strong>Gender:</strong> ${response.gender || "N/A"}</p>
                                    <p><strong>Contact:</strong> ${response.contact || "N/A"}</p>
                                    <p><strong>ID Number:</strong> ${response.id_number || "N/A"}</p>
                                    <p><strong>Address:</strong> ${response.address || "N/A"}</p>
                                </div>
                                
                                <h3 class="modal-section-title">Emergency Contact</h3>
                                <p><strong>Name:</strong> ${response.emergency_contact_name || "N/A"}</p>
                                <p><strong>Number:</strong> ${response.emergency_contact_number || "N/A"}</p>
                                
                                <h3 class="modal-section-title">Medical History</h3>
                                <p><strong>Allergies:</strong> ${response.allergies || "N/A"}</p>
                                <p><strong>Chronic Conditions:</strong> ${response.chronic_conditions || "N/A"}</p>
                                <p><strong>Current Meds:</strong> ${response.current_medications || "N/A"}</p>
                            `;
                            document.getElementById("patient-details").innerHTML = details;
                        }
                    } catch (e) {
                        document.getElementById("patient-details").innerHTML = '<p style="color:red; text-align:center;">Error parsing patient data.</p>';
                    }
                }
            };
            xhr.send();
        }

        // Close Modal Logic
        document.getElementById("close-modal").onclick = function() {
            document.getElementById("patient-modal").style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target === document.getElementById("patient-modal")) {
                document.getElementById("patient-modal").style.display = "none";
            }
        }
    </script>
</body>
</html>