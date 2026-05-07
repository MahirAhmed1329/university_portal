<?php
// Only start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli("localhost", "root", "", "portal");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Only declare clean_input() if it doesn't already exist
if (!function_exists('clean_input')) {
    function clean_input($data) {
        return htmlspecialchars(stripslashes(trim($data)));
    }
}

// Handle database errors
function handle_db_error($e, $message = "Database error") {
    if ($e->getCode() == 1062) { // Duplicate entry error code
        return "Input Already Taken";
    }
    return $message . ": " . $e->getMessage();
}

// Grade mapping for forms
$grade_map = [
    'A+' => 4.0, 'A' => 3.75, 'A-' => 3.5,
    'B+' => 3.25, 'B' => 3.0, 'B-' => 2.75,
    'C+' => 2.5, 'C' => 2.25, 'C-' => 2.0,
    'D' => 1.0, 'F' => 0.0
];
?>