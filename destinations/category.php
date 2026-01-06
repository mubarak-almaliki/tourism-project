<?php
$page_title = 'الوجهات حسب الفئة';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$category_id = intval($_GET['id'] ?? 0);
$page = max(1, intval($_GET['page'] ?? 1));
$sort_by = sanitize($_GET['sort_by'] ?? 'newest');

if (!$category_id) {
    setAlert('error', 'الفئة غير محددة');
    header('Location: index.php');
    exit;
}

try {
    $db = getDB();
    
    // جلب بيانات الفئة
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ? AND is_active = 1");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        setAlert('error', 'الفئة غير موجودة أو غير نشطة');
        header('Location: index.php');
        exit;
    }
    
    $page_title = $category['name'];
    
    // جلب الفئات الفرعية
    $stmt = $db->prepare("SELECT * FROM categories WHERE parent_id = ? AND is_active = 1 ORDER BY name");
    $stmt->execute([$category_id]);
    $subcategories = $stmt->fetchAll();
    
    // إعدادات الترقيم
    $items_per_page = 12;
    $offset = ($page - 1) * $items_per_page;
    
    // تحديد الترتيب
    $order_by = "";
    switch ($sort_by) {
        case 'name_asc':
            $order_by = "d.title ASC";
            break;
        case 'name_desc':
            $order_by = "d.title DESC";
            break;
        case 'views':
            $order_by = "d.views DESC";
            break;
        case 'rating':
            $order_by = "rating DESC";
            break;
        default:
            $order_by = "d.created_at DESC";
    }
    
    // جلب الوجهات
    $query = "SELECT d.*, 
                     (SELECT AVG(rating) FROM reviews WHERE destination_id = d.id AND is_approved = 1) as avg_rating,
                     (SELECT COUNT(*) FROM reviews WHERE destination_id = d.id AND is_approved = 1) as reviews_count
              FROM destinations d 
              WHERE d.category_id = ? AND d.is_active = 1 
              ORDER BY $order_by 
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(1, $category_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $destinations = $stmt->fetchAll();
    
    // جلب العدد الإجمالي
    $count_stmt = $db->prepare("SELECT COUNT(*) as total FROM destinations WHERE category_id = ? AND is_active = 1");
    $count_stmt->execute([$category_id]);
    $total_items = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // جلب الوجهات المميزة
    $stmt = $db->prepare("SELECT d.* FROM destinations d WHERE d.category_id = ? AND d.is_featured = 1 AND d.is_active = 1 LIMIT 3");
    $stmt->execute([$category_id]);
    $featured_destinations = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading category: " . $e->getMessage());
    setAlert('error', 'حدث خطأ أثناء تحميل الفئة');
    header('Location: index.php');
    exit;
}
?>

<div class="container py-4">
    <!-- رأس الفئة -->
    <div class="row mb-5">
        <div class="col-md-8">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/destinations/">الوجهات</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($category['name']); ?></li>
                </ol>
            </nav>
            
            <h1 class="page-title mb-3"><?php echo htmlspecialchars($category['name']); ?></h1>
            
            <?php if (!empty($category['description'])): ?>
            <div class="card bg-light border-0 mb-4">
                <div class="card-body">
                    <p class="mb-0"><?php echo htmlspecialchars($category['description']); ?></p>
                </div>
            </div>
            <?php endif; ?>

<div class="d-flex align-items-center text-muted mb-3">
                <i class="bi bi-compass me-2"></i>
                <span><?php echo $total_items; ?> وجهة</span>
            </div>
        </div>
        
        <div class="col-md-4 text-md-end">
            <?php if (!empty($category['icon'])): ?>
            <div class="mb-3">
                <i class="<?php echo htmlspecialchars($category['icon']); ?> fs-1 text-primary"></i>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- الفئات الفرعية -->
    <?php if (!empty($subcategories)): ?>
    <div class="row mb-5">
        <div class="col-12">
            <h4 class="mb-4">الفئات الفرعية</h4>
            <div class="row">
                <?php foreach ($subcategories as $subcat): ?>
                <div class="col-md-4 col-lg-3 mb-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-folder fs-1 text-primary mb-3"></i>
                            <h5 class="card-title"><?php echo htmlspecialchars($subcat['name']); ?></h5>
                            <a href="category.php?id=<?php echo $subcat['id']; ?>" class="btn btn-sm btn-outline-primary mt-2">
                                استكشف <i class="bi bi-arrow-left"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- الوجهات المميزة -->
    <?php if (!empty($featured_destinations)): ?>
    <div class="row mb-5">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>الوجهات المميزة</h4>
                <a href="index.php?category=<?php echo $category_id; ?>&featured=1" class="btn btn-outline-primary">عرض الكل</a>
            </div>
            
            <div class="row">
                <?php foreach ($featured_destinations as $destination): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="position-relative">
                            <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                 style="height: 200px; object-fit: cover;">
                            <span class="position-absolute top-0 start-0 m-2 badge bg-warning">
                                <i class="bi bi-star-fill"></i> مميز
                            </span>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($destination['title']); ?></h5>
                            <p class="card-text text-muted small">
                                <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 80)); ?>...
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($destination['city']); ?>
                                </small>
                                <a href="single.php?id=<?php echo $destination['id']; ?>" class="btn btn-sm btn-primary">التفاصيل</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

<!-- جميع الوجهات -->
    <div class="row">
        <!-- شريط التصفية -->
        <div class="col-lg-3 mb-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 80px;">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-funnel"></i> تصفية</h5>
                    
                    <form method="GET" id="filter-form">
                        <input type="hidden" name="id" value="<?php echo $category_id; ?>">
                        
                        <div class="mb-3">
                            <label for="sort_by" class="form-label">ترتيب حسب</label>
                            <select class="form-select" id="sort_by" name="sort_by">
                                <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>الأحدث</option>
                                <option value="name_asc" <?php echo $sort_by == 'name_asc' ? 'selected' : ''; ?>>الاسم أ-ي</option>
                                <option value="name_desc" <?php echo $sort_by == 'name_desc' ? 'selected' : ''; ?>>الاسم ي-أ</option>
                                <option value="views" <?php echo $sort_by == 'views' ? 'selected' : ''; ?>>الأكثر مشاهدة</option>
                                <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>الأعلى تقييماً</option>
                            </select>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> تطبيق
                            </button>
                        </div>
                    </form>
                    
                    <!-- إحصائيات سريعة -->
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="mb-2">إحصائيات الفئة</h6>
                        <ul class="list-unstyled small text-muted">
                            <li class="mb-1">
                                <i class="bi bi-compass me-1"></i>
                                <?php echo $total_items; ?> وجهة
                            </li>
                            <?php if (!empty($subcategories)): ?>
                            <li class="mb-1">
                                <i class="bi bi-folder me-1"></i>
                                <?php echo count($subcategories); ?> فئة فرعية
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- قائمة الوجهات -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>جميع الوجهات</h4>
                <div class="text-muted">
                    عرض <?php echo min($items_per_page, count($destinations)); ?> من <?php echo $total_items; ?>
                </div>
            </div>
            
            <?php if (empty($destinations)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5">
                    <i class="bi bi-compass fs-1 text-muted mb-3"></i>
                    <h3>لا توجد وجهات</h3>
                    <p class="text-muted">لم يتم إضافة وجهات في هذه الفئة بعد.</p>
                    <a href="index.php" class="btn btn-primary">استكشاف جميع الوجهات</a>
                </div>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($destinations as $destination): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                             class="card-img-top"

alt="<?php echo htmlspecialchars($destination['title']); ?>"
                             style="height: 180px; object-fit: cover;">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($destination['title']); ?></h5>
                            
                            <?php if ($destination['avg_rating']): ?>
                            <div class="rating-stars small text-warning mb-2">
                                <?php
                                $rating = round($destination['avg_rating'], 1);
                                $full_stars = floor($rating);
                                $half_star = $rating - $full_stars >= 0.5;
                                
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
                                <span class="text-muted ms-1">(<?php echo $destination['reviews_count']; ?>)</span>
                            </div>
                            <?php endif; ?>
                            
                            <p class="card-text text-muted small">
                                <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 80)); ?>...
                            </p>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($destination['city']); ?>
                                </small>
                                <a href="single.php?id=<?php echo $destination['id']; ?>" class="btn btn-sm btn-primary">
                                    التفاصيل
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- الترقيم -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="ترقيم الصفحات" class="mt-5">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" 
                           href="category.php?id=<?php echo $category_id; ?>&page=<?php echo $page - 1; ?>&sort_by=<?php echo $sort_by; ?>">
                            <i class="bi bi-chevron-right"></i> السابق
                        </a>
                    </li>
                    
                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    if ($start_page > 1) {
                        echo '<li class="page-item"><a class="page-link" href="category.php?id=' . $category_id . '&page=1&sort_by=' . $sort_by . '">1</a></li>';
                        if ($start_page > 2) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                    }
                    
                    for ($i = $start_page; $i <= $end_page; $i++):
                    ?>
                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                        <a class="page-link"

href="category.php?id=<?php echo $category_id; ?>&page=<?php echo $i; ?>&sort_by=<?php echo $sort_by; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                        echo '<li class="page-item"><a class="page-link" href="category.php?id=' . $category_id . '&page=' . $total_pages . '&sort_by=' . $sort_by . '">' . $total_pages . '</a></li>';
                    }
                    ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" 
                           href="category.php?id=<?php echo $category_id; ?>&page=<?php echo $page + 1; ?>&sort_by=<?php echo $sort_by; ?>">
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
    // تحديث النتائج عند تغيير التصنيف
    $('#sort_by').change(function() {
        $('#filter-form').submit();
    });
});
</script>

<?php require_once '../includes/footer.php';
