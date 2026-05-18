<?php
/**
 * settings.php - صفحة إدارة إعدادات الموقع
 * إصدار مُصحح - يعالج مشكلة حفظ الإعدادات المنطقية
 */

$page_title = 'إعدادات الموقع';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// التحقق من صلاحيات المدير
requireAdmin();

$errors = [];
$success = false;

try {
    $db = getDB();
    
    // جلب الإعدادات الحالية
    $stmt = $db->query("SELECT * FROM site_settings ORDER BY setting_group, setting_key");
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تجميع الإعدادات حسب المجموعة
    $grouped_settings = [];
    foreach ($settings as $setting) {
        $grouped_settings[$setting['setting_group']][] = $setting;
    }
    
} catch (PDOException $e) {
    error_log("خطأ في تحميل الإعدادات: " . $e->getMessage());
    $settings = [];
    $grouped_settings = [];
}

// معالجة تحديث الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من توكن CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'توكن الأمان غير صالح';
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // ✅ الحل: جلب جميع الإعدادات أولاً ومعالجتها
            $all_settings = $db->query("SELECT id, setting_type FROM site_settings")->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($all_settings as $setting) {
                $setting_id = $setting['id'];
                $setting_type = $setting['setting_type'];
                $input_name = "setting_" . $setting_id;
                
                // ✅ الحل: التحقق من وجود القيمة في $_POST ومعالجتها
                if ($setting_type === 'boolean') {
                    // للإعدادات المنطقية: 1 إذا كانت موجودة في $_POST، 0 إذا لم تكن
                    $value = isset($_POST[$input_name]) ? 1 : 0;
                } elseif ($setting_type === 'number') {
                    $value = isset($_POST[$input_name]) ? (int)$_POST[$input_name] : 0;
                } elseif ($setting_type === 'json') {
                    $value = isset($_POST[$input_name]) ? json_encode(explode(',', $_POST[$input_name])) : '[]';
                } elseif ($setting_type === 'html') {
                    $value = isset($_POST[$input_name]) ? $_POST[$input_name] : '';
                } else {
                    $value = isset($_POST[$input_name]) ? $_POST[$input_name] : '';
                }
                
                // تحديث الإعداد
                $stmt = $db->prepare("UPDATE site_settings SET setting_value = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$value, $setting_id]);
            }
            
            // معالجة الإعدادات الجديدة
            if (!empty($_POST['new_setting_key'])) {
                $new_key = sanitize($_POST['new_setting_key']);
                $new_value = sanitize($_POST['new_setting_value']);
                $new_type = sanitize($_POST['new_setting_type']);
                $new_group = sanitize($_POST['new_setting_group']);
                
                $stmt = $db->prepare("INSERT INTO site_settings (setting_key, setting_value, setting_type, setting_group) 
                                     VALUES (?, ?, ?, ?)");
                $stmt->execute([$new_key, $new_value, $new_type, $new_group]);
            }
            
            $db->commit();
            $success = true;
            setAlert('success', 'تم تحديث الإعدادات بنجاح');
            
            // إعادة تحميل الإعدادات المحدثة
            $stmt = $db->query("SELECT * FROM site_settings ORDER BY setting_group, setting_key");
            $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $grouped_settings = [];
            foreach ($settings as $setting) {
                $grouped_settings[$setting['setting_group']][] = $setting;
            }
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("خطأ في تحديث الإعدادات: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء تحديث الإعدادات: ' . $e->getMessage();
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
    <title><?php echo $page_title; ?> - لوحة التحكم</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        .card-header h5 {
            font-size: 1.1rem;
            margin: 0;
        }
        .form-switch .form-check-input {
            width: 3em;
            height: 1.5em;
            cursor: pointer;
        }
        .form-switch .form-check-label {
            cursor: pointer;
            padding-right: 0.5rem;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 0.2rem 0.5rem;
        }
        .setting-description {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">
                    <i class="bi bi-gear-fill text-primary"></i> إعدادات الموقع
                </h1>
                <p class="text-muted">قم بتعديل إعدادات الموقع حسب احتياجاتك.</p>
                
                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i> تم حفظ التغييرات بنجاح!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i> حدثت الأخطاء التالية:
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="settings-form">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="row">
                <!-- الإعدادات العامة -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-house-door-fill"></i> الإعدادات العامة</h5>
                            <span class="badge bg-light text-primary"><?php echo isset($grouped_settings['general']) ? count($grouped_settings['general']) : 0; ?> إعداد</span>
                        </div>
                        <div class="card-body">
                            <?php if (isset($grouped_settings['general'])): ?>
                                <?php foreach ($grouped_settings['general'] as $setting): ?>
                                <div class="mb-3">
                                    <label for="setting_<?php echo $setting['id']; ?>" class="form-label fw-bold">
                                        <?php 
                                        $setting_names = [
                                            'site_name' => 'اسم الموقع',
                                            'site_description' => 'وصف الموقع',
                                            'site_email' => 'البريد الإلكتروني',
                                            'site_phone' => 'رقم الهاتف',
                                            'site_address' => 'العنوان',
                                            'default_language' => 'اللغة الافتراضية',
                                            'timezone' => 'التوقيت',
                                            'currency' => 'العملة'
                                        ];
                                        echo $setting_names[$setting['setting_key']] ?? htmlspecialchars($setting['setting_key']);
                                        ?>
                                    </label>
                                    
                                    <?php if (!empty($setting['description'])): ?>
                                    <div class="setting-description"><?php echo htmlspecialchars($setting['description']); ?></div>
                                    <?php endif; ?>
                                    
                                    <?php if ($setting['setting_type'] === 'boolean'): ?>
                                    <div class="form-check form-switch mt-2">
                                        <input type="checkbox" 
                                               class="form-check-input" 
                                               id="setting_<?php echo $setting['id']; ?>" 
                                               name="setting_<?php echo $setting['id']; ?>"
                                               value="1"
                                               <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting_<?php echo $setting['id']; ?>">
                                            <span class="badge <?php echo $setting['setting_value'] ? 'bg-success' : 'bg-secondary'; ?> status-badge">
                                                <?php echo $setting['setting_value'] ? 'مفعل' : 'معطل'; ?>
                                            </span>
                                        </label>
                                    </div>
                                    
                                    <?php elseif ($setting['setting_type'] === 'number'): ?>
                                    <input type="number" 
                                           class="form-control mt-2" 
                                           id="setting_<?php echo $setting['id']; ?>" 
                                           name="setting_<?php echo $setting['id']; ?>"
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                           min="0">
                                    
                                    <?php elseif ($setting['setting_type'] === 'json'): ?>
                                    <input type="text" 
                                           class="form-control mt-2" 
                                           id="setting_<?php echo $setting['id']; ?>" 
                                           name="setting_<?php echo $setting['id']; ?>"
                                           value="<?php 
                                                $json_value = json_decode($setting['setting_value'] ?? '[]', true);
                                                echo htmlspecialchars(is_array($json_value) ? implode(', ', $json_value) : $setting['setting_value']);
                                           ?>"
                                           placeholder="أدخل القيم مفصولة بفواصل">
                                    
                                    <?php elseif ($setting['setting_type'] === 'html'): ?>
                                    <textarea class="form-control mt-2" 
                                              id="setting_<?php echo $setting['id']; ?>" 
                                              name="setting_<?php echo $setting['id']; ?>"
                                              rows="3"><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                    
                                    <?php else: ?>
                                    <input type="text" 
                                           class="form-control mt-2" 
                                           id="setting_<?php echo $setting['id']; ?>" 
                                           name="setting_<?php echo $setting['id']; ?>"
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-gear display-6"></i>
                                    <p class="mt-3">لا توجد إعدادات عامة</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- إعدادات المستخدمين -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-people-fill"></i> إعدادات المستخدمين</h5>
                            <span class="badge bg-light text-success"><?php echo isset($grouped_settings['users']) ? count($grouped_settings['users']) : 0; ?> إعداد</span>
                        </div>
                        <div class="card-body">
                            <?php if (isset($grouped_settings['users'])): ?>
                                <?php foreach ($grouped_settings['users'] as $setting): ?>
                                <div class="mb-3">
                                    <label for="setting_<?php echo $setting['id']; ?>" class="form-label fw-bold">
                                        <?php 
                                        $user_setting_names = [
                                            'allow_registration' => 'السماح بالتسجيل',
                                            'require_email_verification' => 'التفعيل عبر البريد',
                                            'require_admin_approval' => 'موافقة المدير',
                                            'default_user_role' => 'صلاحية المستخدم الافتراضي',
                                            'max_login_attempts' => 'محاولات تسجيل الدخول',
                                            'session_timeout' => 'مدة الجلسة (دقيقة)',
                                            'min_password_length' => 'الحد الأدنى لكلمة المرور'
                                        ];
                                        echo $user_setting_names[$setting['setting_key']] ?? htmlspecialchars($setting['setting_key']);
                                        ?>
                                    </label>
                                    
                                    <?php if ($setting['setting_type'] === 'boolean'): ?>
                                    <div class="form-check form-switch mt-2">
                                        <input type="checkbox" 
                                               class="form-check-input" 
                                               id="setting_<?php echo $setting['id']; ?>" 
                                               name="setting_<?php echo $setting['id']; ?>"
                                               value="1"
                                               <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting_<?php echo $setting['id']; ?>">
                                            <span class="badge <?php echo $setting['setting_value'] ? 'bg-success' : 'bg-secondary'; ?> status-badge">
                                                <?php echo $setting['setting_value'] ? 'مفعل' : 'معطل'; ?>
                                            </span>
                                        </label>
                                    </div>
                                    
                                    <?php elseif ($setting['setting_type'] === 'number'): ?>
                                    <input type="number" 
                                           class="form-control mt-2" 
                                           id="setting_<?php echo $setting['id']; ?>" 
                                           name="setting_<?php echo $setting['id']; ?>"
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                           min="0">
                                    
                                    <?php else: ?>
                                    <input type="text" 
                                           class="form-control mt-2" 
                                           id="setting_<?php echo $setting['id']; ?>" 
                                           name="setting_<?php echo $setting['id']; ?>"
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($setting['description'])): ?>
                                    <div class="setting-description mt-1"><?php echo htmlspecialchars($setting['description']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-person-gear display-6"></i>
                                    <p class="mt-3">لا توجد إعدادات للمستخدمين</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- إعدادات العرض -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-display-fill"></i> إعدادات العرض</h5>
                            <span class="badge bg-light text-info"><?php echo isset($grouped_settings['display']) ? count($grouped_settings['display']) : 0; ?> إعداد</span>
                        </div>
                        <div class="card-body">
                            <?php if (isset($grouped_settings['display'])): ?>
                                <?php foreach ($grouped_settings['display'] as $setting): ?>
                                <div class="mb-3">
                                    <label for="setting_<?php echo $setting['id']; ?>" class="form-label fw-bold">
                                        <?php 
                                        $display_setting_names = [
                                            'items_per_page' => 'عدد العناصر في الصفحة',
                                            'show_featured_items' => 'عرض العناصر المميزة',
                                            'default_view_mode' => 'وضع العرض الافتراضي',
                                            'show_breadcrumbs' => 'عرض مسار التنقل',
                                            'theme_color' => 'لون المظهر',
                                            'font_size' => 'حجم الخط'
                                        ];
                                        echo $display_setting_names[$setting['setting_key']] ?? htmlspecialchars($setting['setting_key']);
                                        ?>
                                    </label>
                                    
                                    <?php if ($setting['setting_type'] === 'boolean'): ?>
                                    <div class="form-check form-switch mt-2">
                                        <input type="checkbox" 
                                               class="form-check-input" 
                                               id="setting_<?php echo $setting['id']; ?>" 
                                               name="setting_<?php echo $setting['id']; ?>"
                                               value="1"
                                               <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting_<?php echo $setting['id']; ?>">
                                            <span class="badge <?php echo $setting['setting_value'] ? 'bg-success' : 'bg-secondary'; ?> status-badge">
                                                <?php echo $setting['setting_value'] ? 'مفعل' : 'معطل'; ?>
                                            </span>
                                        </label>
                                    </div>
                                    
                                    <?php elseif ($setting['setting_type'] === 'number'): ?>
                                    <input type="number" 
                                           class="form-control mt-2" 
                                           id="setting_<?php echo $setting['id']; ?>" 
                                           name="setting_<?php echo $setting['id']; ?>"
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                           min="1">
                                    
                                    <?php else: ?>
                                    <input type="text" 
                                           class="form-control mt-2" 
                                           id="setting_<?php echo $setting['id']; ?>" 
                                           name="setting_<?php echo $setting['id']; ?>"
                                           value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($setting['description'])): ?>
                                    <div class="setting-description mt-1"><?php echo htmlspecialchars($setting['description']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-palette display-6"></i>
                                    <p class="mt-3">لا توجد إعدادات للعرض</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- وسائل التواصل الاجتماعي -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-share-fill"></i> وسائل التواصل الاجتماعي</h5>
                            <span class="badge bg-light text-warning"><?php echo isset($grouped_settings['social']) ? count($grouped_settings['social']) : 0; ?> إعداد</span>
                        </div>
                        <div class="card-body">
                            <?php if (isset($grouped_settings['social'])): ?>
                                <?php foreach ($grouped_settings['social'] as $setting): ?>
                                <div class="mb-3">
                                    <label for="setting_<?php echo $setting['id']; ?>" class="form-label fw-bold">
                                        <?php 
                                        $social_names = [
                                            'facebook_url' => '<i class="bi bi-facebook text-primary"></i> فيسبوك',
                                            'twitter_url' => '<i class="bi bi-twitter text-info"></i> تويتر',
                                            'instagram_url' => '<i class="bi bi-instagram text-danger"></i> إنستجرام',
                                            'youtube_url' => '<i class="bi bi-youtube text-danger"></i> يوتيوب',
                                            'linkedin_url' => '<i class="bi bi-linkedin text-primary"></i> لينكدإن',
                                            'whatsapp_number' => '<i class="bi bi-whatsapp text-success"></i> واتساب',
                                            'telegram_url' => '<i class="bi bi-telegram text-info"></i> تليجرام'
                                        ];
                                        echo $social_names[$setting['setting_key']] ?? htmlspecialchars($setting['setting_key']);
                                        ?>
                                    </label>
                                    
                                    <div class="input-group mt-2">
                                        <span class="input-group-text">
                                            <i class="bi bi-link-45deg"></i>
                                        </span>
                                        <input type="url" 
                                               class="form-control" 
                                               id="setting_<?php echo $setting['id']; ?>" 
                                               name="setting_<?php echo $setting['id']; ?>"
                                               value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                               placeholder="https://example.com">
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-share display-6"></i>
                                    <p class="mt-3">لا توجد إعدادات لوسائل التواصل</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- قسم إضافة إعداد جديد -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="bi bi-plus-circle-fill"></i> إضافة إعداد جديد</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="new_setting_key" class="form-label">اسم المفتاح <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="new_setting_key" 
                                   name="new_setting_key"
                                   placeholder="مثال: max_upload_size"
                                   required>
                            <div class="form-text">يجب أن يكون فريداً وبالإنجليزية</div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="new_setting_value" class="form-label">القيمة الافتراضية</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="new_setting_value" 
                                   name="new_setting_value"
                                   placeholder="مثال: 5242880">
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="new_setting_type" class="form-label">نوع البيانات</label>
                            <select class="form-select" id="new_setting_type" name="new_setting_type" required>
                                <option value="text">نص</option>
                                <option value="number">رقم</option>
                                <option value="boolean">منطقي (تشغيل/إيقاف)</option>
                                <option value="json">قائمة (JSON)</option>
                                <option value="html">HTML</option>
                            </select>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="new_setting_group" class="form-label">المجموعة</label>
                            <select class="form-select" id="new_setting_group" name="new_setting_group" required>
                                <option value="general">عام</option>
                                <option value="users">مستخدمين</option>
                                <option value="display">عرض</option>
                                <option value="social">تواصل اجتماعي</option>
                                <option value="email">بريد إلكتروني</option>
                                <option value="seo">SEO</option>
                                <option value="security">أمان</option>
                                <option value="other">أخرى</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="new_setting_description" class="form-label">الوصف (اختياري)</label>
                            <textarea class="form-control" 
                                      id="new_setting_description" 
                                      name="new_setting_description" 
                                      rows="2"
                                      placeholder="وصف مختصر للإعداد..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- أزرار التحكم -->
            <div class="d-flex justify-content-between align-items-center mb-5">
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-right"></i> العودة للوحة التحكم
                </a>
                
                <div>
                    <button type="reset" class="btn btn-warning me-2">
                        <i class="bi bi-arrow-clockwise"></i> إعادة تعيين
                    </button>
                    
                    <button type="submit" class="btn btn-primary" id="save-btn">
                        <i class="bi bi-save"></i> حفظ جميع التغييرات
                    </button>
                </div>
            </div>
        </form>
        
        <!-- قسم النسخ الاحتياطي -->
        <div class="card shadow-sm">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-download"></i> النسخ الاحتياطي</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>تصدير الإعدادات</h6>
                        <p class="text-muted small">قم بحفظ نسخة من إعداداتك الحالية كملف JSON</p>
                        <a href="export-settings.php" class="btn btn-outline-danger">
                            <i class="bi bi-download"></i> تصدير الإعدادات
                        </a>
                    </div>
                    
                    <div class="col-md-6">
                        <h6>استيراد الإعدادات</h6>
                        <p class="text-muted small">استعد الإعدادات من ملف JSON سابق</p>
                        <button class="btn btn-outline-primary" id="import-btn">
                            <i class="bi bi-upload"></i> استيراد الإعدادات
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- نموذج استيراد الإعدادات -->
    <div class="modal fade" id="importModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">استيراد الإعدادات</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        تحذير: هذه العملية ستستبدل جميع الإعدادات الحالية.
                    </div>
                    
                    <div class="mb-3">
                        <label for="backup_file" class="form-label">اختر ملف النسخة الاحتياطية (JSON)</label>
                        <input type="file" class="form-control" id="backup_file" accept=".json">
                        <div class="form-text">يجب أن يكون الملف بصيغة JSON</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" class="btn btn-primary" onclick="importSettings()">استيراد</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // تفعيل زر الاستيراد
    document.getElementById('import-btn').addEventListener('click', function() {
        const importModal = new bootstrap.Modal(document.getElementById('importModal'));
        importModal.show();
    });
    
    // استيراد الإعدادات
    function importSettings() {
        const fileInput = document.getElementById('backup_file');
        const file = fileInput.files[0];
        
        if (!file) {
            alert('يرجى اختيار ملف النسخة الاحتياطية');
            return;
        }
        
        const formData = new FormData();
        formData.append('backup_file', file);
        formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
        
        // عرض مؤشر التحميل
        const saveBtn = document.getElementById('save-btn');
        const originalText = saveBtn.innerHTML;
        saveBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> جار الاستيراد...';
        saveBtn.disabled = true;
        
        fetch('import-settings.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('تم استيراد الإعدادات بنجاح');
                location.reload();
            } else {
                alert('خطأ: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('حدث خطأ أثناء استيراد الإعدادات');
        })
        .finally(() => {
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;
        });
    }
    
    // تأكيد قبل إعادة التعيين
    document.querySelector('button[type="reset"]').addEventListener('click', function(e) {
        if (!confirm('هل أنت متأكد من إعادة تعيين جميع التغييرات؟')) {
            e.preventDefault();
        }
    });
    
    // عرض معاينة للقيم JSON
    document.querySelectorAll('input[type="text"]').forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value.includes(',') && this.name.includes('setting_')) {
                const values = this.value.split(',').map(v => v.trim()).filter(v => v);
                if (values.length > 0) {
                    const preview = document.createElement('div');
                    preview.className = 'form-text text-info';
                    preview.innerHTML = 'القيم: ' + values.join(' | ');
                    
                    const existingPreview = this.nextElementSibling;
                    if (existingPreview && existingPreview.className.includes('text-info')) {
                        existingPreview.remove();
                    }
                    
                    this.parentNode.insertBefore(preview, this.nextElementSibling);
                }
            }
        });
    });
    </script>
</body>
</html>