<?php
session_start();

// Unset only user session variables
unset($_SESSION['user_id']);
unset($_SESSION['username']);
unset($_SESSION['email']); 

// (Keep admin session alive)
header("Location: login.php");
exit();
?>
