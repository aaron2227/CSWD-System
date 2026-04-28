<?php
// 1. Define the configuration for the Medical dashboard
$program_config = [
    'program_type' => 'Medical',
    'page_title' => 'Medical Assistance Dashboard',
    'program_title' => 'Medical Assistance Overview',
    'theme_color' => 'red',
    'sidebar_path' => '../../includes/medical/sidebar.php',
    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8c1.657 0 3 .895 3 2s-1.343 2-3 2-3-.895-3-2 1.343-2 3-2z" />
               <path stroke-linecap="round" stroke-linejoin="round" d="M12 19c-1.657 0-3-.895-3-2s1.343-2 3-2 3 .895 3 2-1.343 2-3 2z" />
               <path stroke-linecap="round" stroke-linejoin="round" d="M12 11a7 7 0 110-14 7 7 0 010 14z" />
               <path stroke-linecap="round" stroke-linejoin="round" d="M12 15a7 7 0 100 14 7 7 0 000-14z" />'
];

// 2. Include the reusable template
require_once '../../includes/templates/dashboard_template.php';
?>
