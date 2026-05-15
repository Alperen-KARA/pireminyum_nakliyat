<?php
session_start();
unset($_SESSION['sofor_giris'], $_SESSION['sofor_email'], $_SESSION['sofor_adi']);
header("Location: sofor-login.php");
exit();
?>
