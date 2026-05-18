<?php


require_once 'db-connection.php';


function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}


function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}


function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}


function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}


function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}


function createSlug($text) {
    if (empty($text)) {
        return 'item-' . time() . '-' . rand(1000, 9999);
    }
    
    // 1. تحويل النص إلى حروف صغيرة
    $slug = mb_strtolower($text, 'UTF-8');
    
    // 2. استبدال المسافات والأحرف الخاصة بشرطات
    $slug = preg_replace('/[\s\-\_\.\/\\\]+/', '-', $slug);
    
    // 3. إزالة جميع الأحرف غير المرغوب فيها
    $slug = preg_replace('/[^\p{L}\p{N}\-]/u', '', $slug);
    
    // 4. إزالة الشرطات الزائدة
    $slug = preg_replace('/\-+/', '-', $slug);
    $slug = trim($slug, '-');
    
    // 5. إذا بقي النص فارغاً
    if (empty($slug)) {
        return 'slug-' . time() . '-' . uniqid();
    }
    
    return $slug;
}


function arabicDate($date, $format = 'Y-m-d H:i:s') {
    $english = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $arabic = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    
    $timestamp = strtotime($date);
    $formatted = date($format, $timestamp);
    
    return str_replace($english, $arabic, $formatted);
}


function calculateAverageRating($destination_id) {
    try {
        $db = getDB();
        
        // ✅ استبعاد تقييمات المدير
        $sql = "SELECT AVG(r.rating) as avg_rating, COUNT(*) as total_reviews 
                FROM reviews r 
                LEFT JOIN users u ON r.user_id = u.id 
                WHERE r.destination_id = ? 
                  AND r.is_approved = 1 
                  AND u.user_type != 'admin'";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$destination_id]);
        $result = $stmt->fetch();
        
        return [
            'average' => round($result['avg_rating'] ?? 0, 1),
            'count' => $result['total_reviews'] ?? 0
        ];
    } catch (PDOException $e) {
        error_log("Error calculating rating: " . $e->getMessage());
        return ['average' => 0, 'count' => 0];
    }
}


function incrementViews($type, $id) {
    try {
        $db = getDB();
        
        if ($type === 'destination') {
            $stmt = $db->prepare("UPDATE destinations SET views = views + 1 WHERE id = ?");
        } elseif ($type === 'article') {
            $stmt = $db->prepare("UPDATE articles SET views = views + 1 WHERE id = ?");
        } else {
            return false;
        }
        
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        error_log("Error incrementing views: " . $e->getMessage());
        return false;
    }
}


function getSiteSettings() {
    static $settings = null;
    
    if ($settings === null) {
        try {
            $db = getDB();
            $stmt = $db->query("SELECT setting_key, setting_value, setting_type FROM site_settings");
            $settings = [];
            
            while ($row = $stmt->fetch()) {
                $value = $row['setting_value'];
                
                // تحويل القيمة حسب النوع
                switch ($row['setting_type']) {
                    case 'boolean':
                        $value = (bool)$value;
                        break;
                    case 'number':
                        $value = (int)$value;
                        break;
                    case 'json':
                        $value = json_decode($value, true);
                        break;
                }
                
                $settings[$row['setting_key']] = $value;
            }


        } catch (PDOException $e) {
            error_log("Error getting site settings: " . $e->getMessage());
            $settings = [];
        }
    }
    
    return $settings;
}


function setAlert($type, $message) {
    $_SESSION['alerts'][] = [
        'type' => $type,
        'message' => $message,
        'time' => time()
    ];
}


function displayAlerts() {
    if (!empty($_SESSION['alerts'])) {
        $html = '';
        foreach ($_SESSION['alerts'] as $alert) {
            $alertClass = '';
            switch ($alert['type']) {
                case 'success': $alertClass = 'alert-success'; break;
                case 'error': $alertClass = 'alert-danger'; break;
                case 'warning': $alertClass = 'alert-warning'; break;
                case 'info': $alertClass = 'alert-info'; break;
            }
            
            $html .= '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
            $html .= htmlspecialchars($alert['message'], ENT_QUOTES, 'UTF-8');
            $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            $html .= '</div>';
        }
        
        unset($_SESSION['alerts']);
        return $html;
    }
    return '';
}


function createPaginationLink($page, $params = []) {
    $query = $_GET;
    $query['page'] = $page;
    $query = array_merge($query, $params);
    
    return '?' . http_build_query($query);
}























function uploadReviewImages($files, $review_id) {
    if (empty($files) || !isset($files['images'])) {
        return [];
    }
    
    $uploaded_images = [];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    $upload_dir = ROOT_PATH . 'uploads/reviews/' . $review_id . '/';
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // معالجة كل الصور
    $total_files = count($files['images']['name']);
    
    for ($i = 0; $i < $total_files; $i++) {
        if ($files['images']['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        
        $file_name = $files['images']['name'][$i];
        $file_tmp = $files['images']['tmp_name'][$i];
        $file_type = $files['images']['type'][$i];
        $file_size = $files['images']['size'][$i];
        
        // التحقق من النوع والحجم
        if (!in_array($file_type, $allowed_types) || $file_size > $max_size) {
            continue;
        }
        
        // إنشاء اسم فريد للصورة
        $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
        $new_file_name = uniqid('review_', true) . '.' . $file_extension;
        $file_path = $upload_dir . $new_file_name;
        
        // رفع الصورة
        if (move_uploaded_file($file_tmp, $file_path)) {
            // إنشاء نسخة مصغرة
            createThumbnail($file_path, $upload_dir . 'thumb_' . $new_file_name, 300, 300);
            
            $uploaded_images[] = [
                'original' => SITE_URL . '/uploads/reviews/' . $review_id . '/' . $new_file_name,
                'thumbnail' => SITE_URL . '/uploads/reviews/' . $review_id . '/thumb_' . $new_file_name,
                'filename' => $new_file_name
            ];
        }
    }
    
    return $uploaded_images;
}


function createThumbnail($source, $destination, $width, $height) {
    $info = getimagesize($source);
    
    if (!$info) {
        return false;
    }
    
    $mime = $info['mime'];
    
    switch ($mime) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source);
            break;
        case 'image/webp':
            $image = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }
    
    $src_width = imagesx($image);
    $src_height = imagesy($image);
    
    // حساب الأبعاد مع الحفاظ على النسبة
    $src_ratio = $src_width / $src_height;
    $dst_ratio = $width / $height;
    
    if ($dst_ratio > $src_ratio) {
        $new_height = $height;
        $new_width = $height * $src_ratio;
    } else {
        $new_width = $width;
        $new_height = $width / $src_ratio;
    }
    
    $thumb = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($thumb, 255, 255, 255);
    imagefill($thumb, 0, 0, $white);
    
    // وضع الصورة في المنتصف
    $dst_x = ($width - $new_width) / 2;
    $dst_y = ($height - $new_height) / 2;
    
    imagecopyresampled($thumb, $image, $dst_x, $dst_y, 0, 0, $new_width, $new_height, $src_width, $src_height);
    
    // حفظ النسخة المصغرة
    switch ($mime) {
        case 'image/jpeg':
            imagejpeg($thumb, $destination, 85);
            break;
        case 'image/png':
            imagepng($thumb, $destination, 8);
            break;
        case 'image/gif':
            imagegif($thumb, $destination);
            break;
        case 'image/webp':
            imagewebp($thumb, $destination, 85);
            break;
    }
    
    imagedestroy($image);
    imagedestroy($thumb);
    
    return true;
}


function getReviewInteractions($review_id, $user_id = null) {
    try {
        $db = getDB();


        // الحصول على عدد الإعجابات والتفاعلات
        $stmt = $db->prepare("
            SELECT 
                interaction_type,
                COUNT(*) as count,
                SUM(CASE WHEN user_id = ? THEN 1 ELSE 0 END) as user_interacted
            FROM review_interactions 
            WHERE review_id = ? 
            GROUP BY interaction_type
        ");
        $stmt->execute([$user_id, $review_id]);
        
        $interactions = [
            'like' => ['count' => 0, 'user_interacted' => false],
            'helpful' => ['count' => 0, 'user_interacted' => false],
            'report' => ['count' => 0, 'user_interacted' => false]
        ];
        
        while ($row = $stmt->fetch()) {
            $interactions[$row['interaction_type']] = [
                'count' => $row['count'],
                'user_interacted' => (bool)$row['user_interacted']
            ];
        }
        
        // الحصول على عدد الردود
        $stmt = $db->prepare("SELECT COUNT(*) as replies_count FROM review_replies WHERE review_id = ? AND is_approved = 1");
        $stmt->execute([$review_id]);
        $replies = $stmt->fetch();
        
        return [
            'interactions' => $interactions,
            'replies_count' => $replies['replies_count'] ?? 0
        ];
    } catch (PDOException $e) {
        error_log("Error getting review interactions: " . $e->getMessage());
        return [
            'interactions' => [
                'like' => ['count' => 0, 'user_interacted' => false],
                'helpful' => ['count' => 0, 'user_interacted' => false],
                'report' => ['count' => 0, 'user_interacted' => false]
            ],
            'replies_count' => 0
        ];
    }
}


function addReviewInteraction($review_id, $user_id, $interaction_type) {
    try {
        $db = getDB();
        
        // التحقق من وجود التفاعل مسبقاً
        $stmt = $db->prepare("SELECT id FROM review_interactions WHERE review_id = ? AND user_id = ? AND interaction_type = ?");
        $stmt->execute([$review_id, $user_id, $interaction_type]);
        
        if ($stmt->fetch()) {
            // إزالة التفاعل إذا كان موجوداً
            $stmt = $db->prepare("DELETE FROM review_interactions WHERE review_id = ? AND user_id = ? AND interaction_type = ?");
            $stmt->execute([$review_id, $user_id, $interaction_type]);
            return ['success' => true, 'action' => 'removed'];
        } else {
            // إضافة تفاعل جديد
            $stmt = $db->prepare("INSERT INTO review_interactions (review_id, user_id, interaction_type) VALUES (?, ?, ?)");
            $stmt->execute([$review_id, $user_id, $interaction_type]);
            return ['success' => true, 'action' => 'added'];
        }
    } catch (PDOException $e) {
        error_log("Error adding review interaction: " . $e->getMessage());
        return ['success' => false, 'message' => 'حدث خطأ أثناء إضافة التفاعل'];
    }
}


function getReviewReplies($review_id) {
    try {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT rr.*, u.name as user_name, u.avatar 
            FROM review_replies rr
            LEFT JOIN users u ON rr.user_id = u.id
            WHERE rr.review_id = ? AND rr.is_approved = 1
            ORDER BY rr.created_at ASC
        ");
        $stmt->execute([$review_id]);
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting review replies: " . $e->getMessage());
        return [];
    }
}


function addReviewReply($review_id, $user_id, $reply_text) {
    try {
        $db = getDB();
        
        $stmt = $db->prepare("INSERT INTO review_replies (review_id, user_id, reply_text) VALUES (?, ?, ?)");
        $stmt->execute([$review_id, $user_id, $reply_text]);
        
        return ['success' => true, 'reply_id' => $db->lastInsertId()];
    } catch (PDOException $e) {
        error_log("Error adding review reply: " . $e->getMessage());

return ['success' => false, 'message' => 'حدث خطأ أثناء إضافة الرد'];
    }
}


function canEditReview($review_id, $user_id) {
    try {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT user_id FROM reviews WHERE id = ?");
        $stmt->execute([$review_id]);
        $review = $stmt->fetch();
        
        if (!$review) {
            return false;
        }
        
        // المستخدم صاحب التقييم أو المدير يمكنه التعديل
        return ($review['user_id'] == $user_id) || isAdmin();
    } catch (PDOException $e) {
        error_log("Error checking review permissions: " . $e->getMessage());
        return false;
    }
}


function deleteReviewImage($review_id, $image_url) {
    try {
        // استخراج اسم الملف من الرابط
        $filename = basename($image_url);
        $thumbname = 'thumb_' . $filename;
        
        // مسارات الملفات
        $image_path = ROOT_PATH . 'uploads/reviews/' . $review_id . '/' . $filename;
        $thumb_path = ROOT_PATH . 'uploads/reviews/' . $review_id . '/' . $thumbname;
        
        // حذف الملفات
        if (file_exists($image_path)) {
            unlink($image_path);
        }
        
        if (file_exists($thumb_path)) {
            unlink($thumb_path);
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error deleting review image: " . $e->getMessage());
        return false;
    }
}

// ... باقي الكود السابق ...









?>