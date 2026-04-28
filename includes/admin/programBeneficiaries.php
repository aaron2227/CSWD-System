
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
            $data[$program] = [
                'pending_list' => [], 
                'pending_count' => 0, 
                'approved_list' => [], // This will be repurposed for 'Released'
                'approved_count' => 0, // This will now count 'Released'
                'released_count' => 0
            ];
            // Debug output for initialization
            error_log("Initialized data for program: " . $program);
        }
        
        // Initialize total variables outside the try block to ensure they always exist
        $total_pending = 0;
        $total_approved = 0;
        $grand_total = 0;
        $assistance_amounts = [];
        $total_approved_amount = 0;
        $total_pending_amount = 0;

        try {
            // Simplified and corrected count query
            $count_stmt = $pdo->query("
                SELECT 
                    type,
                    status,
                    COUNT(*) as count
                FROM assistance 
                WHERE status IN ('Pending', 'Approved', 'Released')
                GROUP BY type, status 
            ");
            
            while ($row = $count_stmt->fetch(PDO::FETCH_ASSOC)) {
                if (isset($data[$row['type']])) {
                    if ($row['status'] == 'Pending') {
                        $data[$row['type']]['pending_count'] = $row['count'];
                    } elseif ($row['status'] == 'Released') {
                        $data[$row['type']]['approved_count'] = $row['count']; // Using approved_count to store released count for this view
                    }
                }
            }

            // Fetch lists for each program
            foreach($programs as $program) {
                $stmt_pending = $pdo->prepare("
                    SELECT 
                        m.first_name, 
                        m.last_name, 
                        a.request_date as submitted_at, 
                        a.medical_condition,
                        a.amount_requested,
                        b.barangay_name as barangay
                    FROM assistance a 
                    JOIN member m ON a.member_id = m.member_id
                    JOIN family f ON m.family_id = f.family_id 
                    JOIN house h ON f.house_id = h.house_id 
                    JOIN barangay b ON h.barangay_id = b.barangay_id
                    WHERE a.type = ? AND a.status = 'Pending' 
                    ORDER BY a.request_date DESC LIMIT 3
                ");
                $stmt_pending->execute([$program]);
                $data[$program]['pending_list'] = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);

                $stmt_released = $pdo->prepare("
                    SELECT a.assistance_id as id, m.first_name, m.last_name, b.barangay_name as barangay, a.released_date 
                    FROM assistance a JOIN member m ON a.member_id = m.member_id JOIN family f ON m.family_id = f.family_id JOIN house h ON f.house_id = h.house_id JOIN barangay b ON h.barangay_id = b.barangay_id 
                    WHERE a.type = ? AND a.status = 'Released' ORDER BY a.released_date DESC
                ");
                $stmt_released->execute([$program]);
                $data[$program]['approved_list'] = $stmt_released->fetchAll(PDO::FETCH_ASSOC); // Storing released list in 'approved_list'
            }

            // Calculate grand totals
            $total_pending = 0;
            $total_approved = 0;
            
            foreach ($programs as $program) {
                $total_pending += $data[$program]['pending_count'];
                $total_approved += $data[$program]['approved_count'];
                error_log("Program: $program - Pending: {$data[$program]['pending_count']}, Approved: {$data[$program]['approved_count']}");
            }
            
            $grand_total = $total_pending + $total_approved;
            error_log("Total pending: $total_pending, Total approved: $total_approved, Grand total: $grand_total");

            // Fetch approved and released amounts
            $stmt_released_amount = $pdo->query("
                SELECT 
                    type,
                    SUM(amount_approved) as total_amount
                FROM assistance 
                WHERE status = 'Released'
                GROUP BY type
            ");
            while ($row = $stmt_released_amount->fetch(PDO::FETCH_ASSOC)) {
                if (isset($data[$row['type']])) {
                    // Initialize if not set
                    $assistance_amounts[$row['type']]['released'] = $row['total_amount'];
                    $total_approved_amount += $row['total_amount']; // This variable now holds the total released amount
                }
            }

            // Fetch pending amounts
            $stmt_pending_amount = $pdo->query("
                SELECT type, SUM(amount_requested) as total 
                FROM assistance 
                WHERE status = 'Pending' 
                GROUP BY type
            ");
            while ($row = $stmt_pending_amount->fetch(PDO::FETCH_ASSOC)) {
                if (isset($data[$row['type']])) {
                    $assistance_amounts[$row['type']]['pending'] = $row['total'];
                    $total_pending_amount += $row['total'];
                }
            }
        } catch (PDOException $e) {error_log("Program Beneficiaries DB Error: " . $e->getMessage());
            // In case of error, ensure the page doesn't break by having empty arrays.
            // The initialized $data array at the top handles this.
        }
    ?>
    <h1 class="text-center text-2xl font-bold text-gray-800 mb-2">CSWD Program Beneficiaries</h1>
    <p class="text-center text-gray-500 mb-6">Complete List of All Beneficiaries by program and status.</p>

     <!-- Main Content Area -->
        <section class="bg-white p-6 rounded-2xl ">
            
            <!-- Tab Navigation -->
            <div class="flex space-x-8 border-b-2 border-gray-200 mb-6">
                <button id="pendingTab" class="pb-2 border-b-2 border-blue-500 text-blue-600 font-semibold transition-colors">Pending Beneficiaries</button>
                <button id="approvedTab" class="pb-2 border-b-2 border-transparent text-gray-500 font-medium hover:text-gray-700 transition-colors">Released Beneficiaries</button>
            </div>

            <!-- Content for Pending Beneficiaries -->
            <div id="pendingContent" class="block">
                <!-- Program Overview Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- PWD Card -->
                    <div class="bg-blue-100 p-6 rounded-xl shadow-sm text-center">
                        <p class="text-blue-600 font-bold text-lg">PWD</p><p class="text-blue-800 text-3xl font-bold my-1"><?php echo number_format($data['PWD']['pending_count']); ?></p>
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
                        <p class="text-purple-600 font-bold text-lg">Financial</p>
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
                        <p class="text-gray-500 text-sm mb-4">Total: <?php echo number_format($data['PWD']['pending_count']); ?></p>
                        <div class="space-y-4">
                            <?php 
                            // Debug output
                            error_log("PWD pending list: " . print_r($data['PWD']['pending_list'], true));
                            if (empty($data['PWD']['pending_list'])): 
                            ?>
                                <p class="text-center text-gray-500 py-4">No pending PWD beneficiaries.</p>
                            <?php else: ?>
                                <?php foreach ($data['PWD']['pending_list'] as $i => $beneficiary): ?>
                                <div class="p-4 rounded-xl bg-white shadow flex justify-between items-center">
                                    <div>
                                        <p class="font-medium"><?php echo $i + 1; ?>. <?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></p>
                                        <p class="text-gray-500 text-sm"><?php 
                                            echo htmlspecialchars($beneficiary['medical_condition'] ?? 'No condition specified');
                                            echo " | Amount: ₱" . number_format($beneficiary['amount_requested'] ?? 0, 2);
                                        ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-gray-400 text-xs"><?php echo date('M d, Y', strtotime($beneficiary['submitted_at'])); ?></p>
                                        <p class="text-gray-500 text-xs"><?php echo htmlspecialchars($beneficiary['barangay'] ?? 'Unknown Barangay'); ?></p>
                                    </div>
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
                        <p class="text-gray-500 text-sm mb-4">Total: <?php echo number_format($data['Medical']['pending_count']); ?></p>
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
                            <h3 class="text-xl font-bold text-gray-800">Financial Beneficiaries</h3>
                            <span class="bg-yellow-200 text-yellow-800 text-xs font-semibold px-3 py-1 rounded-full">Pending</span>
                        </div>
                        <p class="text-gray-500 text-sm mb-4">Total: <?php echo number_format($data['Family']['pending_count']); ?></p>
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
                        <p class="text-gray-500 text-sm mb-4">Total: <?php echo number_format($data['Burial']['pending_count']); ?></p>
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
                        <h3 class="text-xl font-bold text-gray-800">Released Beneficiaries</h3>
                        <span class="bg-blue-200 text-blue-800 text-xs font-semibold px-3 py-1 rounded-full">Released</span>
                    </div>
                    
                    <!-- Approved PWD List -->
                    <div class="mt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-2">PWD Assistance <span class="text-sm font-normal text-blue-600 ml-2"><?php echo count($data['PWD']['approved_list']); ?> released</span></h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left table-auto min-w-full">
                                <thead>
                                    <tr class="text-gray-500 text-sm border-b">
                                        <th class="py-2 px-4 font-normal">Name</th>
                                        <th class="py-2 px-4 font-normal">Barangay</th>
                                        <th class="py-2 px-4 font-normal">Date Released</th>
                                        <th class="py-2 px-4 font-normal">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data['PWD']['approved_list'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No released PWD beneficiaries.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($data['PWD']['approved_list'] as $beneficiary): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['barangay']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('M d, Y', strtotime($beneficiary['released_date'])); ?></td>
                                            <td class="py-3 px-4"><button class="view-receipt-btn bg-blue-500 text-white text-xs px-3 py-1 rounded-full hover:bg-blue-600 transition-colors" data-id="<?php echo $beneficiary['id']; ?>" data-program-type="PWD">View Receipt</button></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approved Medical List -->
                    <div class="mt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-2">Medical Assistance <span class="text-sm font-normal text-blue-600 ml-2"><?php echo count($data['Medical']['approved_list']); ?> released</span></h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left table-auto min-w-full">
                                <thead>
                                    <tr class="text-gray-500 text-sm border-b">
                                        <th class="py-2 px-4 font-normal">Name</th>
                                        <th class="py-2 px-4 font-normal">Barangay</th>
                                        <th class="py-2 px-4 font-normal">Date Released</th>
                                        <th class="py-2 px-4 font-normal">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data['Medical']['approved_list'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No released Medical beneficiaries.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($data['Medical']['approved_list'] as $beneficiary): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['barangay']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('M d, Y', strtotime($beneficiary['released_date'])); ?></td>
                                            <td class="py-3 px-4"><button class="view-receipt-btn bg-green-500 text-white text-xs px-3 py-1 rounded-full hover:bg-green-600 transition-colors" data-id="<?php echo $beneficiary['id']; ?>" data-program-type="Medical">View Receipt</button></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approved Family List -->
                    <div class="mt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-2">Financial Assistance <span class="text-sm font-normal text-blue-600 ml-2"><?php echo count($data['Family']['approved_list']); ?> released</span></h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left table-auto min-w-full">
                                <thead>
                                    <tr class="text-gray-500 text-sm border-b">
                                        <th class="py-2 px-4 font-normal">Name</th>
                                        <th class="py-2 px-4 font-normal">Barangay</th>
                                        <th class="py-2 px-4 font-normal">Date Released</th>
                                        <th class="py-2 px-4 font-normal">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data['Family']['approved_list'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No released Family beneficiaries.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($data['Family']['approved_list'] as $beneficiary): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['barangay']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('M d, Y', strtotime($beneficiary['released_date'])); ?></td>
                                            <td class="py-3 px-4"><button class="view-receipt-btn bg-purple-500 text-white text-xs px-3 py-1 rounded-full hover:bg-purple-600 transition-colors" data-id="<?php echo $beneficiary['id']; ?>" data-program-type="Family">View Receipt</button></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Approved Burial List -->
                    <div class="mt-6">
                        <h4 class="text-md font-bold text-gray-800 mb-2">Burial Assistance <span class="text-sm font-normal text-blue-600 ml-2"><?php echo count($data['Burial']['approved_list']); ?> released</span></h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left table-auto min-w-full">
                                <thead>
                                    <tr class="text-gray-500 text-sm border-b">
                                        <th class="py-2 px-4 font-normal">Name</th>
                                        <th class="py-2 px-4 font-normal">Barangay</th>
                                        <th class="py-2 px-4 font-normal">Date Released</th>
                                        <th class="py-2 px-4 font-normal">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($data['Burial']['approved_list'])): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-gray-500">No released Burial beneficiaries.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($data['Burial']['approved_list'] as $beneficiary): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($beneficiary['barangay']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('M d, Y', strtotime($beneficiary['released_date'])); ?></td>
                                            <td class="py-3 px-4"><button class="view-receipt-btn bg-yellow-500 text-white text-xs px-3 py-1 rounded-full hover:bg-yellow-600 transition-colors" data-id="<?php echo $beneficiary['id']; ?>" data-program-type="Burial">View Receipt</button></td>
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
                    <h3 class="text-xl font-bold text-gray-800 mb-2">Released Beneficiaries</h3>
                    <div class="flex items-center flex-wrap gap-4 text-sm font-semibold mb-2">
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            <span class="text-blue-600">PWD: <?php echo number_format(count($data['PWD']['approved_list'])); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-green-500"></span>
                            <span class="text-green-600">Medical: <?php echo number_format(count($data['Medical']['approved_list'])); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                            <span class="text-purple-600">Financial: <?php echo number_format(count($data['Family']['approved_list'])); ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-2 h-2 rounded-full bg-yellow-500"></span>
                            <span class="text-yellow-600">Burial: <?php echo number_format(count($data['Burial']['approved_list'])); ?></span>
                        </div>
                    </div>
                    <p class="text-gray-600 font-bold">Total Released <span class="text-gray-900 text-lg ml-2"><?php echo number_format($total_approved); ?></span></p>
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
                            <span class="text-purple-600">Financial: <?php echo number_format($data['Family']['pending_count']); ?></span>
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
                    <p class="text-blue-600 text-2xl sm:text-3xl font-bold"><?php echo number_format($total_pending + $total_approved); ?> Beneficiaries</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- PWD -->
                    <div class="p-4 rounded-xl bg-white shadow-sm border border-gray-200">
                        <p class="text-blue-600 font-bold text-lg">Total PWD</p> 
                        <p class="text-blue-800 text-2xl sm:text-3xl font-bold my-1"><?php echo number_format($data['PWD']['pending_count'] + count($data['PWD']['approved_list'])); ?></p>
                        <p class="text-gray-500 text-xs">beneficiaries</p>
                    </div>
                    <!-- Medical -->
                    <div class="p-4 rounded-xl bg-white shadow-sm border border-gray-200">
                        <p class="text-green-600 font-bold text-lg">Total Medical</p>
                        <p class="text-green-800 text-2xl sm:text-3xl font-bold my-1"><?php echo number_format($data['Medical']['pending_count'] + count($data['Medical']['approved_list'])); ?></p>
                        <p class="text-gray-500 text-xs">beneficiaries</p>
                    </div>
                    <!-- Family -->
                    <div class="p-4 rounded-xl bg-white shadow-sm border border-gray-200">
                        <p class="text-purple-600 font-bold text-lg">Total Financial</p>
                        <p class="text-purple-800 text-2xl sm:text-3xl font-bold my-1"><?php echo number_format($data['Family']['pending_count'] + count($data['Family']['approved_list'])); ?></p>
                        <p class="text-gray-500 text-xs">beneficiaries</p>
                    </div>
                    <!-- Burial -->
                    <div class="p-4 rounded-xl bg-white shadow-sm border border-gray-200">
                        <p class="text-yellow-600 font-bold text-lg">Total Burial</p>
                        <p class="text-yellow-800 text-2xl sm:text-3xl font-bold my-1"><?php echo number_format($data['Burial']['pending_count'] + count($data['Burial']['approved_list'])); ?></p>
                        <p class="text-gray-500 text-xs">beneficiaries</p>
                    </div>
                </div>
            </div>

            <!-- Approved Assistance Amount -->
            <div class="bg-white p-6 rounded-2xl shadow-md border border-gray-200 mb-8">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-6 border-b pb-4 gap-2"> 
                    <h3 class="text-xl font-bold text-gray-800">Total Released Amount</h3>
                    <p class="text-green-600 text-2xl sm:text-3xl font-bold">₱<?php echo number_format($total_approved_amount, 2); ?></p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- PWD -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-blue-600 mb-1">PWD</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['PWD']['released'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Medical -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-green-600 mb-1">Medical</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Medical']['released'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Family -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-purple-600 mb-1">Financial</p>
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Family']['released'] ?? 0, 2); ?></p>
                    </div>
                    <!-- Burial -->
                    <div class="p-4 rounded-xl bg-gray-100 shadow-sm text-center">
                        <p class="font-bold text-yellow-600 mb-1">Burial</p> 
                        <p class="text-gray-800 text-lg sm:text-xl font-bold break-words">₱<?php echo number_format($assistance_amounts['Burial']['released'] ?? 0, 2); ?></p>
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
                        <p class="font-bold text-purple-600 mb-1">Financial</p>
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
                approvedTab.classList.add('border-blue-500', 'text-blue-600');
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
                            document.getElementById('modal-estimated-cost').textContent = `₱${parseFloat(details.amount_approved || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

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
    </script>
