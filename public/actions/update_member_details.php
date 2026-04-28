<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An error occurred.'];

if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] !== 'admin' && $_SESSION['user_type'] !== 'superadmin')) {
    $response['message'] = 'Unauthorized access.';
    http_response_code(403);
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit;
}

$memberId = $_POST['registration_id'] ?? null;
$firstName = $_POST['first-name'] ?? null;
$lastName = $_POST['last-name'] ?? null;
$mobileNumber = $_POST['mobile-number'] ?? null;
$newBarangayName = $_POST['barangay'] ?? null;
$newHouseNumber = $_POST['house-number'] ?? null;

if (empty($memberId) || empty($firstName) || empty($lastName) || empty($newBarangayName)) {
    $response['message'] = 'Missing required fields.';
    echo json_encode($response);
    exit;
}

$pdo->beginTransaction();

try {
    // 1. Update basic member info
    $stmt = $pdo->prepare("UPDATE member SET first_name = ?, last_name = ?, mobile_number = ? WHERE member_id = ?");
    $stmt->execute([$firstName, $lastName, $mobileNumber, $memberId]);

    // 2. Handle Barangay Change
    // Get current family and house info for the member
    $stmt = $pdo->prepare("
        SELECT m.family_id, h.house_id, h.house_number, b.barangay_name 
        FROM member m
        JOIN family f ON m.family_id = f.family_id
        JOIN house h ON f.house_id = h.house_id
        JOIN barangay b ON h.barangay_id = b.barangay_id
        WHERE m.member_id = ?
    ");
    $stmt->execute([$memberId]);
    $currentLocation = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if location has changed (only possible for Head of Family)
    if ($currentLocation && ($currentLocation['barangay_name'] !== $newBarangayName || $currentLocation['house_number'] !== $newHouseNumber)) {
        // The location has changed, so we need to move the family's house association.
        $familyId = $currentLocation['family_id'];
        $oldHouseId = $currentLocation['house_id'];

        // Get the ID of the new barangay
        $stmt = $pdo->prepare("SELECT barangay_id FROM barangay WHERE barangay_name = ?");
        $stmt->execute([$newBarangayName]);
        $newBarangayId = $stmt->fetchColumn();

        if (!$newBarangayId) {
            throw new Exception("The new barangay '{$newBarangayName}' does not exist.");
        }

        // Find or create the house in the new barangay
        $stmt = $pdo->prepare("SELECT house_id FROM house WHERE house_number = ? AND barangay_id = ?");
        $stmt->execute([$newHouseNumber, $newBarangayId]);
        $newHouseId = $stmt->fetchColumn();

        // If the house does not exist in the new barangay, create it.
        if (!$newHouseId) {
            $insertHouseStmt = $pdo->prepare("INSERT INTO house (house_number, barangay_id) VALUES (?, ?)");
            $insertHouseStmt->execute([$newHouseNumber, $newBarangayId]);
            $newHouseId = $pdo->lastInsertId();
        }

        // Update the family's house_id to the new one
        $stmt = $pdo->prepare("UPDATE family SET house_id = ? WHERE family_id = ?");
        $stmt->execute([$newHouseId, $familyId]);

        // Optional Cleanup: Check if the old house is now orphaned
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM family WHERE house_id = ?");
        $stmt->execute([$oldHouseId]);
        $familyCountInOldHouse = $stmt->fetchColumn();

        if ($familyCountInOldHouse == 0) {
            // The old house is empty, so we can delete it.
            $stmt = $pdo->prepare("DELETE FROM house WHERE house_id = ?");
            $stmt->execute([$oldHouseId]);
        }
    }

    $pdo->commit();

    // Log the activity
    $userId = $_SESSION['user_id'] ?? null;
    $description = "Updated details for member: {$firstName} {$lastName} (ID: {$memberId}).";
    $logStmt = $pdo->prepare("INSERT INTO activity_log (user_id, activity_type, description, related_id) VALUES (?, 'Update Member', ?, ?)");
    $logStmt->execute([$userId, $description, $memberId]);

    $response = ['success' => true, 'message' => 'Member details updated successfully!'];

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Update Member Error: " . $e->getMessage());
    $response['message'] = 'Database error during update: ' . $e->getMessage();
}

echo json_encode($response);
?>
