<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once '../../config.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Assistance Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
        include_once '../../includes/medical/sidebar.php';   
    ?>
   
    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col">
         <?php
            include_once '../../includes/header.php';
        ?>
           
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8">
        <form id="registration-form" class="w-full max-w-4xl bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">

            <div>
                <!-- Header -->
                <div class="border-b border-gray-200 pb-4">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Medical Assistance Registration</h1>
                </div>

                <!-- Member Search Section -->
                <div class="space-y-4 mt-6">
                    <h2 class="text-lg font-medium text-gray-800">Beneficiary Information</h2>
                    <div class="relative">
                        <label for="search-member" class="block text-sm font-medium text-gray-700">Search for Beneficiary</label>
                        <input type="text" id="search-member" placeholder="Type a name to search..." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                        <div id="search-results" class="hidden absolute z-10 w-full bg-white border border-gray-300 rounded-md mt-1 max-h-60 overflow-y-auto"></div>
                        <input type="hidden" name="member_id" id="member_id" required>
                    </div>
                    <!-- Selected Member Display -->
                    <div id="selected-member-info" class="hidden mt-4 p-4 bg-indigo-50 rounded-lg border border-indigo-200">
                        <h3 class="font-semibold text-indigo-800">Selected Beneficiary:</h3>
                        <p id="beneficiary-name" class="text-lg"></p>
                        <p id="beneficiary-family" class="text-sm text-gray-600"></p>
                    </div>
                </div>

                <!-- Medical Details Section -->
                <div class="space-y-4 mt-6">
                    <h2 class="text-lg font-medium text-gray-800">Assistance Details</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="medical-condition" class="block text-sm font-medium text-gray-700">Medical Condition / Diagnosis</label>
                            <input type="text" name="medical-condition" id="medical-condition" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="hospital-name" class="block text-sm font-medium text-gray-700">Hospital Name</label>
                            <input type="text" name="hospital-name" id="hospital-name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                </div>

                <!-- Documents Section -->
                <div class="bg-red-50 rounded-lg p-6 space-y-6 border border-red-200 mt-6">
                    <h2 class="text-lg font-medium text-red-800">Required Documents</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                        <!-- Barangay Indigency -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Barangay Indigency <span class="text-red-500">*</span></label>
                            <input type="file" name="barangay-indigency-file" id="main-barangay-indigency-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100" accept="image/*,.pdf">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <div id="main-indigency-preview-container" class="mt-2">
                                <!-- Preview will be shown here -->
                            </div>
                        </div>

                        <!-- Valid ID -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Valid ID <span class="text-red-500">*</span></label>
                            <input type="file" name="valid-id-file" id="main-valid-id-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100" accept="image/*,.pdf">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <div id="main-valid-id-preview-container" class="mt-2">
                                <!-- Preview will be shown here -->
                            </div>
                        </div>

                        <!-- Medical Certificate -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Medical Certificate</label>
                            <input type="file" name="medical-certificate-file" id="main-medical-certificate-file" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100" accept="image/*,.pdf">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <div id="main-medical-certificate-preview-container" class="mt-2">
                                <!-- Preview will be shown here -->
                            </div>
                        </div>

                        <!-- Hospital Bill -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Hospital Bill <span class="text-red-500">*</span></label>
                            <input type="file" name="hospital-bill-file" id="main-hospital-bill-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100" accept="image/*,.pdf">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <div id="main-hospital-bill-preview-container" class="mt-2">
                                <!-- Preview will be shown here -->
                            </div>
                        </div>
                        <input type="hidden" name="program_type" value="Medical">
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-center pt-4">
                    <button type="submit" class="w-full sm:w-auto px-6 py-3 bg-red-600 text-white font-semibold rounded-md shadow-lg hover:bg-red-700">
                        Submit Medical Assistance Request
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Add Member to Existing Family Modal -->
    <div id="add-member-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-2xl font-bold text-gray-900">Add Member to Existing Family</h3>
                <button id="close-add-member-modal-btn" class="text-gray-500 hover:text-gray-800 text-3xl">&times;</button>
            </div>
            <div class="mt-4">
                <form id="add-member-form" class="space-y-6">
                    <!-- Step 1: Search for Family -->
                    <div id="family-search-step">
                        <h2 class="text-lg font-medium text-gray-800">Step 1: Find the Family</h2>
                        <div class="relative">
                            <label for="search-family-head" class="block text-sm font-medium text-gray-700">Search by Head of Family's Name</label>
                            <input type="text" id="search-family-head" placeholder="Type a name..." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2 focus:border-indigo-500 focus:ring-indigo-500">
                            <div id="family-search-results" class="hidden absolute z-10 w-full bg-white border border-gray-300 rounded-md mt-1 max-h-40 overflow-y-auto"></div>
                        </div>
                    </div>

                    <!-- Step 2: Add Member Details -->
                    <div id="member-details-step" class="hidden space-y-4">
                        <h2 class="text-lg font-medium text-gray-800">Step 2: Add New Member's Details</h2>
                        <div id="selected-family-info-add" class="p-4 bg-green-50 rounded-lg border border-green-200 space-y-2">
                            <div id="selected-family-header">
                                <!-- Selected family info will be shown here -->
                            </div>
                            <div id="existing-members-list" class="text-sm text-gray-600"></div>
                            <!-- Selected family info will be shown here -->
                        </div>
                        <input type="hidden" name="family_id" id="add_member_family_id">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                             <div>
                                <label class="block text-sm font-medium text-gray-700">First Name</label>
                                <input type="text" name="first_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Last Name</label>
                                <input type="text" name="last_name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Relationship to Head</label>
                                <select name="relationship" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                                    <option>Spouse</option><option>Son</option><option>Daughter</option><option>Parent</option><option>Sibling</option><option>Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Birthdate</label>
                                <input type="date" name="birthdate" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 border-2">
                            </div>
                        </div>
                        <button type="submit" class="w-full px-6 py-3 bg-green-600 text-white font-semibold rounded-md shadow-lg hover:bg-green-700">Add Member</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    </div>

    <!-- Add New Family Modal -->
    <div id="register-new-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-10 mx-auto p-5 border w-full max-w-4xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="text-2xl font-bold text-gray-900">Register New Beneficiary</h3>
                <button id="close-register-modal-btn" class="text-gray-500 hover:text-gray-800 text-3xl">&times;</button>
            </div>
            <div class="mt-4">
                <form id="new-beneficiary-form" class="space-y-6">
                    <!-- Personal Information Section -->
                    <div class="space-y-4">
                        <h2 class="text-lg font-medium text-gray-800">New Head of Family - Personal Information</h2>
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
                                    <?php
                                        $barangay_stmt = $pdo->query("SELECT barangay_id, barangay_name FROM barangay ORDER BY barangay_name ASC");
                                        while ($barangay = $barangay_stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo '<option value="'.htmlspecialchars($barangay['barangay_id']).'">'.htmlspecialchars($barangay['barangay_name']).'</option>';
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label for="reg-house-number" class="block text-sm font-medium text-gray-700">House Number / Street</label>
                                <input type="text" name="house-number" id="reg-house-number" required placeholder="e.g., 123 or P-1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                        </div>
                    </div>

                    <!-- Documents Section -->
                    <div class="bg-red-50 rounded-lg p-6 space-y-6 border border-red-200">
                        <h2 class="text-lg font-medium text-red-800">Required Documents</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Barangay Indigency <span class="text-red-500">*</span></label>
                                <input type="file" name="barangay-indigency-file" id="reg-barangay-indigency-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-red-100 file:text-red-700 hover:file:bg-red-200" accept="image/*,.pdf">
                                <div id="reg-indigency-preview-container" class="mt-2"></div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valid ID <span class="text-red-500">*</span></label>
                                <input type="file" name="valid-id-file" id="reg-valid-id-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-red-100 file:text-red-700 hover:file:bg-red-200" accept="image/*,.pdf">
                                <div id="reg-valid-id-preview-container" class="mt-2"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end pt-4 border-t">
                        <button type="submit" class="w-full sm:w-auto px-6 py-3 bg-red-600 text-white font-semibold rounded-md shadow-lg hover:bg-red-700 transition-colors duration-200">
                            Register Beneficiary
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
                <button type="button" id="confirm-save-btn" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Confirm & Save</button>
            </div>
        </div>
    </div>

    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/registration_helper.js" defer></script>

</body>
</html>
