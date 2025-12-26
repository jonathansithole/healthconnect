<?php
// Include the database connection
require 'db_connect';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Capture form data
    $name = $_POST['name'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $contact = $_POST['contact'];
    $id_number = $_POST['id_number'];
    $address = $_POST['address'];
    $allergies = $_POST['allergies'];
    $chronic_conditions = $_POST['chronic_conditions'];
    $family_history = $_POST['family_history'];  // Ensure this field is defined in the form
    $surgical_history = $_POST['surgical_history'];
    $recent_symptoms = $_POST['recent_symptoms'];
    $immunization_status = $_POST['immunization_status'];
    $current_medications = $_POST['current_medications'];
    $emergency_contact_name = $_POST['emergency_contact_name'];
    $emergency_contact_number = $_POST['emergency_contact_number'];

    // Insert patient data into the patientfiles table
    $stmt = $conn->prepare("INSERT INTO patientfiles (name, dob, gender, contact, id_number, address) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt === false) {
        die("Prepare failed: " . htmlspecialchars($conn->error));
    }
    $stmt->bind_param("ssssss", $name, $dob, $gender, $contact, $id_number, $address);

    if ($stmt->execute()) {
        $patient_id = $stmt->insert_id;
    
        // Insert additional data into MedicalDetails table
        $stmt = $conn->prepare("INSERT INTO Medicalhistory (patient_id, allergies, chronic_conditions, family_history, surgical_history, recent_symptoms, immunization_status, current_medications) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
        $stmt->bind_param("isssssss", $patient_id, $allergies, $chronic_conditions, $family_history, $surgical_history, $recent_symptoms, $immunization_status, $current_medications);
    
        if ($stmt->execute()) {
            // Insert emergency contact information
            $stmt = $conn->prepare("INSERT INTO EmergencyContacts (patient_id, emergency_contact_name, emergency_contact_number) VALUES (?, ?, ?)");
            if ($stmt === false) {
                die("Prepare failed: " . htmlspecialchars($conn->error));
            }
            $stmt->bind_param("iss", $patient_id, $emergency_contact_name, $emergency_contact_number);
            if ($stmt->execute()) {
                echo "<script>alert('Patient registered successfully.');</script>";
            } else {
                echo "<script>alert('Error in inserting emergency contact: " . htmlspecialchars($stmt->error) . "');</script>";
            }
        } else {
            echo "<script>alert('Error in inserting medical details: " . htmlspecialchars($stmt->error) . "');</script>";
        }
    } else {
        echo "<script>alert('Error in inserting patient data: " . htmlspecialchars($stmt->error) . "');</script>";
    }
    
    // Close the statement and connection
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthConnectSA - Register Patient</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="stylesheader.css">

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

    <main>
        <h1>Register New Patient</h1>
        <form action="register_patient.php" method="post">

            <h2>Personal Information</h2>
            <label for="name">Patient Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="dob">Date of Birth:</label>
            <input type="date" id="dob" name="dob" required>

            <label for="gender">Gender:</label>
            <select id="gender" name="gender" required>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
            </select>

            <label for="contact">Contact Number:</label>
            <input type="tel" id="contact" name="contact" required>

            <label for="id_number">ID Number:</label>
            <input type="text" id="id_number" name="id_number" required>

            <label for="address">Address:</label>
            <input type="text" id="address" name="address" required>

            <h2>Medical Information</h2>
            <h3>Current Health</h3>
            <label for="allergies">Known Allergies:</label>
            <textarea id="allergies" name="allergies"></textarea>

            <label for="chronic_conditions">Chronic Conditions:</label>
            <textarea id="chronic_conditions" name="chronic_conditions"></textarea>

            <label for="family_history">History of family illness:</label>
            <textarea id="family_history" name="family_history"></textarea>

            <label for="surgical_history">Surgical History:</label>
            <textarea id="surgical_history" name="surgical_history"></textarea>

            <label for="recent_symptoms">Recent Symptoms:</label>
            <textarea id="recent_symptoms" name="recent_symptoms"></textarea>

            <label for="immunization_status">Immunization Status:</label>
            <textarea id="immunization_status" name="immunization_status"></textarea>

            <label for="current_medications">Current Medications:</label>
            <textarea id="current_medications" name="current_medications"></textarea>

            <h2>Emergency Contact</h2>
            <label for="emergency_contact_name">Emergency Contact Name:</label>
            <input type="text" id="emergency_contact_name" name="emergency_contact_name" required>

            <label for="emergency_contact_number">Emergency Contact Number:</label>
            <input type="tel" id="emergency_contact_number" name="emergency_contact_number" required>

            <input type="submit" value="Register Patient">
        </form>
    </main>

    <footer>
        <p>&copy; 2024 HealthConnectSA. All Rights Reserved.</p>
    </footer>
</body>

<style>
    /* Main content styles */
    main {
        padding: 20px;
        flex: 1;
    }

    h1 {
        text-align: center;
        margin-bottom: 20px;
    }

    form {
        max-width: 600px;
        margin: 0 auto;
        background: #fff;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
    }

    input[type="text"],
    input[type="date"],
    input[type="tel"],
    select,
    textarea {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        border: 1px solid #ddd;
        border-radius: 5px;
        box-sizing: border-box;
        font-size: 16px;
    }

    input[type="submit"] {
        background-color: #5fb611;
        color: white;
        border: none;
        padding: 10px 20px;
        cursor: pointer;
        font-size: 16px;
        border-radius: 5px;
        width: 100%;
    }

    input[type="submit"]:hover {
        background-color: #4cae4f;
    }
</style>
</html>
