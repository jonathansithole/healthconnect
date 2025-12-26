<?php
// Start session and include database connection
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// --- GET USER DETAILS (Role & Picture) ---
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['username'];
$user_pic = "img/profile-placeholder.png"; // Default fallback

// Fetch profile picture from DB
$stmt_user = $conn->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$res_user = $stmt_user->get_result();

if ($res_user->num_rows > 0) {
    $u_data = $res_user->fetch_assoc();
    if (!empty($u_data['profile_pic'])) {
        $user_pic = $u_data['profile_pic'];
    }
}

// --- 1. FETCH METRICS ---

// Metric: Total Patients
$sql_total = "SELECT COUNT(*) as count FROM patientfiles";
$result_total = $conn->query($sql_total);
$total_patients = $result_total->fetch_assoc()['count'];

// Metric: Admitted Today
$sql_admitted = "SELECT COUNT(*) as count FROM admitted_patients WHERE DATE(date_of_admission) = CURDATE()";
$result_admitted = $conn->query($sql_admitted);
$admitted_today = $result_admitted->fetch_assoc()['count'];

// Metric: Discharged Today
$sql_discharged = "SELECT COUNT(*) as count FROM admitted_patients WHERE DATE(date_of_discharge) = CURDATE()";
$result_discharged = $conn->query($sql_discharged);
$discharged_today = $result_discharged->fetch_assoc()['count'];

// --- 2. FETCH TABLE DATA ---
$sql_table = "SELECT patient_id, full_name, ward, physician_notes, date_of_admission 
              FROM admitted_patients 
              ORDER BY date_of_admission DESC 
              LIMIT 15";
$result_table = $conn->query($sql_table);

function getStatusClass($status) {
    return str_replace(' ', '-', trim($status));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthConnectSA - Dashboard</title>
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
        /* Style to ensure image fits circle */
        .user-wrapper img { 
            width: 45px; 
            height: 45px; 
            border-radius: 50%; 
            border: 1px solid #eee; 
            object-fit: cover; /* Ensures non-square images look good */
        }

        /* --- DASHBOARD CONTENT AREA --- */
        main {
            flex: 1;
            padding: 25px;
            display: flex;
            flex-direction: column;
            gap: 25px;
            overflow: hidden;
        }

        /* CARDS */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            flex-shrink: 0;
        }

        .card-single {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 5px solid transparent;
        }

        .card-single.primary { border-left-color: var(--primary-color); }
        .card-single.warning { border-left-color: #f39c12; }
        .card-single.info { border-left-color: #3498db; }

        .card-info h1 { font-size: 2rem; margin-bottom: 5px; color: #2c3e50; }
        .card-info span { color: var(--text-light); font-size: 0.9rem; }
        .card-icon { font-size: 2.2rem; color: #eee; }

        /* TABLE */
        .recent-grid {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
            display: flex;
            flex-direction: column;
            flex: 1; 
            overflow: hidden; 
            border: 1px solid #eee;
        }

        .card-header {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            flex-shrink: 0;
        }

        .card-header button {
            background: var(--primary-color);
            color: #fff;
            border: none;
            padding: 8px 18px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .table-container {
            flex: 1;
            overflow-y: auto;
            padding: 0;
        }

        table { width: 100%; border-collapse: collapse; }
        
        thead th {
            background: #f9fafb;
            color: #666;
            font-weight: 700;
            font-size: 0.85rem;
            text-align: left;
            padding: 15px 20px;
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid #eee;
        }

        tbody td {
            padding: 15px 20px;
            border-bottom: 1px solid #f9f9f9;
            font-size: 0.9rem;
            color: #444;
        }

        .status { padding: 5px 12px; border-radius: 15px; font-size: 0.75rem; font-weight: 700; }
        .status.Stable { background: #d1fae5; color: #065f46; }
        .status.Critical { background: #fee2e2; color: #991b1b; }
        .status.Observation { background: #ffedd5; color: #9a3412; }

        @media (max-width: 900px) {
            .sidebar { width: 70px; }
            .sidebar-brand h2, .sidebar-menu a span { display: none; }
            .sidebar-brand, .sidebar-menu a { justify-content: center; padding-left: 0; }
            main { padding: 15px; }
            .cards-grid { grid-template-columns: 1fr; }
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
            <li><a href="dashboard.php" class="active"><i class="fas fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="patient_management.php"><i class="fas fa-user-injured"></i> <span>Patient Files</span></a></li>
            <li><a href="admitted_patients.php"><i class="fas fa-procedures"></i> <span>Admitted Patients</span></a></li>
            <li><a href="vital_signs.php"><i class="fas fa-stethoscope"></i> <span>Capture Vital Signs</span></a></li>
            <li><a href="intake_discharge.php"><i class="fas fa-door-open"></i> <span>Intake & Discharge</span></a></li>
            <li><a href="medication_management.php"><i class="fas fa-pills"></i> <span>Medication</span></a></li>
            <li><a href="real_time_tracking.html"><i class="fas fa-map-marker-alt"></i> <span>Real-Time Tracking</span></a></li>
            <li style="margin-top: auto;"><a href="logout.php" style="color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <header>
            <h3>Dashboard Overview</h3>
            
            <!-- UPDATE: User wrapper now shows DB image -->
            <div class="user-wrapper">
                <img src="<?php echo htmlspecialchars($user_pic); ?>" alt="Profile" onerror="this.src='img/profile-placeholder.png'">
                <div>
                    <h4><?php echo htmlspecialchars($user_name); ?></h4>
                    <small><?php echo htmlspecialchars($user_role); ?></small>
                </div>
            </div>
        </header>

        <main>
            <!-- CARDS -->
            <div class="cards-grid">
                <div class="card-single primary">
                    <div class="card-info">
                        <h1><?php echo $total_patients; ?></h1>
                        <span>Total Patients</span>
                    </div>
                    <div class="card-icon"><i class="fas fa-users"></i></div>
                </div>

                <div class="card-single warning">
                    <div class="card-info">
                        <h1><?php echo $admitted_today; ?></h1>
                        <span>Admitted Today</span>
                    </div>
                    <div class="card-icon"><i class="fas fa-ambulance"></i></div>
                </div>

                <div class="card-single info">
                    <div class="card-info">
                        <h1><?php echo $discharged_today; ?></h1>
                        <span>Discharged Today</span>
                    </div>
                    <div class="card-icon"><i class="fas fa-check-circle"></i></div>
                </div>
            </div>

            <!-- TABLE -->
            <div class="recent-grid">
                <div class="card-header">
                    <h3>Recent Admissions</h3>
                    <button onclick="window.location.href='admitted_patients.php'">View All</button>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Patient ID</th>
                                <th>Full Name</th>
                                <th>Ward</th>
                                <th>Admitted Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result_table->num_rows > 0) {
                                while($row = $result_table->fetch_assoc()) {
                                    $raw_status = $row["physician_notes"];
                                    $css_status = getStatusClass($raw_status);
                                    echo "<tr>";
                                    echo "<td><strong>#" . $row["patient_id"] . "</strong></td>";
                                    echo "<td>" . $row["full_name"] . "</td>";
                                    echo "<td>" . $row["ward"] . "</td>";
                                    echo "<td>" . date('M d, H:i', strtotime($row["date_of_admission"])) . "</td>";
                                    echo "<td><span class='status " . $css_status . "'>" . $raw_status . "</span></td>";
                                    echo "<td><a href='patient_details.php?id=" . $row["patient_id"] . "' style='color:var(--primary-color); text-decoration:none; font-weight:700;'>View</a></td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='6' style='text-align:center;'>No patients found.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

</body>
</html>