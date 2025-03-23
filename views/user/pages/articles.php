<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    
    // Thiết lập phân trang
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 9; // Số bài viết trên mỗi trang
    $offset = ($page - 1) * $limit;
    
    // Lấy danh mục nếu có filter
    $categoryId = isset($_GET['category']) ? (int)$_GET['category'] : null;
    
    // Lấy từ khóa tìm kiếm nếu có
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    // Xây dựng các điều kiện
    $conditions = ['p.status = "published"'];
    $params = [];
    
    if ($categoryId) {
        $conditions[] = 'p.category_id = ?';
        $params[] = $categoryId;
    }
    
    if (!empty($search)) {
        $conditions[] = '(p.title LIKE ? OR p.summary LIKE ? OR p.content LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
    
    // Lấy tổng số bài viết
    $countQuery = "SELECT COUNT(*) FROM Posts p $whereClause";
    $stmt = $pdo->prepare($countQuery);
    if (!empty($params)) {
        $stmt->execute($params);
    } else {
        $stmt->execute();
    }
    $totalArticles = $stmt->fetchColumn();
    $totalPages = ceil($totalArticles / $limit);
    
    // Lấy danh sách bài viết
    $query = "
        SELECT p.*, pc.name as category_name, u.first_name, u.last_name
        FROM Posts p
        LEFT JOIN Post_Categories pc ON p.category_id = pc.category_id
        LEFT JOIN Users u ON p.user_id = u.user_id
        $whereClause
        ORDER BY p.published_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $stmt = $pdo->prepare($query);
    $allParams = array_merge($params, [$limit, $offset]);
    $stmt->execute($allParams);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy danh mục để hiển thị filter
    $stmt = $pdo->query("
        SELECT pc.*, COUNT(p.post_id) as article_count
        FROM Post_Categories pc
        LEFT JOIN Posts p ON pc.category_id = p.category_id AND p.status = 'published'
        GROUP BY pc.category_id
        HAVING COUNT(p.post_id) > 0
        ORDER BY pc.name
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy bài viết nổi bật
    $stmt = $pdo->query("
        SELECT p.*, pc.name as category_name
        FROM Posts p
        LEFT JOIN Post_Categories pc ON p.category_id = pc.category_id
        WHERE p.status = 'published' AND p.is_featured = 1
        ORDER BY p.published_at DESC
        LIMIT 5
    ");
    $featuredArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}

// Thiết lập tiêu đề trang
$pageTitle = "Bài Viết & Tin Tức - WebSaler";
$pageMetaDescription = "Tin tức, bài viết và hướng dẫn mới nhất từ WebSaler";

// Load header
include_once __DIR__ . '/../layouts/header.php';

// Load navbar
include_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
    /* Biến CSS */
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
    
    /* Banner & Header */
    .articles-banner {
        background-color: var(--primary-color);
        background-image: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover) 100%);
        color: #fff;
        padding: 3rem 0;
        margin-bottom: 3rem;
    }
    
    .articles-banner h1 {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 1rem;
    }
    
    .articles-banner p {
        font-size: 1.1rem;
        opacity: 0.9;
        max-width: 700px;
        margin: 0 auto;
    }
    
    /* Filter & Search */
    .filter-section {
        margin-bottom: 2rem;
    }
    
    .search-form {
        position: relative;
        margin-bottom: 1rem;
    }
    
    .search-form input {
        padding-right: 3rem;
        border-radius: 50px;
        height: 50px;
        padding-left: 1.5rem;
        border: 1px solid var(--border-color);
        transition: var(--transition);
        width: 100%;
    }
    
    .search-form input:focus {
        box-shadow: 0 0 0 3px rgba(63, 81, 181, 0.2);
        border-color: var(--primary-color);
    }
    
    .search-form button {
        position: absolute;
        right: 5px;
        top: 50%;
        transform: translateY(-50%);
        background: var(--primary-color);
        color: white;
        border: none;
        border-radius: 50px;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: var(--transition);
    }
    
    .search-form button:hover {
        background: var(--primary-hover);
    }
    
    .category-filter {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    .category-badge {
        padding: 0.5rem 1rem;
        border-radius: 50px;
        font-size: 0.9rem;
        font-weight: 500;
        background-color: var(--light-color);
        color: var(--dark-color);
        text-decoration: none;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }
    
    .category-badge:hover, .category-badge.active {
        background-color: var(--primary-color);
        color: white;
    }
    
    .category-badge .count {
        margin-left: 0.5rem;
        font-size: 0.75rem;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.1rem 0.5rem;
        border-radius: 10px;
    }
    
    /* Article Cards */
    .article-card {
        border-radius: 10px;
        overflow: hidden;
        box-shadow: var(--card-shadow);
        background-color: white;
        transition: var(--transition);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    
    .article-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }
    
    .article-image {
        height: 200px;
        overflow: hidden;
        position: relative;
    }
    
    .article-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .article-card:hover .article-image img {
        transform: scale(1.05);
    }
    
    .article-category {
        position: absolute;
        top: 15px;
        left: 15px;
        padding: 0.25rem 0.75rem;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        background-color: var(--primary-color);
        color: white;
        z-index: 2;
    }
    
    .article-content {
        padding: 1.5rem;
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    
    .article-date {
        font-size: 0.85rem;
        color: var(--gray-color);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
    }
    
    .article-date i {
        margin-right: 0.25rem;
    }
    
    .article-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 0.75rem;
        line-height: 1.4;
    }
    
    .article-title a {
        color: var(--dark-color);
        text-decoration: none;
        transition: var(--transition);
    }
    
    .article-title a:hover {
        color: var(--primary-color);
    }
    
    .article-summary {
        font-size: 0.95rem;
        color: var(--gray-color);
        margin-bottom: 1.5rem;
        line-height: 1.6;
        flex: 1;
    }
    
    .article-author {
        font-size: 0.85rem;
        color: var(--gray-color);
        display: flex;
        align-items: center;
        margin-top: auto;
    }
    
    .article-author i {
        margin-right: 0.25rem;
        color: var(--primary-color);
    }
    
    /* Featured Article */
    .featured-article {
        position: relative;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 2rem;
        height: 400px;
    }
    
    .featured-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .featured-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 2rem;
        background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0) 100%);
        color: white;
    }
    
    .featured-category {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        background-color: var(--accent-color);
        color: white;
        margin-bottom: 0.75rem;
    }
    
    .featured-title {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 0.75rem;
        line-height: 1.4;
    }
    
    .featured-title a {
        color: white;
        text-decoration: none;
        transition: var(--transition);
    }
    
    .featured-title a:hover {
        color: rgba(255, 255, 255, 0.8);
    }
    
    .featured-meta {
        display: flex;
        align-items: center;
        font-size: 0.85rem;
        opacity: 0.8;
    }
    
    .featured-meta span {
        margin-right: 1rem;
        display: flex;
        align-items: center;
    }
    
    .featured-meta i {
        margin-right: 0.25rem;
    }
    
    /* Paging */
    .pagination {
        display: flex;
        justify-content: center;
        margin: 3rem 0;
    }
    
    .pagination .page-item {
        margin: 0 0.25rem;
    }
    
    .pagination .page-link {
        border-radius: 50%;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--gray-color);
        border: 1px solid var(--border-color);
        transition: var(--transition);
    }
    
    .pagination .page-link:hover {
        background-color: var(--light-color);
        color: var(--primary-color);
    }
    
    .pagination .page-item.active .page-link {
        background-color: var(--primary-color);
        color: white;
        border-color: var(--primary-color);
    }
    
    .pagination .page-item.disabled .page-link {
        opacity: 0.5;
        pointer-events: none;
    }
    
    /* No Results */
    .no-results {
        text-align: center;
        padding: 3rem 0;
    }
    
    .no-results i {
        font-size: 4rem;
        color: var(--gray-color);
        margin-bottom: 1.5rem;
    }
    
    .no-results h3 {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 1rem;
    }
    
    .no-results p {
        font-size: 1rem;
        color: var(--gray-color);
        max-width: 500px;
        margin: 0 auto 1.5rem;
    }
    
    /* Newsletter */
    .newsletter-section {
        background-color: var(--light-color);
        padding: 3rem 0;
        margin: 3rem 0;
    }
    
    .newsletter-card {
        background-color: white;
        border-radius: 10px;
        box-shadow: var(--card-shadow);
        padding: 2rem;
        text-align: center;
    }
    
    .newsletter-card h3 {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 1rem;
    }
    
    .newsletter-card p {
        color: var(--gray-color);
        margin-bottom: 1.5rem;
    }
    
    .newsletter-form {
        display: flex;
        max-width: 500px;
        margin: 0 auto;
    }
    
    .newsletter-form input {
        flex: 1;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border-color);
        border-radius: 50px 0 0 50px;
        font-size: 1rem;
    }
    
    .newsletter-form button {
        background-color: var(--primary-color);
        color: white;
        border: none;
        padding: 0 1.5rem;
        border-radius: 0 50px 50px 0;
        font-weight: 600;
        transition: var(--transition);
    }
    
    .newsletter-form button:hover {
        background-color: var(--primary-hover);
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .articles-banner h1 {
            font-size: 2rem;
        }
        
        .featured-article {
            height: 350px;
        }
        
        .featured-title {
            font-size: 1.5rem;
        }
    }
    
    @media (max-width: 768px) {
        .articles-banner {
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .featured-article {
            height: 300px;
        }
        
        .featured-title {
            font-size: 1.25rem;
        }
        
        .featured-overlay {
            padding: 1.5rem;
        }
        
        .article-image {
            height: 180px;
        }
    }
    
    @media (max-width: 576px) {
        .newsletter-form {
            flex-direction: column;
        }
        
        .newsletter-form input {
            border-radius: 50px;
            margin-bottom: 0.75rem;
        }
        
        .newsletter-form button {
            border-radius: 50px;
            padding: 0.75rem;
        }
    }
</style>

<main>
    <!-- Banner Section -->
    <section class="articles-banner">
        <div class="container text-center">
            <h1>Tin Tức & Bài Viết</h1>
            <p>Cập nhật tin tức mới nhất, bài viết hữu ích và hướng dẫn sử dụng các sản phẩm của chúng tôi</p>
        </div>
    </section>
    
    <!-- Content Section -->
    <section class="container">
        <!-- Filter Section -->
        <div class="row filter-section">
            <div class="col-lg-8 mx-auto">
                <!-- Search Form -->
                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="GET" class="search-form">
                    <input type="text" name="search" class="form-control" placeholder="Tìm kiếm bài viết..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="bx bx-search"></i></button>
                    <?php if ($categoryId): ?>
                        <input type="hidden" name="category" value="<?php echo $categoryId; ?>">
                    <?php endif; ?>
                </form>
                
                <!-- Category Filters -->
                <div class="category-filter">
                    <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) . (empty($search) ? '' : '?search=' . urlencode($search)); ?>" class="category-badge <?php echo !$categoryId ? 'active' : ''; ?>">
                        Tất cả <span class="count"><?php echo $totalArticles; ?></span>
                    </a>
                    
                    <?php foreach ($categories as $category): ?>
                        <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) . '?category=' . $category['category_id'] . (empty($search) ? '' : '&search=' . urlencode($search)); ?>" class="category-badge <?php echo $categoryId == $category['category_id'] ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($category['name']); ?> <span class="count"><?php echo $category['article_count']; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <?php if (!empty($featuredArticles) && $page == 1 && empty($search)): ?>
            <!-- Featured Article Section (Only on first page and no search) -->
            <div class="row">
                <div class="col-12">
                    <div class="featured-article">
                        <img src="<?php echo htmlspecialchars($featuredArticles[0]['featured_image']); ?>" alt="<?php echo htmlspecialchars($featuredArticles[0]['title']); ?>" class="featured-image">
                        <div class="featured-overlay">
                            <div class="featured-category"><?php echo htmlspecialchars($featuredArticles[0]['category_name']); ?></div>
                            <h2 class="featured-title">
                                <a href="/views/user/pages/article-detail.php?slug=<?php echo htmlspecialchars($featuredArticles[0]['slug']); ?>">
                                    <?php echo htmlspecialchars($featuredArticles[0]['title']); ?>
                                </a>
                            </h2>
                            <div class="featured-meta">
                                <span><i class="bx bx-calendar"></i> <?php echo date('d/m/Y', strtotime($featuredArticles[0]['published_at'])); ?></span>
                                <span><i class="bx bx-time"></i> <?php echo ceil(str_word_count($featuredArticles[0]['content']) / 200); ?> phút đọc</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Articles List -->
        <?php if (empty($articles)): ?>
            <div class="no-results">
                <i class="bx bx-search-alt"></i>
                <h3>Không tìm thấy bài viết nào</h3>
                <p>Xin lỗi, chúng tôi không thể tìm thấy bài viết nào phù hợp với tìm kiếm của bạn.</p>
                <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn btn-primary">Xem tất cả bài viết</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($articles as $article): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <article class="article-card">
                            <div class="article-image">
                                <img loading="lazy" src="<?php echo htmlspecialchars($article['featured_image']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
                                <div class="article-category"><?php echo htmlspecialchars($article['category_name']); ?></div>
                            </div>
                            <div class="article-content">
                                <div class="article-date">
                                    <i class="bx bx-calendar"></i> <?php echo date('d/m/Y', strtotime($article['published_at'])); ?>
                                </div>
                                <h3 class="article-title">
                                    <a href="/views/user/pages/article-detail.php?slug=<?php echo htmlspecialchars($article['slug']); ?>">
                                        <?php echo htmlspecialchars($article['title']); ?>
                                    </a>
                                </h3>
                                <div class="article-summary">
                                    <?php echo htmlspecialchars(substr($article['summary'], 0, 150)) . (strlen($article['summary']) > 150 ? '...' : ''); ?>
                                </div>
                                <div class="article-author">
                                    <i class="bx bx-user"></i> <?php echo htmlspecialchars($article['first_name'] . ' ' . $article['last_name']); ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) . '?' . http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" aria-label="Previous">
                                <i class="bx bx-chevron-left"></i>
                            </a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) . '?' . http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) . '?' . http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" aria-label="Next">
                                <i class="bx bx-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    
    <!-- Newsletter Section -->
    <section class="newsletter-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="newsletter-card">
                        <h3>Đăng ký nhận tin tức mới nhất</h3>
                        <p>Đăng ký để nhận thông báo về các bài viết mới, hướng dẫn sử dụng sản phẩm và các ưu đãi đặc biệt.</p>
                        <form action="/views/user/actions/subscribe.php" method="POST" class="newsletter-form">
                            <input type="email" name="email" placeholder="Email của bạn" required>
                            <button type="submit">Đăng ký</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>