<?php
/**
 * صفحة تسجيل الدخول
 */

// ===== بداية الملف - لا شيء قبل هذا السطر =====

// بدء الـ Output Buffering
if (!ob_get_level()) {
    ob_start();
}

// تحميل الملفات - المسارات المطلقة
$config_path = dirname(__DIR__) . '/includes/config.php';
if (!file_exists($config_path)) {
    die("❌ خطأ: ملف config.php غير موجود");
}

require_once $config_path;

// بعد config.php، يمكننا استخدام الثوابت
require_once ROOT_PATH . 'includes/functions.php';
require_once ROOT_PATH . 'includes/auth-check.php';
require_once ROOT_PATH . 'includes/session-manager.php';

$page_title = 'تسجيل الدخول';

// التحقق من الجلسة النشطة
checkRememberMe();

// إذا كان المستخدم مسجلاً دخوله بالفعل
if (isLoggedIn()) {
    // تنظيف الـ buffer
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    header('Location: ' . SITE_URL . '/');
    exit;
}

$errors = [];
$email = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من توكن CSRF
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = 'توكن الأمان غير صالح. الرجاء تحديث الصفحة والمحاولة مرة أخرى.';
    }
    
    // الحصول على البيانات
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // التحقق من البيانات
    if (empty($email)) {
        $errors[] = 'البريد الإلكتروني مطلوب';
    } elseif (!validateEmail($email)) {
        $errors[] = 'صيغة البريد الإلكتروني غير صحيحة';
    }
    
    if (empty($password)) {
        $errors[] = 'كلمة المرور مطلوبة';
    }
    
    // إذا لم تكن هناك أخطاء
    if (empty($errors)) {
        try {
            $db = getDB();
            
            // استعلام أكثر أماناً
            $stmt = $db->prepare("
                SELECT id, name, email, password, user_type, is_active, email_verified 
                FROM users 
                WHERE email = ? 
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // التحقق من كلمة المرور
                if (verifyPassword($password, $user['password'])) {
                    // التحقق من حالة الحساب
                    if (!$user['is_active']) {
                        $errors[] = 'حسابك معطل. الرجاء التواصل مع الإدارة.';
                    } elseif (!$user['email_verified']) {
                        $errors[] = 'يرجى تفعيل بريدك الإلكتروني أولاً.';
                    } else {
                        // تسجيل الدخول الناجح
                        loginUser($user['id'], $remember);
                        
                        // تحديث آخر وقت دخول
                        $update_stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                        $update_stmt->execute([$user['id']]);
                        
                        // الحصول على عنوان التوجيه
                        $redirect_url = $_SESSION['redirect_url'] ?? SITE_URL . '/';
                        unset($_SESSION['redirect_url']);
                        
                        // تنظيف الـ buffer قبل التوجيه
                        while (ob_get_level() > 0) {
                            ob_end_clean();
                        }
                        
                        // تخزين رسالة النجاح في الجلسة
                        $_SESSION['login_success'] = 'مرحباً بك ' . htmlspecialchars($user['name']) . '!';
                        
                        // التوجيه
                        header('Location: ' . $redirect_url);
                        exit;
                    }
                } else {
                    // كلمة مرور خاطئة - تأخير بسيط لأغراض الأمان
                    sleep(1);
                    $errors[] = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
                }
            } else {
                // حساب غير موجود
                sleep(1);
                $errors[] = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
            }

} catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء محاولة تسجيل الدخول. الرجاء المحاولة لاحقاً.';
        }
    }
    
    // إذا كانت هناك أخطاء، احفظها في الجلسة
    if (!empty($errors)) {
        $_SESSION['login_errors'] = $errors;
        $_SESSION['login_email'] = $email;
        
        // تنظيف الـ buffer قبل إعادة التوجيه
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        
        // إعادة التوجيه لنفس الصفحة
        header('Location: ' . SITE_URL . '/auth/login.php');
        exit;
    }
}

// جلب الأخطاء من الجلسة إذا كانت موجودة
if (isset($_SESSION['login_errors'])) {
    $errors = $_SESSION['login_errors'];
    unset($_SESSION['login_errors']);
}

if (isset($_SESSION['login_email'])) {
    $email = $_SESSION['login_email'];
    unset($_SESSION['login_email']);
}

// جلب رسالة النجاح من الجلسة
$success_message = $_SESSION['login_success'] ?? null;
if (isset($_SESSION['login_success'])) {
    unset($_SESSION['login_success']);
}

// تحميل الهيدر
require_once ROOT_PATH . 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-primary text-white py-4">
                    <div class="text-center">
                        <h1 class="h3 mb-2">
                            <i class="bi bi-box-arrow-in-right me-2"></i> تسجيل الدخول
                        </h1>
                        <p class="mb-0 opacity-75">مرحباً بك مجدداً في منصة السياحة العربية</p>
                    </div>
                </div>
                
                <div class="card-body p-4 p-md-5">
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
                            <div>
                                <?php foreach ($errors as $error): ?>
                                <div class="mb-1"><?php echo htmlspecialchars($error); ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="login-form" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <!-- حقل البريد الإلكتروني -->
                        <div class="mb-4">
                            <label for="email" class="form-label fw-bold">
                                <i class="bi bi-envelope me-2"></i>البريد الإلكتروني
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="email" 
                                       class="form-control form-control-lg <?php echo !empty($errors) ? 'is-invalid' : ''; ?>"

id="email" 
                                       name="email"
                                       value="<?php echo htmlspecialchars($email); ?>"
                                       required
                                       autocomplete="email"
                                       autofocus
                                       placeholder="أدخل بريدك الإلكتروني">
                                <div class="invalid-feedback">
                                    يرجى إدخال بريد إلكتروني صحيح
                                </div>
                            </div>
                        </div>
                        
                        <!-- حقل كلمة المرور -->
                        <div class="mb-4">
                            <label for="password" class="form-label fw-bold">
                                <i class="bi bi-key me-2"></i>كلمة المرور
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" 
                                       class="form-control form-control-lg <?php echo !empty($errors) ? 'is-invalid' : ''; ?>" 
                                       id="password" 
                                       name="password" 
                                       required
                                       autocomplete="current-password"
                                       placeholder="أدخل كلمة المرور">
                                <button type="button" class="btn btn-outline-secondary" id="toggle-password">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <div class="invalid-feedback">
                                    يرجى إدخال كلمة المرور
                                </div>
                            </div>
                            <div class="mt-2 text-end">
                                <a href="forgot-password.php" class="text-decoration-none small">
                                    <i class="bi bi-question-circle me-1"></i>نسيت كلمة المرور؟
                                </a>
                            </div>
                        </div>
                        
                        <!-- خيار تذكرني -->
                        <div class="mb-4 form-check">
                            <input type="checkbox" 
                                   class="form-check-input" 
                                   id="remember" 
                                   name="remember"
                                   <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="remember">
                                <i class="bi bi-check2-square me-1"></i>تذكرني على هذا الجهاز
                            </label>
                        </div>
                        
                        <!-- زر تسجيل الدخول -->
                        <div class="d-grid mb-4">
                            <button type="submit" class="btn btn-primary btn-lg py-3" id="login-btn">
                                <i class="bi bi-box-arrow-in-right me-2"></i>تسجيل الدخول
                            </button>
                        </div>
                        
                        <!-- رابط إنشاء حساب جديد -->
                        <div class="text-center pt-4 border-top">
                            <p class="mb-3">ليس لديك حساب؟</p>
                            <a href="register.php" class="btn btn-outline-primary px-4">
                                <i class="bi bi-person-plus me-2"></i>إنشاء حساب جديد
                            </a>
                        </div>
                    </form>

<!-- أو تسجيل الدخول باستخدام -->
                    <div class="text-center mt-5 pt-4 border-top">
                        <p class="text-muted mb-3">أو سجل الدخول باستخدام</p>
                        <div class="d-flex justify-content-center gap-3">
                            <button type="button" class="btn btn-outline-danger btn-sm" disabled>
                                <i class="bi bi-google me-1"></i>جوجل
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm" disabled>
                                <i class="bi bi-facebook me-1"></i>فيسبوك
                            </button>
                            <button type="button" class="btn btn-outline-dark btn-sm" disabled>
                                <i class="bi bi-twitter me-1"></i>تويتر
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- قسم معلومات الاختبار (في وضع التطوير فقط) -->
                <?php if (DEBUG_MODE): ?>
                <div class="card-footer bg-light">
                    <div class="alert alert-info mb-0">
                        <h6 class="alert-heading">
                            <i class="bi bi-info-circle me-2"></i>معلومات تسجيل الدخول للاختبار
                        </h6>
                        <div class="row mt-3">
                            <div class="col-md-6 mb-2">
                                <div class="card border-primary">
                                    <div class="card-body py-2">
                                        <small><strong>المدير:</strong></small><br>
                                        <code class="small">admin@tourism.com</code><br>
                                        <code class="small">Admin@123</code>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="card border-success">
                                    <div class="card-body py-2">
                                        <small><strong>المستخدم:</strong></small><br>
                                        <code class="small">user@example.com</code><br>
                                        <code class="small">Admin@123</code>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // إظهار/إخفاء كلمة المرور
    const togglePassword = document.getElementById('toggle-password');
    const passwordInput = document.getElementById('password');
    const loginForm = document.getElementById('login-form');
    const loginBtn = document.getElementById('login-btn');
    
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            const icon = this.querySelector('i');
            icon.classList.toggle('bi-eye');
            icon.classList.toggle('bi-eye-slash');
        });
    }
    
    // التحقق من النموذج
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value.trim();
            let isValid = true;
            
            // التحقق من البريد الإلكتروني
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!email) {
                document.getElementById('email').classList.add('is-invalid');
                isValid = false;

} else if (!emailRegex.test(email)) {
                document.getElementById('email').classList.add('is-invalid');
                isValid = false;
            } else {
                document.getElementById('email').classList.remove('is-invalid');
            }
            
            // التحقق من كلمة المرور
            if (!password) {
                document.getElementById('password').classList.add('is-invalid');
                isValid = false;
            } else {
                document.getElementById('password').classList.remove('is-invalid');
            }
            
            if (!isValid) {
                e.preventDefault();
                return false;
            }
            
            // تعطيل الزر أثناء الإرسال
            if (loginBtn) {
                loginBtn.disabled = true;
                loginBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>جاري تسجيل الدخول...';
            }
            
            return true;
        });
    }
    
    // إعادة تمكين الزر إذا عاد المستخدم (في حالة وجود أخطاء)
    window.addEventListener('pageshow', function() {
        if (loginBtn) {
            loginBtn.disabled = false;
            loginBtn.innerHTML = '<i class="bi bi-box-arrow-in-right me-2"></i>تسجيل الدخول';
        }
    });
    
    // إخفاء رسائل التنبيه بعد 5 ثوانٍ
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            const bsAlert = new bootstrap.Alert(alert);
            setTimeout(() => bsAlert.close(), 5000);
        });
    }, 5000);
    
    // التركيز التلقائي على حقل البريد الإلكتروني
    const emailField = document.getElementById('email');
    if (emailField) {
        emailField.focus();
    }
});
</script>

<style>
.card {
    border-radius: 15px;
    border: none;
}

.card-header {
    border-radius: 15px 15px 0 0 !important;
    border-bottom: none;
}

.input-group-text {
    border-right: none;
    border-left: 1px solid #ced4da;
}

.input-group .form-control {
    border-left: none;
    border-right: 1px solid #ced4da;
}

.input-group .btn-outline-secondary {
    border-left: none;
}

.form-control-lg {
    padding: 0.75rem 1rem;
}

.btn-lg {
    padding: 0.75rem 1.5rem;
    font-weight: 500;
}

#toggle-password {
    min-width: 50px;
}

.spinner-border {
    width: 1rem;
    height: 1rem;
    vertical-align: middle;
}

.border-primary {
    border-color: #3498db !important;
}

.border-success {
    border-color: #27ae60 !important;
}

code {
    color: #e83e8c;
    word-break: break-all;
}

@media (max-width: 768px) {
    .card-body {
        padding: 1.5rem !important;
    }
    
    .btn-lg {
        padding: 0.65rem 1rem;
    }
}
</style>

<?php 
// تحميل الفوتر
require_once ROOT_PATH . 'includes/footer.php';

// تنظيف الـ buffer
while (ob_get_level() > 0) {
    ob_end_flush();
}
