USE tourism_db;

-- تنظيف جميع الجداول (حذف البيانات القديمة)
SET FOREIGN_KEY_CHECKS = 0;

-- حذف البيانات من الجداول بالترتيب الصحيح (من الأبناء إلى الآباء)
DELETE FROM review_interactions;
DELETE FROM review_replies;
DELETE FROM reviews;
DELETE FROM favorites;
DELETE FROM images;
DELETE FROM destinations;
DELETE FROM articles;
DELETE FROM categories;
DELETE FROM contact_messages;
DELETE FROM site_settings;
DELETE FROM statistics;
DELETE FROM users;

SET FOREIGN_KEY_CHECKS = 1;

-- إعادة ضبط العداد التلقائي
ALTER TABLE users AUTO_INCREMENT = 1;
ALTER TABLE categories AUTO_INCREMENT = 1;
ALTER TABLE destinations AUTO_INCREMENT = 1;
ALTER TABLE articles AUTO_INCREMENT = 1;
ALTER TABLE reviews AUTO_INCREMENT = 1;
ALTER TABLE favorites AUTO_INCREMENT = 1;
ALTER TABLE site_settings AUTO_INCREMENT = 1;
ALTER TABLE contact_messages AUTO_INCREMENT = 1;
ALTER TABLE images AUTO_INCREMENT = 1;
ALTER TABLE review_interactions AUTO_INCREMENT = 1;
ALTER TABLE review_replies AUTO_INCREMENT = 1;

-- إضافة فئات
INSERT INTO categories (name, description, icon) VALUES
('شواطئ وسياحة ساحلية', 'أجمل الشواطئ والمناطق الساحلية', 'beach-icon'),
('معالم تاريخية', 'قلاع، متاحف، مواقع أثرية', 'history-icon'),
('طبيعة وحدائق', 'مناطق طبيعية، حدائق، محميات', 'nature-icon'),
('تسوق وترفيه', 'مراكز تسوق، مدن ألعاب، ترفيهية', 'shopping-icon'),
('مغامرات وألعاب', 'رياضات مائية، تسلق، أنشطة مغامرة', 'adventure-icon'),
('ثقافة وفنون', 'متاحف فنية، معارض، فنون شعبية', 'culture-icon');

-- إضافة مدير افتراضي (كلمة المرور: Admin@123)
INSERT INTO users (name, email, password, user_type, is_active, email_verified) VALUES
('مدير النظام', 'admin@tourism.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', TRUE, TRUE),
('مستخدم تجريبي', 'user@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', TRUE, TRUE);

-- إضافة وجهات سياحية
INSERT INTO destinations (title, slug, description, short_description, city, country, address, category_id, featured_image, created_by, is_featured) VALUES
('شاطئ النخيل الذهبي', 'golden-palm-beach', '<p>أحد أجمل الشواطئ في المنطقة، يتميز برماله الذهبية ومياهه الصافية. مكان مثالي للعائلات والأفراد الباحثين عن الهدوء والاستجمام.</p><p>يتوفر في الشاطئ العديد من المرافق مثل:</p><ul><li>كرفانات للاستئجار</li><li>مطاعم ومقاهي</li><li>أنشطة مائية متنوعة</li><li>منطقة ألعاب للأطفال</li></ul>', 'شاطئ ذهبي رائع مع مرافق متكاملة', 'جدة', 'السعودية', 'الكورنيش الشمالي، جدة', 1, 'https://images.unsplash.com/photo-1506929562872-bb421503ef21', 1, TRUE),
('قلعة المصمك التاريخية', 'masmak-fortress', '<p>قلعة المصمك من أهم المعالم التاريخية في المملكة، شهدت أحداثاً تاريخية مهمة في تأسيس المملكة العربية السعودية.</p><p>تحتوي القلعة على:</p><ul><li>متحف يعرض تاريخ تأسيس المملكة</li><li>قاعة العرض السمعي والبصري</li><li>مجموعة من الأسلحة التقليدية</li><li>صور تاريخية نادرة</li></ul>', 'قلعة تاريخية تعود لعام 1865', 'الرياض', 'السعودية', 'حي الديرة، الرياض', 2, 'https://images.unsplash.com/photo-1544551763-46a013bb70d5', 1, TRUE),
('منتزه الطبيعة الخلابة', 'nature-park', '<p>منتزه طبيعي واسع يضم مجموعة متنوعة من النباتات والأشجار النادرة، مع ممرات للمشي ومسارات للدراجات.</p><p>من أبرز معالمه:</p><ul><li>بحيرة صناعية</li><li>حديقة حيوانات مصغرة</li><li>منطقة للنزهات العائلية</li><li>مقهى في الهواء الطلق</li></ul>', 'منتزه طبيعي واسع بممرات للمشي', 'الخبر', 'السعودية', 'الواجهة البحرية، الخبر', 3, 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4', 1, FALSE),
('سوق الحرير التقليدي', 'silk-market', '<p>سوق تقليدي يبيع المنتجات اليدوية والتحف والهدايا التذكارية، مكان مثالي لشراء الهدايا والتعرف على الحرف التقليدية.</p><p>يقدم السوق:</p><ul><li>منتجات يدوية محلية</li><li>ملابس تقليدية</li><li>أطعمة ومشروبات تقليدية</li><li>عروض حية للحرفيين</li></ul>', 'سوق تقليدي للمنتجات اليدوية', 'الطائف', 'السعودية', 'وسط المدينة، الطائف', 4, 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136', 1, TRUE);

-- إضافة مقالات
INSERT INTO articles (title, slug, content, excerpt, author_id, category_id, is_published, featured_image) VALUES
('أفضل 10 وجهات سياحية في السعودية', 'top-10-saudi-destinations', '<p>تتمتع المملكة العربية السعودية بتراث ثقافي غني وتنوع جغرافي مذهل، مما يجعلها وجهة سياحية فريدة. في هذا المقال، نستعرض أفضل 10 وجهات سياحية يجب زيارتها في المملكة.</p><h2>1. الرياض: عاصمة النهضة</h2><p>تعتبر الرياض مركزاً اقتصادياً وثقافياً مهماً، وتضم العديد من المعالم الحديثة والتقليدية.</p><h2>2. جدة: عروس البحر الأحمر</h2><p>تشتهر جدة بشواطئها الجميلة وتراثها التاريخي في منطقة البلد.</p><h2>3. العلا: متحف مفتوح</h2><p>موطن مدائن صالح التي تعود إلى حضارة الأنباط، وهي موقع تراث عالمي لليونسكو.</p>', 'دليل شامل لأفضل الوجهات السياحية في المملكة العربية السعودية', 1, 2, TRUE, 'https://images.unsplash.com/photo-1544551763-46a013bb70d5'),
('نصائح السفر للمبتدئين', 'travel-tips-for-beginners', '<p>السفر للمرة الأولى يمكن أن يكون تجربة مثيرة ومخيفة في نفس الوقت. إليك بعض النصائح المهمة للمسافرين لأول مرة.</p><h2>التخطيط المسبق</h2><p>خطط لرحلتك مسبقاً وحجز التذاكر والإقامة قبل السفر بوقت كافٍ.</p><h2>حزم الأمتعة الذكية</h2><p>احزم فقط ما تحتاجه وتأكد من معرفة قيود الأمتعة في شركة الطيران.</p><h2>التأمين الصحي للسفر</h2><p>لا تهمل شراء تأمين صحي للسفر، خاصة إذا كنت مسافراً إلى بلد جديد.</p>', 'دليل عملي للمسافرين لأول مرة', 1, 5, TRUE, 'https://images.unsplash.com/photo-1488646953014-85cb44e25828');

-- إضافة تقييمات
INSERT INTO reviews (user_id, destination_id, rating, title, comment, is_approved) VALUES
(2, 1, 5, 'تجربة رائعة', 'الشاطئ نظيف والخدمات ممتازة، أنصح جميع العائلات بزيارته.', TRUE),
(2, 2, 4, 'تاريخ حي', 'مكان رائع للتعرف على تاريخ المملكة، الدليل السياحي كان ممتازاً.', TRUE);

-- إضافة مفضلة
INSERT INTO favorites (user_id, destination_id) VALUES (2, 1);

-- إضافة إعدادات الموقع
INSERT INTO site_settings (setting_key, setting_value, setting_type, setting_group) VALUES
('site_name', 'السياحة العربية', 'text', 'general'),
('site_description', 'أفضل موقع للسياحة والسفر في الوطن العربي', 'text', 'general'),
('site_email', 'info@tourism.com', 'text', 'general'),
('site_phone', '+966500000000', 'text', 'general'),
('site_address', 'المملكة العربية السعودية', 'text', 'general'),
('facebook_url', 'https://facebook.com', 'text', 'social'),
('twitter_url', 'https://twitter.com', 'text', 'social'),
('instagram_url', 'https://instagram.com', 'text', 'social'),
('youtube_url', 'https://youtube.com', 'text', 'social'),
('allow_registration', '1', 'boolean', 'users'),
('require_email_verification', '0', 'boolean', 'users'),
('items_per_page', '12', 'number', 'display');