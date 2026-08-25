<?php
/**
 * Admin entry point — redirects to the main dashboard
 */
require_once __DIR__ . '/../config/constants.php';
header('Location: ' . BASE_URL . 'manage/dashboard.php');
exit;
