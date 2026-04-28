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
        'PWD' => 'medical_registrations', // Assuming PWD also uses medical_registrations
        'Medical' => 'medical_registrations',
        'Family' => 'medical_registrations',
        'Burial' => 'medical_registrations',
    ];

    if (!isset($tableMap[$programType])) {
        $response['message'] = 'Invalid program type.';
    } else {
         $tableName = $tableMap[$programType];
        try {
            $stmt = $pdo->prepare("SELECT * FROM $tableName WHERE id = ?");
            $stmt->execute([$registrationId]);
            $details = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($details) {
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