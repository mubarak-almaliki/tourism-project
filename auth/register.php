<?php
ob_start();
$page_title = 'إنشاء حساب جديد';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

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
            
            // ✅ تحديد user_type = 'user' عند التسجيل
            $stmt = $db->prepare("INSERT INTO users (name, email, password, birthdate, phone, country, email_verified, verification_token, user_type) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $hashed_password = hashPassword($password);
            $stmt->execute([
                $form_data['name'],
                $form_data['email'],
                $hashed_password,
                $form_data['birthdate'] ?: null,
                $form_data['phone'] ?: null,
                $form_data['country'] ?: null,
                $email_verified,
                $verification_token,
                'user'  // ⬅️ تحديد النوع كمستخدم
            ]);
            
            $user_id = $db->lastInsertId();

            // إذا كان التحقق مطلوباً، إرسال بريد التحقق
            if ($verification_token) {
                setAlert('success', 'تم إنشاء الحساب بنجاح! يرجى تفعيل حسابك عبر البريد الإلكتروني.');
            } else {
                // ✅ تسجيل الدخول مع تحديد user_type
                loginUser($user_id, 'user');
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

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب جديد - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: fadeIn 0.8s ease-out;
        }
        
        .register-header {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        
        .register-body {
            padding: 2.5rem;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 0.8rem 1rem;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #495057;
        }
        
        .btn-register {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            border: none;
            padding: 1rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }
        
        .login-link {
            color: #4361ee;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .login-link:hover {
            color: #3a0ca3;
            text-decoration: underline;
        }
        
        .terms-link {
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .terms-link:hover {
            color: #4361ee;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 5px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .strength-weak { background: #dc3545; }
        .strength-medium { background: #ffc107; }
        .strength-strong { background: #28a745; }
        
        @media (max-width: 768px) {
            .register-body {
                padding: 1.5rem;
            }
            
            .register-header {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-6">
                <div class="register-card">
                    <!-- رأس البطاقة -->
                    <div class="register-header">
                        <div class="display-6 mb-3">
                            <i class="bi bi-person-plus-fill"></i>
                        </div>
                        <h1 class="mb-2">انضم إلينا</h1>
                        <p class="mb-0 opacity-75">أنشئ حسابك وابدأ رحلتك السياحية</p>
                    </div>
                    
                    <!-- جسم البطاقة -->
                    <div class="register-body">
                        <?php if (!$success): ?>
                        <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>" id="registerForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <!-- الاسم والبريد الإلكتروني -->
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">
                                        <i class="bi bi-person me-1"></i> الاسم الكامل *
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="name" 
                                           name="name" 
                                           value="<?php echo htmlspecialchars($form_data['name']); ?>"
                                           required
                                           autofocus
                                           placeholder="أدخل اسمك الكامل">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">
                                        <i class="bi bi-envelope me-1"></i> البريد الإلكتروني *
                                    </label>
                                    <input type="email" 
                                           class="form-control" 
                                           id="email" 
                                           name="email" 
                                           value="<?php echo htmlspecialchars($form_data['email']); ?>"
                                           required
                                           placeholder="example@domain.com">
                                </div>
                            </div>
                            
                            <!-- كلمات المرور -->
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">
                                        <i class="bi bi-lock me-1"></i> كلمة المرور *
                                    </label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="password" 
                                           name="password" 
                                           required
                                           minlength="6"
                                           placeholder="6 أحرف على الأقل">
                                    <div class="password-strength mt-2">
                                        <div class="strength-bar" id="password-strength-bar"></div>
                                    </div>
                                    <div class="form-text" id="password-strength-text"></div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">
                                        <i class="bi bi-lock-fill me-1"></i> تأكيد كلمة المرور *
                                    </label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           required
                                           placeholder="أعد إدخال كلمة المرور">
                                    <div class="form-text" id="password-match-text"></div>
                                </div>
                            </div>

                            <!-- معلومات إضافية -->
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3">
                                    <label for="birthdate" class="form-label">
                                        <i class="bi bi-calendar me-1"></i> تاريخ الميلاد
                                    </label>
                                    <input type="date" 
                                           class="form-control" 
                                           id="birthdate" 
                                           name="birthdate" 
                                           value="<?php echo htmlspecialchars($form_data['birthdate']); ?>">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="phone" class="form-label">
                                        <i class="bi bi-telephone me-1"></i> رقم الهاتف
                                    </label>
                                    <input type="tel" 
                                           class="form-control" 
                                           id="phone" 
                                           name="phone" 
                                           value="<?php echo htmlspecialchars($form_data['phone']); ?>"
                                           placeholder="05XXXXXXXX">
                                </div>
                            </div>
                            
                            <!-- البلد -->
                            <div class="mb-4">
                                <label for="country" class="form-label">
                                    <i class="bi bi-globe me-1"></i> البلد
                                </label>
                                <select class="form-select" id="country" name="country">
                                    <option value="">اختر البلد</option>
                                    <option value="السعودية" <?php echo $form_data['country'] == 'السعودية' ? 'selected' : ''; ?>>المملكة العربية السعودية</option>
                                    <option value="مصر" <?php echo $form_data['country'] == 'مصر' ? 'selected' : ''; ?>>مصر</option>
                                    <option value="الإمارات" <?php echo $form_data['country'] == 'الإمارات' ? 'selected' : ''; ?>>الإمارات العربية المتحدة</option>
                                    <option value="الأردن" <?php echo $form_data['country'] == 'الأردن' ? 'selected' : ''; ?>>الأردن</option>
                                    <option value="لبنان" <?php echo $form_data['country'] == 'لبنان' ? 'selected' : ''; ?>>لبنان</option>
                                    <option value="الكويت" <?php echo $form_data['country'] == 'الكويت' ? 'selected' : ''; ?>>الكويت</option>
                                    <option value="عُمان" <?php echo $form_data['country'] == 'عُمان' ? 'selected' : ''; ?>>عُمان</option>
                                    <option value="قطر" <?php echo $form_data['country'] == 'قطر' ? 'selected' : ''; ?>>قطر</option>
                                    <option value="البحرين" <?php echo $form_data['country'] == 'البحرين' ? 'selected' : ''; ?>>البحرين</option>
                                    <option value="other">دولة أخرى</option>
                                </select>
                            </div>
                            
                            <!-- شروط الاستخدام -->
                            <div class="mb-4">
                                <div class="form-check">
                                    <input type="checkbox" 
                                           class="form-check-input" 
                                           id="terms" 
                                           name="terms" 
                                           required>
                                    <label class="form-check-label" for="terms">
                                        أوافق على 
                                        <a href="terms.php" class="terms-link" target="_blank">الشروط والأحكام</a> 
                                        و 
                                        <a href="privacy.php" class="terms-link" target="_blank">سياسة الخصوصية</a>
                                    </label>
                                </div>
                                
                                <div class="form-check mt-2">
                                    <input type="checkbox" 
                                           class="form-check-input" 
                                           id="newsletter" 
                                           name="newsletter">
                                    <label class="form-check-label" for="newsletter">
                                        أرغب في تلقي آخر العروض والأخبار السياحية
                                    </label>
                                </div>
                            </div>
                            
                            <!-- زر التسجيل -->
                            <button type="submit" class="btn btn-register w-100 mb-4">
                                <i class="bi bi-person-plus me-2"></i> إنشاء حساب جديد
                            </button>
                            
                            <!-- رابط تسجيل الدخول -->
                            <div class="text-center">
                                <p class="mb-0">
                                    لديك حساب بالفعل؟ 
                                    <a href="login.php" class="login-link fw-bold">
                                        <i class="bi bi-box-arrow-in-right me-1"></i> تسجيل الدخول
                                    </a>
                                </p>
                            </div>
                        </form>
                        <?php else: ?>
                        <!-- رسالة النجاح -->
                        <div class="text-center py-4">
                            <div class="display-1 text-success mb-4">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                            <h3 class="mb-3">تم إنشاء حسابك بنجاح! 🎉</h3>
                            <p class="text-muted mb-4">
                                <?php if ($verification_token ?? false): ?>
                                يرجى تفعيل حسابك عبر البريد الإلكتروني الذي أرسلناه إليك.
                                <?php else: ?>
                                تم تسجيل دخولك تلقائياً. يمكنك الآن الاستمتاع بجميع مميزات الموقع.
                                <?php endif; ?>
                            </p>
                            <div class="d-grid gap-2 col-lg-6 mx-auto">
                                <a href="<?php echo SITE_URL; ?>/" class="btn btn-primary">
                                    <i class="bi bi-house me-2"></i> الانتقال للرئيسية
                                </a>
                                <a href="profile.php" class="btn btn-outline-primary">
                                    <i class="bi bi-person-circle me-2"></i> تعديل الملف الشخصي
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- معلومات إضافية -->
                <div class="text-center mt-4 text-white">
                    <p class="mb-0 opacity-75">
                        <i class="bi bi-shield-check me-1"></i>
                        نحمي بياناتك ولا نشاركها مع أي طرف ثالث
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // التحقق من قوة كلمة المرور
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const strengthBar = document.getElementById('password-strength-bar');
    const strengthText = document.getElementById('password-strength-text');
    const matchText = document.getElementById('password-match-text');
    
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;
        
        // التحقق من طول كلمة المرور
        if (password.length >= 6) strength += 25;
        if (password.length >= 8) strength += 25;
        
        // التحقق من الأحرف المتنوعة
        if (/[a-z]/.test(password)) strength += 25;
        if (/[A-Z]/.test(password)) strength += 25;
        if (/[0-9]/.test(password)) strength += 25;
        if (/[^A-Za-z0-9]/.test(password)) strength += 25;
        
        // تقييم القوة
        strength = Math.min(strength, 100);
        
        // تحديث شريط القوة
        strengthBar.style.width = strength + '%';
        
        // تحديث النص
        if (strength < 40) {
            strengthBar.className = 'strength-bar strength-weak';
            strengthText.textContent = 'ضعيفة';
            strengthText.style.color = '#dc3545';
        } else if (strength < 70) {
            strengthBar.className = 'strength-bar strength-medium';
            strengthText.textContent = 'متوسطة';
            strengthText.style.color = '#ffc107';
        } else {
            strengthBar.className = 'strength-bar strength-strong';
            strengthText.textContent = 'قوية';
            strengthText.style.color = '#28a745';
        }
    });
    
    // التحقق من تطابق كلمات المرور
    confirmPasswordInput.addEventListener('input', function() {
        const password = passwordInput.value;
        const confirmPassword = this.value;
        
        if (confirmPassword === '') {
            matchText.textContent = '';
        } else if (password === confirmPassword) {
            matchText.textContent = 'كلمات المرور متطابقة ✓';
            matchText.style.color = '#28a745';
        } else {
            matchText.textContent = 'كلمات المرور غير متطابقة ✗';
            matchText.style.color = '#dc3545';
        }
    });
    
    // إظهار حقل البلد الآخر إذا تم اختيار "دولة أخرى"
    document.getElementById('country').addEventListener('change', function() {
        const otherCountryField = document.getElementById('other-country-container');
        
        if (this.value === 'other') {
            if (!otherCountryField) {
                const container = document.createElement('div');
                container.id = 'other-country-container';
                container.className = 'mt-3';
                container.innerHTML = `
                    <label for="other_country" class="form-label">
                        <i class="bi bi-pencil me-1"></i> اسم الدولة
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="other_country" 
                           name="other_country" 
                           placeholder="أدخل اسم الدولة">
                `;
                this.parentNode.appendChild(container);
            }
        } else if (otherCountryField) {
            otherCountryField.remove();
        }
    });
    
    // التحقق من النموذج قبل الإرسال
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('كلمات المرور غير متطابقة. يرجى التأكد من تطابق كلمتي المرور.');
            return false;
        }
        
        if (password.length < 6) {
            e.preventDefault();
            alert('كلمة المرور يجب أن تكون 6 أحرف على الأقل.');
            return false;
        }
        
        // إضافة قيمة البلد إذا كانت "دولة أخرى"
        const countrySelect = document.getElementById('country');
        if (countrySelect.value === 'other') {
            const otherCountryInput = document.getElementById('other_country');
            if (otherCountryInput && otherCountryInput.value.trim() !== '') {
                countrySelect.value = otherCountryInput.value.trim();
            }
        }
        
        return true;
    });
    
    // إضافة تأثير عند التركيز على الحقول
    document.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('field-focused');
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('field-focused');
        });
    });
    </script>
</body>
</html>

<?php require_once '../includes/footer.php'; ?>