<?php

ob_start();
$page_title = 'المفضلة';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';



$user_id = $_SESSION['user_id'];
$page = max(1, intval($_GET['page'] ?? 1));
$action = sanitize($_GET['action'] ?? '');
$destination_id = intval($_GET['destination_id'] ?? 0);

// معالجة الإجراءات
if ($action === 'remove' && $destination_id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM favorites WHERE user_id = ? AND destination_id = ?");
        $stmt->execute([$user_id, $destination_id]);
        
        setAlert('success', 'تم إزالة الوجهة من المفضلة');
        header('Location: favorites.php');
        exit;
    } catch (PDOException $e) {
        error_log("Error removing favorite: " . $e->getMessage());
        setAlert('error', 'حدث خطأ أثناء إزالة الوجهة من المفضلة');
    }
}

// معالجة الإجراءات الجماعية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setAlert('error', 'توكن الأمان غير صالح');
    } elseif (isset($_POST['selected_favorites']) && is_array($_POST['selected_favorites'])) {
        try {
            $db = getDB();
            
            if ($_POST['action'] === 'delete_selected') {
                $placeholders = implode(',', array_fill(0, count($_POST['selected_favorites']), '?'));
                $stmt = $db->prepare("DELETE FROM favorites WHERE user_id = ? AND destination_id IN ($placeholders)");
                $params = array_merge([$user_id], $_POST['selected_favorites']);
                $stmt->execute($params);
                
                setAlert('success', 'تم حذف العناصر المحددة من المفضلة');
            }
        } catch (PDOException $e) {
            error_log("Error processing bulk action: " . $e->getMessage());
            setAlert('error', 'حدث خطأ أثناء معالجة الإجراء');
        }
    }
}

try {
    $db = getDB();
    
    // إعدادات الترقيم
    $items_per_page = 12;
    $offset = ($page - 1) * $items_per_page;
    
    // جلب عدد المفضلة
    $count_stmt = $db->prepare("SELECT COUNT(*) as total FROM favorites WHERE user_id = ?");
    $count_stmt->execute([$user_id]);
    $total_items = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // جلب المفضلة
    $query = "SELECT f.*, d.*, c.name as category_name,
                     (SELECT AVG(rating) FROM reviews WHERE destination_id = d.id AND is_approved = 1) as avg_rating
              FROM favorites f
              JOIN destinations d ON f.destination_id = d.id
              LEFT JOIN categories c ON d.category_id = c.id
              WHERE f.user_id = ?
              ORDER BY f.created_at DESC
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $favorites = $stmt->fetchAll();
    
    // جلب التصنيفات للمفضلة
    $categories_stmt = $db->prepare("
        SELECT c.id, c.name, COUNT(f.id) as count
        FROM favorites f
        JOIN destinations d ON f.destination_id = d.id
        JOIN categories c ON d.category_id = c.id
        WHERE f.user_id = ?
        GROUP BY c.id, c.name
        ORDER BY count DESC
    ");
    $categories_stmt->execute([$user_id]);
    $favorite_categories = $categories_stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading favorites: " . $e->getMessage());
    $favorites = [];
    $total_items = 0;
    $total_pages = 1;
    $favorite_categories = [];
}

?>

<div class="container py-4">
    <div class="row">
        <div class="col-12 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/user/dashboard.php">لوحة التحكم</a></li>
                    <li class="breadcrumb-item active">المفضلة</li>
                </ol>
            </nav>
            
            <h1 class="page-title mb-3">
                <i class="bi bi-heart text-danger"></i> المفضلة
            </h1>
            
            <p class="text-muted">إدارة وجهاتك المفضلة</p>
        </div>
    </div>
    
    <!-- إحصائيات سريعة -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card bg-light border-0 h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-danger mb-2"><?php echo $total_items; ?></div>
                    <h5 class="card-title">وجهة مفضلة</h5>
                    <p class="text-muted small">إجمالي الوجهات المفضلة</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card bg-light border-0 h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-primary mb-2"><?php echo count($favorite_categories); ?></div>
                    <h5 class="card-title">فئة مختلفة</h5>
                    <p class="text-muted small">عدد الفئات المفضلة</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card bg-light border-0 h-100">
                <div class="card-body text-center">
                    <?php if (!empty($favorites)): 
                        $newest = $favorites[0];
                    ?>
                    <div class="mb-2">
                        <small class="text-muted">آخر إضافة:</small>
                        <div class="fw-bold"><?php echo htmlspecialchars($newest['title']); ?></div>
                    </div>
                    <p class="text-muted small mb-0"><?php echo arabicDate($newest['created_at']); ?></p>
                    <?php else: ?>
                    <div class="display-6 text-muted mb-2">-</div>
                    <p class="text-muted small">لا توجد وجهات في المفضلة</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- الشريط الجانبي -->
        <div class="col-lg-3 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-filter"></i> التصفية</h5>
                    
                    <!-- حسب الفئة -->
                    <div class="mb-4">
                        <h6 class="mb-2">الفئات</h6>
                        <div class="list-group list-group-flush">
                            <a href="favorites.php" 
                               class="list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center">
                                جميع الفئات
                                <span class="badge bg-primary rounded-pill"><?php echo $total_items; ?></span>
                            </a>
                            <?php foreach ($favorite_categories as $cat): ?>
                            <a href="favorites.php?category=<?php echo $cat['id']; ?>" 
                               class="list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($cat['name']); ?>
                                <span class="badge bg-secondary rounded-pill"><?php echo $cat['count']; ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

<!-- إجراءات سريعة -->
                    <div class="mt-4">
                        <h6 class="mb-2">إجراءات سريعة</h6>
                        <div class="d-grid gap-2">
                            <a href="<?php echo SITE_URL; ?>/destinations/" class="btn btn-outline-primary">
                                <i class="bi bi-plus-circle"></i> إضافة مفضلة جديدة
                            </a>
                            <?php if ($total_items > 0): ?>
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#clearAllModal">
                                <i class="bi bi-trash"></i> حذف الكل
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- تحليل المفضلة -->
            <?php if (!empty($favorite_categories)): ?>
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-body">
                    <h6 class="mb-3"><i class="bi bi-pie-chart"></i> تحليل المفضلة</h6>
                    
                    <div class="mb-3">
                        <small class="text-muted d-block mb-1">توزيع الفئات:</small>
                        <?php foreach ($favorite_categories as $cat): 
                            $percentage = ($cat['count'] / $total_items) * 100;
                        ?>
                        <div class="d-flex align-items-center mb-2">
                            <div class="me-2" style="width: 20px;">
                                <div style="width: 10px; height: 10px; background: var(--bs-primary); border-radius: 2px;"></div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <span class="small"><?php echo htmlspecialchars($cat['name']); ?></span>
                                    <span class="small text-muted"><?php echo $cat['count']; ?></span>
                                </div>
                                <div class="progress mt-1" style="height: 3px;">
                                    <div class="progress-bar" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- قائمة المفضلة -->
        <div class="col-lg-9">
            <?php if (empty($favorites)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5">
                    <i class="bi bi-heart fs-1 text-muted mb-3"></i>
                    <h3>المفضلة فارغة</h3>
                    <p class="text-muted mb-4">لم تقم بإضافة أي وجهات إلى المفضلة بعد.</p>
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
            <!-- أدوات التحكم -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <form method="POST" id="bulk-actions-form">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

<div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <div class="form-check me-3">
                                    <input class="form-check-input" type="checkbox" id="select-all">
                                    <label class="form-check-label" for="select-all">تحديد الكل</label>
                                </div>
                                
                                <select class="form-select form-select-sm w-auto" name="action" id="bulk-action">
                                    <option value="">إجراء جماعي</option>
                                    <option value="delete_selected">حذف المحدد</option>
                                </select>
                                
                                <button type="submit" class="btn btn-sm btn-outline-danger ms-2" id="apply-bulk-action">
                                    تطبيق
                                </button>
                            </div>
                            
                            <div class="text-muted">
                                عرض <?php echo count($favorites); ?> من <?php echo $total_items; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- شبكة المفضلة -->
            <div class="row">
                <?php foreach ($favorites as $favorite): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="position-relative">
                            <img src="<?php echo htmlspecialchars($favorite['featured_image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($favorite['title']); ?>"
                                 style="height: 200px; object-fit: cover;">
                            
                            <div class="position-absolute top-0 end-0 m-2">
                                <div class="form-check">
                                    <input class="form-check-input favorite-checkbox" 
                                           type="checkbox" 
                                           name="selected_favorites[]" 
                                           value="<?php echo $favorite['destination_id']; ?>"
                                           form="bulk-actions-form">
                                </div>
                            </div>
                            
                            <div class="position-absolute bottom-0 start-0 m-2">
                                <span class="badge bg-primary"><?php echo htmlspecialchars($favorite['category_name']); ?></span>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($favorite['title']); ?></h5>
                            
                            <?php if ($favorite['avg_rating']): ?>
                            <div class="rating-stars small text-warning mb-2">
                                <?php
                                $rating = round($favorite['avg_rating'], 1);
                                $full_stars = floor($rating);
                                
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $full_stars) {
                                        echo '<i class="bi bi-star-fill"></i>';
                                    } else {
                                        echo '<i class="bi bi-star"></i>';
                                    }
                                }

?>
                                <small class="text-muted ms-1">(<?php echo round($rating, 1); ?>)</small>
                            </div>
                            <?php endif; ?>
                            
                            <p class="card-text text-muted small mb-3">
                                <?php echo htmlspecialchars(substr($favorite['short_description'] ?? $favorite['description'], 0, 80)); ?>...
                            </p>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="bi bi-calendar"></i> <?php echo arabicDate($favorite['created_at'], 'd/m/Y'); ?>
                                </small>
                                
                                <div class="d-flex gap-1">
                                    <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $favorite['destination_id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="favorites.php?action=remove&destination_id=<?php echo $favorite['destination_id']; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('هل تريد إزالة هذه الوجهة من المفضلة؟')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- الترقيم -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="ترقيم المفضلة" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="favorites.php?page=<?php echo $page - 1; ?>">
                            <i class="bi bi-chevron-right"></i> السابق
                        </a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                        <a class="page-link" href="favorites.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="favorites.php?page=<?php echo $page + 1; ?>">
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

<!-- نموذج حذف الكل -->
<div class="modal fade" id="clearAllModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">حذف جميع المفضلة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>تحذير:</strong> هذا الإجراء لا يمكن التراجع عنه.

</div>
                <p>هل أنت متأكد من رغبتك في حذف جميع الوجهات من المفضلة؟</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <a href="favorites.php?action=clear_all" class="btn btn-danger">حذف الكل</a>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // تحديد/إلغاء تحديد الكل
    $('#select-all').change(function() {
        $('.favorite-checkbox').prop('checked', this.checked);
    });
    
    // تح

ديث حالة تحديد الكل
    $('.favorite-checkbox').change(function() {
        var allChecked = $('.favorite-checkbox:checked').length === $('.favorite-checkbox').length;
        $('#select-all').prop('checked', allChecked);
    });
    
    // تأكيد الإجراء الجماعي
    $('#bulk-actions-form').submit(function(e) {
        var action = $('#bulk-action').val();
        var selectedCount = $('.favorite-checkbox:checked').length;
        
        if (!action) {
            e.preventDefault();
            alert('الرجاء اختيار إجراء');
            return false;
        }
        
        if (selectedCount === 0) {
            e.preventDefault();
            alert('الرجاء تحديد عنصر واحد على الأقل');
            return false;
        }
        
        if (action === 'delete_selected') {
            if (!confirm('هل أنت متأكد من حذف ' + selectedCount + ' عنصراً؟')) {
                e.preventDefault();
                return false;
            }
        }
        
        return true;
    });
});
</script>

<style>
.favorite-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.card {
    transition: transform 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.position-relative .form-check {
    background: rgba(255,255,255,0.9);
    padding: 5px;
    border-radius: 4px;
}

.badge {
    font-size: 0.8em;
}
</style>

<?php require_once '../includes/footer.php';
