<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
  
$vnp_TmnCode = "SY7YQNLO"; //Mã định danh merchant kết nối (Terminal Id)
$vnp_HashSecret = "ZW3IJ10MAEPFII4HROTJOZJB4II014K0"; //Secret key
$vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
$vnp_Returnurl = "http://localhost/views/user/pages/vnpay-return.php";
$vnp_apiUrl = "https://doitac-test.vnpaytest.vn";
$apiUrl = "https://sandbox.vnpayment.vn/merchant_webapi/api/transaction";
//Config input format
//Expire
$startTime = date("YmdHis");
$expire = date('YmdHis',strtotime('+15 minutes',strtotime($startTime)));

