<?php
// /
//  * نظام الترقيم (Pagination)
//  */

// /
//  * إنشاء روابط الترقيم
//  */
function generate_pagination($current_page, $total_pages, $base_url, $params = []) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<nav aria-label="ترقيم الصفحات">';
    $html .= '<ul class="pagination justify-content-center">';
    
    // زر الصفحة السابقة
    if ($current_page > 1) {
        $prev_url = build_pagination_url($base_url, $current_page - 1, $params);
        $html .= '<li class="page-item">';
        $html .= '<a class="page-link" href="' . $prev_url . '" aria-label="السابق">';
        $html .= '<i class="bi bi-chevron-right"></i> السابق';
        $html .= '</a></li>';
    } else {
        $html .= '<li class="page-item disabled">';
        $html .= '<span class="page-link"><i class="bi bi-chevron-right"></i> السابق</span>';
        $html .= '</li>';
    }
    
    // الأرقام
    $start_page = max(1, $current_page - 2);
    $end_page = min($total_pages, $current_page + 2);
    
    if ($start_page > 1) {
        $first_url = build_pagination_url($base_url, 1, $params);
        $html .= '<li class="page-item"><a class="page-link" href="' . $first_url . '">1</a></li>';
        if ($start_page > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start_page; $i <= $end_page; $i++) {
        if ($i == $current_page) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $page_url = build_pagination_url($base_url, $i, $params);
            $html .= '<li class="page-item"><a class="page-link" href="' . $page_url . '">' . $i . '</a></li>';
        }
    }
    
    if ($end_page < $total_pages) {
        if ($end_page < $total_pages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $last_url = build_pagination_url($base_url, $total_pages, $params);
        $html .= '<li class="page-item"><a class="page-link" href="' . $last_url . '">' . $total_pages . '</a></li>';
    }
    
    // زر الصفحة التالية
    if ($current_page < $total_pages) {
        $next_url = build_pagination_url($base_url, $current_page + 1, $params);
        $html .= '<li class="page-item">';
        $html .= '<a class="page-link" href="' . $next_url . '" aria-label="التالي">';
        $html .= 'التالي <i class="bi bi-chevron-left"></i>';
        $html .= '</a></li>';
    } else {
        $html .= '<li class="page-item disabled">';
        $html .= '<span class="page-link">التالي <i class="bi bi-chevron-left"></i></span>';
        $html .= '</li>';
    }
    
    $html .= '</ul></nav>';
    
    return $html;
}

// /
//  * بناء رابط الترقيم
//  */
function build_pagination_url($base_url, $page, $params = []) {
    $query_params = $_GET;
    
    // إزالة page القديمة
    unset($query_params['page']);
    
    // دمج المعلمات الجديدة
    $query_params = array_merge($query_params, $params);
    $query_params['page'] = $page;
    
    // بناء الرابط
    $url = $base_url;
    if (strpos($base_url, '?') !== false) {
        $url .= '&' . http_build_query($query_params);
    } else {
        $url .= '?' . http_build_query($query_params);
    }
    
    return $url;
}

// /
//  * حساب الترقيم
//  */
function calculate_pagination($total_items, $current_page, $items_per_page) {
    $total_pages = ceil($total_items / $items_per_page);
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $items_per_page;
    $start_item = $offset + 1;
    $end_item = min($offset + $items_per_page, $total_items);
    
    return [
        'total_items' => $total_items,
        'total_pages' => $total_pages,
        'current_page' => $current_page,
        'items_per_page' => $items_per_page,
        'offset' => $offset,
        'start_item' => $start_item,
        'end_item' => $end_item,
        'has_previous' => $current_page > 1,
        'has_next' => $current_page < $total_pages
    ];
}

// /
//  * إنشاء تذييل الترقيم
//  */


function generate_pagination_footer($pagination_data) {
    $html = '<div class="pagination-footer">';
    $html .= '<div class="row align-items-center">';
    $html .= '<div class="col-md-6">';
    $html .= '<p class="text-muted mb-0">';
    $html .= 'عرض ' . $pagination_data['start_item'] . ' إلى ' . $pagination_data['end_item'] . ' من ' . $pagination_data['total_items'] . ' نتيجة';
    $html .= '</p>';
    $html .= '</div>';
    $html .= '<div class="col-md-6 text-md-end">';
    $html .= '<select class="form-select form-select-sm d-inline-block w-auto" id="items-per-page">';
    $options = [5, 10, 15, 20, 25, 50, 100];
    foreach ($options as $option) {
        $selected = ($option == $pagination_data['items_per_page']) ? 'selected' : '';
        $html .= '<option value="' . $option . '" ' . $selected . '>' . $option . ' عنصر في الصفحة</option>';
    }
    $html .= '</select>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}

// /
//  * ترقيم بسيط
//  */
function simple_pagination($current_page, $total_pages, $url_pattern) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<div class="simple-pagination">';
    
    if ($current_page > 1) {
        $prev_url = str_replace('{page}', $current_page - 1, $url_pattern);
        $html .= '<a href="' . $prev_url . '" class="btn btn-outline-primary btn-sm me-2">';
        $html .= '<i class="bi bi-chevron-right"></i> السابق';
        $html .= '</a>';
    }
    
    $html .= '<span class="mx-2">الصفحة ' . $current_page . ' من ' . $total_pages . '</span>';
    
    if ($current_page < $total_pages) {
        $next_url = str_replace('{page}', $current_page + 1, $url_pattern);
        $html .= '<a href="' . $next_url . '" class="btn btn-outline-primary btn-sm ms-2">';
        $html .= 'التالي <i class="bi bi-chevron-left"></i>';
        $html .= '</a>';
    }
    
    $html .= '</div>';
    
    return $html;
}

// /
//  * ترقيم تحميل المزيد
//  */
function load_more_pagination($current_page, $total_pages, $ajax_url, $container_id) {
    if ($current_page >= $total_pages) {
        return '';
    }
    
    $next_page = $current_page + 1;
    
    $html = '<div class="load-more-container text-center mt-4">';
    $html .= '<button class="btn btn-outline-primary load-more-btn" ';
    $html .= 'data-page="' . $next_page . '" ';
    $html .= 'data-total="' . $total_pages . '" ';
    $html .= 'data-url="' . htmlspecialchars($ajax_url) . '" ';
    $html .= 'data-container="' . $container_id . '">';
    $html .= '<i class="bi bi-arrow-clockwise me-2"></i> تحميل المزيد';
    $html .= '</button>';
    $html .= '</div>';
    
    return $html;
}

// /
//  * ترقيم بدون أرقام (السابق/التالي فقط)
//  */
function prev_next_pagination($current_page, $total_pages, $base_url, $params = []) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<div class="prev-next-pagination d-flex justify-content-between">';
    
    // زر السابق
    if ($current_page > 1) {
        $prev_url = build_pagination_url($base_url, $current_page - 1, $params);
        $html .= '<a href="' . $prev_url . '" class="btn btn-outline-primary">';
        $html .= '<i class="bi bi-chevron-right me-2"></i> الصفحة السابقة';
        $html .= '</a>';
    } else {
        $html .= '<span class="btn btn-outline-secondary disabled">';
        $html .= '<i class="bi bi-chevron-right me-2"></i> الصفحة السابقة';
        $html .= '</span>';
    }
    
    // زر التالي
    if ($current_page < $total_pages) {
        $next_url = build_pagination_url($base_url, $current_page + 1, $params);
        $html .= '<a href="' . $next_url . '" class="btn btn-outline-primary">';
        $html .= 'الصفحة التالية <i class="bi bi-chevron-left ms-2"></i>';
        $html .= '</a>';
    } else {
        $html .= '<span class="btn btn-outline-secondary disabled">';
        $html .= 'الصفحة التالية <i class="bi bi-chevron-left ms-2"></i>';
        $html .= '</span>';
    }
    
    $html .= '</div>';
    
    return $html;
}

// /
//  * ترقيم مع قائمة منسدلة
//  */


function dropdown_pagination($current_page, $total_pages, $base_url, $params = []) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<div class="dropdown-pagination">';
    $html .= '<div class="input-group">';
    
    // زر السابق
    if ($current_page > 1) {
        $prev_url = build_pagination_url($base_url, $current_page - 1, $params);
        $html .= '<a href="' . $prev_url . '" class="btn btn-outline-primary">';
        $html .= '<i class="bi bi-chevron-right"></i>';
        $html .= '</a>';
    } else {
        $html .= '<button class="btn btn-outline-secondary" disabled>';
        $html .= '<i class="bi bi-chevron-right"></i>';
        $html .= '</button>';
    }
    
    // القائمة المنسدلة
    $html .= '<select class="form-select page-selector" onchange="window.location.href=this.value">';
    for ($i = 1; $i <= $total_pages; $i++) {
        $page_url = build_pagination_url($base_url, $i, $params);
        $selected = ($i == $current_page) ? 'selected' : '';
        $html .= '<option value="' . $page_url . '" ' . $selected . '>الصفحة ' . $i . '</option>';
    }
    $html .= '</select>';
    
    // زر التالي
    if ($current_page < $total_pages) {
        $next_url = build_pagination_url($base_url, $current_page + 1, $params);
        $html .= '<a href="' . $next_url . '" class="btn btn-outline-primary">';
        $html .= '<i class="bi bi-chevron-left"></i>';
        $html .= '</a>';
    } else {
        $html .= '<button class="btn btn-outline-secondary" disabled>';
        $html .= '<i class="bi bi-chevron-left"></i>';
        $html .= '</button>';
    }
    
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}

// /
//  * ترقيم سريع
//  */
function quick_pagination($current_page, $total_pages, $url_pattern, $show_numbers = 5) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<div class="quick-pagination">';
    $html .= '<nav>';
    $html .= '<ul class="pagination pagination-sm">';
    
    // حساب الأرقام المراد عرضها
    $start_page = max(1, $current_page - floor($show_numbers / 2));
    $end_page = min($total_pages, $start_page + $show_numbers - 1);
    
    if ($end_page - $start_page + 1 < $show_numbers) {
        $start_page = max(1, $end_page - $show_numbers + 1);
    }
    
    // الأرقام
    for ($i = $start_page; $i <= $end_page; $i++) {
        $page_url = str_replace('{page}', $i, $url_pattern);
        if ($i == $current_page) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . $page_url . '">' . $i . '</a></li>';
        }
    }
    
    $html .= '</ul>';
    $html .= '</nav>';
    $html .= '</div>';
    
    return $html;
}

// /
//  * JavaScript للترقيم الديناميكي
//  */
function pagination_javascript() {
    $js = <<<JS
<script>
$(document).ready(function() {
    // تغيير عدد العناصر في الصفحة
    $('#items-per-page').change(function() {
        var itemsPerPage = $(this).val();
        var currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('per_page', itemsPerPage);
        currentUrl.searchParams.delete('page'); // العودة للصفحة الأولى
        window.location.href = currentUrl.toString();
    });
    
    // تحميل المزيد
    $('.load-more-btn').click(function() {
        var button = $(this);
        var page = button.data('page');
        var total = button.data('total');
        var url = button.data('url');
        var container = button.data('container');
        
        if (page > total) {
            button.hide();
            return;
        }
        
        button.prop('disabled', true).html('<i class="bi bi-arrow-clockwise spin"></i> جاري التحميل...');
        
        $.ajax({
            url: url,
            method: 'GET',
            data: { page: page },
            success: function(response) {
                if (response.success) {
                    $(container).append(response.html);
                    button.data('page', page + 1);


                    
                    if (page + 1 > total) {
                        button.hide();
                    } else {
                        button.prop('disabled', false).html('<i class="bi bi-plus"></i> تحميل المزيد');
                    }
                }
            }
        });
    });
});
</script>
<style>
.spin {
    animation: spin 1s linear infinite;
}
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>
JS;

    return $js;
}


?>