<?php
// session_start();

$host = '<DB_SERVER>';
$username = '<USERNAME>';
$password = '<PASS>';
$dbname = '<DATABASE>';

$conn = mysqli_connect($host, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
