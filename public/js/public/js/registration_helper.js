// Reusable script for registration pages (Medical, PWD, Burial, etc.)

// --- Cooldown Timer Logic ---
function startCooldownTimer(duration, timerElement, formElement) {
    let timer = duration;
    const submitButton = formElement.querySelector('button[type="submit"]');
    const cooldownContainer = document.getElementById('cooldown-timer-container');

    if (!cooldownContainer || !submitButton) return;

    cooldownContainer.classList.remove('hidden');
    submitButton.disabled = true;
    submitButton.classList.add('opacity-50', 'cursor-not-allowed');

    const interval = setInterval(() => {
        const minutes = Math.floor(timer / 60);
        const seconds = timer % 60;

        timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

        if (--timer < 0) {
            clearInterval(interval);
            cooldownContainer.classList.add('hidden');
            submitButton.disabled = false;
            submitButton.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }, 1000);
}

document.addEventListener('DOMContentLoaded', function() {
    // Check for cooldown status on page load
    fetch('../actions/get_user_cooldown_status.php')
        .then(res => res.json())
        .then(data => {
            if (data.cooldown_active && data.remaining_seconds > 0) {
                const timerDisplay = document.getElementById('cooldown-timer');
                const mainForm = document.getElementById('registration-form');
                if (timerDisplay && mainForm) {
                    startCooldownTimer(data.remaining_seconds, timerDisplay, mainForm);
                }
            }
        }).catch(err => console.error("Could not fetch cooldown status:", err));

    // --- Element Cache ---
    const elements = {
        searchInput: document.getElementById('search-member'),
        searchResults: document.getElementById('search-results'),
        memberIdInput: document.getElementById('member_id'),
        selectedInfo: document.getElementById('selected-member-info'),
        beneficiaryName: document.getElementById('beneficiary-name'),
        beneficiaryFamily: document.getElementById('beneficiary-family'),
        mainForm: document.getElementById('registration-form'),
        
        // Modals
        registerNewModal: document.getElementById('register-new-modal'),
        addMemberModal: document.getElementById('add-member-modal'),
        previewModal: document.getElementById('preview-family-modal'),

        // New Family Form
        newBeneficiaryForm: document.getElementById('new-beneficiary-form'),
        closeRegisterModalBtn: document.getElementById('close-register-modal-btn'),

        // Add Member Form
        addMemberForm: document.getElementById('add-member-form'),
        closeAddMemberBtn: document.getElementById('close-add-member-modal-btn'),
        familySearchInput: document.getElementById('search-family-head'),
        familySearchResults: document.getElementById('family-search-results'),
        memberDetailsStep: document.getElementById('member-details-step'),
        familySearchStep: document.getElementById('family-search-step'),

        // Preview Modal
        backToEditBtn: document.getElementById('back-to-edit-btn'),
        confirmSaveBtn: document.getElementById('confirm-save-btn'),
    };

    let searchTimeout;
    let currentFormDataForNewFamily = null;

    // --- Beneficiary Search Logic ---
    if (elements.searchInput) {
        elements.searchInput.addEventListener('keyup', () => {
            clearTimeout(searchTimeout);
            const query = elements.searchInput.value;

            if (query.length < 3) {
                elements.searchResults.classList.add('hidden');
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
                    elements.searchResults.innerHTML = '';
                    if (data.length > 0) {
                        data.forEach(member => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer';
                            div.textContent = `${member.first_name} ${member.last_name} (${member.family_name})`;
                            div.dataset.memberId = member.member_id;
                            div.dataset.fullName = `${member.first_name} ${member.last_name}`;
                            div.dataset.familyName = member.family_name;
                            div.dataset.isEligible = member.is_eligible;
                            div.dataset.eligibilityMessage = member.eligibility_message;
                            elements.searchResults.appendChild(div);
                        });
                    } else {
                        elements.searchResults.innerHTML = `
                            <div class="p-4 text-center text-gray-500">
                                <p>No members found.</p>
                                <button type="button" id="open-register-family-btn" class="mt-2 text-sm text-white bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-md">Register as New Family</button>
                                <button type="button" id="open-add-member-btn" class="mt-2 text-sm text-white bg-green-600 hover:bg-green-700 px-4 py-2 rounded-md">Add to Existing Family</button>
                            </div>`;
                    }
                    elements.searchResults.classList.remove('hidden');
                });
            }, 300);
        });
    }

    if (elements.searchResults) {
        elements.searchResults.addEventListener('click', (event) => {
            const target = event.target;
            if (target.dataset.memberId) {
                // Check eligibility before selecting
                if (target.dataset.isEligible === 'false' || !JSON.parse(target.dataset.isEligible)) {
                    Swal.fire('Ineligible Beneficiary', target.dataset.eligibilityMessage, 'warning');
                    elements.searchResults.classList.add('hidden');
                    return;
                }

                elements.memberIdInput.value = target.dataset.memberId;
                elements.beneficiaryName.textContent = target.dataset.fullName;
                elements.beneficiaryFamily.textContent = `Family: ${target.dataset.familyName}`;
                elements.selectedInfo.classList.remove('hidden');
                elements.searchResults.classList.add('hidden');
                elements.searchInput.value = target.dataset.fullName;
            }

            if (target.id === 'open-register-family-btn') {
                elements.registerNewModal.classList.remove('hidden');
                elements.searchResults.classList.add('hidden');
            }
            if (target.id === 'open-add-member-btn') {
                elements.addMemberModal.classList.remove('hidden');
                elements.searchResults.classList.add('hidden');
            }
        });
    }

    // --- Main Form Submission ---
    if (elements.mainForm) {
        elements.mainForm.addEventListener('submit', function(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);

            if (!formData.get('member_id')) {
                Swal.fire('Error!', 'Please search for and select a beneficiary.', 'error');
                return;
            }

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
                    Swal.fire('Success!', data.message, 'success').then(() => {
                        form.reset();
                        if (elements.selectedInfo) elements.selectedInfo.classList.add('hidden');
                        // Optionally redirect or clear file previews
                        document.querySelectorAll('[id$="-preview-container"]').forEach(c => c.innerHTML = '');
                    });
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Error!', 'An unexpected error occurred.', 'error');
            })
            .finally(() => {
                submitButton.disabled = false;
                // Reset button text based on program
                const programType = formData.get('program-type') || 'Default';
                const buttonTextMap = {
                    'Medical': 'Submit Medical Assistance Request',
                    'PWD': 'Register for Assistance',
                    'Burial': 'Register for Assistance'
                };
                submitButton.textContent = buttonTextMap[programType] || 'Submit Request';
            });
        });
    }

    // --- File Preview Logic ---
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

    // --- New Beneficiary (Family) Modal Logic ---
    if (elements.registerNewModal) {
        elements.closeRegisterModalBtn.addEventListener('click', () => elements.registerNewModal.classList.add('hidden'));
        elements.registerNewModal.addEventListener('click', (e) => {
            if (e.target === elements.registerNewModal) elements.registerNewModal.classList.add('hidden');
        });

        elements.newBeneficiaryForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (!this.checkValidity()) {
                Swal.fire('Incomplete Form', 'Please fill out all required fields.', 'warning');
                return;
            }
            currentFormDataForNewFamily = new FormData(this);
            
            // Populate and show preview modal
            const barangaySelect = document.getElementById('reg-barangay_id');
            const selectedBarangayName = barangaySelect.options[barangaySelect.selectedIndex].text;
            document.getElementById('preview-head-name').textContent = `${currentFormDataForNewFamily.get('first-name')} ${currentFormDataForNewFamily.get('last-name')}`;
            document.getElementById('preview-head-mobile').textContent = currentFormDataForNewFamily.get('mobile-number');
            document.getElementById('preview-head-address').textContent = `${currentFormDataForNewFamily.get('house-number')}, ${selectedBarangayName}`;
            document.getElementById('preview-members-list').innerHTML = '<li>No additional members added during this step.</li>';
            document.getElementById('preview-indigency-file').innerHTML = document.getElementById('reg-indigency-preview-container').innerHTML || '<span class="text-gray-500">No file selected</span>';
            document.getElementById('preview-valid-id-file').innerHTML = document.getElementById('reg-valid-id-preview-container').innerHTML || '<span class="text-gray-500">No file selected</span>';
            
            elements.registerNewModal.classList.add('hidden');
            elements.previewModal.classList.remove('hidden');
        });
    }

    // --- Preview Modal Logic ---
    if (elements.previewModal) {
        elements.backToEditBtn.addEventListener('click', () => {
            elements.previewModal.classList.add('hidden');
            elements.registerNewModal.classList.remove('hidden');
        });

        elements.confirmSaveBtn.addEventListener('click', () => {
            if (!currentFormDataForNewFamily) return;
            elements.confirmSaveBtn.disabled = true;
            elements.confirmSaveBtn.textContent = 'Saving...';

            currentFormDataForNewFamily.append('action', 'register_family');
            currentFormDataForNewFamily.append('program_type', 'Family');

            fetch('../actions/submit_registration.php', { method: 'POST', body: currentFormDataForNewFamily })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.new_member_id) {
                        Swal.fire('Success!', 'New beneficiary registered. You can now complete the assistance request.', 'success');
                        elements.memberIdInput.value = data.new_member_id;
                        const newFullName = `${currentFormDataForNewFamily.get('first-name')} ${currentFormDataForNewFamily.get('last-name')}`;
                        elements.beneficiaryName.textContent = newFullName;
                        elements.beneficiaryFamily.textContent = `Family: ${currentFormDataForNewFamily.get('last-name')} Family`;
                        elements.selectedInfo.classList.remove('hidden');
                        elements.searchInput.value = newFullName;
                        elements.previewModal.classList.add('hidden');
                        elements.newBeneficiaryForm.reset();
                    } else {
                        Swal.fire('Error!', data.message || 'Failed to register new beneficiary.', 'error');
                    }
                })
                .catch(err => Swal.fire('Error!', 'An unexpected network error occurred.', 'error'))
                .finally(() => {
                    elements.confirmSaveBtn.disabled = false;
                    elements.confirmSaveBtn.textContent = 'Confirm & Save';
                });
        });
    }

    // --- Add Member to Existing Family Modal Logic ---
    if (elements.addMemberModal) {
        let familySearchTimeout;
        elements.closeAddMemberBtn.addEventListener('click', () => elements.addMemberModal.classList.add('hidden'));
        elements.addMemberModal.addEventListener('click', (e) => {
            if (e.target === elements.addMemberModal) elements.addMemberModal.classList.add('hidden');
        });

        elements.familySearchInput.addEventListener('keyup', () => {
            clearTimeout(familySearchTimeout);
            const query = elements.familySearchInput.value;
            if (query.length < 3) { elements.familySearchResults.classList.add('hidden'); return; }

            familySearchTimeout = setTimeout(() => {
                fetch(`../actions/search_member.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `query=${encodeURIComponent(query)}&heads_only=true`
                })
                .then(res => res.json())
                .then(data => {
                    elements.familySearchResults.innerHTML = '';
                    if (data.length > 0) {
                        data.forEach(member => {
                            const div = document.createElement('div');
                            div.className = 'p-2 hover:bg-gray-100 cursor-pointer';
                            div.textContent = `${member.first_name} ${member.last_name} (${member.family_name})`;
                            div.dataset.familyId = member.family_id;
                            div.dataset.header = `Family: <strong>${member.family_name}</strong> <br> Head: <strong>${member.first_name} ${member.last_name}</strong>`;
                            div.dataset.members = member.members_list || 'No other members found.';
                            elements.familySearchResults.appendChild(div);
                        });
                    } else {
                        elements.familySearchResults.innerHTML = '<p class="p-2 text-gray-500">No matching families found.</p>';
                    }
                    elements.familySearchResults.classList.remove('hidden');
                });
            }, 300);
        });

        elements.familySearchResults.addEventListener('click', (e) => {
            const target = e.target.closest('[data-family-id]');
            if (target) {
                document.getElementById('add_member_family_id').value = target.dataset.familyId;
                document.getElementById('selected-family-header').innerHTML = target.dataset.header;
                document.getElementById('existing-members-list').innerHTML = `<hr class="my-2"><p class="font-medium text-gray-500">Existing Members:</p><p>${target.dataset.members}</p>`;
                elements.familySearchResults.classList.add('hidden');
                elements.familySearchInput.value = '';
                elements.memberDetailsStep.classList.remove('hidden');
                elements.familySearchStep.classList.add('hidden');
            }
        });

        elements.addMemberForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('../actions/add_new_member.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.new_member_id) {
                    Swal.fire('Success!', data.message, 'success');
                    elements.memberIdInput.value = data.new_member_id;
                    const newFullName = `${formData.get('first_name')} ${formData.get('last_name')}`;
                    elements.beneficiaryName.textContent = newFullName;
                    elements.beneficiaryFamily.textContent = `(New Member)`;
                    elements.selectedInfo.classList.remove('hidden');
                    elements.searchInput.value = newFullName;
                    elements.addMemberModal.classList.add('hidden');
                    this.reset();
                    elements.memberDetailsStep.classList.add('hidden');
                    elements.familySearchStep.classList.remove('hidden');
                } else { Swal.fire('Error!', data.message, 'error'); }
            }).catch(err => Swal.fire('Error!', 'An unexpected error occurred.', 'error'));
        });
    }

    // --- Initialize File Previews for all forms ---
    // Main form
    handleFilePreview('main-barangay-indigency-file', 'main-indigency-preview-container');
    handleFilePreview('main-valid-id-file', 'main-valid-id-preview-container');
    handleFilePreview('main-medical-certificate-file', 'main-medical-certificate-preview-container');
    handleFilePreview('main-hospital-bill-file', 'main-hospital-bill-preview-container');
    // PWD/Burial specific IDs
    handleFilePreview('main-barangay-indigency-file-input', 'main-indigency-preview-container');
    handleFilePreview('main-valid-id-file-input', 'main-valid-id-preview-container');
    handleFilePreview('main-medical-certificate-file-input', 'main-medical-certificate-preview-container');
    // New registration modal
    handleFilePreview('reg-barangay-indigency-file', 'reg-indigency-preview-container');
    handleFilePreview('reg-valid-id-file', 'reg-valid-id-preview-container');
});
