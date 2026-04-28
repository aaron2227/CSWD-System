<?php
session_start();
// Check if the user is logged in and is an admin or superadmin.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['admin', 'superadmin'])) {
    // Redirect to the login page
    header('Location: /CSWD%20System/index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSWD Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
     <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            @apply bg-gray-100;
        }
        .sidebar {
            /* Custom styling for the active state */
            @apply relative overflow-y-auto z-50 transition-transform duration-300 transform -translate-x-full md:translate-x-0;
        }
        .sidebar.open {
            @apply translate-x-0;
        }
        .table-data {
  -ms-overflow-style: none; /* IE and Edge */
  scrollbar-width: none;  /* Firefox */
}
.table-data::-webkit-scrollbar {
  display: none;
}
    @media screen and (min-width: 300px) and (max-width: 400px) {
  .table-data {
    width: 300px;
  }
}
        @media screen and (min-width: 401px) and (max-width: 485px) {
  .table-data {
    width: 400px;
  }
}
@media screen and (min-width: 486px) and (max-width: 600px) {
  .table-data {
    width: 450px;
  }
}
@media screen and (min-width: 601px) and (max-width: 645px) {
  .table-data {
    width: 550px;
  }
}
@media screen and (min-width: 646) and (max-width: 1024px) {
  .table-data {
    width: 700px;
  }
}
    </style>
</head>
<body class="flex min-h-screen text-gray-800">
    
    <?php
        include_once '../../includes/admin/sidebar.php';   
    ?>  

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col">
          <?php
            require_once '../../config.php'; // Establishes $pdo connection

            $registrations = [
                'PWD' => ['pending' => [], 'approved' => []],
                'Medical' => ['pending' => [], 'approved' => []],
                'Family' => ['pending' => [], 'approved' => []],
                'Burial' => ['pending' => [], 'approved' => []],
                'Denied' => [],
                'Released' => [] // Add a new category for released applications
            ];

            try {
                // Fetch all pending and approved registrations
                $stmt = $pdo->prepare("
                    SELECT a.assistance_id as id, m.first_name, m.last_name, b.barangay_name as barangay, a.status, a.type as program_type, a.request_date as submitted_at, a.remarks, a.approval_date, a.released_date, a.amount_approved,
                        CASE WHEN a.type = 'Family' THEN f.barangay_indigency_path ELSE a.barangay_indigency_path END as barangay_indigency_path,
                        CASE WHEN a.type = 'Family' THEN f.valid_id_path ELSE a.valid_id_path END as valid_id_path,
                        a.medical_certificate_path, 
                        a.hospital_bill_path,
                        (SELECT GROUP_CONCAT(CONCAT_WS(':', CONCAT(mem.first_name, ' ', mem.last_name), mem.relationship_to_head, mem.birthdate) SEPARATOR ';') 
                         FROM member mem WHERE mem.family_id = f.family_id) as family_members
                    FROM 
                        assistance a
                    JOIN member m ON a.member_id = m.member_id
                    JOIN family f ON m.family_id = f.family_id
                    JOIN house h ON f.house_id = h.house_id
                    JOIN barangay b ON h.barangay_id = b.barangay_id
                    WHERE 
                        a.status IN ('Submitted', 'Pending', 'Approved', 'Denied', 'Released')
                ");
                $stmt->execute();
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Group results by program type and status
                foreach ($results as $row) {
                    if (isset($registrations[$row['program_type']])) {
                        $status_key = strtolower($row['status']);
                        if ($status_key === 'pending') {
                            $registrations[$row['program_type']]['pending'][] = $row;
                        } elseif ($status_key === 'approved') {
                            $registrations[$row['program_type']]['approved'][] = $row;
                        } elseif ($status_key === 'denied') {
                            $registrations['Denied'][] = $row; // Add to the general 'Denied' list
                        } elseif ($status_key === 'released') {
                            $registrations['Released'][] = $row; // Add to the general 'Released' list
                        }
                    }
                }
            } catch (PDOException $e) {
                error_log("Status Management DB Error: " . $e->getMessage());
            }

            include_once '../../includes/header.php';
        ?>
        <!-- Family Mapping Content -->
        <div class="p-4 md:p-8">
             <!-- Status Management Content -->
        <div id="status-management-content" class="content-section">
            <h2 class="text-xl font-semibold mb-4">Status Management</h2>

            <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6 min-w-[340px]">
                <!-- Tabs for different programs -->
                <div class="flex flex-wrap gap-4 mb-6 border-b border-gray-200">
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="pwd">PWD Assistance</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-blue-500 text-blue-600 font-semibold" data-tab="medical">Medical</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="head-of-family">Financial Assistance</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="burial-assistance">Burial Assistance</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="approved-list">Approved List</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="denied-list">Denied List</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="released-list">Released List</button>
                </div>

                 <!-- Tab Content for PWD Assistance -->
                <div id="pwd-content" class="tab-content hidden p-2">
                    <h3 class="text-lg font-semibold mb-4">PWD Assistance Program</h3>
                    <div class="overflow-auto max-h-[60vh] table-data">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50 sticky top-0 z-10">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Members</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attachments</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                   <?php if (empty($registrations['PWD']['pending'])): ?>
                                    <tr><td colspan="4" class="text-center py-4 text-gray-500">No pending PWD applications.</td></tr>
                                <?php else: foreach ($registrations['PWD']['pending'] as $reg): ?>
                                    <tr data-id="<?php echo $reg['id']; ?>">
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                                            <?php if($reg['barangay_indigency_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['barangay_indigency_path'])); ?>" data-label="Barangay Indigency">Indigency</button><br><?php endif; ?>
                                            <?php if($reg['valid_id_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['valid_id_path'])); ?>" data-label="Valid ID">Valid ID</button><br><?php endif; ?>
                                            <?php if($reg['medical_certificate_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['medical_certificate_path'])); ?>" data-label="Medical Certificate">Med Cert</button><br><?php endif; ?>
                                            <?php if($reg['hospital_bill_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['hospital_bill_path'])); ?>" data-label="Hospital Bill">Hospital Bill</button><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button class="action-btn view-btn text-white rounded-full w-24 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 mr-2" data-program-type="PWD" data-id="<?php echo $reg['id']; ?>">View</button>
                                            <button class="action-btn approve-btn text-white rounded-full w-24 p-2 bg-green-500 hover:bg-green-600 transition-colors duration-200 mr-2">Approve</button>
                                            <button class="action-btn reject-btn text-white rounded-full w-24 p-2 bg-red-500 hover:bg-red-600 transition-colors duration-200">Reject</button>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab Content for Medical Assistance -->
                <div id="medical-content" class="tab-content p-2">
                    <h3 class="text-lg font-semibold mb-4">Medical Assistance Program</h3>
                    <div class="overflow-auto max-h-[60vh] table-data">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50 sticky top-0 z-10">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attachments</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                 <?php if (empty($registrations['Medical']['pending'])): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-gray-500">No pending Medical applications.</td></tr>
                                <?php else: foreach ($registrations['Medical']['pending'] as $reg): ?>
                                    <tr data-id="<?php echo $reg['id']; ?>">
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                                            <?php if($reg['barangay_indigency_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['barangay_indigency_path'])); ?>" data-label="Barangay Indigency">Indigency</button><br><?php endif; ?>
                                            <?php if($reg['valid_id_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['valid_id_path'])); ?>" data-label="Valid ID">Valid ID</button><br><?php endif; ?>
                                            <?php if($reg['medical_certificate_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['medical_certificate_path'])); ?>" data-label="Medical Certificate">Med Cert</button><br><?php endif; ?>
                                            <?php if($reg['hospital_bill_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['hospital_bill_path'])); ?>" data-label="Hospital Bill">Hospital Bill</button><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button class="action-btn view-btn text-white rounded-full w-24 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 mr-2" data-program-type="Medical" data-id="<?php echo $reg['id']; ?>">View</button>
                                            <button class="action-btn approve-btn text-white rounded-full w-24 p-2 bg-green-500 hover:bg-green-600 transition-colors duration-200 mr-2">Approve</button>
                                            <button class="action-btn reject-btn text-white rounded-full w-24 p-2 bg-red-500 hover:bg-red-600 transition-colors duration-200">Reject</button>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab Content for Head of Family -->
                <div id="head-of-family-content" class="tab-content hidden p-2">
                    <h3 class="text-lg font-semibold mb-4">Financial Assistance Program</h3>
                    <div class="overflow-auto max-h-[60vh] table-data">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50 sticky top-0 z-10">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Members</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attachments</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                 <?php if (empty($registrations['Family']['pending'])): ?>
                                    <tr><td colspan="6" class="text-center py-4 text-gray-500">No pending Financial Assistance applications.</td></tr><?php else: foreach ($registrations['Family']['pending'] as $reg): ?>
                                    <tr data-id="<?php echo $reg['id']; ?>">
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php
                                            if (!empty($reg['family_members'])) {
                                                echo '<ul class="space-y-1">';
                                                $members = explode(';', $reg['family_members']);
                                                foreach ($members as $memberStr) {
                                                    list($name, $relationship, $birthdate) = explode(':', $memberStr . '::');
                                                    if ($name) {
                                                        echo '<li><a href="#" class="text-blue-600 hover:underline view-member-btn" data-name="'.htmlspecialchars($name).'" data-relationship="'.htmlspecialchars($relationship).'" data-birthdate="'.htmlspecialchars($birthdate).'">'.htmlspecialchars($name).'</a></li>';
                                                    }
                                                }
                                                echo '</ul>';
                                            } else {
                                                echo 'No members listed';
                                            }
                                            ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                                            <?php if($reg['barangay_indigency_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['barangay_indigency_path'])); ?>" data-label="Barangay Indigency">Indigency</button><br><?php endif; ?>
                                            <?php if($reg['valid_id_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['valid_id_path'])); ?>" data-label="Valid ID">Valid ID</button><br><?php endif; ?>
                                            <?php if($reg['medical_certificate_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['medical_certificate_path'])); ?>" data-label="Medical Certificate">Med Cert</button><br><?php endif; ?>
                                            <?php if($reg['hospital_bill_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['hospital_bill_path'])); ?>" data-label="Hospital Bill">Hospital Bill</button><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button class="action-btn view-btn text-white rounded-full w-24 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 mr-2" data-program-type="Family" data-id="<?php echo $reg['id']; ?>">View</button>
                                            <button class="action-btn approve-btn text-white rounded-full w-24 p-2 bg-green-500 hover:bg-green-600 transition-colors duration-200 mr-2">Approve</button>
                                            <button class="action-btn reject-btn text-white rounded-full w-24 p-2 bg-red-500 hover:bg-red-600 transition-colors duration-200">Reject</button>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                           
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab Content for Burial Assistance -->
                <div id="burial-assistance-content" class="tab-content hidden p-2">
                    <h3 class="text-lg font-semibold mb-4">Burial Assistance Program</h3>
                    <div class="overflow-auto max-h-[60vh] table-data">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50 sticky top-0 z-10">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attachments</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                               <?php if (empty($registrations['Burial']['pending'])): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-gray-500">No pending Burial applications.</td></tr>
                                <?php else: foreach ($registrations['Burial']['pending'] as $reg): ?>
                                    <tr data-id="<?php echo $reg['id']; ?>">
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                                            <?php if($reg['barangay_indigency_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['barangay_indigency_path'])); ?>" data-label="Barangay Indigency">Indigency</button><br><?php endif; ?>
                                            <?php if($reg['valid_id_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['valid_id_path'])); ?>" data-label="Valid ID">Valid ID</button><br><?php endif; ?>
                                            <?php if($reg['medical_certificate_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['medical_certificate_path'])); ?>" data-label="Medical Certificate">Med Cert</button><br><?php endif; ?>
                                            <?php if($reg['hospital_bill_path']): ?><button class="attachment-preview-btn hover:underline" data-path="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['hospital_bill_path'])); ?>" data-label="Hospital Bill">Hospital Bill</button><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button class="action-btn view-btn text-white rounded-full w-24 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 mr-2" data-program-type="Burial" data-id="<?php echo $reg['id']; ?>">View</button>
                                            <button class="action-btn approve-btn text-white rounded-full w-24 p-2 bg-green-500 hover:bg-green-600 transition-colors duration-200 mr-2">Approve</button>
                                            <button class="action-btn reject-btn text-white rounded-full w-24 p-2 bg-red-500 hover:bg-red-600 transition-colors duration-200">Reject</button>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                           
                            </tbody>
                        </table>
                    </div>
                </div>

                 <!-- Tab Content for Approved List -->
                <div id="approved-list-content" class="tab-content hidden p-2">
                    <h3 class="text-lg font-semibold mb-4">Approved Beneficiaries by Program</h3>

                    <!-- PWD Assistance Section -->
                    <div class="mb-8">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">
                            PWD Assistance
                            <span class="text-sm font-medium text-blue-500 ml-2"><?php echo count($registrations['PWD']['approved']); ?> approved</span>
                        </h4>
                        <div class="overflow-auto max-h-[60vh] table-data">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0 z-10">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approval Date</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                     <?php if (empty($registrations['PWD']['approved'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No approved PWD applications.</td></tr>
                                    <?php else: foreach ($registrations['PWD']['approved'] as $reg): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($reg['submitted_at'])); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>" data-program-type="PWD">View Receipt</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Medical Assistance Section -->
                    <div class="mb-8">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">
                            Medical Assistance
                           <span class="text-sm font-medium text-green-600 ml-2"><?php echo count($registrations['Medical']['approved']); ?> approved</span>
                        </h4>
                        <div class="overflow-auto max-h-[60vh] table-data">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0 z-10">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approval Date</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                      <?php if (empty($registrations['Medical']['approved'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No approved Medical applications.</td></tr>
                                    <?php else: foreach ($registrations['Medical']['approved'] as $reg): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($reg['submitted_at'])); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-green-500 hover:bg-green-700 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>" data-program-type="Medical">View Receipt</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                              
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Head of Family Assistance Section -->
                    <div class="mb-8">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">
                            Financial Assistance
                            <span class="text-sm font-medium text-purple-500 ml-2"><?php echo count($registrations['Family']['approved']); ?> approved</span>
                        </h4>
                        <div class="overflow-auto max-h-[60vh] table-data">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0 z-10">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Members</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approval Date</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                     <?php if (empty($registrations['Family']['approved'])): ?>
                                        <tr><td colspan="5" class="text-center py-4 text-gray-500">No approved Financial Assistance applications.</td></tr>
                                    <?php else: foreach ($registrations['Family']['approved'] as $reg): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php
                                                if (!empty($reg['family_members'])) {
                                                    echo '<ul class="space-y-1">';
                                                    $members = explode(';', $reg['family_members']);
                                                    foreach ($members as $memberStr) {
                                                        list($name, $relationship, $birthdate) = explode(':', $memberStr . '::');
                                                        if ($name) {
                                                            echo '<li><a href="#" class="text-blue-600 hover:underline view-member-btn" data-name="'.htmlspecialchars($name).'" data-relationship="'.htmlspecialchars($relationship).'" data-birthdate="'.htmlspecialchars($birthdate).'">'.htmlspecialchars($name).'</a></li>';
                                                        }
                                                    }
                                                    echo '</ul>';
                                                } else {
                                                    echo 'No members listed';
                                                }
                                                ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($reg['submitted_at'])); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-purple-500 hover:bg-purple-600 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>" data-program-type="Family">View Receipt</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Burial Assistance Section -->
                    <div>
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">
                            Burial Assistance
                           <span class="text-sm font-medium text-cyan-500 ml-2"><?php echo count($registrations['Burial']['approved']); ?> approved</span>
                        </h4>
                        <div class="overflow-auto max-h-[60vh] table-data">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0 z-10">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approval Date</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                      <?php if (empty($registrations['Burial']['approved'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No approved Burial applications.</td></tr>
                                    <?php else: foreach ($registrations['Burial']['approved'] as $reg): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($reg['submitted_at'])); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-cyan-500 hover:bg-cyan-700 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>" data-program-type="Burial">View Receipt</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Tab Content for Denied List -->
                <div id="denied-list-content" class="tab-content hidden p-2">
                    <h3 class="text-lg font-semibold mb-4">Denied Applications</h3>
                    <div class="overflow-auto max-h-[60vh] table-data">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50 sticky top-0 z-10">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Program</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Submitted</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reason for Denial</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($registrations['Denied'])): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-gray-500">No denied applications.</td></tr>
                                <?php else: foreach ($registrations['Denied'] as $reg): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['program_type']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($reg['submitted_at'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Denied</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($reg['remarks'] ?? 'N/A'); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab Content for Released List -->
                <div id="released-list-content" class="tab-content hidden p-2">
                    <h3 class="text-lg font-semibold mb-4">Released Assistance</h3>
                    <div class="overflow-auto max-h-[60vh] table-data">
                        <table class="min-w-full divide-y divide-gray-200 relative">
                            <thead class="bg-gray-50 sticky top-0 z-10">
                                <tr>
                                     <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider bg-gray-50">Name</th>
                                     <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider bg-gray-50">Program</th>
                                     <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider bg-gray-50">Amount Released</th>
                                     <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider bg-gray-50">Date Released</th>
                                     <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider bg-gray-50">Status</th>
                                     <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider bg-gray-50">Receipt</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($registrations['Released'])): ?>
                                    <tr><td colspan="6" class="text-center py-4 text-gray-500">No assistance has been released yet.</td></tr>
                                <?php else: foreach ($registrations['Released'] as $reg): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['program_type']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap font-semibold text-green-600">₱<?php echo number_format($reg['amount_approved'], 2); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($reg['released_date'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Released</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>" data-program-type="<?php echo $reg['program_type']; ?>">View Receipt</button>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

         <!-- The new Approval Receipt Modal -->
        <div id="approval-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-600 bg-opacity-50 transition-all duration-300 ease-in-out invisible opacity-0">
            <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-md max-h-4/5 overflow-y-auto transform transition-all duration-300 ease-in-out scale-95 sm:my-8 sm:align-middle sm:max-w-full">
                <!-- Modal Header with checkmark -->
                <div class="flex flex-col items-center pb-3 border-b border-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h3 class="text-2xl font-semibold text-gray-900 mt-2">Approval Receipt</h3>
                </div>
                
                <!-- Modal Content -->
                <div class="mt-4 space-y-4 text-center">
                    <div class="bg-green-50 p-4 rounded-lg">
                        <div class="text-sm text-gray-700">Beneficiary: <span id="modal-beneficiary" class="font-medium"></span></div>
                        <div class="text-sm text-gray-700">Program: <span id="modal-program" class="font-medium"></span></div>
                        <div class="text-sm text-gray-700">Barangay: <span id="modal-barangay" class="font-medium"></span></div>
                        <div class="text-sm text-gray-700"><span id="modal-date-label">Date</span>: <span id="modal-date-value" class="font-medium"></span></div>
                        <div class="text-sm text-gray-700">Receipt ID: <span id="modal-receipt-id" class="font-medium"></span></div>
                        <div class="text-lg text-gray-700 mt-2">Approved Amount: <span id="modal-approved-amount" class="font-bold text-green-600"></span></div>
                    </div>
                    
                    <button id="close-approval-modal" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300 ease-in-out shadow-sm">
                        Close
                    </button>
                </div>
            </div>
        </div>

        <!-- The new View Details Modal -->
        <div id="view-details-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-600 bg-opacity-50 transition-all duration-300 ease-in-out invisible opacity-0">
            <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-lg max-h-[90vh] overflow-y-auto transform transition-all duration-300 ease-in-out scale-95 sm:max-w-full">
                <!-- Modal Header -->
                <div class="flex justify-between items-center pb-3 border-b border-gray-200">
                    <h3 class="text-2xl font-semibold text-gray-900">Application Details</h3>
                    <button id="close-details-modal" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <!-- Modal Content -->
                <div id="details-modal-content" class="mt-4 space-y-4">
                    <!-- Beneficiary Info -->
                    <div class="p-4 bg-blue-50 rounded-lg">
                        <h4 class="font-semibold text-blue-800 mb-2">Beneficiary Information</h4>
                        <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                            <div class="text-gray-500">Name:</div><div id="details-beneficiary" class="font-medium text-gray-900"></div>
                            <div class="text-gray-500">Program:</div><div id="details-program" class="font-medium text-gray-900"></div>
                            <div class="text-gray-500">Barangay:</div><div id="details-barangay" class="font-medium text-gray-900"></div>
                            <div class="text-gray-500">Request Date:</div><div id="details-request-date" class="font-medium text-gray-900"></div>
                        </div>
                    </div>
                    <!-- Program Specific Info -->
                    <div id="details-program-specific-container" class="p-4 bg-green-50 rounded-lg">
                        <h4 class="font-semibold text-green-800 mb-2">Program Specifics</h4>
                        <div id="details-program-specific-content" class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                            <!-- Dynamic content here -->
                        </div>
                    </div>
                    <!-- Attachments -->
                    <div class="p-4 bg-yellow-50 rounded-lg hidden">
                        <h4 class="font-semibold text-yellow-800 mb-2">Attachments</h4>
                        <div id="details-attachments" class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                            <!-- Attachment links here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attachment Preview Modal -->
        <div id="attachment-preview-modal" class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900 bg-opacity-75 transition-all duration-300 ease-in-out invisible opacity-0">
            <div class="bg-white p-4 rounded-xl shadow-lg w-full max-w-3xl max-h-[95vh] flex flex-col transform transition-all duration-300 ease-in-out scale-95">
                <!-- Modal Header -->
                <div class="flex justify-between items-center pb-3 border-b border-gray-200">
                    <h3 id="attachment-modal-title" class="text-xl font-semibold text-gray-900">Attachment Preview</h3>
                    <button id="close-attachment-modal" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <!-- Modal Content -->
                <div id="attachment-modal-content" class="mt-4 flex-grow flex items-center justify-center overflow-auto">
                    <!-- Image or PDF will be loaded here -->
                </div>
            </div>
        </div>


    <!-- Member Details Modal -->
    <div id="member-details-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50 flex items-center justify-center p-4">
        <div class="relative mx-auto p-6 border w-full max-w-md shadow-lg rounded-xl bg-white">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Family Member Details</h3>
            <div id="member-details-content" class="space-y-4 text-sm">
                <!-- Details will be populated by JS -->
            </div>
            <div class="mt-6 flex justify-end">
                <button type="button" id="close-member-modal-btn" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                    Close
                </button>
            </div>
        </div>
    </div>


        <script>
             // Tab switching logic for Status Management
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');

        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Get the data-tab attribute of the clicked button
                const targetTab = button.dataset.tab;

                // Remove active styles from all buttons and hide all content
                tabButtons.forEach(btn => {
                    btn.classList.remove('border-blue-500', 'text-blue-600', 'font-semibold');
                    btn.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');
                });
                tabContents.forEach(content => {
                    content.classList.add('hidden');
                });

                // Add active styles to the clicked button and show its corresponding content
                button.classList.add('border-blue-500', 'text-blue-600', 'font-semibold');
                button.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');
                document.getElementById(targetTab + '-content').classList.remove('hidden');
            });
        });
     
         // New approval modal logic
        const approvalModal = document.getElementById('approval-modal');
        const closeApprovalModalBtn = document.getElementById('close-approval-modal');
        const mainContent = document.querySelector('.content-section');
        const detailsModal = document.getElementById('view-details-modal');
        const closeDetailsModalBtn = document.getElementById('close-details-modal');
        const attachmentModal = document.getElementById('attachment-preview-modal');
        const closeAttachmentModalBtn = document.getElementById('close-attachment-modal');




        mainContent.addEventListener('click', function(event) {
            const button = event.target.closest('.action-btn, .view-member-btn, .attachment-preview-btn, .view-receipt-btn');
            if (!button) return;

            if (button.classList.contains('view-member-btn')) { // Handle Member View
                event.preventDefault();
                const name = button.dataset.name;
                const relationship = button.dataset.relationship;
                const birthdate = button.dataset.birthdate;

                let age = 'N/A';
                if (birthdate && birthdate !== 'null') {
                    const birthDateObj = new Date(birthdate);
                    const today = new Date();
                    let calculatedAge = today.getFullYear() - birthDateObj.getFullYear();
                    const m = today.getMonth() - birthDateObj.getMonth();
                    if (m < 0 || (m === 0 && today.getDate() < birthDateObj.getDate())) {
                        calculatedAge--;
                    }
                    age = calculatedAge;
                }

                const modalContent = document.getElementById('member-details-content');
                modalContent.innerHTML = `
                    <div class="flex justify-between"><strong class="font-medium text-gray-500">Name:</strong> <span class="text-gray-800 text-right">${name}</span></div>
                    <div class="flex justify-between"><strong class="font-medium text-gray-500">Relationship:</strong> <span class="text-gray-800 text-right">${relationship}</span></div>
                    <div class="flex justify-between"><strong class="font-medium text-gray-500">Birthdate:</strong> <span class="text-gray-800 text-right">${birthdate && birthdate !== 'null' ? new Date(birthdate).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) : 'N/A'}</span></div>
                    <div class="flex justify-between"><strong class="font-medium text-gray-500">Age:</strong> <span class="text-gray-800 text-right">${age}</span></div>
                `;

                document.getElementById('member-details-modal').classList.remove('hidden');
                return;
            }

            if (button.classList.contains('view-btn')) { // Handle Application Details View
                const registrationId = button.dataset.id;

             if (button.classList.contains('view-btn')) {
                const programType = button.dataset.programType;
                fetch(`../actions/get_program_details.php?id=${registrationId}&program_type=${programType}`)
                    .then(res => res.json())
                    .then(response => {
                        if (response.success) {
                            const details = response.data;
                            
                            // Populate general info
                            document.getElementById('details-beneficiary').textContent = `${details.first_name} ${details.last_name}`;
                            document.getElementById('details-program').textContent = details.program_type;
                            document.getElementById('details-barangay').textContent = details.barangay;
                            document.getElementById('details-request-date').textContent = new Date(details.request_date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });

                            // Populate program-specific info
                            const specificContent = document.getElementById('details-program-specific-content');
                            specificContent.innerHTML = ''; // Clear previous
                            if (details.medical_condition) specificContent.innerHTML += `<div class="text-gray-500">Medical Condition:</div><div class="font-medium text-gray-900">${details.medical_condition}</div>`;
                            if (details.hospital_name) specificContent.innerHTML += `<div class="text-gray-500">Hospital:</div><div class="font-medium text-gray-900">${details.hospital_name}</div>`;
                            if (details.estimated_cost) specificContent.innerHTML += `<div class="text-gray-500">Estimated Cost:</div><div class="font-medium text-gray-900">₱${parseFloat(details.estimated_cost).toLocaleString()}</div>`;

                            // Populate attachments
                            const attachmentsContent = document.getElementById('details-attachments');
                            attachmentsContent.innerHTML = ''; // Clear previous
                            const createLink = (path, label) => path ? `<button class="attachment-preview-btn text-blue-600 hover:underline col-span-1 text-left" data-path="${path.replace('../../', '../../')}" data-label="${label}">${label}</button>` : `<span class="text-gray-400 col-span-1">${label} (Not Provided)</span>`;

                            attachmentsContent.innerHTML += createLink(details.barangay_indigency_path, 'Barangay Indigency');
                            attachmentsContent.innerHTML += createLink(details.valid_id_path, 'Valid ID');
                            attachmentsContent.innerHTML += createLink(details.medical_certificate_path, 'Medical Certificate');
                            attachmentsContent.innerHTML += createLink(details.hospital_bill_path, 'Hospital Bill');

                            // Show the modal
                            detailsModal.classList.remove('invisible', 'opacity-0');
                            detailsModal.querySelector("div").classList.remove("scale-95");
                            detailsModal.querySelector("div").classList.add("scale-100");
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    }).catch(err => {
                        Swal.fire('Error!', 'Could not fetch registration details.', 'error');
                    });
                return;
             }
            }
            
            if (button.classList.contains('attachment-preview-btn')) { // Handle Attachment Preview
                event.preventDefault();
                const path = button.dataset.path;
                const label = button.dataset.label;
                const modalTitle = document.getElementById('attachment-modal-title');
                const modalContent = document.getElementById('attachment-modal-content');

                modalTitle.textContent = label;
                modalContent.innerHTML = ''; // Clear previous content

                const isPdf = path.toLowerCase().endsWith('.pdf');

                if (isPdf) {
                    modalContent.innerHTML = `<iframe src="${path}" class="w-full h-full" style="height: 80vh;" frameborder="0"></iframe>`;
                } else {
                    modalContent.innerHTML = `<img src="${path}" class="max-w-full max-h-full object-contain">`;
                }

                attachmentModal.classList.remove('invisible', 'opacity-0');
                attachmentModal.querySelector("div").classList.remove("scale-95");
                attachmentModal.querySelector("div").classList.add("scale-100");
                return;
            }

            if (button.classList.contains('approve-btn') || button.classList.contains('reject-btn')) { // Handle Approve/Reject
                const row = button.closest('tr');
                const registrationId = row.dataset.id;
                let status = '';
                let actionText = '';

            if (button.classList.contains('approve-btn')) {
                status = 'Approved';
                actionText = 'approve';
            } else if (button.classList.contains('reject-btn')) {
                status = 'Denied';
                actionText = 'deny';
            }

            if (status) {
                if (status === 'Denied') {
                    Swal.fire({
                        title: 'Reason for Denial',
                        input: 'textarea',
                        inputPlaceholder: 'Please provide a reason for denying this request...',
                        showCancelButton: true,
                        confirmButtonText: 'Deny Request',
                        confirmButtonColor: '#d33',
                        preConfirm: (reason) => {
                            if (!reason) {
                                Swal.showValidationMessage('A reason for denial is required.');
                            }
                            return reason;
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            updateStatus(registrationId, status, result.value);
                        }
                    });
                } else {
                    // For 'Approve', show a simple confirmation. The amount is now fixed on the backend.
                    Swal.fire({
                        title: 'Approve Assistance?',
                        text: "This will mark the application as approved and assign the fixed assistance amount.",
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, approve it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // The amount is handled by the backend, so we pass null for it.
                            updateStatus(registrationId, status, null, null);
                        }
                    });
                }

            }
        }

            if (button.classList.contains('view-receipt-btn')) { // Handle View Receipt
                const registrationId = button.dataset.id;
                const programType = button.dataset.programType;

                fetch(`../actions/get_program_details.php?id=${registrationId}&program_type=${programType}`)
                    .then(res => res.json())
                    .then(response => {
                        if (response.success) {
                            const details = response.data;
                            const beneficiaryName = `${details.first_name} ${details.last_name}`;
                            const receiptId = `CSWD-${details.id.toString().padStart(5, '0')}`;

                            let dateLabel = 'Approval Date';
                            let dateValue = details.approval_date;

                            if (details.status === 'Released' && details.released_date) {
                                dateLabel = 'Released Date';
                                dateValue = details.released_date;
                            }
                            const formattedDate = dateValue ? new Date(dateValue).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) : 'N/A';

                            document.getElementById('modal-beneficiary').textContent = beneficiaryName;
                            document.getElementById('modal-program').textContent = details.program_type;
                            document.getElementById('modal-barangay').textContent = details.barangay;
                            document.getElementById('modal-date-label').textContent = dateLabel;
                            document.getElementById('modal-date-value').textContent = formattedDate;
                            document.getElementById('modal-receipt-id').textContent = receiptId;
                            document.getElementById('modal-approved-amount').textContent = `₱${parseFloat(details.amount_approved || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

                            approvalModal.classList.remove('invisible', 'opacity-0');
                            approvalModal.querySelector("div").classList.remove("scale-95");
                            approvalModal.querySelector("div").classList.add("scale-100");
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    }).catch(err => {
                        Swal.fire('Error!', 'Could not fetch registration details.', 'error');
                    });
            }
        });
        function updateStatus(id, newStatus, remarks = null, amount = null) {
                    fetch('../actions/update_registration_status.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: id, status: newStatus, remarks: remarks, amount: amount })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    }).catch(err => {
                        Swal.fire('Error!', 'An unexpected error occurred.', 'error');
                    });
                }
        
        closeApprovalModalBtn.addEventListener('click', () => {
            approvalModal.classList.add('invisible', 'opacity-0');
            approvalModal.querySelector("div").classList.remove("scale-100");
            approvalModal.querySelector("div").classList.add("scale-95");
        });

        // New Details Modal close logic
        closeDetailsModalBtn.addEventListener('click', () => {
            detailsModal.classList.add('invisible', 'opacity-0');
            detailsModal.querySelector("div").classList.remove("scale-100");
            detailsModal.querySelector("div").classList.add("scale-95");
        });

        detailsModal.addEventListener('click', (event) => {
            if (event.target === detailsModal) {
                detailsModal.classList.add('invisible', 'opacity-0');
                detailsModal.querySelector("div").classList.remove("scale-100");
                detailsModal.querySelector("div").classList.add("scale-95");
            }
        });

        // Hide modal when clicking outside of it
        approvalModal.addEventListener('click', (event) => {
            if (event.target === approvalModal) {
                approvalModal.classList.add('invisible', 'opacity-0');
                approvalModal.querySelector("div").classList.remove("scale-100");
                approvalModal.querySelector("div").classList.add("scale-95");
            }
        });

        // Attachment Preview Modal close logic
        closeAttachmentModalBtn.addEventListener('click', () => {
            attachmentModal.classList.add('invisible', 'opacity-0');
            attachmentModal.querySelector("div").classList.remove("scale-100");
            attachmentModal.querySelector("div").classList.add("scale-95");
        });

        attachmentModal.addEventListener('click', (event) => {
            if (event.target === attachmentModal) {
                attachmentModal.classList.add('invisible', 'opacity-0');
                attachmentModal.querySelector("div").classList.remove("scale-100");
                attachmentModal.querySelector("div").classList.add("scale-95");
            }
        });

        // Member Details Modal Logic
        const memberModal = document.getElementById('member-details-modal');
        const closeMemberModalBtn = document.getElementById('close-member-modal-btn');

        closeMemberModalBtn.addEventListener('click', () => {
            memberModal.classList.add('hidden');
        });

        memberModal.addEventListener('click', (e) => {
            if (e.target === memberModal) {
                memberModal.classList.add('hidden');
            }
        });

    </script>
</body>

</html>
