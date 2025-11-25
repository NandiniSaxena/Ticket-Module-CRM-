<?php
$host = "127.0.0.1:3308";
$user = "root"; 
$pass = ""; 
$db   = "ticket_crm";  // database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
