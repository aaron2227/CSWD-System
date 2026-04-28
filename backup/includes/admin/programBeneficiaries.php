<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
     <?php
        // It's better to have PHP logic at the top.
        // Assuming session_start() and config.php are included in a parent file or header.
        // If not, you would add:
        // session_start();
        // require_once '../../config.php';

        $programs = ['PWD', 'Medical', 'Family', 'Burial']; // Define program types
        $data = [];
        // Initialize data structure to prevent errors if DB query fails
        foreach ($programs as $program) {
            $data[$program] = ['pending_list' => [], 'pending_count' => 0, 'approved_list' => [], 'approved_count' => 0];
        }

        try {
            // Optimized Query: Get all counts in one go
            $count_stmt = $pdo->query("
                SELECT program_type, status, COUNT(*) as count 
                FROM medical_registrations 
                WHERE status IN ('Pending', 'Approved') 
                GROUP BY program_type, status
            ");
            while ($row = $count_stmt->fetch(PDO::FETCH_ASSOC)) {
                if (isset($data[$row['program_type']])) {
                    if ($row['status'] == 'Pending') {
                        $data[$row['program_type']]['pending_count'] = $row['count'];
                    } elseif ($row['status'] == 'Approved') {
                        $data[$row['program_type']]['approved_count'] = $row['count'];
                    }
                }
            }

            // Fetch lists for each program
            foreach($programs as $program) {
                $stmt_pending = $pdo->prepare("SELECT * FROM medical_registrations WHERE program_type = ? AND status = 'Pending' ORDER BY submitted_at DESC LIMIT 3");
                $stmt_pending->execute([$program]);
                $data[$program]['pending_list'] = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);

                $stmt_approved = $pdo->prepare("SELECT * FROM medical_registrations WHERE program_type = ? AND status = 'Approved' ORDER BY submitted_at DESC");
                $stmt_approved->execute([$program]);
                $data[$program]['approved_list'] = $stmt_approved->fetchAll(PDO::FETCH_ASSOC);
            }

            // Grand totals
            $total_pending = array_sum(array_column($data, 'pending_count'));
            $total_approved = array_sum(array_column($data, 'approved_count'));
            $grand_total = $total_pending + $total_approved;

            // Calculate total amounts from 'estimated_cost'
            $assistance_amounts = [];
            $total_approved_amount = 0;
            $total_pending_amount = 0;

            // Fetch approved amounts
            $stmt_approved_amount = $pdo->query("
                SELECT program_type, SUM(estimated_cost) as total 
                FROM medical_registrations 
                WHERE status = 'Approved' 
                GROUP BY program_type
            ");
            while ($row = $stmt_approved_amount->fetch(PDO::FETCH_ASSOC)) {
                if (isset($data[$row['program_type']])) {
                    $assistance_amounts[$row['program_type']]['approved'] = $row['total'];
                    $total_approved_amount += $row['total'];
                }
            }

            // Fetch pending amounts
            $stmt_pending_amount = $pdo->query("
                SELECT program_type, SUM(estimated_cost) as total 
                FROM medical_registrations 
                WHERE status = 'Pending' 
                GROUP BY program_type
            ");
            while ($row = $stmt_pending_amount->fetch(PDO::FETCH_ASSOC)) {
                if (isset($data[$row['program_type']])) {
                    $assistance_amounts[$row['program_type']]['pending'] = $row['total'];
                    $total_pending_amount += $row['total'];
                }
            }
        } catch (PDOException $e) {
            error_log("Program Beneficiaries DB Error: " . $e->getMessage());
            // Data is already initialized, so the page won't break.
        }
    ?>
    <h1 class="text-center text-2xl font-bold text-gray-800 mb-2">CSWD Program Beneficiaries</h1>
    <p class="text-center text-gray-500 mb-6">Complete List of All Beneficiaries by program and status.</p>

     <!-- Main Content Area -->
        <section class="bg-white p-6 rounded-2xl ">
            
            <!-- Tab Navigation -->
            <div class="flex space-x-8 border-b-2 border-gray-200 mb-6">
                <button id="pendingTab" class="pb-2 border-b-2 border-blue-500 text-blue-600 font-semibold transition-colors">Pending Beneficiaries</button>
                <button id="approvedTab" class="pb-2 border-b-2 border-transparent text-gray-500 font-medium hover:text-gray-700 transition-colors">Approved Beneficiaries</button>
            </div>

            <!-- Content for Pending Beneficiaries -->
            <div id="pendingContent" class="block">
                <!-- Program Overview Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- PWD Card -->
                    <div class="bg-blue-100 p-6 rounded-xl shadow-sm text-center">
                        <p class="text-blue-600 font-bold text-lg">PWD</p>                        <p class="text-blue-800 text-3xl font-bold my-1"><?php echo number_format($data['PWD']['pending_count']); ?></p>
                        <p class="text-blue-600 text-sm">Pending</p>
                        <p class="text-gray-500 text-xs">Est. ₱<?php echo number_format($assistance_amounts['PWD']['pending'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Medical Card -->
                    <div class="bg-green-100 p-6 rounded-xl shadow-sm text-center">
                        <p class="text-green-600 font-bold text-lg">Medical</p>
                        <p class="text-green-800 text-3xl font-bold my-1"><?php echo number_format($data['Medical']['pending_count']); ?></p>
                        <p class="text-green-600 text-sm">Pending</p>
                        <p class="text-gray-500 text-xs">Est. ₱<?php echo number_format($assistance_amounts['Medical']['pending'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Family Card -->
                    <div class="bg-purple-100 p-6 rounded-xl shadow-sm text-center">
                        <p class="text-purple-600 font-bold text-lg">Family</p>
                        <p class="text-purple-800 text-3xl font-bold my-1"><?php echo number_format($data['Family']['pending_count']); ?></p>
                        <p class="text-purple-600 text-sm">Pending</p>
                        <p class="text-gray-500 text-xs">Est. ₱<?php echo number_format($assistance_amounts['Family']['pending'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Burial Card -->
                    <div class="bg-yellow-100 p-6 rounded-xl shadow-sm text-center">
                        <p class="text-yellow-600 font-bold text-lg">Burial</p>
                        <p class="text-yellow-800 text-3xl font-bold my-1"><?php echo number_format($data['Burial']['pending_count']); ?></p>
                        <p class="text-yellow-600 text-sm">Pending</p>
                        <p class="text-gray-500 text-xs">Est. ₱<?php echo number_format($assistance_amounts['Burial']['pending'] ?? 0, 2); ?></p>
                    </div>
                </div>

                <!-- Beneficiaries Table Sections -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- PWD Beneficiaries Section -->
                    <div class="bg-gray-100 p-6 rounded-2xl shadow-inner">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-xl font-bold text-gray-800">PWD Beneficiaries</h3>
                            <span class="bg-yellow-200 text-yellow-800 text-xs font-semibold px-3 py-1 rounded-full">Pending</span>
                        </div>
                        <p class="text-gray-500 text-sm mb-4">Total: <?php echo $data['PWD']['pending_count']; ?></p>
                        <div class="space-y-4">
                            <?php if (empty($data['PWD']['pending_list'])): ?>
                                <p class="text-center text-gray-500 py-4">No pending PWD beneficiaries.</p>
                            <?php else: ?>
                                <?php foreach ($data['PWD']['pending_list'] as $i => $beneficiary): ?>
                                <div class="p-4 rounded-xl bg-white shadow flex justify-between items-center">
                                    <div>
                                        <p class="font-medium"><?php echo $i + 1; ?>. <?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></p>
                                        <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($beneficiary['medical_condition']); ?></p>
                                    </div>
                                    <p class="text-gray-400 text-xs"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></p>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
    
                    <!-- Medical Beneficiaries Section -->
                    <div class="bg-gray-100 p-6 rounded-2xl shadow-inner">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-xl font-bold text-gray-800">Medical Beneficiaries</h3>
                            <span class="bg-yellow-200 text-yellow-800 text-xs font-semibold px-3 py-1 rounded-full">Pending</span>
                        </div>
                        <p class="text-gray-500 text-sm mb-4">Total: <?php echo $data['Medical']['pending_count']; ?></p>
                        <div class="space-y-4">
                            <?php if (empty($data['Medical']['pending_list'])): ?>
                                <p class="text-center text-gray-500 py-4">No pending Medical beneficiaries.</p>
                            <?php else: ?>
                                <?php foreach ($data['Medical']['pending_list'] as $i => $beneficiary): ?>
                                <div class="p-4 rounded-xl bg-white shadow flex justify-between items-center">
                                    <div>
                                        <p class="font-medium"><?php echo $i + 1; ?>. <?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></p>
                                        <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($beneficiary['medical_condition']); ?></p>
                                    </div>
                                    <p class="text-gray-400 text-xs"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></p>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Family Beneficiaries Section -->
                    <div class="bg-gray-100 p-6 rounded-2xl shadow-inner">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-xl font-bold text-gray-800">Family Beneficiaries</h3>
                            <span class="bg-yellow-200 text-yellow-800 text-xs font-semibold px-3 py-1 rounded-full">Pending</span>
                        </div>
                        <p class="text-gray-500 text-sm mb-4">Total: <?php echo $data['Family']['pending_count']; ?></p>
                        <div class="space-y-4">
                            <?php if (empty($data['Family']['pending_list'])): ?>
                                <p class="text-center text-gray-500 py-4">No pending Family beneficiaries.</p>
                            <?php else: ?>
                                <?php foreach ($data['Family']['pending_list'] as $i => $beneficiary): ?>
                                <div class="p-4 rounded-xl bg-white shadow flex justify-between items-center">
                                    <div>
                                        <p class="font-medium"><?php echo $i + 1; ?>. <?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></p>
                                        <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($beneficiary['medical_condition']); ?></p>
                                    </div>
                                    <p class="text-gray-400 text-xs"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></p>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Burial Beneficiaries Section -->
                    <div class="bg-gray-100 p-6 rounded-2xl shadow-inner">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-xl font-bold text-gray-800">Burial Beneficiaries</h3>
                            <span class="bg-yellow-200 text-yellow-800 text-xs font-semibold px-3 py-1 rounded-full">Pending</span>
                        </div>
                        <p class="text-gray-500 text-sm mb-4">Total: <?php echo $data['Burial']['pending_count']; ?></p>
                        <div class="space-y-4">
                            <?php if (empty($data['Burial']['pending_list'])): ?>
                                <p class="text-center text-gray-500 py-4">No pending Burial beneficiaries.</p>
                            <?php else: ?>
                                <?php foreach ($data['Burial']['pending_list'] as $i => $beneficiary): ?>
                                <div class="p-4 rounded-xl bg-white shadow flex justify-between items-center">
                                    <div>
                                        <p class="font-medium"><?php echo $i + 1; ?>. <?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></p>
                                        <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($beneficiary['medical_condition']); ?></p>
                                    </div>
                                    <p class="text-gray-400 text-xs"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></p>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content for Approved Beneficiaries (initially hidden) -->
            <div id="approvedContent" class="hidden">
                <div class="bg-gray-100 p-6 rounded-2xl shadow-inner">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-bold text-gray-800">Approved Beneficiaries</h3>
                        <span class="bg-green-200 text-green-800 text-xs font-semibold px-3 py-1 rounded-full">Approved</span>
                    </div>
                    
                    <!-- Approved PWD List -->
                    <div class="mt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-2">PWD Assistance <span class="text-sm font-normal text-green-600 ml-2"><?php echo $data['PWD']['approved_count']; ?> approved</span></h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left table-auto min-w-full">
                                <thead>
                                    <tr class="text-gray-500 text-sm border-b">
                                        <th class="py-2 px-4 font-normal">Name</th>
                                        <th class="py-2 px-4 font-normal">Barangay</th>
                                        <th class="py-2 px-4 font-normal">Approval Date</th>
                                        <th class="py-2 px-4 font-normal">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data['PWD']['approved_list'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No approved PWD beneficiaries.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($data['PWD']['approved_list'] as $beneficiary): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['barangay']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></td>
                                            <td class="py-3 px-4"><button class="view-receipt-btn bg-red-500 text-white text-xs px-3 py-1 rounded-full hover:bg-red-600 transition-colors" data-id="<?php echo $beneficiary['id']; ?>">View Receipt</button></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approved Medical List -->
                    <div class="mt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-2">Medical Assistance <span class="text-sm font-normal text-green-600 ml-2"><?php echo $data['Medical']['approved_count']; ?> approved</span></h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left table-auto min-w-full">
                                <thead>
                                    <tr class="text-gray-500 text-sm border-b">
                                        <th class="py-2 px-4 font-normal">Name</th>
                                        <th class="py-2 px-4 font-normal">Barangay</th>
                                        <th class="py-2 px-4 font-normal">Approval Date</th>
                                        <th class="py-2 px-4 font-normal">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data['Medical']['approved_list'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No approved Medical beneficiaries.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($data['Medical']['approved_list'] as $beneficiary): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['barangay']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></td>
                                            <td class="py-3 px-4"><button class="view-receipt-btn bg-blue-500 text-white text-xs px-3 py-1 rounded-full hover:bg-blue-600 transition-colors" data-id="<?php echo $beneficiary['id']; ?>">View Receipt</button></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approved Family List -->
                    <div class="mt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-2">Family Assistance <span class="text-sm font-normal text-green-600 ml-2"><?php echo $data['Family']['approved_count']; ?> approved</span></h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left table-auto min-w-full">
                                <thead>
                                    <tr class="text-gray-500 text-sm border-b">
                                        <th class="py-2 px-4 font-normal">Name</th>
                                        <th class="py-2 px-4 font-normal">Barangay</th>
                                        <th class="py-2 px-4 font-normal">Approval Date</th>
                                        <th class="py-2 px-4 font-normal">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data['Family']['approved_list'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No approved Family beneficiaries.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($data['Family']['approved_list'] as $beneficiary): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['barangay']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></td>
                                            <td class="py-3 px-4"><button class="view-receipt-btn bg-purple-500 text-white text-xs px-3 py-1 rounded-full hover:bg-purple-600 transition-colors" data-id="<?php echo $beneficiary['id']; ?>">View Receipt</button></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approved Burial List -->
                    <div class="mt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-2">Burial Assistance <span class="text-sm font-normal text-green-600 ml-2"><?php echo $data['Burial']['approved_count']; ?> approved</span></h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left table-auto min-w-full">
                                <thead>
                                    <tr class="text-gray-500 text-sm border-b">
                                        <th class="py-2 px-4 font-normal">Name</th>
                                        <th class="py-2 px-4 font-normal">Barangay</th>
                                        <th class="py-2 px-4 font-normal">Approval Date</th>
                                        <th class="py-2 px-4 font-normal">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data['Burial']['approved_list'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No approved Burial beneficiaries.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($data['Burial']['approved_list'] as $beneficiary): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['barangay']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></td>
                                            <td class="py-3 px-4"><button class="view-receipt-btn bg-yellow-500 text-white text-xs px-3 py-1 rounded-full hover:bg-yellow-600 transition-colors" data-id="<?php echo $beneficiary['id']; ?>">View Receipt</button></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

              <!-- Summary Section -->
        <section class="bg-white p-6 rounded-2xl mt-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Total Summary</h2>
            
            <!-- Approved and Pending Beneficiaries Summary -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <!-- Approved -->
                <div class="bg-blue-50 p-6 rounded-2xl shadow-inner">
                    <h3 class="text-xl font-bold text-gray-800 mb-2">Approved Beneficiaries</h3>
                    <div class="flex items-center flex-wrap gap-4 text-sm font-semibold mb-2">
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            <span class="text-blue-600">PWD: <?php echo number_format($data['PWD']['approved_count']); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-green-500"></span>
                            <span class="text-green-600">Medical: <?php echo number_format($data['Medical']['approved_count']); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                            <span class="text-purple-600">Family: <?php echo number_format($data['Family']['approved_count']); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-yellow-500"></span>
                            <span class="text-yellow-600">Burial: <?php echo number_format($data['Burial']['approved_count']); ?></span>
                        </div>
                    </div>
                    <p class="text-gray-600 font-bold">Total Approved <span class="text-gray-900 text-lg ml-2"><?php echo number_format($total_approved); ?></span></p>
                </div>

                <!-- Pending -->
                <div class="bg-blue-50 p-6 rounded-2xl shadow-inner">
                    <h3 class="text-xl font-bold text-gray-800 mb-2">Pending Beneficiaries</h3>
                    <div class="flex items-center flex-wrap gap-4 text-sm font-semibold mb-2">
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            <span class="text-blue-600">PWD: <?php echo number_format($data['PWD']['pending_count']); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-green-500"></span>
                            <span class="text-green-600">Medical: <?php echo number_format($data['Medical']['pending_count']); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                            <span class="text-purple-600">Family: <?php echo number_format($data['Family']['pending_count']); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-yellow-500"></span>
                            <span class="text-yellow-600">Burial: <?php echo number_format($data['Burial']['pending_count']); ?></span>
                        </div>
                    </div>
                    <p class="text-gray-600 font-bold">Total Pending <span class="text-gray-900 text-lg ml-2"><?php echo number_format($total_pending); ?></span></p>
                </div>
            </div>

            <!-- Grand Total and Individual Program Overviews -->
            <div class="bg-blue-50 p-6 rounded-2xl shadow-inner mb-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-6 border-b pb-4 gap-2">
                    <h3 class="text-xl font-bold text-gray-800">Grand Total</h3>
                    <p class="text-blue-600 text-2xl sm:text-3xl font-bold"><?php echo number_format($grand_total); ?> Beneficiaries</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- PWD -->
                    <div class="p-4 rounded-xl bg-white shadow-sm border border-gray-200">
                        <p class="text-blue-600 font-bold text-lg">Total PWD</p>
                        <p class="text-blue-800 text-2xl sm:text-3xl font-bold my-1"><?php echo number_format($data['PWD']['pending_count'] + $data['PWD']['approved_count']); ?></p>
                        <p class="text-gray-500 text-xs">beneficiaries</p>
                    </div>
                    <!-- Medical -->
                    <div class="p-4 rounded-xl bg-white shadow-sm border border-gray-200">
                        <p class="text-green-600 font-bold text-lg">Total Medical</p>
                        <p class="text-green-800 text-2xl sm:text-3xl font-bold my-1"><?php echo number_format($data['Medical']['pending_count'] + $data['Medical']['approved_count']); ?></p>
                        <p class="text-gray-500 text-xs">beneficiaries</p>
                    </div>
                    <!-- Family -->
                    <div class="p-4 rounded-xl bg-white shadow-sm border border-gray-200">
                        <p class="text-purple-600 font-bold text-lg">Total Family</p>
                        <p class="text-purple-800 text-2xl sm:text-3xl font-bold my-1"><?php echo number_format($data['Family']['pending_count'] + $data['Family']['approved_count']); ?></p>
                        <p class="text-gray-500 text-xs">beneficiaries</p>
                    </div>
                    <!-- Burial -->
                    <div class="p-4 rounded-xl bg-white shadow-sm border border-gray-200">
                        <p class="text-yellow-600 font-bold text-lg">Total Burial</p>
                        <p class="text-yellow-800 text-2xl sm:text-3xl font-bold my-1"><?php echo number_format($data['Burial']['pending_count'] + $data['Burial']['approved_count']); ?></p>
                        <p class="text-gray-500 text-xs">beneficiaries</p>
                    </div>
                </div>
            </div>

            <!-- Approved Assistance Amount -->
            <div class="bg-white p-6 rounded-2xl shadow-md border border-gray-200 mb-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-6 border-b pb-4 gap-2">
                    <h3 class="text-xl font-bold text-gray-800">Approved Assistance Amount</h3>
                    <p class="text-green-600 text-2xl sm:text-3xl font-bold">₱<?php echo number_format($total_approved_amount, 2); ?></p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- PWD -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-blue-600 mb-1">PWD</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['PWD']['approved'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Medical -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-green-600 mb-1">Medical</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Medical']['approved'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Family -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-purple-600 mb-1">Family</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Family']['approved'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Burial -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-yellow-600 mb-1">Burial</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Burial']['approved'] ?? 0, 2); ?></p>
                    </div>
                </div>
            </div>

            <!-- Pending Assistance Amount -->
            <div class="bg-white p-6 rounded-2xl shadow-md border border-gray-200">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-6 border-b pb-4 gap-2">
                    <h3 class="text-xl font-bold text-gray-800">Pending Assistance Amount (if approved)</h3>
                    <p class="text-yellow-600 text-2xl sm:text-3xl font-bold">₱<?php echo number_format($total_pending_amount, 2); ?></p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- PWD -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-blue-600 mb-1">PWD</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['PWD']['pending'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Medical -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-green-600 mb-1">Medical</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Medical']['pending'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Family -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-purple-600 mb-1">Family</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Family']['pending'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Burial -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-yellow-600 mb-1">Burial</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Burial']['pending'] ?? 0, 2); ?></p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Approval Receipt Modal -->
        <div id="approval-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-600 bg-opacity-50 transition-all duration-300 ease-in-out invisible opacity-0">
            <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-md max-h-4/5 overflow-y-auto transform transition-all duration-300 ease-in-out scale-95 sm:my-8 sm:align-middle sm:max-w-sm">
                <div class="flex flex-col items-center pb-3 border-b border-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h3 class="text-2xl font-semibold text-gray-900 mt-2">Approval Receipt</h3>
                </div>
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

             <script>
        document.addEventListener('DOMContentLoaded', () => {
            const pendingTab = document.getElementById('pendingTab');
            const approvedTab = document.getElementById('approvedTab');
            const pendingContent = document.getElementById('pendingContent');
            const approvedContent = document.getElementById('approvedContent');
    
            pendingTab.addEventListener('click', () => {
                // Style the active tab
                pendingTab.classList.add('border-blue-500', 'text-blue-600');
                pendingTab.classList.remove('border-transparent', 'text-gray-500');
    
                // Style the inactive tab
                approvedTab.classList.remove('border-blue-500', 'text-blue-600');
                approvedTab.classList.add('border-transparent', 'text-gray-500');
    
                // Show the correct content and hide the other
                pendingContent.classList.remove('hidden');
                approvedContent.classList.add('hidden');
            });
    
            approvedTab.addEventListener('click', () => {
                // Style the active tab
                approvedTab.classList.add('border-blue-500', 'text-blue-600', 'font-semibold');
                approvedTab.classList.remove('border-transparent', 'text-gray-500');
    
                // Style the inactive tab
                pendingTab.classList.remove('border-blue-500', 'text-blue-600');
                pendingTab.classList.add('border-transparent', 'text-gray-500');
    
                // Show the correct content and hide the other
                approvedContent.classList.remove('hidden');
                pendingContent.classList.add('hidden');
            });

            // Receipt Modal Logic
            const approvalModal = document.getElementById('approval-modal');
            const closeApprovalModalBtn = document.getElementById('close-approval-modal');
            const approvedContentContainer = document.getElementById('approvedContent');

            approvedContentContainer.addEventListener('click', function(event) {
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

                            document.getElementById('modal-beneficiary').textContent = beneficiaryName;
                            document.getElementById('modal-program').textContent = details.program_type;
                            document.getElementById('modal-barangay').textContent = details.barangay;
                            document.getElementById('modal-approval-date').textContent = approvalDate;
                            document.getElementById('modal-receipt-id').textContent = receiptId;
                            document.getElementById('modal-estimated-cost').textContent = `₱${parseFloat(details.estimated_cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

                            approvalModal.classList.remove('invisible', 'opacity-0');
                            approvalModal.querySelector("div").classList.remove("scale-95");
                            approvalModal.querySelector("div").classList.add("scale-100");
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    }).catch(err => {
                        console.error(err);
                        Swal.fire('Error!', 'Could not fetch registration details.', 'error');
                    });
            });

            if (closeApprovalModalBtn) {
                closeApprovalModalBtn.addEventListener('click', () => {
                    approvalModal.classList.add('invisible', 'opacity-0');
                    approvalModal.querySelector("div").classList.remove("scale-100");
                    approvalModal.querySelector("div").classList.add("scale-95");
                });
            }

            if (approvalModal) {
                approvalModal.addEventListener('click', (event) => {
                    if (event.target === approvalModal) {
                        approvalModal.classList.add('invisible', 'opacity-0');
                        approvalModal.querySelector("div").classList.remove("scale-100");
                        approvalModal.querySelector("div").classList.add("scale-95");
                    }
                });
            }
        });
    </script>

</body>
</html>