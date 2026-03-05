<?php
//$conn = mysqli_connect('localhost', 'u178985355_Arch', 'Asta_Nav2026', 'u178985355_asta_nav') or die('Connection Failed');
$conn = mysqli_connect('localhost', 'root', '', 'astanav') or die('Connection Failed');
mysqli_set_charset($conn, "utf8mb4");
date_default_timezone_set('Asia/Manila');
