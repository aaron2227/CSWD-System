<?php
session_start();
require_once '../../config.php'; // Establishes $pdo connection

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Basic security: ensure user is logged in and has appropriate permissions (e.g., admin)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['user', 'superadmin'])) {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $ids = $data['ids'] ?? ($data['id'] ? [$data['id']] : null); // Handle both single and multiple IDs
    $status = $data['status'] ?? null;
    $remarks = $data['remarks'] ?? null;

    if (empty($ids) || !in_array($status, ['Pending','Approved', 'Rejected', 'Denied', 'Released'])) {
        $response['message'] = 'No registration ID(s) or an invalid status was provided.';
        echo json_encode($response);
        exit;
    }

    try {
        // Create placeholders for the IN clause
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        // Conditionally add amount_approved to the update
        $sql_parts = ["status = ?", "remarks = ?"];
        $params = [$status, $remarks];

        if ($status === 'Approved') {
            // Get the program type to determine the fixed amount
            $typeStmt = $pdo->prepare("SELECT type FROM assistance WHERE assistance_id = ?");
            $typeStmt->execute([$ids[0]]); // Use the first ID, assuming bulk approval is for the same type
            $programType = $typeStmt->fetchColumn();

            if (!$programType || !isset(ASSISTANCE_AMOUNTS[$programType])) {
                throw new Exception("Invalid program type or fixed amount not defined.");
            }
            $amount = ASSISTANCE_AMOUNTS[$programType];

            $sql_parts[] = "amount_approved = ?";
            $sql_parts[] = "approval_date = NOW()";
            $params[] = $amount;
        } elseif ($status === 'Released') {
            $sql_parts[] = "released_date = NOW()";
            $sql_parts[] = "released_by_user_id = ?";
            $params[] = $_SESSION['user_id'];
        }
        $sql = "UPDATE assistance SET " . implode(', ', $sql_parts) . " WHERE assistance_id IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $params = array_merge($params, $ids);
        $stmt->execute($params);

        $response['success'] = true;
        $response['message'] = "Registration(s) have been updated to {$status}.";
    } catch (PDOException $e) {
        error_log("PDO Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred. Please try again later.';
    }
}

echo json_encode($response);
?>