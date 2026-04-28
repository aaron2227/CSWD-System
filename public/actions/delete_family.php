<?php
session_start();
require_once '../../config.php'; // Establishes $pdo connection

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Security check: Ensure user is logged in and has appropriate rights
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] !== 'user' && $_SESSION['user_type'] !== 'superadmin')) {
    $response['message'] = 'Unauthorized access.';
    http_response_code(403);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $familyId = $data['family_id'] ?? null;

    if (empty($familyId)) {
        $response['message'] = 'Family ID is missing.';
        echo json_encode($response);
        exit;
    }

    try {
        // The database is set up with ON DELETE CASCADE for `member` and `assistance` tables.
        // Deleting the family will automatically delete related members and assistance requests.
        // We also need to delete the associated house if no other families are linked to it.

        $stmt = $pdo->prepare("DELETE FROM family WHERE family_id = ?");
        $stmt->execute([$familyId]);

        // Optional: Clean up orphaned houses (houses with no families)
        // $pdo->query("DELETE h FROM house h LEFT JOIN family f ON h.house_id = f.house_id WHERE f.family_id IS NULL");

        $response['success'] = true;
        $response['message'] = 'Family and all associated records have been deleted successfully.';
    } catch (PDOException $e) {
        error_log("Delete Family Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred while deleting the family.';
    }
}

echo json_encode($response);
?>
