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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    http_response_code(405);
    echo json_encode($response);
    exit;
}

$familyId = $_POST['family_id'] ?? null;
if (!$familyId) {
    $response['message'] = 'Family ID is missing.';
    echo json_encode($response);
    exit;
}

$pdo->beginTransaction();

try {
    // --- 1. Get Head Member ID and current House ID ---
    $stmt = $pdo->prepare("SELECT head_member_id, house_id FROM family WHERE family_id = ?");
    $stmt->execute([$familyId]);
    $familyInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    $headMemberId = $familyInfo['head_member_id'];
    $oldHouseId = $familyInfo['house_id'];

    // --- 2. Update Head of Family's Information ---
    $stmt = $pdo->prepare("UPDATE member SET first_name = ?, last_name = ?, mobile_number = ? WHERE member_id = ?");
    $stmt->execute([
        $_POST['first-name'],
        $_POST['last-name'],
        $_POST['mobile-number'],
        $headMemberId
    ]);

    // --- 3. Update Family's Address (House and Barangay) ---
    $newBarangayId = $_POST['barangay_id'];
    $newHouseNumber = $_POST['house-number'];

    // Find or create the new house record
    $stmt = $pdo->prepare("SELECT house_id FROM house WHERE house_number = ? AND barangay_id = ?");
    $stmt->execute([$newHouseNumber, $newBarangayId]);
    $newHouseId = $stmt->fetchColumn();

    if (!$newHouseId) {
        $stmt = $pdo->prepare("INSERT INTO house (house_number, barangay_id) VALUES (?, ?)");
        $stmt->execute([$newHouseNumber, $newBarangayId]);
        $newHouseId = $pdo->lastInsertId();
    }

    // Update the family's house_id
    $stmt = $pdo->prepare("UPDATE family SET house_id = ? WHERE family_id = ?");
    $stmt->execute([$newHouseId, $familyId]);

    // --- 4. Handle Family Members ---
    // First, get all existing members (excluding the head)
    $stmt = $pdo->prepare("SELECT member_id FROM member WHERE family_id = ? AND member_id != ?");
    $stmt->execute([$familyId, $headMemberId]);
    $existingMemberIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $submittedMemberIds = [];
    if (isset($_POST['family_members']) && is_array($_POST['family_members'])) {
        foreach ($_POST['family_members'] as $memberData) {
            $memberId = $memberData['id'] ?? null;
            list($firstName, $lastName) = explode(' ', $memberData['name'] . ' ', 2);

            if ($memberId && $memberId !== 'new') { // Existing member
                $stmt = $pdo->prepare("UPDATE member SET first_name = ?, last_name = ?, relationship_to_head = ?, birthdate = ? WHERE member_id = ? AND family_id = ?");
                $stmt->execute([$firstName, $lastName, $memberData['relationship'], $memberData['birthdate'], $memberId, $familyId]);
                $submittedMemberIds[] = $memberId;
            } else { // New member
                $stmt = $pdo->prepare("INSERT INTO member (family_id, first_name, last_name, relationship_to_head, birthdate) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$familyId, $firstName, $lastName, $memberData['relationship'], $memberData['birthdate']]);
            }
        }
    }

    // Determine which members to delete
    $membersToDelete = array_diff($existingMemberIds, $submittedMemberIds);
    if (!empty($membersToDelete)) {
        $placeholders = implode(',', array_fill(0, count($membersToDelete), '?'));
        $stmt = $pdo->prepare("DELETE FROM member WHERE family_id = ? AND member_id IN ($placeholders)");
        $stmt->execute(array_merge([$familyId], $membersToDelete));
    }

    // --- 5. Handle File Uploads (if any) ---
    // This part is simplified. For a full implementation, you'd also delete old files.
    $uploadDir = '../../uploads/';
    if (isset($_FILES['barangay-indigency-file']) && $_FILES['barangay-indigency-file']['error'] === UPLOAD_ERR_OK) {
        $fileName = uniqid() . '-' . basename($_FILES['barangay-indigency-file']['name']);
        move_uploaded_file($_FILES['barangay-indigency-file']['tmp_name'], $uploadDir . $fileName);
        $stmt = $pdo->prepare("UPDATE family SET barangay_indigency_path = ? WHERE family_id = ?");
        $stmt->execute([$uploadDir . $fileName, $familyId]);
    }
    if (isset($_FILES['valid-id-file']) && $_FILES['valid-id-file']['error'] === UPLOAD_ERR_OK) {
        $fileName = uniqid() . '-' . basename($_FILES['valid-id-file']['name']);
        move_uploaded_file($_FILES['valid-id-file']['tmp_name'], $uploadDir . $fileName);
        $stmt = $pdo->prepare("UPDATE family SET valid_id_path = ? WHERE family_id = ?");
        $stmt->execute([$uploadDir . $fileName, $familyId]);
    }

    // --- 6. Log the activity ---
    $userId = $_SESSION['user_id'];
    $description = "Updated family record for ID: {$familyId}.";
    $logStmt = $pdo->prepare("INSERT INTO activity_log (user_id, activity_type, description, related_id) VALUES (?, 'Update Family', ?, ?)");
    $logStmt->execute([$userId, $description, $familyId]);

    $pdo->commit();
    $response['success'] = true;
    $response['message'] = 'Family details updated successfully!';

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Update Family Error: " . $e->getMessage());
    $response['message'] = 'Database error during update: ' . $e->getMessage();
}

echo json_encode($response);
