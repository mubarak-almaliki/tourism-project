$(document).ready(function() {
    // تفعيل أدوات Bootstrap
    $('[data-bs-toggle="tooltip"]').tooltip();
    $('[data-bs-toggle="popover"]').popover();
    
    // إدارة المفضلة
    $('.favorite-btn').click(function() {
        var destinationId = $(this).data('id');
        var button = $(this);
        
        $.ajax({
            url: SITE_URL + '/includes/ajax/favorite.php',
            method: 'POST',
            data: {
                action: 'toggle',
                destination_id: destinationId,
                csrf_token: CSRF_TOKEN
            },
            success: function(response) {
                var result = JSON.parse(response);
                if (result.success) {
                    if (result.is_favorite) {
                        button.removeClass('btn-outline-danger').addClass('btn-danger');
                        button.html('<i class="bi bi-heart-fill"></i> في المفضلة');
                        showToast('تمت الإضافة إلى المفضلة', 'success');
                    } else {
                        button.removeClass('btn-danger').addClass('btn-outline-danger');
                        button.html('<i class="bi bi-heart"></i> أضف إلى المفضلة');
                        showToast('تمت الإزالة من المفضلة', 'info');
                    }
                } else {
                    showToast(result.message, 'error');
                }
            }
        });
    });
    
    // البحث التلقائي
    var searchTimer;
    $('#search-input').keyup(function() {
        clearTimeout(searchTimer);
        var query = $(this).val();
        
        if (query.length >= 2) {
            searchTimer = setTimeout(function() {
                performSearch(query);
            }, 500);
        }
    });
    
    // تحميل المزيد من المحتوى
    $('.load-more').click(function() {
        var button = $(this);
        var page = button.data('page');
        var container = button.data('container');
        
        button.prop('disabled', true).html('<i class="bi bi-arrow-clockwise"></i> جاري التحميل...');
        
        $.ajax({
            url: SITE_URL + '/includes/ajax/load-more.php',
            method: 'GET',
            data: {
                page: page,
                type: button.data('type'),
                container: container
            },
            success: function(response) {
                $(container).append(response.content);
                button.data('page', page + 1);
                
                if (!response.has_more) {
                    button.hide();
                }
                
                button.prop('disabled', false).html('<i class="bi bi-plus"></i> تحميل المزيد');
            }
        });
    });
    
    // إدارة التقييمات
    $('.rating-input label').click(function() {
        var rating = $(this).prev('input').val();
        $('#rating-value').val(rating);
    });
    
    // إرسال النماذج باستخدام AJAX
    $('.ajax-form').submit(function(e) {
        e.preventDefault();
        var form = $(this);
        var button = form.find('button[type="submit"]');
        
        button.prop('disabled', true).html('<i class="bi bi-arrow-clockwise"></i> جاري الحفظ...');
        
        $.ajax({
            url: form.attr('action'),
            method: form.attr('method'),
            data: form.serialize(),
            success: function(response) {
                var result = JSON.parse(response);
                
                if (result.success) {
                    showToast(result.message, 'success');
                    if (result.redirect) {
                        setTimeout(function() {
                            window.location.href = result.redirect;
                        }, 1500);
                    }
                } else {
                    showToast(result.message, 'error');
                }
                
                button.prop('disabled', false).html('حفظ');
            }
        });
    });

     function showToast(message, type) {
        var toast = $('<div class="toast align-items-center text-white bg-' + type + ' border-0" role="alert">' +
                     '<div class="d-flex">' +
                     '<div class="toast-body">' + message + '</div>' +
                     '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
                     '</div></div>');
        
        $('#toast-container').append(toast);
        var bsToast = new bootstrap.Toast(toast[0]);
        bsToast.show();
        
        toast.on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }
    
    // تحسين تجربة المستخدم على الأجهزة المحمولة
    if (/Mobi|Android/i.test(navigator.userAgent)) {
        $('input, select, textarea').on('focus', function() {
            $('html, body').animate({
                scrollTop: $(this).offset().top - 100
            }, 300);
        });
    }
    
    // حماية النماذج من الإرسال المزدوج
    $('form').submit(function() {
        var button = $(this).find('button[type="submit"]');
        if (button.data('submitted')) {
            return false;
        }
        button.data('submitted', true);
        return true;
    });
});

// دوال مساعدة
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

function formatDate(dateString) {
    var date = new Date(dateString);
    var options = { year: 'numeric', month: 'long', day: 'numeric' };
    return date.toLocaleDateString('ar-SA', options);
}

function validateEmail(email) {
    var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function showLoading() {
    $('.loading-overlay').fadeIn();
}

function hideLoading() {
    $('.loading-overlay').fadeOut();
}

// إدارة جلسة المستخدم
function checkSession() {
    setInterval(function() {
        $.get(SITE_URL + '/includes/ajax/session-check.php', function(response) {
            if (response === 'expired') {
                window.location.href = SITE_URL + '/auth/login.php?session=expired';
            }
        });
    }, 300000); // كل 5 دقائق
}

// تحسين SEO
function updateMetaTags(title, description, image) {
    document.title = title + ' | ' + SITE_NAME;
    $('meta[name="description"]').attr('content', description);
    $('meta[property="og:title"]').attr('content', title);
    $('meta[property="og:description"]').attr('content', description);
    $('meta[property="og:image"]').attr('content', image);
}

// نسخ النص
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        showToast('تم نسخ النص', 'success');
    }).catch(function(err) {
        console.error('فشل النسخ: ', err);
    });
}