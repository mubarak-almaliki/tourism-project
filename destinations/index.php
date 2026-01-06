<?php
$page_title = 'الوجهات السياحية';
require_once '../includes/header.php';
require_once '../includes/functions.php';

// معاملات البحث والتصفية
$page = max(1, intval($_GET['page'] ?? 1));
$category_id = intval($_GET['category'] ?? 0);
$city = sanitize($_GET['city'] ?? '');
$country = sanitize($_GET['country'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$featured = isset($_GET['featured']);
$price_range = sanitize($_GET['price_range'] ?? '');
$sort_by = sanitize($_GET['sort_by'] ?? 'newest');

// العناصر في كل صفحة
$items_per_page = 12;

// بناء الاستعلام
$conditions = ["d.is_active = 1"];
$params = [];

if ($category_id > 0) {
    $conditions[] = "d.category_id = ?";
    $params[] = $category_id;
}

if (!empty($city)) {
    $conditions[] = "d.city LIKE ?";
    $params[] = "%$city%";
}

if (!empty($country)) {
    $conditions[] = "d.country LIKE ?";
    $params[] = "%$country%";
}

if ($featured) {
    $conditions[] = "d.is_featured = 1";
}

if (!empty($price_range)) {
    $conditions[] = "d.price_range = ?";
    $params[] = $price_range;
}

if (!empty($search)) {
    $conditions[] = "(d.title LIKE ? OR d.description LIKE ? OR d.city LIKE ? OR d.country LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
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
        $order_by = "rating DESC";
        break;
    default:
        $order_by = "d.created_at DESC";
}

try {
    $db = getDB();
    
    // جلب إجمالي عدد الوجهات
    $count_stmt = $db->prepare("SELECT COUNT(*) as total FROM destinations d $where_clause");
    $count_stmt->execute($params);
    $total_items = $count_stmt->fetch()['total'];
    
    // حساب عدد الصفحات
    $total_pages = ceil($total_items / $items_per_page);
    $offset = ($page - 1) * $items_per_page;
    
    // جلب الوجهات
    $query = "SELECT d.*, c.name as category_name 
              FROM destinations d 
              LEFT JOIN categories c ON d.category_id = c.id 
              $where_clause 
              ORDER BY $order_by 
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $final_params = array_merge($params, [$items_per_page, $offset]);
    $stmt->execute($final_params);
    $destinations = $stmt->fetchAll();
    
    // جلب المدن والدول للتصفية
    $cities = $db->query("SELECT DISTINCT city FROM destinations WHERE city != '' ORDER BY city")->fetchAll();
    $countries = $db->query("SELECT DISTINCT country FROM destinations WHERE country != '' ORDER BY country")->fetchAll();
    $categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading destinations: " . $e->getMessage());
    $destinations = [];
    $total_items = 0;
    $total_pages = 1;
    $cities = $countries = $categories = [];
}
?>

<div class="row">
    <!-- الشريط الجانبي للتصفية -->
    <div class="col-lg-3 mb-4">
        <div class="card shadow-sm border-0 sticky-top" style="top: 80px;">
            <div class="card-body">
                <h5 class="mb-4"><i class="bi bi-funnel"></i> تصفية النتائج</h5>
                
                <form method="GET" id="filter-form">
                    <div class="mb-3">
                        <label for="search" class="form-label">بحث</label>
                        <input type="text" 
                               class="form-control" 
                               id="search" 
                               name="search" 
                               value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="ابحث عن وجهة...">
                    </div>

<div class="mb-3">
                        <label for="category" class="form-label">الفئة</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">جميع الفئات</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="city" class="form-label">المدينة</label>
                        <select class="form-select" id="city" name="city">
                            <option value="">جميع المدن</option>
                            <?php foreach ($cities as $city_item): ?>
                            <option value="<?php echo htmlspecialchars($city_item['city']); ?>"
                                <?php echo $city == $city_item['city'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($city_item['city']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="country" class="form-label">البلد</label>
                        <select class="form-select" id="country" name="country">
                            <option value="">جميع البلدان</option>
                            <?php foreach ($countries as $country_item): ?>
                            <option value="<?php echo htmlspecialchars($country_item['country']); ?>"
                                <?php echo $country == $country_item['country'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($country_item['country']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="price_range" class="form-label">نطاق السعر</label>
                        <select class="form-select" id="price_range" name="price_range">
                            <option value="">جميع الأسعار</option>
                            <option value="low" <?php echo $price_range == 'low' ? 'selected' : ''; ?>>منخفض</option>
                            <option value="medium" <?php echo $price_range == 'medium' ? 'selected' : ''; ?>>متوسط</option>
                            <option value="high" <?php echo $price_range == 'high' ? 'selected' : ''; ?>>مرتفع</option>
                            <option value="luxury" <?php echo $price_range == 'luxury' ? 'selected' : ''; ?>>فاخر</option>
                        </select>
                    </div>
                    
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

<div class="mb-3 form-check">
                        <input type="checkbox" 
                               class="form-check-input" 
                               id="featured" 
                               name="featured" 
                               value="1"
                               <?php echo $featured ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="featured">
                            الوجهات المميزة فقط
                        </label>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> تطبيق التصفية
                        </button>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-x-circle"></i> إعادة تعيين
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- قائمة الوجهات -->
    <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title">الوجهات السياحية</h1>
                <p class="text-muted mb-0">
                    <?php echo $total_items; ?> وجهة <?php echo $search ? 'لـ "' . htmlspecialchars($search) . '"' : ''; ?>
                </p>
            </div>
            
            <?php if (isAdmin()): ?>
            <a href="<?php echo SITE_URL; ?>/admin/destinations.php?action=create" 
               class="btn btn-success">
                <i class="bi bi-plus-circle"></i> إضافة وجهة
            </a>
            <?php endif; ?>
        </div>
        
        <?php if (empty($destinations)): ?>
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <i class="bi bi-compass fs-1 text-muted mb-3"></i>
                <h3>لا توجد وجهات</h3>
                <p class="text-muted">لم يتم العثور على وجهات مطابقة لبحثك.</p>
                <a href="index.php" class="btn btn-primary">عرض جميع الوجهات</a>
            </div>
        </div>
        <?php else: ?>
        <div class="row">
            <?php foreach ($destinations as $destination): 
                $rating = calculateAverageRating($destination['id']);
            ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card destination-card h-100">
                    <div class="position-relative">
                        <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($destination['title']); ?>"
                             style="height: 200px; object-fit: cover;">
                        
                        <?php if ($destination['is_featured']): ?>
                        <span class="position-absolute top-0 start-0 m-2 badge bg-warning">
                            <i class="bi bi-star-fill"></i> مميز
                        </span>
                        <?php endif; ?>
                        
                        <div class="position-absolute bottom-0 end-0 m-2">
                            <span class="badge bg-primary">
                                <?php echo htmlspecialchars($destination['category_name']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($destination['title']); ?></h5>

<?php if ($rating['count'] > 0): ?>
                            <div class="rating-stars">
                                <span class="text-warning">★</span> <?php echo $rating['average']; ?>
                                <small class="text-muted">(<?php echo $rating['count']; ?>)</small>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <p class="card-text text-muted small">
                            <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 100)); ?>...
                        </p>
                        
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">
                                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?>
                            </small>
                            <small class="text-muted">
                                <i class="bi bi-eye"></i> <?php echo number_format($destination['views']); ?>
                            </small>
                        </div>
                        
                        <?php if (!empty($destination['price_range'])): ?>
                        <div class="mb-3">
                            <?php
                            $price_badges = [
                                'low' => ['success', 'اقتصادي'],
                                'medium' => ['primary', 'متوسط'],
                                'high' => ['warning', 'مرتفع'],
                                'luxury' => ['danger', 'فاخر']
                            ];
                            
                            if (isset($price_badges[$destination['price_range']])) {
                                list($color, $text) = $price_badges[$destination['price_range']];
                                echo '<span class="badge bg-' . $color . '">' . $text . '</span>';
                            }
                            ?>
                            
                            <?php if (!empty($destination['avg_price'])): ?>
                            <span class="text-muted ms-2">
                                ~ <?php echo number_format($destination['avg_price']); ?> ر.س
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-between">
                            <a href="single.php?id=<?php echo $destination['id']; ?>" 
                               class="btn btn-primary btn-sm">
                                <i class="bi bi-eye"></i> التفاصيل
                            </a>
                            
                            <?php if (isLoggedIn()): ?>
                            <button class="btn btn-outline-danger btn-sm favorite-btn" 
                                    data-id="<?php echo $destination['id']; ?>"
                                    onclick="toggleFavorite(<?php echo $destination['id']; ?>)">
                                <i class="bi bi-heart"></i> المفضلة
                            </button>
                            <?php endif; ?>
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
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" 
                       href="<?php echo createPaginationLink($page - 1); ?>">
                        <i class="bi bi-chevron-right"></i> السابق
                    </a>
                </li>

<?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="<?php echo createPaginationLink($i); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" 
                       href="<?php echo createPaginationLink($page + 1); ?>">
                        التالي <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php';
