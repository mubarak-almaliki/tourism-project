<?php
// /
//  * ملف التنقل الديناميكي
//  */

// /
//  * إنشاء قائمة التنقل الرئيسية
//  */
function generate_main_navigation() {
    $navigation = [
        [
            'title' => 'الرئيسية',
            'url' => SITE_URL . '/',
            'icon' => 'bi-house',
            'active' => basename($_SERVER['PHP_SELF']) == 'index.php'
        ],
        [
            'title' => 'الوجهات',
            'url' => SITE_URL . '/destinations/',
            'icon' => 'bi-map',
            'active' => strpos($_SERVER['REQUEST_URI'], '/destinations/') !== false
        ],
        [
            'title' => 'المدونة',
            'url' => SITE_URL . '/blog/',
            'icon' => 'bi-journal-text',
            'active' => strpos($_SERVER['REQUEST_URI'], '/blog/') !== false
        ],
        [
            'title' => 'من نحن',
            'url' => SITE_URL . '/about.php',
            'icon' => 'bi-info-circle',
            'active' => basename($_SERVER['PHP_SELF']) == 'about.php'
        ],
        [
            'title' => 'اتصل بنا',
            'url' => SITE_URL . '/contact.php',
            'icon' => 'bi-envelope',
            'active' => basename($_SERVER['PHP_SELF']) == 'contact.php'
        ]
    ];
    
    return $navigation;
}

// /
//  * إنشاء قائمة تنقص المدير
//  */
function generate_admin_navigation() {
    if (!isAdmin()) {
        return [];
    }
    
    $admin_nav = [
        [
            'title' => 'لوحة التحكم',
            'url' => SITE_URL . '/admin/',
            'icon' => 'bi-speedometer2',
            'active' => basename($_SERVER['PHP_SELF']) == 'index.php'
        ],
        [
            'title' => 'المستخدمين',
            'url' => SITE_URL . '/admin/users.php',
            'icon' => 'bi-people',
            'active' => basename($_SERVER['PHP_SELF']) == 'users.php'
        ],
        [
            'title' => 'الوجهات',
            'url' => SITE_URL . '/admin/destinations.php',
            'icon' => 'bi-compass',
            'active' => basename($_SERVER['PHP_SELF']) == 'destinations.php'
        ],
        [
            'title' => 'الفئات',
            'url' => SITE_URL . '/admin/categories.php',
            'icon' => 'bi-tags',
            'active' => basename($_SERVER['PHP_SELF']) == 'categories.php'
        ],
        [
            'title' => 'المقالات',
            'url' => SITE_URL . '/admin/articles.php',
            'icon' => 'bi-journal-text',
            'active' => basename($_SERVER['PHP_SELF']) == 'articles.php'
        ],
        [
            'title' => 'التقييمات',
            'url' => SITE_URL . '/admin/reviews.php',
            'icon' => 'bi-star',
            'active' => basename($_SERVER['PHP_SELF']) == 'reviews.php'
        ],
        [
            'title' => 'إعدادات الموقع',
            'url' => SITE_URL . '/admin/settings.php',
            'icon' => 'bi-gear',
            'active' => basename($_SERVER['PHP_SELF']) == 'settings.php'
        ]
    ];
    
    return $admin_nav;
}

// /
//  * إنشاء قائمة تنقص المستخدم
//  */
function generate_user_navigation() {
    if (!isLoggedIn()) {
        return [];
    }
    
    $user_nav = [
        [
            'title' => 'لوحة التحكم',
            'url' => SITE_URL . '/user/dashboard.php',
            'icon' => 'bi-speedometer2',
            'active' => basename($_SERVER['PHP_SELF']) == 'dashboard.php'
        ],
        [
            'title' => 'الملف الشخصي',
            'url' => SITE_URL . '/user/profile.php',
            'icon' => 'bi-person',
            'active' => basename($_SERVER['PHP_SELF']) == 'profile.php'
        ],
        [
            'title' => 'المفضلة',
            'url' => SITE_URL . '/user/favorites.php',
            'icon' => 'bi-heart',
            'active' => basename($_SERVER['PHP_SELF']) == 'favorites.php'
        ],
        [
            'title' => 'تقييماتي',
            'url' => SITE_URL . '/user/my-reviews.php',
            'icon' => 'bi-star',
            'active' => basename($_SERVER['PHP_SELF']) == 'my-reviews.php'
        ],
        [
            'title' => 'إعدادات الحساب',
            'url' => SITE_URL . '/user/settings.php',

'icon' => 'bi-gear',
            'active' => basename($_SERVER['PHP_SELF']) == 'settings.php'
        ]
    ];
    
    return $user_nav;
}


//  * إنشاء breadcrumbs
//  */
function generate_breadcrumbs() {
    $current_url = $_SERVER['REQUEST_URI'];
    $base_url = SITE_URL;
    
    $breadcrumbs = [
        [
            'title' => 'الرئيسية',
            'url' => $base_url . '/',
            'active' => false
        ]
    ];
    
    // تحليل المسار
    $path = parse_url($current_url, PHP_URL_PATH);
    $segments = explode('/', trim($path, '/'));
    
    $current_path = '';
    
    foreach ($segments as $segment) {
        if (empty($segment)) continue;
        
        $current_path .= '/' . $segment;
        
        // تحديد عنوان القسم
        $title = get_section_title($segment, $current_path);
        
        if ($title) {
            $breadcrumbs[] = [
                'title' => $title,
                'url' => $base_url . $current_path,
                'active' => ($current_path == $path)
            ];
        }
    }
    
    return $breadcrumbs;
}

// /
//  * الحصول على عنوان القسم
//  */
function get_section_title($segment, $path) {
    $titles = [
        'destinations' => 'الوجهات',
        'blog' => 'المدونة',
        'about.php' => 'من نحن',
        'contact.php' => 'اتصل بنا',
        'auth' => 'المصادقة',
        'login.php' => 'تسجيل الدخول',
        'register.php' => 'إنشاء حساب',
        'admin' => 'لوحة التحكم',
        'user' => 'حسابي',
        'dashboard.php' => 'لوحة التحكم',
        'profile.php' => 'الملف الشخصي',
        'favorites.php' => 'المفضلة',
        'my-reviews.php' => 'تقييماتي',
        'settings.php' => 'الإعدادات'
    ];
    
    // التحقق من وجود عنوان مباشر
    if (isset($titles[$segment])) {
        return $titles[$segment];
    }
    
    // للصفحات الديناميكية
    if (strpos($path, '/destinations/single.php') !== false) {
        return 'تفاصيل الوجهة';
    }
    
    if (strpos($path, '/destinations/category.php') !== false) {
        return 'تصنيف الوجهات';
    }
    
    if (strpos($path, '/blog/single.php') !== false) {
        return 'مقال';
    }
    
    return ucfirst(str_replace(['_', '.php'], [' ', ''], $segment));
}

// /
//  * عرض قائمة التنقل
//  */
function display_navigation($navigation, $type = 'main') {
    if (empty($navigation)) {
        return '';
    }
    
    $html = '';
    
    switch ($type) {
        case 'main':
            $html .= '<ul class="navbar-nav me-auto">';
            foreach ($navigation as $item) {
                $active_class = $item['active'] ? 'active' : '';
                $html .= '<li class="nav-item">';
                $html .= '<a class="nav-link ' . $active_class . '" href="' . $item['url'] . '">';
                $html .= '<i class="bi ' . $item['icon'] . '"></i> ' . $item['title'];
                $html .= '</a></li>';
            }
            $html .= '</ul>';
            break;
            
        case 'sidebar':
            $html .= '<div class="list-group list-group-flush">';
            foreach ($navigation as $item) {
                $active_class = $item['active'] ? 'active' : '';
                $html .= '<a href="' . $item['url'] . '" class="list-group-item list-group-item-action ' . $active_class . '">';
                $html .= '<i class="bi ' . $item['icon'] . ' me-2"></i> ' . $item['title'];
                $html .= '</a>';
            }
            $html .= '</div>';
            break;
            
        case 'dropdown':
            $html .= '<div class="dropdown-menu dropdown-menu-end">';
            foreach ($navigation as $item) {
                $active_class = $item['active'] ? 'active' : '';
                $html .= '<a class="dropdown-item ' . $active_class . '" href="' . $item['url'] . '">';
                $html .= '<i class="bi ' . $item['icon'] . ' me-2"></i> ' . $item['title'];
                $html .= '</a>';
            }
            $html .= '</div>';
            break;
    }
    
    return $html;
}

// /
//  * عرض breadcrumbs
//  */

function display_breadcrumbs($breadcrumbs) {
    if (count($breadcrumbs) <= 1) {
        return '';
    }
    
    $html = '<nav aria-label="breadcrumb">';
    $html .= '<ol class="breadcrumb">';
    
    foreach ($breadcrumbs as $index => $crumb) {
        $is_last = ($index === count($breadcrumbs) - 1);
        
        if ($is_last) {
            $html .= '<li class="breadcrumb-item active" aria-current="page">' . $crumb['title'] . '</li>';
        } else {
            $html .= '<li class="breadcrumb-item"><a href="' . $crumb['url'] . '">' . $crumb['title'] . '</a></li>';
        }
    }
    
    $html .= '</ol></nav>';
    return $html;
}

// /
//  * إنشاء قائمة التصنيفات للتنقل
//  */
function generate_categories_navigation($limit = 8) {
    try {
        $db = getDB();
        $stmt = $db->query("SELECT id, name, icon FROM categories WHERE is_active = 1 ORDER BY name LIMIT $limit");
        $categories = $stmt->fetchAll();
        
        $nav = [];
        foreach ($categories as $category) {
            $nav[] = [
                'title' => $category['name'],
                'url' => SITE_URL . '/destinations/category.php?id=' . $category['id'],
                'icon' => $category['icon'] ?: 'bi-folder',
                'active' => false
            ];
        }
        
        return $nav;
    } catch (PDOException $e) {
        error_log("Error loading categories navigation: " . $e->getMessage());
        return [];
    }
}

// /
//  * إنشاء قائمة الصفحات السريعة
//  */
function generate_quick_links() {
    $links = [
        [
            'title' => 'الوجهات المميزة',
            'url' => SITE_URL . '/destinations/?featured=1',
            'icon' => 'bi-star'
        ],
        [
            'title' => 'آخر المقالات',
            'url' => SITE_URL . '/blog/',
            'icon' => 'bi-newspaper'
        ],
        [
            'title' => 'اتصل بنا',
            'url' => SITE_URL . '/contact.php',
            'icon' => 'bi-telephone'
        ],
        [
            'title' => 'خريطة الموقع',
            'url' => SITE_URL . '/sitemap.php',
            'icon' => 'bi-diagram-3'
        ]
    ];
    
    return $links;
}

// /
//  * إنشاء قائمة المستخدم السريعة
//  */
function generate_user_quick_links() {
    if (!isLoggedIn()) {
        return [];
    }
    
    $user = getCurrentUser();
    
    $links = [
        [
            'title' => 'مرحباً ' . (isset($user['name']) ? $user['name'] : 'مستخدم'),
            'url' => SITE_URL . '/user/dashboard.php',
            'icon' => 'bi-person-circle'
        ],
        [
            'title' => 'تسجيل الخروج',
            'url' => SITE_URL . '/auth/logout.php',
            'icon' => 'bi-box-arrow-right',
            'class' => 'text-danger'
        ]
    ];
    
    return $links;
}

// /
//  * التحقق من الصلاحيات للتنقل
//  */
function check_navigation_permission($page) {
    $permissions = [
        'admin/*' => 'isAdmin',
        'user/*' => 'isLoggedIn',
        'auth/login.php' => '!isLoggedIn',
        'auth/register.php' => '!isLoggedIn'
    ];
    
    foreach ($permissions as $pattern => $condition) {
        if (fnmatch($pattern, $page)) {
            if (function_exists($condition)) {
                return $condition();
            }
        }
    }
    
    return true;
}

// /
//  * إنشاء قائمة التنقل الديناميكية
//  */
function build_dynamic_navigation() {
    $nav = generate_main_navigation();
    
    // إضافة القوائم الخاصة حسب نوع المستخدم
    if (isAdmin()) {
        $admin_nav = generate_admin_navigation();
        $nav = array_merge($nav, $admin_nav);
    } elseif (isLoggedIn()) {
        $user_nav = generate_user_navigation();
        // نضيف فقط الروابط المهمة للقائمة الرئيسية
        $nav[] = [
            'title' => 'حسابي',
            'url' => SITE_URL . '/user/dashboard.php',
            'icon' => 'bi-person-circle',
            'active' => strpos($_SERVER['REQUEST_URI'], '/user/') !== false
        ];
    }
    
    return $nav;
}

// /
//  * إنشاء قائمة التنقل للهواتف
//  */
function generate_mobile_navigation() {
    $nav = build_dynamic_navigation();

$html = '<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileNav">';
    $html .= '<div class="offcanvas-header">';
    $html .= '<h5 class="offcanvas-title">القائمة الرئيسية</h5>';
    $html .= '<button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas"></button>';
    $html .= '</div>';
    $html .= '<div class="offcanvas-body">';
    
    // القائمة الرئيسية
    $html .= '<ul class="nav flex-column">';
    foreach ($nav as $item) {
        $active_class = $item['active'] ? 'active' : '';
        $html .= '<li class="nav-item">';
        $html .= '<a class="nav-link ' . $active_class . '" href="' . $item['url'] . '">';
        $html .= '<i class="bi ' . $item['icon'] . ' me-2"></i> ' . $item['title'];
        $html .= '</a></li>';
    }
    $html .= '</ul>';
    
    // روابط إضافية للهواتف
    $html .= '<hr>';
    
    if (isLoggedIn()) {
        $user_links = generate_user_quick_links();
        $html .= '<ul class="nav flex-column">';
        foreach ($user_links as $link) {
            $class = isset($link['class']) ? ' ' . $link['class'] : '';
            $html .= '<li class="nav-item">';
            $html .= '<a class="nav-link' . $class . '" href="' . $link['url'] . '">';
            $html .= '<i class="bi ' . $link['icon'] . ' me-2"></i> ' . $link['title'];
            $html .= '</a></li>';
        }
        $html .= '</ul>';
    } else {
        $html .= '<div class="mt-3">';
        $html .= '<a href="' . SITE_URL . '/auth/login.php" class="btn btn-outline-primary w-100 mb-2">';
        $html .= '<i class="bi bi-box-arrow-in-right"></i> تسجيل الدخول';
        $html .= '</a>';
        $html .= '<a href="' . SITE_URL . '/auth/register.php" class="btn btn-primary w-100">';
        $html .= '<i class="bi bi-person-plus"></i> إنشاء حساب';
        $html .= '</a>';
        $html .= '</div>';
    }
    
    $html .= '</div></div>';
    
    return $html;
}

/**
 * إنشاء زر القائمة للهواتف
 */
function mobile_nav_button() {
    return '<button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav">
        <span class="navbar-toggler-icon"></span>
    </button>';
}
?>