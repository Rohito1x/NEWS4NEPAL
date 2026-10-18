<?php
require_once __DIR__ . '/../backend/core/Auth.php';
Auth::logout();
header('Location: login.php');
exit;
