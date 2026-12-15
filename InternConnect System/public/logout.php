<?php
require_once __DIR__.'/../config/config.php';
secureSessionStart();
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
