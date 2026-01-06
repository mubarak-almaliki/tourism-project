<?php
$page_title = 'إدارة الفئات';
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
                $name = sanitize($_POST['name'] ?? '');
                $description = sanitize($_POST['description'] ?? '');
                $icon = sanitize($_POST['icon'] ?? '');
                $parent_id = intval($_POST['parent_id'] ?? 0);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // التحقق من البيانات
                if (empty($name) || strlen($name) < 2) {
                    $error_msg = 'اسم الفئة يجب أن يكون حرفين على الأقل';
                } else {
                    if ($action === 'create') {
                        // التحقق من عدم التكرار
                        $stmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
                        $stmt->execute([$name]);
                        
                        if ($stmt->fetch()) {
                            $error_msg = 'اسم الفئة موجود مسبقاً';
                        } else {
                            $stmt = $db->prepare("INSERT INTO categories (name, description, icon, parent_id, is_active) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$name, $description, $icon, $parent_id ?: null, $is_active]);
                            
                            $success_msg = 'تم إنشاء الفئة بنجاح';
                            $action = 'list';
                        }
                    } elseif ($action === 'edit' && $id > 0) {
                        // التحقق من عدم التكرار (باستثناء نفس الفئة)
                        $stmt = $db->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
                        $stmt->execute([$name, $id]);
                        
                        if ($stmt->fetch()) {
                            $error_msg = 'اسم الفئة موجود مسبقاً';
                        } else {
                            $stmt = $db->prepare("UPDATE categories SET name = ?, description = ?, icon = ?, parent_id = ?, is_active = ? WHERE id = ?");
                            $stmt->execute([$name, $description, $icon, $parent_id ?: null, $is_active, $id]);
                            
                            $success_msg = 'تم تحديث الفئة بنجاح';
                            $action = 'list';
                        }
                    }
                }
            }
        }
    }
    
    if ($action === 'delete' && $id > 0) {
        // التحقق من عدم وجود وجهات مرتبطة
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM destinations WHERE category_id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            $error_msg = 'لا يمكن حذف الفئة لأنها مرتبطة بوجهات سياحية';
        } else {
            $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            $success_msg = 'تم حذف الفئة بنجاح';
        }
        $action = 'list';
    }
    
    if ($action === 'toggle_status' && $id > 0) {
        $stmt = $db->prepare("UPDATE categories SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = 'تم تغيير حالة الفئة';
        $action = 'list';
    }
    
} catch (PDOException $e) {
    error_log("Error in categories admin: " . $e->getMessage());
    $error_msg = 'حدث خطأ أثناء معالجة الطلب';
}

// جلب البيانات
try {
    if ($action === 'edit' && $id > 0) {
        $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");

$stmt->execute([$id]);
        $category = $stmt->fetch();
        
        if (!$category) {
            $error_msg = 'الفئة غير موجودة';
            $action = 'list';
        }
    }
    
    // جلب جميع الفئات
    $stmt = $db->query("SELECT * FROM categories ORDER BY parent_id, name");
    $categories = $stmt->fetchAll();
    
    // تنظيم الفئات في هيكل شجري
    function buildCategoryTree($categories, $parent_id = 0, $depth = 0) {
        $result = [];
        
        foreach ($categories as $category) {
            if ($category['parent_id'] == $parent_id) {
                $category['depth'] = $depth;
                $category['children'] = buildCategoryTree($categories, $category['id'], $depth + 1);
                $result[] = $category;
            }
        }
        
        return $result;
    }
    
    $category_tree = buildCategoryTree($categories);
    
} catch (PDOException $e) {
    error_log("Error fetching categories: " . $e->getMessage());
}
?>

<div class="container-fluid py-4">
    <!-- رأس الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title">
            <i class="bi bi-tags"></i> إدارة الفئات
        </h1>
        <a href="categories.php?action=create" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> فئة جديدة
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
    <!-- ========== قائمة الفئات ========== -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="mb-4">قائمة الفئات</h5>
                    
                    <?php if (empty($categories)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-tags fs-1 text-muted mb-3"></i>
                        <p class="text-muted">لا توجد فئات</p>
                        <a href="categories.php?action=create" class="btn btn-primary btn-sm">إنشاء فئة جديدة</a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>اسم الفئة</th>
                                    <th>الوصف</th>
                                    <th>الفئة الرئيسية</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                function displayCategories($categories, $depth = 0) {
                                    global $db;
                                    $html = '';
                                    
                                    foreach ($categories as $cat) {
                                        $indent = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $depth);
                                        $icon = !empty($cat['icon']) ? '<i class="' . htmlspecialchars($cat['icon']) . '"></i> ' : '';
                                        
                                        // الحصول على اسم الفئة الرئيسية
                                        $parent_name = '-';

if ($cat['parent_id']) {
                                            $stmt = $db->prepare("SELECT name FROM categories WHERE id = ?");
                                            $stmt->execute([$cat['parent_id']]);
                                            $parent = $stmt->fetch();
                                            if ($parent) {
                                                $parent_name = htmlspecialchars($parent['name']);
                                            }
                                        }
                                        
                                        // عدد الوجهات في الفئة
                                        $stmt = $db->prepare("SELECT COUNT(*) as count FROM destinations WHERE category_id = ?");
                                        $stmt->execute([$cat['id']]);
                                        $dest_count = $stmt->fetch()['count'];
                                        
                                        $html .= '<tr>';
                                        $html .= '<td>' . $indent . $icon . '<strong>' . htmlspecialchars($cat['name']) . '</strong>';
                                        if ($dest_count > 0) {
                                            $html .= ' <span class="badge bg-info">' . $dest_count . '</span>';
                                        }
                                        $html .= '</td>';
                                        $html .= '<td>' . htmlspecialchars(substr($cat['description'] ?? '', 0, 50)) . '...</td>';
                                        $html .= '<td>' . $parent_name . '</td>';
                                        $html .= '<td>';
                                        if ($cat['is_active']) {
                                            $html .= '<span class="badge bg-success">نشط</span>';
                                        } else {
                                            $html .= '<span class="badge bg-danger">غير نشط</span>';
                                        }
                                        $html .= '</td>';
                                        $html .= '<td>';
                                        $html .= '<div class="d-flex gap-2">';
                                        $html .= '<a href="categories.php?action=edit&id=' . $cat['id'] . '" class="btn btn-sm btn-outline-warning" title="تعديل"><i class="bi bi-pencil"></i></a>';
                                        $html .= '<a href="categories.php?action=toggle_status&id=' . $cat['id'] . '" class="btn btn-sm btn-outline-' . ($cat['is_active'] ? 'secondary' : 'success') . '" title="' . ($cat['is_active'] ? 'تعطيل' : 'تفعيل') . '"><i class="bi bi-power"></i></a>';
                                        $html .= '<a href="categories.php?action=delete&id=' . $cat['id'] . '" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'هل أنت متأكد من حذف هذه الفئة؟\')" title="حذف"><i class="bi bi-trash"></i></a>';
                                        $html .= '</div>';
                                        $html .= '</td>';
                                        $html .= '</tr>';
                                        
                                        if (!empty($cat['children'])) {
                                            $html .= displayCategories($cat['children'], $depth + 1);
                                        }
                                    }
                                    
                                    return $html;
                                }
                                
                                echo displayCategories($category_tree);
                                ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

<div class="col-lg-4">
            <!-- إحصائيات الفئات -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-bar-chart"></i> إحصائيات الفئات</h5>
                    
                    <?php
                    try {
                        $stmt = $db->query("
                            SELECT c.name, COUNT(d.id) as destinations_count
                            FROM categories c
                            LEFT JOIN destinations d ON c.id = d.category_id AND d.is_active = 1
                            WHERE c.is_active = 1
                            GROUP BY c.id
                            ORDER BY destinations_count DESC
                            LIMIT 10
                        ");
                        $stats = $stmt->fetchAll();
                        
                        foreach ($stats as $stat):
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="badge bg-primary me-2"><?php echo $stat['destinations_count']; ?></span>
                            <?php echo htmlspecialchars($stat['name']); ?>
                        </div>
                        <div class="progress flex-grow-1" style="height: 8px;">
                            <?php
                            $max_count = max(array_column($stats, 'destinations_count'));
                            $percentage = $max_count > 0 ? ($stat['destinations_count'] / $max_count) * 100 : 0;
                            ?>
                            <div class="progress-bar bg-primary" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                    </div>
                    <?php
                        endforeach;
                    } catch (PDOException $e) {
                        echo '<p class="text-muted">لا توجد إحصائيات</p>';
                    }
                    ?>
                </div>
            </div>
            
            <!-- معلومات سريعة -->
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-info-circle"></i> معلومات سريعة</h5>
                    
                    <?php
                    try {
                        $total_categories = $db->query("SELECT COUNT(*) as count FROM categories")->fetch()['count'];
                        $active_categories = $db->query("SELECT COUNT(*) as count FROM categories WHERE is_active = 1")->fetch()['count'];
                        $total_destinations = $db->query("SELECT COUNT(*) as count FROM destinations")->fetch()['count'];
                    ?>
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="display-6 fw-bold text-primary"><?php echo $total_categories; ?></div>
                            <div class="text-muted small">إجمالي الفئات</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="display-6 fw-bold text-success"><?php echo $active_categories; ?></div>
                            <div class="text-muted small">فئات نشطة</div>
                        </div>
                        <div class="col-12">
                            <div class="display-6 fw-bold text-warning"><?php echo $total_destinations; ?></div>
                            <div class="text-muted small">وجهة مرتبطة</div>
                        </div>
                    </div>
                    <?php } catch (PDOException $e) { ?>
                    <p class="text-muted">لا توجد بيانات</p>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($action === 'create' || $action === 'edit'): ?>
    <!-- ========== نموذج إنشاء/تعديل الفئة ========== -->
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="mb-4">
                        <i class="bi bi-<?php echo $action === 'create' ? 'plus-circle' : 'pencil-square'; ?>"></i>
                        <?php echo $action === 'create' ? 'فئة جديدة' : 'تعديل الفئة'; ?>
                    </h2>
                    
                    <form method="POST" action="categories.php?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <!-- اسم الفئة -->
                        <div class="mb-3">
                            <label for="name" class="form-label">اسم الفئة *</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>"
                                   required>
                        </div>
                        
                        <!-- الوصف -->
                        <div class="mb-3">
                            <label for="description" class="form-label">الوصف</label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="3"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- الأيقونة -->
                        <div class="mb-3">
                            <label for="icon" class="form-label">الأيقونة</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="icon" 
                                   name="icon" 
                                   value="<?php echo htmlspecialchars($category['icon'] ?? ''); ?>"
                                   placeholder="مثال: bi bi-geo-alt">
                            <div class="form-text">أيقونة Bootstrap Icons (اختياري)</div>
                        </div>
                        
                        <!-- الفئة الرئيسية -->
                        <div class="mb-3">
                            <label for="parent_id" class="form-label">الفئة الرئيسية</label>
                            <select class="form-select" id="parent_id" name="parent_id">
                                <option value="">بدون فئة رئيسية</option>
                                <?php 
                                function renderCategoryOptions($categories, $selected = 0, $exclude = 0, $depth = 0) {
                                    $html = '';
                                    $indent = str_repeat('&nbsp;&nbsp;', $depth);
                                    
                                    foreach ($categories as $cat) {
                                        if ($cat['id'] == $exclude) continue;
                                        
                                        $selected_attr = ($selected == $cat['id']) ? 'selected' : '';
                                        $html .= '<option value="' . $cat['id'] . '" ' . $selected_attr . '>' . $indent . htmlspecialchars($cat['name']) . '</option>';
                                        
                                        if (!empty($cat['children'])) {
                                            $html .= renderCategoryOptions($cat['children'], $selected, $exclude, $depth + 1);
                                        }
                                    }

return $html;
                                }
                                
                                echo renderCategoryOptions($category_tree, $category['parent_id'] ?? 0, $id ?? 0);
                                ?>
                            </select>
                        </div>
                        
                        <!-- الحالة -->
                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="is_active" 
                                       name="is_active" 
                                       value="1"
                                       <?php echo ($category['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">الفئة نشطة</label>
                            </div>
                        </div>
                        
                        <!-- الأزرار -->
                        <div class="d-flex justify-content-between">
                            <a href="categories.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-right"></i> العودة للقائمة
                            </a>
                            
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-save"></i> حفظ الفئة
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php';
