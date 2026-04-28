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
            include_once '../../includes/header.php';
        ?>
           
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8">
        <form id="registration-form" class="w-full max-w-4xl bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">

            <div>
                <!-- Header -->
                <div class="border-b border-gray-200 pb-4">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Head of Family Assistance Registration</h1>
                </div>

                <!-- Personal Information Section -->
                <div class="space-y-4 mt-6">
                    <h2 class="text-lg font-medium text-gray-800">Head of Family - Personal Information</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="first-name" class="block text-sm font-medium text-gray-700">First Name</label>
                            <div class="mt-1">
                                <input type="text" name="first-name" id="first-name" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                        </div>
                        <div>
                            <label for="last-name" class="block text-sm font-medium text-gray-700">Last Name</label>
                            <div class="mt-1">
                                <input type="text" name="last-name" id="last-name" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                        </div>
                        <div>
                            <label for="mobile-number" class="block text-sm font-medium text-gray-700">Mobile Number</label>
                            <div class="mt-1">
                                <input type="tel" name="mobile-number" id="mobile-number" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                        </div>
                        <div>
                            <label for="barangay" class="block text-sm font-medium text-gray-700">Barangay</label>
                            <div class="mt-1">
                                <input type="text" name="barangay" id="barangay" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Family Members Section -->
                <div class="space-y-4 mt-6">
                    <div class="flex justify-between items-center">
                        <h2 class="text-lg font-medium text-gray-800">Family Members</h2>
                        <button type="button" id="add-family-member-btn" class="px-4 py-2 bg-purple-600 text-white font-medium rounded-md hover:bg-purple-700 transition-colors duration-200 shadow-sm">
                            Add Member
                        </button>
                    </div>
                    <div id="family-members-container" class="space-y-4">
                        <!-- Dynamic rows will be inserted here -->
                    </div>
                </div>

                <!-- Documents Section -->
                <div class="bg-purple-50 rounded-lg p-6 space-y-6 border border-purple-200 mt-6">
                    <h2 class="text-lg font-medium text-purple-800">Required Documents</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                        <!-- Barangay Indigency -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Barangay Indigency <span class="text-red-500">*</span></label>
                            <button type="button" id="barangay-indigency-btn" class="w-full sm:w-auto px-4 py-2 bg-purple-500 text-white font-medium rounded-md hover:bg-purple-600 transition-colors duration-200">
                                Choose File
                            </button>
                            <input type="file" id="barangay-indigency-file" name="barangay-indigency-file" required class="hidden" accept=".pdf,.jpg,.png">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <span id="barangay-indigency-filename" class="text-sm font-medium text-gray-800 break-words"></span>
                        </div>

                        <!-- Valid ID -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Valid ID <span class="text-red-500">*</span></label>
                            <button type="button" id="valid-id-btn" class="w-full sm:w-auto px-4 py-2 bg-purple-500 text-white font-medium rounded-md hover:bg-purple-600 transition-colors duration-200">
                                Choose File
                            </button>
                            <input type="file" id="valid-id-file" name="valid-id-file" required class="hidden" accept=".pdf,.jpg,.png">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <span id="valid-id-filename" class="text-sm font-medium text-gray-800 break-words"></span>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-center pt-4">
                    <button type="submit" class="w-full sm-w-auto px-6 py-3 bg-purple-600 text-white font-semibold rounded-md shadow-lg hover:bg-purple-700 transition-colors duration-200">
                        Register for Assistance
                    </button>
                </div>
            </div>
        </form>
    </div>
  
    </div>

    <!-- JavaScript to toggle sidebar on mobile -->
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
     <script>
        // --- File Upload Button Logic ---
        document.getElementById('barangay-indigency-btn').addEventListener('click', function() {
            document.getElementById('barangay-indigency-file').click();
        });

        document.getElementById('valid-id-btn').addEventListener('click', function() {
            document.getElementById('valid-id-file').click();
        });

        document.getElementById('barangay-indigency-file').addEventListener('change', function(event) {
            document.getElementById('barangay-indigency-filename').textContent = event.target.files[0] ? event.target.files[0].name : '';
        });

        document.getElementById('valid-id-file').addEventListener('change', function(event) {
            document.getElementById('valid-id-filename').textContent = event.target.files[0] ? event.target.files[0].name : '';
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

        // --- Form Submission Logic ---
        document.getElementById('registration-form').addEventListener('submit', function(event) {
            event.preventDefault();

            const form = event.target;
            const formData = new FormData(form);

            // Add program type to form data
            formData.append('program_type', 'Family');

            const submitButton = form.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = 'Submitting...';

            fetch('../actions/submit_registration.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    form.reset();
                    // Clear filenames and dynamic rows
                    membersContainer.innerHTML = '';
                    document.querySelectorAll('[id$="-filename"]').forEach(el => el.textContent = '');
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Submission Error:', error);
                Swal.fire('Error!', 'An unexpected error occurred. Please try again.', 'error');
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.textContent = 'Register for Assistance';
            });
        });
    </script>
</body>
</html>
