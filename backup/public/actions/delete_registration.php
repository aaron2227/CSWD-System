<?php
session_start();
require_once '../../config.php'; // Establishes $pdo connection

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Security: Ensure user is an admin/superadmin
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] !== 'user' && $_SESSION['user_type'] !== 'superadmin')) {
    $response['message'] = 'Unauthorized access.';
    http_response_code(403);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? null;

    if (empty($id)) {
        $response['message'] = 'No registration ID provided.';
        echo json_encode($response);
        exit;
    }

    $pdo->beginTransaction();
    try {
        // First, get the file paths to delete them from the server
        $stmt_get_files = $pdo->prepare("SELECT barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path FROM medical_registrations WHERE id = ?");
        $stmt_get_files->execute([$id]);
        $file_paths = $stmt_get_files->fetch(PDO::FETCH_ASSOC);

        if ($file_paths) {
            foreach ($file_paths as $path) {
                if ($path && file_exists($path)) {
                    unlink($path); // Delete the file
                }
            }
        }

        // Now, delete the record from the database
        $stmt_delete = $pdo->prepare("DELETE FROM medical_registrations WHERE id = ?");
        $stmt_delete->execute([$id]);
        $pdo->commit();

        $response['success'] = true;
        $response['message'] = 'Registration has been successfully deleted.';
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Delete Registration Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred. Please try again later.';
    }
}

echo json_encode($response);
?>