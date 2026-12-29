<?php
session_start();

// menghapus session
session_unset();
session_destroy();

header("location:login.php");
exit;
