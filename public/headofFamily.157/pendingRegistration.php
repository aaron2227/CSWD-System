<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSWD Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            // session_start();
            require_once '../../config.php'; // Establishes $pdo connection

            // Fetch pending registrations from the database
            $pending_requests = [];
            try {
                // Fetch pending registrations for the Head of Family program
                $stmt = $pdo->prepare("
                    SELECT a.assistance_id as id, m.first_name, m.last_name, m.mobile_number, b.barangay_name as barangay, a.request_date as submitted_at, a.status,
                        a.barangay_indigency_path, a.valid_id_path,
                        (SELECT GROUP_CONCAT(CONCAT_WS(':', mem.first_name, mem.relationship_to_head, mem.birthdate) SEPARATOR ';') FROM member mem WHERE mem.family_id = f.family_id) as family_members
                    FROM
                        assistance a
                    JOIN member m ON a.member_id = m.member_id
                    JOIN family f ON m.family_id = f.family_id
                    JOIN house h ON f.house_id = h.house_id
                    JOIN barangay b ON h.barangay_id = b.barangay_id
                    WHERE
                        a.status = 'Pending' AND a.type = 'Family'
                    ORDER BY a.request_date DESC
                ");
                $stmt->execute();
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($results as $row) {
                    $pending_requests[] = $row;
                }
            } catch (PDOException $e) {
                error_log("DB Error: " . $e->getMessage());
            }
            include_once '../../includes/header.php';
        ?>
           
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="w-full max-w-7xl bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">

            <!-- Header and Action Buttons -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-gray-200 pb-4">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-4 sm:mb-0">Pending Requests</h1>
                <div class="flex flex-col sm:flex-row items-center gap-4">
                    <!-- Search Input -->
                    <div class="flex items-center space-x-2">
                        <label for="search-input" class="text-sm font-medium text-gray-700">Search</label>
                        <input type="text" id="search-input" placeholder="Search by name..." class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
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
                                Members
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

      <!-- Edit Modal -->
    <div id="edit-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Edit Registration</h3>
            <form id="edit-registration-form" enctype="multipart/form-data">
                <input type="hidden" name="registration_id">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-sm">First Name</label><input type="text" name="first-name" class="w-full p-2 border rounded"></div>
                    <div><label class="block text-sm">Last Name</label><input type="text" name="last-name" class="w-full p-2 border rounded"></div>
                    <div><label class="block text-sm">Mobile Number</label><input type="text" name="mobile-number" class="w-full p-2 border rounded"></div>
                    <div><label class="block text-sm">Barangay</label><input type="text" name="barangay" class="w-full p-2 border rounded"></div>
                    <div><label class="block text-sm">Program Type</label><input type="text" name="program-type" class="w-full p-2 border rounded bg-gray-100" readonly></div>
                    <div class="md:col-span-2"><hr></div>
                    <div><label class="block text-sm">Barangay Indigency (Optional: Replace)</label><input type="file" name="barangay-indigency-file" class="w-full p-1 border rounded"><span class="current-file-name text-xs text-gray-500 mt-1 block"></span></div>
                    <div><label class="block text-sm">Valid ID (Optional: Replace)</label><input type="file" name="valid-id-file" class="w-full p-1 border rounded"><span class="current-file-name text-xs text-gray-500 mt-1 block"></span></div>
                </div>
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" id="cancel-edit-btn" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Save Changes</button>
                </div>
            </form>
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
        document.addEventListener('DOMContentLoaded', () => {
        // SweetAlert for notifications
        const Swal = window.Swal; // Assuming SweetAlert is loaded globally or you can import it
        // Load data from PHP
        const initialRequests = <?php echo json_encode($pending_requests); ?>;

        let currentRequests = [...initialRequests];

        const tableBody = document.getElementById('requests-table-body');
        const filterBarangaySelect = document.getElementById('filter-barangay');
        const sortDateSelect = document.getElementById('sort-date');
        const searchInput = document.getElementById('search-input');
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
                        <div class="font-medium text-gray-900">Head of Family Assistance</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        ${membersHtml}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${request.barangay}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(request.submitted_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                        ${request.barangay_indigency_path ? `<a href="${request.barangay_indigency_path}" target="_blank" class="hover:underline">Indigency</a><br>` : ''}
                        ${request.valid_id_path ? `<a href="${request.valid_id_path}" target="_blank" class="hover:underline">Valid ID</a>` : ''}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="status-pill bg-yellow-100 text-yellow-800">
                            ${request.status}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <button class="edit-btn text-indigo-600 hover:text-indigo-900" data-id="${request.id}">Edit</button>
                        <button class="delete-btn text-red-600 hover:text-red-900 ml-4" data-id="${request.id}">Delete</button>
                    </td>
                `;
                tableBody.appendChild(row);
            });
        }

         // Function to enable/disable the "Mark as Pending" button
        function updateApproveButtonState() {
            const checkedCheckboxes = document.querySelectorAll('.row-checkbox:checked');
            const selectedIds = Array.from(checkedCheckboxes).map(cb => cb.dataset.id);

            if (selectedIds.length === 0) {
                approveButton.disabled = true;
                approveButton.classList.add('opacity-50', 'cursor-not-allowed');
                return;
            }

            const hasPending = selectedIds.some(id => {
                const request = initialRequests.find(req => req.id == id);
                return request && request.status === 'Pending';
            });

            if (hasPending) {
                approveButton.disabled = true;
                approveButton.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                approveButton.disabled = false;
                approveButton.classList.remove('opacity-50', 'cursor-not-allowed');
            }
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

            // 0. Filter by Search
            const searchTerm = searchInput.value.toLowerCase();
            if (searchTerm) {
                filteredRequests = filteredRequests.filter(request => 
                    `${request.first_name} ${request.last_name}`.toLowerCase().includes(searchTerm)
                );
            }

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
        searchInput.addEventListener('input', applyFiltersAndSort);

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

            // Update button state if a checkbox was clicked
            if (target.classList.contains('row-checkbox')) {
                updateApproveButtonState();
            }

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

                            // Display current filenames
                            const getFileName = (path) => path ? `Current: ${path.split('-').pop()}` : 'No file uploaded';
                            form.querySelector('[name="barangay-indigency-file"]').nextElementSibling.textContent = getFileName(data.barangay_indigency_path);
                            form.querySelector('[name="valid-id-file"]').nextElementSibling.textContent = getFileName(data.valid_id_path);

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
             updateApproveButtonState();
        });

        // Initial render on page load
        populateBarangayFilter();
        applyFiltersAndSort();
        updateApproveButtonState();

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

        // Member Details Modal Logic
        const memberModal = document.getElementById('member-details-modal');
        const closeMemberModalBtn = document.getElementById('close-member-modal-btn');

        closeMemberModalBtn.addEventListener('click', () => {
            memberModal.classList.add('hidden');
        });

        memberModal.addEventListener('click', (e) => {
            if (e.target === memberModal) {
                memberModal.classList.add('hidden');
            }
        });
    });
    </script>
</body>
</html>
