<?php
$requests_config = [
    'program_type' => 'PWD',
    'program_name' => 'PWD Assistance',
    'page_title' => 'PWD - Pending Requests',
    'page_header' => 'Pending PWD Requests',
    'sidebar_path' => '../../includes/pwd/sidebar.php',
    'status_query' => "('Pending', 'Submitted', 'Denied')",
    'table_headers' => ['Beneficiary', 'Program', 'Barangay', 'Date Submitted', 'Attachments', 'Status', 'Action'],
    'attachment_map' => [
        'barangay_indigency_path' => 'Indigency',
        'valid_id_path' => 'Valid ID',
        'medical_certificate_path' => 'PWD ID/Cert',
    ],
    'action_button_text' => 'Mark as Pending',
];

require_once '../../includes/templates/pending_requests_template.php';
?>
