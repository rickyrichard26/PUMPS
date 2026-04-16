<?php
require 'db_connection.php';

$sql = "UPDATE users 
        SET role = 1, banned_until = NULL, ban_reason = NULL 
        WHERE role = 4 AND banned_until IS NOT NULL AND banned_until <= NOW()";

$conn->query($sql);
?>
