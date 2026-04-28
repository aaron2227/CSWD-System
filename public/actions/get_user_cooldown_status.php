<?php
session_start();
require_once '../../config.php';

header('Content-Type: application/json');

$response = ['cooldown_active' => false, 'remaining_seconds' => 0];

if (!isset($_SESSION['user_id'])) {
    // Not logged in, no cooldown applies from the server's perspective for this check
    echo json_encode($response);
    exit;
}

try {
    $userCooldownStmt = $pdo->prepare("SELECT request_date FROM assistance WHERE approved_by = :user_id ORDER BY request_date DESC LIMIT 1");
    $userCooldownStmt->execute([':user_id' => $_SESSION['user_id']]);
    $lastRequest = $userCooldownStmt->fetch(PDO::FETCH_ASSOC);

    if ($lastRequest) {
        $lastRequestTime = strtotime($lastRequest['request_date']);
        $cooldownPeriod = 15 * 60; // 15 minutes in seconds
        $timeSinceLastRequest = time() - $lastRequestTime;

        if ($timeSinceLastRequest < $cooldownPeriod) {
            $response['cooldown_active'] = true;
            $response['remaining_seconds'] = $cooldownPeriod - $timeSinceLastRequest;
        }
    }
} catch (PDOException $e) {
    error_log("Cooldown check error: " . $e->getMessage());
}

echo json_encode($response);
