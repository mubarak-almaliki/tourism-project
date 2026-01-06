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

<!-- Hero Section - Slider -->
<section class="hero-section position-relative overflow-hidden mb-5" style="height: 85vh; min-height: 600px;">
    <!-- Slides -->
    <div class="hero-slides position-absolute top-0 start-0 w-100 h-100">
        <!-- Slide 1 -->
        <div class="hero-slide active position-absolute top-0 start-0 w-100 h-100">
            <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark"
            style="background: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1506929562872-bb421503ef21?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') center/cover;">
            </div>
            <div class="position-relative h-100 d-flex align-items-center">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-8">
                            <h1 class="display-3 fw-bold text-white mb-4 animateanimated animatefadeInUp">
                                Discover World's Most Beautiful Beaches
                            </h1>
                            <p class="lead text-light mb-4 animateanimated animatefadeInUp animatedelay-1s">
                                Experience paradise with crystal clear waters, white sandy beaches, and tropical sunsets
                            </p>
                            <div class="d-flex gap-3 flex-wrap animateanimated animatefadeInUp animatedelay-2s">
                                <a href="<?php echo SITE_URL; ?>/destinations/?category=1" class="btn btn-primary btn-lg px-4 py-3">
                                    <i class="bi bi-sun"></i> Explore Beaches
                                </a>
                                <a href="<?php echo SITE_URL; ?>/destinations/" class="btn btn-outline-light btn-lg px-4 py-3">
                                    <i class="bi bi-compass"></i> All Destinations
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Slide 2 -->
        <div class="hero-slide position-absolute top-0 start-0 w-100 h-100">
            <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark" 
                 style="background: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1502602898657-3e91760cbb34?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') center/cover;">
            </div>
            <div class="position-relative h-100 d-flex align-items-center">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-8">
                            <h1 class="display-3 fw-bold text-white mb-4">
                                Explore Historic Cities
                            </h1>
                            <p class="lead text-light mb-4">
                                Walk through centuries of history in the world's most iconic cities
                            </p>
                            <div class="d-flex gap-3 flex-wrap">
                                <a href="<?php echo SITE_URL; ?>/destinations/?category=2" class="btn btn-primary btn-lg px-4 py-3">
                                    <i class="bi bi-building"></i> Historic Cities
                                </a>
                                <a href="<?php echo SITE_URL; ?>/blog/" class="btn btn-outline-light btn-lg px-4 py-3">
                                    <i class="bi bi-journal-text"></i> Travel Guides
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Slide 3 -->
        <div class="hero-slide position-absolute top-0 start-0 w-100 h-100">
            <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark" 
                 style="background: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1506905925346-21bda4d32df4?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') center/cover;">
            </div>
            <div class="position-relative h-100 d-flex align-items-center">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-8">
                            <h1 class="display-3 fw-bold text-white mb-4">
                                Adventure in Nature
                            </h1>
                            <p class="lead text-light mb-4">
                                Discover breathtaking natural wonders and wildlife experiences
                            </p>
                            <div class="d-flex gap-3 flex-wrap">
                                <a href="<?php echo SITE_URL; ?>/destinations/?category=3" class="btn btn-primary btn-lg px-4 py-3">
                                    <i class="bi bi-tree"></i> Nature Tours
                                </a>
                                <a href="<?php echo SITE_URL; ?>/destinations/?category=5" class="btn btn-outline-light btn-lg px-4 py-3">
                                    <i class="bi bi-activity"></i> Adventure Trips
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Slider Controls -->
    <button class="hero-slider-prev position-absolute top-50 start-0 translate-middle-y btn btn-light rounded-circle ms-3" style="width: 50px; height: 50px;">
        <i class="bi bi-chevron-left"></i>
    </button>
    <button class="hero-slider-next position-absolute top-50 end-0 translate-middle-y btn btn-light rounded-circle me-3" style="width: 50px; height: 50px;">
        <i class="bi bi-chevron-right"></i>
    </button>
    
    <!-- Slider Dots -->
    <div class="hero-slider-dots position-absolute bottom-0 start-50 translate-middle-x d-flex gap-2 mb-4">
        <button class="hero-slider-dot active bg-white border-0 rounded-circle" style="width: 12px; height: 12px;"></button>
        <button class="hero-slider-dot bg-white border-0 rounded-circle" style="width: 12px; height: 12px;"></button>
        <button class="hero-slider-dot bg-white border-0 rounded-circle" style="width: 12px; height: 12px;"></button>
    </div>
    
    <!-- Scroll Down Indicator -->
    <div class="position-absolute bottom-0 start-50 translate-middle-x mb-2">
        <a href="#featured-destinations" class="text-white text-decoration-none">
            <div class="d-flex flex-column align-items-center">
                <span class="small">Scroll Down</span>
                <i class="bi bi-chevron-down fs-5"></i>
            </div>
        </a>
    </div>
</section>

<!-- Quick Stats Bar -->
<section class="quick-stats py-4 bg-primary bg-gradient mb-5">
    <div class="container">
        <div class="row text-center text-white">
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="d-flex align-items-center justify-content-center">
                    <i class="bi bi-globe-americas fs-1 me-3"></i>
                    <div class="text-start">
                        <h3 class="fw-bold mb-0">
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
                        <p class="mb-0 opacity-75">Countries</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="d-flex align-items-center justify-content-center">
                    <i class="bi bi-geo-alt fs-1 me-3"></i>
                    <div class="text-start">
                        <h3 class="fw-bold mb-0">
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
                        <p class="mb-0 opacity-75">Destinations</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="d-flex align-items-center justify-content-center">
                    <i class="bi bi-people fs-1 me-3"></i>
                    <div class="text-start">
                        <h3 class="fw-bold mb-0">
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
                        <p class="mb-0 opacity-75">Happy Travelers</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="d-flex align-items-center justify-content-center">
                    <i class="bi bi-star fs-1 me-3"></i>
                    <div class="text-start">
                        <h3 class="fw-bold mb-0">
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
                        <p class="mb-0 opacity-75">Reviews</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Destinations -->
<section id="featured-destinations" class="featured-destinations mb-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="page-title">Featured Destinations</h2>
                <p class="text-muted mb-0">Handpicked by our travel experts</p>
            </div>
            <a href="<?php echo SITE_URL; ?>/destinations/?featured=1" class="btn btn-outline-primary btn-lg">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row g-4">
            <?php foreach ($featured_destinations as $destination): 
                $rating = calculateAverageRating($destination['id']);
            ?>
            <div class="col-lg-3 col-md-6">
                <div class="destination-card card border-0 shadow-sm overflow-hidden h-100">
                    <div class="position-relative">
                        <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                             class="card-img-top destination-image" 
                             alt="<?php echo htmlspecialchars($destination['title']); ?>"
                             style="height: 250px; object-fit: cover;">
                        <div class="position-absolute top-0 end-0 m-3">
                            <span class="badge bg-primary bg-opacity-90 px-3 py-2">
                                <?php echo htmlspecialchars($destination['category_name']); ?>
                            </span>
                        </div>
                        <div class="destination-overlay position-absolute bottom-0 start-0 w-100 p-3 text-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($destination['title']); ?></h5>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-geo-alt me-1"></i>
                                        <small><?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?></small>
                                    </div>
                                </div>
                                <?php if ($rating['count'] > 0): ?>
                                <div class="rating-badge bg-white text-dark px-2 py-1 rounded-3">
                                    <span class="text-warning">★</span> <?php echo $rating['average']; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="card-text text-muted">
                            <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 120)); ?>...
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <?php if (!empty($destination['price_range'])): 
                                $price_icons = [
                                    'low' => ['bi-cash', 'text-success', 'Budget'],
                                    'medium' => ['bi-cash-stack', 'text-primary', 'Moderate'],
                                    'high' => ['bi-gem', 'text-warning', 'Luxury'],
                                    'luxury' => ['bi-award', 'text-danger', 'Premium']
                                ];
                                $price_data = $price_icons[$destination['price_range']] ?? $price_icons['medium'];
                            ?>
                            <div class="d-flex align-items-center">
                                <i class="bi <?php echo $price_data[0]; ?> <?php echo $price_data[1]; ?> me-2"></i>
                                <span class="text-muted"><?php echo $price_data[2]; ?></span>
                            </div>
                            <?php endif; ?>
                            <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $destination['id']; ?>" 
                               class="btn btn-sm btn-primary">
                                Explore <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<!-- Top Categories -->
<section class="categories-section py-5 mb-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="page-title">Browse by Category</h2>
            <p class="text-muted">Find your perfect travel experience</p>
        </div>
        
        <div class="row g-4">
            <?php foreach ($top_categories as $category): 
                $category_icons = [
                    'Beaches & Coastal Tourism' => 'bi-sun',
                    'Historical Landmarks' => 'bi-building',
                    'Nature & Parks' => 'bi-tree',
                    'City Tours' => 'bi-buildings',
                    'Mountains & Hiking' => 'bi-mountain',
                    'Islands & Tropical' => 'bi-tropical-storm',
                    'Adventure & Sports' => 'bi-activity',
                    'Culture & Arts' => 'bi-palette',
                    'Wildlife & Safari' => 'bi-binoculars',
                    'Luxury Resorts' => 'bi-stars'
                ];
                $icon = $category_icons[$category['name']] ?? 'bi-geo-alt';
            ?>
            <div class="col-lg-2 col-md-4 col-6">
                <a href="<?php echo SITE_URL; ?>/destinations/category.php?id=<?php echo $category['id']; ?>" 
                   class="category-card text-decoration-none">
                    <div class="card border-0 shadow-sm text-center h-100 hover-lift">
                        <div class="card-body py-4">
                            <div class="icon-wrapper mb-3">
                                <i class="bi <?php echo $icon; ?> fs-1 text-primary"></i>
                            </div>
                            <h6 class="card-title mb-2"><?php echo htmlspecialchars($category['name']); ?></h6>
                            <span class="badge bg-secondary bg-opacity-10 text-dark">
                                <?php echo $category['destination_count'] ?? 0; ?> places
                            </span>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Popular Destinations -->
<section class="popular-destinations mb-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="page-title">Most Popular Destinations</h2>
                <p class="text-muted mb-0">Trending among travelers</p>
            </div>
            <a href="<?php echo SITE_URL; ?>/destinations/?sort_by=views" class="btn btn-outline-primary btn-lg">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        
        <div class="row">
            <?php foreach ($popular_destinations as $index => $destination): 
                if ($index == 0): // Show first item as large card ?>
                <div class="col-lg-6 mb-4">
                    <div class="card border-0 shadow-lg overflow-hidden h-100">
                        <div class="row g-0 h-100">
                            <div class="col-md-6">
                                <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                     class="img-fluid h-100"
                                     alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                     style="object-fit: cover; min-height: 300px;">
                            </div>
                            <div class="col-md-6">
                                <div class="card-body p-4 d-flex flex-column h-100">
                                    <span class="badge bg-primary mb-3 align-self-start">Most Popular</span>
                                    <h3 class="card-title mb-3"><?php echo htmlspecialchars($destination['title']); ?></h3>
                                    <p class="card-text text-muted flex-grow-1">
                                        <?php echo htmlspecialchars(substr($destination['short_description'] ?? $destination['description'], 0, 200)); ?>...
                                    </p>
                                    <div class="mt-auto">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-eye text-primary me-2"></i>
                                                <span class="text-muted"><?php echo number_format($destination['views']); ?> views</span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-geo-alt text-primary me-2"></i>
                                                <span class="text-muted"><?php echo htmlspecialchars($destination['city']); ?></span>
                                            </div>
                                        </div>
                                        <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $destination['id']; ?>" 
                                           class="btn btn-primary w-100">
                                            Discover Now <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="row g-4">
                <?php else: ?>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <img src="<?php echo htmlspecialchars($destination['featured_image']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($destination['title']); ?>"
                                     style="height: 180px; object-fit: cover;">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($destination['title']); ?></h5>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-geo-alt text-primary me-2 small"></i>
                                        <small class="text-muted"><?php echo htmlspecialchars($destination['city'] . ', ' . $destination['country']); ?></small>
                                    </div>
                                    <a href="<?php echo SITE_URL; ?>/destinations/single.php?id=<?php echo $destination['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary w-100">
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

<!-- Latest Reviews -->
<section class="reviews-section py-5 mb-5 bg-dark text-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="page-title text-white">Recent Traveler Reviews</h2>
            <p class="text-light opacity-75">What our travelers are saying</p>
        </div>
        
        <div class="row g-4">
            <?php foreach ($latest_reviews as $review): ?>
            <div class="col-lg-4">
                <div class="card border-0 bg-dark bg-opacity-50 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?php echo htmlspecialchars($review['avatar'] ?? 'https://via.placeholder.com/50'); ?>" 
                                 alt="<?php echo htmlspecialchars($review['user_name']); ?>"
                                 class="rounded-circle me-3"
                                 width="50" height="50">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                <div class="rating-stars text-warning small">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                        <h6 class="mb-3"><?php echo htmlspecialchars($review['destination_title']); ?></h6>
                        <p class="card-text opacity-75 mb-3">
                            "<?php echo htmlspecialchars(substr($review['comment'], 0, 150)); ?>..."
                        </p>
                        <div class="text-end">
                            <small class="opacity-50"><?php echo arabicDate($review['created_at'], 'M d, Y'); ?></small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="<?php echo SITE_URL; ?>/destinations/reviews.php" class="btn btn-outline-light btn-lg">
                Read All Reviews <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</section>
<!-- Featured Articles -->
<section class="articles-section mb-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="page-title">Travel Guides & Tips</h2>
                <p class="text-muted mb-0">Expert advice for your next adventure</p>
            </div>
            <a href="<?php echo SITE_URL; ?>/blog/" class="btn btn-outline-primary btn-lg">
                All Articles <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        
        <div class="row g-4">
            <?php foreach ($featured_articles as $article): ?>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm overflow-hidden h-100">
                    <?php if ($article['featured_image']): ?>
                    <img src="<?php echo htmlspecialchars($article['featured_image']); ?>" 
                         class="card-img-top" 
                         alt="<?php echo htmlspecialchars($article['title']); ?>"
                         style="height: 200px; object-fit: cover;">
                    <?php endif; ?>
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?php echo htmlspecialchars($article['avatar'] ?? 'https://via.placeholder.com/40'); ?>" 
                                 alt="<?php echo htmlspecialchars($article['author_name']); ?>"
                                 class="rounded-circle me-2"
                                 width="40" height="40">
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($article['author_name']); ?></h6>
                                <small class="text-muted">Travel Expert</small>
                            </div>
                        </div>
                        <h5 class="card-title mb-3"><?php echo htmlspecialchars($article['title']); ?></h5>
                        <p class="card-text text-muted">
                            <?php echo htmlspecialchars(substr($article['excerpt'] ?? strip_tags($article['content']), 0, 120)); ?>...
                        </p>
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <span class="badge bg-secondary bg-opacity-10 text-dark">
                                <i class="bi bi-clock me-1"></i> <?php echo arabicDate($article['created_at'], 'M d'); ?>
                            </span>
                            <a href="<?php echo SITE_URL; ?>/blog/single.php?id=<?php echo $article['id']; ?>" 
                               class="btn btn-sm btn-primary">
                                Read More <i class="bi bi-arrow-right"></i>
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
<section class="newsletter-section py-5 bg-primary bg-gradient mb-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center text-white">
                <h2 class="mb-3">Stay Updated with Travel Deals</h2>
                <p class="mb-4 opacity-75">Subscribe to our newsletter and get exclusive travel offers, tips, and destination guides.</p>
                
                <form class="newsletter-form">
                    <div class="input-group input-group-lg mb-3">
                        <input type="email" 
                               class="form-control" 
                               placeholder="Enter your email address"
                               aria-label="Email"
                               required>
                        <button class="btn btn-light" type="submit">
                            Subscribe <i class="bi bi-envelope-check"></i>
                        </button>
                    </div>
                    <small class="opacity-75">We respect your privacy. Unsubscribe at any time.</small>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Add Styles -->
<style>
/* Hero Slider */
.hero-slide {
    opacity: 0;
    transition: opacity 1s ease-in-out;
}
.hero-slide.active {
    opacity: 1;
}
.hero-slider-prev:hover, .hero-slider-next:hover {
    transform: scale(1.1);
    transition: transform 0.3s ease;
}
.hero-slider-dot {
    opacity: 0.5;
    transition: opacity 0.3s ease;
}
.hero-slider-dot.active {
    opacity: 1;
}

/* Destination Cards */
.destination-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border-radius: 15px;
    overflow: hidden;
}
.destination-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
}
.destination-image {
    transition: transform 0.5s ease;
}
.destination-card:hover .destination-image {
    transform: scale(1.05);
}
.destination-overlay {
    background: linear-gradient(transparent, rgba(0,0,0,0.8));
    transform: translateY(100%);
    transition: transform 0.3s ease;
}
.destination-card:hover .destination-overlay {
    transform: translateY(0);
}

/* Category Cards */
.category-card .card {
    transition: all 0.3s ease;
    border-radius: 12px;
}
.category-card:hover .card {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}
.icon-wrapper {
    background: linear-gradient(135deg, #3498db, #2c3e50);
    width: 70px;
    height: 70px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}
.icon-wrapper i {
    color: white;
    font-size: 1.8rem;
}

/* Hover Effects */
.hover-lift:hover {
    transform: translateY(-5px);
    transition: transform 0.3s ease;
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.animatefadeInUp {
    animation: fadeInUp 0.8s ease forwards;
}

/* Quick Stats */
.quick-stats i {
    transition: transform 0.3s ease;
}
.quick-stats .col-md-3:hover i {
    transform: scale(1.2);
}

/* Newsletter Form */
.newsletter-form .form-control {
    border: none;
    border-radius: 10px 0 0 10px;
}
.newsletter-form .btn {
    border-radius: 0 10px 10px 0;
}

/* Responsive */
@media (max-width: 768px) {
    .hero-section {
        height: 60vh;
        min-height: 400px;
    }
    .display-3 {
        font-size: 2rem;
    }
    .hero-slider-prev, .hero-slider-next {
        width: 40px;
        height: 40px;
    }
}
</style>

<!-- Add JavaScript for Hero Slider -->
<script>
$(document).ready(function() {
    // Hero Slider
    const slides = $('.hero-slide');
    const dots = $('.hero-slider-dot');
    let currentSlide = 0;
    
    function showSlide(index) {
        slides.removeClass('active');
        dots.removeClass('active');
        slides.eq(index).addClass('active');
        dots.eq(index).addClass('active');
        currentSlide = index;
    }
    
    function nextSlide() {
        let nextIndex = (currentSlide + 1) % slides.length;
        showSlide(nextIndex);
    }
    
    // Auto slide every 5 seconds
    let slideInterval = setInterval(nextSlide, 5000);
    
    // Manual controls
    $('.hero-slider-next').click(function() {
        clearInterval(slideInterval);
        nextSlide();
        slideInterval = setInterval(nextSlide, 5000);
    });
    
    $('.hero-slider-prev').click(function() {
        clearInterval(slideInterval);
        let prevIndex = (currentSlide - 1 + slides.length) % slides.length;
        showSlide(prevIndex);
        slideInterval = setInterval(nextSlide, 5000);
    });
    dots.click(function() {
        clearInterval(slideInterval);
        let index = $(this).index();
        showSlide(index);
        slideInterval = setInterval(nextSlide, 5000);
    });
    
    // Newsletter Form
    $('.newsletter-form').submit(function(e) {
        e.preventDefault();
        const email = $(this).find('input[type="email"]').val();
        if (email) {
            // Here you can add AJAX call to save email
            alert('Thank you for subscribing! You will receive our travel updates soon.');
            $(this)[0].reset();
        }
    });
    
    // Smooth scroll for anchor links
    $('a[href^="#"]').click(function(e) {
        const target = $(this).attr('href');
        if (target !== '#') {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: $(target).offset().top - 100
            }, 1000);
        }
    });
    
    // Animate elements on scroll
    function animateOnScroll() {
        $('.destination-card, .category-card, .card').each(function() {
            const elementTop = $(this).offset().top;
            const elementBottom = elementTop + $(this).outerHeight();
            const viewportTop = $(window).scrollTop();
            const viewportBottom = viewportTop + $(window).height();
            
            if (elementBottom > viewportTop && elementTop < viewportBottom) {
                $(this).addClass('animateanimated animate__fadeInUp');
            }
        });
    }
    
    // Initial animation
    setTimeout(animateOnScroll, 500);
    
    // Animate on scroll
    $(window).scroll(animateOnScroll);
});
</script>

<?php require_once 'includes/footer.php';
