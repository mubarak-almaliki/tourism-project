<?php
$page_title = 'Discover the World | Global Tourism';
require_once 'includes/header.php';
require_once 'includes/functions.php';
require_once 'includes/auth-check.php';

// جلب البيانات المتنوعة
try {
    $db = getDB();
    
    // الوجهات المميزة العالمية
    $stmt = $db->query("SELECT d.*, c.name as category_name FROM destinations d 
                       LEFT JOIN categories c ON d.category_id = c.id 
                       WHERE d.is_featured = 1 AND d.is_active = 1 
                       ORDER BY RAND() LIMIT 8");
    $featured_destinations = $stmt->fetchAll();
    
    // الوجهات الأكثر زيارة
    $stmt = $db->query("SELECT d.*, c.name as category_name FROM destinations d 
                       LEFT JOIN categories c ON d.category_id = c.id 
                       WHERE d.is_active = 1 
                       ORDER BY d.views DESC LIMIT 6");
    $popular_destinations = $stmt->fetchAll();
    
    // الوجهات الأحدث
    $stmt = $db->query("SELECT d.*, c.name as category_name FROM destinations d 
                       LEFT JOIN categories c ON d.category_id = c.id 
                       WHERE d.is_active = 1 
                       ORDER BY d.created_at DESC LIMIT 8");
    $latest_destinations = $stmt->fetchAll();
    
    // المقالات المميزة
    $stmt = $db->query("SELECT a.*, u.name as author_name, u.avatar FROM articles a 
                       LEFT JOIN users u ON a.author_id = u.id 
                       WHERE a.is_published = 1 AND a.is_featured = 1
                       ORDER BY a.created_at DESC LIMIT 3");
    $featured_articles = $stmt->fetchAll();
    
    // الفئات الأكثر نشاطاً
    $stmt = $db->query("SELECT c.*, COUNT(d.id) as destination_count FROM categories c 
                       LEFT JOIN destinations d ON c.id = d.category_id 
                       WHERE c.is_active = 1 
                       GROUP BY c.id 
                       ORDER BY destination_count DESC LIMIT 6");
    $top_categories = $stmt->fetchAll();
    
    // التقييمات الحديثة
    $stmt = $db->query("SELECT r.*, u.name as user_name, u.avatar, d.title as destination_title 
                       FROM reviews r 
                       LEFT JOIN users u ON r.user_id = u.id 
                       LEFT JOIN destinations d ON r.destination_id = d.id 
                       WHERE r.is_approved = 1 
                       ORDER BY r.created_at DESC LIMIT 3");
    $latest_reviews = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading home page data: " . $e->getMessage());
    $featured_destinations = $popular_destinations = $latest_destinations = [];
    $featured_articles = $top_categories = $latest_reviews = [];
}
?>

<style>
/* === Modern Design System === */
:root {
    --primary: #4F46E5;
    --primary-dark: #4338CA;
    --secondary: #EC4899;
    --accent: #10B981;
    --dark: #1F2937;
    --light: #F9FAFB;
    --gray: #6B7280;
    --gradient-primary: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%);
    --gradient-secondary: linear-gradient(135deg, #EC4899 0%, #8B5CF6 100%);
    --gradient-dark: linear-gradient(135deg, #1F2937 0%, #111827 100%);
    --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
    --shadow-md: 0 4px 6px rgba(0,0,0,0.07);
    --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
    --shadow-xl: 0 20px 40px rgba(0,0,0,0.15);
    --shadow-hero: 0 30px 60px rgba(0,0,0,0.25);
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 24px;
    --radius-full: 9999px;
    --transition-fast: 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    --transition-normal: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    --transition-slow: 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

/* === Base Styles === */
body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: var(--light);
    color: var(--dark);
    overflow-x: hidden;
    line-height: 1.6;
}

.page-title {
    font-size: 2.5rem;
    font-weight: 800;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-bottom: 1rem;
    position: relative;
    display: inline-block;
}

.page-title::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 60px;
    height: 4px;
    background: var(--gradient-primary);
    border-radius: var(--radius-full);
}

/* === Hero Section - Modern Slider === */
.hero-section {
    height: 100vh;
    min-height: 700px;
    position: relative;
    overflow: hidden;
    background: var(--dark);
    margin-bottom: 80px;
}

.hero-slide {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    transform: scale(1.1);
    transition: opacity 1s var(--transition-normal), transform 8s var(--transition-normal);
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
}

.hero-slide.active {
    opacity: 1;
    transform: scale(1);
}

.hero-slide::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, 
        rgba(0,0,0,0.8) 0%,
        rgba(0,0,0,0.4) 50%,
        rgba(0,0,0,0.8) 100%);
}

.hero-content {
    position: relative;
    z-index: 10;
    height: 100%;
    display: flex;
    align-items: center;
    color: white;
}

.hero-title {
    font-size: clamp(2.5rem, 5vw, 4.5rem);
    font-weight: 800;
    line-height: 1.1;
    margin-bottom: 1.5rem;
    text-shadow: 0 4px 20px rgba(0,0,0,0.3);
    opacity: 0;
    transform: translateY(30px);
    animation: fadeInUp 0.8s var(--transition-normal) forwards;
}

.hero-subtitle {
    font-size: 1.25rem;
    opacity: 0.9;
    margin-bottom: 2rem;
    max-width: 600px;
    opacity: 0;
    transform: translateY(20px);
    animation: fadeInUp 0.8s var(--transition-normal) 0.2s forwards;
}

/* Hero Controls */
.hero-controls {
    position: absolute;
    bottom: 40px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 16px;
    z-index: 20;
}

.hero-control-btn {
    width: 56px;
    height: 56px;
    border-radius: var(--radius-full);
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all var(--transition-normal);
    position: relative;
    overflow: hidden;
}

.hero-control-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: var(--gradient-primary);
    opacity: 0;
    transition: opacity var(--transition-normal);
}

.hero-control-btn:hover {
    transform: translateY(-2px);
    border-color: rgba(255,255,255,0.4);
    box-shadow: var(--shadow-lg);
}

.hero-control-btn:hover::before {
    opacity: 1;
}

.hero-control-btn i {
    position: relative;
    z-index: 1;
}

.hero-dots {
    position: absolute;
    bottom: 40px;
    right: 40px;
    display: flex;
    gap: 12px;
    z-index: 20;
}

.hero-dot {
    width: 12px;
    height: 12px;
    border-radius: var(--radius-full);
    background: rgba(255,255,255,0.3);
    border: none;
    cursor: pointer;
    transition: all var(--transition-normal);
    position: relative;
    overflow: hidden;
}

.hero-dot::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: white;
    transform: scale(0);
    border-radius: var(--radius-full);
    transition: transform var(--transition-normal);
}

.hero-dot.active {
    background: transparent;
}

.hero-dot.active::before {
    transform: scale(1);
}

/* Scroll Indicator */
.scroll-indicator {
    position: absolute;
    bottom: 120px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 20;
    animation: bounce 2s infinite;
}

.mouse {
    width: 30px;
    height: 50px;
    border: 2px solid rgba(255,255,255,0.5);
    border-radius: 20px;
    display: flex;
    justify-content: center;
}

.wheel {
    width: 4px;
    height: 10px;
    background: white;
    border-radius: 2px;
    margin-top: 10px;
    animation: scroll 2s infinite;
}

@keyframes scroll {
    0% { transform: translateY(0); opacity: 1; }
    100% { transform: translateY(15px); opacity: 0; }
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% { transform: translateX(-50%) translateY(0); }
    40% { transform: translateX(-50%) translateY(-10px); }
    60% { transform: translateX(-50%) translateY(-5px); }
}

/* === Stats Section === */
.stats-section {
    background: var(--gradient-dark);
    border-radius: var(--radius-xl);
    padding: 60px 0;
    margin-top: -40px;
    position: relative;
    z-index: 10;
    box-shadow: var(--shadow-hero);
    overflow: hidden;
}

.stats-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 30% 50%, rgba(79, 70, 229, 0.1) 0%, transparent 50%);
}

.stat-item {
    text-align: center;
    padding: 20px;
    position: relative;
    z-index: 1;
}

.stat-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto 20px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all var(--transition-normal);
}

.stat-icon i {
    font-size: 2rem;
    color: white;
}

.stat-item:hover .stat-icon {
    transform: scale(1.1) rotate(5deg);
    background: var(--gradient-primary);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    color: white;
    margin-bottom: 8px;
    line-height: 1;
}

.stat-label {
    color: rgba(255,255,255,0.7);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* === Cards Design === */
.destination-card {
    background: white;
    border-radius: var(--radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow-md);
    transition: all var(--transition-normal);
    height: 100%;
    position: relative;
}

.destination-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: var(--gradient-primary);
    opacity: 0;
    transition: opacity var(--transition-normal);
    z-index: 1;
}

.destination-card:hover {
    transform: translateY(-12px);
    box-shadow: var(--shadow-xl);
}

.destination-card:hover::before {
    opacity: 0.02;
}

.destination-image-container {
    position: relative;
    overflow: hidden;
    height: 250px;
}

.destination-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.8s var(--transition-normal);
}

.destination-card:hover .destination-image {
    transform: scale(1.1);
}

.destination-badge {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(10px);
    padding: 8px 16px;
    border-radius: var(--radius-full);
    font-weight: 600;
    font-size: 0.875rem;
    color: var(--dark);
    box-shadow: var(--shadow-sm);
    z-index: 2;
}

.destination-content {
    padding: 24px;
    position: relative;
    z-index: 2;
}

.destination-title {
    font-size: 1.25rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--dark);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.destination-location {
    color: var(--gray);
    font-size: 0.9rem;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.destination-description {
    color: var(--gray);
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 20px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.destination-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
}

.destination-rating {
    display: flex;
    align-items: center;
    gap: 4px;
    font-weight: 600;
}

.rating-stars {
    color: #FFD700;
    font-size: 0.9rem;
}

.destination-price {
    font-weight: 700;
    color: var(--primary);
    font-size: 1.1rem;
}

/* === Category Cards === */
.category-card {
    text-decoration: none;
    display: block;
}

.category-item {
    background: white;
    border-radius: var(--radius-lg);
    padding: 32px 20px;
    text-align: center;
    transition: all var(--transition-normal);
    border: 2px solid transparent;
    box-shadow: var(--shadow-md);
    height: 100%;
}

.category-item:hover {
    transform: translateY(-8px);
    border-color: var(--primary);
    box-shadow: var(--shadow-lg);
}

.category-icon {
    width: 80px;
    height: 80px;
    background: var(--gradient-primary);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    transition: all var(--transition-normal);
}

.category-item:hover .category-icon {
    transform: scale(1.1) rotate(10deg);
}

.category-icon i {
    font-size: 2rem;
    color: white;
}

.category-name {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--dark);
}

.category-count {
    background: rgba(79, 70, 229, 0.1);
    color: var(--primary);
    padding: 4px 12px;
    border-radius: var(--radius-full);
    font-size: 0.85rem;
    font-weight: 500;
}

/* === Reviews Section === */
.reviews-section {
    background: var(--gradient-dark);
    position: relative;
    overflow: hidden;
}

.reviews-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 70% 30%, rgba(236, 72, 153, 0.1) 0%, transparent 50%);
}

.review-card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    border-radius: var(--radius-lg);
    padding: 32px;
    border: 1px solid rgba(255,255,255,0.1);
    height: 100%;
    transition: all var(--transition-normal);
    position: relative;
    overflow: hidden;
}

.review-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: var(--gradient-primary);
}

.review-card:hover {
    transform: translateY(-5px);
    background: rgba(255,255,255,0.08);
    border-color: rgba(255,255,255,0.2);
}

.review-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;
}

.review-avatar {
    width: 60px;
    height: 60px;
    border-radius: var(--radius-full);
    object-fit: cover;
    border: 3px solid var(--primary);
}

.review-info h6 {
    color: white;
    margin-bottom: 4px;
    font-weight: 600;
}

.review-rating {
    color: #FFD700;
    font-size: 0.9rem;
}

.review-destination {
    color: rgba(255,255,255,0.8);
    font-size: 0.95rem;
    margin-bottom: 16px;
}

.review-text {
    color: rgba(255,255,255,0.7);
    font-size: 0.95rem;
    line-height: 1.7;
    font-style: italic;
    margin-bottom: 20px;
}

.review-date {
    color: rgba(255,255,255,0.5);
    font-size: 0.85rem;
    text-align: right;
}

/* === Newsletter Section === */
.newsletter-section {
    background: var(--gradient-primary);
    position: relative;
    overflow: hidden;
}

.newsletter-section::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: 20px 20px;
    animation: float 20s linear infinite;
}

@keyframes float {
    0% { transform: translate(0, 0) rotate(0deg); }
    100% { transform: translate(-20px, -20px) rotate(360deg); }
}

.newsletter-content {
    position: relative;
    z-index: 2;
}

.newsletter-form {
    max-width: 500px;
    margin: 0 auto;
}

.form-group {
    position: relative;
}

.form-control {
    height: 60px;
    border-radius: var(--radius-full);
    padding: 0 160px 0 24px;
    border: 2px solid transparent;
    font-size: 1rem;
    transition: all var(--transition-normal);
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    color: white;
}

.form-control::placeholder {
    color: rgba(255,255,255,0.6);
}

.form-control:focus {
    outline: none;
    border-color: rgba(255,255,255,0.3);
    background: rgba(255,255,255,0.15);
    box-shadow: 0 0 0 4px rgba(255,255,255,0.1);
}

.btn-subscribe {
    position: absolute;
    top: 6px;
    right: 6px;
    height: 48px;
    padding: 0 32px;
    border-radius: var(--radius-full);
    background: white;
    color: var(--primary);
    font-weight: 600;
    border: none;
    transition: all var(--transition-normal);
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-subscribe:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

/* === Animation Classes === */
.fade-in-up {
    opacity: 0;
    transform: translateY(30px);
    animation: fadeInUp 0.6s var(--transition-normal) forwards;
}

@keyframes fadeInUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.delay-1 { animation-delay: 0.2s; }
.delay-2 { animation-delay: 0.4s; }
.delay-3 { animation-delay: 0.6s; }

/* === Responsive Design === */
@media (max-width: 768px) {
    .hero-section {
        height: 80vh;
        min-height: 500px;
    }
    
    .hero-title {
        font-size: 2.5rem;
    }
    
    .stats-section {
        padding: 40px 0;
    }
    
    .stat-number {
        font-size: 2rem;
    }
    
    .page-title {
        font-size: 2rem;
    }
    
    .destination-image-container {
        height: 200px;
    }
}

@media (max-width: 576px) {
    .hero-controls {
        bottom: 20px;
    }
    
    .hero-control-btn {
        width: 48px;
        height: 48px;
    }
    
    .hero-dots {
        bottom: 20px;
        right: 20px;
    }
    
    .form-control {
        padding-right: 24px;
    }
    
    .btn-subscribe {
        position: relative;
        top: 0;
        right: 0;
        width: 100%;
        margin-top: 12px;
    }
}
</style>

<!-- Hero Section - Modern Slider -->
<section class="hero-section">
    <!-- Slides -->
    <div class="hero-slides">
        <!-- Slide 1 -->
        <div class="hero-slide active" style="background-image: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1506929562872-bb421503ef21?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80')">
            <div class="hero-content">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-8">
                            <h1 class="hero-title fade-in-up">Discover World's Most Beautiful Beaches</h1>
                            <p class="hero-subtitle fade-in-up delay-1">Experience paradise with crystal clear waters, white sandy beaches, and tropical sunsets that will leave you breathless.</p>
                            <div class="d-flex gap-3 flex-wrap fade-in-up delay-2">
                                <a href="<?php echo SITE_URL; ?>/destinations/?category=1" class="btn btn-primary btn-lg px-5 py-3 rounded-pill">
                                    <i class="fas fa-sun me-2"></i> Explore Beaches
                                </a>
                                <a href="<?php echo SITE_URL; ?>/destinations/" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill">
                                    <i class="fas fa-compass me-2"></i> All Destinations
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Slide 2 -->
        <div class="hero-slide" style="background-image: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1502602898657-3e91760cbb34?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80')">
            <div class="hero-content">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-8">
                            <h1 class="hero-title">Explore Historic Cities & Landmarks</h1>
                            <p class="hero-subtitle">Walk through centuries of history in the world's most iconic cities and discover ancient wonders.</p>
                            <div class="d-flex gap-3 flex-wrap">
                                <a href="<?php echo SITE_URL; ?>/destinations/?category=2" class="btn btn-primary btn-lg px-5 py-3 rounded-pill">
                                    <i class="fas fa-landmark me-2"></i> Historic Cities
                                </a>
                                <a href="<?php echo SITE_URL; ?>/blog/" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill">
                                    <i class="fas fa-book-open me-2"></i> Travel Guides
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Slide 3 -->
        <div class="hero-slide" style="background-image: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1506905925346-21bda4d32df4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80')">
            <div class="hero-content">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-8">
                            <h1 class="hero-title">Adventure in Nature's Wonders</h1>
                            <p class="hero-subtitle">Discover breathtaking natural wonders, wildlife experiences, and outdoor adventures.</p>
                            <div class="d-flex gap-3 flex-wrap">
                                <a href="<?php echo SITE_URL; ?>/destinations/?category=3" class="btn btn-primary btn-lg px-5 py-3 rounded-pill">
                                    <i class="fas fa-mountain me-2"></i> Nature Tours
                                </a>
                                <a href="<?php echo SITE_URL; ?>/destinations/?category=5" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill">
                                    <i class="fas fa-hiking me-2"></i> Adventure Trips
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Controls -->
    <div class="hero-controls">
        <button class="hero-control-btn hero-prev">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button class="hero-control-btn hero-next">
            <i class="fas fa-chevron-right"></i>
        </button>
    </div>
    
    <!-- Dots -->
    <div class="hero-dots">
        <button class="hero-dot active"></button>
        <button class="hero-dot"></button>
        <button class="hero-dot"></button>
    </div>
    
    <!-- Scroll Indicator -->
    <div class="scroll-indicator">
        <div class="mouse">
            <div class="wheel"></div>
        </div>
    </div>
</section>

<!-- Quick Stats -->
<section class="stats-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-3 col-md-6 mb-4 mb-lg-0">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-globe-americas"></i>
                    </div>
                    <h3 class="stat-number">
                        <?php 
                        try {
                            $stmt = $db->query("SELECT COUNT(DISTINCT country) as count FROM destinations WHERE is_active = 1");
                            $result = $stmt->fetch();
                            echo $result['count'] ?? '50+';
                        } catch (PDOException $e) {
                            echo '50+';
                        }
                        ?>
                    </h3>
                    <p class="stat-label">Countries</p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4 mb-lg-0">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3 class="stat-number">
                        <?php 
                        try {
                            $stmt = $db->query("SELECT COUNT(*) as count FROM destinations WHERE is_active = 1");
                            $result = $stmt->fetch();
                            echo number_format($result['count'] ?? 150);
                        } catch (PDOException $e) {
                            echo '150+';
                        }
                        ?>
                    </h3>
                    <p class="stat-label">Destinations</p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4 mb-lg-0">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="stat-number">
                        <?php 
                        try {
                            $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
                            $result = $stmt->fetch();
                            echo number_format($result['count'] ?? 1000);
                        } catch (PDOException $e) {
                            echo '1K+';
                        }
                        ?>
                    </h3>
                    <p class="stat-label">Happy Travelers</p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <h3 class="stat-number">
                        <?php 
                        try {
                            $stmt = $db->query("SELECT COUNT(*) as count FROM reviews WHERE is_approved = 1");
                            $result = $stmt->fetch();
                            echo number_format($result['count'] ?? 5000);
                        } catch (PDOException $e) {
                            echo '5K+';
                        }
                        ?>
                    </h3>
                    <p class="stat-label">Reviews</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Destinations -->
<section id="featured-destinations" class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div class="fade-in-up">
                <h2 class="page-title">Featured Destinations</h2>
                <p class="text-muted mb-0">Handpicked by our travel experts</p>
            </div>
            <a href="<?php echo SITE_URL; ?>/destinations/?featured=1" class="btn btn-outline-primary btn-lg rounded-pill fade-in-up delay-1">
                View All <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
        
        <div class="row g-4">
            <?php foreach ($featured_destinations as $index => $destination): 
                $rating = calculateAverageRating($destination['id']);
            ?>
            <div class="col-xl-3 col-lg-4 col-md-6 fade-in-up" style="animation-delay: <?php echo ($index % 4) * 0.1 ?>s">
                <div class="destination-card">
                    <div class="destination-image-container">
                        <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                             class="destination-image"
                             alt="<?php echo htmlspecialchars($destination['title']); ?>"
                             loading="lazy">
                        <span class="destination-badge">
                            <?php echo htmlspecialchars($destination['category_name']); ?>
                        </span>
                    </div>
                    
                    <div class="destination-content">
                        <h3 class="destination-title"><?php echo htmlspecialchars($destination['title']); ?></h3>
                        <div class="destination-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?>
                        </div>
                        <p class="destination-description">
                            <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 120)); ?>...
                        </p>
                        
                        <div class="destination-meta">
                            <?php if ($rating['count'] > 0): ?>
                            <div class="destination-rating">
                                <div class="rating-stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?php echo $i <= $rating['average'] ? '' : '-o'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span><?php echo $rating['average']; ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($destination['price_range'])): 
                                $price_labels = [
                                    'low' => ['$', 'text-success'],
                                    'medium' => ['$$', 'text-primary'],
                                    'high' => ['$$$', 'text-warning'],
                                    'luxury' => ['$$$$', 'text-danger']
                                ];
                                $price_data = $price_labels[$destination['price_range']] ?? $price_labels['medium'];
                            ?>
                            <div class="destination-price <?php echo $price_data[1]; ?>">
                                <?php echo $price_data[0]; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $destination['id']; ?>" 
                           class="btn btn-primary w-100 mt-4 rounded-pill">
                            Explore Now <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="categories-section py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="page-title">Browse by Category</h2>
            <p class="text-muted">Find your perfect travel experience</p>
        </div>
        
        <div class="row g-4">
            <?php foreach ($top_categories as $index => $category): 
                $category_icons = [
                    'Beaches & Coastal Tourism' => 'umbrella-beach',
                    'Historical Landmarks' => 'landmark',
                    'Nature & Parks' => 'tree',
                    'City Tours' => 'city',
                    'Mountains & Hiking' => 'mountain',
                    'Islands & Tropical' => 'island-tropical',
                    'Adventure & Sports' => 'hiking',
                    'Culture & Arts' => 'palette',
                    'Wildlife & Safari' => 'binoculars',
                    'Luxury Resorts' => 'crown'
                ];
                $icon = $category_icons[$category['name']] ?? 'map-marker-alt';
            ?>
            <div class="col-lg-2 col-md-4 col-6 fade-in-up" style="animation-delay: <?php echo $index * 0.1 ?>s">
                <a href="<?php echo SITE_URL; ?>/destinations/category.php?id=<?php echo $category['id']; ?>" 
                   class="category-card">
                    <div class="category-item">
                        <div class="category-icon">
                            <i class="fas fa-<?php echo $icon; ?>"></i>
                        </div>
                        <h6 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h6>
                        <span class="category-count">
                            <?php echo $category['destination_count'] ?? 0; ?> places
                        </span>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Popular Destinations -->
<section class="popular-destinations py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div class="fade-in-up">
                <h2 class="page-title">Most Popular Destinations</h2>
                <p class="text-muted mb-0">Trending among travelers</p>
            </div>
            <a href="<?php echo SITE_URL; ?>/destinations/?sort_by=views" class="btn btn-outline-primary btn-lg rounded-pill fade-in-up delay-1">
                View All <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
        
        <div class="row">
            <?php foreach ($popular_destinations as $index => $destination): 
                if ($index == 0): // Show first item as large card ?>
                <div class="col-lg-6 mb-4 fade-in-up">
                    <div class="destination-card">
                        <div class="row g-0 h-100">
                            <div class="col-md-6">
                                <div class="destination-image-container h-100">
                                    <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                         class="destination-image h-100"
                                         alt="<?php echo htmlspecialchars($destination['title']); ?>">
                                    <span class="destination-badge">Most Popular</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="destination-content h-100 d-flex flex-column">
                                    <h3 class="destination-title"><?php echo htmlspecialchars($destination['title']); ?></h3>
                                    <div class="destination-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?>
                                    </div>
                                    <p class="destination-description flex-grow-1">
                                        <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 200)); ?>...
                                    </p>
                                    <div class="destination-meta mt-4">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-eye text-primary me-2"></i>
                                            <span class="text-muted"><?php echo number_format($destination['views']); ?> views</span>
                                        </div>
                                        <?php if (!empty($destination['price_range'])): ?>
                                        <div class="destination-price text-primary">
                                            <?php 
                                            $price_symbols = ['low' => '$', 'medium' => '$$', 'high' => '$$$', 'luxury' => '$$$$'];
                                            echo $price_symbols[$destination['price_range']] ?? '$$';
                                            ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $destination['id']; ?>" 
                                       class="btn btn-primary w-100 mt-4 rounded-pill">
                                        Discover Now <i class="fas fa-arrow-right ms-2"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="row g-4">
                <?php else: ?>
                        <div class="col-md-6 fade-in-up" style="animation-delay: <?php echo ($index - 1) * 0.1 ?>s">
                            <div class="destination-card h-100">
                                <div class="destination-image-container">
                                    <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                         class="destination-image"
                                         alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                         style="height: 180px;">
                                </div>
                                <div class="destination-content">
                                    <h5 class="destination-title"><?php echo htmlspecialchars($destination['title']); ?></h5>
                                    <div class="destination-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($destination['city']); ?>
                                    </div>
                                    <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $destination['id']; ?>" 
                                       class="btn btn-outline-primary w-100 mt-3 rounded-pill">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                <?php endif;
                if ($index == count($popular_destinations) - 1 && $index > 0): ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Reviews Section -->
<section class="reviews-section py-5">
    <div class="container">
        <div class="text-center mb-5 fade-in-up">
            <h2 class="page-title text-white">Recent Traveler Reviews</h2>
            <p class="text-light opacity-75">What our travelers are saying</p>
        </div>
        
        <div class="row g-4">
            <?php foreach ($latest_reviews as $index => $review): ?>
            <div class="col-lg-4 fade-in-up" style="animation-delay: <?php echo $index * 0.1 ?>s">
                <div class="review-card">
                    <div class="review-header">
                        <img src="<?php echo htmlspecialchars($review['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($review['user_name']) . '&background=random&color=fff'); ?>" 
                             class="review-avatar"
                             alt="<?php echo htmlspecialchars($review['user_name']); ?>">
                        <div class="review-info">
                            <h6><?php echo htmlspecialchars($review['user_name']); ?></h6>
                            <div class="review-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="review-destination"><?php echo htmlspecialchars($review['destination_title']); ?></h6>
                    <p class="review-text">
                        "<?php echo htmlspecialchars(substr($review['comment'], 0, 150)); ?>..."
                    </p>
                    <div class="review-date">
                        <?php echo arabicDate($review['created_at'], 'M d, Y'); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-5 fade-in-up delay-1">
            <a href="<?php echo SITE_URL; ?>/destinations/reviews.php" class="btn btn-outline-light btn-lg rounded-pill">
                Read All Reviews <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>

<!-- Articles Section -->
<section class="articles-section py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div class="fade-in-up">
                <h2 class="page-title">Travel Guides & Tips</h2>
                <p class="text-muted mb-0">Expert advice for your next adventure</p>
            </div>
            <a href="<?php echo SITE_URL; ?>/blog/" class="btn btn-outline-primary btn-lg rounded-pill fade-in-up delay-1">
                All Articles <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
        
        <div class="row g-4">
            <?php foreach ($featured_articles as $index => $article): ?>
            <div class="col-lg-4 fade-in-up" style="animation-delay: <?php echo $index * 0.1 ?>s">
                <div class="destination-card h-100">
                    <?php if ($article['featured_image']): ?>
                    <div class="destination-image-container">
                        <img src="<?php echo htmlspecialchars($article['featured_image']); ?>" 
                             class="destination-image"
                             alt="<?php echo htmlspecialchars($article['title']); ?>"
                             style="height: 200px;">
                    </div>
                    <?php endif; ?>
                    
                    <div class="destination-content">
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?php echo htmlspecialchars($article['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($article['author_name']) . '&background=random'); ?>" 
                                 alt="<?php echo htmlspecialchars($article['author_name']); ?>"
                                 class="rounded-circle me-3"
                                 width="40" height="40">
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($article['author_name']); ?></h6>
                                <small class="text-muted">Travel Expert</small>
                            </div>
                        </div>
                        
                        <h3 class="destination-title"><?php echo htmlspecialchars($article['title']); ?></h3>
                        <p class="destination-description">
                            <?php echo htmlspecialchars(substr($article['excerpt'] ?? strip_tags($article['content']), 0, 120)); ?>...
                        </p>
                        
                        <div class="destination-meta mt-4">
                            <span class="badge bg-secondary bg-opacity-10 text-dark">
                                <i class="fas fa-clock me-1"></i> <?php echo arabicDate($article['created_at'], 'M d'); ?>
                            </span>
                            <a href="<?php echo SITE_URL; ?>/blog/single.php?id=<?php echo $article['id']; ?>" 
                               class="btn btn-sm btn-primary rounded-pill">
                                Read More <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Newsletter Section -->
<section class="newsletter-section py-5">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8 newsletter-content fade-in-up">
                <h2 class="text-white mb-3">Stay Updated with Travel Deals</h2>
                <p class="text-white opacity-75 mb-4">Subscribe to our newsletter and get exclusive travel offers, tips, and destination guides delivered to your inbox.</p>
                
                <form class="newsletter-form">
                    <div class="form-group">
                        <input type="email" 
                               class="form-control"
                               placeholder="Enter your email address"
                               required>
                        <button type="submit" class="btn-subscribe">
                            Subscribe <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                    <small class="text-white opacity-50 mt-2 d-block">We respect your privacy. Unsubscribe at any time.</small>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Hero Slider
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.hero-dot');
    const prevBtn = document.querySelector('.hero-prev');
    const nextBtn = document.querySelector('.hero-next');
    let currentSlide = 0;
    let slideInterval;
    
    function showSlide(index) {
        slides.forEach(slide => slide.classList.remove('active'));
        dots.forEach(dot => dot.classList.remove('active'));
        
        slides[index].classList.add('active');
        dots[index].classList.add('active');
        currentSlide = index;
    }
    
    function nextSlide() {
        let nextIndex = (currentSlide + 1) % slides.length;
        showSlide(nextIndex);
    }
    
    function prevSlide() {
        let prevIndex = (currentSlide - 1 + slides.length) % slides.length;
        showSlide(prevIndex);
    }
    
    function startSlider() {
        slideInterval = setInterval(nextSlide, 5000);
    }
    
    function resetSlider() {
        clearInterval(slideInterval);
        startSlider();
    }
    
    // Event Listeners
    nextBtn.addEventListener('click', () => {
        nextSlide();
        resetSlider();
    });
    
    prevBtn.addEventListener('click', () => {
        prevSlide();
        resetSlider();
    });
    
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            showSlide(index);
            resetSlider();
        });
    });
    
    // Pause on hover
    const heroSection = document.querySelector('.hero-section');
    heroSection.addEventListener('mouseenter', () => clearInterval(slideInterval));
    heroSection.addEventListener('mouseleave', startSlider);
    
    // Initialize
    showSlide(0);
    startSlider();
    
    // Animation on scroll
    function animateOnScroll() {
        const elements = document.querySelectorAll('.fade-in-up');
        const windowHeight = window.innerHeight;
        
        elements.forEach(element => {
            const elementTop = element.getBoundingClientRect().top;
            
            if (elementTop < windowHeight - 100) {
                element.style.animationPlayState = 'running';
            }
        });
    }
    
    // Initially hide animated elements
    document.querySelectorAll('.fade-in-up').forEach(element => {
        element.style.opacity = '0';
        element.style.animationPlayState = 'paused';
    });
    
    // Animate on load and scroll
    window.addEventListener('load', animateOnScroll);
    window.addEventListener('scroll', animateOnScroll);
    
    // Newsletter form
    const newsletterForm = document.querySelector('.newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            
            if (email) {
                const button = this.querySelector('.btn-subscribe');
                const originalText = button.innerHTML;
                
                button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Subscribing...';
                button.disabled = true;
                
                // Simulate API call
                setTimeout(() => {
                    button.innerHTML = '<i class="fas fa-check me-2"></i> Subscribed!';
                    button.disabled = false;
                    this.reset();
                    
                    // Reset button after 2 seconds
                    setTimeout(() => {
                        button.innerHTML = originalText;
                    }, 2000);
                    
                    // Show success message
                    const successMsg = document.createElement('div');
                    successMsg.className = 'alert alert-success alert-dismissible fade show mt-3';
                    successMsg.innerHTML = `
                        <strong>Success!</strong> Thank you for subscribing to our newsletter.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    `;
                    this.appendChild(successMsg);
                }, 1500);
            }
        });
    }
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href !== '#') {
                e.preventDefault();
                const targetElement = document.querySelector(href);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            }
        });
    });
    
    // Add hover effect to all cards
    document.querySelectorAll('.destination-card, .category-item, .review-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = this.classList.contains('destination-card') ? 'translateY(-12px)' : 'translateY(-8px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>