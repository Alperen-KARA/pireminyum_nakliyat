<?php
session_start();
unset($_SESSION['tasima_giris'], $_SESSION['tasima_email'], $_SESSION['tasima_adi'], $_SESSION['tasima_pozisyon']);
header("Location: tasima-login.php");
exit();
?>
