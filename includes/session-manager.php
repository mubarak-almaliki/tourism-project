<?php
// /
//  * إدارة الجلسات والكوكيز
//  */

require_once 'db-connection.php';






// /
//  * تسجيل خروج المستخدم
//  */
function logoutUser() {
    // حذف توكن التذكر من قاعدة البيانات
    if (isset($_SESSION['user_id'])) {
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        } catch (PDOException $e) {
            error_log("Error clearing remember token: " . $e->getMessage());
        }
    }
    
    // تنظيف الجلسة
    $_SESSION = [];
    
    // حذف كوكي الجلسة
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // حذف كوكي التذكر
    setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    
    // تدمير الجلسة
    session_destroy();
}

// /
//  * التحقق من كوكي التذكر
//  */
function checkRememberMe() {
    if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
        $token = $_COOKIE['remember_token'];
        
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id FROM users WHERE remember_token = ? AND is_active = 1");
            $stmt->execute([hash('sha256', $token)]);
            $user = $stmt->fetch();
            
            if ($user) {
                loginUser($user['id'], false);
                return true;
            }
        } catch (PDOException $e) {
            error_log("Error checking remember token: " . $e->getMessage());
        }
    }
    
    return false;
}

// /
//  * تحديث وقت الجلسة
//  */
function updateSessionActivity() {
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

/**
 * التحقق من انتهاء الجلسة
 */
function checkSessionTimeout($timeout = 1800) { // 30 دقيقة افتراضياً
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        logoutUser();
        setAlert('warning', 'انتهت جلسة العمل بسبب عدم النشاط. الرجاء تسجيل الدخول مرة أخرى.');
        header('Location: ' . SITE_URL . '/auth/login.php');
        exit;
    }
}
?>