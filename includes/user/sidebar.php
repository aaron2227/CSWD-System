<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <title>Document</title>
    <style>
        body {
            font-family: 'Inter', sans-serif;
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
<body>
    <!-- Sidebar -->
    <div id="sidebar" class="sidebar flex-shrink-0 bg-white shadow-xl w-64 md:flex md:flex-col left-0 sticky">
        <div class="p-4 border-b border-gray-200">
            <div class="flex items-center space-x-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 00-1 1h-3m-6 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z" />
                </svg>
                <span class="text-lg font-bold text-gray-800">CSWD System</span>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-grow p-4">
            <ul class="space-y-2">
                <li>
                    <a href="dashboard.php" class="flex items-center space-x-3 p-3 bg-blue-100 text-blue-800 rounded-lg font-semibold">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="registration.php" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-200 rounded-lg transition-colors duration-200">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.6 13.5a9 9 0 11-12.7 0M12 21a9 9 0 00-6.4-15.5l1.4 1.4-1.4 1.4m11.3 11.3a9 9 0 00-11.3-11.3" />
                        </svg>
                        <span>Registration</span>
                    </a>
                </li>
                <li>
                    <a href="pendingRegistration.php" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-200 rounded-lg transition-colors duration-200">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                        <span>Pending Registration</span>
                    </a>
                </li>
                <li>
                    <a href="approvedBeneficiaries.php" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-200 rounded-lg transition-colors duration-200">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Approved Beneficiaries</span>
                    </a>
                </li>
            </ul>

            <div class="mt-8">
                <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Programs</h3>
                <ul class="space-y-2">
                    <li><a href="#" class="text-gray-600 hover:bg-gray-200 block p-2 rounded-lg transition-colors duration-200">• PWD Program</a></li>
                    <li><a href="#" class="text-gray-600 hover:bg-gray-200 block p-2 rounded-lg transition-colors duration-200">• Medical Assistance</a></li>
                    <li><a href="#" class="text-gray-600 hover:bg-gray-200 block p-2 rounded-lg transition-colors duration-200">• Head of Family</a></li>
                    <li><a href="#" class="text-gray-600 hover:bg-gray-200 block p-2 rounded-lg transition-colors duration-200">• Burial Assistance</a></li>
                </ul>
            </div>
        </nav>

        <!-- Admin Profile -->
        <div class="p-4 border-t border-gray-200">
            <div class="flex items-center space-x-3">
                <div class="bg-gray-700 text-white rounded-full p-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <div>
                    <div class="font-medium">Admin User</div>
                    <div class="text-sm text-gray-500">admin@cswd.gov.ph</div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>