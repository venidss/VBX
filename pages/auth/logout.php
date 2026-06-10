<?php
session_start();
session_unset();
session_destroy();
header("Location: /capstone/pages/auth/login.php");
exit();
?>
<!DOCTYPE html>