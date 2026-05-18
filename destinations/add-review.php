<?php
ob_start();
$page_title = 'إضافة تقييم جديد';
require_once '../includes/header.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// التحقق من تسجيل الدخول

requireLogin();
$destination_id = intval($_GET['destination_id'] ?? 0);

if (!$destination_id) {
    setAlert('error', 'الوجهة غير محددة');
    header('Location: index.php');
    exit;
}

try {
    $db = getDB();
    
    // التحقق من وجود الوجهة
    $stmt = $db->prepare("SELECT id, title FROM destinations WHERE id = ? AND is_active = 1");
    $stmt->execute([$destination_id]);
    $destination = $stmt->fetch();
    
    if (!$destination) {
        setAlert('error', 'الوجهة غير موجودة أو غير نشطة');
        header('Location: index.php');
        exit;
    }
    
    // التحقق من وجود تقييم سابق من نفس المستخدم
    $user_id = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id FROM reviews WHERE destination_id = ? AND user_id = ?");
    $stmt->execute([$destination_id, $user_id]);
    
    if ($stmt->fetch()) {
        setAlert('warning', 'لقد قمت بتقييم هذه الوجهة من قبل. يمكنك تعديل تقييمك السابق.');
        header('Location: ../user/my-reviews.php');
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Error loading destination: " . $e->getMessage());
    setAlert('error', 'حدث خطأ أثناء تحميل بيانات الوجهة');
    header('Location: index.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من توكن CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'توكن الأمان غير صالح';
    }
    
    // الحصول على البيانات
    $rating = intval($_POST['rating'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $comment = sanitize($_POST['comment'] ?? '');
    
    // التحقق من البيانات
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'التقييم يجب أن يكون بين 1 و 5';
    }
    
    if (empty($comment) || strlen($comment) < 10) {
        $errors[] = 'التعليق يجب أن يحتوي على 10 أحرف على الأقل';
    }
    
    if (strlen($title) > 200) {
        $errors[] = 'عنوان التقييم يجب أن لا يتجاوز 200 حرف';
    }
    
    // التحقق من الصور
    $max_images = 10;
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    $uploaded_files = [];
    if (!empty($_FILES['images']['name'][0])) {
        $total_files = count($_FILES['images']['name']);
        
        if ($total_files > $max_images) {
            $errors[] = 'يمكنك رفع ' . $max_images . ' صور كحد أقصى';
        }
        
        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            
            $file_type = $_FILES['images']['type'][$i];
            $file_size = $_FILES['images']['size'][$i];
            
            if (!in_array($file_type, $allowed_types)) {
                $errors[] = 'نوع الصورة غير مدعوم. المسموح: JPG, PNG, GIF, WebP';
                break;
            }
            
            if ($file_size > $max_size) {
                $errors[] = 'حجم الصورة يجب أن لا يتجاوز 5MB';
                break;
            }
        }
    }
    
    // إذا لم تكن هناك أخطاء
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // إضافة التقييم
            $stmt = $db->prepare("INSERT INTO reviews (destination_id, user_id, rating, title, comment, is_approved) 
                                 VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $destination_id,
                $user_id,
                $rating,
                $title ?: null,
                $comment,
                false // التقييم يحتاج إلى موافقة المدير
            ]);
            
            $review_id = $db->lastInsertId();
            
            // رفع الصور إذا وجدت
            $uploaded_images = [];

if (!empty($_FILES['images']['name'][0])) {
                // إنشاء مجلد إذا لم يكن موجوداً
                $upload_dir = ROOT_PATH . 'uploads/reviews/' . $review_id . '/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $total_files = count($_FILES['images']['name']);
                
                for ($i = 0; $i < $total_files; $i++) {
                    if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    
                    $file_name = $_FILES['images']['name'][$i];
                    $file_tmp = $_FILES['images']['tmp_name'][$i];
                    $file_type = $_FILES['images']['type'][$i];
                    
                    // إنشاء اسم فريد للصورة
                    $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
                    $new_file_name = uniqid('review_', true) . '.' . $file_extension;
                    $file_path = $upload_dir . $new_file_name;
                    
                    // رفع الصورة
                    if (move_uploaded_file($file_tmp, $file_path)) {
                        $uploaded_images[] = [
                            'original' => SITE_URL . '/uploads/reviews/' . $review_id . '/' . $new_file_name,
                            'thumbnail' => SITE_URL . '/uploads/reviews/' . $review_id . '/' . $new_file_name,
                            'filename' => $new_file_name
                        ];
                    }
                }

if (!empty($uploaded_images)) {
                    // تحديث التقييم بروابط الصور
                    $stmt = $db->prepare("UPDATE reviews SET review_images = ? WHERE id = ?");
                    $stmt->execute([json_encode($uploaded_images), $review_id]);
                }
            }
            
            $db->commit();
            
            setAlert('success', 'تم إضافة تقييمك بنجاح! سيتم عرضه بعد المراجعة من قبل الإدارة.');
            $success = true;
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Error adding review: " . $e->getMessage());
            $errors[] = 'حدث خطأ أثناء إضافة التقييم. الرجاء المحاولة لاحقاً.';
        } catch (Exception $e) {
            $db->rollBack();
            error_log("General error adding review: " . $e->getMessage());
            $errors[] = 'حدث خطأ غير متوقع. الرجاء المحاولة لاحقاً.';
        }
    }
    
    if (!empty($errors)) {
        foreach ($errors as $error) {
            setAlert('error', $error);
        }
    }
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h1 class="text-center mb-4 page-title">
                        <i class="bi bi-star"></i> أضف تقييمك لـ <?php echo htmlspecialchars($destination['title']); ?>
                    </h1>
                    
                    <p class="text-center text-muted mb-4">
                        شارك تجربتك مع الآخرين لمساعدتهم في اتخاذ قرارهم
                    </p>
                    
                    <?php if (!$success): ?>
                    <form method="POST" action="<?php echo $_SERVER['PHP_SELF'] . '?destination_id=' . $destination_id; ?>" 
                          enctype="multipart/form-data" id="review-form">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <!-- التقييم بالنجوم -->
                        <div class="mb-4">
                            <label class="form-label d-block mb-3">
                                <strong>التقييم العام</strong>
                                <small class="text-muted">(من 5 نجوم)</small>
                            </label>
                            
                            <div class="rating-input text-center">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                <label for="star<?php echo $i; ?>" class="star-label">
                                    <i class="bi bi-star fs-1"></i>
                                    <span class="star-text"><?php echo $i; ?></span>
                                </label>
                                <?php endfor; ?>
                            </div>
                            
                            <div class="text-center mt-2">
                                <span id="rating-text" class="text-muted">اختر عدد النجوم</span>
                            </div>
                        </div>
                        
                        <!-- عنوان التقييم -->
                        <div class="mb-3">
                            <label for="title" class="form-label">عنوان التقييم (اختياري)</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="title" 
                                   name="title" 
                                   placeholder="اكتب عنواناً مختصراً يلخص تجربتك"
                                   maxlength="200">
                            <div class="form-text">مثال: "تجربة رائعة في أحضان الطبيعة"</div>
                        </div>

<!-- نص التقييم -->
                        <div class="mb-4">
                            <label for="comment" class="form-label">تفاصيل التقييم *</label>
                            <textarea class="form-control" 
                                      id="comment" 
                                      name="comment" 
                                      rows="6" 
                                      placeholder="اكتب تفاصيل تجربتك في هذه الوجهة..." 
                                      required></textarea>
                            <div class="form-text">
                                اكتب تفاصيل تجربتك، ما أعجبك، ما لم يعجبك، نصائح للزوار الآخرين.
                                <span id="char-count">0</span>/1000 حرف
                            </div>
                        </div>
                        
                        <!-- رفع الصور -->
                        <div class="mb-4">
                            <label class="form-label d-block mb-3">
                                <strong>أضف صور من تجربتك (اختياري)</strong>
                                <small class="text-muted">(حد أقصى 10 صور، 5MB لكل صورة)</small>
                            </label>
                            
                            <div class="border rounded-3 p-3 bg-light">
                                <!-- منطقة السحب والإفلات -->
                                <div class="drop-zone mb-3" id="drop-zone">
                                    <div class="text-center py-4">
                                        <i class="bi bi-cloud-arrow-up fs-1 text-muted mb-3"></i>
                                        <p class="mb-2">اسحب وأفلت الصور هنا</p>
                                        <p class="text-muted small mb-3">أو</p>
                                        <button type="button" class="btn btn-outline-primary" id="browse-btn">
                                            <i class="bi bi-folder2-open"></i> تصفح الصور
                                        </button>
                                        <input type="file" 
                                               id="image-input" 
                                               name="images[]" 
                                               multiple 
                                               accept="image/*" 
                                               class="d-none">
                                    </div>
                                </div>

<!-- معاينة الصور -->
                                <div id="image-preview" class="row g-2 mb-3 d-none">
                                    <div class="col-12">
                                        <h6 class="mb-2">الصور المختارة:</h6>
                                    </div>
                                    <!-- سيتم إضافة الصور هنا عبر JavaScript -->
                                </div>
                                
                                <!-- معلومات الصور -->
                                <div class="text-muted small">
                                    <i class="bi bi-info-circle"></i> الصور المسموحة: JPG, PNG, GIF, WebP
                                </div>
                            </div>
                        </div>
                        
                        <!-- نصائح لإضافة تقييم جيد -->
                        <div class="alert alert-info mb-4">
                            <h6><i class="bi bi-lightbulb"></i> نصائح لتقييم مفيد:</h6>
                            <ul class="mb-0">
                                <li>اكتب تجربتك الشخصية بصدق ووضوح</li>
                                <li>اذكر ما أعجبك وما لم يعجبك</li>
                                <li>قدم نصائح عملية للزوار الآخرين</li>
                                <li>أضف صوراً توضح تجربتك</li>
                                <li>تجنب المعلومات الشخصية أو المسيئة</li>
                            </ul>
                        </div>
                        
                        <!-- الأزرار -->
                        <div class="d-flex justify-content-between">
                            <a href="single.php?id=<?php echo $destination_id; ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-right"></i> إلغاء والعودة
                            </a>
                            
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-send"></i> إرسال التقييم
                            </button>
                        </div>
                    </form>
                    <?php else: ?>
                    <!-- رسالة النجاح -->
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="bi bi-check-circle-fill text-success fs-1"></i>
                        </div>
                        <h3 class="mb-3">تم إضافة تقييمك بنجاح!</h3>
                        <p class="text-muted mb-4">
                            سيتم مراجعة تقييمك من قبل الإدارة قبل عرضه على الموقع.
                            ستتلقى إشعاراً عند الموافقة على تقييمك.
                        </p>
                        <div class="d-flex justify-content-center gap-3">
                            <a href="single.php?id=<?php echo $destination_id; ?>" class="btn btn-primary">
                                <i class="bi bi-compass"></i> العودة إلى الوجهة
                            </a>
                            <a href="../user/my-reviews.php" class="btn btn-outline-primary">
                                <i class="bi bi-list-check"></i> عرض تقييماتي
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // إدارة التقييم بالنجوم
    $('.rating-input input').change(function() {
        var rating = $(this).val();
        var ratingTexts = {
            1: 'سيء جداً',
            2: 'سيء',
            3: 'متوسط',
            4: 'جيد',
            5: 'ممتاز'
        };
        
        $('#rating-text').text(ratingTexts[rating] + ' (' + rating + ' نجوم)');
        
        // تحديث النجوم المختارة
        $('.star-label i').removeClass('bi-star-fill text-warning').addClass('bi-star');
        $(this).next('.star-label').find('i').removeClass('bi-star').addClass('bi-star-fill text-warning');

$(this).nextAll('.star-label').find('i').removeClass('bi-star').addClass('bi-star-fill text-warning');
    });
    
    // عداد الأحرف
    $('#comment').keyup(function() {
        var length = $(this).val().length;
        $('#char-count').text(length);
        
        if (length > 1000) {
            $('#char-count').addClass('text-danger');
        } else {
            $('#char-count').removeClass('text-danger');
        }
    });
    
    // إدارة رفع الصور
    var dropZone = $('#drop-zone');
    var imageInput = $('#image-input');
    var browseBtn = $('#browse-btn');
    var imagePreview = $('#image-preview');
    var maxFiles = 10;
    var currentFiles = 0;
    
    // فتح نافذة اختيار الملفات
    browseBtn.click(function() {
        imageInput.click();
    });
    
    // معالجة اختيار الملفات
    imageInput.change(function() {
        handleFiles(this.files);
    });
    
    // دالة السحب والإفلات
    dropZone.on('dragover', function(e) {
        e.preventDefault();
        dropZone.addClass('drop-zone--over');
    });
    
    dropZone.on('dragleave', function(e) {
        e.preventDefault();
        dropZone.removeClass('drop-zone--over');
    });
    
    dropZone.on('drop', function(e) {
        e.preventDefault();
        dropZone.removeClass('drop-zone--over');
        
        var files = e.originalEvent.dataTransfer.files;
        handleFiles(files);
    });
    
    // دالة معالجة الملفات
    function handleFiles(files) {
        if (currentFiles + files.length > maxFiles) {
            alert('يمكنك رفع ' + maxFiles + ' صور كحد أقصى');
            return;
        }
        
        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            
            // التحقق من نوع الملف
            if (!file.type.match('image.*')) {
                alert('الملف ' + file.name + ' ليس صورة');
                continue;
            }
            
            // التحقق من حجم الملف
            if (file.size > 5 * 1024 * 1024) {
                alert('الصورة ' + file.name + ' أكبر من 5MB');
                continue;
            }
            
            currentFiles++;
            previewImage(file);
        }

// إظهار منطقة المعاينة
        imagePreview.removeClass('d-none');
    }
    
    // دالة معاينة الصور
    function previewImage(file) {
        var reader = new FileReader();
        
        reader.onload = function(e) {
            var col = $('<div class="col-6 col-md-4 col-lg-3"></div>');
            var preview = $(
                <div class="position-relative">
                    <img src="${e.target.result}" 
                         class="img-fluid rounded-3 mb-2"
                         style="height: 120px; object-fit: cover; width: 100%;">
                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 remove-image">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            );
            
            col.append(preview);
            imagePreview.append(col);
            
            // إضافة زر الحذف
            preview.find('.remove-image').click(function() {
                $(this).closest('.col-6').remove();
                currentFiles--;
                
                if (currentFiles === 0) {
                    imagePreview.addClass('d-none');
                }
                
                // تحديث input الملفات
                updateFileInput();
            });
        };
        
        reader.readAsDataURL(file);
    }
    
    // تحديث input الملفات بعد الحذف
    function updateFileInput() {
        // هذه الدالة تحتاج إلى تنفيذ أكثر تعقيداً في حالة حذف الملفات المحددة
        // لأغراض العرض، سنتركها بسيطة
        console.log('Files updated, current count: ' + currentFiles);
    }
    
    // التحقق من النموذج قبل الإرسال
    $('#review-form').submit(function(e) {
        var rating = $('input[name="rating"]:checked').val();
        var comment = $('#comment').val().trim();
        
        if (!rating) {
            alert('يرجى اختيار تقييم بالنجوم');
            e.preventDefault();
            return false;
        }
        
        if (comment.length < 10) {
            alert('التعليق يجب أن يحتوي على 10 أحرف على الأقل');
            e.preventDefault();
            return false;
        }
        
        if (comment.length > 1000) {
            alert('التعليق يجب أن لا يتجاوز 1000 حرف');
            e.preventDefault();
            return false;
        }
        
        return true;
    });
});
</script>

<style>
.rating-input {
    direction: ltr;
    unicode-bidi: bidi-override;
}

.rating-input input {
    display: none;
}

.star-label {
    font-size: 3rem;
    color: #ddd;
    cursor: pointer;
    transition: all 0.2s;
    margin: 0 5px;
    position: relative;
    display: inline-block;
}

.star-label:hover,
.star-label:hover ~ .star-label,
.rating-input input:checked ~ .star-label {
    color: #f39c12;
}

.star-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 1rem;
    font-weight: bold;
    color: white;
    opacity: 0;
    transition: opacity 0.2s;
}

.star-label:hover .star-text,
.rating-input input:checked ~ .star-label .star-text {
    opacity: 1;
}

.drop-zone {
    border: 2px dashed #dee2e6;
    border-radius: 10px;
    transition: all 0.3s;
    cursor: pointer;
}

.drop-zone--over {
    border-color: #3498db;
    background-color: rgba(52, 152, 219, 0.1);
}

#image-preview img {
    transition: transform 0.3s;
}

#image-preview img:hover {
    transform: scale(1.05);
}

.remove-image {
    width: 25px;
    height: 25px;
    padding: 0;
    border-radius: 50%;
    font-size: 0.8rem;
}

@media (max-width: 768px) {
    .star-label {
        font-size: 2.5rem;
        margin: 0 3px;
    }
    
    .star-text {
        font-size: 0.8rem;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>