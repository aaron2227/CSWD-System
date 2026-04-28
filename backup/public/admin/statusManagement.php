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
            ];

            try {
                // Fetch all pending and approved registrations
                $stmt = $pdo->prepare("
                    SELECT 
                        mr.id, mr.first_name, mr.last_name, mr.barangay, mr.status, mr.program_type, mr.submitted_at, 
                        mr.barangay_indigency_path, mr.valid_id_path, mr.medical_certificate_path, mr.hospital_bill_path,
                        GROUP_CONCAT(CONCAT_WS(':', fm.full_name, fm.relationship, fm.birthdate) SEPARATOR ';') as family_members
                    FROM 
                        medical_registrations mr
                    LEFT JOIN 
                        family_members fm ON mr.id = fm.registration_id
                    WHERE 
                        mr.status IN ('Pending', 'Approved')
                    GROUP BY mr.id
                ");
                $stmt->execute();
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Group results by program type and status
                foreach ($results as $row) {
                    if (isset($registrations[$row['program_type']])) {
                        $status_key = strtolower($row['status']); // 'pending' or 'approved'
                        $registrations[$row['program_type']][$status_key][] = $row;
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

            <div class="bg-white rounded-xl shadow-lg p-6">
                <!-- Tabs for different programs -->
                <div class="flex flex-wrap gap-4 mb-6 border-b border-gray-200">
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="pwd">PWD Assistance</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-blue-500 text-blue-600 font-semibold" data-tab="medical">Medical</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="head-of-family">Head of Family</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="burial-assistance">Burial Assistance</button>
                    <button class="tab-button text-sm font-medium py-2 px-4 rounded-t-lg border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 transition-colors duration-200" data-tab="approved-list">Approved List</button>
                </div>

                 <!-- Tab Content for PWD Assistance -->
                <div id="pwd-content" class="tab-content hidden p-2">
                    <h3 class="text-lg font-semibold mb-4">PWD Assistance Program</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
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
                                            <?php if($reg['barangay_indigency_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['barangay_indigency_path'])); ?>" target="_blank" class="hover:underline">Indigency</a><br><?php endif; ?>
                                            <?php if($reg['valid_id_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['valid_id_path'])); ?>" target="_blank" class="hover:underline">Valid ID</a><br><?php endif; ?>
                                            <?php if($reg['medical_certificate_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['medical_certificate_path'])); ?>" target="_blank" class="hover:underline">Med Cert</a><br><?php endif; ?>
                                            <?php if($reg['hospital_bill_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['hospital_bill_path'])); ?>" target="_blank" class="hover:underline">Hospital Bill</a><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button class="action-btn view-btn text-white rounded-full w-24 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 mr-2" data-program-type="PWD">View</button>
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
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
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
                                    <tr><td colspan="4" class="text-center py-4 text-gray-500">No pending Medical applications.</td></tr>
                                <?php else: foreach ($registrations['Medical']['pending'] as $reg): ?>
                                    <tr data-id="<?php echo $reg['id']; ?>">
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                                            <?php if($reg['barangay_indigency_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['barangay_indigency_path'])); ?>" target="_blank" class="hover:underline">Indigency</a><br><?php endif; ?>
                                            <?php if($reg['valid_id_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['valid_id_path'])); ?>" target="_blank" class="hover:underline">Valid ID</a><br><?php endif; ?>
                                            <?php if($reg['medical_certificate_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['medical_certificate_path'])); ?>" target="_blank" class="hover:underline">Med Cert</a><br><?php endif; ?>
                                            <?php if($reg['hospital_bill_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['hospital_bill_path'])); ?>" target="_blank" class="hover:underline">Hospital Bill</a><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button class="action-btn view-btn text-white rounded-full w-24 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 mr-2" data-program-type="Medical">View</button>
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
                    <h3 class="text-lg font-semibold mb-4">Head of Family Program</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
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
                                    <tr><td colspan="6" class="text-center py-4 text-gray-500">No pending Head of Family applications.</td></tr>
                                <?php else: foreach ($registrations['Family']['pending'] as $reg): ?>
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
                                            <?php if($reg['barangay_indigency_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['barangay_indigency_path'])); ?>" target="_blank" class="hover:underline">Indigency</a><br><?php endif; ?>
                                            <?php if($reg['valid_id_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['valid_id_path'])); ?>" target="_blank" class="hover:underline">Valid ID</a><br><?php endif; ?>
                                            <?php if($reg['medical_certificate_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['medical_certificate_path'])); ?>" target="_blank" class="hover:underline">Med Cert</a><br><?php endif; ?>
                                            <?php if($reg['hospital_bill_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['hospital_bill_path'])); ?>" target="_blank" class="hover:underline">Hospital Bill</a><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                             <button class="action-btn view-btn text-white rounded-full w-24 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 mr-2" data-program-type="Family">View</button>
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
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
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
                                    <tr><td colspan="4" class="text-center py-4 text-gray-500">No pending Burial applications.</td></tr>
                                <?php else: foreach ($registrations['Burial']['pending'] as $reg): ?>
                                    <tr data-id="<?php echo $reg['id']; ?>">
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($reg['barangay']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                                            <?php if($reg['barangay_indigency_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['barangay_indigency_path'])); ?>" target="_blank" class="hover:underline">Indigency</a><br><?php endif; ?>
                                            <?php if($reg['valid_id_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['valid_id_path'])); ?>" target="_blank" class="hover:underline">Valid ID</a><br><?php endif; ?>
                                            <?php if($reg['medical_certificate_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['medical_certificate_path'])); ?>" target="_blank" class="hover:underline">Med Cert</a><br><?php endif; ?>
                                            <?php if($reg['hospital_bill_path']): ?><a href="<?php echo htmlspecialchars(str_replace('../../', '../../', $reg['hospital_bill_path'])); ?>" target="_blank" class="hover:underline">Hospital Bill</a><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button class="action-btn view-btn text-white rounded-full w-24 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 mr-2" data-program-type="Burial">View</button>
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
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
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
                                                <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-blue-500 hover:bg-blue-600 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>">View Receipt</button>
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
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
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
                                                <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-green-500 hover:bg-green-700 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>">View Receipt</button>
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
                            Head of Family Assistance
                            <span class="text-sm font-medium text-purple-500 ml-2"><?php echo count($registrations['Family']['approved']); ?> approved</span>
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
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
                                        <tr><td colspan="5" class="text-center py-4 text-gray-500">No approved Head of Family applications.</td></tr>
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
                                                <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-purple-500 hover:bg-purple-600 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>">View Receipt</button>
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
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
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
                                                <button class="view-receipt-btn text-white rounded-full w-32 p-2 bg-cyan-500 hover:bg-cyan-700 transition-colors duration-200" data-id="<?php echo $reg['id']; ?>">View Receipt</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

            <!-- The new Approval Receipt Modal -->
        <div id="approval-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-600 bg-opacity-50 transition-all duration-300 ease-in-out invisible opacity-0">
            <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-md max-h-4/5 overflow-y-auto transform transition-all duration-300 ease-in-out scale-95 sm:my-8 sm:align-middle sm:max-w-sm">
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
                        <div class="text-sm text-gray-700">Approval Date: <span id="modal-approval-date" class="font-medium"></span></div>
                        <div class="text-sm text-gray-700">Receipt ID: <span id="modal-receipt-id" class="font-medium"></span></div>
                        <div class="text-sm text-gray-700">Estimated Cost: <span id="modal-estimated-cost" class="font-medium"></span></div>
                    </div>
                    
                    <button id="close-approval-modal" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300 ease-in-out shadow-sm">
                        Close
                    </button>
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


        mainContent.addEventListener('click', function(event) {
            const button = event.target.closest('.action-btn, .view-member-btn');
            if (!button) return;

            if (button.classList.contains('view-member-btn')) {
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

            if (button.classList.contains('action-btn')) {
                const row = button.closest('tr');
                const registrationId = row.dataset.id;
                let status = '';

             if (button.classList.contains('view-btn')) {
                  const programType = button.dataset.programType;
                   fetch(`../actions/get_program_details.php?id=${registrationId}&program_type=${programType}`)
                        .then(res => res.json())
                        .then(response => {
                            if (response.success) {
                                const details = response.data;
                                const beneficiaryName = `${details.first_name} ${details.last_name}`;
                                const approvalDate = new Date(details.submitted_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
                                const receiptId = `CSWD-${details.id.toString().padStart(5, '0')}`;

                                document.getElementById('modal-beneficiary').textContent = beneficiaryName;
                                document.getElementById('modal-program').textContent = details.program_type;
                                document.getElementById('modal-barangay').textContent = details.barangay;
                                document.getElementById('modal-approval-date').textContent = approvalDate;
                                document.getElementById('modal-receipt-id').textContent = receiptId;
                                document.getElementById('modal-estimated-cost').textContent = details.estimated_cost;      
                                approvalModal.classList.remove('invisible', 'opacity-0');
                                approvalModal.querySelector("div").classList.remove("scale-95");
                                approvalModal.querySelector("div").classList.add("scale-100");
                            } else {
                                Swal.fire('Error!', response.message, 'error');
                            }
                        }).catch(err => {
                            Swal.fire('Error!', 'Could not fetch registration details.', 'error');
                        });
                   return;






             }

            let actionText = '';

            if (button.classList.contains('approve-btn')) {
                status = 'Approved';
                actionText = 'approve';
            } else if (button.classList.contains('reject-btn')) {
                status = 'Rejected';
                actionText = 'reject';
            }

            if (status) {
                Swal.fire({
                    title: `Are you sure you want to ${actionText} this application?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Yes, ${actionText} it!`
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('../actions/update_registration_status.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: registrationId, status: status })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Success!', data.message, 'success').then(() => {
                                    // For simplicity, we reload the page to see the changes.
                                    // A more advanced implementation would move the row to the 'Approved' tab.
                                    location.reload();
                                });
                            } else {
                                Swal.fire('Error!', data.message, 'error');
                            }
                        }).catch(err => {
                            Swal.fire('Error!', 'An unexpected error occurred.', 'error');
                        });
                    }
                });
            }
            }
        });

        closeApprovalModalBtn.addEventListener('click', () => {
            approvalModal.classList.add('invisible', 'opacity-0');
            approvalModal.querySelector("div").classList.remove("scale-100");
            approvalModal.querySelector("div").classList.add("scale-95");
        });

        // Hide modal when clicking outside of it
        approvalModal.addEventListener('click', (event) => {
            if (event.target === approvalModal) {
                approvalModal.classList.add('invisible', 'opacity-0');
                approvalModal.querySelector("div").classList.remove("scale-100");
                approvalModal.querySelector("div").classList.add("scale-95");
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

        // The old modal logic for showing a receipt can be repurposed or removed.
        // For now, we will keep it for the "View Receipt" buttons.
        mainContent.addEventListener('click', function(event) {
            const button = event.target.closest('.view-receipt-btn');
            if (!button) return;
            
            const registrationId = button.dataset.id;

            fetch(`../actions/get_registration_details.php?id=${registrationId}`)
                .then(res => res.json())
                .then(response => {
                    if (response.success) {
                        const details = response.data;
                        const beneficiaryName = `${details.first_name} ${details.last_name}`;
                        const approvalDate = new Date(details.submitted_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
                        const receiptId = `CSWD-${details.id.toString().padStart(5, '0')}`;

                        // Clear previous data
                        document.getElementById('modal-beneficiary').textContent = '';
                        document.getElementById('modal-program').textContent = '';
                        document.getElementById('modal-barangay').textContent = '';
                        document.getElementById('modal-approval-date').textContent = '';
                        document.getElementById('modal-receipt-id').textContent = '';
                        document.getElementById('modal-estimated-cost').textContent = '';
                        document.getElementById('modal-beneficiary').textContent = beneficiaryName;
                        document.getElementById('modal-program').textContent = details.program_type;
                        document.getElementById('modal-barangay').textContent = details.barangay;
                        document.getElementById('modal-approval-date').textContent = approvalDate;
                        document.getElementById('modal-receipt-id').textContent = receiptId;

                        approvalModal.classList.remove('invisible', 'opacity-0');
                        approvalModal.querySelector("div").classList.remove("scale-95");
                        approvalModal.querySelector("div").classList.add("scale-100");
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                }).catch(err => {
                    Swal.fire('Error!', 'Could not fetch registration details.', 'error');
                });
        });

    </script>
</body>

</html>
