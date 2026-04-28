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
        $stmt = $pdo->prepare("SELECT * FROM medical_registrations WHERE id = ?");
        $stmt->execute([$registrationId]);
        $details = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($details) {
            $response['success'] = true;
            $response['data'] = $details;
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