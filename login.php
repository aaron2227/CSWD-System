<?php
session_start();
include_once 'config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['email'] ?? null;
    $password = $data['password'] ?? null;
    $programType = $data['programType'] ?? null;

    if (empty($username) || empty($password)) {
        $response['message'] = 'Please provide both username and password.';
        echo json_encode($response);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, password, user_type, program_type FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        if (password_verify($password, $user['password'])) {
            // If a specific programType was passed from the login form, validate it
            if ($programType !== null && $user['user_type'] === 'user' && $user['program_type'] !== $programType) {
                $response['message'] = "This account is not registered for the selected program. Please log in with the correct account or use the general 'Login' button for other account types.";
                echo json_encode($response);
                exit;
            }
            if ($programType !== null && in_array($user['user_type'], ['admin', 'superadmin'])) {
                $response['message'] = "Admin accounts must use the general 'Login' button, not a program-specific one.";
                echo json_encode($response);
                exit;
            }
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['program_type'] = $user['program_type'];

            // Determine redirect path based on user type and program type
            $redirect_url = 'public/user/dashboard.php'; // Default for users
            if ($user['user_type'] === 'superadmin') {
                $redirect_url = 'public/admin/dashboard.php'; // Superadmin redirect
            } elseif ($user['user_type'] === 'user') {
                switch ($user['program_type']) {
                    case 'PWD':
                        $redirect_url = 'public/pwd/dashboard.php';
                        break;
                    case 'Medical':
                        $redirect_url = 'public/medical/dashboard.php';
                        break;
                    case 'Burial':
                        $redirect_url = 'public/burial/dashboard.php';
                        break;
                    case 'Family':
                        $redirect_url = 'public/headofFamily/dashboard.php';
                        break;
                }
            }
            $response = ['success' => true, 'message' => 'Login successful!', 'redirect' => $redirect_url, 'userType' => $user['user_type']];
        } else {
            $response['message'] = 'Invalid username or password.';
        }
    } else {
        $response['message'] = 'Invalid username or password.';
    }
}

echo json_encode($response, JSON_UNESCAPED_SLASHES);
$pdo = null; // Close the PDO connection