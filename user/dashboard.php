<?php
$page_title = 'لوحة التحكم';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';



$current_user = getCurrentUser();

// تحقق إذا كان المستخدم موجوداً
if (!$current_user) {
    setAlert('error', 'يجب تسجيل الدخول للوصول إلى هذه الصفحة');
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $current_user['id'];

try {
    $db = getDB();
    
    // إحصائيات المستخدم - استخدام prepared statements
    $stmt = $db->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $favorites_count = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ? AND is_approved = 1");
    $stmt->execute([$user_id]);
    $reviews_count = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ? AND is_approved = 0");
    $stmt->execute([$user_id]);
    $pending_reviews = $stmt->fetchColumn();
    
    // أحدث المفضلة
    $stmt = $db->prepare("SELECT d.*, f.created_at as fav_date 
                         FROM favorites f 
                         JOIN destinations d ON f.destination_id = d.id 
                         WHERE f.user_id = ? 
                         ORDER BY f.created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $recent_favorites = $stmt->fetchAll();
    
    // أحدث التقييمات
    $stmt = $db->prepare("SELECT r.*, d.title as destination_title 
                         FROM reviews r 
                         JOIN destinations d ON r.destination_id = d.id 
                         WHERE r.user_id = ? 
                         ORDER BY r.created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $recent_reviews = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading user dashboard: " . $e->getMessage());
    $favorites_count = $reviews_count = $pending_reviews = 0;
    $recent_favorites = $recent_reviews = [];
}
?>

<div class="row">
    <!-- إحصائيات سريعة -->
    <div class="col-12 mb-4">
        <h1 class="page-title">مرحباً <?php echo htmlspecialchars($current_user['name']); ?>!</h1>
        <p class="text-muted">هذه نظرة عامة على حسابك وأنشطتك.</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body text-center">
                <div class="display-6 text-primary mb-2"><?php echo $favorites_count; ?></div>
                <h5 class="card-title">المفضلة</h5>
                <p class="text-muted small">الوجهات التي حفظتها</p>
                <a href="favorites.php" class="btn btn-sm btn-outline-primary">عرض الكل</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body text-center">
                <div class="display-6 text-success mb-2"><?php echo $reviews_count; ?></div>
                <h5 class="card-title">التقييمات</h5>
                <p class="text-muted small">التقييمات المقبولة</p>
                <a href="my-reviews.php" class="btn btn-sm btn-outline-success">عرض الكل</a>
            </div>
        </div>
    </div>

<div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body text-center">
                <div class="display-6 text-warning mb-2"><?php echo $pending_reviews; ?></div>
                <h5 class="card-title">بانتظار المراجعة</h5>
                <p class="text-muted small">تقييمات تنتظر الموافقة</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- أحدث المفضلة -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent border-0">
                <h5 class="mb-0"><i class="bi bi-heart text-danger me-2"></i> أحدث المفضلة</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_favorites)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-heart fs-1 text-muted mb-3"></i>
                    <p class="text-muted">لا توجد وجهات في المفضلة</p>
                    <a href="<?php echo SITE_URL; ?>/destinations/" class="btn btn-sm btn-primary">
                        استكشف الوجهات
                    </a>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recent_favorites as $fav): ?>
                    <div class="list-group-item border-0 px-0 py-3">
                        <div class="d-flex align-items-start">
                            <img src="<?php echo htmlspecialchars($fav['featured_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($fav['title']); ?>"
                                 class="rounded-3 me-3"
                                 style="width: 80px; height: 80px; object-fit: cover;">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">
                                    <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $fav['id']; ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($fav['title']); ?>
                                    </a>
                                </h6>
                                <div class="d-flex align-items-center small text-muted mb-1">
                                    <i class="bi bi-geo-alt me-1"></i>
                                    <?php echo htmlspecialchars($fav['city'] . ', ' . $fav['country']); ?>
                                </div>
                                <div class="small text-muted">
                                    <i class="bi bi-clock me-1"></i>
                                    <?php echo arabicDate($fav['fav_date'], 'd F Y'); ?>
                                </div>
                            </div>
                            <a href="favorites.php?remove=<?php echo $fav['id']; ?>" 
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('هل تريد إزالة هذه الوجهة من المفضلة؟')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-center mt-3">
                    <a href="favorites.php" class="btn btn-outline-primary btn-sm">عرض جميع المفضلة</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<!-- أحدث التقييمات -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent border-0">
                <h5 class="mb-0"><i class="bi bi-star text-warning me-2"></i> أحدث التقييمات</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_reviews)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-chat-quote fs-1 text-muted mb-3"></i>
                    <p class="text-muted">لم تقم بإضافة أي تقييمات بعد</p>
                    <a href="<?php echo SITE_URL; ?>/destinations/" class="btn btn-sm btn-primary">
                        قم بتقييم وجهة
                    </a>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recent_reviews as $review): ?>
                    <div class="list-group-item border-0 px-0 py-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="mb-0"><?php echo htmlspecialchars($review['destination_title']); ?></h6>
                            <span class="badge bg-<?php echo $review['is_approved'] ? 'success' : 'warning'; ?>">
                                <?php echo $review['is_approved'] ? 'مقبول' : 'بانتظار المراجعة'; ?>
                            </span>
                        </div>
                        <div class="rating-stars text-warning small mb-2">
                            <?php
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $review['rating'] ? '★' : '☆';
                            }
                            ?>
                        </div>
                        <p class="small text-muted mb-2">
                            <?php echo htmlspecialchars(substr($review['comment'], 0, 100)); ?>...
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <?php echo arabicDate($review['created_at'], 'd F Y'); ?>
                            </small>
                            <div>
                                <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $review['destination_id']; ?>#reviews" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="my-reviews.php?edit=<?php echo $review['id']; ?>" 
                                   class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-center mt-3">
                    <a href="my-reviews.php" class="btn btn-outline-primary btn-sm">عرض جميع التقييمات</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- الأنشطة المقترحة -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-transparent border-0">
                <h5 class="mb-0"><i class="bi bi-lightbulb text-primary me-2"></i> اقتراحات لأنشطتك</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light border-0 h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-pencil-square fs-1 text-primary mb-3"></i>
                                <h6>اكتب تقييماً</h6>
                                <p class="small text-muted mb-3">شارك تجربتك مع الآخرين</p>

<a href="<?php echo SITE_URL; ?>/destinations/" class="btn btn-sm btn-primary">
                                    استكشف الوجهات
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light border-0 h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-person-circle fs-1 text-success mb-3"></i>
                                <h6>اكمل ملفك الشخصي</h6>
                                <p class="small text-muted mb-3">أضف صورة ومعلومات عنك</p>
                                <a href="profile.php" class="btn btn-sm btn-success">
                                    تحديث الملف الشخصي
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light border-0 h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-gear fs-1 text-warning mb-3"></i>
                                <h6>تحقق من إعداداتك</h6>
                                <p class="small text-muted mb-3">تحديث معلومات الحساب</p>
                                <a href="settings.php" class="btn btn-sm btn-warning">
                                    فتح الإعدادات
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>