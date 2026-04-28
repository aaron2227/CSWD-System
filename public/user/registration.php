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
            include_once '../../includes/user/header.php';
        ?>
           
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8">
        <form id="registration-form" class="w-full max-w-4xl bg-white rounded-xl shadow-lg p-6 sm:p-8 space-y-6">

            <div>
                <!-- Header -->
                <div class="border-b border-gray-200 pb-4">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Registration</h1>
                </div>

                <!-- Personal Information Section -->
                <div class="space-y-4 mt-6">
                    <h2 class="text-lg font-medium text-gray-800">Personal Information</h2>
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

                <!-- Medical Condition Section -->
                <div class="space-y-4 mt-6">
                    <div>
                        <label for="medical-condition" class="block text-sm font-medium text-gray-700">Medical Condition</label>
                        <div class="mt-1">
                            <input type="text" name="medical-condition" id="medical-condition" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                        </div>
                    </div>

                    <div>
                        <label for="hospital-name" class="block text-sm font-medium text-gray-700">Hospital Name</label>
                        <div class="mt-1">
                            <input type="text" name="hospital-name" id="hospital-name" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                        </div>
                    </div>

                    <div>
                        <label for="estimated-cost" class="block text-sm font-medium text-gray-700">Estimated Cost</label>
                        <div class="mt-1">
                            <input type="number" step="0.01" name="estimated-cost" id="estimated-cost" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                        </div>
                    </div>
                </div>

                <!-- Documents Section -->
                <div class="bg-emerald-50 rounded-lg p-6 space-y-6 border border-emerald-200 mt-6">
                    <h2 class="text-lg font-medium text-emerald-800">Required Documents</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                        <!-- Barangay Indigency -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Barangay Indigency <span class="text-red-500">*</span></label>
                            <button type="button" id="barangay-indigency-btn" class="w-full sm:w-auto px-4 py-2 bg-emerald-500 text-white font-medium rounded-md hover:bg-emerald-600 transition-colors duration-200">
                                Choose File
                            </button>
                            <input type="file" id="barangay-indigency-file" name="barangay-indigency-file" required class="hidden" accept=".pdf,.jpg,.png">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <span id="barangay-indigency-filename" class="text-sm font-medium text-gray-800 break-words"></span>
                        </div>

                        <!-- Valid ID -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Valid ID <span class="text-red-500">*</span></label>
                            <button type="button" id="valid-id-btn" class="w-full sm:w-auto px-4 py-2 bg-emerald-500 text-white font-medium rounded-md hover:bg-emerald-600 transition-colors duration-200">
                                Choose File
                            </button>
                            <input type="file" id="valid-id-file" name="valid-id-file" required class="hidden" accept=".pdf,.jpg,.png">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <span id="valid-id-filename" class="text-sm font-medium text-gray-800 break-words"></span>
                        </div>

                        <!-- Medical Certificate -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Medical Certificate</label>
                            <button type="button" id="medical-certificate-btn" class="w-full sm:w-auto px-4 py-2 bg-emerald-500 text-white font-medium rounded-md hover:bg-emerald-600 transition-colors duration-200">
                                Choose File
                            </button>
                            <input type="file" id="medical-certificate-file" name="medical-certificate-file" class="hidden" accept=".pdf,.jpg,.png">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <span id="medical-certificate-filename" class="text-sm font-medium text-gray-800 break-words"></span>
                        </div>

                        <!-- Hospital Bill -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">Hospital Bill <span class="text-red-500">*</span></label>
                            <button type="button" id="hospital-bill-btn" class="w-full sm:w-auto px-4 py-2 bg-emerald-500 text-white font-medium rounded-md hover:bg-emerald-600 transition-colors duration-200">
                                Choose File
                            </button>
                            <input type="file" id="hospital-bill-file" name="hospital-bill-file" required class="hidden" accept=".pdf,.jpg,.png">
                            <p class="text-xs text-gray-500">Upload PDF, JPG, or PNG (max 5MB)</p>
                            <span id="hospital-bill-filename" class="text-sm font-medium text-gray-800 break-words"></span>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-center pt-4">
                    <button type="submit" class="w-full sm:w-auto px-6 py-3 bg-blue-600 text-white font-semibold rounded-md shadow-lg hover:bg-blue-700 transition-colors duration-200">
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
        document.getElementById('barangay-indigency-btn').addEventListener('click', function() {
            document.getElementById('barangay-indigency-file').click();
        });

        document.getElementById('valid-id-btn').addEventListener('click', function() {
            document.getElementById('valid-id-file').click();
        });

        document.getElementById('medical-certificate-btn').addEventListener('click', function() {
            document.getElementById('medical-certificate-file').click();
        });

        document.getElementById('hospital-bill-btn').addEventListener('click', function() {
            document.getElementById('hospital-bill-file').click();
        });

        document.getElementById('barangay-indigency-file').addEventListener('change', function(event) {
            document.getElementById('barangay-indigency-filename').textContent = event.target.files[0] ? event.target.files[0].name : '';
        });

        document.getElementById('valid-id-file').addEventListener('change', function(event) {
            document.getElementById('valid-id-filename').textContent = event.target.files[0] ? event.target.files[0].name : '';
        });

        document.getElementById('medical-certificate-file').addEventListener('change', function(event) {
            document.getElementById('medical-certificate-filename').textContent = event.target.files[0] ? event.target.files[0].name : '';
        });

        document.getElementById('hospital-bill-file').addEventListener('change', function(event) {
            document.getElementById('hospital-bill-filename').textContent = event.target.files[0] ? event.target.files[0].name : '';
        });

        document.getElementById('registration-form').addEventListener('submit', function(event) {
            event.preventDefault();

            const form = event.target;
            const formData = new FormData(form);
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
                    // Clear filenames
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
