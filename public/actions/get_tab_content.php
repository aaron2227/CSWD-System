<?php
session_start();
require_once '../../config.php';

// Security check: Ensure the user is an admin.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['admin', 'superadmin'])) {
    http_response_code(403); // Forbidden
    echo "Unauthorized access.";
    exit;
}

$tab = $_GET['tab'] ?? '';

// Whitelist of allowed tabs to prevent arbitrary file inclusion.
$allowed_tabs = [
    'program-beneficiaries' => '../../includes/admin/programBeneficiaries.php',
    'budget-prediction' => '../../includes/admin/budgetPrediction.php',
    'historical-analysis' => '../../includes/admin/dataAnalysis.php',
];

if (array_key_exists($tab, $allowed_tabs)) {
    $file_to_include = $allowed_tabs[$tab];
    if (file_exists($file_to_include)) {
        include $file_to_include;
    } else {
        echo "<p class='text-red-500'>Error: Content file not found.</p>";
    }
} else {
    echo "<p class='text-red-500'>Error: Invalid tab requested.</p>";
}
?>