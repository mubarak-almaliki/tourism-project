<?php
/**
 * إضافة رد على التقييم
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
$review_id = intval($_POST['review_id'] ?? 0);
$reply_text = sanitize($_POST['reply_text'] ?? '');
$user_id = $_SESSION['user_id'];

// التحقق من البيانات
if (!$review_id || empty($reply_text) || strlen($reply_text) < 2) {
    echo json_encode(['success' => false, 'message' => 'الرد يجب أن يحتوي على حرفين على الأقل']);
    exit;
}

try {
    // التحقق من وجود التقييم
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM reviews WHERE id = ?");
    $stmt->execute([$review_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'التقييم غير موجود']);
        exit;
    }
    
    // إضافة الرد
    $result = addReviewReply($review_id, $user_id, $reply_text);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'تم إضافة الرد بنجاح',
            'reply_id' => $result['reply_id']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => $result['message']]);
    }
    
} catch (PDOException $e) {
    error_log("Add review reply error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء إضافة الرد']);
}
?>