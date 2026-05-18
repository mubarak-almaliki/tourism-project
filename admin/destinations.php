<?php
$page_title = 'إدارة الوجهات';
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
                // جمع البيانات
                $title = sanitize($_POST['title'] ?? '');
                $slug = createSlug($title);
                $description = sanitize($_POST['description'] ?? '', false);
                $short_description = sanitize($_POST['short_description'] ?? '');
                $city = sanitize($_POST['city'] ?? '');
                $country = sanitize($_POST['country'] ?? '');
                $address = sanitize($_POST['address'] ?? '');
                $latitude = floatval($_POST['latitude'] ?? 0);
                $longitude = floatval($_POST['longitude'] ?? 0);
                $price_range = sanitize($_POST['price_range'] ?? 'medium');
                $avg_price = floatval($_POST['avg_price'] ?? 0);
                $category_id = intval($_POST['category_id'] ?? 0);
                $featured_image = sanitize($_POST['featured_image'] ?? '');
                $opening_hours = sanitize($_POST['opening_hours'] ?? '');
                $best_time_to_visit = sanitize($_POST['best_time_to_visit'] ?? '');
                $duration = sanitize($_POST['duration'] ?? '');
                $difficulty_level = sanitize($_POST['difficulty_level'] ?? 'moderate');
                $tags = !empty($_POST['tags']) ? json_encode(explode(',', $_POST['tags'])) : null;
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // معالجة صور المعرض
                $gallery_images = [];
                if (!empty($_POST['gallery_images'])) {
                    $images = explode(',', $_POST['gallery_images']);
                    foreach ($images as $image) {
                        $image = trim($image);
                        if (!empty($image) && filter_var($image, FILTER_VALIDATE_URL)) {
                            $gallery_images[] = $image;
                        }
                    }
                }
                
                // التحقق من البيانات
                if (empty($title) || strlen($title) < 3) {
                    $error_msg = 'عنوان الوجهة يجب أن يكون 3 أحرف على الأقل';
                } elseif (empty($description) || strlen($description) < 50) {
                    $error_msg = 'وصف الوجهة يجب أن يكون 50 حرفاً على الأقل';
                } elseif (empty($city) || empty($country)) {
                    $error_msg = 'المدينة والبلد مطلوبان';
                } elseif (empty($featured_image)) {
                    $error_msg = 'صورة الوجهة الرئيسية مطلوبة';
                } elseif ($category_id <= 0) {
                    $error_msg = 'يجب اختيار فئة للوجهة';
                } else {
                    $user_id = $_SESSION['user_id'];
                    
                    if ($action === 'create') {
                        // التحقق من عدم تكرار الاسم
                        $stmt = $db->prepare("SELECT id FROM destinations WHERE title = ?");
                        $stmt->execute([$title]);
                        
                        if ($stmt->fetch()) {
                            $error_msg = 'اسم الوجهة موجود مسبقاً';
                        } else {
                            $stmt = $db->prepare("
                                INSERT INTO destinations 
                                (title, slug, description, short_description, city, country, address,

latitude, longitude, price_range, avg_price, category_id, featured_image, 
                                 gallery_images, opening_hours, best_time_to_visit, duration, 
                                 difficulty_level, tags, created_by, is_featured, is_active) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            
                            $stmt->execute([
                                $title, $slug, $description, $short_description, $city, $country, $address,
                                $latitude ?: null, $longitude ?: null, $price_range, $avg_price ?: null,
                                $category_id, $featured_image, 
                                !empty($gallery_images) ? json_encode($gallery_images) : null,
                                $opening_hours, $best_time_to_visit, $duration, $difficulty_level,
                                $tags, $user_id, $is_featured, $is_active
                            ]);
                            
                            $success_msg = 'تم إنشاء الوجهة بنجاح';
                            $new_id = $db->lastInsertId();
                            header("Location: destinations.php?action=edit&id=$new_id");
                            exit;
                        }
                    } elseif ($action === 'edit' && $id > 0) {
                        // التحقق من عدم تكرار الاسم (باستثناء نفس الوجهة)
                        $stmt = $db->prepare("SELECT id FROM destinations WHERE title = ? AND id != ?");
                        $stmt->execute([$title, $id]);
                        
                        if ($stmt->fetch()) {
                            $error_msg = 'اسم الوجهة موجود مسبقاً';
                        } else {
                            $stmt = $db->prepare("
                                UPDATE destinations SET 
                                title = ?, slug = ?, description = ?, short_description = ?, 
                                city = ?, country = ?, address = ?, latitude = ?, longitude = ?, 
                                price_range = ?, avg_price = ?, category_id = ?, featured_image = ?, 
                                gallery_images = ?, opening_hours = ?, best_time_to_visit = ?, 
                                duration = ?, difficulty_level = ?, tags = ?, 
                                is_featured = ?, is_active = ?, updated_at = NOW() 
                                WHERE id = ?
                            ");
                            
                            $stmt->execute([
                                $title, $slug, $description, $short_description, $city, $country, $address,
                                $latitude ?: null, $longitude ?: null, $price_range, $avg_price ?: null,
                                $category_id, $featured_image, 
                                !empty($gallery_images) ? json_encode($gallery_images) : null,
                                $opening_hours, $best_time_to_visit, $duration, $difficulty_level,
                                $tags, $is_featured, $is_active, $id
                            ]);
                            
                            $success_msg = 'تم تحديث الوجهة بنجاح';
                        }
                    }
                }
            }
        }
    }
    
    if ($action === 'delete' && $id > 0) {
        $stmt = $db->prepare("DELETE FROM destinations WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم حذف الوجهة بنجاح';
        $action = 'list';
    }
    
    if ($action === 'toggle_status' && $id > 0) {
        $stmt = $db->prepare("UPDATE destinations SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم تغيير حالة الوجهة';
        $action = 'list';
    }
    
    if ($action === 'toggle_featured' && $id > 0) {
        $stmt = $db->prepare("UPDATE destinations SET is_featured = NOT is_featured WHERE id = ?");

$stmt->execute([$id]);
        $success_msg = 'تم تغيير حالة التميز';
        $action = 'list';
    }
    
} catch (PDOException $e) {
    error_log("Error in destinations admin: " . $e->getMessage());
    $error_msg = 'حدث خطأ أثناء معالجة الطلب: ' . $e->getMessage();
}

// جلب البيانات
try {
    if ($action === 'edit' && $id > 0) {
        $stmt = $db->prepare("SELECT * FROM destinations WHERE id = ?");
        $stmt->execute([$id]);
        $destination = $stmt->fetch();
        
        if (!$destination) {
            $error_msg = 'الوجهة غير موجودة';
            $action = 'list';
        } else {
            // فك تشفير صور المعرض
            if (!empty($destination['gallery_images'])) {
                $gallery = json_decode($destination['gallery_images'], true);
                $destination['gallery_images_list'] = is_array($gallery) ? $gallery : [];
            } else {
                $destination['gallery_images_list'] = [];
            }
        }
    }
    
    // جلب الفئات
    $categories = $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
    
    // جلب الوجهات للقائمة
    if ($action === 'list') {
        $search = sanitize($_GET['search'] ?? '');
        $category_id = intval($_GET['category_id'] ?? 0);
        $city = sanitize($_GET['city'] ?? '');
        $country = sanitize($_GET['country'] ?? '');
        $status = sanitize($_GET['status'] ?? 'all');
        $featured = sanitize($_GET['featured'] ?? 'all');
        $sort_by = sanitize($_GET['sort_by'] ?? 'newest');
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $conditions = [];
        $params = [];
        
        if (!empty($search)) {
            $conditions[] = "(d.title LIKE ? OR d.description LIKE ? OR d.city LIKE ? OR d.country LIKE ?)";
            $search_param = "%$search%";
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
        
        if (!empty($country)) {
            $conditions[] = "d.country LIKE ?";
            $params[] = "%$country%";
        }
        
        if ($status === 'active') {
            $conditions[] = "d.is_active = 1";
        } elseif ($status === 'inactive') {
            $conditions[] = "d.is_active = 0";
        }
        
        if ($featured === 'featured') {
            $conditions[] = "d.is_featured = 1";
        } elseif ($featured === 'not_featured') {
            $conditions[] = "d.is_featured = 0";
        }
        
        $where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// تحديد الترتيب
        switch ($sort_by) {
            case 'title_asc':
                $order_by = "d.title ASC";
                break;
            case 'title_desc':
                $order_by = "d.title DESC";
                break;
            case 'views':
                $order_by = "d.views DESC";
                break;
            case 'oldest':
                $order_by = "d.created_at ASC";
                break;
            default:
                $order_by = "d.created_at DESC";
        }
        
        // جلب العدد الإجمالي
        $count_stmt = $db->prepare("SELECT COUNT(*) as total FROM destinations d $where_clause");
        $count_stmt->execute($params);
        $total_destinations = $count_stmt->fetch()['total'];
        $total_pages = ceil($total_destinations / $limit);
        
        // جلب الوجهات
        $query = "SELECT d.*, c.name as category_name, u.name as author_name 
                  FROM destinations d 
                  LEFT JOIN categories c ON d.category_id = c.id 
                  LEFT JOIN users u ON d.created_by = u.id 
                  $where_clause 
                  ORDER BY $order_by 
                  LIMIT $limit OFFSET $offset";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $destinations = $stmt->fetchAll();
        
        // جلب المدن والدول للتصفية
        $cities = $db->query("SELECT DISTINCT city FROM destinations WHERE city != '' ORDER BY city")->fetchAll();
        $countries = $db->query("SELECT DISTINCT country FROM destinations WHERE country != '' ORDER BY country")->fetchAll();
    }
    
} catch (PDOException $e) {
    error_log("Error fetching destinations: " . $e->getMessage());
}
?>

<div class="container-fluid py-4">
    <!-- رأس الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title">
            <i class="bi bi-compass"></i> إدارة الوجهات
        </h1>
        <a href="destinations.php?action=create" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> وجهة جديدة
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
    <!-- ========== قائمة الوجهات ========== -->
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <!-- شريط البحث والتصفية -->
            <form method="GET" class="row g-3 mb-4">
                <div class="col-md-3">
                    <input type="text" 
                           class="form-control" 
                           name="search" 
                           placeholder="ابحث في الوجهات..."
                           value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                </div>
                <div class="col-md-2">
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
                <div class="col-md-2">
                    <select class="form-select" name="city">
                        <option value="">جميع المدن</option>
                        <?php foreach ($cities as $city_item): ?>
                        <option value="<?php echo htmlspecialchars($city_item['city']); ?>"
                            <?php echo ($_GET['city'] ?? '') == $city_item['city'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($city_item['city']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="country">
                        <option value="">جميع البلدان</option>
                        <?php foreach ($countries as $country_item): ?>
                        <option value="<?php echo htmlspecialchars($country_item['country']); ?>"
                            <?php echo ($_GET['country'] ?? '') == $country_item['country'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($country_item['country']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <select class="form-select" name="status">
                        <option value="all">كل الحالات</option>
                        <option value="active" <?php echo ($_GET['status'] ?? '') == 'active' ? 'selected' : ''; ?>>نشط</option>
                        <option value="inactive" <?php echo ($_GET['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select class="form-select" name="featured">
                        <option value="all">الكل</option>
                        <option value="featured" <?php echo ($_GET['featured'] ?? '') == 'featured' ? 'selected' : ''; ?>>مميز</option>
                        <option value="not_featured" <?php echo ($_GET['featured'] ?? '') == 'not_featured' ? 'selected' : ''; ?>>غير مميز</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select class="form-select" name="sort_by">
                        <option value="newest" <?php echo ($_GET['sort_by'] ?? '') == 'newest' ? 'selected' : ''; ?>>الأحدث</option>
                        <option value="oldest" <?php echo ($_GET['sort_by'] ?? '') == 'oldest' ? 'selected' : ''; ?>>الأقدم</option>
                        <option value="title_asc" <?php echo ($_GET['sort_by'] ?? '') == 'title_asc' ? 'selected' : ''; ?>>الاسم أ-ي</option>
                        <option value="title_desc" <?php echo ($_GET['sort_by'] ?? '') == 'title_desc' ? 'selected' : ''; ?>>الاسم ي-أ</option>
                        <option value="views" <?php echo ($_GET['sort_by'] ?? '') == 'views' ? 'selected' : ''; ?>>الأكثر مشاهدة</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> بحث
                    </button>
                </div>
            </form>

<!-- جدول الوجهات -->
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>الوجهة</th>
                            <th>الفئة</th>
                            <th>الموقع</th>
                            <th>المشاهدات</th>
                            <th>الحالة</th>
                            <th>التاريخ</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($destinations)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="bi bi-compass fs-1 text-muted mb-3"></i>
                                <p class="text-muted">لا توجد وجهات</p>
                                <a href="destinations.php?action=create" class="btn btn-primary btn-sm">إضافة وجهة جديدة</a>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($destinations as $destination): ?>
                        <tr>
                            <td><?php echo $destination['id']; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                         class="rounded-2 me-3"
                                         style="width: 60px; height: 60px; object-fit: cover;">
                                    <div>
                                        <strong><?php echo htmlspecialchars($destination['title']); ?></strong>
                                        <?php if ($destination['is_featured']): ?>
                                        <span class="badge bg-warning ms-2">مميز</span>
                                        <?php endif; ?>
                                        <div class="text-muted small">
                                            <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 50)); ?>...
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($destination['category_name']); ?></span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge bg-info"><?php echo number_format($destination['views']); ?></span>
                            </td>
                            <td>
                                <?php if ($destination['is_active']): ?>
                                <span class="badge bg-success">نشط</span>
                                <?php else: ?>
                                <span class="badge bg-danger">غير نشط</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted"><?php echo arabicDate($destination['created_at'], 'd/m/Y'); ?></small>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="../destinations/single.php?id=<?php echo $destination['id'];

?>" 
                                       target="_blank"
                                       class="btn btn-sm btn-outline-primary"
                                       title="عرض">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="destinations.php?action=edit&id=<?php echo $destination['id']; ?>" 
                                       class="btn btn-sm btn-outline-warning"
                                       title="تعديل">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="destinations.php?action=toggle_status&id=<?php echo $destination['id']; ?>" 
                                       class="btn btn-sm btn-outline-<?php echo $destination['is_active'] ? 'secondary' : 'success'; ?>"
                                       title="<?php echo $destination['is_active'] ? 'تعطيل' : 'تفعيل'; ?>">
                                        <i class="bi bi-power"></i>
                                    </a>
                                    <a href="destinations.php?action=delete&id=<?php echo $destination['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('هل أنت متأكد من حذف هذه الوجهة؟')"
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
    <!-- ========== نموذج إنشاء/تعديل الوجهة ========== -->
    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="mb-4">
                        <i class="bi bi-<?php echo $action === 'create' ? 'plus-circle' : 'pencil-square'; ?>"></i>
                        <?php echo $action === 'create' ? 'وجهة جديدة' : 'تعديل الوجهة'; ?>
                    </h2>
                    
                    <form method="POST" action="destinations.php?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="row">
                            <!-- العمود الأول: المعلومات الأساسية -->
                            <div class="col-lg-6">
                                <!-- العنوان -->
                                <div class="mb-3">
                                    <label for="title" class="form-label">عنوان الوجهة *</label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="title" 
                                           name="title" 
                                           value="<?php echo htmlspecialchars($destination['title'] ?? ''); ?>"
                                           required>
                                </div>
                                
                                <!-- الوصف المختصر -->
                                <div class="mb-3">
                                    <label for="short_description" class="form-label">الوصف المختصر</label>
                                    <textarea class="form-control" 
                                              id="short_description" 
                                              name="short_description" 
                                              rows="3"><?php echo htmlspecialchars($destination['short_description'] ?? ''); ?></textarea>
                                    <div class="form-text">وصف قصير يظهر في قائمة الوجهات</div>
                                </div>

<!-- الوصف التفصيلي -->
                                <div class="mb-3">
                                    <label for="description" class="form-label">الوصف التفصيلي *</label>
                                    <textarea class="form-control" 
                                              id="description" 
                                              name="description" 
                                              rows="10" 
                                              required><?php echo htmlspecialchars($destination['description'] ?? ''); ?></textarea>
                                </div>
                                
                                <!-- الموقع -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="city" class="form-label">المدينة *</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="city" 
                                               name="city" 
                                               value="<?php echo htmlspecialchars($destination['city'] ?? ''); ?>"
                                               required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="country" class="form-label">البلد *</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="country" 
                                               name="country" 
                                               value="<?php echo htmlspecialchars($destination['country'] ?? ''); ?>"
                                               required>
                                    </div>
                                </div>
                                
                                <!-- العنوان التفصيلي -->
                                <div class="mb-3">
                                    <label for="address" class="form-label">العنوان التفصيلي</label>
                                    <textarea class="form-control" 
                                              id="address" 
                                              name="address" 
                                              rows="2"><?php echo htmlspecialchars($destination['address'] ?? ''); ?></textarea>
                                </div>
                                
                                <!-- الإحداثيات -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="latitude" class="form-label">خط العرض</label>
                                        <input type="number" 
                                               class="form-control" 
                                               id="latitude" 
                                               name="latitude" 
                                               step="0.000001"
                                               value="<?php echo htmlspecialchars($destination['latitude'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="longitude" class="form-label">خط الطول</label>
                                        <input type="number" 
                                               class="form-control" 
                                               id="longitude" 
                                               name="longitude"

step="0.000001"
                                               value="<?php echo htmlspecialchars($destination['longitude'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- العمود الثاني: المعلومات الإضافية -->
                            <div class="col-lg-6">
                                <!-- الصورة الرئيسية -->
                                <div class="mb-3">
                                    <label for="featured_image" class="form-label">الصورة الرئيسية *</label>
                                    <input type="url" 
                                           class="form-control" 
                                           id="featured_image" 
                                           name="featured_image" 
                                           value="<?php echo htmlspecialchars($destination['featured_image'] ?? ''); ?>"
                                           required>
                                    <div class="form-text">رابط الصورة من الإنترنت</div>
                                    <?php if (!empty($destination['featured_image'])): ?>
                                    <div class="mt-2">
                                        <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                             alt="صورة الوجهة"
                                             class="img-fluid rounded-3"
                                             style="max-height: 200px;">
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- معرض الصور -->
                                <div class="mb-3">
                                    <label for="gallery_images" class="form-label">معرض الصور</label>
                                    <textarea class="form-control" 
                                              id="gallery_images" 
                                              name="gallery_images" 
                                              rows="3"
                                              placeholder="أضف روابط الصور، كل رابط في سطر جديد"><?php 
                                        if (!empty($destination['gallery_images_list'])) {
                                            echo htmlspecialchars(implode("\n", $destination['gallery_images_list']));
                                        }
                                    ?></textarea>
                                    <div class="form-text">روابط الصور من الإنترنت (كل رابط في سطر جديد)</div>
                                </div>
                                
                                <!-- الفئة -->
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">الفئة *</label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">اختر الفئة</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo ($destination['category_id'] ?? 0) == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

<!-- السعر -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="price_range" class="form-label">نطاق السعر</label>
                                        <select class="form-select" id="price_range" name="price_range">
                                            <option value="low" <?php echo ($destination['price_range'] ?? '') == 'low' ? 'selected' : ''; ?>>منخفض</option>
                                            <option value="medium" <?php echo ($destination['price_range'] ?? 'medium') == 'medium' ? 'selected' : ''; ?>>متوسط</option>
                                            <option value="high" <?php echo ($destination['price_range'] ?? '') == 'high' ? 'selected' : ''; ?>>مرتفع</option>
                                            <option value="luxury" <?php echo ($destination['price_range'] ?? '') == 'luxury' ? 'selected' : ''; ?>>فاخر</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="avg_price" class="form-label">متوسط السعر (ر.س)</label>
                                        <input type="number" 
                                               class="form-control" 
                                               id="avg_price" 
                                               name="avg_price" 
                                               min="0"
                                               step="0.01"
                                               value="<?php echo htmlspecialchars($destination['avg_price'] ?? ''); ?>">
                                    </div>
                                </div>
                                
                                <!-- معلومات إضافية -->
                                <div class="mb-3">
                                    <label for="opening_hours" class="form-label">أوقات العمل</label>
                                    <textarea class="form-control" 
                                              id="opening_hours" 
                                              name="opening_hours" 
                                              rows="2"><?php echo htmlspecialchars($destination['opening_hours'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="best_time_to_visit" class="form-label">أفضل وقت للزيارة</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="best_time_to_visit" 
                                               name="best_time_to_visit" 
                                               value="<?php echo htmlspecialchars($destination['best_time_to_visit'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="duration" class="form-label">مدة الزيارة</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="duration" 
                                               name="duration" 
                                               placeholder="مثال: 2-3 ساعات"
                                               value="<?php echo htmlspecialchars($destination['duration'] ?? ''); ?>">
                                    </div>
                                </div>

<!-- مستوى الصعوبة -->
                                <div class="mb-3">
                                    <label for="difficulty_level" class="form-label">مستوى الصعوبة</label>
                                    <select class="form-select" id="difficulty_level" name="difficulty_level">
                                        <option value="easy" <?php echo ($destination['difficulty_level'] ?? '') == 'easy' ? 'selected' : ''; ?>>سهل</option>
                                        <option value="moderate" <?php echo ($destination['difficulty_level'] ?? 'moderate') == 'moderate' ? 'selected' : ''; ?>>متوسط</option>
                                        <option value="difficult" <?php echo ($destination['difficulty_level'] ?? '') == 'difficult' ? 'selected' : ''; ?>>صعب</option>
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
                                                if (!empty($destination['tags'])) {
                                                    $tags_array = json_decode($destination['tags'], true);
                                                    echo htmlspecialchars(implode(', ', $tags_array));
                                                }
                                           ?>"
                                           placeholder="سياحة, شاطئ, عائلات">
                                    <div class="form-text">أفصل بين الوسوم بفاصلة</div>
                                </div>
                                
                                <!-- خيارات الوجهة -->
                                <div class="card border-0 bg-light mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title mb-3"><i class="bi bi-gear"></i> خيارات الوجهة</h6>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" 
                                                   type="checkbox" 
                                                   id="is_featured" 
                                                   name="is_featured" 
                                                   value="1"
                                                   <?php echo ($destination['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_featured">تمييز الوجهة</label>
                                        </div>
                                        
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" 
                                                   type="checkbox" 
                                                   id="is_active" 
                                                   name="is_active" 
                                                   value="1"
                                                   <?php echo ($destination['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_active">تفعيل الوجهة</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

<!-- الأزرار -->
                        <div class="d-flex justify-content-between mt-4">
                            <a href="destinations.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-right"></i> العودة للقائمة
                            </a>
                            
                            <button type="submit" class

="btn btn-primary btn-lg">
                                <i class="bi bi-save"></i> <?php echo $action === 'create' ? 'إنشاء الوجهة' : 'تحديث الوجهة'; ?>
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
    selector: '#description',
    language: 'ar',
    directionality: 'rtl',
    height: 400,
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
