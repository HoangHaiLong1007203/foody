<?php
class VnPayService {
    private $tmnCode;
    private $hashSecret;
    private $vnpayUrl;
    private $returnUrl;
    
    public function __construct() {
        // Lấy thông tin cấu hình từ file config
        require_once __DIR__ . '/../../config/payment_config.php';
        
        $this->tmnCode = $vnp_TmnCode;
        $this->hashSecret = $vnp_HashSecret;
        $this->vnpayUrl = $vnp_Url;
        $this->returnUrl = $vnp_Returnurl;
    }
    
    /**
     * Tạo URL thanh toán VNPAY
     * 
     * @param string $orderCode Mã đơn hàng
     * @param float $amount Số tiền thanh toán (VND)
     * @param string $orderInfo Thông tin đơn hàng
     * @return string URL thanh toán
     */
    public function createPaymentUrl($orderCode, $amount, $orderInfo) {
        $vnp_TxnRef = $orderCode; // Mã đơn hàng
        $vnp_OrderInfo = $orderInfo; // Thông tin đơn hàng
        $vnp_Amount = $amount * 100; // VNPAY tính tiền theo đơn vị xu (1 VND = 100 xu)
        
        $inputData = array(
            "vnp_Version" => "2.1.0",
            "vnp_TmnCode" => $this->tmnCode,
            "vnp_Amount" => $vnp_Amount,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => date('YmdHis'),
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => $this->getClientIp(),
            "vnp_Locale" => "vn",
            "vnp_OrderInfo" => $vnp_OrderInfo,
            "vnp_OrderType" => "billpayment",
            "vnp_ReturnUrl" => $this->returnUrl,
            "vnp_TxnRef" => $vnp_TxnRef
        );
        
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
        
        $vnp_Url = $this->vnpayUrl . "?" . $query;
        
        if (isset($this->hashSecret)) {
            $vnpSecureHash = hash_hmac('sha512', $hashdata, $this->hashSecret);
            $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
        }
        
        return $vnp_Url;
    }
    
    /**
     * Lấy địa chỉ IP của khách hàng
     * 
     * @return string
     */
    private function getClientIp() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return $ip;
    }
    
    /**
     * Kiểm tra tính hợp lệ của callback từ VNPAY
     * 
     * @param array $vnpayData Dữ liệu nhận từ VNPAY
     * @return bool
     */
    public function verifyPaymentReturn($vnpayData) {
        if (!isset($vnpayData['vnp_SecureHash'])) {
            return false;
        }
        
        $secureHash = $vnpayData['vnp_SecureHash'];
        
        // Xóa vnp_SecureHash và vnp_SecureHashType khỏi mảng để tính toán lại checksum
        unset($vnpayData['vnp_SecureHash']);
        unset($vnpayData['vnp_SecureHashType']);
        
        ksort($vnpayData);
        $hashData = "";
        $i = 0;
        
        foreach ($vnpayData as $key => $value) {
            if ($i == 1) {
                $hashData .= '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashData .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
        }
        
        $calculatedHash = hash_hmac('sha512', $hashData, $this->hashSecret);
        return ($calculatedHash == $secureHash);
    }
}