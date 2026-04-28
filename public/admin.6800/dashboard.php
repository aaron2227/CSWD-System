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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            @apply bg-gray-100;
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

            // --- Data Fetching ---
            $barangays = [];
            $medical_assistance_count = 0;
            $pwd_assistance_count = 0;
            $burial_assistance_count = 0;
            $family_assistance_count = 0;
            $stats = ['monthly' => 0, 'weekly' => 0, 'daily' => 0];
            $monthly_chart_data = array_fill(0, 12, 0); // Jan-Dec
            $weekly_chart_data = array_fill(0, 7, 0); // Sun-Sat
            $recent_activities = [];

            try {
                // Fetch counts for each program type from the single 'medical_registrations' table
                $counts_query = $pdo->query("
                    SELECT type, COUNT(*) as count 
                    FROM assistance
                    WHERE status = 'Approved'
                    GROUP BY type
                ");
                while ($row = $counts_query->fetch(PDO::FETCH_ASSOC)) {
                    if ($row['type'] === 'Medical') $medical_assistance_count = $row['count'];
                    if ($row['type'] === 'PWD') $pwd_assistance_count = $row['count'];
                    if ($row['type'] === 'Burial') $burial_assistance_count = $row['count'];
                    if ($row['type'] === 'Family') $family_assistance_count = $row['count'];
                }

                // Fetch distinct barangays
                $barangays = $pdo->query("SELECT DISTINCT b.barangay_name FROM assistance a JOIN member m ON a.member_id = m.member_id JOIN family f ON m.family_id = f.family_id JOIN house h ON f.house_id = h.house_id JOIN barangay b ON h.barangay_id = b.barangay_id ORDER BY b.barangay_name ASC")->fetchAll(PDO::FETCH_COLUMN);

                // Fetch summary stats for all programs combined
                $stats_query = $pdo->query("SELECT 
                    SUM(CASE WHEN request_date >= DATE_FORMAT(NOW(), '%Y-%m-01') THEN 1 ELSE 0 END) as monthly,
                    SUM(CASE WHEN request_date >= DATE_SUB(NOW(), INTERVAL 1 WEEK) THEN 1 ELSE 0 END) as weekly,
                    SUM(CASE WHEN DATE(request_date) = CURDATE() THEN 1 ELSE 0 END) as daily
                    FROM assistance WHERE status = 'Approved'");
                $stats = $stats_query->fetch(PDO::FETCH_ASSOC);

                // Fetch data for weekly chart (last 7 days)
                $stmt_weekly = $pdo->query("SELECT DAYOFWEEK(request_date) as day, COUNT(*) as count FROM assistance WHERE status = 'Approved' AND request_date >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DAYOFWEEK(request_date)");
                while ($row = $stmt_weekly->fetch(PDO::FETCH_ASSOC)) {
                    $weekly_chart_data[$row['day'] - 1] = $row['count'];
                }

                // Fetch data for monthly chart (current year)
                $stmt_monthly = $pdo->query("SELECT MONTH(request_date) as month, COUNT(*) as count FROM assistance WHERE status = 'Approved' AND YEAR(request_date) = YEAR(NOW()) GROUP BY MONTH(request_date)");
                while ($row = $stmt_monthly->fetch(PDO::FETCH_ASSOC)) {
                    $monthly_chart_data[$row['month'] - 1] = $row['count'];
                }

                // Fetch recent activities from all programs
                $recent_activities = $pdo->query("
                    SELECT a.type, m.first_name, m.last_name, a.status, a.request_date as date_requested
                    FROM assistance a
                    JOIN member m ON a.member_id = m.member_id
                    ORDER BY a.request_date DESC 
                    LIMIT 5
                ")->fetchAll(PDO::FETCH_ASSOC);



            } catch (PDOException $e) {
                error_log("Dashboard DB Error: " . $e->getMessage());
                // You can set default values or show an error message
            }

            include_once '../../includes/header.php';
        ?>
        <!-- Dashboard Content -->
        <div class=" p-4 md:p-8">
            <h2 class="text-xl font-semibold mb-4">Dashboard Overview</h2>

            <!-- Filter Dropdown -->
            <div class="flex justify-end mb-6">
                <select class="p-2 border border-gray-300 rounded-md shadow-sm">
                    <option>All Barangays</option>
                    <?php foreach ($barangays as $barangay): ?>
                        <option value="<?php echo htmlspecialchars($barangay); ?>"><?php echo htmlspecialchars($barangay); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Metrics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Family Assistance Card -->
                <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-t-blue-500">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Family Assistance</p>
                            <span class="text-3xl font-bold text-gray-900"><?php echo number_format($family_assistance_count); ?></span>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full text-blue-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 00-1 1h-3m-6 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-center text-sm font-medium">
                        <span class="text-green-500 mr-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline-block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                            </svg>
                            12.5%
                        </span>
                        <span class="text-gray-500">from last month</span>
                    </div>
                </div>
                
                <!-- Medical Assistance Card -->
                <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-t-red-500">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Medical Assistance</p>
                            <span class="text-3xl font-bold text-gray-900"><?php echo number_format($medical_assistance_count); ?></span>
                        </div>
                        <div class="bg-red-100 p-3 rounded-full text-red-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16M11 5v4m2-4v4m-2 4v4m2-4v4m-2 4v4m2-4v4M12 18v-4" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-center text-sm font-medium">
                        <span class="text-green-500 mr-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline-block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                            </svg>
                            8.2%
                        </span>
                        <span class="text-gray-500">from last month</span>
                    </div>
                </div>

                <!-- PWD Assistance Card -->
                <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-t-purple-500">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-gray-500">PWD Assistance</p>
                            <span class="text-3xl font-bold text-gray-900"><?php echo number_format($pwd_assistance_count); ?></span>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full text-purple-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-center text-sm font-medium">
                        <span class="text-green-500 mr-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline-block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                            </svg>
                            5.3%
                        </span>
                        <span class="text-gray-500">from last month</span>
                    </div>
                </div>

                <!-- Burial Assistance Card -->
                <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-t-cyan-500">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Burial Assistance</p>
                            <span class="text-3xl font-bold text-gray-900"><?php echo number_format($burial_assistance_count); ?></span>
                        </div>
                        <div class="bg-cyan-100 p-3 rounded-full text-cyan-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-2 flex items-center text-sm font-medium">
                        <span class="text-red-500 mr-1">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline-block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                            </svg>
                            2.8%
                        </span>
                        <span class="text-gray-500">from last month</span>
                    </div>
                </div>
            </div>

            <!-- Charts and Activities Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Medical Assistance Overview Chart -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center justify-between border-b pb-4 mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Program Assistance Overview</h3>
                        <div class="flex space-x-2 bg-gray-100 p-1 rounded-full text-sm">
                            <button id="monthly-btn" class="px-4 py-1 rounded-full text-gray-500 hover:text-gray-900">Monthly</button>
                            <button id="weekly-btn" class="px-4 py-1 rounded-full bg-white shadow font-medium text-gray-900">Weekly</button>
                        </div>
                    </div>
                    
                    <div class="h-64">
                        <canvas id="medicalAssistanceChart"></canvas>
                    </div>
                    
                    <div class="flex justify-around text-center mt-6 border-t pt-4">
                        <div>
                            <span class="text-xl font-bold"><?php echo $stats['monthly'] ?? 0; ?></span>
                            <p class="text-sm text-gray-500">This Month</p>
                        </div>
                        <div>
                            <span class="text-xl font-bold"><?php echo $stats['weekly'] ?? 0; ?></span>
                            <p class="text-sm text-gray-500">This Week</p>
                        </div>
                        <div>
                            <span class="text-xl font-bold"><?php echo $stats['daily'] ?? 0; ?></span>
                            <p class="text-sm text-gray-500">Today</p>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activities -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 border-b pb-4 mb-4">Recent Activities</h3>
                    <ul class="space-y-4">
                        <?php if (empty($recent_activities)): ?>
                            <li class="text-center text-gray-500">No recent activities found.</li>
                        <?php else: ?>
                            <?php foreach ($recent_activities as $activity):
                                $status_class = '';
                                $status_icon = '';
                                switch ($activity['status']) {
                                    case 'Approved':
                                        $status_class = 'bg-green-100 text-green-600';
                                        $status_icon = '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />';
                                        break;
                                    case 'Rejected':
                                        $status_class = 'bg-red-100 text-red-600';
                                        $status_icon = '<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />';
                                        break;
                                    case 'Pending':
                                    default:
                                        $status_class = 'bg-yellow-100 text-yellow-600';
                                        $status_icon = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />';
                                        break;
                                }
                            ?>
                            <li class="flex items-start space-x-3">
                                <div class="<?php echo $status_class; ?> p-2 rounded-full">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <?php echo $status_icon; ?>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-gray-900 font-medium">
                                        <?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?>
                                        <span class="font-normal">
                                            <?php echo strtolower($activity['status']); ?>
                                        </span>
                                        for <?php echo htmlspecialchars($activity['type']); ?> assistance
                                    </p>
                                    <span class="text-xs text-gray-500"><?php echo date('M d, Y h:i A', strtotime($activity['date_requested'])); ?></span>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Chart.js implementation
        document.addEventListener('DOMContentLoaded', function() {
            const chartData = {
                monthly: <?php echo json_encode($monthly_chart_data); ?>,
                weekly: <?php echo json_encode($weekly_chart_data); ?>,
                monthlyLabels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                weeklyLabels: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
            };

            const monthlyBtn = document.getElementById('monthly-btn');
            const weeklyBtn = document.getElementById('weekly-btn');

            const ctx = document.getElementById('medicalAssistanceChart').getContext('2d');
            const medicalAssistanceChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    // Initialize with weekly data
                    labels: chartData.weeklyLabels,
                    datasets: [{
                        label: 'Assistance Requests',
                        data: chartData.weekly,
                        backgroundColor: 'rgba(239, 68, 68, 0.6)', // red-500 with opacity
                        borderColor: 'rgba(239, 68, 68, 1)',
                        borderWidth: 1,
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Event listeners for chart toggle buttons
            monthlyBtn.addEventListener('click', () => {
                medicalAssistanceChart.data.labels = chartData.monthlyLabels;
                medicalAssistanceChart.data.datasets[0].data = chartData.monthly;
                medicalAssistanceChart.update();

                monthlyBtn.classList.add('bg-white', 'shadow', 'font-medium', 'text-gray-900');
                monthlyBtn.classList.remove('text-gray-500', 'hover:text-gray-900');
                weeklyBtn.classList.remove('bg-white', 'shadow', 'font-medium', 'text-gray-900');
                weeklyBtn.classList.add('text-gray-500', 'hover:text-gray-900');
            });

            weeklyBtn.addEventListener('click', () => {
                medicalAssistanceChart.data.labels = chartData.weeklyLabels;
                medicalAssistanceChart.data.datasets[0].data = chartData.weekly;
                medicalAssistanceChart.update();

                weeklyBtn.classList.add('bg-white', 'shadow', 'font-medium', 'text-gray-900');
                weeklyBtn.classList.remove('text-gray-500', 'hover:text-gray-900');
                monthlyBtn.classList.remove('bg-white', 'shadow', 'font-medium', 'text-gray-900');
                monthlyBtn.classList.add('text-gray-500', 'hover:text-gray-900');
            });
        });
    </script>

</body>
</html>
