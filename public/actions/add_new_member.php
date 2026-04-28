<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An error occurred.'];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Authentication required.';
    http_response_code(401);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit;
}

$familyId = $_POST['family_id'] ?? null;
$firstName = $_POST['first_name'] ?? null;
$lastName = $_POST['last_name'] ?? null;
$relationship = $_POST['relationship'] ?? null;
$birthdate = $_POST['birthdate'] ?? null;

if (empty($familyId) || empty($firstName) || empty($lastName) || empty($relationship) || empty($birthdate)) {
    $response['message'] = 'Missing required fields to add a new member.';
    echo json_encode($response);
    exit;
}

try {
    $sql = "INSERT INTO member (family_id, first_name, last_name, relationship_to_head, birthdate, status) 
            VALUES (:family_id, :first_name, :last_name, :relationship, :birthdate, 'Active')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':family_id' => $familyId, ':first_name' => $firstName, ':last_name' => $lastName, ':relationship' => $relationship, ':birthdate' => $birthdate]);
    $newMemberId = $pdo->lastInsertId();

    $response = ['success' => true, 'message' => 'New member added successfully!', 'new_member_id' => $newMemberId];
} catch (PDOException $e) {
    error_log("Add New Member Error: " . $e->getMessage());
    $response['message'] = 'Database error while adding new member.';
}

echo json_encode($response);
