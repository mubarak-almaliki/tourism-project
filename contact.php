<?php
$page_title = 'اتصل بنا';
require_once 'includes/header.php';
require_once 'includes/functions.php';

$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من توكن CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'توكن الأمان غير صالح';
    }
    
    // الحصول على البيانات
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    
    // التحقق من البيانات
    if (empty($name)) {
        $errors[] = 'الاسم مطلوب';
    }
    
    if (empty($email) || !validateEmail($email)) {
        $errors[] = 'البريد الإلكتروني غير صالح';
    }
    
    if (empty($subject)) {
        $errors[] = 'الموضوع مطلوب';
    }
    
    if (empty($message) || strlen($message) < 10) {
        $errors[] = 'الرسالة يجب أن تحتوي على 10 أحرف على الأقل';
    }
    
    // إذا لم تكن هناك أخطاء
    if (empty($errors)) {
        try {
            // هنا يمكن إرسال البريد الإلكتروني أو حفظ الرسالة في قاعدة البيانات
            // لأغراض العرض، سنحفظها في قاعدة بيانات
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO contact_messages (name, email, subject, message, ip_address) 
                                 VALUES (?, ?, ?, ?, ?)");
            
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $stmt->execute([$name, $email, $subject, $message, $ip_address]);
            
            $success = true;
            setAlert('success', 'تم إرسال رسالتك بنجاح. سنتواصل معك قريباً.');
            
        } catch (PDOException $e) {
            error_log("Error saving contact message: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء إرسال الرسالة. الرجاء المحاولة لاحقاً.';
        }
    }
    
    if (!empty($errors)) {
        foreach ($errors as $error) {
            setAlert('error', $error);
        }
    }
}
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card shadow-sm border-0">
            <div class="card-body p-5">
                <h1 class="text-center mb-5 page-title">اتصل بنا</h1>
                
                <div class="row mb-5">
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 border-0 bg-light">
                            <div class="card-body text-center">
                                <i class="bi bi-envelope fs-1 text-primary mb-3"></i>
                                <h5>البريد الإلكتروني</h5>
                                <p class="text-muted">info@tourism.com</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 border-0 bg-light">
                            <div class="card-body text-center">
                                <i class="bi bi-telephone fs-1 text-success mb-3"></i>
                                <h5>الهاتف</h5>
                                <p class="text-muted">+966 500 000 000</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 border-0 bg-light">
                            <div class="card-body text-center">
                                <i class="bi bi-clock fs-1 text-warning mb-3"></i>
                                <h5>ساعات العمل</h5>
                                <p class="text-muted">الأحد - الخميس: 8 صباحاً - 4 مساءً</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 border-0 bg-light">
                            <div class="card-body text-center">
                                <i class="bi bi-geo-alt fs-1 text-danger mb-3"></i>
                                <h5>المكتب الرئيسي</h5>

<p class="text-muted">المملكة العربية السعودية</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (!$success): ?>
                <div class="contact-form">
                    <h3 class="mb-4">أرسل رسالتك</h3>
                    <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">الاسم</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="name" 
                                       name="name" 
                                       value="<?php echo $_POST['name'] ?? ''; ?>"
                                       required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني</label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" 
                                       value="<?php echo $_POST['email'] ?? ''; ?>"
                                       required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="subject" class="form-label">الموضوع</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="subject" 
                                   name="subject" 
                                   value="<?php echo $_POST['subject'] ?? ''; ?>"
                                   required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">الرسالة</label>
                            <textarea class="form-control" 
                                      id="message" 
                                      name="message" 
                                      rows="5"
                                      required><?php echo $_POST['message'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="newsletter" 
                                       name="newsletter" 
                                       checked>
                                <label class="form-check-label" for="newsletter">
                                    أرغب في استلام النشرة الإخبارية
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-send"></i> إرسال الرسالة
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php';
