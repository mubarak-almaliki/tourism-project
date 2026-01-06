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

<div class="row">
    <!-- الشريط الجانبي -->
    <div class="col-lg-4 col-xl-3 mb-4">
        <div class="sticky-top" style="top: 80px;">
            <!-- البحث -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-search text-primary"></i> بحث في المدونة</h5>
                    <form method="GET" id="search-form">
                        <div class="input-group">
                            <input type="text" 
                                   class="form-control" 
                                   name="search" 
                                   placeholder="ابحث عن مقال..."
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- الفئات -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-tags text-success"></i> الفئات</h5>
                    <div class="list-group list-group-flush">
                        <a href="index.php" 
                           class="list-group-item list-group-item-action border-0 <?php echo !$category_id ? 'active' : ''; ?>">
                            جميع المقالات
                            <span class="badge bg-primary rounded-pill float-start">
                                <?php echo $total_items; ?>
                            </span>
                        </a>
                        <?php foreach ($categories as $cat): ?>
                        <a href="index.php?category=<?php echo $cat['id']; ?>" 
                           class="list-group-item list-group-item-action border-0 <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($cat['name']); ?>
                            <span class="badge bg-secondary rounded-pill float-start">
                                <?php echo $cat['articles_count']; ?>
                            </span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- المؤلفون -->
            <?php if (!empty($authors)): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-pencil text-warning"></i> المؤلفون</h5>
                    <div class="list-group list-group-flush">
                        <?php foreach ($authors as $author): ?>
                        <a href="index.php?author=<?php echo $author['id']; ?>" 
                           class="list-group-item list-group-item-action border-0 d-flex align-items-center <?php echo $author_id == $author['id'] ? 'active' : ''; ?>">
                            <img src="<?php echo htmlspecialchars($author['avatar']); ?>" 
                                 alt="<?php echo htmlspecialchars($author['name']); ?>"
                                 class="rounded-circle me-2"
                                 width="30" height="30">
                            <span class="flex-grow-1"><?php echo htmlspecialchars($author['name']); ?></span>
                            <span class="badge bg-secondary rounded-pill">
                                <?php echo $author['articles_count']; ?>
                            </span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

<!-- المقالات المميزة -->
            <?php if (!empty($featured_articles)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-star text-danger"></i> مميزة</h5>
                    <div class="list-group list-group-flush">
                        <?php foreach ($featured_articles as $article): ?>
                        <a href="single.php?id=<?php echo $article['id']; ?>" 
                           class="list-group-item list-group-item-action border-0">
                            <div class="d-flex align-items-start">
                                <?php if ($article['featured_image']): ?>
                                <img src="<?php echo htmlspecialchars($article['featured_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($article['title']); ?>"
                                     class="rounded-2 me-2"
                                     style="width: 60px; height: 60px; object-fit: cover;">
                                <?php endif; ?>
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars(substr($article['title'], 0, 40)); ?>...</h6>
                                    <small class="text-muted">
                                        <?php echo arabicDate($article['created_at'], 'd/m/Y'); ?>
                                    </small>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- المقالات الرئيسية -->
    <div class="col-lg-8 col-xl-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title">المدونة</h1>
                <p class="text-muted mb-0">
                    <?php echo $total_items; ?> مقالة
                    <?php if ($search): ?>
                    لـ "<?php echo htmlspecialchars($search); ?>"
                    <?php elseif ($category_id && isset($categories[0])): ?>
                    في "<?php echo htmlspecialchars($categories[0]['name']); ?>"
                    <?php elseif ($author_id && isset($authors[0])): ?>
                    بواسطة "<?php echo htmlspecialchars($authors[0]['name']); ?>"
                    <?php endif; ?>
                </p>
            </div>
            
            <?php if (isAdmin()): ?>
            <a href="../admin/articles.php?action=create" class="btn btn-success">
                <i class="bi bi-plus-circle"></i> إضافة مقال
            </a>
            <?php endif; ?>
        </div>
        
        <!-- خيارات التصفية -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body py-2">
                <div class="row g-2">
                    <div class="col-md-4">
                        <select class="form-select form-select-sm" id="sort_by" name="sort_by" onchange="updateSort()">
                            <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>الأحدث</option>
                            <option value="title_asc" <?php echo $sort_by == 'title_asc' ? 'selected' : ''; ?>>الاسم أ-ي</option>
                            <option value="title_desc" <?php echo $sort_by == 'title_desc' ? 'selected' : ''; ?>>الاسم ي-أ</option>
                            <option value="views" <?php echo $sort_by == 'views' ? 'selected' : ''; ?>>الأكثر قراءة</option>
                            <option value="featured" <?php echo $sort_by == 'featured' ? 'selected' : ''; ?>>المميزة أولاً</option>
                        </select>
                    </div>

<?php if ($search || $category_id || $author_id): ?>
                    <div class="col-md-8 text-end">
                        <a href="index.php" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle"></i> إعادة تعيين
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- قائمة المقالات -->
        <?php if (empty($articles)): ?>
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <i class="bi bi-journal-text fs-1 text-muted mb-3"></i>
                <h3>لا توجد مقالات</h3>
                <p class="text-muted mb-4">لم يتم العثور على مقالات مطابقة لبحثك.</p>
                <a href="index.php" class="btn btn-primary">عرض جميع المقالات</a>
            </div>
        </div>
        <?php else: ?>
        <div class="row">
            <?php foreach ($articles as $article): ?>
            <div class="col-lg-6 col-xl-4 mb-4">
                <div class="card article-card h-100 border-0 shadow-sm">
                    <?php if ($article['featured_image']): ?>
                    <div class="position-relative">
                        <img src="<?php echo htmlspecialchars($article['featured_image']); ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($article['title']); ?>"
                             style="height: 200px; object-fit: cover;">
                        
                        <?php if ($article['is_featured']): ?>
                        <span class="position-absolute top-0 start-0 m-2 badge bg-warning">
                            <i class="bi bi-star-fill"></i> مميز
                        </span>
                        <?php endif; ?>
                        
                        <?php if ($article['category_name']): ?>
                        <span class="position-absolute bottom-0 start-0 m-2">
                            <a href="index.php?category=<?php echo $article['category_id']; ?>" 
                               class="badge bg-primary text-decoration-none">
                                <?php echo htmlspecialchars($article['category_name']); ?>
                            </a>
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title">
                                <a href="single.php?id=<?php echo $article['id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars(substr($article['title'], 0, 60)); ?>
                                    <?php if (strlen($article['title']) > 60): ?>...<?php endif; ?>
                                </a>
                            </h5>
                            
                            <small class="text-muted">
                                <i class="bi bi-eye"></i> <?php echo number_format($article['views']); ?>
                            </small>
                        </div>
                        
                        <p class="card-text text-muted small mb-3">
                            <?php 
                            $excerpt = $article['excerpt'] ?: strip_tags($article['content']);
                            echo htmlspecialchars(substr($excerpt, 0, 120));
                            if (strlen($excerpt) > 120): ?>...<?php endif; 
                            ?>
                        </p>

<div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="d-flex align-items-center">
                                <img src="<?php echo htmlspecialchars($article['author_avatar'] ?? 'https://via.placeholder.com/30'); ?>" 
                                     alt="<?php echo htmlspecialchars($article['author_name']); ?>"
                                     class="rounded-circle me-2"
                                     width="30" height="30">
                                <small class="text-muted"><?php echo htmlspecialchars($article['author_name']); ?></small>
                            </div>
                            
                            <small class="text-muted">
                                <?php echo arabicDate($article['created_at'], 'd/m/Y'); ?>
                            </small>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-transparent border-0 pt-0">
                        <a href="single.php?id=<?php echo $article['id']; ?>" 
                           class="btn btn-sm btn-primary w-100">
                            <i class="bi bi-book"></i> اقرأ المقال
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- الترقيم -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="ترقيم المقالات" class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" 
                       href="<?php echo createPaginationLink($page - 1); ?>">
                        <i class="bi bi-chevron-right"></i> السابق
                    </a>
                </li>
                
                <?php for ($i = 1;  $i <= $total_pages; $i++): ?>
                    <?php if ($i == 1 || $i == $total_pages  ($i >= $page - 2 && $i <= $page + 2)): ?>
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
                        التالي <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
        
        <!-- إحصائيات المدونة -->
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-body">
                <h5 class="mb-3"><i class="bi bi-bar-chart text-info"></i> إحصائيات المدونة</h5>
                <div class="row text-center">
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
                    
                    <div class="col-md-3 col-6 mb-3">
                        <div class="display-6 fw-bold text-primary"><?php echo number_format($stats['total_articles']); ?></div>
                        <div class="text-muted small">مقالة</div>
                    </div>
                    
                    <div class="col-md-3 col-6 mb-3">
                        <div class="display-6 fw-bold text-warning"><?php echo number_format($stats['featured_articles']); ?></div>
                        <div class="text-muted small">مميزة</div>

</div>
                    
                    <div class="col-md-3 col-6 mb-3">
                        <div class="display-6 fw-bold text-success"><?php echo number_format($stats['total_views']); ?></div>
                        <div class="text-muted small">قراءة</div>
                    </div>
                    
                    <div class="col-md-3 col-6 mb-3">
                        <div class="display-6 fw-bold text-info"><?php echo number_format($stats['total_authors']); ?></div>
                        <div class="text-muted small">كاتب</div>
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
    const searchTimer = null;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        setTimeout(() => {
            if (searchInput.value.length >= 3 || searchInput.value.length === 0) {
                document.getElementById('search-form').submit();
            }
        }, 500);
    });
});
</script>

<style>
.article-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.article-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15) !important;
}

.article-card .card-img-top {
    border-top-left-radius: 10px;
    border-top-right-radius: 10px;
}

.card-title a:hover {
    color: #3498db !important;
}
</style>

<?php require_once '../includes/footer.php';
