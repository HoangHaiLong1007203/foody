<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Thiết lập tiêu đề trang
$pageTitle = "Điều khoản dịch vụ - WebSaler";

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
                        <h1 class="h2 fw-bold mb-4 text-center">Điều khoản dịch vụ</h1>
                        <p class="text-muted text-center mb-5">Cập nhật lần cuối: <?php echo date('d/m/Y'); ?></p>
                        
                        <div class="terms-content">
                            <h2 class="h4 fw-bold">1. Giới thiệu</h2>
                            <p>Chào mừng bạn đến với WebSaler! Các Điều khoản Dịch vụ này ("Điều khoản") quy định việc sử dụng trang web, ứng dụng di động và các dịch vụ trực tuyến của chúng tôi. Bằng cách truy cập hoặc sử dụng dịch vụ của chúng tôi, bạn đồng ý tuân thủ và bị ràng buộc bởi các Điều khoản này.</p>
                            
                            <h2 class="h4 fw-bold mt-4">2. Tài khoản người dùng</h2>
                            <p>Khi bạn tạo tài khoản với chúng tôi, bạn phải cung cấp thông tin chính xác, đầy đủ và cập nhật mọi lúc. Việc không làm như vậy có thể dẫn đến việc chấm dứt tài khoản của bạn.</p>
                            <p>Bạn có trách nhiệm bảo mật mật khẩu của mình và chịu trách nhiệm về mọi hoạt động diễn ra dưới tài khoản của bạn. Nếu bạn phát hiện bất kỳ hành vi trái phép nào trên tài khoản của mình, vui lòng thông báo cho chúng tôi ngay lập tức.</p>
                            
                            <h2 class="h4 fw-bold mt-4">3. Mua hàng và thanh toán</h2>
                            <p>Khi bạn mua sản phẩm từ WebSaler, bạn đồng ý cung cấp thông tin thanh toán hợp lệ và chính xác. Chúng tôi có quyền từ chối hoặc hủy đơn hàng của bạn vì bất kỳ lý do gì, bao gồm cả sự có sẵn của sản phẩm, lỗi giá cả hoặc thông tin thanh toán không hợp lệ.</p>
                            <p>Giá sản phẩm và dịch vụ có thể thay đổi mà không cần thông báo trước. Chúng tôi bảo lưu quyền ngừng cung cấp bất kỳ sản phẩm hoặc dịch vụ nào vào bất kỳ lúc nào.</p>
                            
                            <h2 class="h4 fw-bold mt-4">4. Chính sách hoàn trả</h2>
                            <p>Các sản phẩm mua từ WebSaler có thể được hoàn trả hoặc đổi trong vòng 30 ngày kể từ ngày giao hàng, với điều kiện sản phẩm còn nguyên vẹn và có đầy đủ bao bì, phụ kiện gốc.</p>
                            <p>Chi tiết về quy trình hoàn trả và điều kiện cụ thể có thể được tìm thấy trong Chính sách Hoàn trả của chúng tôi.</p>
                            
                            <h2 class="h4 fw-bold mt-4">5. Quyền sở hữu trí tuệ</h2>
                            <p>Nội dung trên trang web và ứng dụng của chúng tôi, bao gồm văn bản, đồ họa, logo, hình ảnh, âm thanh, video và phần mềm, đều thuộc sở hữu hoặc được cấp phép cho WebSaler và được bảo vệ bởi luật bản quyền và các luật sở hữu trí tuệ khác.</p>
                            <p>Bạn không được sao chép, phân phối, sửa đổi, trưng bày công khai, thực hiện công khai, xuất bản, tải xuống, lưu trữ hoặc truyền bất kỳ nội dung nào từ dịch vụ của chúng tôi, trừ khi được cho phép rõ ràng bởi WebSaler.</p>
                            
                            <h2 class="h4 fw-bold mt-4">6. Giới hạn trách nhiệm</h2>
                            <p>WebSaler sẽ không chịu trách nhiệm về bất kỳ thiệt hại nào phát sinh từ việc sử dụng hoặc không thể sử dụng dịch vụ của chúng tôi, bao gồm nhưng không giới hạn ở thiệt hại trực tiếp, gián tiếp, ngẫu nhiên, hậu quả hoặc trừng phạt.</p>
                            
                            <h2 class="h4 fw-bold mt-4">7. Thay đổi điều khoản</h2>
                            <p>Chúng tôi có thể cập nhật hoặc sửa đổi các Điều khoản này vào bất kỳ lúc nào. Phiên bản mới nhất sẽ được đăng trên trang web của chúng tôi với ngày hiệu lực được cập nhật.</p>
                            <p>Việc tiếp tục sử dụng dịch vụ của chúng tôi sau khi các thay đổi có hiệu lực đồng nghĩa với việc bạn chấp nhận các Điều khoản đã sửa đổi.</p>
                            
                            <h2 class="h4 fw-bold mt-4">8. Liên hệ</h2>
                            <p>Nếu bạn có bất kỳ câu hỏi nào về các Điều khoản này, vui lòng liên hệ với chúng tôi qua:</p>
                            <p>Email: <a href="mailto:convitcon12345678@gmail.com">convitcon12345678@gmail.com</a><br>
                            Điện thoại: 0878836354<br>
                            Địa chỉ: 123 Đường ABC, Quận XYZ, TP Hà Nội</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/user/layouts/footer.php'; ?> 