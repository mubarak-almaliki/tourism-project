<?php
$page_title = 'من نحن';
require_once 'includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card shadow-sm border-0">
            <div class="card-body p-5">
                <h1 class="text-center mb-5 page-title">من نحن</h1>
                
                <div class="row mb-5">
                    <div class="col-md-6 mb-4">
                        <img src="https://images.unsplash.com/photo-1497366754035-f200968a6e72" 
                             alt="فريق العمل" 
                             class="img-fluid rounded-3">
                    </div>
                    <div class="col-md-6">
                        <h3 class="mb-4">رسالتنا</h3>
                        <p class="lead">
                            نحن منصة سياحية عربية تهدف إلى تسهيل اكتشاف العالم العربي والعالمي 
                            لجميع المسافرين والباحثين عن تجارب فريدة.
                        </p>
                        <p>
                            نسعى لتقديم محتوى سياحي موثوق وشامل، يساعد المسافرين في التخطيط لرحلاتهم، 
                            ويوفر لهم معلومات دقيقة عن الوجهات السياحية، الفعاليات، الأنشطة، وأفضل 
                            أماكن الإقامة والمطاعم.
                        </p>
                    </div>
                </div>
                
                <div class="mb-5">
                    <h3 class="mb-4">رؤيتنا</h3>
                    <p>
                        أن نكون المنصة السياحية الرائدة في العالم العربي، والمصدر الأول للمسافرين 
                        الباحثين عن تجارب سياحية فريدة ومعلومات موثوقة.
                    </p>
                    <p>
                        نؤمن بأن السياحة ليست مجرد سفر، بل هي تجربة إنسانية ثرية تثري المعرفة 
                        وتوسع الآفاق وتقرب الشعوب.
                    </p>
                </div>
                
                <div class="mb-5">
                    <h3 class="mb-4">قيمنا</h3>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-0 bg-light">
                                <div class="card-body text-center">
                                    <i class="bi bi-shield-check fs-1 text-primary mb-3"></i>
                                    <h5>المصداقية</h5>
                                    <p class="small">نقدم معلومات دقيقة وموثوقة من مصادر مباشرة</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-0 bg-light">
                                <div class="card-body text-center">
                                    <i class="bi bi-people fs-1 text-success mb-3"></i>
                                    <h5>المسؤولية المجتمعية</h5>
                                    <p class="small">نساهم في تنمية السياحة المستدامة والمسؤولة</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-0 bg-light">
                                <div class="card-body text-center">
                                    <i class="bi bi-lightbulb fs-1 text-warning mb-3"></i>
                                    <h5>الابتكار</h5>
                                    <p class="small">نطور حلولاً مبتكرة لتجربة سياحية أفضل</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-light p-4 rounded-3">
                    <h4 class="mb-3">فريق العمل</h4>
                    <p>
                        نعمل بفريق متكامل من خبراء السياحة، الكتاب المتخصصين، المصورين المحترفين، 
                        ومطوري التكنولوجيا، لتقديم أفضل تجربة للمستخدمين.

</p>
                    <a href="<?php echo SITE_URL; ?>/contact.php" class="btn btn-primary">
                        <i class="bi bi-envelope"></i> تواصل معنا
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>