<?php
require_once 'config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$orders = [];

try {
    $database = new Database();
    $db = $database->connect();
    
    // Get user's orders
    $query = "SELECT o.*, COUNT(oi.order_item_id) as item_count 
              FROM orders o
              LEFT JOIN order_items oi ON o.order_id = oi.order_id
              WHERE o.user_id = :user_id
              GROUP BY o.order_id
              ORDER BY o.order_date DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = 'Error loading orders: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - E-Pharmacy</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="nav-brand">
                <img src="images/logo.svg" alt="E-Pharmacy Logo" class="logo">
                <span>E-Pharmacy</span>
            </div>
            
            <nav class="nav-menu">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="products.php">Products</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </nav>
            
            <div class="nav-actions">
                <div class="search-container">
                    <form action="search.php" method="GET" class="search-form">
                        <input type="text" name="q" placeholder="Search medicines..." class="search-input">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                
                <div class="user-menu">
                    <a href="cart.php" class="cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count" id="cartCount">0</span>
                    </a>
                    <div class="dropdown">
                        <button class="dropdown-btn">
                            <i class="fas fa-user"></i>
                            <?php echo htmlspecialchars($_SESSION['username']); ?>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-content">
                            <a href="profile.php"><i class="fas fa-user-circle"></i> Profile</a>
                            <a href="orders.php"><i class="fas fa-box"></i> My Orders</a>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Orders Content -->
    <section class="orders-section">
        <div class="container">
            <h1>My Orders</h1>
            
            <?php if (empty($orders)): ?>
                <div class="empty-orders">
                    <div class="empty-icon">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <h2>No Orders Yet</h2>
                    <p>You haven't placed any orders yet. Start shopping to see your orders here.</p>
                    <a href="products.php" class="btn btn-primary">
                        <i class="fas fa-shopping-cart"></i> Start Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="orders-grid">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div class="order-number">
                                    <h3>Order #<?php echo $order['order_id']; ?></h3>
                                    <span class="order-date"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></span>
                                </div>
                                <div class="order-status">
                                    <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                        <?php echo ucfirst($order['order_status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="order-details">
                                <div class="order-info">
                                    <p><strong>Items:</strong> <?php echo $order['item_count']; ?> item(s)</p>
                                    <p><strong>Total:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
                                    <p><strong>Payment:</strong> <?php echo ucfirst($order['payment_method'] ?? 'Not specified'); ?></p>
                                </div>
                                
                                <div class="order-actions">
                                    <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-outline">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <?php if ($order['order_status'] == 'pending'): ?>
                                        <button class="btn btn-primary" onclick="cancelOrder(<?php echo $order['order_id']; ?>)">
                                            <i class="fas fa-times"></i> Cancel
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-brand">
                        <i class="fas fa-pills"></i>
                        <span>E-Pharmacy</span>
                    </div>
                    <p>Your trusted online pharmacy for all your healthcare needs.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="products.php">Products</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 E-Pharmacy. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <style>
        .orders-section {
            min-height: 60vh;
            padding: 4rem 0;
            background: #f8f9fa;
        }
        
        .orders-section h1 {
            color: #27ae60;
            margin-bottom: 2rem;
            font-size: 2.5rem;
        }
        
        .empty-orders {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .empty-icon i {
            font-size: 4rem;
            color: #bdc3c7;
            margin-bottom: 2rem;
        }
        
        .empty-orders h2 {
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        
        .orders-grid {
            display: grid;
            gap: 2rem;
        }
        
        .order-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }
        
        .order-number h3 {
            color: #27ae60;
            margin-bottom: 0.5rem;
        }
        
        .order-date {
            color: #666;
            font-size: 0.9rem;
        }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-confirmed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-shipped {
            background: #d4edda;
            color: #155724;
        }
        
        .status-delivered {
            background: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .order-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
        }
        
        .order-info p {
            margin-bottom: 0.5rem;
            color: #666;
        }
        
        .order-actions {
            display: flex;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .order-details {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .order-actions {
                justify-content: center;
            }
        }
    </style>

    <script>
        function cancelOrder(orderId) {
            if (confirm('Are you sure you want to cancel this order?')) {
                // Here you would make an AJAX call to cancel the order
                alert('Order cancellation functionality would be implemented here.');
            }
        }
    </script>

    <script src="js/script.js"></script>
</body>
</html>
