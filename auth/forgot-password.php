<?php
$page_title = 'استعادة كلمة المرور';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// إذا كان المستخدم مسجلاً دخوله بالفعل
if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/');
    exit;
}

$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من توكن CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'توكن الأمان غير صالح';
    }
    
    $email = sanitize($_POST['email'] ?? '');
    
    if (empty($email) || !validateEmail($email)) {
        $errors[] = 'البريد الإلكتروني غير صالح';
    }
    
    if (empty($errors)) {
        try {
            $db = getDB();
            
            // التحقق من وجود المستخدم
            $stmt = $db->prepare("SELECT id, name, email FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // إنشاء توكن استعادة
                $reset_token = generateToken();
                $reset_token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // حفظ التوكن في قاعدة البيانات
                $stmt = $db->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
                $stmt->execute([$reset_token, $reset_token_expiry, $user['id']]);
                
                // هنا يمكن إرسال بريد الاستعادة
                // لأغراض العرض، سنضيف رسالة فقط
                setAlert('success', 'تم إرسال رابط استعادة كلمة المرور إلى بريدك الإلكتروني.');
                $success = true;
            } else {
                setAlert('info', 'إذا كان البريد الإلكتروني موجوداً في نظامنا، سيصلك رابط الاستعادة.');
                $success = true; // لأغراض الأمان، لا نظهر خطأ
            }
        } catch (PDOException $e) {
            error_log("Forgot password error: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء معالجة طلبك. الرجاء المحاولة لاحقاً.';
        }
    }
    
    if (!empty($errors)) {
        foreach ($errors as $error) {
            setAlert('error', $error);
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-5">
                <h1 class="text-center mb-4">
                    <i class="bi bi-key"></i> استعادة كلمة المرور
                </h1>
                
                <p class="text-center text-muted mb-4">
                    أدخل بريدك الإلكتروني وسنرسل لك رابطاً لاستعادة كلمة المرور
                </p>
                
                <?php if (!$success): ?>
                <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">البريد الإلكتروني</label>
                        <input type="email" 
                               class="form-control" 
                               id="email" 
                               name="email" 
                               required
                               autofocus>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 btn-lg mb-3">
                        <i class="bi bi-send"></i> إرسال رابط الاستعادة
                    </button>
                    
                    <div class="text-center">
                        <p class="mb-0">
                            تذكرت كلمة المرور؟

<a href="login.php" class="text-decoration-none fw-bold">
                                تسجيل الدخول
                            </a>
                        </p>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php';
