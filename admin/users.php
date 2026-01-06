<?php
$page_title = 'إدارة المستخدمين';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// التحقق من صلاحيات المدير
requireAdmin();

$action = sanitize($_GET['action'] ?? 'list');
$id = intval($_GET['id'] ?? 0);
$success = false;
$errors = [];

try {
    $db = getDB();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // التحقق من توكن CSRF
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $errors[] = 'توكن الأمان غير صالح';
        }
        
        if ($action === 'edit' && $id > 0) {
            // تحديث بيانات المستخدم
            $name = sanitize($_POST['name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $user_type = sanitize($_POST['user_type'] ?? 'user');
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            $email_verified = isset($_POST['email_verified']) ? 1 : 0;
            
            // التحقق من البيانات
            if (empty($name) || empty($email)) {
                $errors[] = 'الاسم والبريد الإلكتروني مطلوبان';
            }
            
            if (!validateEmail($email)) {
                $errors[] = 'البريد الإلكتروني غير صالح';
            }
            
            // التحقق من البريد المكرر
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            
            if ($stmt->fetch()) {
                $errors[] = 'البريد الإلكتروني مستخدم من قبل مستخدم آخر';
            }
            
            if (empty($errors)) {
                $stmt = $db->prepare("UPDATE users SET 
                    name = ?, 
                    email = ?, 
                    user_type = ?, 
                    is_active = ?, 
                    email_verified = ?,
                    updated_at = NOW()
                    WHERE id = ?");
                
                $stmt->execute([$name, $email, $user_type, $is_active, $email_verified, $id]);
                $success = true;
                setAlert('success', 'تم تحديث بيانات المستخدم بنجاح');
            }
            
        } elseif ($action === 'create') {
            // إنشاء مستخدم جديد
            $name = sanitize($_POST['name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $user_type = sanitize($_POST['user_type'] ?? 'user');
            
            // التحقق من البيانات
            if (empty($name) || empty($email) || empty($password)) {
                $errors[] = 'جميع الحقول مطلوبة';
            }
            
            if (!validateEmail($email)) {
                $errors[] = 'البريد الإلكتروني غير صالح';
            }
            
            if (strlen($password) < 6) {
                $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
            }
            
            if ($password !== $confirm_password) {
                $errors[] = 'كلمات المرور غير متطابقة';
            }
            
            // التحقق من البريد المكرر
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $errors[] = 'البريد الإلكتروني مستخدم من قبل';
            }
            
            if (empty($errors)) {
                $hashed_password = hashPassword($password);
                
                $stmt = $db->prepare("INSERT INTO users (name, email, password, user_type, email_verified) 
                                     VALUES (?, ?, ?, ?, 1)");
                $stmt->execute([$name, $email, $hashed_password, $user_type]);
                
                $new_user_id = $db->lastInsertId();
                $success = true;
                setAlert('success', 'تم إنشاء المستخدم بنجاح');
                
                // توجيه إلى صفحة التعديل
                header("Location: users.php?action=edit&id=" . $new_user_id);
                exit;

}
        }
        
        if (!empty($errors)) {
            foreach ($errors as $error) {
                setAlert('error', $error);
            }
        }
    }
    
    // جلب بيانات المستخدم للتعديل
    if ($action === 'edit' && $id > 0) {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            setAlert('error', 'المستخدم غير موجود');
            header('Location: users.php');
            exit;
        }
    }
    
    // جلب قائمة المستخدمين
    $search = sanitize($_GET['search'] ?? '');
    $user_type = sanitize($_GET['user_type'] ?? '');
    $page = max(1, intval($_GET['page'] ?? 1));
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    
    $conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $conditions[] = "(name LIKE ? OR email LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if (!empty($user_type)) {
        $conditions[] = "user_type = ?";
        $params[] = $user_type;
    }
    
    $where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
    
    // جلب إجمالي عدد المستخدمين
    $count_stmt = $db->prepare("SELECT COUNT(*) FROM users $where_clause");
    $count_stmt->execute($params);
    $total_users = $count_stmt->fetchColumn();
    $total_pages = ceil($total_users / $per_page);
    
    // جلب المستخدمين
    $query = "SELECT * FROM users $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $stmt = $db->prepare($query);
    $final_params = array_merge($params, [$per_page, $offset]);
    $stmt->execute($final_params);
    $users = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error managing users: " . $e->getMessage());
    setAlert('error', 'حدث خطأ أثناء تحميل بيانات المستخدمين');
    $users = [];
    $total_users = 0;
    $total_pages = 1;
}
?>

<div class="row">
    <div class="col-12">
        <h1 class="page-title">
            <i class="bi bi-people"></i> إدارة المستخدمين
        </h1>
        
        <?php if ($action === 'list'): ?>
        <!-- قائمة المستخدمين -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <h5 class="mb-0">قائمة المستخدمين</h5>
                <a href="?action=create" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle"></i> إضافة مستخدم
                </a>
            </div>
            <div class="card-body">
                <!-- شريط البحث والتصفية -->
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-6">
                        <input type="text" 
                               class="form-control" 
                               name="search" 
                               placeholder="بحث بالاسم أو البريد الإلكتروني"
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <select class="form-select" name="user_type">
                            <option value="">جميع الأنواع</option>
                            <option value="admin" <?php echo $user_type === 'admin' ? 'selected' : ''; ?>>مدير</option>
                            <option value="user" <?php echo $user_type === 'user' ? 'selected' : ''; ?>>مستخدم</option>
                            <option value="visitor" <?php echo $user_type === 'visitor' ? 'selected' : ''; ?>>زائر</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> بحث
                        </button>
                    </div>
                </form>

<!-- جدول المستخدمين -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>المستخدم</th>
                                <th>البريد الإلكتروني</th>
                                <th>النوع</th>
                                <th>الحالة</th>
                                <th>التاريخ</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="bi bi-people fs-1 text-muted mb-3"></i>
                                    <p class="text-muted">لا يوجد مستخدمين</p>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                                                 alt="<?php echo htmlspecialchars($user['name']); ?>"
                                                 class="rounded-circle me-2"
                                                 width="40" height="40">
                                            <div>
                                                <div><?php echo htmlspecialchars($user['name']); ?></div>
                                                <small class="text-muted">ID: <?php echo $user['id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    
                                    <td>
                                        <span class="badge bg-<?php echo $user['user_type'] === 'admin' ? 'danger' : 'primary'; ?>">
                                            <?php 
                                            $types = [
                                                'admin' => 'مدير',
                                                'user' => 'مستخدم',
                                                'visitor' => 'زائر'
                                            ];
                                            echo $types[$user['user_type']] ?? $user['user_type'];
                                            ?>
                                        </span>
                                    </td>
                                    
                                    <td>
                                        <?php if ($user['is_active']): ?>
                                        <span class="badge bg-success">نشط</span>
                                        <?php else: ?>
                                        <span class="badge bg-danger">معطل</span>
                                        <?php endif; ?>
                                        
                                        <?php if ($user['email_verified']): ?>
                                        <span class="badge bg-info ms-1">مفعل</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <small class="text-muted">
                                            <?php echo arabicDate($user['created_at'], 'd/m/Y'); ?>
                                        </small>
                                    </td>

<td>
                                        <div class="d-flex gap-2">
                                            <a href="?action=edit&id=<?php echo $user['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary"
                                               title="تعديل">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            
                                            <a href="?action=view&id=<?php echo $user['id']; ?>" 
                                               class="btn btn-sm btn-outline-info"
                                               title="عرض">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button class="btn btn-sm btn-outline-danger"
                                                    onclick="confirmDelete(<?php echo $user['id']; ?>)"
                                                    title="حذف">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <?php endif; ?>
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
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query($_GET); ?>">
                                <i class="bi bi-chevron-right"></i> السابق
                            </a>
                        </li>
                        
                        <?php for ($i = 1;  $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages  ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($_GET); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php elseif ($i == $page - 3 ||  $i == $page + 3): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query($_GET); ?>">
                                التالي <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>


                <!-- الإحصائيات -->
                <div class="row mt-4">
                    <div class="col-md-3 col-6">
                        <div class="card bg-light border-0">
                            <div class="card-body text-center">
                                <div class="text-primary fs-4 fw-bold"><?php echo $total_users; ?></div>
                                <div class="text-muted small">إجمالي المستخدمين</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-6">
                        <div class="card bg-light border-0">
                            <div class="card-body text-center">
                                <?php 
                                $admin_count = $db->query("SELECT COUNT(*) FROM users WHERE user_type = 'admin'")->fetchColumn();
                                ?>
                                <div class="text-danger fs-4 fw-bold"><?php echo $admin_count; ?></div>
                                <div class="text-muted small">المديرين</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-6">
                        <div class="card bg-light border-0">
                            <div class="card-body text-center">
                                <?php 
                                $active_count = $db->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
                                ?>
                                <div class="text-success fs-4 fw-bold"><?php echo $active_count; ?></div>
                                <div class="text-muted small">النشطين</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-6">
                        <div class="card bg-light border-0">
                            <div class="card-body text-center">
                                <?php 
                                $verified_count = $db->query("SELECT COUNT(*) FROM users WHERE email_verified = 1")->fetchColumn();
                                ?>
                                <div class="text-info fs-4 fw-bold"><?php echo $verified_count; ?></div>
                                <div class="text-muted small">المفعلين</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php elseif ($action === 'create' || $action === 'edit'): ?>
        <!-- نموذج إنشاء/تعديل مستخدم -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">
                            <i class="bi bi-person-<?php echo $action === 'create' ? 'plus' : 'lines'; ?>"></i>
                            <?php echo $action === 'create' ? 'إضافة مستخدم جديد' : 'تعديل بيانات المستخدم'; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">الاسم الكامل *</label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="name" 
                                           name="name"

value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>"
                                           required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">البريد الإلكتروني *</label>
                                    <input type="email" 
                                           class="form-control" 
                                           id="email" 
                                           name="email" 
                                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                           required>
                                </div>
                            </div>
                            
                            <?php if ($action === 'create'): ?>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">كلمة المرور *</label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="password" 
                                           name="password" 
                                           required
                                           minlength="6">
                                </div>

<div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">تأكيد كلمة المرور *</label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           required>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="user_type" class="form-label">نوع المستخدم</label>
                                    <select class="form-select" id="user_type" name="user_type">
                                        <option value="user" <?php echo ($user['user_type'] ?? 'user') === 'user' ? 'selected' : ''; ?>>مستخدم</option>
                                        <option value="admin" <?php echo ($user['user_type'] ?? '') === 'admin' ? 'selected' : ''; ?>>مدير</option>
                                        <option value="visitor" <?php echo ($user['user_type'] ?? '') === 'visitor' ? 'selected' : ''; ?>>زائر</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label d-block">الحالة</label>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               id="is_active" 
                                               name="is_active"
                                               <?php echo ($user['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_active">نشط</label>
                                    </div>
                                    
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               id="email_verified" 
                                               name="email_verified"
                                               <?php echo ($user['email_verified'] ?? 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="email_verified">مفعل البريد</label>
                                    </div>
                                </div>
                            </div>

<?php if ($action === 'edit' && isset($user)): ?>
                            <div class="card bg-light mb-3">
                                <div class="card-body">
                                    <h6>معلومات إضافية</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <small class="text-muted">آخر تسجيل دخول:</small>
                                            <div><?php echo !empty($user['last_login']) ? arabicDate($user['last_login']) : 'لم يسجل دخول'; ?></div>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted">تاريخ التسجيل:</small>
                                            <div><?php echo arabicDate($user['created_at']); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between mt-4">
                                <a href="users.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-right"></i> العودة للقائمة
                                </a>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> حفظ
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <?php elseif ($action === 'view' && $id > 0): ?>
        <!-- عرض تفاصيل المستخدم -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">
                            <i class="bi bi-person-badge"></i> تفاصيل المستخدم
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($user)): ?>
                        <div class="row">
                            <!-- الصورة والمعلومات الأساسية -->
                            <div class="col-md-4 text-center mb-4">
                                <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                                     alt="<?php echo htmlspecialchars($user['name']); ?>"
                                     class="rounded-circle img-thumbnail mb-3"
                                     style="width: 150px; height: 150px; object-fit: cover;">
                                
                                <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                                <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                                
                                <div class="mt-3">
                                    <span class="badge bg-<?php echo $user['user_type'] === 'admin' ? 'danger' : 'primary'; ?> fs-6">
                                        <?php echo $user['user_type'] === 'admin' ? 'مدير' : 'مستخدم'; ?>
                                    </span>
                                </div>
                            </div>

<!-- المعلومات التفصيلية -->
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <strong>حالة الحساب:</strong>
                                        <div>
                                            <?php if ($user['is_active']): ?>
                                            <span class="badge bg-success">نشط</span>
                                            <?php else: ?>
                                            <span class="badge bg-danger">معطل</span>
                                            <?php endif; ?>
                                            
                                            <?php if ($user['email_verified']): ?>
                                            <span class="badge bg-info ms-1">مفعل البريد</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <strong>تاريخ التسجيل:</strong>
                                        <div><?php echo arabicDate($user['created_at']); ?></div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <strong>آخر تحديث:</strong>
                                        <div><?php echo arabicDate($user['updated_at']); ?></div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <strong>آخر تسجيل دخول:</strong>
                                        <div><?php echo !empty($user['last_login']) ? arabicDate($user['last_login']) : 'لم يسجل دخول'; ?></div>
                                    </div>
                                    
                                    <?php if (!empty($user['phone'])): ?>
                                    <div class="col-md-6 mb-3">
                                        <strong>رقم الهاتف:</strong>
                                        <div><?php echo htmlspecialchars($user['phone']); ?></div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($user['country'])): ?>
                                    <div class="col-md-6 mb-3">
                                        <strong>البلد:</strong>
                                        <div><?php echo htmlspecialchars($user['country']); ?></div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($user['birthdate'])): ?>
                                    <div class="col-md-6 mb-3">
                                        <strong>تاريخ الميلاد:</strong>
                                        <div><?php echo arabicDate($user['birthdate'], 'd F Y'); ?></div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($user['bio'])): ?>
                                    <div class="col-12 mb-3">
                                        <strong>نبذة:</strong>
                                        <div class="border rounded p-3 bg-light">
                                            <?php echo nl2br(htmlspecialchars($user['bio'])); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>

<!-- إحصائيات المستخدم -->
                                <div class="card bg-light mt-3">
                                    <div class="card-header">
                                        <h6 class="mb-0">إحصائيات المستخدم</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row text-center">
                                            <div class="col-4">
                                                <?php 
                                                $reviews_count = $db->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ?")->execute([$id])->fetchColumn();
                                                ?>
                                                <div class="fs-4 fw-bold text-primary"><?php echo $reviews_count; ?></div>
                                                <div class="small text-muted">التقييمات</div>
                                            </div>
                                            
                                            <div class="col-4">
                                                <?php 
                                                $favorites_count = $db->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?")->execute([$id])->fetchColumn();
                                                ?>
                                                <div class="fs-4 fw-bold text-success"><?php echo $favorites_count; ?></div>
                                                <div class="small text-muted">المفضلة</div>
                                            </div>
                                            
                                            <div class="col-4">
                                                <?php 
                                                $articles_count = $db->prepare("SELECT COUNT(*) FROM articles WHERE author_id = ?")->execute([$id])->fetchColumn();
                                                ?>
                                                <div class="fs-4 fw-bold text-warning"><?php echo $articles_count; ?></div>
                                                <div class="small text-muted">المقالات</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <a href="users.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-right"></i> العودة للقائمة
                            </a>
                            
                            <a href="?action=edit&id=<?php echo $id; ?>" class="btn btn-primary">
                                <i class="bi bi-pencil"></i> تعديل
                            </a>
                        </div>
                        
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-person-x fs-1 text-muted mb-3"></i>
                            <p class="text-muted">المستخدم غير موجود</p>
                            <a href="users.php" class="btn btn-primary">العودة للقائمة</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function confirmDelete(userId) {
    if (confirm('هل أنت متأكد من حذف هذا المستخدم؟\n\nملاحظة: سيتم حذف جميع بياناته بما في ذلك التقييمات والمفضلة.')) {
        window.location.href = 'delete-user.php?id=' + userId;
    }
}
</script>

<?php require_once '../includes/footer.php';
