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
                                <a href="<?php echo $settings['facebook_url']; ?>" class="text-light me-3">
                                    <i class="bi bi-facebook"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($settings['twitter_url'])): ?>
                                <a href="<?php echo $settings['twitter_url']; ?>" class="text-light me-3">
                                    <i class="bi bi-twitter"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($settings['instagram_url'])): ?>
                                <a href="<?php echo $settings['instagram_url']; ?>" class="text-light me-3">
                                    <i class="bi bi-instagram"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($settings['youtube_url'])): ?>
                                <a href="<?php echo $settings['youtube_url']; ?>" class="text-light">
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

        <!-- JavaScript -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
        <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
        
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
            
            // إدارة المفضلة (AJAX)
            function toggleFavorite(destinationId) {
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
                            } else {
                                button.removeClass('btn-danger').addClass('btn-outline-danger');
                                button.html('<i class="bi bi-heart"></i> أضف إلى المفضلة');
                            }
                        }
                    }
                });
            }
            
            // إرسال التقييم
            function submitReview(form) {
                var formData = new FormData(form);
                
                $.ajax({
                    url: form.action,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        var result = JSON.parse(response);
                        if (result.success) {
                            location.reload();
                        } else {
                            alert(result.message);
                        }
                    }
                });
                
                return false;
            }
        </script>

        <!-- Lightbox للصور -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
<script>
    lightbox.option({
        'resizeDuration': 200,
        'wrapAround': true,
        'albumLabel': 'صورة %1 من %2',
        'fadeDuration': 300
    });
</script>
    </body>
</html>
