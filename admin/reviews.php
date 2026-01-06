<?php
$page_title = 'إدارة التقييمات';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// التحقق من صلاحيات المدير
requireAdmin();

$action = sanitize($_GET['action'] ?? 'list');
$id = intval($_GET['id'] ?? 0);
$success_msg = '';
$error_msg = '';

try {
    $db = getDB();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf_token = $_POST['csrf_token'] ?? '';
        
        if (!verifyCSRFToken($csrf_token)) {
            $error_msg = 'توكن الأمان غير صالح';
        } else {
            if ($action === 'update' && $id > 0) {
                $rating = intval($_POST['rating'] ?? 0);
                $title = sanitize($_POST['title'] ?? '');
                $comment = sanitize($_POST['comment'] ?? '');
                $is_approved = isset($_POST['is_approved']) ? 1 : 0;
                
                if ($rating < 1 || $rating > 5) {
                    $error_msg = 'التقييم يجب أن يكون بين 1 و 5';
                } elseif (empty($comment) || strlen($comment) < 10) {
                    $error_msg = 'التعليق يجب أن يكون 10 أحرف على الأقل';
                } else {
                    $stmt = $db->prepare("UPDATE reviews SET rating = ?, title = ?, comment = ?, is_approved = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$rating, $title, $comment, $is_approved, $id]);
                    $success_msg = 'تم تحديث التقييم بنجاح';
                    $action = 'list';
                }
            }
        }
    }
    
    // إجراءات سريعة
    if ($action === 'approve' && $id > 0) {
        $stmt = $db->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم قبول التقييم';
        $action = 'list';
    }
    
    if ($action === 'reject' && $id > 0) {
        $stmt = $db->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم رفض وحذف التقييم';
        $action = 'list';
    }
    
    if ($action === 'delete' && $id > 0) {
        $stmt = $db->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم حذف التقييم بنجاح';
        $action = 'list';
    }
    
    if ($action === 'approve_reply' && $id > 0) {
        $stmt = $db->prepare("UPDATE review_replies SET is_approved = 1 WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم قبول الرد';
        $action = 'list_replies';
    }
    
    if ($action === 'delete_reply' && $id > 0) {
        $stmt = $db->prepare("DELETE FROM review_replies WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم حذف الرد';
        $action = 'list_replies';
    }
    
} catch (PDOException $e) {
    error_log("Error in reviews admin: " . $e->getMessage());
    $error_msg = 'حدث خطأ أثناء معالجة الطلب';
}

// جلب البيانات
try {
    if ($action === 'edit' && $id > 0) {
        $stmt = $db->prepare("
            SELECT r.*, u.name as user_name, u.email as user_email, 
                   d.title as destination_title, d.id as destination_id
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            LEFT JOIN destinations d ON r.destination_id = d.id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $review = $stmt->fetch();
        
        if (!$review) {
            $error_msg = 'التقييم غير موجود';
            $action = 'list';
        }
    }
    
    // جلب الردود
    if ($action === 'list_replies') {
        $search = sanitize($_GET['search'] ?? '');
        $status = sanitize($_GET['status'] ?? 'pending');
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $conditions = ["rr.is_approved = 0"];
        $params = [];
        
        if (!empty($search)) {
            $conditions[] = "(rr.reply_text LIKE ? OR u.name LIKE ?)";
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
        }

$where_clause = "WHERE " . implode(" AND ", $conditions);
        
        // جلب العدد الإجمالي
        $count_stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM review_replies rr
            LEFT JOIN users u ON rr.user_id = u.id
            $where_clause
        ");
        $count_stmt->execute($params);
        $total_replies = $count_stmt->fetch()['total'];
        $total_pages = ceil($total_replies / $limit);
        
        // جلب الردود
        $query = "
            SELECT rr.*, u.name as user_name, u.email as user_email,
                   r.comment as review_comment, r.rating,
                   d.title as destination_title, d.id as destination_id
            FROM review_replies rr
            LEFT JOIN users u ON rr.user_id = u.id
            LEFT JOIN reviews r ON rr.review_id = r.id
            LEFT JOIN destinations d ON r.destination_id = d.id
            $where_clause
            ORDER BY rr.created_at DESC
            LIMIT $limit OFFSET $offset
        ";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $replies = $stmt->fetchAll();
    }
    
    // جلب التقييمات للقائمة
    if ($action === 'list') {
        $search = sanitize($_GET['search'] ?? '');
        $status = sanitize($_GET['status'] ?? 'all');
        $destination_id = intval($_GET['destination_id'] ?? 0);
        $user_id = intval($_GET['user_id'] ?? 0);
        $rating = intval($_GET['rating'] ?? 0);
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $conditions = [];
        $params = [];
        
        if (!empty($search)) {
            $conditions[] = "(r.comment LIKE ? OR r.title LIKE ? OR u.name LIKE ? OR d.title LIKE ?)";
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        if ($status === 'approved') {
            $conditions[] = "r.is_approved = 1";
        } elseif ($status === 'pending') {
            $conditions[] = "r.is_approved = 0";
        }
        
        if ($destination_id > 0) {
            $conditions[] = "r.destination_id = ?";
            $params[] = $destination_id;
        }
        
        if ($user_id > 0) {
            $conditions[] = "r.user_id = ?";
            $params[] = $user_id;
        }
        
        if ($rating > 0) {
            $conditions[] = "r.rating = ?";
            $params[] = $rating;
        }
        
        $where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
        
        // جلب العدد الإجمالي
        $count_stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            LEFT JOIN destinations d ON r.destination_id = d.id
            $where_clause
        ");
        $count_stmt->execute($params);
        $total_reviews = $count_stmt->fetch()['total'];
        $total_pages = ceil($total_reviews / $limit);
        
        // جلب التقييمات
        $query = "
            SELECT r.*, u.name as user_name, u.email as user_email,
                   d.title as destination_title, d.id as destination_id,
                   (SELECT COUNT(*) FROM review_replies WHERE review_id = r.id AND is_approved = 1) as replies_count,
                   (SELECT COUNT(*) FROM review_interactions WHERE review_id = r.id AND interaction_type = 'like') as likes_count,
                   (SELECT COUNT(*) FROM review_interactions WHERE review_id = r.id AND interaction_type = 'helpful') as helpful_count
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            LEFT JOIN destinations d ON r.destination_id = d.id
            $where_clause
            ORDER BY r.created_at DESC
            LIMIT $limit OFFSET $offset
        ";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);

$reviews = $stmt->fetchAll();
        
        // جلب الوجهات للمستخدين
        $destinations = $db->query("SELECT id, title FROM destinations ORDER BY title")->fetchAll();
        
        // جلب المستخدمين
        $users = $db->query("SELECT id, name, email FROM users WHERE user_type = 'user' ORDER BY name")->fetchAll();
        
        // إحصائيات التقييمات
        $stats = $db->query("
            SELECT 
                COUNT(*) as total_reviews,
                SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) as approved_reviews,
                SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END) as pending_reviews,
                AVG(rating) as avg_rating
            FROM reviews
        ")->fetch();
    }
    
} catch (PDOException $e) {
    error_log("Error fetching reviews: " . $e->getMessage());
}
?>

<div class="container-fluid py-4">
    <!-- رأس الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title">
            <i class="bi bi-star"></i> إدارة التقييمات
        </h1>
        <div>
            <a href="reviews.php?action=list_replies" class="btn btn-warning">
                <i class="bi bi-chat-left"></i> الردود المنتظرة
            </a>
        </div>
    </div>
    
    <!-- رسائل التنبيه -->
    <?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $success_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($error_msg): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $error_msg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($action === 'list'): ?>
    <!-- ========== قائمة التقييمات ========== -->
    <div class="row mb-4">
        <!-- إحصائيات سريعة -->
        <div class="col-12 mb-4">
            <div class="row">
                <div class="col-md-3 col-6 mb-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <div class="display-5 fw-bold"><?php echo number_format($stats['total_reviews']); ?></div>
                            <div>إجمالي التقييمات</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <div class="display-5 fw-bold"><?php echo number_format($stats['approved_reviews']); ?></div>
                            <div>تقييمات مقبولة</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <div class="display-5 fw-bold"><?php echo number_format($stats['pending_reviews']); ?></div>
                            <div>تقييمات منتظرة</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <div class="display-5 fw-bold"><?php echo number_format($stats['avg_rating'], 1); ?></div>
                            <div>متوسط التقييم</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <!-- شريط البحث والتصفية -->
                    <form method="GET" class="row g-3 mb-4">
                        <div class="col-md-3">
                            <input type="text"

class="form-control" 
                                   name="search" 
                                   placeholder="ابحث في التقييمات..."
                                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="status">
                                <option value="all">جميع الحالات</option>
                                <option value="approved" <?php echo ($_GET['status'] ?? '') == 'approved' ? 'selected' : ''; ?>>مقبول</option>
                                <option value="pending" <?php echo ($_GET['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>منتظر</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="destination_id">
                                <option value="0">جميع الوجهات</option>
                                <?php foreach ($destinations as $dest): ?>
                                <option value="<?php echo $dest['id']; ?>" 
                                    <?php echo ($_GET['destination_id'] ?? 0) == $dest['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dest['title']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="user_id">
                                <option value="0">جميع المستخدمين</option>
                                <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" 
                                    <?php echo ($_GET['user_id'] ?? 0) == $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['name'] . ' (' . $user['email'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="rating">
                                <option value="0">جميع التقييمات</option>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?php echo $i; ?>" 
                                    <?php echo ($_GET['rating'] ?? 0) == $i ? 'selected' : ''; ?>>
                                    <?php echo $i; ?> نجوم
                                </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </form>

<!-- جدول التقييمات -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>المستخدم</th>
                                    <th>الوجهة</th>
                                    <th>التقييم</th>
                                    <th>التعليق</th>
                                    <th>التفاعلات</th>
                                    <th>الحالة</th>
                                    <th>التاريخ</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($reviews)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="bi bi-star fs-1 text-muted mb-3"></i>
                                        <p class="text-muted">لا توجد تقييمات</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($reviews as $review): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://via.placeholder.com/40" 
                                                 alt="<?php echo htmlspecialchars($review['user_name']); ?>"
                                                 class="rounded-circle me-2"
                                                 width="40" height="40">
                                            <div>
                                                <div><?php echo htmlspecialchars($review['user_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($review['user_email']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="../destinations/single.php?id=<?php echo $review['destination_id']; ?>" 
                                           target="_blank"
                                           class="text-decoration-none">
                                            <?php echo htmlspecialchars($review['destination_title']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="rating-stars text-warning">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                                            <?php endfor; ?>
                                        </div>
                                        <?php if (!empty($review['title'])): ?>
                                        <div class="small text-muted mt-1"><?php echo htmlspecialchars($review['title']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <?php echo htmlspecialchars(substr($review['comment'], 0, 80)); ?>...

</div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column small">
                                            <span><i class="bi bi-hand-thumbs-up text-primary"></i> <?php echo $review['likes_count']; ?></span>
                                            <span><i class="bi bi-check-circle text-success"></i> <?php echo $review['helpful_count']; ?></span>
                                            <span><i class="bi bi-chat-left text-secondary"></i> <?php echo $review['replies_count']; ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($review['is_approved']): ?>
                                        <span class="badge bg-success">مقبول</span>
                                        <?php else: ?>
                                        <span class="badge bg-warning">منتظر</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?php echo arabicDate($review['created_at'], 'd/m/Y'); ?></small>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="reviews.php?action=edit&id=<?php echo $review['id']; ?>" 
                                               class="btn btn-sm btn-outline-warning"
                                               title="تعديل">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            
                                            <?php if (!$review['is_approved']): ?>
                                            <a href="reviews.php?action=approve&id=<?php echo $review['id']; ?>" 
                                               class="btn btn-sm btn-outline-success"
                                               title="قبول التقييم">
                                                <i class="bi bi-check"></i>
                                            </a>
                                            <?php endif; ?>
                                            
                                            <a href="reviews.php?action=delete&id=<?php echo $review['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('هل أنت متأكد من حذف هذا التقييم؟')"
                                               title="حذف">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                            
                                            <a href="../destinations/reviews.php?review_id=<?php echo $review['id']; ?>&action=detail" 
                                               target="_blank"
                                               class="btn btn-sm btn-outline-primary"
                                               title="عرض التفاصيل">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

<!-- الترقيم -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="ترقيم الصفحات" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" 
                                   href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    <i class="bi bi-chevron-right"></i> السابق
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" 
                                   href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    التالي <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php elseif ($action === 'list_replies'): ?>
    <!-- ========== قائمة الردود المنتظرة ========== -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5><i class="bi bi-chat-left text-warning me-2"></i> الردود بانتظار الموافقة</h5>
                <a href="reviews.php" class="btn btn-outline-primary">العودة للتقييمات</a>
            </div>
            
            <?php if (empty($replies)): ?>
            <div class="text-center py-5">
                <i class="bi bi-check-circle fs-1 text-success mb-3"></i>
                <p class="text-muted">لا توجد ردود بانتظار الموافقة</p>
            </div>
            <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($replies as $reply): ?>
                <div class="list-group-item border-0 px-0 py-4">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="d-flex align-items-start mb-3">
                                <img src="https://via.placeholder.com/40" 
                                     alt="<?php echo htmlspecialchars($reply['user_name']); ?>"
                                     class="rounded-circle me-3"
                                     width="40" height="40">
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($reply['user_name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($reply['user_email']); ?></small>
                                        </div>
                                        <small class="text-muted"><?php echo arabicDate($reply['created_at']); ?></small>
                                    </div>

<div class="mt-3">
                                        <p class="mb-2"><?php echo nl2br(htmlspecialchars($reply['reply_text'])); ?></p>
                                        
                                        <div class="small text-muted mt-3">
                                            <strong>على التقييم:</strong><br>
                                            <?php echo htmlspecialchars($reply['destination_title']); ?><br>
                                            <span class="rating-stars text-warning small">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php echo $i <= $reply['rating'] ? '★' : '☆'; ?>
                                                <?php endfor; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

<div class="col-lg-4">
                            <div class="d-flex flex-column gap-2 h-100 justify-content-center">
                                <a href="reviews.php?action=approve_reply&id=<?php echo $reply['id']; ?>" 
                                   class="btn btn-success"
                                   onclick="return confirm('هل تريد قبول هذا الرد؟')">
                                    <i class="bi bi-check"></i> قبول الرد
                                </a>
                                
                                <a href="reviews.php?action=delete_reply&id=<?php echo $reply['id']; ?>" 
                                   class="btn btn-danger"
                                   onclick="return confirm('هل تريد حذف هذا الرد؟')">
                                    <i class="bi bi-trash"></i> حذف الرد
                                </a>
                                
                                <a href="../destinations/reviews.php?review_id=<?php echo $reply['review_id']; ?>&action=detail" 
                                   target="_blank"
                                   class="btn btn-outline-primary">
                                    <i class="bi bi-eye"></i> عرض التقييم
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- الترقيم -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="ترقيم الصفحات" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" 
                           href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                            <i class="bi bi-chevron-right"></i> السابق
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" 
                           href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                            التالي <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <?php elseif ($action === 'edit' && isset($review)): ?>
    <!-- ========== نموذج تعديل التقييم ========== -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="mb-4">
                        <i class="bi bi-pencil-square"></i> تعديل التقييم
                    </h2>

<div class="card bg-light border-0 mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>المستخدم:</strong><br>
                                    <?php echo htmlspecialchars($review['user_name']); ?><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($review['user_email']); ?></small>
                                </div>
                                <div class="col-md-6">
                                    <strong>الوجهة:</strong><br>
                                    <?php echo htmlspecialchars($review['destination_title']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" action="reviews.php?action=update&id=<?php echo $id; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <!-- التقييم -->
                        <div class="mb-3">
                            <label class="form-label">التقييم</label>
                            <div class="rating-input" style="direction: ltr;">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" 
                                    <?php echo $review['rating'] == $i ? 'checked' : ''; ?>>
                                <label for="star<?php echo $i; ?>" class="star-label">
                                    <i class="bi bi-star fs-2"></i>
                                </label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <!-- العنوان -->
                        <div class="mb-3">
                            <label for="title" class="form-label">عنوان التقييم</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="title" 
                                   name="title" 
                                   value="<?php echo htmlspecialchars($review['title'] ?? ''); ?>"
                                   maxlength="200">
                        </div>
                        
                        <!-- التعليق -->
                        <div class="mb-4">
                            <label for="comment" class="form-label">التعليق *</label>
                            <textarea class="form-control" 
                                      id="comment" 
                                      name="comment" 
                                      rows="8" 
                                      required><?php echo htmlspecialchars($review['comment']); ?></textarea>
                        </div>
                        
                        <!-- الحالة -->
                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="is_approved" 
                                       name="is_approved" 
                                       value="1"
                                       <?php echo $review['is_approved'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_approved">التقييم مقبول</label>
                            </div>
                        </div>

<!-- الأزرار -->
                        <div class="d-flex justify-content-between">
                            <a href="reviews.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-right"></i> العودة للقائمة
                            </a>
                            
                            <div class="d-flex gap-2">
                                <a href="reviews.php?action=delete&id=<?php echo $id; ?>" 
                                   class="btn btn-danger"
                                   onclick="return confirm('هل أنت متأكد من حذف هذا التقييم؟')">
                                    <i class="bi bi-trash"></i> حذف
                                </a>
                                
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-save"></i> حفظ التغييرات
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.rating-input {
    direction: ltr;
    unicode-bidi: bidi-override;
}

.rating-input input {
    display: none;
}

.rating-input .star-label {
    font-size: 2rem;
    color: #ddd;
    cursor: pointer;
    transition: color 0.2s;
}

.rating-input .star-label:hover,
.rating-input .star-label:hover ~ .star-label,
.rating-input input:checked ~ .star-label {
    color: #f39c12;
}
</style>

<?php require_once '../includes/footer.php';
