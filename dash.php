<?php session_start(); ?>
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
    
    <?php
        include_once 'includes/pwd/sidebar.php';
    ?>

    <!-- Main Content Area -->
    <main class="flex-1 overflow-y-auto">
        <!-- Top Navigation -->
        <header class="bg-white shadow-sm p-4 sticky top-0 z-10 flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <!-- Hamburger menu for mobile -->
                <button id="hamburger-btn" class="hamburger-menu p-2 rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-sky-500">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div class="text-xl font-bold text-gray-800">CSWD Management System</div>
            </div>
            <div class="flex items-center space-x-4">
                <button class="p-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg focus:outline-none focus:ring-2 focus:ring-inset focus:ring-sky-500">
                    <i class="fas fa-bell text-lg"></i>
                </button>
                <button class="p-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800 rounded-lg focus:outline-none focus:ring-2 focus:ring-inset focus:ring-sky-500">
                    <i class="fas fa-user-circle text-lg"></i>
                </button>
            </div>
        </header>

        <!-- Page Content -->
        <?php
            require_once 'config.php'; // Establishes $pdo connection

              // Fetch pending registrations from the database
            $pending_requests = [];
            try {
                // Assuming you want to show all pending requests for an admin/superadmin view.
                // If this is for a specific user, you would add: "WHERE user_id = :user_id AND status = 'Pending'"
                $stmt = $pdo->prepare("
                    SELECT id, first_name, last_name, mobile_number, medical_condition, barangay, submitted_at, status, 
                           barangay_indigency_path, valid_id_path, medical_certificate_path, hospital_bill_path 
                    FROM medical_registrations WHERE status = 'Pending' AND program_type = 'PWD' ORDER BY submitted_at DESC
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
        ?>
        <div class="p-4 sm:p-6 lg:p-8">
            <div class="w-full max-w-7xl mx-auto bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">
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
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Action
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
    </main>
    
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
    <script>
        document.getElementById('menu-btn').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
            // Close the sidebar when clicking outside on mobile
            if (sidebar.classList.contains('open')) {
                document.addEventListener('click', closeMenuOutside);
            } else {
                document.removeEventListener('click', closeMenuOutside);
            }
        });

        function closeMenuOutside(event) {
            const sidebar = document.getElementById('sidebar');
            const menuBtn = document.getElementById('menu-btn');
            if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
                sidebar.classList.remove('open');
                document.removeEventListener('click', closeMenuOutside);
            }
        }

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
                tableBody.innerHTML = `<tr><td colspan="9" class="text-center py-10 text-gray-500">No pending registrations found.</td></tr>`;
                return;
            }
            requests.forEach(request => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td data-label="Select" class="p-4">
                        <input type="checkbox" data-id="${request.id}" class="row-checkbox h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </td>
                    <td data-label="Beneficiary" class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 h-10 w-10 bg-indigo-200 rounded-full flex items-center justify-center text-indigo-700 font-bold text-sm">
                                ${request.first_name[0]}${request.last_name[0]}
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-medium text-gray-900 text-left">${request.first_name} ${request.last_name}</div>
                                <div class="text-sm text-gray-500 text-left">${request.mobile_number}</div>
                            </div>
                        </div>
                    </td>
                    <td data-label="Program" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <div class="font-medium text-gray-900 text-right">${request.program_type} Assistance</div>
                        <div class="text-gray-500 text-sm text-right">${request.medical_condition || ''}</div>
                    </td>
                    <td data-label="Barangay" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${request.barangay}</td>
                    <td data-label="Date Submitted" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(request.submitted_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</td>
                    <td data-label="Attachments" class="px-6 py-4 whitespace-nowrap text-sm text-blue-600 text-right">
                        ${request.barangay_indigency_path ? `<a href="${request.barangay_indigency_path.replace('../../', '../../')}" target="_blank" class="hover:underline">Indigency</a><br>` : ''}
                        ${request.valid_id_path ? `<a href="${request.valid_id_path.replace('../../', '../../')}" target="_blank" class="hover:underline">Valid ID</a><br>` : ''}
                        ${request.medical_certificate_path ? `<a href="${request.medical_certificate_path.replace('../../', '../../')}" target="_blank" class="hover:underline">Med Cert</a><br>` : ''}
                        ${request.hospital_bill_path ? `<a href="${request.hospital_bill_path.replace('../../', '../../')}" target="_blank" class="hover:underline">Hospital Bill</a>` : ''}
                    </td>
                    <td data-label="Status" class="px-6 py-4 whitespace-nowrap">
                        <span class="status-pill bg-yellow-100 text-yellow-800">
                            ${request.status}
                        </span>
                    </td>
                    <td data-label="Action" class="px-6 py-4 whitespace-nowrap text-sm font-medium text-right">
                        <button class="edit-btn text-indigo-600 hover:text-indigo-900" data-id="${request.id}">Edit</button>
                        <button class="delete-btn text-red-600 hover:text-red-900 ml-4" data-id="${request.id}">Delete</button>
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

        // Event listener for Edit and Delete buttons
        tableBody.addEventListener('click', function(event) {
            const target = event.target;
            const id = target.dataset.id;

            if (target.classList.contains('delete-btn')) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('../actions/delete_registration.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: id })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Deleted!', data.message, 'success');
                                const index = initialRequests.findIndex(req => req.id == id);
                                if (index > -1) initialRequests.splice(index, 1);
                                applyFiltersAndSort(); // Re-render the table
                            } else {
                                Swal.fire('Error!', data.message, 'error');
                            }
                        });
                    }
                });
            } else if (target.classList.contains('edit-btn')) {
              fetch(`../actions/get_registration_details.php?id=${id}`)
                    .then(res => res.json())
                    .then(response => {
                        if (response.success) {
                            const data = response.data;
                            // Populate the edit modal form
                            const form = document.getElementById('edit-registration-form');
                            form.querySelector('[name="registration_id"]').value = data.id;
                            form.querySelector('[name="first-name"]').value = data.first_name;
                            form.querySelector('[name="last-name"]').value = data.last_name;
                            form.querySelector('[name="mobile-number"]').value = data.mobile_number;
                            form.querySelector('[name="barangay"]').value = data.barangay;
                            form.querySelector('[name="program-type"]').value = data.program_type;
                            form.querySelector('[name="medical-condition"]').value = data.medical_condition;
                            form.querySelector('[name="hospital-name"]').value = data.hospital_name;
                            form.querySelector('[name="estimated-cost"]').value = data.estimated_cost;

                            // Display current filenames
                            const getFileName = (path) => path ? `Current: ${path.split('-').pop()}` : 'No file uploaded';
                            form.querySelector('[name="barangay-indigency-file"]').nextElementSibling.textContent = getFileName(data.barangay_indigency_path);
                            form.querySelector('[name="valid-id-file"]').nextElementSibling.textContent = getFileName(data.valid_id_path);
                            form.querySelector('[name="medical-certificate-file"]').nextElementSibling.textContent = getFileName(data.medical_certificate_path);
                            form.querySelector('[name="hospital-bill-file"]').nextElementSibling.textContent = getFileName(data.hospital_bill_path);

                            // Show the modal
                            document.getElementById('edit-modal').classList.remove('hidden');
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    });
                }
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
         // Edit Modal Logic
        const editModal = document.getElementById('edit-modal');
        const editForm = document.getElementById('edit-registration-form');

        // Close modal
        document.getElementById('cancel-edit-btn').addEventListener('click', () => {
            editModal.classList.add('hidden');
        });
        editModal.addEventListener('click', (e) => {
            if (e.target === editModal) {
                editModal.classList.add('hidden');
            }
        });

        // Handle form submission
        editForm.addEventListener('submit', function(event) {
            event.preventDefault();
            const formData = new FormData(this);
            const submitButton = this.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = 'Saving...';

            fetch('../actions/update_registration.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success').then(() => {
                        location.reload(); // Reload to see changes
                    });
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Update Error:', error);
                Swal.fire('Error!', 'An unexpected error occurred.', 'error');
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.textContent = 'Save Changes';
            });
        });
    </script>
</body>
</html>
