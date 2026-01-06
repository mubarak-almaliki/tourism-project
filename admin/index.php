<?php
// بدء الـ buffer
ob_start();

$page_title = 'لوحة تحكم المدير';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// التحقق من صلاحيات المدير
requireAdmin();

try {
    $db = getDB();
    
    // إحصائيات عامة
    $total_users = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_destinations = $db->query("SELECT COUNT(*) FROM destinations")->fetchColumn();
    $total_reviews = $db->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    $total_articles = $db->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    
    // إحصائيات الأسبوع الحالي
    $week_start = date('Y-m-d', strtotime('monday this week'));
    $new_users = $db->query("SELECT COUNT(*) FROM users WHERE created_at >= '$week_start'")->fetchColumn();
    $new_reviews = $db->query("SELECT COUNT(*) FROM reviews WHERE created_at >= '$week_start'")->fetchColumn();
    
    // المستخدمين الجدد
    $stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10");
    $recent_users = $stmt->fetchAll();
    
    // التقييمات الجديدة
    $stmt = $db->query("SELECT r.*, u.name as user_name, d.title as destination_title 
                       FROM reviews r 
                       LEFT JOIN users u ON r.user_id = u.id 
                       LEFT JOIN destinations d ON r.destination_id = d.id 
                       WHERE r.is_approved = 0 
                       ORDER BY r.created_at DESC LIMIT 10");
    $pending_reviews = $stmt->fetchAll();
    
    // أحدث الوجهات
    $stmt = $db->query("SELECT d.*, c.name as category_name, u.name as author_name 
                       FROM destinations d 
                       LEFT JOIN categories c ON d.category_id = c.id 
                       LEFT JOIN users u ON d.created_by = u.id 
                       ORDER BY d.created_at DESC LIMIT 10");
    $recent_destinations = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading admin dashboard: " . $e->getMessage());
    $total_users = $total_destinations = $total_reviews = $total_articles = $new_users = $new_reviews = 0;
    $recent_users = $pending_reviews = $recent_destinations = [];
}
?>

<div class="row">
    <div class="col-12 mb-4">
        <h1 class="page-title">
            <i class="bi bi-speedometer2"></i> لوحة تحكم المدير
        </h1>
        <p class="text-muted">مرحباً بك في لوحة التحكم. هنا يمكنك إدارة جميع جوانب الموقع.</p>
    </div>
</div>

<!-- بطاقات الإحصائيات -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-start border-primary border-4 shadow-sm h-100">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col me-2">
                        <div class="text-xs fw-bold text-primary mb-1">إجمالي المستخدمين</div>
                        <div class="h5 mb-0 fw-bold"><?php echo number_format($total_users); ?></div>
                        <div class="text-xs text-success">
                            <i class="bi bi-arrow-up"></i> <?php echo $new_users; ?> جديد هذا الأسبوع
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-people fs-1 text-primary"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <a href="users.php" class="text-decoration-none small">
                    عرض التفاصيل <i class="bi bi-arrow-left"></i>
                </a>
            </div>
        </div>
    </div>

<div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-start border-success border-4 shadow-sm h-100">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col me-2">
                        <div class="text-xs fw-bold text-success mb-1">الوجهات السياحية</div>
                        <div class="h5 mb-0 fw-bold"><?php echo number_format($total_destinations); ?></div>
                        <div class="text-xs text-muted">جميع الوجهات</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-compass fs-1 text-success"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <a href="destinations.php" class="text-decoration-none small">
                    عرض التفاصيل <i class="bi bi-arrow-left"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-start border-warning border-4 shadow-sm h-100">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col me-2">
                        <div class="text-xs fw-bold text-warning mb-1">التقييمات</div>
                        <div class="h5 mb-0 fw-bold"><?php echo number_format($total_reviews); ?></div>
                        <div class="text-xs text-warning">
                            <i class="bi bi-clock"></i> <?php echo count($pending_reviews); ?> بانتظار المراجعة
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-star fs-1 text-warning"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <a href="reviews.php" class="text-decoration-none small">
                    عرض التفاصيل <i class="bi bi-arrow-left"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-start border-info border-4 shadow-sm h-100">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col me-2">
                        <div class="text-xs fw-bold text-info mb-1">المقالات</div>
                        <div class="h5 mb-0 fw-bold"><?php echo number_format($total_articles); ?></div>
                        <div class="text-xs text-muted">مقالات المدونة</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-journal-text fs-1 text-info"></i>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <a href="articles.php" class="text-decoration-none small">
                    عرض التفاصيل <i class="bi bi-arrow-left"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- المستخدمين الجدد -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-person-plus text-primary me-2"></i> المستخدمين الجدد</h5>
                <a href="users.php" class="btn btn-sm btn-outline-primary">عرض الكل</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_users)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-people fs-1 text-muted mb-3"></i>
                    <p class="text-muted">لا يوجد مستخدمين مسجلين</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>

<th>الاسم</th>
                                <th>البريد</th>
                                <th>النوع</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                                             alt="<?php echo htmlspecialchars($user['name']); ?>"
                                             class="rounded-circle me-2"
                                             width="30" height="30">
                                        <?php echo htmlspecialchars($user['name']); ?>
                                    </div>
                                </td>
                                <td class="small"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $user['user_type'] == 'admin' ? 'danger' : 'primary'; ?>">
                                        <?php echo $user['user_type'] == 'admin' ? 'مدير' : ($user['user_type'] == 'user' ? 'مستخدم' : 'زائر'); ?>
                                    </span>
                                </td>
                                <td class="small"><?php echo arabicDate($user['created_at'], 'd/m/Y'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- التقييمات المنتظرة -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock text-warning me-2"></i> تقييمات بانتظار المراجعة</h5>
                <a href="reviews.php?status=pending" class="btn btn-sm btn-outline-warning">عرض الكل</a>
            </div>
            <div class="card-body">
                <?php if (empty($pending_reviews)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-check-circle fs-1 text-success mb-3"></i>
                    <p class="text-muted">لا توجد تقييمات بانتظار المراجعة</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($pending_reviews as $review): ?>
                    <div class="list-group-item border-0 px-0 py-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($review['destination_title']); ?></h6>
                                <small class="text-muted">بواسطة <?php echo htmlspecialchars($review['user_name']); ?></small>
                            </div>
                            <div class="rating-stars text-warning small">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="small text-muted mb-2">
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
                            <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $review['destination_id']; ?>" 
                               target="_blank"
                               class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i> عرض
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- أحدث الوجهات -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-compass text-success me-2"></i> أحدث الوجهات</h5>
                <a href="destinations.php" class="btn btn-sm btn-outline-success">عرض الكل</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_destinations)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-compass fs-1 text-muted mb-3"></i>
                    <p class="text-muted">لا توجد وجهات</p>
                    <a href="destinations.php?action=create" class="btn btn-sm btn-success">إضافة وجهة</a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>الوجهة</th>
                                <th>الفئة</th>
                                <th>المدينة</th>
                                <th>الناشر</th>
                                <th>المشاهدات</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_destinations as $destination): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>"

alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                             class="rounded-2 me-2"
                                             style="width: 50px; height: 50px; object-fit: cover;">
                                        <div>
                                            <div><?php echo htmlspecialchars($destination['title']); ?></div>
                                            <small class="text-muted"><?php echo arabicDate($destination['created_at'], 'd/m/Y'); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($destination['category_name']); ?></span></td>
                                <td><?php echo htmlspecialchars($destination['city']); ?></td>
                                <td><?php echo htmlspecialchars($destination['author_name']); ?></td>
                                <td><span class="badge bg-info"><?php echo number_format($destination['views']); ?></span></td>
                                <td>
                                    <?php if ($destination['is_active']): ?>
                                    <span class="badge bg-success">نشط</span>
                                    <?php else: ?>
                                    <span class="badge bg-danger">غير نشط</span>
                                    <?php endif; ?>
                                    
                                    <?php if ($destination['is_featured']): ?>
                                    <span class="badge bg-warning ms-1">مميز</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $destination['id']; ?>" 
                                           target="_blank"
                                           class="btn btn-sm btn-outline-primary"
                                           title="عرض">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="destinations.php?action=edit&id=<?php echo $destination['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning"
                                           title="تعديل">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="destinations.php?action=delete&id=<?php echo $destination['id']; ?>"

class="btn btn-sm btn-outline-danger"
                                           onclick="return confirmDelete('هل أنت متأكد من حذف هذه الوجهة؟')"
                                           title="حذف">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- إجراءات سريعة -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="mb-4"><i class="bi bi-lightning text-primary me-2"></i> إجراءات سريعة</h5>
                <div class="row">
                    <div class="col-md-3 col-6 mb-3">
                        <a href="destinations.php?action=create" class="btn btn-success w-100">
                            <i class="bi bi-plus-circle"></i> إضافة وجهة
                        </a>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <a href="articles.php?action=create" class="btn btn-info w-100">
                            <i class="bi bi-plus-circle"></i> إضافة مقال
                        </a>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <a href="categories.php" class="btn btn-primary w-100">
                            <i class="bi bi-tags"></i> إدارة الفئات
                        </a>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <a href="settings.php" class="btn btn-warning w-100">
                            <i class="bi bi-gear"></i> إعدادات الموقع
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php';
