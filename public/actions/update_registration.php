<?php
session_start();
require_once '../../config.php'; // Establishes $pdo connection

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Security check
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] !== 'user' && $_SESSION['user_type'] !== 'superadmin')) {
    $response['message'] = 'Unauthorized access.';
    http_response_code(403);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['registration_id'] ?? null;
    if (empty($id)) {
        $response['message'] = 'Registration ID is missing.';
        echo json_encode($response);
        exit;
    }

    $pdo->beginTransaction();
    try {
        // Get current file paths to check if new files are uploaded
        $stmt_get_paths = $pdo->prepare("SELECT barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path FROM assistance WHERE assistance_id = ?");
        $stmt_get_paths->execute([$id]);
        $current_paths = $stmt_get_paths->fetch(PDO::FETCH_ASSOC);

        if ($current_paths === false) {
            // If no record is found, it's an error.
            $response['message'] = 'Registration record not found for the given ID.';
            echo json_encode($response);
            exit;
        }

        $uploadDir = '../../uploads/';
        $file_fields = [
            'barangay-indigency-file' => 'barangay_indigency_path',
            'valid-id-file' => 'valid_id_path',
            'medical-certificate-file' => 'medical_certificate_path',
            'hospital-bill-file' => 'hospital_bill_path'
        ];
        $update_paths = [];

        foreach ($file_fields as $input_name => $db_column) {
            if (isset($_FILES[$input_name]) && $_FILES[$input_name]['error'] === UPLOAD_ERR_OK) {
                // A new file was uploaded, handle it
                $tmpName = $_FILES[$input_name]['tmp_name'];
                $fileName = uniqid() . '-' . basename($_FILES[$input_name]['name']);
                $destination = $uploadDir . $fileName;

                if (move_uploaded_file($tmpName, $destination)) {
                    // If there was an old file, delete it
                    if (!empty($current_paths[$db_column]) && file_exists($current_paths[$db_column])) {
                        unlink($current_paths[$db_column]);
                    }
                    $update_paths[$db_column] = $destination;
                }
            } else {
                // No new file, keep the old path
                $update_paths[$db_column] = $current_paths[$db_column];
            }
        }

        // Update the database record
        // Note: We are updating the member and house tables, not just assistance.
        // This is a simplified update. A full update would be more complex.
        $sql = "UPDATE assistance SET 
                    medical_condition = :medical_condition,
                    hospital_name = :hospital_name,
                    estimated_cost = :estimated_cost,
                    barangay_indigency_path = :barangay_indigency_path,
                    valid_id_path = :valid_id_path,
                    medical_certificate_path = :medical_certificate_path,
                    hospital_bill_path = :hospital_bill_path
                WHERE assistance_id = :id";
        
        // We also need to update the member's name and mobile number
        $member_update_sql = "UPDATE member m JOIN assistance a ON m.member_id = a.member_id SET m.first_name = :first_name, m.last_name = :last_name, m.mobile_number = :mobile_number WHERE a.assistance_id = :id";
        $member_stmt = $pdo->prepare($member_update_sql);
        $member_stmt->execute([
            ':first_name' => $_POST['first-name'],
            ':last_name' => $_POST['last-name'],
            ':mobile_number' => $_POST['mobile-number'],
            ':id' => $id
        ]);

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':medical_condition' => $_POST['medical-condition'] ?? null,
            ':hospital_name' => $_POST['hospital-name'] ?? null,
            ':estimated_cost' => $_POST['estimated-cost'] ?? null,
            ':barangay_indigency_path' => $update_paths['barangay_indigency_path'],
            ':valid_id_path' => $update_paths['valid_id_path'],
            ':medical_certificate_path' => $update_paths['medical_certificate_path'],
            ':hospital_bill_path' => $update_paths['hospital_bill_path'],
            ':id' => $id
        ]);

        $pdo->commit();
        $response = ['success' => true, 'message' => 'Registration updated successfully!'];

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Update Registration Error: " . $e->getMessage());
        $response['message'] = 'An error occurred while updating the registration.';
    }
}

echo json_encode($response);
?>