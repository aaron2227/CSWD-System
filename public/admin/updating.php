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
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            @apply bg-gray-100;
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
<body class="flex min-h-screen text-gray-800">
    
    <?php
        include_once '../../includes/admin/sidebar.php';   
    ?>  

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col">
          <?php
            require_once '../../config.php';

            $barangays = [];
            try {
                // Fetch all barangays for the dropdown
                $barangay_stmt = $pdo->query("SELECT barangay_id, barangay_name FROM barangay ORDER BY barangay_name ASC");
                $barangays = $barangay_stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Updating page DB Error: " . $e->getMessage());
            }

            $recent_activities = [];
            try {
                // Fetch recent activities (e.g., new assistance requests)
                $activity_stmt = $pdo->query("SELECT 
                        al.activity_type, al.description, al.created_at, u.username 
                    FROM activity_log al
                    LEFT JOIN users u ON al.user_id = u.id
                    ORDER BY al.created_at DESC 
                    LIMIT 5
                ");
                $recent_activities = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Updating page Activity Log DB Error: " . $e->getMessage());
                // Check if the error is because the table doesn't exist
                if (strpos($e->getMessage(), "Table 'cswd.activity_log' doesn't exist") !== false) {
                    $activity_log_error = "The 'activity_log' table is missing. Please run the following SQL command in your database to create it: <br><pre class='mt-2 p-2 bg-gray-200 text-gray-700 rounded text-xs'>CREATE TABLE `activity_log` (`log_id` int(11) NOT NULL AUTO_INCREMENT, `user_id` int(11) DEFAULT NULL, `activity_type` varchar(50) NOT NULL, `description` text NOT NULL, `related_id` int(11) DEFAULT NULL, `created_at` timestamp NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (`log_id`)) ENGINE=InnoDB;</pre>";
                } else {
                    $activity_log_error = "An error occurred while fetching recent activities.";
                }
            }

            include_once '../../includes/header.php';
        ?>
        <!-- Family Mapping Content -->
        <div class="p-4 md:p-8">
             <!-- Status Management Content -->
         <!-- Updating Content -->
        <div id="updating-content" class="content-section ">
            <h2 class="text-xl font-semibold mb-4">Modifying/Registration</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- New Registration Card -->
                <div class="bg-white rounded-xl shadow-lg p-6 flex flex-col items-center justify-center">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">New Registration</h3>
                    <p class="text-sm text-gray-500 mb-4">Register new beneficiaries</p>
                    <button id="register-new-btn" class="w-2/3 bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300 ease-in-out shadow-sm">
                        Register New
                    </button>
                </div>
                <!-- Modify Existing Records Card -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Modify Existing Records</h3>
                    <div class="space-y-4">
                        <div>
                            <label for="search-record" class="block text-sm font-medium text-gray-700">Search by Name or ID</label>
                            <input id="search-record" type="text" placeholder="Rico Adorno Dulay" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm">
                        </div>
                        <button id="search-modify-btn" class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300 ease-in-out shadow-sm">
                            Search & Modify
                        </button>
                    </div>

                    <!-- Search Results Container -->
                    <div id="search-results-container" class="mt-6 hidden">
                        <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-2">Search Results</h4>
                        <ul id="search-results-list" class="divide-y divide-gray-200">
                            <!-- Results will be injected here -->
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Recent Activities Section -->
            <div class="mt-8 bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 border-b pb-4 mb-4">Recent System Activities</h3>
                <ul class="space-y-4">
                    <?php if (isset($activity_log_error)): ?>
                        <li class="text-center text-red-600 bg-red-50 p-4 rounded-lg"><?php echo $activity_log_error; ?></li>
                    <?php elseif (empty($recent_activities)): ?>
                        <li class="text-center text-gray-500 py-4">No recent activities found.</li>
                    <?php else: ?>
                        <?php foreach ($recent_activities as $activity):
                            $status_class = '';
                            $status_icon = '';
                            switch ($activity['activity_type']) {
                                case 'Register Family':
                                    $status_class = 'bg-green-100 text-green-600';
                                    $status_icon = '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />';
                                    break;
                                case 'Update Member':
                                    $status_class = 'bg-red-100 text-red-600';
                                    $status_icon = '<path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.5L14.732 3.732z" />';
                                    break;
                                default:
                                    $status_class = 'bg-yellow-100 text-yellow-600';
                                    $status_icon = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />';
                                    break;
                            }
                        ?>
                        <li class="flex items-start space-x-3">
                            <div class="p-2 rounded-full <?php echo $status_class; ?>"><svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><?php echo $status_icon; ?></svg></div>
                            <div>
                                <p class="text-gray-900 font-medium"><?php echo htmlspecialchars($activity['description']); ?></p>
                                <span class="text-xs text-gray-500">
                                    By <?php echo htmlspecialchars($activity['username'] ?? 'System'); ?> on <?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?>
                                </span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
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
                    <div>
                        <label for="barangay" class="block text-sm">Barangay</label>
                        <select name="barangay" id="barangay" class="w-full p-2 border rounded bg-white">
                            <?php foreach ($barangays as $b): ?>
                                <option value="<?php echo htmlspecialchars($b['barangay_name']); ?>" data-id="<?php echo htmlspecialchars($b['barangay_id']); ?>"><?php echo htmlspecialchars($b['barangay_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p id="barangay-edit-notice" class="text-xs text-red-600 mt-1 hidden">Only the Head of Family can change the barangay.</p>
                    </div>
                    <div>
                        <label for="house-number" class="block text-sm">House Number</label>
                        <input type="text" name="house-number" id="house-number" class="w-full p-2 border rounded bg-white">
                        <p id="house-number-edit-notice" class="text-xs text-red-600 mt-1 hidden">Only the Head of Family can change the house number.</p>
                    </div>
                    <div class="md:col-span-2"><hr></div>
                    <p class="md:col-span-2 text-sm text-gray-600">Note: This form only allows updating basic member information. More complex changes require different procedures.</p>
                </div>
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" id="cancel-edit-btn" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add New Family Modal -->
    <div id="register-new-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-4xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-2xl font-bold text-gray-900">Register New Family</h3>
                <button id="close-register-modal-btn" class="text-gray-500 hover:text-gray-800 text-3xl">&times;</button>
            </div>
            <div class="mt-4">
                <form id="registration-form" class="space-y-6">
                    <!-- Personal Information Section -->
                    <div class="space-y-4">
                        <h2 class="text-lg font-medium text-gray-800">Head of Family - Personal Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="reg-first-name" class="block text-sm font-medium text-gray-700">First Name</label>
                                <input type="text" name="first-name" id="reg-first-name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="reg-last-name" class="block text-sm font-medium text-gray-700">Last Name</label>
                                <input type="text" name="last-name" id="reg-last-name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="reg-mobile-number" class="block text-sm font-medium text-gray-700">Mobile Number</label>
                                <input type="tel" name="mobile-number" id="reg-mobile-number" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="reg-barangay_id" class="block text-sm font-medium text-gray-700">Barangay</label>
                                <select name="barangay_id" id="reg-barangay_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                                    <option value="" disabled selected>Select a Barangay</option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <option value="<?php echo htmlspecialchars($barangay['barangay_id']); ?>"><?php echo htmlspecialchars($barangay['barangay_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label for="reg-house-number" class="block text-sm font-medium text-gray-700">House Number / Street</label>
                                <input type="text" name="house-number" id="reg-house-number" required placeholder="e.g., 123 or P-1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                        </div>
                    </div>

                    <!-- Family Members Section -->
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <h2 class="text-lg font-medium text-gray-800">Family Members</h2>
                            <button type="button" id="add-family-member-btn" class="px-4 py-2 bg-purple-600 text-white font-medium rounded-md hover:bg-purple-700 transition-colors duration-200 shadow-sm">
                                Add Member
                            </button>
                        </div>
                        <div id="family-members-container" class="space-y-4 max-h-64 overflow-y-auto pr-2">
                            <!-- Dynamic rows will be inserted here -->
                        </div>
                    </div>

                    <!-- Documents Section -->
                    <div class="bg-purple-50 rounded-lg p-6 space-y-6 border border-purple-200">
                        <h2 class="text-lg font-medium text-purple-800">Required Documents</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Barangay Indigency <span class="text-red-500">*</span></label>
                                <input type="file" name="barangay-indigency-file" id="reg-barangay-indigency-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200" accept="image/*,.pdf">
                                <div id="reg-indigency-preview-container" class="mt-2"></div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valid ID <span class="text-red-500">*</span></label>
                                <input type="file" name="valid-id-file" id="reg-valid-id-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200" accept="image/*,.pdf">
                                <div id="reg-valid-id-preview-container" class="mt-2"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end pt-4 border-t">
                        <button type="submit" class="w-full sm:w-auto px-6 py-3 bg-purple-600 text-white font-semibold rounded-md shadow-lg hover:bg-purple-700 transition-colors duration-200">
                            Register Family
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Preview Family Modal -->
    <div id="preview-family-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-2xl font-bold text-gray-900">Preview Family Registration</h3>
            </div>
            <div id="preview-content" class="mt-4 space-y-6 text-sm">
                <!-- Head of Family Info -->
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h4 class="font-semibold text-gray-800 mb-2">Head of Family</h4>
                    <div class="grid grid-cols-2 gap-x-4 gap-y-1">
                        <div class="text-gray-500">Name:</div><div id="preview-head-name" class="font-medium text-gray-900"></div>
                        <div class="text-gray-500">Mobile:</div><div id="preview-head-mobile" class="font-medium text-gray-900"></div>
                        <div class="text-gray-500">Address:</div><div id="preview-head-address" class="font-medium text-gray-900"></div>
                    </div>
                </div>
                <!-- Family Members Info -->
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h4 class="font-semibold text-gray-800 mb-2">Family Members</h4>
                    <ul id="preview-members-list" class="space-y-1 list-disc list-inside text-gray-700">
                        <!-- Member items will be injected here -->
                    </ul>
                </div>
                <!-- Attachments Info -->
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h4 class="font-semibold text-gray-800 mb-2">Attachments</h4>
                    <div class="grid grid-cols-2 gap-x-4 gap-y-1">
                        <div>
                            <div class="text-gray-500">Barangay Indigency:</div>
                            <div id="preview-indigency-file" class="mt-2"></div>
                        </div>
                        <div>
                            <div class="text-gray-500">Valid ID:</div>
                            <div id="preview-valid-id-file" class="mt-2"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" id="back-to-edit-btn" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Back to Edit</button>
                <button type="button" id="confirm-save-btn" class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700">Confirm & Save</button>
            </div>
        </div>
    </div>


        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchBtn = document.getElementById('search-modify-btn');
            const searchInput = document.getElementById('search-record');
            const resultsContainer = document.getElementById('search-results-container');
            const resultsList = document.getElementById('search-results-list');
            const editModal = document.getElementById('edit-modal');
            const editForm = document.getElementById('edit-registration-form');
            const cancelEditBtn = document.getElementById('cancel-edit-btn');
            const hiddenIdInput = editForm.querySelector('input[name="registration_id"]');

            searchBtn.addEventListener('click', performSearch);
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });

            function performSearch() {
                const query = searchInput.value.trim();
                if (query.length < 2) {
                    Swal.fire('Search Error', 'Please enter at least 2 characters to search.', 'error');
                    return;
                }

                fetch(`../actions/search_member_details.php?query=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(response => {
                        resultsList.innerHTML = '';
                        if (response.success && response.data.length > 0) {
                            response.data.forEach(member => {
                                const li = document.createElement('li');
                                li.className = 'py-3 flex justify-between items-center';
                                li.innerHTML = `
                                    <div>
                                        <p class="text-sm font-medium text-gray-800">${member.first_name} ${member.last_name} (ID: ${member.member_id})</p>
                                        <p class="text-xs text-gray-500">${member.family_name} - ${member.barangay_name}</p>
                                    </div>
                                    <button class="edit-btn text-sm bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full hover:bg-indigo-200" data-id="${member.member_id}">Edit</button>
                                `;
                                resultsList.appendChild(li);
                            });
                            resultsContainer.classList.remove('hidden');
                        } else {
                            resultsList.innerHTML = '<li class="py-3 text-center text-gray-500">No records found.</li>';
                            resultsContainer.classList.remove('hidden');
                        }
                    })
                    .catch(err => {
                        Swal.fire('Error', 'An error occurred while searching.', 'error');
                        console.error(err);
                    });
            }

            document.getElementById('register-new-btn').addEventListener('click', () => {
                // Open the new registration modal
                document.getElementById('register-new-modal').classList.remove('hidden');
            });
        });

        // --- Modal and Edit Logic ---
        const editModal = document.getElementById('edit-modal');
        const editForm = document.getElementById('edit-registration-form');
        const cancelEditBtn = document.getElementById('cancel-edit-btn');
        const resultsList = document.getElementById('search-results-list');

        // Use event delegation for dynamically created edit buttons
        resultsList.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('edit-btn')) {
                const memberId = e.target.dataset.id;
                openEditModal(memberId);
            }
        });

        function openEditModal(memberId) {
            // Fetch the full details for the selected member
            fetch(`../actions/search_member_details.php?query=${memberId}`)
                .then(res => res.json())
                .then(response => {
                    if (response.success && response.data.length > 0) {
                        const member = response.data[0];
                        const barangaySelect = editForm.querySelector('select[name="barangay"]');
                        const houseNumberInput = editForm.querySelector('input[name="house-number"]');
                        const barangayNotice = document.getElementById('barangay-edit-notice');
                        const houseNumberNotice = document.getElementById('house-number-edit-notice');

                        // Populate the modal form
                        editForm.querySelector('input[name="registration_id"]').value = member.member_id;
                        editForm.querySelector('input[name="first-name"]').value = member.first_name;
                        editForm.querySelector('input[name="last-name"]').value = member.last_name;
                        editForm.querySelector('input[name="mobile-number"]').value = member.mobile_number;
                        houseNumberInput.value = member.house_number;
                        barangaySelect.value = member.barangay_name;

                        // Conditionally enable/disable barangay editing
                        if (member.relationship_to_head === 'Head') {
                            barangaySelect.disabled = false;
                            houseNumberInput.disabled = false;
                            barangayNotice.classList.add('hidden');
                            houseNumberNotice.classList.add('hidden');
                        } else {
                            barangaySelect.disabled = true;
                            houseNumberInput.disabled = true;
                            barangayNotice.classList.remove('hidden');
                            houseNumberNotice.classList.remove('hidden');
                        }
                        
                        // Show the modal
                        editModal.classList.remove('hidden');
                    } else {
                        Swal.fire('Error', 'Could not retrieve member details.', 'error');
                    }
                })
                .catch(err => Swal.fire('Error', 'An error occurred while fetching details.', 'error'));
        }

        function closeEditModal() {
            editModal.classList.add('hidden');
            editForm.reset();
        }

        cancelEditBtn.addEventListener('click', closeEditModal);
        editModal.addEventListener('click', (e) => {
            if (e.target === editModal) {
                closeEditModal();
            }
        });

        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(editForm);
            const submitButton = editForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = 'Saving...';

            fetch('../actions/update_member_details.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(response => {
                if (response.success) {
                    Swal.fire('Success!', response.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error!', response.message, 'error');
                }
            })
            .catch(err => {
                console.error('Update Error:', err);
                Swal.fire('Error!', 'An unexpected network error occurred.', 'error');
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.textContent = 'Save Changes';
            });
        });

        // --- New Registration Modal Logic ---
        const registerModal = document.getElementById('register-new-modal');
        const closeRegisterModalBtn = document.getElementById('close-register-modal-btn');
        const registrationForm = document.getElementById('registration-form');
        const addMemberBtn = document.getElementById('add-family-member-btn');
        const membersContainer = document.getElementById('family-members-container');
        const previewModal = document.getElementById('preview-family-modal');
        const backToEditBtn = document.getElementById('back-to-edit-btn');
        const confirmSaveBtn = document.getElementById('confirm-save-btn');
        let currentFormData = null;
        let memberCount = 0;

        closeRegisterModalBtn.addEventListener('click', () => registerModal.classList.add('hidden'));
        registerModal.addEventListener('click', (e) => {
            if (e.target === registerModal) registerModal.classList.add('hidden');
        });

        addMemberBtn.addEventListener('click', () => {
            memberCount++;
            const memberRow = document.createElement('div');
            memberRow.className = 'p-4 border rounded-lg grid grid-cols-1 md:grid-cols-4 gap-4 items-end relative';
            memberRow.innerHTML = `
                <div class="md:col-span-2">
                    <label for="member-name-${memberCount}" class="block text-sm font-medium text-gray-700">Full Name</label>
                    <input type="text" name="family_members[${memberCount}][name]" id="member-name-${memberCount}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                </div>
                <div>
                    <label for="member-relationship-${memberCount}" class="block text-sm font-medium text-gray-700">Relationship</label>
                    <select name="family_members[${memberCount}][relationship]" id="member-relationship-${memberCount}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                        <option>Spouse</option><option>Son</option><option>Daughter</option><option>Parent</option><option>Sibling</option><option>Other</option>
                    </select>
                </div>
                <div>
                    <label for="member-birthdate-${memberCount}" class="block text-sm font-medium text-gray-700">Birthdate</label>
                    <input type="date" name="family_members[${memberCount}][birthdate]" id="member-birthdate-${memberCount}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                </div>
                <button type="button" class="remove-member-btn absolute -top-2 -right-2 h-6 w-6 bg-red-500 text-white rounded-full flex items-center justify-center hover:bg-red-600">&times;</button>
            `;
            membersContainer.appendChild(memberRow);
        });

        membersContainer.addEventListener('click', (event) => {
            if (event.target.classList.contains('remove-member-btn')) {
                event.target.closest('.p-4.border').remove();
            }
        });

        registrationForm.addEventListener('submit', function(event) {
            event.preventDefault();
            if (!this.checkValidity()) {
                Swal.fire('Incomplete Form', 'Please fill out all required fields.', 'warning');
                return;
            }

            currentFormData = new FormData(this);

            // Populate preview modal
            const barangaySelect = document.getElementById('reg-barangay_id');
            const selectedBarangayName = barangaySelect.options[barangaySelect.selectedIndex].text;

            document.getElementById('preview-head-name').textContent = `${currentFormData.get('first-name')} ${currentFormData.get('last-name')}`;
            document.getElementById('preview-head-mobile').textContent = currentFormData.get('mobile-number');
            document.getElementById('preview-head-address').textContent = `${currentFormData.get('house-number')}, ${selectedBarangayName}`;

            const membersList = document.getElementById('preview-members-list');
            membersList.innerHTML = '';
            const memberRows = membersContainer.querySelectorAll('.p-4.border');
            if (memberRows.length > 0) {
                memberRows.forEach(row => {
                    const name = row.querySelector('input[name*="[name]"]').value;
                    const relationship = row.querySelector('select[name*="[relationship]"]').value;
                    const birthdate = row.querySelector('input[name*="[birthdate]"]').value;
                    const li = document.createElement('li');
                    li.textContent = `${name} (${relationship}) - Born ${new Date(birthdate).toLocaleDateString()}`;
                    membersList.appendChild(li);
                });
            } else {
                membersList.innerHTML = '<li>No additional members added.</li>';
            }

            const indigencyPreview = document.getElementById('reg-indigency-preview-container').innerHTML;
            const validIdPreview = document.getElementById('reg-valid-id-preview-container').innerHTML;
            document.getElementById('preview-indigency-file').innerHTML = indigencyPreview || '<span class="text-gray-500">No file selected</span>';
            document.getElementById('preview-valid-id-file').innerHTML = validIdPreview || '<span class="text-gray-500">No file selected</span>';

            // Show preview modal
            registerModal.classList.add('hidden');
            previewModal.classList.remove('hidden');
        });

        // --- Preview Modal Logic ---
        backToEditBtn.addEventListener('click', () => {
            previewModal.classList.add('hidden');
            registerModal.classList.remove('hidden');
        });

        confirmSaveBtn.addEventListener('click', () => {
            if (!currentFormData) return;

            confirmSaveBtn.disabled = true;
            confirmSaveBtn.textContent = 'Saving...';

            currentFormData.append('action', 'register_family');
            currentFormData.append('program_type', 'Family');

            fetch('../actions/submit_registration.php', { method: 'POST', body: currentFormData })
            .then(response => response.json()).then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success').then(() => {
                        previewModal.classList.add('hidden');
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Submission Error:', error);
                Swal.fire('Error!', 'An unexpected network error occurred.', 'error');
            })
            .finally(() => {
                confirmSaveBtn.disabled = false;
                confirmSaveBtn.textContent = 'Confirm & Save';
            });
        });

        // --- File Preview Logic for New Registration Modal ---
        function handleFilePreview(inputId, containerId) {
            const input = document.getElementById(inputId);
            const container = document.getElementById(containerId);
            if (!input || !container) return;
            input.addEventListener('change', function() {
                container.innerHTML = ''; // Clear previous preview
                const file = this.files[0];
                if (file) {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            container.innerHTML = `<img src="${e.target.result}" class="max-h-32 rounded-lg border shadow-sm">`;
                        }
                        reader.readAsDataURL(file);
                    } else {
                        container.innerHTML = `<div class="p-2 bg-gray-200 rounded-md text-sm text-gray-700">${file.name}</div>`;
                    }
                }
            });
        }
        handleFilePreview('reg-barangay-indigency-file', 'reg-indigency-preview-container');
        handleFilePreview('reg-valid-id-file', 'reg-valid-id-preview-container');
    </script>
</body>
</html>
