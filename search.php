<?php
require_once 'config/config.php';

$search_query = '';
$products = [];
$total_results = 0;

if (isset($_GET['q'])) {
    $search_query = sanitizeInput($_GET['q']);
    
    if (!empty($search_query)) {
        try {
            $database = new Database();
            $db = $database->connect();
            
            // Log search if user is logged in
            if (isLoggedIn()) {
                $logQuery = "INSERT INTO search_history (user_id, search_term) VALUES (:user_id, :search_term)";
                $logStmt = $db->prepare($logQuery);
                $logStmt->bindParam(':user_id', $_SESSION['user_id']);
                $logStmt->bindParam(':search_term', $search_query);
                $logStmt->execute();
            }
            
            // Advanced search with JOIN and text matching
            $searchQuery = "SELECT p.*, c.category_name,
                                  MATCH(p.product_name, p.description) AGAINST(:search_text IN NATURAL LANGUAGE MODE) as relevance_score
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.category_id 
                           WHERE (p.product_name LIKE :search 
                                 OR p.description LIKE :search 
                                 OR p.manufacturer LIKE :search 
                                 OR c.category_name LIKE :search
                                 OR MATCH(p.product_name, p.description) AGAINST(:search_text IN NATURAL LANGUAGE MODE))
                           AND p.stock_quantity > 0
                           ORDER BY relevance_score DESC, p.product_name ASC";
            
            $searchStmt = $db->prepare($searchQuery);
            $searchTerm = '%' . $search_query . '%';
            $searchStmt->bindParam(':search', $searchTerm);
            $searchStmt->bindParam(':search_text', $search_query);
            $searchStmt->execute();
            $products = $searchStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $total_results = count($products);
            
            // Update search results count
            if (isLoggedIn()) {
                $updateQuery = "UPDATE search_history 
                               SET results_count = :count 
                               WHERE user_id = :user_id 
                               AND search_term = :search_term 
                               ORDER BY search_date DESC 
                               LIMIT 1";
                $updateStmt = $db->prepare($updateQuery);
                $updateStmt->bindParam(':count', $total_results);
                $updateStmt->bindParam(':user_id', $_SESSION['user_id']);
                $updateStmt->bindParam(':search_term', $search_query);
                $updateStmt->execute();
            }
            
        } catch (Exception $e) {
            $error = "Search error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - E-Pharmacy</title>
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
                <div class="search-container">
                    <form action="search.php" method="GET" class="search-form">
                        <input type="text" 
                               name="q" 
                               placeholder="Search medicines..." 
                               class="search-input"
                               value="<?php echo htmlspecialchars($search_query); ?>">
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

    <!-- Main Content -->
    <main style="padding: 2rem 0;">
        <div class="container">
            <?php if (empty($search_query)): ?>
                <!-- Search Page -->
                <div style="text-align: center; padding: 4rem 0;">
                    <div style="max-width: 600px; margin: 0 auto;">
                        <i class="fas fa-search" style="font-size: 5rem; color: #3498db; margin-bottom: 2rem;"></i>
                        <h1 style="color: #2c3e50; margin-bottom: 1rem;">Search Medicines</h1>
                        <p style="color: #666; margin-bottom: 3rem; font-size: 1.1rem;">
                            Find the medications you need from our extensive catalog
                        </p>
                        
                        <form action="search.php" method="GET" style="margin-bottom: 3rem;">
                            <div style="display: flex; max-width: 500px; margin: 0 auto; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 50px; overflow: hidden;">
                                <input type="text" 
                                       name="q" 
                                       placeholder="Search for medicines, brands, or categories..." 
                                       style="flex: 1; padding: 1rem 1.5rem; border: none; font-size: 1rem; outline: none;"
                                       required>
                                <button type="submit" 
                                        style="background: #e74c3c; color: white; border: none; padding: 1rem 2rem; cursor: pointer; font-size: 1rem;">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                        
                        <!-- Popular Searches -->
                        <div style="text-align: left; max-width: 500px; margin: 0 auto;">
                            <h3 style="color: #2c3e50; margin-bottom: 1rem;">Popular Searches:</h3>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                                <a href="search.php?q=paracetamol" class="search-tag">Paracetamol</a>
                                <a href="search.php?q=vitamins" class="search-tag">Vitamins</a>
                                <a href="search.php?q=antibiotics" class="search-tag">Antibiotics</a>
                                <a href="search.php?q=diabetes" class="search-tag">Diabetes Care</a>
                                <a href="search.php?q=cold" class="search-tag">Cold & Flu</a>
                                <a href="search.php?q=pain relief" class="search-tag">Pain Relief</a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <style>
                .search-tag {
                    display: inline-block;
                    padding: 0.5rem 1rem;
                    background: #f8f9fa;
                    color: #3498db;
                    text-decoration: none;
                    border-radius: 20px;
                    font-size: 0.9rem;
                    transition: all 0.3s ease;
                    border: 1px solid #e0e0e0;
                }
                .search-tag:hover {
                    background: #3498db;
                    color: white;
                    transform: translateY(-2px);
                }
                </style>
                
            <?php else: ?>
                <!-- Search Results -->
                <div class="page-header" style="margin-bottom: 2rem;">
                    <h1>Search Results</h1>
                    <p style="color: #666;">
                        <?php if ($total_results > 0): ?>
                            Found <?php echo $total_results; ?> result(s) for "<?php echo htmlspecialchars($search_query); ?>"
                        <?php else: ?>
                            No results found for "<?php echo htmlspecialchars($search_query); ?>"
                        <?php endif; ?>
                    </p>
                    <nav style="color: #666; font-size: 0.9rem; margin-top: 0.5rem;">
                        <a href="index.php" style="color: #3498db; text-decoration: none;">Home</a> 
                        <span> / </span>
                        <span>Search</span>
                        <span> / </span>
                        <span><?php echo htmlspecialchars($search_query); ?></span>
                    </nav>
                </div>

                <?php if ($total_results === 0): ?>
                    <!-- No Results -->
                    <div style="text-align: center; padding: 3rem; background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="fas fa-search" style="font-size: 4rem; color: #bdc3c7; margin-bottom: 1rem;"></i>
                        <h3 style="color: #2c3e50; margin-bottom: 1rem;">No products found</h3>
                        <p style="color: #666; margin-bottom: 2rem;">
                            We couldn't find any products matching "<?php echo htmlspecialchars($search_query); ?>"
                        </p>
                        
                        <div style="max-width: 400px; margin: 0 auto; text-align: left;">
                            <h4 style="color: #2c3e50; margin-bottom: 1rem;">Try:</h4>
                            <ul style="color: #666; line-height: 1.8;">
                                <li>Checking your spelling</li>
                                <li>Using more general terms</li>
                                <li>Searching for the brand name</li>
                                <li>Browsing our categories</li>
                            </ul>
                        </div>
                        
                        <div style="margin-top: 2rem;">
                            <a href="products.php" class="btn btn-primary" style="margin-right: 1rem;">View All Products</a>
                            <a href="search.php" class="btn btn-outline">New Search</a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Search Results Grid -->
                    <div class="products-grid">
                        <?php foreach ($products as $product): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                         onerror="this.src='images/default-product.jpg'">
                                    <?php if ($product['prescription_required']): ?>
                                        <span class="prescription-badge">Rx Required</span>
                                    <?php endif; ?>
                                    
                                    <!-- Relevance Score Badge (for debugging) -->
                                    <?php if (isset($product['relevance_score']) && $product['relevance_score'] > 0): ?>
                                        <span style="position: absolute; top: 10px; left: 10px; background: #27ae60; color: white; padding: 0.2rem 0.5rem; border-radius: 10px; font-size: 0.7rem;">
                                            Match: <?php echo round($product['relevance_score'], 1); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                                    <h3 class="product-name">
                                        <?php 
                                        // Highlight search term in product name
                                        $highlighted_name = str_ireplace($search_query, '<mark style="background: #fff3cd; padding: 0.1rem 0.2rem; border-radius: 2px;">' . $search_query . '</mark>', htmlspecialchars($product['product_name']));
                                        echo $highlighted_name;
                                        ?>
                                    </h3>
                                    <p class="product-description">
                                        <?php 
                                        // Highlight search term in description
                                        $description = substr($product['description'], 0, 100);
                                        $highlighted_desc = str_ireplace($search_query, '<mark style="background: #fff3cd; padding: 0.1rem 0.2rem; border-radius: 2px;">' . $search_query . '</mark>', htmlspecialchars($description));
                                        echo $highlighted_desc;
                                        ?>...
                                    </p>
                                    
                                    <div class="product-details" style="font-size: 0.8rem; color: #666; margin: 0.5rem 0;">
                                        <div>Manufacturer: <?php echo htmlspecialchars($product['manufacturer']); ?></div>
                                        <div>Stock: <?php echo $product['stock_quantity']; ?> units</div>
                                    </div>
                                    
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
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Search Actions -->
                    <div style="text-align: center; margin-top: 3rem; padding: 2rem; background: white; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <p style="color: #666; margin-bottom: 1rem;">
                            Showing all <?php echo $total_results; ?> results for "<?php echo htmlspecialchars($search_query); ?>"
                        </p>
                        <div>
                            <a href="search.php" class="btn btn-outline" style="margin-right: 1rem;">
                                <i class="fas fa-search"></i>
                                New Search
                            </a>
                            <a href="products.php" class="btn btn-primary">
                                <i class="fas fa-pills"></i>
                                Browse All Products
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-brand">
                        <i class="fas fa-pills"></i>
                        <span>E-Pharmacy</span>
                    </div>
                    <p>Your trusted partner for all healthcare needs.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="products.php">All Products</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <div class="contact-info">
                        <p><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                        <p><i class="fas fa-envelope"></i> info@e-pharmacy.com</p>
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
