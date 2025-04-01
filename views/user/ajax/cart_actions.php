<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $pdo = require_once __DIR__ . '/../../../config/database.php';
    $action = $_POST['action'] ?? '';
    $response = ['success' => false];

    switch ($action) {
        case 'update_quantity':
            $cartId = intval($_POST['cart_id'] ?? 0);
            $quantity = intval($_POST['quantity'] ?? 1);
            
            if ($cartId > 0 && $quantity > 0) {
                $stmt = $pdo->prepare("UPDATE Cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cartId, $_SESSION['user_id']]);
                
                // Tính lại tổng tiền của item
                $stmt = $pdo->prepare("
                    SELECT 
                        c.quantity,
                        CASE 
                            WHEN c.variant_id IS NOT NULL THEN 
                                CASE WHEN pv.sale_price > 0 THEN pv.sale_price ELSE pv.price END
                            ELSE 
                                CASE WHEN p.sale_price > 0 THEN p.sale_price ELSE p.price END
                        END as price
                    FROM Cart c
                    JOIN Products p ON c.product_id = p.product_id
                    LEFT JOIN Product_Variants pv ON c.variant_id = pv.variant_id
                    WHERE c.cart_id = ?
                ");
                $stmt->execute([$cartId]);
                $item = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Tính tổng giỏ hàng mới
                $stmt = $pdo->prepare("
                    SELECT SUM(
                        CASE 
                            WHEN c.variant_id IS NOT NULL THEN 
                                c.quantity * CASE WHEN pv.sale_price > 0 THEN pv.sale_price ELSE pv.price END
                            ELSE 
                                c.quantity * CASE WHEN p.sale_price > 0 THEN p.sale_price ELSE p.price END
                        END
                    ) as total
                    FROM Cart c
                    JOIN Products p ON c.product_id = p.product_id
                    LEFT JOIN Product_Variants pv ON c.variant_id = pv.variant_id
                    WHERE c.user_id = ?
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $cartTotal = $stmt->fetchColumn();
                
                $response = [
                    'success' => true,
                    'item_total' => $item['price'] * $quantity,
                    'cart_total' => $cartTotal
                ];
            }
            break;
            
        case 'remove_item':
            $cartId = intval($_POST['cart_id'] ?? 0);
            
            if ($cartId > 0) {
                $stmt = $pdo->prepare("DELETE FROM Cart WHERE cart_id = ? AND user_id = ?");
                $stmt->execute([$cartId, $_SESSION['user_id']]);
                
                // Tính lại tổng giỏ hàng
                $stmt = $pdo->prepare("
                    SELECT SUM(
                        CASE 
                            WHEN c.variant_id IS NOT NULL THEN 
                                c.quantity * CASE WHEN pv.sale_price > 0 THEN pv.sale_price ELSE pv.price END
                            ELSE 
                                c.quantity * CASE WHEN p.sale_price > 0 THEN p.sale_price ELSE p.price END
                        END
                    ) as total
                    FROM Cart c
                    JOIN Products p ON c.product_id = p.product_id
                    LEFT JOIN Product_Variants pv ON c.variant_id = pv.variant_id
                    WHERE c.user_id = ?
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $cartTotal = $stmt->fetchColumn();
                
                $response = [
                    'success' => true,
                    'cart_total' => $cartTotal
                ];
            }
            break;
            
        case 'apply_coupon':
            $couponCode = trim($_POST['coupon_code'] ?? '');
            
            if (!empty($couponCode)) {
                $stmt = $pdo->prepare("
                    SELECT * FROM Coupons 
                    WHERE code = ? 
                    AND status = 'active'
                    AND start_date <= NOW()
                    AND end_date >= NOW()
                    AND (usage_limit IS NULL OR used_count < usage_limit)
                ");
                $stmt->execute([$couponCode]);
                $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($coupon) {
                    $_SESSION['coupon_code'] = $coupon['code'];
                    $_SESSION['coupon_id'] = $coupon['coupon_id'];
                    $_SESSION['coupon_type'] = $coupon['type'];
                    $_SESSION['coupon_value'] = $coupon['value'];
                    $response = ['success' => true];
                } else {
                    $response = [
                        'success' => false,
                        'message' => 'Mã giảm giá không hợp lệ hoặc đã hết hạn'
                    ];
                }
            }
            break;
            
        case 'remove_coupon':
            unset($_SESSION['coupon_code']);
            unset($_SESSION['coupon_id']);
            unset($_SESSION['coupon_type']);
            unset($_SESSION['coupon_value']);
            $response = ['success' => true];
            break;
    }
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi hệ thống'
    ]);
} 