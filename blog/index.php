<?php
$page_title = 'المدونة';
require_once '../includes/header.php';
require_once '../includes/functions.php';

// معاملات البحث والتصفية
$page = max(1, intval($_GET['page'] ?? 1));
$category_id = intval($_GET['category'] ?? 0);
$author_id = intval($_GET['author'] ?? 0);
$search = sanitize($_GET['search'] ?? '');
$sort_by = sanitize($_GET['sort_by'] ?? 'newest');

// العناصر في كل صفحة
$items_per_page = 12;

// بناء الاستعلام
$conditions = ["a.is_published = 1"];
$params = [];

if ($category_id > 0) {
    $conditions[] = "a.category_id = ?";
    $params[] = $category_id;
}

if ($author_id > 0) {
    $conditions[] = "a.author_id = ?";
    $params[] = $author_id;
}

if (!empty($search)) {
    $conditions[] = "(a.title LIKE ? OR a.content LIKE ? OR a.excerpt LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// تحديد الترتيب
$order_by = "";
switch ($sort_by) {
    case 'title_asc':
        $order_by = "a.title ASC";
        break;
    case 'title_desc':
        $order_by = "a.title DESC";
        break;
    case 'views':
        $order_by = "a.views DESC";
        break;
    case 'featured':
        $order_by = "a.is_featured DESC, a.created_at DESC";
        break;
    default:
        $order_by = "a.created_at DESC";
}

try {
    $db = getDB();
    
    // جلب إجمالي عدد المقالات
    $count_stmt = $db->prepare("SELECT COUNT(*) as total FROM articles a $where_clause");
    $count_stmt->execute($params);
    $total_items = $count_stmt->fetch()['total'];
    
    // حساب عدد الصفحات
    $total_pages = ceil($total_items / $items_per_page);
    $offset = ($page - 1) * $items_per_page;
    
    // جلب المقالات
    $query = "SELECT a.*, 
                     u.name as author_name, 
                     u.avatar as author_avatar,
                     c.name as category_name
              FROM articles a 
              LEFT JOIN users u ON a.author_id = u.id 
              LEFT JOIN categories c ON a.category_id = c.id 
              $where_clause 
              ORDER BY $order_by 
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $final_params = array_merge($params, [$items_per_page, $offset]);
    $stmt->execute($final_params);
    $articles = $stmt->fetchAll();
    
    // جلب الفئات
    $categories = $db->query("
        SELECT c.*, COUNT(a.id) as articles_count 
        FROM categories c 
        LEFT JOIN articles a ON c.id = a.category_id AND a.is_published = 1 
        WHERE c.is_active = 1 
        GROUP BY c.id 
        ORDER BY c.name
    ")->fetchAll();
    
    // جلب المؤلفين
    $authors = $db->query("
        SELECT u.id, u.name, u.avatar, COUNT(a.id) as articles_count 
        FROM users u 
        LEFT JOIN articles a ON u.id = a.author_id AND a.is_published = 1 
        WHERE u.is_active = 1 
        GROUP BY u.id 
        HAVING articles_count > 0 
        ORDER BY u.name
    ")->fetchAll();
    
    // جلب المقالات المميزة
    $featured_articles = $db->query("
        SELECT a.*, u.name as author_name 
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        WHERE a.is_published = 1 AND a.is_featured = 1 
        ORDER BY a.created_at DESC 
        LIMIT 3
    ")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading blog articles: " . $e->getMessage());
    $articles = [];
    $total_items = 0;
    $total_pages = 1;
    $categories = $authors = $featured_articles = [];
}

?>

<style>
/* === تصميم المدونة المتميز === */
:root {
    --primary: #4F46E5;
    --primary-light: #818CF8;
    --primary-dark: #4338CA;
    --secondary: #EC4899;
    --accent: #10B981;
    --dark: #1F2937;
    --light: #F9FAFB;
    --gray-100: #F3F4F6;
    --gray-200: #E5E7EB;
    --gray-300: #D1D5DB;
    --gray-600: #4B5563;
    --gradient-primary: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%);
    --gradient-secondary: linear-gradient(135deg, #EC4899 0%, #8B5CF6 100%);
    --gradient-dark: linear-gradient(135deg, #1F2937 0%, #111827 100%);
    --shadow-sm: 0 2px 8px rgba(0,0,0,0.05);
    --shadow-md: 0 4px 16px rgba(0,0,0,0.08);
    --shadow-lg: 0 8px 32px rgba(0,0,0,0.12);
    --shadow-xl: 0 16px 48px rgba(0,0,0,0.15);
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 20px;
    --radius-full: 9999px;
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* === تصميم عام === */
body {
    font-family: 'Cairo', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%);
    color: var(--dark);
    line-height: 1.7;
}

.page-title {
    font-size: 2.5rem;
    font-weight: 800;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-bottom: 0.5rem;
    position: relative;
    display: inline-block;
}

.page-title::after {
    content: '';
    position: absolute;
    bottom: -12px;
    right: 0;
    width: 80px;
    height: 4px;
    background: var(--gradient-primary);
    border-radius: var(--radius-full);
}

/* === الشريط الجانبي المتميز === */
.sidebar-card {
    background: white;
    border-radius: var(--radius-xl);
    border: none;
    box-shadow: var(--shadow-md);
    overflow: hidden;
    margin-bottom: 24px;
    transition: var(--transition);
    position: relative;
}

.sidebar-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}

.sidebar-card::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 4px;
    height: 100%;
    background: var(--gradient-primary);
}

.sidebar-card .card-header {
    background: transparent;
    border: none;
    padding: 24px 24px 8px;
}

.sidebar-card .card-body {
    padding: 16px 24px 24px;
}

.sidebar-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
}

.sidebar-title i {
    color: var(--primary);
    font-size: 1.2rem;
}

/* === تصاميم القوائم === */
.sidebar-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-item {
    border-radius: var(--radius-md);
    margin-bottom: 8px;
    transition: var(--transition);
}

.sidebar-item:hover {
    background: var(--gray-100);
    transform: translateX(-4px);
}

.sidebar-item.active {
    background: var(--gradient-primary);
    color: white;
}

.sidebar-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    color: var(--dark);
    text-decoration: none;
    border-radius: var(--radius-md);
    transition: var(--transition);
}

.sidebar-item.active .sidebar-link {
    color: white;
}

.sidebar-link:hover {
    color: var(--primary);
}

.sidebar-item.active .sidebar-link:hover {
    color: white;
    background: rgba(255,255,255,0.1);
}

.sidebar-badge {
    background: rgba(79, 70, 229, 0.1);
    color: var(--primary);
    padding: 4px 10px;
    border-radius: var(--radius-full);
    font-size: 0.8rem;
    font-weight: 600;
    min-width: 32px;
    text-align: center;
}

.sidebar-item.active .sidebar-badge {
    background: rgba(255,255,255,0.2);
    color: white;
}

/* === تصاميم البحث === */
.search-form {
    position: relative;
}

.search-input {
    height: 52px;
    border-radius: var(--radius-full);
    border: 2px solid var(--gray-200);
    padding-right: 56px;
    padding-left: 20px;
    font-size: 0.95rem;
    transition: var(--transition);
    background: white;
}

.search-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    outline: none;
}

.search-btn {
    position: absolute;
    left: 6px;
    top: 6px;
    height: 40px;
    width: 40px;
    border-radius: var(--radius-full);
    background: var(--gradient-primary);
    border: none;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
}

.search-btn:hover {
    transform: scale(1.05);
    box-shadow: var(--shadow-md);
}

/* === تصاميم الكروت === */
.article-card {
    background: white;
    border-radius: var(--radius-xl);
    border: none;
    overflow: hidden;
    box-shadow: var(--shadow-md);
    transition: var(--transition);
    height: 100%;
    position: relative;
}

.article-card::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 100%;
    height: 100%;
    background: var(--gradient-primary);
    opacity: 0;
    transition: var(--transition);
    z-index: 1;
}

.article-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-xl);
}

.article-card:hover::before {
    opacity: 0.02;
}

.card-image-container {
    position: relative;
    height: 240px;
    overflow: hidden;
}

.card-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.8s var(--transition);
}

.article-card:hover .card-image {
    transform: scale(1.08);
}

.card-badge {
    position: absolute;
    top: 16px;
    right: 16px;
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(10px);
    padding: 6px 14px;
    border-radius: var(--radius-full);
    font-weight: 600;
    font-size: 0.85rem;
    color: var(--dark);
    box-shadow: var(--shadow-sm);
    z-index: 2;
}

.featured-badge {
    position: absolute;
    top: 16px;
    left: 16px;
    background: var(--gradient-secondary);
    color: white;
    padding: 6px 14px;
    border-radius: var(--radius-full);
    font-weight: 600;
    font-size: 0.85rem;
    z-index: 2;
}

.card-content {
    padding: 24px;
    position: relative;
    z-index: 2;
}

.card-title {
    font-size: 1.25rem;
    font-weight: 700;
    line-height: 1.4;
    margin-bottom: 12px;
    color: var(--dark);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.card-title a {
    color: inherit;
    text-decoration: none;
    transition: var(--transition);
}

.card-title a:hover {
    color: var(--primary);
}

.card-excerpt {
    color: var(--gray-600);
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 20px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.card-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-top: 16px;
    border-top: 1px solid var(--gray-200);
}

.author-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.author-avatar {
    width: 36px;
    height: 36px;
    border-radius: var(--radius-full);
    object-fit: cover;
    border: 2px solid var(--gray-200);
}

.author-name {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--dark);
}

.card-stats {
    display: flex;
    align-items: center;
    gap: 16px;
    color: var(--gray-600);
    font-size: 0.85rem;
}

.card-stats i {
    margin-left: 4px;
}

.read-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 24px;
    background: var(--gradient-primary);
    color: white;
    border: none;
    border-radius: var(--radius-full);
    font-weight: 600;
    text-decoration: none;
    transition: var(--transition);
    width: 100%;
}

.read-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
    color: white;
}

/* === التصفية والترتيب === */
.filter-bar {
    background: white;
    border-radius: var(--radius-xl);
    padding: 20px;
    box-shadow: var(--shadow-md);
    margin-bottom: 30px;
}

.sort-select {
    height: 44px;
    border-radius: var(--radius-full);
    border: 2px solid var(--gray-200);
    padding: 0 20px;
    font-size: 0.95rem;
    transition: var(--transition);
    background: white;
}

.sort-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    outline: none;
}

.reset-btn {
    height: 44px;
    padding: 0 24px;
    border-radius: var(--radius-full);
    border: 2px solid var(--gray-300);
    background: white;
    color: var(--gray-600);
    font-weight: 600;
    transition: var(--transition);
}

.reset-btn:hover {
    border-color: var(--primary);
    color: var(--primary);
    transform: translateY(-2px);
}

/* === الإحصائيات === */
.stats-card {
    background: white;
    border-radius: var(--radius-xl);
    padding: 30px;
    box-shadow: var(--shadow-md);
    margin-top: 40px;
}

.stats-title {
    font-size: 1.25rem;
    font-weight: 700;
    margin-bottom: 25px;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.stats-title i {
    color: var(--primary);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 20px;
}

.stat-box {
    text-align: center;
    padding: 20px;
    background: var(--gray-100);
    border-radius: var(--radius-lg);
    transition: var(--transition);
}

.stat-box:hover {
    transform: translateY(-4px);
    background: white;
    box-shadow: var(--shadow-md);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    line-height: 1;
    margin-bottom: 8px;
}

.stat-number.primary { color: var(--primary); }
.stat-number.warning { color: var(--secondary); }
.stat-number.success { color: var(--accent); }
.stat-number.info { color: #3B82F6; }

.stat-label {
    color: var(--gray-600);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* === الترقيم === */
.pagination {
    margin-top: 50px;
    justify-content: center;
}

.page-item {
    margin: 0 4px;
}

.page-link {
    height: 44px;
    min-width: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius-md) !important;
    border: 2px solid var(--gray-200);
    color: var(--dark);
    font-weight: 600;
    transition: var(--transition);
}

.page-link:hover {
    border-color: var(--primary);
    color: var(--primary);
    background: white;
    transform: translateY(-2px);
}

.page-item.active .page-link {
    background: var(--gradient-primary);
    border-color: var(--primary);
    color: white;
}

.page-item.disabled .page-link {
    opacity: 0.5;
    cursor: not-allowed;
}

/* === حالات خاصة === */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: var(--radius-xl);
    box-shadow: var(--shadow-md);
}

.empty-state-icon {
    font-size: 4rem;
    color: var(--gray-300);
    margin-bottom: 20px;
}

.empty-state h3 {
    color: var(--dark);
    margin-bottom: 10px;
    font-weight: 700;
}

.empty-state p {
    color: var(--gray-600);
    margin-bottom: 30px;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

/* === متجاوب === */
@media (max-width: 768px) {
    .page-title {
        font-size: 2rem;
    }
    
    .card-image-container {
        height: 200px;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .stat-number {
        font-size: 2rem;
    }
}

@media (max-width: 576px) {
    .card-meta {
        flex-direction: column;
        gap: 12px;
        align-items: flex-start;
    }
    
    .card-stats {
        width: 100%;
        justify-content: flex-start;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="container py-5">
    <div class="row">
        <!-- الشريط الجانبي المتميز -->
        <div class="col-lg-4 col-xl-3 mb-5">
            <div class="sticky-top" style="top: 100px;">
                
                <!-- بطاقة البحث -->
                <div class="sidebar-card">
                    <div class="card-header">
                        <div class="sidebar-title">
                            <i class="fas fa-search"></i>
                            بحث في المدونة
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="GET" id="search-form" class="search-form">
                            <input type="text" 
                                   class="form-control search-input" 
                                   name="search" 
                                   placeholder="اكتب للبحث..."
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   aria-label="ابحث في المدونة">
                            <button type="submit" class="search-btn">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- بطاقة الفئات -->
                <div class="sidebar-card">
                    <div class="card-header">
                        <div class="sidebar-title">
                            <i class="fas fa-tags"></i>
                            التصنيفات
                        </div>
                    </div>
                    <div class="card-body">
                        <ul class="sidebar-list">
                            <li class="sidebar-item <?php echo !$category_id ? 'active' : ''; ?>">
                                <a href="index.php" class="sidebar-link">
                                    <span>جميع المقالات</span>
                                    <span class="sidebar-badge"><?php echo $total_items; ?></span>
                                </a>
                            </li>
                            <?php foreach ($categories as $cat): ?>
                            <li class="sidebar-item <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                                <a href="index.php?category=<?php echo $cat['id']; ?>" class="sidebar-link">
                                    <span><?php echo htmlspecialchars($cat['name']); ?></span>
                                    <span class="sidebar-badge"><?php echo $cat['articles_count']; ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                
                <!-- بطاقة المؤلفين -->
                <?php if (!empty($authors)): ?>
                <div class="sidebar-card">
                    <div class="card-header">
                        <div class="sidebar-title">
                            <i class="fas fa-users"></i>
                            المؤلفون
                        </div>
                    </div>
                    <div class="card-body">
                        <ul class="sidebar-list">
                            <?php foreach ($authors as $author): ?>
                            <li class="sidebar-item <?php echo $author_id == $author['id'] ? 'active' : ''; ?>">
                                <a href="index.php?author=<?php echo $author['id']; ?>" class="sidebar-link">
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo htmlspecialchars($author['avatar']); ?>" 
                                             alt="<?php echo htmlspecialchars($author['name']); ?>"
                                             class="author-avatar me-2"
                                             width="32" height="32">
                                        <span><?php echo htmlspecialchars($author['name']); ?></span>
                                    </div>
                                    <span class="sidebar-badge"><?php echo $author['articles_count']; ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- بطاقة المقالات المميزة -->
                <?php if (!empty($featured_articles)): ?>
                <div class="sidebar-card">
                    <div class="card-header">
                        <div class="sidebar-title">
                            <i class="fas fa-star"></i>
                            مقالات مميزة
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="featured-list">
                            <?php foreach ($featured_articles as $article): ?>
                            <a href="single.php?id=<?php echo $article['id']; ?>" 
                               class="d-flex align-items-start mb-3 text-decoration-none">
                                <?php if ($article['featured_image']): ?>
                                <img src="<?php echo htmlspecialchars($article['featured_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($article['title']); ?>"
                                     class="rounded-3 me-3"
                                     style="width: 70px; height: 70px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 text-dark" style="font-size: 0.95rem; line-height: 1.4;">
                                        <?php echo htmlspecialchars(substr($article['title'], 0, 40)); ?>...
                                    </h6>
                                    <small class="text-muted">
                                        <?php echo arabicDate($article['created_at'], 'd/m/Y'); ?>
                                    </small>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
        
        <!-- المحتوى الرئيسي -->
        <div class="col-lg-8 col-xl-9">
            
            <!-- العنوان والإحصائيات -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-5">
                <div>
                    <h1 class="page-title mb-2">المدونة</h1>
                    <p class="text-muted mb-0" style="font-size: 1.1rem;">
                        <?php echo $total_items; ?> مقالة 
                        <?php if ($search): ?>
                        لـ "<span class="text-primary"><?php echo htmlspecialchars($search); ?></span>"
                        <?php elseif ($category_id && isset($categories[0])): ?>
                        في "<span class="text-primary"><?php echo htmlspecialchars($categories[0]['name']); ?></span>"
                        <?php elseif ($author_id && isset($authors[0])): ?>
                        بواسطة "<span class="text-primary"><?php echo htmlspecialchars($authors[0]['name']); ?></span>"
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if (isAdmin()): ?>
                <a href="../admin/articles.php?action=create" class="btn btn-primary btn-lg mt-3 mt-md-0" style="background: var(--gradient-primary); border: none;">
                    <i class="fas fa-plus-circle me-2"></i> إضافة مقال جديد
                </a>
                <?php endif; ?>
            </div>
            
            <!-- شريط التصفية -->
            <div class="filter-bar mb-5">
                <div class="row g-3 align-items-center">
                    <div class="col-md   -6 col-lg-5">
                        <select class="form-select sort-select" id="sort_by" name="sort_by" onchange="updateSort()" aria-label="ترتيب المقالات">
                            <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>الأحدث أولاً</option>
                            <option value="title_asc" <?php echo $sort_by == 'title_asc' ? 'selected' : ''; ?>>الاسم من أ إلى ي</option>
                            <option value="title_desc" <?php echo $sort_by == 'title_desc' ? 'selected' : ''; ?>>الاسم من ي إلى أ</option>
                            <option value="views" <?php echo $sort_by == 'views' ? 'selected' : ''; ?>>الأكثر قراءة</option>
                            <option value="featured" <?php echo $sort_by == 'featured' ? 'selected' : ''; ?>>المميزة أولاً</option>
                        </select>
                    </div>
                    
                    <?php if ($search || $category_id || $author_id): ?>
                    <div class="col-md-6 col-lg-4 text-md-end">
                        <a href="index.php" class="btn reset-btn">
                            <i class="fas fa-times-circle me-2"></i> إعادة التعيين
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- قائمة المقالات -->
            <?php if (empty($articles)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-newspaper"></i>
                </div>
                <h3>لم يتم العثور على مقالات</h3>
                <p>عذراً، لم نجد أي مقالات تطابق معايير البحث الخاصة بك. حاول البحث بكلمات أخرى أو استعرض جميع المقالات.</p>
                <a href="index.php" class="btn btn-primary btn-lg" style="background: var(--gradient-primary); border: none;">
                    <i class="fas fa-list me-2"></i> عرض جميع المقالات
                </a>
            </div>
            <?php else: ?>
            <div class="row g-4">
                <?php foreach ($articles as $article): ?>
                <div class="col-md-6 col-xl-4">
                    <article class="article-card">
                        
                        <!-- صورة المقال -->
                        <?php if ($article['featured_image']): ?>
                        <div class="card-image-container">
                            <img src="<?php echo htmlspecialchars($article['featured_image']); ?>" 
                                 class="card-image"
                                 alt="<?php echo htmlspecialchars($article['title']); ?>"
                                 loading="lazy">
                            
                            <?php if ($article['is_featured']): ?>
                            <div class="featured-badge">
                                <i class="fas fa-star me-1"></i> مميز
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($article['category_name']): ?>
                            <a href="index.php?category=<?php echo $article['category_id']; ?>" 
                               class="card-badge">
                                <?php echo htmlspecialchars($article['category_name']); ?>
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <!-- محتوى المقال -->
                        <div class="card-content">
                            <h3 class="card-title">
                                <a href="single.php?id=<?php echo $article['id']; ?>">
                                    <?php echo htmlspecialchars(substr($article['title'], 0, 60)); ?>
                                    <?php if (strlen($article['title']) > 60): ?>...<?php endif; ?>
                                </a>
                            </h3>
                            
                            <p class="card-excerpt">
                                <?php 
                                $excerpt = $article['excerpt'] ?: strip_tags($article['content']);
                                echo htmlspecialchars(substr($excerpt, 0, 120));
                                if (strlen($excerpt) > 120): ?>...<?php endif; 
                                ?>
                            </p>
                            
                            <div class="card-meta">
                                <div class="author-info">
                                    <img src="<?php echo htmlspecialchars($article['author_avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($article['author_name']) . '&background=random'); ?>" 
                                         alt="<?php echo htmlspecialchars($article['author_name']); ?>"
                                         class="author-avatar"
                                         width="36" height="36">
                                    <span class="author-name"><?php echo htmlspecialchars($article['author_name']); ?></span>
                                </div>
                                
                                <div class="card-stats">
                                    <span class="views">
                                        <i class="fas fa-eye"></i> <?php echo number_format($article['views']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <a href="single.php?id=<?php echo $article['id']; ?>" class="read-btn">
                                <span>قراءة المقال</span>
                                <i class="fas fa-arrow-left"></i>
                            </a>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- الترقيم -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="ترقيم المقالات" class="mt-5">
                <ul class="pagination">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" 
                           href="<?php echo createPaginationLink($page - 1); ?>">
                            <i class="fas fa-chevron-right me-2"></i> السابق
                        </a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo createPaginationLink($i); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" 
                           href="<?php echo createPaginationLink($page + 1); ?>">
                            التالي <i class="fas fa-chevron-left ms-2"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
            
            <!-- إحصائيات المدونة -->
            <div class="stats-card">
                <h3 class="stats-title">
                    <i class="fas fa-chart-line"></i>
                    إحصائيات المدونة
                </h3>
                
                <div class="stats-grid">
                    <?php
                    try {
                        $stats = $db->query("
                            SELECT 
                                (SELECT COUNT(*) FROM articles WHERE is_published = 1) as total_articles,
                                (SELECT COUNT(*) FROM articles WHERE is_featured = 1 AND is_published = 1) as featured_articles,
                                (SELECT SUM(views) FROM articles WHERE is_published = 1) as total_views,
                                (SELECT COUNT(DISTINCT author_id) FROM articles WHERE is_published = 1) as total_authors
                        ")->fetch();
                    } catch (PDOException $e) {
                        $stats = ['total_articles' => 0, 'featured_articles' => 0, 'total_views' => 0, 'total_authors' => 0];
                    }
                    ?>
                    
                    <div class="stat-box">
                        <div class="stat-number primary"><?php echo number_format($stats['total_articles']); ?></div>
                        <div class="stat-label">مقالة</div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-number warning"><?php echo number_format($stats['featured_articles']); ?></div>
                        <div class="stat-label">مميزة</div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-number success"><?php echo number_format($stats['total_views']); ?></div>
                        <div class="stat-label">قراءة</div>
                    </div>
                    
                    <div class="stat-box">
                        <div class="stat-number info"><?php echo number_format($stats['total_authors']); ?></div>
                        <div class="stat-label">كاتب</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateSort() {
    const sortBy = document.getElementById('sort_by').value;
    const url = new URL(window.location.href);
    url.searchParams.set('sort_by', sortBy);
    window.location.href = url.toString();
}

// البحث التلقائي
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[name="search"]');
    let searchTimer = null;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            if (searchInput.value.length >= 3 || searchInput.value.length === 0) {
                document.getElementById('search-form').submit();
            }
        }, 500);
    });
    
    // تأثيرات الظهور للمقالات
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // تطبيق تأثيرات الظهور على المقالات
    document.querySelectorAll('.article-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(card);
    });
    
    // تأثيرات Hover للبطاقات
    document.querySelectorAll('.sidebar-card, .stat-box').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-4px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>