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

// HANDLE FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $status = $_POST['status']; 
    $patient_id = $_POST['patient_id']; // Unified name for ID
    
    // --- DISCHARGE LOGIC ---
    if ($status === 'discharge') {
        $notes = $_POST['notes'];
        $signature = $_POST['signature'];
        
        // Fetch current data to archive
        $stmt_fetch = $conn->prepare("SELECT * FROM admitted_patients WHERE patient_id = ?");
        $stmt_fetch->bind_param("i", $patient_id);
        $stmt_fetch->execute();
        $res = $stmt_fetch->get_result();

        if ($res->num_rows > 0) {
            $data = $res->fetch_assoc();
            
            // Insert into History (Archiving)
            // We update the discharge date to NOW() and add the discharge signature
            $sql_hist = "INSERT INTO admission_history (
                patient_id, full_name, date_of_birth, gender, address, phone_number, national_id, marital_status, occupation, 
                emergency_contact_name, emergency_contact_relationship, emergency_contact_number, alternate_contact_person, 
                primary_care_provider, insurance_provider, insurance_policy_number, policyholder_name, authorization_details, 
                preferred_payment_method, reason_for_admission, primary_diagnosis, chronic_conditions, surgical_history, 
                past_hospitalizations, allergies, current_medications, recent_symptoms, family_medical_history, immunization_status, 
                smoking_status, alcohol_consumption, drug_use, dietary_restrictions, consent_treatment, advance_directives, 
                information_release, hipaa_compliance, mobility_assistance, language_needs, disability_accommodations, 
                physician_notes, vital_signs, initial_test_orders, ward, date_of_admission, date_of_discharge, signature) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)";

            $stmt_hist = $conn->prepare($sql_hist);
            // Bind parameters (mostly strings 's', IDs 'i', checkboxes 'i')
            // Note: $notes is used as the final physician note for discharge
            $stmt_hist->bind_param("issssssssssssssssssssssssssssssssssssssssssssss",
                $data['patient_id'], $data['full_name'], $data['date_of_birth'], $data['gender'], $data['address'], 
                $data['phone_number'], $data['national_id'], $data['marital_status'], $data['occupation'], 
                $data['emergency_contact_name'], $data['emergency_contact_relationship'], $data['emergency_contact_number'], 
                $data['alternate_contact_person'], $data['primary_care_provider'], $data['insurance_provider'], 
                $data['insurance_policy_number'], $data['policyholder_name'], $data['authorization_details'], 
                $data['preferred_payment_method'], $data['reason_for_admission'], $data['primary_diagnosis'], 
                $data['chronic_conditions'], $data['surgical_history'], $data['past_hospitalizations'], $data['allergies'], 
                $data['current_medications'], $data['recent_symptoms'], $data['family_medical_history'], $data['immunization_status'], 
                $data['smoking_status'], $data['alcohol_consumption'], $data['drug_use'], $data['dietary_restrictions'], 
                $data['consent_treatment'], $data['advance_directives'], $data['information_release'], $data['hipaa_compliance'], 
                $data['mobility_assistance'], $data['language_needs'], $data['disability_accommodations'], 
                $notes, $data['vital_signs'], $data['initial_test_orders'], $data['ward'], 
                $data['date_of_admission'], $signature
            );

            if ($stmt_hist->execute()) {
                // Delete from Active
                $conn->query("DELETE FROM admitted_patients WHERE patient_id = $patient_id");
                $message = "Patient Discharged Successfully.";
                $msg_type = "success";
            } else {
                $message = "Error Archiving: " . $conn->error;
                $msg_type = "error";
            }
        } else {
            $message = "Patient not found in Admitted list.";
            $msg_type = "error";
        }
    }

    // --- INTAKE LOGIC ---
    elseif ($status === 'intake') {
        // Check if already admitted
        $chk = $conn->query("SELECT patient_id FROM admitted_patients WHERE patient_id = '$patient_id'");
        if ($chk->num_rows > 0) {
            $message = "Patient is ALREADY admitted.";
            $msg_type = "error";
        } else {
            // Prepare massive INSERT
            $sql_intake = "INSERT INTO admitted_patients (
                patient_id, full_name, date_of_birth, gender, address, phone_number, national_id, marital_status, occupation,
                emergency_contact_name, emergency_contact_relationship, emergency_contact_number, alternate_contact_person,
                primary_care_provider, insurance_provider, insurance_policy_number, policyholder_name, authorization_details, preferred_payment_method,
                ward, date_of_admission, reason_for_admission, primary_diagnosis, 
                chronic_conditions, surgical_history, past_hospitalizations, allergies, current_medications, recent_symptoms, family_medical_history, immunization_status,
                smoking_status, alcohol_consumption, drug_use, dietary_restrictions,
                consent_treatment, advance_directives, information_release, hipaa_compliance,
                mobility_assistance, language_needs, disability_accommodations,
                physician_notes, vital_signs, initial_test_orders
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

            $stmt = $conn->prepare($sql_intake);
            
            // Collect Checkboxes (isset ? 1 : 0)
            $consent = isset($_POST['consent_treatment']) ? 1 : 0;
            $advance = isset($_POST['advance_directives']) ? 1 : 0;
            $release = isset($_POST['information_release']) ? 1 : 0;
            $hipaa = isset($_POST['hipaa_compliance']) ? 1 : 0;
            // Collect other fields
            $stmt->bind_param("isssssssssssssssssssssssssssssssssssssiiiisss",
                $patient_id, $_POST['full_name'], $_POST['date_of_birth'], $_POST['gender'], $_POST['address'], $_POST['phone_number'], $_POST['national_id'], $_POST['marital_status'], $_POST['occupation'],
                $_POST['ec_name'], $_POST['ec_rel'], $_POST['ec_num'], $_POST['ec_alt'],
                $_POST['pcp'], $_POST['ins_provider'], $_POST['ins_policy'], $_POST['ins_holder'], $_POST['ins_auth'], $_POST['payment_method'],
                $_POST['ward'], $_POST['reason'], $_POST['diagnosis'],
                $_POST['chronic'], $_POST['surgical'], $_POST['hospitalizations'], $_POST['allergies'], $_POST['medications'], $_POST['symptoms'], $_POST['family_history'], $_POST['immunization'],
                $_POST['smoking'], $_POST['alcohol'], $_POST['drugs'], $_POST['diet'],
                $consent, $advance, $release, $hipaa,
                $_POST['mobility'], $_POST['language'], $_POST['disability'],
                $_POST['notes_intake'], $_POST['vitals'], $_POST['tests']
            );

            if ($stmt->execute()) {
                $message = "Patient Admitted Successfully.";
                $msg_type = "success";
            } else {
                $message = "Error Admitting: " . $stmt->error;
                $msg_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HealthConnectSA - Intake & Discharge</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <style>
        /* CSS RESET & VARIABLES */
        :root { --primary-color: #5fb611; --bg-color: #f4f6f9; --sidebar-width: 250px; --header-height: 70px; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: var(--bg-color); display: flex; height: 100vh; overflow: hidden; }

        /* SIDEBAR & HEADER (Fixed) */
        .sidebar { width: var(--sidebar-width); background: #fff; height: 100%; display: flex; flex-direction: column; border-right: 1px solid #ddd; }
        .sidebar-brand { height: var(--header-height); display: flex; align-items: center; padding: 0 25px; gap: 10px; border-bottom: 1px solid #f0f0f0; }
        .sidebar-brand i, .sidebar-brand h2 { color: var(--primary-color); }
        .sidebar-menu { list-style: none; padding-top: 20px; flex: 1; overflow-y: auto; }
        .sidebar-menu a { display: flex; align-items: center; padding: 12px 25px; color: #333; text-decoration: none; transition: 0.2s; gap: 15px; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: #f0f9eb; color: var(--primary-color); border-left: 4px solid var(--primary-color); }
        
        .main-content { flex: 1; display: flex; flex-direction: column; height: 100%; overflow: hidden; }
        header { height: var(--header-height); background: #fff; display: flex; justify-content: space-between; align-items: center; padding: 0 30px; border-bottom: 1px solid #ddd; }

        /* FORM AREA */
        main { flex: 1; padding: 20px; display: flex; justify-content: center; overflow: hidden; }
        
        .form-container {
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            width: 100%;
            max-width: 900px;
            max-height: 100%;
            overflow-y: auto; /* Internal scroll for the long form */
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 1px solid #eee;
        }

        h1 { margin-bottom: 20px; color: #333; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; }

        /* Grid Layouts */
        .row { display: flex; gap: 15px; margin-bottom: 15px; }
        .col { flex: 1; display: flex; flex-direction: column; }
        .col-3 { flex: 0 0 32%; } /* 3 columns */
        
        label { margin-bottom: 5px; font-weight: 600; font-size: 0.85rem; color: #555; }
        input, select, textarea { padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.9rem; width: 100%; }
        textarea { resize: vertical; height: 60px; }

        /* Collapsible Sections */
        details { margin-bottom: 15px; border: 1px solid #eee; border-radius: 5px; overflow: hidden; }
        summary { background: #f9f9f9; padding: 10px 15px; cursor: pointer; font-weight: bold; color: var(--primary-color); outline: none; }
        summary:hover { background: #f0f9eb; }
        .details-content { padding: 15px; background: #fff; }

        /* Buttons */
        .btn-load { background: #333; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; margin-top: 23px; }
        .btn-submit { background: var(--primary-color); color: white; padding: 12px; border: none; border-radius: 5px; font-size: 1rem; font-weight: bold; cursor: pointer; width: 100%; margin-top: 20px; }
        .btn-submit:hover { background-color: #4cae4f; }

        /* Alerts */
        .alert { padding: 10px; margin-bottom: 15px; border-radius: 4px; text-align: center; }
        .alert.success { background: #d1fae5; color: #065f46; }
        .alert.error { background: #fee2e2; color: #991b1b; }

        /* Signature */
        canvas { width: 100%; height: 100px; border: 2px dashed #ccc; background: #fafafa; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand"><i class="fas fa-heartbeat"></i> <h2>HealthConnectSA</h2></div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-th-large"></i> <span>Dashboard</span></a></li>
            <li><a href="patient_management.php"><i class="fas fa-user-injured"></i> <span>View Patient Files</span></a></li>
            <li><a href="admitted_patients.php"><i class="fas fa-procedures"></i> <span>Admitted Patients</span></a></li>
            <li><a href="vital_signs.php"><i class="fas fa-stethoscope"></i> <span>Vital Signs</span></a></li>
            <li><a href="intake_discharge.php" class="active"><i class="fas fa-door-open"></i> <span>Intake & Discharge</span></a></li>
            <li><a href="medication_management.php"><i class="fas fa-pills"></i> <span>Medication</span></a></li>
            <li><a href="real_time_tracking.php"><i class="fas fa-map-marker-alt"></i> <span>Tracking</span></a></li>
            <li style="margin-top:auto;"><a href="logout.php" style="color:#e74c3c;"><i class="fas fa-sign-out-alt"></i> <span>Log Out</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <header>
            <h3>Ward Management</h3>
           <div class="user-wrapper">
    <img src="img/profile-placeholder.png" alt="User">
    <div>
        <h4><?php echo htmlspecialchars($user_name); ?></h4>
        <small><?php echo htmlspecialchars($user_role); ?></small>
    </div>
</div>
        </header>

        <main>
            <div class="form-container">
                <h1 id="page-title">Discharge Patient</h1>

                <?php if ($message): ?>
                    <div class="alert <?php echo $msg_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>

                <form action="" method="POST" id="main-form">
                    
                    <!-- Top Controls -->
                    <div class="row">
                        <div class="col">
                            <label>Action</label>
                            <select name="status" id="status" onchange="toggleForm()" required>
                                <option value="discharge">Discharge Patient</option>
                                <option value="intake">Intake (Admit New)</option>
                            </select>
                        </div>
                        <div class="col">
                            <label>Patient ID</label>
                            <div style="display:flex; gap:5px;">
                                <input type="number" name="patient_id" id="patient_id" placeholder="Enter ID" required>
                                <button type="button" class="btn-load" onclick="loadPatientData()" id="btn-load" style="display:none;"><i class="fas fa-download"></i></button>
                            </div>
                        </div>
                    </div>

                    <!-- ================= DISCHARGE SECTION ================= -->
                    <div id="discharge-section">
                        <div class="col">
                            <label>Physician Discharge Notes</label>
                            <textarea name="notes" placeholder="Reason for discharge..."></textarea>
                        </div>
                        <div class="col" style="margin-top:15px;">
                            <label>Patient Signature</label>
                            <canvas id="signaturePad"></canvas>
                            <button type="button" onclick="clearSignature()" style="margin-top:5px; padding:5px;">Clear</button>
                            <input type="hidden" name="signature" id="signature">
                        </div>
                    </div>

                    <!-- ================= INTAKE SECTION (Initially Hidden) ================= -->
                    <div id="intake-section" style="display:none;">
                        
                        <!-- 1. PERSONAL INFO -->
                        <details open>
                            <summary>1. Personal Information</summary>
                            <div class="details-content">
                                <div class="row">
                                    <div class="col"><label>Full Name</label><input type="text" name="full_name" id="full_name"></div>
                                    <div class="col"><label>DOB</label><input type="date" name="date_of_birth" id="date_of_birth"></div>
                                    <div class="col"><label>Gender</label><select name="gender" id="gender"><option>Male</option><option>Female</option></select></div>
                                </div>
                                <div class="row">
                                    <div class="col"><label>Phone</label><input type="text" name="phone_number" id="phone_number"></div>
                                    <div class="col"><label>National ID</label><input type="text" name="national_id" id="national_id"></div>
                                    <div class="col"><label>Marital Status</label><select name="marital_status"><option>Single</option><option>Married</option><option>Divorced</option></select></div>
                                </div>
                                <div class="row">
                                    <div class="col"><label>Address</label><input type="text" name="address" id="address"></div>
                                    <div class="col"><label>Occupation</label><input type="text" name="occupation"></div>
                                </div>
                            </div>
                        </details>

                        <!-- 2. EMERGENCY CONTACT -->
                        <details>
                            <summary>2. Emergency Contact</summary>
                            <div class="details-content">
                                <div class="row">
                                    <div class="col"><label>Contact Name</label><input type="text" name="ec_name"></div>
                                    <div class="col"><label>Relationship</label><input type="text" name="ec_rel"></div>
                                </div>
                                <div class="row">
                                    <div class="col"><label>Number</label><input type="text" name="ec_num"></div>
                                    <div class="col"><label>Alternate Contact</label><input type="text" name="ec_alt"></div>
                                </div>
                                <div class="col"><label>Primary Care Provider</label><input type="text" name="pcp"></div>
                            </div>
                        </details>

                        <!-- 3. INSURANCE -->
                        <details>
                            <summary>3. Insurance</summary>
                            <div class="details-content">
                                <div class="row">
                                    <div class="col"><label>Provider</label><input type="text" name="ins_provider"></div>
                                    <div class="col"><label>Policy Number</label><input type="text" name="ins_policy"></div>
                                </div>
                                <div class="row">
                                    <div class="col"><label>Policyholder Name</label><input type="text" name="ins_holder"></div>
                                    <div class="col"><label>Auth Details</label><input type="text" name="ins_auth"></div>
                                </div>
                                <div class="col"><label>Preferred Payment</label><select name="payment_method"><option>Insurance</option><option>Cash</option><option>Card</option></select></div>
                            </div>
                        </details>

                        <!-- 4. ADMISSION DETAILS -->
                        <details open>
                            <summary>4. Admission Details</summary>
                            <div class="details-content">
                                <div class="row">
                                    <div class="col"><label>Ward</label><select name="ward"><option>Ward A</option><option>Ward B</option><option>ICU</option><option>ER</option></select></div>
                                    <div class="col"><label>Primary Diagnosis</label><input type="text" name="diagnosis"></div>
                                </div>
                                <div class="col"><label>Reason for Admission</label><textarea name="reason"></textarea></div>
                                <div class="row">
                                    <div class="col"><label>Initial Vitals</label><input type="text" name="vitals" placeholder="BP: 120/80, HR: 72..."></div>
                                    <div class="col"><label>Test Orders</label><input type="text" name="tests"></div>
                                </div>
                                <div class="col"><label>Physician Notes</label><textarea name="notes_intake">Stable</textarea></div>
                            </div>
                        </details>

                        <!-- 5. MEDICAL HISTORY -->
                        <details>
                            <summary>5. Medical History</summary>
                            <div class="details-content">
                                <div class="row"><div class="col"><label>Chronic Conditions</label><textarea name="chronic"></textarea></div></div>
                                <div class="row"><div class="col"><label>Surgical History</label><textarea name="surgical"></textarea></div></div>
                                <div class="row"><div class="col"><label>Past Hospitalizations</label><textarea name="hospitalizations"></textarea></div></div>
                                <div class="row"><div class="col"><label>Allergies</label><textarea name="allergies"></textarea></div></div>
                                <div class="row"><div class="col"><label>Current Meds</label><textarea name="medications"></textarea></div></div>
                                <div class="row"><div class="col"><label>Recent Symptoms</label><textarea name="symptoms"></textarea></div></div>
                                <div class="row"><div class="col"><label>Family History</label><textarea name="family_history"></textarea></div></div>
                                <div class="row"><div class="col"><label>Immunization Status</label><input type="text" name="immunization"></div></div>
                            </div>
                        </details>

                        <!-- 6. LIFESTYLE -->
                        <details>
                            <summary>6. Lifestyle</summary>
                            <div class="details-content">
                                <div class="row">
                                    <div class="col"><label>Smoking</label><input type="text" name="smoking"></div>
                                    <div class="col"><label>Alcohol</label><input type="text" name="alcohol"></div>
                                </div>
                                <div class="row">
                                    <div class="col"><label>Drug Use</label><input type="text" name="drugs"></div>
                                    <div class="col"><label>Dietary Restrictions</label><input type="text" name="diet"></div>
                                </div>
                            </div>
                        </details>

                        <!-- 7. LEGAL & SPECIAL NEEDS -->
                        <details>
                            <summary>7. Legal & Special Needs</summary>
                            <div class="details-content">
                                <div class="row">
                                    <div class="col"><label>Mobility Assistance</label><input type="text" name="mobility"></div>
                                    <div class="col"><label>Language Needs</label><input type="text" name="language"></div>
                                    <div class="col"><label>Disability Accom.</label><input type="text" name="disability"></div>
                                </div>
                                <label style="margin-top:10px; border-top:1px solid #eee; padding-top:10px;">Consents</label>
                                <div style="display:flex; flex-wrap:wrap; gap:15px; margin-top:5px;">
                                    <label><input type="checkbox" name="consent_treatment"> Consent for Treatment</label>
                                    <label><input type="checkbox" name="advance_directives"> Advance Directives</label>
                                    <label><input type="checkbox" name="information_release"> Info Release</label>
                                    <label><input type="checkbox" name="hipaa_compliance"> HIPAA Compliant</label>
                                </div>
                            </div>
                        </details>

                    </div> 
                    <!-- End Intake Section -->

                    <button type="submit" class="btn-submit" id="submit-btn">Process Discharge</button>

                </form>
            </div>
        </main>
    </div>

    <script>
        // TOGGLE LOGIC
        function toggleForm() {
            const status = document.getElementById('status').value;
            const intakeDiv = document.getElementById('intake-section');
            const dischargeDiv = document.getElementById('discharge-section');
            const btn = document.getElementById('submit-btn');
            const title = document.getElementById('page-title');
            const loadBtn = document.getElementById('btn-load');

            if (status === 'intake') {
                intakeDiv.style.display = 'block';
                dischargeDiv.style.display = 'none';
                loadBtn.style.display = 'block'; // Show load button
                title.innerText = 'Patient Admission (Intake)';
                btn.innerText = 'Admit Patient';
            } else {
                intakeDiv.style.display = 'none';
                dischargeDiv.style.display = 'block';
                loadBtn.style.display = 'none';
                title.innerText = 'Process Discharge';
                btn.innerText = 'Process Discharge';
            }
        }

        // LOAD PATIENT DATA (AJAX)
        function loadPatientData() {
            const id = document.getElementById('patient_id').value;
            if(!id) { alert("Please enter a Patient ID first."); return; }

            $.ajax({
                url: 'get_patient_data.php',
                type: 'GET',
                data: { id: id },
                dataType: 'json',
                success: function(data) {
                    if(data.error) {
                        alert(data.error);
                    } else {
                        // Auto-fill fields
                        $('#full_name').val(data.name);
                        $('#date_of_birth').val(data.dob);
                        $('#gender').val(data.gender);
                        $('#phone_number').val(data.contact);
                        $('#national_id').val(data.id_number);
                        $('#address').val(data.address);
                        alert("Data Loaded Successfully!");
                    }
                },
                error: function() { alert("Error connecting to database."); }
            });
        }

        // SIGNATURE PAD
        const canvas = document.getElementById('signaturePad');
        const ctx = canvas.getContext('2d');
        let drawing = false;

        function resizeCanvas() {
            canvas.width = canvas.offsetWidth;
            canvas.height = canvas.offsetHeight;
        }
        window.addEventListener('resize', resizeCanvas);
        setTimeout(resizeCanvas, 500);

        canvas.addEventListener('mousedown', startD);
        canvas.addEventListener('mousemove', draw);
        canvas.addEventListener('mouseup', stopD);
        canvas.addEventListener('mouseout', stopD);

        function startD(e) { drawing = true; ctx.beginPath(); ctx.moveTo(e.offsetX, e.offsetY); }
        function draw(e) { if(!drawing) return; ctx.lineTo(e.offsetX, e.offsetY); ctx.stroke(); }
        function stopD() { drawing = false; document.getElementById('signature').value = canvas.toDataURL(); }
        function clearSignature() { ctx.clearRect(0, 0, canvas.width, canvas.height); document.getElementById('signature').value = ''; }

        // Init
        toggleForm();
    </script>
</body>
</html>