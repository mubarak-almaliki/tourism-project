<?php
// بدء الـ buffer في أعلى الملف
ob_start();

$page_title = 'التقييمات التفاعلية';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

$destination_id = intval($_GET['destination_id'] ?? 0);
$review_id = intval($_GET['review_id'] ?? 0);
$action = sanitize($_GET['action'] ?? 'view');

if (!$destination_id && !$review_id) {
    setAlert('error', 'معرف غير صالح');
    header('Location: index.php');
    exit;
}
try {
    $db = getDB();
    
    if ($destination_id) {
        // جلب بيانات الوجهة
        $stmt = $db->prepare("SELECT id, title FROM destinations WHERE id = ?");
        $stmt->execute([$destination_id]);
        $destination = $stmt->fetch();
        
        if (!$destination) {
            setAlert('error', 'الوجهة غير موجودة');
            header('Location: index.php');
            exit;
        }
        
        $page_title = 'تقييمات ' . $destination['title'];
        
        // جلب جميع التقييمات للوجهة
        $stmt = $db->prepare("
            SELECT r.*, u.name as user_name, u.avatar,
                   (SELECT COUNT(*) FROM review_interactions WHERE review_id = r.id AND interaction_type = 'like') as likes_count,
                   (SELECT COUNT(*) FROM review_interactions WHERE review_id = r.id AND interaction_type = 'helpful') as helpful_count,
                   (SELECT COUNT(*) FROM review_replies WHERE review_id = r.id AND is_approved = 1) as replies_count
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            WHERE r.destination_id = ? AND r.is_approved = 1
            ORDER BY 
                CASE WHEN r.rating = 5 THEN 1 
                     WHEN r.rating = 1 THEN 3
                     ELSE 2 END,
                (likes_count + helpful_count) DESC,
                r.created_at DESC
        ");
        $stmt->execute([$destination_id]);
        $reviews = $stmt->fetchAll();
    }
    
    if ($review_id) {
        // جلب بيانات التقييم المحدد
        $stmt = $db->prepare("
            SELECT r.*, u.name as user_name, u.avatar, d.title as destination_title, d.id as destination_id
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            LEFT JOIN destinations d ON r.destination_id = d.id
            WHERE r.id = ?
        ");
        $stmt->execute([$review_id]);
        $review = $stmt->fetch();
        
        if (!$review) {
            setAlert('error', 'التقييم غير موجود');
            header('Location: index.php');
            exit;
        }
        
        $destination_id = $review['destination_id'];
        $page_title = 'تقييم مفصل';
        
        // جلب ردود التقييم
        $replies = getReviewReplies($review_id);
        
        // جلب تفاعلات التقييم
        $interactions = getReviewInteractions($review_id, isLoggedIn() ? $_SESSION['user_id'] : null);
    }
    
} catch (PDOException $e) {
    error_log("Error loading reviews: " . $e->getMessage());
    setAlert('error', 'حدث خطأ أثناء تحميل التقييمات');
    header('Location: index.php');
    exit;
}
?>

<div class="container py-4">
    <!-- رأس الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="page-title"><?php echo $page_title; ?></h1>
            <?php if ($destination_id && isset($destination)): ?>
            <p class="text-muted">
                <a href="single.php?id=<?php echo $destination_id; ?>" class="text-decoration-none">
                    <i class="bi bi-arrow-right"></i> العودة إلى الوجهة
                </a>
            </p>
            <?php endif; ?>
        </div>
        
        <?php if (isLoggedIn() && $destination_id): ?>
        <a href="add-review.php?destination_id=<?php echo $destination_id; ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> أضف تقييمك
        </a>
        <?php endif; ?>
    </div>

<?php if ($action === 'view' && $destination_id && isset($reviews)): ?>
    <!-- عرض جميع التقييمات -->
    <div class="row">
        <!-- إحصائيات التقييمات -->
        <div class="col-lg-3 mb-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 80px;">
                <div class="card-body">
                    <h5 class="mb-3">إحصائيات التقييمات</h5>
                    
                    <?php
                    // حساب متوسط التقييمات
                    $total_rating = 0;
                    $rating_counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
                    
                    foreach ($reviews as $review) {
                        $total_rating += $review['rating'];
                        $rating_counts[$review['rating']]++;
                    }
                    
                    $average_rating = count($reviews) > 0 ? $total_rating / count($reviews) : 0;
                    ?>
                    
                    <div class="text-center mb-4">
                        <div class="display-4 fw-bold text-warning"><?php echo number_format($average_rating, 1); ?></div>
                        <div class="rating-stars fs-4 mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?php if ($i <= floor($average_rating)): ?>
                            <i class="bi bi-star-fill"></i>
                            <?php elseif ($i == ceil($average_rating) && fmod($average_rating, 1) >= 0.5): ?>
                            <i class="bi bi-star-half"></i>
                            <?php else: ?>
                            <i class="bi bi-star"></i>
                            <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <p class="text-muted mb-0"><?php echo count($reviews); ?> تقييم</p>
                    </div>
                    
                    <!-- توزيع التقييمات -->
                    <div class="mb-3">
                        <h6>توزيع التقييمات</h6>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                        <div class="d-flex align-items-center mb-2">
                            <div class="text-warning me-2" style="width: 20px;">
                                <?php echo $i; ?> <i class="bi bi-star-fill"></i>
                            </div>
                            <div class="progress flex-grow-1" style="height: 8px;">
                                <?php
                                $percentage = count($reviews) > 0 ? ($rating_counts[$i] / count($reviews)) * 100 : 0;
                                ?>
                                <div class="progress-bar bg-warning" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                            <div class="text-muted ms-2" style="width: 40px;">
                                <?php echo $rating_counts[$i]; ?>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                    
                    <!-- تصفية التقييمات -->
                    <div class="mt-4">
                        <h6>تصفية حسب</h6>
                        <div class="list-group list-group-flush">
                            <a href="?destination_id=<?php echo $destination_id; ?>&filter=with_photos" 
                               class="list-group-item list-group-item-action border-0">
                                <i class="bi bi-image text-primary me-2"></i> مع صور
                            </a>
                            <a href="?destination_id=<?php echo $destination_id; ?>&filter=most_helpful" 
                               class="list-group-item list-group-item-action border-0">
                                <i class="bi bi-hand-thumbs-up text-success me-2"></i> الأكثر فائدة
                            </a>
                            <a href="?destination_id=<?php echo $destination_id; ?>&filter=most_recent"

class="list-group-item list-group-item-action border-0">
                                <i class="bi bi-clock text-info me-2"></i> الأحدث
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
                    <p class="text-muted mb-4">كن أول من يقيّم هذه الوجهة!</p>
                    <?php if (isLoggedIn()): ?>
                    <a href="add-review.php?destination_id=<?php echo $destination_id; ?>" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> أضف تقييمك
                    </a>
                    <?php else: ?>
                    <a href="../auth/login.php" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-right"></i> سجل الدخول لتضيف تقييمك
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="reviews-list">
                <?php foreach ($reviews as $review): 
                    $review_images = !empty($review['review_images']) ? json_decode($review['review_images'], true) : [];
                ?>
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body">
                        <!-- رأس التقييم -->
                        <div class="d-flex align-items-start mb-3">
                            <img src="<?php echo htmlspecialchars($review['avatar'] ?? 'https://via.placeholder.com/50'); ?>" 
                                 alt="<?php echo htmlspecialchars($review['user_name']); ?>"
                                 class="rounded-circle me-3"
                                 width="50" height="50">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h5>
                                        <div class="rating-stars text-warning mb-1">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php echo $i <= $review['rating'] ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; ?>
                                            <?php endfor; ?>
                                            <span class="text-muted ms-2"><?php echo $review['rating']; ?> من 5</span>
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

if ($index < 4): ?>
                                <div class="col-6 col-md-3">
                                    <a href="<?php echo htmlspecialchars($image['original']); ?>" 
                                       data-lightbox="review-<?php echo $review['id']; ?>"
                                       class="d-block">
                                        <img src="<?php echo htmlspecialchars($image['thumbnail'] ?? $image['original']); ?>" 
                                             alt="صورة التقييم"
                                             class="img-fluid rounded-3"
                                             style="height: 150px; object-fit: cover; width: 100%;">
                                    </a>
                                </div>
                                <?php endif; endforeach; ?>
                                
                                <?php if (count($review_images) > 4): ?>
                                <div class="col-6 col-md-3">
                                    <a href="reviews.php?review_id=<?php echo $review['id']; ?>" 
                                       class="d-flex align-items-center justify-content-center bg-light rounded-3 h-100 text-decoration-none">
                                        <div class="text-center">
                                            <i class="bi bi-plus-circle fs-1 text-muted"></i>
                                            <div class="small text-muted">+<?php echo count($review_images) - 4; ?> صورة</div>
                                        </div>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- تفاعلات التقييم -->
                        <div class="d-flex justify-content-between align-items-center border-top pt-3">
                            <div class="d-flex gap-3">
                                <button class="btn btn-sm btn-outline-primary review-like-btn" 
                                        data-review-id="<?php echo $review['id']; ?>">
                                    <i class="bi bi-hand-thumbs-up"></i>
                                    <span class="like-count"><?php echo $review['likes_count']; ?></span> إعجاب
                                </button>
                                
                                <button class="btn btn-sm btn-outline-success review-helpful-btn" 
                                        data-review-id="<?php echo $review['id']; ?>">
                                    <i class="bi bi-check-circle"></i>
                                    <span class="helpful-count"><?php echo $review['helpful_count']; ?></span> مفيد
                                </button>
                                
                                <a href="reviews.php?review_id=<?php echo $review['id']; ?>" 
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-chat-left"></i>
                                    <span><?php echo $review['replies_count']; ?></span> رد
                                </a>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <a href="reviews.php?review_id=<?php echo $review['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> عرض التفاصيل
                                </a>
                                
                                <?php if (canEditReview($review['id'], isLoggedIn() ? $_SESSION['user_id'] : 0)): ?>
                                <a href="edit-review.php?id=<?php echo $review['id']; ?>"

class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil"></i> تعديل
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- الترقيم -->
            <?php if (count($reviews) > 10): ?>
            <nav aria-label="ترقيم التقييمات" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item disabled">
                        <a class="page-link" href="#" tabindex="-1">
                            <i class="bi bi-chevron-right"></i> السابق
                        </a>
                    </li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                    <li class="page-item">
                        <a class="page-link" href="#">
                            التالي <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <?php elseif ($action === 'detail' && $review_id && isset($review)): ?>
    <!-- عرض تفاصيل التقييم -->
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- التقييم الرئيسي -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <!-- رأس التقييم -->
                    <div class="d-flex align-items-start mb-4">
                        <img src="<?php echo htmlspecialchars($review['avatar'] ?? 'https://via.placeholder.com/60'); ?>" 
                             alt="<?php echo htmlspecialchars($review['user_name']); ?>"
                             class="rounded-circle me-3"
                             width="60" height="60">
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h4 class="mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h4>
                                    <div class="rating-stars text-warning fs-5 mb-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php echo $i <= $review['rating'] ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; ?>
                                        <?php endfor; ?>
                                        <span class="text-muted ms-2"><?php echo $review['rating']; ?> من 5</span>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted d-block"><?php echo arabicDate($review['created_at']); ?></small>
                                    <a href="single.php?id=<?php echo $review['destination_id']; ?>" 
                                       class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="bi bi-compass"></i> <?php echo htmlspecialchars($review['destination_title']); ?>
                                    </a>
                                </div>
                            </div>
                            
                            <?php if (!empty($review['title'])): ?>
                            <h5 class="mb-3 mt-3"><?php echo htmlspecialchars($review['title']); ?></h5>
                            <?php endif; ?>
                        </div>
                    </div>

<!-- نص التقييم -->
                    <div class="mb-4">

<p class="fs-5"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                    </div>
                    
                    <!-- صور التقييم -->
                    <?php 
                    $review_images = !empty($review['review_images']) ? json_decode($review['review_images'], true) : [];
                    if (!empty($review_images)): 
                    ?>
                    <div class="mb-4">
                        <h5 class="mb-3"><i class="bi bi-images text-primary me-2"></i> صور التقييم</h5>
                        <div class="row g-3">
                            <?php foreach ($review_images as $index => $image): ?>
                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="position-relative">
                                    <a href="<?php echo htmlspecialchars($image['original']); ?>" 
                                       data-lightbox="review-detail"
                                       class="d-block">
                                        <img src="<?php echo htmlspecialchars($image['thumbnail'] ?? $image['original']); ?>" 
                                             alt="صورة التقييم <?php echo $index + 1; ?>"
                                             class="img-fluid rounded-3"
                                             style="height: 200px; object-fit: cover; width: 100%;">
                                    </a>
                                    <?php if (canEditReview($review_id, isLoggedIn() ? $_SESSION['user_id'] : 0)): ?>
                                    <button class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 delete-image-btn"
                                            data-image-url="<?php echo htmlspecialchars($image['original']); ?>"
                                            data-review-id="<?php echo $review_id; ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- تفاعلات التقييم -->
                    <div class="border-top pt-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex gap-3">
                                <button class="btn btn-outline-primary review-like-btn" 
                                        data-review-id="<?php echo $review_id; ?>">
                                    <i class="bi bi-hand-thumbs-up"></i>
                                    <span class="like-count"><?php echo $interactions['interactions']['like']['count']; ?></span> إعجاب
                                </button>
                                
                                <button class="btn btn-outline-success review-helpful-btn" 
                                        data-review-id="<?php echo $review_id; ?>">
                                    <i class="bi bi-check-circle"></i>
                                    <span class="helpful-count"><?php echo $interactions['interactions']['helpful']['count']; ?></span> مفيد
                                </button>
                                
                                <button class="btn btn-outline-danger report-review-btn" 
                                        data-review-id="<?php echo $review_id; ?>">
                                    <i class="bi bi-flag"></i> إبلاغ
                                </button>
                            </div>

<div class="d-flex gap-2">
                                <button class="btn btn-outline-secondary" onclick="window.print()">
                                    <i class="bi bi-printer"></i> طباعة
                                </button>
                                
                                <?php if (canEditReview($review_id, isLoggedIn() ? $_SESSION['user_id'] : 0)): ?>
                                <a href="edit-review.php?id=<?php echo $review_id; ?>" 
                                   class="btn btn-warning">
                                    <i class="bi bi-pencil"></i> تعديل التقييم
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- إضافة رد -->
            <?php if (isLoggedIn()): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <h5 class="mb-3"><i class="bi bi-reply text-primary me-2"></i> أضف رداً</h5>
                    <form id="reply-form">
                        <input type="hidden" name="review_id" value="<?php echo $review_id; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <textarea class="form-control" 
                                      name="reply_text" 
                                      rows="3" 
                                      placeholder="اكتب ردك هنا..." 
                                      required></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> إرسال الرد
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- عرض الردود -->
            <?php if (!empty($replies)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h5 class="mb-4">
                        <i class="bi bi-chat-left-text text-primary me-2"></i> 
                        الردود (<span id="replies-count"><?php echo count($replies); ?></span>)
                    </h5>
                    
                    <div id="replies-list">
                        <?php foreach ($replies as $reply): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex align-items-start mb-2">
                                <img src="<?php echo htmlspecialchars($reply['avatar'] ?? 'https://via.placeholder.com/40'); ?>"

alt="<?php echo htmlspecialchars($reply['user_name']); ?>"
                                     class="rounded-circle me-3"
                                     width="40" height="40">
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($reply['user_name']); ?></h6>
                                        <small class="text-muted"><?php echo arabicDate($reply['created_at']); ?></small>
                                    </div>
                                    <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($reply['reply_text'])); ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- نماذج وإضافات JavaScript -->
<script>
$(document).ready(function() {
    // تفعيل Lightbox للصور
    lightbox.option({
        'resizeDuration': 200,
        'wrapAround': true,
        'albumLabel': 'صورة %1 من %2'
    });
    
    // إدارة الإعجابات
    $('.review-like-btn').click(function() {
        var button = $(this);
        var reviewId = button.data('review-id');
        
        if (!isLoggedIn) {
            alert('يجب تسجيل الدخول لإضافة إعجاب');
            return;
        }
        
        $.ajax({
            url: '<?php echo SITE_URL; ?>/includes/ajax/review-interaction.php',
            method: 'POST',
            data: {
                action: 'like',
                review_id: reviewId,
                csrf_token: '<?php echo generateCSRFToken(); ?>'
            },
            success: function(response) {
                var result = JSON.parse(response);
                if (result.success) {
                    var countElement = button.find('.like-count');
                    var currentCount = parseInt(countElement.text());
                    
                    if (result.action === 'added') {
                        countElement.text(currentCount + 1);
                        button.removeClass('btn-outline-primary').addClass('btn-primary');
                    } else {
                        countElement.text(Math.max(0, currentCount - 1));
                        button.removeClass('btn-primary').addClass('btn-outline-primary');
                    }
                }
            }
        });
    });
    
    // إدارة التقييمات المفيدة
    $('.review-helpful-btn').click(function() {
        var button = $(this);
        var reviewId = button.data('review-id');
        
        if (!isLoggedIn) {
            alert('يجب تسجيل الدخول لتقييم الفائدة');
            return;
        }
        
        $.ajax({
            url: '<?php echo SITE_URL; ?>/includes/ajax/review-interaction.php',
            method: 'POST',
            data: {
                action: 'helpful',
                review_id: reviewId,
                csrf_token: '<?php echo generateCSRFToken(); ?>'
            },
            success: function(response) {
                var result = JSON.parse(response);
                if (result.success) {
                    var countElement = button.find('.helpful-count');
                    var currentCount = parseInt(countElement.text());
                    
                    if (result.action === 'added') {
                        countElement.text(currentCount + 1);
                        button.removeClass('btn-outline-success').addClass('btn-success');
                    } else {
                        countElement.text(Math.max(0, currentCount - 1));
                        button.removeClass('btn-success').addClass('btn-outline-success');
                    }
                }
            }
        });
    });

// حذف صور التقييم
    $('.delete-image-btn').click(function() {
        var button = $(this);
        var imageUrl = button.data('image-url');
        var reviewId = button.data('review-id');
        
        if (!confirm('هل أنت متأكد من حذف هذه الصورة؟')) {
            return;
        }
        
        $.ajax({
            url: '<?php echo SITE_URL; ?>/includes/ajax/delete-review-image.php',
            method: 'POST',
            data: {
                review_id: reviewId,
                image_url: imageUrl,
                csrf_token: '<?php echo generateCSRFToken(); ?>'
            },
            success: function(response) {
                var result = JSON.parse(response);
                if (result.success) {
                    button.closest('.col-6').remove();
                    showToast('تم حذف الصورة بنجاح', 'success');
                } else {
                    showToast(result.message, 'error');
                }
            }
        });
    });
    
    // إضافة رد جديد
    $('#reply-form').submit(function(e) {
        e.preventDefault();
        var form = $(this);
        
        $.ajax({
            url: '<?php echo SITE_URL; ?>/includes/ajax/add-review-reply.php',
            method: 'POST',
            data: form.serialize(),
            success: function(response) {
                var result = JSON.parse(response);
                if (result.success) {
                    // إضافة الرد الجديد للقائمة
                    var replyHtml = 
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex align-items-start mb-2">
                                <img src="<?php echo isLoggedIn() ? getCurrentUser()['avatar'] : 'https://via.placeholder.com/40'; ?>" 
                                     alt="<?php echo isLoggedIn() ? getCurrentUser()['name'] : 'مستخدم'; ?>"
                                     class="rounded-circle me-3"
                                     width="40" height="40">
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h6 class="mb-0"><?php echo isLoggedIn() ? getCurrentUser()['name'] : 'مستخدم'; ?></h6>
                                        <small class="text-muted">الآن</small>
                                    </div>
                                    <p class="mb-0 mt-2">${$('#reply-form textarea').val()}</p>
                                </div>
                            </div>
                        </div>
                    ;
                    
                    if ($('#replies-list').length) {
                        $('#replies-list').append(replyHtml);
                        $('#replies-count').text(parseInt($('#replies-count').text()) + 1);
                    } else {
                        $('#replies-list').html(replyHtml);
                        $('#replies-count').text(1);
                    }
                    
                    form[0].reset();
                    showToast('تم إضافة ردك بنجاح', 'success');
                } else {
                    showToast(result.message, 'error');
                }
            }
        });
    });
    
    // الإبلاغ عن التقييم
    $('.report-review-btn').click(function() {
        var reviewId = $(this).data('review-id');
        
        if (!isLoggedIn) {
            alert('يجب تسجيل الدخول للإبلاغ عن محتوى');
            return;
        }
        
        var reason = prompt('ما سبب الإبلاغ عن هذا التقييم؟');
        if (reason) {
            $.ajax({
                url: '<?php echo SITE_URL; ?>/includes/ajax/review-interaction.php',
                method: 'POST',
                data: {
                    action: 'report',
                    review_id: reviewId,
                    reason: reason,
                    csrf_token: '<?php echo generateCSRFToken(); ?>'
                },
                success: function(response) {
                    var result = JSON.parse(response);

if (result.success) {
                        showToast('تم الإبلاغ عن التقييم بنجاح', 'success');
                    } else {
                        showToast(result.message, 'error');
                    }
                }
            });
        }
    });
});

// دالة لعرض رسائل التنبيه
function showToast(message, type) {
    var toast = $(
        <div class="toast align-items-center text-white bg-${type} border-0 position-fixed bottom-0 end-0 m-3" role="alert">
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    );
    
    $('body').append(toast);
    var bsToast = new bootstrap.Toast(toast[0]);
    bsToast.show();
    
    toast.on('hidden.bs.toast', function() {
        $(this).remove();
    });
}

// التحقق من تسجيل الدخول (متغير افتراضي)
var isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
</script>

<style>
.review-images-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 10px;
    margin-top: 15px;
}

.review-image-item {
    position: relative;
    overflow: hidden;
    border-radius: 8px;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.review-image-item:hover {
    transform: scale(1.05);
}

.review-image-item img {
    width: 100%;
    height: 150px;
    object-fit: cover;
}

.delete-image-btn {
    opacity: 0;
    transition: opacity 0.3s ease;
}

.review-image-item:hover .delete-image-btn {
    opacity: 1;
}

.rating-distribution .progress {
    background-color: #e9ecef;
}

.review-interactions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.review-interactions .btn {
    border-radius: 20px;
    padding: 5px 15px;
}

.toast {
    z-index: 1056;
}

@media (max-width: 768px) {
    .review-images-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .review-interactions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .review-interactions .btn {
        width: 100%;
        margin-bottom: 5px;
    }
}
</style>

<?php require_once '../includes/footer.php';
