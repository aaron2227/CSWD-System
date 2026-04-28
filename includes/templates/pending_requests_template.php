<?php
// This is a reusable template for pending request pages.
// Before including this file, you must define a $requests_config array.
// Example configuration:
// $requests_config = [
//     'program_type' => 'Medical',
//     'program_name' => 'Medical Assistance',
//     'page_title' => 'Medical - Pending Requests',
//     'page_header' => 'Pending Requests',
//     'sidebar_path' => '../../includes/medical/sidebar.php',
//     'status_query' => "('Pending', 'Submitted', 'Denied')",
//     'table_headers' => ['Beneficiary', 'Program', 'Barangay', 'Date Submitted', 'Attachments', 'Status', 'Action'],
//     'attachment_map' => [
//         'barangay_indigency_path' => 'Indigency',
//         'valid_id_path' => 'Valid ID',
//         'medical_certificate_path' => 'Med Cert',
//         'hospital_bill_path' => 'Hosp. Bill',
//     ],
//     'action_button_text' => 'Mark as Pending',
// ];

// --- Configuration ---
$program_type = $requests_config['program_type'] ?? 'Unknown';
$program_name = $requests_config['program_name'] ?? 'Assistance';
$page_title = $requests_config['page_title'] ?? 'Pending Requests';
$page_header = $requests_config['page_header'] ?? 'Pending Requests';
$sidebar_path = $requests_config['sidebar_path'] ?? '';
$status_query = $requests_config['status_query'] ?? "('Pending', 'Submitted')";
$table_headers = $requests_config['table_headers'] ?? ['Beneficiary', 'Program', 'Barangay', 'Date Submitted', 'Status', 'Action'];
$attachment_map = $requests_config['attachment_map'] ?? [];
$action_button_text = $requests_config['action_button_text'] ?? 'Update Status';

// --- Data Fetching ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

$pending_requests = [];
try {
    $sql = "
        SELECT a.assistance_id as id, m.first_name, m.last_name, m.mobile_number, a.medical_condition, b.barangay_name as barangay, a.request_date as submitted_at, a.status, a.remarks,
               a.barangay_indigency_path, a.valid_id_path, a.medical_certificate_path, a.hospital_bill_path
        FROM assistance a
        JOIN member m ON a.member_id = m.member_id
        JOIN family f ON m.family_id = f.family_id
        JOIN house h ON f.house_id = h.house_id
        JOIN barangay b ON h.barangay_id = b.barangay_id
        WHERE a.status IN {$status_query} AND a.type = :program_type
        ORDER BY a.request_date DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':program_type' => $program_type]);
    $pending_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("DB Error (Pending Requests Template): " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - CSWD</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; @apply bg-gray-100; }
        .status-pill { @apply inline-block px-3 py-1 text-xs font-semibold rounded-full uppercase; }
    </style>
</head>
<body class="flex min-h-screen text-gray-800">

    <?php if (file_exists($sidebar_path)) include_once $sidebar_path; ?>
   
    <!-- Main Content Area -->
    <div class="flex-1 overflow-y-auto">
        <?php include_once '../../includes/header.php'; ?>
           
        <div class="p-4 sm:p-6 lg:p-8">
            <div class="w-full max-w-7xl bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">
                <!-- Header and Action Buttons -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-gray-200 pb-4">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-4 sm:mb-0"><?php echo htmlspecialchars($page_header); ?></h1>
                    <div class="flex flex-col sm:flex-row items-center gap-4">
                        <div class="flex items-center space-x-2">
                            <label for="search-input" class="text-sm font-medium text-gray-700">Search</label>
                            <input type="text" id="search-input" placeholder="Search by name..." class="block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div class="flex items-center space-x-2">
                            <label for="filter-barangay" class="text-sm font-medium text-gray-700">Barangay</label>
                            <select id="filter-barangay" class="block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="all">All</option>
                            </select>
                        </div>
                        <div class="flex items-center space-x-2">
                            <label for="sort-date" class="text-sm font-medium text-gray-700">Sort</label>
                            <select id="sort-date" class="block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="newest">Newest</option>
                                <option value="oldest">Oldest</option>
                            </select>
                        </div>
                        <button id="action-btn" class="w-full sm:w-auto px-4 py-2 bg-blue-500 text-white font-medium rounded-md hover:bg-blue-600 shadow-sm">
                            <?php echo htmlspecialchars($action_button_text); ?>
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
                                <?php foreach ($table_headers as $header): ?>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <?php echo htmlspecialchars($header); ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody id="requests-table-body" class="bg-white divide-y divide-gray-200">
                            <!-- JS will render rows here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Attachment Preview Modal -->
        <div id="attachment-preview-modal" class="fixed inset-0 z-[60] flex items-center justify-center bg-gray-900 bg-opacity-75 transition-all duration-300 ease-in-out invisible opacity-0">
            <div class="bg-white p-4 rounded-xl shadow-lg w-full max-w-3xl max-h-[95vh] flex flex-col transform transition-all duration-300 ease-in-out scale-95">
                <div class="flex justify-between items-center pb-3 border-b border-gray-200">
                    <h3 id="attachment-modal-title" class="text-xl font-semibold text-gray-900">Attachment Preview</h3>
                    <button id="close-attachment-modal" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <div id="attachment-modal-content" class="mt-4 flex-grow flex items-center justify-center overflow-auto"></div>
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
                        <div><label class="block text-sm">Medical Condition</label><input type="text" name="medical-condition" class="w-full p-2 border rounded"></div>
                        <div><label class="block text-sm">Hospital Name</label><input type="text" name="hospital-name" class="w-full p-2 border rounded"></div>
                        <div><label class="block text-sm">Estimated Cost</label><input type="number" step="0.01" name="estimated-cost" class="w-full p-2 border rounded"></div>
                        <div class="md:col-span-2"><hr></div>
                        
                        <?php foreach ($attachment_map as $key => $label): ?>
                        <div>
                            <label class="block text-sm"><?php echo htmlspecialchars($label); ?> (Optional: Replace)</label>
                            <div id="edit-<?php echo str_replace('_', '-', $key); ?>-preview" class="mt-1"></div>
                            <input type="file" name="<?php echo str_replace('_path', '-file', $key); ?>" id="edit-<?php echo str_replace('_', '-', $key); ?>-file" class="w-full p-1 border rounded text-sm" accept="image/*,.pdf">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" id="cancel-edit-btn" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const config = {
                programName: '<?php echo addslashes($program_name); ?>',
                attachmentMap: <?php echo json_encode($attachment_map); ?>
            };
            const initialRequests = <?php echo json_encode($pending_requests); ?>;
            let currentRequests = [...initialRequests];

            const tableBody = document.getElementById('requests-table-body');
            const filterBarangaySelect = document.getElementById('filter-barangay');
            const sortDateSelect = document.getElementById('sort-date');
            const searchInput = document.getElementById('search-input');
            const actionButton = document.getElementById('action-btn');

            function renderTable(requests) {
                tableBody.innerHTML = '';
                if (requests.length === 0) {
                    tableBody.innerHTML = `<tr><td colspan="${tableBody.parentElement.querySelector('thead tr').children.length}" class="text-center py-10 text-gray-500">No requests found.</td></tr>`;
                    return;
                }

                requests.forEach(request => {
                    const row = document.createElement('tr');
                    let statusPillClass = 'bg-gray-100 text-gray-800';
                    if (request.status === 'Submitted') statusPillClass = 'bg-yellow-100 text-yellow-800';
                    else if (request.status === 'Pending') statusPillClass = 'bg-blue-100 text-blue-800';
                    else if (request.status === 'Denied') statusPillClass = 'bg-red-100 text-red-800';

                    let attachmentsHtml = '';
                    for (const [key, label] of Object.entries(config.attachmentMap)) {
                        if (request[key]) {
                            const path = request[key].replace('../../', '../../');
                            attachmentsHtml += `<button class="attachment-preview-btn hover:underline" data-path="${path}" data-label="${label}">${label}</button><br>`;
                        }
                    }

                    row.innerHTML = `
                        <td class="p-4">
                            <input type="checkbox" data-id="${request.id}" class="row-checkbox h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" ${request.status === 'Pending' ? 'disabled' : ''}>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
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
                            <div class="font-medium text-gray-900">${config.programName}</div>
                            <div class="text-gray-500 text-sm">${request.medical_condition || ''}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${request.barangay}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${new Date(request.submitted_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">${attachmentsHtml || 'None'}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="status-pill ${statusPillClass}">${request.status}</span>
                            ${request.status === 'Denied' && request.remarks ? `<div class="text-xs text-gray-500 mt-1 max-w-xs whitespace-normal">Reason: ${request.remarks}</div>` : ''}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <button class="edit-btn text-indigo-600 hover:text-indigo-900" data-id="${request.id}">Edit</button>
                            <button class="delete-btn text-red-600 hover:text-red-900 ml-4" data-id="${request.id}">Delete</button>
                        </td>
                    `;
                    tableBody.appendChild(row);
                });
            }

            function updateActionButtonState() {
                const selectedIds = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.dataset.id);
                const hasAlreadyPending = selectedIds.some(id => initialRequests.find(req => req.id == id)?.status === 'Pending');
                actionButton.disabled = selectedIds.length === 0 || hasAlreadyPending;
                actionButton.classList.toggle('opacity-50', actionButton.disabled);
                actionButton.classList.toggle('cursor-not-allowed', actionButton.disabled);
            }

            function populateBarangayFilter() {
                const barangays = [...new Set(initialRequests.map(req => req.barangay))].sort();
                barangays.forEach(b => {
                    filterBarangaySelect.innerHTML += `<option value="${b}">${b}</option>`;
                });
            }

            function applyFiltersAndSort() {
                let filtered = [...initialRequests];
                const searchTerm = searchInput.value.toLowerCase();
                const selectedBarangay = filterBarangaySelect.value;
                const sortOrder = sortDateSelect.value;

                if (searchTerm) {
                    filtered = filtered.filter(req => `${req.first_name} ${req.last_name}`.toLowerCase().includes(searchTerm));
                }
                if (selectedBarangay !== 'all') {
                    filtered = filtered.filter(req => req.barangay === selectedBarangay);
                }
                filtered.sort((a, b) => {
                    const dateA = new Date(a.submitted_at);
                    const dateB = new Date(b.submitted_at);
                    return sortOrder === 'newest' ? dateB - dateA : dateA - dateB;
                });

                currentRequests = filtered;
                renderTable(currentRequests);
            }

            filterBarangaySelect.addEventListener('change', applyFiltersAndSort);
            sortDateSelect.addEventListener('change', applyFiltersAndSort);
            searchInput.addEventListener('input', applyFiltersAndSort);

            actionButton.addEventListener('click', () => {
                const selectedIds = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.dataset.id);
                if (selectedIds.length === 0) {
                    Swal.fire('No Selection', 'Please select at least one request.', 'info');
                    return;
                }

                fetch('../actions/update_registration_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids: selectedIds, status: 'Pending' })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Success!', data.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                }).catch(() => Swal.fire('Error!', 'An unexpected network error occurred.', 'error'));
            });

            tableBody.addEventListener('click', function(event) {
                const target = event.target;
                const id = target.dataset.id;

                if (target.classList.contains('row-checkbox')) {
                    updateActionButtonState();
                } else if (target.classList.contains('delete-btn')) {
                    Swal.fire({
                        title: 'Are you sure?', text: "You won't be able to revert this!", icon: 'warning',
                        showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, delete it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('../actions/delete_registration.php', {
                                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: id })
                            }).then(res => res.json()).then(data => {
                                if (data.success) {
                                    Swal.fire('Deleted!', data.message, 'success');
                                    initialRequests = initialRequests.filter(req => req.id != id);
                                    applyFiltersAndSort();
                                } else {
                                    Swal.fire('Error!', data.message, 'error');
                                }
                            });
                        }
                    });
                } else if (target.classList.contains('edit-btn')) {
                    openEditModal(id);
                } else if (target.classList.contains('attachment-preview-btn')) {
                    openAttachmentModal(target.dataset.path, target.dataset.label);
                }
            });

            const selectAllCheckbox = document.querySelector('#select-all-header input[type="checkbox"]');
            selectAllCheckbox.addEventListener('change', (event) => {
                document.querySelectorAll('.row-checkbox:not(:disabled)').forEach(cb => cb.checked = event.target.checked);
                updateActionButtonState();
            });

            // --- Modal Logic ---
            const attachmentModal = document.getElementById('attachment-preview-modal');
            const closeAttachmentModalBtn = document.getElementById('close-attachment-modal');
            const editModal = document.getElementById('edit-modal');
            const editForm = document.getElementById('edit-registration-form');
            const cancelEditBtn = document.getElementById('cancel-edit-btn');

            function openAttachmentModal(path, label) {
                const modalTitle = document.getElementById('attachment-modal-title');
                const modalContent = document.getElementById('attachment-modal-content');
                modalTitle.textContent = label;
                modalContent.innerHTML = path.toLowerCase().endsWith('.pdf')
                    ? `<iframe src="${path}" class="w-full h-full" style="height: 80vh;" frameborder="0"></iframe>`
                    : `<img src="${path}" class="max-w-full max-h-full object-contain">`;
                attachmentModal.classList.remove('invisible', 'opacity-0');
                attachmentModal.querySelector('div > div').classList.add('scale-100');
            }

            function closeAttachmentModal() {
                attachmentModal.classList.add('invisible', 'opacity-0');
                attachmentModal.querySelector('div > div').classList.remove('scale-100');
            }

            closeAttachmentModalBtn.addEventListener('click', closeAttachmentModal);
            attachmentModal.addEventListener('click', (e) => e.target === attachmentModal && closeAttachmentModal());

            function openEditModal(id) {
                fetch(`../actions/get_registration_details.php?id=${id}`)
                    .then(res => res.json())
                    .then(response => {
                        if (response.success) {
                            const data = response.data;
                            const form = document.getElementById('edit-registration-form');
                            form.querySelector('[name="registration_id"]').value = data.assistance_id;
                            form.querySelector('[name="first-name"]').value = data.first_name;
                            form.querySelector('[name="last-name"]').value = data.last_name;
                            form.querySelector('[name="mobile-number"]').value = data.mobile_number;
                            form.querySelector('[name="barangay"]').value = data.barangay;
                            form.querySelector('[name="program-type"]').value = data.type;
                            form.querySelector('[name="medical-condition"]').value = data.medical_condition;
                            form.querySelector('[name="hospital-name"]').value = data.hospital_name;
                            form.querySelector('[name="estimated-cost"]').value = data.estimated_cost;

                            const createPreview = (path) => {
                                if (!path) return '<span class="text-xs text-gray-500">No file.</span>';
                                const fullPath = path.replace('../../', '../../');
                                const filename = path.split(/[\\/]/).pop().substring(14);
                                return `<a href="${fullPath}" target="_blank" class="text-blue-600 hover:underline text-sm">${filename}</a>`;
                            };

                            for (const key of Object.keys(config.attachmentMap)) {
                                const previewEl = document.getElementById(`edit-${key.replace(/_/g, '-')}-preview`);
                                if (previewEl) previewEl.innerHTML = createPreview(data[key]);
                            }

                            editModal.classList.remove('hidden');
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    });
            }

            cancelEditBtn.addEventListener('click', () => editModal.classList.add('hidden'));
            editModal.addEventListener('click', (e) => e.target === editModal && editModal.classList.add('hidden'));

            editForm.addEventListener('submit', function(event) {
                event.preventDefault();
                const formData = new FormData(this);
                const submitButton = this.querySelector('button[type="submit"]');
                submitButton.disabled = true;
                submitButton.textContent = 'Saving...';

                fetch('../actions/update_registration.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    })
                    .catch(() => Swal.fire('Error!', 'An unexpected error occurred.', 'error'))
                    .finally(() => {
                        submitButton.disabled = false;
                        submitButton.textContent = 'Save Changes';
                    });
            });

            // --- Initial Page Setup ---
            populateBarangayFilter();
            applyFiltersAndSort();
            updateActionButtonState();
        });
    </script>
</body>
</html>
