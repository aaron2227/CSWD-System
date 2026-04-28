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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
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

            $family_mapping_data = [];
            $barangays = [];

           try {
                // Fetch all barangays directly from the barangay table
                $barangay_stmt = $pdo->query("SELECT barangay_name FROM barangay ORDER BY barangay_name ASC");
                $barangays = $barangay_stmt->fetchAll(PDO::FETCH_COLUMN);

                // 1. Fetch all families and their head's name
                $sql = "
                    SELECT 
                        f.family_id, f.family_name,
                        h.house_number,
                        b.barangay_name,
                        m.first_name AS head_first_name,
                        m.last_name AS head_last_name
                    FROM family f
                    LEFT JOIN house h ON f.house_id = h.house_id
                    LEFT JOIN barangay b ON h.barangay_id = b.barangay_id
                    LEFT JOIN member m ON f.head_member_id = m.member_id
                    ORDER BY b.barangay_name, h.house_number, f.family_name
                ";
                $stmt = $pdo->query($sql);
                $families = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // 2. Fetch all members and group by family_id
                $sql_members = "SELECT family_id, first_name, last_name, relationship_to_head, birthdate FROM member ORDER BY relationship_to_head";
                $stmt_members = $pdo->query($sql_members);
                $all_members = $stmt_members->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);

                // 3. Fetch all assistance and group by family_id
                $sql_assistance = "SELECT a.family_id, m.first_name, m.last_name, a.type, a.status, a.request_date FROM assistance a JOIN member m ON a.member_id = m.member_id ORDER BY a.family_id, a.request_date DESC";
                $stmt_assistance = $pdo->query($sql_assistance);
                $all_assistance = $stmt_assistance->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC); // Group by family_id

                // 4. Structure the data for JavaScript
                foreach ($families as $family) {
                    $barangay = $family['barangay_name'];
                    $house_number = $family['house_number'] ?: 'N/A'; // Use 'N/A' if house number is null
                    $family_id = $family['family_id'];

                    $family_mapping_data[$barangay][$house_number][$family_id] = [
                        'family_name' => $family['family_name'],
                        'head_of_family' => trim($family['head_first_name'] . ' ' . $family['head_last_name']),
                        'members' => $all_members[$family_id] ?? [],
                        'assistance' => $all_assistance[$family_id] ?? []
                    ];
                }
            } catch (PDOException $e) {
                error_log("Family Mapping DB Error: " . $e->getMessage());
                // Display a user-friendly error message
                echo '<div class="p-4 bg-red-100 text-red-800">Error fetching family data. Please check the logs.</div>';
            }
            include_once '../../includes/header.php';
        ?>
        <!-- Family Mapping Content -->
        <div class=" p-4 md:p-8">
            <div class="mb-6 border-b border-gray-200">
                <ul class="flex flex-wrap -mb-px text-sm font-medium text-center" id="myTab" role="tablist">
                    <li class="mr-2" role="presentation">
                        <button class="inline-block p-4 border-b-2 rounded-t-lg" id="mapping-tab" type="button" role="tab" aria-controls="mapping" aria-selected="true">Family Mapping</button>
                    </li>
                    <li class="mr-2" role="presentation">
                        <button class="inline-block p-4 border-b-2 rounded-t-lg hover:text-gray-600 hover:border-gray-300" id="budget-tab" type="button" role="tab" aria-controls="budget" aria-selected="false">Budget History</button>
                    </li>
                </ul>
            </div>

            <!-- Tab Content -->
            <div id="tabContent">

            <!-- Family Mapping Tab -->
            <div id="mapping" role="tabpanel" aria-labelledby="mapping-tab" class="tab-content active">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Barangay Selection -->
                <div class="lg:col-span-1 bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Select Barangay</h3>
                    <div class="space-y-4">
                        <!-- <div>
                            <label for="search-barangay" class="block text-sm font-medium text-gray-700">Search barangay</label>
                            <input id="search-barangay" type="text" placeholder="Search barangay..." class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div> -->
                        <div>
                            <label for="select-barangay" class="block text-sm font-medium text-gray-700">Select a Barangay</label>
                            <select id="select-barangay" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="all">All Barangays</option>
                                <?php foreach ($barangays as $b): ?>
                                    <option value="<?php echo htmlspecialchars($b); ?>"><?php echo htmlspecialchars($b); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="search-house" class="block text-sm font-medium text-gray-700">Search by House Number</label>
                            <input id="search-house" type="text" placeholder="e.g., 123 or P-1" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                    </div>
                </div>
                
                <!-- Family Mapping Map -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Family Mapping</h3>
                    <p class="text-sm text-gray-500 mb-6">Barangay Map - Click house numbers to view families</p>
                    
                    <div id="house-blocks-container" class="flex flex-wrap gap-4 justify-start">
                        <!-- House number blocks -->
                    </div>
                </div>
            </div>
            </div>

            <!-- Budget History Tab -->
            <div id="budget" role="tabpanel" aria-labelledby="budget-tab" class="tab-content">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Budget Allocation History</h3>
                    <p class="text-sm text-gray-500 mb-6">Donut chart showing budget distribution across different programs.</p>
                    <div class="max-w-md mx-auto">
                        <canvas id="budgetDonutChart"></canvas>
                    </div>
                </div>
            </div>

            </div>
        </div>
    </div>
 <!-- The Modal -->
    <div id="house-details-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-gray-600 bg-opacity-50">
        <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-xl max-h-4/5 overflow-y-auto transform transition-all sm:my-8 sm:align-middle sm:max-w-lg">
            <!-- Modal Header -->
            <div class="flex justify-between items-center pb-3 border-b border-gray-200">
                <h3 class="text-2xl font-semibold text-gray-900">House Details</h3>
                <button id="close-modal" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <!-- Modal Content -->
            <div id="modal-content-container" class="mt-4 space-y-4">
                <!-- Dynamic content will be injected here -->
            </div>
        </div>
    </div>

    <!-- JavaScript to toggle sidebar and modal -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
        // Modal logic
        const modal = document.getElementById('house-details-modal');
        const closeModalBtn = document.getElementById('close-modal');
        const modalHouseNumber = document.getElementById('modal-house-number');
        const modalTotalFamilies = document.getElementById('modal-total-families');
        const modalContentContainer = document.getElementById('modal-content-container');
        const houseBlocksContainer = document.getElementById('house-blocks-container');
        const barangaySelect = document.getElementById('select-barangay');
        const houseSearchInput = document.getElementById('search-house');

        // Get data from PHP
        const familyData = <?php echo json_encode($family_mapping_data); ?>;

        function renderHouseBlocks(barangay, houseFilter = '') {
            houseBlocksContainer.innerHTML = '';
            let totalHousesFound = 0;

            const barangaysToRender = (barangay === 'all') ? Object.keys(familyData) : [barangay];

            barangaysToRender.forEach(currentBarangay => {
                const houses = familyData[currentBarangay] || {};
                let houseIds = Object.keys(houses);
        
                if (houseFilter) {
                    houseIds = houseIds.filter(id => id.toLowerCase().includes(houseFilter.toLowerCase()));
                }

                if (houseIds.length > 0) {
                    totalHousesFound += houseIds.length;
                }

                houseIds.forEach(houseId => {
                    const houseBlock = document.createElement('div');
                    houseBlock.className = 'house-block w-24 h-24 flex items-center justify-center bg-purple-500 text-white font-bold text-xl rounded-lg shadow-md cursor-pointer hover:scale-105 transition-transform duration-200';
                    houseBlock.dataset.houseId = houseId;
                    houseBlock.dataset.barangay = currentBarangay;
                    houseBlock.textContent = houseId;
                    houseBlocksContainer.appendChild(houseBlock);
                });
            });

            if (totalHousesFound === 0) {
                houseBlocksContainer.innerHTML = '<p class="text-gray-500">No matching houses found for this barangay.</p>';
            }
        }
    
        houseBlocksContainer.addEventListener('click', (event) => {
            const block = event.target.closest('.house-block');
            if (!block) return;
    
            const houseId = block.dataset.houseId;
            const barangay = block.dataset.barangay;
            const familiesInHouse = familyData[barangay][houseId];
            const familyCount = Object.keys(familiesInHouse).length;
    
            if (familiesInHouse) {
                // Clear and repopulate modal content
                modalContentContainer.innerHTML = '';
    
                // House Info Card (Blue Header)
                const houseInfoCard = document.createElement('div');
                houseInfoCard.className = 'bg-blue-50 p-4 rounded-lg';
                houseInfoCard.innerHTML = `
                    <h4 class="text-lg font-semibold text-blue-800">House #${houseId}</h4>
                    <p class="text-sm text-blue-600">Total Families: ${familyCount}</p>
                `;
                modalContentContainer.appendChild(houseInfoCard);
    
                // Loop through each family in the house
                for (const familyId in familiesInHouse) {
                    const familyInfo = familiesInHouse[familyId];
                    const familyCard = document.createElement('div');
                    familyCard.className = 'bg-gray-50 p-4 rounded-lg shadow-sm';

                    let membersTableHTML = '';
                    const members = familyInfo.members.filter(m => m.relationship_to_head !== 'Head');
                    const totalMembers = familyInfo.members.length;
    
                    if (totalMembers > 0) {
                        membersTableHTML = `
                        <div id="members-table-container-${familyId}" class="hidden mt-4 overflow-x-auto">
                            <table class="min-w-full text-sm bg-white rounded-lg shadow">
                                <thead class="bg-gray-200">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-medium text-gray-600">Name</th>
                                        <th class="px-4 py-2 text-left font-medium text-gray-600">Relationship</th>
                                        <th class="px-4 py-2 text-left font-medium text-gray-600">Age</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;
                        members.forEach(member => {
                            let age = 'N/A';
                            if (member.birthdate) {
                                const birthDate = new Date(member.birthdate);
                                const ageDiffMs = Date.now() - birthDate.getTime();
                                const ageDate = new Date(ageDiffMs);
                                age = Math.abs(ageDate.getUTCFullYear() - 1970);
                            }
                            membersTableHTML += `
                            <tr class="border-b border-gray-200">
                                <td class="px-4 py-2">${member.first_name || ''} ${member.last_name || ''}</td>
                                <td class="px-4 py-2">${member.relationship_to_head}</td>
                                <td class="px-4 py-2">${age}</td>
                            </tr>
                        `;
                        });
                        membersTableHTML += `
                                </tbody>
                            </table>
                        </div>
                    `;
                    }
    
                    let assistanceHTML = '';
                    if (familyInfo.assistance && familyInfo.assistance.length > 0) {
                        assistanceHTML = `
                        <div class="mt-4">
                            <h6 class="font-semibold text-gray-700 text-sm mb-2">Assistance History</h6>
                            <div class="max-h-48 overflow-y-auto border rounded-lg">
                                <table class="min-w-full text-sm bg-white rounded-lg shadow">
                                    <thead class="bg-gray-200">
                                        <tr>
                                            <th class="px-4 py-2 text-left font-medium text-gray-600">Date</th>
                                            <th class="px-4 py-2 text-left font-medium text-gray-600">Member</th>
                                            <th class="px-4 py-2 text-left font-medium text-gray-600">Type</th>
                                            <th class="px-4 py-2 text-left font-medium text-gray-600">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                        `;
                        familyInfo.assistance.forEach(assist => {
                            let pillColor = 'bg-gray-100 text-gray-800';
                            if (assist.status === 'Approved' || assist.status === 'Released') pillColor = 'bg-green-100 text-green-800';
                            if (assist.status === 'Denied') pillColor = 'bg-red-100 text-red-800';
                            if (assist.status === 'Pending' || assist.status === 'Submitted') pillColor = 'bg-yellow-100 text-yellow-800';
                            const requestDate = new Date(assist.request_date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
                            assistanceHTML += `
                                <tr class="border-b border-gray-200">
                                    <td class="px-4 py-2">${requestDate}</td>
                                    <td class="px-4 py-2">${assist.first_name} ${assist.last_name}</td>
                                    <td class="px-4 py-2">${assist.type}</td>
                                    <td class="px-4 py-2"><span class="px-2 py-1 text-xs font-semibold rounded-full ${pillColor}">${assist.status}</span></td>
                                </tr>
                            `;
                        });
                        assistanceHTML += `</tbody></table></div></div>`;
                    } else {
                        assistanceHTML = '<span class="text-xs text-gray-500">No assistance records</span>';
                    }
    
                    familyCard.innerHTML = `
                    <h5 class="font-bold text-lg">${familyInfo.family_name}</h5>
                    <p class="text-sm text-gray-600">Head: ${familyInfo.head_of_family}</p>
                    <div class="members-toggle flex justify-between items-center cursor-pointer mt-1 group" data-family-id="${familyId}">
                        <p class="text-sm text-gray-600">Total Members: ${totalMembers}</p>
                        ${members.length > 0 ? `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>` : ''}
                    </div>
                    ${membersTableHTML} 
                    ${assistanceHTML}
                `;
                    modalContentContainer.appendChild(familyCard);
                }
    
                modal.classList.remove('hidden');
            }
        });

        closeModalBtn.addEventListener('click', () => {
            modal.classList.add('hidden');
        });

        modal.addEventListener('click', (event) => {
            // Close modal if clicking on the background
            if (event.target === modal) {
                modal.classList.add('hidden');
            }

            // Handle member list toggle
            const toggle = event.target.closest('.members-toggle');
            if (toggle) {
                const familyId = toggle.dataset.familyId;
                const icon = toggle.querySelector('svg');
                const tableContainer = modal.querySelector(`#members-table-container-${familyId}`);
                if (tableContainer) {
                    tableContainer.classList.toggle('hidden');
                }
                if (icon) {
                    icon.classList.toggle('rotate-180');
                }
            }
        });

        barangaySelect.addEventListener('change', () => {
            houseSearchInput.value = ''; // Reset house search on barangay change
            renderHouseBlocks(barangaySelect.value, '');
        });

        houseSearchInput.addEventListener('input', () => {
            renderHouseBlocks(barangaySelect.value, houseSearchInput.value);
        });

        // Initial load
        if (barangaySelect.value) {
            renderHouseBlocks(barangaySelect.value, '');
        }

        // Tab logic
            const tabs = document.querySelectorAll('[role="tab"]');
            const tabContents = document.querySelectorAll('.tab-content');

            const activeClasses = 'border-blue-600 text-blue-600';
            const inactiveClasses = 'border-transparent hover:text-gray-600 hover:border-gray-300';

            function switchTab(activeTab) {
                tabs.forEach(tab => {
                    const isSelected = tab === activeTab;
                    tab.setAttribute('aria-selected', isSelected);
                    if (isSelected) {
                        tab.classList.remove(...inactiveClasses.split(' '));
                        tab.classList.add(...activeClasses.split(' '));
                    } else {
                        tab.classList.remove(...activeClasses.split(' '));
                        tab.classList.add(...inactiveClasses.split(' '));
                    }
                });

                tabContents.forEach(content => {
                    if (content.id === activeTab.getAttribute('aria-controls')) {
                        content.classList.add('active');
                    } else {
                        content.classList.remove('active');
                    }
                });
            }

            tabs.forEach(tab => {
                tab.addEventListener('click', function () {
                    switchTab(this);
                });
            });

            // Initialize first tab
            switchTab(document.getElementById('mapping-tab'));

            // Chart.js logic for Budget History
            const ctx = document.getElementById('budgetDonutChart').getContext('2d');
            const budgetDonutChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Medical Assistance', 'Family Support', 'PWD Assistance', 'Burial Assistance', 'Educational Support'],
                    datasets: [{
                        label: 'Budget Allocation (PHP)',
                        // Replace with your actual data from the database
                        data: [120000, 150000, 75000, 50000, 90000],
                        backgroundColor: [
                            'rgba(54, 162, 235, 0.8)', // Blue
                            'rgba(75, 192, 192, 0.8)', // Green
                            'rgba(153, 102, 255, 0.8)',// Purple
                            'rgba(255, 159, 64, 0.8)', // Orange
                            'rgba(255, 206, 86, 0.8)'  // Yellow
                        ],
                        borderColor: [
                            'rgba(255, 255, 255, 1)'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Program Budget Distribution'
                        }
                    }
                }
            });
        });
    </script>

</body>
</html>
