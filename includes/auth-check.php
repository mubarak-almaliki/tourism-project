<?php
// /
//  * ملف التحقق من صلاحيات المستخدم
//  */

// تأكد من وجود الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_name('tourism_sess');
    session_start();
}

require_once 'functions.php';

// /
//  * التحقق إذا كان المستخدم مسجلاً دخوله
//  */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// /
//  * الحصول على بيانات المستخدم الحالي
//  */
function getCurrentUser() {
    static $user = null;
    
    if (!isLoggedIn()) {
        return null;
    }
    
    if ($user === null) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id, name, email, user_type, avatar, is_active FROM users WHERE id = ? AND is_active = 1");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            // إذا لم يتم العثور على المستخدم، امسح الجلسة
            if (!$user) {
                unset($_SESSION['user_id']);
                session_destroy();
                return null;
            }
        } catch (PDOException $e) {
            error_log("Error getting current user: " . $e->getMessage());
            return null;
        }
    }
    
    return $user;
}

// /
//  * التحقق إذا كان المستخدم مديراً
//  */
function isAdmin() {
    $user = getCurrentUser();
    return $user && $user['user_type'] === 'admin';
}

// /
//  * التحقق إذا كان المستخدم مسجلاً عادياً
//  */
function isRegularUser() {
    $user = getCurrentUser();
    return $user && $user['user_type'] === 'user';
}

// /
//  * التحقق من الصلاحيات - نسخة محسنة
//  */
function requireLogin($redirect = '../auth/login.php') {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        $_SESSION['login_message'] = 'يجب تسجيل الدخول للوصول إلى هذه الصفحة';
        
        if (headers_sent()) {
            echo '<script>';
            echo 'sessionStorage.setItem("loginMessage", "يجب تسجيل الدخول للوصول إلى هذه الصفحة");';
            echo 'window.location.href = "' . $redirect . '";';
            echo '</script>';
            exit;
        } else {
            header('Location: ' . $redirect);
            exit;
        }
    }
    
    // تحقق إضافي: إذا كان getCurrentUser() يرجع null
    $user = getCurrentUser();
    if (!$user) {
        // امسح الجلسة وأعد التوجيه
        session_destroy();
        $_SESSION['login_message'] = 'انتهت صلاحية الجلسة، يرجى تسجيل الدخول مرة أخرى';
        
        if (headers_sent()) {
            echo '<script>';
            echo 'sessionStorage.setItem("loginMessage", "انتهت صلاحية الجلسة، يرجى تسجيل الدخول مرة أخرى");';
            echo 'window.location.href = "' . $redirect . '";';
            echo '</script>';
            exit;
        } else {
            header('Location: ' . $redirect);
            exit;
        }
    }
}

// /
//  * التحقق من صلاحيات المستخدم العادي - نسخة جديدة
//  */
function requireUser($redirect = '../index.php') {
    // أولاً: تحقق من تسجيل الدخول
    requireLogin('../auth/login.php');
    
    // ثانياً: تحقق من نوع المستخدم
    $user = getCurrentUser();
    
    if (!$user) {
        // هذا يجب ألا يحدث لأن requireLogin تتعامل معه
        return;
    }
    
    // إذا كان المستخدم ليس من نوع 'user' ولا 'admin'
    if ($user['user_type'] !== 'user' && $user['user_type'] !== 'admin') {
        $_SESSION['alert'] = [
            'type' => 'error',
            'message' => 'ليس لديك صلاحية الوصول إلى هذه الصفحة'
        ];
        
        if (headers_sent()) {
            echo '<script>';
            echo 'alert("ليس لديك صلاحية الوصول إلى هذه الصفحة");';
            echo 'window.location.href = "' . $redirect . '";';
            echo '</script>';
            exit;
        } else {
            header('Location: ' . $redirect);
            exit;
        }
    }
    
    // إذا كان الحساب غير نشط
    if (!$user['is_active']) {
        session_destroy();
        $_SESSION['login_message'] = 'حسابك معطل، يرجى التواصل مع الإدارة';
        
        if (headers_sent()) {
            echo '<script>';
            echo 'alert("حسابك معطل، يرجى التواصل مع الإدارة");';


            echo 'window.location.href = "../auth/login.php";';
            echo '</script>';
            exit;
        } else {
            header('Location: ../auth/login.php');
            exit;
        }
    }
}

// /
//  * التحقق من صلاحيات المدير
//  */
function requireAdmin($redirect = '../index.php') {
    requireLogin();
    
    if (!isAdmin()) {
        setAlert('error', 'لا تملك صلاحيات الوصول إلى هذه الصفحة');
        
        if (headers_sent()) {
            echo '<script>window.location.href = "' . $redirect . '";</script>';
            exit;
        } else {
            header('Location: ' . $redirect);
            exit;
        }
    }
}

// /
//  * منع الوصول للمسجلين دخولهم
//  */
function requireGuest($redirect = '../index.php') {
    if (isLoggedIn()) {
        if (headers_sent()) {
            echo '<script>window.location.href = "' . $redirect . '";</script>';
            exit;
        } else {
            header('Location: ' . $redirect);
            exit;
        }
    }
}

// /
//  * إنشاء توكن CSRF
//  */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// /
//  * التحقق من توكن CSRF
//  */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        setAlert('error', 'توكن الأمان غير صالح أو منتهي الصلاحية');
        return false;
    }
    return true;
}

// /
//  * تسجيل دخول المستخدم
//  */
function loginUser($user_id, $remember = false) {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['login_time'] = time();
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
    
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $expiry = time() + (30 * 24 * 60 * 60); // 30 يوم
        
        setcookie('remember_token', $token, [
            'expires' => $expiry,
            'path' => '/',
            'domain' => '',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        // حفظ التوكن في قاعدة البيانات
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET remember_token = ?, last_login = NOW() WHERE id = ?");
            $stmt->execute([hash('sha256', $token), $user_id]);
        } catch (PDOException $e) {
            error_log("Error saving remember token: " . $e->getMessage());
        }
    } else {
        // تحديث آخر تسجيل دخول
        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user_id]);
        } catch (PDOException $e) {
            error_log("Error updating last login: " . $e->getMessage());
        }
    }
}

/**
 * التحقق من صحة الجلسة
 */
function validateSession() {
    if (!isLoggedIn()) {
        return false;
    }
    
    // التحقق من تغيير user agent أو IP (أمن إضافي)
    if ($_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']  ||
        $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        session_destroy();
        return false;
    }
    
    // التحقق من انتهاء الجلسة (30 دقيقة)
    if (time() - $_SESSION['login_time'] > 1800) {
        session_destroy();
        return false;
    }
    
    // تحديث وقت الجلسة
    $_SESSION['login_time'] = time();
    
    return true;
}
?>