<?php
$page_title = 'مقالات الفئة';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$category_id = intval($_GET['id'] ?? 0);
if (!$category_id) {
    setAlert('error', 'معرف الفئة غير صالح');
    header('Location: index.php');
    exit;
}

// معاملات البحث والتصفية
$page = max(1, intval($_GET['page'] ?? 1));
$search = sanitize($_GET['search'] ?? '');
$sort_by = sanitize($_GET['sort_by'] ?? 'newest');

// العناصر في كل صفحة
$items_per_page = 12;

try {
    $db = getDB();
    
    // جلب معلومات الفئة
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ? AND is_active = 1");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        setAlert('error', 'الفئة غير موجودة أو غير نشطة');
        header('Location: index.php');
        exit;
    }
    
    $page_title = 'مقالات ' . $category['name'];
    
    // بناء الاستعلام
    $conditions = ["a.is_published = 1", "a.category_id = ?"];
    $params = [$category_id];
    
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
                     u.avatar as author_avatar
              FROM articles a 
              LEFT JOIN users u ON a.author_id = u.id 
              $where_clause 
              ORDER BY $order_by 
              LIMIT ? OFFSET ?";
    
    $stmt = $db->prepare($query);
    $final_params = array_merge($params, [$items_per_page, $offset]);
    $stmt->execute($final_params);
    $articles = $stmt->fetchAll();
    
    // جلب الفئات الأخرى
    $other_categories = $db->query("
        SELECT c.*, COUNT(a.id) as articles_count 
        FROM categories c 
        LEFT JOIN articles a ON c.id = a.category_id AND a.is_published = 1 
        WHERE c.is_active = 1 AND c.id != $category_id
        GROUP BY c.id 
        ORDER BY articles_count DESC 
        LIMIT 6
    ")->fetchAll();
    
    // جلب المقالات المميزة في هذه الفئة
    $featured_articles = $db->prepare("
        SELECT a.*, u.name as author_name 
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        WHERE a.category_id = ? AND a.is_published = 1 AND a.is_featured = 1 
        ORDER BY a.created_at DESC 
        LIMIT 3
    ");
    $featured_articles->execute([$category_id]);
    $featured_articles = $featured_articles->fetchAll();
    
    // جلب إحصائيات الفئة
    $category_stats = $db->prepare("
        SELECT 
            COUNT(*) as total_articles,
            SUM(a.views) as total_views,
            COUNT(DISTINCT a.author_id) as total_authors,
            MAX(a.created_at) as latest_article
        FROM articles a 
        WHERE a.category_id = ? AND a.is_published = 1
    ");
    $category_stats->execute([$category_id]);
    $stats = $category_stats->fetch();
    
} catch (PDOException $e) {
    error_log("Error loading category articles: " . $e->getMessage());

setAlert('error', 'حدث خطأ أثناء تحميل مقالات الفئة');
    header('Location: index.php');
    exit;
}
?>

<div class="row">
    <!-- معلومات الفئة -->
    <div class="col-12">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/">الرئيسية</a></li>
                                <li class="breadcrumb-item"><a href="index.php">المدونة</a></li>
                                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($category['name']); ?></li>
                            </ol>
                        </nav>
                        
                        <h1 class="page-title mb-3"><?php echo htmlspecialchars($category['name']); ?></h1>
                        
                        <?php if (!empty($category['description'])): ?>
                        <p class="lead"><?php echo nl2br(htmlspecialchars($category['description'])); ?></p>
                        <?php endif; ?>
                        
                        <!-- إحصائيات الفئة -->
                        <div class="d-flex flex-wrap gap-4 mt-4">
                            <div>
                                <span class="badge bg-primary fs-6"><?php echo $stats['total_articles'] ?? 0; ?> مقالة</span>
                            </div>
                            <div>
                                <span class="badge bg-success fs-6"><?php echo number_format($stats['total_views'] ?? 0); ?> قراءة</span>
                            </div>
                            <div>
                                <span class="badge bg-warning fs-6"><?php echo $stats['total_authors'] ?? 0; ?> كاتب</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 text-md-end">
                        <div class="display-1 text-muted opacity-25">
                            <i class="bi bi-tag"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- الشريط الجانبي -->
    <div class="col-lg-4 col-xl-3 mb-4">
        <div class="sticky-top" style="top: 80px;">
            <!-- البحث -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-search text-primary"></i> بحث في الفئة</h5>
                    <form method="GET" id="search-form">
                        <input type="hidden" name="id" value="<?php echo $category_id; ?>">
                        <div class="input-group">
                            <input type="text" 
                                   class="form-control" 
                                   name="search" 
                                   placeholder="ابحث في مقالات الفئة..."
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- خيارات التصفية -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-filter text-success"></i> ترتيب المقالات</h5>
                    <div class="list-group list-group-flush">
                        <a href="?id=<?php echo $category_id; ?>&sort_by=newest"

class="list-group-item list-group-item-action border-0 <?php echo $sort_by == 'newest' ? 'active' : ''; ?>">
                            <i class="bi bi-clock me-2"></i> الأحدث أولاً
                        </a>
                        <a href="?id=<?php echo $category_id; ?>&sort_by=title_asc" 
                           class="list-group-item list-group-item-action border-0 <?php echo $sort_by == 'title_asc' ? 'active' : ''; ?>">
                            <i class="bi bi-sort-alpha-down me-2"></i> العنوان أ-ي
                        </a>
                        <a href="?id=<?php echo $category_id; ?>&sort_by=title_desc" 
                           class="list-group-item list-group-item-action border-0 <?php echo $sort_by == 'title_desc' ? 'active' : ''; ?>">
                            <i class="bi bi-sort-alpha-up-alt me-2"></i> العنوان ي-أ
                        </a>
                        <a href="?id=<?php echo $category_id; ?>&sort_by=views" 
                           class="list-group-item list-group-item-action border-0 <?php echo $sort_by == 'views' ? 'active' : ''; ?>">
                            <i class="bi bi-eye me-2"></i> الأكثر قراءة
                        </a>
                        <a href="?id=<?php echo $category_id; ?>&sort_by=featured" 
                           class="list-group-item list-group-item-action border-0 <?php echo $sort_by == 'featured' ? 'active' : ''; ?>">
                            <i class="bi bi-star me-2"></i> المقالات المميزة
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- المقالات المميزة -->
            <?php if (!empty($featured_articles)): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-star text-warning"></i> مميزة في هذه الفئة</h5>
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
            
            <!-- فئات أخرى -->
            <?php if (!empty($other_categories)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-tags text-danger"></i> فئات أخرى</h5>
                    <div class="list-group list-group-flush">
                        <?php foreach ($other_categories as $cat): ?>
                        <a href="category.php?id=<?php echo $cat['id']; ?>"

class="list-group-item list-group-item-action border-0 d-flex justify-content-between align-items-center">
                            <span><?php echo htmlspecialchars($cat['name']); ?></span>
                            <span class="badge bg-secondary rounded-pill"><?php echo $cat['articles_count']; ?></span>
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
        <!-- شريط الإجراءات -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="h4">مقالات الفئة</h2>
                <p class="text-muted mb-0">
                    <?php echo $total_items; ?> مقالة
                    <?php if ($search): ?>
                    لـ "<?php echo htmlspecialchars($search); ?>"
                    <?php endif; ?>
                </p>
            </div>
            
            <?php if (isAdmin()): ?>
            <div class="d-flex gap-2">
                <a href="../admin/categories.php?action=edit&id=<?php echo $category_id; ?>" 
                   class="btn btn-sm btn-outline-warning">
                    <i class="bi bi-pencil"></i> تعديل الفئة
                </a>
                <a href="../admin/articles.php?action=create&category=<?php echo $category_id; ?>" 
                   class="btn btn-sm btn-success">
                    <i class="bi bi-plus-circle"></i> إضافة مقال
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- قائمة المقالات -->
        <?php if (empty($articles)): ?>
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <i class="bi bi-journal-text fs-1 text-muted mb-3"></i>
                <h3>لا توجد مقالات في هذه الفئة</h3>
                <p class="text-muted mb-4">لم يتم نشر أي مقالات في هذه الفئة بعد.</p>
                <a href="index.php" class="btn btn-primary">استكشاف جميع الفئات</a>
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
                       href="?id=<?php echo $category_id; ?>&page=<?php echo $page - 1; ?>&<?php echo http_build_query($_GET); ?>">
                        <i class="bi bi-chevron-right"></i> السابق
                    </a>
                </li>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == 1 || $i == $total_pages  ($i >= $page - 2 && $i <= $page + 2)): ?>
                    <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                        <a class="page-link" href="?id=<?php echo $category_id; ?>&page=<?php echo $i; ?>&<?php echo http_build_query($_GET); ?>">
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
                       href="?id=<?php echo $category_id; ?>&page=<?php echo $page + 1; ?>&<?php echo http_build_query($_GET); ?>">
                        التالي <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
        <?php endif; ?>

<!-- معلومات الفئة التفصيلية -->
        <?php if (!empty($category['description'])): ?>
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-info-circle text-primary"></i> عن

فئة <?php echo htmlspecialchars($category['name']); ?></h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <?php echo nl2br(htmlspecialchars($category['description'])); ?>
                        
                        <?php if (!empty($stats['latest_article'])): ?>
                        <div class="mt-3">
                            <strong>آخر مقال:</strong> <?php echo arabicDate($stats['latest_article']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <div class="display-4 fw-bold"><?php echo $stats['total_articles'] ?? 0; ?></div>
                                <p class="mb-0">مقالة في هذه الفئة</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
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

.breadcrumb {
    background: transparent;
    padding: 0;
    margin-bottom: 1rem;
}

.breadcrumb-item + .breadcrumb-item::before {
    content: "›";
    float: left;
    padding-right: 0.5rem;
    color: #6c757d;
}
</style>

<?php require_once '../includes/footer.php';
