<?php
echo "Admin hashed: " . password_hash('admin@123', PASSWORD_DEFAULT) . "<br>";
echo "Employee hashed: " . password_hash('admin@123', PASSWORD_DEFAULT);
?>
