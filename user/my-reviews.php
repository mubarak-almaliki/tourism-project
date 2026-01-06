<?php
$page_title = 'تقييماتي';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';



$user_id = $_SESSION['user_id'];
$page = max(1, intval($_GET['page'] ?? 1));
$status = sanitize($_GET['status'] ?? 'all');
$action = sanitize($_GET['action'] ?? '');
$review_id = intval($_GET['review_id'] ?? 0);

// معالجة حذف التقييم
if ($action === 'delete' && $review_id) {
    try {
        $db = getDB();
        
        // التحقق من ملكية التقييم
        $stmt = $db->prepare("SELECT id FROM reviews WHERE id = ? AND user_id = ?");
        $stmt->execute([$review_id, $user_id]);
        
        if ($stmt->fetch()) {
            $stmt = $db->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->execute([$review_id]);
            
            setAlert('success', 'تم حذف التقييم بنجاح');
        } else {
            setAlert('error', 'ليس لديك صلاحية حذف هذا التقييم');
        }
        
        header('Location: my-reviews.php');
        exit;
    } catch (PDOException $e) {
        error_log("Error deleting review: " . $e->getMessage());
        setAlert('error', 'حدث خطأ أثناء حذف التقييم');
    }
}

try {
    $db = getDB();
    
    // بناء شروط الاستعلام
    $conditions = ["r.user_id = ?"];
    $params = [$user_id];
    
    if ($status === 'approved') {
        $conditions[] = "r.is_approved = 1";
    } elseif ($status === 'pending') {
        $conditions[] = "r.is_approved = 0";
    }
    
    $where_clause = implode(" AND ", $conditions);
    
    // إعدادات الترقيم
    $items_per_page = 10;
    $offset = ($page - 1) * $items_per_page;
    
    // جلب التقييمات
    $query = "SELECT r.*, d.title as destination_title, d.featured_image,
                     (SELECT COUNT(*) FROM review_interactions WHERE review_id = r.id AND interaction_type = 'like') as likes_count,
                     (SELECT COUNT(*) FROM review_interactions WHERE review_id = r.id AND interaction_type = 'helpful') as helpful_count,
                     (SELECT COUNT(*) FROM review_replies WHERE review_id = r.id AND is_approved = 1) as replies_count
              FROM reviews r
              JOIN destinations d ON r.destination_id = d.id
              WHERE $where_clause
              ORDER BY r.created_at DESC
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $final_params = array_merge($params, [$items_per_page, $offset]);
    $stmt->execute($final_params);
    $reviews = $stmt->fetchAll();
    
    // جلب الإحصائيات
    $stats_query = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) as approved,
                        SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END) as pending,
                        AVG(rating) as avg_rating
                    FROM reviews 
                    WHERE user_id = ?";
    
    $stmt = $db->prepare($stats_query);
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    // جلب عدد التقييمات لكل وجهة
    $destinations_query = "SELECT d.id, d.title, COUNT(r.id) as review_count
                          FROM reviews r
                          JOIN destinations d ON r.destination_id = d.id
                          WHERE r.user_id = ?
                          GROUP BY d.id, d.title
                          ORDER BY review_count DESC
                          LIMIT 5";
    
    $stmt = $db->prepare($destinations_query);
    $stmt->execute([$user_id]);
    $top_destinations = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading user reviews: " . $e->getMessage());
    $reviews = [];
    $stats = ['total' => 0, 'approved' => 0, 'pending' => 0, 'avg_rating' => 0];
    $top_destinations = [];
}

?>

<div class="container py-4">
    <div class="row">
        <div class="col-12 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/user/dashboard.php">لوحة التحكم</a></li>
                    <li class="breadcrumb-item active">تقييماتي</li>
                </ol>
            </nav>
            
            <h1 class="page-title mb-3">
                <i class="bi bi-star text-warning"></i> تقييماتي
            </h1>
            
            <p class="text-muted">إدارة جميع تقييماتك في الموقع</p>
        </div>
    </div>
    
    <!-- إحصائيات -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="card bg-light border-0 h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-primary mb-2"><?php echo $stats['total']; ?></div>
                    <h5 class="card-title">إجمالي التقييمات</h5>
                    <p class="text-muted small">جميع تقييماتك</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6 mb-3">
            <div class="card bg-light border-0 h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-success mb-2"><?php echo $stats['approved']; ?></div>
                    <h5 class="card-title">مقبولة</h5>
                    <p class="text-muted small">تمت الموافقة عليها</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6 mb-3">
            <div class="card bg-light border-0 h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-warning mb-2"><?php echo $stats['pending']; ?></div>
                    <h5 class="card-title">بانتظار المراجعة</h5>
                    <p class="text-muted small">تحتاج إلى موافقة</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-6 mb-3">
            <div class="card bg-light border-0 h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-info mb-2"><?php echo round($stats['avg_rating'], 1); ?></div>
                    <h5 class="card-title">متوسط التقييم</h5>
                    <div class="rating-stars small text-warning">
                        <?php
                        $avg = round($stats['avg_rating'], 1);
                        $full_stars = floor($avg);
                        $half_star = $avg - $full_stars >= 0.5;
                        
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $full_stars) {
                                echo '<i class="bi bi-star-fill"></i>';
                            } elseif ($i == $full_stars + 1 && $half_star) {
                                echo '<i class="bi bi-star-half"></i>';
                            } else {
                                echo '<i class="bi bi-star"></i>';
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- الشريط الجانبي -->
        <div class="col-lg-3 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <!-- التصفية حسب الحالة -->
                    <div class="mb-4">
                        <h6 class="mb-3"><i class="bi bi-funnel"></i> التصفية</h6>
                        <div class="list-group list-group-flush">
                            <a href="my-reviews.php"

class="list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center <?php echo $status === 'all' ? 'active' : ''; ?>">
                                جميع التقييمات
                                <span class="badge bg-primary rounded-pill"><?php echo $stats['total']; ?></span>
                            </a>
                            <a href="my-reviews.php?status=approved" 
                               class="list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center <?php echo $status === 'approved' ? 'active' : ''; ?>">
                                المقبولة
                                <span class="badge bg-success rounded-pill"><?php echo $stats['approved']; ?></span>
                            </a>
                            <a href="my-reviews.php?status=pending" 
                               class="list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center <?php echo $status === 'pending' ? 'active' : ''; ?>">
                                بانتظار المراجعة
                                <span class="badge bg-warning rounded-pill"><?php echo $stats['pending']; ?></span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- أفضل الوجهات -->
                    <?php if (!empty($top_destinations)): ?>
                    <div class="mt-4">
                        <h6 class="mb-3"><i class="bi bi-trophy"></i> أفضل الوجهات</h6>
                        <div class="list-group list-group-flush">
                            <?php foreach ($top_destinations as $dest): ?>
                            <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $dest['id']; ?>" 
                               class="list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center">
                                <span class="text-truncate" style="max-width: 70%;"><?php echo htmlspecialchars($dest['title']); ?></span>
                                <span class="badge bg-secondary rounded-pill"><?php echo $dest['review_count']; ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- إجراءات سريعة -->
                    <div class="mt-4">
                        <h6 class="mb-2">إجراءات سريعة</h6>
                        <div class="d-grid gap-2">
                            <a href="<?php echo SITE_URL; ?>/destinations/" class="btn btn-outline-primary">
                                <i class="bi bi-plus-circle"></i> إضافة تقييم جديد
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<!-- قائمة التقييمات -->
        <div class="col-lg-9">
            <?php if (empty($reviews)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5">
                    <i class="bi bi-chat-quote fs-1 text-muted mb-3"></i>
                    <h3>لا توجد تقييمات</h3>
                    <p class="text-muted mb-4">لم تقم بإضافة أي تقييمات بعد.</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="<?php echo SITE_URL; ?>/destinations/" class="btn btn-primary">
                            <i class="bi bi-compass"></i> استكشف الوجهات
                        </a>
                        <a href="<?php echo SITE_URL; ?>/user/dashboard.php" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-right"></i> العودة للوحة التحكم
                        </a>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- قائمة التقييمات -->
            <div class="reviews-list">
                <?php foreach ($reviews as $review): 
                    $review_images = !empty($review['review_images']) ? json_decode($review['review_images'], true) : [];
                ?>
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body">
                        <!-- رأس التقييم -->
                        <div class="d-flex align-items-start mb-3">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-1">
                                            <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $review['destination_id']; ?>" 
                                               class="text-decoration-none">
                                                <?php echo htmlspecialchars($review['destination_title']); ?>
                                            </a>
                                        </h5>
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <div class="rating-stars text-warning">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php echo $i <= $review['rating'] ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; ?>
                                                <?php endfor; ?>
                                                <span class="text-muted ms-2"><?php echo $review['rating']; ?> من 5</span>
                                            </div>
                                            <span class="badge bg-<?php echo $review['is_approved'] ? 'success' : 'warning'; ?>">
                                                <?php echo $review['is_approved'] ? 'مقبول' : 'بانتظار المراجعة'; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo arabicDate($review['created_at']); ?></small>
                                </div>
                                
                                <?php if (!empty($review['title'])): ?>
                                <h6 class="mb-2 mt-2"><?php echo htmlspecialchars($review['title']); ?></h6>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- نص التقييم -->
                        <p class="mb-3"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>

<!-- صور التقييم -->
                        <?php if (!empty($review_images)): ?>
                        <div class="mb-3">
                            <div class="row g-2">
                                <?php foreach ($review_images as $index => $image): 
                                    if ($index < 3): ?>
                                <div class="col-4">
                                    <a href="<?php echo htmlspecialchars($image['original']); ?>" 
                                       data-lightbox="review-<?php echo $review['id']; ?>"
                                       class="d-block">
                                        <img src="<?php echo htmlspecialchars($image['thumbnail'] ?? $image['original']); ?>" 
                                             alt="صورة التقييم"
                                             class="img-fluid rounded-3"
                                             style="height: 100px; object-fit: cover; width: 100%;">
                                    </a>
                                </div>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- إحصائيات التفاعل -->
                        <div class="d-flex justify-content-between align-items-center border-top pt-3">
                            <div class="d-flex gap-3 text-muted small">
                                <span>
                                    <i class="bi bi-hand-thumbs-up"></i> <?php echo $review['likes_count']; ?> إعجاب
                                </span>
                                <span>
                                    <i class="bi bi-check-circle"></i> <?php echo $review['helpful_count']; ?> مفيد
                                </span>
                                <span>
                                    <i class="bi bi-chat-left"></i> <?php echo $review['replies_count']; ?> رد
                                </span>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $review['destination_id']; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> عرض
                                </a>
                                <a href="<?php echo SITE_URL; ?>/destinations/edit-review.php?id=<?php echo $review['id']; ?>" 
                                   class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil"></i> تعديل
                                </a>
                                <a href="my-reviews.php?action=delete&review_id=<?php echo $review['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('هل أنت متأكد من حذف هذا التقييم؟')">
                                    <i class="bi bi-trash"></i> حذف
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- الترقيم -->
            <?php if (ceil(count($reviews) / $items_per_page) > 1): ?>
            <nav aria-label="ترقيم التقييمات" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="my-reviews.php?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?>">
                            <i class="bi bi-chevron-right"></i> السابق
                        </a>
                    </li>

<?php for ($i = 1; $i <= ceil(count($reviews) / $items_per_page); $i++): ?>
                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                        <a class="page-link" href="my-reviews.php?page=<?php echo $i; ?>&status=<?php echo $status; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= ceil(count($reviews) / $items_per_page) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="my-reviews.php?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?>">
                            التالي <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // تفعيل Lightbox للصور
    if (typeof lightbox !== 'undefined') {
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true,
            'albumLabel': 'صورة %1 من %2'
        });
    }
});
</script>

<style>
.reviews-list .card {
    transition: transform 0.3s ease;
}

.reviews-list .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.rating-stars {
    direction: ltr;
    unicode-bidi: bidi-override;
}
</style>

<?php require_once '../includes/footer.php';
