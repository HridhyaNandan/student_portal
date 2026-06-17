<?php
// index.php — redirect to login
require_once 'includes/config.php';
header("Location: " . BASE_URL . "/login.php");
exit();
?>
