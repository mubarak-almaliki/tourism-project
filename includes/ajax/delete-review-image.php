<?php
/**
 * حذف صورة من التقييم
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
$image_url = sanitize($_POST['image_url'] ?? '');
$user_id = $_SESSION['user_id'];

// التحقق من البيانات
if (!$review_id || empty($image_url)) {
    echo json_encode(['success' => false, 'message' => 'بيانات غير صالحة']);
    exit;
}

// التحقق من الصلاحيات
if (!canEditReview($review_id, $user_id)) {
    echo json_encode(['success' => false, 'message' => 'ليس لديك صلاحية حذف هذه الصورة']);
    exit;
}

try {
    $db = getDB();
    
    // جلب صور التقييم الحالية
    $stmt = $db->prepare("SELECT review_images FROM reviews WHERE id = ?");
    $stmt->execute([$review_id]);
    $review = $stmt->fetch();
    
    if (!$review || empty($review['review_images'])) {
        echo json_encode(['success' => false, 'message' => 'لا توجد صور في هذا التقييم']);
        exit;
    }
    
    // فك تشفير الصور
    $images = json_decode($review['review_images'], true);
    if (!is_array($images)) {
        echo json_encode(['success' => false, 'message' => 'تنسيق الصور غير صالح']);
        exit;
    }
    
    // البحث عن الصورة وحذفها
    $new_images = [];
    $image_found = false;
    
    foreach ($images as $image) {
        if ($image['original'] === $image_url) {
            // حذف الملف من السيرفر
            deleteReviewImage($review_id, $image_url);
            $image_found = true;
        } else {
            $new_images[] = $image;
        }
    }
    
    if (!$image_found) {
        echo json_encode(['success' => false, 'message' => 'الصورة غير موجودة']);
        exit;
    }
    
    // تحديث قاعدة البيانات
    $stmt = $db->prepare("UPDATE reviews SET review_images = ? WHERE id = ?");
    $stmt->execute([
        !empty($new_images) ? json_encode($new_images) : null,
        $review_id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'تم حذف الصورة بنجاح',
        'remaining_images' => count($new_images)
    ]);
    
} catch (PDOException $e) {
    error_log("Delete review image error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء حذف الصورة']);
}
?>