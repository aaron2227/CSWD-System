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

    <!-- Mobile Menu Button -->
    <div class="md:hidden p-4">
        <button id="menu-btn" class="text-gray-500 hover:text-gray-700 focus:outline-none">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7" />
            </svg>
        </button>
    </div>

    <?php
        include_once '../../includes/user/sidebar.php';   
    ?>
   
    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col">
         <?php
            require_once '../../config.php'; // Establishes $pdo connection

            // Fetch pending registrations from the database
            $pending_requests = [];
            try {
                // Assuming you want to show all pending requests for an admin/superadmin view.
                // If this is for a specific user, you would add: "WHERE user_id = :user_id AND status = 'Pending'"
                $stmt = $pdo->prepare("
                    SELECT id, first_name, last_name, mobile_number, medical_condition, barangay, submitted_at, status, 
                           barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path 
                    FROM medical_registrations WHERE status = 'Pending'
                ");
                $stmt->execute();
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($results as $row) {
                    $pending_requests[] = $row;
                }
            } catch (PDOException $e) {
                // Handle DB error, maybe log it and show an error message
                error_log("DB Error: " . $e->getMessage());
            }
            include_once '../../includes/user/header.php';
        ?>
           
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8">
         <div class="min-h-screen flex flex-col items-center p-4 sm:p-6 lg:p-8">
        <div class="w-full max-w-7xl bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">

            <!-- Header and Action Buttons -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-gray-200 pb-4">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-4 sm:mb-0">Pending Requests</h1>
                <div class="flex flex-col sm:flex-row items-center gap-4">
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
                    <!-- Mark as Approved Button -->
                    <button id="approve-btn" class="w-full sm:w-auto px-4 py-2 bg-blue-500 text-white font-medium rounded-md hover:bg-blue-600 transition-colors duration-200 shadow-sm">
                        Mark as Approved
                    </button>
                </div>
            </div>

            <!-- Table Section -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="p-4" id="select-all-header">
                                <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Beneficiary
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Program
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Barangay
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date Submitted
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Attachments
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Status
                            </th>
                        </tr>
                    </thead>
                    <tbody id="requests-table-body" class="bg-white divide-y divide-gray-200">
                        <!-- Table rows will be rendered here by JavaScript -->
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <script>
        // SweetAlert for notifications
        const Swal = window.Swal; // Assuming SweetAlert is loaded globally or you can import it
        // Load data from PHP
        const initialRequests = <?php echo json_encode($pending_requests); ?>;

        let currentRequests = [...initialRequests];

        const tableBody = document.getElementById('requests-table-body');
        const filterBarangaySelect = document.getElementById('filter-barangay');
        const sortDateSelect = document.getElementById('sort-date');
        const approveButton = document.getElementById('approve-btn');

        // Function to render the table rows
        function renderTable(requests) {
            tableBody.innerHTML = ''; // Clear existing rows
            if (requests.length === 0) {
                tableBody.innerHTML = `<tr><td colspan="7" class="text-center py-10 text-gray-500">No pending registrations found.</td></tr>`;
                return;
            }
            requests.forEach(request => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td class="p-4">
                        <input type="checkbox" data-id="${request.id}" class="row-checkbox h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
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
                        <div class="font-medium text-gray-900">Medical Assistance</div>
                        <div class="text-gray-500 text-sm">${request.medical_condition}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${request.barangay}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(request.submitted_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                        ${request.barangay_indigency_path ? `<a href="${request.barangay_indigency_path.replace('../../', '../../')}" target="_blank" class="hover:underline">Indigency</a><br>` : ''}
                        ${request.valid_id_path ? `<a href="${request.valid_id_path.replace('../../', '../../')}" target="_blank" class="hover:underline">Valid ID</a><br>` : ''}
                        ${request.medical_certificate_path ? `<a href="${request.medical_certificate_path.replace('../../', '../../')}" target="_blank" class="hover:underline">Med Cert</a><br>` : ''}
                        ${request.hospital_bill_path ? `<a href="${request.hospital_bill_path.replace('../../', '../../')}" target="_blank" class="hover:underline">Hospital Bill</a>` : ''}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="status-pill bg-yellow-100 text-yellow-800">
                            ${request.status}
                        </span>
                    </td>
                `;
                tableBody.appendChild(row);
            });
        }

        // Function to populate the barangay filter dropdown
        function populateBarangayFilter() {
            const barangays = [...new Set(initialRequests.map(request => request.barangay))];
            barangays.sort(); // Sort alphabetically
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

            // 1. Filter by Barangay
            const selectedBarangay = filterBarangaySelect.value;
            if (selectedBarangay !== 'all') {
                filteredRequests = filteredRequests.filter(request => request.barangay === selectedBarangay);
            }

            // 2. Sort by Date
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
        filterBarangaySelect.addEventListener('change', applyFiltersAndSort);
        sortDateSelect.addEventListener('change', applyFiltersAndSort);

        // Event listener for the "Mark as Approved" button
        approveButton.addEventListener('click', () => {
            const checkedCheckboxes = document.querySelectorAll('.row-checkbox:checked');
            const selectedIds = Array.from(checkedCheckboxes).map(cb => cb.dataset.id);

            if (selectedIds.length === 0) {
                alert('Please select at least one registration to approve.');
                return;
            }

            // Send IDs to the backend to update status
            fetch('../actions/update_registration_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: selectedIds, status: 'Approved' })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // alert(data.message);
                    // Remove the approved rows from the local state and re-render
                    selectedIds.forEach(id => {
                        const index = initialRequests.findIndex(req => req.id == id);
                        if (index > -1) {
                            initialRequests.splice(index, 1);
                        }
                    });
                    applyFiltersAndSort(); // Re-render the table
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An unexpected error occurred.');
            });
        });

        // Logic for the "select all" checkbox
        const selectAllCheckbox = document.querySelector('#select-all-header input[type="checkbox"]');
        selectAllCheckbox.addEventListener('change', (event) => {
            const isChecked = event.target.checked;
            const rowCheckboxes = document.querySelectorAll('.row-checkbox');
            rowCheckboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
        });

        // Initial render on page load
        document.addEventListener('DOMContentLoaded', () => {
            populateBarangayFilter();
            applyFiltersAndSort();
        });
    </script>
    <!-- It's good practice to include external scripts at the end of the body -->
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
