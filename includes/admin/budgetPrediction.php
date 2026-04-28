
   
<?php
// This script is included in a parent file where $pdo is available.

// --- Configuration ---
$inflation_rate = 0.04; // 3% placeholder inflation rate. Adjust as needed.
$programs_to_predict = ['Medical', 'PWD', 'Burial', 'Family'];

// This map should match the names stored in the database.
$program_name_map = [
    'Medical' => 'Medical/Hospital Assistance Program',
    'PWD' => 'PWD Assistance Program',
    'Burial' => 'Burial Assistance Program',
    'Family' => 'Head of Family Program', // Use the name as it is in the database
];

// This map is for display purposes on the UI.
$program_display_name_map = [
    'Medical' => 'Medical/Hospital Assistance Program',
    'PWD' => 'PWD Assistance Program',
    'Burial' => 'Burial Assistance Program',
    'Family' => 'Financial Assistance Program',
];

// When included by other pages, a parent may set $suppress_prediction_output = true
// to compute $prediction_results without emitting the HTML block below.
$prediction_results = [];
if (!isset($suppress_prediction_output)) {
    $suppress_prediction_output = false;
}

foreach ($programs_to_predict as $program_type) {
    $program_full_name = $program_name_map[$program_type];
    $historical_data = [];

    try {
        // 1. Fetch historical budget data for the specific program
        $current_fiscal_year = date('Y');
        $stmt_budgets = $pdo->prepare("
            SELECT bp.fiscal_year, bpi.proposed_amount
            FROM budget_proposal_items bpi
            JOIN budget_proposals bp ON bpi.proposal_id = bp.id
            WHERE bp.status = 'Approved' AND bpi.program_name = :program_name AND bp.fiscal_year <= :current_year
            ORDER BY bp.fiscal_year ASC
        ");
        $stmt_budgets->execute([':program_name' => $program_full_name, ':current_year' => $current_fiscal_year]);
        while ($row = $stmt_budgets->fetch(PDO::FETCH_ASSOC)) {
            $historical_data[$row['fiscal_year']]['budget'] = (float)$row['proposed_amount'];
        }

        // 2. Fetch historical beneficiary data for the specific program
        $stmt_beneficiaries = $pdo->prepare("
            SELECT YEAR(approval_date) as year, COUNT(*) as beneficiary_count 
            FROM assistance
            WHERE status IN ('Approved', 'Released') AND type = :program_type
            GROUP BY YEAR(approval_date)
            ORDER BY year ASC
        ");
        $stmt_beneficiaries->execute([':program_type' => $program_type]);
        while ($row = $stmt_beneficiaries->fetch(PDO::FETCH_ASSOC)) {
            $historical_data[$row['year']]['beneficiaries'] = (int)$row['beneficiary_count'];
        }

        // --- DEBUGGING START ---
        echo "<!--\n";
        echo "DEBUG for Program: {$program_full_name}\n";
        echo "Historical Data Array:\n";
        print_r($historical_data);

        // --- Perform Calculations ---
        if (count($historical_data) < 2) {
            $prediction_results[$program_type] = ['error' => 'Not enough historical data (requires at least 2 years).'];
            continue;
        }

        ksort($historical_data);
        $years = array_keys($historical_data);
        $growth_rates = [];

        // Step 2: Compute year-over-year growth rates for all available years
        for ($i = 1; $i < count($years); $i++) {
            $old_year = $years[$i-1];
            $new_year = $years[$i];
            
            $old_budget = $historical_data[$old_year]['budget'] ?? 0;
            $new_budget = $historical_data[$new_year]['budget'] ?? 0;

            if ($old_budget > 0) {
                $rate = ($new_budget - $old_budget) / $old_budget;
                $growth_rates[] = $rate;
                echo "Growth Rate {$old_year} -> {$new_year}: ({$new_budget} - {$old_budget}) / {$old_budget} = " . number_format($rate, 4) . "\n";
            }
        }

        $avg_growth_rate = count($growth_rates) > 0 ? array_sum($growth_rates) / count($growth_rates) : 0;
        echo "Average Growth Rate: " . number_format($avg_growth_rate, 4) . " (" . number_format($avg_growth_rate * 100, 2) . "%)\n";

        
        // Find the most recent year that actually has budget data to use as the baseline.
        $current_budget = 0;
        $last_budget_year = null;
        $reversed_years = array_reverse($years);
        foreach ($reversed_years as $year) {
            if (isset($historical_data[$year]['budget']) && $historical_data[$year]['budget'] > 0) {
                $current_budget = $historical_data[$year]['budget'];
                echo "Using Current Budget from year {$year}: " . number_format($current_budget, 2) . "\n";
                break;
            }
        }

        // Step 3: Project next year's budget
        $projected_budget = $current_budget * (1 + $avg_growth_rate);
        echo "Projected Budget (Step 3): {$current_budget} * (1 + {$avg_growth_rate}) = " . number_format($projected_budget, 2) . "\n";

        // Step 4: Adjust for inflation
        $final_projection = $projected_budget * (1 + $inflation_rate);
        echo "Final Projection (Step 4): {$projected_budget} * (1 + {$inflation_rate}) = " . number_format($final_projection, 2) . "\n";
        echo "-->\n";
        // --- DEBUGGING END ---

        $prediction_results[$program_type] = [
            'historical_data' => $historical_data,
            'avg_growth_rate' => $avg_growth_rate,
            'current_budget' => $current_budget,
            'projected_budget' => $projected_budget,
            'inflation_adjustment' => $final_projection - $projected_budget,
            'final_projection' => $final_projection,
        ];

    } catch (PDOException $e) {
        error_log("Budget Prediction Error for {$program_type}: " . $e->getMessage());
        $prediction_results[$program_type] = ['error' => 'A database error occurred.'];
    }
}

?>

<?php if (!$suppress_prediction_output): ?>
<section id="budget-prediction" class="mb-12 scroll-mt-24">
    <h2 class="text-xl font-semibold mb-4">Budget Prediction for Next Fiscal Year</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <?php foreach ($prediction_results as $program => $result): ?>
            <div class="bg-gray-50 p-6 rounded-lg shadow-md border"> 
                <h3 class="text-lg font-bold text-gray-800 mb-4"><?php echo htmlspecialchars($program_display_name_map[$program]); ?></h3>
                
                <?php if (isset($result['error'])): ?>
                    <p class="text-red-500"><?php echo htmlspecialchars($result['error']); ?></p>
                <?php else: ?>
                    <table class="min-w-full text-sm">
                        <tbody class="divide-y divide-gray-200">
                            <tr class="hover:bg-gray-100">
                                <td class="py-2 font-medium text-gray-600">1. Historical Data</td>
                                <td class="py-2 text-right text-gray-800">
                                    <?php echo count($result['historical_data']); ?> Years Available
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-100">
                                <td class="py-2 font-medium text-gray-600">2. Average Annual Growth Rate</td>
                                <td class="py-2 text-right font-semibold text-<?php echo $result['avg_growth_rate'] >= 0 ? 'green' : 'red'; ?>-600">
                                    <?php echo number_format($result['avg_growth_rate'] * 100, 2); ?>%
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-100">
                                <td class="py-2 font-medium text-gray-600">3. Projection (Current × Growth)</td>
                                <td class="py-2 text-right text-gray-800">
                                    ₱<?php echo number_format($result['projected_budget'], 2); ?>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-100">
                                <td class="py-2 font-medium text-gray-600">4. Inflation Adjustment (<?php echo $inflation_rate * 100; ?>%)</td>
                                <td class="py-2 text-right text-gray-800">
                                    + ₱<?php echo number_format($result['inflation_adjustment'], 2); ?>
                                </td>
                            </tr>
                            <tr class="bg-blue-50">
                                <td class="py-3 font-bold text-blue-800">5. Final Projected Budget</td>
                                <td class="py-3 text-right font-bold text-xl text-blue-800">
                                    ₱<?php echo number_format($result['final_projection'], 2); ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="text-xs text-gray-500 mt-4">
                        <strong>Note:</strong> This is a statistical projection. Final budget should be validated against the LGU's fund ceiling and strategic priorities.
                    </p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

