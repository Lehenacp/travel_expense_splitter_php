<?php
require_once __DIR__ . '/config/database.php'; // defines BASE_URL
require_once __DIR__ . '/includes/auth.php';
logoutUser();
header('Location: ' . BASE_URL . '/login.php');
exit;
