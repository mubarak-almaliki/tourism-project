-- update-reviews.sql
-- تحديثات لجدول التقييمات فقط بدون تكرار

-- 1. إضافة حقل الصور للتقييمات إذا لم يكن موجودًا
ALTER TABLE reviews 
ADD COLUMN IF NOT EXISTS review_images JSON AFTER comment;

-- 2. التحقق من وجود الجداول المطلوبة وإضافة الأعمدة المفقودة فقط
-- لا داعي لإعادة إنشاء الجداول لأنها موجودة في schema.sql

-- 3. التحقق من التحديثات
SELECT '✓ تم تحديث جدول reviews بنجاح' AS result;
SHOW COLUMNS FROM reviews LIKE 'review_images';