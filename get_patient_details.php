<?php
// Include the database connection
require 'db_connect';

// Check if 'patient_id' is provided in the URL
if (isset($_GET['patient_id'])) {
    $patient_id = $_GET['patient_id'];

    // SQL query to fetch patient details from all relevant tables
    $sql = "
        SELECT 
            p.patient_id, p.name, p.dob, p.gender, p.contact, p.id_number, p.address, p.registration_date,
            e.emergency_contact_name, e.emergency_contact_number,
            m.history_id, m.allergies, m.chronic_conditions, m.family_history, m.surgical_history, 
            m.recent_symptoms, m.immunization_status, m.current_medications
        FROM patientfiles p
        LEFT JOIN emergencycontacts e ON p.patient_id = e.patient_id
        LEFT JOIN medicalhistory m ON p.patient_id = m.patient_id
        WHERE p.patient_id = ?
    ";

    // Prepare and execute the statement
    if ($stmt = $conn->prepare($sql)) {
        // Bind the parameter
        $stmt->bind_param("s", $patient_id);

        // Execute the query
        $stmt->execute();

        // Get the result
        $result = $stmt->get_result();

        // Check if a patient record was found
        if ($result->num_rows > 0) {
            // Fetch the patient details
            $patient_details = $result->fetch_assoc();

            // Send back the patient details as JSON
            echo json_encode($patient_details);
        } else {
            // If no data found, return a 'not found' message
            echo json_encode(['error' => 'Patient not found']);
        }

        // Close the statement
        $stmt->close();
    } else {
        // Return error if query preparation failed
        echo json_encode(['error' => 'Database query failed']);
    }

    // Close the database connection
    $conn->close();
} else {
    // Return error if no 'patient_id' parameter is provided
    echo json_encode(['error' => 'No patient ID provided']);
}
?>
