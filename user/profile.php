<?php
$page_title = 'الملف الشخصي';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// التحقق من صلاحيات المستخدم
function checkProfileAccess() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
    
    // السماح للجميع طالما مسجل دخول
    return true;
}

$current_user = getCurrentUser();
$user_id = $current_user['id'];

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من توكن CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'توكن الأمان غير صالح';
    }
    
    // الحصول على البيانات
    $name = sanitize($_POST['name'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $phone = sanitize($_POST['phone'] ?? '');
    $country = sanitize($_POST['country'] ?? '');
    $bio = sanitize($_POST['bio'] ?? '');
    
    // التحقق من البيانات
    if (empty($name) || strlen($name) < 3) {
        $errors[] = 'الاسم يجب أن يكون 3 أحرف على الأقل';
    }
    
    // التحقق من تاريخ الميلاد إذا كان موجوداً
    if (!empty($birthdate)) {
        $birthdate_obj = DateTime::createFromFormat('Y-m-d', $birthdate);
        if (!$birthdate_obj || $birthdate_obj > new DateTime('-10 years')) {
            $errors[] = 'تاريخ الميلاد غير صالح';
        }
    }
    
    // إذا لم تكن هناك أخطاء
    if (empty($errors)) {
        try {
            $db = getDB();
            
            // تحديث بيانات المستخدم
            $stmt = $db->prepare("UPDATE users SET name = ?, birthdate = ?, phone = ?, country = ?, bio = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([
                $name,
                $birthdate ?: null,
                $phone ?: null,
                $country ?: null,
                $bio ?: null,
                $user_id
            ]);
            
            // معالجة صورة المستخدم
            if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $avatar_file = $_FILES['avatar'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $max_size = 20 * 1024 * 1024; // 20MB (مقابل 5MB سابقاً)
                
                // التحقق من نوع الملف
                if (!in_array($avatar_file['type'], $allowed_types)) {
                    setAlert('warning', 'صورة المستخدم يجب أن تكون بصيغة JPG, PNG, GIF, أو WebP');
                }
                // التحقق من حجم الملف
                elseif ($avatar_file['size'] > $max_size) {
                    setAlert('warning', 'حجم الصورة يجب أن لا يتجاوز 20MB');
                }
                else {
                    // إنشاء مجلد التحميل إذا لم يكن موجوداً
                    $upload_dir = ROOT_PATH . 'uploads/users/' . $user_id . '/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    // توليد اسم فريد للملف
                    $file_extension = pathinfo($avatar_file['name'], PATHINFO_EXTENSION);
                    $new_filename = 'avatar_' . time() . '_' . uniqid() . '.' . strtolower($file_extension);
                    $upload_path = $upload_dir . $new_filename;
                    
                    // رفع الصورة
                    if (move_uploaded_file($avatar_file['tmp_name'], $upload_path)) {
                        // إنشاء نسخ مختلفة الأحجام
                       // createAvatarVersions($upload_path, $upload_dir, $new_filename);
                        
                        // رابط الصورة للوصول عبر الويب
                        $avatar_url = SITE_URL . '/uploads/users/' . $user_id . '/' . $new_filename;
                        
                        // تحديث قاعدة البيانات
                        $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                        $stmt->execute([$avatar_url, $user_id]);
                        
                        // تحديث صورة الجلسة
                        $current_user['avatar'] = $avatar_url;
                        setAlert('success', 'تم تحديث الصورة الشخصية بنجاح');

} else {
                        setAlert('warning', 'حدث خطأ أثناء رفع الصورة');
                    }
                }
            }
            
            setAlert('success', 'تم تحديث الملف الشخصي بنجاح');
            $success = true;
            
            // تحديث بيانات الجلسة
            $_SESSION['user_name'] = $name;
            
        } catch (PDOException $e) {
            error_log("Error updating profile: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء تحديث الملف الشخصي';
        }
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

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body p-5">
                <h1 class="text-center mb-4 page-title">
                    <i class="bi bi-person-circle"></i> الملف الشخصي
                </h1>
                
                <div class="row">
                    <!-- صورة المستخدم -->
                    <div class="col-md-4 text-center mb-4">
                        <div class="position-relative d-inline-block">
                            <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                                 alt="صورة المستخدم"
                                 class="rounded-circle img-thumbnail mb-3"
                                 style="width: 150px; height: 150px; object-fit: cover;"
                                 id="avatar-preview">
                            
                            <div class="mt-3">
                                <small class="text-muted">عضو منذ <?php echo arabicDate($user['created_at'], 'F Y'); ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- معلومات المستخدم -->
                    <div class="col-md-8">
                        <div class="card bg-light border-0 mb-4">
                            <div class="card-body">
                                <h5 class="card-title mb-3">معلومات الحساب</h5>
                                
                                <div class="row">
                                    <div class="col-sm-6 mb-2">
                                        <strong>البريد الإلكتروني:</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($user['email']); ?></span>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <strong>نوع الحساب:</strong><br>
                                        <span class="badge bg-<?php echo $user['user_type'] == 'admin' ? 'danger' : 'primary'; ?>">
                                            <?php echo $user['user_type'] == 'admin' ? 'مدير' : ($user['user_type'] == 'user' ? 'مستخدم' : 'زائر'); ?>
                                        </span>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <strong>حالة الحساب:</strong><br>
                                        <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                                            <?php echo $user['is_active'] ? 'نشط' : 'معطل'; ?>
                                        </span>
                                    </div>
                                    <div class="col-sm-6 mb-2">
                                        <strong>آخر تسجيل دخول:</strong><br>
                                        <span class="text-muted">

<?php echo !empty($user['last_login']) ? arabicDate($user['last_login']) : 'غير متاح'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- نموذج تحديث الملف الشخصي -->
                <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>" enctype="multipart/form-data" id="profile-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">الاسم الكامل *</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo htmlspecialchars($user['name']); ?>"
                                   required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="birthdate" class="form-label">تاريخ الميلاد</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="birthdate" 
                                   name="birthdate" 
                                   value="<?php echo htmlspecialchars($user['birthdate'] ?? ''); ?>"
                                   max="<?php echo date('Y-m-d', strtotime('-10 years')); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">رقم الهاتف</label>
                            <input type="tel" 
                                   class="form-control" 
                                   id="phone" 
                                   name="phone" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                   pattern="[0-9+\-\s()]{10,}">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="country" class="form-label">البلد</label>
                            <select class="form-select" id="country" name="country">
                                <option value="">اختر البلد</option>
                                <option value="السعودية" <?php echo ($user['country'] ?? '') == 'السعودية' ? 'selected' : ''; ?>>السعودية</option>
                                <option value="مصر" <?php echo ($user['country'] ?? '') == 'مصر' ? 'selected' : ''; ?>>مصر</option>
                                <option value="الإمارات" <?php echo ($user['country'] ?? '') == 'الإمارات' ? 'selected' : ''; ?>>الإمارات</option>
                                <option value="الأردن" <?php echo ($user['country'] ?? '') == 'الأردن' ? 'selected' : ''; ?>>الأردن</option>
                                <option value="لبنان" <?php echo ($user['country'] ?? '') == 'لبنان' ? 'selected' : ''; ?>>لبنان</option>
                                <option value="الكويت" <?php echo ($user['country'] ?? '') == 'الكويت' ? 'selected' : ''; ?>>الكويت</option>
                                <option value="عُمان" <?php echo ($user['country'] ?? '') == 'عُمان' ? 'selected' : ''; ?>>عُمان</option>
                                <option value="قطر" <?php echo ($user['country'] ?? '') == 'قطر' ? 'selected' : ''; ?>>قطر</option>
                                <option value="البحرين" <?php echo ($user['country'] ?? '') == 'البحرين' ? 'selected' : ''; ?>>البحرين</option>
                            </select>
                        </div>
                    </div>

<div class="mb-3">
                        <label for="avatar" class="form-label">صورة الملف الشخصي</label>
                        <div class="input-group">
                            <input type="file" 
                                   class="form-control" 
                                   id="avatar" 
                                   name="avatar"
                                   accept="image/*"
                                   onchange="previewAvatar(this)">
                            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('avatar').click()">
                                <i class="bi bi-folder2-open"></i> تصفح
                            </button>
                        </div>
                        <div class="form-text">
                            الصيغ المسموحة: JPG, PNG, GIF, WebP (الحد الأقصى: 20MB)
                            <span id="file-size-info" class="text-muted"></span>
                        </div>
                        
                        <!-- معاينة الصورة -->
                        <div class="mt-2 d-none" id="avatar-preview-container">
                            <h6>معاينة الصورة الجديدة:</h6>
                            <img id="new-avatar-preview" 
                                 class="rounded-3 border"
                                 style="max-width: 200px; max-height: 200px;"
                                 alt="معاينة الصورة">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="bio" class="form-label">نبذة عنك</label>
                        <textarea class="form-control" 
                                  id="bio" 
                                  name="bio" 
                                  rows="4"
                                  placeholder="أخبرنا قليلاً عن نفسك..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        <div class="form-text">يمكنك كتابة نبذة قصيرة عن اهتماماتك وخبراتك.</div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle"></i> حفظ التغييرات
                        </button>
                        
                        <a href="<?php echo SITE_URL; ?>/user/dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-right"></i> العودة للوحة التحكم
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// معاينة الصورة قبل الرفع
function previewAvatar(input) {
    const previewContainer = document.getElementById('avatar-preview-container');
    const previewImage = document.getElementById('new-avatar-preview');
    const fileSizeInfo = document.getElementById('file-size-info');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        
        // عرض حجم الملف
        const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
        fileSizeInfo.textContent =  - الحجم: ${fileSizeMB} MB;
        
        if (fileSizeMB > 20) {
            fileSizeInfo.classList.add('text-danger');
            fileSizeInfo.textContent += ' (الحجم أكبر من 20MB)';
        } else {
            fileSizeInfo.classList.remove('text-danger');
        }
        
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            previewContainer.classList.remove('d-none');
        }
        
        reader.readAsDataURL(file);
    } else {
        previewContainer.classList.add('d-none');
    }
}

// تحقق من النموذج قبل الإرسال
document.getElementById('profile-form').addEventListener('submit', function(e) {
    const avatarInput = document.getElementById('avatar');

if (avatarInput.files.length > 0) {
        const file = avatarInput.files[0];
        const maxSize = 20 * 1024 * 1024; // 20MB
        
        if (file.size > maxSize) {
            e.preventDefault();
            alert('حجم الصورة كبير جداً! الحد الأقصى 20MB');
            return false;
        }
        
        // التحقق من نوع الملف
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            e.preventDefault();
            alert('نوع الملف غير مدعوم. يرجى اختيار صورة بصيغة JPG, PNG, GIF, أو WebP');
            return false;
        }
    }
    
    // التحقق من الاسم
    const nameInput = document.getElementById('name');
    if (nameInput.value.trim().length < 3) {
        e.preventDefault();
        alert('الاسم يجب أن يحتوي على 3 أحرف على الأقل');
        nameInput.focus();
        return false;
    }
    
    return true;
});
</script>

<style>
#avatar-preview-container {
    transition: all 0.3s ease;
}

#new-avatar-preview {
    border: 2px dashed #dee2e6;
    padding: 5px;
    transition: transform 0.3s;
}

#new-avatar-preview:hover {
    transform: scale(1.05);
}

.img-thumbnail {
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.img-thumbnail:hover {
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
    transform: scale(1.05);
}
</style>

<?php require_once '../includes/footer.php'; ?>