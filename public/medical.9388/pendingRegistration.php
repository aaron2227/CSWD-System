<?php
$requests_config = [
    'program_type' => 'Medical',
    'program_name' => 'Medical Assistance',
    'page_title' => 'Medical - Pending Requests',
    'page_header' => 'Pending Medical Requests',
    'sidebar_path' => '../../includes/medical/sidebar.php',
    'status_query' => "('Pending', 'Submitted', 'Denied')",
    'table_headers' => ['Beneficiary', 'Program', 'Barangay', 'Date Submitted', 'Attachments', 'Status', 'Action'],
    'attachment_map' => [
        'barangay_indigency_path' => 'Indigency',
        'valid_id_path' => 'Valid ID',
        'medical_certificate_path' => 'Med Cert',
        'hospital_bill_path' => 'Hosp. Bill',
    ],
    'action_button_text' => 'Mark as Pending',
];

require_once '../../includes/templates/pending_requests_template.php';
?>
