<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/models/Auth.php';

$auth = new Auth();
$auth->logout();

header('Location: ' . BASE_URL . 'index.php');
exit;
