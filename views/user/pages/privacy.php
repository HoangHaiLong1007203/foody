<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Thiết lập tiêu đề trang
$pageTitle = "Chính sách bảo mật - WebSaler";

// Load header
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/header.php';

// Load navbar
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/navbar.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="card shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h2 fw-bold mb-4 text-center">Chính sách bảo mật</h1>
                        <p class="text-muted text-center mb-5">Cập nhật lần cuối: <?php echo date('d/m/Y'); ?></p>
                        
                        <div class="privacy-content">
                            <h2 class="h4 fw-bold">1. Giới thiệu</h2>
                            <p>WebSaler ("chúng tôi", "của chúng tôi") cam kết bảo vệ quyền riêng tư của bạn. Chính sách bảo mật này giải thích cách chúng tôi thu thập, sử dụng, tiết lộ, lưu trữ và bảo vệ thông tin cá nhân của bạn khi bạn sử dụng trang web và dịch vụ của chúng tôi.</p>
                            
                            <h2 class="h4 fw-bold mt-4">2. Thông tin chúng tôi thu thập</h2>
                            <p>Chúng tôi có thể thu thập các loại thông tin sau đây từ bạn:</p>
                            <ul>
                                <li><strong>Thông tin cá nhân:</strong> Tên, địa chỉ email, số điện thoại, địa chỉ, ngày sinh, giới tính.</li>
                                <li><strong>Thông tin tài khoản:</strong> Tên đăng nhập, mật khẩu, lịch sử đăng nhập.</li>
                                <li><strong>Thông tin giao dịch:</strong> Chi tiết về sản phẩm bạn mua, địa chỉ giao hàng, thông tin thanh toán.</li>
                                <li><strong>Thông tin kỹ thuật:</strong> Địa chỉ IP, loại trình duyệt, thời gian truy cập, thông tin thiết bị.</li>
                            </ul>
                            
                            <h2 class="h4 fw-bold mt-4">3. Cách chúng tôi sử dụng thông tin của bạn</h2>
                            <p>Chúng tôi sử dụng thông tin của bạn cho các mục đích sau:</p>
                            <ul>
                                <li>Cung cấp, duy trì và cải thiện dịch vụ của chúng tôi.</li>
                                <li>Xử lý và hoàn thành đơn đặt hàng của bạn.</li>
                                <li>Gửi thông báo về tài khoản của bạn, đơn hàng hoặc các giao dịch.</li>
                                <li>Gửi thông tin tiếp thị và quảng cáo nếu bạn đã đồng ý nhận.</li>
                                <li>Phân tích xu hướng sử dụng để cải thiện trải nghiệm người dùng.</li>
                                <li>Phát hiện, ngăn chặn và giải quyết các hoạt động gian lận hoặc bất hợp pháp.</li>
                            </ul>
                            
                            <h2 class="h4 fw-bold mt-4">4. Chia sẻ thông tin</h2>
                            <p>Chúng tôi có thể chia sẻ thông tin của bạn với:</p>
                            <ul>
                                <li><strong>Đối tác dịch vụ:</strong> Các công ty cung cấp dịch vụ cho chúng tôi như xử lý thanh toán, giao hàng, phân tích dữ liệu, hỗ trợ khách hàng.</li>
                                <li><strong>Đối tác kinh doanh:</strong> Khi cần thiết để cung cấp sản phẩm hoặc dịch vụ bạn yêu cầu.</li>
                                <li><strong>Cơ quan pháp luật:</strong> Khi chúng tôi tin rằng việc tiết lộ là cần thiết để tuân thủ luật pháp, quy định, hoặc quy trình pháp lý.</li>
                            </ul>
                            <p>Chúng tôi không bán thông tin cá nhân của bạn cho bên thứ ba.</p>
                            
                            <h2 class="h4 fw-bold mt-4">5. Bảo mật dữ liệu</h2>
                            <p>Chúng tôi thực hiện các biện pháp bảo mật hợp lý để bảo vệ thông tin của bạn khỏi bị mất mát, truy cập, sử dụng, sửa đổi hoặc tiết lộ trái phép. Tuy nhiên, không có phương thức truyền qua internet hoặc phương pháp lưu trữ điện tử nào là an toàn 100%.</p>
                            
                            <h2 class="h4 fw-bold mt-4">6. Cookie và công nghệ theo dõi</h2>
                            <p>Chúng tôi sử dụng cookie và các công nghệ theo dõi tương tự để thu thập và lưu trữ thông tin khi bạn truy cập trang web của chúng tôi. Điều này giúp chúng tôi cải thiện trải nghiệm của bạn, ghi nhớ tùy chọn của bạn và cung cấp nội dung và quảng cáo phù hợp.</p>
                            <p>Bạn có thể kiểm soát cookie thông qua cài đặt trình duyệt của mình. Tuy nhiên, việc tắt cookie có thể ảnh hưởng đến chức năng của trang web.</p>
                            
                            <h2 class="h4 fw-bold mt-4">7. Quyền của bạn</h2>
                            <p>Tùy thuộc vào luật pháp áp dụng, bạn có thể có quyền:</p>
                            <ul>
                                <li>Truy cập thông tin cá nhân của bạn</li>
                                <li>Chỉnh sửa thông tin không chính xác</li>
                                <li>Xóa thông tin cá nhân của bạn</li>
                                <li>Hạn chế hoặc phản đối việc xử lý</li>
                                <li>Nhận bản sao thông tin của bạn</li>
                                <li>Rút lại sự đồng ý của bạn khi xử lý dựa trên sự đồng ý</li>
                            </ul>
                            
                            <h2 class="h4 fw-bold mt-4">8. Thay đổi chính sách bảo mật</h2>
                            <p>Chúng tôi có thể cập nhật Chính sách Bảo mật này tùy từng thời điểm. Chúng tôi sẽ thông báo về bất kỳ thay đổi quan trọng nào bằng cách đăng thông báo trên trang web của chúng tôi hoặc gửi email thông báo cho bạn.</p>
                            
                            <h2 class="h4 fw-bold mt-4">9. Liên hệ</h2>
                            <p>Nếu bạn có bất kỳ câu hỏi nào về Chính sách Bảo mật này hoặc cách chúng tôi xử lý dữ liệu cá nhân của bạn, vui lòng liên hệ với chúng tôi qua:</p>
                            <p>Email: <a href="mailto:privacy@websaler.com">privacy@websaler.com</a><br>
                            Điện thoại: 0987 654 321<br>
                            Địa chỉ: 123 Đường ABC, Quận XYZ, TP Hồ Chí Minh</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/footer.php'; ?> 