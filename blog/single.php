<?php
$page_title = 'تفاصيل المقال';
require_once '../includes/header.php';
require_once '../includes/functions.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    setAlert('error', 'معرف المقال غير صالح');
    header('Location: index.php');
    exit;
}

try {
    $db = getDB();
    
    // زيادة عدد المشاهدات
    incrementViews('article', $id);
    
    // جلب بيانات المقال
    $stmt = $db->prepare("
        SELECT a.*, 
               u.name as author_name, 
               u.avatar as author_avatar,
               u.bio as author_bio,
               c.name as category_name,
               c.id as category_id
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE a.id = ? AND a.is_published = 1
    ");
    $stmt->execute([$id]);
    $article = $stmt->fetch();
    
    if (!$article) {
        setAlert('error', 'المقال غير موجود أو غير منشور');
        header('Location: index.php');
        exit;
    }
    
    $page_title = $article['title'];
    
    // جلب المقالات المشابهة
    $stmt = $db->prepare("
        SELECT a.*, u.name as author_name 
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        WHERE a.category_id = ? 
          AND a.id != ? 
          AND a.is_published = 1 
        ORDER BY RAND() 
        LIMIT 3
    ");
    $stmt->execute([$article['category_id'], $id]);
    $related_articles = $stmt->fetchAll();
    
    // جلب أحدث المقالات
    $latest_articles = $db->query("
        SELECT a.*, u.name as author_name 
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        WHERE a.is_published = 1 
        ORDER BY a.created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
    // جلب التعليقات إذا كان هناك نظام تعليقات
    // $comments = $db->prepare("SELECT * FROM comments WHERE article_id = ? AND is_approved = 1 ORDER BY created_at DESC")->execute([$id])->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error loading article: " . $e->getMessage());
    setAlert('error', 'حدث خطأ أثناء تحميل المقال');
    header('Location: index.php');
    exit;
}

// فك تشفير الوسوم
$tags = !empty($article['tags']) ? json_decode($article['tags'], true) : [];
?>

<div class="row">
    <!-- المحتوى الرئيسي -->
    <div class="col-lg-8">
        <!-- صورة المقال -->
        <?php if ($article['featured_image']): ?>
        <div class="mb-4">
            <img src="<?php echo htmlspecialchars($article['featured_image']); ?>" 
                 alt="<?php echo htmlspecialchars($article['title']); ?>"
                 class="img-fluid rounded-3 w-100"
                 style="max-height: 500px; object-fit: cover;">
        </div>
        <?php endif; ?>
        
        <!-- معلومات المقال -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <!-- العنوان والمعلومات -->
                <div class="mb-4">
                    <h1 class="mb-3"><?php echo htmlspecialchars($article['title']); ?></h1>
                    
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <!-- المؤلف -->
                        <div class="d-flex align-items-center">
                            <img src="<?php echo htmlspecialchars($article['author_avatar']); ?>" 
                                 alt="<?php echo htmlspecialchars($article['author_name']); ?>"
                                 class="rounded-circle me-2"
                                 width="40" height="40">
                            <div>
                                <div class="small">بواسطة</div>
                                <a href="index.php?author=<?php echo $article['author_id']; ?>" 
                                   class="fw-bold text-decoration-none">
                                    <?php echo htmlspecialchars($article['author_name']); ?>
                                </a>
                            </div>
                        </div>

<!-- الفئة -->
                        <?php if ($article['category_name']): ?>
                        <div class="vr"></div>
                        <div>
                            <div class="small">الفئة</div>
                            <a href="index.php?category=<?php echo $article['category_id']; ?>" 
                               class="fw-bold text-decoration-none">
                                <i class="bi bi-tag"></i> <?php echo htmlspecialchars($article['category_name']); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <!-- التاريخ -->
                        <div class="vr"></div>
                        <div>
                            <div class="small">تاريخ النشر</div>
                            <div class="fw-bold">
                                <i class="bi bi-calendar"></i> <?php echo arabicDate($article['created_at']); ?>
                            </div>
                        </div>
                        
                        <!-- المشاهدات -->
                        <div class="vr"></div>
                        <div>
                            <div class="small">المشاهدات</div>
                            <div class="fw-bold">
                                <i class="bi bi-eye"></i> <?php echo number_format($article['views']); ?>
                            </div>
                        </div>
                        
                        <?php if ($article['is_featured']): ?>
                        <div class="vr"></div>
                        <div>
                            <span class="badge bg-warning">
                                <i class="bi bi-star-fill"></i> مقال مميز
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- الوسوم -->
                    <?php if (!empty($tags)): ?>
                    <div class="mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-tags text-muted"></i>
                            <?php foreach ($tags as $tag): ?>
                            <a href="index.php?search=<?php echo urlencode($tag); ?>" 
                               class="badge bg-secondary text-decoration-none">
                                <?php echo htmlspecialchars($tag); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- المقدمة -->
                <?php if (!empty($article['excerpt'])): ?>
                <div class="alert alert-light border mb-4">
                    <h5><i class="bi bi-quote text-primary"></i> ملخص المقال</h5>
                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($article['excerpt'])); ?></p>
                </div>
                <?php endif; ?>
                
                <!-- محتوى المقال -->
                <div class="article-content mb-4">
                    <?php echo $article['content']; ?>
                </div>
                
                <!-- مشاركة المقال -->
                <div class="border-top pt-4 mt-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6><i class="bi bi-share text-primary"></i> شارك المقال</h6>
                        </div>
                        <div class="social-share">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>"

target="_blank" class="btn btn-outline-primary btn-sm me-2">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($article['title']); ?>" 
                               target="_blank" class="btn btn-outline-info btn-sm me-2">
                                <i class="bi bi-twitter"></i>
                            </a>
                            <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>&title=<?php echo urlencode($article['title']); ?>" 
                               target="_blank" class="btn btn-outline-primary btn-sm me-2">
                                <i class="bi bi-linkedin"></i>
                            </a>
                            <a href="https://wa.me/?text=<?php echo urlencode($article['title'] . ' ' . SITE_URL . $_SERVER['REQUEST_URI']); ?>" 
                               target="_blank" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- معلومات SEO -->
                <div class="mt-4 small text-muted">
                    <?php if (!empty($article['meta_description'])): ?>
                    <div class="mb-1">
                        <strong>الوصف:</strong> <?php echo htmlspecialchars($article['meta_description']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- معلومات المؤلف -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <div class="d-flex align-items-start">
                    <img src="<?php echo htmlspecialchars($article['author_avatar']); ?>" 
                         alt="<?php echo htmlspecialchars($article['author_name']); ?>"
                         class="rounded-circle me-3"
                         width="80" height="80">
                    <div class="flex-grow-1">
                        <h5>عن الكاتب</h5>
                        <h6 class="mb-2"><?php echo htmlspecialchars($article['author_name']); ?></h6>
                        <?php if (!empty($article['author_bio'])): ?>
                        <p class="mb-2"><?php echo nl2br(htmlspecialchars($article['author_bio'])); ?></p>
                        <?php endif; ?>
                        
                        <?php
                        try {
                            $author_articles = $db->prepare("SELECT COUNT(*) as count FROM articles WHERE author_id = ? AND is_published = 1")->execute([$article['author_id']])->fetchColumn();
                        } catch (PDOException $e) {
                            $author_articles = 0;
                        }
                        ?>
                        
                        <div class="d-flex align-items-center gap-3">
                            <a href="index.php?author=<?php echo $article['author_id']; ?>" 
                               class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-journal-text"></i> مقالات الكاتب (<?php echo $author_articles; ?>)
                            </a>
                            
                            <?php if (isLoggedIn()): ?>
                            <button class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-envelope"></i> تواصل مع الكاتب
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<!-- المقالات المشابهة -->
        <?php if (!empty($related_articles)): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-transparent">
                <h5 class="mb-0"><i class="bi bi-journals text-success"></i> مقالات مشابهة</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($related_articles as $related): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 border-0 shadow-sm">
                            <?php if ($related['featured_image']): ?>
                            <img src="<?php echo htmlspecialchars($related['featured_image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($related['title']); ?>"
                                 style="height: 150px; object-fit: cover;">
                            <?php endif; ?>
                            <div class="card-body">
                                <h6 class="card-title">
                                    <a href="single.php?id=<?php echo $related['id']; ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars(substr($related['title'], 0, 50)); ?>
                                        <?php if (strlen($related['title']) > 50): ?>...<?php endif; ?>
                                    </a>
                                </h6>
                                <small class="text-muted">
                                    <i class="bi bi-calendar"></i> <?php echo arabicDate($related['created_at'], 'd/m/Y'); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- نظام التعليقات (يمكن تفعيله لاحقاً) -->
        <!--
        <div class="card shadow-sm border-0">
            <div class="card-header bg-transparent">
                <h5 class="mb-0"><i class="bi bi-chat-left-text text-warning"></i> التعليقات</h5>
            </div>
            <div class="card-body">
                <?php if (empty($comments)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-chat-quote fs-1 text-muted mb-3"></i>
                    <p class="text-muted">لا توجد تعليقات بعد. كن أول من يعلق!</p>
                </div>
                <?php else: ?>
                <div class="comments-list">
                    <?php foreach ($comments as $comment): ?>
                    <div class="border-bottom pb-3 mb-3">
                        <div class="d-flex align-items-start mb-2">
                            <img src="<?php echo htmlspecialchars($comment['avatar'] ?? 'https://via.placeholder.com/40'); ?>" 
                                 alt="<?php echo htmlspecialchars($comment['name']); ?>"
                                 class="rounded-circle me-3"
                                 width="40" height="40">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($comment['name']); ?></h6>
                                    <small class="text-muted"><?php echo arabicDate($comment['created_at'], 'd F Y'); ?></small>
                                </div>
                                <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

<?php if (isLoggedIn()): ?>
                <div class="mt-4">
                    <h6>أضف تعليقاً</h6>
                    <form id="comment-form">
                        <div class="mb-3">
                            <textarea class="form-control" name="comment" rows="3" placeholder="اكتب تعليقك هنا..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">إضافة التعليق</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> يجب تسجيل الدخول لإضافة تعليق.
                    <a href="../auth/login.php" class="alert-link">سجل الدخول الآن</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        -->
    </div>
    
    <!-- الشريط الجانبي -->
    <div class="col-lg-4">
        <!-- أحدث المقالات -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-transparent">
                <h5 class="mb-0"><i class="bi bi-clock text-primary"></i> أحدث المقالات</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <?php foreach ($latest_articles as $latest): ?>
                    <a href="single.php?id=<?php echo $latest['id']; ?>" 
                       class="list-group-item list-group-item-action border-0 d-flex align-items-start <?php echo $latest['id'] == $id ? 'active' : ''; ?>">
                        <?php if ($latest['featured_image']): ?>
                        <img src="<?php echo htmlspecialchars($latest['featured_image']); ?>" 
                             alt="<?php echo htmlspecialchars($latest['title']); ?>"
                             class="rounded-2 me-3"
                             style="width: 60px; height: 60px; object-fit: cover;">
                        <?php endif; ?>
                        <div>
                            <h6 class="mb-1"><?php echo htmlspecialchars(substr($latest['title'], 0, 40)); ?>...</h6>
                            <small class="text-muted">
                                <?php echo arabicDate($latest['created_at'], 'd/m/Y'); ?>
                            </small>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- إجراءات سريعة -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <h5 class="mb-3"><i class="bi bi-lightning text-warning"></i> إجراءات سريعة</h5>
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-primary" onclick="window.print()">
                        <i class="bi bi-printer"></i> طباعة المقال
                    </button>
                    
                    <a href="#" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#shareModal">
                        <i class="bi bi-share"></i> مشاركة المقال
                    </a>
                    
                    <?php if (isAdmin()): ?>
                    <a href="../admin/articles.php?action=edit&id=<?php echo $id; ?>" 
                       class="btn btn-outline-warning">
                        <i class="bi bi-pencil-square"></i> تعديل المقال
                    </a>
                    <?php endif; ?>
                    
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-right"></i> العودة للمدونة
                    </a>
                </div>
            </div>
        </div>

<!-- إحصائيات المقال -->
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h5 class="mb-3"><i class="bi bi-bar-chart text-info"></i> إحصائيات المقال</h5>
                <div class="text-center">
                    <div class="display-6 fw-bold text-primary mb-2"><?php echo number_format($article['views']); ?></div>
                    <p class="text-muted">قراءة</p>

<div class="row mt-4">
                        <div class="col-6">
                            <div class="fw-bold text-success"><?php echo arabicDate($article['created_at'], 'd F Y'); ?></div>
                            <div class="small text-muted">تاريخ النشر</div>
                        </div>
                        <div class="col-6">
                            <div class="fw-bold text-warning"><?php echo arabicDate($article['updated_at'], 'd F Y'); ?></div>
                            <div class="small text-muted">آخر تحديث</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- نموذج المشاركة -->
<div class="modal fade" id="shareModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">مشاركة المقال</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <input type="text" class="form-control" id="share-url" 
                           value="<?php echo SITE_URL . $_SERVER['REQUEST_URI']; ?>" readonly>
                    <button class="btn btn-outline-secondary" type="button" onclick="copyShareUrl()">
                        <i class="bi bi-copy"></i>
                    </button>
                </div>
                
                <div class="social-share text-center">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="btn btn-outline-primary me-2">
                        <i class="bi bi-facebook"></i> فيسبوك
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(SITE_URL . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($article['title']); ?>" 
                       target="_blank" class="btn btn-outline-info me-2">
                        <i class="bi bi-twitter"></i> تويتر
                    </a>
                    <a href="https://wa.me/?text=<?php echo urlencode($article['title'] . ' ' . SITE_URL . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="btn btn-outline-success">
                        <i class="bi bi-whatsapp"></i> واتساب
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyShareUrl() {
    const copyText = document.getElementById("share-url");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    document.execCommand("copy");
    alert("تم نسخ رابط المقال!");
}

// تفعيل الروابط داخل المحتوى
document.addEventListener('DOMContentLoaded', function() {
    // فتح الروابط الخارجية في نافذة جديدة
    const articleContent = document.querySelector('.article-content');
    if (articleContent) {
        const links = articleContent.querySelectorAll('a');
        links.forEach(link => {
            if (link.href && !link.href.includes(window.location.hostname)) {
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
            }
        });
    }
    
    // إضافة تأثير للصور
    const images = document.querySelectorAll('.article-content img');
    images.forEach(img => {
        img.classList.add('img-fluid', 'rounded-3', 'mb-3');
        img.style.maxHeight = '500px';
        img.style.objectFit = 'contain';
        
        // إضافة Lightbox
        img.style.cursor = 'pointer';
        img.addEventListener('click', function() {
            window.open(this.src, '_blank');
        });
    });
});
</script>

<style>
.article-content {
    font-size: 1.1rem;
    line-height: 1.8;
}

.article-content h2,
.article-content h3,
.article-content h4,
.article-content h5 {
    margin-top: 1.5rem;
    margin-bottom: 1rem;
    color: #2c3e50;
}

.article-content p {
    margin-bottom: 1.5rem;
}

.article-content ul, 
.article-content ol {
    margin-bottom: 1.5rem;
    padding-right: 1.5rem;
}

.article-content blockquote {
    border-right: 4px solid #3498db;
    padding-right: 1rem;
    margin: 1.5rem 0;
    font-style: italic;
    color: #555;
}

.article-content pre {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 5px;
    overflow-x: auto;
    margin: 1.5rem 0;
}

.article-content code {
    background: #f8f9fa;
    padding: 0.2rem 0.4rem;
    border-radius: 3px;
    font-family: 'Courier New', monospace;
}

.article-content table {
    width: 100%;
    margin: 1.5rem 0;
    border-collapse: collapse;
}

.article-content table th,
.article-content table td {
    padding: 0.75rem;
    border: 1px solid #dee2e6;
    text-align: right;
}

.article-content table th {
    background-color: #f8f9fa;
    font-weight: bold;
}

@media (max-width: 768px) {
    .article-content {
        font-size: 1rem;
    }
    
    .article-content img {
        max-height: 300px !important;
    }
}
</style>

<?php require_once '../includes/footer.php';
