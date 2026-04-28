<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Assistance - CSWD</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    <?php include_once '../../includes/headOfFamily/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col">
        <?php include_once '../../includes/header.php'; ?>

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg p-6 sm:p-8">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 border-b border-gray-200 pb-4 mb-6">
                    Request Head of Family Assistance
                </h1>

                <form id="request-assistance-form">
                    <!-- Search for Family Head -->
                    <div class="space-y-4">
                        <h2 class="text-lg font-medium text-gray-800">Find Family Head</h2>
                        <div class="relative">
                            <label for="search-member" class="block text-sm font-medium text-gray-700">Search by Name</label>
                            <input type="text" id="search-member" placeholder="Start typing a name..." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            <div id="search-results" class="absolute z-10 w-full bg-white border border-gray-300 rounded-md mt-1 shadow-lg hidden"></div>
                        </div>
                        <input type="hidden" name="member_id" id="member_id">
                    </div>

                    <!-- Selected Member Details -->
                    <div id="selected-member-details" class="mt-6 p-4 bg-indigo-50 rounded-lg border border-indigo-200 hidden">
                        <h3 class="font-semibold text-indigo-800">Selected Beneficiary:</h3>
                        <p id="beneficiary-info" class="text-gray-700"></p>
                    </div>

                    <!-- Documents Section -->
                    <div id="documents-section" class="bg-purple-50 rounded-lg p-6 space-y-6 border border-purple-200 mt-6 hidden">
                        <h2 class="text-lg font-medium text-purple-800">Required Documents</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <!-- Barangay Indigency -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Barangay Indigency <span class="text-red-500">*</span></label>
                                <input type="file" name="barangay-indigency-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200">
                            </div>
                            <!-- Valid ID -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valid ID <span class="text-red-500">*</span></label>
                                <input type="file" name="valid-id-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200">
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-center pt-6 mt-6 border-t">
                        <button type="submit" id="submit-request-btn" class="w-full sm:w-auto px-6 py-3 bg-purple-600 text-white font-semibold rounded-md shadow-lg hover:bg-purple-700 transition-colors duration-200 disabled:bg-gray-400 disabled:cursor-not-allowed" disabled>
                            Submit Assistance Request
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('search-member');
        const searchResultsContainer = document.getElementById('search-results');
        const memberIdInput = document.getElementById('member_id');
        const selectedMemberDetails = document.getElementById('selected-member-details');
        const beneficiaryInfo = document.getElementById('beneficiary-info');
        const documentsSection = document.getElementById('documents-section');
        const submitBtn = document.getElementById('submit-request-btn');
        const form = document.getElementById('request-assistance-form');

        let searchTimeout;

        searchInput.addEventListener('keyup', () => {
            clearTimeout(searchTimeout);
            const query = searchInput.value;

            if (query.length < 2) {
                searchResultsContainer.innerHTML = '';
                searchResultsContainer.classList.add('hidden');
                return;
            }

            searchTimeout = setTimeout(() => {
                fetch('../actions/search_member.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `query=${encodeURIComponent(query)}`
                })
                .then(response => response.json())
                .then(data => {
                    searchResultsContainer.innerHTML = '';
                    if (data.length > 0) {
                        data.forEach(member => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer';
                            div.textContent = `${member.first_name} ${member.last_name} (${member.family_name})`;
                            div.dataset.memberId = member.member_id;
                            div.dataset.memberName = `${member.first_name} ${member.last_name}`;
                            div.dataset.familyName = member.family_name;
                            div.dataset.isEligible = member.is_eligible;
                            div.dataset.eligibilityMessage = member.eligibility_message;
                            searchResultsContainer.appendChild(div);
                        });
                        searchResultsContainer.classList.remove('hidden');
                    } else {
                        searchResultsContainer.innerHTML = '<div class="p-2 text-gray-500">No members found.</div>';
                        searchResultsContainer.classList.remove('hidden');
                    }
                });
            }, 300);
        });

        searchResultsContainer.addEventListener('click', (e) => {
            if (e.target && e.target.matches('div.p-2')) {
                const memberId = e.target.dataset.memberId;
                const memberName = e.target.dataset.memberName;
                const familyName = e.target.dataset.familyName;

                // Check eligibility before selecting
                if (e.target.dataset.isEligible === 'false' || !JSON.parse(e.target.dataset.isEligible)) {
                    Swal.fire('Ineligible Family', e.target.dataset.eligibilityMessage, 'warning');
                    searchResultsContainer.classList.add('hidden');
                    return;
                }

                memberIdInput.value = memberId;
                searchInput.value = memberName;
                beneficiaryInfo.textContent = `${memberName} - ${familyName}`;
                
                selectedMemberDetails.classList.remove('hidden');
                documentsSection.classList.remove('hidden');
                submitBtn.disabled = false;

                searchResultsContainer.classList.add('hidden');
            }
        });

        // Hide search results when clicking outside
        document.addEventListener('click', (e) => {
            if (!searchResultsContainer.contains(e.target) && e.target !== searchInput) {
                searchResultsContainer.classList.add('hidden');
            }
        });

        form.addEventListener('submit', function(event) {
            event.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'request_assistance');
            formData.append('program_type', 'Family');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';

            fetch('../actions/submit_registration.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success').then(() => {
                        window.location.href = 'submittedRegistration.php';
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
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Assistance Request';
            });
        });
    });
    </script>

</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Assistance - CSWD</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    <?php include_once '../../includes/headOfFamily/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col">
        <?php include_once '../../includes/header.php'; ?>

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg p-6 sm:p-8">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 border-b border-gray-200 pb-4 mb-6">
                    Request Head of Family Assistance
                </h1>

                <form id="request-assistance-form">
                    <!-- Search for Family Head -->
                    <div class="space-y-4">
                        <h2 class="text-lg font-medium text-gray-800">Find Family Head</h2>
                        <div class="relative">
                            <label for="search-member" class="block text-sm font-medium text-gray-700">Search by Name</label>
                            <input type="text" id="search-member" placeholder="Start typing a name..." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border-2">
                            <div id="search-results" class="absolute z-10 w-full bg-white border border-gray-300 rounded-md mt-1 shadow-lg hidden"></div>
                        </div>
                        <input type="hidden" name="member_id" id="member_id">
                    </div>

                    <!-- Selected Member Details -->
                    <div id="selected-member-details" class="mt-6 p-4 bg-indigo-50 rounded-lg border border-indigo-200 hidden">
                        <h3 class="font-semibold text-indigo-800">Selected Beneficiary:</h3>
                        <p id="beneficiary-info" class="text-gray-700"></p>
                    </div>

                    <!-- Documents Section -->
                    <div id="documents-section" class="bg-purple-50 rounded-lg p-6 space-y-6 border border-purple-200 mt-6 hidden">
                        <h2 class="text-lg font-medium text-purple-800">Required Documents</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <!-- Barangay Indigency -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Barangay Indigency <span class="text-red-500">*</span></label>
                                <input type="file" name="barangay-indigency-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200">
                            </div>
                            <!-- Valid ID -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valid ID <span class="text-red-500">*</span></label>
                                <input type="file" name="valid-id-file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200">
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-center pt-6 mt-6 border-t">
                        <button type="submit" id="submit-request-btn" class="w-full sm:w-auto px-6 py-3 bg-purple-600 text-white font-semibold rounded-md shadow-lg hover:bg-purple-700 transition-colors duration-200 disabled:bg-gray-400 disabled:cursor-not-allowed" disabled>
                            Submit Assistance Request
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('search-member');
        const searchResultsContainer = document.getElementById('search-results');
        const memberIdInput = document.getElementById('member_id');
        const selectedMemberDetails = document.getElementById('selected-member-details');
        const beneficiaryInfo = document.getElementById('beneficiary-info');
        const documentsSection = document.getElementById('documents-section');
        const submitBtn = document.getElementById('submit-request-btn');
        const form = document.getElementById('request-assistance-form');

        let searchTimeout;

        searchInput.addEventListener('keyup', () => {
            clearTimeout(searchTimeout);
            const query = searchInput.value;

            if (query.length < 2) {
                searchResultsContainer.innerHTML = '';
                searchResultsContainer.classList.add('hidden');
                return;
            }

            searchTimeout = setTimeout(() => {
                fetch('../actions/search_member.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `query=${encodeURIComponent(query)}&context=family`
                })
                .then(response => response.json())
                .then(data => {
                    searchResultsContainer.innerHTML = '';
                    if (data.length > 0) {
                        data.forEach(member => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer';
                            div.textContent = `${member.first_name} ${member.last_name} (${member.family_name})`;
                            div.dataset.memberId = member.member_id;
                            div.dataset.memberName = `${member.first_name} ${member.last_name}`;
                            div.dataset.familyName = member.family_name;
                            div.dataset.isEligible = member.is_eligible;
                            div.dataset.eligibilityMessage = member.eligibility_message;
                            searchResultsContainer.appendChild(div);
                        });
                        searchResultsContainer.classList.remove('hidden');
                    } else {
                        searchResultsContainer.innerHTML = '<div class="p-2 text-gray-500">No members found.</div>';
                        searchResultsContainer.classList.remove('hidden');
                    }
                });
            }, 300);
        });

        searchResultsContainer.addEventListener('click', (e) => {
            if (e.target && e.target.matches('div.p-2')) {
                const memberId = e.target.dataset.memberId;
                const memberName = e.target.dataset.memberName;
                const familyName = e.target.dataset.familyName;

                // Check eligibility before selecting
                if (e.target.dataset.isEligible === 'false' || !JSON.parse(e.target.dataset.isEligible)) {
                    Swal.fire('Ineligible Beneficiary', e.target.dataset.eligibilityMessage, 'warning');
                    searchResultsContainer.classList.add('hidden');
                    return;
                }

                memberIdInput.value = memberId;
                searchInput.value = memberName;
                beneficiaryInfo.textContent = `${memberName} - ${familyName}`;
                
                selectedMemberDetails.classList.remove('hidden');
                documentsSection.classList.remove('hidden');
                submitBtn.disabled = false;

                searchResultsContainer.classList.add('hidden');
            }
        });

        // Hide search results when clicking outside
        document.addEventListener('click', (e) => {
            if (!searchResultsContainer.contains(e.target) && e.target !== searchInput) {
                searchResultsContainer.classList.add('hidden');
            }
        });

        form.addEventListener('submit', function(event) {
            event.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'request_assistance');
            formData.append('program_type', 'Family');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';

            fetch('../actions/submit_registration.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success').then(() => {
                        window.location.href = 'submittedRegistration.php';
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
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Assistance Request';
            });
        });
    });
    </script>

</body>
</html>