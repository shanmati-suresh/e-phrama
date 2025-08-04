<?php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to manage your cart']);
    exit();
}

try {
    $database = new Database();
    $db = $database->connect();
    $user_id = $_SESSION['user_id'];
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add_to_cart':
                $product_id = intval($_POST['product_id']);
                $quantity = intval($_POST['quantity']) ?: 1;
                
                // Check if product exists and has stock
                $productQuery = "SELECT product_id, product_name, stock_quantity FROM products WHERE product_id = :product_id";
                $productStmt = $db->prepare($productQuery);
                $productStmt->bindParam(':product_id', $product_id);
                $productStmt->execute();
                $product = $productStmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$product) {
                    echo json_encode(['success' => false, 'message' => 'Product not found']);
                    exit();
                }
                
                if ($product['stock_quantity'] < $quantity) {
                    echo json_encode(['success' => false, 'message' => 'Insufficient stock available']);
                    exit();
                }
                
                // Check if item already in cart
                $checkQuery = "SELECT cart_id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id";
                $checkStmt = $db->prepare($checkQuery);
                $checkStmt->bindParam(':user_id', $user_id);
                $checkStmt->bindParam(':product_id', $product_id);
                $checkStmt->execute();
                $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing) {
                    // Update quantity
                    $new_quantity = $existing['quantity'] + $quantity;
                    
                    if ($new_quantity > $product['stock_quantity']) {
                        echo json_encode(['success' => false, 'message' => 'Cannot add more items. Stock limit reached.']);
                        exit();
                    }
                    
                    $updateQuery = "UPDATE cart SET quantity = :quantity WHERE cart_id = :cart_id";
                    $updateStmt = $db->prepare($updateQuery);
                    $updateStmt->bindParam(':quantity', $new_quantity);
                    $updateStmt->bindParam(':cart_id', $existing['cart_id']);
                    $updateStmt->execute();
                } else {
                    // Add new item
                    $insertQuery = "INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)";
                    $insertStmt = $db->prepare($insertQuery);
                    $insertStmt->bindParam(':user_id', $user_id);
                    $insertStmt->bindParam(':product_id', $product_id);
                    $insertStmt->bindParam(':quantity', $quantity);
                    $insertStmt->execute();
                }
                
                echo json_encode(['success' => true, 'message' => 'Product added to cart successfully']);
                break;
                
            case 'remove_from_cart':
                $product_id = intval($_POST['product_id']);
                
                $deleteQuery = "DELETE FROM cart WHERE user_id = :user_id AND product_id = :product_id";
                $deleteStmt = $db->prepare($deleteQuery);
                $deleteStmt->bindParam(':user_id', $user_id);
                $deleteStmt->bindParam(':product_id', $product_id);
                $deleteStmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
                break;
                
            case 'update_quantity':
                $product_id = intval($_POST['product_id']);
                $quantity = intval($_POST['quantity']);
                
                if ($quantity <= 0) {
                    // Remove item if quantity is 0 or negative
                    $deleteQuery = "DELETE FROM cart WHERE user_id = :user_id AND product_id = :product_id";
                    $deleteStmt = $db->prepare($deleteQuery);
                    $deleteStmt->bindParam(':user_id', $user_id);
                    $deleteStmt->bindParam(':product_id', $product_id);
                    $deleteStmt->execute();
                    
                    echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
                } else {
                    // Check stock availability
                    $stockQuery = "SELECT stock_quantity FROM products WHERE product_id = :product_id";
                    $stockStmt = $db->prepare($stockQuery);
                    $stockStmt->bindParam(':product_id', $product_id);
                    $stockStmt->execute();
                    $stock = $stockStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($stock && $quantity > $stock['stock_quantity']) {
                        echo json_encode(['success' => false, 'message' => 'Requested quantity exceeds available stock']);
                        exit();
                    }
                    
                    $updateQuery = "UPDATE cart SET quantity = :quantity WHERE user_id = :user_id AND product_id = :product_id";
                    $updateStmt = $db->prepare($updateQuery);
                    $updateStmt->bindParam(':quantity', $quantity);
                    $updateStmt->bindParam(':user_id', $user_id);
                    $updateStmt->bindParam(':product_id', $product_id);
                    $updateStmt->execute();
                    
                    echo json_encode(['success' => true, 'message' => 'Cart updated successfully']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                break;
        }
    } else if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        $action = $_GET['action'] ?? '';
        
        switch ($action) {
            case 'count':
                // Get cart item count
                $countQuery = "SELECT SUM(quantity) as total FROM cart WHERE user_id = :user_id";
                $countStmt = $db->prepare($countQuery);
                $countStmt->bindParam(':user_id', $user_id);
                $countStmt->execute();
                $count = $countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?: 0;
                
                echo json_encode(['success' => true, 'count' => intval($count)]);
                break;
                
            case 'get_cart':
                // Get cart details with products using JOIN
                $cartQuery = "SELECT c.*, p.product_name, p.price, p.image_url, p.stock_quantity,
                                    (c.quantity * p.price) as subtotal
                             FROM cart c 
                             INNER JOIN products p ON c.product_id = p.product_id 
                             WHERE c.user_id = :user_id";
                $cartStmt = $db->prepare($cartQuery);
                $cartStmt->bindParam(':user_id', $user_id);
                $cartStmt->execute();
                $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);
                
                $subtotal = 0;
                foreach ($cartItems as $item) {
                    $subtotal += $item['subtotal'];
                }
                
                // Calculate tax and total (example: 8% tax)
                $tax = $subtotal * 0.08;
                $total = $subtotal + $tax;
                
                echo json_encode([
                    'success' => true,
                    'items' => $cartItems,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'total' => $total,
                    'item_count' => count($cartItems)
                ]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                break;
        }
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>
