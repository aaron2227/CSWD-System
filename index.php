<?php
session_start();

// Check if the user is already logged in and redirect them to their dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['user_type'])) {
    switch ($_SESSION['user_type']) {
        case 'admin':
        case 'superadmin':
            header('Location: public/admin/dashboard.php');
            exit;
        case 'user':
            if (isset($_SESSION['program_type'])) {
                $program_folder = strtolower($_SESSION['program_type']);
                // Handle the specific folder name for the 'Family' program
                if ($program_folder === 'family') {
                    $program_folder = 'headofFamily';
                }
                header("Location: public/{$program_folder}/dashboard.php");
                exit;
            }
            break;
    }
}
include_once 'config.php';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSWD Programs</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            @apply bg-gray-100;
        }

        
    </style>
</head>
<body class="flex flex-col min-h-screen">
    <!-- Header -->
    <header class="bg-white shadow-sm p-4 md:px-8 flex items-center justify-between">
        <div class="flex items-center space-x-2">
            <i class="bi bi-house-door-fill h-6 w-6 text-indigo-600"></i>
            <span class="text-xl font-semibold text-gray-800">CSWD Programs</span>
        </div>
        <div class="flex items-center space-x-2">
            <button class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md text-sm transition duration-300 ease-in-out shadow-sm" id="userLoginBtn">
                Login
            </button>
            <button class="" id="userSignUpBtn">
            </button>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow container mx-auto p-4 md:p-8 flex items-center justify-center">
        <div class="text-center w-full max-w-4xl">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-2">Welcome to CSWD Programs Portal</h1>
            <p class="text-lg text-gray-600 mb-10 max-w-2xl mx-auto">City Social Welfare and Development Programs for citizens in need. Please login to access program registration and benefits.</p>

            <!-- Card Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Card 1: PWD Assistance -->
                <div class="program-card bg-white rounded-xl shadow-lg p-6 flex flex-col items-center text-center transition-transform transform hover:scale-105 border-t-4 border-t-blue-500 cursor-pointer" data-program="PWD" data-program-name="PWD Assistance">
                    <!-- Icon for PWD Assistance -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-blue-500 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <h2 class="text-lg font-semibold text-gray-800">PWD Assistance</h2>
                    <p class="text-sm text-gray-500 mt-1">Support for Persons with Disabilities</p>
                </div>

                <!-- Card 2: Medical Assistance -->
                <div class="program-card bg-white rounded-xl shadow-lg p-6 flex flex-col items-center text-center transition-transform transform hover:scale-105 border-t-4 border-t-green-500 cursor-pointer" data-program="Medical" data-program-name="Medical Assistance">
                    <!-- Icon for Medical Assistance -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-green-500 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16M11 5v4m2-4v4m-2 4v4m2-4v4m-2 4v4m2-4v4M12 18v-4" />
                    </svg>
                    <h2 class="text-lg font-semibold text-gray-800">Medical Assistance</h2>
                    <p class="text-sm text-gray-500 mt-1">Hospital and medical bill support</p>
                </div>

                <!-- Card 3: Family Assistance -->
                <div class="program-card bg-white rounded-xl shadow-lg p-6 flex flex-col items-center text-center transition-transform transform hover:scale-105 border-t-4 border-t-purple-500 cursor-pointer" data-program="Family" data-program-name="Family Assistance">
                    <!-- Icon for Family Assistance -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-purple-500 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 00-1 1h-3m-6 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z" />
                    </svg>
                    <h2 class="text-lg font-semibold text-gray-800">Family Assistance</h2>
                    <p class="text-sm text-gray-500 mt-1">Support for heads of families</p>
                </div>

                <!-- Card 4: Burial Assistance -->
                <div class="program-card bg-white rounded-xl shadow-lg p-6 flex flex-col items-center text-center transition-transform transform hover:scale-105 border-t-4 border-t-gray-500 cursor-pointer" data-program="Burial" data-program-name="Burial Assistance">
                    <!-- Icon for Burial Assistance -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-500 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h2 class="text-lg font-semibold text-gray-800">Burial Assistance</h2>
                    <p class="text-sm text-gray-500 mt-1">Support for funeral expenses</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-gray-400 p-4 md:px-8 flex flex-col md:flex-row items-center justify-between mt-8">
        <div class="text-center md:text-left mb-2 md:mb-0">
            <h3 class="font-semibold text-white">CSWD Programs</h3>
            <p class="text-sm">City Social Welfare and Development</p>
        </div>
        <div class="text-sm text-center md:text-right">
            © 2023 CSWD. All rights reserved.
        </div>
    </footer>



      <!-- JavaScript for modal and logic -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const userLoginBtn = document.getElementById('userLoginBtn');
            const userSignUpBtn = document.getElementById('userSignUpBtn');
            const programCards = document.querySelectorAll('.program-card');

            // Function to show the login modal
            const showLoginModal = (title, programType = null) => {
                Swal.fire({
                    title: title,
                    html: `
                        <div class="flex flex-col space-y-4 text-left p-4">
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">Email/Username</label>
                                <input id="email" type="email" placeholder="john.doe@example.com" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                <input id="password" type="password" placeholder="••••••••" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Login',
                    confirmButtonColor: '#2563eb', // Equivalent to bg-blue-600
                    cancelButtonColor: '#ef4444', // Equivalent to bg-red-500
                    reverseButtons: true,
                    focusConfirm: false,
                    preConfirm: () => {
                        const email = document.getElementById('email').value;
                        const password = document.getElementById('password').value;
                        if (!email || !password) {
                            Swal.showValidationMessage('Please enter both email and password');
                            return false;
                        }
                        return { email: email, password: password, programType: programType };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('login.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(result.value)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Success!',
                                    text: data.message,
                                    icon: 'success',
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.href = data.redirect;
                                });
                            } else {
                                Swal.fire('Error', data.message, 'error');
                            }
                        });
                    }
                });
            };

             // Function to show the register modal
            const showRegisterModal = (title, programType = '') => {
                Swal.fire({
                    title: title,
                    html: `
                        <div class="flex flex-col space-y-4 text-left p-4">
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">Email/Username</label>
                                <input id="email" type="email" placeholder="john.doe@example.com" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                <input id="password" type="password" placeholder="••••••••" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                            <div>
                                <label for="confirm-password" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                                <input id="confirm-password" type="password" placeholder="••••••••" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                            </div>
                            <div>
                                <label for="program-type" class="block text-sm font-medium text-gray-700">Account Type</label>
                                <select id="program-type" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                                    <option value="" disabled ${programType ? '' : 'selected'}>Select an account type</option>
                                    <option value="Medical" ${programType === 'Medical' ? 'selected' : ''}>Medical Assistance</option>
                                    <option value="PWD" ${programType === 'PWD' ? 'selected' : ''}>PWD Program</option>
                                    <option value="Burial" ${programType === 'Burial' ? 'selected' : ''}>Burial Assistance</option>
                                    <option value="Family" ${programType === 'Family' ? 'selected' : ''}>Head Of Family</option>
                                </select>
                            </div>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Register',
                    confirmButtonColor: '#2563eb', // Equivalent to bg-blue-600
                    cancelButtonColor: '#ef4444', // Equivalent to bg-red-500
                    reverseButtons: true,
                    focusConfirm: false,
                    preConfirm: () => {
                        const email = document.getElementById('email').value;
                        const password = document.getElementById('password').value;
                        const confirmPassword = document.getElementById('confirm-password').value;
                        const programType = document.getElementById('program-type').value;

                        if (!email || !password || !confirmPassword || !programType) {
                            Swal.showValidationMessage('Please fill out all fields, including account type.');
                            return false;
                        }
                        if (password !== confirmPassword) {
                            Swal.showValidationMessage('Passwords do not match');
                            return false;
                        }
                        return { email: email, password: password, programType: programType };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('public/actions/register.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(result.value)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Success!',
                                    text: data.message,
                                    icon: 'success'
                                }).then(() => {
                                    showLoginModal('User Login'); // Show login modal after successful registration
                                });
                            } else {
                                Swal.fire('Error', data.message, 'error');
                            }
                        });
                    }
                });
            };

            // Function to show the program action modal
            const showProgramActionModal = (programValue, programName) => {
                Swal.fire({
                    title: programName,
                    text: 'Do you want to log in or sign up for this program?',
                    icon: 'question',
                    showDenyButton: true,
                    confirmButtonText: 'Log in',
                    denyButtonText: "Close",
                    confirmButtonColor: '#1f2937', // gray-800
                    denyButtonColor: '#2563eb', // blue-600
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Login
                        showLoginModal(`Login for ${programName}`, programValue);
                    }
                });
            };
   
            // Event listeners for the login buttons
            userLoginBtn.addEventListener('click', () => {
                showLoginModal('User Login');
            });

            userSignUpBtn.addEventListener('click', () => {
                showRegisterModal('Register');
            });

            // Event listeners for program cards
            programCards.forEach(card => {
                card.addEventListener('click', () => {
                    const programValue = card.dataset.program;
                    const programName = card.dataset.programName;
                    showProgramActionModal(programValue, programName);
                });
            });
        });
    </script>

</body>
</html>
