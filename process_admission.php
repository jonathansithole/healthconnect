<?php
// Include database connection
include 'db_connect';

// Start session to manage user sessions if needed
session_start();

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and sanitize form data
    $patient_id = mysqli_real_escape_string($conn, $_POST['patient_id']);
    $full_name = mysqli_real_escape_string($conn, $_POST['name']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['dob']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact']);
    $national_id = mysqli_real_escape_string($conn, $_POST['national_id']);
    $marital_status = mysqli_real_escape_string($conn, $_POST['marital_status']);
    $occupation = mysqli_real_escape_string($conn, $_POST['occupation']);

    // Emergency Contact Information
    $emergency_contact_name = mysqli_real_escape_string($conn, $_POST['emergency_contact_name']);
    $emergency_contact_relationship = mysqli_real_escape_string($conn, $_POST['emergency_contact_relationship']);
    $emergency_contact_number = mysqli_real_escape_string($conn, $_POST['emergency_contact_number']);
    $primary_care_provider = mysqli_real_escape_string($conn, $_POST['primary_care_provider']);

    // Health Insurance and Billing Information
    $insurance_provider = mysqli_real_escape_string($conn, $_POST['insurance_provider']);
    $insurance_policy_number = mysqli_real_escape_string($conn, $_POST['insurance_policy_number']);
    $policyholder_name = mysqli_real_escape_string($conn, $_POST['policyholder_name']);
    $authorization_details = mysqli_real_escape_string($conn, $_POST['authorization_details']);
    $preferred_payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);

    // Medical History and Presenting Condition
    $reason_for_admission = mysqli_real_escape_string($conn, $_POST['reason_for_admission']);
    $primary_diagnosis = mysqli_real_escape_string($conn, $_POST['primary_diagnosis']);
    $chronic_conditions = mysqli_real_escape_string($conn, $_POST['chronic_conditions']);
    $surgical_history = mysqli_real_escape_string($conn, $_POST['surgical_history']);
    $past_hospitalizations = mysqli_real_escape_string($conn, $_POST['past_hospitalizations']);
    $allergies = mysqli_real_escape_string($conn, $_POST['allergies']);
    $current_medications = mysqli_real_escape_string($conn, $_POST['current_medications']);
    $recent_symptoms = mysqli_real_escape_string($conn, $_POST['recent_symptoms']);
    $family_medical_history = mysqli_real_escape_string($conn, $_POST['family_medical_history']);
    $immunization_status = mysqli_real_escape_string($conn, $_POST['immunization_status']);

    // Lifestyle and Social Information
    $smoking_status = mysqli_real_escape_string($conn, $_POST['smoking_status']);
    $alcohol_consumption = mysqli_real_escape_string($conn, $_POST['alcohol_consumption']);
    $drug_use = mysqli_real_escape_string($conn, $_POST['drug_use']);
    $dietary_restrictions = mysqli_real_escape_string($conn, $_POST['dietary_restrictions']);

    // Consent Forms and Legal Documentation
    $consent_treatment = isset($_POST['consent_treatment']) ? 1 : 0;
    $advance_directives = isset($_POST['advance_directives']) ? 1 : 0;
    $information_release = isset($_POST['information_release']) ? 1 : 0;
    $hipaa_compliance = isset($_POST['hipaa_compliance']) ? 1 : 0;

    // Special Needs or Assistance Requirements
    $mobility_assistance = mysqli_real_escape_string($conn, $_POST['mobility_assistance']);
    $language_needs = mysqli_real_escape_string($conn, $_POST['language_needs']);
    $disability_accommodations = mysqli_real_escape_string($conn, $_POST['disability_accommodations']);

    // Admission-Specific Notes and Initial Observations
    $physician_notes = mysqli_real_escape_string($conn, $_POST['physician_notes']);
    $vital_signs = mysqli_real_escape_string($conn, $_POST['vital_signs']);
    $initial_test_orders = mysqli_real_escape_string($conn, $_POST['initial_test_orders']);
    
    // Admission-Specific Details
    $ward = mysqli_real_escape_string($conn, $_POST['ward']);
    $date_of_admission = date("Y-m-d H:i:s"); // Admission date in MySQL timestamp format

    // Check if the database connection is valid
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }

    // SQL statement to insert data
    $sql = "INSERT INTO admitted_patients (patient_id, full_name, date_of_birth, gender, address, phone_number, national_id, marital_status, occupation,
        emergency_contact_name, emergency_contact_relationship, emergency_contact_number, primary_care_provider,
        insurance_provider, insurance_policy_number, policyholder_name, authorization_details, preferred_payment_method,
        reason_for_admission, primary_diagnosis, chronic_conditions, surgical_history, past_hospitalizations, allergies,
        current_medications, recent_symptoms, family_medical_history, immunization_status, smoking_status, alcohol_consumption,
        drug_use, dietary_restrictions, consent_treatment, advance_directives, information_release, hipaa_compliance,
        mobility_assistance, language_needs, disability_accommodations, physician_notes, vital_signs, initial_test_orders, ward, date_of_admission)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?)";

    // Prepare the statement
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        die("Error preparing the statement: " . $conn->error);
    }

    // Bind parameters
    $stmt->bind_param("ssssssssssssssssssssssssssssssssssssssssssss", 
        $patient_id, $full_name, $date_of_birth, $gender, $address, $contact, $national_id, $marital_status, $occupation,
        $emergency_contact_name, $emergency_contact_relationship, $emergency_contact_number, $primary_care_provider,
        $insurance_provider, $insurance_policy_number, $policyholder_name, $authorization_details, $preferred_payment_method,
        $reason_for_admission, $primary_diagnosis, $chronic_conditions, $surgical_history, $past_hospitalizations, $allergies,
        $current_medications, $recent_symptoms, $family_medical_history, $immunization_status, $smoking_status, $alcohol_consumption,
        $drug_use, $dietary_restrictions, $consent_treatment, $advance_directives, $information_release, $hipaa_compliance,
        $mobility_assistance, $language_needs, $disability_accommodations, $physician_notes, $vital_signs, $initial_test_orders, $ward, $date_of_admission);

    // Execute statement
    if ($stmt->execute()) {
        echo "<script type='text/javascript'>
        alert('Patient admission details saved successfully.');
        window.location.href = 'admitted_patients.php';
      </script>";
    } else {
        echo "Error: " . $stmt->error;
    }

    // Close connection
    $stmt->close();
    $conn->close();
}
?>
