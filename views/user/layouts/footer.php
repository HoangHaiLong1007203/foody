</div>
        <!-- End of main content -->
        
        <!-- Footer -->
        <footer class="footer">
            <!-- Newsletter -->
            <section class="newsletter-section py-5 bg-primary text-white">
                <div class="container">
                    <div class="row align-items-center" data-aos="fade-up">
                        <div class="col-lg-6 mb-4 mb-lg-0">
                            <h3 class="h4 fw-bold mb-2">Đăng ký nhận tin</h3>
                            <p class="mb-0">Nhận thông tin khuyến mãi và sản phẩm mới nhất từ WebSaler</p>
                        </div>
                        <div class="col-lg-6">
                            <form id="newsletterForm" action="/api/newsletter.php" method="post" class="newsletter-form">
                                <div class="input-group">
                                    <input type="email" class="form-control" placeholder="Nhập email của bạn" required name="email">
                                    <button class="btn btn-light" type="submit">
                                        <i class="bx bx-paper-plane me-1"></i> Đăng ký
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Main Footer -->
            <div class="main-footer bg-white py-5">
                <div class="container">
                    <div class="row g-4">
                        <div class="col-md-6 col-lg-3 mb-4 mb-lg-0" data-aos="fade-up" data-aos-delay="100">
                            <a href="/" class="footer-logo d-block mb-4">
                                <img src="/assets/img/logo.png" alt="WebSaler Logo" height="40">
                                <span class="ms-2 h4 fw-bold text-primary">Web<span class="text-dark">Saler</span></span>
                            </a>
                            <p class="text-muted">WebSaler - Nền tảng mua sắm trực tuyến hàng đầu với đa dạng sản phẩm và dịch vụ chất lượng cao, mang đến trải nghiệm mua sắm tốt nhất cho bạn.</p>
                            <div class="social-links mt-3">
                                <a href="#" class="social-link" aria-label="Facebook">
                                    <i class="bx bxl-facebook"></i>
                                </a>
                                <a href="#" class="social-link" aria-label="Instagram">
                                    <i class="bx bxl-instagram"></i>
                                </a>
                                <a href="#" class="social-link" aria-label="Youtube">
                                    <i class="bx bxl-youtube"></i>
                                </a>
                                <a href="#" class="social-link" aria-label="Twitter">
                                    <i class="bx bxl-twitter"></i>
                                </a>
                                <a href="#" class="social-link" aria-label="TikTok">
                                    <i class="bx bxl-tiktok"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-3 mb-4 mb-lg-0" data-aos="fade-up" data-aos-delay="200">
                            <h5 class="footer-heading">Liên kết nhanh</h5>
                            <ul class="footer-links">
                                <li><a href="/about.php">Về chúng tôi</a></li>
                                <li><a href="/blog">Blog</a></li>
                                <li><a href="/contact.php">Liên hệ</a></li>
                                <li><a href="/faq.php">Câu hỏi thường gặp</a></li>
                                <li><a href="/privacy-policy.php">Chính sách bảo mật</a></li>
                                <li><a href="/terms-conditions.php">Điều khoản dịch vụ</a></li>
                            </ul>
                        </div>
                        
                        <div class="col-md-6 col-lg-3 mb-4 mb-lg-0" data-aos="fade-up" data-aos-delay="300">
                            <h5 class="footer-heading">Danh mục sản phẩm</h5>
                            <ul class="footer-links">
                                <?php
                                if (isset($pdo) && $pdo) {
                                    try {
                                        $stmt = $pdo->prepare("
                                            SELECT name, slug
                                            FROM Categories
                                            WHERE status = 'active' 
                                            AND deleted_at IS NULL
                                            AND parent_id IS NULL
                                            ORDER BY position ASC
                                            LIMIT 6
                                        ");
                                        $stmt->execute();
                                        $footerCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        
                                        foreach ($footerCategories as $category) {
                                            echo '<li><a href="/category.php?slug=' . htmlspecialchars($category['slug']) . '">' . htmlspecialchars($category['name']) . '</a></li>';
                                        }
                                    } catch (Exception $e) {
                                        // Silent fail
                                    }
                                }
                                ?>
                            </ul>
                        </div>
                        
                        <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="400">
                            <h5 class="footer-heading">Thông tin liên hệ</h5>
                            <ul class="footer-links footer-contact">
                                <li>
                                    <i class="bx bx-map"></i>
                                    <span>Địa chỉ: 123 Đường ABC, Quận XYZ, TP Hồ Chí Minh</span>
                                </li>
                                <li>
                                    <i class="bx bx-phone"></i>
                                    <span>Điện thoại: <a href="tel:0987654321">0987 654 321</a></span>
                                </li>
                                <li>
                                    <i class="bx bx-envelope"></i>
                                    <span>Email: <a href="mailto:contact@websaler.com">contact@websaler.com</a></span>
                                </li>
                                <li>
                                    <i class="bx bx-time"></i>
                                    <span>Giờ làm việc: 8:00 - 20:00, Thứ 2 - Chủ nhật</span>
                                </li>
                            </ul>
                            
                            <div class="payment-methods mt-4">
                                <h6 class="fs-7 text-muted mb-2">Chấp nhận thanh toán</h6>
                                <div class="payment-icons">
                                    <img src="/assets/img/payments/visa.svg" alt="Visa" height="30" class="me-2 mb-2">
                                    <img src="/assets/img/payments/mastercard.svg" alt="Mastercard" height="30" class="me-2 mb-2">
                                    <img src="/assets/img/payments/momo.svg" alt="MoMo" height="30" class="me-2 mb-2">
                                    <img src="/assets/img/payments/zalopay.svg" alt="ZaloPay" height="30" class="me-2 mb-2">
                                    <img src="/assets/img/payments/vnpay.svg" alt="VNPay" height="30" class="me-2 mb-2">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer Bottom -->
            <div class="footer-bottom py-3 bg-light">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-md-6 text-center text-md-start mb-2 mb-md-0">
                            <p class="mb-0">&copy; <?php echo date('Y'); ?> WebSaler. Tất cả quyền được bảo lưu.</p>
                        </div>
                        <div class="col-md-6 text-center text-md-end">
                            <div class="app-badges">
                                <a href="#" class="app-badge me-2">
                                    <img src="/assets/img/app-store.png" alt="App Store" height="32">
                                </a>
                                <a href="#" class="app-badge">
                                    <img src="/assets/img/google-play.png" alt="Google Play" height="32">
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
        
        <!-- Back to top button -->
        <a href="#" id="back-to-top" class="back-to-top">
            <i class="bx bx-chevron-up"></i>
        </a>
        
        <!-- Floating Action Buttons -->
        <div class="floating-buttons">
            <a href="https://m.me/websaler" target="_blank" class="floating-btn fb-messenger" aria-label="Messenger">
                <i class="bx bxl-messenger"></i>
            </a>
            <a href="https://zalo.me/0987654321" target="_blank" class="floating-btn zalo" aria-label="Zalo">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12.49 10.2722H14.22C14.3867 10.2722 14.52 10.1389 14.52 9.9722V9.7722C14.52 9.6056 14.3867 9.4722 14.22 9.4722H12.79V8.5056C12.79 8.3389 12.6567 8.2056 12.49 8.2056H12.29C12.1233 8.2056 11.99 8.3389 11.99 8.5056V9.4722H10.31C10.1433 9.4722 10.01 9.6056 10.01 9.7722V9.9722C10.01 10.1389 10.1433 10.2722 10.31 10.2722H11.99V11.6056C11.99 11.7722 12.1233 11.9056 12.29 11.9056H12.49C12.6567 11.9056 12.79 11.7722 12.79 11.6056V10.2722ZM9.25 11.4722H9.05C8.88333 11.4722 8.75 11.6056 8.75 11.7722V12.9056C8.75 13.0722 8.88333 13.2056 9.05 13.2056H9.25C9.41667 13.2056 9.55 13.0722 9.55 12.9056V11.7722C9.55 11.6056 9.41667 11.4722 9.25 11.4722ZM16.51 11.4722H16.31C16.1433 11.4722 16.01 11.6056 16.01 11.7722V12.9056C16.01 13.0722 16.1433 13.2056 16.31 13.2056H16.51C16.6767 13.2056 16.81 13.0722 16.81 12.9056V11.7722C16.81 11.6056 16.6767 11.4722 16.51 11.4722ZM13.84 13.4722H12.16C11.9933 13.4722 11.86 13.6056 11.86 13.7722V13.9722C11.86 14.1389 11.9933 14.2722 12.16 14.2722H13.84C14.0067 14.2722 14.14 14.1389 14.14 13.9722V13.7722C14.14 13.6056 14.0067 13.4722 13.84 13.4722ZM12 2C6.48 2 2 6.48 2 12C2 17.52 6.48 22 12 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 12 2ZM12 16.2722C7.66667 16.2722 4.75 13.9722 4.75 10.9722C4.75 7.9722 7.66667 5.6722 12 5.6722C16.3333 5.6722 19.25 7.9722 19.25 10.9722C19.25 13.9722 16.3333 16.2722 12 16.2722Z"/>
                </svg>
            </a>
            <a href="tel:0987654321" class="floating-btn phone" aria-label="Gọi điện">
                <i class="bx bx-phone"></i>
            </a>
        </div>

        <!-- Cookie Consent cải tiến -->
        <div class="cookie-consent" id="cookieConsent">
            <div class="cookie-container">
                <div class="cookie-content">
                    <div class="cookie-icon">
                        <i class="bx bx-cookie"></i>
                    </div>
                    <div class="cookie-text">
                        <h5>Cookie & Quyền riêng tư</h5>
                        <p>Website này sử dụng cookie để đảm bảo bạn có trải nghiệm tốt nhất. Bằng cách tiếp tục sử dụng trang web này, bạn đồng ý với <a href="/privacy-policy.php">chính sách bảo mật</a> của chúng tôi.</p>
                    </div>
                    <div class="cookie-buttons">
                        <button class="btn btn-outline-light" id="cookieReject">Từ chối</button>
                        <button class="btn btn-light" id="cookieAccept">Chấp nhận</button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick view modal -->
        <div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Xem nhanh sản phẩm</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="quickViewContent">
                            <div class="text-center py-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Đang tải...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End of main wrapper -->

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.js"></script>
    
    <!-- AOS JS -->
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    
    <!-- Custom JS -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize AOS
            AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true,
                mirror: false
            });
            
            // Tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });
            
            // Preloader
            setTimeout(function() {
                const preloader = document.querySelector('.preloader');
                if (preloader) {
                    preloader.classList.add('fade-out');
                    setTimeout(function() {
                        preloader.style.display = 'none';
                    }, 500);
                }
            }, 800);
            
            // Back to top button
            const backToTopButton = document.getElementById('back-to-top');
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    backToTopButton.classList.add('show');
                } else {
                    backToTopButton.classList.remove('show');
                }
            });
            
            backToTopButton.addEventListener('click', function(e) {
                e.preventDefault();
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
            
            // Cookie consent - Sửa lỗi
            const cookieConsent = document.getElementById('cookieConsent');
            const cookieAccept = document.getElementById('cookieAccept');
            const cookieReject = document.getElementById('cookieReject');
            
            console.log('Cookie consent elements:', { cookieConsent, cookieAccept, cookieReject });
            
            // Kiểm tra xem người dùng đã chọn chưa
            if (!localStorage.getItem('cookieConsent')) {
                setTimeout(function() {
                    if (cookieConsent) {
                        cookieConsent.classList.add('show');
                        console.log('Cookie consent shown');
                    }
                }, 1500);
            } else {
                console.log('Cookie consent already set:', localStorage.getItem('cookieConsent'));
            }
            
            if (cookieAccept) {
                cookieAccept.addEventListener('click', function() {
                    console.log('Cookie accept clicked');
                    localStorage.setItem('cookieConsent', 'accepted');
                    
                    if (cookieConsent) {
                        cookieConsent.classList.remove('show');
                        // Đảm bảo cookie consent thực sự biến mất
                        cookieConsent.style.bottom = '-100%';
                        console.log('Cookie consent hidden');
                    }
                    
                    // Hiệu ứng khi đồng ý
                    setTimeout(function() {
                        Swal.fire({
                            title: 'Cảm ơn bạn!',
                            text: 'Chúng tôi đã lưu cài đặt cookie của bạn.',
                            icon: 'success',
                            toast: true,
                            position: 'bottom-end',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    }, 300);
                });
            }
            
            if (cookieReject) {
                cookieReject.addEventListener('click', function() {
                    console.log('Cookie reject clicked');
                    localStorage.setItem('cookieConsent', 'rejected');
                    
                    if (cookieConsent) {
                        cookieConsent.classList.remove('show');
                        // Đảm bảo cookie consent thực sự biến mất
                        cookieConsent.style.bottom = '-100%';
                        console.log('Cookie consent hidden');
                    }
                });
            }
            
            // Newsletter form submission
            const newsletterForm = document.getElementById('newsletterForm');
            if (newsletterForm) {
                newsletterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    fetch(this.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Thành công!',
                                text: 'Cảm ơn bạn đã đăng ký nhận bản tin từ chúng tôi.',
                                icon: 'success',
                                timer: 3000,
                                timerProgressBar: true,
                                showConfirmButton: false
                            });
                            newsletterForm.reset();
                        } else {
                            Swal.fire({
                                title: 'Lỗi!',
                                text: data.message || 'Có lỗi xảy ra, vui lòng thử lại sau.',
                                icon: 'error',
                                confirmButtonText: 'Đóng'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Lỗi!',
                            text: 'Có lỗi xảy ra, vui lòng thử lại sau.',
                            icon: 'error',
                            confirmButtonText: 'Đóng'
                        });
                    });
                });
            }
            
            // Header scroll effect
            const mainHeader = document.querySelector('.main-header');
            if (mainHeader) {
                window.addEventListener('scroll', function() {
                    if (window.pageYOffset > 100) {
                        mainHeader.classList.add('header-scrolled');
                    } else {
                        mainHeader.classList.remove('header-scrolled');
                    }
                });
            }
        });
    </script>
    
    <?php if(isset($pageJS)): ?>
    <script src="<?php echo $pageJS; ?>"></script>
    <?php endif; ?>
</body>
</html>