<?php
/**
 * This script automatically cancels (sets to 'Denied') any 'Submitted' assistance requests
 * that are older than 15 minutes.
 * 
 * This uses a "lazy" update approach, meaning it only runs when a page including it is loaded.
 * For a more robust solution, this query should be run by a server cron job every minute.
 */

// if (isset($pdo)) { // Ensure $pdo is available
//     $sql = "UPDATE assistance 
//             SET status = 'Denied', remarks = 'Request automatically cancelled after 15 minutes of no action.' 
//             WHERE status = 'Submitted' AND request_date < NOW() - INTERVAL 15 MINUTE";
//     $pdo->exec($sql);
// }
?>
