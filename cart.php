<?php
require_once 'config/config.php';

// Require login to access cart
requireLogin();

$cart_items = [];
$subtotal = 0;
$tax = 0;
$total = 0;

try {
    $database = new Database();
    $db = $database->connect();
    
    // Get cart items with product details using JOIN
    $cartQuery = "SELECT c.*, p.product_name, p.price, p.image_url, p.stock_quantity, p.prescription_required,
                        cat.category_name, (c.quantity * p.price) as item_total
                 FROM cart c 
                 INNER JOIN products p ON c.product_id = p.product_id 
                 LEFT JOIN categories cat ON p.category_id = cat.category_id
                 WHERE c.user_id = :user_id 
                 ORDER BY c.added_at DESC";
    $cartStmt = $db->prepare($cartQuery);
    $cartStmt->bindParam(':user_id', $_SESSION['user_id']);
    $cartStmt->execute();
    $cart_items = $cartStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    foreach ($cart_items as $item) {
        $subtotal += $item['item_total'];
    }
    
    $tax = $subtotal * 0.08; // 8% tax
    $total = $subtotal + $tax;
    
} catch (Exception $e) {
    $error = "Error loading cart: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - E-Pharmacy</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php" style="color: white; text-decoration: none; display: flex; align-items: center;">
                    <i class="fas fa-pills"></i>
                    <span>E-Pharmacy</span>
                </a>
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
                <div class="user-menu">
                    <a href="cart.php" class="cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count" id="cartCount"><?php echo count($cart_items); ?></span>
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

    <!-- Main Content -->
    <main style="padding: 2rem 0; min-height: 70vh;">
        <div class="container">
            <div class="page-header" style="margin-bottom: 2rem;">
                <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
                <nav style="color: #666; font-size: 0.9rem;">
                    <a href="index.php" style="color: #3498db; text-decoration: none;">Home</a> 
                    <span> / </span>
                    <a href="products.php" style="color: #3498db; text-decoration: none;">Products</a> 
                    <span> / </span>
                    <span>Cart</span>
                </nav>
            </div>

            <?php if (empty($cart_items)): ?>
                <!-- Empty Cart -->
                <div style="text-align: center; padding: 4rem; background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <i class="fas fa-shopping-cart" style="font-size: 5rem; color: #bdc3c7; margin-bottom: 1rem;"></i>
                    <h2 style="color: #2c3e50; margin-bottom: 1rem;">Your cart is empty</h2>
                    <p style="color: #666; margin-bottom: 2rem;">Start shopping to add items to your cart</p>
                    <a href="products.php" class="btn btn-primary btn-large">
                        <i class="fas fa-shopping-bag"></i>
                        Start Shopping
                    </a>
                </div>
            <?php else: ?>
                <!-- Cart Items -->
                <div style="display: grid; grid-template-columns: 1fr 400px; gap: 2rem;">
                    <!-- Cart Items List -->
                    <div class="cart-items" style="background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <div style="padding: 1.5rem; border-bottom: 1px solid #eee;">
                            <h3 style="margin: 0; color: #2c3e50;">Cart Items (<?php echo count($cart_items); ?>)</h3>
                        </div>
                        
                        <div style="padding: 1.5rem;">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="cart-item" style="display: grid; grid-template-columns: 100px 1fr auto; gap: 1rem; padding: 1rem 0; border-bottom: 1px solid #f0f0f0;">
                                    <!-- Product Image -->
                                    <div class="item-image">
                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                             style="width: 100%; border-radius: 5px; object-fit: cover;"
                                             onerror="this.src='images/default-product.jpg'">
                                    </div>
                                    
                                    <!-- Product Details -->
                                    <div class="item-details">
                                        <h4 style="margin: 0 0 0.5rem 0; color: #2c3e50; font-size: 1.1rem;">
                                            <?php echo htmlspecialchars($item['product_name']); ?>
                                        </h4>
                                        <div style="color: #666; font-size: 0.9rem; margin-bottom: 0.5rem;">
                                            Category: <?php echo htmlspecialchars($item['category_name']); ?>
                                        </div>
                                        <div style="color: #e74c3c; font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">
                                            <?php echo formatPrice($item['price']); ?> each
                                        </div>
                                        
                                        <!-- Quantity Controls -->
                                        <div class="quantity-control">
                                            <button class="quantity-btn quantity-decrease" 
                                                    onclick="updateCartQuantity(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] - 1; ?>)">
                                                <i class="fas fa-minus"></i>
                                            </button>
                                            <input type="number" 
                                                   class="quantity-input" 
                                                   value="<?php echo $item['quantity']; ?>"
                                                   min="1" 
                                                   max="<?php echo $item['stock_quantity']; ?>"
                                                   data-product-id="<?php echo $item['product_id']; ?>">
                                            <button class="quantity-btn quantity-increase" 
                                                    onclick="updateCartQuantity(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] + 1; ?>)"
                                                    <?php echo $item['quantity'] >= $item['stock_quantity'] ? 'disabled' : ''; ?>>
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </div>
                                        
                                        <?php if ($item['prescription_required']): ?>
                                            <div style="color: #e74c3c; font-size: 0.8rem; margin-top: 0.5rem;">
                                                <i class="fas fa-prescription-bottle"></i>
                                                Prescription required
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($item['quantity'] > $item['stock_quantity']): ?>
                                            <div style="color: #f39c12; font-size: 0.8rem; margin-top: 0.5rem;">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Only <?php echo $item['stock_quantity']; ?> in stock
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Item Actions -->
                                    <div class="item-actions" style="display: flex; flex-direction: column; justify-content: space-between; align-items: flex-end;">
                                        <div style="font-weight: bold; color: #2c3e50; font-size: 1.2rem;">
                                            <?php echo formatPrice($item['item_total']); ?>
                                        </div>
                                        <button class="btn-remove" 
                                                onclick="removeFromCart(<?php echo $item['product_id']; ?>)"
                                                style="background: none; border: none; color: #e74c3c; cursor: pointer; padding: 0.5rem; border-radius: 3px; transition: background 0.2s ease;"
                                                onmouseover="this.style.backgroundColor='#ffebee'"
                                                onmouseout="this.style.backgroundColor='transparent'">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Continue Shopping -->
                        <div style="padding: 1.5rem; border-top: 1px solid #eee;">
                            <a href="products.php" class="btn btn-outline">
                                <i class="fas fa-arrow-left"></i>
                                Continue Shopping
                            </a>
                        </div>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="order-summary" style="background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); height: fit-content;">
                        <div style="padding: 1.5rem; border-bottom: 1px solid #eee;">
                            <h3 style="margin: 0; color: #2c3e50;">Order Summary</h3>
                        </div>
                        
                        <div style="padding: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                                <span>Subtotal (<?php echo count($cart_items); ?> items):</span>
                                <span id="subtotal"><?php echo formatPrice($subtotal); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                                <span>Tax (8%):</span>
                                <span><?php echo formatPrice($tax); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                                <span>Shipping:</span>
                                <span style="color: #27ae60;">FREE</span>
                            </div>
                            
                            <hr style="margin: 1rem 0;">
                            
                            <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 1.2rem; color: #2c3e50;">
                                <span>Total:</span>
                                <span id="total"><?php echo formatPrice($total); ?></span>
                            </div>
                        </div>
                        
                        <!-- Checkout Button -->
                        <div style="padding: 1.5rem; border-top: 1px solid #eee;">
                            <button class="btn btn-primary" style="width: 100%; margin-bottom: 1rem;" onclick="proceedToCheckout()">
                                <i class="fas fa-credit-card"></i>
                                Proceed to Checkout
                            </button>
                            
                            <!-- Security Badge -->
                            <div style="text-align: center; color: #666; font-size: 0.8rem;">
                                <i class="fas fa-shield-alt" style="color: #27ae60;"></i>
                                Secure checkout with SSL encryption
                            </div>
                        </div>
                        
                        <!-- Promo Code -->
                        <div style="padding: 1.5rem; border-top: 1px solid #eee;">
                            <div style="margin-bottom: 1rem;">
                                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Promo Code:</label>
                                <div style="display: flex; gap: 0.5rem;">
                                    <input type="text" 
                                           placeholder="Enter code" 
                                           style="flex: 1; padding: 0.5rem; border: 1px solid #ddd; border-radius: 3px;">
                                    <button class="btn btn-outline" style="padding: 0.5rem 1rem;">Apply</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2025 E-Pharmacy. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
    <script>
        function proceedToCheckout() {
            // Check for prescription items
            const prescriptionItems = document.querySelectorAll('[style*="Prescription required"]').length;
            
            if (prescriptionItems > 0) {
                const confirmed = confirm('Your cart contains prescription items. You will need to upload a valid prescription during checkout. Continue?');
                if (!confirmed) return;
            }
            
            // Redirect to checkout page
            window.location.href = 'checkout.php';
        }
        
        // Auto-update cart display when quantities change
        function updateCartDisplay() {
            fetch('api/cart.php?action=get_cart')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('subtotal').textContent = '$' + data.subtotal.toFixed(2);
                    document.getElementById('total').textContent = '$' + data.total.toFixed(2);
                    document.getElementById('cartCount').textContent = data.item_count;
                    
                    // Update cart count visibility
                    const cartCount = document.getElementById('cartCount');
                    cartCount.style.display = data.item_count > 0 ? 'flex' : 'none';
                }
            })
            .catch(error => {
                console.error('Error updating cart display:', error);
            });
        }
        
        // Override the updateCartQuantity function to refresh display
        const originalUpdateCartQuantity = updateCartQuantity;
        updateCartQuantity = function(productId, quantity) {
            originalUpdateCartQuantity(productId, quantity);
            
            // Reload page after a short delay to show updated cart
            setTimeout(() => {
                location.reload();
            }, 1000);
        };
        
        // Override the removeFromCart function
        const originalRemoveFromCart = removeFromCart;
        removeFromCart = function(productId) {
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('action', 'remove_from_cart');
                
                fetch('api/cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Item removed from cart', 'success');
                        location.reload();
                    } else {
                        showNotification(data.message || 'Failed to remove item', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('An error occurred. Please try again.', 'error');
                });
            }
        };
    </script>
</body>
</html>
