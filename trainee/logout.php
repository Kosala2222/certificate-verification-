<?php
require_once __DIR__ . '/includes/auth.php';
logout_trainee();
header("Location: login.php");
exit;
