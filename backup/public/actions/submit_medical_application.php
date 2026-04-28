<?php
session_start();
require_once '../../config.php'; // Assuming this file creates the PDO connection object $pdo

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // Basic validation
    if (empty($data['full_name']) || empty($data['birthdate']) || empty($data['address']) || empty($data['phone_number']) || empty($data['medical_condition']) || empty($data['assistance_needed'])) {
        $response['message'] = 'Please fill out all required fields.';
        echo json_encode($response);
        exit;
    }

    try {
        $sql = "INSERT INTO medical_assistance_applications (full_name, birthdate, address, phone_number, email, medical_condition, assistance_needed) VALUES (:full_name, :birthdate, :address, :phone_number, :email, :medical_condition, :assistance_needed)";
        
        $stmt = $pdo->prepare($sql);

        // Bind parameters
        $stmt->bindParam(':full_name', $data['full_name']);
        $stmt->bindParam(':birthdate', $data['birthdate']);
        $stmt->bindParam(':address', $data['address']);
        $stmt->bindParam(':phone_number', $data['phone_number']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':medical_condition', $data['medical_condition']);
        $stmt->bindParam(':assistance_needed', $data['assistance_needed']);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Your application has been submitted successfully!';
        } else {
            $response['message'] = 'Failed to submit application. Please try again.';
        }
    } catch (PDOException $e) {
        // Log error for debugging, but show a generic message to the user
        error_log("PDO Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred. Please try again later.';
    }
}

echo json_encode($response);

?>