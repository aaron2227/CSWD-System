<?php
$requests_config = [
    'program_type' => 'Burial',
    'program_name' => 'Burial Assistance',
    'page_title' => 'Burial - Pending Requests',
    'page_header' => 'Pending Burial Requests',
    'sidebar_path' => '../../includes/burial/sidebar.php',
    'status_query' => "('Pending', 'Submitted', 'Denied')",
    'table_headers' => ['Beneficiary', 'Program', 'Barangay', 'Date Submitted', 'Attachments', 'Status', 'Action'],
    'attachment_map' => [
        'barangay_indigency_path' => 'Indigency',
        'valid_id_path' => 'Valid ID',
        'medical_certificate_path' => 'Death Cert',
    ],
    'action_button_text' => 'Mark as Pending',
];

require_once '../../includes/templates/pending_requests_template.php';
?>
