<?php
session_start();
require_once '../../config.php'; // Establishes $pdo connection

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Security check
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit;
}

if (isset($_GET['id'])) {
    $registrationId = $_GET['id'];

    try {
        $stmt = $pdo->prepare("
            SELECT a.*, m.first_name, m.last_name, m.mobile_number, b.barangay_name as barangay, a.type as program_type,
                   -- Use family's documents for Family type, otherwise use assistance documents
                   CASE WHEN a.type = 'Family' THEN f.barangay_indigency_path ELSE a.barangay_indigency_path END as barangay_indigency_path,
                   CASE WHEN a.type = 'Family' THEN f.valid_id_path ELSE a.valid_id_path END as valid_id_path
            FROM assistance a
            JOIN member m ON a.member_id = m.member_id
            JOIN family f ON m.family_id = f.family_id
            JOIN house h ON f.house_id = h.house_id
            JOIN barangay b ON h.barangay_id = b.barangay_id
            WHERE a.assistance_id = ?
        ");
        $stmt->execute([$registrationId]);
        $details = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($details) {
            $response['success'] = true;
            $details['id'] = $details['assistance_id']; // Keep 'id' for backward compatibility if needed
            $response['data'] = $details;
            $response['message'] = 'Details fetched successfully.';
        } else {
            $response['message'] = 'Registration not found.';
        }
    } catch (PDOException $e) {
        error_log("Get Details DB Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred.';
    }
} else {
    $response['message'] = 'No ID provided.';
}

echo json_encode($response);
?>