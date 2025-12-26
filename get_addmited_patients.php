<?php
require 'db_connect.php';

if (isset($_GET['patient_id'])) {
    $patient_id = intval($_GET['patient_id']);
    $sql = "SELECT * FROM admitted_patients WHERE patient_id = $patient_id";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $patient = $result->fetch_assoc();
        
        echo "<center><h3>Personal Information</h3></center>";
        echo "<p><strong>Full Name:</strong> " . htmlspecialchars($patient['full_name']) . "</p>";
        echo "<p><strong>Date of Birth:</strong> " . htmlspecialchars($patient['date_of_birth']) . "</p>";
        echo "<p><strong>Gender:</strong> " . htmlspecialchars($patient['gender']) . "</p>";
        echo "<p><strong>Address:</strong> " . htmlspecialchars($patient['address']) . "</p>";
        echo "<p><strong>Phone Number:</strong> " . htmlspecialchars($patient['phone_number']) . "</p>";
        echo "<p><strong>National ID:</strong> " . htmlspecialchars($patient['national_id']) . "</p>";
        echo "<p><strong>Marital Status:</strong> " . htmlspecialchars($patient['marital_status']) . "</p>";
        echo "<p><strong>Occupation:</strong> " . htmlspecialchars($patient['occupation']) . "</p>";

        echo "<center><h3>Emergency Contact Information</h3></center>";
        echo "<p><strong>Contact Name:</strong> " . htmlspecialchars($patient['emergency_contact_name']) . "</p>";
        echo "<p><strong>Relationship:</strong> " . htmlspecialchars($patient['emergency_contact_relationship']) . "</p>";
        echo "<p><strong>Contact Number:</strong> " . htmlspecialchars($patient['emergency_contact_number']) . "</p>";
        echo "<p><strong>Alternate Contact Person:</strong> " . htmlspecialchars($patient['alternate_contact_person']) . "</p>";
        echo "<p><strong>Primary Care Provider:</strong> " . htmlspecialchars($patient['primary_care_provider']) . "</p>";

        echo "<center><h3>Health Insurance Information</h3></center>";
        echo "<p><strong>Insurance Provider:</strong> " . htmlspecialchars($patient['insurance_provider']) . "</p>";
        echo "<p><strong>Policy Number:</strong> " . htmlspecialchars($patient['insurance_policy_number']) . "</p>";
        echo "<p><strong>Policyholder Name:</strong> " . htmlspecialchars($patient['policyholder_name']) . "</p>";
        echo "<p><strong>Authorization Details:</strong> " . htmlspecialchars($patient['authorization_details']) . "</p>";
        echo "<p><strong>Preferred Payment Method:</strong> " . htmlspecialchars($patient['preferred_payment_method']) . "</p>";

        echo "<center><h3>Admission Information</h3></center>";
        echo "<p><strong>Admission ID:</strong> " . htmlspecialchars($patient['admission_id']) . "</p>";
        echo "<p><strong>Reason for Admission:</strong> " . htmlspecialchars($patient['reason_for_admission']) . "</p>";
        echo "<p><strong>Primary Diagnosis:</strong> " . htmlspecialchars($patient['primary_diagnosis']) . "</p>";
        echo "<p><strong>Ward:</strong> " . htmlspecialchars($patient['ward']) . "</p>";
        echo "<p><strong>Date of Admission:</strong> " . htmlspecialchars($patient['date_of_admission']) . "</p>";
        echo "<p><strong>Date of Discharge:</strong> " . htmlspecialchars($patient['date_of_discharge']) . "</p>";

        echo "<center><h3>Medical History</h3></center>";
        echo "<p><strong>Chronic Conditions:</strong> " . htmlspecialchars($patient['chronic_conditions']) . "</p>";
        echo "<p><strong>Surgical History:</strong> " . htmlspecialchars($patient['surgical_history']) . "</p>";
        echo "<p><strong>Past Hospitalizations:</strong> " . htmlspecialchars($patient['past_hospitalizations']) . "</p>";
        echo "<p><strong>Allergies:</strong> " . htmlspecialchars($patient['allergies']) . "</p>";
        echo "<p><strong>Current Medications:</strong> " . htmlspecialchars($patient['current_medications']) . "</p>";
        echo "<p><strong>Recent Symptoms:</strong> " . htmlspecialchars($patient['recent_symptoms']) . "</p>";
        echo "<p><strong>Family Medical History:</strong> " . htmlspecialchars($patient['family_medical_history']) . "</p>";
        echo "<p><strong>Immunization Status:</strong> " . htmlspecialchars($patient['immunization_status']) . "</p>";

        echo "<center><h3>Lifestyle Information</h3></center>";
        echo "<p><strong>Smoking Status:</strong> " . htmlspecialchars($patient['smoking_status']) . "</p>";
        echo "<p><strong>Alcohol Consumption:</strong> " . htmlspecialchars($patient['alcohol_consumption']) . "</p>";
        echo "<p><strong>Drug Use:</strong> " . htmlspecialchars($patient['drug_use']) . "</p>";
        echo "<p><strong>Dietary Restrictions:</strong> " . htmlspecialchars($patient['dietary_restrictions']) . "</p>";

        echo "<center><h3>Legal and Consent Information</h3></center>";
        echo "<p><strong>Consent for Treatment:</strong> " . htmlspecialchars($patient['consent_treatment']) . "</p>";
        echo "<p><strong>Advance Directives:</strong> " . htmlspecialchars($patient['advance_directives']) . "</p>";
        echo "<p><strong>Information Release Authorization:</strong> " . htmlspecialchars($patient['information_release']) . "</p>";
        echo "<p><strong>HIPAA Compliance:</strong> " . htmlspecialchars($patient['hipaa_compliance']) . "</p>";

        echo "<center><h3>Special Needs</h3></center>";
        echo "<p><strong>Mobility Assistance:</strong> " . htmlspecialchars($patient['mobility_assistance']) . "</p>";
        echo "<p><strong>Language Needs:</strong> " . htmlspecialchars($patient['language_needs']) . "</p>";
        echo "<p><strong>Disability Accommodations:</strong> " . htmlspecialchars($patient['disability_accommodations']) . "</p>";

        echo "<center><h3>Initial Observations</h3></center>";
        echo "<p><strong>Physician's Notes:</strong> " . htmlspecialchars($patient['physician_notes']) . "</p>";
        echo "<p><strong>Vital Signs:</strong> " . htmlspecialchars($patient['vital_signs']) . "</p>";
        echo "<p><strong>Initial Test Orders:</strong> " . htmlspecialchars($patient['initial_test_orders']) . "</p>";
    } else {
        echo "No patient details found.";
    }
} else {
    echo "Invalid patient ID.";
}
?>
