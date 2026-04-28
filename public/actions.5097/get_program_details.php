<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Security check
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit;
}

if (isset($_GET['id']) && isset($_GET['program_type'])) {
    $registrationId = $_GET['id'];
    $programType = $_GET['program_type'];

    // Define table names based on program type
    $tableMap = [
        'PWD' => 'assistance',
        'Medical' => 'assistance',
        'Family' => 'assistance',
        'Burial' => 'assistance',
    ];

    if (!isset($tableMap[$programType])) {
        $response['message'] = 'Invalid program type.';
    } else {
        $tableName = $tableMap[$programType];
        try {
            // The query needs to join tables to get all the necessary details.
            $stmt = $pdo->prepare("
            SELECT a.*, m.first_name, m.last_name, b.barangay_name as barangay, a.type as program_type, a.amount_approved, a.estimated_cost, a.approval_date, a.released_date, a.request_date
                FROM assistance a
                JOIN member m ON a.member_id = m.member_id
                JOIN family f ON a.family_id = f.family_id
                JOIN house h ON f.house_id = h.house_id
                JOIN barangay b ON h.barangay_id = b.barangay_id
                WHERE a.assistance_id = ? AND a.type = ?");
            $stmt->execute([$registrationId, $programType]);
            $details = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($details) {
                // Rename assistance_id to id for frontend consistency
                $details['id'] = $details['assistance_id'];
                $response['success'] = true;
                $response['data'] = $details;
            } else {
                $response['message'] = 'Registration not found.';
            }
        } catch (PDOException $e) {
            error_log("Get Program Details DB Error: " . $e->getMessage());
            $response['message'] = 'A database error occurred: ' . $e->getMessage();
        }
    }
} else {
    $response['message'] = 'Missing ID or program type.';
}

echo json_encode($response);
?>