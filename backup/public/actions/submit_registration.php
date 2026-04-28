<?php
session_start();
require_once '../../config.php'; // This should initialize your $pdo connection

// --- Helper Functions ---

/**
 * Handles a single file upload securely.
 * @param string $fileKey The key in the $_FILES array.
 * @param string $uploadDir The directory to upload the file to.
 * @return string|null The path to the uploaded file or null on failure/absence.
 */
function handle_upload($fileKey, $uploadDir) {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES[$fileKey]['tmp_name'];
        // Sanitize filename and create a unique name to prevent overwrites and security issues.
        $safeFilename = preg_replace("/[^a-zA-Z0-9\.\-\_]/", "", basename($_FILES[$fileKey]['name']));
        $destination = $uploadDir . uniqid('', true) . '-' . $safeFilename;

        if (move_uploaded_file($tmpName, $destination)) {
            return $destination;
        }
    }
    return null;
}

/**
 * Handles the registration for Medical Assistance.
 * @param PDO $pdo The database connection object.
 * @param array $postData The $_POST data.
 * @return array The response array.
 */
function handleMedicalRegistration($pdo, $postData) {
    $uploadDir = '../../uploads/';
    $response = ['success' => false, 'message' => 'Medical registration failed.'];

    // Define required and optional files for this program
    $requiredFiles = ['barangay-indigency-file', 'valid-id-file', 'hospital-bill-file'];
    $optionalFiles = ['medical-certificate-file'];
    $filePaths = [];

    foreach ($requiredFiles as $key) {
        $path = handle_upload($key, $uploadDir);
        if ($path === null) {
            $response['message'] = "Required file for Medical Assistance ('" . htmlspecialchars($key) . "') is missing or failed to upload.";
            return $response;
        }
        $filePaths[$key] = $path;
    }

    foreach ($optionalFiles as $key) {
        $filePaths[$key] = handle_upload($key, $uploadDir);
    }

    try {
        $sql = "INSERT INTO medical_registrations (user_id, first_name, last_name, mobile_number, barangay, program_type, medical_condition, hospital_name, estimated_cost, barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path) 
                VALUES (:user_id, :first_name, :last_name, :mobile_number, :barangay, :program_type, :medical_condition, :hospital_name, :estimated_cost, :barangay_indigency_path, :valid_id_path, :medical_certificate_path, :hospital_bill_path)";
       
        $stmt = $pdo->prepare($sql);

        $stmt->bindValue(':user_id', $_SESSION['user_id']);
        $stmt->bindValue(':first_name', $postData['first-name'] ?? '');
        $stmt->bindValue(':last_name', $postData['last-name'] ?? '');
        $stmt->bindValue(':mobile_number', $postData['mobile-number'] ?? '');
        $stmt->bindValue(':barangay', $postData['barangay'] ?? '');
        $stmt->bindValue(':program_type', 'Medical'); // Explicitly set for this table
        $stmt->bindValue(':medical_condition', $postData['medical-condition'] ?? '');
        $stmt->bindValue(':hospital_name', $postData['hospital-name'] ?? '');
        $stmt->bindValue(':estimated_cost', (float)($postData['estimated-cost'] ?? 0));
        $stmt->bindValue(':barangay_indigency_path', $filePaths['barangay-indigency-file']);
        $stmt->bindValue(':valid_id_path', $filePaths['valid-id-file']);
        $stmt->bindValue(':medical_certificate_path', $filePaths['medical-certificate-file']);
        $stmt->bindValue(':hospital_bill_path', $filePaths['hospital-bill-file']);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Your Medical Assistance application has been submitted successfully!';
        } else {
            $response['message'] = 'Database insertion failed for Medical Assistance.';
        }
    } catch (PDOException $e) {
        error_log("PDO Error (Medical): " . $e->getMessage());
        $response['message'] = 'A database error occurred during medical registration.';
    }
    return $response;
}

/**
 * Handles the registration for PWD Assistance, saving to the medical_registrations table.
 * @param PDO $pdo The database connection object.
 * @param array $postData The $_POST data.
 * @return array The response array.
 */
function handlePwdRegistration($pdo, $postData) {
    $uploadDir = '../../uploads/';
    $response = ['success' => false, 'message' => 'PWD registration failed.'];

    // Define required and optional files for this program
    $requiredFiles = ['barangay-indigency-file', 'valid-id-file', 'hospital-bill-file'];
    $optionalFiles = ['medical-certificate-file'];
    $filePaths = [];

    foreach ($requiredFiles as $key) {
        $path = handle_upload($key, $uploadDir);
        if ($path === null) {
            $response['message'] = "Required file for PWD Assistance ('" . htmlspecialchars($key) . "') is missing or failed to upload.";
            return $response;
        }
        $filePaths[$key] = $path;
    }

    foreach ($optionalFiles as $key) {
        $filePaths[$key] = handle_upload($key, $uploadDir);
    }

    try {
        $sql = "INSERT INTO medical_registrations (user_id, first_name, last_name, mobile_number, barangay, program_type, medical_condition, hospital_name, estimated_cost, barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path) 
                VALUES (:user_id, :first_name, :last_name, :mobile_number, :barangay, :program_type, :medical_condition, :hospital_name, :estimated_cost, :barangay_indigency_path, :valid_id_path, :medical_certificate_path, :hospital_bill_path)";
       
        $stmt = $pdo->prepare($sql);

        $stmt->bindValue(':user_id', $_SESSION['user_id']);
        $stmt->bindValue(':first_name', $postData['first-name'] ?? '');
        $stmt->bindValue(':last_name', $postData['last-name'] ?? '');
        $stmt->bindValue(':mobile_number', $postData['mobile-number'] ?? '');
        $stmt->bindValue(':barangay', $postData['barangay'] ?? '');
        $stmt->bindValue(':program_type', 'PWD'); // Explicitly set for this table
        $stmt->bindValue(':medical_condition', $postData['medical-condition'] ?? '');
        $stmt->bindValue(':hospital_name', $postData['hospital-name'] ?? '');
        $stmt->bindValue(':estimated_cost', (float)($postData['estimated-cost'] ?? 0));
        $stmt->bindValue(':barangay_indigency_path', $filePaths['barangay-indigency-file']);
        $stmt->bindValue(':valid_id_path', $filePaths['valid-id-file']);
        $stmt->bindValue(':medical_certificate_path', $filePaths['medical-certificate-file']);
        $stmt->bindValue(':hospital_bill_path', $filePaths['hospital-bill-file']);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Your PWD Assistance application has been submitted successfully!';
        } else {
            $response['message'] = 'Database insertion failed for PWD Assistance.';
        }
    } catch (PDOException $e) {
        error_log("PDO Error (PWD): " . $e->getMessage());
        $response['message'] = 'A database error occurred during PWD registration.';
    }
    return $response;
}

/**
 * Handles the registration for PWD Assistance, saving to the medical_registrations table.
 * @param PDO $pdo The database connection object.
 * @param array $postData The $_POST data.
 * @return array The response array.
 */
function handleBurialRegistration($pdo, $postData) {
    $uploadDir = '../../uploads/';
    $response = ['success' => false, 'message' => 'Burial registration failed.'];

    // Define required and optional files for this program
    $requiredFiles = ['barangay-indigency-file', 'valid-id-file', 'hospital-bill-file'];
    $optionalFiles = ['medical-certificate-file'];
    $filePaths = [];

    foreach ($requiredFiles as $key) {
        $path = handle_upload($key, $uploadDir);
        if ($path === null) {
            $response['message'] = "Required file for PWD Assistance ('" . htmlspecialchars($key) . "') is missing or failed to upload.";
            return $response;
        }
        $filePaths[$key] = $path;
    }

    foreach ($optionalFiles as $key) {
        $filePaths[$key] = handle_upload($key, $uploadDir);
    }

    try {
        $sql = "INSERT INTO medical_registrations (user_id, first_name, last_name, mobile_number, barangay, program_type, medical_condition, hospital_name, estimated_cost, barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path) 
                VALUES (:user_id, :first_name, :last_name, :mobile_number, :barangay, :program_type, :medical_condition, :hospital_name, :estimated_cost, :barangay_indigency_path, :valid_id_path, :medical_certificate_path, :hospital_bill_path)";
       
        $stmt = $pdo->prepare($sql);

        $stmt->bindValue(':user_id', $_SESSION['user_id']);
        $stmt->bindValue(':first_name', $postData['first-name'] ?? '');
        $stmt->bindValue(':last_name', $postData['last-name'] ?? '');
        $stmt->bindValue(':mobile_number', $postData['mobile-number'] ?? '');
        $stmt->bindValue(':barangay', $postData['barangay'] ?? '');
        $stmt->bindValue(':program_type', 'Burial'); // Explicitly set for this table
        $stmt->bindValue(':medical_condition', $postData['medical-condition'] ?? '');
        $stmt->bindValue(':hospital_name', $postData['hospital-name'] ?? '');
        $stmt->bindValue(':estimated_cost', (float)($postData['estimated-cost'] ?? 0));
        $stmt->bindValue(':barangay_indigency_path', $filePaths['barangay-indigency-file']);
        $stmt->bindValue(':valid_id_path', $filePaths['valid-id-file']);
        $stmt->bindValue(':medical_certificate_path', $filePaths['medical-certificate-file']);
        $stmt->bindValue(':hospital_bill_path', $filePaths['hospital-bill-file']);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Your Burial Assistance application has been submitted successfully!';
        } else {
            $response['message'] = 'Database insertion failed for Burial Assistance.';
        }
    } catch (PDOException $e) {
        error_log("PDO Error (Burial): " . $e->getMessage());
        $response['message'] = 'A database error occurred during Burial registration.';
    }
    return $response;
}

/**
 * Handles the registration for Head of Family Assistance.
 * @param PDO $pdo The database connection object.
 * @param array $postData The $_POST data.
 * @return array The response array.
 */
function handleFamilyRegistration($pdo, $postData) {
    $uploadDir = '../../uploads/';
    $response = ['success' => false, 'message' => 'Head of Family registration failed.'];

    // Define required files for this program
    $requiredFiles = ['barangay-indigency-file', 'valid-id-file'];
    $filePaths = [];

    foreach ($requiredFiles as $key) {
        $path = handle_upload($key, $uploadDir);
        if ($path === null) {
            $response['message'] = "Required file for Head of Family Assistance ('" . htmlspecialchars($key) . "') is missing or failed to upload.";
            return $response;
        }
        $filePaths[$key] = $path;
    }

    try {
        $pdo->beginTransaction();

        // 1. Insert the Head of Family into the main registrations table
        $sql = "INSERT INTO medical_registrations (user_id, first_name, last_name, mobile_number, barangay, program_type, barangay_indigency_path, valid_id_path) 
                VALUES (:user_id, :first_name, :last_name, :mobile_number, :barangay, :program_type, :barangay_indigency_path, :valid_id_path)";
       
        $stmt = $pdo->prepare($sql);

        $stmt->bindValue(':user_id', $_SESSION['user_id']);
        $stmt->bindValue(':first_name', $postData['first-name'] ?? '');
        $stmt->bindValue(':last_name', $postData['last-name'] ?? '');
        $stmt->bindValue(':mobile_number', $postData['mobile-number'] ?? '');
        $stmt->bindValue(':barangay', $postData['barangay'] ?? '');
        $stmt->bindValue(':program_type', 'Family'); // Explicitly set for this program
        $stmt->bindValue(':barangay_indigency_path', $filePaths['barangay-indigency-file']);
        $stmt->bindValue(':valid_id_path', $filePaths['valid-id-file']);

        $stmt->execute();
        $registrationId = $pdo->lastInsertId();

        // 2. Insert the family members
        if (isset($postData['family_members']) && is_array($postData['family_members'])) {
            $memberSql = "INSERT INTO family_members (registration_id, full_name, relationship, birthdate) VALUES (:registration_id, :full_name, :relationship, :birthdate)";
            $memberStmt = $pdo->prepare($memberSql);

            foreach ($postData['family_members'] as $member) {
                $memberStmt->execute([
                    ':registration_id' => $registrationId,
                    ':full_name'       => $member['name'] ?? '',
                    ':relationship'    => $member['relationship'] ?? '',
                    ':birthdate'       => !empty($member['birthdate']) ? $member['birthdate'] : null
                ]);
            }
        }

        $pdo->commit();
        $response['success'] = true;
        $response['message'] = 'Your Head of Family Assistance application has been submitted successfully!';

    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("PDO Error (Family): " . $e->getMessage());
        $response['message'] = 'A database error occurred during Head of Family registration. Make sure the `family_members` table exists.';
    }
    return $response;
}

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Authentication required. Please log in.';
    http_response_code(401);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uploadDir = '../../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Determine which program is being submitted
    $programType = $_POST['program_type'] ?? $_POST['program-type'] ?? null;

    if (!$programType) {
        $response['message'] = 'Program type is missing from the submission.';
        echo json_encode($response);
        exit;
    }

    // Route to the correct handler based on the program type
    switch ($programType) {
        case 'Medical':
            $response = handleMedicalRegistration($pdo, $_POST);
            break;
        case 'Burial':
            $response = handleBurialRegistration($pdo, $_POST);
            break;
        case 'PWD':
            $response = handlePwdRegistration($pdo, $_POST);
            break;
        case 'Family':
            $response = handleFamilyRegistration($pdo, $_POST);
            break;
        default:
            $response['message'] = 'Invalid or unsupported program type specified.';
            break;
    }
}

echo json_encode($response);
?>