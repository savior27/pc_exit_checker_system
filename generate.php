<?php
$password = "166008"; // your plain password
$hash = password_hash($password, PASSWORD_DEFAULT);
echo $hash;
?>