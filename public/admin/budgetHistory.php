<?php
session_start();
// Check if the user is logged in and is an admin or superadmin.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['admin', 'superadmin'])) {
    // Redirect to the login page
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSWD Management System</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>   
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
        /* Smooth scrolling for anchor links */
        html {
            scroll-behavior: smooth;
        }
        .no-scrollbar::-webkit-scrollbar {
        display: none;
        }

        .no-scrollbar {
        -ms-overflow-style: none;  /* IE and Edge */
        scrollbar-width: none;     /* Firefox */
        }
    </style>
</head>
<body class="flex h-screen text-gray-800"> 
    <?php
        include_once '../../includes/admin/sidebar.php';   
    ?>  

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <?php
            require_once '../../config.php'; // Establishes $pdo connection

            $latest_budget = [
                'fiscal_year' => date('Y'),
                'total_amount' => 0,
                'items' => []
            ];
            $pending_proposals = [];

            try {
                // Fetch the latest APPROVED budget proposal for the CURRENT fiscal year
                $current_fiscal_year = date('Y');
                $stmt = $pdo->prepare("SELECT id, fiscal_year, total_amount FROM budget_proposals WHERE status = 'Approved' AND fiscal_year = :current_year ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([':current_year' => $current_fiscal_year]);
                $proposal = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($proposal) {
                    $latest_budget['fiscal_year'] = $proposal['fiscal_year'];
                    $latest_budget['total_amount'] = $proposal['total_amount'];

                    // Fetch the total UTILIZED (released) amount for the current fiscal year
                    // Debug query to see all released assistance
                    $debug_stmt = $pdo->prepare("
                        SELECT amount_approved, released_date, status 
                        FROM assistance 
                        WHERE status = 'Released'
                    ");
                    $debug_stmt->execute();
                    $debug_results = $debug_stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Debug output
                    echo "<!-- Debug Released Assistance: -->\n";
                    echo "<!-- " . print_r($debug_results, true) . " -->\n";
                    
                    $stmt_utilized = $pdo->prepare("
                        SELECT COALESCE(SUM(amount_approved), 0) as total 
                        FROM assistance 
                        WHERE status = 'Released' AND YEAR(released_date) = :fiscal_year
                    ");
                    $stmt_utilized->execute([':fiscal_year' => $proposal['fiscal_year']]);
                    $total_utilized = $stmt_utilized->fetchColumn();
                    
                    echo "<!-- Total Utilized: " . $total_utilized . " -->\n";
                    echo "<!-- Current Fiscal Year: " . $proposal['fiscal_year'] . " -->\n";
                    
                    $latest_budget['utilized_amount'] = $total_utilized;

                    // Fetch the items for this proposal
                    $stmt_items = $pdo->prepare("SELECT program_name, proposed_amount FROM budget_proposal_items WHERE proposal_id = ?");
                    $stmt_items->execute([$proposal['id']]);
                    $latest_budget['items'] = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
                }
                  // Fetch all PENDING budget proposals for the review modal
                $stmt_pending = $pdo->prepare("
                    SELECT bp.id, bp.proposal_id_str, bp.fiscal_year, bp.total_amount, bp.created_at, u.username 
                    FROM budget_proposals bp
                    LEFT JOIN users u ON bp.created_by_user_id = u.id
                    WHERE bp.status = 'Pending' 
                    ORDER BY bp.created_at DESC
                ");
                $stmt_pending->execute();
                $pending_proposals = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Budget History DB Error: " . $e->getMessage());
            }

            // Include budget prediction logic to prefill proposal modal inputs.
            // We set $suppress_prediction_output = true so the include computes
            // $prediction_results and $inflation_rate but does not emit HTML here.
            $suppress_prediction_output = true;
            include_once '../../includes/admin/budgetPrediction.php';

            include_once '../../includes/header.php';
        ?>
        <!-- Sticky Navigation & Header -->
        <div class="sticky top-0 bg-white z-10 shadow-sm">
            <div class="p-4 border-b">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex gap-2" id="main-section-nav">
                        <button data-target="budget-overview" class="main-nav-link px-3 py-2 text-sm font-medium rounded-md">Budget Overview</button>
                        <button data-target="program-beneficiaries" class="main-nav-link px-3 py-2 text-sm font-medium rounded-md">Beneficiaries</button>
                        <button data-target="budget-prediction" class="main-nav-link px-3 py-2 text-sm font-medium rounded-md">Forecast</button>
                        <button data-target="historical-analysis" class="main-nav-link px-3 py-2 text-sm font-medium rounded-md">Data Analysis</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex-1 p-4 md:p-8 overflow-y-auto">
             
            <div class="bg-white rounded-lg shadow-md"> 
                <!-- Content Sections -->
                <div class="p-4 md:p-6">
                    <section id="budget-overview" class="main-content-section mb-12"> 
                        <!-- Page Header -->
                        <div class="pb-6 border-b">
                            <h2 class="text-xl font-semibold">Budget Allocation History</h2>
                            <p class="text-sm text-gray-500 mt-1">Review budget distribution, utilization, and historical trends.</p>
                            <div class="flex flex-wrap gap-2 mt-4">
                                <button id="create-proposal-btn" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm">Create Proposal</button>
                                <button id="review-proposals-btn" class="bg-green-500 text-white px-4 py-2 rounded-lg text-sm">Review Proposals</button>
                                <!-- <a href="programs.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg text-sm">Programs</a> -->
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6 mb-10">
                            <div class="bg-blue-100 p-6 text-blue-800 rounded-lg shadow">
                                <p class="text-sm mb-3"><?php echo htmlspecialchars($latest_budget['fiscal_year']); ?> Budget Summary</p>
                                <p class="text-2xl font-extrabold tracking-wider">₱<?php echo number_format($latest_budget['total_amount'], 2); ?></p>
                                <p class="text-sm text-gray-500">Total Budget Allocated:</p>
                            </div>
                            <div class="bg-green-100 p-6 text-green-800 rounded-lg shadow">
                                <p class="text-sm mb-3">Utilized Budget</p>
                                <p class="text-2xl font-extrabold tracking-wider">₱<?php echo number_format($latest_budget['utilized_amount'] ?? 0, 2); ?></p>
                                <p class="text-sm text-gray-500">Total Funds Released:</p>
                            </div>
                            <div class="bg-orange-100 p-6 text-orange-800 rounded-lg shadow">
                                <p class="text-sm mb-3">Remaining Budget</p>
                                <p class="text-2xl font-extrabold tracking-wider">₱<?php echo number_format(($latest_budget['total_amount'] - ($latest_budget['utilized_amount'] ?? 0)), 2); ?></p>
                                <p class="text-sm text-gray-500">Available Funds:</p>
                            </div>
                        </div>
                        <div class="flex flex-col lg:flex-row w-full justify-center items-center lg:items-start mt-6 mb-10">
                            <div class="w-full lg:max-w-md p-6 lg:basis-1/2 ">
                                <h2 class="text-xl font-semibold mb-4">Program Budget Breakdown</h2>
                                <?php if (empty($latest_budget['items'])): ?>
                                    <p class="text-gray-500">No approved budget found for the current fiscal year.</p>
                                <?php else: ?>
                                    <?php 
                                    // Map database names to user-friendly display names
                                    $display_name_map = [
                                        'Medical/Hospital Assistance Program' => 'Medical/Hospital Assistance Program',
                                        'PWD Assistance Program' => 'PWD Assistance Program',
                                        'Burial Assistance Program' => 'Burial Assistance Program',
                                        'Head of Family Program' => 'Financial Assistance Program',
                                    ];
                                    $colors = ['sky', 'green', 'red', 'yellow', 'purple', 'pink'];
                                    $i = 0;
                                    foreach ($latest_budget['items'] as $item): 
                                        $color = $colors[$i % count($colors)];
                                        $display_name = $display_name_map[$item['program_name']] ?? $item['program_name'];
                                    ?>
                                    <div class="bg-<?php echo $color; ?>-500/10 p-2 mb-4 text-<?php echo $color; ?>-600 rounded-md">
                                        <p class="text-sm mb-1"><?php echo htmlspecialchars($display_name); ?></p>
                                        <p class="text-lg font-bold tracking-wider">₱<?php echo number_format($item['proposed_amount'], 2); ?></p>
                                    </div>
                                    <?php $i++; endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="w-full max-w-md mx-auto p-6">
                                <canvas id="budgetDonutChart"></canvas>
                            </div>
                        </div>
                    </section>

                    <section id="program-beneficiaries" class="main-content-section mb-12 hidden">
                        <!-- Content will be loaded dynamically -->
                    </section>

                    <section id="budget-prediction" class="main-content-section mb-12 hidden">
                        <!-- Content will be loaded dynamically -->
                    </section> 

                    <section id="historical-analysis" class="main-content-section hidden">
                        <!-- Content will be loaded dynamically -->
                    </section> 
                </div>
            </div>
        </div>
     <!-- Budget Proposal Modal -->
    <div id="proposal-modal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 z-50">
        <div class="bg-white p-8 rounded-2xl shadow-xl max-h-[90vh] overflow-y-auto w-full max-w-lg">
            <h3 class="text-2xl font-bold text-gray-800 mb-4">Create Budget Proposal</h3>
            
            <div class="space-y-6">
                <!-- PWD Assistance -->
                <div class="bg-blue-50 bg-opacity-80 p-6 rounded-xl shadow-sm border border-blue-100">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="font-bold text-gray-700">PWD Assistance Program</h4>
                        <span class="text-sm text-gray-500">Current: ₱<?php echo number_format($prediction_results['PWD']['current_budget'] ?? 0, 2); ?></span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col">
                            <label for="pwd-amount" class="text-sm text-gray-500 mb-1">Proposed Amount (₱)</label>
                            <input type="number" id="pwd-amount" placeholder="1000000" class="p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 proposal-amount-input" value="<?php echo htmlspecialchars(round($prediction_results['PWD']['final_projection'] ?? 0, 2)); ?>">
                        </div>
                        <div class="flex flex-col">
                            <label for="pwd-justification" class="text-sm text-gray-500 mb-1">Justification</label>
                            <textarea id="pwd-justification" rows="2" placeholder="Reason for budget change..." class="p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php
                                $result = $prediction_results['PWD'] ?? null;
                                if ($result && !isset($result['error'])) {
                                    $growth_rate_percent = number_format($result['avg_growth_rate'] * 100, 2);
                                    $is_growth = $result['avg_growth_rate'] > 0;
                                    $trend_word = $is_growth ? 'growth' : 'decline';
                                    echo htmlspecialchars("Based on historical data, the budget for this program has shown an average annual {$trend_word} of {$growth_rate_percent}%. Factoring in this trend and a " . ($inflation_rate * 100) . "% inflation adjustment, the projected budget for the next fiscal year is ₱" . number_format($result['final_projection'], 2) . ".");
                                }
                            ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Medical Assistance -->
                <div class="bg-green-50 bg-opacity-80 p-6 rounded-xl shadow-sm border border-green-100">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="font-bold text-gray-700">Medical/Hospital Assistance Program</h4>
                        <span class="text-sm text-gray-500">Current: ₱<?php echo number_format($prediction_results['Medical']['current_budget'] ?? 0, 2); ?></span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col">
                            <label for="medical-amount" class="text-sm text-gray-500 mb-1">Proposed Amount (₱)</label>
                            <input type="number" id="medical-amount" placeholder="2000000" class="p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 proposal-amount-input" value="<?php echo htmlspecialchars(round($prediction_results['Medical']['final_projection'] ?? 0, 2)); ?>">
                        </div>
                        <div class="flex flex-col">
                            <label for="medical-justification" class="text-sm text-gray-500 mb-1">Justification</label>
                            <textarea id="medical-justification" rows="2" placeholder="Reason for budget change..." class="p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php
                                $result = $prediction_results['Medical'] ?? null;
                                if ($result && !isset($result['error'])) {
                                    $growth_rate_percent = number_format($result['avg_growth_rate'] * 100, 2);
                                    $is_growth = $result['avg_growth_rate'] > 0;
                                    $trend_word = $is_growth ? 'growth' : 'decline';
                                    echo htmlspecialchars("Based on historical data, the budget for this program has shown an average annual {$trend_word} of {$growth_rate_percent}%. Factoring in this trend and a " . ($inflation_rate * 100) . "% inflation adjustment, the projected budget for the next fiscal year is ₱" . number_format($result['final_projection'], 2) . ".");
                                }
                            ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Financial -->
                <div class="bg-purple-50 bg-opacity-80 p-6 rounded-xl shadow-sm border border-purple-100">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="font-bold text-gray-700">Financial Assistance Program</h4>
                        <span class="text-sm text-gray-500">Current: ₱<?php echo number_format($prediction_results['Family']['current_budget'] ?? 0, 2); ?></span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col">
                            <label for="family-amount" class="text-sm text-gray-500 mb-1">Proposed Amount (₱)</label>
                            <input type="number" id="family-amount" placeholder="2000000" class="p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 proposal-amount-input" value="<?php echo htmlspecialchars(round($prediction_results['Family']['final_projection'] ?? 0, 2)); ?>">
                        </div>
                        <div class="flex flex-col">
                            <label for="family-justification" class="text-sm text-gray-500 mb-1">Justification</label>
                            <textarea id="family-justification" rows="2" placeholder="Reason for budget change..." class="p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php
                                $result = $prediction_results['Family'] ?? null;
                                if ($result && !isset($result['error'])) {
                                    $growth_rate_percent = number_format($result['avg_growth_rate'] * 100, 2);
                                    $is_growth = $result['avg_growth_rate'] > 0;
                                    $trend_word = $is_growth ? 'growth' : 'decline';
                                    echo htmlspecialchars("Based on historical data, the budget for this program has shown an average annual {$trend_word} of {$growth_rate_percent}%. Factoring in this trend and a " . ($inflation_rate * 100) . "% inflation adjustment, the projected budget for the next fiscal year is ₱" . number_format($result['final_projection'], 2) . ".");
                                }
                            ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Burial Assistance -->
                <div class="bg-yellow-50 bg-opacity-80 p-6 rounded-xl shadow-sm border border-yellow-100">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="font-bold text-gray-700">Burial Assistance Program</h4>
                        <span class="text-sm text-gray-500">Current: ₱<?php echo number_format($prediction_results['Burial']['current_budget'] ?? 0, 2); ?></span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col">
                            <label for="burial-amount" class="text-sm text-gray-500 mb-1">Proposed Amount (₱)</label>
                            <input type="number" id="burial-amount" placeholder="160000" class="p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 proposal-amount-input" value="<?php echo htmlspecialchars(round($prediction_results['Burial']['final_projection'] ?? 0, 2)); ?>">
                        </div>
                        <div class="flex flex-col">
                            <label for="burial-justification" class="text-sm text-gray-500 mb-1">Justification</label>
                            <textarea id="burial-justification" rows="2" placeholder="Reason for budget change..." class="p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php
                                $result = $prediction_results['Burial'] ?? null;
                                if ($result && !isset($result['error'])) {
                                    $growth_rate_percent = number_format($result['avg_growth_rate'] * 100, 2);
                                    $is_growth = $result['avg_growth_rate'] > 0;
                                    $trend_word = $is_growth ? 'growth' : 'decline';
                                    echo htmlspecialchars("Based on historical data, the budget for this program has shown an average annual {$trend_word} of {$growth_rate_percent}%. Factoring in this trend and a " . ($inflation_rate * 100) . "% inflation adjustment, the projected budget for the next fiscal year is ₱" . number_format($result['final_projection'], 2) . ".");
                                }
                            ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex justify-between items-center p-4 rounded-lg">
                <p class="text-lg font-semibold text-gray-800">Total Proposed Budget:</p>
                <p id="total-proposed-budget" class="text-lg font-bold text-purple-600">₱0</p>
            </div>

            <div class="mt-6 flex justify-end space-x-4">
                <button id="submit-proposal-btn" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors shadow-md">Create Proposal</button>
                <button id="cancel-btn" class="px-6 py-3 bg-gray-300 text-gray-700 font-semibold rounded-lg hover:bg-gray-400 transition-colors">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div id="receipt-modal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 z-50 overflow-auto no-scrollbar">
        <div id="receipt-content" class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-lg">
            <div class="flex flex-col items-center justify-center mb-6">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-green-500 mb-2" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <h3 class="text-2xl font-bold text-gray-800">Budget Proposal Receipt</h3>
                <p class="text-gray-500 text-sm">Your budget proposal has been successfully created.</p>
            </div>

            <div class="bg-gray-50 p-6 rounded-xl space-y-4 border border-gray-200">
                <div class="flex justify-between items-center text-sm">
                    <p class="text-gray-600 font-semibold">CSWD Budget Proposal Receipt</p>
                    <div class="flex items-center space-x-1 text-gray-500">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        <p id="receipt-id">BPR-AL52123</p>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-xs text-gray-500">Proposal Title</p>
                        <p id="receipt-title" class="font-semibold text-gray-800">2025 Budget Proposal</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Fiscal Year</p>
                        <p id="receipt-year" class="font-semibold text-gray-800">2025</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-xs text-gray-500">Description</p>
                        <p id="receipt-description" class="font-semibold text-gray-800">Budget Proposal for All the Programs</p>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-4">
                    <p class="text-sm font-semibold text-gray-600 mb-2">Program Budget Breakdown</p>
                    <ul class="space-y-2" id="receipt-breakdown"></ul>
                </div>

                <div class="border-t border-gray-200 pt-4 flex justify-between items-center">
                    <p class="text-sm font-semibold text-gray-800">Total Proposed Budget:</p>
                    <p id="receipt-total" class="text-lg font-bold text-purple-600">₱0</p>
                </div>
            </div>
            
            <p class="text-center text-xs text-gray-400 mt-4">Status: Pending Review</p>
            <p class="text-center text-xs text-gray-400">This receipt serves as confirmation of your budget proposal submission.</p>

            <div class="mt-6 flex justify-center space-x-4">
                <button id="download-receipt-btn" class="flex items-center space-x-2 px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Download Receipt</span>
                </button>
                <button id="close-receipt-btn" class="px-6 py-3 bg-gray-300 text-gray-700 font-semibold rounded-lg hover:bg-gray-400 transition-colors">Close</button>
            </div>
        </div>
    </div>

     <!-- Review Proposals Modal -->
        <div id="review-proposals-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col">
                <div class="p-6 border-b">
                    <h2 class="text-2xl font-bold text-gray-800">Review Pending Proposals</h2>
                </div>
                <div class="p-6 overflow-y-auto flex-grow">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Proposal ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fiscal Year</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Amount</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="review-proposals-tbody" class="bg-white divide-y divide-gray-200">
                                <?php if (empty($pending_proposals)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-10 text-center text-gray-500">No pending proposals to review.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pending_proposals as $p): ?>
                                        <tr data-id="<?php echo $p['id']; ?>">
                                            <td class="px-4 py-4 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo htmlspecialchars($p['proposal_id_str']); ?></td>
                                            <td class="px-4 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($p['fiscal_year']); ?></td>
                                            <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap">₱<?php echo number_format($p['total_amount'], 2); ?></td>
                                            <td class="px-4 py-4 text-right text-sm font-medium space-x-2 whitespace-nowrap">
                                                <button class="approve-btn bg-green-500 text-white px-3 py-1 rounded" data-id="<?php echo $p['id']; ?>">Approve</button>
                                                <button class="reject-btn bg-red-500 text-white px-3 py-1 rounded" data-id="<?php echo $p['id']; ?>">Reject</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="p-4 bg-gray-50 border-t flex justify-end">
                    <button id="close-review-modal-btn" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">Close</button>
                </div>
            </div>
        </div>

    <!-- JavaScript to toggle sidebar and modal -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // --- Main Tab Navigation Logic ---
            const mainNavLinks = document.querySelectorAll('.main-nav-link');
            const mainContentSections = document.querySelectorAll('.main-content-section');
            const loadedTabs = new Set(['budget-overview']); // Keep track of loaded tabs

            async function switchMainTab(targetId) {
                // Hide all sections
                mainContentSections.forEach(section => {
                    section.classList.add('hidden');
                });

                // Deactivate all links
                mainNavLinks.forEach(link => {
                    link.classList.remove('bg-gray-200', 'text-gray-900', 'font-semibold', 'cursor-not-allowed', 'opacity-50');
                    link.classList.add('text-gray-600', 'hover:bg-gray-100');
                });

                // Activate the current link
                const activeLink = document.querySelector(`.main-nav-link[data-target="${targetId}"]`);
                activeLink.classList.add('bg-gray-200', 'text-gray-900', 'font-semibold');
                activeLink.classList.remove('text-gray-600', 'hover:bg-gray-100');

                const targetSection = document.getElementById(targetId);

                // If content is not loaded yet, fetch it
                if (!loadedTabs.has(targetId)) {
                    activeLink.classList.add('cursor-not-allowed', 'opacity-50'); // Show loading state
                    try {
                        const response = await fetch(`../actions/get_tab_content.php?tab=${targetId}`);
                        if (!response.ok) throw new Error('Network response was not ok.');
                        const html = await response.text();
                        targetSection.innerHTML = html;
                        loadedTabs.add(targetId);

                        // Execute any scripts that came with the content
                        Array.from(targetSection.querySelectorAll("script")).forEach(oldScript => {
                            const newScript = document.createElement("script");
                            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                            newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                            oldScript.parentNode.replaceChild(newScript, oldScript);
                        });
                    } catch (error) {
                        targetSection.innerHTML = `<p class="text-red-500 text-center">Error loading content. Please try again.</p>`;
                        console.error('Failed to fetch tab content:', error);
                    }
                }
                targetSection.classList.remove('hidden');
            }

            mainNavLinks.forEach(link => link.addEventListener('click', () => switchMainTab(link.dataset.target)));
            switchMainTab('budget-overview'); // Set the default active tab

            const dbNameToDisplayName = {
                'Medical/Hospital Assistance Program': 'Medical/Hospital Assistance Program',
                'PWD Assistance Program': 'PWD Assistance Program',
                'Burial Assistance Program': 'Burial Assistance Program',
                'Head of Family Program': 'Financial Assistance Program',
            };

            const budgetData = <?php echo json_encode($latest_budget['items']); ?>;
            const budgetLabels = budgetData.map(item => dbNameToDisplayName[item.program_name] || item.program_name);
            const budgetAmounts = budgetData.map(item => item.proposed_amount);

            // Chart.js logic for Budget History
            const ctx_budget = document.getElementById('budgetDonutChart').getContext('2d');
            const budgetDonutChart = new Chart(ctx_budget, {
                type: 'doughnut',
                data: {
                    labels: budgetLabels,
                    datasets: [{
                        label: 'Budget Allocation (PHP)',
                        // Replace with your actual data from the database
                        data: budgetAmounts,
                        backgroundColor: [
                            'rgba(54, 162, 235, 0.8)', // Blue
                            'rgba(75, 192, 192, 0.8)', // Green
                            'rgba(153, 102, 255, 0.8)',// Purple
                            'rgba(255, 159, 64, 0.8)', // Orange
                            'rgba(255, 206, 86, 0.8)'  // Yellow
                        ],
                        borderColor: [
                            'rgba(255, 255, 255, 1)'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                        title: {
                            display: true,
                            text: 'Program Budget Distribution'
                        }
                    }
                }
            });

        // Modal logic
        const proposalModal = document.getElementById('proposal-modal');
        const receiptModal = document.getElementById('receipt-modal');
        const createProposalBtn = document.getElementById('create-proposal-btn');
        const cancelBtn = document.getElementById('cancel-btn');
        const submitProposalBtn = document.getElementById('submit-proposal-btn');
        const closeReceiptBtn = document.getElementById('close-receipt-btn');
        const amountInputs = document.querySelectorAll('.proposal-amount-input');
        const totalBudgetDisplay = document.getElementById('total-proposed-budget');
        const downloadReceiptBtn = document.getElementById('download-receipt-btn');
        const reviewProposalsBtn = document.getElementById('review-proposals-btn');
        const reviewProposalsModal = document.getElementById('review-proposals-modal');
        const closeReviewModalBtn = document.getElementById('close-review-modal-btn');
        const reviewProposalsTbody = document.getElementById('review-proposals-tbody');


        function showProposalModal() {
            proposalModal.classList.remove('hidden');
            // Re-run calculation in case inputs were prefilled by server-side prediction
            calculateTotal();
        }

        function hideProposalModal() {
            proposalModal.classList.add('hidden');
        }

        function showReceiptModal(responseData, proposalItems) {
            // Populate receipt details
            document.getElementById('receipt-id').textContent = responseData.proposalIdStr;
            document.getElementById('receipt-year').textContent = responseData.fiscalYear;
            const breakdownList = document.getElementById('receipt-breakdown');
            breakdownList.innerHTML = '';
            
            let total = 0;
            const programNames = {
                'pwd-amount': 'PWD Assistance Program',
                'medical-amount': 'Medical/Hospital Assistance Program',
                'family-amount': 'Financial Assistance Program',
                'burial-amount': 'Burial Assistance Program'
            };
            const programColors = {
                'pwd-amount': 'bg-pink-100',
                'medical-amount': 'bg-blue-100',
                'family-amount': 'bg-green-100',
                'burial-amount': 'bg-red-100'
            };
            const programTextColors = {
                'pwd-amount': 'text-red-600',
                'medical-amount': 'text-blue-600',
                'family-amount': 'text-green-600',
                'burial-amount': 'text-purple-600'
            };

            proposalItems.forEach(item => {
                const amount = item.amount;
                total += amount;
                const colorClass = programColors[item.id] || 'bg-gray-100';
                const textColorClass = programTextColors[item.id] || 'text-gray-600';
                
                const listItem = document.createElement('li');
                listItem.className = `flex justify-between items-center p-3 rounded-lg ${colorClass}`;
                listItem.innerHTML = `
                    <p class="text-sm font-medium ${textColorClass}">${item.programName}</p>
                    <p class="text-sm font-semibold text-gray-800">₱${amount.toLocaleString()}</p>
                `;
                breakdownList.appendChild(listItem);
            });

            document.getElementById('receipt-total').textContent = `₱${total.toLocaleString()}`;

            proposalModal.classList.add('hidden');
            receiptModal.classList.remove('hidden');
        }

        function hideReceiptModal() {
            receiptModal.classList.add('hidden');
        }

        function calculateTotal() {
            let total = 0;
            amountInputs.forEach(input => {
                const value = parseFloat(input.value) || 0;
                total += value;
            });
            totalBudgetDisplay.textContent = `₱${total.toLocaleString()}`;
        }

        createProposalBtn.addEventListener('click', showProposalModal);
        cancelBtn.addEventListener('click', hideProposalModal);
        
        submitProposalBtn.addEventListener('click', () => {
            const proposalItems = [];
            let totalAmount = 0;
            const programNames = {
                'pwd-amount': 'PWD Assistance Program',
                'medical-amount': 'Medical/Hospital Assistance Program',
                'family-amount': 'Financial Assistance Program',
                'burial-amount': 'Burial Assistance Program'
            };

            amountInputs.forEach(input => {
                const amount = parseFloat(input.value) || 0;
                if (amount > 0) {
                    const justificationInput = document.getElementById(input.id.replace('-amount', '-justification'));
                    proposalItems.push({
                        id: input.id,
                        programName: programNames[input.id],
                        amount: amount,
                        justification: justificationInput ? justificationInput.value : ''
                    });
                    totalAmount += amount;
                }
            });

            if (proposalItems.length === 0) {
                alert('Please enter an amount for at least one program.');
                return;
            }

            fetch('../actions/submit_budget_proposal.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ items: proposalItems, total: totalAmount })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showReceiptModal(data, proposalItems);
                } else {
                    alert('Error: ' + data.message);
                }
            });
        });

        closeReceiptBtn.addEventListener('click', hideReceiptModal);
        
        proposalModal.addEventListener('click', (e) => {
            if (e.target.id === 'proposal-modal') {
                hideProposalModal();
            }
        });

        receiptModal.addEventListener('click', (e) => {
            if (e.target.id === 'receipt-modal') {
                hideReceiptModal();
            }
        });

        amountInputs.forEach(input => {
            input.addEventListener('input', calculateTotal);
        });

        downloadReceiptBtn.addEventListener('click', () => {
            const receiptContent = document.getElementById('receipt-content');
            html2canvas(receiptContent, { scale: 2 }).then(canvas => {
                const imgData = canvas.toDataURL('image/png');
                const { jsPDF } = window.jspdf;
                const pdf = new jsPDF('p', 'mm', 'a4');
                const imgProps= pdf.getImageProperties(imgData);
                const pdfWidth = pdf.internal.pageSize.getWidth();
                const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;
                pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
                pdf.save('budget_proposal_receipt.pdf');
            });
        });

        // Initial calculation on load
        calculateTotal();

        // --- Review Proposals Modal Logic ---
        function showReviewModal() {
            reviewProposalsModal.classList.remove('hidden');
        }
        function hideReviewModal() {
            reviewProposalsModal.classList.add('hidden');
        }

        reviewProposalsBtn.addEventListener('click', showReviewModal);
        closeReviewModalBtn.addEventListener('click', hideReviewModal);
        reviewProposalsModal.addEventListener('click', (e) => {
            if (e.target === reviewProposalsModal) hideReviewModal();
        });

        reviewProposalsTbody.addEventListener('click', (e) => {
            const target = e.target;
            const row = target.closest('tr');
            if (!row) return;

            const proposalId = target.dataset.id || row.dataset.id;
            let status = null;

            if (target.classList.contains('approve-btn')) {
                status = 'Approved';
            } else if (target.classList.contains('reject-btn')) {
                status = 'Rejected';
            }

            if (status) {
                Swal.fire({
                    title: `Are you sure you want to ${status.toLowerCase()} this proposal?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Yes, ${status.toLowerCase()} it!`
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('../actions/update_proposal_status.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: proposalId, status: status })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Success!', data.message, 'success').then(() => window.location.reload());
                            } else {
                                Swal.fire('Error!', data.message, 'error');
                            }
                        });
                    }
                });
            }
        });
        });

    </script>

</body>
</html>
