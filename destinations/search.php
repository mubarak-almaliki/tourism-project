<?php
$page_title = 'نتائج البحث';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$search_query = sanitize($_GET['q'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$category_id = intval($_GET['category'] ?? 0);
$city = sanitize($_GET['city'] ?? '');
$price_range = sanitize($_GET['price_range'] ?? '');
$sort_by = sanitize($_GET['sort_by'] ?? 'relevance');

if (empty($search_query) && empty($category_id) && empty($city)) {
    setAlert('info', 'الرجاء إدخال كلمة البحث');
    header('Location: index.php');
    exit;
}

try {
    $db = getDB();
    
    // بناء الاستعلام
    $conditions = ["d.is_active = 1"];
    $params = [];
    
    if (!empty($search_query)) {
        $conditions[] = "(d.title LIKE ? OR d.description LIKE ? OR d.city LIKE ? OR d.country LIKE ?)";
        $search_param = "%$search_query%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if ($category_id > 0) {
        $conditions[] = "d.category_id = ?";
        $params[] = $category_id;
    }
    
    if (!empty($city)) {
        $conditions[] = "d.city LIKE ?";
        $params[] = "%$city%";
    }
    
    if (!empty($price_range)) {
        $conditions[] = "d.price_range = ?";
        $params[] = $price_range;
    }
    
    $where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
    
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
            $order_by = "avg_rating DESC";
            break;
        case 'newest':
            $order_by = "d.created_at DESC";
            break;
        default:
            $order_by = "d.title ASC"; // الترتيب حسب الصلة الافتراضي
    }
    
    // إعدادات الترقيم
    $items_per_page = 12;
    $offset = ($page - 1) * $items_per_page;
    
    // جلب النتائج
    $query = "SELECT d.*, 
                     c.name as category_name,
                     (SELECT AVG(rating) FROM reviews WHERE destination_id = d.id AND is_approved = 1) as avg_rating,
                     (SELECT COUNT(*) FROM reviews WHERE destination_id = d.id AND is_approved = 1) as reviews_count
              FROM destinations d
              LEFT JOIN categories c ON d.category_id = c.id
              $where_clause
              ORDER BY $order_by
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $final_params = array_merge($params, [$items_per_page, $offset]);
    $stmt->execute($final_params);
    $results = $stmt->fetchAll();
    
    // جلب العدد الإجمالي
    $count_query = "SELECT COUNT(*) as total FROM destinations d $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_items = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // جلب المدن للتصفية
    $cities = $db->query("SELECT DISTINCT city FROM destinations WHERE city != '' ORDER BY city")->fetchAll();
    
    // جلب الفئات للتصفية
    $categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Search error: " . $e->getMessage());
    $results = [];
    $total_items = 0;
    $total_pages = 1;
    $cities = $categories = [];
}

/« "The Boss" »\, [12/29/2025 12:13 AM]
?>

<div class="container py-4">
    <!-- رأس البحث -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/destinations/">الوجهات</a></li>
                    <li class="breadcrumb-item active">نتائج البحث</li>
                </ol>
            </nav>
            
            <h1 class="page-title mb-3">نتائج البحث</h1>
            
            <!-- نموذج البحث -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <form method="GET" action="search.php" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" 
                                   class="form-control" 
                                   name="q" 
                                   placeholder="ابحث عن وجهة..." 
                                   value="<?php echo htmlspecialchars($search_query); ?>"
                                   required>
                        </div>
                        
                        <div class="col-md-3">
                            <select class="form-select" name="category">
                                <option value="">جميع الفئات</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <select class="form-select" name="city">
                                <option value="">جميع المدن</option>
                                <?php foreach ($cities as $city_item): ?>
                                <option value="<?php echo htmlspecialchars($city_item['city']); ?>"
                                    <?php echo $city == $city_item['city'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($city_item['city']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i> بحث
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- معلومات البحث -->
            <div class="alert alert-info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>نتائج البحث:</strong> 
                        <?php if (!empty($search_query)): ?>
                        عن "<strong><?php echo htmlspecialchars($search_query); ?></strong>"
                        <?php endif; ?>
                    </div>
                    <div>
                        <span class="badge bg-primary"><?php echo $total_items; ?> نتيجة</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

/« "The Boss" »\, [12/29/2025 12:13 AM]
<!-- نتائج البحث -->
    <div class="row">
        <!-- شريط التصفية -->
        <div class="col-lg-3 mb-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 80px;">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-funnel"></i> تصفية النتائج</h5>
                    
                    <form method="GET" id="filter-form">
                        <input type="hidden" name="q" value="<?php echo htmlspecialchars($search_query); ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">الفئة</label>
                            <div class="filter-options">
                                <?php foreach ($categories as $cat): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="category" 
                                           id="cat_<?php echo $cat['id']; ?>" 
                                           value="<?php echo $cat['id']; ?>"
                                           <?php echo $category_id == $cat['id'] ? 'checked' : ''; ?>
                                           onchange="this.form.submit()">
                                    <label class="form-check-label" for="cat_<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">المدينة</label>
                            <div class="filter-options">
                                <?php foreach ($cities as $city_item): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="city" 
                                           id="city_<?php echo $city_item['city']; ?>" 
                                           value="<?php echo htmlspecialchars($city_item['city']); ?>"
                                           <?php echo $city == $city_item['city'] ? 'checked' : ''; ?>
                                           onchange="this.form.submit()">
                                    <label class="form-check-label" for="city_<?php echo $city_item['city']; ?>">
                                        <?php echo htmlspecialchars($city_item['city']); ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="price_range" class="form-label">نطاق السعر</label>
                            <select class="form-select" id="price_range" name="price_range" onchange="this.form.submit()">
                                <option value="">جميع الأسعار</option>
                                <option value="low" <?php echo $price_range == 'low' ? 'selected' : ''; ?>>منخفض</option>
                                <option value="medium" <?php echo $price_range == 'medium' ? 'selected' : ''; ?>>متوسط</option>
                                <option value="high" <?php echo $price_range == 'high' ? 'selected' : ''; ?>>مرتفع</option>
                                <option value="luxury" <?php echo $price_range == 'luxury' ? 'selected' : ''; ?>>فاخر</option>
                            </select>
                        </div>

/« "The Boss" »\, [12/29/2025 12:13 AM]
<div class="mb-3">
                            <label for="sort_by" class="form-label">ترتيب حسب</label>
                            <select class="form-select" id="sort_by" name="sort_by" onchange="this.form.submit()">
                                <option value="relevance" <?php echo $sort_by == 'relevance' ? 'selected' : ''; ?>>الأكثر صلة</option>
                                <option value="name_asc" <?php echo $sort_by == 'name_asc' ? 'selected' : ''; ?>>الاسم أ-ي</option>
                                <option value="name_desc" <?php echo $sort_by == 'name_desc' ? 'selected' : ''; ?>>الاسم ي-أ</option>
                                <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>الأحدث</option>
                                <option value="views" <?php echo $sort_by == 'views' ? 'selected' : ''; ?>>الأكثر مشاهدة</option>
                                <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>الأعلى تقييماً</option>
                            </select>
                        </div>
                        
                        <a href="search.php?q=<?php echo urlencode($search_query); ?>" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-x-circle"></i> إعادة تعيين
                        </a>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- النتائج -->
        <div class="col-lg-9">
            <?php if (empty($results)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5">
                    <i class="bi bi-search fs-1 text-muted mb-3"></i>
                    <h3>لا توجد نتائج</h3>
                    <p class="text-muted mb-4">لم نعثر على وجهات تطابق بحثك.</p>
                    
                    <div class="suggestions">
                        <h5 class="mb-3">اقتراحات:</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2">✓ تأكد من صحة كلمات البحث</li>
                            <li class="mb-2">✓ جرب كلمات بحث أكثر عمومية</li>
                            <li class="mb-2">✓ استخدم فلاتر أقل</li>
                            <li class="mb-2">✓ تصفح <a href="index.php">جميع الوجهات</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="results-list">
                <?php foreach ($results as $destination): ?>
                <div class="card shadow-sm border-0 mb-4">
                    <div class="row g-0">
                        <div class="col-md-4">
                            <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                 class="img-fluid rounded-start h-100"

/« "The Boss" »\, [12/29/2025 12:13 AM]
alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                 style="height: 200px; object-fit: cover;">
                        </div>
                        <div class="col-md-8">
                            <div class="card-body h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h5 class="card-title mb-1">
                                            <a href="single.php?id=<?php echo $destination['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($destination['title']); ?>
                                            </a>
                                        </h5>
                                        <div class="mb-2">
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($destination['category_name']); ?></span>
                                        </div>
                                    </div>
                                    <?php if ($destination['avg_rating']): ?>
                                    <div class="rating-stars text-warning">
                                        <?php
                                        $rating = round($destination['avg_rating'], 1);
                                        $full_stars = floor($rating);
                                        
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $full_stars) {
                                                echo '<i class="bi bi-star-fill"></i>';
                                            } else {
                                                echo '<i class="bi bi-star"></i>';
                                            }
                                        }
                                        ?>
                                        <small class="text-muted">(<?php echo $destination['reviews_count']; ?>)</small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <p class="card-text text-muted flex-grow-1">
                                    <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 150)); ?>...
                                </p>
                                
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <div>
                                        <small class="text-muted">
                                            <i class="bi bi-geo-alt me-1"></i>
                                            <?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?>
                                        </small>
                                        <?php if (!empty($destination['price_range'])): ?>
                                        <span class="badge bg-<?php 
                                            echo $destination['price_range'] == 'low' ? 'success' : 
                                                ($destination['price_range'] == 'medium' ? 'primary' : 
                                                ($destination['price_range'] == 'high' ? 'warning' : 'danger'));
                                            ?> ms-2">
                                            <?php
                                            $price_texts = [
                                                'low' => 'اقتصادي',
                                                'medium' => 'متوسط',
                                                'high' => 'مرتفع',
                                                'luxury' => 'فاخر'
                                            ];

/« "The Boss" »\, [12/29/2025 12:13 AM]
echo $price_texts[$destination['price_range']] ?? $destination['price_range'];
                                            ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <a href="single.php?id=<?php echo $destination['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="bi bi-eye"></i> التفاصيل
                                        </a>
                                        <?php if (isLoggedIn()): ?>
                                        <button class="btn btn-outline-danger btn-sm favorite-btn" 
                                                data-id="<?php echo $destination['id']; ?>">
                                            <i class="bi bi-heart"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- الترقيم -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="ترقيم نتائج البحث" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">

/« "The Boss" »\, [12/29/2025 12:14 AM]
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
