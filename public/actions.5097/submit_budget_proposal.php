<?php
session_start();
require_once '../../config.php'; // Establishes $pdo connection

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Security: Ensure user is logged in (and is an admin, if needed)
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $proposalItems = $data['items'] ?? [];
    $totalAmount = $data['total'] ?? 0;

    if (empty($proposalItems) || $totalAmount <= 0) {
        $response['message'] = 'Invalid proposal data. Please provide at least one program with an amount.';
        echo json_encode($response);
        exit;
    }

    $pdo->beginTransaction();

    try {
        // 1. Insert into budget_proposals table
        $fiscalYear = date('Y') + 1; // Assuming proposal is for the next year
        $proposalIdStr = 'BPR-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $userId = $_SESSION['user_id'];

        $sqlProposal = "INSERT INTO budget_proposals (proposal_id_str, fiscal_year, total_amount, created_by_user_id) VALUES (?, ?, ?, ?)";
        $stmtProposal = $pdo->prepare($sqlProposal);
        $stmtProposal->execute([$proposalIdStr, $fiscalYear, $totalAmount, $userId]);
        
        $proposalId = $pdo->lastInsertId();

        // 2. Insert into budget_proposal_items table
        $sqlItems = "INSERT INTO budget_proposal_items (proposal_id, program_name, proposed_amount, justification) VALUES (?, ?, ?, ?)";
        $stmtItems = $pdo->prepare($sqlItems);

        foreach ($proposalItems as $item) {
            $stmtItems->execute([
                $proposalId,
                $item['programName'],
                $item['amount'],
                $item['justification']
            ]);
        }

        $pdo->commit();

        $response['success'] = true;
        $response['message'] = 'Budget proposal created successfully!';
        $response['proposalIdStr'] = $proposalIdStr;
        $response['fiscalYear'] = $fiscalYear;

    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Budget Proposal Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred. Could not save the proposal.';
    }
}

echo json_encode($response);
?>