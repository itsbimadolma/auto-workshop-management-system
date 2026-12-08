<?php
require 'config/database.php';
$p1 = password_hash('admin123', PASSWORD_DEFAULT);
$p2 = password_hash('password01', PASSWORD_DEFAULT);
$conn->query("UPDATE users SET password='$p1' WHERE email='admin@workshop.com'");
$conn->query("UPDATE users SET password='$p2' WHERE email='rambabu@workshop.com'");
echo 'Done';
?>
