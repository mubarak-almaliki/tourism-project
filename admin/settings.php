<?php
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
    $settings = $stmt->fetchAll();
    
    // تجميع الإعدادات حسب المجموعة
    $grouped_settings = [];
    foreach ($settings as $setting) {
        $grouped_settings[$setting['setting_group']][] = $setting;
    }
    
} catch (PDOException $e) {
    error_log("Error loading settings: " . $e->getMessage());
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
            
            // معالجة كل إعداد
            foreach ($_POST as $key => $value) {
                if (strpos($key, 'setting_') === 0) {
                    $setting_id = substr($key, 8);
                    
                    // الحصول على نوع الإعداد
                    $stmt = $db->prepare("SELECT setting_type FROM site_settings WHERE id = ?");
                    $stmt->execute([$setting_id]);
                    $setting_type = $stmt->fetchColumn();
                    
                    // معالجة القيمة حسب النوع
                    if ($setting_type === 'boolean') {
                        $value = $value ? 1 : 0;
                    } elseif ($setting_type === 'number') {
                        $value = (int)$value;
                    } elseif ($setting_type === 'json') {
                        $value = json_encode(explode(',', $value));
                    }
                    
                    // تحديث الإعداد
                    $stmt = $db->prepare("UPDATE site_settings SET setting_value = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$value, $setting_id]);
                }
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
            
            // إعادة تحميل الإعدادات
            $stmt = $db->query("SELECT * FROM site_settings ORDER BY setting_group, setting_key");
            $settings = $stmt->fetchAll();
            
            $grouped_settings = [];
            foreach ($settings as $setting) {
                $grouped_settings[$setting['setting_group']][] = $setting;
            }
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Error updating settings: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء تحديث الإعدادات';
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
    <div class="col-12">
        <h1 class="page-title">
            <i class="bi bi-gear"></i> إعدادات الموقع
        </h1>
        <p class="text-muted">قم بإدارة إعدادات الموقع وتخصيصه حسب احتياجاتك.</p>
    </div>
</div>

<?php if ($success): ?>
<div class="alert alert-success">
    <i class="bi bi-check-circle"></i> تم حفظ التغييرات بنجاح!

</div>
<?php endif; ?>

<form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <div class="row">
        <!-- الإعدادات العامة -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-house"></i> الإعدادات العامة</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($grouped_settings['general'])): ?>
                        <?php foreach ($grouped_settings['general'] as $setting): ?>
                        <div class="mb-3">
                            <label for="setting_<?php echo $setting['id']; ?>" class="form-label">
                                <?php echo htmlspecialchars($setting['setting_key']); ?>
                                <?php if (!empty($setting['description'])): ?>
                                <small class="text-muted d-block"><?php echo htmlspecialchars($setting['description']); ?></small>
                                <?php endif; ?>
                            </label>
                            
                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                            <div class="form-check form-switch">
                                <input type="checkbox" 
                                       class="form-check-input" 
                                       id="setting_<?php echo $setting['id']; ?>" 
                                       name="setting_<?php echo $setting['id']; ?>"
                                       <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="setting_<?php echo $setting['id']; ?>">
                                    <?php echo $setting['setting_value'] ? 'مفعل' : 'معطل'; ?>
                                </label>
                            </div>
                            
                            <?php elseif ($setting['setting_type'] === 'number'): ?>
                            <input type="number" 
                                   class="form-control" 
                                   id="setting_<?php echo $setting['id']; ?>" 
                                   name="setting_<?php echo $setting['id']; ?>"
                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                            
                            <?php elseif ($setting['setting_type'] === 'json'): ?>
                            <input type="text" 
                                   class="form-control" 
                                   id="setting_<?php echo $setting['id']; ?>" 
                                   name="setting_<?php echo $setting['id']; ?>"
                                   value="<?php echo htmlspecialchars(implode(',', json_decode($setting['setting_value'] ?? '[]', true))); ?>"
                                   placeholder="أدخل القيم مفصولة بفواصل">
                            
                            <?php else: ?>
                            <input type="text" 
                                   class="form-control" 
                                   id="setting_<?php echo $setting['id']; ?>" 
                                   name="setting_<?php echo $setting['id']; ?>"
                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

<!-- إعدادات المستخدمين -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-people"></i> إعدادات المستخدمين</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($grouped_settings['users'])): ?>
                        <?php foreach ($grouped_settings['users'] as $setting): ?>
                        <div class="mb-3">
                            <label for="setting_<?php echo $setting['id']; ?>" class="form-label">
                                <?php echo htmlspecialchars($setting['setting_key']); ?>
                            </label>
                            
                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                            <div class="form-check form-switch">
                                <input type="checkbox" 
                                       class="form-check-input" 
                                       id="setting_<?php echo $setting['id']; ?>" 
                                       name="setting_<?php echo $setting['id']; ?>"
                                       <?php echo $setting['setting_value'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="setting_<?php echo $setting['id']; ?>">
                                    <?php echo $setting['setting_value'] ? 'مفعل' : 'معطل'; ?>
                                </label>
                            </div>
                            <?php else: ?>
                            <input type="text" 
                                   class="form-control" 
                                   id="setting_<?php echo $setting['id']; ?>" 
                                   name="setting_<?php echo $setting['id']; ?>"
                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- إعدادات العرض -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-display"></i> إعدادات العرض</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($grouped_settings['display'])): ?>
                        <?php foreach ($grouped_settings['display'] as $setting): ?>
                        <div class="mb-3">
                            <label for="setting_<?php echo $setting['id']; ?>" class="form-label">
                                <?php echo htmlspecialchars($setting['setting_key']); ?>
                            </label>
                            <input type="<?php echo $setting['setting_type'] === 'number' ? 'number' : 'text'; ?>" 
                                   class="form-control" 
                                   id="setting_<?php echo $setting['id']; ?>" 
                                   name="setting_<?php echo $setting['id']; ?>"
                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

<!-- إعدادات وسائل التواصل -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-share"></i> وسائل التواصل الاجتماعي</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($grouped_settings['social'])): ?>
                        <?php foreach ($grouped_settings['social'] as $setting): ?>
                        <div class="mb-3">
                            <label for="setting_<?php echo $setting['id']; ?>" class="form-label">
                                <?php 
                                $social_names = [
                                    'facebook_url' => 'فيسبوك',
                                    'twitter_url' => 'تويتر',
                                    'instagram_url' => 'إنستجرام',
                                    'youtube_url' => 'يوتيوب',
                                    'linkedin_url' => 'لينكدإن'
                                ];
                                echo $social_names[$setting['setting_key']] ?? $setting['setting_key'];
                                ?>
                            </label>
                            <input type="url" 
                                   class="form-control" 
                                   id="setting_<?php echo $setting['id']; ?>" 
                                   name="setting_<?php echo $setting['id']; ?>"
                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                   placeholder="https://">
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- قسم إضافة إعداد جديد -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-plus-circle"></i> إضافة إعداد جديد</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="new_setting_key" class="form-label">اسم المفتاح</label>
                    <input type="text" 
                           class="form-control" 
                           id="new_setting_key" 
                           name="new_setting_key"
                           placeholder="مثال: max_upload_size">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="new_setting_value" class="form-label">القيمة</label>
                    <input type="text" 
                           class="form-control" 
                           id="new_setting_value" 
                           name="new_setting_value"
                           placeholder="مثال: 5242880">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="new_setting_type" class="form-label">النوع</label>
                    <select class="form-select" id="new_setting_type" name="new_setting_type">
                        <option value="text">نص</option>
                        <option value="number">رقم</option>
                        <option value="boolean">منطقي</option>
                        <option value="json">JSON</option>
                        <option value="html">HTML</option>
                    </select>
                </div>

<div class="col-md-3 mb-3">
                    <label for="new_setting_group" class="form-label">المجموعة</label>
                    <select class="form-select" id="new_setting_group" name="new_setting_group">
                        <option value="general">عام</option>
                        <option value="users">مستخدمين</option>
                        <option value="display">عرض</option>
                        <option value="social">تواصل اجتماعي</option>
                        <option value="email">بريد إلكتروني</option>
                        <option value="seo">SEO</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    
    <!-- الأزرار -->
    <div class="d-flex justify-content-between">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> العودة للوحة التحكم
        </a>
        
        <div>
            <button type="reset" class="btn btn-warning">
                <i class="bi bi-arrow-clockwise"></i> إعادة تعيين
            </button>
            
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> حفظ الإعدادات
            </button>
        </div>
    </div>
</form>

<!-- قسم النسخ الاحتياطي -->
<div class="card shadow-sm mt-4">
    <div class="card-header bg-danger text-white">
        <h5 class="mb-0"><i class="bi bi-download"></i> النسخ الاحتياطي</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6>نسخ احتياطي للإعدادات</h6>
                <p class="text-muted small">قم بحفظ نسخة من إعداداتك الحالية</p>
                <a href="backup-settings.php" class="btn btn-outline-danger">
                    <i class="bi bi-download"></i> تحميل نسخة احتياطية
                </a>
            </div>
            
            <div class="col-md-6">
                <h6>استعادة الإعدادات</h6>
                <p class="text-muted small">استعد الإعدادات من نسخة سابقة</p>
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#restoreModal">
                    <i class="bi bi-upload"></i> استعادة من نسخة
                </button>
            </div>
        </div>
    </div>
</div>

<!-- نموذج استعادة الإعدادات -->
<div class="modal fade" id="restoreModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">استعادة الإعدادات</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    تحذير: هذه العملية ستستبدل جميع الإعدادات الحالية.
                </div>
                
                <div class="mb-3">
                    <label for="backup_file" class="form-label">اختر ملف النسخة الاحتياطية</label>
                    <input type="file" class="form-control" id="backup_file" accept=".json,.sql">
                    <div class="form-text">يجب أن يكون الملف بصيغة JSON أو SQL</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="restoreSettings()">استعادة</button>
            </div>
        </div>
    </div>
</div>

<script>
function restoreSettings() {
    const fileInput = document.getElementById('backup_file');
    const file = fileInput.files[0];
    
    if (!file) {
        alert('يرجى اختيار ملف النسخة الاحتياطية');
        return;
    }
    
    const formData = new FormData();
    formData.append('backup_file', file);
    formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
    
    fetch('restore-settings.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('تم استعادة الإعدادات بنجاح');
            location.reload();
        } else {
            alert('خطأ: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('حدث خطأ أثناء استعادة الإعدادات');
    });
}
</script>

<?php require_once '../includes/footer.php';
