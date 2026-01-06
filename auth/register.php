<?php
$page_title = 'إنشاء حساب جديد';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';
require_once '../includes/session-manager.php';

// التحقق من الجلسة النشطة
checkRememberMe();

// إذا كان المستخدم مسجلاً دخوله بالفعل
if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/');
    exit;
}

// التحقق من السماح بالتسجيلات
$settings = getSiteSettings();
if (!$settings['allow_registration'] ?? true) {
    setAlert('error', 'التسجيلات مغلقة حالياً. الرجاء المحاولة لاحقاً.');
    header('Location: ' . SITE_URL . '/');
    exit;
}

$errors = [];
$success = false;
$form_data = [
    'name' => '',
    'email' => '',
    'birthdate' => '',
    'phone' => '',
    'country' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من توكن CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'توكن الأمان غير صالح';
    }
    
    // الحصول على البيانات
    $form_data['name'] = sanitize($_POST['name'] ?? '');
    $form_data['email'] = sanitize($_POST['email'] ?? '');
    $form_data['birthdate'] = $_POST['birthdate'] ?? '';
    $form_data['phone'] = sanitize($_POST['phone'] ?? '');
    $form_data['country'] = sanitize($_POST['country'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // التحقق من البيانات
    if (empty($form_data['name']) ||  strlen($form_data['name']) < 3) {
        $errors[] = 'الاسم يجب أن يكون 3 أحرف على الأقل';
    }
    
    if (empty($form_data['email']) || !validateEmail($form_data['email'])) {
        $errors[] = 'البريد الإلكتروني غير صالح';
    }
    
    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'كلمات المرور غير متطابقة';
    }
    
    // التحقق من تاريخ الميلاد إذا كان موجوداً
    if (!empty($form_data['birthdate'])) {
        $birthdate = DateTime::createFromFormat('Y-m-d', $form_data['birthdate']);
        if (!$birthdate || $birthdate > new DateTime('-10 years')) {
            $errors[] = 'تاريخ الميلاد غير صالح';
        }
    }
    
    // التحقق من البريد الإلكتروني المكرر
    if (empty($errors)) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$form_data['email']]);
            
            if ($stmt->fetch()) {
                $errors[] = 'البريد الإلكتروني مستخدم بالفعل';
            }
        } catch (PDOException $e) {
            error_log("Registration check error: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء التحقق من البيانات. الرجاء المحاولة لاحقاً.';
        }
    }
    
    // إذا لم تكن هناك أخطاء
    if (empty($errors)) {
        try {
            $db = getDB();
            $db->beginTransaction();
            
            // إنشاء رمز التحقق إذا كان مطلوباً
            $verification_token = null;
            $email_verified = false;
            
            if ($settings['require_email_verification'] ?? false) {
                $verification_token = generateToken();
                $email_verified = false;
            } else {
                $email_verified = true;
            }
            
            // إضافة المستخدم
            $stmt = $db->prepare("INSERT INTO users (name, email, password, birthdate, phone, country, email_verified, verification_token) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $hashed_password = hashPassword($password);
            $stmt->execute([
                $form_data['name'],
                $form_data['email'],
                $hashed_password,
                $form_data['birthdate'] ?: null,
                $form_data['phone'] ?: null,
                $form_data['country'] ?: null,
                $email_verified,
                $verification_token
            ]);
            
            $user_id = $db->lastInsertId();

// إذا كان التحقق مطلوباً، إرسال بريد التحقق
            if ($verification_token) {
                // هنا يمكن إرسال بريد التحقق
                // لأغراض العرض، سنضيف رسالة فقط
                setAlert('success', 'تم إنشاء الحساب بنجاح! يرجى تفعيل حسابك عبر البريد الإلكتروني.');
            } else {
                // تسجيل الدخول تلقائياً
                loginUser($user_id);
                setAlert('success', 'مرحباً بك ' . htmlspecialchars($form_data['name']) . '! تم إنشاء حسابك بنجاح.');
            }
            
            $db->commit();
            $success = true;
            
            // التوجيه بعد التسجيل
            if ($email_verified) {
                header('Location: ' . SITE_URL . '/');
                exit;
            }
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Registration error: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء إنشاء الحساب. الرجاء المحاولة لاحقاً.';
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
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-5">
                <h1 class="text-center mb-4">
                    <i class="bi bi-person-plus"></i> إنشاء حساب جديد
                </h1>
                
                <?php if (!$success): ?>
                <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">الاسم الكامل *</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo htmlspecialchars($form_data['name']); ?>"
                                   required
                                   autofocus>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني *</label>
                            <input type="email" 
                                   class="form-control" 
                                   id="email" 
                                   name="email" 
                                   value="<?php echo htmlspecialchars($form_data['email']); ?>"
                                   required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">كلمة المرور *</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   required
                                   minlength="6">
                            <div class="form-text">6 أحرف على الأقل</div>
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

<div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="birthdate" class="form-label">تاريخ الميلاد</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="birthdate" 
                                   name="birthdate" 
                                   value="<?php echo htmlspecialchars($form_data['birthdate']); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">رقم الهاتف</label>
                            <input type="tel" 
                                   class="form-control" 
                                   id="phone" 
                                   name="phone" 
                                   value="<?php echo htmlspecialchars($form_data['phone']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="country" class="form-label">البلد</label>
                        <select class="form-select" id="country" name="country">
                            <option value="">اختر البلد</option>
                            <option value="السعودية" <?php echo $form_data['country'] == 'السعودية' ? 'selected' : ''; ?>>السعودية</option>
                            <option value="مصر" <?php echo $form_data['country'] == 'مصر' ? 'selected' : ''; ?>>مصر</option>
                            <option value="الإمارات" <?php echo $form_data['country'] == 'الإمارات' ? 'selected' : ''; ?>>الإمارات</option>
                            <option value="الأردن" <?php echo $form_data['country'] == 'الأردن' ? 'selected' : ''; ?>>الأردن</option>
                            <option value="لبنان" <?php echo $form_data['country'] == 'لبنان' ? 'selected' : ''; ?>>لبنان</option>
                            <option value="الكويت" <?php echo $form_data['country'] == 'الكويت' ? 'selected' : ''; ?>>الكويت</option>
                            <option value="عُمان" <?php echo $form_data['country'] == 'عُمان' ? 'selected' : ''; ?>>عُمان</option>
                            <option value="قطر" <?php echo $form_data['country'] == 'قطر' ? 'selected' : ''; ?>>قطر</option>
                            <option value="البحرين" <?php echo $form_data['country'] == 'البحرين' ? 'selected' : ''; ?>>البحرين</option>
                        </select>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" 
                               class="form-check-input" 
                               id="terms" 
                               name="terms" 
                               required>
                        <label class="form-check-label" for="terms">
                            أوافق على <a href="#" class="text-decoration-none">الشروط والأحكام</a> و 
                            <a href="#" class="text-decoration-none">سياسة الخصوصية</a>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 btn-lg mb-3">
                        <i class="bi bi-person-plus"></i> إنشاء الحساب
                    </button>
                    
                    <div class="text-center">
                        <p class="mb-0">
                            لديك حساب بالفعل؟ 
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
