<?php
session_start();
session_unset(); 
session_destroy(); 

header("Location: /LandingPage/index.php");
exit();
?>
