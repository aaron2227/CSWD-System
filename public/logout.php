<?php
/**
 * Destroys the user's session and redirects to the login page.
 */
session_start();
session_unset();
session_destroy();

// Redirect to the login page, assuming it's at the root of the public directory or project root.
header("Location: ../index.php");
exit();
