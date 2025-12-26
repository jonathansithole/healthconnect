<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details - HealthConnectSA</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="stylesheader.css">
    <link rel="stylesheet" href="sidebar.css">
    <style>
        /* Basic styling for the tabs */
        .tabs {
            display: flex;
            cursor: pointer;
            background-color: #f1f1f1;
            padding: 10px;
        }

        .tabs div {
            padding: 10px;
            border: 1px solid #ccc;
            border-bottom: none;
            margin-right: 5px;
        }

        .tab-content {
            display: none;
            border: 1px solid #ccc;
            padding: 10px;
            background-color: #fff;
        }

        .tab-content.active {
            display: block;
        }

        /* Styling for the no-patient message box */
        .no-patient-message {
            padding: 20px;
            margin-top: 20px;
            background-color: #ffdddd;
            color: #a94442;
            border: 1px solid #a94442;
            border-radius: 5px;
            text-align: center;
        }
    </style>
</head>
<body>
<?php
// Include database connection
include 'db_connect';

// Check if a search query is provided
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';

// Prepare the query based on search input
if (!empty($searchQuery)) {
    // Prepare SQL query to join the admitted_patients and medicalhistory tables
    $stmt = $conn->prepare("
        SELECT 
            ap.patient_id, 
            ap.full_name, 
            ap.national_id, 
            mh.allergies, 
            mh.chronic_conditions 
        FROM 
            admitted_patients ap
        LEFT JOIN 
            medicalhistory mh ON ap.patient_id = mh.patient_id
        WHERE 
            ap.patient_id LIKE CONCAT('%', ?, '%') 
            OR ap.full_name LIKE CONCAT('%', ?, '%') 
            OR ap.national_id LIKE CONCAT('%', ?, '%')
    ");
    $stmt->bind_param("sss", $searchQuery, $searchQuery, $searchQuery);
    $stmt->execute();
    $result = $stmt->get_result();

} else {
    // Fallback query if no search term is entered
    $result = $conn->query(" SELECT 
            ap.patient_id, 
            ap.full_name, 
            ap.national_id, 
            mh.allergies, 
            mh.chronic_conditions 
        FROM 
            admitted_patients ap
        LEFT JOIN 
            medicalhistory mh ON ap.patient_id = mh.patient_id ORDER BY patient_id ASC LIMIT 1");
}

// Handle first patient if no specific search query
$patient = $result->fetch_assoc();
$patient_id = $patient ? $patient['patient_id'] : null;

if ($result->num_rows === 0) {
    $no_patient_found = true;
} else {
    $no_patient_found = false;
}
?>


    <header class="header-v1">
        <div class="logo">HealthConnectSA</div>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="registration.php">Register Patient</a></li>
                <li><a href="patient_management.php">Manage Patients</a></li>
                <li><a href="medication_management.php">Medication</a></li>
                <li><a href="intake_discharge.php">Intake & Discharge</a></li>
                <li><a href="real_time_tracking.php">Real-Time Tracking</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
            </ul>
        </nav>
    </header>
    <div class="sidebar">
        <nav>
            <ul>
                <li><a href="Patient_management.php"><img src="img/registration.png" alt="" class="sidebar-icon">View Patient Files</a></li>
                <li><a href="admitted_patients.php"><img src="img/manage.png" alt="Manage Patients" class="sidebar-icon">Admitted Patients</a></li>
                <li><a href="patient_info.php"><img src="img/patientinfo.png" alt="" class="sidebar-icon">Patient Information</a></li>
                <li><a href="vital_signs.php"><img src="img/vitalsigns.png" alt="" class="sidebar-icon">Capture vital signs</a></li>
                <li><a href="intake_discharge.php"><img src="img/discharge.png" alt="Intake & Discharge" class="sidebar-icon">Intake & Discharge</a></li>
                <li><a href="real_time_tracking.php"><img src="img/tracking.png" alt="Real-Time Tracking" class="sidebar-icon">Real-Time Tracking</a></li>
                <li><a href="dashboard.php"><img src="img/dashboard.png" alt="Dashboard" class="sidebar-icon">Dashboard</a></li>
            </ul>
        </nav>
    </div>
    <main>
     <h1>Patient Details</h1>

        <?php if ($no_patient_found): ?>
            <!-- Display message box if no patient is found -->
            <div class="no-patient-message">
                <p>No patient records found in the system.</p>
            </div>
        <?php else: ?>
             <!-- Search Form -->
         
             <div class="search-container">
    <form method="GET" action="">
        <input type="text" name="search" id="searchQuery" placeholder="Search by name, ID number, or patient ID..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" onkeyup="instantFilter()">
        <button type="submit">Search</button>
    </form>
</div>

            <!-- Patient Information Section -->
            <div>
                <p><strong>Patient Name:</strong> <?php echo htmlspecialchars($patient['full_name']); ?></p>
                <p><strong>Patient ID:</strong> <?php echo htmlspecialchars($patient['patient_id']); ?></p>
                <p><strong>ID number:</strong> <?php echo htmlspecialchars($patient['national_id']); ?></p>
                <p><strong>Allergies:</strong> <?php echo htmlspecialchars($patient['allergies']); ?></p>
                <p><strong>Chronic conditions:</strong> <?php echo htmlspecialchars($patient['chronic_conditions']); ?></p>
            </div>

            <!-- Tabs Navigation -->
            <div class="tabs">
                <div onclick="showTab('patient-file')">Patient File</div>
                <div onclick="showTab('medication')">Medication</div>
                <div onclick="showTab('appointments')">Appointments</div>
                <div onclick="showTab('history')">History</div>
                <div onclick="showTab('vital-signs')">vital signs</div>
            </div>

            <!-- Tab Contents -->
            <div id="patient-file" class="tab-content active">
                <h2>Patient File</h2>


       
       
            <?php
// Include the database connection
require 'db_connect';

// Fetch all patient records on initial page load
$sql = "SELECT * FROM patientfiles";
$result = $conn->query($sql);

$patients = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
}
?>

    <style>
        /* Table Styling */
        table {
            width: 100%;

            margin-top: 20px;
            font-family: Arial, sans-serif;
        }

        /* Header cells */
        th {
            background-color: #f2f2f2;
            padding: 12px;
            text-align: left;
            font-weight: bold;
            color: #333;
        }

        /* Data cells */
        td {
            padding: 10px;
            text-align: left;
            color: #555;
        }

        /* Ensure action links are properly spaced */
        td a {
            color: #5fb611; /* Link color for actions */
            text-decoration: none;
            margin-right: 10px;
        }

        td a:hover {
            text-decoration: underline;
        }

        /* Modal Styling */
        .modal {
            display: none; /* Initially hidden */
            position: fixed;
            z-index: 1; /* On top */
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4); /* Black with transparency */
            padding-top: 60px; /* Adjust if you want to move it down */
        }

        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 80%;
            max-width: 600px; /* Max width of the modal */
        }
                /* Button Styling */
                button {
            background-color: #5fb611;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #4e9b0e; /* Darker shade on hover */
        }

        .close-btn {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            position: absolute;
            right: 10px;
            top: 10px;
            cursor: pointer;
        }

        .close-btn:hover,
        .close-btn:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }

        /* Style for Patient Details */
        #patient-details {
            margin-top: 20px;
        }

        #patient-details h3 {
            margin-top: 20px;
            font-size: 1.2em;
            color: #333;
        }

        #patient-details p {
            font-size: 1em;
            margin-bottom: 10px;
            color: #555;
        }

        #patient-details strong {
            color: #333;
        }

        /* Search bar styling */
        .search-container {
            margin-top: 20px;
            text-align: center;
        }

        .search-container input {
            padding: 8px;
            font-size: 16px;
            width: 300px;
        }

        .search-container button {
            padding: 8px 16px;
            font-size: 16px;
            cursor: pointer;
        }
    </style>



       

<table>
        <thead>
            <tr>
                <th>ID Number</th>
                <th>Patient ID</th>
                <th>Name</th>
                <th>Date of Birth</th>
                <th>Gender</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="patientTableBody">
            <?php foreach ($patients as $patient): ?>
                <tr>
                    <td><?= htmlspecialchars($patient['id_number']) ?></td>
                    <td><?= htmlspecialchars($patient['patient_id']) ?></td>
                    <td><?= htmlspecialchars($patient['name']) ?></td>
                    <td><?= htmlspecialchars($patient['dob']) ?></td>
                    <td><?= htmlspecialchars($patient['gender']) ?></td>
                    <td><a href='javascript:void(0);' onclick='openModal("<?= $patient["patient_id"] ?>")'>View Patient Data</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <script>
    // Function to keep the search query in the URL and filter the table
    function instantFilter() {
        let searchQuery = document.getElementById('searchQuery').value;
        let urlParams = new URLSearchParams(window.location.search);
        
        // Update the search parameter in the URL without refreshing the page
        if (searchQuery) {
            urlParams.set('search', searchQuery);
        } else {
            urlParams.delete('search');
        }
        
        // Update the URL
        window.history.replaceState({}, '', `${window.location.pathname}?${urlParams.toString()}`);
        
        // Trigger the filter logic
        filterTable(searchQuery);
    }

    // Function to filter the table rows based on the search query
    function filterTable(query) {
        const rows = document.querySelectorAll("#patientTableBody tr");

        rows.forEach(row => {
            const idNumber = row.cells[0].textContent.toLowerCase();
            const patientId = row.cells[1].textContent.toLowerCase();
            const name = row.cells[2].textContent.toLowerCase();

            // Check if any of the columns contain the search query
            if (idNumber.includes(query) || patientId.includes(query) || name.includes(query)) {
                row.style.display = ""; // Show the row
            } else {
                row.style.display = "none"; // Hide the row
            }
        });
    }

    // On page load, check if there's a search query in the URL and filter accordingly
    window.onload = function() {
        const urlParams = new URLSearchParams(window.location.search);
        const searchQuery = urlParams.get('search') || '';

        // Set the value of the search input to match the URL
        document.getElementById('searchQuery').value = searchQuery;

        // Filter the table rows based on the search query from the URL
        filterTable(searchQuery);
    };
</script>

    

    <!-- Modal for patient details -->
    <div id="patient-modal" class="modal">
        <div class="modal-content">
            <span id="close-modal" class="close-btn">&times;</span>
        <center>    <h3>click anywhere outside the form to close</h3> </center>
          <center> <h2>Patient Information</h2> </center>
            <div id="patient-details">
                <!-- Patient details will be dynamically inserted here -->
            </div>
            <button style="width:100%"  onclick="window.location.href='admit_patient.php?patient_id=<?= $patient['patient_id'] ?>'">Admit Patient</button>
            
        </div>
        
    </div>

    <script>
              
        function searchPatients() {
            const query = document.getElementById("searchQuery").value.toLowerCase();
            const rows = document.querySelectorAll("#patientTableBody tr");

            rows.forEach(row => {
                const idNumber = row.cells[0].textContent.toLowerCase();
                const patientId = row.cells[1].textContent.toLowerCase();
                const name = row.cells[2].textContent.toLowerCase();

                if (idNumber.includes(query) || patientId.includes(query) || name.includes(query)) {
                    row.style.display = ""; // Show the row
                } else {
                    row.style.display = "none"; // Hide the row
                }
            });
        }

  

        // Function to open the modal with patient details
        function openModal(patientId) {
    var xhr = new XMLHttpRequest();
    xhr.open("GET", "get_patient_details.php?patient_id=" + patientId, true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var response = JSON.parse(xhr.responseText);
            if (response.error) {
                alert(response.error);
            } else {
                // Display all patient details, including emergency contact and medical history
                var details = `
    <p><strong>Name:</strong> ${response.name || "N/A"}</p>
    <p><strong>Date of Birth:</strong> ${response.dob || "N/A"}</p>
    <p><strong>Gender:</strong> ${response.gender || "N/A"}</p>
    <p><strong>Contact:</strong> ${response.contact || "N/A"}</p>
    <p><strong>ID Number:</strong> ${response.id_number || "N/A"}</p>
    <p><strong>Address:</strong> ${response.address || "N/A"}</p>
    <p><strong>Registration Date:</strong> ${response.registration_date || "N/A"}</p>
    
   <center> <h3>Emergency Contact Information</h3> </center>
    <p><strong>Emergency Contact Name:</strong> ${response.emergency_contact_name || "N/A"}</p>
    <p><strong>Emergency Contact Number:</strong> ${response.emergency_contact_number || "N/A"}</p>
    
    <center> <h3>Medical History</h3> </center>
    <p><strong>Allergies:</strong> ${response.allergies || "N/A"}</p>
    <p><strong>Chronic Conditions:</strong> ${response.chronic_conditions || "N/A"}</p>
    <p><strong>Family History:</strong> ${response.family_history || "N/A"}</p>
    <p><strong>Surgical History:</strong> ${response.surgical_history || "N/A"}</p>
    <p><strong>Recent Symptoms:</strong> ${response.recent_symptoms || "N/A"}</p>
    <p><strong>Immunization Status:</strong> ${response.immunization_status || "N/A"}</p>
    <p><strong>Current Medications:</strong> ${response.current_medications || "N/A"}</p>
`;

                document.getElementById("patient-details").innerHTML = details;
                document.getElementById("patient-modal").style.display = "block";
            }
        }
    };
    xhr.send();
}

        // Function to close the modal
        document.getElementById("close-modal").onclick = function() {
            document.getElementById("patient-modal").style.display = "none";
        }

       // document.getElementById("close-modal-btn").onclick = function() {
          //  document.getElementById("patient-modal").style.display = "none";
       // }

        // Close modal when clicking outside of the modal
        window.onclick = function(event) {
            if (event.target === document.getElementById("patient-modal")) {
                document.getElementById("patient-modal").style.display = "none";
            }
        }
    </script>
    </div>



            <div id="medication" class="tab-content">
                <h2>Medication</h2>
                <?php
                // Retrieve medication data
                $stmt = $conn->prepare("SELECT medication_name, dosage, instructions, visit_date FROM medications WHERE patient_id = ?");
                $stmt->bind_param("i", $patient_id);
                $stmt->execute();
                $med_result = $stmt->get_result();

                if ($med_result->num_rows > 0) {
                    while ($med = $med_result->fetch_assoc()) {
                        echo "<p>Medication: " . htmlspecialchars($med['medication_name']) . "</p>";
                        echo "<p>Dosage: " . htmlspecialchars($med['dosage']) . "</p>";
                        echo "<p>Instructions: " . htmlspecialchars($med['instructions']) . "</p>";
                        echo "<p>Date of prescription: " . htmlspecialchars($med['visit_date']) . "</p>";
                    }
                } else {
                    echo "<p>No medication data found.</p>";
                }
                ?>
               

            </div>

            <div id="appointments" class="tab-content">
                <h2>Appointments</h2>
                <!-- Add code to fetch and display patient appointments -->
            </div>
            <div id="vital signs" class="tab-content">
                <h2>Vital signs</h2>
      <?php
                // Initialize variables for capturing vital signs
$patient_id = $heart_rate = $blood_pressure_systolic = $blood_pressure_diastolic = $temperature = $oxygen_saturation = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Capture form data
    $patient_id = $_POST['patient_id'];
    $heart_rate = $_POST['heart_rate'];
    $blood_pressure_systolic = $_POST['blood_pressure_systolic'];
    $blood_pressure_diastolic = $_POST['blood_pressure_diastolic'];
    $temperature = $_POST['temperature'];
    $oxygen_saturation = $_POST['oxygen_saturation'];

    // Prepare the SQL query to insert the vital signs into the database
    $stmt = $conn->prepare("INSERT INTO vital_signs (patient_id, heart_rate, blood_pressure_systolic, blood_pressure_diastolic, temperature, oxygen_saturation) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiiid", $patient_id, $heart_rate, $blood_pressure_systolic, $blood_pressure_diastolic, $temperature, $oxygen_saturation);

    // Execute the query
    if ($stmt->execute()) {
        $message = "Vital signs recorded successfully!";
    } else {
        $message = "Error recording vital signs: " . $conn->error;
    }

    // Close the prepared statement
    $stmt->close();
}

// Handle patient vital signs display
if (isset($_GET['patient_id'])) {
    $patient_id = $_GET['patient_id'];

    // Prepare SQL to get all vital signs for the patient
    $stmt = $conn->prepare("SELECT * FROM vital_signs WHERE patient_id = ? ORDER BY recorded_at DESC");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
}
?>


    <h1>Capture Vital Signs</h1>
    
    <?php
    // Display message if vital signs are successfully recorded
    if (isset($message)) {
        echo "<p>$message</p>";
    }
    ?>
    
    <!-- Form to capture vital signs -->
    <form action="vital_signs.php" method="POST">
        <label for="patient_id">Patient ID:</label>
        <input type="number" name="patient_id" value="<?php echo htmlspecialchars($patient_id); ?>" required><br><br>

        <label for="heart_rate">Heart Rate (beats/min):</label>
        <input type="number" name="heart_rate" value="<?php echo htmlspecialchars($heart_rate); ?>" required><br><br>

        <label for="blood_pressure_systolic">Systolic BP (mmHg):</label>
        <input type="number" name="blood_pressure_systolic" value="<?php echo htmlspecialchars($blood_pressure_systolic); ?>" required><br><br>

        <label for="blood_pressure_diastolic">Diastolic BP (mmHg):</label>
        <input type="number" name="blood_pressure_diastolic" value="<?php echo htmlspecialchars($blood_pressure_diastolic); ?>" required><br><br>

        <label for="temperature">Temperature (°C):</label>
        <input type="number" step="0.1" name="temperature" value="<?php echo htmlspecialchars($temperature); ?>" required><br><br>

        <label for="oxygen_saturation">Oxygen Saturation (%):</label>
        <input type="number" step="0.1" name="oxygen_saturation" value="<?php echo htmlspecialchars($oxygen_saturation); ?>" required><br><br>

        <input type="submit" value="Record Vital Signs">
    </form>
    
    <hr>
    
    <?php
    // If patient ID is set, show the recorded vital signs
    if (isset($result) && $result->num_rows > 0) {
        echo "<h2>Vital Signs for Patient ID: " . htmlspecialchars($patient_id) . "</h2>";
        while ($row = $result->fetch_assoc()) {
            echo "<p>Date: " . htmlspecialchars($row['recorded_at']) . "</p>";
            echo "<p>Heart Rate: " . htmlspecialchars($row['heart_rate']) . " beats/min</p>";
            echo "<p>Blood Pressure: " . htmlspecialchars($row['blood_pressure_systolic']) . "/" . htmlspecialchars($row['blood_pressure_diastolic']) . " mmHg</p>";
            echo "<p>Temperature: " . htmlspecialchars($row['temperature']) . " °C</p>";
            echo "<p>Oxygen Saturation: " . htmlspecialchars($row['oxygen_saturation']) . " %</p>";
            echo "<hr>";
        }
    } elseif (isset($result)) {
        echo "<p>No vital signs found for this patient.</p>";
    }
    ?>
            </div>

            <div id="history" class="tab-content">
                <h2>History</h2>
                <!-- Add code to fetch and display patient's historical data -->
                <?php
// Retrieve medical history data
$stmt = $conn->prepare("SELECT allergies, chronic_conditions, family_history, surgical_history, recent_symptoms, immunization_status, current_medications FROM medicalhistory WHERE patient_id = ?");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$history_result = $stmt->get_result();

if ($history_result->num_rows > 0) {
    while ($history = $history_result->fetch_assoc()) {
        echo "<p><strong>Allergies:</strong> " . htmlspecialchars($history['allergies']) . "</p>";
        echo "<p><strong>Chronic Conditions:</strong> " . htmlspecialchars($history['chronic_conditions']) . "</p>";
        echo "<p><strong>Family History:</strong> " . htmlspecialchars($history['family_history']) . "</p>";
        echo "<p><strong>Surgical History:</strong> " . htmlspecialchars($history['surgical_history']) . "</p>";
        echo "<p><strong>Recent Symptoms:</strong> " . htmlspecialchars($history['recent_symptoms']) . "</p>";
        echo "<p><strong>Immunization Status:</strong> " . htmlspecialchars($history['immunization_status']) . "</p>";
        echo "<p><strong>Current Medications:</strong> " . htmlspecialchars($history['current_medications']) . "</p>";
       
    }
} else {
    echo "<p>No medical history data found.</p>";
}
?>

            </div>
        <?php endif; ?>
    </main>

    <footer>
        <p>&copy; 2024 HealthConnectSA. All Rights Reserved.</p>
        <p>Follow us on <a href="#">Twitter</a> | <a href="#">Facebook</a> | <a href="#">Instagram</a></p>
    </footer>

    <script>
        // JavaScript for tab switching
        function showTab(tabId) {
            var contents = document.querySelectorAll('.tab-content');
            contents.forEach(function(content) {
                content.classList.remove('active');
            });

            document.getElementById(tabId).classList.add('active');
        }
    </script>
</body>
</html> 