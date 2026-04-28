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
        
    </style>
</head>
<body class="flex min-h-screen text-gray-800">

    <?php
        include_once '../../includes/headOfFamily/sidebar.php';   
    ?>
   
    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col">
         <?php
            require_once '../../config.php';
            include_once '../../includes/auto_cancel_requests.php';
            // include_once '../../includes/auto_cancel_requests.php'; // Removed auto-cancellation of requests

            // Fetch all registered families for the table
            $families = [];
            try {
                $stmt = $pdo->query("
                    SELECT 
                        f.family_id, f.family_name, f.head_member_id,
                        CONCAT(m.first_name, ' ', m.last_name) as head_of_family,
                        b.barangay_name,
                        h.house_number,
                        f.created_at,
                        f.barangay_indigency_path,
                        f.valid_id_path,
                        (SELECT COUNT(*) FROM member mem WHERE mem.family_id = f.family_id) as member_count,
                        (SELECT GROUP_CONCAT(CONCAT(mem.first_name, ' ', mem.last_name) SEPARATOR ', ') FROM member mem WHERE mem.family_id = f.family_id AND mem.member_id != f.head_member_id) as family_members_names,
                        la.status as latest_status,
                        la.request_date as latest_request_date,
                        lr.released_date as latest_released_date
                    FROM family f
                    LEFT JOIN member m ON f.head_member_id = m.member_id
                    LEFT JOIN house h ON f.house_id = h.house_id
                    LEFT JOIN barangay b ON h.barangay_id = b.barangay_id
                    LEFT JOIN (
                        SELECT family_id, MAX(request_date) as max_date FROM assistance WHERE type = 'Family' GROUP BY family_id
                    ) as latest_req ON f.family_id = latest_req.family_id
                    LEFT JOIN ( -- This subquery gets the latest released date for a family
                        SELECT family_id, MAX(released_date) as released_date 
                        FROM assistance 
                        WHERE type = 'Family' AND status = 'Released' 
                        GROUP BY family_id
                    ) as lr ON f.family_id = lr.family_id
                    LEFT JOIN assistance la ON la.family_id = f.family_id AND la.request_date = latest_req.max_date AND la.type = 'Family'
                    ORDER BY f.created_at DESC
                ");
                $families = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Could not fetch families: " . $e->getMessage());
            }

            // Fetch barangays for the modal form dropdown
            $barangays = [];
            try {
                $stmt = $pdo->query("SELECT barangay_id, barangay_name FROM barangay ORDER BY barangay_name");
                $barangays = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Could not fetch families: " . $e->getMessage());
            }

            // Fetch barangays for the modal form dropdown
            $barangays = [];
            try {
                $stmt = $pdo->query("SELECT barangay_id, barangay_name FROM barangay ORDER BY barangay_name");
                $barangays = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Could not fetch barangays: " . $e->getMessage());
            }
            include_once '../../includes/header.php';
        ?>
           
       

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            <div class="w-full max-w-5xl mx-auto bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">
                <!-- Header and Add Button -->
                <div class="flex justify-between items-center border-b border-gray-200 pb-4">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Registered Families</h1>
                    <button id="add-family-btn-main" class="px-6 py-2 bg-purple-600 text-white font-semibold rounded-md shadow-lg hover:bg-purple-700 transition-colors duration-200">
                        Add Family
                    </button>
                </div>

                <!-- Search Bar -->
                <div class="my-4">
                    <label for="family-search-input" class="block text-sm font-medium text-gray-700">Search Families</label>
                    <input type="text" id="family-search-input" placeholder="Search by family name or head of family..." class="mt-1 block w-full md:w-1/2 rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-purple-500 focus:ring-purple-500">
                </div>

                <!-- Families Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 table-fixed">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="w-1/12 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Family Name</th>
                                <th scope="col" class="w-1/12 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Head of Family</th>
                                <th scope="col" class="w-2/12 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Address</th>
                                <th scope="col" class="w-3/12 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Family Members</th>
                                <th scope="col" class="w-1/12 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Members</th>
                                <th scope="col" class="w-1/12 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Registered</th>
                                <th scope="col" class="w-1/12 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Documents</th>
                                <th scope="col" class="w-2/12 px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="families-table-body" class="bg-white divide-y divide-gray-200">
                            <?php if (empty($families)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">No families registered yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($families as $family): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 truncate"><?php echo htmlspecialchars($family['family_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800 truncate"><?php echo htmlspecialchars($family['head_of_family']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 truncate"><?php echo htmlspecialchars($family['house_number'] . ', ' . $family['barangay_name']); ?></td>
                                        <td class="px-6 py-4 text-sm text-gray-500 truncate"><?php echo htmlspecialchars($family['family_members_names'] ?: 'None'); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 truncate"><?php echo htmlspecialchars($family['member_count']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 truncate"><?php echo date('M d, Y', strtotime($family['created_at'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                                            <?php if ($family['barangay_indigency_path']): ?><a href="<?php echo htmlspecialchars($family['barangay_indigency_path']); ?>" target="_blank" class="hover:underline">Indigency</a><br><?php endif; ?>
                                            <?php if ($family['valid_id_path']): ?><a href="<?php echo htmlspecialchars($family['valid_id_path']); ?>" target="_blank" class="hover:underline">Valid ID</a><?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                            <?php
                                                $buttonHtml = '<button class="request-assistance-btn text-blue-600 hover:text-blue-900" data-family-id="'.$family['family_id'].'" data-head-id="'.$family['head_member_id'].'" data-family-name="'.htmlspecialchars($family['family_name']).'" data-head-name="'.htmlspecialchars($family['head_of_family']).'" data-barangay="'.htmlspecialchars($family['barangay_name']).'" data-house-number="'.htmlspecialchars($family['house_number']).'">Request</button>';
                                                $isEligible = true;
                                                
                                                // Priority 1: Check 2-month lockout
                                                if ($family['latest_released_date']) {
                                                    $lockoutEndDate = (new DateTime($family['latest_released_date']))->add(new DateInterval("P2M"));
                                                    if ($lockoutEndDate > new DateTime()) {
                                                        $isEligible = false;
                                                        $buttonHtml = '<span class="text-xs text-red-600 font-semibold" title="Ineligible until ' . $lockoutEndDate->format('F j, Y') . '">On Lockout</span>';
                                                    }
                                                }

                                                // Priority 2: Check 15-minute cooldown if not locked out
                                                if ($isEligible && $family['latest_request_date']) {
                                                    $timeSinceRequest = time() - strtotime($family['latest_request_date']);
                                                    $cooldownPeriod = 15 * 60;
                                                    if ($timeSinceRequest < $cooldownPeriod) {
                                                        $isEligible = false;
                                                        $remainingTime = $cooldownPeriod - $timeSinceRequest;
                                                        $minutes = floor($remainingTime / 60);
                                                        $seconds = $remainingTime % 60;
                                                        $buttonHtml = '<span class="text-xs text-yellow-600 font-semibold">Cooldown (' . sprintf('%02d:%02d', $minutes, $seconds) . ')</span>';
                                                    }
                                                }

                                                echo $buttonHtml;
                                            ?>
                                            <button class="update-family-btn text-indigo-600 hover:text-indigo-900" data-family-id="<?php echo $family['family_id']; ?>">Update</button>
                                            <button class="delete-family-btn text-red-600 hover:text-red-900" data-family-id="<?php echo $family['family_id']; ?>">Delete</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Family Modal -->
    <div id="add-family-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-4xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-2xl font-bold text-gray-900">Register New Family</h3>
                <button id="close-modal-btn" class="text-gray-500 hover:text-gray-800 text-3xl">&times;</button>
            </div>
            <div class="mt-4">
                <form id="registration-form" class="space-y-6">
                    <!-- Personal Information Section -->
                    <div class="space-y-4">
                        <h2 class="text-lg font-medium text-gray-800">Head of Family - Personal Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="first-name" class="block text-sm font-medium text-gray-700">First Name</label>
                                <input type="text" name="first-name" id="first-name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="last-name" class="block text-sm font-medium text-gray-700">Last Name</label>
                                <input type="text" name="last-name" id="last-name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="mobile-number" class="block text-sm font-medium text-gray-700">Mobile Number</label>
                                <input type="tel" name="mobile-number" id="mobile-number" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="barangay_id" class="block text-sm font-medium text-gray-700">Barangay</label>
                                <select name="barangay_id" id="barangay_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                                    <option value="" disabled selected>Select a Barangay</option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <option value="<?php echo htmlspecialchars($barangay['barangay_id']); ?>"><?php echo htmlspecialchars($barangay['barangay_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label for="house-number" class="block text-sm font-medium text-gray-700">House Number / Street</label>
                                <input type="text" name="house-number" id="house-number" required placeholder="e.g., 123 or P-1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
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
                                <input type="file" name="barangay-indigency-file" id="barangay-indigency-file-input" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200" accept="image/*,.pdf">
                                <div id="indigency-preview-container" class="mt-2">
                                    <!-- Preview will be shown here -->
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valid ID <span class="text-red-500">*</span></label>
                                <input type="file" name="valid-id-file" id="valid-id-file-input" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200" accept="image/*,.pdf">
                                <div id="valid-id-preview-container" class="mt-2">
                                    <!-- Preview will be shown here -->
                                </div>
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

    <!-- Update Family Modal -->
    <div id="update-family-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-4xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-2xl font-bold text-gray-900">Update Family Details</h3>
                <button id="close-update-modal-btn" class="text-gray-500 hover:text-gray-800 text-3xl">&times;</button>
            </div>
            <div class="mt-4">
                <form id="update-form" class="space-y-6">
                    <input type="hidden" name="family_id" id="update_family_id">
                    <!-- Personal Information Section -->
                    <div class="space-y-4">
                        <h2 class="text-lg font-medium text-gray-800">Head of Family - Personal Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="update-first-name" class="block text-sm font-medium text-gray-700">First Name</label>
                                <input type="text" name="first-name" id="update-first-name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="update-last-name" class="block text-sm font-medium text-gray-700">Last Name</label>
                                <input type="text" name="last-name" id="update-last-name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="update-mobile-number" class="block text-sm font-medium text-gray-700">Mobile Number</label>
                                <input type="tel" name="mobile-number" id="update-mobile-number" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                            </div>
                            <div>
                                <label for="update-barangay_id" class="block text-sm font-medium text-gray-700">Barangay</label>
                                <select name="barangay_id" id="update-barangay_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                                    <option value="" disabled>Select a Barangay</option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <option value="<?php echo htmlspecialchars($barangay['barangay_id']); ?>"><?php echo htmlspecialchars($barangay['barangay_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label for="update-house-number" class="block text-sm font-medium text-gray-700">House Number / Street</label>
                                <input type="text" name="house-number" id="update-house-number" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                            </div>
                        </div>
                    </div>

                    <!-- Family Members Section -->
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <h2 class="text-lg font-medium text-gray-800">Family Members</h2>
                            <button type="button" id="update-add-family-member-btn" class="px-4 py-2 bg-purple-600 text-white font-medium rounded-md hover:bg-purple-700">
                                Add Member
                            </button>
                        </div>
                        <div id="update-family-members-container" class="space-y-4 max-h-64 overflow-y-auto pr-2">
                            <!-- Dynamic rows will be inserted here -->
                        </div>
                    </div>

                    <!-- Documents Section -->
                    <div class="bg-purple-50 rounded-lg p-6 space-y-6 border border-purple-200">
                        <h2 class="text-lg font-medium text-purple-800">Update Documents (Optional)</h2>
                        <p class="text-xs text-gray-500">Only upload a file if you want to replace the existing one.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Barangay Indigency</label>
                                <div id="update-indigency-preview" class="mb-2"></div>
                                <input type="file" name="barangay-indigency-file" id="update-barangay-indigency-file" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200" accept="image/*,.pdf">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valid ID</label>
                                <div id="update-valid-id-preview" class="mb-2"></div>
                                <input type="file" name="valid-id-file" id="update-valid-id-file" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200" accept="image/*,.pdf">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t">
                        <button type="submit" class="w-full sm:w-auto px-6 py-3 bg-indigo-600 text-white font-semibold rounded-md shadow-lg hover:bg-indigo-700">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Request Assistance Modal -->
    <div id="request-assistance-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-lg shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-2xl font-bold text-gray-900">Request Assistance</h3>
                <button id="close-request-modal-btn" class="text-gray-500 hover:text-gray-800 text-3xl">&times;</button>
            </div>
            <div class="mt-4">
                <form id="request-assistance-form" class="space-y-6">
                    <input type="hidden" name="member_id" id="request_member_id">
                    <input type="hidden" name="family_id" id="request_family_id">
                    
                    <div id="request-family-info" class="p-4 bg-indigo-50 rounded-lg border border-indigo-200 space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="font-medium text-gray-600">Family:</span>
                            <span id="modal-family-name" class="font-semibold text-gray-800"></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="font-medium text-gray-600">Head of Family:</span>
                            <span id="modal-head-name" class="font-semibold text-gray-800"></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="font-medium text-gray-600">House Number:</span>
                            <span id="modal-house-number" class="font-semibold text-gray-800"></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="font-medium text-gray-600">Barangay:</span>
                            <span id="modal-barangay" class="font-semibold text-gray-800"></span>
                        </div>
                    </div>

                    <p class="text-sm text-gray-600">This will create a new assistance request for the family. The documents uploaded during their initial registration will be used.</p>

                    <div class="flex justify-end pt-4 border-t">
                        <button type="submit" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-md shadow-lg hover:bg-blue-700">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript to toggle sidebar on mobile -->
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
     <script>
        // --- Cooldown Timer Logic ---
        function startCooldownTimer(duration, timerElement) {
            let timer = duration;
            const cooldownContainer = document.getElementById('cooldown-timer-container');
            const requestButtons = document.querySelectorAll('.request-assistance-btn');

            cooldownContainer.classList.remove('hidden');
            requestButtons.forEach(btn => {
                btn.disabled = true;
                btn.classList.add('opacity-50', 'cursor-not-allowed', 'text-gray-400', 'hover:text-gray-400');
                btn.classList.remove('text-blue-600', 'hover:text-blue-900');
            });

            const interval = setInterval(() => {
                const minutes = Math.floor(timer / 60);
                const seconds = timer % 60;

                timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

                if (--timer < 0) {
                    clearInterval(interval);
                    cooldownContainer.classList.add('hidden');
                    requestButtons.forEach(btn => {
                        btn.disabled = false;
                        btn.classList.remove('opacity-50', 'cursor-not-allowed', 'text-gray-400', 'hover:text-gray-400');
                        btn.classList.add('text-blue-600', 'hover:text-blue-900');
                    });
                }
            }, 1000);
        }

        document.addEventListener('DOMContentLoaded', function() {
            fetch('../actions/get_user_cooldown_status.php')
                .then(res => res.json())
                .then(data => {
                    if (data.cooldown_active && data.remaining_seconds > 0) {
                        const timerDisplay = document.getElementById('cooldown-timer');
                        startCooldownTimer(data.remaining_seconds, timerDisplay);
                    }
                });

            // --- Search logic for families table ---
            const familySearchInput = document.getElementById('family-search-input');
            const familiesTableBody = document.getElementById('families-table-body');

            familySearchInput.addEventListener('keyup', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = familiesTableBody.getElementsByTagName('tr');

                Array.from(rows).forEach(row => {
                    const familyName = row.cells[0].textContent.toLowerCase();
                    const headName = row.cells[1].textContent.toLowerCase();
                    
                    if (familyName.includes(searchTerm) || headName.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });

            // --- Modal Logic ---
            const modal = document.getElementById('add-family-modal');
            const openModalBtn = document.getElementById('add-family-btn-main');
            const closeModalBtn = document.getElementById('close-modal-btn');
            const previewModal = document.getElementById('preview-family-modal');
            const backToEditBtn = document.getElementById('back-to-edit-btn');
            const confirmSaveBtn = document.getElementById('confirm-save-btn');
            let currentFormData = null;

            const openModal = () => modal.classList.remove('hidden');
            const closeModal = () => modal.classList.add('hidden');

            openModalBtn.addEventListener('click', openModal);
            closeModalBtn.addEventListener('click', closeModal);
            window.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            // --- Dynamic Family Member Fields ---
            const addMemberBtn = document.getElementById('add-family-member-btn');
            const membersContainer = document.getElementById('family-members-container');
            let memberCount = 0;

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
                            <option>Spouse</option>
                            <option>Son</option>
                            <option>Daughter</option>
                            <option>Parent</option>
                            <option>Sibling</option>
                            <option>Other</option>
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

            // --- File Preview Logic ---
            function handleFilePreview(inputId, containerId) {
                const input = document.getElementById(inputId);
                const container = document.getElementById(containerId);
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
            handleFilePreview('barangay-indigency-file-input', 'indigency-preview-container');
            handleFilePreview('valid-id-file-input', 'valid-id-preview-container');

            // --- Form Submission Logic ---
            document.getElementById('registration-form').addEventListener('submit', function(event) {
                event.preventDefault();

                const form = event.target;
                if (!form.checkValidity()) {
                    Swal.fire('Incomplete Form', 'Please fill out all required fields in the form.', 'warning');
                    return;
                }

                currentFormData = new FormData(form);

                // Populate preview modal
                const barangaySelect = document.getElementById('barangay_id');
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

                // Clone the file previews to the preview modal
                const indigencyPreview = document.getElementById('indigency-preview-container').innerHTML;
                const validIdPreview = document.getElementById('valid-id-preview-container').innerHTML;
                document.getElementById('preview-indigency-file').innerHTML = indigencyPreview || '<span class="text-gray-500">No file selected</span>';
                document.getElementById('preview-valid-id-file').innerHTML = validIdPreview || '<span class="text-gray-500">No file selected</span>';

                // Show preview modal
                closeModal();
                previewModal.classList.remove('hidden');
            });

            // --- Preview Modal Logic ---
            backToEditBtn.addEventListener('click', () => {
                previewModal.classList.add('hidden');
                openModal();
            });

            confirmSaveBtn.addEventListener('click', () => {
                if (!currentFormData) return;

                confirmSaveBtn.disabled = true;
                confirmSaveBtn.textContent = 'Saving...';

                // Add program type to form data
                currentFormData.append('action', 'register_family');
                currentFormData.append('program_type', 'Family');

                fetch('../actions/submit_registration.php', {
                    method: 'POST',
                    body: currentFormData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Success!', data.message, 'success').then(() => {
                            previewModal.classList.add('hidden');
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Submission Error:', error);
                    Swal.fire('Error!', 'An unexpected error occurred. Please try again.', 'error');
                })
                .finally(() => {
                    confirmSaveBtn.disabled = false;
                    confirmSaveBtn.textContent = 'Confirm & Save';
                });
            });

            // --- Action Buttons Logic ---
            const requestModal = document.getElementById('request-assistance-modal');
            const closeRequestModalBtn = document.getElementById('close-request-modal-btn');

            document.querySelector('tbody').addEventListener('click', function(event) {
                const target = event.target;

                // Request Assistance Button
                if (target.classList.contains('request-assistance-btn')) {
                    const familyId = target.dataset.familyId;
                    const headId = target.dataset.headId;
                    const familyName = target.dataset.familyName;
                    const headName = target.dataset.headName;
                    const barangay = target.dataset.barangay;
                    const houseNumber = target.dataset.houseNumber;

                    document.getElementById('request_family_id').value = familyId;
                    document.getElementById('request_member_id').value = headId;
                    
                    document.getElementById('modal-family-name').textContent = familyName;
                    document.getElementById('modal-head-name').textContent = headName;
                    document.getElementById('modal-house-number').textContent = houseNumber;
                    document.getElementById('modal-barangay').textContent = barangay;
                    
                    requestModal.classList.remove('hidden');
                }

                // Delete Family Button
                if (target.classList.contains('delete-family-btn')) {
                    const familyId = target.dataset.familyId;
                    Swal.fire({
                        title: 'Are you sure?',
                        text: "This will permanently delete the family and all its members. You won't be able to revert this!",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Yes, delete it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // We need a new action file for this
                            fetch('../actions/delete_family.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ family_id: familyId })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Deleted!', data.message, 'success').then(() => location.reload());
                                } else {
                                    Swal.fire('Error!', data.message, 'error');
                                }
                            });
                        }
                    });
                }

                // Update Family Button
                if (target.classList.contains('update-family-btn')) {
                    const familyId = target.dataset.familyId;
                    openUpdateModal(familyId);
                }
            });

            // Close Request Assistance Modal
            closeRequestModalBtn.addEventListener('click', () => requestModal.classList.add('hidden'));
            window.addEventListener('click', (event) => {
                if (event.target === requestModal) requestModal.classList.add('hidden');
            });

            // Handle Request Assistance Form Submission
            document.getElementById('request-assistance-form').addEventListener('submit', function(event) {
                event.preventDefault();
                const formData = new FormData(this);
                formData.append('action', 'request_assistance');
                formData.append('program_type', 'Family');

                fetch('../actions/submit_registration.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) Swal.fire('Success!', data.message, 'success').then(() => window.location.href = 'submittedRegistration.php');
                    else Swal.fire('Error!', data.message, 'error');
                });
            });

            // --- Update Modal Logic ---
            const updateModal = document.getElementById('update-family-modal');
            const closeUpdateModalBtn = document.getElementById('close-update-modal-btn');
            const updateForm = document.getElementById('update-form');
            const updateMembersContainer = document.getElementById('update-family-members-container');
            const addMemberUpdateBtn = document.getElementById('update-add-family-member-btn');
            let updateMemberCounter = 0;

            closeUpdateModalBtn.addEventListener('click', () => updateModal.classList.add('hidden'));

            function openUpdateModal(familyId) {
                fetch(`../actions/get_family_details.php?family_id=${familyId}`)
                    .then(res => res.json())
                    .then(response => {
                        if (response.success) {
                            const family = response.data;
                            // Populate head of family info
                            document.getElementById('update_family_id').value = family.family_id;
                            document.getElementById('update-first-name').value = family.first_name;
                            document.getElementById('update-last-name').value = family.last_name;
                            document.getElementById('update-mobile-number').value = family.mobile_number;
                            document.getElementById('update-barangay_id').value = family.barangay_id;
                            document.getElementById('update-house-number').value = family.house_number;

                            // Populate existing members
                            updateMembersContainer.innerHTML = '';
                            updateMemberCounter = 0;
                            family.members.forEach(member => {
                                addMemberRowToUpdateForm(member);
                            });

                            // Show existing file links
                            const createPreviewLink = (path) => path ? `<a href="${path.replace('../../', '../../')}" target="_blank" class="text-xs text-blue-600 hover:underline">View Current File</a>` : '<span class="text-xs text-gray-500">No file uploaded.</span>';
                            document.getElementById('update-indigency-preview').innerHTML = createPreviewLink(family.barangay_indigency_path);
                            document.getElementById('update-valid-id-preview').innerHTML = createPreviewLink(family.valid_id_path);

                            updateModal.classList.remove('hidden');
                        } else {
                            Swal.fire('Error', 'Could not fetch family details.', 'error');
                        }
                    });
            }

            function addMemberRowToUpdateForm(member = null) {
                updateMemberCounter++;
                const memberRow = document.createElement('div');
                memberRow.className = 'p-4 border rounded-lg grid grid-cols-1 md:grid-cols-4 gap-4 items-end relative';
                
                const memberId = member ? member.member_id : 'new';
                const memberName = member ? `${member.first_name} ${member.last_name}` : '';
                const relationship = member ? member.relationship_to_head : '';
                const birthdate = member ? member.birthdate : '';

                memberRow.innerHTML = `
                    <input type="hidden" name="family_members[${updateMemberCounter}][id]" value="${memberId}">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Full Name</label>
                        <input type="text" name="family_members[${updateMemberCounter}][name]" value="${memberName}" required class="mt-1 block w-full rounded-md border-gray-300 p-2 border-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Relationship</label>
                        <select name="family_members[${updateMemberCounter}][relationship]" required class="mt-1 block w-full rounded-md border-gray-300 p-2 border-2">
                            <option ${relationship === 'Spouse' ? 'selected' : ''}>Spouse</option>
                            <option ${relationship === 'Son' ? 'selected' : ''}>Son</option>
                            <option ${relationship === 'Daughter' ? 'selected' : ''}>Daughter</option>
                            <option ${relationship === 'Parent' ? 'selected' : ''}>Parent</option>
                            <option ${relationship === 'Sibling' ? 'selected' : ''}>Sibling</option>
                            <option ${relationship === 'Other' ? 'selected' : ''}>Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Birthdate</label>
                        <input type="date" name="family_members[${updateMemberCounter}][birthdate]" value="${birthdate}" required class="mt-1 block w-full rounded-md border-gray-300 p-2 border-2">
                    </div>
                    <button type="button" class="remove-member-btn absolute -top-2 -right-2 h-6 w-6 bg-red-500 text-white rounded-full flex items-center justify-center hover:bg-red-600">&times;</button>
                `;
                updateMembersContainer.appendChild(memberRow);
            }

            addMemberUpdateBtn.addEventListener('click', () => addMemberRowToUpdateForm());

            updateMembersContainer.addEventListener('click', (event) => {
                if (event.target.classList.contains('remove-member-btn')) {
                    event.target.closest('.p-4.border').remove();
                }
            });

            updateForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const submitButton = this.querySelector('button[type="submit"]');
                submitButton.disabled = true;
                submitButton.textContent = 'Saving...';

                fetch('../actions/update_family.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Success!', data.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error!', data.message, 'error');
                    }
                })
                .catch(err => Swal.fire('Error!', 'An unexpected network error occurred.', 'error'))
                .finally(() => {
                    submitButton.disabled = false;
                    submitButton.textContent = 'Save Changes';
                });
            });

            // --- File Preview Logic for Update Modal ---
            function handleUpdateFilePreview(inputId, containerId) {
                const input = document.getElementById(inputId);
                const container = document.getElementById(containerId);
                if (!input || !container) return;

                input.addEventListener('change', function() {
                    // We don't clear the container here, we replace its content.
                    const file = this.files[0];
                    if (file) {
                        if (file.type.startsWith('image/')) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                container.innerHTML = `<img src="${e.target.result}" class="max-h-24 rounded-lg border shadow-sm" alt="New file preview">`;
                            }
                            reader.readAsDataURL(file);
                        } else {
                            // For non-image files like PDF, show the filename.
                            container.innerHTML = `<div class="p-2 bg-gray-200 rounded-md text-sm text-gray-700">${file.name}</div>`;
                        }
                    }
                    // If the user cancels file selection, the input's files list will be empty,
                    // but we don't need to do anything, as the original preview link will remain.
                    // The form will simply not submit a new file for that field.
                });
            }

            handleUpdateFilePreview('update-barangay-indigency-file', 'update-indigency-preview');
            handleUpdateFilePreview('update-valid-id-file', 'update-valid-id-preview');
        });
    </script>
</body>
</html>
