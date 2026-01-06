<?php
$page_title = 'لوحة التحكم';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// التحقق من صلاحيات المدير
requireAdmin();

try {
    $db = getDB();
    
    // ========== إحصائيات عامة ==========
    $total_users = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_destinations = $db->query("SELECT COUNT(*) FROM destinations")->fetchColumn();
    $total_reviews = $db->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    $total_articles = $db->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    $total_categories = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    
    // ========== إحصائيات الأسبوع الحالي ==========
    $week_start = date('Y-m-d', strtotime('monday this week'));
    $week_end = date('Y-m-d', strtotime('sunday this week'));
    
    $new_users_week = $db->query("SELECT COUNT(*) FROM users WHERE created_at >= '$week_start'")->fetchColumn();
    $new_reviews_week = $db->query("SELECT COUNT(*) FROM reviews WHERE created_at >= '$week_start'")->fetchColumn();
    $new_destinations_week = $db->query("SELECT COUNT(*) FROM destinations WHERE created_at >= '$week_start'")->fetchColumn();
    
    // ========== إحصائيات اليوم ==========
    $today = date('Y-m-d');
    $users_today = $db->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = '$today'")->fetchColumn();
    $reviews_today = $db->query("SELECT COUNT(*) FROM reviews WHERE DATE(created_at) = '$today'")->fetchColumn();
    
    // ========== التقييمات المنتظرة ==========
    $pending_reviews = $db->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
    $pending_replies = $db->query("SELECT COUNT(*) FROM review_replies WHERE is_approved = 0")->fetchColumn();
    
    // ========== أحدث المستخدمين ==========
    $recent_users = $db->query("SELECT id, name, email, user_type, created_at FROM users ORDER BY created_at DESC LIMIT 10")->fetchAll();
    
    // ========== أحدث التقييمات المنتظرة ==========
    $recent_pending_reviews = $db->query("
        SELECT r.*, u.name as user_name, d.title as destination_title 
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        LEFT JOIN destinations d ON r.destination_id = d.id 
        WHERE r.is_approved = 0 
        ORDER BY r.created_at DESC LIMIT 10
    ")->fetchAll();
    
    // ========== أحدث الوجهات ==========
    $recent_destinations = $db->query("
        SELECT d.*, c.name as category_name, u.name as author_name 
        FROM destinations d 
        LEFT JOIN categories c ON d.category_id = c.id 
        LEFT JOIN users u ON d.created_by = u.id 
        ORDER BY d.created_at DESC LIMIT 10
    ")->fetchAll();
    
    // ========== إحصائيات النشاط ==========
    $activity_stats = [
        'users' => $db->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM users GROUP BY DATE(created_at) ORDER BY date DESC LIMIT 7")->fetchAll(),
        'reviews' => $db->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM reviews GROUP BY DATE(created_at) ORDER BY date DESC LIMIT 7")->fetchAll(),
        'destinations' => $db->query("SELECT DATE(created_at) as date, COUNT(*) as count FROM destinations GROUP BY DATE(created_at) ORDER BY date DESC LIMIT 7")->fetchAll()
    ];
    
    // ========== إحصائيات المستخدمين حسب النوع ==========
    $users_by_type = $db->query("
        SELECT 
            user_type,
            COUNT(*) as count,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM users), 1) as percentage
        FROM users 
        GROUP BY user_type
    ")->fetchAll();
    
    // ========== أفضل الوجهات مشاهدة ==========
    $top_destinations = $db->query("
        SELECT d.id, d.title, d.city, d.country, d.views, 
               c.name as category_name,
               (SELECT AVG(rating) FROM reviews WHERE destination_id = d.id AND is_approved = 1) as avg_rating
        FROM destinations d 
        LEFT JOIN categories c ON d.category_id = c.id 
        ORDER BY d.views DESC

/« "The Boss" »\, [12/28/2025 10:24 PM]
LIMIT 10
    ")->fetchAll();
    
    // ========== إحصائيات الفئات ==========
    $categories_stats = $db->query("
        SELECT c.id, c.name, 
               COUNT(d.id) as destinations_count,
               SUM(d.views) as total_views
        FROM categories c 
        LEFT JOIN destinations d ON c.id = d.category_id AND d.is_active = 1
        WHERE c.is_active = 1
        GROUP BY c.id
        ORDER BY destinations_count DESC
        LIMIT 10
    ")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading admin dashboard: " . $e->getMessage());
    // تعيين قيم افتراضية في حالة الخطأ
    $total_users = $total_destinations = $total_reviews = $total_articles = $total_categories = 0;
    $new_users_week = $new_reviews_week = $new_destinations_week = 0;
    $users_today = $reviews_today = 0;
    $pending_reviews = $pending_replies = 0;
    $recent_users = $recent_pending_reviews = $recent_destinations = [];
    $activity_stats = ['users' => [], 'reviews' => [], 'destinations' => []];
    $users_by_type = [];
    $top_destinations = $categories_stats = [];
}
?>

<div class="container-fluid py-4">
    <!-- رأس الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title">
            <i class="bi bi-speedometer2"></i> لوحة التحكم
        </h1>
        <div class="text-muted">
            <i class="bi bi-calendar"></i> <?php echo arabicDate(date('Y-m-d H:i:s'), 'l d F Y'); ?>
        </div>
    </div>
    
    <!-- ========== بطاقات الإحصائيات ========== -->
    <div class="row mb-4">
        <!-- المستخدمين -->
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="card border-start border-primary border-4 shadow-sm h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-primary mb-1">المستخدمين</div>
                            <div class="h5 mb-0 fw-bold"><?php echo number_format($total_users); ?></div>
                            <div class="text-xs text-muted">
                                +<?php echo $users_today; ?> اليوم
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people fs-1 text-primary"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent py-2">
                    <a href="users.php" class="text-decoration-none small d-flex align-items-center">
                        عرض التفاصيل <i class="bi bi-arrow-left ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- الوجهات -->
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="card border-start border-success border-4 shadow-sm h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-success mb-1">الوجهات</div>
                            <div class="h5 mb-0 fw-bold"><?php echo number_format($total_destinations); ?></div>
                            <div class="text-xs text-muted">
                                +<?php echo $new_destinations_week; ?> هذا الأسبوع
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-compass fs-1 text-success"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent py-2">
                    <a href="destinations.php" class="text-decoration-none small d-flex align-items-center">
                        عرض التفاصيل <i class="bi bi-arrow-left ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

<!-- التقييمات -->
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="card border-start border-warning border-4 shadow-sm h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-warning mb-1">التقييمات</div>
                            <div class="h5 mb-0 fw-bold"><?php echo number_format($total_reviews); ?></div>
                            <div class="text-xs text-warning">
                                <i class="bi bi-clock"></i> <?php echo $pending_reviews; ?> بانتظار المراجعة
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-star fs-1 text-warning"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent py-2">
                    <a href="reviews.php" class="text-decoration-none small d-flex align-items-center">
                        عرض التفاصيل <i class="bi bi-arrow-left ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- المقالات -->
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="card border-start border-info border-4 shadow-sm h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-info mb-1">المقالات</div>
                            <div class="h5 mb-0 fw-bold"><?php echo number_format($total_articles); ?></div>
                            <div class="text-xs text-muted">
                                مقالات المدونة
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-journal-text fs-1 text-info"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent py-2">
                    <a href="articles.php" class="text-decoration-none small d-flex align-items-center">
                        عرض التفاصيل <i class="bi bi-arrow-left ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

<!-- الفئات -->
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="card border-start border-secondary border-4 shadow-sm h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-secondary mb-1">الفئات</div>
                            <div class="h5 mb-0 fw-bold"><?php echo number_format($total_categories); ?></div>
                            <div class="text-xs text-muted">
                                فئات الوجهات
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-tags fs-1 text-secondary"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent py-2">
                    <a href="categories.php" class="text-decoration-none small d-flex align-items-center">
                        عرض التفاصيل <i class="bi bi-arrow-left ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- الردود المنتظرة -->
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="card border-start border-danger border-4 shadow-sm h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-danger mb-1">الردود</div>
                            <div class="h5 mb-0 fw-bold"><?php echo $pending_replies; ?></div>
                            <div class="text-xs text-danger">
                                بانتظار الموافقة
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-chat-left fs-1 text-danger"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent py-2">
                    <a href="reviews.php?filter=pending_replies" class="text-decoration-none small d-flex align-items-center">
                        مراجعة <i class="bi bi-arrow-left ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ========== الصف الثاني: الرسوم البيانية والإحصائيات ========== -->
    <div class="row mb-4">
        <!-- توزيع المستخدمين -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent border-0">
                    <h5 class="mb-0"><i class="bi bi-pie-chart text-primary me-2"></i> توزيع المستخدمين</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($users_by_type)): ?>
                    <div class="text-center mb-3">
                        <div style="height: 200px;" id="usersChart"></div>
                    </div>
                    <div class="mt-3">
                        <?php foreach ($users_by_type as $type): 
                            $type_name = $type['user_type'] == 'admin' ? 'مديرين' : 
                                        ($type['user_type'] == 'user' ? 'مستخدمين' : 'زوار');
                        ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center">
                                <div class="me-2" style="width: 15px; height: 15px; background-color: 
                                    <?php echo $type['user_type'] == 'admin' ? '#e74c3c' :

($type['user_type'] == 'user' ? '#3498db' : '#95a5a6'); ?>"></div>
                                <span><?php echo $type_name; ?></span>
                            </div>
                            <div>
                                <strong><?php echo $type['count']; ?></strong>
                                <small class="text-muted ms-1">(<?php echo $type['percentage']; ?>%)</small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-pie-chart fs-1 text-muted mb-3"></i>
                        <p class="text-muted">لا توجد بيانات</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- أفضل الوجهات مشاهدة -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-trophy text-warning me-2"></i> أفضل الوجهات مشاهدة</h5>
                    <a href="destinations.php?sort=views" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($top_destinations)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الوجهة</th>
                                    <th>الفئة</th>
                                    <th>المشاهدات</th>
                                    <th>التقييم</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_destinations as $index => $destination): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                                 class="rounded-2 me-3"
                                                 style="width: 50px; height: 50px; object-fit: cover;">
                                            <div>
                                                <div><?php echo htmlspecialchars($destination['title']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($destination['category_name']); ?></span></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-eye text-info me-2"></i>
                                            <span class="fw-bold"><?php echo number_format($destination['views']); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($destination['avg_rating']): ?>
                                        <div class="rating-stars text-warning">

<?php
                                            $rating = round($destination['avg_rating'], 1);
                                            $full_stars = floor($rating);
                                            $half_star = $rating - $full_stars >= 0.5;
                                            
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
                                            <span class="text-muted ms-1"><?php echo $rating; ?></span>
                                        </div>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="../destinations/single.php?id=<?php echo $destination['id']; ?>" 
                                           target="_blank"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="destinations.php?action=edit&id=<?php echo $destination['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-compass fs-1 text-muted mb-3"></i>
                        <p class="text-muted">لا توجد وجهات</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<!-- ========== الصف الثالث: النشاط الأخير ========== -->
    <div class="row">
        <!-- المستخدمين الجدد -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-person-plus text-primary me-2"></i> المستخدمين الجدد</h5>
                    <a href="users.php" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_users)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_users as $user): ?>
                        <div class="list-group-item border-0 px-0 py-3">
                            <div class="d-flex align-items-center">
                                <img src="https://via.placeholder.com/40" 
                                     alt="<?php echo htmlspecialchars($user['name']); ?>"
                                     class="rounded-circle me-3"
                                     width="40" height="40">
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                        </div>
                                        <span class="badge bg-<?php echo $user['user_type'] == 'admin' ? 'danger' : 'primary'; ?>">
                                            <?php echo $user['user_type'] == 'admin' ? 'مدير' : 'مستخدم'; ?>
                                        </span>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-clock"></i> <?php echo arabicDate($user['created_at'], 'd/m/Y'); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-people fs-1 text-muted mb-3"></i>
                        <p class="text-muted">لا يوجد مستخدمين</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

<!-- التقييمات المنتظرة -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-clock text-warning me-2"></i> تقييمات بانتظار المراجعة</h5>
                    <a href="reviews.php?status=pending" class="btn btn-sm btn-outline-warning">عرض الكل</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_pending_reviews)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_pending_reviews as $review): ?>
                        <div class="list-group-item border-0 px-0 py-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($review['destination_title']); ?></h6>
                                    <small class="text-muted">بواسطة <?php echo htmlspecialchars($review['user_name']); ?></small>
                                </div>
                                <div class="rating-stars text-warning">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <p class="small text-muted mb-3">
                                <?php echo htmlspecialchars(substr($review['comment'], 0, 100)); ?>...
                            </p>
                            <div class="d-flex gap-2">
                                <a href="reviews.php?action=approve&id=<?php echo $review['id']; ?>" 
                                   class="btn btn-sm btn-success"
                                   onclick="return confirm('هل تريد قبول هذا التقييم؟')">
                                    <i class="bi bi-check"></i> قبول
                                </a>
                                <a href="reviews.php?action=reject&id=<?php echo $review['id']; ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('هل تريد رفض هذا التقييم؟')">
                                    <i class="bi bi-x"></i> رفض
                                </a>
                                <a href="../destinations/single.php?id=<?php echo $review['destination_id']; ?>" 
                                   target="_blank"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> عرض
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-check-circle fs-1 text-success mb-3"></i>
                        <p class="text-muted">لا توجد تقييمات بانتظار المراجعة</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

<!-- أحدث الوجهات -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-compass text-success me-2"></i> أحدث الوجهات</h5>
                    <a href="destinations.php" class="btn btn-sm btn-outline-success">عرض الكل</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_destinations)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_destinations as $destination): ?>
                        <div class="list-group-item border-0 px-0 py-3">
                            <div class="d-flex align-items-start">
                                <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                     class="rounded-3 me-3"
                                     style="width: 70px; height: 70px; object-fit: cover;">
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($destination['title']); ?></h6>
                                        <?php if ($destination['is_featured']): ?>
                                        <span class="badge bg-warning">مميز</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="badge bg-secondary me-2"><?php echo htmlspecialchars($destination['category_name']); ?></span>
                                        <small class="text-muted">
                                            <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($destination['city']); ?>
                                        </small>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <small class="text-muted">
                                            بواسطة <?php echo htmlspecialchars($destination['author_name']); ?>
                                        </small>
                                        <div class="d-flex gap-2">
                                            <a href="../destinations/single.php?id=<?php echo $destination['id']; ?>" 
                                               target="_blank"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="destinations.php?action=edit&id=<?php echo $destination['id']; ?>" 
                                               class="btn btn-sm btn-outline-warning">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-compass fs-1 text-muted mb-3"></i>
                        <p class="text-muted">لا توجد وجهات</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<!-- ========== إجراءات سريعة ========== -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="mb-4"><i class="bi bi-lightning text-primary me-2"></i> إجراءات سريعة</h5>
                    <div class="row">
                        <div class="col-xl-2 col-md-3 col-sm-4 col-6 mb-3">
                            <a href="destinations.php?action=create" class="btn btn-success w-100">
                                <i class="bi bi-plus-circle"></i> إضافة وجهة
                            </a>
                        </div>
                        <div class="col-xl-2 col-md-3 col-sm-4 col-6 mb-3">
                            <a href="articles.php?action=create" class="btn btn-info w-100">
                                <i class="bi bi-plus-circle"></i> إضافة مقال
                            </a>
                        </div>
                        <div class="col-xl-2 col-md-3 col-sm-4 col-6 mb-3">
                            <a href="categories.php" class="btn btn-primary w-100">
                                <i class="bi bi-tags"></i> إدارة الفئات
                            </a>
                        </div>
                        <div class="col-xl-2 col-md-3 col-sm-4 col-6 mb-3">
                            <a href="reviews.php?status=pending" class="btn btn-warning w-100">
                                <i class="bi bi-clock"></i> مراجعة التقييمات
                            </a>
                        </div>
                        <div class="col-xl-2 col-md-3 col-sm-4 col-6 mb-3">
                            <a href="users.php" class="btn btn-secondary w-100">
                                <i class="bi bi-people"></i> إدارة المستخدمين
                            </a>
                        </div>
                        <div class="col-xl-2 col-md-3 col-sm-4 col-6 mb-3">
                            <a href="settings.php" class="btn btn-dark w-100">
                                <i class="bi bi-gear"></i> إعدادات الموقع
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    <?php if (!empty($users_by_type)): ?>
    // رسم بياني لتوزيع المستخدمين
    const usersChartCtx = document.getElementById('usersChart').getContext('2d');
    
    const usersChartData = {
        labels: [
            <?php foreach ($users_by_type as $type): 
                $type_name = $type['user_type'] == 'admin' ? 'مديرين' : 
                            ($type['user_type'] == 'user' ? 'مستخدمين' : 'زوار');
                echo "'" . $type_name . "',";
            endforeach; ?>
        ],
        datasets: [{
            data: [
                <?php foreach ($users_by_type as $type): 
                    echo $type['count'] . ",";
                endforeach; ?>
            ],
            backgroundColor: [
                <?php foreach ($users_by_type as $type): 
                    $color = $type['user_type'] == 'admin' ? '#e74c3c' : 
                            ($type['user_type'] == 'user' ? '#3498db' : '#95a5a6');
                    echo "'" . $color . "',";
                endforeach; ?>
            ],
            borderWidth: 1
        }]
    };
    
    new Chart(usersChartCtx, {
        type: 'doughnut',
        data: usersChartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
    <?php endif; ?>
});
</script>

<?php require_once '../includes/footer.php';
