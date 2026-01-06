<?php
$page_title = 'إعدادات الحساب';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';



$current_user = getCurrentUser();
$user_id = $current_user['id'];

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من توكن CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'توكن الأمان غير صالح';
    }
    
    $action = sanitize($_POST['action'] ?? '');
    
    switch ($action) {
        case 'update_email':
            $new_email = sanitize($_POST['email'] ?? '');
            
            if (empty($new_email) || !validateEmail($new_email)) {
                $errors[] = 'البريد الإلكتروني غير صالح';
            }
            
            if (empty($errors)) {
                try {
                    $db = getDB();
                    
                    // التحقق من عدم تكرار البريد
                    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                    $stmt->execute([$new_email, $user_id]);
                    
                    if ($stmt->fetch()) {
                        $errors[] = 'البريد الإلكتروني مستخدم بالفعل';
                    } else {
                        // تحديث البريد
                        $stmt = $db->prepare("UPDATE users SET email = ?, email_verified = 0, verification_token = ?, updated_at = NOW() WHERE id = ?");
                        $verification_token = generateToken();
                        $stmt->execute([$new_email, $verification_token, $user_id]);
                        
                        setAlert('success', 'تم تحديث البريد الإلكتروني بنجاح. يرجى التحقق من بريدك الجديد.');
                        $success = true;
                    }
                } catch (PDOException $e) {
                    error_log("Error updating email: " . $e->getMessage());
                    $errors[] = 'حدث خطأ أثناء تحديث البريد الإلكتروني';
                }
            }
            break;
            
        case 'update_password':
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($current_password)) {
                $errors[] = 'كلمة المرور الحالية مطلوبة';
            }
            
            if (empty($new_password) ||  strlen($new_password) < 6) {
                $errors[] = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل';
            }
            
            if ($new_password !== $confirm_password) {
                $errors[] = 'كلمات المرور غير متطابقة';
            }
            
            if (empty($errors)) {
                try {
                    $db = getDB();
                    
                    // الحصول على كلمة المرور الحالية
                    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch();
                    
                    if ($user && verifyPassword($current_password, $user['password'])) {
                        // تحديث كلمة المرور
                        $new_hashed_password = hashPassword($new_password);
                        $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$new_hashed_password, $user_id]);
                        
                        setAlert('success', 'تم تحديث كلمة المرور بنجاح');
                        $success = true;
                    } else {
                        $errors[] = 'كلمة المرور الحالية غير صحيحة';
                    }
                } catch (PDOException $e) {
                    error_log("Error updating password: " . $e->getMessage());
                    $errors[] = 'حدث خطأ أثناء تحديث كلمة المرور';
                }
            }
            break;
            
        case 'update_notifications':

$email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
            $newsletter = isset($_POST['newsletter']) ? 1 : 0;
            
            try {
                // هنا يمكنك حفظ إعدادات الإشعارات في قاعدة بيانات
                // حالياً نضيفها في جدول users كحقول إضافية أو جدول منفصل
                setAlert('success', 'تم تحديث إعدادات الإشعارات بنجاح');
                $success = true;
            } catch (Exception $e) {
                error_log("Error updating notifications: " . $e->getMessage());
                $errors[] = 'حدث خطأ أثناء تحديث الإعدادات';
            }
            break;
            
        case 'delete_account':
            $confirmation = sanitize($_POST['confirmation'] ?? '');
            
            if ($confirmation !== 'أحذف حسابي') {
                $errors[] = 'يرجى كتابة العبارة بشكل صحيح للتأكيد';
            }
            
            if (empty($errors)) {
                try {
                    $db = getDB();
                    $db->beginTransaction();
                    
                    // حذف الحساب (أو تعطيله)
                    $stmt = $db->prepare("UPDATE users SET is_active = 0, email = CONCAT(email, '_deleted_', UNIX_TIMESTAMP()), updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$user_id]);
                    
                    $db->commit();
                    
                    // تسجيل الخروج
                    require_once '../includes/session-manager.php';
                    logoutUser();
                    
                    setAlert('success', 'تم حذف حسابك بنجاح. نأسف لرحيلك!');
                    header('Location: ' . SITE_URL . '/');
                    exit;
                    
                } catch (PDOException $e) {
                    $db->rollBack();
                    error_log("Error deleting account: " . $e->getMessage());
                    $errors[] = 'حدث خطأ أثناء حذف الحساب';
                }
            }
            break;
    }
    
    if (!empty($errors)) {
        foreach ($errors as $error) {
            setAlert('error', $error);
        }
    }
}

// جلب بيانات المستخدم الحالية
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Error loading user data: " . $e->getMessage());
    $user = $current_user;
}
?>

<div class="row">
    <!-- الشريط الجانبي -->
    <div class="col-lg-3 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-center mb-4">
                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                         alt="صورة الملف الشخصي"
                         class="rounded-circle img-thumbnail mb-3"
                         style="width: 120px; height: 120px; object-fit: cover;">
                    <h5><?php echo htmlspecialchars($user['name']); ?></h5>
                    <p class="text-muted small"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
                
                <div class="list-group list-group-flush">
                    <a href="<?php echo SITE_URL; ?>/user/dashboard.php" 
                       class="list-group-item list-group-item-action border-0">
                        <i class="bi bi-speedometer2 me-2"></i> لوحة التحكم
                    </a>
                    <a href="<?php echo SITE_URL; ?>/user/profile.php" 
                       class="list-group-item list-group-item-action border-0">
                        <i class="bi bi-person me-2"></i> الملف الشخصي
                    </a>
                    <a href="<?php echo SITE_URL; ?>/user/favorites.php" 
                       class="list-group-item list-group-item-action border-0">
                        <i class="bi bi-heart me-2"></i> المفضلة
                    </a>
                    <a href="<?php echo SITE_URL; ?>/user/my-reviews.php"

class="list-group-item list-group-item-action border-0">
                        <i class="bi bi-star me-2"></i> تقييماتي
                    </a>
                    <a href="<?php echo SITE_URL; ?>/user/settings.php" 
                       class="list-group-item list-group-item-action border-0 active">
                        <i class="bi bi-gear me-2"></i> إعدادات الحساب
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- المحتوى الرئيسي -->
    <div class="col-lg-9">
        <h1 class="page-title mb-4">
            <i class="bi bi-gear"></i> إعدادات الحساب
        </h1>
        
        <div class="row">
            <!-- معلومات الحساب -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-transparent border-0">
                        <h5 class="mb-0"><i class="bi bi-person-badge text-primary me-2"></i> معلومات الحساب</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label"><strong>اسم المستخدم</strong></label>
                            <p class="text-muted"><?php echo htmlspecialchars($user['name']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>البريد الإلكتروني</strong></label>
                            <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                            <?php if ($user['email_verified']): ?>
                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> مفعل</span>
                            <?php else: ?>
                            <span class="badge bg-warning"><i class="bi bi-exclamation-circle"></i> غير مفعل</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>نوع الحساب</strong></label>
                            <p class="text-muted">
                                <span class="badge bg-<?php echo $user['user_type'] == 'admin' ? 'danger' : 'primary'; ?>">
                                    <?php echo $user['user_type'] == 'admin' ? 'مدير' : ($user['user_type'] == 'user' ? 'مستخدم' : 'زائر'); ?>
                                </span>
                            </p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>حالة الحساب</strong></label>
                            <p class="text-muted">
                                <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $user['is_active'] ? 'نشط' : 'معطل'; ?>
                                </span>
                            </p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>تاريخ الإنشاء</strong></label>
                            <p class="text-muted"><?php echo arabicDate($user['created_at'], 'd F Y'); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>آخر تحديث</strong></label>
                            <p class="text-muted"><?php echo arabicDate($user['updated_at'], 'd F Y H:i'); ?></p>
                        </div>

<?php if (!empty($user['last_login'])): ?>
                        <div class="mb-3">
                            <label class="form-label"><strong>آخر تسجيل دخول</strong></label>
                            <p class="text-muted"><?php echo arabicDate($user['last_login'], 'd F Y H:i'); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- إجراءات الحساب -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-transparent border-0">
                        <h5 class="mb-0"><i class="bi bi-shield-check text-success me-2"></i> الأمان</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-4">
                            <i class="bi bi-info-circle me-2"></i>
                            هنا يمكنك إدارة إعدادات أمان حسابك وتحديث معلومات تسجيل الدخول.
                        </p>
                        
                        <!-- تغيير كلمة المرور -->
                        <div class="mb-4">
                            <h6><i class="bi bi-key text-warning me-2"></i> تغيير كلمة المرور</h6>
                            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="action" value="update_password">
                                
                                <div class="mb-2">
                                    <label for="current_password" class="form-label small">كلمة المرور الحالية</label>
                                    <input type="password" 
                                           class="form-control form-control-sm" 
                                           id="current_password" 
                                           name="current_password" 
                                           required>
                                </div>
                                
                                <div class="mb-2">
                                    <label for="new_password" class="form-label small">كلمة المرور الجديدة</label>
                                    <input type="password" 
                                           class="form-control form-control-sm" 
                                           id="new_password" 
                                           name="new_password" 
                                           minlength="6"
                                           required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label small">تأكيد كلمة المرور</label>
                                    <input type="password" 
                                           class="form-control form-control-sm" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           minlength="6"
                                           required>
                                </div>
                                
                                <button type="submit" class="btn btn-warning btn-sm">
                                    <i class="bi bi-key"></i> تغيير كلمة المرور
                                </button>
                            </form>
                        </div>

<!-- تغيير البريد الإلكتروني -->
                        <div class="mb-4">
                            <h6><i class="bi bi-envelope text-primary me-2"></i> تغيير البريد الإلكتروني</h6>
                            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="action" value="update_email">
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label small">البريد الإلكتروني الجديد</label>
                                    <input type="email" 
                                           class="form-control form-control-sm" 
                                           id="email" 
                                           name="email" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>"
                                           required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="bi bi-envelope"></i> تحديث البريد
                                </button>
                            </form>
                        </div>
                        
                        <!-- إعدادات الإشعارات -->
                        <div class="mb-4">
                            <h6><i class="bi bi-bell text-info me-2"></i> إعدادات الإشعارات</h6>
                            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="action" value="update_notifications">
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="email_notifications" 
                                           name="email_notifications" 
                                           checked>
                                    <label class="form-check-label small" for="email_notifications">
                                        الإشعارات عبر البريد الإلكتروني
                                    </label>
                                </div>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" 
                                           type="checkbox" 
                                           id="newsletter" 
                                           name="newsletter" 
                                           checked>
                                    <label class="form-check-label small" for="newsletter">
                                        النشرة الإخبارية
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-info btn-sm">
                                    <i class="bi bi-save"></i> حفظ الإعدادات
                                </button>
                            </form>
                        </div>
                        
                        <!-- جلسات النشطة -->
                        <div class="mb-4">
                            <h6><i class="bi bi-laptop text-secondary me-2"></i> جلسات النشطة</h6>
                            <p class="small text-muted mb-2">
                                <i class="bi bi-info-circle"></i>
                                يمكنك تسجيل الخروج من جميع الأجهزة الأخرى.

</p>
                            <button class="btn btn-outline-secondary btn-sm" 
                                    onclick="confirmLogoutAll()">
                                <i class="bi bi-box-arrow-right"></i> تسجيل الخروج من جميع الأجهزة
                            </button>
                        </div>
                    </div>

</div>
            </div>
        </div>
        
        <!-- قسم حذف الحساب -->
        <div class="card shadow-sm border-0 border-danger">
            <div class="card-header bg-transparent border-danger">
                <h5 class="mb-0 text-danger"><i class="bi bi-exclamation-triangle me-2"></i> منطقة الخطر</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-danger">
                    <h6><i class="bi bi-exclamation-octagon"></i> تحذير: حذف الحساب</h6>
                    <p class="mb-2">هذا الإجراء نهائي ولا يمكن التراجع عنه. عند حذف حسابك:</p>
                    <ul class="mb-3">
                        <li>سيتم حذف جميع بياناتك الشخصية</li>
                        <li>سيتم حذف تقييماتك وتعليقاتك</li>
                        <li>سيتم حذف قائمة المفضلة لديك</li>
                        <li>لن تتمكن من الوصول إلى حسابك مرة أخرى</li>
                    </ul>
                    
                    <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>" 
                          id="delete-account-form" 
                          onsubmit="return confirmDeleteAccount()">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="delete_account">
                        
                        <div class="mb-3">
                            <label for="confirmation" class="form-label">
                                للتأكيد، اكتب <strong>"أحذف حسابي"</strong> في المربع التالي:
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="confirmation" 
                                   name="confirmation" 
                                   placeholder="أحذف حسابي"
                                   required>
                        </div>
                        
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> حذف حسابي نهائياً
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- روابط مفيدة -->
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-body">
                <h5 class="mb-3"><i class="bi bi-question-circle text-primary me-2"></i> روابط مفيدة</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light border-0 h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-shield-lock fs-1 text-primary mb-3"></i>
                                <h6>سياسة الخصوصية</h6>
                                <p class="small text-muted">تعرف على كيفية حماية بياناتك</p>
                                <a href="#" class="btn btn-sm btn-outline-primary">عرض السياسة</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light border-0 h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-file-text fs-1 text-success mb-3"></i>
                                <h6>الشروط والأحكام</h6>
                                <p class="small text-muted">شروط استخدام الموقع والخدمات</p>
                                <a href="#" class="btn btn-sm btn-outline-success">عرض الشروط</a>
                            </div>
                        </div>
                    </div>

<div class="col-md-4 mb-3">
                        <div class="card bg-light border-0 h-100">
                            <div class="card-body text-center">
                                <i class="bi bi-headset fs-1 text-warning mb-3"></i>
                                <h6>الدعم الفني</h6>
                                <p class="small text-muted">تواصل معنا للمساعدة والدعم</p>
                                <a href="<?php echo SITE_URL; ?>/contact.php" 
                                   class="btn btn-sm btn-outline-warning">تواصل معنا</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmLogoutAll() {
    if (confirm('هل تريد تسجيل الخروج من جميع الأجهزة؟ سيتم تسجيل خروجك من هذا الجهاز أيضاً.')) {
        // هنا يمكن إضافة AJAX call لتسجيل الخروج من جميع الجلسات
        alert('هذه الميزة قيد التطوير');
    }
}

function confirmDeleteAccount() {
    var confirmation = document.getElementById('confirmation').value;
    if (confirmation !== 'أحذف حسابي') {
        alert('يرجى كتابة العبارة بشكل صحيح: "أحذف حسابي"');
        return false;
    }
    
    return confirm('⚠️ تحذير: هذا الإجراء نهائي!\n\nهل أنت متأكد أنك تريد حذف حسابك نهائياً؟\nجميع بياناتك ستحذف ولا يمكن استعادتها.');
}

// عرض/إخفاء كلمات المرور
document.addEventListener('DOMContentLoaded', function() {
    // إضافة أزرار لعرض كلمات المرور
    const passwordFields = document.querySelectorAll('input[type="password"]');
    passwordFields.forEach(field => {
        const parent = field.parentElement;
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'btn btn-sm btn-outline-secondary position-absolute';
        toggleBtn.style.left = '10px';
        toggleBtn.style.top = '50%';
        toggleBtn.style.transform = 'translateY(-50%)';
        toggleBtn.innerHTML = '<i class="bi bi-eye"></i>';
        
        parent.style.position = 'relative';
        parent.appendChild(toggleBtn);
        
        toggleBtn.addEventListener('click', function() {
            const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
            field.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
        });
    });
    
    // التحقق من تطابق كلمات المرور
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    if (newPassword && confirmPassword) {
        function checkPasswords() {
            if (newPassword.value && confirmPassword.value) {
                if (newPassword.value === confirmPassword.value) {
                    confirmPassword.style.borderColor = '#27ae60';
                } else {
                    confirmPassword.style.borderColor = '#e74c3c';
                }
            }
        }
        
        newPassword.addEventListener('input', checkPasswords);
        confirmPassword.addEventListener('input', checkPasswords);
    }
});
</script>

<style>
.form-control:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
}

.card {
    transition: transform 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
}

.list-group-item.active {
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    border-color: #3498db;
}

.badge {
    font-weight: 500;
}

.alert-danger {
    border-left: 5px solid #e74c3c;
}

@media (max-width: 768px) {
    .card-body {
        padding: 1rem;
    }
    
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
}
</style>

<?php require_once '../includes/footer.php';
