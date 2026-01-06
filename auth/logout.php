<?php
/**
 * تسجيل الخروج
 */

require_once '../includes/session-manager.php';

// تسجيل الخروج
logoutUser();

// توجيه إلى الصفحة الرئيسية
header('Location: ' . SITE_URL . '/');
exit;
?>