<?php
echo '<h2>فحص إعدادات PHP</h2>';

// التحقق من GD Library
if (extension_loaded('gd')) {
    echo '<p style="color: green;">✅ GD Library مثبتة</p>';
    
    // عرض معلومات GD
    $gd_info = gd_info();
    echo '<pre>';
    print_r($gd_info);
    echo '</pre>';
} else {
    echo '<p style="color: red;">❌ GD Library غير مثبتة</p>';
    echo '<p>لتثبيتها في XAMPP:</p>';
    echo '<ol>';
    echo '<li>افتح: C:\xampp\php\php.ini</li>';
    echo '<li>ابحث عن: ;extension=gd</li>';
    echo '<li>احذف الفاصلة المنقوطة: extension=gd</li>';
    echo '<li>أعد تشغيل Apache</li>';
    echo '</ol>';
}

// التحقق من إضافات أخرى
echo '<h3>الإضافات المثبتة:</h3>';
$extensions = [
    'pdo' => 'PDO',
    'pdo_mysql' => 'PDO MySQL',
    'openssl' => 'OpenSSL',
    'json' => 'JSON',
    'session' => 'Session',
    'mbstring' => 'MBString'
];

foreach ($extensions as $ext => $name) {
    if (extension_loaded($ext)) {
        echo "<p>✅ $name</p>";
    } else {
        echo "<p>❌ $name</p>";
    }
}
?>