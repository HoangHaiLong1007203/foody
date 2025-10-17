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
                // Get wishlist count for current user
                if (!isset($_SESSION['user_id'])) {
                    echo json_encode(['success' => false, 'message' => 'User not logged in']);
                    exit;
                }

                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM Wishlist WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'count' => (int)$result['count']
                ]);
            } else {
                // Get wishlist items
                if (!isset($_SESSION['user_id'])) {
                    echo json_encode(['success' => false, 'message' => 'User not logged in']);
                    exit;
                }

                $stmt = $pdo->prepare("
                    SELECT w.*, p.name, p.price, p.sale_price, p.image, p.slug, c.name as category_name
                    FROM Wishlist w
                    JOIN Products p ON w.product_id = p.product_id
                    LEFT JOIN Categories c ON p.category_id = c.category_id
                    WHERE w.user_id = ?
                    ORDER BY w.created_at DESC
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $wishlist = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'wishlist' => $wishlist
                ]);
            }
            break;

        case 'POST':
            // Add item to wishlist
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

            // Check if product exists
            $stmt = $pdo->prepare("SELECT product_id FROM Products WHERE product_id = ?");
            $stmt->execute([$product_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
                exit;
            }

            // Check if already in wishlist
            $stmt = $pdo->prepare("SELECT id FROM Wishlist WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Product already in wishlist']);
                exit;
            }

            // Add to wishlist
            $stmt = $pdo->prepare("INSERT INTO Wishlist (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $product_id]);

            echo json_encode(['success' => true, 'message' => 'Product added to wishlist']);
            break;

        case 'DELETE':
            // Remove item from wishlist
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

            $stmt = $pdo->prepare("DELETE FROM Wishlist WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $product_id]);

            echo json_encode(['success' => true, 'message' => 'Product removed from wishlist']);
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
