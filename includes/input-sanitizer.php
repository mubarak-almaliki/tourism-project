<?php
// /
//  * ملف تنقية وتعقيم المدخلات
//  */

// /
//  * تنقية النص - إزالة HTML وJavaScript والمسافات الزائدة
//  */
function clean_input($input) {
    if (is_array($input)) {
        return array_map('clean_input', $input);
    }
    
    // تحويل الكيانات الخاصة إلى نص
    $input = htmlspecialchars_decode($input);
    
    // إزالة علامات HTML
    $input = strip_tags($input);
    
    // إزالة المسافات الزائدة
    $input = trim($input);
    
    // إزالة المسافات المزدوجة
    $input = preg_replace('/\s+/', ' ', $input);
    
    // إزالة المحارف الضارة
    $input = str_replace(
        ['\\', "\0", "\n", "\r", "'", '"', "\x1a", "\x00", "\x0B"],
        ['\\\\', '\\0', '\\n', '\\r', "\\'", '\\"', '\\Z', '\\0', '\\v'],
        $input
    );
    
    return $input;
}

// /
//  * تنقية النص مع السماح ببعض علامات HTML الآمنة
//  */
function sanitize_html($input, $allowed_tags = null) {
    if (is_array($input)) {
        return array_map('sanitize_html', $input);
    }
    
    // السماح بعلامات HTML آمنة إذا لم يتم تحديد أخرى
    if ($allowed_tags === null) {
        $allowed_tags = '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><code><pre><div><span><a><img><table><tr><td><th><tbody><thead><tfoot>';
    }
    
    // إزالة جميع علامات HTML باستثناء المسموح بها
    $input = strip_tags($input, $allowed_tags);
    
    // إزالة الأحداث JavaScript
    $input = preg_replace('/on\w+\s*=\s*".*?"/i', '', $input);
    $input = preg_replace("/on\w+\s*=\s*'.*?'/i", '', $input);
    
    // إزالة النصوص البرمجية
    $input = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $input);
    $input = preg_replace('/<\?php(.*?)\?>/is', '', $input);
    
    return trim($input);
}

// /
//  * تنقية البريد الإلكتروني
//  */
function sanitize_email($email) {
    $email = trim($email);
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    
    // التحقق من صحة البريد الإلكتروني
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    // إزالة الأحرف غير الآمنة
    $email = preg_replace('/[^a-zA-Z0-9@._-]/', '', $email);
    
    return $email;
}

// /
//  * تنقية الرقم
//  */
function sanitize_number($number, $min = null, $max = null) {
    $number = filter_var($number, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    
    if (!is_numeric($number)) {
        return null;
    }
    
    if ($min !== null && $number < $min) {
        $number = $min;
    }
    
    if ($max !== null && $number > $max) {
        $number = $max;
    }
    
    return $number;
}

// /
//  * تنقية تاريخ الميلاد
//  */
function sanitize_date($date, $format = 'Y-m-d') {
    $date = trim($date);
    
    // التحقق من صحة التاريخ
    $d = DateTime::createFromFormat($format, $date);
    if ($d && $d->format($format) === $date) {
        return $date;
    }
    
    return null;
}

// /
//  * تنقية الرابط URL
//  */
function sanitize_url($url) {
    $url = trim($url);
    $url = filter_var($url, FILTER_SANITIZE_URL);
    
    // التحقق من صحة الرابط
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    
    // السماح فقط بـ HTTP و HTTPS
    if (!preg_match('/^https?:\/\//', $url)) {
        return null;
    }
    
    return $url;
}

// /
//  * تنقية نص JSON
//  */
function sanitize_json($json) {
    $json = trim($json);
    
    // محاولة فك التشفير
    $decoded = json_decode($json, true);
    
    if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
        return null;
    }
    
    // تنقية العناصر إذا كان مصفوفة
    if (is_array($decoded)) {
        $decoded = array_map('clean_input', $decoded);
    }
    
    return json_encode($decoded, JSON_UNESCAPED_UNICODE);
}

// /
//  * تنقية ملف الصورة (الاسم والنوع)
//  */
function sanitize_image($file) {
    if (!isset($file['name']) ||  !isset($file['type'])) {
        return null;
    }
    
    $allowed_types = [
        'image/jpeg',
        'image/png', 
        'image/gif',
        'image/webp',
        'image/svg+xml'
    ];
    
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];


    // التحقق من نوع الملف
    if (!in_array($file['type'], $allowed_types)) {
        return null;
    }
    
    // استخراج الامتداد
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($extension, $allowed_extensions)) {
        return null;
    }
    
    // تنقية اسم الملف
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
    $filename = time() . '_' . $filename;
    
    return [
        'original_name' => $file['name'],
        'safe_name' => $filename,
        'type' => $file['type'],
        'extension' => $extension
    ];
}

// /
//  * تنقية كلمة المرور
//  */
function sanitize_password($password) {
    $password = trim($password);
    
    // التحقق من طول كلمة المرور
    if (strlen($password) < 8) {
        return null;
    }
    
    // إزالة المسافات
    $password = str_replace(' ', '', $password);
    
    return $password;
}

// /
//  * تنقية بيانات النموذج
//  */
function sanitize_form($data, $rules) {
    $sanitized = [];
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        $value = $data[$field] ?? '';
        
        // التحقق مما إذا كان الحقل مطلوباً
        if (isset($rule['required']) && $rule['required'] && empty($value)) {
            $errors[$field] = 'هذا الحقل مطلوب';
            continue;
        }
        
        // إذا كان الحقل فارغاً وغير مطلوب، تخطيه
        if (empty($value)) {
            $sanitized[$field] = '';
            continue;
        }
        
        // تطبيق نوع التنقية
        switch ($rule['type']) {
            case 'text':
                $sanitized[$field] = clean_input($value);
                break;
                
            case 'html':
                $allowed_tags = $rule['allowed_tags'] ?? null;
                $sanitized[$field] = sanitize_html($value, $allowed_tags);
                break;
                
            case 'email':
                $email = sanitize_email($value);
                if ($email === false) {
                    $errors[$field] = 'البريد الإلكتروني غير صالح';
                } else {
                    $sanitized[$field] = $email;
                }
                break;
                
            case 'number':
                $min = $rule['min'] ?? null;
                $max = $rule['max'] ?? null;
                $number = sanitize_number($value, $min, $max);
                if ($number === null) {
                    $errors[$field] = 'الرقم غير صالح';
                } else {
                    $sanitized[$field] = $number;
                }
                break;
                
            case 'date':
                $format = $rule['format'] ?? 'Y-m-d';
                $date = sanitize_date($value, $format);
                if ($date === null) {
                    $errors[$field] = 'التاريخ غير صالح';
                } else {
                    $sanitized[$field] = $date;
                }
                break;
                
            case 'url':
                $url = sanitize_url($value);
                if ($url === null) {
                    $errors[$field] = 'الرابط غير صالح';
                } else {
                    $sanitized[$field] = $url;
                }
                break;
                
            case 'json':
                $json = sanitize_json($value);
                if ($json === null) {
                    $errors[$field] = 'تنسيق JSON غير صالح';
                } else {
                    $sanitized[$field] = $json;
                }
                break;
                
            case 'password':
                $password = sanitize_password($value);
                if ($password === null) {
                    $errors[$field] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل';
                } else {
                    $sanitized[$field] = $password;
                }
                break;
                
            default:
                $sanitized[$field] = clean_input($value);
        }


        // التحقق من الطول إذا محدد
        if (isset($rule['min_length']) && strlen($sanitized[$field]) < $rule['min_length']) {
            $errors[$field] = "يجب أن يكون طول النص {$rule['min_length']} أحرف على الأقل";
        }
        
        if (isset($rule['max_length']) && strlen($sanitized[$field]) > $rule['max_length']) {
            $errors[$field] = "يجب أن لا يتجاوز طول النص {$rule['max_length']} أحرف";
        }
        
        // التحقق من التطابق مع نمط محدد
        if (isset($rule['pattern']) && !preg_match($rule['pattern'], $sanitized[$field])) {
            $errors[$field] = $rule['pattern_message'] ?? 'القيمة غير صالحة';
        }
        
        // التحقق من القيم المسموح بها
        if (isset($rule['allowed']) && !in_array($sanitized[$field], $rule['allowed'])) {
            $errors[$field] = 'القيمة غير مسموح بها';
        }
    }
    
    return [
        'data' => $sanitized,
        'errors' => $errors,
        'has_errors' => !empty($errors)
    ];
}

// /
//  * منع هجمات XSS
//  */
function prevent_xss($input) {
    if (is_array($input)) {
        return array_map('prevent_xss', $input);
    }
    
    // إزالة علامات HTML
    $input = strip_tags($input);
    
    // تحويل الأحرف الخاصة
    $input = htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    
    // إزالة المحارف الضارة
    $input = str_replace(
        ['<', '>', '"', "'", '&', '\\', '/', 'javascript:', 'onload', 'onerror', 'onclick'],
        ['&lt;', '&gt;', '&quot;', '&#39;', '&amp;', '&#92;', '&#47;', '', '', '', ''],
        $input
    );
    
    return $input;
}

// /
//  * منع هجمات SQL Injection
//  */
function prevent_sql_injection($input, $db = null) {
    if (is_array($input)) {
        return array_map('prevent_sql_injection', $input);
    }
    
    // إذا كان هناك اتصال بقاعدة البيانات، استخدم prepared statements
    if ($db instanceof PDO) {
        return $input; // سيتم التعامل معه في prepared statement
    }
    
    // إزالة الكلمات المفتاحية الخطيرة في SQL
    $sql_keywords = [
        'SELECT', 'INSERT', 'UPDATE', 'DELETE', 'DROP', 'UNION', 'OR', 'AND',
        'WHERE', 'FROM', 'TABLE', 'DATABASE', 'ALTER', 'CREATE', 'TRUNCATE'
    ];
    
    foreach ($sql_keywords as $keyword) {
        $pattern = "/\b" . preg_quote($keyword, '/') . "\b/i";
        $input = preg_replace($pattern, '', $input);
    }
    
    // إزالة علامات الاقتباس
    $input = str_replace(['"', "'", '`'], '', $input);
    
    // إزالة الشرطات والمحددات
    $input = str_replace(['--', ';', '#', '/*', '*/'], '', $input);
    
    return $input;
}

// /
//  * تنقية بيانات CSV
//  */
function sanitize_csv_data($data) {
    if (!is_array($data)) {
        return $data;
    }
    
    $sanitized = [];
    
    foreach ($data as $row) {
        if (is_array($row)) {
            $sanitized_row = [];
            foreach ($row as $cell) {
                // إزالة علامات الاقتباس والفواصل
                $cell = str_replace(['"', "'", ',', ';'], '', $cell);
                $cell = strip_tags($cell);
                $cell = trim($cell);
                $sanitized_row[] = $cell;
            }
            $sanitized[] = $sanitized_row;
        }
    }
    
    return $sanitized;
}

// /
//  * التحقق من صحة الكابتشا
//  */
function validate_captcha($captcha_response) {
    if (empty($captcha_response)) {
        return false;
    }
    
    $secret_key = 'YOUR_SECRET_KEY'; // ضع مفتاحك السري هنا
    
    $response = file_get_contents(
        "https://www.google.com/recaptcha/api/siteverify?secret=" . 
        $secret_key . "&response=" . $captcha_response
    );
    
    $response_data = json_decode($response);
    
    return $response_data->success;
}


//  * توليد توكن CSRF
//  */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    
    return $_SESSION['csrf_token'];
}

// /
//  * التحقق من توكن CSRF
//  */
function verify_csrf_token($token, $expire_time = 3600) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }


    
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    
    // التحقق من انتهاء الصلاحية
    if (isset($_SESSION['csrf_token_time'])) {
        if (time() - $_SESSION['csrf_token_time'] > $expire_time) {
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
    }
    
    return true;
}

// /
//  * إعادة تعيين توكن CSRF
//  */
function reset_csrf_token() {
    unset($_SESSION['csrf_token']);
    unset($_SESSION['csrf_token_time']);
}

// أمثلة للاستخدام:
/*
// 1. تنقية نص بسيط
$clean_text = clean_input($_POST['message']);

// 2. تنقية HTML آمن
$safe_html = sanitize_html($_POST['content'], '<p><br><strong><em>');

// 3. تنقية نموذج كامل
$rules = [
    'name' => [
        'type' => 'text',
        'required' => true,
        'min_length' => 3,
        'max_length' => 100
    ],
    'email' => [
        'type' => 'email',
        'required' => true
    ],
    'age' => [
        'type' => 'number',
        'required' => false,
        'min' => 18,
        'max' => 120
    ]
];

$result = sanitize_form($_POST, $rules);

if ($result['has_errors']) {
    // عرض الأخطاء
    foreach ($result['errors'] as $field => $error) {
        echo "خطأ في $field: $error<br>";
    }
} else {
    // استخدام البيانات المنقاة
    $clean_data = $result['data'];
}
*/
