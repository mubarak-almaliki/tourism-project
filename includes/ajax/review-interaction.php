<?php
/**
 * معالجة تفاعلات التقييمات (إعجاب، مفيد، إبلاغ)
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
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'توكن الأمان غير صالح']);
    exit;
}

// الحصول على البيانات
$action = sanitize($_POST['action'] ?? '');
$review_id = intval($_POST['review_id'] ?? 0);
$user_id = $_SESSION['user_id'];

// التحقق من البيانات
if (!$review_id || !in_array($action, ['like', 'helpful', 'report'])) {
    echo json_encode(['success' => false, 'message' => 'بيانات غير صالحة']);
    exit;
}

try {
    $db = getDB();
    
    if ($action === 'report') {
        $reason = sanitize($_POST['reason'] ?? '');
        
        // إضافة إبلاغ
        $stmt = $db->prepare("INSERT INTO review_interactions (review_id, user_id, interaction_type) VALUES (?, ?, 'report')");
        $stmt->execute([$review_id, $user_id]);
        
        // يمكن إضافة إشعار للمدير هنا
        
        echo json_encode(['success' => true, 'message' => 'تم الإبلاغ بنجاح']);
    } else {
        // إعجاب أو مفيد
        $result = addReviewInteraction($review_id, $user_id, $action);
        
        if ($result['success']) {
            // تحديث عدد التفاعلات في التقييم
            $stmt = $db->prepare("
                UPDATE reviews SET helpful_count = helpful_count + ? 
                WHERE id = ?
            ");
            
            if ($action === 'like') {
                $increment = ($result['action'] === 'added') ? 1 : -1;
            } else {
                $increment = ($result['action'] === 'added') ? 1 : -1;
            }
            
            $stmt->execute([$increment, $review_id]);
            
            echo json_encode([
                'success' => true,
                'action' => $result['action']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => $result['message']]);
        }
    }
    
} catch (PDOException $e) {
    error_log("Review interaction error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء المعالجة']);
}
?>