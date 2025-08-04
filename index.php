<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Pharmacy - Your Health, Our Priority</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php
    require_once 'config/config.php';
    ?>
    
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="nav-brand">
                <img src="images/logo.svg" alt="E-Pharmacy Logo" class="logo">
                <span>E-Pharmacy</span>
            </div>
            
            <nav class="nav-menu">
                <ul>
                    <li><a href="index.php" class="active">Home</a></li>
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
                
                <?php if (isLoggedIn()): ?>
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
                <?php else: ?>
                    <div class="auth-buttons">
                        <a href="login.php" class="btn btn-outline">Login</a>
                        <a href="register.php" class="btn btn-primary">Register</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <div class="hero-text">
                    <h1>Your Health, Our Priority</h1>
                    <p>Find all your medical needs in one place. Quality medicines, expert care, and convenient delivery to your doorstep.</p>
                    <div class="hero-buttons">
                        <a href="products.php" class="btn btn-primary btn-large">Shop Now</a>
                        <a href="about.php" class="btn btn-outline btn-large">Learn More</a>
                    </div>
                </div>
                <div class="hero-image">
                    <img src="images/hero-pharmacy.jpg" alt="Pharmacy Hero Image">
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2>Why Choose E-Pharmacy?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h3>Fast Delivery</h3>
                    <p>Get your medicines delivered within 24 hours with our express delivery service.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h3>Expert Consultation</h3>
                    <p>Consult with licensed pharmacists and healthcare professionals online.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Authentic Products</h3>
                    <p>100% genuine medicines sourced directly from certified manufacturers.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>24/7 Service</h3>
                    <p>Round-the-clock customer support and emergency medicine availability.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Categories -->
    <section class="categories">
        <div class="container">
            <h2>Popular Categories</h2>
            <div class="categories-grid">
                <?php
                try {
                    $database = new Database();
                    $db = $database->connect();
                    
                    $query = "SELECT c.*, COUNT(p.product_id) as product_count 
                             FROM categories c 
                             LEFT JOIN products p ON c.category_id = p.category_id 
                             GROUP BY c.category_id 
                             ORDER BY product_count DESC 
                             LIMIT 6";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($categories as $category):
                ?>
                    <div class="category-card">
                        <div class="category-icon">
                            <i class="fas fa-pills"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                        <p><?php echo htmlspecialchars($category['description']); ?></p>
                        <span class="product-count"><?php echo $category['product_count']; ?> products</span>
                        <a href="products.php?category=<?php echo $category['category_id']; ?>" class="category-link">View Products</a>
                    </div>
                <?php 
                    endforeach;
                } catch (Exception $e) {
                    echo "<p>Error loading categories: " . $e->getMessage() . "</p>";
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="featured-products">
        <div class="container">
            <div class="section-header">
                <h2>Featured Products</h2>
                <a href="products.php" class="view-all">View All Products</a>
            </div>
            <div class="products-grid">
                <?php
                try {
                    $database = new Database();
                    $db = $database->connect();
                    
                    $query = "SELECT p.*, c.category_name 
                             FROM products p 
                             LEFT JOIN categories c ON p.category_id = c.category_id 
                             WHERE p.stock_quantity > 0 
                             ORDER BY p.created_at DESC 
                             LIMIT 6";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($products as $product):
                ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                 onerror="this.src='images/default-product.jpg'">
                            <?php if ($product['prescription_required']): ?>
                                <span class="prescription-badge">Rx Required</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                            <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...</p>
                            <div class="product-footer">
                                <span class="price"><?php echo formatPrice($product['price']); ?></span>
                                <?php if (isLoggedIn()): ?>
                                    <button class="btn btn-primary add-to-cart" 
                                            data-product-id="<?php echo $product['product_id']; ?>">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-primary">Login to Buy</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php 
                    endforeach;
                } catch (Exception $e) {
                    echo "<p>Error loading products: " . $e->getMessage() . "</p>";
                }
                ?>
            </div>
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
                    <p>Your trusted partner for all healthcare needs. Quality medicines, expert care, and convenient service.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="products.php">All Products</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="faq.php">FAQ</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Customer Service</h3>
                    <ul>
                        <li><a href="support.php">Help Center</a></li>
                        <li><a href="shipping.php">Shipping Info</a></li>
                        <li><a href="returns.php">Returns</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <div class="contact-info">
                        <p><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                        <p><i class="fas fa-envelope"></i> info@e-pharmacy.com</p>
                        <p><i class="fas fa-map-marker-alt"></i> 123 Healthcare St, Medical City, MC 12345</p>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 E-Pharmacy. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>
