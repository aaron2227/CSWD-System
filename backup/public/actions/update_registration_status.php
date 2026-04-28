<?php
session_start();
require_once '../../config.php'; // Establishes $pdo connection

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Basic security: ensure user is logged in and has appropriate permissions (e.g., admin)
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] !== 'user' && $_SESSION['user_type'] !== 'superadmin')) {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? null;
    $newStatus = $data['status'] ?? null;

    if (empty($id) || !in_array($newStatus, ['Pending','Approved', 'Rejected'])) {
        $response['message'] = 'No registration ID or a invalid status was provided.';
        echo json_encode($response);
        exit;
    }

    try {
        $sql = "UPDATE medical_registrations SET status = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$newStatus, $id]);

        $response['success'] = true;
        $response['message'] = "Registration has been {$newStatus}.";
    } catch (PDOException $e) {
        error_log("PDO Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred. Please try again later.';
    }
}

echo json_encode($response);
?>