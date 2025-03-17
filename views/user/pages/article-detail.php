<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Lấy slug bài viết
if (!isset($_GET['slug']) || empty($_GET['slug'])) {
    header('Location: /views/user/pages/articles.php');
    exit;
}

$slug = trim($_GET['slug']);

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Lấy thông tin bài viết
    $stmt = $pdo->prepare("
        SELECT p.*, pc.name as category_name, pc.slug as category_slug, 
               CONCAT(u.first_name, ' ', u.last_name) as author_name,
               u.avatar as author_avatar
        FROM Posts p
        LEFT JOIN Post_Categories pc ON p.category_id = pc.category_id
        LEFT JOIN Users u ON p.user_id = u.user_id
        WHERE p.slug = ? AND p.status = 'published'
    ");
    $stmt->execute([$slug]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$article) {
        header('Location: /views/user/pages/articles.php');
        exit;
    }
    
    // Cập nhật lượt xem
    $stmt = $pdo->prepare("UPDATE Posts SET views = views + 1 WHERE post_id = ?");
    $stmt->execute([$article['post_id']]);
    
    // Lấy bài viết liên quan
    $stmt = $pdo->prepare("
        SELECT p.*, pc.name as category_name
        FROM Posts p
        LEFT JOIN Post_Categories pc ON p.category_id = pc.category_id
        WHERE p.status = 'published' 
          AND p.post_id != ? 
          AND p.category_id = ?
        ORDER BY p.published_at DESC
        LIMIT 3
    ");
    $stmt->execute([$article['post_id'], $article['category_id']]);
    $relatedArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Nếu không đủ 3 bài viết liên quan, lấy thêm bài viết mới nhất
    if (count($relatedArticles) < 3) {
        $limit = 3 - count($relatedArticles);
        $placeholders = implode(',', array_fill(0, count($relatedArticles) + 1, '?'));
        
        $params = array_merge(
            [$article['post_id']],
            array_map(function($a) { return $a['post_id']; }, $relatedArticles)
        );
        
        $stmt = $pdo->prepare("
            SELECT p.*, pc.name as category_name
            FROM Posts p
            LEFT JOIN Post_Categories pc ON p.category_id = pc.category_id
            WHERE p.status = 'published' 
              AND p.post_id NOT IN ($placeholders)
            ORDER BY p.published_at DESC
            LIMIT $limit
        ");
        $stmt->execute($params);
        $additionalArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $relatedArticles = array_merge($relatedArticles, $additionalArticles);
    }
    
    // Lấy danh mục phổ biến
    $stmt = $pdo->query("
        SELECT pc.*, COUNT(p.post_id) as article_count
        FROM Post_Categories pc
        JOIN Posts p ON pc.category_id = p.category_id
        WHERE p.status = 'published' 
        GROUP BY pc.category_id
        ORDER BY article_count DESC
        LIMIT 10
    ");
    $popularCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy bài viết phổ biến
    $stmt = $pdo->query("
        SELECT p.*, pc.name as category_name
        FROM Posts p
        LEFT JOIN Post_Categories pc ON p.category_id = pc.category_id
        WHERE p.status = 'published'
        ORDER BY p.views DESC
        LIMIT 5
    ");
    $popularArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy bình luận nếu có bảng lưu bình luận
    $comments = [];
    
    // Kiểm tra xem có bảng Comments không
    $stmt = $pdo->query("SHOW TABLES LIKE 'Comments'");
    $hasCommentsTable = $stmt->rowCount() > 0;
    
    if ($hasCommentsTable) {
        $stmt = $pdo->prepare("
            SELECT c.*, CONCAT(u.first_name, ' ', u.last_name) as user_name, u.avatar
            FROM Comments c
            JOIN Users u ON c.user_id = u.user_id
            WHERE c.post_id = ? AND c.status = 'approved'
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$article['post_id']]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    die("Đã xảy ra lỗi khi tải dữ liệu. Vui lòng thử lại sau.");
}

// Thiết lập tiêu đề trang
$pageTitle = $article['title'] . " - WebSaler";
$pageMetaDescription = $article['summary'];
$pageOgImage = $article['featured_image'];

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';

// Hàm tính thời gian đọc
function getReadingTime($content) {
    $wordCount = str_word_count(strip_tags($content));
    $readingTime = ceil($wordCount / 200); // 200 từ/phút
    return $readingTime;
}

// Định dạng ngày tháng đẹp hơn
function formatDate($dateString) {
    $date = new DateTime($dateString);
    return $date->format('d/m/Y');
}
?>

<style>
    /* CSS Variables */
    :root {
        --primary-color: #3f51b5;
        --primary-hover: #303f9f;
        --secondary-color: #f44336;
        --accent-color: #ff4081;
        --success-color: #4CAF50;
        --warning-color: #ff9800;
        --info-color: #2196F3;
        --light-color: #f5f5f5;
        --dark-color: #333333;
        --gray-color: #757575;
        --border-color: #e0e0e0;
        --card-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        --transition: all 0.3s ease;
    }
    
    /* Article Header */
    .article-header {
        position: relative;
        height: 500px;
        background-color: #000;
        margin-bottom: 2rem;
    }
    
    .article-cover {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0.7;
    }
    
    .article-header-content {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 3rem;
        background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0) 100%);
        color: white;
    }
    
    .article-category {
        display: inline-block;
        padding: 0.35rem 1rem;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 600;
        background-color: var(--accent-color);
        color: white;
        margin-bottom: 1rem;
        text-decoration: none;
        transition: var(--transition);
    }
    
    .article-category:hover {
        background-color: #e91e63;
        color: white;
    }
    
    .article-title {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 1rem;
        line-height: 1.3;
    }
    
    .article-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .article-meta-item {
        display: flex;
        align-items: center;
        margin-right: 1.5rem;
        margin-bottom: 0.5rem;
    }
    
    .article-meta-item i {
        margin-right: 0.5rem;
    }
    
    /* Article Content */
    .article-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 0 15px;
    }
    
    .article-content {
        background-color: white;
        padding: 2.5rem;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
        margin-bottom: 2rem;
    }
    
    .article-body {
        font-size: 1.1rem;
        line-height: 1.8;
        color: #333;
    }
    
    .article-body p {
        margin-bottom: 1.5rem;
    }
    
    .article-body h2 {
        margin-top: 2rem;
        margin-bottom: 1rem;
        font-size: 1.8rem;
        font-weight: 600;
    }
    
    .article-body h3 {
        margin-top: 1.8rem;
        margin-bottom: 1rem;
        font-size: 1.5rem;
        font-weight: 600;
    }
    
    .article-body img {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
        margin: 1.5rem 0;
    }
    
    .article-body a {
        color: var(--primary-color);
        text-decoration: none;
        border-bottom: 1px solid rgba(63, 81, 181, 0.2);
        transition: var(--transition);
    }
    
    .article-body a:hover {
        border-color: var(--primary-color);
    }
    
    .article-body ul, .article-body ol {
        margin-bottom: 1.5rem;
        padding-left: 1.5rem;
    }
    
    .article-body li {
        margin-bottom: 0.5rem;
    }
    
    .article-body blockquote {
        border-left: 4px solid var(--primary-color);
        padding-left: 1.5rem;
        margin-left: 0;
        margin-bottom: 1.5rem;
        font-style: italic;
        color: var(--gray-color);
    }
    
    /* Tags */
    .article-tags {
        margin-top: 2rem;
    }
    
    .tag {
        display: inline-block;
        padding: 0.35rem 0.75rem;
        border-radius: 50px;
        font-size: 0.8rem;
        font-weight: 500;
        background-color: var(--light-color);
        color: var(--gray-color);
        margin-right: 0.5rem;
        margin-bottom: 0.5rem;
        text-decoration: none;
        transition: var(--transition);
    }
    
    .tag:hover {
        background-color: var(--primary-color);
        color: white;
    }
    
    /* Author */
    .article-author-box {
        background-color: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
    }
    
    .author-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 1.5rem;
    }
    
    .author-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .author-info {
        flex: 1;
    }
    
    .author-name {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    .author-bio {
        color: var(--gray-color);
        font-size: 0.95rem;
        line-height: 1.6;
    }
    
    /* Share */
    .article-share {
        background-color: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
        margin-bottom: 2rem;
        text-align: center;
    }
    
    .share-title {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 1rem;
    }
    
    .share-buttons {
        display: flex;
        justify-content: center;
        gap: 1rem;
    }
    
    .share-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        color: white;
        font-size: 1.2rem;
        transition: var(--transition);
    }
    
    .share-facebook {
        background-color: #3b5998;
    }
    
    .share-twitter {
        background-color: #1da1f2;
    }
    
    .share-linkedin {
        background-color: #0077b5;
    }
    
    .share-button:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
    }
    
    /* Related Posts */
    .related-articles {
        margin-bottom: 3rem;
    }
    
    .section-title {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 1.5rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid var(--light-color);
    }
    
    .related-article {
        background-color: white;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: var(--card-shadow);
        height: 100%;
        transition: var(--transition);
    }
    
    .related-article:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }
    
    .related-article-img {
        height: 180px;
        overflow: hidden;
    }
    
    .related-article-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .related-article:hover .related-article-img img {
        transform: scale(1.05);
    }
    
    .related-article-content {
        padding: 1.25rem;
    }
    
    .related-article-category {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 0.5rem;
    }
    
    .related-article-title {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.75rem;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        overflow: hidden;
    }
    
    .related-article-title a {
        color: var(--dark-color);
        text-decoration: none;
        transition: var(--transition);
    }
    
    .related-article-title a:hover {
        color: var(--primary-color);
    }
    
    .related-article-date {
        font-size: 0.8rem;
        color: var(--gray-color);
        display: flex;
        align-items: center;
    }
    
    .related-article-date i {
        margin-right: 0.25rem;
    }
    
    /* Sidebar */
    .sidebar-widget {
        background-color: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
        margin-bottom: 2rem;
    }
    
    .widget-title {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 1.25rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid var(--light-color);
    }
    
    .popular-post {
        display: flex;
        margin-bottom: 1.25rem;
    }
    
    .popular-post:last-child {
        margin-bottom: 0;
    }
    
    .popular-post-img {
        width: 70px;
        height: 70px;
        border-radius: 5px;
        overflow: hidden;
        margin-right: 1rem;
    }
    
    .popular-post-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .popular-post-content {
        flex: 1;
    }
    
    .popular-post-title {
        font-size: 0.95rem;
        font-weight: 600;
        margin-bottom: 0.35rem;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        overflow: hidden;
    }
    
    .popular-post-title a {
        color: var(--dark-color);
        text-decoration: none;
        transition: var(--transition);
    }
    
    .popular-post-title a:hover {
        color: var(--primary-color);
    }
    
    .popular-post-date {
        font-size: 0.75rem;
        color: var(--gray-color);
        display: flex;
        align-items: center;
    }
    
    .popular-post-date i {
        margin-right: 0.25rem;
        font-size: 0.85rem;
    }
    
    .category-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .category-list li {
        margin-bottom: 0.75rem;
        border-bottom: 1px solid var(--light-color);
        padding-bottom: 0.75rem;
    }
    
    .category-list li:last-child {
        margin-bottom: 0;
        border-bottom: none;
        padding-bottom: 0;
    }
    
    .category-list a {
        display: flex;
        justify-content: space-between;
        color: var(--dark-color);
        text-decoration: none;
        transition: var(--transition);
    }
    
    .category-list a:hover {
        color: var(--primary-color);
    }
    
    .category-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 25px;
        height: 25px;
        background-color: var(--light-color);
        border-radius: 50%;
        font-size: 0.75rem;
        font-weight: 600;
        transition: var(--transition);
    }
    
    .category-list a:hover .category-count {
        background-color: var(--primary-color);
        color: white;
    }
    
    /* Responsive */
    @media (max-width: 991.98px) {
        .article-header {
            height: 400px;
        }
        
        .article-title {
            font-size: 2rem;
        }
        
        .article-content {
            padding: 2rem;
        }
        
        .article-author-box {
            flex-direction: column;
            text-align: center;
        }
        
        .author-avatar {
            margin-right: 0;
            margin-bottom: 1rem;
        }
    }
    
    @media (max-width: 767.98px) {
        .article-header {
            height: 300px;
        }
        
        .article-header-content {
            padding: 2rem 1.5rem;
        }
        
        .article-title {
            font-size: 1.75rem;
        }
        
        .article-meta {
            flex-wrap: wrap;
        }
        
        .article-content {
            padding: 1.5rem;
        }
        
        .article-body {
            font-size: 1rem;
        }
    }
</style>

<main>
    <!-- Article Header -->
    <header class="article-header">
        <img src="<?php echo htmlspecialchars($article['featured_image']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" class="article-cover">
        <div class="article-header-content container">
            <a href="/views/user/pages/articles.php?category=<?php echo $article['category_id']; ?>" class="article-category">
                <?php echo htmlspecialchars($article['category_name']); ?>
            </a>
            <h1 class="article-title"><?php echo htmlspecialchars($article['title']); ?></h1>
            <div class="article-meta">
                <div class="article-meta-item">
                    <i class="bx bx-calendar"></i>
                    <?php echo date('d/m/Y', strtotime($article['published_at'])); ?>
                </div>
                <div class="article-meta-item">
                    <i class="bx bx-time"></i>
                    <?php echo getReadingTime($article['content']); ?> phút đọc
                </div>
                <div class="article-meta-item">
                    <i class="bx bx-user"></i>
                    <?php echo htmlspecialchars($article['author_name']); ?>
                </div>
                <div class="article-meta-item">
                    <i class="bx bx-show"></i>
                    <?php echo number_format($article['views']); ?> lượt xem
                </div>
            </div>
        </div>
    </header>
    
    <div class="container">
        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- Article Content -->
                <div class="article-content">
                    <?php if (!empty($article['summary'])): ?>
                        <div class="article-summary">
                            <p class="lead"><?php echo htmlspecialchars($article['summary']); ?></p>
                            <hr>
                        </div>
                    <?php endif; ?>
                    
                    <div class="article-body">
                        <?php echo $article['content']; ?>
                    </div>
                    
                    <?php 
                    // Hiển thị tags nếu có
                    if (isset($article['tags']) && !empty($article['tags'])): 
                        $tags = json_decode($article['tags'], true);
                        if (is_array($tags) && count($tags) > 0):
                    ?>
                    <div class="article-tags">
                        <?php foreach ($tags as $tag): ?>
                            <a href="/views/user/pages/articles.php?tag=<?php echo urlencode($tag); ?>" class="tag">
                                #<?php echo htmlspecialchars($tag); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php 
                        endif;
                    endif; 
                    ?>
                </div>
                
                <!-- Author Box -->
                <div class="article-author-box">
                    <div class="author-avatar">
                        <?php if (!empty($article['author_avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($article['author_avatar']); ?>" alt="<?php echo htmlspecialchars($article['author_name']); ?>">
                        <?php else: ?>
                            <img src="/assets/img/avatar-default.png" alt="<?php echo htmlspecialchars($article['author_name']); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="author-info">
                        <h3 class="author-name"><?php echo htmlspecialchars($article['author_name']); ?></h3>
                        <div class="author-bio">
                            <p>Tác giả của bài viết.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Social Share -->
                <div class="article-share">
                    <h3 class="share-title">Chia sẻ bài viết</h3>
                    <div class="share-buttons">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank" class="share-button share-facebook">
                            <i class="bx bxl-facebook"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($article['title']); ?>" target="_blank" class="share-button share-twitter">
                            <i class="bx bxl-twitter"></i>
                        </a>
                        <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&title=<?php echo urlencode($article['title']); ?>" target="_blank" class="share-button share-linkedin">
                            <i class="bx bxl-linkedin"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Related Articles -->
                <?php if (!empty($relatedArticles)): ?>
                <div class="related-articles">
                    <h3 class="section-title">Bài viết liên quan</h3>
                    <div class="row">
                        <?php foreach ($relatedArticles as $related): ?>
                        <div class="col-md-4 mb-4">
                            <article class="related-article">
                                <div class="related-article-img">
                                    <img src="<?php echo htmlspecialchars($related['featured_image']); ?>" alt="<?php echo htmlspecialchars($related['title']); ?>">
                                </div>
                                <div class="related-article-content">
                                    <div class="related-article-category"><?php echo htmlspecialchars($related['category_name']); ?></div>
                                    <h3 class="related-article-title">
                                        <a href="/views/user/pages/article-detail.php?slug=<?php echo htmlspecialchars($related['slug']); ?>">
                                            <?php echo htmlspecialchars($related['title']); ?>
                                        </a>
                                    </h3>
                                    <div class="related-article-date">
                                        <i class="bx bx-calendar"></i> <?php echo date('d/m/Y', strtotime($related['published_at'])); ?>
                                    </div>
                                </div>
                            </article>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Popular Posts Widget -->
                <div class="sidebar-widget">
                    <h3 class="widget-title">Bài viết phổ biến</h3>
                    <?php if (!empty($popularArticles)): ?>
                        <?php foreach ($popularArticles as $popular): ?>
                        <div class="popular-post">
                            <div class="popular-post-img">
                                <img src="<?php echo htmlspecialchars($popular['featured_image']); ?>" alt="<?php echo htmlspecialchars($popular['title']); ?>">
                            </div>
                            <div class="popular-post-content">
                                <h4 class="popular-post-title">
                                    <a href="/views/user/pages/article-detail.php?slug=<?php echo htmlspecialchars($popular['slug']); ?>">
                                        <?php echo htmlspecialchars($popular['title']); ?>
                                    </a>
                                </h4>
                                <div class="popular-post-date">
                                    <i class="bx bx-calendar"></i> <?php echo date('d/m/Y', strtotime($popular['published_at'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Không có bài viết nào.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Categories Widget -->
                <div class="sidebar-widget">
                    <h3 class="widget-title">Danh mục</h3>
                    <?php if (!empty($popularCategories)): ?>
                    <ul class="category-list">
                        <?php foreach ($popularCategories as $category): ?>
                        <li>
                            <a href="/views/user/pages/articles.php?category=<?php echo $category['category_id']; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                                <span class="category-count"><?php echo $category['article_count']; ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                        <p>Không có danh mục nào.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Newsletter Widget -->
                <div class="sidebar-widget">
                    <h3 class="widget-title">Đăng ký nhận tin</h3>
                    <p>Nhận thông báo về các bài viết mới nhất và khuyến mãi đặc biệt.</p>
                    <form action="/views/user/actions/subscribe.php" method="POST">
                        <div class="mb-3">
                            <input type="email" name="email" class="form-control" placeholder="Email của bạn" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Đăng ký</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý các hình ảnh trong nội dung bài viết
    const articleImages = document.querySelectorAll('.article-body img');
    articleImages.forEach(img => {
        img.addEventListener('click', function() {
            const modal = document.createElement('div');
            modal.style.position = 'fixed';
            modal.style.top = '0';
            modal.style.left = '0';
            modal.style.width = '100%';
            modal.style.height = '100%';
            modal.style.backgroundColor = 'rgba(0, 0, 0, 0.9)';
            modal.style.display = 'flex';
            modal.style.alignItems = 'center';
            modal.style.justifyContent = 'center';
            modal.style.zIndex = '9999';
            modal.style.cursor = 'pointer';
            
            const modalImg = document.createElement('img');
            modalImg.src = this.src;
            modalImg.style.maxWidth = '90%';
            modalImg.style.maxHeight = '90%';
            modalImg.style.objectFit = 'contain';
            
            modal.appendChild(modalImg);
            document.body.appendChild(modal);
            
            modal.addEventListener('click', function() {
                modal.remove();
            });
        });
        
        // Thêm cursor pointer để biết là có thể click
        img.style.cursor = 'pointer';
    });
    
    // Xử lý các liên kết ngoài trong nội dung
    const externalLinks = document.querySelectorAll('.article-body a[href^="http"]');
    externalLinks.forEach(link => {
        // Thêm rel nofollow và target blank
        link.setAttribute('rel', 'nofollow');
        link.setAttribute('target', '_blank');
    });
});
</script> 