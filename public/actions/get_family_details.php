<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An error occurred.'];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Unauthorized access.';
    http_response_code(403);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['family_id'])) {
    $response['message'] = 'Invalid request.';
    http_response_code(400);
    echo json_encode($response);
    exit;
}

$familyId = $_GET['family_id'];

try {
    // Fetch family, head, and house info
    $stmt = $pdo->prepare("
        SELECT 
            f.family_id, f.family_name, f.head_member_id,
            m.first_name, m.last_name, m.mobile_number,
            h.house_number, h.barangay_id,
            f.barangay_indigency_path, f.valid_id_path
        FROM family f
        JOIN member m ON f.head_member_id = m.member_id
        JOIN house h ON f.house_id = h.house_id
        WHERE f.family_id = ?
    ");
    $stmt->execute([$familyId]);
    $familyData = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch other family members
    $stmt = $pdo->prepare("SELECT member_id, first_name, last_name, relationship_to_head, birthdate FROM member WHERE family_id = ? AND relationship_to_head != 'Head' ORDER BY member_id");
    $stmt->execute([$familyId]);
    $familyData['members'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response = ['success' => true, 'data' => $familyData];
} catch (Exception $e) {
    error_log("Get Family Details Error: " . $e->getMessage());
    $response['message'] = 'Database error while fetching family details.';
}

echo json_encode($response);
