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
 * Checks if a beneficiary is on cooldown for new assistance requests.
 * @param PDO $pdo The database connection object.
 * @param int $memberId The ID of the beneficiary.
 * @return array|null Null if no cooldown, or a response array with an error message if on cooldown.
 */
function checkBeneficiaryCooldown($pdo, $memberId) {
    $cooldownPeriod = 15 * 60; // 15 minutes in seconds

    $stmt = $pdo->prepare("SELECT request_date FROM assistance WHERE member_id = :member_id ORDER BY request_date DESC LIMIT 1");
    $stmt->execute([':member_id' => $memberId]);
    $lastRequest = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lastRequest) {
        $timeSinceLastRequest = time() - strtotime($lastRequest['request_date']);
        if ($timeSinceLastRequest < $cooldownPeriod) {
            $remainingTime = $cooldownPeriod - $timeSinceLastRequest;
            return [
                'success' => false,
                'message' => "This beneficiary has a recent request. Please wait " . floor($remainingTime / 60) . "m " . ($remainingTime % 60) . "s before submitting another."
            ];
        }
    }
    return null; // No cooldown
}

/**
 * Checks if a beneficiary is on a 2-month lockout after receiving assistance.
 * @param PDO $pdo The database connection object.
 * @param int $memberId The ID of the beneficiary.
 * @return array|null Null if not locked out, or a response array with an error message if locked out.
 */
function checkBeneficiaryReleaseLockout($pdo, $memberId) {
    $lockoutPeriodMonths = 2;

    $stmt = $pdo->prepare("
        SELECT released_date 
        FROM assistance 
        WHERE member_id = :member_id 
          AND status = 'Released' 
          AND released_date >= DATE_SUB(NOW(), INTERVAL :months MONTH)
        ORDER BY released_date DESC 
        LIMIT 1
    ");
    $stmt->execute([':member_id' => $memberId, ':months' => $lockoutPeriodMonths]);
    $lastRelease = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lastRelease) {
        $releaseDate = new DateTime($lastRelease['released_date']);
        $lockoutEndDate = $releaseDate->add(new DateInterval("P{$lockoutPeriodMonths}M"));
        return [
            'success' => false,
            'message' => "This beneficiary has already received assistance and is not eligible for a new request until " . $lockoutEndDate->format('F j, Y') . "."
        ];
    }
    return null; // Not locked out
}

/**
 * Checks if a family is on cooldown for a new 'Family' type assistance request.
 * @param PDO $pdo The database connection object.
 * @param int $familyId The ID of the family.
 * @return array|null Null if no cooldown, or a response array with an error message if on cooldown.
 */
function checkFamilyCooldown($pdo, $familyId) {
    $cooldownPeriod = 15 * 60; // 15 minutes in seconds

    $stmt = $pdo->prepare("SELECT request_date FROM assistance WHERE family_id = :family_id AND type = 'Family' ORDER BY request_date DESC LIMIT 1");
    $stmt->execute([':family_id' => $familyId]);
    $lastRequest = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lastRequest) {
        $timeSinceLastRequest = time() - strtotime($lastRequest['request_date']);
        if ($timeSinceLastRequest < $cooldownPeriod) {
            $remainingTime = $cooldownPeriod - $timeSinceLastRequest;
            return [
                'success' => false,
                'message' => "This family has a recent request. Please wait " . floor($remainingTime / 60) . "m " . ($remainingTime % 60) . "s before submitting another."
            ];
        }
    }
    return null; // No cooldown
}

/**
 * Checks if a family is on a 2-month lockout after receiving 'Family' type assistance.
 * @param PDO $pdo The database connection object.
 * @param int $familyId The ID of the family.
 * @return array|null Null if not locked out, or a response array with an error message if locked out.
 */
function checkFamilyReleaseLockout($pdo, $familyId) {
    $lockoutPeriodMonths = 2;

    $stmt = $pdo->prepare("
        SELECT released_date 
        FROM assistance 
        WHERE family_id = :family_id 
          AND type = 'Family'
          AND status = 'Released' 
          AND released_date >= DATE_SUB(NOW(), INTERVAL :months MONTH)
        ORDER BY released_date DESC 
        LIMIT 1
    ");
    $stmt->execute([':family_id' => $familyId, ':months' => $lockoutPeriodMonths]);
    $lastRelease = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lastRelease) {
        $releaseDate = new DateTime($lastRelease['released_date']);
        $lockoutEndDate = $releaseDate->add(new DateInterval("P{$lockoutPeriodMonths}M"));
        return ['success' => false, 'message' => "This family has already received assistance and is not eligible for a new request until " . $lockoutEndDate->format('F j, Y') . "."];
    }
    return null; // Not locked out
}

/**
 * Handles the registration for Medical Assistance.
 * @param PDO $pdo The database connection object.
 * @param array $postData The $_POST data.
 * @return array The response array.
 */
function handleMedicalRegistration($pdo, $postData) {
    
    $currentTime = date('Y-m-d H:i:s');
    $uploadDir = '../../uploads/';
    $response = ['success' => false, 'message' => 'Medical registration failed.'];

    // Check for beneficiary cooldown
    $cooldownResponse = checkBeneficiaryCooldown($pdo, $postData['member_id']);
    if ($cooldownResponse) {
        return $cooldownResponse;
    }

    // Check for 2-month release lockout
    $cooldownResponse = checkBeneficiaryReleaseLockout($pdo, $postData['member_id']);
    if ($cooldownResponse) {
        return $cooldownResponse;
    }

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
        $memberId = $postData['member_id'];
        // Get the family_id from the selected member
        $stmt = $pdo->prepare("SELECT family_id FROM member WHERE member_id = :member_id");
        $stmt->execute([':member_id' => $memberId]);
        $familyId = $stmt->fetchColumn();

        if (!$familyId) {
            throw new Exception("Selected beneficiary does not belong to a valid family.");
        }

        $sql = "INSERT INTO assistance (member_id, family_id, type, status, approved_by, request_date, medical_condition, hospital_name, estimated_cost, barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path) 
                VALUES (:member_id, :family_id, 'Medical', 'Submitted', :user_id, :request_date, :medical_condition, :hospital_name, :estimated_cost, :barangay_indigency_path, :valid_id_path, :medical_certificate_path, :hospital_bill_path)";
       
        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':member_id' => $memberId,
            ':family_id' => $familyId,
            ':user_id' => $_SESSION['user_id'],
            ':request_date' => $currentTime,
            ':medical_condition' => $postData['medical-condition'] ?? '',
            ':hospital_name' => $postData['hospital-name'] ?? '',
            ':estimated_cost' => (float)($postData['estimated-cost'] ?? 0),
            ':barangay_indigency_path' => $filePaths['barangay-indigency-file'],
            ':valid_id_path' => $filePaths['valid-id-file'],
            ':medical_certificate_path' => $filePaths['medical-certificate-file'] ?? null,
            ':hospital_bill_path' => $filePaths['hospital-bill-file']
        ]);

        $response['success'] = true;
        $response['message'] = 'Medical Assistance application has been submitted successfully!';

    } catch (Exception $e) {
        error_log("Error (Medical Registration): " . $e->getMessage());
        $response['message'] = 'A database error occurred during medical registration: ' . $e->getMessage();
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
    $currentTime = date('Y-m-d H:i:s');
    $uploadDir = '../../uploads/';
    $response = ['success' => false, 'message' => 'PWD registration failed.'];

    // Check for beneficiary cooldown
    $cooldownResponse = checkBeneficiaryCooldown($pdo, $postData['member_id']);
    if ($cooldownResponse) {
        return $cooldownResponse;
    }

    // Check for 2-month release lockout
    $cooldownResponse = checkBeneficiaryReleaseLockout($pdo, $postData['member_id']);
    if ($cooldownResponse) {
        return $cooldownResponse;
    }

    // Define required and optional files for this program
    $requiredFiles = ['barangay-indigency-file', 'valid-id-file', 'medical-certificate-file'];
    $optionalFiles = []; // No optional files for PWD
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
        $memberId = $postData['member_id'];
        // Get the family_id from the selected member
        $stmt = $pdo->prepare("SELECT family_id FROM member WHERE member_id = :member_id");
        $stmt->execute([':member_id' => $memberId]);
        $familyId = $stmt->fetchColumn();

        if (!$familyId) {
            throw new Exception("Selected beneficiary does not belong to a valid family.");
        }

        $sql = "INSERT INTO assistance (member_id, family_id, type, status, approved_by, request_date, medical_condition, hospital_name, estimated_cost, barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path) 
                VALUES (:member_id, :family_id, 'PWD', 'Submitted', :user_id, :request_date, :medical_condition, :hospital_name, :estimated_cost, :barangay_indigency_path, :valid_id_path, :medical_certificate_path, :hospital_bill_path)";
       
        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':member_id' => $memberId,
            ':family_id' => $familyId,
            ':user_id' => $_SESSION['user_id'],
            ':request_date' => $currentTime,
            ':medical_condition' => $postData['medical-condition'] ?? '',
            ':hospital_name' => $postData['hospital-name'] ?? '',
            ':estimated_cost' => (float)($postData['estimated-cost'] ?? 0),
            ':barangay_indigency_path' => $filePaths['barangay-indigency-file'],
            ':valid_id_path' => $filePaths['valid-id-file'],
            ':medical_certificate_path' => $filePaths['medical-certificate-file'],
            ':hospital_bill_path' => null // PWD does not have a hospital bill
        ]);

        $response['success'] = true;
        $response['message'] = 'Your PWD Assistance application has been submitted successfully!';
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
    $currentTime = date('Y-m-d H:i:s');
    $uploadDir = '../../uploads/';
    $response = ['success' => false, 'message' => 'Burial registration failed.'];

    // Check for beneficiary cooldown
    $cooldownResponse = checkBeneficiaryCooldown($pdo, $postData['member_id']);
    if ($cooldownResponse) {
        return $cooldownResponse;
    }

    // Check for 2-month release lockout
    $cooldownResponse = checkBeneficiaryReleaseLockout($pdo, $postData['member_id']);
    if ($cooldownResponse) {
        return $cooldownResponse;
    }

    // Define required and optional files for this program
    $requiredFiles = ['barangay-indigency-file', 'valid-id-file', 'medical-certificate-file'];
    $optionalFiles = []; // No optional files for burial
    $filePaths = [];

    foreach ($requiredFiles as $key) {
        $path = handle_upload($key, $uploadDir);
        if ($path === null) {
            $response['message'] = "Required file for Burial Assistance ('" . htmlspecialchars($key) . "') is missing or failed to upload.";
            return $response;
        }
        $filePaths[$key] = $path;
    }

    foreach ($optionalFiles as $key) {
        $filePaths[$key] = handle_upload($key, $uploadDir);
    }

    try {
        $memberId = $postData['member_id'];
        // Get the family_id from the selected member
        $stmt = $pdo->prepare("SELECT family_id FROM member WHERE member_id = :member_id");
        $stmt->execute([':member_id' => $memberId]);
        $familyId = $stmt->fetchColumn();

        if (!$familyId) {
            throw new Exception("Selected beneficiary does not belong to a valid family.");
        }

        $sql = "INSERT INTO assistance (member_id, family_id, type, status, approved_by, request_date, medical_condition, hospital_name, estimated_cost, barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path) 
                VALUES (:member_id, :family_id, 'Burial', 'Submitted', :user_id, :request_date, :medical_condition, :hospital_name, :estimated_cost, :barangay_indigency_path, :valid_id_path, :medical_certificate_path, :hospital_bill_path)";
       
        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':member_id' => $memberId,
            ':family_id' => $familyId,
            ':user_id' => $_SESSION['user_id'],
            'request_date' => $currentTime,
            ':medical_condition' => $postData['medical-condition'] ?? '',
            ':hospital_name' => $postData['hospital-name'] ?? '',
            ':estimated_cost' => (float)($postData['estimated-cost'] ?? 0),
            ':barangay_indigency_path' => $filePaths['barangay-indigency-file'],
            ':valid_id_path' => $filePaths['valid-id-file'],
            ':medical_certificate_path' => $filePaths['medical-certificate-file'],
            ':hospital_bill_path' => null // Burial does not have a hospital bill
        ]);

        $response['success'] = true;
        $response['message'] = 'Your Burial Assistance application has been submitted successfully!';
    } catch (PDOException $e) {
        error_log("PDO Error (Burial): " . $e->getMessage());
        $response['message'] = 'A database error occurred during Burial registration.';
    }
    return $response;
}

/**
 * Handles creating an assistance request for an existing family.
 * @param PDO $pdo The database connection object.
 * @param array $postData The $_POST data.
 * @return array The response array.
 */
function handleFamilyAssistanceRequest($pdo, $postData) {
    
    $currentTime = date('Y-m-d H:i:s');
    $uploadDir = '../../uploads/';
    $response = ['success' => false, 'message' => 'Family assistance request failed.'];

    
    try {
        $memberId = $postData['member_id'];

        $stmt = $pdo->prepare("SELECT family_id FROM member WHERE member_id = :member_id");
        $stmt->execute([':member_id' => $memberId]);
        $familyId = $stmt->fetchColumn();

        if (!$familyId) {
            throw new Exception("Selected beneficiary does not belong to a valid family.");
        }

        // Use family-based cooldown and lockout checks for this specific assistance type.
        $cooldownResponse = checkFamilyCooldown($pdo, $familyId);
        if ($cooldownResponse) {
            return $cooldownResponse;
        }

        $lockoutResponse = checkFamilyReleaseLockout($pdo, $familyId);
        if ($lockoutResponse) {
            return $lockoutResponse;
        }

        // Find the file paths from the family record itself.
        $pathStmt = $pdo->prepare("SELECT barangay_indigency_path, valid_id_path FROM family WHERE family_id = :family_id");
        $pathStmt->execute([':family_id' => $familyId]);
        $paths = $pathStmt->fetch(PDO::FETCH_ASSOC);

        if (!$paths || !$paths['barangay_indigency_path'] || !$paths['valid_id_path']) {
            // This should not happen if the family was registered correctly.
            throw new Exception("The family's original documents could not be found. Please re-register the family.");
        }

        $assistanceSql = "INSERT INTO assistance (member_id, family_id, type, status, approved_by, request_date, barangay_indigency_path, valid_id_path) 
                          VALUES (:member_id, :family_id, 'Family', 'Submitted', :approved_by, :request_date, :barangay_indigency_path, :valid_id_path)";
        $assistanceStmt = $pdo->prepare($assistanceSql);
        $assistanceStmt->execute([
            ':member_id' => $memberId,
            ':family_id' => $familyId,
            ':approved_by' => $_SESSION['user_id'],
            ':request_date' => $currentTime,
            ':barangay_indigency_path' => $paths['barangay_indigency_path'],
            ':valid_id_path' => $paths['valid_id_path']
        ]);

        $response['success'] = true;
        $response['message'] = 'Head of Family Assistance request has been submitted successfully!';
    } catch (Exception $e) {
        error_log("Error (Family Assistance Request): " . $e->getMessage());
        $response['message'] = 'A database error occurred: ' . $e->getMessage();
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

        // Step 1: Find or Create the House record
        $houseNumber = $postData['house-number'] ?? 'N/A';
        $barangayId = $postData['barangay_id'] ?? null;

        if (!$barangayId) {
            throw new Exception("Barangay ID is missing.");
        }

        // Check if the house already exists in the given barangay
        $houseSql = "SELECT house_id FROM house WHERE house_number = :house_number AND barangay_id = :barangay_id";
        $houseStmt = $pdo->prepare($houseSql);
        $houseStmt->execute([':house_number' => $houseNumber, ':barangay_id' => $barangayId]);
        $houseId = $houseStmt->fetchColumn();

        if (!$houseId) {
            // If not found, create a new house record
            $insertHouseSql = "INSERT INTO house (house_number, barangay_id) VALUES (:house_number, :barangay_id)";
            $insertHouseStmt = $pdo->prepare($insertHouseSql);
            $insertHouseStmt->execute([':house_number' => $houseNumber, ':barangay_id' => $barangayId]);
            $houseId = $pdo->lastInsertId();
        }

        // Step 2: Create the Family record
        $familyName = ($postData['last-name'] ?? 'Unknown') . ' Family';
        $familySql = "INSERT INTO family (house_id, family_name) VALUES (:house_id, :family_name)";
        $familyStmt = $pdo->prepare($familySql);
        $familyStmt->execute([':house_id' => $houseId, ':family_name' => $familyName]);
        $familyId = $pdo->lastInsertId();

        // Step 3: Insert the Head of Family into the `member` table
        $headMemberSql = "INSERT INTO member (family_id, first_name, last_name, relationship_to_head, mobile_number, status) 
                          VALUES (:family_id, :first_name, :last_name, 'Head', :mobile_number, 'Active')";
        $headMemberStmt = $pdo->prepare($headMemberSql);
        $headMemberStmt->execute([
            ':family_id'     => $familyId,
            ':first_name'    => $postData['first-name'] ?? '',
            ':last_name'     => $postData['last-name'] ?? '',
            ':mobile_number' => $postData['mobile-number'] ?? ''
        ]);
        $headMemberId = $pdo->lastInsertId();

        // Step 4: Update the `family` record with the head_member_id
        $updateFamilySql = "UPDATE family SET head_member_id = :head_member_id WHERE family_id = :family_id";
        $updateFamilyStmt = $pdo->prepare($updateFamilySql);
        $updateFamilyStmt->execute([
            ':head_member_id' => $headMemberId,
            ':family_id'      => $familyId
        ]);

        // Step 5: Insert the other family members into the `member` table
        if (isset($postData['family_members']) && is_array($postData['family_members'])) {
            $memberSql = "INSERT INTO member (family_id, first_name, last_name, relationship_to_head, birthdate, status) 
                          VALUES (:family_id, :first_name, :last_name, :relationship, :birthdate, 'Active')";
            $memberStmt = $pdo->prepare($memberSql);

            foreach ($postData['family_members'] as $member) {
                // Split full name into first and last name
                $nameParts = explode(' ', $member['name'] ?? '', 2);
                $firstName = $nameParts[0];
                $lastName = $nameParts[1] ?? '';

                $memberStmt->execute([
                    ':family_id'    => $familyId,
                    ':first_name'   => $firstName,
                    ':last_name'    => $lastName,
                    ':relationship' => $member['relationship'] ?? '',
                    ':birthdate'    => !empty($member['birthdate']) ? $member['birthdate'] : null
                ]);
            }
        }

        // Step 6: Update the family record with the document paths
        $updateDocsSql = "UPDATE family SET barangay_indigency_path = :indigency_path, valid_id_path = :id_path WHERE family_id = :family_id";
        $updateDocsStmt = $pdo->prepare($updateDocsSql);
        $updateDocsStmt->execute([
            ':indigency_path' => $filePaths['barangay-indigency-file'],
            ':id_path' => $filePaths['valid-id-file'],
            ':family_id' => $familyId
        ]);

        $pdo->commit();
        $response['success'] = true;
        $response['new_member_id'] = $headMemberId; // Return the new member ID
        $response['new_family_id'] = $familyId; // Return the new family ID
        $response['message'] = 'Family has been registered successfully!';

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error (Family Registration): " . $e->getMessage());
        $response['message'] = 'A database error occurred during Head of Family registration. ' . $e->getMessage();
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
    $action = $_POST['action'] ?? null;
    $programType = $_POST['program_type'] ?? $_POST['program-type'] ?? null;

    if (!$action && !$programType) {
        $response['message'] = 'Action or Program type is missing from the submission.';
        echo json_encode($response);
        exit;
    }

    if ($action === 'register_family') {
        $response = handleFamilyRegistration($pdo, $_POST);
    } else if ($action === 'request_assistance') {
        $response = handleFamilyAssistanceRequest($pdo, $_POST);
    } else {
        // Route to the correct handler based on the program type for other programs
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
            default:
                $response['message'] = 'Invalid or unsupported action or program type specified.';
                break;
        }
    }
}

echo json_encode($response);
?>