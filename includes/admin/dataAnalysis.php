<?php
    // Include the budget prediction logic to make $prediction_results available.
    // We'll capture its output to prevent it from rendering here.
    ob_start();
    include 'budgetPrediction.php';
    ob_end_clean();
    // This script is included in a parent file where $pdo is available.
    $analysis_data = [];
    // This map should match the names stored in the database.
    $program_db_name_map = [
        'Medical' => 'Medical/Hospital Assistance Program',
        'PWD' => 'PWD Assistance Program',
        'Burial' => 'Burial Assistance Program',
        'Family' => 'Head of Family Program',
    ];
    // This map is for display purposes on the UI.
    $program_display_name_map_analysis = [
        'Medical' => 'Medical/Hospital Assistance Program',
        'PWD' => 'PWD Assistance Program',
        'Burial' => 'Burial Assistance Program',
        'Family' => 'Financial Assistance Program',
    ];
    $program_keys = array_keys($program_db_name_map);

    try {
        // 1. Fetch historical budget data (approved or superseded proposals)
        $current_fiscal_year = date('Y');
        $stmt_budgets = $pdo->query("
            SELECT bp.fiscal_year, bpi.program_name, bpi.proposed_amount
            FROM budget_proposal_items bpi
            JOIN budget_proposals bp ON bpi.proposal_id = bp.id
            WHERE bp.status IN ('Approved', 'Superseded') AND bp.fiscal_year <= {$current_fiscal_year}
            ORDER BY bp.fiscal_year ASC, bp.created_at ASC
        ");
        while ($row = $stmt_budgets->fetch(PDO::FETCH_ASSOC)) {
            $analysis_data[$row['fiscal_year']]['budget_items'][$row['program_name']] = (float)$row['proposed_amount'];
        }

        // Aggregate total budget per year
        foreach ($analysis_data as $year => &$data) {
            $data['budget'] = isset($data['budget_items']) ? array_sum($data['budget_items']) : 0;
        }
        unset($data); // Unset reference

        // 2. Fetch historical beneficiary data (approved registrations)
        $stmt_beneficiaries = $pdo->query("
                SELECT YEAR(approval_date) as year, COUNT(*) as beneficiary_count 
            FROM assistance
            WHERE status IN ('Approved', 'Released') AND YEAR(approval_date) <= {$current_fiscal_year}
            GROUP BY YEAR(approval_date)
            ORDER BY year ASC
        ");
        while ($row = $stmt_beneficiaries->fetch(PDO::FETCH_ASSOC)) {
            $analysis_data[$row['year']]['beneficiaries'] = $row['beneficiary_count'];
        }

        // 3. Ensure all years have both keys and sort the data
        if (!empty($analysis_data)) {
            $all_years = array_keys($analysis_data);
            $min_year = min($all_years);
            $max_year = max($all_years);
            for ($y = $min_year; $y <= $max_year; $y++) {
                $analysis_data[$y]['budget'] = $analysis_data[$y]['budget'] ?? 0;
                $analysis_data[$y]['beneficiaries'] = $analysis_data[$y]['beneficiaries'] ?? 0;
                foreach ($program_db_name_map as $program_full_name) {
                    $analysis_data[$y]['budget_items'][$program_full_name] = $analysis_data[$y]['budget_items'][$program_full_name] ?? 0;
                }
            }
        }
        ksort($analysis_data);

    } catch (PDOException $e) {
        error_log("Data Analysis DB Error: " . $e->getMessage());
    }
?>
    <!-- Main Content Area -->
        <section class="bg-white p-6 rounded-2xl">
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Historical Data Analysis</h2>
            <p class="text-gray-500 mb-6">Budget and Beneficiaries Analysis with Linear Regression</p>
            
            <!-- Tab Navigation -->
            <div class="flex space-x-4 border-b border-gray-300 mb-6">
                <button id="chart-tab" class="px-4 py-2 text-blue-600 font-semibold border-b-2 border-blue-600">Chart View</button>
                <button id="data-tab" class="px-4 py-2 text-gray-500 hover:text-gray-700 transition-colors">Data Table</button>
                <button id="analysis-tab" class="px-4 py-2 text-gray-500 hover:text-gray-700 transition-colors">Analysis</button>
            </div>

            <!-- Tab Content -->
            <div id="chart-content" class="p-6 rounded-2xl shadow-sm border border-gray-200">
                <h3 class="text-center font-bold text-gray-800 mb-4">Budget and Beneficiaries Trend</h3>
                <div class="relative h-96">
                    <canvas id="myChart"></canvas>
                </div>
            </div>

            <div id="data-content" class="hidden p-6 rounded-2xl shadow-sm border border-gray-200">
                <h3 class="text-xl font-bold mb-4">Budget and Beneficiaries Data Table</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Year</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Budget (₱)</th>
                                <?php foreach ($program_display_name_map_analysis as $short_name => $full_name): ?>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo ($short_name === 'Family') ? 'Financial Assistance' : $short_name; ?> Budget (₱)</th>
                                <?php endforeach; ?>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Beneficiaries</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($analysis_data)): ?>
                                <tr><td colspan="3" class="text-center py-4 text-gray-500">No historical data available.</td></tr>
                            <?php else: foreach ($analysis_data as $year => $data): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($year); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 text-right font-semibold">₱<?php echo number_format($data['budget'], 2); ?></td>
                                    <?php foreach ($program_db_name_map as $program_full_name): ?>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">₱<?php echo number_format($data['budget_items'][$program_full_name] ?? 0, 2); ?></td>
                                    <?php endforeach; ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 text-right font-semibold"><?php echo number_format($data['beneficiaries']); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="analysis-content" class="hidden">
                <h3 class="text-xl font-bold mb-4 text-gray-800">Prediction Analysis Summary</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach ($prediction_results as $program => $result): ?>
                        <div class="p-6 rounded-lg shadow-sm border-l-4 <?php
                            if (isset($result['error'])) echo 'border-gray-400 bg-gray-50';
                            elseif ($result['avg_growth_rate'] >= 0) echo 'border-green-500 bg-green-50';
                            else echo 'border-red-500 bg-red-50';
                        ?>">
                            <h4 class="font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($program_name_map[$program]); ?></h4>
                            <?php if (isset($result['error'])): ?>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($result['error']); ?></p>
                            <?php else: 
                                $growth_rate_percent = number_format($result['avg_growth_rate'] * 100, 2);
                                $is_growth = $result['avg_growth_rate'] > 0;
                                $is_stable = abs($result['avg_growth_rate']) < 0.01;
                            ?>
                                <p class="text-sm text-gray-700">
                                    Based on historical data, the budget for this program has shown an average annual 
                                    <strong class="<?php echo $is_growth ? 'text-green-700' : 'text-red-700'; ?>">
                                        <?php echo $is_growth ? 'growth' : 'decline'; ?> of <?php echo $growth_rate_percent; ?>%
                                    </strong>.
                                </p>
                                <p class="text-sm text-gray-700 mt-2">
                                    Factoring in this trend and a <?php echo $inflation_rate * 100; ?>% inflation adjustment, the projected budget for the next fiscal year is <strong class="text-blue-800">₱<?php echo number_format($result['final_projection'], 2); ?></strong>.
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
        </section>

        <script>
        // Pass data from PHP to JavaScript
        const analysisData = <?php echo json_encode(array_values($analysis_data)); ?>;
        const analysisLabels = <?php echo json_encode(array_keys($analysis_data)); ?>;

        const budgetValues = analysisData.map(d => d.budget);
        const beneficiaryValues = analysisData.map(d => d.beneficiaries);

        // Simple linear regression function
        function linearRegression(y, x) {
            const n = y.length;
            let sx = 0, sy = 0, sxy = 0, sxx = 0;
            for (let i = 0; i < n; i++) {
                sx += x[i];
                sy += y[i];
                sxy += x[i] * y[i];
                sxx += x[i] * x[i];
            }
            const m = (n * sxy - sx * sy) / (n * sxx - sx * sx);
            const b = (sy - m * sx) / n;
            return (val) => m * val + b;
        }

        const xValues = analysisLabels.map(label => parseInt(label));
        const budgetRegressionLine = linearRegression(budgetValues, xValues);
        const regressionData = xValues.map(x => budgetRegressionLine(x));

        // Chart.js script
        const ctx = document.getElementById('myChart').getContext('2d');
        const myChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: analysisLabels,
                datasets: [
                    {
                        label: 'Budget (₱)',
                        data: budgetValues,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(59, 130, 246, 0.2)',
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#2563eb',
                        pointBorderColor: '#fff',
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: '#2563eb',
                    },
                    {
                        label: 'Beneficiaries',
                        data: beneficiaryValues,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.2)',
                        fill: false,
                        tension: 0.4,
                        pointBackgroundColor: '#10b981',
                        pointBorderColor: '#fff',
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: '#10b981',
                    },
                    {
                        label: 'Linear Regression (Budget)',
                        data: regressionData,
                        borderColor: '#2563eb',
                        borderDash: [5, 5],
                        fill: false,
                        tension: 0.4,
                        pointStyle: 'crossRot',
                        pointRadius: 0,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        title: {
                            display: true,
                            text: 'Year'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Budget (₱)'
                        }
                    },
                    y1: {
                        position: 'right',
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Beneficiaries'
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 20,
                            usePointStyle: true,
                        }
                    }
                }
            }
        });

        // Tab switching logic
        const tabs = document.querySelectorAll('#chart-tab, #data-tab, #analysis-tab');
        const contents = document.querySelectorAll('#chart-content, #data-content, #analysis-content');

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                // Deactivate all tabs and hide all content
                tabs.forEach(item => {
                    item.classList.remove('text-blue-600', 'border-blue-600');
                    item.classList.add('text-gray-500', 'hover:text-gray-700');
                    item.classList.remove('border-b-2');
                });
                contents.forEach(content => content.classList.add('hidden'));

                // Activate the clicked tab and show its content
                tab.classList.remove('text-gray-500', 'hover:text-gray-700');
                tab.classList.add('text-blue-600', 'border-b-2', 'border-blue-600');
                
                const contentId = tab.id.replace('-tab', '-content');
                document.getElementById(contentId).classList.remove('hidden');
            });
        });
    </script>
