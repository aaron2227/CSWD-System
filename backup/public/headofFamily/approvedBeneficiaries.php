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
        .status-pill {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            text-transform: uppercase;
        }
        
    </style>
</head>
<body class="flex min-h-screen text-gray-800">

    <?php
        include_once '../../includes/headOfFamily/sidebar.php';   
    ?>
   
    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-y-auto">
         <?php
            include_once '../../includes/header.php';
            require_once '../../config.php'; // Establishes $pdo connection

            $approved_requests = [];
            $total_approved = 0;
            $total_completed = 0;

            try {
                // Fetch all records for Head of Family that are either 'Approved' or 'Completed'
                $stmt = $pdo->prepare("
                    SELECT 
                        mr.id, mr.first_name, mr.last_name, mr.mobile_number, mr.barangay, mr.submitted_at, mr.status,
                        GROUP_CONCAT(CONCAT_WS(':', fm.full_name, fm.relationship, fm.birthdate) SEPARATOR ';') as family_members
                    FROM 
                        medical_registrations mr
                    LEFT JOIN 
                        family_members fm ON mr.id = fm.registration_id
                    WHERE 
                        mr.status IN ('Approved', 'Completed') AND mr.program_type = 'Family'
                    GROUP BY
                        mr.id
                    ORDER BY 
                        mr.submitted_at DESC
                ");
                $stmt->execute();
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($results as $row) {
                    $approved_requests[] = $row;
                    if ($row['status'] === 'Approved') {
                        $total_approved++;
                    } elseif ($row['status'] === 'Completed') {
                        $total_completed++;
                    }
                }
            } catch (PDOException $e) {
                error_log("DB Error: " . $e->getMessage());
            }
        ?>


        <div class="p-4 sm:p-6 lg:p-8">
            <div class="w-full max-w-7xl bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">

                <!-- Header and Summary Cards -->
                <div class="border-b border-gray-200 pb-4 space-y-4">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Head of Family - Approved Beneficiaries</h1>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                        <!-- Total Approved Card -->
                        <div class="bg-purple-100 rounded-lg p-6 flex justify-between items-center shadow-md">
                            <div>
                                <div class="text-gray-600 text-sm font-medium">Total Beneficiaries</div>
                                <div id="total-approved-count" class="text-3xl font-bold text-purple-800"><?php echo $total_approved + $total_completed; ?></div>
                                <div class="text-sm font-medium text-green-600">
                                    12% from last month
                                </div>
                            </div>
                            <div class="h-8 w-8 rounded-full bg-purple-300 flex items-center justify-center text-purple-800">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6">
                                    <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                        <!-- Pending Completion Card -->
                        <div class="bg-yellow-100 rounded-lg p-6 flex justify-between items-center shadow-md">
                            <div>
                                <div class="text-gray-600 text-sm font-medium">Pending Completion</div>
                                <div id="pending-completion-count" class="text-3xl font-bold text-yellow-800"><?php echo $total_approved; ?></div>
                                <div class="text-sm font-medium text-red-600">
                                    8% from last month
                                </div>
                            </div>
                            <div class="h-8 w-8 rounded-full bg-yellow-300 flex items-center justify-center text-yellow-800">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6">
                                    <path fill-rule="evenodd" d="M9.401 3.003c1.155-2.23 4.017-2.23 5.173 0L19.75 11.25a3 3 0 01-2.625 4.5H6.876a3 3 0 01-2.625-4.5l4.651-8.247z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                        <!-- Completed Card -->
                        <div class="bg-green-100 rounded-lg p-6 flex justify-between items-center shadow-md">
                            <div>
                                <div class="text-gray-600 text-sm font-medium">Completed</div>
                                <div id="completed-count" class="text-3xl font-bold text-green-800"><?php echo $total_completed; ?></div>
                                <div class="text-sm font-medium text-green-600">
                                    15% from last month
                                </div>
                            </div>
                            <div class="h-8 w-8 rounded-full bg-green-300 flex items-center justify-center text-green-800">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6">
                                    <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Table Filters and Actions -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4">
                    <div class="flex flex-col sm:flex-row items-center gap-4 mb-4 sm:mb-0">
                        <!-- Search Input -->
                        <div class="flex items-center space-x-2">
                            <label for="search-input" class="text-sm font-medium text-gray-700">Search</label>
                            <input type="text" id="search-input" placeholder="Search by name..." class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                        </div>
                        <!-- Filter by Status -->
                        <div class="flex items-center space-x-2">
                            <label for="filter-status" class="text-sm font-medium text-gray-700">Filter by Status</label>
                            <select id="filter-status" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                                <option value="all">All</option>
                                <option value="Approved">Approved</option>
                                <option value="Completed">Completed</option>
                            </select>
                        </div>
                        <!-- Filter by Barangay -->
                        <div class="flex items-center space-x-2">
                            <label for="filter-barangay" class="text-sm font-medium text-gray-700">Filter by Barangay</label>
                            <select id="filter-barangay" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                                <option value="all">All</option>
                            </select>
                        </div>
                        <!-- Sort by Date -->
                        <div class="flex items-center space-x-2">
                            <label for="sort-date" class="text-sm font-medium text-gray-700">Sort by Date</label>
                            <select id="sort-date" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                                <option value="newest">Newest</option>
                                <option value="oldest">Oldest</option>
                            </select>
                        </div>
                    </div>
                    <!-- Mark as Complete Button -->
                    <button class="w-full sm:w-auto px-4 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700 transition-colors duration-200 shadow-sm">
                        Mark as Complete
                    </button>
                </div>

                <!-- Table Section -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="p-4">
                                    <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Beneficiary
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Program
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Members
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Barangay
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Date Approved
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Status
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Progress
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tbody id="approved-table-body" class="bg-white divide-y divide-gray-200">
                            <!-- Table rows will be rendered here by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Member Details Modal -->
    <div id="member-details-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50 flex items-center justify-center p-4">
        <div class="relative mx-auto p-6 border w-full max-w-md shadow-lg rounded-xl bg-white">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Family Member Details</h3>
            <div id="member-details-content" class="space-y-4 text-sm">
                <!-- Details will be populated by JS -->
            </div>
            <div class="mt-6 flex justify-end">
                <button type="button" id="close-member-modal-btn" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        // Load data from PHP
        const initialRequests = <?php echo json_encode($approved_requests); ?>;

        let currentRequests = [...initialRequests];

        const tableBody = document.getElementById('approved-table-body');
        const filterStatusSelect = document.getElementById('filter-status');
        const filterBarangaySelect = document.getElementById('filter-barangay');
        const sortDateSelect = document.getElementById('sort-date');
        const searchInput = document.getElementById('search-input');

        // Function to render the table rows
        function renderTable(requests) {
            tableBody.innerHTML = '';
            if (requests.length === 0) {
                tableBody.innerHTML = `<tr><td colspan="9" class="text-center py-10 text-gray-500">No approved beneficiaries found.</td></tr>`;
                return;
            }

            requests.forEach(request => {
                const row = document.createElement('tr');
                let statusBgClass;
                let statusTextClass;
                if (request.status === 'Approved') {
                    statusBgClass = 'bg-green-100';
                    statusTextClass = 'text-green-800';
                } else if (request.status === 'Completed') {
                    statusBgClass = 'bg-blue-100';
                    statusTextClass = 'text-blue-800';
                }
                
                // Determine progress based on status
                const progress = request.status === 'Completed' ? 100 : 50; // Example: 50% for Approved, 100% for Completed
                const progressColor = progress === 100 ? 'bg-green-500' : 'bg-blue-500';

                let membersHtml = 'No members listed';
                if (request.family_members) {
                    const members = request.family_members.split(';');
                    membersHtml = '<ul class="space-y-1">';
                    members.forEach(memberStr => {
                        const [name, relationship, birthdate] = memberStr.split(':');
                        if (name) { // Check if name exists
                            membersHtml += `<li><a href="#" class="text-blue-600 hover:underline view-member-btn" data-name="${name}" data-relationship="${relationship}" data-birthdate="${birthdate}">${name}</a></li>`;
                        }
                    });
                    membersHtml += '</ul>';
                }

                row.innerHTML = `
                    <td class="p-4">
                        <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 h-10 w-10 bg-indigo-200 rounded-full flex items-center justify-center text-indigo-700 font-bold text-sm">
                                ${request.first_name[0]}${request.last_name[0]}
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-medium text-gray-900">${request.first_name} ${request.last_name}</div>
                                <div class="text-sm text-gray-500">${request.mobile_number}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <div class="font-medium text-gray-900">Head of Family Assistance</div>
                    </td>
                     <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        ${membersHtml}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${request.barangay}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(request.submitted_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="status-pill ${statusBgClass} ${statusTextClass}">
                            ${request.status}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <div class="flex items-center">
                            <div class="w-24 h-2 bg-gray-200 rounded-full overflow-hidden">
                                <div class="h-full ${progressColor} rounded-full" style="width: ${progress}%;"></div>
                            </div>
                            <span class="ml-2 text-gray-800">${progress}%</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="#" class="text-indigo-600 hover:text-indigo-900">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6">
                                <path d="M12 15a3 3 0 100-6 3 3 0 000 6z" />
                                <path fill-rule="evenodd" d="M1.323 11.447C2.811 6.976 7.028 3.75 12.001 3.75c4.972 0 9.187 3.223 10.675 7.697a1.75 1.75 0 010 1.056c-1.487 4.474-5.704 7.697-10.675 7.697S2.81 17.023 1.322 12.553a1.75 1.75 0 010-1.056zM12 17.25a5.25 5.25 0 100-10.5 5.25 5.25 0 000 10.5z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    </td>
                `;
                tableBody.appendChild(row);
            });
        }

        // Function to populate the barangay filter dropdown
        function populateBarangayFilter() {
            const barangays = [...new Set(initialRequests.map(request => request.barangay))];
            barangays.sort();
            barangays.forEach(barangay => {
                const option = document.createElement('option');
                option.value = barangay;
                option.textContent = barangay;
                filterBarangaySelect.appendChild(option);
            });
        }

        // Main filter and sort function
        function applyFiltersAndSort() {
            let filteredRequests = [...initialRequests];

            // 0. Filter by Search
            const searchTerm = searchInput.value.toLowerCase();
            if (searchTerm) {
                filteredRequests = filteredRequests.filter(request => 
                    `${request.first_name} ${request.last_name}`.toLowerCase().includes(searchTerm)
                );
            }

            // 1. Filter by Status
            const selectedStatus = filterStatusSelect.value;
            if (selectedStatus !== 'all') {
                filteredRequests = filteredRequests.filter(request => request.status === selectedStatus);
            }

            // 2. Filter by Barangay
            const selectedBarangay = filterBarangaySelect.value;
            if (selectedBarangay !== 'all') {
                filteredRequests = filteredRequests.filter(request => request.barangay === selectedBarangay);
            }

            // 3. Sort by Date
            const sortOrder = sortDateSelect.value;
            filteredRequests.sort((a, b) => {
                const dateA = new Date(a.submitted_at);
                const dateB = new Date(b.submitted_at);
                if (sortOrder === 'newest') {
                    return dateB - dateA;
                } else {
                    return dateA - dateB;
                }
            });

            currentRequests = filteredRequests;
            renderTable(currentRequests);
        }

        // Event listeners for dropdowns
        filterStatusSelect.addEventListener('change', applyFiltersAndSort);
        filterBarangaySelect.addEventListener('change', applyFiltersAndSort);
        sortDateSelect.addEventListener('change', applyFiltersAndSort);
        searchInput.addEventListener('input', applyFiltersAndSort);

        // Initial render on page load
        document.addEventListener('DOMContentLoaded', () => {
            populateBarangayFilter();
            applyFiltersAndSort();

            tableBody.addEventListener('click', function(event) {
                const target = event.target;
                if (target.classList.contains('view-member-btn')) {
                    event.preventDefault();
                    const name = target.dataset.name;
                    const relationship = target.dataset.relationship;
                    const birthdate = target.dataset.birthdate;

                    let age = 'N/A';
                    if (birthdate && birthdate !== 'null') {
                        const birthDateObj = new Date(birthdate);
                        const today = new Date();
                        let calculatedAge = today.getFullYear() - birthDateObj.getFullYear();
                        const m = today.getMonth() - birthDateObj.getMonth();
                        if (m < 0 || (m === 0 && today.getDate() < birthDateObj.getDate())) {
                            calculatedAge--;
                        }
                        age = calculatedAge;
                    }

                    const modalContent = document.getElementById('member-details-content');
                    modalContent.innerHTML = `
                        <div class="flex justify-between"><strong class="font-medium text-gray-500">Name:</strong> <span class="text-gray-800 text-right">${name}</span></div>
                        <div class="flex justify-between"><strong class="font-medium text-gray-500">Relationship:</strong> <span class="text-gray-800 text-right">${relationship}</span></div>
                        <div class="flex justify-between"><strong class="font-medium text-gray-500">Birthdate:</strong> <span class="text-gray-800 text-right">${birthdate && birthdate !== 'null' ? new Date(birthdate).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) : 'N/A'}</span></div>
                        <div class="flex justify-between"><strong class="font-medium text-gray-500">Age:</strong> <span class="text-gray-800 text-right">${age}</span></div>
                    `;

                    document.getElementById('member-details-modal').classList.remove('hidden');
                }
            });

            // Member Details Modal Logic
            const memberModal = document.getElementById('member-details-modal');
            const closeMemberModalBtn = document.getElementById('close-member-modal-btn');

            if(closeMemberModalBtn) {
                closeMemberModalBtn.addEventListener('click', () => {
                    memberModal.classList.add('hidden');
                });
            }

            if(memberModal) {
                memberModal.addEventListener('click', (e) => {
                    if (e.target === memberModal) {
                        memberModal.classList.add('hidden');
                    }
                });
            }
        });
    </script>

</body>
</html>
