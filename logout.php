<?php
session_start();
session_destroy();
header("Location: crm.php");
exit;
?>
