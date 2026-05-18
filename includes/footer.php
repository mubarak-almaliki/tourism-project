<?php
/**
 * تذييل الصفحة
 */
$settings = getSiteSettings();
?>
        </main>

        <!-- التذييل -->
        <footer class="footer py-5 mt-5">
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 col-md-6 mb-4">
                        <h5 class="mb-3">
                            <i class="bi bi-compass"></i> <?php echo $settings['site_name'] ?? 'السياحة العربية'; ?>
                        </h5>
                        <p class="text-light">
                            <?php echo $settings['site_description'] ?? 'أفضل موقع للسياحة والسفر في الوطن العربي'; ?>
                        </p>
                        <div class="social-links">
                            <?php if (!empty($settings['facebook_url'])): ?>
                                <a href="<?php echo $settings['facebook_url']; ?>" class="text-light me-3" target="_blank">
                                    <i class="bi bi-facebook"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($settings['twitter_url'])): ?>
                                <a href="<?php echo $settings['twitter_url']; ?>" class="text-light me-3" target="_blank">
                                    <i class="bi bi-twitter"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($settings['instagram_url'])): ?>
                                <a href="<?php echo $settings['instagram_url']; ?>" class="text-light me-3" target="_blank">
                                    <i class="bi bi-instagram"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($settings['youtube_url'])): ?>
                                <a href="<?php echo $settings['youtube_url']; ?>" class="text-light" target="_blank">
                                    <i class="bi bi-youtube"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-md-6 mb-4">
                        <h5 class="mb-3">روابط سريعة</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <a href="<?php echo SITE_URL; ?>/" class="text-light text-decoration-none">
                                    <i class="bi bi-chevron-left"></i> الرئيسية
                                </a>
                            </li>
                            <li class="mb-2">
                                <a href="<?php echo SITE_URL; ?>/destinations/" class="text-light text-decoration-none">
                                    <i class="bi bi-chevron-left"></i> الوجهات
                                </a>
                            </li>
                            <li class="mb-2">
                                <a href="<?php echo SITE_URL; ?>/blog/" class="text-light text-decoration-none">
                                    <i class="bi bi-chevron-left"></i> المدونة
                                </a>
                            </li>
                            <li class="mb-2">
                                <a href="<?php echo SITE_URL; ?>/about.php" class="text-light text-decoration-none">
                                    <i class="bi bi-chevron-left"></i> من نحن
                                </a>
                            </li>
                            <li class="mb-2">
                                <a href="<?php echo SITE_URL; ?>/contact.php" class="text-light text-decoration-none">
                                    <i class="bi bi-chevron-left"></i> اتصل بنا
                                </a>
                            </li>
                        </ul>
                    </div>

<div class="col-lg-3 col-md-6 mb-4">
                        <h5 class="mb-3">الفئات</h5>
                        <ul class="list-unstyled">
                            <?php
                            try {
                                $db = getDB();
                                $stmt = $db->query("SELECT id, name FROM categories WHERE is_active = 1 LIMIT 5");
                                $categories = $stmt->fetchAll();
                                
                                foreach ($categories as $category) {
                                    echo '<li class="mb-2">';
                                    echo '<a href="' . SITE_URL . '/destinations/category.php?id=' . $category['id'] . '" class="text-light text-decoration-none">';
                                    echo '<i class="bi bi-chevron-left"></i> ' . htmlspecialchars($category['name']);
                                    echo '</a></li>';
                                }
                            } catch (PDOException $e) {
                                error_log("Error loading categories: " . $e->getMessage());
                            }
                            ?>
                        </ul>
                    </div>
                    
                    <div class="col-lg-3 col-md-6 mb-4">
                        <h5 class="mb-3">اتصل بنا</h5>
                        <ul class="list-unstyled text-light">
                            <?php if (!empty($settings['site_email'])): ?>
                                <li class="mb-2">
                                    <i class="bi bi-envelope me-2"></i>
                                    <a href="mailto:<?php echo $settings['site_email']; ?>" class="text-light text-decoration-none">
                                        <?php echo $settings['site_email']; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (!empty($settings['site_phone'])): ?>
                                <li class="mb-2">
                                    <i class="bi bi-phone me-2"></i>
                                    <?php echo $settings['site_phone']; ?>
                                </li>
                            <?php endif; ?>
                            <?php if (!empty($settings['site_address'])): ?>
                                <li class="mb-2">
                                    <i class="bi bi-geo-alt me-2"></i>
                                    <?php echo $settings['site_address']; ?>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                
                <hr class="text-light">
                
                <div class="row">
                    <div class="col-md-6 text-center text-md-start">
                        <p class="mb-0">
                            &copy; <?php echo date('Y'); ?> <?php echo $settings['site_name'] ?? 'السياحة العربية'; ?>. جميع الحقوق محفوظة.
                        </p>
                    </div>
                    <div class="col-md-6 text-center text-md-end">
                        <p class="mb-0">
                            صمم بواسطة <span class="text-warning">فريق التطوير</span>
                        </p>
                    </div>
                </div>
            </div>
        </footer>

        <!-- JavaScript Libraries -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
        <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
        
        <!-- Animate.css -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
        
        <!-- SweetAlert2 -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Lightbox للصور -->
        <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
        
        <!-- Toast Container -->
        <div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 999999;"></div>
        
        <script>
            // تفعيل عناصر Bootstrap
            document.addEventListener('DOMContentLoaded', function() {
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
                
                var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
                var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
                    return new bootstrap.Popover(popoverTriggerEl);
                });
            });
            
            // تأكيد قبل الحذف
            function confirmDelete(message = 'هل أنت متأكد من الحذف؟') {
                return confirm(message);
            }
            
            // دالة عرض الإشعارات الموحدة
            function showNotification(title, message, type = 'success') {
                const icons = {
                    success: 'success',
                    error: 'error',
                    warning: 'warning',
                    info: 'info',
                    question: 'question'
                };
                
                const arabicTitles = {
                    success: 'نجاح',
                    error: 'خطأ',
                    warning: 'تحذير',
                    info: 'معلومة'
                };
                
                Swal.fire({
                    title: <strong>${arabicTitles[type] || title}</strong>,
                    text: message,
                    icon: icons[type]  'info',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    background: '#f8f9fa',
                    color: '#212529',
                    didOpen: (toast) => {
                        toast.addEventListener('mouseenter', Swal.stopTimer);
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                    },
                    customClass: {
                        container: 'custom-swal-container',
                        popup: 'custom-swal-popup',
                        title: 'custom-swal-title',
                        icon: 'custom-swal-icon'
                    }
                });
            }
            
            // دالة التحميل
            function showLoading(message = 'جاري المعالجة...') {
                Swal.fire({
                    title: message,
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    willOpen: () => {
                        Swal.showLoading();
                    }
                });
            }
            
            // دالة إخفاء التحميل
            function hideLoading() {
                Swal.close();
            }
            
            // دالة المحادثة مع المفضلة (للتوافق مع الكود القديم)
            function toggleFavorite(destinationId) {
                const button = $('#favorite-btn');
                const originalHtml = button.html();
                const originalClasses = button.attr('class');
                
                // إضافة مؤشر تحميل
                button.prop('disabled', true);
                button.html('<i class="bi bi-arrow-clockwise animate-spin me-2"></i> جاري المعالجة...');
                button.addClass('opacity-75');


                $.ajax({
                    url: '<?php echo SITE_URL; ?>/includes/ajax/favorite.php',
                    method: 'POST',
                    data: {
                        action: 'toggle',
                        destination_id: destinationId,
                        csrf_token: '<?php echo generateCSRFToken(); ?>'
                    },
                    success: function(response) {
                        try {
                            const result = JSON.parse(response);
                            
                            if (result.success) {
                                if (result.is_favorite) {
                                    // تحديث الزر للإضافة
                                    button.removeClass('btn-outline-danger opacity-75').addClass('btn-danger');
                                    button.html('<i class="bi bi-heart-fill me-2"></i> في المفضلة');
                                    
                                    // تأثير اهتزاز للزر
                                    button.addClass('animateanimated animatetada');
                                    setTimeout(() => {
                                        button.removeClass('animateanimated animatetada');
                                    }, 1000);
                                    
                                    // إشعار النجاح
                                    showNotification('نجاح', 'تمت إضافة الوجهة إلى المفضلة بنجاح!', 'success');
                                    
                                } else {
                                    // تحديث الزر للإزالة
                                    button.removeClass('btn-danger opacity-75').addClass('btn-outline-danger');
                                    button.html('<i class="bi bi-heart me-2"></i> أضف إلى المفضلة');
                                    
                                    // تأثير اهتزاز خفيف
                                    button.addClass('animateanimated animateshakeX');
                                    setTimeout(() => {
                                        button.removeClass('animateanimated animateshakeX');
                                    }, 1000);
                                    
                                    // إشعار المعلومات
                                    showNotification('تم', 'تمت إزالة الوجهة من المفضلة', 'info');
                                }
                            } else {
                                // إعادة الزر إلى حالته الأصلية
                                button.attr('class', originalClasses);
                                button.html(originalHtml);
                                
                                // إشعار الخطأ
                                showNotification('خطأ', result.message  'حدث خطأ غير متوقع', 'error');
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            button.attr('class', originalClasses);
                            button.html(originalHtml);
                            showNotification('خطأ', 'حدث خطأ في معالجة الاستجابة', 'error');
                        }
                        
                        button.prop('disabled', false);
                        button.removeClass('opacity-75');
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX error:', error);
                        button.attr('class', originalClasses);
                        button.html(originalHtml);
                        button.prop('disabled', false);
                        button.removeClass('opacity-75');
                        
                        showNotification('خطأ', 'تعذر الاتصال بالخادم. الرجاء المحاولة لاحقاً.', 'error');
                    },
                    timeout: 10000
                });
            }
            
            // إدارة المفضلة للعناصر المتعددة (للتوافق مع الكود القديم)

function toggleFavoriteOld(destinationId) {
                $.ajax({
                    url: '<?php echo SITE_URL; ?>/includes/ajax/favorite.php',
                    method: 'POST',
                    data: {
                        action: 'toggle',
                        destination_id: destinationId,
                        csrf_token: '<?php echo generateCSRFToken(); ?>'
                    },
                    success: function(response) {
                        var result = JSON.parse(response);
                        if (result.success) {
                            var button = $('.favorite-btn[data-id="' + destinationId + '"]');
                            if (result.is_favorite) {
                                button.removeClass('btn-outline-danger').addClass('btn-danger');
                                button.html('<i class="bi bi-heart-fill"></i> في المفضلة');
                                showNotification('نجاح', 'تمت الإضافة إلى المفضلة', 'success');
                            } else {
                                button.removeClass('btn-danger').addClass('btn-outline-danger');
                                button.html('<i class="bi bi-heart"></i> أضف إلى المفضلة');
                                showNotification('تم', 'تمت الإزالة من المفضلة', 'info');
                            }
                        } else {
                            showNotification('خطأ', result.message, 'error');
                        }
                    }
                });
            }
            
            // إرسال التقييم
            function submitReview(form) {
                var formData = new FormData(form);
                showLoading('جاري إرسال التقييم...');
                
                $.ajax({
                    url: form.action,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        hideLoading();
                        var result = JSON.parse(response);
                        if (result.success) {
                            showNotification('نجاح', 'تم إرسال التقييم بنجاح!', 'success');
                            setTimeout(() => {
                                location.reload();
                            }, 2000);
                        } else {
                            showNotification('خطأ', result.message, 'error');
                        }
                    },
                    error: function() {
                        hideLoading();
                        showNotification('خطأ', 'حدث خطأ أثناء إرسال التقييم', 'error');
                    }
                });
                
                return false;
            }
            
            // Lightbox إعدادات
            lightbox.option({
                'resizeDuration': 200,
                'wrapAround': true,
                'albumLabel': 'صورة %1 من %2',
                'fadeDuration': 300
            });
        </script>

        <!-- CSS إضافي داخلية -->
        <style>
            /* تخصيص SweetAlert2 */
            .custom-swal-container {
                z-index: 999999 !important;
            }
            
            .custom-swal-popup {
                border-radius: 12px !important;
                box-shadow: 0 10px 30px rgba(0,0,0,0.15) !important;
                border: 1px solid rgba(0,0,0,0.1) !important;
                font-family: 'Cairo', sans-serif !important;
            }
            
            .custom-swal-title {
                font-size: 1.1rem !important;
                font-weight: 600 !important;
                color: #2c3e50 !important;
                text-align: right !important;
            }
            
            .custom-swal-icon {

margin-left: 10px !important;
                margin-right: 0 !important;
            }
            
            .swal2-timer-progress-bar {
                background: linear-gradient(90deg, #3498db, #2ecc71) !important;
            }
            
            /* Animations */
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            .animate-spin {
                animation: spin 1s linear infinite;
            }
            
            .opacity-75 {
                opacity: 0.75 !important;
            }
            
            /* تأثير hover للزر */
            #favorite-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
                transition: all 0.3s ease;
            }
            
            #favorite-btn:active {
                transform: translateY(0);
            }
            
            /* تحسينات للزر في حالة التحميل */
            #favorite-btn[disabled] {
                cursor: not-allowed;
            }
        </style>
    </body>
</html>