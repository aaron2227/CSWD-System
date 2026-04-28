<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['email'] ?? null;
    $password = $data['password'] ?? null;
    $programType = $data['programType'] ?? null;

    if (empty($username) || empty($password) || empty($programType)) {
        $response['message'] = 'Please fill in all fields, including account type.';
        echo json_encode($response);
        exit;
    }

    // Basic email validation
    if (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Invalid email format. Please use your email as username.';
        echo json_encode($response);
        exit;
    }

    // Check if user already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        $response['message'] = 'An account with this email already exists.';
        echo json_encode($response);
        exit;
    }

    // Hash password and insert user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        // All new sign-ups are 'user' type by default. Store the selected program type.
        $stmt = $pdo->prepare("INSERT INTO users (username, password, user_type, program_type) VALUES (?, ?, 'user', ?)");
        $stmt->execute([$username, $hashed_password, $programType]);
        
        $response['success'] = true;
        $response['message'] = 'Registration successful! You can now log in.';

    } catch (PDOException $e) {
        error_log("Registration Error: " . $e->getMessage());
        $response['message'] = 'A database error occurred during registration.';
    }
}

echo json_encode($response);
?>