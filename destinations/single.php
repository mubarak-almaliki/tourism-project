<?php
$page_title = 'تفاصيل الوجهة';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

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
    
    // جلب بيانات الوجهة
    $stmt = $db->prepare("SELECT d.*, c.name as category_name, u.name as author_name 
                         FROM destinations d 
                         LEFT JOIN categories c ON d.category_id = c.id 
                         LEFT JOIN users u ON d.created_by = u.id 
                         WHERE d.id = ? AND d.is_active = 1");
    $stmt->execute([$id]);
    $destination = $stmt->fetch();
    
    if (!$destination) {
        setAlert('error', 'الوجهة غير موجودة أو غير نشطة');
        header('Location: index.php');
        exit;
    }
    
    $page_title = $destination['title'];
    
    // جلب صور المعرض
    $gallery_images = [];
    if (!empty($destination['gallery_images'])) {
        $gallery_images = json_decode($destination['gallery_images'], true);
        if (!is_array($gallery_images)) {
            $gallery_images = [];
        }
    }
    
    // جلب التقييمات
    $stmt = $db->prepare("SELECT r.*, u.name as user_name, u.avatar 
                         FROM reviews r 
                         LEFT JOIN users u ON r.user_id = u.id 
                         WHERE r.destination_id = ? AND r.is_approved = 1 
                         ORDER BY r.created_at DESC LIMIT 10");
    $stmt->execute([$id]);
    $reviews = $stmt->fetchAll();
    
    // حساب متوسط التقييم
    $rating = calculateAverageRating($id);
    
    // جلب الوجهات المشابهة
    $stmt = $db->prepare("SELECT d.*, c.name as category_name 
                         FROM destinations d 
                         LEFT JOIN categories c ON d.category_id = c.id 
                         WHERE d.category_id = ? AND d.id != ? AND d.is_active = 1 
                         ORDER BY RAND() LIMIT 4");
    $stmt->execute([$destination['category_id'], $id]);
    $similar_destinations = $stmt->fetchAll();
    
    // التحقق إذا كانت الوجهة في المفضلة
    $is_favorite = false;
    if (isLoggedIn()) {
        $user_id = $_SESSION['user_id'];
        $stmt = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND destination_id = ?");
        $stmt->execute([$user_id, $id]);
        $is_favorite = $stmt->fetch() !== false;
    }
    
} catch (PDOException $e) {
    error_log("Error loading destination: " . $e->getMessage());
    setAlert('error', 'حدث خطأ أثناء تحميل بيانات الوجهة');
    header('Location: index.php');
    exit;
}
?>

<!-- صورة العنوان -->
<div class="mb-4">
    <div class="position-relative">
        <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
             alt="<?php echo htmlspecialchars($destination['title']); ?>"
             class="img-fluid rounded-3 w-100"
             style="height: 400px; object-fit: cover;">

<div class="position-absolute bottom-0 start-0 p-4 text-white w-100"
             style="background: linear-gradient(transparent, rgba(0,0,0,0.7));">
            <div class="container">
                <div class="row align-items-end">
                    <div class="col-md-8">
                        <h1 class="display-6 fw-bold mb-2"><?php echo htmlspecialchars($destination['title']); ?></h1>
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($destination['category_name']); ?></span>
                            <span class="d-flex align-items-center">
                                <i class="bi bi-geo-alt me-1"></i>
                                <?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?>
                            </span>
                            <span class="d-flex align-items-center">
                                <i class="bi bi-eye me-1"></i>
                                <?php echo number_format($destination['views']); ?> مشاهدة
                            </span>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <?php if ($rating['count'] > 0): ?>
                        <div class="bg-dark bg-opacity-50 p-3 rounded-3 d-inline-block">
                            <div class="display-6 fw-bold text-warning"><?php echo $rating['average']; ?></div>
                            <div class="rating-stars fs-5">
                                <?php
                                $full_stars = floor($rating['average']);
                                $half_star = $rating['average'] - $full_stars >= 0.5;
                                
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $full_stars) {
                                        echo '★';
                                    } elseif ($i == $full_stars + 1 && $half_star) {
                                        echo '½';
                                    } else {
                                        echo '☆';
                                    }
                                }
                                ?>
                            </div>
                            <div class="text-white-50 small"><?php echo $rating['count']; ?> تقييم</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- المحتوى الرئيسي -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <!-- معلومات الوجهة -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <h5><i class="bi bi-info-circle text-primary me-2"></i> معلومات أساسية</h5>
                        <ul class="list-unstyled">
                            <?php if (!empty($destination['city'])): ?>
                            <li class="mb-2">
                                <strong>المدينة:</strong> <?php echo htmlspecialchars($destination['city']); ?>
                            </li>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['country'])): ?>
                            <li class="mb-2">
                                <strong>البلد:</strong> <?php echo htmlspecialchars($destination['country']); ?>
                            </li>
                            <?php endif; ?>

<?php if (!empty($destination['address'])): ?>
                            <li class="mb-2">
                                <strong>العنوان:</strong> <?php echo htmlspecialchars($destination['address']); ?>
                            </li>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['price_range'])): ?>
                            <li class="mb-2">
                                <strong>نطاق السعر:</strong>
                                <span class="badge bg-<?php echo $destination['price_range'] == 'low' ? 'success' : ($destination['price_range'] == 'medium' ? 'primary' : ($destination['price_range'] == 'high' ? 'warning' : 'danger')); ?>">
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
                            </li>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['avg_price'])): ?>
                            <li class="mb-2">
                                <strong>متوسط السعر:</strong> <?php echo number_format($destination['avg_price']); ?> ر.س
                            </li>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['best_time_to_visit'])): ?>
                            <li class="mb-2">
                                <strong>أفضل وقت للزيارة:</strong> <?php echo htmlspecialchars($destination['best_time_to_visit']); ?>
                            </li>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['duration'])): ?>
                            <li class="mb-2">
                                <strong>مدة الزيارة:</strong> <?php echo htmlspecialchars($destination['duration']); ?>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <h5><i class="bi bi-clock text-primary me-2"></i> معلومات إضافية</h5>
                        <ul class="list-unstyled">
                            <?php if (!empty($destination['opening_hours'])): ?>
                            <li class="mb-2">
                                <strong>أوقات العمل:</strong>
                                <div><?php echo nl2br(htmlspecialchars($destination['opening_hours'])); ?></div>
                            </li>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['difficulty_level'])): ?>
                            <li class="mb-2">
                                <strong>مستوى الصعوبة:</strong>
                                <span class="badge bg-<?php echo $destination['difficulty_level'] == 'easy' ? 'success' : ($destination['difficulty_level'] == 'moderate' ? 'warning' : 'danger'); ?>">
                                    <?php
                                    $difficulty_texts = [
                                        'easy' => 'سهل',
                                        'moderate' => 'متوسط',
                                        'difficult' => 'صعب'
                                    ];
                                    echo $difficulty_texts[$destination['difficulty_level']] ?? $destination['difficulty_level'];

?>
                                </span>
                            </li>
                            <?php endif; ?>
                            
                            <?php 
                            if (!empty($destination['tags'])): 
                                $tags = json_decode($destination['tags'], true);
                                if (is_array($tags) && !empty($tags)):
                            ?>
                            <li class="mb-2">
                                <strong>الوسوم:</strong>
                                <div class="mt-1">
                                    <?php foreach ($tags as $tag): ?>
                                    <span class="badge bg-secondary me-1 mb-1"><?php echo htmlspecialchars($tag); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </li>
                            <?php 
                                endif;
                            endif; 
                            ?>
                        </ul>
                    </div>
                </div>
                
                <!-- الوصف -->
                <div class="mb-4">
                    <h4><i class="bi bi-text-paragraph text-primary me-2"></i> الوصف</h4>
                    <div class="mt-3">
                        <?php echo $destination['description']; ?>
                    </div>
                </div>
                
                <!-- معرض الصور -->
                <?php if (!empty($gallery_images)): ?>
                <div class="mb-4">
                    <h4><i class="bi bi-images text-primary me-2"></i> معرض الصور</h4>
                    <div class="row g-2 mt-3">
                        <?php 
                        $counter = 0;
                        foreach ($gallery_images as $image): 
                            if ($counter < 6): // عرض 6 صور فقط 
                        ?>
                        <div class="col-md-4 col-6">
                            <a href="<?php echo htmlspecialchars($image); ?>" 
                               data-lightbox="gallery"
                               class="d-block">
                                <img src="<?php echo htmlspecialchars($image); ?>" 
                                     alt="صورة <?php echo $counter + 1; ?>"
                                     class="img-fluid rounded-3"
                                     style="height: 150px; object-fit: cover; width: 100%;">
                            </a>
                        </div>
                        <?php 
                                $counter++;
                            endif;
                        endforeach; 
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- التقييمات -->
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4><i class="bi bi-star text-primary me-2"></i> التقييمات</h4>
                    
                    <?php if (isLoggedIn()): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">
                        <i class="bi bi-pencil-square"></i> أضف تقييمك
                    </button>
                    <?php endif; ?>
                </div>

<?php if (empty($reviews)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-chat-quote fs-1 text-muted mb-3"></i>
                    <p class="text-muted">لا توجد تقييمات بعد. كن أول من يقيّم هذه الوجهة!</p>
                </div>
                <?php else: ?>
                <div class="reviews-list">
                    <?php foreach ($reviews as $review): ?>
                    <div class="border-bottom pb-3 mb-3">
                        <div class="d-flex align-items-start mb-2">
                            <img src="<?php echo htmlspecialchars($review['avatar'] ?? 'https://via.placeholder.com/40'); ?>" 
                                 alt="<?php echo htmlspecialchars($review['user_name']); ?>"
                                 class="rounded-circle me-3"
                                 width="40" height="40">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                    <small class="text-muted"><?php echo arabicDate($review['created_at'], 'd F Y'); ?></small>
                                </div>
                                <div class="rating-stars text-warning">
                                    <?php
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $review['rating'] ? '★' : '☆';
                                    }
                                    ?>
                                    <span class="text-muted ms-2"><?php echo $review['rating']; ?> من 5</span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($review['title'])): ?>
                        <h6 class="mb-2"><?php echo htmlspecialchars($review['title']); ?></h6>
                        <?php endif; ?>
                        
                        <p class="mb-2"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                        
                        <?php 
                        if (!empty($review['review_images'])): 
                            $review_images = json_decode($review['review_images'], true);
                            if (is_array($review_images) && !empty($review_images)):
                        ?>
                        <div class="mt-2">
                            <?php foreach ($review_images as $img): ?>
                            <a href="<?php echo htmlspecialchars($img); ?>" 
                               data-lightbox="review-<?php echo $review['id']; ?>"
                               class="d-inline-block me-2 mb-2">
                                <img src="<?php echo htmlspecialchars($img); ?>" 
                                     alt="صورة التقييم"
                                     style="width: 80px; height: 80px; object-fit: cover;"
                                     class="rounded-2">
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php 
                            endif;
                        endif; 
                        ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($reviews) >= 10): ?>
                <div class="text-center mt-3">
                    <a href="reviews.php?destination_id=<?php echo $id; ?>" class="btn btn-outline-primary">
                        <i class="bi bi-chat-left-text"></i> عرض جميع التقييمات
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
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <h5 class="mb-3"><i class="bi bi-lightning text-primary me-2"></i> إجراءات سريعة</h5>
                
                <div class="d-grid gap-2">
                    <?php if (isLoggedIn()): ?>
                    <button class="btn <?php echo $is_favorite ? 'btn-danger' : 'btn-outline-danger'; ?>"
                            onclick="toggleFavorite(<?php echo $id; ?>)"
                            id="favorite-btn">
                        <i class="bi <?php echo $is_favorite ? 'bi-heart-fill' : 'bi-heart'; ?>"></i>
                        <?php echo $is_favorite ? 'في المفضلة' : 'أضف إلى المفضلة'; ?>
                    </button>
                    <?php endif; ?>
                    
                    <button class="btn btn-outline-primary" onclick="window.print()">
                        <i class="bi bi-printer"></i> طباعة الصفحة
                    </button>
                    
                    <a href="#" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#shareModal">
                        <i class="bi bi-share"></i> مشاركة
                    </a>
                    
                    <?php if (isAdmin()): ?>
                    <a href="<?php echo SITE_URL; ?>/admin/destinations.php?action=edit&id=<?php echo $id; ?>" 
                       class="btn btn-outline-warning">
                        <i class="bi bi-pencil-square"></i> تعديل الوجهة

</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- الوجهات المشابهة -->
        <?php if (!empty($similar_destinations)): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <h5 class="mb-3"><i class="bi bi-compass text-primary me-2"></i> وجهات مشابهة</h5>
                
                <?php foreach ($similar_destinations as $similar): 
                    $similar_rating = calculateAverageRating($similar['id']);
                ?>
                <div class="d-flex align-items-start mb-3">
                    <img src="<?php echo htmlspecialchars($similar['featured_image']); ?>" 
                         alt="<?php echo htmlspecialchars($similar['title']); ?>"
                         class="rounded-3 me-3"
                         style="width: 80px; height: 80px; object-fit: cover;">
                    <div>
                        <h6 class="mb-1">
                            <a href="single.php?id=<?php echo $similar['id']; ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars(substr($similar['title'], 0, 30)); ?>...
                            </a>
                        </h6>
                        <div class="d-flex align-items-center small text-muted mb-1">
                            <i class="bi bi-geo-alt me-1"></i>
                            <?php echo htmlspecialchars($similar['city']); ?>
                        </div>
                        <?php if ($similar_rating['count'] > 0): ?>
                        <div class="rating-stars small text-warning">
                            <?php
                            $full_stars = floor($similar_rating['average']);
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $full_stars ? '★' : '☆';
                            }
                            ?>
                            <span class="text-muted">(<?php echo $similar_rating['count']; ?>)</span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- معلومات الناشر -->
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h5 class="mb-3"><i class="bi bi-person text-primary me-2"></i> معلومات الناشر</h5>
                
                <div class="text-center">
                    <img src="https://via.placeholder.com/80" 
                         alt="<?php echo htmlspecialchars($destination['author_name']); ?>"
                         class="rounded-circle mb-3"
                         width="80" height="80">
                    <h6><?php echo htmlspecialchars($destination['author_name']); ?></h6>
                    <p class="text-muted small">مشرف السياحة</p>
                    <button class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-envelope"></i> تواصل مع الناشر
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- نموذج إضافة تقييم -->
<?php if (isLoggedIn()): ?>
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="add-review.php?destination_id=<?php echo $id; ?>">
                <div class="modal-header">
                    <h5 class="modal-title">أضف تقييمك</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

<div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">التقييم</label>
                        <div class="rating-input text-center">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                            <label for="star<?php echo $i; ?>" class="star-label">
                                <i class="bi bi-star fs-2"></i>
                                <span class="star-text"><?php echo $i; ?></span>
                            </label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="review_title" class="form-label">عنوان التقييم</label>
                        <input type="text" class="form-control" id="review_title" name="title" maxlength="200">
                    </div>
                    
                    <div class="mb-3">
                        <label for="review_comment" class="form-label">التعليق *</label>
                        <textarea class="form-control" id="review_comment" name="comment" rows="5" required></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">إضافة التقييم</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- نموذج المشاركة -->
<div class="modal fade" id="shareModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">مشاركة الوجهة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <input type="text" class="form-control" id="share-url" 
                           value="<?php echo SITE_URL . $_SERVER['REQUEST_URI']; ?>" readonly>
                    <button class="btn btn-outline-secondary" type="button" onclick="copyShareUrl()">
                        <i class="bi bi-copy"></i>
                    </button>
                </div>
                
                <div class="social-share text-center">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="btn btn-outline-primary me-2">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($destination['title']); ?>" 
                       target="_blank" class="btn btn-outline-info me-2">
                        <i class="bi bi-twitter"></i>
                    </a>
                    <a href="https://wa.me/?text=<?php echo urlencode($destination['title'] . ' ' . SITE_URL . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="btn btn-outline-success">
                        <i class="bi bi-whatsapp"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.rating-input {
    direction: ltr;
    unicode-bidi: bidi-override;
}

.rating-input input {
    display: none;
}

.rating-input label {
    font-size: 2rem;
    color: #ddd;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
    display: inline-block;
    margin: 0 5px;
}

.rating-input label:hover,
.rating-input label:hover ~ label,
.rating-input input:checked ~ label {
    color: #f39c12;
}

.star-text {
    position: absolute;
    top: 50%;

left: 50%;
    transform: translate(-50%, -50%);
    font-size: 0.8rem;
    font-weight: bold;
    color: white;
    opacity: 0;
    transition: opacity 0.2s;
}

.star-label:hover .star-text,
.rating-input input:checked ~ .star-label .star-text {
    opacity: 1;
}
</style>

<script>
function copyShareUrl() {
    var copyText = document.getElementById("share-url");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    
    // تغيير نص الزر مؤقتاً
    var button = event.target.closest('button');
    var originalHTML = button.innerHTML;
    button.innerHTML = '<i class="bi bi-check"></i>';
    
    setTimeout(function() {
        button.innerHTML = originalHTML;
    }, 2000);
}

function toggleFavorite(destinationId) {
    $.ajax({
        url: '<?php echo SITE_URL; ?>/includes/ajax/favorite.php',
        method: 'POST',
        data: {
            action: 'toggle',
            destination_id: destinationId,
            csrf_token: '<?php echo generateCSRFToken(); ?>'
        },
        success: function(response) {
            var result = JSON.parse(response);
            if (result.success) {
                var button = $('#favorite-btn');
                if (result.is_favorite) {
                    button.removeClass('btn-outline-danger').addClass('btn-danger');
                    button.html('<i class="bi bi-heart-fill"></i> في المفضلة');
                } else {
                    button.removeClass('btn-danger').addClass('btn-outline-danger');
                    button.html('<i class="bi bi-heart"></i> أضف إلى المفضلة');
                }
            }
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>