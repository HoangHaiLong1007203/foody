<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = $pdo ?? require_once __DIR__ . '/../config/database.php';

    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'GET':
            if (isset($_GET['count']) && $_GET['count'] === 'true') {
                // Get cart count for current user
                if (!isset($_SESSION['user_id'])) {
                    echo json_encode(['success' => false, 'message' => 'User not logged in']);
                    exit;
                }

                $stmt = $pdo->prepare("SELECT SUM(quantity) as total_quantity FROM Cart WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'total_quantity' => (int)($result['total_quantity'] ?? 0)
                ]);
            } else {
                // Get cart items
                if (!isset($_SESSION['user_id'])) {
                    echo json_encode(['success' => false, 'message' => 'User not logged in']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    SELECT c.*, p.name, p.price, p.sale_price, p.image, p.slug, p.stock_quantity,
                           c.quantity * COALESCE(p.sale_price, p.price) as total_price
                    FROM Cart c
                    JOIN Products p ON c.product_id = p.product_id
                    WHERE c.user_id = ?
                    ORDER BY c.created_at DESC
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $cart = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Calculate totals
                $subtotal = 0;
                $total_items = 0;
                foreach ($cart as $item) {
                    $subtotal += $item['total_price'];
                    $total_items += $item['quantity'];
                }

                echo json_encode([
                    'success' => true,
                    'cart' => $cart,
                    'subtotal' => $subtotal,
                    'total_items' => $total_items
                ]);
            }
            break;

        case 'POST':
            // Add item to cart
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => 'User not logged in']);
                exit;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $product_id = $input['product_id'] ?? null;
            $quantity = $input['quantity'] ?? 1;

            if (!$product_id) {
                echo json_encode(['success' => false, 'message' => 'Product ID is required']);
                exit;
            }

            // Check if product exists and has stock
            $stmt = $pdo->prepare("SELECT product_id, stock_quantity FROM Products WHERE product_id = ? AND status = 'active'");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
                exit;
            }

            if ($product['stock_quantity'] < $quantity) {
                echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                exit;
            }

            // Check if already in cart
            $stmt = $pdo->prepare("SELECT id, quantity FROM Cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // Update quantity
                $new_quantity = $existing['quantity'] + $quantity;
                if ($product['stock_quantity'] < $new_quantity) {
                    echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                    exit;
                }

                $stmt = $pdo->prepare("UPDATE Cart SET quantity = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$new_quantity, $existing['id']]);
            } else {
                // Add new item
                $stmt = $pdo->prepare("INSERT INTO Cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $product_id, $quantity]);
            }

            echo json_encode(['success' => true, 'message' => 'Product added to cart']);
            break;

        case 'PUT':
            // Update cart item quantity
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => 'User not logged in']);
                exit;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $product_id = $input['product_id'] ?? null;
            $quantity = $input['quantity'] ?? null;

            if (!$product_id || $quantity === null) {
                echo json_encode(['success' => false, 'message' => 'Product ID and quantity are required']);
                exit;
            }

            if ($quantity < 1) {
                // Remove item if quantity is 0
                $stmt = $pdo->prepare("DELETE FROM Cart WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$_SESSION['user_id'], $product_id]);
                echo json_encode(['success' => true, 'message' => 'Product removed from cart']);
                exit;
            }

            // Check stock
            $stmt = $pdo->prepare("SELECT stock_quantity FROM Products WHERE product_id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product || $product['stock_quantity'] < $quantity) {
                echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE Cart SET quantity = ?, updated_at = NOW() WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$quantity, $_SESSION['user_id'], $product_id]);

            echo json_encode(['success' => true, 'message' => 'Cart updated']);
            break;

        case 'DELETE':
            // Remove item from cart
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => 'User not logged in']);
                exit;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $product_id = $input['product_id'] ?? null;

            if (!$product_id) {
                echo json_encode(['success' => false, 'message' => 'Product ID is required']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM Cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);

            echo json_encode(['success' => true, 'message' => 'Product removed from cart']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            break;
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
