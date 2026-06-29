

<?php
/*
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "student_pc_exit";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
    */


session_start();

$conn = mysqli_connect("localhost", "root", "", "student_pc_exit");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>

