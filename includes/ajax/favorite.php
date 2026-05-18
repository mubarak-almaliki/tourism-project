<?php
/**
 * معالجة المفضلة عبر AJAX
 */

require_once '../config.php';
require_once '../functions.php';
require_once '../auth-check.php';
require_once '../db-connection.php';

header('Content-Type: application/json');

// التحقق من الطريقة
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة غير مسموحة']);
    exit;
}

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

// التحقق من توكن CSRF
$csrf_token = $_POST['csrf_token'] ?? '';
if (!verifyCSRFToken($csrf_token)) {
    echo json_encode(['success' => false, 'message' => 'توكن الأمان غير صالح']);
    exit;
}

// الحصول على البيانات
$action = sanitize($_POST['action'] ?? '');
$destination_id = intval($_POST['destination_id'] ?? 0);
$user_id = $_SESSION['user_id'];

// التحقق من البيانات
if (!$destination_id || $action !== 'toggle') {
    echo json_encode(['success' => false, 'message' => 'بيانات غير صالحة']);
    exit;
}

try {
    $db = getDB();
    
    // التحقق من وجود الوجهة
    $stmt = $db->prepare("SELECT id FROM destinations WHERE id = ? AND is_active = 1");
    $stmt->execute([$destination_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'الوجهة غير موجودة']);
        exit;
    }
    
    // التحقق من وجود المفضلة
    $stmt = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND destination_id = ?");
    $stmt->execute([$user_id, $destination_id]);
    
    if ($stmt->fetch()) {
        // حذف من المفضلة
        $stmt = $db->prepare("DELETE FROM favorites WHERE user_id = ? AND destination_id = ?");
        $stmt->execute([$user_id, $destination_id]);
        
        echo json_encode([
            'success' => true,
            'is_favorite' => false,
            'message' => 'تمت الإزالة من المفضلة'
        ]);
    } else {
        // إضافة إلى المفضلة
        $stmt = $db->prepare("INSERT INTO favorites (user_id, destination_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $destination_id]);
        
        echo json_encode([
            'success' => true,
            'is_favorite' => true,
            'message' => 'تمت الإضافة إلى المفضلة'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Favorite AJAX error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء المعالجة']);
}
?>