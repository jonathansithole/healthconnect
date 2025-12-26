<?php
// Include the database connection
require 'db_connect';

if (isset($_GET['query'])) {
    $query = $_GET['query'];

    // Prepare the SQL query to search for patients by name, ID number, or patient ID
    $sql = "SELECT * FROM patientfiles WHERE name LIKE ? OR id_number LIKE ? OR patient_id LIKE ?";
    $stmt = $conn->prepare($sql);
    $search_term = "%" . $query . "%"; // Search with wildcards
    $stmt->bind_param("sss", $search_term, $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();

    $patients = [];

    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }

    // Return the search results as a JSON response
    echo json_encode($patients);
} else {
    echo json_encode([]);
}

// Close the database connection
$conn->close();
?>
