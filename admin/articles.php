<?php
$page_title = 'إدارة المقالات';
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
            if ($action === 'create' || $action === 'edit') {
                $title = sanitize($_POST['title'] ?? '');
                $slug = createSlug($title);
                $content = sanitize($_POST['content'] ?? '', false);
                $excerpt = sanitize($_POST['excerpt'] ?? '');
                $category_id = intval($_POST['category_id'] ?? 0);
                $is_published = isset($_POST['is_published']) ? 1 : 0;
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                $meta_title = sanitize($_POST['meta_title'] ?? '');
                $meta_description = sanitize($_POST['meta_description'] ?? '');
                $tags = !empty($_POST['tags']) ? json_encode(explode(',', $_POST['tags'])) : null;
                $featured_image = sanitize($_POST['featured_image'] ?? '');
                
                // التحقق من البيانات
                if (empty($title) || strlen($title) < 5) {
                    $error_msg = 'العنوان يجب أن يكون 5 أحرف على الأقل';
                } elseif (empty($content) || strlen($content) < 50) {
                    $error_msg = 'المحتوى يجب أن يكون 50 حرفاً على الأقل';
                } else {
                    $user_id = $_SESSION['user_id'];
                    
                    if ($action === 'create') {
                        $stmt = $db->prepare("INSERT INTO articles (title, slug, content, excerpt, featured_image, author_id, category_id, tags, is_published, is_featured, meta_title, meta_description, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $published_at = $is_published ? date('Y-m-d H:i:s') : null;
                        $stmt->execute([$title, $slug, $content, $excerpt, $featured_image, $user_id, $category_id, $tags, $is_published, $is_featured, $meta_title, $meta_description, $published_at]);
                        
                        $success_msg = 'تم إنشاء المقال بنجاح';
                        $action = 'list';
                    } elseif ($action === 'edit' && $id > 0) {
                        $stmt = $db->prepare("UPDATE articles SET title = ?, slug = ?, content = ?, excerpt = ?, featured_image = ?, category_id = ?, tags = ?, is_published = ?, is_featured = ?, meta_title = ?, meta_description = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$title, $slug, $content, $excerpt, $featured_image, $category_id, $tags, $is_published, $is_featured, $meta_title, $meta_description, $id]);
                        
                        $success_msg = 'تم تحديث المقال بنجاح';
                        $action = 'list';
                    }
                }
            }
        }
    }
    
    if ($action === 'delete' && $id > 0) {
        $stmt = $db->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم حذف المقال بنجاح';
        $action = 'list';
    }
    
    if ($action === 'toggle_status' && $id > 0) {
        $stmt = $db->prepare("UPDATE articles SET is_published = NOT is_published, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم تغيير حالة المقال';
        $action = 'list';
    }
    
    if ($action === 'toggle_featured' && $id > 0) {
        $stmt = $db->prepare("UPDATE articles SET is_featured = NOT is_featured, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم تغيير حالة التميز';
        $action = 'list';
    }


} catch (PDOException $e) {
    error_log("Error in articles admin: " . $e->getMessage());
    $error_msg = 'حدث خطأ أثناء معالجة الطلب';
}

// جلب البيانات للعرض
try {
    if ($action === 'edit' && $id > 0) {
        $stmt = $db->prepare("SELECT * FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        $article = $stmt->fetch();
        
        if (!$article) {
            $error_msg = 'المقال غير موجود';
            $action = 'list';
        }
    }
    
    // جلب الفئات
    $categories = $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
    
    // جلب المقالات للقائمة
    if ($action === 'list') {
        $search = sanitize($_GET['search'] ?? '');
        $category_id = intval($_GET['category_id'] ?? 0);
        $status = sanitize($_GET['status'] ?? 'all');
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $conditions = [];
        $params = [];
        
        if (!empty($search)) {
            $conditions[] = "(a.title LIKE ? OR a.content LIKE ?)";
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        if ($category_id > 0) {
            $conditions[] = "a.category_id = ?";
            $params[] = $category_id;
        }
        
        if ($status === 'published') {
            $conditions[] = "a.is_published = 1";
        } elseif ($status === 'draft') {
            $conditions[] = "a.is_published = 0";
        } elseif ($status === 'featured') {
            $conditions[] = "a.is_featured = 1";
        }
        
        $where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
        
        // جلب العدد الإجمالي
        $count_stmt = $db->prepare("SELECT COUNT(*) as total FROM articles a $where_clause");
        $count_stmt->execute($params);
        $total_articles = $count_stmt->fetch()['total'];
        $total_pages = ceil($total_articles / $limit);
        
        // جلب المقالات
        $query = "SELECT a.*, u.name as author_name, c.name as category_name 
                  FROM articles a 
                  LEFT JOIN users u ON a.author_id = u.id 
                  LEFT JOIN categories c ON a.category_id = c.id 
                  $where_clause 
                  ORDER BY a.created_at DESC 
                  LIMIT $limit OFFSET $offset";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $articles = $stmt->fetchAll();
    }
    
} catch (PDOException $e) {
    error_log("Error fetching data in articles admin: " . $e->getMessage());
}
?>

<div class="container-fluid py-4">
    <!-- رأس الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title">
            <i class="bi bi-journal-text"></i> إدارة المقالات
        </h1>
        <a href="articles.php?action=create" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> مقال جديد
        </a>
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
    <!-- ========== قائمة المقالات ========== -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <!-- شريط البحث والتصفية -->
            <form method="GET" class="row g-3 mb-4">
                <div class="col-md-4">
                    <input type="text" 
                           class="form-control" 
                           name="search"


                           placeholder="ابحث في المقالات..."
                           value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="category_id">
                        <option value="">جميع الفئات</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" 
                            <?php echo ($_GET['category_id'] ?? 0) == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="all">جميع الحالات</option>
                        <option value="published" <?php echo ($_GET['status'] ?? '') == 'published' ? 'selected' : ''; ?>>منشور</option>
                        <option value="draft" <?php echo ($_GET['status'] ?? '') == 'draft' ? 'selected' : ''; ?>>مسودة</option>
                        <option value="featured" <?php echo ($_GET['status'] ?? '') == 'featured' ? 'selected' : ''; ?>>مميز</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> بحث
                    </button>
                </div>
            </form>
            
            <!-- جدول المقالات -->
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>العنوان</th>
                            <th>المؤلف</th>
                            <th>الفئة</th>
                            <th>المشاهدات</th>
                            <th>الحالة</th>
                            <th>التاريخ</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($articles)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="bi bi-journal-x fs-1 text-muted mb-3"></i>
                                <p class="text-muted">لا توجد مقالات</p>
                                <a href="articles.php?action=create" class="btn btn-primary btn-sm">إنشاء مقال جديد</a>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($articles as $article): ?>
                        <tr>
                            <td><?php echo $article['id']; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if ($article['featured_image']): ?>
                                    <img src="<?php echo htmlspecialchars($article['featured_image']); ?>"


                                         alt="<?php echo htmlspecialchars($article['title']); ?>"
                                         class="rounded-2 me-3"
                                         style="width: 50px; height: 50px; object-fit: cover;">
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($article['title']); ?></strong>
                                        <?php if ($article['is_featured']): ?>
                                        <span class="badge bg-warning ms-2">مميز</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($article['author_name']); ?></td>
                            <td>
                                <?php if ($article['category_name']): ?>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($article['category_name']); ?></span>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-info"><?php echo number_format($article['views']); ?></span>
                            </td>
                            <td>
                                <?php if ($article['is_published']): ?>
                                <span class="badge bg-success">منشور</span>
                                <?php else: ?>
                                <span class="badge bg-secondary">مسودة</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted"><?php echo arabicDate($article['created_at'], 'd/m/Y'); ?></small>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="../blog/single.php?id=<?php echo $article['id']; ?>" 
                                       target="_blank"
                                       class="btn btn-sm btn-outline-primary"
                                       title="عرض">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="articles.php?action=edit&id=<?php echo $article['id']; ?>" 
                                       class="btn btn-sm btn-outline-warning"
                                       title="تعديل">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="articles.php?action=toggle_status&id=<?php echo $article['id']; ?>" 
                                       class="btn btn-sm btn-outline-<?php echo $article['is_published'] ? 'secondary' : 'success'; ?>"
                                       title="<?php echo $article['is_published'] ? 'إلغاء النشر' : 'نشر'; ?>">
                                        <i class="bi bi-<?php echo $article['is_published'] ? 'x-circle' : 'check-circle'; ?>"></i>
                                    </a>
                                    <a href="articles.php?action=delete&id=<?php echo $article['id']; ?>"


                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('هل أنت متأكد من حذف هذا المقال؟')"
                                       title="حذف">
                                        <i class="bi bi-trash"></i>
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
    
    <?php elseif ($action === 'create' || $action === 'edit'): ?>
    <!-- ========== نموذج إنشاء/تعديل المقال ========== -->
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="mb-4">
                        <i class="bi bi-<?php echo $action === 'create' ? 'plus-circle' : 'pencil-square'; ?>"></i>
                        <?php echo $action === 'create' ? 'مقال جديد' : 'تعديل المقال'; ?>
                    </h2>
                    
                    <form method="POST" action="articles.php?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="row">
                            <div class="col-md-8">
                                <!-- العنوان -->
                                <div class="mb-3">
                                    <label for="title" class="form-label">عنوان المقال *</label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="title" 
                                           name="title" 
                                           value="<?php echo htmlspecialchars($article['title'] ?? ''); ?>"
                                           required>
                                </div>
                                
                                <!-- المحتوى -->
                                <div class="mb-3">
                                    <label for="content" class="form-label">المحتوى *</label>
                                    <textarea class="form-control"

id="content" 
                                              name="content" 
                                              rows="15" 
                                              required><?php echo htmlspecialchars($article['content'] ?? ''); ?></textarea>
                                    <div class="form-text">يمكنك استخدام HTML لتنسيق المحتوى</div>
                                </div>
                                
                                <!-- المقتطف -->
                                <div class="mb-3">
                                    <label for="excerpt" class="form-label">المقتطف</label>
                                    <textarea class="form-control" 
                                              id="excerpt" 
                                              name="excerpt" 
                                              rows="3"><?php echo htmlspecialchars($article['excerpt'] ?? ''); ?></textarea>

<div class="form-text">ملخص قصير للمقال يظهر في صفحة المقالات</div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <!-- صورة المقال -->
                                <div class="mb-3">
                                    <label for="featured_image" class="form-label">صورة المقال الرئيسية</label>
                                    <input type="url" 
                                           class="form-control" 
                                           id="featured_image" 
                                           name="featured_image" 
                                           value="<?php echo htmlspecialchars($article['featured_image'] ?? ''); ?>"
                                           placeholder="https://example.com/image.jpg">
                                    <div class="form-text">رابط الصورة من الإنترنت</div>
                                </div>
                                
                                <!-- الفئة -->
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">الفئة</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">بدون فئة</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo ($article['category_id'] ?? 0) == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- الوسوم -->
                                <div class="mb-3">
                                    <label for="tags" class="form-label">الوسوم</label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="tags" 
                                           name="tags" 
                                           value="<?php 
                                                if (!empty($article['tags'])) {
                                                    $tags_array = json_decode($article['tags'], true);
                                                    echo htmlspecialchars(implode(', ', $tags_array));
                                                }
                                           ?>"
                                           placeholder="سياحة, سفر, مغامرة">
                                    <div class="form-text">أفصل بين الوسوم بفاصلة</div>
                                </div>
                                
                                <!-- إعدادات SEO -->
                                <div class="card border-0 bg-light mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title mb-3"><i class="bi bi-search"></i> إعدادات SEO</h6>
                                        
                                        <div class="mb-3">
                                            <label for="meta_title" class="form-label">Meta Title</label>
                                            <input type="text" 
                                                   class="form-control" 
                                                   id="meta_title" 
                                                   name="meta_title"

value="<?php echo htmlspecialchars($article['meta_title'] ?? ''); ?>"
                                                   maxlength="60">
                                            <div class="form-text">العنوان الذي يظهر في محركات البحث (60 حرفاً)</div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="meta_description" class="form-label">Meta Description</label>
                                            <textarea class="form-control" 
                                                      id="meta_description" 
                                                      name="meta_description" 
                                                      rows="3"
                                                      maxlength="160"><?php echo htmlspecialchars($article['meta_description'] ?? ''); ?></textarea>
                                            <div class="form-text">وصف المقال في محركات البحث (160 حرفاً)</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- خيارات المقال -->
                                <div class="card border-0 bg-light mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title mb-3"><i class="bi bi-gear"></i> خيارات المقال</h6>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" 
                                                   type="checkbox" 
                                                   id="is_published" 
                                                   name="is_published" 
                                                   value="1"
                                                   <?php echo ($article['is_published'] ?? 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_published">نشر المقال</label>
                                        </div>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" 
                                                   type="checkbox" 
                                                   id="is_featured" 
                                                   name="is_featured" 
                                                   value="1"
                                                   <?php echo ($article['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_featured">تمييز المقال</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- الأزرار -->
                        <div class="d-flex justify-content-between mt-4">
                            <a href="articles.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-right"></i> العودة للقائمة
                            </a>

<button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-save"></i> حفظ المقال
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- TinyMCE Editor -->
<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
tinymce.init({
    selector: '#content',
    language: 'ar',
    directionality: 'rtl',
    height: 500,
    plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
        'insertdatetime', 'media', 'table', 'help', 'wordcount'
    ],
    toolbar: 'undo redo | blocks | ' +
        'bold italic backcolor | alignleft aligncenter ' +
        'alignright alignjustify | bullist numlist outdent indent | ' +
        'removeformat | help',
    content_style: 'body { font-family: "Cairo", sans-serif; font-size:16px; }'
});
</script>

<?php require_once '../includes/footer.php';
