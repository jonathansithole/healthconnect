<?php
// Database connection
require 'db_connection.php';

// Retrieve existing patient data using patient_id from URL
$patient_id = $_GET['patient_id'];
$sql = "SELECT * FROM patientfiles WHERE patient_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $patient_id);
$stmt->execute();
$result = $stmt->get_result();
$patient = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthConnectSA - Patient Management</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="stylesheader.css">
    <link rel="stylesheet" href="sidebar.css">
</head>
<body>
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
            <li><a href="patient_management.php"><img src="img/registration.png" alt="View Patient Files" class="sidebar-icon">View Patient Files</a></li>
            <li><a href="patient_management.php"><img src="img/manage.png" alt="Manage Patients" class="sidebar-icon">Manage Patients</a></li>
            <li><a href="medication_management.php"><img src="img/medication.png" alt="Medication Management" class="sidebar-icon">Medication</a></li>
            <li><a href="intake_discharge.php"><img src="img/discharge.png" alt="Intake & Discharge" class="sidebar-icon">Intake & Discharge</a></li>
            <li><a href="real_time_tracking.php"><img src="img/tracking.png" alt="Real-Time Tracking" class="sidebar-icon">Real-Time Tracking</a></li>
            <li><a href="dashboard.php"><img src="img/dashboard.png" alt="Dashboard" class="sidebar-icon">Dashboard</a></li>
        </ul>
    </nav>
</div>

<main>
    <h2>Admit Patient</h2>
    <form action="process_admission.php" method="post">
        <input type="hidden" name="patient_id" value="<?= $patient['patient_id'] ?>">

        <h3>Patient Identification and Demographics</h3>
        <label>Full Name: <input type="text" name="name" value="<?= $patient['name'] ?>" readonly></label><br>
        <label>Date of Birth: <input type="date" name="dob" value="<?= $patient['dob'] ?>" readonly></label><br>
        <label>Gender: <input type="text" name="gender" value="<?= $patient['gender'] ?>" readonly></label><br>
        <label>Address: <input type="text" name="address" value="<?= $patient['address'] ?>"></label><br>
        <label>Phone Number: <input type="text" name="contact" value="<?= $patient['contact'] ?>"></label><br>
        <label>ID number: <input type="text" name="national_id" value="<?= $patient['id_number'] ?>"></label><br>
        <label>Marital Status: <input type="text" name="marital_status" required></label><br>
        <label>Occupation: <input type="text" name="occupation" required></label><br>

        <h3>Contact and Emergency Information</h3>
        <label>Emergency Contact Name: <input type="text" name="emergency_contact_name" required></label><br>
        <label>Relationship to Patient: <input type="text" name="emergency_contact_relationship" required></label><br>
        <label>Emergency Contact contact: <input type="text" name="emergency_contact_number" required></label><br>
        <label>Primary Care Provider/Referring Doctor: <input type="text" name="primary_care_provider" required></label><br>

        <h3>Health Insurance and Billing Information</h3>
        <label>Insurance Provider Name: <input type="text" name="insurance_provider" required></label><br>
        <label>Insurance Policy contact: <input type="text" name="insurance_policy_number" required></label><br>
        <label>Policyholder Name: <input type="text" name="policyholder_name" required></label><br>
        <label>Authorization Details: <input type="text" name="authorization_details" required></label><br>
        <label>Preferred Payment Method: <input type="text" name="payment_method" required></label><br>

        <h3>Medical History and Presenting Condition</h3>
        <label>Reason for Admission: <input type="text" name="reason_for_admission" required></label><br>
        <label>Primary Diagnosis: <input type="text" name="primary_diagnosis" required></label><br>
        <label>Chronic Conditions: <textarea name="chronic_conditions" required></textarea></label><br>
        <label>Surgical History: <textarea name="surgical_history" required></textarea></label><br>
        <label>Past Hospitalizations: <textarea name="past_hospitalizations" required></textarea></label><br>
        <label>Allergies: <textarea name="allergies" required></textarea></label><br>
        <label>Current Medications: <textarea name="current_medications" required></textarea></label><br>
        <label>Recent Symptoms: <textarea name="recent_symptoms" required></textarea></label><br>
        <label>Family Medical History: <textarea name="family_medical_history" required></textarea></label><br>
        <label>Immunization Status: <textarea name="immunization_status" required></textarea></label><br>

        <h3>Lifestyle and Social Information</h3>
        <label>Smoking Status: <input type="text" name="smoking_status" required></label><br>
        <label>Alcohol Consumption: <input type="text" name="alcohol_consumption" required></label><br>
        <label>Drug Use: <input type="text" name="drug_use" required></label><br>
        <label>Dietary Restrictions: <textarea name="dietary_restrictions" required></textarea></label><br>

        <h3>Consent Forms and Legal Documentation</h3>
        <label>Consent for Treatment: <input type="checkbox" name="consent_treatment" required></label><br>
        <label>Advance Directives/Living Will: <input type="checkbox" name="advance_directives" required></label><br>
        <label>Authorization for Information Release: <input type="checkbox" name="information_release" required></label><br>
        <label>HIPAA/Privacy Compliance: <input type="checkbox" name="hipaa_compliance" required></label><br>

        <h3>Special Needs or Assistance Requirements</h3>
        <label>Mobility Assistance Needs: <textarea name="mobility_assistance" required></textarea></label><br>
        <label>Language/Communication Needs: <textarea name="language_needs" required></textarea></label><br>
        <label>Disability Accommodations: <textarea name="disability_accommodations" required></textarea></label><br>

        <h3>Admission-Specific Notes and Initial Observations</h3>
        <label>Admitting Physician's Initial Notes: <textarea name="physician_notes" required></textarea></label><br>
        <label>Vital Signs at Admission:</label><br>

    <textarea id="vitalSigns" name="vital_signs" class="vital-signs-textarea" required readonly></textarea>
    <br>
   
        <label>Initial Test Orders: <textarea name="initial_test_orders" required></textarea></label><br>

        <h3>Additional Information</h3>
        <label>Ward: <input type="text" name="ward" required></label><br>
       
        <input type="submit" value="Submit Admission">
    </form>
</main>

<footer>
    <p>&copy; 2024 HealthConnectSA. All Rights Reserved.</p>
    <p>Follow us on <a href="#">Twitter</a> | <a href="#">Facebook</a> | <a href="#">Instagram</a></p>
</footer>
</body>
<style>
/* Main content styles */
.main {
    margin: 20px auto; /* Center horizontally and add vertical spacing */
    padding: 20px;
    max-width: 100%; /* Set a maximum width */
    background-color: #fff;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    box-sizing: border-box;
}

        .vital-signs-textarea {
            width: 100%;
            height: 180px;
            font-family: monospace; /* Monospaced font for alignment */
            font-size: 14px;
            line-height: 1.5;
            resize: none;
        }
/* Form container styles */
form {
    
    max-width: 100%; /* Limit form width to prevent overflow */
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px; /* Space between form elements */
    padding: 20px;
    background-color: #fff;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    box-sizing: border-box;
}

/* Form section heading */
h3 {
    font-size: 18px;
    color: #005f6b;
    margin-bottom: 5px;
    grid-column: span 2; /* Span full width in grid */
}

/* Label styles */
label {
    font-size: 15px;
    margin-bottom: 8px;
    color: #333;
}

/* Input and textarea styling */
input[type="text"],
input[type="date"],
input[type="checkbox"],
textarea {
    width: 100%; /* Full width in grid */
    padding: 8px;
    margin-top: 5px;
    margin-bottom: 15px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 14px;
    color: #333;
    box-sizing: border-box;
}

/* Textarea height and resize control */
textarea {
    min-height: 50px; /* Smaller height for textareas */
    resize: vertical;
}

/* Submit button styling */
input[type="submit"] {
    background-color: #005f6b;
    color: white;
    padding: 10px 18px;
    font-size: 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    grid-column: span 2; /* Span full width in grid */
    margin-top: 10px;
    transition: background-color 0.3s;
}

input[type="submit"]:hover {
    background-color: #003d44;
}

/* Responsive adjustments */
@media screen and (max-width: 768px) {
    .main {
        margin-left: 0; /* Remove sidebar offset on small screens */
        padding: 15px;
    }

    form {
        grid-template-columns: 1fr; /* Stack form fields vertically */
        width: 100%;
    }

    input[type="submit"] {
        width: 100%; /* Full width on smaller screens */
    }
}

</style>
<script>
        // Set initial content with labels on separate lines
        const initialContent = `Pain: 
Pulse: 
Temperature: 
Blood Pressure: 
Saturation: 
Oxygen Percentage: 
Level of Consciousness: `;
        
        const vitalSignsTextarea = document.getElementById('vitalSigns');
        vitalSignsTextarea.value = initialContent;

        // Enable editing only for user input
        function enableEdit() {
            vitalSignsTextarea.readOnly = false; // Allow editing after click
        }

        // Function to capture user input for saving
        function saveVitals() {
            const lines = vitalSignsTextarea.value.split('\n');

            const vitalSignsData = {};
            lines.forEach(line => {
                const [label, value] = line.split(':');
                vitalSignsData[label.trim()] = value ? value.trim() : ''; // Store each label and user input
            });

            // Convert to JSON for single-column storage
            const vitalSignsJson = JSON.stringify(vitalSignsData);
            console.log("Vital Signs Data to be saved:", vitalSignsJson);

            // Reset readonly to prevent further editing
            vitalSignsTextarea.readOnly = true;

            // Example: send vitalSignsJson to server or database function
            // saveVitalSignsToDatabase(vitalSignsJson);
        }
   // Set textarea to be editable after first click
   vitalSignsTextarea.addEventListener('click', () => {
            vitalSignsTextarea.readOnly = false; // Make editable on click
        });

        // Optional: Automatically reset textarea content on double-click
        vitalSignsTextarea.addEventListener('dblclick', () => {
            vitalSignsTextarea.value = initialContent;
        });
    </script>

</html>
