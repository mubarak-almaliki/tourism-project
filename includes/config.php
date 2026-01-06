<?php
// /
//  * ملف إعدادات الموقع - النسخة المبسطة
//  */

// ==================== إعدادات أساسية ====================

// تفعيل الأخطاء في التطوير فقط
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ==================== إدارة الجلسات ====================

if (session_status() === PHP_SESSION_NONE) {
    session_name('tourism_sess');
    session_start();
}

// ==================== إعدادات التطبيق ====================

// معلومات الموقع
define('SITE_NAME', 'السياحة العربية');
define('SITE_URL', 'http://localhost/tourism-project');
define('SITE_EMAIL', 'info@tourism.com');
define('TIMEZONE', 'Asia/Riyadh');

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'tourism_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// إعدادات المسارات
define('ROOT_PATH', realpath(dirname(__FILE__) . '/..') . '/');
define('UPLOAD_PATH', ROOT_PATH . 'uploads/');
define('ASSETS_PATH', SITE_URL . '/assets/');

// إعدادات تحميل الملفات
define('MAX_FILE_SIZE', 20 * 1024 * 1024); // 20MB
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg',
    'image/png', 
    'image/gif',
    'image/webp'
]);

// ==================== إعدادات الأمان ====================

define('ENCRYPTION_KEY', 'tourism_project_key_' . date('Ymd'));

// ==================== إنشاء المجلدات ====================

$required_dirs = [
    ROOT_PATH . 'uploads/',
    ROOT_PATH . 'uploads/users/',
    ROOT_PATH . 'uploads/destinations/',
    ROOT_PATH . 'uploads/articles/',
    ROOT_PATH . 'uploads/reviews/'
];

foreach ($required_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// ==================== وظائف أساسية ====================

// /
//  * التحقق من صحة البريد الإلكتروني
//  */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// /
//  * تنظيف المدخلات
//  */
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    
    return $input;
}

// ==================== المنطقة الزمنية ====================

date_default_timezone_set(TIMEZONE);

// ==================== بدء الـ Output Buffer ====================

if (ob_get_length() === false) {
    ob_start();
}

// ==================== وظيفة بديلة لمعالجة الصور (بدون GD) ====================

// /
//  * بديل لمعالجة الصور إذا كانت GD غير متوفرة
//  */
function handleImageUpload($file, $upload_dir, $user_id = null) {
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $filename = uniqid() . '_' . basename($file['name']);
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'url' => str_replace(ROOT_PATH, SITE_URL . '/', $filepath)
        ];
    }
    
    return false;
}

// ==================== تسجيل بسيط ====================

if (DEBUG_MODE) {
    error_log("Config loaded - " . date('Y-m-d H:i:s'));
}
?>