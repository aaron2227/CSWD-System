<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSWD Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            @apply bg-gray-100;
        }
        /* Default mobile-first styles for the sidebar */
        .sidebar {
            @apply fixed inset-y-0 left-0 bg-white shadow-xl w-64 z-50 transition-transform duration-300 transform -translate-x-full flex-shrink-0 flex flex-col;
        }
        /* When the sidebar is open on mobile */
        .sidebar.open {
            @apply translate-x-0;
        }
        /* Styles for medium screens and up (desktop) */
        @screen md {
            .sidebar {
                @apply relative translate-x-0;
            }
        }
        /* ---- FIX MOBILE TABLE OVERFLOW + ALIGNMENT ---- */
@media (max-width: 768px) {

    /* Make cells stack vertically instead of squeezing */
    .responsive-table td {
        @apply block text-left !important;
        white-space: normal !important;
        word-break: break-word;
    }

    /* Label goes on top instead of left side */
    .responsive-table td::before {
        @apply block mb-1 text-gray-600 font-semibold;
    }

    /* Beneficiary column fix */
    .responsive-table td[data-label="Beneficiary"] .flex {
        @apply flex-row items-center gap-3 !important;
    }

    /* Program column fix (remove right alignment) */
    .responsive-table td[data-label="Program"] div {
        @apply text-left !important;
    }

    /* Progress bar responsive fix */
    .responsive-table td[data-label="Progress"] .flex {
        @apply flex-col items-start gap-2 !important;
    }
    .responsive-table td[data-label="Progress"] span {
        @apply ml-0 !important;
    }

    /* Action button alignment fix */
    .responsive-table td[data-label="Action"] {
        @apply text-left !important;
    }

    /* Remove horizontal scroll completely */
    .responsive-table {
        table-layout: fixed;
        width: 100%;
    }
}

    </style>
</head>
<body class="min-h-screen text-gray-800">
    
    <div class="flex min-h-screen">
        <?php
            session_start();
            require_once '../../config.php'; // Establishes $pdo connection

            // --- Data Fetching ---
            $user_id = $_SESSION['user_id'] ?? 0; // Get logged-in user's ID
            $program_type = 'PWD'; // Define the program type for this dashboard

            $stats = [
                'total' => 0,
                'monthly' => 0,
                'weekly' => 0,
                'daily' => 0,
            ];
            $recent_activities = [];
            $weekly_chart_data = array_fill(0, 7, 0); // Sun-Sat
            $monthly_chart_data = array_fill(0, 12, 0); // Jan-Dec

            try {
                // Fetch stats for the logged-in user for the specific program
                $stmt = $pdo->prepare("SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN submitted_at >= DATE_FORMAT(NOW(), '%Y-%m-01') THEN 1 ELSE 0 END) as monthly,
                    SUM(CASE WHEN submitted_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK) THEN 1 ELSE 0 END) as weekly,
                    SUM(CASE WHEN DATE(submitted_at) = CURDATE() THEN 1 ELSE 0 END) as daily
                    FROM medical_registrations WHERE user_id = ? AND program_type = ?");
                $stmt->execute([$user_id, $program_type]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);

                // Fetch data for weekly chart (last 7 days)
                $stmt = $pdo->prepare("SELECT DAYOFWEEK(submitted_at) as day, COUNT(*) as count FROM medical_registrations WHERE user_id = ? AND program_type = ? AND submitted_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DAYOFWEEK(submitted_at)");
                $stmt->execute([$user_id, $program_type]);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $weekly_chart_data[$row['day'] - 1] = $row['count']; // DAYOFWEEK is 1-7 (Sun-Sat)
                }

                // Fetch data for monthly chart (current year)
                $stmt = $pdo->prepare("SELECT MONTH(submitted_at) as month, COUNT(*) as count FROM medical_registrations WHERE user_id = ? AND program_type = ? AND YEAR(submitted_at) = YEAR(NOW()) GROUP BY MONTH(submitted_at)");
                $stmt->execute([$user_id, $program_type]);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $monthly_chart_data[$row['month'] - 1] = $row['count']; // MONTH is 1-12
                }

                // Fetch recent activities for the logged-in user for the specific program
                $stmt = $pdo->prepare("SELECT first_name, last_name, status, submitted_at FROM medical_registrations WHERE user_id = ? AND program_type = ? ORDER BY submitted_at DESC LIMIT 4");
                $stmt->execute([$user_id, $program_type]);
                $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

            } catch (PDOException $e) {
                error_log("User Dashboard DB Error: " . $e->getMessage());
            }

            include_once '../../includes/pwd/sidebar.php';
        ?>
    
        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col">
            <?php 
                include_once '../../includes/header.php';
             ?>
            <!-- Main Content Area -->
            <section class="bg-white p-6 shadow-md">
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Dashboard Overview</h2>
                <p class="text-gray-500 mb-6">A quick overview of all the programs and beneficiaries</p>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                    <!-- PWD Assistance Card -->
                    <div class="bg-purple-50 p-6 rounded-2xl shadow-sm border border-purple-100 flex flex-col col-span-full">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex items-center space-x-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-purple-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span class="text-sm font-semibold text-gray-700">PWD Assistance Overview</span>
                            </div>
                            <span class="text-2xl font-bold text-purple-500"><?php echo number_format($stats['total'] ?? 0); ?></span>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Your total applications</p>
                            <p class="text-sm text-gray-500 mt-2">
                                <span class="text-purple-500 font-bold"><?php echo $stats['monthly'] ?? 0; ?></span> This Month
                                <span class="ml-4 text-purple-500 font-bold"><?php echo $stats['weekly'] ?? 0; ?></span> This Week
                                <span class="ml-4 text-purple-500 font-bold"><?php echo $stats['daily'] ?? 0; ?></span> Today
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Chart and Summary Section -->
                    <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-md border border-gray-200">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">PWD Assistance Overview</h3>
                            <div class="flex space-x-2">
                                <button id="monthly-chart-btn" class="px-4 py-2 text-sm font-medium rounded-lg text-gray-500 hover:bg-gray-100 transition-colors">Monthly</button>
                                <button id="weekly-chart-btn" class="px-4 py-2 text-sm font-medium rounded-lg text-white bg-purple-500 hover:bg-purple-600 transition-colors">Weekly</button>
                            </div>
                        </div>
                        <div class="h-64">
                            <canvas id="barChart"></canvas>
                        </div>
                        <div class="flex justify-between items-center mt-4 text-center">
                            <div>
                                <p class="font-bold text-gray-800 text-lg" id="chart-monthly-count"><?php echo $stats['monthly'] ?? 0; ?></p>
                                <p class="text-gray-500 text-sm">This Month</p>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800 text-lg" id="chart-weekly-count"><?php echo $stats['weekly'] ?? 0; ?></p>
                                <p class="text-gray-500 text-sm">This Week</p>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800 text-lg" id="chart-daily-count"><?php echo $stats['daily'] ?? 0; ?></p>
                                <p class="text-gray-500 text-sm">Today</p>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activities Section -->
                    <div class="lg:col-span-1 bg-white p-6 rounded-2xl shadow-md border border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Activities</h3>
                        <ul class="space-y-4">
                            <?php if (empty($recent_activities)): ?>
                                <li class="text-center text-gray-500 py-4">No recent activities.</li>
                            <?php else: ?>
                                <?php foreach ($recent_activities as $activity):
                                    $status_class = '';
                                    $status_icon = '';
                                    switch ($activity['status']) {
                                        case 'Approved':
                                            $status_class = 'bg-green-100 text-green-500';
                                            $status_icon = '<path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />';
                                            break;
                                        case 'Rejected':
                                            $status_class = 'bg-red-100 text-red-500';
                                            $status_icon = '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />';
                                            break;
                                        default: // Pending
                                            $status_class = 'bg-yellow-100 text-yellow-500';
                                            $status_icon = '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.414-1.415L11 9.586V6z" clip-rule="evenodd" />';
                                            break;
                                    }
                                ?>
                                <li class="flex items-start space-x-3">
                                    <div class="flex-shrink-0 w-8 h-8 rounded-full <?php echo $status_class; ?> flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><?php echo $status_icon; ?></svg>
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm font-medium text-gray-700">
                                            Application for <span class="font-bold"><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></span> is now <span class="font-bold"><?php echo $activity['status']; ?></span>.
                                        </p>
                                        <p class="text-xs text-gray-400 mt-1"><?php echo date('M d, Y h:i A', strtotime($activity['submitted_at'])); ?></p>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- JavaScript to toggle sidebar on mobile -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Data for the charts
            const chartData = {
                monthly: <?php echo json_encode($monthly_chart_data); ?>,
                weekly: <?php echo json_encode($weekly_chart_data); ?>,
                monthlyLabels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                weeklyLabels: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
            };

            // Chart.js script for Dashboard Overview (Bar Chart)
            const barCtx = document.getElementById('barChart').getContext('2d');
            const barChart = new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: chartData.weeklyLabels,
                    datasets: [{
                        label: 'Beneficiaries',
                        data: chartData.weekly,
                        backgroundColor: 'rgba(168, 85, 247, 0.8)', // purple-500
                        borderRadius: 10,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                display: false
                            },
                            ticks: {
                                display: false
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Bar chart button switching logic
            const monthlyBtn = document.getElementById('monthly-chart-btn');
            const weeklyBtn = document.getElementById('weekly-chart-btn');

            monthlyBtn.addEventListener('click', () => {
                barChart.data.datasets[0].data = chartData.monthly;
                barChart.data.labels = chartData.monthlyLabels;
                barChart.update();
                monthlyBtn.classList.remove('text-gray-500', 'hover:bg-gray-100');
                monthlyBtn.classList.add('text-white', 'bg-purple-500');
                weeklyBtn.classList.remove('text-white', 'bg-purple-500');
                weeklyBtn.classList.add('text-gray-500', 'hover:bg-gray-100');
            });

            weeklyBtn.addEventListener('click', () => {
                barChart.data.datasets[0].data = chartData.weekly;
                barChart.data.labels = chartData.weeklyLabels;
                barChart.update();
                weeklyBtn.classList.remove('text-gray-500', 'hover:bg-gray-100');
                weeklyBtn.classList.add('text-white', 'bg-purple-500');
                monthlyBtn.classList.remove('text-white', 'bg-purple-500');
                monthlyBtn.classList.add('text-gray-500', 'hover:bg-gray-100');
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
            
            function showProposalModal() {
                proposalModal.classList.remove('hidden');
            }

            function hideProposalModal() {
                proposalModal.classList.add('hidden');
            }

            function showReceiptModal(proposalData) {
                // Populate receipt details
                document.getElementById('receipt-id').textContent = `BPR-${Math.random().toString(36).substr(2, 9).toUpperCase()}`;
                document.getElementById('receipt-year').textContent = new Date().getFullYear();
                const breakdownList = document.getElementById('receipt-breakdown');
                breakdownList.innerHTML = '';
                
                let total = 0;
                const programNames = {
                    'pwd-amount': 'PWD Assistance Program',
                    'medical-amount': 'Medical/Hospital Assistance Program',
                    'family-amount': 'Head of Family Program',
                    'burial-amount': 'Burial Assistance Program'
                };
                const programColors = {
                    'pwd-amount': 'bg-blue-100',
                    'medical-amount': 'bg-red-100',
                    'family-amount': 'bg-purple-100',
                    'burial-amount': 'bg-green-100'
                };
                const programTextColors = {
                    'pwd-amount': 'text-blue-600',
                    'medical-amount': 'text-red-600',
                    'family-amount': 'text-purple-600',
                    'burial-amount': 'text-green-600'
                };

                amountInputs.forEach(input => {
                    const amount = parseFloat(input.value) || 0;
                    total += amount;
                    const programName = programNames[input.id];
                    const colorClass = programColors[input.id];
                    const textColorClass = programTextColors[input.id];
                    
                    const listItem = document.createElement('li');
                    listItem.className = `flex justify-between items-center p-3 rounded-lg ${colorClass}`;
                    listItem.innerHTML = `
                        <p class="text-sm font-medium ${textColorClass}">${programName}</p>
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

            // Event Listeners
            if (createProposalBtn) {
                createProposalBtn.addEventListener('click', showProposalModal);
            }
            if (cancelBtn) {
                cancelBtn.addEventListener('click', hideProposalModal);
            }
            if (submitProposalBtn) {
                submitProposalBtn.addEventListener('click', showReceiptModal);
            }
            if (closeReceiptBtn) {
                closeReceiptBtn.addEventListener('click', hideReceiptModal);
            }
            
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
        });
    </script>

</body>
</html>
