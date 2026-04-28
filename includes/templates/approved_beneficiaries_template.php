<?php
// This is a reusable template for the "Approved Beneficiaries" page.
// Before including this file, you must define a $approved_config array.
// Example configuration:
// $approved_config = [
//     'program_type' => 'Medical',
//     'program_name' => 'Medical Assistance',
//     'page_title' => 'Medical - Approved Beneficiaries',
//     'page_header' => 'Approved Medical Beneficiaries',
//     'sidebar_path' => '../../includes/medical/sidebar.php',
//     'theme_color' => 'blue', // TailwindCSS color name (e.g., 'blue', 'red', 'green')
// ];

// --- Configuration ---
$program_type = $approved_config['program_type'] ?? 'Unknown';
$program_name = $approved_config['program_name'] ?? 'Assistance';
$page_title = $approved_config['page_title'] ?? 'Approved Beneficiaries';
$page_header = $approved_config['page_header'] ?? 'Approved Beneficiaries';
$sidebar_path = $approved_config['sidebar_path'] ?? '';
$theme_color = $approved_config['theme_color'] ?? 'gray';

// --- Data Fetching ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config.php';

$approved_requests = [];
$total_approved = 0;
$total_released = 0;

try {
    $stmt = $pdo->prepare("
        SELECT a.assistance_id as id, m.first_name, m.last_name, m.mobile_number, a.medical_condition, b.barangay_name as barangay, a.approval_date, a.status 
        FROM assistance a
        JOIN member m ON a.member_id = m.member_id
        JOIN family f ON m.family_id = f.family_id
        JOIN house h ON f.house_id = h.house_id
        JOIN barangay b ON h.barangay_id = b.barangay_id
        WHERE a.status IN ('Approved', 'Released') AND a.type = :program_type ORDER BY a.approval_date DESC");
    $stmt->execute([':program_type' => $program_type]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($results as $row) {
        $approved_requests[] = $row;
        if ($row['status'] === 'Approved') {
            $total_approved++;
        } elseif ($row['status'] === 'Released') {
            $total_released++;
        }
    }
} catch (PDOException $e) {
    error_log("DB Error (Approved Beneficiaries): " . $e->getMessage());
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; @apply bg-gray-100; }
        .status-pill { @apply inline-block px-3 py-1 text-xs font-semibold rounded-full uppercase; }

        /* Responsive table styles */
        @media (max-width: 767px) {
            #approved-table-body tr {
                @apply block mb-4 border rounded-lg p-4 shadow;
            }
            #approved-table-body td {
                @apply block text-right border-b py-2;
                position: relative;
                padding-left: 50%;
            }
            #approved-table-body td:before {
                content: attr(data-label);
                position: absolute;
                left: 0.5rem;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                text-align: left;
                font-weight: bold;
                @apply text-gray-600;
            }
            #approved-table-body td:last-child { border-bottom: none; }
        }
    </style>
</head>
<body class="flex min-h-screen text-gray-800">
    <?php if (file_exists($sidebar_path)) include_once $sidebar_path; ?>
   
    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col">
        <?php include_once '../../includes/header.php'; ?>

        <div class="p-4 sm:p-6 lg:p-8">
            <!-- Header and Summary Cards -->
            <div class="border-b border-gray-200 pb-4 space-y-4">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($page_header); ?></h1>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div class="bg-<?php echo $theme_color; ?>-100 rounded-lg p-6 flex justify-between items-center shadow-md">
                        <div>
                            <div class="text-gray-600 text-sm font-medium">Total Approved</div>
                            <div id="total-approved-count" class="text-3xl font-bold text-<?php echo $theme_color; ?>-800"><?php echo $total_approved + $total_released; ?></div>
                        </div>
                        <div class="h-8 w-8 rounded-full bg-<?php echo $theme_color; ?>-300 flex items-center justify-center text-<?php echo $theme_color; ?>-800">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>
                        </div>
                    </div>
                    <div class="bg-yellow-100 rounded-lg p-6 flex justify-between items-center shadow-md">
                        <div>
                            <div class="text-gray-600 text-sm font-medium">Pending Release</div>
                            <div id="pending-release-count" class="text-3xl font-bold text-yellow-800"><?php echo $total_approved; ?></div>
                        </div>
                        <div class="h-8 w-8 rounded-full bg-yellow-300 flex items-center justify-center text-yellow-800">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6"><path fill-rule="evenodd" d="M9.401 3.003c1.155-2.23 4.017-2.23 5.173 0L19.75 11.25a3 3 0 01-2.625 4.5H6.876a3 3 0 01-2.625-4.5l4.651-8.247z" clip-rule="evenodd" /></svg>
                        </div>
                    </div>
                    <div class="bg-green-100 rounded-lg p-6 flex justify-between items-center shadow-md">
                        <div>
                            <div class="text-gray-600 text-sm font-medium">Released</div>
                            <div id="released-count" class="text-3xl font-bold text-green-800"><?php echo $total_released; ?></div>
                        </div>
                        <div class="h-8 w-8 rounded-full bg-green-300 flex items-center justify-center text-green-800">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Filters and Actions -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between py-4">
                <div class="flex flex-col sm:flex-row items-center gap-4 mb-4 sm:mb-0">
                    <div class="flex items-center space-x-2">
                        <label for="search-input" class="text-sm font-medium text-gray-700">Search</label>
                        <input type="text" id="search-input" placeholder="Search by name..." class="block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex items-center space-x-2">
                        <label for="filter-status" class="text-sm font-medium text-gray-700">Status</label>
                        <select id="filter-status" class="block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="all">All</option>
                            <option value="Approved">Approved</option>
                            <option value="Released">Released</option>
                        </select>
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
                </div>
                <button id="bulk-release-btn" class="w-full sm:w-auto px-4 py-2 bg-<?php echo $theme_color; ?>-600 text-white font-medium rounded-md hover:bg-<?php echo $theme_color; ?>-700 shadow-sm">
                    Bulk Release
                </button>
            </div>

            <!-- Table Section -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 hidden md:table-header-group" id="select-all-header">
                        <tr>
                            <th scope="col" class="p-4"><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"></th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Beneficiary</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Program</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barangay</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Approved</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Progress</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody id="approved-table-body" class="bg-white divide-y divide-gray-200"></tbody>
                </table>
            </div>
        </div>

        <!-- Hidden Claim Stub for PDF Generation -->
        <div id="claim-stub-container" class="hidden fixed top-0 left-0">
            <div id="claim-stub-content" class="bg-white p-8" style="width: 8.5in; font-family: 'Times New Roman', serif;">
                <div class="text-center mb-6">
                    <h1 class="text-2xl font-bold">CITY SOCIAL WELFARE AND DEVELOPMENT</h1>
                    <p class="text-sm">Claim Stub</p>
                </div>
                <div class="flex justify-between mb-8 text-sm">
                    <div>
                        <p><strong>Beneficiary:</strong> <span id="stub-beneficiary-name"></span></p>
                        <p><strong>Barangay:</strong> <span id="stub-barangay"></span></p>
                    </div>
                    <div>
                        <p><strong>Date Released:</strong> <span id="stub-release-date"></span></p>
                        <p><strong>Control No:</strong> <span id="stub-control-no"></span></p>
                    </div>
                </div>
                <div class="mb-8">
                    <table class="w-full border-collapse border border-black text-sm">
                        <thead><tr class="bg-gray-200"><th class="border border-black p-2 text-left">Program</th><th class="border border-black p-2 text-right">Amount</th></tr></thead>
                        <tbody><tr><td class="border border-black p-2" id="stub-program-name"></td><td class="border border-black p-2 text-right" id="stub-amount"></td></tr></tbody>
                    </table>
                </div>
                <div class="mt-24 pt-4 border-t-2 border-dashed border-black text-center text-sm">
                    <p class="font-semibold">Received By (Signature over Printed Name)</p>
                </div>
            </div>
        </div>

        <!-- Receipt Preview Modal -->
        <div id="receipt-preview-modal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 flex items-center justify-center p-4 z-50">
            <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-lg">
                <div class="flex justify-between items-center mb-4 border-b pb-3">
                    <h3 class="text-xl font-bold text-gray-800">Receipt Preview</h3>
                    <button id="close-receipt-preview-modal" class="text-gray-500 hover:text-gray-800 text-3xl">&times;</button>
                </div>

                <div class="space-y-4 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Beneficiary:</span>
                        <span id="modal-receipt-beneficiary" class="font-semibold text-gray-800"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Program:</span>
                        <span id="modal-receipt-program" class="font-semibold text-gray-800"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Amount:</span>
                        <span id="modal-receipt-amount" class="font-bold text-lg text-green-600"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Date Released:</span>
                        <span id="modal-receipt-date" class="font-semibold text-gray-800"></span>
                    </div>
                </div>

                <div class="mt-8 flex justify-end space-x-4">
                    <button id="print-receipt-btn" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700">Print Receipt</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const config = {
                programType: '<?php echo addslashes($program_type); ?>',
                programName: '<?php echo addslashes($program_name); ?>',
                themeColor: '<?php echo addslashes($theme_color); ?>'
            };
            const initialRequests = <?php echo json_encode($approved_requests); ?>;
            let currentRequests = [...initialRequests];

            const tableBody = document.getElementById('approved-table-body');
            const bulkReleaseBtn = document.getElementById('bulk-release-btn');
            const filterStatusSelect = document.getElementById('filter-status');
            const filterBarangaySelect = document.getElementById('filter-barangay');
            const sortDateSelect = document.getElementById('sort-date');
            const searchInput = document.getElementById('search-input');
            const receiptPreviewModal = document.getElementById('receipt-preview-modal');
            const closeReceiptPreviewModalBtn = document.getElementById('close-receipt-preview-modal');

            function renderTable(requests) {
                tableBody.innerHTML = '';
                if (requests.length === 0) {
                    tableBody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-gray-500">No approved beneficiaries found.</td></tr>`;
                    return;
                }

                requests.forEach(request => {
                    const row = document.createElement('tr');
                    let statusBgClass = 'bg-gray-100';
                    let statusTextClass = 'text-gray-800';
                    if (request.status === 'Approved') {
                        statusBgClass = 'bg-yellow-100';
                        statusTextClass = 'text-yellow-800';
                    } else if (request.status === 'Released') {
                        statusBgClass = 'bg-blue-100';
                        statusTextClass = 'text-blue-800';
                    }

                    const progress = request.status === 'Released' ? 100 : 50;
                    const progressColor = progress === 100 ? `bg-${config.themeColor}-500` : 'bg-yellow-500';

                    let actionButton;
                    if (request.status === 'Approved') {
                        actionButton = `<button class="release-btn text-white bg-${config.themeColor}-500 hover:bg-${config.themeColor}-600 px-3 py-1 rounded-full text-xs" data-id="${request.id}">Release</button>`;
                    } else {
                        actionButton = `<button class="view-receipt-btn text-white bg-green-500 hover:bg-green-600 px-3 py-1 rounded-full text-xs" data-id="${request.id}">View Receipt</button>`;
                    }

                    row.innerHTML = `
                        <td class="p-4" data-label="Select">
                            <input type="checkbox" data-id="${request.id}" class="row-checkbox h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" ${request.status !== 'Approved' ? 'disabled' : ''}>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap" data-label="Beneficiary">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10 bg-indigo-200 rounded-full flex items-center justify-center text-indigo-700 font-bold text-sm">
                                    ${request.first_name[0]}${request.last_name[0]}
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900 text-right md:text-left">${request.first_name} ${request.last_name}</div>
                                    <div class="text-sm text-gray-500 text-right md:text-left">${request.mobile_number}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" data-label="Program">
                            <div class="font-medium text-gray-900">${config.programName}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" data-label="Barangay">${request.barangay}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" data-label="Date Approved">${new Date(request.approval_date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</td>
                        <td class="px-6 py-4 whitespace-nowrap" data-label="Status">
                            <span class="status-pill ${statusBgClass} ${statusTextClass}">${request.status}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" data-label="Progress">
                            <div class="flex items-center">
                                <div class="w-24 h-2 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full ${progressColor} rounded-full" style="width: ${progress}%;"></div>
                                </div>
                                <span class="ml-2 text-gray-800">${progress}%</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right md:text-center text-sm font-medium" data-label="Action">${actionButton}</td>
                    `;
                    tableBody.appendChild(row);
                });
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
                const selectedStatus = filterStatusSelect.value;
                const selectedBarangay = filterBarangaySelect.value;
                const sortOrder = sortDateSelect.value;

                if (searchTerm) {
                    filtered = filtered.filter(req => `${req.first_name} ${req.last_name}`.toLowerCase().includes(searchTerm));
                }
                if (selectedStatus !== 'all') {
                    filtered = filtered.filter(req => req.status === selectedStatus);
                }
                if (selectedBarangay !== 'all') {
                    filtered = filtered.filter(req => req.barangay === selectedBarangay);
                }
                filtered.sort((a, b) => {
                    const dateA = new Date(a.approval_date);
                    const dateB = new Date(b.approval_date);
                    return sortOrder === 'newest' ? dateB - dateA : dateA - dateB;
                });

                currentRequests = filtered;
                renderTable(currentRequests);
            }

            filterStatusSelect.addEventListener('change', applyFiltersAndSort);
            filterBarangaySelect.addEventListener('change', applyFiltersAndSort);
            sortDateSelect.addEventListener('change', applyFiltersAndSort);
            searchInput.addEventListener('input', applyFiltersAndSort);

            function generateClaimStub(id) {
                fetch(`../actions/get_program_details.php?id=${id}&program_type=${config.programType}`)
                    .then(res => res.json())
                    .then(response => {
                        if (response.success) {
                            const details = response.data;
                            document.getElementById('stub-beneficiary-name').textContent = `${details.first_name} ${details.last_name}`;
                            document.getElementById('stub-barangay').textContent = details.barangay;
                            document.getElementById('stub-release-date').textContent = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
                            document.getElementById('stub-control-no').textContent = `CSWD-${details.id.toString().padStart(5, '0')}`;
                            document.getElementById('stub-program-name').textContent = config.programName;
                            document.getElementById('stub-amount').textContent = `₱${parseFloat(details.amount_approved || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

                            const { jsPDF } = window.jspdf;
                            const stubContent = document.getElementById('claim-stub-content');
                            const stubContainer = document.getElementById('claim-stub-container');
                            stubContainer.classList.remove('hidden');

                            html2canvas(stubContent, { scale: 2 }).then(canvas => {
                                const imgData = canvas.toDataURL('image/png');
                                const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a5' });
                                const pdfWidth = pdf.internal.pageSize.getWidth();
                                const pdfHeight = pdf.internal.pageSize.getHeight();
                                const contentWidth = pdfWidth - 20;
                                const contentHeight = (canvas.height * contentWidth) / canvas.width;
                                const x = 10;
                                const y = (pdfHeight - contentHeight) / 2;
                                pdf.addImage(imgData, 'PNG', x, y, contentWidth, contentHeight);
                                pdf.save(`ClaimStub-${details.last_name}-${details.id}.pdf`);
                            }).finally(() => {
                                stubContainer.classList.add('hidden');
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error!', 'Could not fetch details to generate claim stub.', 'error').then(() => location.reload());
                        }
                    }).catch(() => Swal.fire('Error!', 'An unexpected network error occurred.', 'error').then(() => location.reload()));
            }

            function handleRelease(ids) {
                if (!ids || ids.length === 0) {
                    Swal.fire('No Selection', 'Please select at least one "Approved" request to release.', 'info');
                    return;
                }

                Swal.fire({
                    title: `Release Assistance?`,
                    text: `You are about to mark ${ids.length} request(s) as "Released". This action cannot be undone.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, release it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('../actions/update_registration_status.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ ids: ids, status: 'Released' })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Success!', text: data.message, icon: 'success',
                                    showCancelButton: true, confirmButtonText: 'Print Claim Stub', cancelButtonText: 'Done'
                                }).then((printResult) => {
                                    if (printResult.isConfirmed) {
                                        generateClaimStub(ids[0]);
                                    } else {
                                        location.reload();
                                    }
                                });
                            } else {
                                Swal.fire('Error!', data.message, 'error');
                            }
                        }).catch(() => Swal.fire('Error!', 'An unexpected network error occurred.', 'error'));
                    }
                });
            }

            tableBody.addEventListener('click', function(event) {
                if (event.target.classList.contains('release-btn')) {
                    handleRelease([event.target.dataset.id]);
                } else if (event.target.classList.contains('view-receipt-btn')) { 
                    const assistanceId = event.target.dataset.id;
                    openReceiptPreviewModal(assistanceId);
                }
            });

            function openReceiptPreviewModal(id) {
                fetch(`../actions/get_program_details.php?id=${id}&program_type=${config.programType}`)
                    .then(res => res.json())
                    .then(response => {
                        if (response.success) {
                            const details = response.data;
                            document.getElementById('modal-receipt-beneficiary').textContent = `${details.first_name} ${details.last_name}`;
                            document.getElementById('modal-receipt-program').textContent = config.programName;
                            document.getElementById('modal-receipt-amount').textContent = `₱${parseFloat(details.amount_approved || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
                            document.getElementById('modal-receipt-date').textContent = new Date(details.released_date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });

                            const printBtn = document.getElementById('print-receipt-btn');
                            // Clone and replace the button to remove old event listeners
                            const newPrintBtn = printBtn.cloneNode(true);
                            printBtn.parentNode.replaceChild(newPrintBtn, printBtn);
                            
                            newPrintBtn.addEventListener('click', () => {
                                generateClaimStub(id);
                                receiptPreviewModal.classList.add('hidden');
                            });

                            receiptPreviewModal.classList.remove('hidden');
                        } else {
                            Swal.fire('Error!', 'Could not fetch receipt details.', 'error');
                        }
                    }).catch(() => Swal.fire('Error!', 'An unexpected network error occurred.', 'error'));
            }

            closeReceiptPreviewModalBtn.addEventListener('click', () => receiptPreviewModal.classList.add('hidden'));
            receiptPreviewModal.addEventListener('click', (e) => {
                if (e.target === receiptPreviewModal) {
                    receiptPreviewModal.classList.add('hidden');
                }
            });

            bulkReleaseBtn.addEventListener('click', () => {
                const selectedIds = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.dataset.id);
                handleRelease(selectedIds);
            });

            const selectAllCheckbox = document.querySelector('#select-all-header input[type="checkbox"]');
            selectAllCheckbox.addEventListener('change', (event) => {
                document.querySelectorAll('.row-checkbox:not(:disabled)').forEach(cb => cb.checked = event.target.checked);
            });

            populateBarangayFilter();
            applyFiltersAndSort();
        });
    </script>
</body>
</html>
