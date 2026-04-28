<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSWD Management System</title>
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
                    <button class="w-2/3 bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300 ease-in-out shadow-sm">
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
                        <button class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300 ease-in-out shadow-sm">
                            Search & Modify
                        </button>
                    </div>

                    <div class="mt-6">
                        <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-2">Recent Updates</h4>
                        <ul class="divide-y divide-gray-200">
                            <li class="py-2">
                                <p class="text-sm text-gray-800">Maria Santos - Updated contact info</p>
                                <p class="text-xs text-gray-500 mt-1">2 hours ago</p>
                            </li>
                            <li class="py-2">
                                <p class="text-sm text-gray-800">Juan Dela Cruz - Program status changed</p>
                                <p class="text-xs text-gray-500 mt-1">1 day ago</p>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>


        <script>
             // Tab switching logic for Status Management
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');

        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Get the data-tab attribute of the clicked button
                const targetTab = button.dataset.tab;

                // Remove active styles from all buttons and hide all content
                tabButtons.forEach(btn => {
                    btn.classList.remove('border-blue-500', 'text-blue-600', 'font-semibold');
                    btn.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');
                });
                tabContents.forEach(content => {
                    content.classList.add('hidden');
                });

                // Add active styles to the clicked button and show its corresponding content
                button.classList.add('border-blue-500', 'text-blue-600', 'font-semibold');
                button.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');
                document.getElementById(targetTab + '-content').classList.remove('hidden');
            });
        });
     
         // New approval modal logic
const approvalModal = document.getElementById('approval-modal');
const closeApprovalModalBtn = document.getElementById('close-approval-modal');
const approveButtons = document.querySelectorAll('.approve-btn');

approveButtons.forEach(button => {
    button.addEventListener('click', () => {
        const beneficiary = button.dataset.beneficiary;
        const program = button.dataset.program;
        const barangay = button.dataset.barangay;
        const approvalDate = new Date().toLocaleDateString('en-US');
        const receiptId = `CSWD-${Math.random().toString(36).substring(2, 10).toUpperCase()}`;

        // Update modal content
        document.getElementById('modal-beneficiary').textContent = beneficiary;
        document.getElementById('modal-program').textContent = program;
        document.getElementById('modal-barangay').textContent = barangay;
        document.getElementById('modal-approval-date').textContent = approvalDate;
        document.getElementById('modal-receipt-id').textContent = receiptId;

        // Show the modal by removing the 'invisible' and 'opacity-0' classes
        approvalModal.classList.remove('invisible', 'opacity-0');
        // Now also handle the inner content's scaling for the transition effect
        approvalModal.querySelector("div").classList.remove("scale-95");
        approvalModal.querySelector("div").classList.add("scale-100");
    });
});

closeApprovalModalBtn.addEventListener('click', () => {
    // Hide the modal by adding the 'invisible' and 'opacity-0' classes
    approvalModal.classList.add('invisible', 'opacity-0');
    // Revert the inner content's scaling for the transition effect
    approvalModal.querySelector("div").classList.remove("scale-100");
    approvalModal.querySelector("div").classList.add("scale-95");
});

// Hide modal when clicking outside of it
approvalModal.addEventListener('click', (event) => {
    if (event.target === approvalModal) {
        approvalModal.classList.add('invisible', 'opacity-0');
        approvalModal.querySelector("div").classList.remove("scale-100");
        approvalModal.querySelector("div").classList.add("scale-95");
    }
});
    </script>
</body>
</html>
