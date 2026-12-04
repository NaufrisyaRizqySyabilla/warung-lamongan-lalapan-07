<?php

require_once __DIR__ . '/../includes/functions.php';

// menghapus seluruh data session
$_SESSION = [];

// menghancurkan session
session_destroy();

// kembali ke halaman login
header('Location: login.php');
exit;

