<?php
class VnPayService {
    private $config;
    
    public function __construct() {
        $paymentConfig = require_once __DIR__ . '/../../config/payment_config.php';
        $this->config = $paymentConfig['vnpay'];
    }
    
    public function createPaymentUrl($orderId, $amount, $orderInfo = 'Thanh toan don hang') {
        $vnp_TmnCode = $this->config['tmn_code'];
        $vnp_HashSecret = $this->config['hash_secret'];
        $vnp_Url = $this->config['api_url'];
        $vnp_Returnurl = $this->config['return_url'];
        $vnp_Locale = $this->config['locale'];
        $vnp_Version = $this->config['version'];
        
        $vnp_TxnRef = $orderId;
        $vnp_OrderInfo = $orderInfo;
        $vnp_OrderType = 'billpayment';
        $vnp_Amount = $amount * 100; // Chuyển sang xu
        $vnp_IpAddr = $_SERVER['REMOTE_ADDR'];
        $vnp_CreateDate = date('YmdHis');
        
        $inputData = array(
            "vnp_Version" => $vnp_Version,
            "vnp_TmnCode" => $vnp_TmnCode,
            "vnp_Amount" => $vnp_Amount,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => $vnp_CreateDate,
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => $vnp_IpAddr,
            "vnp_Locale" => $vnp_Locale,
            "vnp_OrderInfo" => $vnp_OrderInfo,
            "vnp_OrderType" => $vnp_OrderType,
            "vnp_ReturnUrl" => $vnp_Returnurl,
            "vnp_TxnRef" => $vnp_TxnRef,
        );
        
        // Thêm tham số vnp_BankCode nếu muốn mặc định ngân hàng
        if (isset($this->config['default_bank']) && !empty($this->config['default_bank'])) {
            $inputData["vnp_BankCode"] = $this->config['default_bank'];
        }
        
        // Thêm tham số Merchant View cho môi trường sandbox
        if (isset($this->config['is_sandbox']) && $this->config['is_sandbox']) {
            $inputData["vnp_IsMerchantView"] = "1"; // Kích hoạt giao diện merchant view
        }
        
        ksort($inputData);
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashdata .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
            $query .= urlencode($key) . "=" . urlencode($value) . '&';
        }
        
        $vnp_Url = $vnp_Url . "?" . $query;
        
        $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
        $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
        
        return $vnp_Url;
    }
    
    public function verifyReturnData($inputData) {
        $vnp_SecureHash = $inputData['vnp_SecureHash'];
        unset($inputData['vnp_SecureHash']);
        ksort($inputData);
        $i = 0;
        $hashData = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
        }
        $secureHash = hash_hmac('sha512', $hashData, $this->config['hash_secret']);
        return $secureHash === $vnp_SecureHash;
    }
    
    public function processReturnData($inputData) {
        $isValidHash = $this->verifyReturnData($inputData);
        $vnp_ResponseCode = $inputData['vnp_ResponseCode'] ?? '';
        $vnp_TransactionStatus = $inputData['vnp_TransactionStatus'] ?? '';
        
        if ($isValidHash && $vnp_ResponseCode == '00' && $vnp_TransactionStatus == '00') {
            return [
                'success' => true,
                'amount' => ($inputData['vnp_Amount'] ?? 0) / 100,
                'order_code' => $inputData['vnp_TxnRef'] ?? '',
                'transaction_no' => $inputData['vnp_TransactionNo'] ?? '',
                'bank_code' => $inputData['vnp_BankCode'] ?? '',
                'card_type' => $inputData['vnp_CardType'] ?? '',
                'pay_date' => $inputData['vnp_PayDate'] ?? '',
                'message' => 'Thanh toán thành công'
            ];
        } else {
            $message = 'Thanh toán thất bại';
            if (!$isValidHash) {
                $message = 'Dữ liệu không hợp lệ, có thể đã bị chỉnh sửa';
            } else if ($vnp_ResponseCode != '00') {
                switch ($vnp_ResponseCode) {
                    case '01': $message = 'Giao dịch đã tồn tại'; break;
                    case '02': $message = 'Merchant không hợp lệ'; break;
                    case '03': $message = 'Dữ liệu gửi sang không đúng định dạng'; break;
                    case '04': $message = 'Khởi tạo GD không thành công do Website đang bị tạm khóa'; break;
                    case '05': $message = 'Giao dịch không thành công do: Quý khách nhập sai mật khẩu quá số lần quy định'; break;
                    case '06': $message = 'Giao dịch không thành công do Quý khách nhập sai mật khẩu xác thực'; break;
                    case '07': $message = 'Trừ tiền thành công. Giao dịch bị nghi ngờ (liên quan tới lừa đảo, giao dịch bất thường)'; break;
                    case '09': $message = 'Giao dịch không thành công do: Thẻ/Tài khoản của khách hàng chưa đăng ký dịch vụ Internet Banking'; break;
                    case '10': $message = 'Giao dịch không thành công do: Khách hàng xác thực thông tin thẻ/tài khoản không đúng quá 3 lần'; break;
                    case '11': $message = 'Giao dịch không thành công do: Đã hết hạn chờ thanh toán'; break;
                    case '12': $message = 'Giao dịch không thành công do: Thẻ/Tài khoản của khách hàng bị khóa'; break;
                    case '13': $message = 'Giao dịch không thành công do Quý khách nhập sai mật khẩu xác thực'; break;
                    case '24': $message = 'Giao dịch không thành công do: Khách hàng hủy giao dịch'; break;
                    case '51': $message = 'Giao dịch không thành công do: Tài khoản của quý khách không đủ số dư để thực hiện giao dịch'; break;
                    case '65': $message = 'Giao dịch không thành công do: Tài khoản của Quý khách đã vượt quá hạn mức giao dịch trong ngày'; break;
                    case '75': $message = 'Ngân hàng thanh toán đang bảo trì'; break;
                    case '79': $message = 'Giao dịch không thành công do: KH nhập sai mật khẩu thanh toán quá số lần quy định'; break;
                    case '99': $message = 'Các lỗi khác'; break;
                    default: $message = 'Thanh toán thất bại (Mã lỗi: '.$vnp_ResponseCode.')';
                }
            }
            
            return [
                'success' => false,
                'message' => $message,
                'response_code' => $vnp_ResponseCode,
                'order_code' => $inputData['vnp_TxnRef'] ?? '',
                'amount' => ($inputData['vnp_Amount'] ?? 0) / 100,
            ];
        }
    }
    
    // Hàm mới: tạo URL kiểm tra trạng thái giao dịch (dùng cho merchant view)
    public function createTransactionCheckUrl($orderId) {
        if (!isset($this->config['is_sandbox']) || !$this->config['is_sandbox']) {
            return false; // Chỉ sử dụng trong môi trường sandbox
        }
        
        $vnp_TmnCode = $this->config['tmn_code'];
        $vnp_HashSecret = $this->config['hash_secret'];
        $vnp_Url = "https://sandbox.vnpayment.vn/merchantv2/Search.html";
        
        $vnp_TxnRef = $orderId;
        
        $inputData = array(
            "vnp_TmnCode" => $vnp_TmnCode,
            "vnp_TxnRef" => $vnp_TxnRef,
        );
        
        ksort($inputData);
        $hashdata = "";
        $i = 0;
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashdata .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
        }
        
        $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
        $inputData['vnp_SecureHash'] = $vnpSecureHash;
        
        // Build URL query
        $query = http_build_query($inputData);
        return $vnp_Url . "?" . $query;
    }
} 