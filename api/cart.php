<?php
session_start();
header('Content-Type: application/json');

try {
    // Kiểm tra đăng nhập
    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Vui lòng đăng nhập để sử dụng chức năng này'
        ]);
        exit;
    }
    
    // Kết nối database
    $pdo = require_once __DIR__ . '/../../config/database.php';
    
    // Kiểm tra dữ liệu đầu vào
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $userId = $_SESSION['user_id'];
        $productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $variantId = isset($_POST['variant_id']) && !empty($_POST['variant_id']) ? intval($_POST['variant_id']) : null;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        if ($productId <= 0) {
            throw new Exception('ID sản phẩm không hợp lệ');
        }
        
        if ($quantity <= 0) {
            throw new Exception('Số lượng không hợp lệ');
        }
        
        // Kiểm tra sản phẩm có tồn tại
        $stmt = $pdo->prepare("SELECT product_id, price, sale_price, stock FROM Products WHERE product_id = ? AND status = 'active'");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            throw new Exception('Sản phẩm không tồn tại hoặc đã bị xóa');
        }
        
        // Kiểm tra biến thể nếu có
        $variant = null;
        if ($variantId) {
            $stmt = $pdo->prepare("SELECT variant_id, price, sale_price, stock FROM Product_Variants WHERE variant_id = ? AND product_id = ? AND status = 'active'");
            $stmt->execute([$variantId, $productId]);
            $variant = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$variant) {
                throw new Exception('Biến thể sản phẩm không tồn tại hoặc đã bị xóa');
            }
        }
        
        // Lấy thông tin tồn kho
        $stock = $variant ? $variant['stock'] : $product['stock'];
        
        if ($stock <= 0) {
            throw new Exception('Sản phẩm đã hết hàng');
        }
        
        if ($quantity > $stock) {
            throw new Exception('Số lượng vượt quá tồn kho');
        }
        
        if ($action === 'add') {
            // Kiểm tra xem đã có trong giỏ hàng chưa
            $stmt = $pdo->prepare("
                SELECT cart_id, quantity FROM Cart 
                WHERE user_id = ? AND product_id = ? AND variant_id " . ($variantId ? "= ?" : "IS NULL")
            );
            
            if ($variantId) {
                $stmt->execute([$userId, $productId, $variantId]);
            } else {
                $stmt->execute([$userId, $productId]);
            }
            
            $existingItem = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existingItem) {
                // Cập nhật số lượng
                $newQuantity = $existingItem['quantity'] + $quantity;
                
                if ($newQuantity > $stock) {
                    throw new Exception('Tổng số lượng vượt quá tồn kho');
                }
                
                $stmt = $pdo->prepare("
                    UPDATE Cart 
                    SET quantity = ?, updated_at = NOW() 
                    WHERE cart_id = ?
                ");
                $stmt->execute([$newQuantity, $existingItem['cart_id']]);
                
                // Lấy tổng số sản phẩm trong giỏ hàng
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as item_count, SUM(quantity) as total_quantity 
                    FROM Cart 
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
                $cartInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Đã cập nhật số lượng sản phẩm trong giỏ hàng',
                    'quantity' => $newQuantity,
                    'cart_id' => $existingItem['cart_id'],
                    'is_new_item' => false,
                    'cart_count' => (int)$cartInfo['item_count'] ?: 0,
                    'total_quantity' => (int)$cartInfo['total_quantity'] ?: 0
                ]);
            } else {
                // Thêm mới vào giỏ hàng
                $stmt = $pdo->prepare("
                    INSERT INTO Cart (user_id, product_id, variant_id, quantity, created_at) 
                    VALUES (?, ?, ?, ?, NOW())
                ");
                
                if ($variantId) {
                    $stmt->execute([$userId, $productId, $variantId, $quantity]);
                } else {
                    $stmt->execute([$userId, $productId, null, $quantity]);
                }
                
                $cartId = $pdo->lastInsertId();
                
                // Lấy tổng số sản phẩm trong giỏ hàng
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as item_count, SUM(quantity) as total_quantity 
                    FROM Cart 
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
                $cartInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Đã thêm sản phẩm vào giỏ hàng',
                    'cart_id' => $cartId,
                    'quantity' => $quantity,
                    'is_new_item' => true,
                    'cart_count' => (int)$cartInfo['item_count'] ?: 0,
                    'total_quantity' => (int)$cartInfo['total_quantity'] ?: 0
                ]);
            }
        } else if ($action === 'update') {
            $cartId = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
            
            if ($cartId <= 0) {
                throw new Exception('ID giỏ hàng không hợp lệ');
            }
            
            // Kiểm tra cart item thuộc về user hiện tại
            $stmt = $pdo->prepare("SELECT cart_id FROM Cart WHERE cart_id = ? AND user_id = ?");
            $stmt->execute([$cartId, $userId]);
            
            if (!$stmt->fetch()) {
                throw new Exception('Không tìm thấy sản phẩm trong giỏ hàng');
            }
            
            if ($quantity <= 0) {
                // Xóa sản phẩm
                $stmt = $pdo->prepare("DELETE FROM Cart WHERE cart_id = ?");
                $stmt->execute([$cartId]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Đã xóa sản phẩm khỏi giỏ hàng',
                    'removed' => true
                ]);
            } else {
                // Cập nhật số lượng
                $stmt = $pdo->prepare("
                    UPDATE Cart 
                    SET quantity = ?, updated_at = NOW() 
                    WHERE cart_id = ?
                ");
                $stmt->execute([$quantity, $cartId]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Đã cập nhật số lượng sản phẩm',
                    'quantity' => $quantity
                ]);
            }
        } else if ($action === 'remove') {
            $cartId = isset($_POST['cart_id']) ? intval($_POST['cart_id']) : 0;
            
            if ($cartId <= 0) {
                throw new Exception('ID giỏ hàng không hợp lệ');
            }
            
            // Kiểm tra cart item thuộc về user hiện tại
            $stmt = $pdo->prepare("SELECT cart_id FROM Cart WHERE cart_id = ? AND user_id = ?");
            $stmt->execute([$cartId, $userId]);
            
            if (!$stmt->fetch()) {
                throw new Exception('Không tìm thấy sản phẩm trong giỏ hàng');
            }
            
            $stmt = $pdo->prepare("DELETE FROM Cart WHERE cart_id = ?");
            $stmt->execute([$cartId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Đã xóa sản phẩm khỏi giỏ hàng'
            ]);
        } else {
            throw new Exception('Hành động không hợp lệ');
        }
    } else {
        // Nếu là GET request, trả về thông tin giỏ hàng
        if (isset($_GET['count']) && $_GET['count'] == 'true') {
            $userId = $_SESSION['user_id'];
            
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as item_count, SUM(quantity) as total_quantity 
                FROM Cart 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $cartInfo = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'item_count' => (int)$cartInfo['item_count'] ?: 0,
                'total_quantity' => (int)$cartInfo['total_quantity'] ?: 0
            ]);
        } else {
            throw new Exception('Phương thức không được hỗ trợ');
        }
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?> 