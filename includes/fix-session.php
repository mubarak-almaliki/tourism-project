<?php
/**
 * ملف تصحيح مشاكل الجلسات
 */

session_start();
session_destroy();

// مسح جميع الكوكيز
if (isset($_SERVER['HTTP_COOKIE'])) {
    $cookies = explode(';', $_SERVER['HTTP_COOKIE']);
    foreach($cookies as $cookie) {
        $parts = explode('=', $cookie);
        $name = trim($parts[0]);
        setcookie($name, '', time()-1000);
        setcookie($name, '', time()-1000, '/');
    }
}

echo '<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تصحيح الجلسات</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 50px;
            text-align: center;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            max-width: 500px;
            margin: 0 auto;
        }
        .success {
            color: #27ae60;
            font-size: 24px;
            margin: 20px 0;
        }
        .btn {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>✅ تم تصحيح الجلسات</h1>
        <div class="success">
            <i class="bi bi-check-circle"></i>
            تم مسح جميع الجلسات والكوكيز
        </div>
        <p>الآن يمكنك:</p>
        <div>
            <a href="../auth/login.php" class="btn">تسجيل الدخول من جديد</a>
            <a href="../index.php" class="btn" style="background: #2c3e50;">العودة للرئيسية</a>
        </div>
    </div>
    
    <script>
        // مسح localStorage و sessionStorage
        localStorage.clear();
        sessionStorage.clear();
        
        setTimeout(function() {
            window.location.href = "../auth/login.php";
        }, 3000);
    </script>
</body>
</html>';
?>