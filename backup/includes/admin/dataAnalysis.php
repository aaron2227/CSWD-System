<?php
    // This script is included in a parent file where $pdo is available.
    $analysis_data = [];
    try {
        // 1. Fetch historical budget data (approved or superseded proposals)
        $stmt_budgets = $pdo->query("
            SELECT fiscal_year, total_amount 
            FROM budget_proposals 
            WHERE status IN ('Approved', 'Superseded') 
            ORDER BY fiscal_year ASC, created_at ASC
        ");
        while ($row = $stmt_budgets->fetch(PDO::FETCH_ASSOC)) {
            // Overwrite with later proposals for the same year to get the final budget
            $analysis_data[$row['fiscal_year']]['budget'] = $row['total_amount'];
        }

        // 2. Fetch historical beneficiary data (approved registrations)
        $stmt_beneficiaries = $pdo->query("
            SELECT YEAR(submitted_at) as year, COUNT(*) as beneficiary_count 
            FROM medical_registrations 
            WHERE status = 'Approved' 
            GROUP BY YEAR(submitted_at) 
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
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Year</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Budget (₱)</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Beneficiaries</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($analysis_data)): ?>
                            <tr><td colspan="3" class="text-center py-4 text-gray-500">No historical data available.</td></tr>
                        <?php else: foreach ($analysis_data as $year => $data): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($year); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">₱<?php echo number_format($data['budget'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo number_format($data['beneficiaries']); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div id="analysis-content" class="hidden">
                <div class="mb-4 p-6 rounded-2xl shadow-sm border-l-4 border-blue-600 bg-sky-100/50">
                    <span class="inline-block bg-blue-200 text-blue-800 text-xs font-semibold mr-2 px-2.5 py-0.5 rounded">Insight</span>
                <h3 class="text-xl font-bold mb-4 text-blue-800">Budget and Beneficiaries Analysis</h3>
                <p class="text-gray-700 text-blue-600">The trend analysis shows a consistent increase in both the budget allocated and the number of beneficiaries served from 2020 to 2025. The linear regression line suggests a stable, predictable growth for the budget over this period. While both metrics are rising, the rate of increase appears to be well-managed, indicating effective program scaling. </p>
                </div>
                <div class="mb-4 p-6 rounded-2xl shadow-sm border-l-4 border-blue-600 bg-sky-100/50">
                    <span class="inline-block bg-blue-200 text-blue-800 text-xs font-semibold mr-2 px-2.5 py-0.5 rounded">Insight</span>
                <h3 class="text-xl font-bold mb-4 text-blue-800">Budget and Beneficiaries Analysis</h3>
                <p class="text-gray-700 text-blue-600">The trend analysis shows a consistent increase in both the budget allocated and the number of beneficiaries served from 2020 to 2025. The linear regression line suggests a stable, predictable growth for the budget over this period. While both metrics are rising, the rate of increase appears to be well-managed, indicating effective program scaling. </p>
                </div>
                <div class="mb-4 p-6 rounded-2xl shadow-sm border-l-4 border-blue-600 bg-sky-100/50">
                    <span class="inline-block bg-blue-200 text-blue-800 text-xs font-semibold mr-2 px-2.5 py-0.5 rounded">Insight</span>
                <h3 class="text-xl font-bold mb-4 text-blue-800">Budget and Beneficiaries Analysis</h3>
                <p class="text-gray-700 text-blue-600">The trend analysis shows a consistent increase in both the budget allocated and the number of beneficiaries served from 2020 to 2025. The linear regression line suggests a stable, predictable growth for the budget over this period. While both metrics are rising, the rate of increase appears to be well-managed, indicating effective program scaling. </p>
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
