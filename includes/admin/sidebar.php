<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSWD Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6;
        }

        .hamburger-menu {
            display: none;
        }
        
        .sidebar-menu {
            transition: transform 0.3s ease-in-out;
            transform: translateX(0);
        }

        @media (max-width: 768px) {
            .hamburger-menu {
                display: flex;
            }

            .sidebar-menu {
                position: fixed;
                top: 0;
                left: 0;
                height: 100vh;
                z-index: 50;
                transform: translateX(-100%);
            }
            .sidebar-menu.show {
                transform: translateX(0);
            }
            .overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 40;
            }
            .overlay.show {
                display: block;
            }
        }
    </style>
</head>
<body class="bg-gray-100 flex h-screen overflow-hidden">
    <!-- Overlay for mobile view -->
    <div id="overlay" class="overlay"></div>
    
    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar-menu w-64 bg-white shadow-xl flex flex-col justify-between py-6 md:transform-none">
        <div>
            <!-- Header -->
            <div class="px-6 pb-6">
                <a href="#" class="text-xl font-bold flex items-center">
                    <img src="https://logodix.com/logo/1948901.png" alt="Logo" class="rounded-lg mr-2 h-fit" style="width:20%; height:20%;">
                    <span class="text-sky-700">CSWD System</span>
                </a>
            </div>

            <!-- Main Navigation -->
            <nav>
                <ul class="space-y-2">
                    <li>
                        <a href="dashboard.php" class="flex items-center space-x-3 text-sky-700 font-semibold bg-sky-100 p-3 rounded-r-full border-l-4 border-sky-700 -ml-1">
                            <i class="fas fa-chart-line w-5"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="familyMapping.php" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-r-full">
                            <i class="fas fa-user-plus w-5"></i>
                            <span>Family Mapping</span>
                        </a>
                    </li>
                    <li>
                        <a href="statusManagement.php" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-r-full">
                            <i class="fas fa-hourglass-half w-5"></i>
                            <span>Status Management</span>
                        </a>
                    </li>
                    <li>
                        <a href="updating.php" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-r-full">
                            <i class="fas fa-hourglass-half w-5"></i>
                            <span>Updating</span>
                        </a>
                    </li>
                    <li>
                        <a href="budgetHistory.php" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-r-full">
                            <i class="fas fa-check-circle w-5"></i>
                            <span>Budget History</span>
                        </a>
                    </li>

                </ul>
            </nav>

            <!-- Logout Link -->
            <div class="mt-auto px-6">
                <a href="../logout.php" class="flex items-center space-x-3 p-3 text-red-600 hover:bg-red-50 hover:text-red-800 rounded-lg">
                    <i class="fas fa-sign-out-alt w-5"></i>
                    <span>Logout</span>
                </a>
            </div>

            <!-- Programs Section -->
            <!-- <div class="mt-8 px-6">
                <h3 class="text-sm font-semibold text-gray-400 uppercase tracking-wider">PROGRAMS</h3>
                <ul class="mt-2 space-y-2">
                    <li>
                        <a href="#" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-r-full">
                            <span class="w-5"></span>
                            <span>PWD Program</span>
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-r-full">
                            <span class="w-5"></span>
                            <span>Medical Assistance</span>
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-r-full">
                            <span class="w-5"></span>
                            <span>Head of Family</span>
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center space-x-3 p-3 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-r-full">
                            <span class="w-5"></span>
                            <span>Burial Assistance</span>
                        </a>
                    </li>
                </ul>
            </div> -->
        </div>
        
        <!-- User Profile -->
        <div class="px-6">
            <div class="flex items-center space-x-3 p-3 rounded-lg bg-gray-50 border border-gray-200">
                <img src="https://placehold.co/40x40/e5e7eb/6b7280?text=AD" alt="Admin User" class="rounded-full">
                <div>
                    <div class="font-medium text-gray-800">Admin User</div>
                    <div class="text-sm text-gray-500">admin@cswd.gov.ph</div>
                </div>
            </div>
        </div>
    </aside>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('sidebar');
            const hamburgerBtn = document.getElementById('hamburger-btn');
            const overlay = document.getElementById('overlay');

            const toggleSidebar = () => {
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            };

            hamburgerBtn.addEventListener('click', toggleSidebar);
            overlay.addEventListener('click', toggleSidebar);

            // Close sidebar when clicking outside on mobile
            // No need for this on desktop since the sidebar is always visible
            // We use the overlay to handle this on mobile
        });
    </script>
</body>
</html>
