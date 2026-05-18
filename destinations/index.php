<?php
/**
 * destinations/index.php
 * تصميم محسن مع تفضيلات متقدمة
 */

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
$difficulty = sanitize($_GET['difficulty'] ?? '');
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

if (!empty($difficulty)) {
    $conditions[] = "d.difficulty_level = ?";
    $params[] = $difficulty;
}

if (!empty($search)) {
    $conditions[] = "(d.title LIKE ? OR d.description LIKE ? OR d.city LIKE ? OR d.country LIKE ?)";
    $search_param = "%$search%";
    array_push($params, $search_param, $search_param, $search_param, $search_param);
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
    case 'price_low':
        $order_by = "d.avg_price ASC";
        break;
    case 'price_high':
        $order_by = "d.avg_price DESC";
        break;
    default:
        $order_by = "d.created_at DESC";
}

try {
    $db = getDB();
    
    // جلب إجمالي عدد الوجهات مع التقييمات
    $count_query = "SELECT COUNT(*) as total FROM destinations d $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_items = $count_stmt->fetch()['total'];
    
    // حساب عدد الصفحات
    $total_pages = ceil($total_items / $items_per_page);
    $offset = ($page - 1) * $items_per_page;
    
    // جلب الوجهات مع التقييمات
    $query = "SELECT d.*, 
                     c.name as category_name,
                     c.icon as category_icon,
                     (SELECT COUNT(*) FROM reviews r WHERE r.destination_id = d.id AND r.is_approved = 1) as review_count,
                     (SELECT AVG(rating) FROM reviews r WHERE r.destination_id = d.id AND r.is_approved = 1) as avg_rating
              FROM destinations d 
              LEFT JOIN categories c ON d.category_id = c.id 
              $where_clause 
              ORDER BY $order_by 
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $final_params = array_merge($params, [$items_per_page, $offset]);
    $stmt->execute($final_params);
    $destinations = $stmt->fetchAll();
    
    // جلب البيانات للتصفية
    $cities = $db->query("SELECT DISTINCT city, COUNT(*) as count FROM destinations WHERE city != '' GROUP BY city ORDER BY city")->fetchAll();
    $countries = $db->query("SELECT DISTINCT country, COUNT(*) as count FROM destinations WHERE country != '' GROUP BY country ORDER BY country")->fetchAll();
    $categories = $db->query("SELECT c.*, COUNT(d.id) as count FROM categories c LEFT JOIN destinations d ON c.id = d.category_id WHERE c.is_active = 1 GROUP BY c.id ORDER BY c.name")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading destinations: " . $e->getMessage());
    $destinations = [];
    $total_items = 0;
    $total_pages = 1;
    $cities = $countries = $categories = [];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - السياحة العربية</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css">
    
    <!-- Custom CSS -->
    <style>
    :root {
        --primary-color: #4e73df;
        --secondary-color: #858796;
        --success-color: #1cc88a;
        --info-color: #36b9cc;
        --warning-color: #f6c23e;
        --danger-color: #e74a3b;
        --dark-color: #5a5c69;
        --light-color: #f8f9fc;
    }
    
    body {
        background-color: #f8f9fc;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    /* تحسين البطاقات */
    .destination-card {
        border: none;
        border-radius: 15px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        background: white;
    }
    
    .destination-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }
    
    .destination-card .card-img-top {
        height: 220px;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .destination-card:hover .card-img-top {
        transform: scale(1.05);
    }
    
    /* الشريط الجانبي */
    .filter-sidebar {
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        padding: 20px;
    }
    
    .filter-group {
        margin-bottom: 25px;
        border-bottom: 1px solid #eee;
        padding-bottom: 20px;
    }
    
    .filter-group:last-child {
        border-bottom: none;
    }
    
    /* النجوم */
    .rating-stars {
        color: #ffc107;
        font-size: 14px;
    }
    
    /* الأزرار */
    .btn-gradient {
        background: linear-gradient(45deg, var(--primary-color), var(--info-color));
        border: none;
        color: white;
        transition: all 0.3s ease;
    }
    
    .btn-gradient:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(78, 115, 223, 0.3);
    }
    
    /* الترقيم */
    .pagination-custom .page-link {
        border: none;
        margin: 0 5px;
        border-radius: 50px;
        color: var(--dark-color);
        font-weight: 500;
    }
    
    .pagination-custom .page-item.active .page-link {
        background: var(--primary-color);
        color: white;
    }
    
    /* رأس الصفحة */
    .page-header {
        background: linear-gradient(135deg, var(--primary-color), var(--info-color));
        color: white;
        padding: 60px 0;
        border-radius: 0 0 30px 30px;
        margin-bottom: 30px;
    }
    
    /* علامات التبويب */
    .nav-tabs-custom {
        border: none;
        background: white;
        border-radius: 15px;
        padding: 10px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .nav-tabs-custom .nav-link {
        border: none;
        border-radius: 10px;
        color: var(--dark-color);
        font-weight: 500;
        padding: 10px 25px;
        margin: 0 5px;
    }
    
    .nav-tabs-custom .nav-link.active {
        background: var(--primary-color);
        color: white;
    }
    
    /* الكروت المصغرة */
    .mini-card {
        border: none;
        border-radius: 10px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        height: 100%;
    }
    
    .mini-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    
    /* أقسام التصفية */
    .filter-section {
        background: white;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    /* شريط البحث المحسن */
    .search-bar {
        position: relative;
        max-width: 800px;
        margin: 0 auto 30px;
    }
    
    .search-bar input {
        border-radius: 50px;
        padding: 15px 50px 15px 25px;
        border: 2px solid #e0e0e0;
        font-size: 16px;
    }
    
    .search-bar button {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: var(--primary-color);
        border: none;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        color: white;
    }
    
    /* علامات السعر */
    .price-badge {
        font-size: 12px;
        padding: 5px 15px;
        border-radius: 50px;
        font-weight: 600;
    }
    
    .price-low { background: #d1f7c4; color: #2e7d32; }
    .price-medium { background: #c7eeff; color: #0277bd; }
    .price-high { background: #ffd8b2; color: #ef6c00; }
    .price-luxury { background: #f8bbd0; color: #c2185b; }
    
    /* علامات الصعوبة */
    .difficulty-badge {
        font-size: 12px;
        padding: 5px 15px;
        border-radius: 50px;
        font-weight: 600;
    }
    
    .difficulty-easy { background: #d1f7c4; color: #2e7d32; }
    .difficulty-moderate { background: #fff9c4; color: #f57f17; }
    .difficulty-difficult { background: #ffcdd2; color: #c62828; }
    
    /* تحسينات للجوال */
    @media (max-width: 768px) {
        .destination-card .card-img-top {
            height: 180px;
        }
        
        .page-header {
            padding: 40px 0;
        }
        
        .search-bar {
            margin-bottom: 20px;
        }
    }
    
    /* تحميل التمرير اللانهائي */
    .loader {
        border: 3px solid #f3f3f3;
        border-top: 3px solid var(--primary-color);
        border-radius: 50%;
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
        margin: 20px auto;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    /* تخصيص أزرار التصفية */
    .filter-chip {
        display: inline-flex;
        align-items: center;
        background: #e9ecef;
        padding: 5px 15px;
        border-radius: 50px;
        margin: 5px;
        font-size: 14px;
    }
    
    .filter-chip .remove {
        margin-right: 8px;
        cursor: pointer;
        color: #6c757d;
    }
    </style>
</head>
<body>
    <!-- رأس الصفحة المحسن -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-5 fw-bold mb-3">استكشف الوجهات السياحية</h1>
                    <p class="lead mb-4">اكتشف أجمل الوجهات السياحية في المملكة والعالم العربي، خطط لرحلتك القادمة معنا.</p>
                    
                    <!-- شريط البحث المحسن -->
                    <div class="search-bar">
                        <form method="GET" class="position-relative">
                            <input type="text" 
                                   class="form-control shadow" 
                                   name="search" 
                                   placeholder="ابحث عن وجهة، مدينة، أو بلد..." 
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   autocomplete="off">
                            <button type="submit" class="btn btn-gradient">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <div class="col-lg-4 text-center">
                    <div class="bg-white rounded-3 p-4 shadow">
                        <div class="display-6 fw-bold text-primary mb-2"><?php echo number_format($total_items); ?></div>
                        <p class="text-muted mb-0">وجهة سياحية</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- الفلاتر المختارة -->
    <div class="container mb-4">
        <?php
        $active_filters = [];
        if ($category_id) $active_filters[] = ['name' => 'category', 'value' => $category_id];
        if ($city) $active_filters[] = ['name' => 'city', 'value' => $city];
        if ($country) $active_filters[] = ['name' => 'country', 'value' => $country];
        if ($price_range) $active_filters[] = ['name' => 'price_range', 'value' => $price_range];
        if ($difficulty) $active_filters[] = ['name' => 'difficulty', 'value' => $difficulty];
        if ($featured) $active_filters[] = ['name' => 'featured', 'value' => 'featured'];
        ?>
        
        <?php if (!empty($active_filters)): ?>
        <div class="d-flex flex-wrap align-items-center mb-3">
            <span class="me-3">التصفيات المطبقة:</span>
            <?php foreach ($active_filters as $filter): ?>
            <div class="filter-chip">
                <span class="remove" onclick="removeFilter('<?php echo $filter['name']; ?>')">
                    <i class="fas fa-times"></i>
                </span>
                <?php echo htmlspecialchars($filter['value']); ?>
            </div>
            <?php endforeach; ?>
            <a href="index.php" class="btn btn-sm btn-outline-secondary ms-2">
                <i class="fas fa-times"></i> مسح الكل
            </a>
        </div>
        <?php endif; ?>
    </div>

    <div class="container">
        <div class="row">
            <!-- الشريط الجانبي للتصفية -->
            <div class="col-lg-3 mb-4">
                <div class="filter-sidebar sticky-top" style="top: 20px;">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0"><i class="fas fa-sliders-h me-2"></i> التصفية</h5>
                        <span class="badge bg-primary"><?php echo $total_items; ?> وجهة</span>
                    </div>
                    
                    <form method="GET" id="filter-form">
                        <!-- البحث السريع -->
                        <div class="filter-group">
                            <h6 class="mb-3"><i class="fas fa-search me-2"></i> بحث سريع</h6>
                            <div class="input-group">
                                <input type="text" 
                                       class="form-control" 
                                       name="search" 
                                       placeholder="كلمة مفتاحية..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-outline-primary" type="submit">
                                    <i class="fas fa-arrow-left"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- الفئات -->
                        <div class="filter-group">
                            <h6 class="mb-3"><i class="fas fa-tags me-2"></i> الفئات</h6>
                            <div class="category-list">
                                <?php foreach ($categories as $cat): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="category" 
                                           id="cat_<?php echo $cat['id']; ?>" 
                                           value="<?php echo $cat['id']; ?>"
                                           <?php echo $category_id == $cat['id'] ? 'checked' : ''; ?>
                                           onchange="this.form.submit()">
                                    <label class="form-check-label d-flex justify-content-between w-100" for="cat_<?php echo $cat['id']; ?>">
                                        <span>
                                            <?php if (!empty($cat['icon'])): ?>
                                            <i class="fas fa-<?php echo htmlspecialchars($cat['icon']); ?> me-2"></i>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </span>
                                        <span class="badge bg-light text-dark"><?php echo $cat['count']; ?></span>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- المدن -->
                        <div class="filter-group">
                            <h6 class="mb-3"><i class="fas fa-city me-2"></i> المدن</h6>
                            <select class="form-select" name="city" onchange="this.form.submit()">
                                <option value="">جميع المدن</option>
                                <?php foreach ($cities as $city_item): ?>
                                <option value="<?php echo htmlspecialchars($city_item['city']); ?>"
                                    <?php echo $city == $city_item['city'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($city_item['city']); ?>
                                    <span class="text-muted">(<?php echo $city_item['count']; ?>)</span>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- نطاق السعر -->
                        <div class="filter-group">
                            <h6 class="mb-3"><i class="fas fa-money-bill-wave me-2"></i> نطاق السعر</h6>
                            <div class="price-filters">
                                <?php
                                $price_options = [
                                    'low' => ['اقتصادي', 'price-low'],
                                    'medium' => ['متوسط', 'price-medium'],
                                    'high' => ['مرتفع', 'price-high'],
                                    'luxury' => ['فاخر', 'price-luxury']
                                ];
                                ?>
                                <?php foreach ($price_options as $value => $label): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="price_range" 
                                           id="price_<?php echo $value; ?>" 
                                           value="<?php echo $value; ?>"
                                           <?php echo $price_range == $value ? 'checked' : ''; ?>
                                           onchange="this.form.submit()">
                                    <label class="form-check-label" for="price_<?php echo $value; ?>">
                                        <span class="price-badge <?php echo $label[1]; ?>"><?php echo $label[0]; ?></span>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- مستوى الصعوبة -->
                        <div class="filter-group">
                            <h6 class="mb-3"><i class="fas fa-hiking me-2"></i> مستوى الصعوبة</h6>
                            <div class="difficulty-filters">
                                <?php
                                $difficulty_options = [
                                    'easy' => ['سهل', 'difficulty-easy'],
                                    'moderate' => ['متوسط', 'difficulty-moderate'],
                                    'difficult' => ['صعب', 'difficulty-difficult']
                                ];
                                ?>
                                <?php foreach ($difficulty_options as $value => $label): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="difficulty" 
                                           id="diff_<?php echo $value; ?>" 
                                           value="<?php echo $value; ?>"
                                           <?php echo $difficulty == $value ? 'checked' : ''; ?>
                                           onchange="this.form.submit()">
                                    <label class="form-check-label" for="diff_<?php echo $value; ?>">
                                        <span class="difficulty-badge <?php echo $label[1]; ?>"><?php echo $label[0]; ?></span>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- التفضيلات -->
                        <div class="filter-group">
                            <h6 class="mb-3"><i class="fas fa-star me-2"></i> التفضيلات</h6>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       name="featured" 
                                       id="featured" 
                                       value="1"
                                       <?php echo $featured ? 'checked' : ''; ?>
                                       onchange="this.form.submit()">
                                <label class="form-check-label" for="featured">
                                    <i class="fas fa-crown text-warning me-2"></i> الوجهات المميزة فقط
                                </label>
                            </div>
                        </div>
                        
                        <!-- الترتيب -->
                        <div class="filter-group">
                            <h6 class="mb-3"><i class="fas fa-sort me-2"></i> الترتيب حسب</h6>
                            <select class="form-select" name="sort_by" onchange="this.form.submit()">
                                <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>الأحدث</option>
                                <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>الأعلى تقييماً</option>
                                <option value="views" <?php echo $sort_by == 'views' ? 'selected' : ''; ?>>الأكثر مشاهدة</option>
                                <option value="name_asc" <?php echo $sort_by == 'name_asc' ? 'selected' : ''; ?>>الاسم (أ-ي)</option>
                                <option value="name_desc" <?php echo $sort_by == 'name_desc' ? 'selected' : ''; ?>>الاسم (ي-أ)</option>
                                <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>>السعر (منخفض إلى مرتفع)</option>
                                <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>>السعر (مرتفع إلى منخفض)</option>
                            </select>
                        </div>
                        
                        <!-- الأزرار -->
                        <div class="filter-group">
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-gradient">
                                    <i class="fas fa-filter me-2"></i> تطبيق التصفيات
                                </button>
                                <a href="index.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-redo me-2"></i> إعادة تعيين
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- قائمة الوجهات -->
            <div class="col-lg-9">
                <!-- العناوين والأزرار -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold text-dark">جميع الوجهات</h2>
                        <p class="text-muted mb-0">
                            عرض <?php echo count($destinations); ?> من <?php echo number_format($total_items); ?> وجهة
                            <?php if ($search): ?>
                            لـ "<?php echo htmlspecialchars($search); ?>"
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <!-- أزرار العرض -->
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-primary active" id="grid-view">
                            <i class="fas fa-th-large"></i>
                        </button>
                        <button type="button" class="btn btn-outline-primary" id="list-view">
                            <i class="fas fa-list"></i>
                        </button>
                        <?php if (isAdmin()): ?>
                        <a href="<?php echo SITE_URL; ?>/admin/destinations.php?action=create" 
                           class="btn btn-success ms-2">
                            <i class="fas fa-plus-circle me-2"></i> إضافة وجهة
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (empty($destinations)): ?>
                <!-- حالة عدم وجود نتائج -->
                <div class="card shadow border-0">
                    <div class="card-body text-center py-5">
                        <div class="mb-4">
                            <i class="fas fa-compass fa-4x text-muted"></i>
                        </div>
                        <h3 class="text-dark mb-3">لا توجد وجهات مطابقة</h3>
                        <p class="text-muted mb-4">لم نتمكن من العثور على وجهات تطابق بحثك.</p>
                        <div class="d-flex justify-content-center gap-2">
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-globe-americas me-2"></i> استكشف جميع الوجهات
                            </a>
                            <button class="btn btn-outline-secondary" onclick="clearFilters()">
                                <i class="fas fa-times me-2"></i> مسح جميع الفلاتر
                            </button>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                
                <!-- عرض الوجهات -->
                <div class="row" id="destinations-grid">
                    <?php foreach ($destinations as $destination): 
                        $avg_rating = $destination['avg_rating'] ? round($destination['avg_rating'], 1) : 0;
                        $review_count = $destination['review_count'] ?: 0;
                    ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="destination-card h-100">
                            <!-- الصورة -->
                            <div class="position-relative overflow-hidden">
                                <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                     loading="lazy">
                                
                                <!-- علامات -->
                                <div class="position-absolute top-0 start-0 p-3">
                                    <?php if ($destination['is_featured']): ?>
                                    <span class="badge bg-warning shadow-sm">
                                        <i class="fas fa-crown me-1"></i> مميز
                                    </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="position-absolute bottom-0 end-0 p-3">
                                    <span class="badge bg-dark bg-opacity-75">
                                        <i class="fas fa-tag me-1"></i>
                                        <?php echo htmlspecialchars($destination['category_name']); ?>
                                    </span>
                                </div>
                                
                                <!-- الإجراءات السريعة -->
                                <div class="position-absolute top-0 end-0 p-3">
                                    <?php if (isLoggedIn()): ?>
                                    <button class="btn btn-sm btn-light rounded-circle shadow-sm favorite-btn" 
                                            data-id="<?php echo $destination['id']; ?>"
                                            onclick="toggleFavorite(<?php echo $destination['id']; ?>)">
                                        <i class="far fa-heart"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- محتوى البطاقة -->
                            <div class="card-body p-4">
                                <!-- العنوان والتقييم -->
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="card-title fw-bold mb-0">
                                        <a href="single.php?id=<?php echo $destination['id']; ?>" 
                                           class="text-dark text-decoration-none">
                                            <?php echo htmlspecialchars($destination['title']); ?>
                                        </a>
                                    </h5>
                                    
                                    <?php if ($review_count > 0): ?>
                                    <div class="rating-info text-end">
                                        <div class="rating-stars">
                                            <?php
                                            $full_stars = floor($avg_rating);
                                            $half_star = ($avg_rating - $full_stars) >= 0.5;
                                            $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                                            
                                            // النجوم الكاملة
                                            for ($i = 0; $i < $full_stars; $i++): ?>
                                            <i class="fas fa-star"></i>
                                            <?php endfor; ?>
                                            
                                            <!-- نصف نجمة -->
                                            <?php if ($half_star): ?>
                                            <i class="fas fa-star-half-alt"></i>
                                            <?php endif; ?>
                                            
                                            <!-- نجوم فارغة -->
                                            <?php for ($i = 0; $i < $empty_stars; $i++): ?>
                                            <i class="far fa-star"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <small class="text-muted">(<?php echo $review_count; ?>)</small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- الموقع -->
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                    <span class="text-muted">
                                        <?php echo htmlspecialchars($destination['city'] . '، ' . $destination['country']); ?>
                                    </span>
                                </div>
                                
                                <!-- الوصف -->
                                <p class="card-text text-muted small mb-4">
                                    <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 120)); ?>...
                                </p>
                                
                                <!-- معلومات إضافية -->
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="d-flex gap-2">
                                        <?php if ($destination['price_range']): ?>
                                        <?php
                                        $price_classes = [
                                            'low' => 'price-low',
                                            'medium' => 'price-medium',
                                            'high' => 'price-high',
                                            'luxury' => 'price-luxury'
                                        ];
                                        $price_labels = [
                                            'low' => 'اقتصادي',
                                            'medium' => 'متوسط',
                                            'high' => 'مرتفع',
                                            'luxury' => 'فاخر'
                                        ];
                                        ?>
                                        <span class="price-badge <?php echo $price_classes[$destination['price_range']] ?? ''; ?>">
                                            <?php echo $price_labels[$destination['price_range']] ?? $destination['price_range']; ?>
                                        </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($destination['difficulty_level']): ?>
                                        <?php
                                        $diff_classes = [
                                            'easy' => 'difficulty-easy',
                                            'moderate' => 'difficulty-moderate',
                                            'difficult' => 'difficulty-difficult'
                                        ];
                                        $diff_labels = [
                                            'easy' => 'سهل',
                                            'moderate' => 'متوسط',
                                            'difficult' => 'صعب'
                                        ];
                                        ?>
                                        <span class="difficulty-badge <?php echo $diff_classes[$destination['difficulty_level']] ?? ''; ?>">
                                            <?php echo $diff_labels[$destination['difficulty_level']] ?? $destination['difficulty_level']; ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="text-muted">
                                        <i class="fas fa-eye me-1"></i>
                                        <?php echo number_format($destination['views']); ?>
                                    </div>
                                </div>
                                
                                <!-- الأزرار -->
                                <div class="d-flex justify-content-between">
                                    <a href="single.php?id=<?php echo $destination['id']; ?>" 
                                       class="btn btn-primary">
                                        <i class="fas fa-eye me-2"></i> تفاصيل
                                    </a>
                                    
                                    <?php if (!empty($destination['avg_price'])): ?>
                                    <span class="btn btn-outline-success">
                                        <i class="fas fa-tag me-2"></i>
                                        <?php echo number_format($destination['avg_price']); ?> ر.س
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- الترقيم -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="ترقيم الصفحات" class="mt-5">
                    <ul class="pagination pagination-custom justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo createPaginationLink($page - 1); ?>">
                                <i class="fas fa-chevron-right"></i> السابق
                            </a>
                        </li>
                        
                        <?php
                        // عرض 5 صفحات فقط حول الصفحة الحالية
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="' . createPaginationLink(1) . '">1</a></li>';
                            if ($start_page > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo createPaginationLink($i); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            echo '<li class="page-item"><a class="page-link" href="' . createPaginationLink($total_pages) . '">' . $total_pages . '</a></li>';
                        }
                        ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo createPaginationLink($page + 1); ?>">
                                التالي <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- الفوتر -->
    <?php require_once '../includes/footer.php'; ?>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    
    <script>
    // تفعيل اختيار العرض الشبكي/القائم
    document.getElementById('grid-view').addEventListener('click', function() {
        this.classList.add('active');
        document.getElementById('list-view').classList.remove('active');
        document.getElementById('destinations-grid').classList.remove('list-view');
    });
    
    document.getElementById('list-view').addEventListener('click', function() {
        this.classList.add('active');
        document.getElementById('grid-view').classList.remove('active');
        document.getElementById('destinations-grid').classList.add('list-view');
    });
    
    // مسح الفلاتر
    function clearFilters() {
        window.location.href = 'index.php';
    }
    
    // إزالة فلتر معين
    function removeFilter(filterName) {
        const url = new URL(window.location.href);
        url.searchParams.delete(filterName);
        window.location.href = url.toString();
    }
    
    // تفعيل/تعطيل المفضلة
    async function toggleFavorite(destinationId) {
        try {
            const response = await fetch('../api/favorites.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'toggle',
                    destination_id: destinationId,
                    csrf_token: '<?php echo generateCSRFToken(); ?>'
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                const btn = document.querySelector(`.favorite-btn[data-id="${destinationId}"]`);
                if (result.is_favorite) {
                    btn.innerHTML = '<i class="fas fa-heart text-danger"></i>';
                    showToast('تمت الإضافة إلى المفضلة', 'success');
                } else {
                    btn.innerHTML = '<i class="far fa-heart"></i>';
                    showToast('تمت الإزالة من المفضلة', 'warning');
                }
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('حدث خطأ، يرجى المحاولة مرة أخرى', 'error');
        }
    }
    
    // إظهار التنبيهات
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} border-0`;
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        
        const container = document.createElement('div');
        container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        container.appendChild(toast);
        document.body.appendChild(container);
        
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
        
        toast.addEventListener('hidden.bs.toast', function () {
            container.remove();
        });
    }
    
    // التمرير اللانهائي (اختياري)
    let isLoading = false;
    let currentPage = <?php echo $page; ?>;
    let totalPages = <?php echo $total_pages; ?>;
    
    window.addEventListener('scroll', function() {
        if (isLoading || currentPage >= totalPages) return;
        
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const scrollHeight = document.documentElement.scrollHeight;
        const clientHeight = document.documentElement.clientHeight;
        
        if (scrollTop + clientHeight >= scrollHeight - 100) {
            loadMoreDestinations();
        }
    });
    
    async function loadMoreDestinations() {
        isLoading = true;
        
        const loader = document.createElement('div');
        loader.className = 'loader';
        document.getElementById('destinations-grid').appendChild(loader);
        
        try {
            const response = await fetch(`index.php?page=${currentPage + 1}&ajax=1`);
            const html = await response.text();
            
            loader.remove();
            
            // إزالة الصفوف القديمة وإضافة الجديدة
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = html;
            const newDestinations = tempDiv.querySelector('#destinations-grid');
            
            if (newDestinations) {
                document.getElementById('destinations-grid').innerHTML += newDestinations.innerHTML;
                currentPage++;
            }
        } catch (error) {
            console.error('Error loading more destinations:', error);
            loader.remove();
        }
        
        isLoading = false;
    }
    
    // تفعيل الأدوات عند تحميل الصفحة
    document.addEventListener('DOMContentLoaded', function() {
        // تفعيل tooltips من Bootstrap
        const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        tooltips.forEach(tooltip => new bootstrap.Tooltip(tooltip));
        
        // تفعيل popovers
        const popovers = document.querySelectorAll('[data-bs-toggle="popover"]');
        popovers.forEach(popover => new bootstrap.Popover(popover));
    });
    </script>
</body>
</html>