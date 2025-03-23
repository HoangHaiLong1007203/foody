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
                // Xử lý thông báo lỗi... (giống code cũ)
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
} 