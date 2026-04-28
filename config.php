<?php
// config.php

// Set the default timezone to match your database server's timezone.
// Example for Philippine Time (PHT). Change 'Asia/Manila' if your timezone is different.
date_default_timezone_set('Asia/Manila');


// config.php

// Root path of your project
define('ROOT_PATH', __DIR__);

// Shortcuts for common paths
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ADMIN_INCLUDES_PATH', INCLUDES_PATH . '/admin');

// ------------------------------
// Database configuration
// ------------------------------
define('DB_HOST', 'localhost');   // usually '127.0.0.1' or 'localhost'
define('DB_USER', 'root');        // your DB username
define('DB_PASS', '');            // your DB password
define('DB_NAME', 'cswd'); // your database name

// ------------------------------
// PDO Database connection
// ------------------------------
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw exceptions on errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // fetch as assoc array by default
        PDO::ATTR_EMULATE_PREPARES   => false,                  // use real prepared statements
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// --- Application-wide Settings ---
const ASSISTANCE_AMOUNTS = [
    'Medical' => 5000.00,
    'PWD' => 3000.00,
    'Burial' => 10000.00,
    'Family' => 2500.00,
];