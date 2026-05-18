<?php
/**
 * single.php - صفحة تفاصيل الوجهة السياحية
 * إصدار مُحسّن مع تصحيحات وتحسينات في التصميم
 */

$page_title = 'تفاصيل الوجهة';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// تعريف SITE_URL إذا لم يكن معرفاً
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https://" : "http://";
    define('SITE_URL', $protocol . $_SERVER['HTTP_HOST']);
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    setAlert('error', 'معرف الوجهة غير صالح');
    header('Location: index.php');
    exit;
}

try {
    $db = getDB();
    
    // زيادة عدد المشاهدات
    incrementViews('destination', $id);
    
    // جلب بيانات الوجهة مع التحقق من صلاحية المستخدم
    $stmt = $db->prepare("
        SELECT d.*, 
               c.name as category_name, 
               u.name as author_name,
               u.user_type as author_type,
               u.avatar as author_avatar
        FROM destinations d 
        LEFT JOIN categories c ON d.category_id = c.id 
        LEFT JOIN users u ON d.created_by = u.id 
        WHERE d.id = ? AND d.is_active = 1
    ");
    $stmt->execute([$id]);
    $destination = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$destination) {
        setAlert('error', 'الوجهة غير موجودة أو غير نشطة');
        header('Location: index.php');
        exit;
    }
    
    $page_title = htmlspecialchars($destination['title']);
    
    // جلب صور المعرض
    $gallery_images = [];
    if (!empty($destination['gallery_images'])) {
        $gallery_images = json_decode($destination['gallery_images'], true);
        if (!is_array($gallery_images) || json_last_error() !== JSON_ERROR_NONE) {
            $gallery_images = [];
        }
    }
    
    // جلب التقييمات مع استبعاد تقييمات المدير (user_type = 'admin')
    $stmt = $db->prepare("
        SELECT r.*, 
               u.name as user_name, 
               u.avatar,
               u.user_type
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.destination_id = ? 
          AND r.is_approved = 1 
          AND u.user_type != 'admin'  -- استبعاد تقييمات المدير
        ORDER BY r.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // حساب متوسط التقييم (مع استبعاد تقييمات المدير)
    $rating = calculateAverageRating($id, true); // تمرير true لاستبعاد تقييمات المدير
    
    // جلب الوجهات المشابهة
    $stmt = $db->prepare("
        SELECT d.*, c.name as category_name 
        FROM destinations d 
        LEFT JOIN categories c ON d.category_id = c.id 
        WHERE d.category_id = ? 
          AND d.id != ? 
          AND d.is_active = 1 
          AND d.is_featured = 1
        ORDER BY RAND() 
        LIMIT 4
    ");
    $stmt->execute([$destination['category_id'], $id]);
    $similar_destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // التحقق إذا كانت الوجهة في المفضلة
    $is_favorite = false;
    if (isLoggedIn()) {
        $user_id = $_SESSION['user_id'] ?? 0;
        $stmt = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND destination_id = ?");
        $stmt->execute([$user_id, $id]);
        $is_favorite = $stmt->fetch() !== false;
    }
    
    // جلب عدد التقييمات الحقيقية (بدون المدير)
    $stmt = $db->prepare("
        SELECT COUNT(*) as real_count 
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.destination_id = ? 
          AND r.is_approved = 1 
          AND u.user_type != 'admin'
    ");
    $stmt->execute([$id]);
    $real_reviews_count = $stmt->fetch(PDO::FETCH_ASSOC)['real_count'] ?? 0;
    
} catch (PDOException $e) {
    error_log("خطأ في تحميل بيانات الوجهة: " . $e->getMessage());
    setAlert('error', 'حدث خطأ أثناء تحميل بيانات الوجهة');
    header('Location: index.php');
    exit;
}

// تحويل الوسوم إذا كانت موجودة
$tags = [];
if (!empty($destination['tags'])) {
    $tags = json_decode($destination['tags'], true);
    if (!is_array($tags) || json_last_error() !== JSON_ERROR_NONE) {
        $tags = [];
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - السياحة العربية</title>
    
    <!-- Open Graph للشبكات الاجتماعية -->
    <meta property="og:title" content="<?php echo htmlspecialchars($destination['title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($destination['short_description'] ?? ''); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($destination['featured_image']); ?>">
    <meta property="og:url" content="<?php echo SITE_URL . $_SERVER['REQUEST_URI']; ?>">
    <meta property="og:type" content="place">
    <meta property="place:location:latitude" content="<?php echo $destination['latitude'] ?? ''; ?>">
    <meta property="place:location:longitude" content="<?php echo $destination['longitude'] ?? ''; ?>">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Lightbox للصور -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- أنيميشن Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <style>
        :root {
            --primary-color: #eef60a;
            --secondary-color: #3a0ca3;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
            --danger-color: #7209b7;
            --light-bg: #f8f9fa;
            --dark-bg: #212529;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            line-height: 1.7;
        }
        
        .hero-image {
            position: relative;
            overflow: hidden;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .hero-overlay {
            position: absolute;
            bottom: 0;
            right: 0;
            left: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.8));
            padding: 2rem;
            border-bottom-left-radius: 15px;
            border-bottom-right-radius: 15px;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .card-header {
            border-bottom: 2px solid var(--primary-color);
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.2rem 1.5rem;
        }
        
        .rating-badge {
            background: linear-gradient(135deg, #ffd700, #ffaa00);
            color: #333;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }
        
        .info-badge {
            background: rgba(16, 16, 18, 0.1);
            color: var(--primary-color);
            border: 1px solid rgba(25, 25, 28, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }
        
        .tag-badge {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            margin: 0.2rem;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .tag-badge:hover {
            background: linear-gradient(135deg, #495057, #343a40);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .gallery-image {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            height: 150px;
        }
        
        .gallery-image img {
            transition: transform 0.5s ease;
            object-fit: cover;
            height: 100%;
            width: 100%;
        }
        
        .gallery-image:hover img {
            transform: scale(1.1);
        }
        
        .gallery-image::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: rgba(0,0,0,0.3);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .gallery-image:hover::after {
            opacity: 1;
        }
        
        .review-card {
            border-right: 4px solid var(--primary-color);
            border-radius: 10px;
            background: white;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .review-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
        }
        
        .star-rating {
            color: #ffd700;
            font-size: 1.2rem;
            letter-spacing: 2px;
        }
        
        .half-star {
            position: relative;
            display: inline-block;
            width: 1.2em;
        }
        
        .half-star::before {
            content: '★';
            position: absolute;
            right: 0;
            width: 50%;
            overflow: hidden;
            color: #ffd700;
        }
        
        .half-star::after {
            content: '☆';
            color: #ddd;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }
        
        .btn-outline-primary {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            padding: 0.6rem 1.5rem;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-outline-primary:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.2);
        }
        
        .price-badge {
            padding: 0.5rem 1.2rem;
            border-radius: 25px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .price-low { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
        .price-medium { background: linear-gradient(135deg, #007bff, #131515); color: white; }
        .price-high { background: linear-gradient(135deg, #ffc107, #fd7e14); color: #333; }
        .price-luxury { background: linear-gradient(135deg, #dc3545, #e83e8c); color: white; }
        
        .difficulty-badge {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.85rem;
        }
        
        .difficulty-easy { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
        .difficulty-moderate { background: linear-gradient(135deg, #ffc107, #fd7e14); color: #333; }
        .difficulty-difficult { background: linear-gradient(135deg, #dc3545, #e83e8c); color: white; }
        
        .description-content {
            font-size: 1.1rem;
            line-height: 1.9;
            color: #444;
        }
        
        .description-content h2, .description-content h3, .description-content h4 {
            color: var(--secondary-color);
            margin-top: 1.5rem;
            margin-bottom: 1rem;
            border-bottom: 2px solid #eee;
            padding-bottom: 0.5rem;
        }
        
        .description-content ul, .description-content ol {
            padding-right: 1.8rem;
            margin-bottom: 1.5rem;
        }
        
        .description-content li {
            margin-bottom: 0.7rem;
        }
        
        .description-content blockquote {
            border-right: 4px solid var(--primary-color);
            padding-right: 1.5rem;
            margin: 2rem 0;
            font-style: italic;
            color: #555;
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
        }
        
        .social-share-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            margin: 0 5px;
        }
        
        .social-share-btn:hover {
            transform: translateY(-3px) rotate(5deg);
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
        }
        
        .favorite-btn {
            position: relative;
            overflow: hidden;
        }
        
        .favorite-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            right: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: translate(50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .favorite-btn:active::before {
            width: 300px;
            height: 300px;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease forwards;
        }
        
        .animate-pulse {
            animation: pulse 2s infinite;
        }
        
        .toast-container {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 9999;
            min-width: 300px;
        }
        
        .toast {
            border-radius: 10px;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            overflow: hidden;
        }
        
        .toast-header {
            border-bottom: none;
            background: var(--primary-color);
            color: white;
        }
        
        .toast-body {
            padding: 1.2rem;
        }
        
        .location-map {
            height: 250px;
            border-radius: 10px;
            overflow: hidden;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 1rem 0;
        }
        
        @media (max-width: 768px) {
            .hero-image {
                height: 250px !important;
            }
            
            .hero-overlay {
                padding: 1rem;
            }
            
            .display-6 {
                font-size: 1.8rem;
            }
            
            .gallery-image {
                height: 120px;
            }
        }
    </style>
</head>
<body>
    <!-- حاوية الإشعارات -->
    <div class="toast-container" id="toast-container"></div>

    <!-- صورة العنوان الرئيسية -->
    <div class="container-fluid px-0 mb-4">
        <div class="hero-image" style="height: 450px;">
            <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                 alt="<?php echo htmlspecialchars($destination['title']); ?>"
                 class="img-fluid w-100 h-100"
                 style="object-fit: cover;">
            
            <div class="hero-overlay">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <div class="animate-fadeInUp">
                                <h1 class="display-6 fw-bold text-white mb-3">
                                    <?php echo htmlspecialchars($destination['title']); ?>
                                </h1>
                                
                                <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                                    <span class="badge bg-light text-primary fs-6 px-3 py-2">
                                        <i class="bi bi-tag me-1"></i>
                                        <?php echo htmlspecialchars($destination['category_name']); ?>
                                    </span>
                                    
                                    <span class="info-badge">
                                        <i class="bi bi-geo-alt"></i>
                                        <?php echo htmlspecialchars($destination['city'] . '، ' . $destination['country']); ?>
                                    </span>
                                    
                                    <span class="info-badge">
                                        <i class="bi bi-eye"></i>
                                        <?php echo number_format($destination['views']); ?> مشاهدة
                                    </span>
                                    
                                    <?php if (!empty($destination['price_range'])): ?>
                                    <span class="price-badge price-<?php echo $destination['price_range']; ?>">
                                        <?php
                                        $price_texts = [
                                            'low' => 'اقتصادي',
                                            'medium' => 'متوسط',
                                            'high' => 'مرتفع',
                                            'luxury' => 'فاخر'
                                        ];
                                        echo $price_texts[$destination['price_range']] ?? $destination['price_range'];
                                        ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (!empty($destination['short_description'])): ?>
                                <p class="text-white-75 mb-0 fs-5">
                                    <?php echo htmlspecialchars($destination['short_description']); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                            <?php if ($real_reviews_count > 0): ?>
                            <div class="rating-badge animate-fadeInUp d-inline-flex flex-column align-items-center p-3">
                                <div class="display-5 fw-bold text-dark mb-1">
                                    <?php echo number_format($rating['average'], 1); ?>
                                </div>
                                <div class="star-rating mb-2">
                                    <?php
                                    $full_stars = floor($rating['average']);
                                    $half_star = ($rating['average'] - $full_stars) >= 0.5;
                                    
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= $full_stars) {
                                            echo '<span class="star-full">★</span>';
                                        } elseif ($i == $full_stars + 1 && $half_star) {
                                            echo '<span class="half-star"></span>';
                                        } else {
                                            echo '<span class="star-empty">☆</span>';
                                        }
                                    }
                                    ?>
                                </div>
                                <div class="text-dark small fw-bold">
                                    <i class="bi bi-people me-1"></i>
                                    <?php echo $real_reviews_count; ?> تقييم حقيقي
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="rating-badge animate-fadeInUp d-inline-flex flex-column align-items-center p-3">
                                <div class="text-dark mb-2">
                                    <i class="bi bi-star fs-4"></i>
                                </div>
                                <div class="text-dark small">
                                    لا توجد تقييمات بعد
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-4">
        <div class="row g-4">
            <!-- المحتوى الرئيسي -->
            <div class="col-lg-8">
                <!-- بطاقة المعلومات الأساسية -->
                <div class="card mb-4 animate-fadeInUp">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle me-2"></i> معلومات الوجهة السياحية
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-geo me-2"></i> الموقع
                                </h6>
                                <div class="row g-2">
                                    <?php if (!empty($destination['city'])): ?>
                                    <div class="col-12">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-light rounded-circle p-2 me-3">
                                                <i class="bi bi-building text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted small">المدينة</div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($destination['city']); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($destination['country'])): ?>
                                    <div class="col-12">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-light rounded-circle p-2 me-3">
                                                <i class="bi bi-globe text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted small">البلد</div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($destination['country']); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($destination['address'])): ?>
                                    <div class="col-12">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-light rounded-circle p-2 me-3">
                                                <i class="bi bi-pin-map text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted small">العنوان التفصيلي</div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($destination['address']); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-coin me-2"></i> التكلفة
                                </h6>
                                <div class="row g-2">
                                    <?php if (!empty($destination['price_range'])): ?>
                                    <div class="col-12">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-light rounded-circle p-2 me-3">
                                                <i class="bi bi-cash-stack text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted small">نطاق السعر</div>
                                                <div>
                                                    <span class="price-badge price-<?php echo $destination['price_range']; ?>">
                                                        <?php echo $price_texts[$destination['price_range']] ?? $destination['price_range']; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($destination['avg_price'])): ?>
                                    <div class="col-12">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-light rounded-circle p-2 me-3">
                                                <i class="bi bi-currency-exchange text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted small">متوسط التكلفة</div>
                                                <div class="fw-bold"><?php echo number_format($destination['avg_price']); ?> ريال سعودي</div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($destination['best_time_to_visit'])): ?>
                                    <div class="col-12">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-light rounded-circle p-2 me-3">
                                                <i class="bi bi-calendar-check text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted small">أفضل وقت للزيارة</div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($destination['best_time_to_visit']); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($destination['duration'])): ?>
                                    <div class="col-12">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-light rounded-circle p-2 me-3">
                                                <i class="bi bi-clock-history text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted small">مدة الزيارة المقترحة</div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($destination['duration']); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- معلومات إضافية -->
                        <div class="row mt-3">
                            <?php if (!empty($destination['opening_hours'])): ?>
                            <div class="col-12 mb-4">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-clock me-2"></i> أوقات العمل
                                </h6>
                                <div class="bg-light p-3 rounded-3">
                                    <pre class="mb-0" style="white-space: pre-wrap; font-family: inherit;"><?php echo htmlspecialchars($destination['opening_hours']); ?></pre>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['difficulty_level'])): ?>
                            <div class="col-md-6 mb-3">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-speedometer2 me-2"></i> مستوى الصعوبة
                                </h6>
                                <span class="difficulty-badge difficulty-<?php echo $destination['difficulty_level']; ?>">
                                    <?php
                                    $difficulty_texts = [
                                        'easy' => 'سهل - مناسب للجميع',
                                        'moderate' => 'متوسط - يحتاج للياقة',
                                        'difficult' => 'صعب - يحتاج لمتخصصين'
                                    ];
                                    echo $difficulty_texts[$destination['difficulty_level']] ?? $destination['difficulty_level'];
                                    ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($tags)): ?>
                            <div class="col-md-6 mb-3">
                                <h6 class="text-primary mb-3">
                                    <i class="bi bi-tags me-2"></i> الوسوم
                                </h6>
                                <div class="d-flex flex-wrap">
                                    <?php foreach ($tags as $tag): ?>
                                    <a href="index.php?search=<?php echo urlencode($tag); ?>" 
                                       class="tag-badge text-decoration-none">
                                        <?php echo htmlspecialchars($tag); ?>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- الوصف التفصيلي -->
                <div class="card mb-4 animate-fadeInUp" style="animation-delay: 0.2s;">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-text-paragraph me-2"></i> وصف الوجهة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="description-content">
                            <?php echo $destination['description']; ?>
                        </div>
                    </div>
                </div>

                <!-- معرض الصور -->
                <?php if (!empty($gallery_images)): ?>
                <div class="card mb-4 animate-fadeInUp" style="animation-delay: 0.3s;">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-images me-2"></i> معرض الصور
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($gallery_images as $index => $image): ?>
                            <div class="col-md-4 col-6">
                                <a href="<?php echo htmlspecialchars($image); ?>" 
                                   data-lightbox="gallery" 
                                   data-title="صورة <?php echo $index + 1; ?> - <?php echo htmlspecialchars($destination['title']); ?>"
                                   class="gallery-image d-block rounded-3 overflow-hidden">
                                    <img src="<?php echo htmlspecialchars($image); ?>" 
                                         alt="صورة المعرض <?php echo $index + 1; ?>"
                                         class="img-fluid">
                                    <div class="position-absolute top-0 end-0 p-2">
                                        <i class="bi bi-zoom-in text-white fs-5"></i>
                                    </div>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- التقييمات الحقيقية -->
                <div class="card mb-4 animate-fadeInUp" style="animation-delay: 0.4s;">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bi bi-star me-2"></i> آراء الزوار الحقيقية
                                <?php if ($real_reviews_count > 0): ?>
                                <span class="badge bg-primary ms-2"><?php echo $real_reviews_count; ?></span>
                                <?php endif; ?>
                            </h5>
                            
                            <?php if (isLoggedIn()): ?>
                            <a href="add-review.php?destination_id=<?php echo $id; ?>" 
                               class="btn btn-primary btn-sm">
                                <i class="bi bi-pencil-square me-1"></i> أضف تقييمك
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <?php if (empty($reviews)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-chat-quote display-1 text-muted mb-4"></i>
                            <h5 class="text-muted mb-3">لا توجد تقييمات حقيقية بعد</h5>
                            <p class="text-muted mb-4">كن أول من يشارك تجربته مع هذه الوجهة</p>
                            
                            <?php if (isLoggedIn()): ?>
                            <a href="add-review.php?destination_id=<?php echo $id; ?>" 
                               class="btn btn-primary animate-pulse">
                                <i class="bi bi-pencil-square me-2"></i> أضف أول تقييم
                            </a>
                            <?php else: ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                يجب <a href="../auth/login.php" class="alert-link">تسجيل الدخول</a> لإضافة تقييم
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div class="reviews-list">
                            <?php foreach ($reviews as $review): ?>
                            <div class="review-card">
                                <div class="d-flex align-items-start mb-3">
                                    <img src="<?php echo htmlspecialchars($review['avatar'] ?? '../assets/images/default-avatar.jpg'); ?>" 
                                         alt="<?php echo htmlspecialchars($review['user_name']); ?>"
                                         class="review-avatar me-3">
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                                <div class="star-rating mb-1">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <span class="<?php echo $i <= $review['rating'] ? 'star-full' : 'star-empty'; ?>">
                                                        <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                                                    </span>
                                                    <?php endfor; ?>
                                                    <span class="text-muted ms-2"><?php echo $review['rating']; ?>/5</span>
                                                </div>
                                            </div>
                                            <small class="text-muted">
                                                <?php echo arabicDate($review['created_at'], 'd F Y'); ?>
                                            </small>
                                        </div>
                                        
                                        <?php if (!empty($review['title'])): ?>
                                        <h6 class="mt-2 mb-2 text-primary">
                                            "<?php echo htmlspecialchars($review['title']); ?>"
                                        </h6>
                                        <?php endif; ?>
                                        
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                        
                                        <?php 
                                        if (!empty($review['review_images'])): 
                                            $review_images = json_decode($review['review_images'], true);
                                            if (is_array($review_images) && !empty($review_images)):
                                        ?>
                                        <div class="mt-3">
                                            <?php foreach (array_slice($review_images, 0, 3) as $img): ?>
                                            <a href="<?php echo htmlspecialchars(is_array($img) ? ($img['original'] ?? $img) : $img); ?>" 
                                               data-lightbox="review-<?php echo $review['id']; ?>"
                                               class="d-inline-block me-2 mb-2">
                                                <img src="<?php echo htmlspecialchars(is_array($img) ? ($img['thumbnail'] ?? $img['original'] ?? $img) : $img); ?>" 
                                                     alt="صورة التقييم"
                                                     style="width: 70px; height: 70px; object-fit: cover;"
                                                     class="rounded-3 border">
                                            </a>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (count($reviews) >= 10): ?>
                        <div class="text-center mt-4">
                            <a href="reviews.php?destination_id=<?php echo $id; ?>" 
                               class="btn btn-outline-primary">
                                <i class="bi bi-chat-left-text me-2"></i> عرض جميع التقييمات
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- الشريط الجانبي -->
            <div class="col-lg-4">
                <!-- إجراءات سريعة -->
                <div class="card mb-4 animate-fadeInUp" style="animation-delay: 0.5s;">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-lightning me-2"></i> إجراءات سريعة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-3">
                            <?php if (isLoggedIn()): ?>
                            <button class="btn <?php echo $is_favorite ? 'btn-danger' : 'btn-outline-danger'; ?> favorite-btn"
                                    onclick="toggleFavorite(<?php echo $id; ?>)"
                                    id="favorite-btn">
                                <i class="bi <?php echo $is_favorite ? 'bi-heart-fill' : 'bi-heart'; ?> me-2"></i>
                                <?php echo $is_favorite ? 'في المفضلة' : 'أضف إلى المفضلة'; ?>
                            </button>
                            <?php else: ?>
                            <a href="../auth/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                               class="btn btn-outline-danger">
                                <i class="bi bi-heart me-2"></i> سجّل الدخول للإضافة للمفضلة
                            </a>
                            <?php endif; ?>
                            
                            <button class="btn btn-outline-primary" onclick="window.print()">
                                <i class="bi bi-printer me-2"></i> طباعة الصفحة
                            </button>
                            
                            <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#shareModal">
                                <i class="bi bi-share me-2"></i> مشاركة مع الأصدقاء
                            </button>
                            
                            <?php if (isAdmin()): ?>
                            <a href="<?php echo SITE_URL; ?>/admin/destinations.php?action=edit&id=<?php echo $id; ?>" 
                               class="btn btn-outline-warning">
                                <i class="bi bi-pencil-square me-2"></i> تعديل الوجهة
                            </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['latitude']) && !empty($destination['longitude'])): ?>
                            <div class="location-map">
                                <div class="text-center">
                                    <i class="bi bi-map display-4 text-muted mb-3"></i>
                                    <p class="text-muted">إحداثيات الموقع</p>
                                    <p class="fw-bold"><?php echo $destination['latitude']; ?>, <?php echo $destination['longitude']; ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- وجهات مشابهة -->
                <?php if (!empty($similar_destinations)): ?>
                <div class="card mb-4 animate-fadeInUp" style="animation-delay: 0.6s;">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-compass me-2"></i> وجهات مشابهة
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($similar_destinations as $similar): 
                            $similar_rating = calculateAverageRating($similar['id'], true);
                        ?>
                        <div class="d-flex align-items-start mb-3 pb-3 border-bottom">
                            <div class="position-relative me-3">
                                <img src="<?php echo htmlspecialchars($similar['featured_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($similar['title']); ?>"
                                     class="rounded-3"
                                     style="width: 80px; height: 80px; object-fit: cover;">
                                <?php if ($similar['is_featured']): ?>
                                <span class="position-absolute top-0 start-0 translate-middle badge bg-warning">
                                    <i class="bi bi-star-fill"></i>
                                </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">
                                    <a href="single.php?id=<?php echo $similar['id']; ?>" 
                                       class="text-decoration-none text-dark fw-bold">
                                        <?php echo htmlspecialchars(substr($similar['title'], 0, 35)); ?>
                                        <?php if (strlen($similar['title']) > 35): ?>...<?php endif; ?>
                                    </a>
                                </h6>
                                <div class="d-flex align-items-center small text-muted mb-1">
                                    <i class="bi bi-geo-alt me-1"></i>
                                    <?php echo htmlspecialchars($similar['city']); ?>
                                </div>
                                <?php if ($similar_rating['count'] > 0): ?>
                                <div class="star-rating small">
                                    <?php
                                    $full_stars = floor($similar_rating['average']);
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $full_stars ? '<span class="star-full">★</span>' : '<span class="star-empty">☆</span>';
                                    }
                                    ?>
                                    <span class="text-muted ms-1">(<?php echo $similar_rating['count']; ?>)</span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="text-center mt-3">
                            <a href="index.php?category=<?php echo $destination['category_id']; ?>" 
                               class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-arrow-left me-1"></i> المزيد من هذه الفئة
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
               
            </div>
        </div>
    </div>

    <!-- نموذج المشاركة -->
    <div class="modal fade" id="shareModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title text-primary">
                        <i class="bi bi-share me-2"></i> مشاركة الوجهة
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <div class="mb-4">
                        <h6 class="text-muted mb-3">انسخ رابط الوجهة:</h6>
                        <div class="input-group">
                            <input type="text" 
                                   class="form-control border-primary" 
                                   id="share-url" 
                                   value="<?php echo SITE_URL . $_SERVER['REQUEST_URI']; ?>" 
                                   readonly>
                            <button class="btn btn-primary" type="button" onclick="copyShareUrl()">
                                <i class="bi bi-clipboard"></i> نسخ
                            </button>
                        </div>
                    </div>
                    
                    <h6 class="text-muted mb-3">أو شارك عبر:</h6>
                    <div class="social-share">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" 
                           class="social-share-btn btn-primary me-2">
                            <i class="bi bi-facebook fs-5"></i>
                        </a>
                        
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($destination['title']); ?>" 
                           target="_blank" 
                           class="social-share-btn btn-info me-2">
                            <i class="bi bi-twitter fs-5"></i>
                        </a>
                        
                        <a href="https://wa.me/?text=<?php echo urlencode($destination['title'] . ' ' . SITE_URL . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" 
                           class="social-share-btn btn-success me-2">
                            <i class="bi bi-whatsapp fs-5"></i>
                        </a>
                        
                        <a href="https://t.me/share/url?url=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($destination['title']); ?>" 
                           target="_blank" 
                           class="social-share-btn btn-primary">
                            <i class="bi bi-telegram fs-5"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- نموذج التواصل -->
    <div class="modal fade" id="contactModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تواصل مع الناشر</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="contact-form">
                        <input type="hidden" id="recipient-name" name="recipient_name">
                        <div class="mb-3">
                            <label for="message" class="form-label">رسالتك</label>
                            <textarea class="form-control" id="message" name="message" rows="4" 
                                      placeholder="اكتب رسالتك هنا..." required></textarea>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-2"></i> إرسال الرسالة
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>
    
    <script>
    // تهيئة Lightbox
    lightbox.option({
        'resizeDuration': 200,
        'wrapAround': true,
        'albumLabel': 'صورة %1 من %2',
        'fadeDuration': 300,
        'imageFadeDuration': 300
    });

    // نسخ رابط المشاركة
    function copyShareUrl() {
        const shareUrl = document.getElementById('share-url');
        shareUrl.select();
        shareUrl.setSelectionRange(0, 99999);
        
        try {
            navigator.clipboard.writeText(shareUrl.value);
            
            // تغيير نص الزر مؤقتاً
            const button = event.target;
            const originalHTML = button.innerHTML;
            button.innerHTML = '<i class="bi bi-check"></i> تم النسخ';
            button.classList.remove('btn-primary');
            button.classList.add('btn-success');
            
            setTimeout(() => {
                button.innerHTML = originalHTML;
                button.classList.remove('btn-success');
                button.classList.add('btn-primary');
            }, 2000);
            
            // إشعار النجاح
            showNotification('نجاح', 'تم نسخ الرابط بنجاح!', 'success');
        } catch (err) {
            console.error('فشل النسخ: ', err);
            showNotification('خطأ', 'تعذر نسخ الرابط. يرجى نسخه يدوياً.', 'error');
        }
    }

    // إضافة/إزالة من المفضلة
    function toggleFavorite(destinationId) {
        const button = document.getElementById('favorite-btn');
        const originalHTML = button.innerHTML;
        const originalClass = button.className;
        
        // إضافة مؤشر التحميل
        button.disabled = true;
        button.innerHTML = '<i class="bi bi-arrow-clockwise animate-spin me-2"></i> جاري المعالجة...';
        button.className = originalClass.replace('btn-danger btn-outline-danger', 'btn-secondary');
        
        // إرسال الطلب AJAX
        fetch('../includes/ajax/favorite.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'toggle',
                destination_id: destinationId,
                csrf_token: '<?php echo generateCSRFToken(); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.is_favorite) {
                    // تحديث الزر للإضافة
                    button.innerHTML = '<i class="bi bi-heart-fill me-2"></i> في المفضلة';
                    button.className = originalClass.replace('btn-outline-danger', 'btn-danger');
                    showNotification('نجاح', 'تمت إضافة الوجهة إلى المفضلة بنجاح!', 'success');
                    
                    // تأثير اهتزاز
                    button.classList.add('animate__animated', 'animate__tada');
                    setTimeout(() => {
                        button.classList.remove('animate__animated', 'animate__tada');
                    }, 1000);
                } else {
                    // تحديث الزر للإزالة
                    button.innerHTML = '<i class="bi bi-heart me-2"></i> أضف إلى المفضلة';
                    button.className = originalClass.replace('btn-danger', 'btn-outline-danger');
                    showNotification('تم', 'تمت إزالة الوجهة من المفضلة', 'info');
                    
                    // تأثير اهتزاز خفيف
                    button.classList.add('animate__animated', 'animate__shakeX');
                    setTimeout(() => {
                        button.classList.remove('animate__animated', 'animate__shakeX');
                    }, 1000);
                }
            } else {
                showNotification('خطأ', data.message || 'حدث خطأ غير متوقع', 'error');
                button.innerHTML = originalHTML;
                button.className = originalClass;
            }
            
            button.disabled = false;
        })
        .catch(error => {
            console.error('خطأ AJAX:', error);
            showNotification('خطأ', 'تعذر الاتصال بالخادم. الرجاء المحاولة لاحقاً.', 'error');
            button.innerHTML = originalHTML;
            button.className = originalClass;
            button.disabled = false;
        });
    }

    // عرض نموذج التواصل
    function showContactModal(authorName) {
        document.getElementById('recipient-name').value = authorName;
        const contactModal = new bootstrap.Modal(document.getElementById('contactModal'));
        contactModal.show();
    }

    // إرسال نموذج التواصل
    document.getElementById('contact-form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
        
        fetch('../includes/ajax/contact-author.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('نجاح', 'تم إرسال رسالتك بنجاح!', 'success');
                const contactModal = bootstrap.Modal.getInstance(document.getElementById('contactModal'));
                contactModal.hide();
                this.reset();
            } else {
                showNotification('خطأ', data.message || 'حدث خطأ أثناء الإرسال', 'error');
            }
        })
        .catch(error => {
            console.error('خطأ:', error);
            showNotification('خطأ', 'تعذر إرسال الرسالة. الرجاء المحاولة لاحقاً.', 'error');
        });
    });

    // دالة عرض الإشعارات
    function showNotification(title, message, type) {
        const toastContainer = document.getElementById('toast-container');
        
        // ألوان حسب النوع
        const colors = {
            'success': { bg: 'bg-success', text: 'text-white', icon: 'bi-check-circle' },
            'error': { bg: 'bg-danger', text: 'text-white', icon: 'bi-exclamation-circle' },
            'info': { bg: 'bg-info', text: 'text-white', icon: 'bi-info-circle' },
            'warning': { bg: 'bg-warning', text: 'text-dark', icon: 'bi-exclamation-triangle' }
        };
        
        const color = colors[type] || colors.info;
        
        // إنشاء Toast
        const toast = document.createElement('div');
        toast.className = `toast ${color.bg} ${color.text}`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="toast-header ${color.bg} ${color.text}">
                <i class="bi ${color.icon} me-2"></i>
                <strong class="me-auto">${title}</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">${message}</div>
        `;
        
        toastContainer.appendChild(toast);
        
        // تفعيل Toast
        const bsToast = new bootstrap.Toast(toast, {
            autohide: true,
            delay: 5000
        });
        bsToast.show();
        
        // إزالة Toast بعد الاختفاء
        toast.addEventListener('hidden.bs.toast', function () {
            toast.remove();
        });
    }

    // إضافة تأثير Scroll Animation
    document.addEventListener('DOMContentLoaded', function() {
        // إضافة تأثير للصور عند الظهور
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate__animated', 'animate__fadeInUp');
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);
        
        // مراقبة جميع العناصر التي نريد إضافة تأثير لها
        document.querySelectorAll('.card, .gallery-image, .review-card').forEach(el => {
            observer.observe(el);
        });
        
        // تحسين عرض الصور في الوصف
        document.querySelectorAll('.description-content img').forEach(img => {
            img.classList.add('img-fluid', 'rounded-3', 'mb-3', 'mt-2');
            img.style.maxHeight = '400px';
            img.style.objectFit = 'cover';
        });
    });
    </script>
</body>
</html>

<?php require_once '../includes/footer.php'; ?>