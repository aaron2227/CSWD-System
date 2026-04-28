<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An error occurred.', 'data' => []];

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['user', 'admin', 'superadmin'])) {
    $response['message'] = 'Unauthorized access.';
    http_response_code(403);
    echo json_encode($response);
    exit;
}

$query = $_GET['query'] ?? '';

// If the query is not numeric (i.e., it's a name search), it must be at least 2 characters.
if (!is_numeric($query) && strlen($query) < 2) {
    $response['message'] = 'Search query is too short.';
    echo json_encode($response);
    exit;
}

try {
    $sql = "SELECT 
                m.member_id, m.first_name, m.last_name, m.mobile_number, m.relationship_to_head, h.house_number,
                f.family_name,
                b.barangay_name
            FROM member m
            LEFT JOIN family f ON m.family_id = f.family_id
            LEFT JOIN house h ON f.house_id = h.house_id
            LEFT JOIN barangay b ON h.barangay_id = b.barangay_id
            WHERE CONCAT(m.first_name, ' ', m.last_name) LIKE :query OR m.member_id = :id_query
            LIMIT 10";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':query' => "%$query%", ':id_query' => $query]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response = ['success' => true, 'data' => $results];
} catch (PDOException $e) {
    error_log("Search Member Error: " . $e->getMessage());
    $response['message'] = 'Database error during search.';
}

echo json_encode($response);
