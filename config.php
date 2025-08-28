<?php
$host = 'localhost';
$dbname = 'employment_agency';
$username = 'root';
$password = '';

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Функція для захисту від SQL-ін'єкцій
function sanitize($conn, $data) {
    return $conn->real_escape_string(trim($data));
}

session_start();
?>