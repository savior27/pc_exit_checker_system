<?php
include 'config.php';
session_destroy(); // Destroy session
header("Location: verify.php");
exit();
?>