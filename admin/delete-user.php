<?php
/**
 * حذف المستخدمين - ملف المدير
 */
ob_start();

require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';
// التحقق من صلاحيات المدير
requireAdmin();

$user_id = intval($_GET['id'] ?? 0);

if (!$user_id) {
    setAlert('error', 'معرف المستخدم غير صالح');
    header('Location: users.php');
    exit;
}

// منع حذف المدير الرئيسي أو المستخدم الحالي
if ($user_id == 1) {
    setAlert('error', 'لا يمكن حذف المدير الرئيسي');
    header('Location: users.php');
    exit;
}

if ($user_id == $_SESSION['user_id']) {
    setAlert('error', 'لا يمكن حذف حسابك الشخصي');
    header('Location: users.php');
    exit;
}

try {
    $db = getDB();
    
    // جلب بيانات المستخدم للتحقق
    $stmt = $db->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        setAlert('error', 'المستخدم غير موجود');
        header('Location: users.php');
        exit;
    }
    
    // التحقق من تأكيد الحذف
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $confirm = $_POST['confirm'] ?? '';
        
        if ($confirm === 'نعم') {
            // حذف المستخدم
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            setAlert('success', 'تم حذف المستخدم "' . htmlspecialchars($user['name']) . '" بنجاح');
            header('Location: users.php');
            exit;
        } else {
            setAlert('info', 'تم إلغاء عملية الحذف');
            header('Location: users.php');
            exit;
        }
    }
    
} catch (PDOException $e) {
    error_log("Error deleting user: " . $e->getMessage());
    setAlert('error', 'حدث خطأ أثناء حذف المستخدم. قد يكون مرتبطاً ببيانات أخرى.');
    header('Location: users.php');
    exit;
}

$page_title = 'حذف المستخدم';
require_once '../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h1 class="text-center mb-4 text-danger">
                        <i class="bi bi-exclamation-triangle"></i> تأكيد الحذف
                    </h1>
                    
                    <div class="alert alert-danger">
                        <h5><i class="bi bi-exclamation-octagon"></i> تحذير!</h5>
                        <p class="mb-0">
                            أنت على وشك حذف المستخدم <strong><?php echo htmlspecialchars($user['name']); ?></strong> 
                            (<strong><?php echo htmlspecialchars($user['email']); ?></strong>).
                        </p>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="bi bi-info-circle"></i> ملاحظات مهمة:</h6>
                        <ul class="mb-0">
                            <li>لا يمكن التراجع عن هذه العملية</li>
                            <li>سيتم حذف جميع بيانات المستخدم المرتبطة</li>
                            <li>سيتم حذف التقييمات التي كتبها المستخدم</li>
                            <li>سيتم حذف قائمة المفضلة الخاصة به</li>
                        </ul>
                    </div>
                    
                    <form method="POST" action="<?php echo $_SERVER['PHP_SELF'] . '?id=' . $user_id; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">تأكيد الحذف</label>
                            <div class="form-text mb-3">
                                اكتب "<strong>نعم</strong>" في المربع أدناه لتأكيد الحذف
                            </div>
                            <input type="text" 
                                   class="form-control" 
                                   name="confirm"

required
                                   autocomplete="off">
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="users.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-right"></i> إلغاء والعودة
                            </a>
                            
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash"></i> حذف المستخدم نهائياً
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>