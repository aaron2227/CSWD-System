<?php
session_start();
require_once '../../config.php'; // Establishes $pdo connection

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Security: Ensure user is an admin/superadmin
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] !== 'admin' && $_SESSION['user_type'] !== 'superadmin')) {
    $response['message'] = 'Unauthorized access.';
    http_response_code(403);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $proposalId = $data['id'] ?? null;
    $newStatus = $data['status'] ?? null;

    if (empty($proposalId) || !in_array($newStatus, ['Approved', 'Rejected'])) {
        $response['message'] = 'Invalid proposal ID or status provided.';
        echo json_encode($response);
        exit;
    }

    $pdo->beginTransaction();

    try {
        // If we are approving a new budget, we should supersede any other approved budget for the same fiscal year.
        if ($newStatus === 'Approved') {
            // First, get the fiscal year of the proposal being approved.
            $stmt_get_year = $pdo->prepare("SELECT fiscal_year FROM budget_proposals WHERE id = ?");
            $stmt_get_year->execute([$proposalId]);
            $fiscalYear = $stmt_get_year->fetchColumn();

            if ($fiscalYear) {
                // Set any other 'Approved' proposals for that year to 'Superseded' (or another status like 'Archived').
                $stmt_supersede = $pdo->prepare("UPDATE budget_proposals SET status = 'Superseded' WHERE fiscal_year = ? AND status = 'Approved'");
                $stmt_supersede->execute([$fiscalYear]);
            }
        }

        // Now, update the status of the target proposal.
        $stmt_update = $pdo->prepare("UPDATE budget_proposals SET status = ? WHERE id = ?");
        $stmt_update->execute([$newStatus, $proposalId]);

        $pdo->commit();

        $response['success'] = true;
        $response['message'] = "Proposal has been successfully {$newStatus}.";
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Proposal Status Update Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred. Please try again later.';
    }
}

echo json_encode($response);
?>
