<?php
// Simple password hash generator
$password = "123456"; // replace with any password
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Password: $password<br>";
echo "Hash: $hash<br>";
?>
