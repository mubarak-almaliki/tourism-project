<?php
// /
//  * إدارة المخزن المؤقت للإخراج
//  */

class OutputBuffer {
    private static $instance = null;
    private $bufferLevel = 0;
    
    private function __construct() {
        // منع إنشاء كائن مباشر
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new OutputBuffer();
        }
        return self::$instance;
    }
    
    // /
    //  * بدء تخزين الإخراج
    //  */
    public function start() {
        if (ob_get_level() === 0) {
            ob_start();
            $this->bufferLevel = ob_get_level();
        }
    }
    
    // /
    //  * تنظيف المخزن المؤقت
    //  */
    public function clean() {
        if (ob_get_level() > 0) {
            ob_clean();
        }
    }
    
    // /
    //  * إغلاق المخزن المؤقت وإخراج المحتوى
    //  */
    public function flush() {
        if (ob_get_level() > 0) {
            ob_end_flush();
        }
    }
    
    // /
    //  * الحصول على المحتوى المخزن
    //  */
    public function getContents() {
        return ob_get_contents();
    }
    
    // /
    //  * تنظيف المخزن المؤقت تماماً
    //  */
    public function cleanAll() {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    
    // /
    //  * التحقق إذا كان يمكن إرسال الرؤوس
    //  */
    public function canSendHeaders() {
        return !headers_sent();
    }
    
    // /
    //  * إرسال رأس مع التحقق
    //  */
    public function sendHeader($header, $replace = true, $http_response_code = null) {
        if ($this->canSendHeaders()) {
            if ($http_response_code !== null) {
                header($header, $replace, $http_response_code);
            } else {
                header($header, $replace);
            }
            return true;
        }
        return false;
    }
    
    /**
     * إعادة التوجيه مع التحقق
     */
    public function redirect($url, $statusCode = 302) {
        if ($this->canSendHeaders()) {
            $this->cleanAll();
            header("Location: $url", true, $statusCode);
            exit;
        } else {
            // إذا كانت الرؤوس قد أرسلت بالفعل، استخدم JavaScript للتحويل
            echo '<script>window.location.href = "' . htmlspecialchars($url) . '";</script>';
            exit;
        }
    }
}

// تهيئة المخزن المؤقت
$outputBuffer = OutputBuffer::getInstance();
$outputBuffer->start();